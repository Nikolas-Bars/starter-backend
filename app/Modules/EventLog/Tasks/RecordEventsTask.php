<?php

declare(strict_types=1);

namespace App\Modules\EventLog\Tasks;

use App\Modules\EventLog\DTO\EventDTO;
use App\Modules\EventLog\Repositories\EventLogRepository;
use App\Tasks\BaseTask;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Date;
use Throwable;

final class RecordEventsTask extends BaseTask
{
    public function __construct(
        private readonly EventLogRepository $repository,
    ) {
    }

    /**
     * Журнал никогда не ломает то, что журналирует: ошибка записи уходит в лог Laravel и только.
     *
     * @param list<EventDTO> $events
     */
    public function run(array $events): void
    {
        if ($events === []) {
            return;
        }

        $now      = Date::now();
        $maxBytes = Config::integer('event_log.context_max_bytes');
        $rows     = [];

        foreach ($events as $event) {
            $rows[] = [
                // Клиенты присылают время с часовым поясом: в базе всё в поясе приложения
                'occurred_at' => ($event->occurredAt ?? $now)->copy()->setTimezone($now->getTimezone())->format('Y-m-d H:i:s.v'),
                'source'      => \mb_substr($event->source, 0, 16),
                'event'       => \mb_substr($event->event, 0, 64),
                'level'       => $event->level,
                'user_id'     => $event->userId,
                'device_id'   => $event->deviceId === null ? null : \mb_substr($event->deviceId, 0, 64),
                'token_id'    => $event->tokenId,
                'app_version' => $event->appVersion === null ? null : \mb_substr($event->appVersion, 0, 32),
                'ip'          => $event->ip === null ? null : \mb_substr($event->ip, 0, 45),
                'context'     => self::encodeContext($event->context, $maxBytes),
                'created_at'  => $now->format('Y-m-d H:i:s.v'),
            ];
        }

        try {
            $this->repository->insertMany($rows);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /**
     * @param array<string, mixed> $context
     */
    private static function encodeContext(array $context, int $maxBytes): ?string
    {
        if ($context === []) {
            return null;
        }

        $json = \json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR);

        if ($json === false) {
            return null;
        }

        if (\strlen($json) <= $maxBytes) {
            return $json;
        }

        // Слишком большое: сохраняем начало как строку, чтобы было видно, что пришло
        $truncated = \json_encode(
            ['truncated' => true, 'bytes' => \strlen($json), 'preview' => \mb_strcut($json, 0, $maxBytes - 100)],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE,
        );

        return $truncated === false ? null : $truncated;
    }
}

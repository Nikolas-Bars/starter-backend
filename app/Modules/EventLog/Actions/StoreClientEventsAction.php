<?php

declare(strict_types=1);

namespace App\Modules\EventLog\Actions;

use App\Actions\BaseAction;
use App\Modules\EventLog\DTO\ClientEventsDTO;
use App\Modules\EventLog\DTO\EventDTO;
use App\Modules\EventLog\Tasks\RecordEventsTask;
use App\Modules\User\Models\User;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Date;

final class StoreClientEventsAction extends BaseAction
{
    /**
     * Часы клиента, расходящиеся с сервером больше чем на столько, поправляем
     */
    private const CLOCK_SKEW_TOLERANCE_MS = 5000;

    public function __construct(
        private readonly RecordEventsTask $recordEventsTask,
    ) {
    }

    /**
     * Журнал приложения или сайта. Принимается и без входа (после того как выкинуло из аккаунта
     * журнал тоже нужен): тогда события связываются с человеком через device_id.
     *
     * @return int Сколько событий записано
     */
    public function run(ClientEventsDTO $batch, ?User $user, ?string $ip): int
    {
        $now      = Date::now();
        $skewMs   = $batch->sentAt === null ? 0 : (int)$now->diffInMilliseconds($batch->sentAt, false) * -1;
        $correct  = \abs($skewMs) > self::CLOCK_SKEW_TOLERANCE_MS;
        $earliest = $now->copy()->subDays(Config::integer('event_log.retention_days'));
        $latest   = $now->copy()->addMinute();
        $events   = [];

        foreach ($batch->events as $event) {
            $context = $event['data'];

            if ($correct) {
                $context['clock_skew_ms'] = $skewMs;
            }

            $at = $correct ? $event['at']->copy()->addMilliseconds($skewMs) : $event['at'];

            // Время вне срока хранения (часы сбиты, мусор) — ставим «сейчас» и сохраняем присланное
            if ($at->lt($earliest) || $at->gt($latest)) {
                $context['client_at'] = $event['at']->toIso8601ZuluString('millisecond');
                $at                   = $now;
            }

            $events[] = new EventDTO(
                source: $batch->platform,
                event: $event['event'],
                level: $event['level'],
                context: $context,
                userId: $user?->id,
                deviceId: $batch->deviceId,
                appVersion: $batch->appVersion,
                ip: $ip,
                occurredAt: $at,
            );
        }

        $this->recordEventsTask->run($events);

        return \count($events);
    }
}

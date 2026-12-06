<?php

declare(strict_types=1);

namespace App\Modules\EventLog\Tasks;

use App\Modules\EventLog\Models\EventLog;
use App\Modules\EventLog\Repositories\EventLogRepository;
use App\Tasks\BaseTask;

final class ListUserDevicesTask extends BaseTask
{
    private const MAX_DEVICES = 20;

    public function __construct(
        private readonly EventLogRepository $repository,
    ) {
    }

    /**
     * Устройства, с которых человек заходил в API за срок хранения журнала, свежие первыми
     *
     * @return list<array{device_id: string, platform: string|null, app_version: string|null, last_seen_at: string}>
     */
    public function run(int $userId): array
    {
        return \array_values($this->repository->latestPerDeviceOfUser($userId, self::MAX_DEVICES)
            ->map(static function (EventLog $event): array {
                $platform = $event->context['platform'] ?? null;

                return [
                    'device_id'    => (string)$event->device_id,
                    'platform'     => \is_string($platform) ? $platform : null,
                    'app_version'  => $event->app_version,
                    'last_seen_at' => $event->occurred_at->toIso8601ZuluString('millisecond'),
                ];
            })
            ->all());
    }
}

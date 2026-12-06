<?php

declare(strict_types=1);

namespace App\Modules\EventLog\Actions;

use App\Actions\BaseAction;
use App\Modules\EventLog\DTO\ListEventLogDTO;
use App\Modules\EventLog\Models\EventLog;
use App\Modules\EventLog\Tasks\ListEventLogTask;
use App\Modules\EventLog\Tasks\ListUserDevicesTask;
use Illuminate\Database\Eloquent\Collection;

final class ListEventLogAction extends BaseAction
{
    public function __construct(
        private readonly ListUserDevicesTask $listUserDevicesTask,
        private readonly ListEventLogTask    $listEventLogTask,
    ) {
    }

    /**
     * Лента для администратора. По пользователю — вместе с событиями его устройств, в том числе
     * без входа: так видно и отвергнутые запросы, и что было на экране входа после выхода.
     *
     * @return array{
     *     items: Collection<int, EventLog>,
     *     has_more: bool,
     *     devices: list<array{device_id: string, platform: string|null, app_version: string|null, last_seen_at: string}>
     * }
     */
    public function run(ListEventLogDTO $filter): array
    {
        $devices = $filter->userId === null ? [] : $this->listUserDevicesTask->run($filter->userId);
        $page    = $this->listEventLogTask->run($filter, \array_column($devices, 'device_id'));

        // Список устройств нужен один раз, на первой странице
        return [...$page, 'devices' => $filter->beforeId === null ? $devices : []];
    }
}

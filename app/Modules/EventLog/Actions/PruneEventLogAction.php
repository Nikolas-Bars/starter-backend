<?php

declare(strict_types=1);

namespace App\Modules\EventLog\Actions;

use App\Actions\BaseAction;
use App\Modules\EventLog\Tasks\PruneEventLogTask;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Date;

final class PruneEventLogAction extends BaseAction
{
    public function __construct(
        private readonly PruneEventLogTask $pruneEventLogTask,
    ) {
    }

    /**
     * Удаляет события старше event_log.retention_days
     *
     * @return int Сколько удалено
     */
    public function run(): int
    {
        return $this->pruneEventLogTask->run(Date::now()->subDays(Config::integer('event_log.retention_days')));
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\EventLog\Tasks;

use App\Modules\EventLog\Repositories\EventLogRepository;
use App\Tasks\BaseTask;
use Illuminate\Support\Carbon;

final class PruneEventLogTask extends BaseTask
{
    public function __construct(
        private readonly EventLogRepository $repository,
    ) {
    }

    /**
     * @return int Сколько событий удалено
     */
    public function run(Carbon $before): int
    {
        return $this->repository->deleteOlderThan($before);
    }
}

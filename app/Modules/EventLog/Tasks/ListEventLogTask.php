<?php

declare(strict_types=1);

namespace App\Modules\EventLog\Tasks;

use App\Modules\EventLog\DTO\ListEventLogDTO;
use App\Modules\EventLog\Models\EventLog;
use App\Modules\EventLog\Repositories\EventLogRepository;
use App\Tasks\BaseTask;
use Illuminate\Database\Eloquent\Collection;

final class ListEventLogTask extends BaseTask
{
    public function __construct(
        private readonly EventLogRepository $repository,
    ) {
    }

    /**
     * Одна страница ленты и есть ли старше (берём на одно событие больше)
     *
     * @param list<string> $deviceIds
     *
     * @return array{items: Collection<int, EventLog>, has_more: bool}
     */
    public function run(ListEventLogDTO $filter, array $deviceIds): array
    {
        $items   = $this->repository->page($filter, $deviceIds, $filter->limit + 1);
        $hasMore = $items->count() > $filter->limit;

        return ['items' => $hasMore ? $items->take($filter->limit)->values() : $items, 'has_more' => $hasMore];
    }
}

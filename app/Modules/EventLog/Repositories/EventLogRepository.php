<?php

declare(strict_types=1);

namespace App\Modules\EventLog\Repositories;

use App\Modules\EventLog\DTO\ListEventLogDTO;
use App\Modules\EventLog\Models\EventLog;
use App\Repositories\BaseRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;

/**
 * @extends BaseRepository<EventLog>
 */
final class EventLogRepository extends BaseRepository
{
    /**
     * @return class-string<EventLog>
     */
    public function model(): string
    {
        return EventLog::class;
    }

    /**
     * @param list<array<string, mixed>> $rows Готовые строки таблицы (context уже в JSON)
     */
    public function insertMany(array $rows): void
    {
        if ($rows === []) {
            return;
        }

        $this->query()->getQuery()->insert($rows);
    }

    /**
     * Страница ленты, от новых к старым. С userId — события пользователя и событий его устройств
     * ($deviceIds): так в ленту попадают и запросы, отвергнутые с 401, и всё, что было после выхода.
     *
     * @param list<string> $deviceIds
     *
     * @return Collection<int, EventLog>
     */
    public function page(ListEventLogDTO $filter, array $deviceIds, int $limit): Collection
    {
        $query = $this->query();
        $base  = $query->getQuery();

        if ($filter->userId !== null) {
            $userId = $filter->userId;
            $base->where(static function (QueryBuilder $where) use ($userId, $deviceIds): void {
                $where->where('user_id', $userId);

                if ($deviceIds !== []) {
                    $where->orWhereIn('device_id', $deviceIds);
                }
            });
        }

        if ($filter->deviceId !== null) {
            $base->where('device_id', $filter->deviceId);
        }

        if ($filter->source !== null) {
            $base->where('source', $filter->source);
        }

        if ($filter->problemsOnly) {
            $base->whereIn('level', ['warn', 'error']);
        }

        if ($filter->hideRequests) {
            $base->where('event', '!=', 'http');
        }

        // Лента по времени события, а не по порядку записи: журнал телефона приходит пачкой позже,
        // когда появилась связь. Курсор — событие before_id: всё, что раньше него
        if ($filter->beforeId !== null) {
            $cursor = $this->findById($filter->beforeId);

            if ($cursor === null) {
                $base->where('id', '<', $filter->beforeId);
            } else {
                $at       = $cursor->occurred_at->format('Y-m-d H:i:s.v');
                $beforeId = $filter->beforeId;
                $base->where(static function (QueryBuilder $where) use ($at, $beforeId): void {
                    $where->where('occurred_at', '<', $at)
                        ->orWhere(static fn(QueryBuilder $same): QueryBuilder => $same->where('occurred_at', $at)->where('id', '<', $beforeId));
                });
            }
        }

        $base->latest('occurred_at')->orderByDesc('id')->limit($limit);

        return $query->get();
    }

    /**
     * Устройства, с которых пользователь ходил в API (по строкам «http» с его user_id), свежие первыми.
     *
     * @return Collection<int, EventLog> Последнее событие каждого устройства
     */
    public function latestPerDeviceOfUser(int $userId, int $limit): Collection
    {
        $lastIds = $this->query()->getQuery()
            ->selectRaw('MAX(id) AS last_id')
            ->where('user_id', $userId)
            ->where('event', 'http')
            ->whereNotNull('device_id')
            ->groupBy('device_id')
            ->orderByDesc('last_id')
            ->limit($limit)
            ->pluck('last_id')
            ->all();

        $query = $this->query();
        $query->getQuery()->whereIn('id', $lastIds)->orderByDesc('id');

        return $query->get();
    }

    /**
     * Последнее событие $event про токен $tokenId (выдан, отозван)
     */
    public function latestForToken(int $tokenId, string $event): ?EventLog
    {
        $query = $this->query();
        $query->getQuery()->where('token_id', $tokenId)->where('event', $event)->orderByDesc('id');

        return $query->first();
    }

    public function deleteOlderThan(Carbon $before): int
    {
        return $this->query()->getQuery()->where('occurred_at', '<', $before)->delete();
    }
}

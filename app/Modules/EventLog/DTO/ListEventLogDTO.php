<?php

declare(strict_types=1);

namespace App\Modules\EventLog\DTO;

use Spatie\LaravelData\Data;

/**
 * Фильтр ленты журнала для администратора. Лента идёт от новых к старым, страницы — по before_id.
 */
final class ListEventLogDTO extends Data
{
    /**
     * @param int|null $userId       События пользователя и всех его устройств (в том числе до входа и после выхода)
     * @param bool     $problemsOnly Только warn и error
     * @param bool     $hideRequests Без строк «http» (каждого запроса к API)
     */
    public function __construct(
        public ?int    $userId = null,
        public ?string $deviceId = null,
        public ?string $source = null,
        public bool    $problemsOnly = false,
        public bool    $hideRequests = false,
        public ?int    $beforeId = null,
        public int     $limit = 100,
    ) {
    }
}

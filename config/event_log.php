<?php

declare(strict_types=1);

return [
    /*
    | Журнал событий (модуль EventLog): запросы к API, сокет, вход и выход, а также то, что
    | присылают приложения и сайт. Нужен, чтобы по времени восстановить, что случилось у человека.
    */

    // Сколько дней хранить события; старее удаляет `event-log:prune` (раз в сутки)
    'retention_days' => (int)env('EVENT_LOG_RETENTION_DAYS', 30),

    // Писать ли каждый запрос к API (false — только ошибки 4xx/5xx и медленные)
    'log_all_requests' => (bool)env('EVENT_LOG_ALL_REQUESTS', true),

    // Запрос дольше стольких миллисекунд записывается всегда, с уровнем warn
    'slow_request_ms' => (int)env('EVENT_LOG_SLOW_REQUEST_MS', 3000),

    // Приём событий от клиентов: не больше стольких за один запрос и запросов в минуту с одного
    // устройства (с одного IP — в 10 раз больше)
    'client_batch_max'          => 500,
    'client_batches_per_minute' => (int)env('EVENT_LOG_CLIENT_BATCHES_PER_MINUTE', 30),

    // Данные одного события больше этого (байт JSON) обрезаются
    'context_max_bytes' => 4096,
];

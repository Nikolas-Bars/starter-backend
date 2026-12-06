<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;

// Истёкшие токены доступа удаляются раз в сутки, через 30 дней после истечения: до тех пор журнал
// событий по самому токену объясняет 401 как «вход истёк» (DescribeAuthFailureTask)
Schedule::command('sanctum:prune-expired --hours=720')->daily();

// Файлы, которые загрузили, но так и не отправили, удаляются через сутки
Schedule::command('attachments:prune')->hourly();

// Журнал событий хранится EVENT_LOG_RETENTION_DAYS дней (по умолчанию 30)
Schedule::command('event-log:prune')->daily();

<?php

declare(strict_types=1);

namespace App\Modules\EventLog\DTO;

use Illuminate\Support\Carbon;
use Spatie\LaravelData\Data;

/**
 * Событие для записи в журнал.
 */
final class EventDTO extends Data
{
    public const SOURCE_SERVER = 'server';

    public const SOURCE_SOCKET = 'socket';

    public const LEVEL_INFO = 'info';

    public const LEVEL_WARN = 'warn';

    public const LEVEL_ERROR = 'error';

    /**
     * @param array<string, mixed> $context    Подробности; без паролей, токенов и текстов сообщений
     * @param Carbon|null          $occurredAt null — сейчас
     */
    public function __construct(
        public string  $source,
        public string  $event,
        public string  $level = self::LEVEL_INFO,
        public array   $context = [],
        public ?int    $userId = null,
        public ?string $deviceId = null,
        public ?int    $tokenId = null,
        public ?string $appVersion = null,
        public ?string $ip = null,
        public ?Carbon $occurredAt = null,
    ) {
    }
}

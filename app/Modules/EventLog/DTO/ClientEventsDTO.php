<?php

declare(strict_types=1);

namespace App\Modules\EventLog\DTO;

use Illuminate\Support\Carbon;
use Spatie\LaravelData\Data;

/**
 * Пачка событий, которую прислало приложение или сайт.
 */
final class ClientEventsDTO extends Data
{
    /**
     * @param string                                                                            $platform android | ios | web
     * @param Carbon|null                                                                       $sentAt   Время отправки по часам клиента — для поправки на расхождение часов
     * @param list<array{at: Carbon, event: string, level: string, data: array<string, mixed>}> $events
     */
    public function __construct(
        public string  $deviceId,
        public string  $platform,
        public ?string $appVersion,
        public ?Carbon $sentAt,
        public array   $events,
    ) {
    }
}

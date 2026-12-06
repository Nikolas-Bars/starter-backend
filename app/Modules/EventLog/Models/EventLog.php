<?php

declare(strict_types=1);

namespace App\Modules\EventLog\Models;

use App\Modules\EventLog\Database\Factories\EventLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Одно событие журнала: запрос к API, событие сокета, входа или клиента.
 *
 * @property      int                       $id
 * @property      Carbon                    $occurred_at
 * @property      string                    $source      server | socket | android | ios | web
 * @property      string                    $event       http, auth.token_revoked, ws.closed, app.state…
 * @property      string                    $level       info | warn | error
 * @property      int|null                  $user_id
 * @property      string|null               $device_id
 * @property      int|null                  $token_id
 * @property      string|null               $app_version
 * @property      string|null               $ip
 * @property      array<string, mixed>|null $context
 * @property-read Carbon|null               $created_at
 */
final class EventLog extends Model
{
    /** @use HasFactory<EventLogFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    /**
     * Время с миллисекундами — так же пишет RecordEventsTask; одинаковый формат нужен курсору ленты
     */
    protected $dateFormat = 'Y-m-d H:i:s.v';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'occurred_at',
        'source',
        'event',
        'level',
        'user_id',
        'device_id',
        'token_id',
        'app_version',
        'ip',
        'context',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'context'     => 'array',
        ];
    }
}

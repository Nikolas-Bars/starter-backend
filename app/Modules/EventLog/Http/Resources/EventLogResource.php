<?php

declare(strict_types=1);

namespace App\Modules\EventLog\Http\Resources;

use App\Modules\EventLog\Models\EventLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @OA\Schema(
 *     schema="EventLogResource",
 *     type="object",
 *     @OA\Property(property="id", type="integer", example=1042),
 *     @OA\Property(property="occurred_at", type="string", format="date-time", example="2026-12-05T18:40:12.345Z"),
 *     @OA\Property(property="source", type="string", enum={"server", "socket", "android", "ios", "web"}),
 *     @OA\Property(property="event", type="string", example="http"),
 *     @OA\Property(property="level", type="string", enum={"info", "warn", "error"}),
 *     @OA\Property(property="user_id", type="integer", nullable=true, example=5),
 *     @OA\Property(property="device_id", type="string", nullable=true),
 *     @OA\Property(property="token_id", type="integer", nullable=true),
 *     @OA\Property(property="app_version", type="string", nullable=true, example="0.2.4"),
 *     @OA\Property(property="ip", type="string", nullable=true, example="203.0.113.7"),
 *     @OA\Property(property="context", type="object", example={"method": "GET", "path": "/api/auth/me", "status": 401, "ms": 12, "auth": {"reason": "token_expired"}})
 * )
 *
 * @mixin EventLog
 */
final class EventLogResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'occurred_at' => $this->occurred_at->toIso8601ZuluString('millisecond'),
            'source'      => $this->source,
            'event'       => $this->event,
            'level'       => $this->level,
            'user_id'     => $this->user_id,
            'device_id'   => $this->device_id,
            'token_id'    => $this->token_id,
            'app_version' => $this->app_version,
            'ip'          => $this->ip,
            'context'     => (object)($this->context ?? []),
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\EventLog\Http\Requests;

use App\Modules\EventLog\DTO\ClientEventsDTO;
use App\Services\ClientInfo;
use App\Services\Translator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Date;
use Illuminate\Validation\Rule;

/**
 * @OA\Schema(
 *     schema="StoreClientEventsRequest",
 *     type="object",
 *     required={"device_id", "platform", "events"},
 *     @OA\Property(property="device_id", type="string", pattern="^[A-Za-z0-9_-]{8,64}$", description="Случайный id установки приложения или браузера", example="b7d0c6a4-3f0e-4c55-9e7a-1d2f0e6b9a11"),
 *     @OA\Property(property="platform", type="string", enum={"android", "ios", "web"}, example="android"),
 *     @OA\Property(property="app_version", type="string", maxLength=32, nullable=true, example="0.2.4"),
 *     @OA\Property(property="sent_at", type="string", format="date-time", nullable=true, description="Время отправки по часам клиента: по нему поправляется время событий, если часы спешат или отстают"),
 *     @OA\Property(property="events", type="array", maxItems=500, @OA\Items(
 *         type="object",
 *         required={"at", "event"},
 *         @OA\Property(property="at", type="string", format="date-time", example="2026-12-05T18:40:12.345Z"),
 *         @OA\Property(property="event", type="string", maxLength=64, example="auth.expired"),
 *         @OA\Property(property="level", type="string", enum={"info", "warn", "error"}, example="warn"),
 *         @OA\Property(property="data", type="object", nullable=true, example={"reason": "http_401", "path": "/api/auth/me"})
 *     ))
 * )
 */
final class StoreClientEventsRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'device_id'      => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{8,64}$/'],
            'platform'       => ['required', 'string', Rule::in(ClientInfo::PLATFORMS)],
            'app_version'    => ['nullable', 'string', 'max:32'],
            'sent_at'        => ['nullable', 'date', 'after:2000-01-01', 'before:2100-01-01'],
            'events'         => ['required', 'array', 'min:1', 'max:' . Config::integer('event_log.client_batch_max')],
            'events.*.at'    => ['required', 'date', 'after:2000-01-01', 'before:2100-01-01'],
            'events.*.event' => ['required', 'string', 'max:64'],
            'events.*.level' => ['nullable', 'string', Rule::in(['info', 'warn', 'error'])],
            'events.*.data'  => ['nullable', 'array'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return Translator::group('fields.client_events');
    }

    public function toDTO(): ClientEventsDTO
    {
        /** @var list<array{at: string, event: string, level?: string|null, data?: array<string, mixed>|null}> $events */
        $events  = $this->array('events');
        $sentAt  = $this->string('sent_at')->toString();
        $version = $this->string('app_version')->trim()->toString();

        return new ClientEventsDTO(
            deviceId: $this->string('device_id')->toString(),
            platform: $this->string('platform')->toString(),
            appVersion: $version === '' ? null : $version,
            sentAt: $sentAt === '' ? null : Date::parse($sentAt),
            events: \array_map(static fn(array $event): array => [
                'at'    => Date::parse($event['at']),
                'event' => $event['event'],
                'level' => $event['level'] ?? 'info',
                'data'  => $event['data'] ?? [],
            ], $events),
        );
    }
}

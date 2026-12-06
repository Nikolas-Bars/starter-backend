<?php

declare(strict_types=1);

namespace App\Modules\EventLog\Tests\Feature;

use App\Modules\EventLog\Models\EventLog;
use App\Modules\User\Models\User;
use Tests\TestCase;

final class ListEventLogControllerTest extends TestCase
{
    public function testShowsUserTimelineWithTheirDevicesNewestFirst(): void
    {
        $this->actingAsUser(User::factory()->root()->create());
        $user  = User::factory()->create();
        $other = User::factory()->create();

        // Запрос с телефона пользователя связывает устройство с ним
        $known = EventLog::factory()->create(['user_id' => $user->id, 'device_id' => 'phone-of-user', 'app_version' => '0.2.4', 'context' => ['path' => '/api/auth/me', 'platform' => 'android']]);
        // После выхода телефон шлёт журнал без входа — он тоже в ленте
        $anonymous = EventLog::factory()->create(['source' => 'android', 'event' => 'auth.expired', 'level' => 'warn', 'device_id' => 'phone-of-user']);
        EventLog::factory()->create(['user_id' => $other->id, 'device_id' => 'phone-of-other']);

        $this->getJson('/api/admin/event-log?user_id=' . $user->id)
            ->assertOk()
            ->assertJsonPath('message', 'Журнал событий.')
            ->assertJsonCount(2, 'data.items')
            ->assertJsonPath('data.items.0.id', $anonymous->id)
            ->assertJsonPath('data.items.0.event', 'auth.expired')
            ->assertJsonPath('data.items.1.id', $known->id)
            ->assertJsonPath('data.items.1.context.path', '/api/auth/me')
            ->assertJsonPath('data.has_more', false)
            ->assertJsonPath('data.devices.0.device_id', 'phone-of-user')
            ->assertJsonPath('data.devices.0.platform', 'android')
            ->assertJsonPath('data.devices.0.app_version', '0.2.4');
    }

    public function testPagesWithBeforeId(): void
    {
        $this->actingAsUser(User::factory()->root()->create());
        $events = EventLog::factory()->count(3)->create();

        $this->getJson('/api/admin/event-log?limit=2')
            ->assertOk()
            ->assertJsonCount(2, 'data.items')
            ->assertJsonPath('data.items.0.id', $events[2]?->id)
            ->assertJsonPath('data.has_more', true);

        $this->getJson('/api/admin/event-log?limit=2&before_id=' . $events[1]?->id)
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.id', $events[0]?->id)
            ->assertJsonPath('data.has_more', false);
    }

    public function testFilters(): void
    {
        $this->actingAsUser(User::factory()->root()->create());
        EventLog::factory()->create();
        $problem = EventLog::factory()->create(['level' => 'error', 'context' => ['status' => 500]]);
        $socket  = EventLog::factory()->create(['source' => 'socket', 'event' => 'ws.closed']);

        $this->getJson('/api/admin/event-log?problems_only=1')
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.id', $problem->id);

        $this->getJson('/api/admin/event-log?hide_requests=1')
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.id', $socket->id);

        $this->getJson('/api/admin/event-log?source=socket')
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.id', $socket->id);
    }

    public function testOnlyForRoot(): void
    {
        $this->actingAsUser();

        $this->getJson('/api/admin/event-log')->assertForbidden();
    }

    public function testRequiresAuthentication(): void
    {
        $this->getJson('/api/admin/event-log')->assertUnauthorized();
    }

    public function testOrdersByEventTimeNotArrival(): void
    {
        $this->actingAsUser(User::factory()->root()->create());
        $server = EventLog::factory()->create(['occurred_at' => '2026-12-05 18:41:00']);
        // Журнал телефона пришёл позже, но события в нём раньше
        $phoneLate  = EventLog::factory()->create(['source' => 'android', 'occurred_at' => '2026-12-05 18:42:00']);
        $phoneEarly = EventLog::factory()->create(['source' => 'android', 'occurred_at' => '2026-12-05 18:40:00']);

        $this->getJson('/api/admin/event-log?limit=2')
            ->assertJsonPath('data.items.0.id', $phoneLate->id)
            ->assertJsonPath('data.items.1.id', $server->id)
            ->assertJsonPath('data.has_more', true);

        $this->getJson('/api/admin/event-log?limit=2&before_id=' . $server->id)
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.id', $phoneEarly->id);
    }
}

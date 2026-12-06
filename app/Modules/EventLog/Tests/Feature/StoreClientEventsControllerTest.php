<?php

declare(strict_types=1);

namespace App\Modules\EventLog\Tests\Feature;

use App\Modules\EventLog\Models\EventLog;
use App\Modules\User\Models\User;
use Illuminate\Support\Facades\Date;
use Tests\TestCase;

final class StoreClientEventsControllerTest extends TestCase
{
    private const DEVICE = 'device-0123456789';

    public function testStoresEventsWithoutSignIn(): void
    {
        Date::setTestNow('2026-12-05 18:40:00');

        $this->postJson('/api/client-events', $this->batch([
            ['at' => '2026-12-05T18:39:58.123Z', 'event' => 'auth.expired', 'level' => 'warn', 'data' => ['reason' => 'http_401']],
            ['at' => '2026-12-05T18:39:59.000Z', 'event' => 'app.state'],
        ]))
            ->assertOk()
            ->assertJsonPath('data.stored', 2)
            ->assertJsonPath('message', 'Журнал принят.');

        $events = EventLog::query()->orderBy('id')->get();
        self::assertCount(2, $events);

        $first = $events[0];
        self::assertNotNull($first);
        self::assertSame('android', $first->source);
        self::assertSame('auth.expired', $first->event);
        self::assertSame('warn', $first->level);
        self::assertNull($first->user_id);
        self::assertSame(self::DEVICE, $first->device_id);
        self::assertSame('0.2.4', $first->app_version);
        self::assertSame(['reason' => 'http_401'], $first->context);
        self::assertSame('2026-12-05 18:39:58.123', $first->occurred_at->format('Y-m-d H:i:s.v'));
        self::assertSame('info', $events[1]?->level);
    }

    public function testLinksEventsToSignedInUser(): void
    {
        $user  = User::factory()->create();
        $token = $user->createToken('android')->plainTextToken;

        $this->withToken($token)->postJson('/api/client-events', $this->batch([['at' => Date::now()->toIso8601String(), 'event' => 'ws.open']]))
            ->assertOk();

        self::assertSame($user->id, EventLog::query()->where('source', 'android')->sole()->user_id);
    }

    public function testRevokedTokenStillDelivers(): void
    {
        $this->withToken('999|not-a-real-token')
            ->postJson('/api/client-events', $this->batch([['at' => Date::now()->toIso8601String(), 'event' => 'auth.expired']]))
            ->assertOk();

        $event = EventLog::query()->where('source', 'android')->sole();
        self::assertNull($event->user_id);
        self::assertSame(self::DEVICE, $event->device_id);
    }

    public function testCorrectsClientClock(): void
    {
        Date::setTestNow('2026-12-05 18:40:00');

        // Часы телефона отстают на час
        $this->postJson('/api/client-events', [
            ...$this->batch([['at' => '2026-12-05T17:39:50.000Z', 'event' => 'app.start']]),
            'sent_at' => '2026-12-05T17:40:00.000Z',
        ])->assertOk();

        $event = EventLog::query()->where('source', 'android')->sole();
        self::assertSame('2026-12-05 18:39:50', $event->occurred_at->format('Y-m-d H:i:s'));
        self::assertSame(3_600_000, $event->context['clock_skew_ms'] ?? null);
    }

    public function testTruncatesHugeData(): void
    {
        $this->postJson('/api/client-events', $this->batch([
            ['at' => Date::now()->toIso8601String(), 'event' => 'js.error', 'data' => ['stack' => \str_repeat('x', 10_000)]],
        ]))->assertOk();

        $context = EventLog::query()->where('source', 'android')->sole()->context;
        self::assertTrue($context['truncated'] ?? false);
    }

    public function testSuccessfulUploadIsNotLoggedAsRequest(): void
    {
        $this->postJson('/api/client-events', $this->batch([['at' => Date::now()->toIso8601String(), 'event' => 'app.start']]))
            ->assertOk();

        self::assertSame(0, EventLog::query()->where('event', 'http')->count());
    }

    public function testValidates(): void
    {
        $this->postJson('/api/client-events', [...$this->batch([['at' => 'now', 'event' => 'x']]), 'device_id' => 'short'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('device_id');

        $this->postJson('/api/client-events', [...$this->batch([]), 'platform' => 'windows'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['platform', 'events']);

        $tooMany = \array_fill(0, 501, ['at' => '2026-12-05T18:00:00Z', 'event' => 'x']);
        $this->postJson('/api/client-events', $this->batch($tooMany))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('events');

        $this->postJson('/api/client-events', $this->batch([['at' => 'yesterday-ish', 'event' => 'x', 'level' => 'fatal']]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['events.0.at', 'events.0.level']);
    }

    /**
     * @param list<array<string, mixed>> $events
     *
     * @return array<string, mixed>
     */
    private function batch(array $events): array
    {
        return ['device_id' => self::DEVICE, 'platform' => 'android', 'app_version' => '0.2.4', 'events' => $events];
    }

    public function testTimeOutsideRetentionBecomesNow(): void
    {
        Date::setTestNow('2026-12-05 18:40:00');

        $this->postJson('/api/client-events', $this->batch([['at' => '2031-01-01T00:00:00Z', 'event' => 'bad.clock']]))->assertOk();

        $event = EventLog::query()->where('source', 'android')->sole();
        self::assertSame('2026-12-05 18:40:00', $event->occurred_at->format('Y-m-d H:i:s'));
        self::assertSame('2031-01-01T00:00:00.000Z', $event->context['client_at'] ?? null);

        $this->postJson('/api/client-events', $this->batch([['at' => '0999-01-01T00:00:00Z', 'event' => 'x']]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('events.0.at');
    }

    public function testThrottledUploadsAreNotLogged(): void
    {
        for ($i = 0; $i < 31; ++$i) {
            $response = $this->postJson('/api/client-events', $this->batch([['at' => Date::now()->toIso8601String(), 'event' => 'x']]));
        }

        $response->assertStatus(429);
        self::assertSame(0, EventLog::query()->where('event', 'http')->count());
    }
}

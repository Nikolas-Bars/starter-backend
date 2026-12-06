<?php

declare(strict_types=1);

namespace App\Modules\EventLog\Tests\Feature;

use App\Modules\EventLog\Models\EventLog;
use App\Modules\User\Database\Factories\UserFactory;
use App\Modules\User\Models\User;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Date;
use Tests\TestCase;

/**
 * Журнал запросов к API (middleware LogApiRequest) и причины 401
 */
final class LogApiRequestTest extends TestCase
{
    private const DEVICE = 'device-0123456789';

    public function testRecordsRequestWithClientHeaders(): void
    {
        $user  = User::factory()->create();
        $token = $user->createToken('android')->plainTextToken;

        $this->withToken($token)
            ->withHeaders(['X-Device-Id' => self::DEVICE, 'X-Client-Platform' => 'android', 'X-App-Version' => '0.2.4'])
            ->getJson('/api/auth/me')
            ->assertOk();

        $event = EventLog::query()->where('event', 'http')->sole();
        self::assertSame('server', $event->source);
        self::assertSame('info', $event->level);
        self::assertSame($user->id, $event->user_id);
        self::assertSame(self::DEVICE, $event->device_id);
        self::assertSame('0.2.4', $event->app_version);
        self::assertNotNull($event->token_id);
        self::assertSame('GET', $event->context['method'] ?? null);
        self::assertSame('/api/auth/me', $event->context['path'] ?? null);
        self::assertSame(200, $event->context['status'] ?? null);
        self::assertSame('android', $event->context['platform'] ?? null);
        self::assertIsInt($event->context['ms'] ?? null);
    }

    public function testHidesInviteCodeAndSkipsReasonForWrongPassword(): void
    {
        $user = User::factory()->create();

        $this->getJson('/api/invites/SECRETCODE123')->assertNotFound();
        $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'wrong-password'])->assertUnauthorized();

        $paths = EventLog::query()->where('event', 'http')->orderBy('id')->get()->map(static fn(EventLog $e): mixed => $e->context['path'] ?? null)->all();
        self::assertSame(['/api/invites/{code}', '/api/auth/login'], $paths);
        self::assertStringNotContainsString('SECRETCODE123', (string)EventLog::query()->pluck('context')->toJson());

        $login = EventLog::query()->where('event', 'http')->orderByDesc('id')->firstOrFail();
        self::assertArrayNotHasKey('auth', $login->context ?? []);
        self::assertSame('Неверный email или пароль.', $login->context['error'] ?? null);
    }

    public function testCanLogOnlyProblems(): void
    {
        Config::set('event_log.log_all_requests', false);
        $this->actingAsUser();

        $this->getJson('/api/auth/me')->assertOk();
        $this->getJson('/api/chats/999999')->assertNotFound();

        self::assertSame([404], EventLog::query()->where('event', 'http')->pluck('context')->map(static fn(mixed $c): mixed => \is_array($c) ? $c['status'] : null)->all());
    }

    public function testNoToken(): void
    {
        $this->getJson('/api/auth/me')->assertUnauthorized();

        $event = EventLog::query()->where('event', 'http')->sole();
        self::assertSame('warn', $event->level);
        self::assertSame('no_token', $this->reason($event));
    }

    public function testLogoutExplainsLater401(): void
    {
        $user  = User::factory()->create();
        $token = $user->createToken('android')->plainTextToken;

        $this->withToken($token)->postJson('/api/auth/logout')->assertOk();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->withHeader('X-Device-Id', self::DEVICE)->getJson('/api/auth/me')->assertUnauthorized();

        $revoked = EventLog::query()->where('event', 'auth.token_revoked')->sole();
        self::assertSame($user->id, $revoked->user_id);
        self::assertSame('logout', $revoked->context['reason'] ?? null);

        $failed = EventLog::query()->where('event', 'http')->where('context->status', 401)->sole();
        self::assertSame('token_revoked', $this->reason($failed));
        self::assertSame('logout', $failed->context['auth']['revoked_reason'] ?? null);
        // Токена уже нет, но пользователь известен по журналу
        self::assertSame($user->id, $failed->user_id);
        self::assertSame($revoked->token_id, $failed->token_id);
    }

    public function testExpiredToken(): void
    {
        Config::set('sanctum.idle_expiration', 60);
        $user = User::factory()->create();

        $login = $this->withHeader('X-Device-Id', self::DEVICE)
            ->postJson('/api/auth/login', ['email' => $user->email, 'password' => UserFactory::DEFAULT_PASSWORD])
            ->assertOk();
        $token = $login->json('data.access_token');
        self::assertIsString($token);

        $issued = EventLog::query()->where('event', 'auth.token_issued')->sole();
        self::assertSame($user->id, $issued->user_id);
        self::assertSame(self::DEVICE, $issued->device_id);
        self::assertIsString($issued->context['expires_at'] ?? null);

        Date::setTestNow(Date::now()->addMinutes(61));
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/auth/me')->assertUnauthorized();

        $failed = EventLog::query()->where('event', 'http')->where('context->status', 401)->sole();
        self::assertSame('token_expired', $this->reason($failed));
        self::assertSame($user->id, $failed->user_id);
    }

    public function testExpiredTokenStillExplainedAfterScheduledPrune(): void
    {
        Config::set('sanctum.idle_expiration', 60);
        $user  = User::factory()->create();
        $token = $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => UserFactory::DEFAULT_PASSWORD])->json('data.access_token');
        self::assertIsString($token);

        // Плановая чистка не трогает токен, истёкший меньше 30 дней назад: причина видна точно
        Date::setTestNow(Date::now()->addDays(3));
        $this->artisan('sanctum:prune-expired --hours=720')->assertSuccessful();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/auth/me')->assertUnauthorized();

        $failed = EventLog::query()->where('event', 'http')->where('context->status', 401)->sole();
        self::assertSame('token_expired', $this->reason($failed));
        self::assertSame($user->id, $failed->user_id);
    }

    public function testBanIsExplained(): void
    {
        $user  = User::factory()->create();
        $token = $user->createToken('android')->plainTextToken;

        $this->actingAsUser(User::factory()->root()->create());
        $this->putJson('/api/admin/users/' . $user->id . '/ban')->assertOk();

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/auth/me')->assertUnauthorized();

        $failed = EventLog::query()->where('event', 'http')->where('context->status', 401)->sole();
        self::assertSame('token_revoked', $this->reason($failed));
        self::assertSame('ban', $failed->context['auth']['revoked_reason'] ?? null);
    }

    public function testUnknownToken(): void
    {
        $this->withToken('12345|whatever')->getJson('/api/auth/me')->assertUnauthorized();

        $failed = EventLog::query()->where('event', 'http')->sole();
        self::assertSame('token_not_found', $this->reason($failed));
        self::assertSame(12345, $failed->token_id);
        self::assertNull($failed->user_id);
    }

    private function reason(EventLog $event): mixed
    {
        $auth = $event->context['auth'] ?? null;

        return \is_array($auth) ? ($auth['reason'] ?? null) : null;
    }
}

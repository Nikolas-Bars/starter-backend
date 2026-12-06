<?php

declare(strict_types=1);

namespace App\Modules\Auth\Tests\Feature;

use App\Modules\User\Database\Factories\UserFactory;
use App\Modules\User\Models\User;
use Illuminate\Support\Facades\Date;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

/**
 * Скользящий срок входа (middleware ExtendAccessToken): пока токеном пользуются, он не истекает
 */
final class ExtendAccessTokenTest extends TestCase
{
    public function testUsageMovesExpiryForward(): void
    {
        Date::setTestNow('2026-12-01 10:00:00');
        $token = $this->login();
        self::assertSame('2026-12-31 10:00:00', $this->expiresAt());

        // Через 20 дней — всё ещё внутри 30: продлевается на 30 дней от сейчас
        Date::setTestNow('2026-12-21 10:00:00');
        $this->me($token)->assertOk();
        self::assertSame('2027-01-20 10:00:00', $this->expiresAt());

        // В тот же день повторно в базу не пишем
        Date::setTestNow('2026-12-21 18:00:00');
        $this->me($token)->assertOk();
        self::assertSame('2027-01-20 10:00:00', $this->expiresAt());

        // Каждую неделю по разу — и через два месяца вход жив
        foreach (['2027-01-15', '2027-02-10'] as $day) {
            Date::setTestNow($day . ' 10:00:00');
            $this->me($token)->assertOk();
        }
        self::assertSame('2027-03-12 10:00:00', $this->expiresAt());
    }

    public function testExpiresAfterIdlePeriod(): void
    {
        Date::setTestNow('2026-12-01 10:00:00');
        $token = $this->login();

        Date::setTestNow('2026-12-31 10:00:01');
        $this->me($token)->assertUnauthorized();
    }

    public function testFailedRequestDoesNotExtend(): void
    {
        Date::setTestNow('2026-12-01 10:00:00');
        $token = $this->login();

        Date::setTestNow('2026-12-10 10:00:00');
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/chats/999999')->assertNotFound();

        self::assertSame('2026-12-31 10:00:00', $this->expiresAt());
    }

    private function login(): string
    {
        $user  = User::factory()->create();
        $token = $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => UserFactory::DEFAULT_PASSWORD])
            ->assertOk()
            ->json('data.access_token');
        self::assertIsString($token);

        return $token;
    }

    private function me(string $token): TestResponse
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token)->getJson('/api/auth/me');
    }

    private function expiresAt(): ?string
    {
        return PersonalAccessToken::query()->sole()->expires_at?->format('Y-m-d H:i:s');
    }
}

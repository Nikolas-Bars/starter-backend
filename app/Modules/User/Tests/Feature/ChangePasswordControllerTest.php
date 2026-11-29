<?php

declare(strict_types=1);

namespace App\Modules\User\Tests\Feature;

use App\Modules\Call\WebSockets\MessageRouter;
use App\Modules\User\Database\Factories\UserFactory;
use App\Modules\User\Models\User;
use App\Services\RealtimeBus;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class ChangePasswordControllerTest extends TestCase
{
    private const URL = '/api/profile/password';

    public function testChangesPasswordAndSignsOutOtherDevicesOnly(): void
    {
        $user    = User::factory()->create();
        $current = $user->createToken('web')->plainTextToken;
        $user->createToken('phone');

        $this->withToken($current)->putJson(self::URL, [
            'current_password'      => UserFactory::DEFAULT_PASSWORD,
            'password'              => 'BrandNew456',
            'password_confirmation' => 'BrandNew456',
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Пароль изменён.');

        self::assertTrue(Hash::check('BrandNew456', $user->refresh()->password));
        self::assertSame(['web'], $user->tokens()->pluck('name')->all());
        self::assertSame([[
            'user_ids' => [$user->id],
            'message'  => ['type' => MessageRouter::DISCONNECT_USER_EVENT, 'data' => ['reconnect' => true]],
        ]], $this->app->make(RealtimeBus::class)->drain(10), 'Сокеты других устройств переподключатся и упрутся в 401');

        $this->app['auth']->forgetGuards();
        $this->withToken($current)->getJson('/api/auth/me')->assertOk();
    }

    public function testRejectsWrongCurrentPassword(): void
    {
        $user = $this->actingAsUser();

        $this->putJson(self::URL, [
            'current_password'      => 'Wrong12345',
            'password'              => 'BrandNew456',
            'password_confirmation' => 'BrandNew456',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Неверный текущий пароль.')
            ->assertJsonValidationErrors('current_password');

        self::assertTrue(Hash::check(UserFactory::DEFAULT_PASSWORD, $user->refresh()->password));
    }

    public function testValidatesNewPassword(): void
    {
        $this->actingAsUser();

        $this->putJson(self::URL, [
            'current_password'      => UserFactory::DEFAULT_PASSWORD,
            'password'              => 'short',
            'password_confirmation' => 'other',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');
    }

    public function testLimitsAttemptsToGuessCurrentPassword(): void
    {
        $this->actingAsUser();
        $payload = ['current_password' => 'Wrong12345', 'password' => 'BrandNew456', 'password_confirmation' => 'BrandNew456'];

        for ($i = 0; $i < 5; $i++) {
            $this->putJson(self::URL, $payload)->assertUnprocessable();
        }

        $this->putJson(self::URL, $payload)->assertTooManyRequests();
    }

    public function testIsClosedForGuestsAndAnonymous(): void
    {
        $this->putJson(self::URL, [])->assertUnauthorized();

        $host = User::factory()->create();
        $this->actingAsUser(User::factory()->create(['guest_of_id' => $host->id]));

        $this->putJson(self::URL, [])->assertForbidden();
    }
}

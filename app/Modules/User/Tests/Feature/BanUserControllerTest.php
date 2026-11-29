<?php

declare(strict_types=1);

namespace App\Modules\User\Tests\Feature;

use App\Modules\Call\WebSockets\MessageRouter;
use App\Modules\Chat\Models\ChatMessage;
use App\Modules\User\Models\User;
use App\Modules\Vpn\Models\VpnGrant;
use App\Services\RealtimeBus;
use Tests\TestCase;

final class BanUserControllerTest extends TestCase
{
    public function testRootBansUserKeepingTheirData(): void
    {
        $this->actingAsUser(User::factory()->root()->create());
        $user    = User::factory()->create();
        $token   = $user->createToken('web')->plainTextToken;
        $message = ChatMessage::factory()->create(['user_id' => $user->id]);
        VpnGrant::factory()->create(['user_id' => $user->id]);

        $this->putJson("/api/admin/users/{$user->id}/ban")
            ->assertOk()
            ->assertJsonPath('message', 'Пользователь заблокирован.')
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.email', $user->email)
            ->assertJsonPath('data.is_banned', true);

        self::assertTrue($user->refresh()->is_banned);
        self::assertSame(0, $user->tokens()->count(), 'Вышел на всех устройствах');
        self::assertTrue(ChatMessage::query()->whereKey($message->id)->exists(), 'Сообщения на месте');
        self::assertTrue(VpnGrant::query()->where('user_id', $user->id)->exists(), 'VPN не забирается');

        self::assertSame([[
            'user_ids' => [$user->id],
            'message'  => ['type' => MessageRouter::DISCONNECT_USER_EVENT, 'data' => ['reconnect' => false]],
        ]], $this->app->make(RealtimeBus::class)->drain(10));

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function testCannotBanRootOrYourself(): void
    {
        $root  = $this->actingAsUser(User::factory()->root()->create());
        $other = User::factory()->root()->create();

        foreach ([$root, $other] as $target) {
            $this->putJson("/api/admin/users/{$target->id}/ban")
                ->assertUnprocessable()
                ->assertJsonPath('message', 'Администратора заблокировать нельзя.');

            self::assertFalse($target->refresh()->is_banned);
        }
    }

    public function testRejectsUnknownUser(): void
    {
        $this->actingAsUser(User::factory()->root()->create());

        $this->putJson('/api/admin/users/999999/ban')
            ->assertNotFound()
            ->assertJsonPath('message', 'Пользователь не найден.');
    }

    public function testIsForbiddenForNonRoot(): void
    {
        $this->actingAsUser();
        $user = User::factory()->create();

        $this->putJson("/api/admin/users/{$user->id}/ban")->assertForbidden();

        self::assertFalse($user->refresh()->is_banned);
    }

    public function testRequiresAuthentication(): void
    {
        $this->putJson('/api/admin/users/1/ban')->assertUnauthorized();
    }
}

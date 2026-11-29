<?php

declare(strict_types=1);

namespace App\Modules\User\Tests\Feature;

use App\Modules\Call\WebSockets\MessageRouter;
use App\Modules\User\Models\User;
use App\Services\RealtimeBus;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class ResetUserPasswordControllerTest extends TestCase
{
    public function testRootGetsTemporaryPasswordThatWorks(): void
    {
        $this->actingAsUser(User::factory()->root()->create());
        $user = User::factory()->create(['email' => 'daughter@example.com']);
        $user->createToken('phone');

        $password = $this->postJson("/api/admin/users/{$user->id}/password")
            ->assertOk()
            ->assertJsonPath('message', 'Временный пароль готов. Передайте его пользователю.')
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.user.email', 'daughter@example.com')
            ->json('data.password');

        self::assertIsString($password);
        self::assertMatchesRegularExpression('/^[A-Za-z2-9]{4}-[A-Za-z2-9]{4}-[A-Za-z2-9]{4}$/', $password);
        self::assertTrue(Hash::check($password, $user->refresh()->password));
        self::assertSame(0, $user->tokens()->count(), 'Вышла на всех устройствах');
        self::assertSame(
            MessageRouter::DISCONNECT_USER_EVENT,
            $this->app->make(RealtimeBus::class)->drain(10)[0]['message']['type'] ?? null,
        );

        $this->postJson('/api/auth/login', ['email' => 'daughter@example.com', 'password' => $password])->assertOk();
    }

    public function testCannotResetRootsPasswordIncludingOwnOrGuestOrUnknown(): void
    {
        $root      = $this->actingAsUser(User::factory()->root()->create());
        $otherRoot = User::factory()->root()->create();
        $guest     = User::factory()->create(['guest_of_id' => $root->id]);

        foreach ([$root, $otherRoot] as $target) {
            $this->postJson("/api/admin/users/{$target->id}/password")
                ->assertUnprocessable()
                ->assertJsonPath('message', 'Пароль администратора сбросить нельзя: его меняют в профиле.');
        }

        $this->postJson("/api/admin/users/{$guest->id}/password")->assertNotFound();
        $this->postJson('/api/admin/users/999999/password')->assertNotFound();
    }

    public function testIsForbiddenForNonRoot(): void
    {
        $this->actingAsUser();
        $user = User::factory()->create();

        $this->postJson("/api/admin/users/{$user->id}/password")->assertForbidden();
    }

    public function testRequiresAuthentication(): void
    {
        $this->postJson('/api/admin/users/1/password')->assertUnauthorized();
    }
}

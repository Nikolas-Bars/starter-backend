<?php

declare(strict_types=1);

namespace App\Modules\User\Tests\Feature;

use App\Modules\User\Database\Factories\UserFactory;
use App\Modules\User\Models\User;
use Tests\TestCase;

final class UnbanUserControllerTest extends TestCase
{
    public function testRootUnbansAndUserCanSignInAgain(): void
    {
        $this->actingAsUser(User::factory()->root()->create());
        $user = User::factory()->create(['email' => 'back@example.com']);
        $user->forceFill(['is_banned' => true])->save();

        $this->deleteJson("/api/admin/users/{$user->id}/ban")
            ->assertOk()
            ->assertJsonPath('message', 'Пользователь разблокирован.')
            ->assertJsonPath('data.is_banned', false);

        // Повторно — без ошибки
        $this->deleteJson("/api/admin/users/{$user->id}/ban")->assertOk();

        self::assertFalse($user->refresh()->is_banned);

        $this->postJson('/api/auth/login', ['email' => 'back@example.com', 'password' => UserFactory::DEFAULT_PASSWORD])
            ->assertOk();
    }

    public function testRejectsUnknownUser(): void
    {
        $this->actingAsUser(User::factory()->root()->create());

        $this->deleteJson('/api/admin/users/999999/ban')->assertNotFound();
    }

    public function testIsForbiddenForNonRoot(): void
    {
        $this->actingAsUser();
        $user = User::factory()->create();
        $user->forceFill(['is_banned' => true])->save();

        $this->deleteJson("/api/admin/users/{$user->id}/ban")->assertForbidden();

        self::assertTrue($user->refresh()->is_banned);
    }

    public function testRequiresAuthentication(): void
    {
        $this->deleteJson('/api/admin/users/1/ban')->assertUnauthorized();
    }
}

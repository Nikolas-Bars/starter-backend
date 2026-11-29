<?php

declare(strict_types=1);

namespace App\Modules\User\Tests\Feature;

use App\Modules\User\Models\User;
use Tests\TestCase;

final class ListBannedUsersControllerTest extends TestCase
{
    public function testRootSeesBannedUsersWithEmail(): void
    {
        $this->actingAsUser(User::factory()->root()->create());
        $banned = User::factory()->create(['name' => 'Борис', 'email' => 'boris@example.com']);
        $banned->forceFill(['is_banned' => true])->save();
        User::factory()->create();

        $this->getJson('/api/admin/users/banned')
            ->assertOk()
            ->assertJsonPath('message', 'Заблокированные пользователи.')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $banned->id)
            ->assertJsonPath('data.0.email', 'boris@example.com')
            ->assertJsonPath('data.0.is_banned', true);
    }

    public function testIsForbiddenForNonRoot(): void
    {
        $this->actingAsUser();

        $this->getJson('/api/admin/users/banned')->assertForbidden();
    }

    public function testRequiresAuthentication(): void
    {
        $this->getJson('/api/admin/users/banned')->assertUnauthorized();
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\User\Tests\Feature;

use App\Modules\User\Models\User;
use Tests\TestCase;

final class SearchUsersForAdminControllerTest extends TestCase
{
    public function testFindsByNicknameEmailOrNameIncludingTheRootThemselves(): void
    {
        $root = $this->actingAsUser(User::factory()->root()->create([
            'name' => 'Nikolay', 'username' => 'nikolay', 'email' => 'root@example.com',
        ]));
        $ivan = User::factory()->create(['name' => 'Ivan Petrov', 'username' => null, 'email' => 'vanya@mail.test']);
        User::factory()->create(['name' => 'Guest Nikolay', 'guest_of_id' => $root->id]);

        $this->getJson('/api/admin/users?search=nikol')
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.id', $root->id)
            ->assertJsonPath('data.items.0.email', 'root@example.com')
            ->assertJsonPath('data.items.0.is_root', true);

        foreach (['vanya@mail', 'PETROV', '@vanya'] as $search) {
            $this->getJson('/api/admin/users?' . \http_build_query(['search' => $search]))
                ->assertOk()
                ->assertJsonCount(1, 'data.items')
                ->assertJsonPath('data.items.0.id', $ivan->id)
                ->assertJsonPath('data.items.0.is_banned', false);
        }

        $this->getJson('/api/admin/users')->assertOk()->assertJsonCount(2, 'data.items');
    }

    public function testIsForbiddenForNonRoot(): void
    {
        $this->actingAsUser();

        $this->getJson('/api/admin/users')->assertForbidden();
    }

    public function testRequiresAuthentication(): void
    {
        $this->getJson('/api/admin/users')->assertUnauthorized();
    }
}

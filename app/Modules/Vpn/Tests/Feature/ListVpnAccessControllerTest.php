<?php

declare(strict_types=1);

namespace App\Modules\Vpn\Tests\Feature;

use App\Modules\User\Models\User;
use App\Modules\Vpn\Models\VpnGrant;
use Tests\TestCase;

final class ListVpnAccessControllerTest extends TestCase
{
    public function testRootSeesGrantsInOrder(): void
    {
        $this->actingAsUser(User::factory()->root()->create());
        $mama = User::factory()->create(['name' => 'Мама']);
        $papa = User::factory()->create(['name' => 'Папа']);
        VpnGrant::factory()->create(['user_id' => $mama->id, 'created_at' => now()->subDay()]);
        VpnGrant::factory()->create(['user_id' => $papa->id]);

        $this->getJson('/api/vpn/access')
            ->assertOk()
            ->assertJsonPath('message', 'Доступ к VPN.')
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.user.id', $mama->id)
            ->assertJsonPath('data.0.user.name', 'Мама')
            ->assertJsonPath('data.0.user.email', $mama->email)
            ->assertJsonPath('data.0.user.is_banned', false)
            ->assertJsonPath('data.1.user.id', $papa->id)
            ->assertJsonStructure(['data' => [['user' => ['id', 'name', 'username', 'avatar_url'], 'granted_at']]]);
    }

    public function testIsForbiddenForNonRoot(): void
    {
        $this->actingAsUser();

        $this->getJson('/api/vpn/access')
            ->assertForbidden()
            ->assertJsonPath('message', 'Это доступно только администратору.');
    }

    public function testGuestIsNeverRoot(): void
    {
        $host = User::factory()->create();
        $this->actingAsUser(User::factory()->root()->create(['guest_of_id' => $host->id]));

        $this->getJson('/api/vpn/access')->assertForbidden();
    }

    public function testRequiresAuthentication(): void
    {
        $this->getJson('/api/vpn/access')->assertUnauthorized();
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Vpn\Tests\Feature;

use App\Modules\User\Models\User;
use App\Modules\Vpn\Models\VpnGrant;
use Tests\TestCase;

final class GrantVpnAccessControllerTest extends TestCase
{
    public function testRootGrantsVpnOnce(): void
    {
        $this->actingAsUser(User::factory()->root()->create());
        $user = User::factory()->create();

        $this->putJson("/api/vpn/access/{$user->id}")
            ->assertOk()
            ->assertJsonPath('message', 'VPN выдан.')
            ->assertJsonPath('data.id', $user->id);

        $this->putJson("/api/vpn/access/{$user->id}")->assertOk();

        self::assertSame(1, VpnGrant::query()->where('user_id', $user->id)->count());
    }

    public function testRootCanGrantThemselves(): void
    {
        $root = $this->actingAsUser(User::factory()->root()->create());

        $this->putJson("/api/vpn/access/{$root->id}")->assertOk();

        $this->getJson('/api/vpn/profiles')->assertOk();
    }

    public function testRejectsUnknownUserAndGuest(): void
    {
        $root  = $this->actingAsUser(User::factory()->root()->create());
        $guest = User::factory()->create(['guest_of_id' => $root->id]);

        $this->putJson('/api/vpn/access/999999')
            ->assertNotFound()
            ->assertJsonPath('message', 'Пользователь «999999» не найден.');

        $this->putJson("/api/vpn/access/{$guest->id}")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Гостю по ссылке для звонка VPN выдать нельзя.');

        self::assertSame(0, VpnGrant::query()->count());
    }

    public function testIsForbiddenForNonRoot(): void
    {
        $user = $this->actingAsUser();

        $this->putJson("/api/vpn/access/{$user->id}")->assertForbidden();

        self::assertSame(0, VpnGrant::query()->count());
    }

    public function testRequiresAuthentication(): void
    {
        $this->putJson('/api/vpn/access/1')->assertUnauthorized();
    }
}

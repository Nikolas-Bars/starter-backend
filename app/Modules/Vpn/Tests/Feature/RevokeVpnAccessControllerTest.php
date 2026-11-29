<?php

declare(strict_types=1);

namespace App\Modules\Vpn\Tests\Feature;

use App\Modules\User\Models\User;
use App\Modules\Vpn\Models\VpnGrant;
use App\Modules\Vpn\Models\VpnProfile;
use Tests\TestCase;

final class RevokeVpnAccessControllerTest extends TestCase
{
    public function testRootRevokesVpn(): void
    {
        $this->actingAsUser(User::factory()->root()->create());
        $user  = User::factory()->create();
        $other = User::factory()->create();
        VpnGrant::factory()->create(['user_id' => $user->id]);
        VpnGrant::factory()->create(['user_id' => $other->id]);

        $this->deleteJson("/api/vpn/access/{$user->id}")
            ->assertOk()
            ->assertJsonPath('message', 'VPN забран.')
            ->assertJsonPath('data.id', $user->id);

        // Повторно — без ошибки
        $this->deleteJson("/api/vpn/access/{$user->id}")->assertOk();

        self::assertSame([$other->id], VpnGrant::query()->pluck('user_id')->all());

        VpnProfile::factory()->create();
        $this->actingAsUser($user);
        $this->getJson('/api/vpn/profiles')->assertForbidden();
    }

    public function testRejectsUnknownUser(): void
    {
        $this->actingAsUser(User::factory()->root()->create());

        $this->deleteJson('/api/vpn/access/999999')->assertNotFound();
    }

    public function testIsForbiddenForNonRoot(): void
    {
        $this->actingAsUser();
        $user = User::factory()->create();
        VpnGrant::factory()->create(['user_id' => $user->id]);

        $this->deleteJson("/api/vpn/access/{$user->id}")->assertForbidden();

        self::assertSame(1, VpnGrant::query()->count());
    }

    public function testRequiresAuthentication(): void
    {
        $this->deleteJson('/api/vpn/access/1')->assertUnauthorized();
    }
}

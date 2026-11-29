<?php

declare(strict_types=1);

namespace App\Modules\Invite\Tests\Feature;

use App\Modules\Invite\Models\InviteLink;
use App\Modules\User\Models\User;
use Tests\TestCase;

final class GetOwnInviteLinkControllerTest extends TestCase
{
    public function testCreatesLinkOnFirstRequestAndKeepsIt(): void
    {
        $user = $this->actingAsUser();

        $code = $this->getJson('/api/invite-link')
            ->assertOk()
            ->assertJsonPath('message', 'Ссылка-приглашение.')
            ->json('data.code');

        self::assertIsString($code);
        self::assertSame(12, \strlen($code));
        $this->getJson('/api/invite-link')->assertOk()->assertJsonPath('data.code', $code);
        self::assertSame(1, InviteLink::query()->where('user_id', $user->id)->count());
    }

    public function testIsClosedForGuestsAndAnonymous(): void
    {
        $this->getJson('/api/invite-link')->assertUnauthorized();

        $host = User::factory()->create();
        $this->actingAsUser(User::factory()->create(['guest_of_id' => $host->id]));

        $this->getJson('/api/invite-link')->assertForbidden();
    }
}

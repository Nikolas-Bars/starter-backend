<?php

declare(strict_types=1);

namespace App\Modules\Invite\Tests\Feature;

use App\Modules\Invite\Models\InviteLink;
use App\Modules\User\Models\User;
use Tests\TestCase;

final class RotateInviteLinkControllerTest extends TestCase
{
    public function testOldLinkStopsWorking(): void
    {
        $user = $this->actingAsUser();
        $old  = InviteLink::factory()->create(['user_id' => $user->id]);

        $code = $this->postJson('/api/invite-link/rotate')
            ->assertOk()
            ->assertJsonPath('message', 'Новая ссылка-приглашение готова: старая больше не работает.')
            ->json('data.code');

        self::assertNotSame($old->code, $code);
        $this->getJson('/api/invites/' . $old->code)->assertNotFound();
        $this->getJson('/api/invites/' . $code)->assertOk();
    }

    public function testCreatesLinkIfThereWasNone(): void
    {
        $user = $this->actingAsUser();

        $this->postJson('/api/invite-link/rotate')->assertOk();

        self::assertSame(1, InviteLink::query()->where('user_id', $user->id)->count());
    }

    public function testIsClosedForGuestsAndAnonymous(): void
    {
        $this->postJson('/api/invite-link/rotate')->assertUnauthorized();

        $host = User::factory()->create();
        $this->actingAsUser(User::factory()->create(['guest_of_id' => $host->id]));

        $this->postJson('/api/invite-link/rotate')->assertForbidden();
    }
}

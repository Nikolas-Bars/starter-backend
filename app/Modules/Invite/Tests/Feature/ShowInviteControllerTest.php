<?php

declare(strict_types=1);

namespace App\Modules\Invite\Tests\Feature;

use App\Modules\Invite\Models\InviteLink;
use App\Modules\User\Models\User;
use Tests\TestCase;

final class ShowInviteControllerTest extends TestCase
{
    public function testShowsInviterNameToAnyone(): void
    {
        $owner = User::factory()->create(['name' => 'Николай', 'email' => 'secret@example.com']);
        $link  = InviteLink::factory()->create(['user_id' => $owner->id]);

        $this->getJson('/api/invites/' . $link->code)
            ->assertOk()
            ->assertJsonPath('message', 'Приглашение.')
            ->assertJsonPath('data.code', $link->code)
            ->assertJsonPath('data.inviter', ['name' => 'Николай']);
    }

    public function testUnknownCodeAndBannedInviterAreNotFound(): void
    {
        $this->getJson('/api/invites/unknown')
            ->assertNotFound()
            ->assertJsonPath('message', 'Приглашение недействительно. Попросите новую ссылку.');

        $link = InviteLink::factory()->create();
        $link->owner->forceFill(['is_banned' => true])->save();

        $this->getJson('/api/invites/' . $link->code)->assertNotFound();
    }
}

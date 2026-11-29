<?php

declare(strict_types=1);

namespace App\Modules\Invite\Actions;

use App\Actions\BaseAction;
use App\Modules\Invite\Models\InviteLink;
use App\Modules\Invite\Tasks\CreateInviteLinkTask;
use App\Modules\Invite\Tasks\FindInviteLinkByUserTask;
use App\Modules\User\Models\User;

final class GetOwnInviteLinkAction extends BaseAction
{
    public function __construct(
        private readonly FindInviteLinkByUserTask $findInviteLinkByUserTask,
        private readonly CreateInviteLinkTask     $createInviteLinkTask,
    ) {
    }

    /**
     * Ссылка появляется при первом запросе: заводить её заранее каждому не нужно.
     */
    public function run(User $user): InviteLink
    {
        return $this->findInviteLinkByUserTask->run($user->id) ?? $this->createInviteLinkTask->run($user->id);
    }
}

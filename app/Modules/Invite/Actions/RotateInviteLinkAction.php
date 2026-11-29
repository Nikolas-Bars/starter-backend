<?php

declare(strict_types=1);

namespace App\Modules\Invite\Actions;

use App\Actions\BaseAction;
use App\Modules\Invite\Models\InviteLink;
use App\Modules\Invite\Tasks\CreateInviteLinkTask;
use App\Modules\Invite\Tasks\FindInviteLinkByUserTask;
use App\Modules\Invite\Tasks\RotateInviteLinkCodeTask;
use App\Modules\User\Models\User;

final class RotateInviteLinkAction extends BaseAction
{
    public function __construct(
        private readonly FindInviteLinkByUserTask $findInviteLinkByUserTask,
        private readonly CreateInviteLinkTask     $createInviteLinkTask,
        private readonly RotateInviteLinkCodeTask $rotateInviteLinkCodeTask,
    ) {
    }

    /**
     * Новый код: старая ссылка сразу перестаёт работать (например, её переслали не тому).
     */
    public function run(User $user): InviteLink
    {
        $link = $this->findInviteLinkByUserTask->run($user->id);

        return $link === null
            ? $this->createInviteLinkTask->run($user->id)
            : $this->rotateInviteLinkCodeTask->run($link);
    }
}

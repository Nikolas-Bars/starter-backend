<?php

declare(strict_types=1);

namespace App\Modules\Invite\Tasks;

use App\Modules\Invite\Models\InviteLink;
use App\Modules\Invite\Repositories\InviteLinkRepository;
use App\Tasks\BaseTask;

final class RotateInviteLinkCodeTask extends BaseTask
{
    public function __construct(
        private readonly InviteLinkRepository   $repository,
        private readonly GenerateInviteCodeTask $generateInviteCodeTask,
    ) {
    }

    public function run(InviteLink $link): InviteLink
    {
        return $this->repository->updateCode($link, $this->generateInviteCodeTask->run());
    }
}

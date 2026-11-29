<?php

declare(strict_types=1);

namespace App\Modules\Invite\Tasks;

use App\Modules\Invite\Models\InviteLink;
use App\Modules\Invite\Repositories\InviteLinkRepository;
use App\Tasks\BaseTask;

final class CreateInviteLinkTask extends BaseTask
{
    public function __construct(
        private readonly InviteLinkRepository   $repository,
        private readonly GenerateInviteCodeTask $generateInviteCodeTask,
    ) {
    }

    public function run(int $userId): InviteLink
    {
        return $this->repository->store($userId, $this->generateInviteCodeTask->run());
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Invite\Tasks;

use App\Modules\Invite\Models\InviteLink;
use App\Modules\Invite\Repositories\InviteLinkRepository;
use App\Tasks\BaseTask;

final class FindInviteLinkByUserTask extends BaseTask
{
    public function __construct(
        private readonly InviteLinkRepository $repository,
    ) {
    }

    public function run(int $userId): ?InviteLink
    {
        return $this->repository->findByUserId($userId);
    }
}

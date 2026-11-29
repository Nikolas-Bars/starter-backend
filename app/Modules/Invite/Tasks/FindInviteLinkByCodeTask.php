<?php

declare(strict_types=1);

namespace App\Modules\Invite\Tasks;

use App\Modules\Invite\Models\InviteLink;
use App\Modules\Invite\Repositories\InviteLinkRepository;
use App\Tasks\BaseTask;

final class FindInviteLinkByCodeTask extends BaseTask
{
    public function __construct(
        private readonly InviteLinkRepository $repository,
    ) {
    }

    /**
     * С владельцем: по нему решается, работает ли ссылка
     */
    public function run(string $code): ?InviteLink
    {
        return $this->repository->findByCodeWithOwner($code);
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Invite\Actions;

use App\Actions\BaseAction;
use App\Modules\Invite\Exceptions\InviteLinkNotFoundException;
use App\Modules\Invite\Models\InviteLink;
use App\Modules\Invite\Tasks\FindInviteLinkByCodeTask;

final class ShowInviteLinkAction extends BaseAction
{
    public function __construct(
        private readonly FindInviteLinkByCodeTask $findInviteLinkByCodeTask,
    ) {
    }

    /**
     * @throws InviteLinkNotFoundException
     */
    public function run(string $code): InviteLink
    {
        $link = $this->findInviteLinkByCodeTask->run($code);

        if ($link === null || !$link->isUsable()) {
            throw new InviteLinkNotFoundException();
        }

        return $link;
    }
}

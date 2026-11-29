<?php

declare(strict_types=1);

namespace App\Modules\User\Actions;

use App\Actions\BaseAction;
use App\Modules\User\Models\User;
use App\Modules\User\Tasks\ListBannedUsersTask;
use Illuminate\Database\Eloquent\Collection;

final class ListBannedUsersAction extends BaseAction
{
    public function __construct(
        private readonly ListBannedUsersTask $listBannedUsersTask,
    ) {
    }

    /**
     * @return Collection<int, User>
     */
    public function run(): Collection
    {
        return $this->listBannedUsersTask->run();
    }
}

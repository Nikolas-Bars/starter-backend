<?php

declare(strict_types=1);

namespace App\Modules\User\Tasks;

use App\Modules\User\Models\User;
use App\Modules\User\Repositories\UserRepository;
use App\Tasks\BaseTask;
use Illuminate\Database\Eloquent\Collection;

final class ListBannedUsersTask extends BaseTask
{
    public function __construct(
        private readonly UserRepository $repository,
    ) {
    }

    /**
     * @return Collection<int, User>
     */
    public function run(): Collection
    {
        return $this->repository->listBanned();
    }
}

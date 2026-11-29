<?php

declare(strict_types=1);

namespace App\Modules\User\Tasks;

use App\Modules\User\Models\User;
use App\Modules\User\Repositories\UserRepository;
use App\Tasks\BaseTask;

final class SetUserBannedTask extends BaseTask
{
    public function __construct(
        private readonly UserRepository $repository,
    ) {
    }

    /**
     * @return bool Изменилось ли что-то
     */
    public function run(User $user, bool $banned): bool
    {
        return $this->repository->setBanned($user, $banned);
    }
}

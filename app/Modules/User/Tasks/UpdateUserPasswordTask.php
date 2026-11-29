<?php

declare(strict_types=1);

namespace App\Modules\User\Tasks;

use App\Modules\User\Models\User;
use App\Modules\User\Repositories\UserRepository;
use App\Tasks\BaseTask;

final class UpdateUserPasswordTask extends BaseTask
{
    public function __construct(
        private readonly UserRepository $repository,
    ) {
    }

    /**
     * @param string $password Открытым текстом — хэширует cast модели
     */
    public function run(User $user, string $password): void
    {
        $this->repository->updatePassword($user, $password);
    }
}

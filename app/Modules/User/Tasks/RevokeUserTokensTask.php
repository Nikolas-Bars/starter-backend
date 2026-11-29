<?php

declare(strict_types=1);

namespace App\Modules\User\Tasks;

use App\Modules\User\Models\User;
use App\Modules\User\Repositories\UserRepository;
use App\Tasks\BaseTask;

final class RevokeUserTokensTask extends BaseTask
{
    public function __construct(
        private readonly UserRepository $repository,
    ) {
    }

    /**
     * Выход на всех устройствах, кроме $exceptTokenId (вместе с токенами уходят и push-устройства)
     */
    public function run(User $user, ?int $exceptTokenId = null): void
    {
        $this->repository->deleteTokens($user, $exceptTokenId);
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\User\Actions;

use App\Actions\BaseAction;
use App\Modules\Call\Tasks\DisconnectUserTask;
use App\Modules\User\Exceptions\CannotResetRootPasswordException;
use App\Modules\User\Exceptions\UserNotFoundException;
use App\Modules\User\Models\User;
use App\Modules\User\Tasks\FindUserByIdTask;
use App\Modules\User\Tasks\GenerateTemporaryPasswordTask;
use App\Modules\User\Tasks\RevokeUserTokensTask;
use App\Modules\User\Tasks\UpdateUserPasswordTask;
use Illuminate\Support\Facades\DB;

final class ResetUserPasswordAction extends BaseAction
{
    public function __construct(
        private readonly FindUserByIdTask              $findUserByIdTask,
        private readonly GenerateTemporaryPasswordTask $generateTemporaryPasswordTask,
        private readonly UpdateUserPasswordTask        $updateUserPasswordTask,
        private readonly RevokeUserTokensTask          $revokeUserTokensTask,
        private readonly DisconnectUserTask            $disconnectUserTask,
    ) {
    }

    /**
     * Временный пароль: показывается администратору один раз, нигде не хранится открытым текстом.
     * Пользователь выходит на всех устройствах и входит уже с ним (потом меняет в профиле).
     *
     * @throws UserNotFoundException           Нет такого или это гость по ссылке
     * @throws CannotResetRootPasswordException
     * @return array{user: User, password: string}
     */
    public function run(User $admin, int $userId): array
    {
        $user = $this->findUserByIdTask->run($userId);

        if ($user === null || $user->isGuest()) {
            throw new UserNotFoundException();
        }

        // Себе и другому администратору — нельзя: иначе один администратор мог бы войти как другой
        if ($user->id === $admin->id || $user->isRoot()) {
            throw new CannotResetRootPasswordException();
        }

        $password = $this->generateTemporaryPasswordTask->run();

        DB::transaction(function () use ($user, $password): void {
            $this->updateUserPasswordTask->run($user, $password);
            $this->revokeUserTokensTask->run($user, RevokeUserTokensTask::REASON_PASSWORD_RESET);
        });

        $this->disconnectUserTask->run($user->id);

        return ['user' => $user, 'password' => $password];
    }
}

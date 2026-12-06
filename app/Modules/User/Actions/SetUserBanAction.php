<?php

declare(strict_types=1);

namespace App\Modules\User\Actions;

use App\Actions\BaseAction;
use App\Modules\Call\Tasks\DisconnectUserTask;
use App\Modules\User\Exceptions\CannotBanRootException;
use App\Modules\User\Exceptions\UserNotFoundException;
use App\Modules\User\Models\User;
use App\Modules\User\Tasks\FindUserByIdTask;
use App\Modules\User\Tasks\RevokeUserTokensTask;
use App\Modules\User\Tasks\SetUserBannedTask;
use Illuminate\Support\Facades\DB;

final class SetUserBanAction extends BaseAction
{
    public function __construct(
        private readonly FindUserByIdTask     $findUserByIdTask,
        private readonly SetUserBannedTask    $setUserBannedTask,
        private readonly RevokeUserTokensTask $revokeUserTokensTask,
        private readonly DisconnectUserTask   $disconnectUserTask,
    ) {
    }

    /**
     * Бан: флаг, выход на всех устройствах и закрытие открытых сокетов. Чаты, сообщения, файлы,
     * доступ к VPN не трогаются — после разбана человек входит заново и видит всё как было.
     *
     * @throws UserNotFoundException
     * @throws CannotBanRootException Администратора (и себя) не банят — иначе можно запереть всех
     */
    public function run(User $admin, int $userId, bool $banned): User
    {
        $user = $this->findUserByIdTask->run($userId);

        if ($user === null) {
            throw new UserNotFoundException();
        }

        if ($banned && ($user->id === $admin->id || $user->isRoot())) {
            throw new CannotBanRootException();
        }

        DB::transaction(function () use ($user, $banned): void {
            $this->setUserBannedTask->run($user, $banned);

            if ($banned) {
                // И при повторном бане: вдруг флаг ставили руками в базе, а сессии остались
                $this->revokeUserTokensTask->run($user, RevokeUserTokensTask::REASON_BAN);
            }
        });

        if ($banned) {
            $this->disconnectUserTask->run($user->id);
        }

        return $user;
    }
}

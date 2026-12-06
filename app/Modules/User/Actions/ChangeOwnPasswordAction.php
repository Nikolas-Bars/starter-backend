<?php

declare(strict_types=1);

namespace App\Modules\User\Actions;

use App\Actions\BaseAction;
use App\Modules\Auth\Tasks\VerifyPasswordTask;
use App\Modules\Call\Tasks\DisconnectUserTask;
use App\Modules\User\Exceptions\WrongCurrentPasswordException;
use App\Modules\User\Models\User;
use App\Modules\User\Tasks\RevokeUserTokensTask;
use App\Modules\User\Tasks\UpdateUserPasswordTask;
use Illuminate\Support\Facades\DB;

final class ChangeOwnPasswordAction extends BaseAction
{
    public function __construct(
        private readonly VerifyPasswordTask     $verifyPasswordTask,
        private readonly UpdateUserPasswordTask $updateUserPasswordTask,
        private readonly RevokeUserTokensTask   $revokeUserTokensTask,
        private readonly DisconnectUserTask     $disconnectUserTask,
    ) {
    }

    /**
     * Новый пароль; остальные устройства выходят (и их открытые сокеты), текущее остаётся в системе.
     *
     * @throws WrongCurrentPasswordException
     */
    public function run(User $user, string $currentPassword, string $newPassword): void
    {
        if (!$this->verifyPasswordTask->run($user, $currentPassword)) {
            throw new WrongCurrentPasswordException();
        }

        $currentTokenId = $user->currentAccessToken()->getKey();

        DB::transaction(function () use ($user, $newPassword, $currentTokenId): void {
            $this->updateUserPasswordTask->run($user, $newPassword);
            $this->revokeUserTokensTask->run($user, RevokeUserTokensTask::REASON_PASSWORD_CHANGED, exceptTokenId: \is_int($currentTokenId) ? $currentTokenId : null);
        });

        // Открытые сокеты других устройств живут без токена: пусть переподключатся и упрутся в 401
        $this->disconnectUserTask->run($user->id, reconnect: true);
    }
}

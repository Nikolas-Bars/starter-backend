<?php

declare(strict_types=1);

namespace App\Modules\Auth\Actions;

use App\Actions\BaseAction;
use App\Modules\Auth\DTO\AuthTokenDTO;
use App\Modules\Auth\DTO\RegisterDTO;
use App\Modules\Auth\Tasks\IssueAccessTokenTask;
use App\Modules\Invite\Exceptions\InvalidInviteCodeException;
use App\Modules\Invite\Tasks\FindInviteLinkByCodeTask;
use App\Modules\User\DTO\UserStoreDTO;
use App\Modules\User\Tasks\CreateUserTask;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;

final class RegisterAction extends BaseAction
{
    public function __construct(
        private readonly CreateUserTask           $createUserTask,
        private readonly IssueAccessTokenTask     $issueAccessTokenTask,
        private readonly FindInviteLinkByCodeTask $findInviteLinkByCodeTask,
    ) {
    }

    /**
     * Создаёт пользователя и сразу выдаёт токен — после регистрации клиент уже авторизован.
     * Язык интерфейса — тот, на котором пришёл запрос (SetLocale).
     * Только по приглашению: код должен быть действующим, а его владелец — не заблокирован.
     *
     * @throws InvalidInviteCodeException
     */
    public function run(RegisterDTO $dto, string $deviceName): AuthTokenDTO
    {
        $invite = $this->findInviteLinkByCodeTask->run($dto->invite_code);

        if ($invite === null || !$invite->isUsable()) {
            throw new InvalidInviteCodeException();
        }

        return DB::transaction(function () use ($dto, $deviceName, $invite): AuthTokenDTO {
            $user = $this->createUserTask->run(new UserStoreDTO(
                name: $dto->name,
                username: $dto->username,
                email: $dto->email,
                password: $dto->password,
                locale: App::getLocale(),
                invited_by_id: $invite->user_id,
            ));

            return $this->issueAccessTokenTask->run($user, $deviceName);
        });
    }
}

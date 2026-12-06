<?php

declare(strict_types=1);

namespace App\Modules\Auth\Tasks;

use App\Modules\Auth\Repositories\AccessTokenRepository;
use App\Modules\EventLog\DTO\EventDTO;
use App\Modules\EventLog\Tasks\DescribeAuthFailureTask;
use App\Modules\EventLog\Tasks\RecordEventTask;
use App\Tasks\BaseTask;
use Laravel\Sanctum\PersonalAccessToken;

final class RevokeAccessTokenTask extends BaseTask
{
    public function __construct(
        private readonly AccessTokenRepository $repository,
        private readonly RecordEventTask       $recordEventTask,
    ) {
    }

    /**
     * Выход с этого устройства (кнопка «Выйти»)
     */
    public function run(PersonalAccessToken $token): void
    {
        $this->repository->revoke($token);

        $this->recordEventTask->run(new EventDTO(
            source: EventDTO::SOURCE_SERVER,
            event: DescribeAuthFailureTask::EVENT_TOKEN_REVOKED,
            context: ['reason' => 'logout'],
            userId: $token->tokenable_id,
            tokenId: $token->id,
        ));
    }
}

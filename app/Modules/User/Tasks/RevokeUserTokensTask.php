<?php

declare(strict_types=1);

namespace App\Modules\User\Tasks;

use App\Modules\EventLog\DTO\EventDTO;
use App\Modules\EventLog\Tasks\DescribeAuthFailureTask;
use App\Modules\EventLog\Tasks\RecordEventsTask;
use App\Modules\User\Models\User;
use App\Modules\User\Repositories\UserRepository;
use App\Tasks\BaseTask;

final class RevokeUserTokensTask extends BaseTask
{
    public const REASON_BAN = 'ban';

    public const REASON_PASSWORD_CHANGED = 'password_changed';

    public const REASON_PASSWORD_RESET = 'password_reset';

    public function __construct(
        private readonly UserRepository   $repository,
        private readonly RecordEventsTask $recordEventsTask,
    ) {
    }

    /**
     * Выход на всех устройствах, кроме $exceptTokenId (вместе с токенами уходят и push-устройства).
     * Каждый отозванный токен — событие в журнале: по нему потом видно, почему устройство получило 401.
     *
     * @param string $reason REASON_*
     */
    public function run(User $user, string $reason, ?int $exceptTokenId = null): void
    {
        $tokenIds = $this->repository->tokenIds($user, $exceptTokenId);

        $this->repository->deleteTokens($user, $exceptTokenId);

        $this->recordEventsTask->run(\array_map(static fn(int $tokenId): EventDTO => new EventDTO(
            source: EventDTO::SOURCE_SERVER,
            event: DescribeAuthFailureTask::EVENT_TOKEN_REVOKED,
            level: EventDTO::LEVEL_WARN,
            context: ['reason' => $reason],
            userId: $user->id,
            tokenId: $tokenId,
        ), $tokenIds));
    }
}

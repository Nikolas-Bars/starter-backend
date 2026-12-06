<?php

declare(strict_types=1);

namespace App\Modules\Auth\Tasks;

use App\Modules\Auth\DTO\AuthTokenDTO;
use App\Modules\Auth\Repositories\AccessTokenRepository;
use App\Modules\EventLog\DTO\EventDTO;
use App\Modules\EventLog\Tasks\DescribeAuthFailureTask;
use App\Modules\EventLog\Tasks\RecordEventTask;
use App\Modules\User\Models\User;
use App\Services\ClientInfo;
use App\Tasks\BaseTask;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;

final class IssueAccessTokenTask extends BaseTask
{
    public function __construct(
        private readonly AccessTokenRepository $repository,
        private readonly RecordEventTask       $recordEventTask,
    ) {
    }

    /**
     * @param int|null $ttlMinutes Срок жизни этого токена (гость); без него — sanctum.idle_expiration, и он продлевается при использовании
     */
    public function run(User $user, string $deviceName, ?int $ttlMinutes = null): AuthTokenDTO
    {
        $expiresAt = $ttlMinutes === null ? $this->expiresAt() : Date::now()->addMinutes($ttlMinutes);
        $token     = $this->repository->issue($user, $deviceName, $expiresAt);

        $client = ClientInfo::fromRequest(request());

        // По этой записи журнал потом объясняет 401: токен истёк или его отозвали
        $this->recordEventTask->run(new EventDTO(
            source: EventDTO::SOURCE_SERVER,
            event: DescribeAuthFailureTask::EVENT_TOKEN_ISSUED,
            context: ['name' => $deviceName, 'expires_at' => $expiresAt?->toIso8601String()],
            userId: $user->id,
            deviceId: $client->deviceId,
            tokenId: $token->accessToken->id,
            appVersion: $client->appVersion,
            ip: request()->ip(),
        ));

        return new AuthTokenDTO(
            access_token: $token->plainTextToken,
            expires_at: $expiresAt,
            user: $user,
        );
    }

    private function expiresAt(): ?Carbon
    {
        $minutes = config('sanctum.idle_expiration');

        return \is_int($minutes) && $minutes > 0 ? Date::now()->addMinutes($minutes) : null;
    }
}

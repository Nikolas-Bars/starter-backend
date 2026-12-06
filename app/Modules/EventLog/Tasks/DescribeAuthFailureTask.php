<?php

declare(strict_types=1);

namespace App\Modules\EventLog\Tasks;

use App\Modules\Auth\Repositories\AccessTokenRepository;
use App\Modules\EventLog\Models\EventLog;
use App\Modules\EventLog\Repositories\EventLogRepository;
use App\Modules\User\Models\User;
use App\Tasks\BaseTask;
use Illuminate\Support\Facades\Date;
use Laravel\Sanctum\PersonalAccessToken;

final class DescribeAuthFailureTask extends BaseTask
{
    public const EVENT_TOKEN_ISSUED = 'auth.token_issued';

    public const EVENT_TOKEN_REVOKED = 'auth.token_revoked';

    public function __construct(
        private readonly AccessTokenRepository $accessTokenRepository,
        private readonly EventLogRepository    $eventLogRepository,
    ) {
    }

    /**
     * Почему сервер ответил 401: нет токена, отозван (выход, бан, смена или сброс пароля), истёк,
     * пользователь заблокирован. Ищет и самого пользователя, если токен ещё можно узнать.
     *
     * @return array{reason: string, token_id: int|null, user_id: int|null, details: array<string, mixed>}
     */
    public function run(?string $bearer): array
    {
        if ($bearer === null || $bearer === '') {
            return self::result('no_token');
        }

        $separator = \strpos($bearer, '|');

        if ($separator === false || !\ctype_digit(\substr($bearer, 0, $separator))) {
            return self::result('malformed_token');
        }

        $tokenId = (int)\substr($bearer, 0, $separator);
        $token   = $this->accessTokenRepository->findById($tokenId);

        if ($token instanceof PersonalAccessToken) {
            return $this->describeExisting($token, \substr($bearer, $separator + 1));
        }

        // Токена в базе нет: его отозвали или удалили истёкшим (sanctum:prune-expired). Смотрим журнал
        $revoked = $this->eventLogRepository->latestForToken($tokenId, self::EVENT_TOKEN_REVOKED);

        if ($revoked !== null) {
            return self::result('token_revoked', $tokenId, $revoked->user_id, [
                'revoked_at'     => $revoked->occurred_at->toIso8601String(),
                'revoked_reason' => self::stringFrom($revoked, 'reason'),
            ]);
        }

        // Истёкшие токены лежат в базе ещё 30 дней (sanctum:prune-expired --hours=720), так что
        // «не найден» — давно истёкший или неизвестный токен. Пользователя ищем по записи о выдаче
        $issued = $this->eventLogRepository->latestForToken($tokenId, self::EVENT_TOKEN_ISSUED);

        if ($issued !== null) {
            return self::result('token_not_found', $tokenId, $issued->user_id, [
                'issued_at' => $issued->occurred_at->toIso8601String(),
            ]);
        }

        return self::result('token_not_found', $tokenId);
    }

    /**
     * @return array{reason: string, token_id: int|null, user_id: int|null, details: array<string, mixed>}
     */
    private function describeExisting(PersonalAccessToken $token, string $secret): array
    {
        $tokenId = $token->id;
        $userId  = $token->tokenable_id;

        if (!\hash_equals($token->token, \hash('sha256', $secret))) {
            return self::result('token_mismatch', $tokenId, $userId);
        }

        $details = [
            'issued_at'  => $token->created_at?->toIso8601String(),
            'expires_at' => $token->expires_at?->toIso8601String(),
        ];

        $minutes         = config('sanctum.expiration');
        $expiredByConfig = \is_int($minutes) && $token->created_at !== null && $token->created_at->lte(Date::now()->subMinutes($minutes));

        if ($expiredByConfig || ($token->expires_at !== null && $token->expires_at->isPast())) {
            return self::result('token_expired', $tokenId, $userId, $details);
        }

        $user = $token->tokenable;

        if ($user instanceof User && $user->is_banned) {
            return self::result('user_banned', $tokenId, $userId, $details);
        }

        return self::result('unknown', $tokenId, $userId, $details);
    }

    private static function stringFrom(EventLog $event, string $key): ?string
    {
        $value = $event->context[$key] ?? null;

        return \is_string($value) ? $value : null;
    }

    /**
     * @param array<string, mixed> $details
     *
     * @return array{reason: string, token_id: int|null, user_id: int|null, details: array<string, mixed>}
     */
    private static function result(string $reason, ?int $tokenId = null, ?int $userId = null, array $details = []): array
    {
        return ['reason' => $reason, 'token_id' => $tokenId, 'user_id' => $userId, 'details' => $details];
    }
}

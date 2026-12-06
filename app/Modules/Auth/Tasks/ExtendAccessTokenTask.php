<?php

declare(strict_types=1);

namespace App\Modules\Auth\Tasks;

use App\Modules\Auth\Repositories\AccessTokenRepository;
use App\Modules\User\Models\User;
use App\Tasks\BaseTask;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Date;
use Laravel\Sanctum\PersonalAccessToken;

final class ExtendAccessTokenTask extends BaseTask
{
    /**
     * Продлеваем не чаще раза в сутки: иначе запись в базу на каждый запрос
     */
    private const MIN_STEP_MINUTES = 24 * 60;

    public function __construct(
        private readonly AccessTokenRepository $repository,
    ) {
    }

    /**
     * Вход живёт sanctum.idle_expiration без использования: каждый запрос отодвигает срок.
     * Гостей (у их токена свой короткий срок) и токены без срока не трогаем.
     *
     * @return bool Продлили ли
     */
    public function run(User $user, PersonalAccessToken $token): bool
    {
        $minutes = Config::integer('sanctum.idle_expiration');

        if ($minutes <= 0 || $user->isGuest() || $token->expires_at === null || $token->expires_at->isPast()) {
            return false;
        }

        $target = Date::now()->addMinutes($minutes);

        if ($token->expires_at->copy()->addMinutes(self::MIN_STEP_MINUTES)->gt($target)) {
            return false;
        }

        $this->repository->extend($token, $target);

        return true;
    }
}

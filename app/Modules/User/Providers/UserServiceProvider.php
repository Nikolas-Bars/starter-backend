<?php

declare(strict_types=1);

namespace App\Modules\User\Providers;

use App\Modules\User\Models\User;
use App\Providers\LoadModuleProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

final class UserServiceProvider extends LoadModuleProvider
{
    /**
     * Подбор текущего пароля по украденному токену: не больше 5 попыток в минуту
     */
    private const PASSWORD_CHANGES_PER_MINUTE = 5;

    public function boot(): void
    {
        parent::boot();

        RateLimiter::for('password-change', static fn(Request $request): Limit => Limit::perMinute(self::PASSWORD_CHANGES_PER_MINUTE)
            ->by($request->user() instanceof User ? 'user:' . $request->user()->id : 'ip:' . $request->ip()));
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Invite\Providers;

use App\Providers\LoadModuleProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

final class InviteServiceProvider extends LoadModuleProvider
{
    private const SHOW_ATTEMPTS_PER_MINUTE = 30;

    public function boot(): void
    {
        parent::boot();

        // Публичная проверка кода: ограничиваем, чтобы коды нельзя было перебирать
        RateLimiter::for('invite-show', static fn(Request $request): Limit => Limit::perMinute(self::SHOW_ATTEMPTS_PER_MINUTE)
            ->by((string)$request->ip()));
    }
}

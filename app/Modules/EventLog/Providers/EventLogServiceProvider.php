<?php

declare(strict_types=1);

namespace App\Modules\EventLog\Providers;

use App\Providers\LoadModuleProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\RateLimiter;

final class EventLogServiceProvider extends LoadModuleProvider
{
    public function boot(): void
    {
        parent::boot();

        // Журнал принимается и без входа: ограничиваем по IP и устройству (у семьи на общем VPN один IP)
        // и отдельно по IP целиком — чтобы перебором device_id не обойти
        RateLimiter::for('client-events', static fn(Request $request): array => [
            Limit::perMinute(Config::integer('event_log.client_batches_per_minute'))
                ->by('device:' . $request->ip() . '|' . $request->string('device_id')->limit(64)->toString()),
            Limit::perMinute(Config::integer('event_log.client_batches_per_minute') * 10)
                ->by('ip:' . $request->ip()),
        ]);
    }
}

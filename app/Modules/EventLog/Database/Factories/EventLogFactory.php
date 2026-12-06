<?php

declare(strict_types=1);

namespace App\Modules\EventLog\Database\Factories;

use App\Modules\EventLog\Models\EventLog;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Date;

/**
 * @extends Factory<EventLog>
 */
final class EventLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'occurred_at' => Date::now(),
            'source'      => 'server',
            'event'       => 'http',
            'level'       => 'info',
            'context'     => ['method' => 'GET', 'path' => '/api/auth/me', 'status' => 200],
        ];
    }
}

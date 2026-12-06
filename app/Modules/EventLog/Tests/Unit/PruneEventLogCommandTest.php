<?php

declare(strict_types=1);

namespace App\Modules\EventLog\Tests\Unit;

use App\Modules\EventLog\Models\EventLog;
use Illuminate\Support\Facades\Date;
use Tests\TestCase;

final class PruneEventLogCommandTest extends TestCase
{
    public function testDeletesEventsOlderThanRetention(): void
    {
        $old   = EventLog::factory()->create(['occurred_at' => Date::now()->subDays(31)]);
        $fresh = EventLog::factory()->create(['occurred_at' => Date::now()->subDays(29)]);

        $this->artisan('event-log:prune')->assertSuccessful();

        self::assertFalse(EventLog::query()->whereKey($old->id)->exists());
        self::assertTrue(EventLog::query()->whereKey($fresh->id)->exists());
    }
}

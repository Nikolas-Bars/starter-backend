<?php

declare(strict_types=1);

namespace App\Modules\EventLog\Console\Commands;

use App\Modules\EventLog\Actions\PruneEventLogAction;
use Illuminate\Console\Command;

final class PruneEventLogCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'event-log:prune';

    /**
     * @var string
     */
    protected $description = 'Удаляет из журнала событий всё старше EVENT_LOG_RETENTION_DAYS дней';

    public function handle(PruneEventLogAction $action): int
    {
        $this->components->info(\sprintf('Удалено событий: %d', $action->run()));

        return self::SUCCESS;
    }
}

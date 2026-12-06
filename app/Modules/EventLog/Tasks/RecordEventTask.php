<?php

declare(strict_types=1);

namespace App\Modules\EventLog\Tasks;

use App\Modules\EventLog\DTO\EventDTO;
use App\Tasks\BaseTask;

final class RecordEventTask extends BaseTask
{
    public function __construct(
        private readonly RecordEventsTask $recordEventsTask,
    ) {
    }

    /**
     * Одно событие в журнал; никогда не бросает исключений.
     */
    public function run(EventDTO $event): void
    {
        $this->recordEventsTask->run([$event]);
    }
}

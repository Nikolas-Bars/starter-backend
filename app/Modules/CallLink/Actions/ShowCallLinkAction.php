<?php

declare(strict_types=1);

namespace App\Modules\CallLink\Actions;

use App\Actions\BaseAction;
use App\Modules\CallLink\Exceptions\CallLinkNotFoundException;
use App\Modules\CallLink\Models\CallLink;
use App\Modules\CallLink\Tasks\FindCallLinkByCodeTask;

final class ShowCallLinkAction extends BaseAction
{
    public function __construct(
        private readonly FindCallLinkByCodeTask $findCallLinkByCodeTask,
    ) {
    }

    /**
     * @throws CallLinkNotFoundException
     */
    public function run(string $code): CallLink
    {
        return $this->findUsableLink($code);
    }

    /**
     * Ссылка заблокированного не работает: ни показать его, ни создать по ней гостя
     *
     * @throws CallLinkNotFoundException
     */
    private function findUsableLink(string $code): CallLink
    {
        $link = $this->findCallLinkByCodeTask->run($code);

        if ($link === null || $link->owner->is_banned) {
            throw new CallLinkNotFoundException();
        }

        return $link;
    }
}

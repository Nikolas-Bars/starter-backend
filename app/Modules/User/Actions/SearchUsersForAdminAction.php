<?php

declare(strict_types=1);

namespace App\Modules\User\Actions;

use App\Actions\BaseAction;
use App\Modules\User\DTO\ListUsersDTO;
use App\Modules\User\Models\User;
use App\Modules\User\Tasks\SearchUsersForAdminTask;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class SearchUsersForAdminAction extends BaseAction
{
    public function __construct(
        private readonly SearchUsersForAdminTask $searchUsersForAdminTask,
    ) {
    }

    /**
     * @return LengthAwarePaginator<int, User>
     */
    public function run(ListUsersDTO $dto): LengthAwarePaginator
    {
        return $this->searchUsersForAdminTask->run($dto);
    }
}

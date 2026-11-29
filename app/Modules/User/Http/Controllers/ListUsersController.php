<?php

declare(strict_types=1);

namespace App\Modules\User\Http\Controllers;

use App\Http\Controllers\BaseController;
use App\Modules\User\Actions\ListUsersAction;
use App\Modules\User\Http\Requests\ListUsersRequest;
use App\Modules\User\Http\Resources\AdminUserResource;
use App\Modules\User\Http\Resources\UserResource;
use App\Modules\User\Models\User;
use App\Services\ApiResponder;
use App\Services\Translator;
use Illuminate\Http\JsonResponse;
use Spatie\RouteAttributes\Attributes\Get;

/**
 * @OA\Get(
 *     path="/api/users",
 *     summary="Список пользователей",
 *     description="Все пользователи, кроме текущего и гостей по ссылкам, по алфавиту. По 20 на страницу. Гостям недоступно. Администратору (users.is_root) поиск идёт ещё и по email, а элементы — AdminUserResource (с email).",
 *     tags={"Пользователи"},
 *     security={{"sanctum": {}}},
 *     @OA\Parameter(ref="#/components/parameters/ListUsersRequest.search"),
 *     @OA\Parameter(name="page", in="query", required=false, @OA\Schema(type="integer", minimum=1, example=1)),
 *     @OA\Response(
 *         response=200,
 *         description="Страница списка",
 *         @OA\JsonContent(
 *             type="object",
 *             @OA\Property(property="status", type="string", example="success"),
 *             @OA\Property(property="message", type="string", example="Список пользователей."),
 *             @OA\Property(
 *                 property="data",
 *                 type="object",
 *                 @OA\Property(property="items", type="array", @OA\Items(ref="#/components/schemas/UserResource"), description="Администратору — AdminUserResource"),
 *                 @OA\Property(property="meta", ref="#/components/schemas/PaginationMeta")
 *             ),
 *             @OA\Property(property="errors", type="object", example={})
 *         )
 *     ),
 *     @OA\Response(response=401, ref="#/components/responses/Unauthorized"),
 *     @OA\Response(response=403, ref="#/components/responses/User.GuestNotAllowedException"),
 *     @OA\Response(response=422, ref="#/components/responses/ValidationError")
 * )
 */
final class ListUsersController extends BaseController
{
    #[Get('users', middleware: ['auth:sanctum', 'not_guest'])]
    public function __invoke(ListUsersRequest $request, ListUsersAction $action): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return ApiResponder::paginated(
            $action->run($user, $request->toDTO()),
            $user->isRoot() ? AdminUserResource::class : UserResource::class,
            Translator::get('messages.user.list'),
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\User\Http\Controllers;

use App\Http\Controllers\BaseController;
use App\Modules\User\Actions\SearchUsersForAdminAction;
use App\Modules\User\Http\Requests\ListUsersRequest;
use App\Modules\User\Http\Resources\AdminUserResource;
use App\Services\ApiResponder;
use App\Services\Translator;
use Illuminate\Http\JsonResponse;
use Spatie\RouteAttributes\Attributes\Get;

/**
 * @OA\Get(
 *     path="/api/admin/users",
 *     summary="Пользователи для администратора",
 *     description="Только администратору (users.is_root). Все, кроме гостей по ссылкам, включая самого администратора, по алфавиту; поиск по части ника, email или имени. С email и is_banned. По 20 на страницу.",
 *     tags={"Администратор"},
 *     security={{"sanctum": {}}},
 *     @OA\Parameter(ref="#/components/parameters/ListUsersRequest.search"),
 *     @OA\Parameter(name="page", in="query", required=false, @OA\Schema(type="integer", minimum=1, example=1)),
 *     @OA\Response(
 *         response=200,
 *         description="Страница пользователей",
 *         @OA\JsonContent(
 *             type="object",
 *             @OA\Property(property="status", type="string", example="success"),
 *             @OA\Property(property="message", type="string", example="Список пользователей."),
 *             @OA\Property(property="data", type="object",
 *                 @OA\Property(property="items", type="array", @OA\Items(ref="#/components/schemas/AdminUserResource")),
 *                 @OA\Property(property="meta", ref="#/components/schemas/PaginationMeta")
 *             ),
 *             @OA\Property(property="errors", type="object", example={})
 *         )
 *     ),
 *     @OA\Response(response=401, ref="#/components/responses/Unauthorized"),
 *     @OA\Response(response=403, ref="#/components/responses/User.RootOnlyException")
 * )
 */
final class SearchUsersForAdminController extends BaseController
{
    #[Get('admin/users', middleware: ['auth:sanctum', 'root'])]
    public function __invoke(ListUsersRequest $request, SearchUsersForAdminAction $action): JsonResponse
    {
        return ApiResponder::paginated($action->run($request->toDTO()), AdminUserResource::class, Translator::get('messages.user.list'));
    }
}

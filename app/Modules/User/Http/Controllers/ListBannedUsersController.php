<?php

declare(strict_types=1);

namespace App\Modules\User\Http\Controllers;

use App\Http\Controllers\BaseController;
use App\Modules\User\Actions\ListBannedUsersAction;
use App\Modules\User\Http\Resources\AdminUserResource;
use App\Services\ApiResponder;
use App\Services\Translator;
use Illuminate\Http\JsonResponse;
use Spatie\RouteAttributes\Attributes\Get;

/**
 * @OA\Get(
 *     path="/api/admin/users/banned",
 *     summary="Заблокированные пользователи",
 *     description="Только администратору (users.is_root), по алфавиту.",
 *     tags={"Администратор"},
 *     security={{"sanctum": {}}},
 *     @OA\Response(
 *         response=200,
 *         description="Список",
 *         @OA\JsonContent(
 *             type="object",
 *             @OA\Property(property="status", type="string", example="success"),
 *             @OA\Property(property="message", type="string", example="Заблокированные пользователи."),
 *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/AdminUserResource")),
 *             @OA\Property(property="errors", type="object", example={})
 *         )
 *     ),
 *     @OA\Response(response=401, ref="#/components/responses/Unauthorized"),
 *     @OA\Response(response=403, ref="#/components/responses/User.RootOnlyException")
 * )
 */
final class ListBannedUsersController extends BaseController
{
    #[Get('admin/users/banned', middleware: ['auth:sanctum', 'root'])]
    public function __invoke(ListBannedUsersAction $action): JsonResponse
    {
        return ApiResponder::ok(AdminUserResource::collection($action->run()), Translator::get('messages.user.banned_list'));
    }
}

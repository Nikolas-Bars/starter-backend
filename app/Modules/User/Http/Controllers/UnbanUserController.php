<?php

declare(strict_types=1);

namespace App\Modules\User\Http\Controllers;

use App\Http\Controllers\BaseController;
use App\Modules\User\Actions\SetUserBanAction;
use App\Modules\User\Http\Resources\AdminUserResource;
use App\Modules\User\Models\User;
use App\Services\ApiResponder;
use App\Services\Translator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\RouteAttributes\Attributes\Delete;
use Spatie\RouteAttributes\Attributes\WhereNumber;

/**
 * @OA\Delete(
 *     path="/api/admin/users/{userId}/ban",
 *     summary="Разблокировать пользователя",
 *     description="Только администратору (users.is_root). Пользователь снова может войти и видит всё как было. Если блокировки не было — ничего не меняет.",
 *     tags={"Администратор"},
 *     security={{"sanctum": {}}},
 *     @OA\Parameter(name="userId", in="path", required=true, @OA\Schema(type="integer", example=42)),
 *     @OA\Response(
 *         response=200,
 *         description="Пользователь после разбана",
 *         @OA\JsonContent(
 *             type="object",
 *             @OA\Property(property="status", type="string", example="success"),
 *             @OA\Property(property="message", type="string", example="Пользователь разблокирован."),
 *             @OA\Property(property="data", ref="#/components/schemas/AdminUserResource"),
 *             @OA\Property(property="errors", type="object", example={})
 *         )
 *     ),
 *     @OA\Response(response=401, ref="#/components/responses/Unauthorized"),
 *     @OA\Response(response=403, ref="#/components/responses/User.RootOnlyException"),
 *     @OA\Response(response=404, ref="#/components/responses/User.UserNotFoundException")
 * )
 */
final class UnbanUserController extends BaseController
{
    #[Delete('admin/users/{userId}/ban', middleware: ['auth:sanctum', 'root'])]
    #[WhereNumber('userId')]
    public function __invoke(int $userId, Request $request, SetUserBanAction $action): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        return ApiResponder::ok(
            AdminUserResource::make($action->run($admin, $userId, banned: false)),
            Translator::get('messages.user.unbanned'),
        );
    }
}

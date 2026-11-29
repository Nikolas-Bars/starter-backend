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
use Spatie\RouteAttributes\Attributes\Put;
use Spatie\RouteAttributes\Attributes\WhereNumber;

/**
 * @OA\Put(
 *     path="/api/admin/users/{userId}/ban",
 *     summary="Заблокировать пользователя",
 *     description="Только администратору (users.is_root). Выход на всех устройствах, открытые сокеты закрываются (код 4401), войти больше нельзя (403 User.UserBannedException). Чаты, сообщения, файлы и доступ к VPN не удаляются — после разбана всё на месте. Администратора и себя заблокировать нельзя.",
 *     tags={"Администратор"},
 *     security={{"sanctum": {}}},
 *     @OA\Parameter(name="userId", in="path", required=true, @OA\Schema(type="integer", example=42)),
 *     @OA\Response(
 *         response=200,
 *         description="Пользователь после бана",
 *         @OA\JsonContent(
 *             type="object",
 *             @OA\Property(property="status", type="string", example="success"),
 *             @OA\Property(property="message", type="string", example="Пользователь заблокирован."),
 *             @OA\Property(property="data", ref="#/components/schemas/AdminUserResource"),
 *             @OA\Property(property="errors", type="object", example={})
 *         )
 *     ),
 *     @OA\Response(response=401, ref="#/components/responses/Unauthorized"),
 *     @OA\Response(response=403, ref="#/components/responses/User.RootOnlyException"),
 *     @OA\Response(response=404, ref="#/components/responses/User.UserNotFoundException"),
 *     @OA\Response(response=422, ref="#/components/responses/User.CannotBanRootException")
 * )
 */
final class BanUserController extends BaseController
{
    #[Put('admin/users/{userId}/ban', middleware: ['auth:sanctum', 'root'])]
    #[WhereNumber('userId')]
    public function __invoke(int $userId, Request $request, SetUserBanAction $action): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        return ApiResponder::ok(
            AdminUserResource::make($action->run($admin, $userId, banned: true)),
            Translator::get('messages.user.banned'),
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\User\Http\Controllers;

use App\Http\Controllers\BaseController;
use App\Modules\User\Actions\ResetUserPasswordAction;
use App\Modules\User\Http\Resources\AdminUserResource;
use App\Modules\User\Models\User;
use App\Services\ApiResponder;
use App\Services\Translator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\RouteAttributes\Attributes\Post;
use Spatie\RouteAttributes\Attributes\WhereNumber;

/**
 * @OA\Post(
 *     path="/api/admin/users/{userId}/password",
 *     summary="Сбросить пароль пользователю",
 *     description="Только администратору (users.is_root). Выдаёт временный пароль — он есть только в этом ответе, администратор передаёт его человеку. Пользователь выходит на всех устройствах. Себе — нельзя (для этого смена пароля в профиле).",
 *     tags={"Администратор"},
 *     security={{"sanctum": {}}},
 *     @OA\Parameter(name="userId", in="path", required=true, @OA\Schema(type="integer", example=42)),
 *     @OA\Response(
 *         response=200,
 *         description="Временный пароль",
 *         @OA\JsonContent(
 *             type="object",
 *             @OA\Property(property="status", type="string", example="success"),
 *             @OA\Property(property="message", type="string", example="Временный пароль готов. Передайте его пользователю."),
 *             @OA\Property(property="data", type="object",
 *                 @OA\Property(property="user", ref="#/components/schemas/AdminUserResource"),
 *                 @OA\Property(property="password", type="string", example="Kx7m-Pq4t-9vWz")
 *             ),
 *             @OA\Property(property="errors", type="object", example={})
 *         )
 *     ),
 *     @OA\Response(response=401, ref="#/components/responses/Unauthorized"),
 *     @OA\Response(response=403, ref="#/components/responses/User.RootOnlyException"),
 *     @OA\Response(response=404, ref="#/components/responses/User.UserNotFoundException"),
 *     @OA\Response(response=422, ref="#/components/responses/User.CannotResetOwnPasswordException")
 * )
 */
final class ResetUserPasswordController extends BaseController
{
    #[Post('admin/users/{userId}/password', middleware: ['auth:sanctum', 'root'])]
    #[WhereNumber('userId')]
    public function __invoke(int $userId, Request $request, ResetUserPasswordAction $action): JsonResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        ['user' => $user, 'password' => $password] = $action->run($admin, $userId);

        return ApiResponder::ok(
            ['user' => AdminUserResource::make($user), 'password' => $password],
            Translator::get('messages.user.password_reset'),
        );
    }
}

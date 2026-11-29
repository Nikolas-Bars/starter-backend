<?php

declare(strict_types=1);

namespace App\Modules\User\Http\Controllers;

use App\Http\Controllers\BaseController;
use App\Modules\User\Actions\ChangeOwnPasswordAction;
use App\Modules\User\Http\Requests\ChangePasswordRequest;
use App\Modules\User\Models\User;
use App\Services\ApiResponder;
use App\Services\Translator;
use Illuminate\Http\JsonResponse;
use Spatie\RouteAttributes\Attributes\Put;

/**
 * @OA\Put(
 *     path="/api/profile/password",
 *     summary="Сменить свой пароль",
 *     description="Нужен текущий пароль. Остальные устройства выходят из аккаунта (их сокеты переподключаются и получают 401), это — остаётся. Не чаще 5 раз в минуту. Гостям недоступно.",
 *     tags={"Профиль"},
 *     security={{"sanctum": {}}},
 *     @OA\RequestBody(required=true, @OA\JsonContent(ref="#/components/schemas/ChangePasswordRequest")),
 *     @OA\Response(
 *         response=200,
 *         description="Пароль изменён",
 *         @OA\JsonContent(
 *             type="object",
 *             @OA\Property(property="status", type="string", example="success"),
 *             @OA\Property(property="message", type="string", example="Пароль изменён."),
 *             @OA\Property(property="data", type="object", nullable=true, example=null),
 *             @OA\Property(property="errors", type="object", example={})
 *         )
 *     ),
 *     @OA\Response(response=401, ref="#/components/responses/Unauthorized"),
 *     @OA\Response(response=403, ref="#/components/responses/User.GuestNotAllowedException"),
 *     @OA\Response(response=422, ref="#/components/responses/User.WrongCurrentPasswordException"),
 *     @OA\Response(response=429, ref="#/components/responses/TooManyRequests")
 * )
 */
final class ChangePasswordController extends BaseController
{
    #[Put('profile/password', middleware: ['auth:sanctum', 'not_guest', 'throttle:password-change'])]
    public function __invoke(ChangePasswordRequest $request, ChangeOwnPasswordAction $action): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $action->run($user, $request->string('current_password')->toString(), $request->string('password')->toString());

        return ApiResponder::ok(null, Translator::get('messages.user.password_changed'));
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Invite\Http\Controllers;

use App\Http\Controllers\BaseController;
use App\Modules\Invite\Actions\ShowInviteLinkAction;
use App\Modules\Invite\Http\Resources\InviteResource;
use App\Services\ApiResponder;
use App\Services\Translator;
use Illuminate\Http\JsonResponse;
use Spatie\RouteAttributes\Attributes\Get;

/**
 * @OA\Get(
 *     path="/api/invites/{code}",
 *     summary="Проверить приглашение",
 *     description="Без авторизации: страница регистрации показывает, кто зовёт, или что ссылка не работает. Не чаще 30 раз в минуту с одного адреса.",
 *     tags={"Приглашения"},
 *     @OA\Parameter(name="code", in="path", required=true, @OA\Schema(type="string", example="aB3dE5fG7hJ9")),
 *     @OA\Response(
 *         response=200,
 *         description="Приглашение действует",
 *         @OA\JsonContent(
 *             type="object",
 *             @OA\Property(property="status", type="string", example="success"),
 *             @OA\Property(property="message", type="string", example="Приглашение."),
 *             @OA\Property(property="data", ref="#/components/schemas/InviteResource"),
 *             @OA\Property(property="errors", type="object", example={})
 *         )
 *     ),
 *     @OA\Response(response=404, ref="#/components/responses/Invite.InviteLinkNotFoundException"),
 *     @OA\Response(response=429, description="Слишком много попыток")
 * )
 */
final class ShowInviteController extends BaseController
{
    #[Get('invites/{code}', middleware: ['throttle:invite-show'])]
    public function __invoke(string $code, ShowInviteLinkAction $action): JsonResponse
    {
        return ApiResponder::ok(InviteResource::make($action->run($code)), Translator::get('messages.invite.show'));
    }
}

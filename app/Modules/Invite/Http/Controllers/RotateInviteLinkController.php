<?php

declare(strict_types=1);

namespace App\Modules\Invite\Http\Controllers;

use App\Http\Controllers\BaseController;
use App\Modules\Invite\Actions\RotateInviteLinkAction;
use App\Modules\Invite\Http\Resources\InviteLinkResource;
use App\Modules\User\Models\User;
use App\Services\ApiResponder;
use App\Services\Translator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\RouteAttributes\Attributes\Post;

/**
 * @OA\Post(
 *     path="/api/invite-link/rotate",
 *     summary="Новая ссылка-приглашение",
 *     description="Выпускает новый код; старая ссылка сразу перестаёт работать. Гостям недоступно.",
 *     tags={"Приглашения"},
 *     security={{"sanctum": {}}},
 *     @OA\Response(
 *         response=200,
 *         description="Ссылка",
 *         @OA\JsonContent(
 *             type="object",
 *             @OA\Property(property="status", type="string", example="success"),
 *             @OA\Property(property="message", type="string", example="Новая ссылка-приглашение готова."),
 *             @OA\Property(property="data", ref="#/components/schemas/InviteLinkResource"),
 *             @OA\Property(property="errors", type="object", example={})
 *         )
 *     ),
 *     @OA\Response(response=401, ref="#/components/responses/Unauthorized"),
 *     @OA\Response(response=403, ref="#/components/responses/User.GuestNotAllowedException")
 * )
 */
final class RotateInviteLinkController extends BaseController
{
    #[Post('invite-link/rotate', middleware: ['auth:sanctum', 'not_guest'])]
    public function __invoke(Request $request, RotateInviteLinkAction $action): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return ApiResponder::ok(InviteLinkResource::make($action->run($user)), Translator::get('messages.invite.rotated'));
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Invite\Http\Controllers;

use App\Http\Controllers\BaseController;
use App\Modules\Invite\Actions\GetOwnInviteLinkAction;
use App\Modules\Invite\Http\Resources\InviteLinkResource;
use App\Modules\User\Models\User;
use App\Services\ApiResponder;
use App\Services\Translator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\RouteAttributes\Attributes\Get;

/**
 * @OA\Get(
 *     path="/api/invite-link",
 *     summary="Своя ссылка-приглашение",
 *     description="Регистрация только по приглашению. Ссылка появляется при первом запросе и работает, пока её не перевыпустят. Гостям недоступно.",
 *     tags={"Приглашения"},
 *     security={{"sanctum": {}}},
 *     @OA\Response(
 *         response=200,
 *         description="Ссылка",
 *         @OA\JsonContent(
 *             type="object",
 *             @OA\Property(property="status", type="string", example="success"),
 *             @OA\Property(property="message", type="string", example="Ссылка-приглашение."),
 *             @OA\Property(property="data", ref="#/components/schemas/InviteLinkResource"),
 *             @OA\Property(property="errors", type="object", example={})
 *         )
 *     ),
 *     @OA\Response(response=401, ref="#/components/responses/Unauthorized"),
 *     @OA\Response(response=403, ref="#/components/responses/User.GuestNotAllowedException")
 * )
 */
final class GetOwnInviteLinkController extends BaseController
{
    #[Get('invite-link', middleware: ['auth:sanctum', 'not_guest'])]
    public function __invoke(Request $request, GetOwnInviteLinkAction $action): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return ApiResponder::ok(InviteLinkResource::make($action->run($user)), Translator::get('messages.invite.link'));
    }
}

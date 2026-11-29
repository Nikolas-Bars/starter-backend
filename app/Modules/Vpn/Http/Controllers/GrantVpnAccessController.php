<?php

declare(strict_types=1);

namespace App\Modules\Vpn\Http\Controllers;

use App\Http\Controllers\BaseController;
use App\Modules\User\Http\Resources\AdminUserResource;
use App\Modules\Vpn\Actions\SetVpnAccessAction;
use App\Services\ApiResponder;
use App\Services\Translator;
use Illuminate\Http\JsonResponse;
use Spatie\RouteAttributes\Attributes\Put;
use Spatie\RouteAttributes\Attributes\WhereNumber;

/**
 * @OA\Put(
 *     path="/api/vpn/access/{userId}",
 *     summary="Выдать VPN",
 *     description="Только администратору (users.is_root). Если доступ уже был — ничего не меняет.",
 *     tags={"VPN"},
 *     security={{"sanctum": {}}},
 *     @OA\Parameter(name="userId", in="path", required=true, @OA\Schema(type="integer", example=42)),
 *     @OA\Response(
 *         response=200,
 *         description="Кому выдан",
 *         @OA\JsonContent(
 *             type="object",
 *             @OA\Property(property="status", type="string", example="success"),
 *             @OA\Property(property="message", type="string", example="VPN выдан."),
 *             @OA\Property(property="data", ref="#/components/schemas/AdminUserResource"),
 *             @OA\Property(property="errors", type="object", example={})
 *         )
 *     ),
 *     @OA\Response(response=401, ref="#/components/responses/Unauthorized"),
 *     @OA\Response(response=403, ref="#/components/responses/User.RootOnlyException"),
 *     @OA\Response(response=404, ref="#/components/responses/Vpn.VpnUserNotFoundException"),
 *     @OA\Response(response=422, ref="#/components/responses/Vpn.VpnGuestNotAllowedException")
 * )
 */
final class GrantVpnAccessController extends BaseController
{
    #[Put('vpn/access/{userId}', middleware: ['auth:sanctum', 'root'])]
    #[WhereNumber('userId')]
    public function __invoke(int $userId, SetVpnAccessAction $action): JsonResponse
    {
        ['user' => $user] = $action->run((string)$userId, allowed: true);

        return ApiResponder::ok(AdminUserResource::make($user), Translator::get('messages.vpn.access_granted'));
    }
}

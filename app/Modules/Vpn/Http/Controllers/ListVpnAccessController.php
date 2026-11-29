<?php

declare(strict_types=1);

namespace App\Modules\Vpn\Http\Controllers;

use App\Http\Controllers\BaseController;
use App\Modules\Vpn\Actions\ListVpnAccessAction;
use App\Modules\Vpn\Http\Resources\VpnAccessResource;
use App\Services\ApiResponder;
use App\Services\Translator;
use Illuminate\Http\JsonResponse;
use Spatie\RouteAttributes\Attributes\Get;

/**
 * @OA\Get(
 *     path="/api/vpn/access",
 *     summary="Кому выдан VPN",
 *     description="Только администратору (users.is_root), в порядке выдачи.",
 *     tags={"VPN"},
 *     security={{"sanctum": {}}},
 *     @OA\Response(
 *         response=200,
 *         description="Список",
 *         @OA\JsonContent(
 *             type="object",
 *             @OA\Property(property="status", type="string", example="success"),
 *             @OA\Property(property="message", type="string", example="Доступ к VPN."),
 *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/VpnAccessResource")),
 *             @OA\Property(property="errors", type="object", example={})
 *         )
 *     ),
 *     @OA\Response(response=401, ref="#/components/responses/Unauthorized"),
 *     @OA\Response(response=403, ref="#/components/responses/User.RootOnlyException")
 * )
 */
final class ListVpnAccessController extends BaseController
{
    #[Get('vpn/access', middleware: ['auth:sanctum', 'root'])]
    public function __invoke(ListVpnAccessAction $action): JsonResponse
    {
        return ApiResponder::ok(VpnAccessResource::collection($action->run()), Translator::get('messages.vpn.access'));
    }
}

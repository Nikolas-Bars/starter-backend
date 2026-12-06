<?php

declare(strict_types=1);

namespace App\Modules\EventLog\Http\Controllers;

use App\Http\Controllers\BaseController;
use App\Modules\EventLog\Actions\StoreClientEventsAction;
use App\Modules\EventLog\Http\Requests\StoreClientEventsRequest;
use App\Modules\User\Models\User;
use App\Services\ApiResponder;
use App\Services\Translator;
use Illuminate\Http\JsonResponse;
use Spatie\RouteAttributes\Attributes\Post;

/**
 * @OA\Post(
 *     path="/api/client-events",
 *     summary="Журнал приложения или сайта",
 *     description="Клиент копит у себя события (запросы, соединение, вход и выход, сворачивание, сеть, ошибки) и присылает их пачками, как только есть связь. Вход не обязателен: после того как выкинуло из аккаунта, журнал тоже нужен. С токеном события привязываются к пользователю, без него — к устройству (device_id). Тексты сообщений, пароли и токены клиенты не присылают.",
 *     tags={"Журнал"},
 *     security={{"sanctum": {}}, {}},
 *     @OA\RequestBody(required=true, @OA\JsonContent(ref="#/components/schemas/StoreClientEventsRequest")),
 *     @OA\Response(
 *         response=200,
 *         description="События записаны",
 *         @OA\JsonContent(
 *             type="object",
 *             @OA\Property(property="status", type="string", example="success"),
 *             @OA\Property(property="message", type="string", example="Журнал принят."),
 *             @OA\Property(property="data", type="object", @OA\Property(property="stored", type="integer", example=42)),
 *             @OA\Property(property="errors", type="object", example={})
 *         )
 *     ),
 *     @OA\Response(response=422, ref="#/components/responses/ValidationError"),
 *     @OA\Response(response=429, ref="#/components/responses/TooManyRequests")
 * )
 */
final class StoreClientEventsController extends BaseController
{
    #[Post('client-events', middleware: 'throttle:client-events')]
    public function __invoke(StoreClientEventsRequest $request, StoreClientEventsAction $action): JsonResponse
    {
        $user   = $request->user('sanctum');
        $stored = $action->run($request->toDTO(), $user instanceof User ? $user : null, $request->ip());

        return ApiResponder::ok(['stored' => $stored], Translator::get('messages.event_log.stored'));
    }
}

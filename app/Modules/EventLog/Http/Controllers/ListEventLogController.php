<?php

declare(strict_types=1);

namespace App\Modules\EventLog\Http\Controllers;

use App\Http\Controllers\BaseController;
use App\Modules\EventLog\Actions\ListEventLogAction;
use App\Modules\EventLog\Http\Requests\ListEventLogRequest;
use App\Modules\EventLog\Http\Resources\EventLogResource;
use App\Services\ApiResponder;
use App\Services\Translator;
use Illuminate\Http\JsonResponse;
use Spatie\RouteAttributes\Attributes\Get;

/**
 * @OA\Get(
 *     path="/api/admin/event-log",
 *     summary="Журнал событий",
 *     description="Только администратору. Лента от новых к старым: запросы к API (с причиной каждого 401), сокет, выдача и отзыв токенов, события приложений и сайта. С user_id — события пользователя и всех его устройств, в том числе до входа и после выхода; devices — эти устройства. Страницы — по before_id.",
 *     tags={"Администратор"},
 *     security={{"sanctum": {}}},
 *     @OA\Parameter(ref="#/components/parameters/ListEventLogRequest.user_id"),
 *     @OA\Parameter(ref="#/components/parameters/ListEventLogRequest.device_id"),
 *     @OA\Parameter(ref="#/components/parameters/ListEventLogRequest.source"),
 *     @OA\Parameter(ref="#/components/parameters/ListEventLogRequest.problems_only"),
 *     @OA\Parameter(ref="#/components/parameters/ListEventLogRequest.hide_requests"),
 *     @OA\Parameter(ref="#/components/parameters/ListEventLogRequest.before_id"),
 *     @OA\Parameter(ref="#/components/parameters/ListEventLogRequest.limit"),
 *     @OA\Response(
 *         response=200,
 *         description="Страница журнала",
 *         @OA\JsonContent(
 *             type="object",
 *             @OA\Property(property="status", type="string", example="success"),
 *             @OA\Property(property="message", type="string", example="Журнал событий."),
 *             @OA\Property(property="data", type="object",
 *                 @OA\Property(property="items", type="array", @OA\Items(ref="#/components/schemas/EventLogResource")),
 *                 @OA\Property(property="has_more", type="boolean"),
 *                 @OA\Property(property="devices", type="array", @OA\Items(
 *                     type="object",
 *                     @OA\Property(property="device_id", type="string"),
 *                     @OA\Property(property="platform", type="string", nullable=true, example="android"),
 *                     @OA\Property(property="app_version", type="string", nullable=true, example="0.2.4"),
 *                     @OA\Property(property="last_seen_at", type="string", format="date-time")
 *                 ))
 *             ),
 *             @OA\Property(property="errors", type="object", example={})
 *         )
 *     ),
 *     @OA\Response(response=401, ref="#/components/responses/Unauthorized"),
 *     @OA\Response(response=403, ref="#/components/responses/User.RootOnlyException"),
 *     @OA\Response(response=422, ref="#/components/responses/ValidationError")
 * )
 */
final class ListEventLogController extends BaseController
{
    #[Get('admin/event-log', middleware: ['auth:sanctum', 'root'])]
    public function __invoke(ListEventLogRequest $request, ListEventLogAction $action): JsonResponse
    {
        $page = $action->run($request->toDTO());

        return ApiResponder::ok([
            'items'    => EventLogResource::collection($page['items']),
            'has_more' => $page['has_more'],
            'devices'  => $page['devices'],
        ], Translator::get('messages.event_log.list'));
    }
}

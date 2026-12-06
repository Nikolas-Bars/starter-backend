<?php

declare(strict_types=1);

namespace App\Modules\EventLog\Http\Requests;

use App\Modules\EventLog\DTO\ListEventLogDTO;
use App\Services\Translator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * @OA\Parameter(parameter="ListEventLogRequest.user_id", name="user_id", in="query", required=false, description="События пользователя и всех его устройств", @OA\Schema(type="integer", example=5))
 * @OA\Parameter(parameter="ListEventLogRequest.device_id", name="device_id", in="query", required=false, @OA\Schema(type="string", example="b7d0c6a4-3f0e-4c55-9e7a-1d2f0e6b9a11"))
 * @OA\Parameter(parameter="ListEventLogRequest.source", name="source", in="query", required=false, @OA\Schema(type="string", enum={"server", "socket", "android", "ios", "web"}))
 * @OA\Parameter(parameter="ListEventLogRequest.problems_only", name="problems_only", in="query", required=false, description="Только warn и error", @OA\Schema(type="boolean"))
 * @OA\Parameter(parameter="ListEventLogRequest.hide_requests", name="hide_requests", in="query", required=false, description="Без строк http (каждого запроса к API)", @OA\Schema(type="boolean"))
 * @OA\Parameter(parameter="ListEventLogRequest.before_id", name="before_id", in="query", required=false, description="Следующая страница: события старше этого id", @OA\Schema(type="integer"))
 * @OA\Parameter(parameter="ListEventLogRequest.limit", name="limit", in="query", required=false, @OA\Schema(type="integer", minimum=1, maximum=500, example=100))
 */
final class ListEventLogRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'user_id'       => ['nullable', 'integer', 'min:1'],
            'device_id'     => ['nullable', 'string', 'max:64'],
            'source'        => ['nullable', 'string', Rule::in(['server', 'socket', 'android', 'ios', 'web'])],
            'problems_only' => ['nullable', 'boolean'],
            'hide_requests' => ['nullable', 'boolean'],
            'before_id'     => ['nullable', 'integer', 'min:1'],
            'limit'         => ['nullable', 'integer', 'min:1', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return Translator::group('fields.event_log');
    }

    public function toDTO(): ListEventLogDTO
    {
        $deviceId = $this->string('device_id')->trim()->toString();
        $source   = $this->string('source')->toString();

        return new ListEventLogDTO(
            userId: $this->filled('user_id') ? $this->integer('user_id') : null,
            deviceId: $deviceId === '' ? null : $deviceId,
            source: $source === '' ? null : $source,
            problemsOnly: $this->boolean('problems_only'),
            hideRequests: $this->boolean('hide_requests'),
            beforeId: $this->filled('before_id') ? $this->integer('before_id') : null,
            limit: $this->filled('limit') ? $this->integer('limit') : 100,
        );
    }
}

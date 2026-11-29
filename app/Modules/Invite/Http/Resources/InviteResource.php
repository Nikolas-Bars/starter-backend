<?php

declare(strict_types=1);

namespace App\Modules\Invite\Http\Resources;

use App\Modules\Invite\Models\InviteLink;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @OA\Schema(
 *     schema="InviteResource",
 *     type="object",
 *     description="Приглашение глазами того, кто по нему пришёл: кто зовёт (только имя)",
 *     @OA\Property(property="code", type="string", example="aB3dE5fG7hJ9"),
 *     @OA\Property(property="inviter", type="object",
 *         @OA\Property(property="name", type="string", example="Николай")
 *     )
 * )
 *
 * @mixin InviteLink
 */
final class InviteResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'code'    => $this->code,
            'inviter' => ['name' => $this->owner->name],
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Invite\Http\Resources;

use App\Modules\Invite\Models\InviteLink;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @OA\Schema(
 *     schema="InviteLinkResource",
 *     type="object",
 *     description="Своя ссылка-приглашение. Адрес клиент собирает сам: {сайт}/invite/{code}",
 *     @OA\Property(property="code", type="string", example="aB3dE5fG7hJ9"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", nullable=true, description="Когда выпущен код")
 * )
 *
 * @mixin InviteLink
 */
final class InviteLinkResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'code'       => $this->code,
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}

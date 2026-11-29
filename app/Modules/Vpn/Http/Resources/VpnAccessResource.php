<?php

declare(strict_types=1);

namespace App\Modules\Vpn\Http\Resources;

use App\Modules\User\Http\Resources\AdminUserResource;
use App\Modules\Vpn\Models\VpnGrant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @OA\Schema(
 *     schema="VpnAccessResource",
 *     type="object",
 *     description="Кому выдан VPN (для администратора)",
 *     @OA\Property(property="user", ref="#/components/schemas/AdminUserResource"),
 *     @OA\Property(property="granted_at", type="string", format="date-time", nullable=true, description="Когда выдан")
 * )
 *
 * @mixin VpnGrant
 */
final class VpnAccessResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'user'       => AdminUserResource::make($this->user),
            'granted_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

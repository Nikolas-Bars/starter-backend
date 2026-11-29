<?php

declare(strict_types=1);

namespace App\Modules\User\Http\Resources;

use App\Modules\User\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @OA\Schema(
 *     schema="AdminUserResource",
 *     type="object",
 *     description="Пользователь глазами администратора: как UserResource, но email и is_root есть у всех, плюс is_banned",
 *     allOf={
 *         @OA\Schema(ref="#/components/schemas/UserResource"),
 *         @OA\Schema(
 *             @OA\Property(property="is_banned", type="boolean", example=false, description="Заблокирован: войти не может, его данные целы"),
 *             @OA\Property(property="invited_by", type="object", nullable=true, description="По чьему приглашению зарегистрировался. Есть в списках (admin/users, banned, vpn/access, users); в ответах по одному пользователю — null",
 *                 @OA\Property(property="id", type="integer", example=1),
 *                 @OA\Property(property="name", type="string", example="Николай")
 *             )
 *         )
 *     }
 * )
 *
 * Только в ответах администратору — в события RealtimeBus и ответы остальным не попадает.
 *
 * @mixin User
 */
final class AdminUserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var User $user */
        $user = $this->resource;

        // invitedBy грузят списки администратора; без связи не делаем лишний запрос на каждого

        return [
            ...UserResource::make($user)->withEmail()->toArray($request),
            'is_banned'  => $user->is_banned,
            'invited_by' => $user->relationLoaded('invitedBy') && $user->invitedBy !== null
                ? ['id' => $user->invitedBy->id, 'name' => $user->invitedBy->name]
                : null,
        ];
    }
}

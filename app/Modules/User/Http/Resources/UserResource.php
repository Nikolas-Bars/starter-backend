<?php

declare(strict_types=1);

namespace App\Modules\User\Http\Resources;

use App\Modules\User\Models\User;
use App\Services\FileUrlSigner;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @OA\Schema(
 *     schema="UserResource",
 *     type="object",
 *     description="Пользователь",
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="name", type="string", example="Иван Петров"),
 *     @OA\Property(property="username", type="string", nullable=true, example="ivan_petrov", description="Ник без @"),
 *     @OA\Property(property="avatar_url", type="string", nullable=true, example="/api/files/avatars/2026/10/abc.jpg?expires=1767312000&signature=…", description="Подписанная ссылка на аватарку 512×512, null — аватарки нет"),
 *     @OA\Property(property="locale", type="string", example="ru", description="Язык интерфейса; на него переводятся входящие сообщения"),
 *     @OA\Property(property="email", type="string", format="email", nullable=true, example="ivan@example.com", description="Только у текущего пользователя, у остальных null"),
 *     @OA\Property(property="email_verified_at", type="string", format="date-time", nullable=true),
 *     @OA\Property(property="created_at", type="string", format="date-time", nullable=true),
 *     @OA\Property(property="is_guest", type="boolean", example=false, description="Гость по ссылке для звонка: email технический, показывать его не нужно"),
 *     @OA\Property(property="is_root", type="boolean", example=false, description="Администратор (VPN, блокировка, сброс паролей). Только у текущего пользователя, у остальных всегда false; меняется только в базе")
 * )
 *
 * @mixin User
 */
final class UserResource extends JsonResource
{
    private bool $withEmail = false;

    /**
     * Email — личные данные: отдаём его только самому пользователю (вход, профиль). Там же — is_root
     * (то же правило, что User::isRoot())
     */
    public function withEmail(): self
    {
        $this->withEmail = true;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'name'              => $this->name,
            'username'          => $this->username,
            'avatar_url'        => $this->avatar_path === null ? null : resolve(FileUrlSigner::class)->url($this->avatar_path),
            'locale'            => $this->locale,
            'email'             => $this->withEmail ? $this->email : null,
            'email_verified_at' => $this->email_verified_at?->toIso8601String(),
            'created_at'        => $this->created_at?->toIso8601String(),
            'is_guest'          => $this->guest_of_id !== null,
            'is_root'           => $this->withEmail && $this->is_root && $this->guest_of_id === null,
        ];
    }
}

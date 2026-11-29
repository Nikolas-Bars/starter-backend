<?php

declare(strict_types=1);

namespace App\Modules\User\Models;

use App\Modules\User\Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\HasApiTokens;

/**
 * @property      int         $id
 * @property      int|null    $guest_of_id       Гость по ссылке для звонка: кто его пригласил
 * @property      int|null    $invited_by_id     По чьей ссылке-приглашению зарегистрировался
 * @property      string      $name              Имя пользователя
 * @property      string|null $username          Ник для поиска (нижний регистр, без @)
 * @property      string|null $avatar_path       Аватарка на диске вложений (JPEG 512×512)
 * @property      string      $locale            Язык интерфейса из app.supported_locales; на него переводятся входящие сообщения
 * @property      bool        $is_root           Администратор: управляет доступом к VPN. Меняется только в базе
 * @property      bool        $is_banned         Заблокирован: API и сокет ему закрыты, его данные не трогаются
 * @property      string      $email             Email, он же логин
 * @property      Carbon|null $email_verified_at Дата подтверждения email
 * @property      string      $password          Хэш пароля (bcrypt)
 * @property-read Carbon|null $created_at
 * @property-read Carbon|null $updated_at
 * @property-read User|null   $invitedBy
 */
final class User extends Authenticatable
{
    use HasApiTokens;

    /** @use HasFactory<UserFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'guest_of_id',
        'invited_by_id',
        'name',
        'username',
        'avatar_path',
        'locale',
        'email',
        'password',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
    ];

    /**
     * is_root и is_banned намеренно не в $fillable: их не выставить ни из запроса, ни массовым присвоением
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_root'   => false,
        'is_banned' => false,
    ];

    /**
     * @return BelongsTo<self, $this>
     */
    public function invitedBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'invited_by_id');
    }

    public function isGuest(): bool
    {
        return $this->guest_of_id !== null;
    }

    /**
     * Администратор. Гость по ссылке им не бывает, даже если в базе по ошибке стоит галочка
     */
    public function isRoot(): bool
    {
        return $this->is_root && !$this->isGuest();
    }

    /**
     * Можно ли позвонить другому пользователю и видеть, в сети ли он:
     * гость по ссылке и владелец ссылки связаны только друг с другом.
     */
    public function canContact(self $other): bool
    {
        if ($this->isGuest()) {
            return $this->guest_of_id === $other->id;
        }

        return !$other->isGuest() || $other->guest_of_id === $this->id;
    }

    /**
     * Пароль хэшируется автоматически при записи в атрибут (bcrypt, BCRYPT_ROUNDS).
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'is_root'           => 'boolean',
            'is_banned'         => 'boolean',
        ];
    }
}

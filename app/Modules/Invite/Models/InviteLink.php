<?php

declare(strict_types=1);

namespace App\Modules\Invite\Models;

use App\Modules\Invite\Database\Factories\InviteLinkFactory;
use App\Modules\User\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Ссылка-приглашение: зарегистрироваться можно только по ней.
 *
 * @property      int         $id
 * @property      int         $user_id
 * @property      string      $code
 * @property-read Carbon|null $created_at
 * @property-read Carbon|null $updated_at Когда код выпущен (перевыпуск меняет его)
 * @property-read User        $owner
 */
final class InviteLink extends Model
{
    /** @use HasFactory<InviteLinkFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'code',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * По ссылке регистрируются, только пока её владелец сам может пользоваться мессенджером
     */
    public function isUsable(): bool
    {
        return !$this->owner->is_banned && !$this->owner->isGuest();
    }
}

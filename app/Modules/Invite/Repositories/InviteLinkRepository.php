<?php

declare(strict_types=1);

namespace App\Modules\Invite\Repositories;

use App\Modules\Invite\Models\InviteLink;
use App\Repositories\BaseRepository;

/**
 * @extends BaseRepository<InviteLink>
 */
final class InviteLinkRepository extends BaseRepository
{
    /**
     * @return class-string<InviteLink>
     */
    public function model(): string
    {
        return InviteLink::class;
    }

    public function findByUserId(int $userId): ?InviteLink
    {
        return $this->query()->where('user_id', $userId)->first();
    }

    public function findByCodeWithOwner(string $code): ?InviteLink
    {
        return $this->query()->with('owner')->where('code', $code)->first();
    }

    /**
     * Два одновременных первых запроса не упадут на unique(user_id): второй получит ссылку первого
     */
    public function store(int $userId, string $code): InviteLink
    {
        return $this->query()->createOrFirst(['user_id' => $userId], ['code' => $code]);
    }

    public function updateCode(InviteLink $link, string $code): InviteLink
    {
        $link->update(['code' => $code]);

        return $link;
    }
}

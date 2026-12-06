<?php

declare(strict_types=1);

namespace App\Modules\User\Repositories;

use App\Modules\User\DTO\UserStoreDTO;
use App\Modules\User\Models\User;
use App\Repositories\BaseRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Str;

/**
 * @extends BaseRepository<User>
 */
final class UserRepository extends BaseRepository
{
    /**
     * @return class-string<User>
     */
    public function model(): string
    {
        return User::class;
    }

    public function findByEmail(string $email): ?User
    {
        return $this->query()->where('email', $email)->first();
    }

    public function findByAvatarPath(string $path): ?User
    {
        return $this->query()->where('avatar_path', $path)->first();
    }

    /**
     * Все пользователи, кроме указанного, по имени; поиск — только по вхождению в ник.
     * По имени и email не ищем: найти человека можно, только зная его ник. Исключение —
     * администратор ($matchEmail): он ищет ещё и по части email.
     *
     * @return LengthAwarePaginator<int, User>
     */
    public function paginateExcept(int $exceptId, ?string $search, int $perPage, bool $matchEmail = false): LengthAwarePaginator
    {
        $query = $this->query()->whereKeyNot($exceptId);

        if ($matchEmail) {
            // Администратор видит, кто кого пригласил (AdminUserResource)
            $query->with('invitedBy');
        }

        $query->getQuery()->whereNull('guest_of_id');

        if ($search !== null) {
            // Подстрока, а не LIKE: «_» разрешён в нике и должен искаться как есть (ники и email хранятся в нижнем регистре)
            $needle = \mb_strtolower($search);

            $query->getQuery()->where(static function (Builder $where) use ($needle, $matchEmail): void {
                $where->whereNotNull('username')->whereRaw('INSTR(username, ?) > 0', [$needle]);

                if ($matchEmail) {
                    $where->orWhereRaw('INSTR(LOWER(email), ?) > 0', [$needle]);
                }
            });
        }

        $query->getQuery()->orderBy('name')->orderBy('id');

        return $query->paginate($perPage);
    }

    public function store(UserStoreDTO $dto): User
    {
        // Пароль хэшируется cast'ом `hashed` модели — сюда приходит открытым текстом
        return $this->create([
            'name'          => $dto->name,
            'username'      => $dto->username,
            'locale'        => $dto->locale,
            'email'         => $dto->email,
            'password'      => $dto->password,
            'invited_by_id' => $dto->invited_by_id,
        ]);
    }

    public function updateLocale(User $user, string $locale): User
    {
        $user->update(['locale' => $locale]);

        return $user;
    }

    public function updateProfile(User $user, string $name, ?string $username): User
    {
        $user->update([
            'name'     => $name,
            'username' => $username,
        ]);

        return $user;
    }

    public function updateAvatar(User $user, ?string $path): void
    {
        $user->update(['avatar_path' => $path]);
    }

    /**
     * Флаг не в $fillable — ставим его только здесь, явно
     */
    public function setBanned(User $user, bool $banned): void
    {
        $user->forceFill(['is_banned' => $banned])->save();
    }

    /**
     * Выход на всех устройствах (кроме $exceptTokenId); push-устройства уходят каскадом вместе с токенами
     */
    public function deleteTokens(User $user, ?int $exceptTokenId = null): void
    {
        $query = $user->tokens()->getQuery();

        if ($exceptTokenId !== null) {
            $query->whereKeyNot($exceptTokenId);
        }

        $query->delete();
    }

    /**
     * id токенов входа пользователя (кроме $exceptTokenId)
     *
     * @return list<int>
     */
    public function tokenIds(User $user, ?int $exceptTokenId = null): array
    {
        $query = $user->tokens()->getQuery();

        if ($exceptTokenId !== null) {
            $query->whereKeyNot($exceptTokenId);
        }

        $ids = [];

        foreach ($query->pluck('id')->all() as $id) {
            if (\is_numeric($id)) {
                $ids[] = (int)$id;
            }
        }

        return $ids;
    }

    /**
     * @param string $password Открытым текстом — хэширует cast `hashed`
     */
    public function updatePassword(User $user, string $password): void
    {
        $user->forceFill(['password' => $password])->save();
    }

    /**
     * Поиск для администратора: все, кроме гостей по ссылке, включая его самого; по части ника, email или имени
     *
     * @return LengthAwarePaginator<int, User>
     */
    public function paginateForAdmin(?string $search, int $perPage): LengthAwarePaginator
    {
        $query = $this->query()->with('invitedBy');
        $query->getQuery()->whereNull('guest_of_id');

        if ($search !== null) {
            $needle = \mb_strtolower($search);

            $query->getQuery()->where(static function (Builder $where) use ($needle): void {
                $where->whereRaw('INSTR(COALESCE(username, \'\'), ?) > 0', [$needle])
                    ->orWhereRaw('INSTR(LOWER(email), ?) > 0', [$needle])
                    ->orWhereRaw('INSTR(LOWER(name), ?) > 0', [$needle]);
            });
        }

        $query->getQuery()->orderBy('name')->orderBy('id');

        return $query->paginate($perPage);
    }

    /**
     * @return Collection<int, User>
     */
    public function listBanned(): Collection
    {
        $query = $this->query()->with('invitedBy');
        $query->getQuery()->where('is_banned', true)->orderBy('name')->orderBy('id');

        return $query->get();
    }

    /**
     * Гость входит только по выданному токену: email и пароль случайные, войти с ними нельзя.
     */
    public function storeGuest(string $name, int $hostId, string $locale): User
    {
        return $this->create([
            'guest_of_id' => $hostId,
            'name'        => $name,
            'locale'      => $locale,
            'email'       => 'guest-' . Str::uuid()->toString() . '@guest.invalid',
            'password'    => Str::random(64),
        ]);
    }
}

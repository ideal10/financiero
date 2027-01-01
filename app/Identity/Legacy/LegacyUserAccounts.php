<?php

declare(strict_types=1);

namespace App\Identity\Legacy;

use App\Identity\User;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Creates, changes, deletes and lists the accounts of the legacy `usuarios`
 * table, for the screens that administer them (Modules\Administracion). It
 * writes through the query builder, so it can share the caller's transaction;
 * to only read who somebody is, use Identity::users().
 *
 * It never returns the password hash.
 */
final readonly class LegacyUserAccounts
{
    /** `est_usu` of an active account; any other value is inactive. */
    public const string ACTIVE = '1';

    /** What the screen writes to deactivate one. */
    public const string INACTIVE = '2';

    private const array COLUMNS = ['u.id_usu', 'u.nom_usu', 'u.cc_usu', 'u.usu_usu', 'u.id_rol', 'u.est_usu', 'u.foto_usu', 'u.correo', 'r.nom_rol'];

    public function __construct(private Connection $db)
    {
    }

    public function find(int $id): ?User
    {
        $row = $this->query()->where('u.id_usu', $id)->first(self::COLUMNS);

        return $row === null ? null : LegacyUserDirectory::userFromRow((array) $row);
    }

    /**
     * The accounts after an id, in order of id and without the Ideal 10
     * support account, for whoever reads them all by pages.
     *
     * @return list<User>
     */
    public function page(int $after, int $limit): array
    {
        return $this->users($this->query()->where('u.id_usu', '>', max($after, User::SUPPORT_ID))->orderBy('u.id_usu')->limit($limit));
    }

    /**
     * @return list<User> every account of the role, by name
     */
    public function ofRole(int $roleId): array
    {
        return $this->users($this->query()->where('u.id_rol', $roleId)->orderBy('u.nom_usu')->orderBy('u.id_usu'));
    }

    /**
     * The accounts whose name, document, username, e-mail or role contain
     * the text.
     *
     * @param  int|null  $hiddenId  an account left out of the list
     * @param  bool|null  $active  null for both
     */
    public function search(string $text, ?int $roleId, ?int $hiddenId, ?bool $active = null): Builder
    {
        $query = $this->query();
        if ($text !== '') {
            $like = '%'.addcslashes($text, '%_\\').'%';
            $query->where(static function (Builder $query) use ($like): void {
                foreach (['u.nom_usu', 'u.cc_usu', 'u.usu_usu', 'u.correo', 'r.nom_rol'] as $column) {
                    $query->orWhere($column, 'like', $like);
                }
            });
        }

        return $query
            ->when($roleId !== null, static fn (Builder $query): Builder => $query->where('u.id_rol', $roleId))
            ->when($hiddenId !== null, static fn (Builder $query): Builder => $query->where('u.id_usu', '<>', $hiddenId))
            ->when($active !== null, static fn (Builder $query): Builder => $query->where('u.est_usu', $active ? '=' : '<>', self::ACTIVE));
    }

    /**
     * @return list<User>
     */
    public function users(Builder $query): array
    {
        return array_map(static fn (object $row): User => LegacyUserDirectory::userFromRow((array) $row), $query->get(self::COLUMNS)->all());
    }

    /**
     * @return array<int, int> role => how many accounts have it
     */
    public function countByRole(): array
    {
        return $this->db->table('usuarios')->groupBy('id_rol')->selectRaw('id_rol, COUNT(*) AS total')->pluck('total', 'id_rol')->map(intval(...))->all();
    }

    /**
     * Whether another account already has the value.
     *
     * @param  'document'|'username'|'email'  $field
     */
    public function isTaken(string $field, string $value, int $exceptId = 0): bool
    {
        $column = ['document' => 'cc_usu', 'username' => 'usu_usu', 'email' => 'correo'][$field];

        return $this->db->table('usuarios')->where($column, $value)->where('id_usu', '<>', $exceptId)->exists();
    }

    /**
     * @param  string  $passwordHash  as the login compares it
     */
    public function create(string $name, string $username, string $document, string $email, int $roleId, bool $active, string $photo, string $passwordHash): int
    {
        return (int) $this->db->table('usuarios')->insertGetId([
            'nom_usu' => $name, 'usu_usu' => $username, 'cc_usu' => $document, 'correo' => $email, 'id_rol' => $roleId,
            'est_usu' => $active ? self::ACTIVE : self::INACTIVE, 'foto_usu' => $photo, 'pass_usu' => $passwordHash,
        ], 'id_usu');
    }

    /**
     * @param  string|null  $photo  null keeps the one it has
     * @param  string|null  $passwordHash  null keeps the one it has
     */
    public function update(int $id, string $name, string $username, string $document, string $email, int $roleId, bool $active, ?string $photo, ?string $passwordHash): void
    {
        $this->db->table('usuarios')->where('id_usu', $id)->update([
            'nom_usu' => $name, 'usu_usu' => $username, 'cc_usu' => $document, 'correo' => $email, 'id_rol' => $roleId,
            'est_usu' => $active ? self::ACTIVE : self::INACTIVE,
            ...($photo === null ? [] : ['foto_usu' => $photo]),
            ...($passwordHash === null ? [] : ['pass_usu' => $passwordHash]),
        ]);
    }

    /**
     * Changes only the role and whether the account is active.
     */
    public function assign(int $id, int $roleId, bool $active): void
    {
        $this->db->table('usuarios')->where('id_usu', $id)->update(['id_rol' => $roleId, 'est_usu' => $active ? self::ACTIVE : self::INACTIVE]);
    }

    public function delete(int $id): void
    {
        $this->db->table('usuarios')->where('id_usu', $id)->delete();
    }

    private function query(): Builder
    {
        return $this->db->table('usuarios as u')->leftJoin('roles as r', 'r.id_rol', '=', 'u.id_rol');
    }
}

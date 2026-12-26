<?php

declare(strict_types=1);

namespace App\Identity\Legacy;

use App\Identity\User;
use App\Identity\UserDirectory;
use App\Query;
use mysqli;

/**
 * Reads users from the legacy `usuarios` table (with their role name from
 * `roles`), the store of IdentityMode::Legacy. The one class allowed to
 * query `usuarios` (see tests/Unit/Identity/UserTableGuardTest.php).
 *
 * The table is latin1 with a case-insensitive collation, so usernames and
 * documents match as MariaDB compares them: ignoring case and trailing
 * spaces. Users whose role was deleted are still found, with no role name,
 * where the legacy INNER JOIN on `roles` dropped them.
 */
final class LegacyUserDirectory implements UserDirectory
{
    private const string SELECT = 'SELECT u.id_usu, u.nom_usu, u.cc_usu, u.usu_usu, u.id_rol, u.est_usu, u.foto_usu, u.correo, r.nom_rol
        FROM usuarios u LEFT JOIN roles r ON r.id_rol = u.id_rol';

    /** Active users first, then the oldest: which user a shared document resolves to. */
    private const string PREFERENCE = "ORDER BY u.est_usu = '1' DESC, u.id_usu";

    /** Largest IN list sent in one statement. */
    private const int BATCH_SIZE = 500;

    public function __construct(private readonly mysqli $connection)
    {
    }

    public function byLocalId(int $localId): ?User
    {
        return $this->manyByLocalIds([$localId])[$localId] ?? null;
    }

    public function byDocument(string $document): ?User
    {
        return $this->manyByDocuments([$document])[$document] ?? null;
    }

    public function byUsername(string $username): ?User
    {
        return $this->manyByUsernames([$username])[$username] ?? null;
    }

    public function byEmail(string $email): ?User
    {
        $email = trim($email);
        if ($email === '') {
            return null;
        }

        $rows = Query::select(
            $this->connection,
            self::SELECT." WHERE u.correo = ? AND u.est_usu = '1' ".self::PREFERENCE,
            [$email],
        );

        return count($rows) === 1 ? self::userFromRow($rows[0]) : null;
    }

    /**
     * Always null: `usuarios` has no AMS subject.
     */
    public function bySub(string $sub): ?User
    {
        return null;
    }

    public function manyByLocalIds(array $localIds): array
    {
        $users = [];
        foreach ($this->rowsWhereIn('u.id_usu', array_values(array_unique($localIds))) as $row) {
            $user = self::userFromRow($row);
            $users[$user->localId] = $user;
        }

        return $users;
    }

    public function manyByDocuments(array $documents): array
    {
        return $this->matchRequested($documents, 'u.cc_usu', static fn (User $user): string => $user->document);
    }

    public function manyByUsernames(array $usernames): array
    {
        return $this->matchRequested($usernames, 'u.usu_usu', static fn (User $user): string => $user->username);
    }

    /**
     * Maps a `usuarios` row (joined with `roles.nom_rol`) to a User. Empty
     * `foto_usu` and `correo` (the columns are NOT NULL) become null; only
     * `est_usu` '1' is active ('0' is inactive, and '2' also appears).
     *
     * @param  array<string, mixed>  $row
     */
    public static function userFromRow(array $row): User
    {
        $photo = trim((string) $row['foto_usu']);
        $email = trim((string) $row['correo']);
        $roleName = $row['nom_rol'] ?? null;

        return new User(
            localId: (int) $row['id_usu'],
            document: (string) $row['cc_usu'],
            username: (string) $row['usu_usu'],
            displayName: (string) $row['nom_usu'],
            email: $email === '' ? null : $email,
            photo: $photo === '' ? null : $photo,
            roleId: (int) $row['id_rol'],
            roleName: $roleName === null ? null : (string) $roleName,
            active: (string) $row['est_usu'] === '1',
        );
    }

    /**
     * Looks the values up in $column and keys each found user by the value
     * as requested, comparing as the collation does.
     *
     * @param  list<string>  $requested
     * @param  callable(User): string  $keyOf
     * @return array<array-key, User>
     */
    private function matchRequested(array $requested, string $column, callable $keyOf): array
    {
        $firstByKey = [];
        foreach ($this->rowsWhereIn($column, array_values(array_unique($requested))) as $row) {
            $user = self::userFromRow($row);
            $firstByKey[self::comparable($keyOf($user))] ??= $user;
        }

        $users = [];
        foreach ($requested as $value) {
            $user = $firstByKey[self::comparable($value)] ?? null;
            if ($user !== null) {
                $users[$value] = $user;
            }
        }

        return $users;
    }

    /**
     * @param  list<int|string>  $values
     * @return list<array<string, mixed>> in PREFERENCE order within each batch
     */
    private function rowsWhereIn(string $column, array $values): array
    {
        $rows = [];
        foreach (array_chunk($values, self::BATCH_SIZE) as $batch) {
            $placeholders = implode(', ', array_fill(0, count($batch), '?'));
            array_push($rows, ...Query::select(
                $this->connection,
                self::SELECT." WHERE {$column} IN ({$placeholders}) ".self::PREFERENCE,
                array_map(strval(...), $batch),
            ));
        }

        return $rows;
    }

    private static function comparable(string $value): string
    {
        return mb_strtolower(rtrim($value));
    }
}

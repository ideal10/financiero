<?php

declare(strict_types=1);

namespace App\Identity\Legacy;

use App\Identity\User;
use Illuminate\Database\Connection;
use SensitiveParameter;

/**
 * Checks a username and a password of `usuarios` for AMS
 * (api/identity-verify.php), without signing anyone in or changing the row.
 *
 * LoginModel::loginUser() is not used: it also compares `pass_usu` with the
 * text as typed, so typing the stored hash signs in, and it builds its SQL
 * with both values inside. Here the row is read by username and the password
 * is compared in PHP, so it is never part of a query or of its error.
 */
final readonly class LegacyCredentials
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * The user these credentials would sign in today, null for anyone else.
     * The Ideal 10 support account never is one.
     */
    public function verify(string $username, #[SensitiveParameter] string $password): ?User
    {
        $username = LoginText::clean($username);
        $password = LoginText::clean($password);
        // Nothing is not a password, also where the hash of nothing was stored. And the
        // table is latin1: asking it for another alphabet is an error, not "nobody".
        if ($password === '' || mb_convert_encoding(mb_convert_encoding($username, 'Windows-1252', 'UTF-8'), 'UTF-8', 'Windows-1252') !== $username) {
            return null;
        }

        $row = $this->db->table('usuarios as u')
            ->leftJoin('roles as r', 'r.id_rol', '=', 'u.id_rol')
            ->where('u.usu_usu', $username)
            ->first(['u.id_usu', 'u.nom_usu', 'u.cc_usu', 'u.usu_usu', 'u.id_rol', 'u.est_usu', 'u.foto_usu', 'u.correo', 'r.nom_rol', 'u.pass_usu']);

        if ($row === null || ! self::matches((string) $row->pass_usu, $password)) {
            return null;
        }

        $user = LegacyUserDirectory::userFromRow((array) $row);

        return $user->canSignIn() && $user->localId > User::SUPPORT_ID ? $user : null;
    }

    /**
     * `pass_usu` is a SHA-256 in hexadecimal or, until the first sign-in of an
     * old account, plain text.
     */
    private static function matches(#[SensitiveParameter] string $stored, #[SensitiveParameter] string $typed): bool
    {
        if ($stored === '') {
            return false;
        }

        return preg_match('/^[0-9a-f]{64}$/Di', $stored) === 1
            ? hash_equals(strtolower($stored), hash('sha256', $typed))
            : hash_equals($stored, $typed);
    }
}

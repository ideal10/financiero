<?php

declare(strict_types=1);

namespace App\Identity;

/**
 * Reads financiero's staff users. The only way code outside App\Identity may
 * read them: the legacy `usuarios` table is being retired (see
 * docs/user-table-inventory.md and tests/Unit/Identity/UserTableGuardTest.php),
 * and IdentityMode picks the store behind this interface.
 *
 * Every lookup also returns inactive users, so documents signed or audited
 * by a since-deactivated user still show who it was; check User::$active
 * before letting one act.
 */
interface UserDirectory
{
    public function byLocalId(int $localId): ?User;

    /**
     * The user with this document (`cc_usu`). Documents are not unique: with
     * several users, the active one with the lowest $localId wins, then the
     * inactive one with the lowest $localId.
     */
    public function byDocument(string $document): ?User;

    public function byUsername(string $username): ?User;

    /**
     * The one active user with this email (`correo`, compared ignoring
     * case), null when none or several active users have it. Used once per
     * person, to link an AMS subject on the first sign-in through AMS.
     */
    public function byEmail(string $email): ?User;

    /**
     * The user linked to this AMS subject, null when none is.
     */
    public function bySub(string $sub): ?User;

    /**
     * Batch form of byLocalId(), for lists that used to join `usuarios`.
     *
     * @param  list<int>  $localIds
     * @return array<int, User> keyed by local id; ids with no user are left out
     */
    public function manyByLocalIds(array $localIds): array;

    /**
     * Batch form of byDocument(), for lists that used to join `usuarios` on `cc_usu`.
     *
     * @param  list<string>  $documents
     * @return array<array-key, User> keyed by document as requested (PHP turns
     *                                numeric ones into int keys, which `$users[$document]`
     *                                still finds); documents with no user are left out
     */
    public function manyByDocuments(array $documents): array;

    /**
     * Batch form of byUsername(), for lists that used to join `usuarios` on `usu_usu`.
     *
     * @param  list<string>  $usernames
     * @return array<array-key, User> keyed by username as requested (numeric ones
     *                                become int keys); usernames with no user are left out
     */
    public function manyByUsernames(array $usernames): array;
}

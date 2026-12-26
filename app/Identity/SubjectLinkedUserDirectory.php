<?php

declare(strict_types=1);

namespace App\Identity;

/**
 * The directory of IdentityMode::Idp until `user_access` replaces `usuarios`
 * (phase 5): users still come from the wrapped directory, and bySub()
 * resolves an AMS subject through its link.
 */
final readonly class SubjectLinkedUserDirectory implements UserDirectory
{
    public function __construct(
        private UserDirectory $users,
        private SubjectLinks $links,
    ) {
    }

    public function byLocalId(int $localId): ?User
    {
        return $this->users->byLocalId($localId);
    }

    public function byDocument(string $document): ?User
    {
        return $this->users->byDocument($document);
    }

    public function byUsername(string $username): ?User
    {
        return $this->users->byUsername($username);
    }

    public function byEmail(string $email): ?User
    {
        return $this->users->byEmail($email);
    }

    public function bySub(string $sub): ?User
    {
        $localId = $this->links->localIdFor($sub);
        $user = $localId === null ? null : $this->users->byLocalId($localId);

        return $user === null ? null : new User(
            localId: $user->localId,
            sub: $sub,
            document: $user->document,
            username: $user->username,
            displayName: $user->displayName,
            email: $user->email,
            photo: $user->photo,
            roleId: $user->roleId,
            roleName: $user->roleName,
            active: $user->active,
        );
    }

    public function manyByLocalIds(array $localIds): array
    {
        return $this->users->manyByLocalIds($localIds);
    }

    public function manyByDocuments(array $documents): array
    {
        return $this->users->manyByDocuments($documents);
    }

    public function manyByUsernames(array $usernames): array
    {
        return $this->users->manyByUsernames($usernames);
    }
}

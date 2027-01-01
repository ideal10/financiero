<?php

declare(strict_types=1);

namespace Tests\Unit\Identity;

use App\Identity\User;
use App\Identity\UserDirectory;

/**
 * A UserDirectory over a list of users, for tests.
 */
final class InMemoryUserDirectory implements UserDirectory
{
    /** @var array<int, User> */
    private array $users = [];

    public function __construct(User ...$users)
    {
        foreach ($users as $user) {
            $this->users[$user->localId] = $user;
        }
    }

    public static function user(int $localId, string $email = '', bool $active = true, string $username = '', ?string $document = null, ?string $roleName = 'Administrador'): User
    {
        return new User(
            localId: $localId,
            sub: null,
            document: $document ?? (string) (1000 + $localId),
            username: $username !== '' ? $username : 'user'.$localId,
            displayName: 'User '.$localId,
            email: $email === '' ? null : $email,
            photo: null,
            roleId: 1,
            roleName: $roleName,
            active: $active,
        );
    }

    public function byLocalId(int $localId): ?User
    {
        return $this->users[$localId] ?? null;
    }

    public function byDocument(string $document): ?User
    {
        return $this->first(static fn (User $user): bool => $user->document === $document);
    }

    public function byUsername(string $username): ?User
    {
        return $this->first(static fn (User $user): bool => $user->username === $username);
    }

    public function byEmail(string $email): ?User
    {
        $matches = array_values(array_filter(
            $this->users,
            static fn (User $user): bool => $user->active && $user->email !== null && strcasecmp($user->email, trim($email)) === 0,
        ));

        return count($matches) === 1 ? $matches[0] : null;
    }

    public function bySub(string $sub): ?User
    {
        return $this->first(static fn (User $user): bool => $user->sub === $sub);
    }

    public function manyByLocalIds(array $localIds): array
    {
        return array_intersect_key($this->users, array_flip($localIds));
    }

    public function manyByDocuments(array $documents): array
    {
        $found = [];
        foreach ($documents as $document) {
            $user = $this->byDocument($document);
            if ($user !== null) {
                $found[$document] = $user;
            }
        }

        return $found;
    }

    public function manyByUsernames(array $usernames): array
    {
        $found = [];
        foreach ($usernames as $username) {
            $user = $this->byUsername($username);
            if ($user !== null) {
                $found[$username] = $user;
            }
        }

        return $found;
    }

    /**
     * @param  callable(User): bool  $matches
     */
    private function first(callable $matches): ?User
    {
        foreach ($this->users as $user) {
            if ($matches($user)) {
                return $user;
            }
        }

        return null;
    }
}

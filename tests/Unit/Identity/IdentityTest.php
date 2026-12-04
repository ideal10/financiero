<?php

declare(strict_types=1);

namespace Tests\Unit\Identity;

use App\Identity\Identity;
use App\Identity\User;
use App\Identity\UserDirectory;
use LogicException;
use PHPUnit\Framework\TestCase;

final class IdentityTest extends TestCase
{
    protected function tearDown(): void
    {
        Identity::useUsers(null);
        putenv('IDENTITY_MODE');
        unset($_SERVER['IDENTITY_MODE'], $_ENV['IDENTITY_MODE']);
    }

    public function test_it_returns_the_directory_set_for_the_request(): void
    {
        $users = new class () implements UserDirectory {
            public function byLocalId(int $localId): ?User
            {
                return null;
            }

            public function byDocument(string $document): ?User
            {
                return null;
            }

            public function byUsername(string $username): ?User
            {
                return null;
            }

            public function bySub(string $sub): ?User
            {
                return null;
            }

            public function manyByLocalIds(array $localIds): array
            {
                return [];
            }

            public function manyByDocuments(array $documents): array
            {
                return [];
            }

            public function manyByUsernames(array $usernames): array
            {
                return [];
            }
        };

        Identity::useUsers($users);

        $this->assertSame($users, Identity::users());
    }

    public function test_idp_mode_is_refused_until_it_has_a_user_store(): void
    {
        putenv('IDENTITY_MODE=idp');

        $this->expectException(LogicException::class);

        Identity::users();
    }
}

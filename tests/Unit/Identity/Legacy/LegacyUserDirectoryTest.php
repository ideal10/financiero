<?php

declare(strict_types=1);

namespace Tests\Unit\Identity\Legacy;

use App\Identity\Legacy\LegacyUserDirectory;
use App\Identity\User;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LegacyUserDirectoryTest extends TestCase
{
    public function test_it_maps_a_row_to_a_user(): void
    {
        $user = LegacyUserDirectory::userFromRow([
            'id_usu' => '7', 'nom_usu' => 'JUAN PEREZ', 'cc_usu' => '1057000111', 'usu_usu' => 'jperez',
            'id_rol' => '3', 'est_usu' => '1', 'foto_usu' => 'jperez.png', 'correo' => 'jperez@example.org', 'nom_rol' => 'CONTADOR',
        ]);

        $this->assertEquals(new User(7, null, '1057000111', 'jperez', 'JUAN PEREZ', 'jperez@example.org', 'jperez.png', 3, 'CONTADOR', true), $user);
    }

    public function test_blank_photo_and_email_and_a_deleted_role_become_null(): void
    {
        $user = LegacyUserDirectory::userFromRow([
            'id_usu' => 8, 'nom_usu' => 'ANA', 'cc_usu' => '52', 'usu_usu' => 'ana',
            'id_rol' => 99, 'est_usu' => '0', 'foto_usu' => ' ', 'correo' => '', 'nom_rol' => null,
        ]);

        $this->assertNull($user->photo);
        $this->assertNull($user->email);
        $this->assertNull($user->roleName);
        $this->assertSame(99, $user->roleId);
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function states(): iterable
    {
        yield 'active' => ['1', true];
        yield 'inactive' => ['0', false];
        yield 'the other value in use' => ['2', false];
        yield 'empty' => ['', false];
    }

    #[DataProvider('states')]
    public function test_only_state_1_is_active(string $state, bool $active): void
    {
        $user = LegacyUserDirectory::userFromRow([
            'id_usu' => 1, 'nom_usu' => 'X', 'cc_usu' => '1', 'usu_usu' => 'x',
            'id_rol' => 1, 'est_usu' => $state, 'foto_usu' => '', 'correo' => '', 'nom_rol' => 'R',
        ]);

        $this->assertSame($active, $user->active);
    }
}

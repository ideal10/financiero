<?php

declare(strict_types=1);

namespace Tests\Unit\Identity;

use App\Identity\LoginSession;
use App\Identity\User;
use PHPUnit\Framework\TestCase;

final class LoginSessionTest extends TestCase
{
    public function test_it_writes_the_session_keys_the_legacy_login_wrote(): void
    {
        $user = new User(7, null, '1057000111', 'jperez', 'JUAN PEREZ', 'jperez@example.org', 'fotos/jperez.png', 3, 'CONTADOR', true);

        $values = self::session()->values($user, 2026);

        $this->assertSame([
            'id' => '7',
            'info' => [
                'nombre' => 'JUAN PEREZ',
                'estado' => '1',
                'id' => '7',
                'id_rol' => '3',
                'documento' => '1057000111',
                'usuario' => 'jperez',
                'foto' => 'fotos/jperez.png',
                'correo' => 'jperez@example.org',
                'rol' => 'CONTADOR',
            ],
            'vigencia' => 2026,
            'usuario' => 'JUAN PEREZ',
            'perfil' => 'CONTADOR',
            'idusuario' => 7,
            'nickusu' => 'jperez',
            'cedulausu' => '1057000111',
            'correousu' => 'jperez@example.org',
            'nivel' => '3',
            'fotousuario' => 'https://files.test/informacion/fotos_usuarios/jperez.png',
            'prcrear' => 1,
            'preditar' => 1,
            'prdesactivar' => 1,
            'preliminar' => 1,
        ], $values);
    }

    public function test_a_user_without_photo_email_or_role_gets_the_legacy_defaults(): void
    {
        $user = new User(2, null, '900633164', 'ideal', 'IDEAL 10', null, null, 9, null, true);

        $values = self::session()->values($user, 2025);

        $this->assertSame('usuario_defecto.png', $values['info']['foto']);
        $this->assertSame('https://files.test/informacion/fotos_usuarios/usuario_defecto.png', $values['fotousuario']);
        $this->assertSame('', $values['correousu']);
        $this->assertSame('', $values['info']['correo']);
        $this->assertSame('', $values['perfil']);
        $this->assertSame('', $values['info']['rol']);
    }

    private static function session(): LoginSession
    {
        return new LoginSession(static fn (string $path): string => "https://files.test/{$path}");
    }
}

<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Administracion\Perfil;

use Modules\Administracion\InvalidFormulario;
use Modules\Administracion\Perfil\AlcancePendiente;
use Modules\Administracion\Perfil\DestinoUsuarios;
use Modules\Administracion\Perfil\PerfilForm;
use Modules\Administracion\Perfil\PerfilRecorder;
use Modules\Administracion\Perfil\UsuariosPendientes;
use Modules\Administracion\Permiso\AlcancePermisos;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Administracion\AdministracionDatabase;

final class PerfilRecorderTest extends TestCase
{
    use AdministracionDatabase;

    /** Lo que tiene cada uno antes de cambiar el perfil; la 20 es la sección. */
    private const array PROFILE = [10 => 'r', 11 => '', 20 => 'r', 21 => 'r', 22 => 'r'];

    private const array CARO = [10 => 'rw', 11 => 'r', 20 => 'r', 21 => '', 22 => 'r'];

    /** Cómo queda el perfil con CHANGES. */
    private const array CHANGED = [10 => 'r', 11 => 'rw', 20 => 'rwud', 21 => 'rwud', 22 => 'r'];

    private const array CHANGES = [10 => 'r', 11 => 'rw', 21 => 'rwud'];

    public function test_the_scope_is_asked_before_saving_only_when_permissions_change_and_there_are_users(): void
    {
        $con = $this->createAdministracion();
        try {
            $this->save(self::CHANGES, null, 'Otro nombre');
            $this->fail('Debe preguntar a quién se aplican.');
        } catch (AlcancePendiente $pending) {
            $this->assertSame(2, $pending->changes);
            $this->assertSame([
                ['id' => 2, 'nombre' => 'Ana ruiz', 'usuario' => 'ANA', 'activo' => true, 'individual' => false, 'diferencias' => 0],
                ['id' => 3, 'nombre' => 'Beto gil', 'usuario' => 'BETO', 'activo' => true, 'individual' => false, 'diferencias' => 0],
                ['id' => 4, 'nombre' => 'Caro paz', 'usuario' => 'CARO', 'activo' => true, 'individual' => true, 'diferencias' => 3],
            ], $pending->users);
        }
        $this->assertSame('Presupuesto', $con->query('SELECT nom_rol FROM roles WHERE id_rol = 5')->fetch_row()[0], 'No se guarda nada hasta responder.');
        $this->assertSame([], $this->audited());

        $this->save([10 => 'r', 21 => 'r'], null, 'Presupuesto y hacienda');
        $this->assertSame([['Perfiles', 'editar', '5', ['Perfil' => 'Presupuesto y hacienda', 'Nombre' => 'Presupuesto → Presupuesto y hacienda'], []]], $this->audited());

        $this->perfiles()->update(6, new PerfilForm('Consulta', '', true), self::permissions([10 => 'r']), AlcancePermisos::allUsers(), $this->auditContext());
        $con->query('DELETE FROM usuarios WHERE id_rol = 6');
        $this->perfiles()->update(6, new PerfilForm('Consulta', '', true), self::permissions([10 => 'rw']), null, $this->auditContext());
        $this->assertSame('rw', $this->effective(0, 6)[10], 'Sin usuarios no se pregunta.');
    }

    public function test_only_the_profile_keeps_the_individual_permissions(): void
    {
        $this->createAdministracion();
        $this->save(self::CHANGES, AlcancePermisos::profileOnly());

        $this->assertEffective(self::CHANGED, 0, 2, 3);
        $this->assertEffective(self::CARO, 4);
        $entries = $this->audited();
        $this->assertSame(['Permisos por perfil', 'editar', '5', [
            'Perfil' => 'Presupuesto',
            'Aplicado' => 'Solo al perfil',
            'Usuarios que cambiaron' => 'Ana ruiz, Beto gil',
            'Usuarios que conservaron sus permisos' => 'Caro paz',
            'Presupuesto / Procesos / RP' => 'Ninguno → Leer, Crear',
            'Presupuesto / Procesos / Informes / Ejecución' => 'Leer → Todos',
        ], []], $entries[0]);
        $this->assertSame([['Permisos por usuario', '200'], ['Permisos por usuario', '300']], array_map(static fn (array $entry): array => [$entry[0], $entry[2]], array_slice($entries, 1)));
    }

    public function test_all_users_get_the_changes_and_keep_their_other_individual_permissions(): void
    {
        $this->createAdministracion();
        $this->save(self::CHANGES, AlcancePermisos::allUsers());

        $this->assertEffective(self::CHANGED, 0, 2, 3);
        $this->assertEffective([10 => 'rw', 11 => 'rw', 20 => 'rwud', 21 => 'rwud', 22 => 'r'], 4);
        $this->assertSame(['Usuario' => 'Caro paz', 'Perfil' => 'Presupuesto', 'Origen' => 'Cambio de permisos del perfil', 'Presupuesto / Procesos / RP' => 'Leer → Leer, Crear', 'Presupuesto / Procesos / Informes / Ejecución' => 'Ninguno → Todos'], $this->audited()[3][3]);
    }

    public function test_the_users_not_selected_keep_exactly_what_they_had(): void
    {
        $con = $this->createAdministracion();
        $this->save(self::CHANGES, AlcancePermisos::selected([2]));

        $this->assertEffective(self::CHANGED, 0, 2);
        $this->assertEffective(self::PROFILE, 3);
        $this->assertEffective(self::CARO, 4);
        $this->assertSame('2', $con->query('SELECT COUNT(*) FROM rol_priv WHERE usuario_id = 3')->fetch_row()[0], 'Solo lo que cambió queda como individual.');

        $this->save([10 => ''], AlcancePermisos::selected([]));
        $this->assertSame(['', 'r', 'r', 'rw'], array_map(fn (int $user): string => $this->effective($user)[10], [0, 2, 3, 4]));
    }

    public function test_nobody_inherits_the_individual_permission_that_was_the_first_row(): void
    {
        $con = $this->createAdministracion();
        $con->query('DELETE FROM rol_priv WHERE id_opcion IN (10, 11) AND usuario_id = 0');
        $con->query('INSERT INTO rol_priv (id_rol, id_opcion, est_rolpriv, usuario_id, r, w, u, d) VALUES (5, 11, "", 0, 1, 1, 1, 1)');
        $this->assertSame(['rw', 'r'], array_slice($this->effective(2), 0, 2), 'Así lo da el menú hoy: la primera fila, que es la de Caro.');

        $this->save([10 => '', 11 => 'r', 21 => ''], AlcancePermisos::selected([4]));
        $this->assertSame(['rw', 'r', 'r'], [$this->effective(2)[10], $this->effective(2)[11], $this->effective(2)[21]]);
        $this->assertSame(['', 'r', ''], [$this->effective(4)[10], $this->effective(4)[11], $this->effective(4)[21]]);
        $this->assertSame(['', 'r', ''], [$this->effective(99)[10], $this->effective(99)[11], $this->effective(99)[21]]);
    }

    public function test_it_creates_a_profile_with_its_permissions(): void
    {
        $con = $this->createAdministracion();
        $id = $this->perfiles()->create(PerfilForm::fromInput(['nombre' => ' NUEVO   PERFIL ', 'descripcion' => 'De prueba', 'estado' => '1']), self::permissions([21 => 'rw', 12 => 'r']), $this->auditContext());

        $this->assertSame([10 => '', 11 => '', 20 => 'rw', 21 => 'rw', 22 => ''], $this->effective(0, $id));
        $this->assertSame('4', $con->query("SELECT COUNT(*) FROM rol_priv WHERE id_rol = {$id}")->fetch_row()[0], 'La opción retirada no se guarda.');
        $this->assertSame([['Perfiles', 'crear', (string) $id, ['Nombre' => 'Nuevo perfil', 'Descripción' => 'De prueba', 'Estado' => 'Activo'], ['Presupuesto|Procesos / Informes|Ejecución|Leer, Crear']]], $this->audited());

        $this->expectExceptionObject(new InvalidFormulario('Ya hay un perfil con ese nombre.'));
        $this->perfiles()->create(new PerfilForm('Nuevo Perfil', '', true), [], $this->auditContext());
    }

    public function test_a_profile_without_users_is_deleted_with_its_permissions(): void
    {
        $con = $this->createAdministracion();
        $con->query('UPDATE usuarios SET id_rol = 5 WHERE id_usu = 6');
        $this->perfiles()->delete(6, $this->auditContext());

        $this->assertSame(['0', '0'], [$this->rows('roles WHERE id_rol = 6'), $this->rows('rol_priv WHERE id_rol = 6')]);
        $this->assertSame([['Perfiles', 'eliminar', '6', ['Nombre' => 'Consulta', 'Descripción' => '', 'Estado' => 'Activo'], ['Presupuesto|Procesos / Informes|Saldos|Leer']]], $this->audited());
    }

    public function test_nothing_happens_to_the_users_until_it_is_confirmed_for_exactly_them(): void
    {
        $this->createProfileWithThreeUsers();
        $delete = fn (?DestinoUsuarios $destination): mixed => $this->perfiles()->delete(5, $this->auditContext(), $destination);
        $deactivate = fn (?DestinoUsuarios $destination): mixed => $this->perfiles()->update(5, new PerfilForm('Presupuesto', 'El área', false), [], null, $this->auditContext(), $destination);

        foreach ([
            [$delete, null], [$delete, DestinoUsuarios::delete([2, 3])], [$delete, DestinoUsuarios::delete([2, 3, 4, 6])], [$delete, DestinoUsuarios::deactivate([2, 3, 4])],
            [$deactivate, null], [$deactivate, DestinoUsuarios::moveTo(6, [2, 3])], [$deactivate, DestinoUsuarios::delete([2, 3, 4])],
        ] as $case => [$act, $destination]) {
            try {
                $act($destination);
                $this->fail("Caso {$case}: falta confirmar.");
            } catch (UsuariosPendientes) {
                $this->assertSame(['3', '1'], [$this->rows("usuarios WHERE id_rol = 5 AND est_usu = '1'"), $this->rows("roles WHERE id_rol = 5 AND est_rol = '1'")]);
            }
        }
        $this->assertSame([], $this->audited());
    }

    public function test_a_profile_is_deleted_with_its_users(): void
    {
        $this->createProfileWithThreeUsers();
        $this->perfiles()->delete(5, $this->auditContext(), DestinoUsuarios::delete([4, 3, 2]));

        $this->assertSame(['0', '0', '2'], [$this->rows('roles WHERE id_rol = 5'), $this->rows('rol_priv WHERE id_rol = 5'), $this->rows('usuarios')]);
        $entries = $this->audited();
        $this->assertSame([['Usuarios', 'eliminar', '200'], ['Usuarios', 'eliminar', '300'], ['Usuarios', 'eliminar', '400'], ['Perfiles', 'eliminar', '5']], array_map(static fn (array $entry): array => array_slice($entry, 0, 3), $entries));
        $this->assertSame('Eliminación del perfil Presupuesto', $entries[0][3]['Origen']);
        $this->assertSame('Ana ruiz, Beto gil, Caro paz', $entries[3][3]['Usuarios eliminados']);
    }

    public function test_the_users_moved_get_the_other_profile_and_keep_their_individual_permissions(): void
    {
        $con = $this->createProfileWithThreeUsers();
        $con->query("UPDATE usuarios SET est_usu = '2' WHERE id_usu = 3");
        $this->perfiles()->delete(5, $this->auditContext(), DestinoUsuarios::moveTo(6, [2, 3, 4]));

        $this->assertSame(['0', '4', '1'], [$this->rows('roles WHERE id_rol = 5'), $this->rows('usuarios WHERE id_rol = 6'), $this->rows("usuarios WHERE est_usu = '2'")]);
        $ofConsulta = [10 => '', 11 => '', 20 => 'r', 21 => '', 22 => 'r'];
        $this->assertSame([$ofConsulta, $ofConsulta, $ofConsulta, $ofConsulta], array_map(fn (int $user): array => $this->effective($user, 6), [0, 2, 3, 6]));
        $this->assertSame([10 => 'rw', 11 => 'r', 20 => 'r', 21 => '', 22 => 'r'], $this->effective(4, 6), 'Los de Caro.');
        $this->assertSame('0', $this->rows('rol_priv WHERE usuario_id IN (2, 3)'), 'Siguen al perfil nuevo.');

        $entries = $this->audited();
        $this->assertSame(['Usuarios', 'editar', '400', ['Usuario editado' => 'Caro paz', 'Origen' => 'Eliminación del perfil Presupuesto', 'Permisos individuales que conserva' => '3', 'Perfil' => 'Presupuesto → Consulta'], []], $entries[2]);
        $this->assertSame('Ana ruiz, Beto gil, Caro paz', $entries[3][3]['Usuarios trasladados a Consulta']);
    }

    public function test_a_profile_is_deactivated_with_its_active_users_or_moving_them(): void
    {
        $con = $this->createProfileWithThreeUsers();
        $con->query("UPDATE usuarios SET est_usu = '2' WHERE id_usu = 3");
        $inactive = new PerfilForm('Presupuesto', 'El área', false);
        $this->perfiles()->update(5, $inactive, [], null, $this->auditContext(), DestinoUsuarios::deactivate([2, 3, 4]));

        $this->assertSame(['3', '1'], [$this->rows("usuarios WHERE id_rol = 5 AND est_usu = '2'"), $this->rows("roles WHERE id_rol = 5 AND est_rol = '2'")]);
        $this->assertEffective(self::CARO, 4);
        $entries = $this->audited();
        $this->assertSame([['Usuarios', '200'], ['Usuarios', '400'], ['Perfiles', '5']], array_map(static fn (array $entry): array => [$entry[0], $entry[2]], $entries));
        $this->assertSame(['Usuario editado' => 'Ana ruiz', 'Origen' => 'Inactivación del perfil Presupuesto', 'Estado' => 'Activo → Inactivo'], $entries[0][3]);
        $this->assertSame(['Perfil' => 'Presupuesto', 'Usuarios inactivados' => 'Ana ruiz, Caro paz', 'Estado' => 'Activo → Inactivo'], $entries[2][3]);

        $con->query("UPDATE roles SET est_rol = '1' WHERE id_rol = 5");
        $this->perfiles()->update(5, $inactive, [], null, $this->auditContext());
        $this->assertCount(4, $this->audited(), 'Sin usuarios activos no se pregunta.');

        $con->query("UPDATE roles SET est_rol = '1' WHERE id_rol = 5");
        $con->query("UPDATE usuarios SET est_usu = '1' WHERE id_usu = 2");
        $this->perfiles()->update(5, $inactive, [], null, $this->auditContext(), DestinoUsuarios::moveTo(6, [2, 3, 4]));
        $this->assertSame(['0', '2', '1'], [$this->rows('usuarios WHERE id_rol = 5'), $this->rows("usuarios WHERE id_rol = 6 AND est_usu = '1'"), $this->rows("roles WHERE id_rol = 5 AND est_rol = '2'")]);
    }

    public function test_the_users_are_moved_only_to_another_active_profile(): void
    {
        $con = $this->createProfileWithThreeUsers();
        $con->query("UPDATE roles SET est_rol = '2' WHERE id_rol = 6");
        foreach ([5, 6, 99] as $target) {
            try {
                $this->perfiles()->delete(5, $this->auditContext(), DestinoUsuarios::moveTo($target, [2, 3, 4]));
                $this->fail("Perfil {$target}");
            } catch (InvalidFormulario $e) {
                $this->assertSame(['perfil_destino'], array_keys($e->errors));
            }
        }
        $this->assertSame('3', $this->rows('usuarios WHERE id_rol = 5'));
    }

    public function test_a_user_added_from_the_profile_leaves_the_one_they_had_with_their_individual_permissions(): void
    {
        $con = $this->createProfileWithThreeUsers();
        $this->perfiles()->addUser(6, 4, 5, $this->auditContext());
        $this->perfiles()->addUser(6, 2, 5, $this->auditContext());

        $this->assertSame(['1', '3'], [$this->rows('usuarios WHERE id_rol = 5'), $this->rows('usuarios WHERE id_rol = 6')], 'Cada uno en un solo perfil.');
        $this->assertSame([10 => 'rw', 11 => 'r', 20 => 'r', 21 => '', 22 => 'r'], $this->effective(4, 6), 'Los de Caro.');
        $this->assertSame([10 => '', 11 => '', 20 => 'r', 21 => '', 22 => 'r'], $this->effective(2, 6));
        $this->assertSame(['Usuarios', 'editar', '400', ['Usuario editado' => 'Caro paz', 'Origen' => 'Agregado desde el perfil Consulta', 'Permisos individuales que conserva' => '3', 'Perfil' => 'Presupuesto → Consulta'], []], $this->audited()[0]);

        $this->perfiles()->addUser(5, 4, 6, $this->auditContext(), fromPrevious: true);
        $this->assertSame('Trasladado desde el perfil Consulta', $this->audited()[2][3]['Origen']);
    }

    public function test_a_user_is_not_added_when_it_is_not_what_was_confirmed_or_not_allowed(): void
    {
        $con = $this->createProfileWithThreeUsers();
        $con->query("INSERT INTO roles VALUES (7, 'Cerrado', '2', '')");
        foreach ([[6, 6, 6], [6, 2, 7], [6, 1, 5], [7, 2, 5], [99, 2, 5], [6, 99, 5]] as [$role, $user, $previous]) {
            try {
                $this->perfiles()->addUser($role, $user, $previous, $this->auditContext());
                $this->fail("Perfil {$role}, usuario {$user}");
            } catch (InvalidFormulario $e) {
                $this->assertNotSame('', $e->getMessage());
            }
        }
        $this->assertSame(['3', '1'], [$this->rows('usuarios WHERE id_rol = 5'), $this->rows('usuarios WHERE id_rol = 6')]);
        $this->assertSame([], $this->audited());
    }

    public function test_neither_the_main_administrator_nor_oneself_lose_the_access(): void
    {
        $con = $this->createAdministracion();
        $refused = function (int $viewer, DestinoUsuarios $destination, bool $delete): string {
            try {
                $delete
                    ? $this->perfiles()->delete(5, $this->auditContext($viewer), $destination)
                    : $this->perfiles()->update(5, new PerfilForm('Presupuesto', 'El área', false), [], null, $this->auditContext($viewer), $destination);
            } catch (InvalidFormulario $e) {
                return $e->getMessage();
            }
            $this->fail('Debe negarse.');
        };
        $this->assertSame(PerfilRecorder::OF_MAIN_ADMIN, $refused(9, DestinoUsuarios::delete([1, 2, 3, 4]), true));
        $this->assertSame(PerfilRecorder::OF_MAIN_ADMIN, $refused(9, DestinoUsuarios::moveTo(6, [1, 2, 3, 4]), false));

        $con->query('UPDATE usuarios SET id_rol = 6 WHERE id_usu = 1');
        $this->assertSame('No puede eliminar su propio usuario.', $refused(3, DestinoUsuarios::delete([2, 3, 4]), true));
        $this->assertSame('No puede inactivar su propio usuario.', $refused(3, DestinoUsuarios::deactivate([2, 3, 4]), false));
        $this->assertSame(['5', '5', '2'], [$this->rows('usuarios'), $this->rows("usuarios WHERE est_usu = '1'"), $this->rows("roles WHERE est_rol = '1'")], 'Ni a los demás les pasa nada.');
    }

    /** El perfil 5 sin el administrador principal. */
    private function createProfileWithThreeUsers(): mysqli
    {
        $con = $this->createAdministracion();
        $con->query('UPDATE usuarios SET id_rol = 7 WHERE id_usu = 1');

        return $con;
    }

    private function rows(string $from): string
    {
        return $this->con->query("SELECT COUNT(*) FROM {$from}")->fetch_row()[0];
    }

    /**
     * @param  array<int, string>  $changes
     */
    private function save(array $changes, ?AlcancePermisos $scope, string $name = 'Presupuesto'): void
    {
        $this->perfiles()->update(5, new PerfilForm($name, 'El área', true), self::permissions($changes), $scope, $this->auditContext());
    }

    /**
     * @param  array<int, string>  $expected
     */
    private function assertEffective(array $expected, int ...$users): void
    {
        foreach ($users as $user) {
            $this->assertSame($expected, $this->effective($user), "Usuario {$user}");
            if ($user !== 4 || $expected !== self::CARO) {
                $this->assertSame($expected, $this->effective($user, legacy: true), "Usuario {$user} en las páginas anteriores");
            }
        }
    }
}

<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Administracion\Usuario;

use Modules\Administracion\Auditoria\AuditoriaRepository;
use Modules\Administracion\Auditoria\AuditoriaSearch;
use Modules\Administracion\InvalidFormulario;
use Modules\Administracion\Perfil\PerfilForm;
use Modules\Administracion\Usuario\UsuarioForm;
use Modules\Administracion\Usuario\UsuarioRepository;
use Modules\Administracion\Usuario\VigenciaUsuario;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Identity\InMemoryUserDirectory;
use Tests\Unit\Modules\Administracion\AdministracionDatabase;

final class UsuarioRecorderTest extends TestCase
{
    use AdministracionDatabase;

    public function test_it_creates_a_user_that_follows_the_profile_except_in_what_was_changed(): void
    {
        $con = $this->createAdministracion();
        $id = $this->usuarios()->create($this->form(['nombre' => 'ELSA  MORA', 'usuario' => 'elsa', 'documento' => '700', 'correo' => 'elsa@x.co']), self::permissions([10 => 'r', 11 => 'r']), $this->auditContext());

        $this->assertSame([10 => 'r', 11 => 'r', 20 => 'r', 21 => 'r', 22 => 'r'], $this->effective($id));
        $this->assertSame([10 => 'r', 11 => '', 20 => 'r', 21 => 'r', 22 => 'r'], $this->effective(2), 'Los demás siguen igual.');
        $this->assertSame('1', $con->query("SELECT COUNT(*) FROM rol_priv WHERE usuario_id = {$id}")->fetch_row()[0]);
        $this->assertSame(['anio' => '2026', 'desde' => '2026-12-30'], (new VigenciaUsuario($this->throwawayConnection()))->of('700'));
        $this->assertSame([
            ['Usuarios', 'crear', '700', ['Nombre' => 'Elsa mora', 'Usuario' => 'ELSA', 'Documento' => '700', 'Correo' => 'elsa@x.co', 'Perfil' => 'Presupuesto', 'Estado' => 'Activo'], []],
            ['Permisos por usuario', 'editar', '700', ['Usuario' => 'Elsa mora', 'Perfil' => 'Presupuesto', 'Origen' => 'Permisos individuales del usuario', 'Presupuesto / Procesos / RP' => 'Ninguno → Leer'], []],
        ], $this->audited());
    }

    public function test_the_document_the_email_and_the_username_are_not_repeated(): void
    {
        $this->createAdministracion();
        foreach (['create' => 0, 'update' => 2] as $action => $id) {
            try {
                $form = $this->form(['nombre' => '300', 'usuario' => 'beto', 'documento' => '300', 'correo' => 'BETO@x.co']);
                $action === 'create' ? $this->usuarios()->create($form, [], $this->auditContext()) : $this->usuarios()->update($id, $form, [], $this->auditContext());
                $this->fail("{$action}: se repiten.");
            } catch (InvalidFormulario $e) {
                $this->assertSame(['usuario', 'documento', 'correo'], array_keys($e->errors));
            }
        }
        $this->assertSame([], $this->audited());
    }

    public function test_an_edit_records_only_what_changed_and_the_validity_follows_the_document(): void
    {
        $con = $this->createAdministracion();
        $con->query("INSERT INTO dominios VALUES ('201', '2020-01-01', 'VIEJO', 'PERMISO_MODIFICA_DOC', '2020', ''), ('200', '9', 'Otro', 'OTRO_DOMINIO', '', '')");
        $this->usuarios()->update(2, $this->form(['nombre' => 'ANA RUIZ', 'documento' => '201', 'perfil' => '6', 'contrasena' => 'secreta-nueva']), [], $this->auditContext());

        $fiscalYear = new VigenciaUsuario($this->throwawayConnection());
        $this->assertSame([['anio' => '2026', 'desde' => '2026-03-01'], null], [$fiscalYear->of('201'), $fiscalYear->of('200')]);
        $this->assertSame('1', $con->query("SELECT COUNT(*) FROM dominios WHERE nombre_dominio = 'PERMISO_MODIFICA_DOC'")->fetch_row()[0]);
        $this->assertSame([['Usuarios', 'editar', '201', ['Usuario editado' => 'Ana ruiz', 'Permisos individuales que conserva' => '0', 'Documento' => '200 → 201', 'Perfil' => 'Presupuesto → Consulta', 'Contraseña' => 'La anterior → Cambiada'], []]], $this->audited());
        $this->assertStringNotContainsString('hash:', $con->query('SELECT detalle FROM auditoria')->fetch_row()[0]);
        $this->assertSame('hash:secreta-nueva', $con->query('SELECT pass_usu FROM usuarios WHERE id_usu = 2')->fetch_row()[0]);

        $this->usuarios()->update(2, $this->form(['documento' => '201', 'perfil' => '6']), [], $this->auditContext());
        $this->assertCount(1, $this->audited(), 'Sin cambios no queda registro.');
        $this->assertSame('hash:secreta-nueva', $con->query('SELECT pass_usu FROM usuarios WHERE id_usu = 2')->fetch_row()[0]);
    }

    public function test_the_individual_permissions_change_only_for_that_user(): void
    {
        $this->createAdministracion();
        $this->usuarios()->update(4, $this->form(['nombre' => 'Caro paz', 'usuario' => 'CARO', 'documento' => '400', 'correo' => 'caro@x.co']), self::permissions([10 => '', 21 => 'r', 22 => 'r']), $this->auditContext());

        $this->assertSame([10 => '', 11 => 'r', 20 => 'r', 21 => 'r', 22 => 'r'], $this->effective(4));
        $this->assertSame([10 => 'r', 11 => '', 20 => 'r', 21 => 'r', 22 => 'r'], $this->effective(2));
        $this->assertSame(['Usuario' => 'Caro paz', 'Perfil' => 'Presupuesto', 'Origen' => 'Permisos individuales del usuario', 'Presupuesto / Procesos / CDP' => 'Leer, Crear → Ninguno', 'Presupuesto / Procesos / Informes / Ejecución' => 'Ninguno → Leer'], $this->audited()[0][3]);

        $user = $this->accounts()->find(4);
        $this->assertSame([
            ['id' => 10, 'modulo' => 'Presupuesto', 'seccion' => 'Procesos', 'opcion' => 'CDP', 'perfil' => 'Leer', 'usuario' => 'Ninguno'],
            ['id' => 11, 'modulo' => 'Presupuesto', 'seccion' => 'Procesos', 'opcion' => 'RP', 'perfil' => 'Ninguno', 'usuario' => 'Leer'],
        ], (new UsuarioRepository($this->throwawayConnection(), $this->accounts()))->individualPermissions($user));
    }

    public function test_another_profile_keeps_the_individual_permissions(): void
    {
        $con = $this->createAdministracion();
        $caro = ['nombre' => 'Caro paz', 'usuario' => 'CARO', 'documento' => '400', 'correo' => 'caro@x.co', 'perfil' => '6'];
        $this->usuarios()->update(4, $this->form($caro), self::permissions([11 => '']), $this->auditContext());

        $this->assertSame([10 => 'rw', 11 => '', 20 => 'r', 21 => '', 22 => 'r'], $this->effective(4, 6), 'Conserva los suyos, menos el que se le quitó al guardar.');
        $this->assertSame('6', $con->query('SELECT id_rol FROM usuarios WHERE id_usu = 4')->fetch_row()[0]);
        $entries = $this->audited();
        $this->assertSame(['Usuario editado' => 'Caro paz', 'Permisos individuales que conserva' => '3', 'Perfil' => 'Presupuesto → Consulta'], $entries[0][3]);
        $this->assertSame('Leer → Ninguno', $entries[1][3]['Presupuesto / Procesos / RP']);
    }

    public function test_an_inactive_profile_is_given_to_nobody_and_does_not_activate_who_has_it(): void
    {
        $con = $this->createAdministracion();
        $con->query("UPDATE roles SET est_rol = '2' WHERE id_rol = 6");
        $con->query("UPDATE usuarios SET est_usu = '2' WHERE id_usu = 3");
        $beto = ['nombre' => 'Beto gil', 'usuario' => 'BETO', 'documento' => '300', 'correo' => 'beto@x.co'];
        $dora = ['nombre' => 'Dora paz', 'usuario' => 'DORA', 'documento' => '600', 'correo' => 'dora@x.co', 'perfil' => '6'];
        $con->query('UPDATE usuarios SET id_rol = 6 WHERE id_usu = 3');
        foreach ([[0, ['documento' => '9', 'usuario' => 'x', 'correo' => 'x@x.co', 'perfil' => '6']], [2, ['perfil' => '6']], [3, [...$beto, 'perfil' => '6', 'estado' => '1']]] as [$id, $changes]) {
            try {
                $form = $this->form($changes);
                $id === 0 ? $this->usuarios()->create($form, [], $this->auditContext()) : $this->usuarios()->update($id, $form, [], $this->auditContext());
                $this->fail("Usuario {$id}");
            } catch (InvalidFormulario $e) {
                $this->assertSame(['perfil' => 'El perfil está inactivo: escoja uno activo.'], $e->errors);
            }
        }
        $this->usuarios()->update(6, $this->form($dora), [], $this->auditContext());
        $this->assertSame('Dora paz', $this->accounts()->find(6)->displayName, 'A quien ya lo tenía se le pueden cambiar los datos.');
    }

    public function test_my_profile_changes_neither_the_document_nor_the_role_nor_the_state(): void
    {
        $this->createAdministracion();
        $this->usuarios()->updateOwn(2, $this->form(['nombre' => 'Ana rojas', 'documento' => '999', 'perfil' => '6', 'estado' => '2']), $this->auditContext(2 + 7));

        $user = $this->accounts()->find(2);
        $this->assertSame(['Ana rojas', '200', 5, true], [$user->displayName, $user->document, $user->roleId, $user->active]);
        $this->assertSame(['Usuario editado' => 'Ana rojas', 'Nombre' => 'Ana ruiz → Ana rojas'], $this->audited()[0][3]);
    }

    public function test_a_deletion_is_recorded_and_nobody_deletes_or_deactivates_themself(): void
    {
        $con = $this->createAdministracion();
        $this->usuarios()->delete(4, $this->auditContext());
        $this->assertNull($this->accounts()->find(4));
        $this->assertSame([['Usuarios', 'eliminar', '400', ['Código' => '4', 'Nombre' => 'Caro paz', 'Usuario' => 'CARO', 'Documento' => '400', 'Correo' => 'caro@x.co', 'Perfil' => 'Presupuesto', 'Estado' => 'Activo'],
            ['Presupuesto|Procesos|RP|Leer', 'Presupuesto|Procesos|CDP|Leer, Crear']]], [[...array_slice($this->audited()[0], 0, 4), array_reverse(array_slice($this->audited()[0][4], 0, 2))]]);

        foreach ([[1, 9], [2, 2]] as [$id, $viewer]) {
            try {
                $this->usuarios()->delete($id, $this->auditContext($viewer));
                $this->fail("Usuario {$id}");
            } catch (InvalidFormulario) {
                $this->assertNotNull($this->accounts()->find($id));
            }
        }
        $this->expectExceptionObject(new InvalidFormulario('No puede inactivar su propio usuario.'));
        $this->usuarios()->update(2, $this->form(['estado' => '2']), [], $this->auditContext(2));
    }

    public function test_what_a_deleted_user_did_keeps_their_name(): void
    {
        $this->createAdministracion();
        $this->perfiles()->update(6, new PerfilForm('Consultas', '', true), [], null, $this->auditContext(4));
        $audit = fn (): AuditoriaRepository => new AuditoriaRepository($this->throwawayConnection(), new InMemoryUserDirectory());
        $before = $this->throwawayConnection()->table('auditoria')->first();
        $this->usuarios()->delete(4, $this->auditContext());

        $this->assertEquals($before, $this->throwawayConnection()->table('auditoria')->first(), 'El registro no se toca.');
        $record = $audit()->search(AuditoriaSearch::fromInput(['usuario' => 'caro paz']))[0];
        $this->assertSame([1, 'Caro paz (400, eliminado)', 'Presupuesto'], [$record->id, $record->userName, $record->roleName]);
        $this->assertCount(1, $audit()->search(AuditoriaSearch::fromInput(['usuario' => '400'])), 'También por su documento.');
        $this->assertSame('Caro paz (400, eliminado)', $audit()->find(1)['registro']->userName);
        $this->assertSame('Caro paz (400, eliminado)', $audit()->sameReference(1)[0]->record->userName);
        $this->assertContains('Caro paz (400, eliminado)', array_column($audit()->totalsByUser(new AuditoriaSearch()), 'nombre'));
    }

    public function test_search_and_signatures(): void
    {
        $con = $this->createAdministracion();
        $con->query("UPDATE usuarios SET est_usu = '2' WHERE id_usu = 3");
        $repository = new UsuarioRepository($this->throwawayConnection(), $this->accounts());
        $found = $repository->search(['texto' => 'presup', 'por_pagina' => '2'], 9);
        $this->assertSame([[4, 3], 3, 2, ['1' => ['count' => 2], '2' => ['count' => 1]]], [array_column($found['data'], 'localId'), $found['total'], $found['paginas'], $found['estados']]);
        $this->assertSame(4, $repository->search(['perfil' => '5'], 1)['total'], 'El administrador principal solo se ve él mismo.');
        $this->assertSame([], $repository->search(['texto' => '%'], 9)['data']);
        $this->assertSame([['anterior' => null, 'siguiente' => 3], ['anterior' => 1, 'siguiente' => 3]], [$repository->neighbors(2, 9), $repository->neighbors(2, 1)]);

        $con->query("INSERT INTO adm_firma VALUES (1, 'CDP', 1), (2, 'RP', 1)");
        $con->query("INSERT INTO adm_firma_det (firma_id, usuario, cargo, fecha_inicial, fecha_final) VALUES (1, 2, 'Secretaria', '2025-01-01', '2025-12-31'), (2, 2, 'Secretaria', '2026-01-01', '2026-12-31'), (2, 3, 'Otro', '2026-01-01', '2026-12-31')");
        $this->assertSame([['RP', true], ['CDP', false]], array_map(static fn (array $row): array => [$row['documento'], $row['vigente']], $repository->signatures(2, '2026-12-30')));
    }

    /**
     * Ana, con los cambios.
     *
     * @param  array<string, string>  $changes
     */
    private function form(array $changes): UsuarioForm
    {
        $input = [...['nombre' => 'Ana ruiz', 'usuario' => 'ANA', 'documento' => '200', 'correo' => 'ana@x.co', 'perfil' => '5', 'estado' => '1'], ...$changes];

        return UsuarioForm::fromInput($input, $input['contrasena'] ?? '', static fn (string $password): string => 'hash:'.$password);
    }
}

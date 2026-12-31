<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Administracion\Firma;

use Illuminate\Database\QueryException;
use Modules\Administracion\Auditoria\AuditoriaRepository;
use Modules\Administracion\Auditoria\HistorialRegistro;
use Modules\Administracion\Firma\FirmaForm;
use Modules\Administracion\Firma\FirmaRecorder;
use Modules\Administracion\Firma\FirmaRepository;
use Modules\Administracion\Firma\Firmante;
use Modules\Administracion\InvalidFormulario;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Identity\InMemoryUserDirectory;
use Tests\Unit\Modules\Administracion\AdministracionDatabase;

final class FirmaRecorderTest extends TestCase
{
    use AdministracionDatabase;

    public function test_a_new_document_keeps_its_signers_and_is_audited(): void
    {
        $this->createFirmas();
        $id = $this->recorder()->create(self::form('Cierre de caja', [self::signer(2), self::signer(2, 'Secretaria')]), $this->auditContext());

        $this->assertSame(['nombre' => 'Cierre de caja', 'modulo' => '3', 'fecha' => '2026-01-10', 'estado' => '1', 'firmantes' => [
            ['usuario' => 2, 'nombre' => 'Ana ruiz', 'documento' => '200', 'cargo' => 'Alcalde', 'desde' => '2026-01-01', 'hasta' => '2026-12-31', 'orden' => '0'],
            ['usuario' => 2, 'nombre' => 'Ana ruiz', 'documento' => '200', 'cargo' => 'Secretaria', 'desde' => '2026-01-01', 'hasta' => '2026-12-31', 'orden' => '0'],
        ]], $this->catalog()->find($id));
        $this->assertSame([['Firmas pdf', 'crear', (string) $id, ['Nombre del documento' => 'Cierre de caja', 'Módulo' => 'Presupuesto', 'Fecha' => '2026-01-10', 'Estado' => 'Activo'], [
            'Ana ruiz|200|Alcalde|2026-01-01|2026-12-31|0', 'Ana ruiz|200|Secretaria|2026-01-01|2026-12-31|0',
        ]]], $this->audited());
    }

    public function test_an_edit_replaces_the_signers_keeps_the_key_and_audits_only_what_changed(): void
    {
        $con = $this->createFirmas();
        $this->recorder()->update(1, self::form('certificado CDP', [self::signer(3)]), $this->auditContext());

        $this->assertSame(['Certificado CDP', 'cdp'], $con->query('SELECT nombre, llave FROM adm_firma WHERE id = 1')->fetch_row(), 'El mismo nombre conserva sus mayúsculas.');
        $this->assertSame([['Firmas pdf', 'editar', '1', [
            'Nombre del documento' => 'Certificado CDP', 'Módulo' => 'Presupuesto', 'Fecha' => '2026-01-10',
            'Firmantes retirados' => 'Ana ruiz (200), Usuario eliminado (código 99)', 'Firmantes agregados' => 'Beto gil (300)', 'Estado' => 'Inactivo → Activo',
        ], [
            'Eliminada|Ana ruiz|200|Alcalde|2026-01-01|2026-12-31|0', 'Eliminada|Usuario eliminado (código 99)||Retirado|2026-01-01|2026-12-31|0', 'Agregada|Beto gil|300|Alcalde|2026-01-01|2026-12-31|0',
        ]]], $this->audited());
        $this->assertSame('1', (string) $con->query('SELECT COUNT(*) FROM adm_firma_det WHERE firma_id = 1')->fetch_row()[0], 'Se conserva: el firmante cuyo usuario ya no existe se pierde al guardar. Auditoría lo dice.');
    }

    public function test_the_history_tells_a_replacement_from_a_change_of_dates(): void
    {
        $this->createFirmas();
        $dates = static fn (string $to): Firmante => new Firmante(2, 'Alcalde', '2026-01-01', $to, 0);
        $id = $this->recorder()->create(self::form('Cierre', [$dates('2026-06-30')]), $this->auditContext());
        $this->assertTrue($this->recorder()->update($id, self::form('Cierre', [$dates('2026-12-31')]), $this->auditContext()));
        $this->assertTrue($this->recorder()->update($id, self::form('Cierre', [self::signer(3)]), $this->auditContext()));
        $this->assertFalse($this->recorder()->update($id, self::form('Cierre', [self::signer(3)]), $this->auditContext()), 'Sin cambios no queda registro.');

        $events = $this->history();
        $this->assertCount(3, $events);
        $this->assertNotContains('Cambios', array_column($events[1]['detalle']['cabecera'], 0));
        $this->assertSame(['antes', 'despues'], array_column($events[1]['cambios']['comparacion']['lineas'], 'tipo'));
        $this->assertSame([4], $events[1]['cambios']['comparacion']['lineas'][0]['cambian'], 'Solo Firma hasta.');
        $this->assertSame(['eliminada', 'agregada'], array_column($events[2]['cambios']['comparacion']['lineas'], 'tipo'));
        $this->assertContains(['campo' => 'Reemplazo de firmante', 'antes' => 'Ana ruiz (200)', 'despues' => 'Beto gil (300)', 'cambio' => true], $events[2]['cambios']['comparacion']['campos']);
    }

    public function test_nothing_is_saved_without_its_audit_entry(): void
    {
        $con = $this->createFirmas();
        $con->query('RENAME TABLE auditoria TO auditoria_x');
        try {
            $this->recorder()->update(1, self::form('Otro', [self::signer(3)]), $this->auditContext());
            $this->fail('No debe guardarse.');
        } catch (QueryException) {
            $this->assertSame(['Certificado CDP', '2'], $con->query('SELECT f.nombre, (SELECT COUNT(*) FROM adm_firma_det d WHERE d.firma_id = f.id) FROM adm_firma f WHERE f.id = 1')->fetch_row());
        }
    }

    public function test_the_name_does_not_repeat_in_the_module(): void
    {
        $con = $this->createFirmas();
        foreach ([fn () => $this->recorder()->create(self::form('Certificado cdp'), $this->auditContext()), fn () => $this->recorder()->update(2, self::form('Certificado cdp'), $this->auditContext())] as $save) {
            try {
                $save();
                $this->fail('No debe repetirse el nombre.');
            } catch (InvalidFormulario $e) {
                $this->assertSame(['nombre' => FirmaRecorder::TAKEN], $e->errors);
            }
        }
        $this->assertSame([], $this->audited());
        $this->assertSame('2', (string) $con->query('SELECT COUNT(*) FROM adm_firma')->fetch_row()[0]);
    }

    public function test_the_search_filters_by_code_document_and_module(): void
    {
        $this->createFirmas();
        $ids = fn (array $input): array => array_column($this->catalog()->search($input)['data'], 'id');

        $this->assertSame([2, 1], $ids([]), 'El más reciente primero.');
        $this->assertSame([1], $ids(['codigo' => '1']));
        $this->assertSame([2], $ids(['texto' => 'registro']));
        $this->assertSame([], $ids(['texto' => 'presup']), 'El módulo va en su filtro.');
        $this->assertSame([2, 1], $ids(['modulo' => '3']));
        $this->assertSame([1], $ids(['modulo' => '3', 'texto' => 'cdp']));
        $this->assertSame([], $ids(['modulo' => '0']), 'Administración es el 0, no «todos».');
        $this->assertSame([], $ids(['codigo' => '1', 'texto' => 'registro']));
        $this->assertSame([1], $ids(['por_pagina' => '1', 'pagina' => '2']));
    }

    public function test_the_candidates_are_active_and_leave_out_the_main_administrator(): void
    {
        $con = $this->createFirmas();
        $con->query("UPDATE usuarios SET est_usu = '2' WHERE id_usu = 4");

        $this->assertSame([6, 3, 2], array_column($this->catalog()->candidates([], 2)['data'], 'id'));
        $this->assertSame([6, 3, 2, 1], array_column($this->catalog()->candidates([], 1)['data'], 'id'));
        $this->assertSame([['id' => 2, 'nombre' => 'Ana ruiz', 'documento' => '200', 'cargo' => 'Tesorera']], $this->catalog()->candidates(['search' => 'ana'], 2)['data']);
    }

    public function test_the_modules_are_the_active_ones_and_the_one_of_the_document(): void
    {
        $con = $this->createFirmas();
        $con->query("INSERT INTO modulos (id_modulo, nombre, estado) VALUES (8, 'Viejo', '0')");

        $this->assertSame([['value' => '3', 'label' => 'Presupuesto']], $this->catalog()->modules());
        $this->assertSame(['3', '8'], array_column($this->catalog()->modules(8), 'value'));
        $this->assertSame(['3'], array_column($this->catalog()->searchableModules(), 'value'));
        $con->query("INSERT INTO adm_firma VALUES (9, 'Viejo', 8, 1, '2026-01-10', NULL)");
        $this->assertSame(['3', '8'], array_column($this->catalog()->searchableModules(), 'value'), 'También uno inactivo que ya tiene documentos.');
        $con->query('DELETE FROM adm_firma WHERE id = 9');
        $this->assertSame(['anterior' => null, 'siguiente' => 2], $this->catalog()->neighbors(1));
        $this->assertSame(2, $this->catalog()->lastId());
    }

    /**
     * Lo que muestra el historial de Auditoría desde el último registro.
     *
     * @return list<array<string, mixed>>
     */
    private function history(): array
    {
        $db = $this->throwawayConnection();
        $id = (int) $db->table('auditoria')->max('id');
        $operations = (new AuditoriaRepository($db, new InMemoryUserDirectory()))->sameReference($id);

        return HistorialRegistro::of(end($operations), $operations)->toArray()['eventos'];
    }

    private function createFirmas(): mysqli
    {
        $con = $this->createAdministracion();
        foreach ([
            'DROP TABLE adm_firma, adm_firma_det',
            'CREATE TABLE adm_firma (id INT AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(200) NOT NULL, modulo_id INT NOT NULL, estado TINYINT NOT NULL DEFAULT 1, fecha DATE NOT NULL, llave VARCHAR(80))',
            'CREATE TABLE adm_firma_det (id INT AUTO_INCREMENT PRIMARY KEY, firma_id INT NOT NULL, usuario INT NOT NULL, cargo VARCHAR(200) NOT NULL, fecha_inicial DATE NOT NULL, fecha_final DATE NOT NULL, orden INT NOT NULL)',
            'CREATE TABLE planestructura_terceros (cedulanit VARCHAR(20), codcargo INT)',
            'CREATE TABLE planaccargos (codcargo INT, nombrecargo VARCHAR(100))',
            "INSERT INTO planaccargos VALUES (1, 'Tesorera')",
            "INSERT INTO planestructura_terceros VALUES ('200', 1)",
            "INSERT INTO adm_firma VALUES (1, 'Certificado CDP', 3, 2, '2026-01-10', 'cdp'), (2, 'Registro', 3, 1, '2026-01-10', NULL)",
            "INSERT INTO adm_firma_det (firma_id, usuario, cargo, fecha_inicial, fecha_final, orden) VALUES (1, 2, 'Alcalde', '2026-01-01', '2026-12-31', 0), (1, 99, 'Retirado', '2026-01-01', '2026-12-31', 0)",
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }

    /**
     * @param  list<Firmante>  $signers
     */
    private static function form(string $name, array $signers = []): FirmaForm
    {
        return new FirmaForm($name, 3, '2026-01-10', true, $signers);
    }

    private static function signer(int $userId, string $role = 'Alcalde'): Firmante
    {
        return new Firmante($userId, $role, '2026-01-01', '2026-12-31', 0);
    }

    private function catalog(): FirmaRepository
    {
        return new FirmaRepository($this->throwawayConnection(), $this->accounts());
    }

    private function recorder(): FirmaRecorder
    {
        return new FirmaRecorder($this->throwawayConnection(), $this->catalog());
    }
}

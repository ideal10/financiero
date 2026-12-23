<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Almacen\Adquisiciones;

use App\Audit\AuditContext;
use Modules\Almacen\Adquisiciones\DatosPaa;
use Modules\Almacen\Adquisiciones\InvalidPaa;
use Modules\Almacen\Adquisiciones\PaaCatalog;
use Modules\Almacen\Adquisiciones\RegistroPaaRecorder;
use mysqli;
use PHPUnit\Framework\TestCase;

final class RegistroPaaRecorderTest extends TestCase
{
    use TablasPaa;

    public function test_it_creates_an_entry_with_the_years_next_number(): void
    {
        $con = $this->database();

        $saved = $this->create($con);

        $this->assertSame(['id' => 4, 'number' => 11], $saved);
        $this->assertSame([
            'codplan' => '11', 'vigencia' => '2026', 'fecharegistro' => '2026-01-08', 'codelaboradopor' => '123', 'codigosunspsc' => '80111701-72154000', 'descripcion' => 'ASESORÍA',
            'fechaestinicio' => '2026-02-15', 'duracionest' => '3', 'modalidad' => '12', 'fuente' => '1', 'valortotalest' => '1000.5', 'valorestvigactual' => '500', 'requierevigfut' => 'No',
            'estadovigfut' => 'NA', 'estado' => 'S', 'contacto_respon' => 'ANA RUIZ-HACIENDA', 'clasificador' => '', 'id' => '4', 'dias' => '10',
        ], $con->query('SELECT * FROM contraplancompras WHERE id = 4')->fetch_assoc());
        [$entry] = $this->audits($con);
        $this->assertSame(['crear', 'Plan anual de adquisiciones', '11'], [$entry['accion'], $entry['nombre_funcion'], $entry['consecutivo']]);
        $this->assertSame([
            'PAA|11', 'Vigencia|2026', 'Fecha de creación|2026-01-08', 'Fecha estimada de inicio|2026-02-15', 'Duración estimada|3 meses y 10 días', 'Descripción|ASESORÍA',
            'Modalidad|Contratación directa', 'Fuente|Recursos propios', 'Valor total estimado|1,000.50', 'Valor estimado en la vigencia|500.00', 'Requiere vigencias futuras|No',
            'Estado de vigencias futuras|NA', 'Responsable|ANA RUIZ-HACIENDA',
        ], $entry['detalle']['cabecera']);
        $this->assertSame(['80111701', '72154000'], $entry['detalle']['detalle']['contenido']);
    }

    public function test_an_edit_audits_only_what_changed(): void
    {
        $con = $this->database();
        $this->create($con);

        $this->recorder($con)->update(4, self::datos(['total' => 2000, 'codes' => '80111701']), " Ajuste del\r\n presupuesto ", $this->context());

        $this->assertSame(['11', '2000', '80111701', 'S'], $con->query('SELECT codplan, valortotalest, codigosunspsc, estado FROM contraplancompras WHERE id = 4')->fetch_row());
        $entry = $this->audits($con)[1];
        $this->assertSame('editar', $entry['accion']);
        $this->assertSame(['PAA|11', 'Vigencia|2026', 'Motivo de la edición|Ajuste del presupuesto', 'Valor total estimado|1,000.50 → 2,000.00'], $entry['detalle']['cabecera']);
        $this->assertSame(['Eliminada|72154000'], $entry['detalle']['detalle']['contenido']);
    }

    public function test_an_edit_without_a_reason_is_refused(): void
    {
        $con = $this->database();
        $this->create($con);

        foreach ([" \n\u{A0}" => 'Escriba el motivo de la edición.', str_repeat('ñ', 301) => 'El motivo de la edición admite hasta 300 caracteres.'] as $reason => $message) {
            try {
                $this->recorder($con)->update(4, self::datos(['total' => 2000]), $reason, $this->context());
                $this->fail('The edit was not refused.');
            } catch (InvalidPaa $e) {
                $this->assertSame($message, $e->getMessage());
            }
        }
        $this->assertSame('1000.5', $con->query('SELECT valortotalest FROM contraplancompras WHERE id = 4')->fetch_row()[0]);
        $this->assertCount(1, $this->audits($con));

        $this->recorder($con)->update(4, self::datos(['total' => 2000]), str_repeat('ñ', 300), $this->context());
        $this->assertCount(2, $this->audits($con));
    }

    public function test_the_same_entry_needs_a_confirmation_to_be_repeated(): void
    {
        $con = $this->database();
        $this->create($con);

        try {
            $this->create($con);
            $this->fail('The repeated entry was not refused.');
        } catch (InvalidPaa $e) {
            $this->assertTrue($e->isRepeated);
            $this->assertSame('Ya existe en la vigencia con el PAA 11.', $e->getMessage());
        }
        $this->assertSame(12, $this->create($con, ['accepts_existing' => '1'])['number']);
        $this->assertCount(2, $this->audits($con));
    }

    public function test_an_annulled_entry_stays_with_its_number(): void
    {
        $con = $this->database();

        $this->recorder($con)->annul(2, $this->context());

        $this->assertSame('N', $con->query('SELECT estado FROM contraplancompras WHERE id = 2')->fetch_row()[0]);
        $entry = $this->audits($con)[0];
        $this->assertSame(['anular', '10'], [$entry['accion'], $entry['consecutivo']]);
        $this->assertContains('Estado|Activo → Anulado', $entry['detalle']['cabecera']);
        $this->assertSame(11, $this->create($con)['number']);
        $this->assertRefused($con, 'El PAA 10 está anulado.', 2);
    }

    public function test_an_entry_in_use_is_neither_edited_nor_annulled(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO inve_certificado_paa (codigo, codigo_paa, vigencia, estado) VALUES (1, 10, '2026', 'S'), (2, 10, '2026', 'S'), (3, 9, '2026', 'N'), (4, 9, '2025', 'S')");
        $this->assertRefused($con, 'El PAA 10 está en uso: tiene 2 certificados.', 2);

        // Entry 9 only has an annulled certificate and one of another year's entry 9.
        $this->recorder($con)->annul(1, $this->context());
        $this->assertCount(1, $this->audits($con));
    }

    /** For now: the check moves to the approval of the certificate. */
    public function test_a_cdp_request_does_not_lock_the_entry(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO plan_solicitud_cdp (vigencia, consecutivo, id_paa, estado) VALUES ('2026', 1, 2, 'A')");

        $this->recorder($con)->update(2, self::datos(), 'Corrección', $this->context());
        $this->recorder($con)->annul(2, $this->context());

        $this->assertCount(2, $this->audits($con));
    }

    public function test_a_locked_year_and_a_missing_entry_are_refused(): void
    {
        $con = $this->database();
        $con->query("UPDATE admbloqueoanio SET bloqueado = 'S' WHERE anio = '2025'");

        $this->assertRefused($con, 'La vigencia 2025 está bloqueada.', 3);
        $this->assertRefused($con, 'El PAA no existe.', 99);
        $this->expectException(InvalidPaa::class);
        $this->recorder($con)->create(self::datos(), '2024', '123', $this->context());
    }

    private function assertRefused(mysqli $con, string $message, int $id): void
    {
        $before = count($this->audits($con));
        foreach ([fn () => $this->recorder($con)->annul($id, $this->context()), fn () => $this->recorder($con)->update($id, self::datos(), 'Corrección', $this->context())] as $change) {
            try {
                $change();
                $this->fail('The change was not refused.');
            } catch (InvalidPaa $e) {
                $this->assertSame($message, $e->getMessage());
            }
        }
        $this->assertCount($before, $this->audits($con));
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array{id: int, number: int}
     */
    private function create(mysqli $con, array $changes = []): array
    {
        return $this->recorder($con)->create(self::datos($changes), '2026', '123', $this->context());
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    private static function datos(array $changes = []): DatosPaa
    {
        return DatosPaa::fromInput([
            'registered_on' => '2026-01-08', 'start_date' => '2026-02-15', 'codes' => '80111701 72154000 80111701', 'description' => 'Asesoría', 'months' => '3', 'days' => '10',
            'method' => '12', 'source' => '1', 'total' => '1000.5', 'current_year' => '500', 'future_years' => 'No', 'future_status' => 'NA', 'responsible_name' => 'Ana Ruiz',
            'responsible_position' => 'Hacienda', ...$changes,
        ]);
    }

    private function recorder(mysqli $con): RegistroPaaRecorder
    {
        return new RegistroPaaRecorder($con, new PaaCatalog($con));
    }

    private function context(): AuditContext
    {
        return new AuditContext(1, 2, 3, '127.0.0.1', '2026-01-08 08:00:00');
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function audits(mysqli $con): array
    {
        return array_map(
            static fn (array $row): array => [...$row, 'detalle' => json_decode((string) $row['detalle'], true)],
            $con->query('SELECT * FROM auditoria ORDER BY id')->fetch_all(MYSQLI_ASSOC),
        );
    }
}

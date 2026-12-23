<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\DestinoCompra;

use Modules\Contabilidad\DestinoCompra\RpRepository;
use Modules\Contabilidad\DestinoCompra\InvalidDestinoCompra;
use Modules\Contabilidad\DestinoCompra\ConfiguracionRubro;
use Modules\Contabilidad\DestinoCompra\DestinoCompraCatalog;
use Modules\Contabilidad\DestinoCompra\DestinoCompraEditor;
use Modules\Contabilidad\DestinoCompra\DestinoCompraRepository;
use App\Audit\AuditContext;
use mysqli;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class DestinoCompraEditorTest extends TestCase
{
    use PurchaseDestinationTables;

    /**
     * @return iterable<string, array{int, string, string}>
     */
    public static function refusedCommitments(): iterable
    {
        yield 'sin número' => [0, '2026', 'Debe ingresar un número de registro presupuestal válido.'];
        yield 'sin vigencia' => [15, '', 'Debe seleccionar una vigencia antes de consultar el registro presupuestal.'];
        yield 'no existe' => [99, '2026', 'El registro presupuestal 99 no fue encontrado para la vigencia 2026.'];
        yield 'otra vigencia' => [15, '2025', 'El registro presupuestal 15 no fue encontrado para la vigencia 2025.'];
        yield 'anulado' => [18, '2026', 'El registro presupuestal 18 se encuentra anulado en presupuesto.'];
        yield 'sin saldo' => [17, '2026', 'El registro presupuestal N° 17 no cuenta con saldo disponible.'];
        yield 'nómina' => [16, '2026', 'El registro presupuestal N° 16 corresponde a nómina y no puede ser radicado en este módulo.'];
    }

    #[DataProvider('refusedCommitments')]
    public function test_it_refuses_an_rp_that_cannot_be_filed(int $number, string $fiscalYear, string $message): void
    {
        $this->expectExceptionObject(new InvalidDestinoCompra($message));

        $this->editor($this->seededPurchaseDestinations())->commitment($number, $fiscalYear);
    }

    public function test_it_gives_an_rp_with_its_lines_that_have_a_value(): void
    {
        $result = $this->editor($this->seededPurchaseDestinations())->commitment(15, '2026');

        $this->assertSame('Compra de papelería, tóner; y útiles', $result['commitment']['purpose']);
        $this->assertSame('SUMINISTROS SAS', $result['commitment']['third_party_name']);
        $this->assertSame('https://secop.test/15', $result['commitment']['secop_url']);
        $this->assertSame(['101', '102'], array_map(fn ($line) => $line->budgetLineId, $result['lines']));
        $this->assertSame('PRODUCTOS DE PAPEL', $result['lines'][0]->accountName);
        $this->assertSame('45', $result['lines'][1]->sector);
        $this->assertSame('GOBIERNO TERRITORIAL', $result['lines'][1]->sectorName);
    }

    public function test_it_files_the_rp_with_its_data_and_the_settings_of_the_screen(): void
    {
        $con = $this->seededPurchaseDestinations();

        $id = $this->editor($con)->create('2026', 15, $this->settings(), [['id' => 2, 'code' => '', 'percentage' => 2.0, 'value' => 20000.0], ['id' => 0, 'code' => '10', 'percentage' => 15.0, 'value' => 150000.0]], false, $this->audit());

        $this->assertSame(1, $id);
        $this->assertSame(
            [['1', '2026', '15', 'S', '2026-03-02', '900123', '1000000', '0', 'CT-15', '7', '201', 'Compra de papeleria toner y utiles', '0']],
            $this->rows($con, 'SELECT id, vigencia, consvigencia, estado, fecha, tercero, valor, saldo, contrato, idcdp, tipo_mov, detalle, editable FROM ccpetdc'),
        );
        $this->assertSame(
            [
                ['1', '1', '2.1.2.02.01.003', '600000', '15', '01', '1105', '2401', 'S', '01', ''],
                ['2', '1', '2.3.2.02.02.008', '400000', '15', '02', '5101', '2402', 'N', '01', '45'],
            ],
            $this->rows($con, 'SELECT id, consvigencia, cuenta, valor, idrp, destino_compra, cuenta_debito, cuenta_credito, contabiliza, seccion_presupuestal, sector FROM ccpetdc_detalle ORDER BY id'),
        );
        $this->assertSame([['2', '1', '2026', '5102', '2403', 'S']], $this->rows($con, 'SELECT id_detalle, consvigencia, vigencia, cuenta_debito, cuenta_credito, estado FROM ccpetdc_cuentasadd'));
        $this->assertSame([['1', '1', '2', '2', '20000', 'S'], ['2', '1', '10', '15', '150000', 'S']], $this->rows($con, 'SELECT id, iddestino, idretencion, porcentaje, valor, estado FROM ccpetdc_retenciones ORDER BY id'));

        [$entry] = $this->rows($con, 'SELECT modulo_id, opcion_id, usuario_id, accion, nombre_funcion, consecutivo, detalle FROM auditoria');
        $this->assertSame(['1', '927', '5', 'crear', 'Radicar destino de compra', '1'], array_slice($entry, 0, 6));
        $detail = json_decode($entry[6], true);
        $this->assertContains('Tercero|900123 - SUMINISTROS SAS', $detail['cabecera']);
        $this->assertContains('Retención 2|Cód: 10  (RETEIVA) [ID: 10] - 15%: $150,000.00', $detail['cabecera']);
        $this->assertSame('2.3.2.02.02.008|01|2026000001|1.2.3.2.09|84|4502001|45|1|CSF|$400,000.00|02|5101, 5102|2402, 2403|N', $detail['detalle']['contenido'][1]);
    }

    public function test_without_withholdings_it_stores_none(): void
    {
        $con = $this->seededPurchaseDestinations();

        $this->editor($con)->create('2026', 15, $this->settings(), [['id' => 2, 'code' => '', 'percentage' => 2.0, 'value' => 1.0]], true);

        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM ccpetdc_retenciones'));
        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM auditoria'));
    }

    /**
     * @return iterable<string, array{\Closure(self): array{list<ConfiguracionRubro>, list<array{id: int, code: string, percentage: float, value: float}>, bool}, string}>
     */
    public static function refusedFilings(): iterable
    {
        $withholding = [['id' => 2, 'code' => '', 'percentage' => 2.0, 'value' => 20000.0]];
        yield 'falta una línea' => [fn (self $test): array => [array_slice($test->settings(), 0, 1), $withholding, false], 'El detalle del registro presupuestal cambió. Vuelva a consultar el RP.'];
        yield 'línea de otro RP' => [fn (self $test): array => [[$test->settings()[0], new ConfiguracionRubro('104', '01', true, [['debit' => '1', 'credit' => '2']])], $withholding, false], 'El detalle del registro presupuestal cambió. Vuelva a consultar el RP.'];
        yield 'línea repetida' => [fn (self $test): array => [[$test->settings()[0], $test->settings()[0]], $withholding, false], 'El detalle del registro presupuestal cambió. Vuelva a consultar el RP.'];
        yield 'sin destino' => [fn (self $test): array => [[new ConfiguracionRubro('101', '', true, [['debit' => '1', 'credit' => '2']]), $test->settings()[1]], $withholding, false], 'Debe seleccionar el destino de compra en todas las filas del detalle.'];
        yield 'cuenta crédito vacía' => [fn (self $test): array => [[new ConfiguracionRubro('101', '01', true, [['debit' => '1', 'credit' => '']]), $test->settings()[1]], $withholding, false], 'Debe ingresar las cuentas débito y crédito en todas las filas de la programación contable.'];
        yield 'sin cuentas' => [fn (self $test): array => [[new ConfiguracionRubro('101', '01', true, []), $test->settings()[1]], $withholding, false], 'Cada fila del detalle debe tener al menos una cuenta débito y crédito configurada.'];
        yield 'sin retenciones' => [fn (self $test): array => [$test->settings(), [], false], 'Debe agregar al menos una retención o marcar la opción de que no aplican retenciones.'];
        yield 'retención inexistente' => [fn (self $test): array => [$test->settings(), [['id' => 0, 'code' => '99', 'percentage' => 1.0, 'value' => 1.0]], false], 'No se pudo identificar el ID de una de las retenciones seleccionadas.'];
        yield 'retenciones mayores al RP' => [fn (self $test): array => [$test->settings(), [['id' => 2, 'code' => '', 'percentage' => 2.0, 'value' => 1000000.01]], false], 'El total de las retenciones no puede superar el valor del registro presupuestal.'];
    }

    /**
     * @param  \Closure(self): array{list<ConfiguracionRubro>, list<array{id: int, code: string, percentage: float, value: float}>, bool}  $input
     */
    #[DataProvider('refusedFilings')]
    public function test_it_refuses_a_filing_that_is_not_complete(\Closure $input, string $message): void
    {
        $con = $this->seededPurchaseDestinations();
        [$settings, $withholdings, $noWithholdings] = $input($this);

        try {
            $this->editor($con)->create('2026', 15, $settings, $withholdings, $noWithholdings, $this->audit());
            $this->fail('The filing was saved.');
        } catch (InvalidDestinoCompra $e) {
            $this->assertSame($message, $e->getMessage());
        }
        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM ccpetdc'));
    }

    public function test_an_rp_is_filed_once_until_its_filing_is_annulled(): void
    {
        $con = $this->seededPurchaseDestinations();
        $editor = $this->editor($con);
        $id = $editor->create('2026', 15, $this->settings(), [], true);

        try {
            $editor->create('2026', 15, $this->settings(), [], true);
            $this->fail('The RP was filed twice.');
        } catch (InvalidDestinoCompra $e) {
            $this->assertSame('Este registro presupuestal ya tiene un destino de compra radicado.', $e->getMessage());
        }
        try {
            $editor->commitment(15, '2026');
            $this->fail('The RP was offered again.');
        } catch (InvalidDestinoCompra $e) {
            $this->assertTrue($e->alreadyFiled);
            $this->assertSame('El registro presupuestal 15 ya se encuentra radicado.', $e->getMessage());
        }

        $editor->annul($id);
        $this->assertSame(2, $editor->create('2026', 15, $this->settings(), [], true));
    }

    #[TestWith(["UPDATE tesoretenciones SET estado = 'N' WHERE id = 2", 'La retención 02 - RETENCIÓN CULTURA está inactiva.'])]
    #[TestWith(["UPDATE tesoretenciones_det SET porcentaje = 50 WHERE codigo = '02'", 'Los porcentajes suman 50 y deben sumar 100.'])]
    public function test_an_inactive_or_badly_parametrized_withholding_is_refused(string $sql, string $message): void
    {
        $con = $this->seededPurchaseDestinations();
        $con->query($sql);

        try {
            $this->editor($con)->create('2026', 15, $this->settings(), [['id' => 2, 'code' => '', 'percentage' => 2.0, 'value' => 20000.0]], false, $this->audit());
            $this->fail('Se guardó con una retención que no se puede usar.');
        } catch (InvalidDestinoCompra $e) {
            $this->assertStringContainsString($message, $e->getMessage());
        }
        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM ccpetdc'));
    }

    public function test_it_edits_the_settings_and_replaces_the_withholdings(): void
    {
        $con = $this->seededPurchaseDestinations();
        $editor = $this->editor($con);
        $id = $editor->create('2026', 15, $this->settings(), [['id' => 2, 'code' => '', 'percentage' => 2.0, 'value' => 20000.0]], false);

        $editor->update($id, [
            new ConfiguracionRubro('1', '02', false, [['debit' => '1110', 'credit' => '2410'], ['debit' => '1111', 'credit' => '2411'], ['debit' => '1112', 'credit' => '2412']]),
            new ConfiguracionRubro('2', '01', true, [['debit' => '5101', 'credit' => '2402']]),
        ], [['id' => 10, 'code' => '', 'percentage' => 15.0, 'value' => 150000.0]], false, $this->audit());

        $this->assertSame(
            [['1', '02', '1110', '2410', 'N', '2.1.2.02.01.003', '600000'], ['2', '01', '5101', '2402', 'S', '2.3.2.02.02.008', '400000']],
            $this->rows($con, 'SELECT id, destino_compra, cuenta_debito, cuenta_credito, contabiliza, cuenta, valor FROM ccpetdc_detalle ORDER BY id'),
        );
        $this->assertSame([['1', '1111', '2411'], ['1', '1112', '2412']], $this->rows($con, 'SELECT id_detalle, cuenta_debito, cuenta_credito FROM ccpetdc_cuentasadd ORDER BY id'));
        $this->assertSame([['1', '10', '150000']], $this->rows($con, 'SELECT id, idretencion, valor FROM ccpetdc_retenciones'));
        $this->assertSame([['editar', '1']], $this->rows($con, 'SELECT accion, consecutivo FROM auditoria'));

        $editor->update($id, [new ConfiguracionRubro('1', '02', true, [['debit' => '1', 'credit' => '2']])], [], true);
        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM ccpetdc_retenciones'));
    }

    public function test_it_refuses_to_edit_a_line_of_another_filing_or_an_annulled_filing(): void
    {
        $con = $this->seededPurchaseDestinations();
        $editor = $this->editor($con);
        $id = $editor->create('2026', 15, $this->settings(), [], true);

        try {
            $editor->update($id, [new ConfiguracionRubro('77', '01', true, [['debit' => '1', 'credit' => '2']])], [], true);
            $this->fail('A foreign line was edited.');
        } catch (InvalidDestinoCompra $e) {
            $this->assertSame('El detalle del radicado cambió. Vuelva a cargarlo.', $e->getMessage());
        }

        $editor->annul($id);
        $this->expectExceptionObject(new InvalidDestinoCompra('El radicado se encuentra anulado y no se puede modificar.'));
        $editor->update($id, $this->settings(), [], true);
    }

    public function test_it_annuls_the_filing_and_everything_under_it(): void
    {
        $con = $this->seededPurchaseDestinations();
        $editor = $this->editor($con);
        $id = $editor->create('2026', 15, $this->settings(), [['id' => 2, 'code' => '', 'percentage' => 2.0, 'value' => 20000.0]], false);

        $editor->annul($id, $this->audit());

        $this->assertSame([['N']], $this->rows($con, 'SELECT DISTINCT estado FROM ccpetdc'));
        $this->assertSame([['N']], $this->rows($con, 'SELECT DISTINCT estado FROM ccpetdc_detalle'));
        $this->assertSame([['N']], $this->rows($con, 'SELECT DISTINCT estado FROM ccpetdc_cuentasadd'));
        $this->assertSame([['N']], $this->rows($con, 'SELECT DISTINCT estado FROM ccpetdc_retenciones'));
        $detail = json_decode($this->rows($con, "SELECT detalle FROM auditoria WHERE accion = 'anular'")[0][0], true);
        $this->assertContains('Nuevo estado|Anulado', $detail['cabecera']);

        $this->expectExceptionObject(new InvalidDestinoCompra('El radicado ya se encuentra anulado.'));
        $editor->annul($id);
    }

    public function test_it_does_not_annul_a_filing_with_payment_orders(): void
    {
        $con = $this->seededPurchaseDestinations();
        $editor = $this->editor($con);
        $id = $editor->create('2026', 15, $this->settings(), [], true);
        $con->query("INSERT INTO tesoordenpago (vigencia, id_rp, estado) VALUES ('2026', 15, 'N'), ('2026', 15, 'P')");

        $this->expectExceptionObject(new InvalidDestinoCompra('No es posible anular el radicado porque tiene órdenes de pago asociadas en estado activo o pagado.'));
        $editor->annul($id);
    }

    public function test_a_failing_audit_keeps_nothing(): void
    {
        $con = $this->seededPurchaseDestinations();
        $con->query('DROP TABLE auditoria');

        try {
            $this->editor($con)->create('2026', 15, $this->settings(), [], true, $this->audit());
            $this->fail('The filing was saved without its audit entry.');
        } catch (\Throwable) {
        }

        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM ccpetdc'));
        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM ccpetdc_detalle'));
    }

    public function test_the_stored_description_drops_accents_commas_and_semicolons(): void
    {
        $this->assertSame('Adquisicion de papeleria y toner N', DestinoCompraEditor::storedDescription("  Adquisición de papelería, y   tóner; Ñ "));
    }

    /**
     * @return list<ConfiguracionRubro>
     */
    public function settings(): array
    {
        return [
            new ConfiguracionRubro('101', '01', true, [['debit' => '1105', 'credit' => '2401']]),
            new ConfiguracionRubro('102', '02', false, [['debit' => '5101', 'credit' => '2402'], ['debit' => '5102', 'credit' => '2403']]),
        ];
    }

    private function editor(mysqli $con): DestinoCompraEditor
    {
        return new DestinoCompraEditor(new DestinoCompraRepository($con), new RpRepository($this->throwawayConnection()), new DestinoCompraCatalog($this->throwawayConnection()));
    }

    private function audit(): AuditContext
    {
        return new AuditContext(1, 927, 5, '127.0.0.1', '2026-12-12 10:00:00');
    }

    /**
     * @return list<list<string|null>>
     */
    private function rows(mysqli $con, string $sql): array
    {
        return array_map(fn (array $row): array => array_map(fn (mixed $value): ?string => $value === null ? null : (string) $value, $row), $con->query($sql)->fetch_all(MYSQLI_NUM));
    }
}

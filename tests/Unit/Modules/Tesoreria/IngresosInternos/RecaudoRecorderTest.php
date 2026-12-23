<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\IngresosInternos;

use Modules\Tesoreria\IngresosInternos\InvalidRecaudo;
use Modules\Tesoreria\IngresosInternos\OrigenIngreso;
use Modules\Tesoreria\IngresosInternos\RecaudoSearch;
use mysqli;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RecaudoRecorderTest extends TestCase
{
    use RecaudoTables;

    private const string VOUCHER = 'SELECT cuenta, tercero, centrocosto, valdebito, valcredito FROM comprobante_det WHERE tipo_comp = 25 AND numerotipo = %d ORDER BY id_det';

    private const string BUDGET = 'SELECT cuenta, valor, vigencia, fuente, seccion_presupuestal, medio_pago, vigencia_gasto FROM pptosinrecibocajappto WHERE idrecibo = %d ORDER BY id';

    private const string EVERYTHING = "SELECT 'cab', COUNT(*), GROUP_CONCAT(estado, fecha, cuentabanco ORDER BY id_recibos, tipo_mov) FROM tesosinreciboscaja UNION ALL SELECT 'det', COUNT(*), SUM(valor) FROM tesosinreciboscaja_det UNION ALL SELECT 'ppto', COUNT(*), GROUP_CONCAT(cuenta, fuente, seccion_presupuestal, valor ORDER BY id) FROM pptosinrecibocajappto UNION ALL SELECT 'liq', COUNT(*), GROUP_CONCAT(estado ORDER BY id_recaudo, tipo_mov) FROM tesosinrecaudos UNION ALL SELECT 'comp', COUNT(*), COALESCE(SUM(total), 0) FROM comprobante_cab UNION ALL SELECT 'aud', COUNT(*), 0 FROM auditoria";

    public function test_it_saves_the_collection_its_budget_its_voucher_and_the_audit_and_pays_the_settlement(): void
    {
        $con = $this->collectionDatabase();

        $number = $this->collector($con)->create($this->collection(), $this->guard($con), $this->audit());

        $this->assertSame(5, $number);
        $this->assertSame(
            [['2026-03-15', '2026', '10', 'banco', '', '111005', '1000.5', 'S', '3', '101', '1']],
            $this->rows($con, 'SELECT fecha, vigencia, id_recaudo, recaudado, cuentacaja, cuentabanco, valor, estado, tipo, tipo_mov, mediopago FROM tesosinreciboscaja WHERE id_recibos = 5'),
        );
        $this->assertSame([['13', '600.25', 'S'], ['14', '400.25', 'S']], $this->rows($con, 'SELECT ingreso, valor, estado FROM tesosinreciboscaja_det WHERE id_recibos = 5 ORDER BY id_det'));
        $this->assertSame(
            [['1.1.02.01', '600.25', '2026', '1.2.3', '16', 'CSF', '1'], ['1.1.02.02', '400.25', '2026', '1.2.3', '21', 'CSF', '1']],
            $this->rows($con, sprintf(self::BUDGET, 5)),
        );
        // Acredita la 1306, que es la que debitó la liquidación. El 14 contabiliza aunque no lleve causación.
        $this->assertSame(
            [['1306', '892', '02', '0', '600.25'], ['111005', '892', '02', '600.25', '0'], ['1305', '892', '01', '0', '400.25'], ['111005', '892', '01', '400.25', '0']],
            $this->rows($con, sprintf(self::VOUCHER, 5)),
        );
        $this->assertSame($this->rows($con, 'SELECT id_comp FROM comprobante_cab WHERE tipo_comp = 25 AND numerotipo = 5'), $this->rows($con, 'SELECT id_comp FROM tesosinreciboscaja WHERE id_recibos = 5'));
        $this->assertSame([['P']], $this->rows($con, 'SELECT estado FROM tesosinrecaudos WHERE id_recaudo = 10'));
        $this->assertSame([['crear', OrigenIngreso::Internos->collectionAudit(), '5']], $this->rows($con, 'SELECT accion, nombre_funcion, consecutivo FROM auditoria'));
        $detail = $this->detail($con);
        foreach (['Liquidación|10', '111005', '45050', 'DEPARTAMENTO DEL META', 'ARRIENDO DE MARZO', '1,000.50', '13-Arriendo|16-ADMINISTRACION CENTRAL|1.2.3-RECURSOS PROPIOS|600.25'] as $shown) {
            $this->assertStringContainsString($shown, $detail);
        }
    }

    public function test_legacy_quirk_a_payment_medium_is_stored_as_a_bank_with_its_account(): void
    {
        $con = $this->collectionDatabase();

        $this->collector($con)->create($this->collection(['liquidacion' => '11', 'cuenta' => '1']), $this->guard($con), $this->audit());

        $this->assertSame([['banco', '190404001', '2']], $this->rows($con, 'SELECT recaudado, cuentabanco, mediopago FROM tesosinreciboscaja WHERE id_recibos = 5'));
        $this->assertSame([['1.1.02.01', '500', '2026', '1.2.3', '16', 'SSF', '1']], $this->rows($con, sprintf(self::BUDGET, 5)));
        // La liquidación 11 no llevó causación, y el recaudo contabiliza igual.
        $this->assertSame([['1306', '1007', '02', '0', '500'], ['190404001', '1007', '02', '500', '0']], $this->rows($con, sprintf(self::VOUCHER, 5)));
    }

    public function test_cash_goes_to_the_cash_account_of_the_settings(): void
    {
        $con = $this->collectionDatabase();
        $this->assertRefused(fn () => $this->collector($con)->create($this->collection(['forma' => 'caja', 'cuenta' => '']), $this->guard($con), $this->audit()), 'No hay una cuenta de caja en los parámetros de tesorería.');
        $con->query("UPDATE tesoparametros SET cuentacaja = '110501'");

        $this->collector($con)->create($this->collection(['forma' => 'caja', 'cuenta' => '']), $this->guard($con), $this->audit());

        $this->assertSame([['caja', '110501', '']], $this->rows($con, "SELECT recaudado, cuentacaja, cuentabanco FROM tesosinreciboscaja WHERE estado = 'S' AND id_recaudo = 10"));
    }

    public function test_an_income_split_in_two_shares_its_value_or_affects_only_the_line_of_its_source(): void
    {
        $con = $this->collectionDatabase();
        // Sin sección en el centro de costo 02, las dos líneas contabilizan en el 01.
        $con->query("UPDATE tesosinrecaudos_det SET ingreso = '16', cc = '21', fuente = '5.5.5' WHERE id_recaudo = 11");
        $settlement = $this->repository()->find(11);

        $shared = $this->collector($con)->booking($settlement, '2026-03-15', '111005')['budget'];
        $con->query("UPDATE tesosinrecaudos_det SET fuente = '9.9.9' WHERE id_recaudo = 11");
        $own = $this->collector($con)->booking($this->repository()->find(11), '2026-03-15', '111005')['budget'];

        $this->assertSame([['1.1.02.03', '300'], ['1.1.02.04', '200']], array_map(static fn (array $row): array => [$row['account'], $row['value']], $shared));
        $this->assertSame([['1.1.02.04', '500']], array_map(static fn (array $row): array => [$row['account'], $row['value']], $own));
    }

    /**
     * @param  array<string, string>  $input
     */
    #[DataProvider('refusals')]
    public function test_what_cannot_be_collected_is_refused_and_nothing_is_written(array $input, string $message, string $sql = ''): void
    {
        $con = $this->collectionDatabase();
        if ($sql !== '') {
            $con->query($sql);
        }
        $before = $this->rows($con, self::EVERYTHING);

        $this->assertRefused(fn () => $this->collector($con)->create($this->collection($input), $this->guard($con), $this->audit()), $message);

        $this->assertSame($before, $this->rows($con, self::EVERYTHING));
    }

    /**
     * @return array<string, array{0: array<string, string>, 1: string, 2?: string}>
     */
    public static function refusals(): array
    {
        $incomplete = 'no tiene una sección presupuestal o una fuente válida';

        return [
            'fecha cerrada' => [['fecha' => '2025-12-31'], 'No es posible guardar, la fecha está bloqueada.'],
            'antes de la liquidación' => [['fecha' => '2026-02-28'], 'La fecha del recaudo no puede ser anterior a la de la liquidación 10 (01/03/2026).'],
            'antes del último recaudo' => [['fecha' => '2026-03-04'], 'La fecha no puede ser anterior a la del recaudo 2 (05/03/2026).', "UPDATE configbasica SET restriccion_fechas = 'S'"],
            'liquidación que no existe' => [['liquidacion' => '99'], 'La liquidación 99 no existe.'],
            'ya pagada' => [['liquidacion' => '12'], 'Esta liquidación ya se guardó, intente con otro.'],
            'activa con recaudo' => [['liquidacion' => '13'], 'Esta liquidación ya se guardó, intente con otro.'],
            'anulada' => [['liquidacion' => '14'], 'La liquidación 14 no está pendiente de recaudo.'],
            'cuenta inactiva' => [['cuenta' => '111007'], 'La cuenta bancaria 111007 no existe o no está activa.'],
            'medio de pago inactivo' => [['liquidacion' => '11', 'cuenta' => '2'], 'El medio de pago no existe o no está activo.'],
            'banco para una sin situación de fondos' => [['liquidacion' => '11', 'cuenta' => '111005'], 'El medio de pago no existe o no está activo.'],
            'los ingresos no suman el total' => [[], 'suman 1,000.50 y su total es 2,000.00', 'UPDATE tesosinrecaudos SET valortotal = 2000 WHERE id_recaudo = 10'],
            'ingreso mal parametrizado' => [[], 'está mal parametrizado', "UPDATE tesosinrecaudos_det SET ingreso = '19' WHERE id_recaudo = 10 AND ingreso = '14'"],
            'con centro de costo en lugar de sección' => [[], $incomplete, "UPDATE tesosinrecaudos_det SET cc = '01' WHERE id_recaudo = 10"],
        ];
    }

    public function test_a_pending_settlement_without_a_source_takes_the_one_of_its_income(): void
    {
        $con = $this->collectionDatabase();
        $con->query("UPDATE tesosinrecaudos_det SET fuente = '' WHERE id_recaudo = 10");

        $this->collector($con)->create($this->collection(), $this->guard($con), $this->audit());

        $this->assertSame(['1.2.3', '1.2.3'], array_column($this->rows($con, sprintf(self::BUDGET, 5)), 3));
    }

    public function test_a_settlement_is_collected_only_once(): void
    {
        $con = $this->collectionDatabase();
        $this->collector($con)->create($this->collection(), $this->guard($con), $this->audit());

        $this->assertRefused(fn () => $this->collector($con)->create($this->collection(), $this->guard($con), $this->audit()), 'Esta liquidación ya se guardó, intente con otro.');
    }

    public function test_editing_changes_the_date_and_the_account_and_audits_only_that(): void
    {
        $con = $this->collectionDatabase();
        $con->query("INSERT INTO tesobancosctas VALUES ('1306', '800', '777', 'Corriente', 'S', '')");
        $number = $this->collector($con)->create($this->collection(), $this->guard($con), $this->audit());
        $con->query('DELETE FROM auditoria');

        // La liquidación que mande el navegador no cambia la del recaudo.
        $this->collector($con)->update($number, $this->collection(['fecha' => '2026-04-01', 'cuenta' => '1306', 'liquidacion' => '11']), $this->guard($con), $this->audit());

        $this->assertSame([['2026-04-01', '1306', '10', 'S']], $this->rows($con, "SELECT fecha, cuentabanco, id_recaudo, estado FROM tesosinreciboscaja WHERE id_recibos = {$number}"));
        $this->assertSame([['1306', '0'], ['1306', '600.25'], ['1305', '0'], ['1306', '400.25']], array_map(static fn (array $row): array => [$row[0], $row[3]], $this->rows($con, sprintf(self::VOUCHER, $number))));
        $this->assertSame([['1', '2026-04-01']], $this->rows($con, "SELECT COUNT(*), MAX(fecha) FROM comprobante_cab WHERE tipo_comp = 25 AND numerotipo = {$number}"));
        $this->assertSame([['2', '1000.5']], $this->rows($con, "SELECT COUNT(*), SUM(valor) FROM pptosinrecibocajappto WHERE idrecibo = {$number}"));
        $this->assertSame([['editar', (string) $number]], $this->rows($con, 'SELECT accion, consecutivo FROM auditoria'));
        $detail = $this->detail($con);
        $this->assertStringContainsString('2026-03-15 → 2026-04-01', $detail);
        $this->assertStringContainsString('111005 → 1306', $detail);
        $this->assertStringNotContainsString('Presupuesto', $detail);
    }

    public function test_its_own_concept_goes_to_the_voucher_and_the_settlement_keeps_hers(): void
    {
        $con = $this->collectionDatabase();
        $concepts = "SELECT r.concepto, c.concepto AS comprobante, l.concepto AS liquidacion FROM tesosinreciboscaja r JOIN tesosinrecaudos l ON l.id_recaudo = r.id_recaudo JOIN comprobante_cab c ON c.tipo_comp = 25 AND c.numerotipo = r.id_recibos WHERE r.id_recibos = 5";
        $this->collector($con)->create($this->collection(), $this->guard($con), $this->audit());
        $this->assertSame([['', 'ARRIENDO DE MARZO', 'ARRIENDO DE MARZO']], $this->rows($con, $concepts));

        $this->collector($con)->update(5, $this->collection(['concepto' => 'Abono de marzo']), $this->guard($con), $this->audit());
        $this->assertSame([['ABONO DE MARZO', 'ABONO DE MARZO', 'ARRIENDO DE MARZO']], $this->rows($con, $concepts));
        $this->assertStringContainsString('ARRIENDO DE MARZO → ABONO DE MARZO', $this->detail($con));

        // Reflejar lo conserva, y se ve al buscar, en Ver y en el PDF.
        $this->collector($con)->reflect(5, $this->guard($con), $this->audit());
        $this->assertSame([['ABONO DE MARZO', 'ABONO DE MARZO', 'ARRIENDO DE MARZO']], $this->rows($con, $concepts));
        $this->assertSame([5], array_column($this->collections()->search(RecaudoSearch::fromInput(['texto' => 'abono']))['rows'], 'number'));
        $this->assertSame([], $this->collections()->search(RecaudoSearch::fromInput(['texto' => 'arriendo']))['rows']);
        $collection = $this->collections()->find(5);
        $this->assertSame(['ABONO DE MARZO', 'ABONO DE MARZO'], [$collection->toArray()['concept'], $collection->toPdf()->settlement->concept]);

        // Volver al de la liquidación no guarda uno propio.
        $this->collector($con)->update(5, $this->collection(), $this->guard($con), $this->audit());
        $this->assertSame([['', 'ARRIENDO DE MARZO', 'ARRIENDO DE MARZO']], $this->rows($con, $concepts));
    }

    public function test_the_day_of_the_settlement_is_the_first_one_to_collect_it(): void
    {
        $con = $this->collectionDatabase();
        $recorder = $this->collector($con);
        $number = $recorder->create($this->collection(['fecha' => '2026-03-01']), $this->guard($con), $this->audit());

        $this->assertRefused(fn () => $recorder->update($number, $this->collection(['fecha' => '2026-02-28']), $this->guard($con), $this->audit()), 'no puede ser anterior a la de la liquidación 10');
        $this->assertSame([['2026-03-01']], $this->rows($con, "SELECT fecha FROM tesosinreciboscaja WHERE id_recibos = {$number}"));
    }

    public function test_an_old_collection_dated_before_its_settlement_can_be_edited_keeping_its_date(): void
    {
        $con = $this->collectionDatabase();
        $recorder = $this->collector($con);
        $number = $recorder->create($this->collection(), $this->guard($con), $this->audit());
        $con->query("UPDATE tesosinreciboscaja SET fecha = '2026-02-20' WHERE id_recibos = {$number}");

        $recorder->update($number, $this->collection(['fecha' => '2026-02-20', 'concepto' => 'Abono']), $this->guard($con), $this->audit());

        $this->assertSame([['2026-02-20', 'ABONO']], $this->rows($con, "SELECT fecha, concepto FROM tesosinreciboscaja WHERE id_recibos = {$number}"));
        $this->assertRefused(fn () => $recorder->update($number, $this->collection(['fecha' => '2026-02-21']), $this->guard($con), $this->audit()), 'no puede ser anterior');
    }

    public function test_only_an_active_collection_with_open_dates_can_be_edited(): void
    {
        $con = $this->collectionDatabase();
        $closed = 'No es posible guardar, la fecha está bloqueada.';
        $update = fn (int $number, array $input = []) => fn () => $this->collector($con)->update($number, $this->collection($input), $this->guard($con), $this->audit());

        $this->assertRefused($update(3), 'Este documento fue anulado, no se puede actualizar.');
        $this->assertRefused($update(4), 'Este documento fue anulado, no se puede actualizar.');
        $this->assertRefused($update(99), 'El recaudo 99 no existe.');
        $this->assertRefused($update(1, ['fecha' => '2025-12-31']), $closed);
        $con->query("UPDATE tesosinreciboscaja SET fecha = '2025-12-31' WHERE id_recibos = 1");
        $this->assertRefused($update(1), $closed);
        $this->assertRefused(fn () => $this->collector($con)->annul(1, $this->guard($con), $this->audit()), 'No es posible anular, la fecha está bloqueada.');
        $this->assertRefused(fn () => $this->collector($con)->reflect(1, $this->guard($con), $this->audit()), 'No es posible reflejar, la fecha está bloqueada.');
        $this->assertSame([], $this->rows($con, 'SELECT id FROM auditoria'));
    }

    public function test_annulling_annuls_the_voucher_frees_the_settlement_and_keeps_the_lines(): void
    {
        $con = $this->collectionDatabase();
        $number = $this->collector($con)->create($this->collection(), $this->guard($con), $this->audit());
        $con->query('DELETE FROM auditoria');

        $this->collector($con)->annul($number, $this->guard($con), $this->audit());

        $this->assertSame([['N', 'S', '0']], $this->rows($con, "SELECT r.estado, l.estado AS liquidacion, c.estado AS comprobante FROM tesosinreciboscaja r JOIN tesosinrecaudos l ON l.id_recaudo = r.id_recaudo JOIN comprobante_cab c ON c.tipo_comp = 25 AND c.numerotipo = r.id_recibos WHERE r.id_recibos = {$number}"));
        $this->assertSame([['2', '2']], $this->rows($con, "SELECT (SELECT COUNT(*) FROM pptosinrecibocajappto WHERE idrecibo = {$number}), (SELECT COUNT(*) FROM tesosinreciboscaja_det WHERE id_recibos = {$number}) AS ingresos"));
        $detail = $this->detail($con);
        foreach (['Activo → Anulado', 'Pagada → Pendiente de recaudo'] as $shown) {
            $this->assertStringContainsString($shown, $detail);
        }
        $this->assertRefused(fn () => $this->collector($con)->annul($number, $this->guard($con), $this->audit()), "El recaudo {$number} no está activo, no se puede anular.");

        // Queda libre para recaudarla otra vez.
        $this->assertSame($number + 1, $this->collector($con)->create($this->collection(), $this->guard($con), $this->audit()));
    }

    public function test_reflecting_writes_again_with_the_stored_account_even_if_it_is_no_longer_active(): void
    {
        $con = $this->collectionDatabase();

        $this->collector($con)->reflect(2, $this->guard($con), $this->audit());

        $this->assertSame([['2026-03-05', '111007', '200']], $this->rows($con, 'SELECT fecha, cuentabanco, valor FROM tesosinreciboscaja WHERE id_recibos = 2'));
        $this->assertSame([['1306', '0', '200'], ['111007', '200', '0']], array_map(static fn (array $row): array => [$row[0], $row[3], $row[4]], $this->rows($con, sprintf(self::VOUCHER, 2))));
        $this->assertSame([['1.1.02.01', '200', '2026', '1.2.3', '16', 'CSF', '1']], $this->rows($con, sprintf(self::BUDGET, 2)));
        $this->assertSame([['reflejar', OrigenIngreso::Internos->collectionReflectAudit(), '2']], $this->rows($con, 'SELECT accion, nombre_funcion, consecutivo FROM auditoria'));
        $this->assertRefused(fn () => $this->collector($con)->reflect(3, $this->guard($con), $this->audit()), 'Este documento fue anulado, no se puede reflejar.');
    }

    public function test_an_old_settlement_without_section_or_source_keeps_the_ones_its_collection_had(): void
    {
        $con = $this->collectionDatabase();
        $con->query("UPDATE tesosinrecaudos_det SET cc = '01', fuente = '' WHERE id_recaudo = 12");
        $con->query("UPDATE pptosinrecibocajappto SET fuente = '7.7.7'");

        $this->collector($con)->reflect(1, $this->guard($con), $this->audit());
        $this->assertSame([['1.1.02.01', '100', '2026', '7.7.7', '16', 'CSF', '1']], $this->rows($con, sprintf(self::BUDGET, 1)));

        // La cuenta del ingreso cambió desde entonces: la fuente es la suya, y la sección se conserva.
        $con->query("UPDATE pptosinrecibocajappto SET cuenta = '1.1.09'");
        $this->collector($con)->reflect(1, $this->guard($con), $this->audit());
        $this->assertSame([['1.1.02.01', '100', '2026', '1.2.3', '16', 'CSF', '1']], $this->rows($con, sprintf(self::BUDGET, 1)));
    }

    private function detail(mysqli $con): string
    {
        return stripslashes($this->rows($con, 'SELECT detalle FROM auditoria ORDER BY id DESC LIMIT 1')[0][0]);
    }

    private function assertRefused(callable $action, string $message): void
    {
        try {
            $action();
            $this->fail('Debía rechazarse: '.$message);
        } catch (InvalidRecaudo $e) {
            $this->assertStringContainsString($message, $e->getMessage());
        }
    }
}

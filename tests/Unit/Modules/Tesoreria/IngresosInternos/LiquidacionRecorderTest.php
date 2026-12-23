<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\IngresosInternos;

use Modules\Tesoreria\IngresosInternos\InvalidLiquidacion;
use Modules\Tesoreria\IngresosInternos\OrigenIngreso;
use mysqli;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LiquidacionRecorderTest extends TestCase
{
    use LiquidacionTables;

    private const string VOUCHER = 'SELECT cuenta, tercero, centrocosto, detalle, valdebito, valcredito FROM comprobante_det WHERE tipo_comp = 26 AND numerotipo = %d ORDER BY id_det';

    private const string EVERYTHING = "SELECT 'cab', COUNT(*), SUM(valortotal) FROM tesosinrecaudos UNION ALL SELECT 'det', COUNT(*), SUM(valor) FROM tesosinrecaudos_det UNION ALL SELECT 'comp', COUNT(*), SUM(total) FROM comprobante_cab UNION ALL SELECT 'aud', COUNT(*), 0 FROM auditoria";

    public function test_it_saves_the_header_the_incomes_the_voucher_and_the_audit(): void
    {
        $con = $this->settlementDatabase();

        $number = $this->recorder($con)->create($this->settlement(), $this->guard($con), $this->audit());

        $this->assertSame(17, $number);
        $this->assertSame(
            [['2026-03-10', '2026', 'ARRIENDO DE ABRIL', '892', '', '1000.5', 'S', '1', '101']],
            $this->rows($con, 'SELECT fecha, vigencia, concepto, tercero, cc, valortotal, estado, medio_pago, tipo_mov FROM tesosinrecaudos WHERE id_recaudo = 17'),
        );
        $this->assertSame(
            [['13', '600.25', 'S', '16', '1.2.3', ''], ['14', '400.25', 'S', '21', '1.2.3', '']],
            $this->rows($con, 'SELECT ingreso, valor, estado, cc, fuente, seccion FROM tesosinrecaudos_det WHERE id_recaudo = 17 ORDER BY id_det'),
        );
        // El ingreso 14 no contabiliza; el 13 toma las cuentas más nuevas del centro de costo 02.
        $this->assertSame(
            [['1306', '892', '02', 'Causacion 13 Arriendo', '600.25', '0'], ['4110', '892', '02', 'Causacion 13 Arriendo', '0', '600.25']],
            $this->rows($con, sprintf(self::VOUCHER, 17)),
        );
        $this->assertSame(
            $this->rows($con, 'SELECT id_comp FROM comprobante_cab WHERE tipo_comp = 26 AND numerotipo = 17'),
            $this->rows($con, 'SELECT id_comp FROM tesosinrecaudos WHERE id_recaudo = 17'),
        );
        $this->assertSame([['4', '109', '3', 'crear', OrigenIngreso::Internos->settlementAudit(), '17']], $this->rows($con, 'SELECT modulo_id, opcion_id, usuario_id, accion, nombre_funcion, consecutivo FROM auditoria'));
        $detail = $this->auditDetail($con);
        $this->assertContains('Tercero|892 - DEPARTAMENTO DEL META', $detail['cabecera']);
        $this->assertContains('Concepto|ARRIENDO DE ABRIL', $detail['cabecera']);
        $this->assertContains('Valor|1,000.50', $detail['cabecera']);
        $this->assertSame(['13-Arriendo|16-ADMINISTRACION CENTRAL|1.2.3-RECURSOS PROPIOS|600.25', '14-Copias|21-FONDO LOCAL|1.2.3-RECURSOS PROPIOS|400.25'], $detail['detalle']['contenido']);
    }

    public function test_fix_several_settlements_without_accounting_can_be_saved(): void
    {
        $con = $this->settlementDatabase();
        // El índice como estaba antes de la migración: con la 10 ya en 0, no dejaba guardar ninguna más.
        $con->query('UPDATE tesosinrecaudos SET id_comp = id_recaudo * 10 + (tipo_mov = 301)');
        $con->query('ALTER TABLE tesosinrecaudos DROP INDEX id_comp, ADD UNIQUE KEY id_comp (id_comp)');
        $this->migrate($con);
        $this->migrate($con); // se puede repetir

        $first = $this->recorder($con)->create($this->settlement(['causacion' => '2']), $this->guard($con), $this->audit());
        $second = $this->recorder($con)->create($this->settlement(['causacion' => '2']), $this->guard($con), $this->audit());

        $this->assertSame([17, 18], [$first, $second]);
        $this->assertSame(
            array_fill(0, 2, ['0', 'ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE - ARRIENDO DE ABRIL']),
            $this->rows($con, 'SELECT id_comp, concepto FROM tesosinrecaudos WHERE id_recaudo > 16'),
        );
        $this->assertSame([], $this->rows($con, 'SELECT numerotipo FROM comprobante_cab WHERE tipo_comp = 26'));
    }

    public function test_a_section_without_a_cost_center_books_on_01(): void
    {
        $con = $this->settlementDatabase();

        $number = $this->recorder($con)->create($this->settlement(['lineas' => [['ingreso' => '13', 'seccion' => '21', 'fuente' => '1.2.3', 'valor' => '10']]]), $this->guard($con), $this->audit());

        $this->assertSame([['1305', '01'], ['4110', '01']], array_map(static fn (array $row): array => [$row[0], $row[2]], $this->rows($con, sprintf(self::VOUCHER, $number))));
    }

    public function test_legacy_quirk_the_amounts_are_not_rounded_and_only_the_latest_fiscal_year_of_the_income_posts(): void
    {
        $con = $this->settlementDatabase();

        // La línea 104 (40 %) no tiene cuentas en el centro de costo 02: no contabiliza.
        $number = $this->recorder($con)->create($this->settlement(['lineas' => [['ingreso' => '16', 'seccion' => '16', 'fuente' => '', 'valor' => '100.123']]]), $this->guard($con), $this->audit());

        $this->assertSame([['1306', '60.0738', '0'], ['4110', '0', '60.0738']], array_map(static fn (array $row): array => [$row[0], $row[4], $row[5]], $this->rows($con, sprintf(self::VOUCHER, $number))));
    }

    #[DataProvider('accountings')]
    public function test_fix_a_badly_parametrized_income_is_refused_and_nothing_is_written(string $accounting): void
    {
        $con = $this->settlementDatabase();
        $before = $this->rows($con, self::EVERYTHING);
        $bad = $this->settlement(['causacion' => $accounting, 'lineas' => [['ingreso' => '19', 'seccion' => '21', 'fuente' => '', 'valor' => '10']]]);

        $this->assertRefused(fn () => $this->recorder($con)->create($bad, $this->guard($con), $this->audit()));
        $this->assertRefused(fn () => $this->recorder($con)->update(10, $bad, $this->guard($con), $this->audit()));

        $this->assertSame($before, $this->rows($con, self::EVERYTHING));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function accountings(): array
    {
        return ['con causación' => ['1'], 'sin causación' => ['2']];
    }

    public function test_with_the_date_restriction_the_settlements_follow_the_order_of_their_dates(): void
    {
        $con = $this->settlementDatabase();
        $con->query("UPDATE configbasica SET restriccion_fechas = 'S'");
        $before = $this->rows($con, self::EVERYTHING);

        // La última vigente es la 16; la 15 y su reversión no cuentan.
        $this->expectExceptionObject(new InvalidLiquidacion('La fecha no puede ser anterior a la de la liquidación 16 (07/03/2026).'));
        try {
            $this->recorder($con)->create($this->settlement(['fecha' => '2026-03-06']), $this->guard($con), $this->audit());
        } finally {
            $this->assertSame($before, $this->rows($con, self::EVERYTHING));
        }
    }

    public function test_a_closed_date_is_refused(): void
    {
        $con = $this->settlementDatabase();
        $before = $this->rows($con, self::EVERYTHING);
        $closed = $this->settlement(['fecha' => '2025-12-31']);
        $message = 'No es posible guardar, la fecha está bloqueada.';

        $this->assertRefused(fn () => $this->recorder($con)->create($closed, $this->guard($con), $this->audit()), $message);
        $this->assertRefused(fn () => $this->recorder($con)->update(10, $closed, $this->guard($con), $this->audit()), $message);
        // También la fecha que ya tenía.
        $con->query("UPDATE tesosinrecaudos SET fecha = '2025-12-31' WHERE id_recaudo = 10");
        $this->assertRefused(fn () => $this->recorder($con)->update(10, $this->settlement(), $this->guard($con), $this->audit()), $message);
        $this->assertRefused(fn () => $this->recorder($con)->annul(10, $this->guard($con), $this->audit()), 'No es posible anular, la fecha está bloqueada.');
        $this->assertRefused(fn () => $this->recorder($con)->reflect(10, $this->guard($con), $this->audit()), 'No es posible reflejar, la fecha está bloqueada.');

        $this->assertSame($before, $this->rows($con, self::EVERYTHING));
    }

    public function test_editing_rewrites_everything_and_audits_what_changed(): void
    {
        $con = $this->settlementDatabase();
        $number = $this->recorder($con)->create($this->settlement(), $this->guard($con), $this->audit());
        $con->query('DELETE FROM auditoria');

        $this->recorder($con)->update($number, $this->settlement([
            'fecha' => '2026-04-01', 'tercero' => '1007', 'mediopago' => 'SSF', 'concepto' => 'Otro concepto',
            'lineas' => [['ingreso' => '13', 'seccion' => '16', 'fuente' => '1.2.3', 'valor' => '700']],
        ]), $this->guard($con), $this->audit());

        $this->assertSame([['2026-04-01', '1007', 'OTRO CONCEPTO', '700', '2', 'S']], $this->rows($con, "SELECT fecha, tercero, concepto, valortotal, medio_pago, estado FROM tesosinrecaudos WHERE id_recaudo = {$number}"));
        $this->assertSame([['13', '700']], $this->rows($con, "SELECT ingreso, valor FROM tesosinrecaudos_det WHERE id_recaudo = {$number}"));
        $this->assertSame([['1306', '1007', '700', '0'], ['4110', '1007', '0', '700']], $this->rows($con, "SELECT cuenta, tercero, valdebito, valcredito FROM comprobante_det WHERE tipo_comp = 26 AND numerotipo = {$number} ORDER BY id_det"));
        $this->assertSame([['1']], $this->rows($con, "SELECT COUNT(*) FROM comprobante_cab WHERE tipo_comp = 26 AND numerotipo = {$number}"));
        $this->assertSame([['editar', (string) $number]], $this->rows($con, 'SELECT accion, consecutivo FROM auditoria'));
        $detail = json_encode($this->auditDetail($con), JSON_UNESCAPED_UNICODE);
        foreach (['ARRIENDO DE ABRIL', 'OTRO CONCEPTO', '1007', 'SSF', '700'] as $shown) {
            $this->assertStringContainsString($shown, (string) $detail);
        }
    }

    public function test_fix_the_no_accounting_prefix_is_not_repeated_and_the_voucher_goes_and_comes_back(): void
    {
        $con = $this->settlementDatabase();
        $number = $this->recorder($con)->create($this->settlement(), $this->guard($con), $this->audit());
        $stored = fn (): array => $this->rows($con, "SELECT concepto, IF(id_comp = 0, 'sin', 'con') FROM tesosinrecaudos WHERE id_recaudo = {$number}")[0];
        $prefixed = 'ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE - ARRIENDO DE ABRIL';

        $this->recorder($con)->update($number, $this->settlement(['causacion' => '2']), $this->guard($con), $this->audit());
        $this->assertSame([$prefixed, 'sin'], $stored());
        $this->assertSame([], $this->rows($con, sprintf(self::VOUCHER, $number)));

        $this->recorder($con)->update($number, $this->settlement(['causacion' => '2', 'concepto' => $prefixed]), $this->guard($con), $this->audit());
        $this->assertSame([$prefixed, 'sin'], $stored());

        $this->recorder($con)->update($number, $this->settlement(['concepto' => $prefixed]), $this->guard($con), $this->audit());
        $this->assertSame(['ARRIENDO DE ABRIL', 'con'], $stored());
        $this->assertCount(2, $this->rows($con, sprintf(self::VOUCHER, $number)));
    }

    #[DataProvider('unchangeable')]
    public function test_fix_only_an_active_settlement_without_an_active_collection_is_edited_or_annulled(int $number, string $message): void
    {
        $con = $this->settlementDatabase();
        $before = $this->rows($con, self::EVERYTHING);

        $this->assertRefused(fn () => $this->recorder($con)->update($number, $this->settlement(), $this->guard($con), $this->audit()), $message.'actualizar.');
        $this->assertRefused(fn () => $this->recorder($con)->annul($number, $this->guard($con), $this->audit()), $message.'anular.');

        $this->assertSame($before, $this->rows($con, self::EVERYTHING));
    }

    /**
     * @return array<string, array{int, string}>
     */
    public static function unchangeable(): array
    {
        $state = 'Este documento está anulado, reversado o pagado, no se puede ';

        return [
            'pagada' => [12, $state],
            'activa con recaudo' => [13, 'La liquidación 13 ya tiene el recaudo 2, no se puede '],
            'anulada' => [14, $state],
            'reversada' => [15, $state],
        ];
    }

    public function test_one_that_does_not_exist_is_refused(): void
    {
        $con = $this->settlementDatabase();

        $this->assertRefused(fn () => $this->recorder($con)->update(99, $this->settlement(), $this->guard($con), $this->audit()), 'La liquidación 99 no existe.');
        $this->assertRefused(fn () => $this->recorder($con)->annul(99, $this->guard($con), $this->audit()), 'La liquidación 99 no existe.');
        $this->assertRefused(fn () => $this->recorder($con)->reflect(99, $this->guard($con), $this->audit()), 'La liquidación 99 no existe.');
    }

    public function test_annulling_annuls_the_voucher_keeps_the_incomes_and_audits(): void
    {
        $con = $this->settlementDatabase();
        $number = $this->recorder($con)->create($this->settlement(), $this->guard($con), $this->audit());
        $con->query('DELETE FROM auditoria');

        $this->recorder($con)->annul($number, $this->guard($con), $this->audit());
        // La 16 no tiene comprobante, y su único recaudo está anulado.
        $this->recorder($con)->annul(16, $this->guard($con), $this->audit());

        $this->assertSame([['N'], ['N']], $this->rows($con, "SELECT estado FROM tesosinrecaudos WHERE id_recaudo IN (16, {$number})"));
        $this->assertSame([['0']], $this->rows($con, "SELECT estado FROM comprobante_cab WHERE tipo_comp = 26 AND numerotipo = {$number}"));
        $this->assertSame([['S'], ['S']], $this->rows($con, "SELECT estado FROM tesosinrecaudos_det WHERE id_recaudo = {$number}"));
        $this->assertSame([['anular', (string) $number], ['anular', '16']], $this->rows($con, 'SELECT accion, consecutivo FROM auditoria ORDER BY id'));
        $this->assertContains('Estado|Pendiente de recaudo → Anulada', $this->auditDetail($con)['cabecera']);
    }

    public function test_legacy_quirk_reflecting_books_a_settlement_that_does_not_require_accounting_in_any_state_but_annulled(): void
    {
        $con = $this->settlementDatabase();
        $header = "SELECT id_recaudo, fecha, concepto, valortotal, estado FROM tesosinrecaudos WHERE tipo_mov = '101' ORDER BY id_recaudo";
        $lines = 'SELECT * FROM tesosinrecaudos_det ORDER BY id_det';
        $before = [$this->rows($con, $header), $this->rows($con, $lines)];

        foreach ([11, 12, 15] as $number) {
            $this->recorder($con)->reflect($number, $this->guard($con), $this->audit());
        }

        $this->assertSame([['11'], ['12'], ['15']], $this->rows($con, 'SELECT numerotipo FROM comprobante_cab WHERE tipo_comp = 26 ORDER BY numerotipo'));
        $this->assertSame([['1306', '500', '0'], ['4110', '0', '500']], $this->rows($con, 'SELECT cuenta, valdebito, valcredito FROM comprobante_det WHERE tipo_comp = 26 AND numerotipo = 11 ORDER BY id_det'));
        // La cabecera (menos id_comp) y los ingresos quedan iguales.
        $this->assertSame($before, [$this->rows($con, $header), $this->rows($con, $lines)]);
        $this->assertSame([['reflejar', OrigenIngreso::Internos->settlementReflectAudit()]], $this->rows($con, 'SELECT DISTINCT accion, nombre_funcion FROM auditoria'));
        $this->assertStringContainsString('1306', (string) json_encode($this->auditDetail($con)));

        $this->assertRefused(fn () => $this->recorder($con)->reflect(14, $this->guard($con), $this->audit()), 'Este documento fue anulado, no se puede reflejar.');
    }

    public function test_reflecting_does_not_check_the_parametrization(): void
    {
        $con = $this->settlementDatabase();
        $con->query("UPDATE tesoingresos_det SET porcentaje = '50' WHERE codigo = '13'");

        $this->recorder($con)->reflect(11, $this->guard($con), $this->audit());

        $this->assertSame([['250', '0'], ['0', '250']], $this->rows($con, 'SELECT valdebito, valcredito FROM comprobante_det WHERE tipo_comp = 26 AND numerotipo = 11 ORDER BY id_det'));
    }

    /**
     * @return array<string, mixed>
     */
    private function auditDetail(mysqli $con): array
    {
        return json_decode($this->rows($con, 'SELECT detalle FROM auditoria ORDER BY id LIMIT 1')[0][0], true);
    }

    private function assertRefused(callable $action, ?string $message = null): void
    {
        try {
            $action();
            $this->fail('Debía rechazarse.');
        } catch (InvalidLiquidacion $e) {
            $message === null ? $this->assertNotSame('', $e->getMessage()) : $this->assertSame($message, $e->getMessage());
        }
    }

    /**
     * Corre el SQL de la migración que quita el índice único.
     */
    private function migrate(mysqli $con): void
    {
        $source = (string) file_get_contents(dirname(__DIR__, 5).'/Database/Migraciones/2026_12_23_000109_alter_tesosinrecaudos_id_comp.php');
        $this->assertSame(1, preg_match('/update\("([^"]+)"/', $source, $match));
        $con->query($match[1]);
    }
}

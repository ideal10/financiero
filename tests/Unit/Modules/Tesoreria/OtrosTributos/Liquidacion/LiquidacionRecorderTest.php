<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\OtrosTributos\Liquidacion;

use Modules\Tesoreria\OtrosTributos\Liquidacion\InvalidLiquidacion;
use Modules\Tesoreria\OtrosTributos\Liquidacion\LiquidacionForm;
use Modules\Tesoreria\OtrosTributos\Liquidacion\LiquidacionLine;
use Modules\Tesoreria\OtrosTributos\Liquidacion\NuevaLiquidacion;
use mysqli;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LiquidacionRecorderTest extends TestCase
{
    use LiquidacionTables;

    private const string VOUCHER = 'SELECT cuenta, tercero, centrocosto, detalle, valdebito, valcredito FROM comprobante_det WHERE tipo_comp = 2 AND numerotipo = %d ORDER BY id_det';

    private const string EVERYTHING = "SELECT 'cab', COUNT(*), SUM(valortotal), GROUP_CONCAT(estado) FROM tesorecaudos UNION ALL SELECT 'det', COUNT(*), SUM(valor), '' FROM tesorecaudos_det UNION ALL SELECT 'comp', COUNT(*), SUM(total), '' FROM comprobante_cab UNION ALL SELECT 'aud', COUNT(*), 0, '' FROM auditoria";

    public function test_it_saves_the_header_the_incomes_the_voucher_and_the_audit(): void
    {
        $con = $this->settlementDatabase();

        $number = $this->recorder($con)->create($this->settlement(), $this->guard($con), $this->audit());

        $this->assertSame(17, $number);
        $this->assertSame([['2026-03-10', '2026', 'Arriendo de abril', '892', '5600.25', 'S']], $this->rows($con, 'SELECT fecha, vigencia, concepto, tercero, valortotal, estado FROM tesorecaudos WHERE id_recaudo = 17'));
        $this->assertSame([['13', '600.25', 'S', ''], ['14', '5000', 'S', '']], $this->rows($con, 'SELECT ingreso, valor, estado, fuente FROM tesorecaudos_det WHERE id_recaudo = 17 ORDER BY id_det'));
        // Cada ingreso, débito y crédito, con las cuentas más nuevas del centro de costo de su sección; el 14 también, aunque no esté marcado como gravado.
        $this->assertSame([
            ['1306', '892', '02', 'Otros recaudos al concepto con codigo 13 y descripcion Arriendo', '600.25', '0'],
            ['4110', '892', '02', 'Otros recaudos al concepto con codigo 13 y descripcion Arriendo', '0', '600.25'],
            ['1307', '892', '02', 'Otros recaudos al concepto con codigo 14 y descripcion Copias', '5000', '0'],
            ['4120', '892', '02', 'Otros recaudos al concepto con codigo 14 y descripcion Copias', '0', '5000'],
        ], $this->rows($con, sprintf(self::VOUCHER, 17)));
        $this->assertSame([['5600.25', '5600.25', '5600.25']], $this->rows($con, 'SELECT total, total_debito, total_credito FROM comprobante_cab WHERE tipo_comp = 2 AND numerotipo = 17'));
        $this->assertSame([['4', '109', '3', 'crear', 'Liquidación otros tributos', '17']], $this->rows($con, 'SELECT modulo_id, opcion_id, usuario_id, accion, nombre_funcion, consecutivo FROM auditoria'));
        $detail = $this->auditText($con);
        foreach (['892', 'Arriendo de abril', '5,600.25', '13-Arriendo', '600.25', '14-Copias', '5,000.00'] as $shown) {
            $this->assertStringContainsString($shown, $detail);
        }
    }

    public function test_fix_the_settlement_points_to_its_voucher_again(): void
    {
        $con = $this->settlementDatabase();

        $this->recorder($con)->create($this->settlement(), $this->guard($con), $this->audit());

        $link = $this->rows($con, 'SELECT id_comp FROM tesorecaudos WHERE id_recaudo = 17');
        $this->assertNotSame([['0']], $link);
        $this->assertSame($this->rows($con, 'SELECT id_comp FROM comprobante_cab WHERE tipo_comp = 2 AND numerotipo = 17'), $link);
    }

    public function test_each_share_is_rounded_to_cents_and_a_section_without_a_cost_center_books_on_01(): void
    {
        $con = $this->settlementDatabase();

        $this->recorder($con)->create($this->settlement(['lineas' => [['ingreso' => '16', 'valor' => '100.33']]]), $this->guard($con), $this->audit());

        // Solo la última vigencia (60 y 40 %), no la de 2025.
        $this->assertSame(
            [['1306', '02', '60.2', '0'], ['4110', '02', '0', '60.2'], ['1305', '01', '40.13', '0'], ['4111', '01', '0', '40.13']],
            array_map(static fn (array $row): array => [$row[0], $row[2], $row[4], $row[5]], $this->rows($con, sprintf(self::VOUCHER, 17))),
        );
    }

    public function test_fix_an_income_without_accounts_is_refused_and_nothing_is_written(): void
    {
        $con = $this->settlementDatabase();
        $before = $this->rows($con, self::EVERYTHING);
        $bad = new NuevaLiquidacion('2026-03-10', '892', 'Sin cuentas', [new LiquidacionLine('19', 'Sin cuenta', '10.00')]);

        $this->assertRefused(fn () => $this->recorder($con)->create($bad, $this->guard($con), $this->audit()));
        $this->assertRefused(fn () => $this->recorder($con)->update(10, $bad, $this->guard($con), $this->audit()));

        $this->assertSame($before, $this->rows($con, self::EVERYTHING));
    }

    public function test_with_the_date_restriction_the_settlements_follow_the_order_of_their_dates(): void
    {
        $con = $this->settlementDatabase();
        $con->query("UPDATE configbasica SET restriccion_fechas = 'S'");
        $before = $this->rows($con, self::EVERYTHING);
        $early = $this->settlement(['fecha' => '2026-03-06']);

        $this->assertRefused(fn () => $this->recorder($con)->create($early, $this->guard($con), $this->audit()), 'La fecha no puede ser anterior a la de la liquidación 16 (07/03/2026).');
        $this->assertRefused(fn () => $this->recorder($con)->update(10, $early, $this->guard($con), $this->audit()));
        $this->assertSame($before, $this->rows($con, self::EVERYTHING));

        $this->recorder($con)->update(10, $this->settlement(['fecha' => '2026-03-02']), $this->guard($con), $this->audit());
        $this->assertSame([['2026-03-02']], $this->rows($con, 'SELECT fecha FROM tesorecaudos WHERE id_recaudo = 10'));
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
        $con->query("UPDATE tesorecaudos SET fecha = '2025-12-31' WHERE id_recaudo = 10");
        $this->assertRefused(fn () => $this->recorder($con)->update(10, $this->settlement(), $this->guard($con), $this->audit()), $message);
        $this->assertRefused(fn () => $this->recorder($con)->annul(10, $this->guard($con), $this->audit()), 'No es posible anular, la fecha está bloqueada.');

        $this->assertSame($before, $this->rows($con, self::EVERYTHING));
    }

    public function test_editing_rewrites_everything_and_audits_what_changed(): void
    {
        $con = $this->settlementDatabase();
        $number = $this->recorder($con)->create($this->settlement(), $this->guard($con), $this->audit());
        $con->query('DELETE FROM auditoria');
        $lines = [['ingreso' => '14', 'cantidad' => '', 'valor' => 5000]];
        $edited = (new LiquidacionForm($this->catalog()))->settlement($this->posted(['fecha' => '2026-04-01', 'tercero' => '1007', 'concepto' => 'Otro concepto', 'lineas' => $lines]), $this->repository()->find($number)->lines ?? []);

        $this->recorder($con)->update($number, $edited, $this->guard($con), $this->audit());

        $this->assertSame([['2026-04-01', '1007', 'Otro concepto', '5000', 'S']], $this->rows($con, "SELECT fecha, tercero, concepto, valortotal, estado FROM tesorecaudos WHERE id_recaudo = {$number}"));
        $this->assertSame([['14', '5000']], $this->rows($con, "SELECT ingreso, valor FROM tesorecaudos_det WHERE id_recaudo = {$number}"));
        $this->assertSame([['1307', '1007', '5000', '0'], ['4120', '1007', '0', '5000']], $this->rows($con, "SELECT cuenta, tercero, valdebito, valcredito FROM comprobante_det WHERE tipo_comp = 2 AND numerotipo = {$number} ORDER BY id_det"));
        $this->assertSame([['1', '2026-04-01']], $this->rows($con, "SELECT COUNT(*), MAX(fecha) FROM comprobante_cab WHERE tipo_comp = 2 AND numerotipo = {$number}"));
        $this->assertSame([['editar', (string) $number]], $this->rows($con, 'SELECT accion, consecutivo FROM auditoria'));
        $detail = $this->auditText($con);
        foreach (['Arriendo de abril', 'Otro concepto', '1007', '1306', '600.25'] as $shown) {
            $this->assertStringContainsString($shown, $detail);
        }
    }

    #[DataProvider('unchangeable')]
    public function test_fix_only_an_active_settlement_without_an_active_receipt_is_edited_or_annulled(int $number, string $message): void
    {
        $con = $this->settlementDatabase();
        $before = $this->rows($con, self::EVERYTHING);

        $this->assertRefused(fn () => $this->recorder($con)->update($number, $this->settlement(), $this->guard($con), $this->audit()), str_replace('?', 'actualizar', $message));
        $this->assertRefused(fn () => $this->recorder($con)->annul($number, $this->guard($con), $this->audit()), str_replace('?', 'anular', $message));

        $this->assertSame($before, $this->rows($con, self::EVERYTHING));
    }

    /**
     * @return array<string, array{int, string}>
     */
    public static function unchangeable(): array
    {
        $state = 'Este documento está anulado, reversado o pagado, no se puede ?.';

        return [
            'pagada' => [12, $state],
            'activa con recibo' => [13, 'La liquidación 13 ya tiene el recibo de caja 2, no se puede ?.'],
            'anulada' => [14, $state],
            'reversada' => [15, $state],
            'no existe' => [99, 'La liquidación 99 no existe.'],
        ];
    }

    public function test_annulling_annuls_the_voucher_keeps_the_incomes_and_audits(): void
    {
        $con = $this->settlementDatabase();
        $number = $this->recorder($con)->create($this->settlement(), $this->guard($con), $this->audit());
        $con->query('DELETE FROM auditoria');

        $this->recorder($con)->annul($number, $this->guard($con), $this->audit());
        // La 16 no tiene comprobante, y su recibo de otros tributos está anulado.
        $this->recorder($con)->annul(16, $this->guard($con), $this->audit());

        $this->assertSame([['16', 'N'], ['17', 'N']], $this->rows($con, 'SELECT id_recaudo, estado FROM tesorecaudos WHERE id_recaudo >= 16 ORDER BY id_recaudo'));
        $this->assertSame([['0']], $this->rows($con, "SELECT estado FROM comprobante_cab WHERE tipo_comp = 2 AND numerotipo = {$number}"));
        $this->assertSame([['2']], $this->rows($con, "SELECT COUNT(*) FROM tesorecaudos_det WHERE id_recaudo = {$number}"));
        $this->assertSame([['anular', '17'], ['anular', '16']], $this->rows($con, 'SELECT accion, consecutivo FROM auditoria ORDER BY id'));
        $detail = $this->auditText($con);
        foreach (['Pendiente de recaudo → Anulada', 'Activo → Anulado', 'No tiene', 'Arriendo de abril', '5,600.25'] as $shown) {
            $this->assertStringContainsString($shown, $detail);
        }
    }

    public function test_the_electronic_invoice_is_registered_replaced_and_removed(): void
    {
        $con = $this->settlementDatabase();
        $number = $this->recorder($con)->create($this->settlement(), $this->guard($con), $this->audit());
        $invoices = "SELECT factura_electronica FROM tesorecaudo_factura_elec WHERE id_tesorecaudo = {$number}";
        // Una pagada también se factura.
        $con->query("UPDATE tesorecaudos SET estado = 'P' WHERE id_recaudo = {$number}");
        $con->query('DELETE FROM auditoria');

        $this->recorder($con)->registerInvoice($number, ' AC-9 ', $this->audit());
        $this->assertSame([['AC-9']], $this->rows($con, $invoices));
        $this->assertStringContainsString('Sin registrar → AC-9', $this->auditText($con));

        $this->recorder($con)->registerInvoice($number, 'AC-9', $this->audit());
        $this->assertCount(1, $this->rows($con, 'SELECT id FROM auditoria'), 'Sin cambios no se audita.');

        $this->recorder($con)->registerInvoice($number, 'AC-10', $this->audit());
        $this->assertSame([['AC-10']], $this->rows($con, $invoices));
        $this->recorder($con)->registerInvoice($number, '', $this->audit());
        $this->assertSame([], $this->rows($con, $invoices));
    }

    public function test_the_electronic_invoice_is_refused_when_it_cannot_be_registered(): void
    {
        $con = $this->settlementDatabase();
        $number = $this->recorder($con)->create($this->settlement(), $this->guard($con), $this->audit());

        $this->assertRefused(fn () => $this->recorder($con)->registerInvoice($number, str_repeat('9', 31), $this->audit()));
        $this->assertRefused(fn () => $this->recorder($con)->registerInvoice(9999, 'AC-1', $this->audit()), 'La liquidación 9999 no existe.');
        $this->recorder($con)->annul($number, $this->guard($con), $this->audit());
        $this->assertRefused(fn () => $this->recorder($con)->registerInvoice($number, 'AC-1', $this->audit()));
    }

    private function auditText(mysqli $con): string
    {
        return implode("\n", array_map(static fn (array $row): string => (string) json_encode(json_decode($row[0], true), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $this->rows($con, 'SELECT detalle FROM auditoria ORDER BY id')));
    }

    private function assertRefused(callable $action, ?string $message = null): void
    {
        try {
            $action();
        } catch (InvalidLiquidacion $e) {
            $message === null ? $this->assertNotSame('', $e->getMessage()) : $this->assertSame($message, $e->getMessage());

            return;
        }
        $this->fail('Debía rechazarse.');
    }
}

<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ReversionLiquidacion;

use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\ReversionLiquidacion\InvalidReversion;
use Modules\Tesoreria\ReversionLiquidacion\NuevaReversion;
use Modules\Tesoreria\ReversionLiquidacion\ReversionRecorder;
use Modules\Tesoreria\ReversionLiquidacion\TipoLiquidacion;
use mysqli;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Lo que escribe una reversión y cuándo se rechaza.
 */
final class ReversionRecorderTest extends TestCase
{
    use ReversionTables;

    /**
     * @return array<string, array{TipoLiquidacion}>
     */
    public static function types(): array
    {
        return [
            'ingresos internos' => [TipoLiquidacion::IngresosInternos],
            'otros tributos' => [TipoLiquidacion::OtrosTributos],
            'recaudo transferencia' => [TipoLiquidacion::RecaudoTransferencia],
        ];
    }

    #[DataProvider('types')]
    public function test_it_reverses_the_liquidation_with_its_voucher_swapped_and_its_audit(TipoLiquidacion $type): void
    {
        $con = $this->reversionDatabase();
        $this->liquidation($con, $type, 7);

        $this->record($con, $type, $this->reversal(concept: 'Por cambio de código'));

        $this->assertSame(
            [['R', '2026-03-10', 'Por cambio de código']],
            $this->rows($con, "SELECT estado, fecha_reversion, concepto_reversion FROM {$type->table()}"),
        );
        $reversalType = (string) $type->reversalVoucherType();
        $this->assertSame(
            [[$reversalType, '7', '2026-03-10', 'Por cambio de código', '1000', '1000', '1']],
            $this->rows($con, "SELECT tipo_comp, numerotipo, fecha, concepto, total_debito, total_credito, estado FROM comprobante_cab WHERE tipo_comp = {$reversalType}"),
        );
        $this->assertSame([
            ['111005', '900', '01', 'reversion Ingreso', '0', '1000'],
            ['4101', '900', '01', 'reversion Matriculas', '600', '0'],
            ['4102', '900', '01', 'reversion Certificados', '400', '0'],
        ], $this->rows($con, "SELECT cuenta, tercero, centrocosto, detalle, valdebito, valcredito FROM comprobante_det WHERE tipo_comp = {$reversalType} ORDER BY id_det"));
        // The liquidation's own voucher stays as it was.
        $this->assertSame([['3']], $this->rows($con, "SELECT COUNT(*) FROM comprobante_det WHERE tipo_comp = {$type->voucherType()} AND estado = '1'"));

        $audit = $this->rows($con, 'SELECT modulo_id, opcion_id, usuario_id, accion, nombre_funcion, consecutivo, detalle FROM auditoria');
        $this->assertSame(['4', '77', '3', 'reversar', $type->title(), '7'], array_slice($audit[0], 0, 6));
        $detail = json_decode($audit[0][6], true);
        $this->assertContains('Estado|Activa → Reversada', $detail['cabecera']);
        $this->assertContains('Concepto reversión|Por cambio de código', $detail['cabecera']);
        $this->assertSame(['Cuenta', 'Tercero', 'C. costo', 'Detalle', 'Débito', 'Crédito'], $detail['detalle']['columnas']);
        $this->assertSame('4101|900|01|reversion Matriculas|600.00|0.00', $detail['detalle']['contenido'][1]);
    }

    #[DataProvider('types')]
    public function test_in_a_later_year_the_new_debits_post_to_the_deficit_account(TipoLiquidacion $type): void
    {
        $con = $this->reversionDatabase();
        $this->liquidation($con, $type, 7, date: '2025-11-20');

        $this->record($con, $type, $this->reversal(date: '2026-02-01'));

        $this->assertSame([
            ['111005', '0', '1000'],
            ['311002', '600', '0'],
            ['311002', '400', '0'],
        ], $this->rows($con, "SELECT cuenta, valdebito, valcredito FROM comprobante_det WHERE tipo_comp = {$type->reversalVoucherType()} ORDER BY id_det"));
    }

    #[DataProvider('types')]
    public function test_a_later_year_without_the_deficit_account_is_refused(TipoLiquidacion $type): void
    {
        $con = $this->reversionDatabase();
        $con->query("DELETE FROM dominios WHERE nombre_dominio = 'CUENTA_DEFICIT'");
        $this->liquidation($con, $type, 7, date: '2025-11-20');

        // Ingresos internos posted the lines with a blank account; now it is refused as in the other two.
        $this->assertRefused($con, $type, $this->reversal(date: '2026-02-01'), ReversionRecorder::NO_DEFICIT_ACCOUNT);
    }

    public function test_a_negative_amount_becomes_zero_on_the_other_side(): void
    {
        $con = $this->reversionDatabase();
        $type = TipoLiquidacion::OtrosTributos;
        $this->liquidation($con, $type, 7);
        // Still balanced: credits 1100 and -100 against the 1000 debit.
        $con->query("UPDATE comprobante_det SET valcredito = 1100 WHERE cuenta = '4101'");
        $con->query("UPDATE comprobante_det SET valcredito = -100 WHERE cuenta = '4102'");

        // The legacy loop kept a side only when it was above 0: the -100 credit gives no debit, so the
        // reversal does not balance and the voucher store refuses it, as it refused the legacy screen.
        try {
            $this->record($con, $type, $this->reversal());
            $this->fail('An unbalanced reversal was saved.');
        } catch (InvalidComprobanteWrite) {
        }
        $this->assertSame([['S']], $this->rows($con, 'SELECT estado FROM tesorecaudos'));
    }

    #[DataProvider('types')]
    public function test_only_a_pending_liquidation_is_reversed(TipoLiquidacion $type): void
    {
        $con = $this->reversionDatabase();
        $this->liquidation($con, $type, 7, status: 'P');
        $this->liquidation($con, $type, 8, status: 'N');

        $this->assertRefused($con, $type, $this->reversal(liquidation: 7), 'La liquidación 7 no está activa sin pagar: no se puede reversar.');
        $this->assertRefused($con, $type, $this->reversal(liquidation: 8), 'La liquidación 8 no está activa sin pagar: no se puede reversar.');
        $this->assertRefused($con, $type, $this->reversal(liquidation: 9), 'La liquidación 9 no existe.');
    }

    #[DataProvider('types')]
    public function test_a_liquidation_is_reversed_once(TipoLiquidacion $type): void
    {
        $con = $this->reversionDatabase();
        $this->liquidation($con, $type, 7);
        $this->record($con, $type, $this->reversal());

        $this->assertRefused($con, $type, $this->reversal(), 'La liquidación 7 no está activa sin pagar: no se puede reversar.', vouchers: 2);
    }

    #[DataProvider('types')]
    public function test_a_liquidation_with_a_live_collection_is_refused_even_in_s(TipoLiquidacion $type): void
    {
        $con = $this->reversionDatabase();
        $this->liquidation($con, $type, 7);
        $this->collection($con, $type, 7);

        $this->assertRefused($con, $type, $this->reversal(), 'La liquidación 7 ya tiene recaudo: no se puede reversar.');
    }

    #[DataProvider('types')]
    public function test_an_annulled_collection_does_not_block_the_reversal(TipoLiquidacion $type): void
    {
        $con = $this->reversionDatabase();
        $this->liquidation($con, $type, 7);
        $this->collection($con, $type, 7, 'N');

        $this->record($con, $type, $this->reversal());

        $this->assertSame([['R']], $this->rows($con, "SELECT estado FROM {$type->table()}"));
    }

    public function test_a_liquidation_without_an_active_voucher_is_refused(): void
    {
        $con = $this->reversionDatabase();
        $type = TipoLiquidacion::IngresosInternos;
        $this->liquidation($con, $type, 7);
        $con->query("UPDATE comprobante_cab SET estado = '0'");

        $this->assertRefused($con, $type, $this->reversal(), 'La liquidación 7 no tiene un asiento contable activo que reversar. Si no se va a recaudar, anúlela desde su pantalla.');
    }

    public function test_in_a_later_year_the_balance_accounts_keep_their_own_account(): void
    {
        $con = $this->reversionDatabase();
        $type = TipoLiquidacion::IngresosInternos;
        $this->liquidation($con, $type, 7, date: '2025-11-20');
        // Los 400 son de un tercero: el pasivo no se cierra con el año.
        $con->query("UPDATE comprobante_det SET cuenta = '240720' WHERE cuenta = '4102'");

        $preview = (new ReversionRecorder($con))->preview($type, 7, '2026-02-01');

        $this->assertSame(['111005', '311002', '240720'], array_map(static fn ($line): string => $line->account, $preview['lines']));
        $this->assertSame('311002', $preview['deficit_account']);
    }

    public function test_the_deficit_account_is_only_asked_when_a_line_needs_it(): void
    {
        $con = $this->reversionDatabase();
        $type = TipoLiquidacion::IngresosInternos;
        $this->liquidation($con, $type, 7, date: '2025-11-20');
        $con->query("DELETE FROM dominios WHERE nombre_dominio = 'CUENTA_DEFICIT'");
        $con->query("UPDATE comprobante_det SET cuenta = '240720' WHERE cuenta LIKE '4%'");

        $this->record($con, $type, $this->reversal(date: '2026-02-01'));

        $this->assertSame([['R']], $this->rows($con, 'SELECT estado FROM tesosinrecaudos'));
    }

    #[DataProvider('types')]
    public function test_the_preview_is_what_gets_saved_and_saves_nothing(TipoLiquidacion $type): void
    {
        $con = $this->reversionDatabase();
        $this->liquidation($con, $type, 7);

        $preview = (new ReversionRecorder($con))->preview($type, 7, '2026-03-10');

        $this->assertSame([['S', '1', '0']], $this->rows($con, "SELECT (SELECT estado FROM {$type->table()}), (SELECT COUNT(*) FROM comprobante_cab), (SELECT COUNT(*) FROM auditoria)"));
        $this->assertSame('', $preview['deficit_account']);
        $this->record($con, $type, $this->reversal());
        $this->assertSame(
            $this->rows($con, "SELECT cuenta, detalle, valdebito, valcredito FROM comprobante_det WHERE tipo_comp = {$type->reversalVoucherType()} ORDER BY id_det"),
            array_map(static fn ($line): array => [$line->account, $line->detail, (string) (float) $line->debit, (string) (float) $line->credit], $preview['lines']),
        );
    }

    public function test_the_date_cannot_be_before_the_liquidation(): void
    {
        $con = $this->reversionDatabase();
        $type = TipoLiquidacion::IngresosInternos;
        $this->liquidation($con, $type, 7, date: '2026-03-15');

        $this->assertRefused($con, $type, $this->reversal(date: '2026-03-14'), 'La fecha de reversión no puede ser anterior a la de la liquidación (15/03/2026).');
    }

    public function test_a_closed_period_saves_nothing(): void
    {
        $con = $this->reversionDatabase();
        $type = TipoLiquidacion::IngresosInternos;
        $this->liquidation($con, $type, 7, date: '2026-01-10');
        $con->query("UPDATE dominios SET valor_final = '2026-04-01' WHERE nombre_dominio = 'PERMISO_MODIFICA_DOC'");

        try {
            $this->record($con, $type, $this->reversal());
            $this->fail('It reversed in a closed period.');
        } catch (InvalidComprobanteWrite) {
        }

        $this->assertSame([['S', '1', '0']], $this->rows($con, "SELECT (SELECT estado FROM tesosinrecaudos), (SELECT COUNT(*) FROM comprobante_cab), (SELECT COUNT(*) FROM auditoria)"));
    }

    public function test_a_legacy_301_row_is_left_alone(): void
    {
        $con = $this->reversionDatabase();
        $type = TipoLiquidacion::IngresosInternos;
        $this->liquidation($con, $type, 7);

        $this->record($con, $type, $this->reversal());

        $this->assertSame([['101', 'R']], $this->rows($con, 'SELECT tipo_mov, estado FROM tesosinrecaudos'));
    }

    private function reversal(int $liquidation = 7, string $date = '2026-03-10', string $concept = 'POR CAMBIO DE TERCERO'): NuevaReversion
    {
        return new NuevaReversion($liquidation, $date, $concept);
    }

    private function record(mysqli $con, TipoLiquidacion $type, NuevaReversion $reversal): void
    {
        (new ReversionRecorder($con))->record($type, $reversal, WriteGuard::forUser(new PeriodoCerrado($con), 'jdoe'), $this->auditContext());
    }

    private function assertRefused(mysqli $con, TipoLiquidacion $type, NuevaReversion $reversal, string $message, int $vouchers = 1): void
    {
        $before = $this->rows($con, "SELECT * FROM {$type->table()} ORDER BY id_recaudo");
        try {
            $this->record($con, $type, $reversal);
            $this->fail('The reversal was saved.');
        } catch (InvalidReversion $e) {
            $this->assertSame($message, $e->getMessage());
        }

        $this->assertSame($before, $this->rows($con, "SELECT * FROM {$type->table()} ORDER BY id_recaudo"));
        $this->assertSame([[(string) $vouchers]], $this->rows($con, 'SELECT COUNT(DISTINCT tipo_comp) FROM comprobante_cab WHERE numerotipo = 7'));
    }
}

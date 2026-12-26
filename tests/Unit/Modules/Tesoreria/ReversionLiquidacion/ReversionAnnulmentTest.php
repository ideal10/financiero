<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ReversionLiquidacion;

use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\ReversionLiquidacion\InvalidReversion;
use Modules\Tesoreria\ReversionLiquidacion\NuevaReversion;
use Modules\Tesoreria\ReversionLiquidacion\ReversionAnnulment;
use Modules\Tesoreria\ReversionLiquidacion\ReversionRecorder;
use Modules\Tesoreria\ReversionLiquidacion\TipoLiquidacion;
use mysqli;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ReversionAnnulmentTest extends TestCase
{
    use ReversionTables;

    /**
     * @return list<array{TipoLiquidacion}>
     */
    public static function types(): array
    {
        return array_map(static fn (TipoLiquidacion $type): array => [$type], TipoLiquidacion::cases());
    }

    #[DataProvider('types')]
    public function test_the_liquidation_is_pending_again_and_only_the_reversal_voucher_is_annulled(TipoLiquidacion $type): void
    {
        $con = $this->reversionDatabase();
        $this->liquidation($con, $type, 7);
        $this->liquidation($con, $type, 8);
        $this->reverse($con, $type, 7);
        $this->reverse($con, $type, 8);

        $this->annul($con, $type, 7);

        $this->assertSame([['7', 'S', '', ''], ['8', 'R', '2026-03-10', 'POR ERROR']], $this->rows($con, "SELECT id_recaudo, estado, fecha_reversion, concepto_reversion FROM {$type->table()} ORDER BY 1"));
        $reversalType = $type->reversalVoucherType();
        $this->assertSame([['7', '0'], ['8', '1']], $this->rows($con, "SELECT numerotipo, estado FROM comprobante_cab WHERE tipo_comp = {$reversalType} ORDER BY 1"));
        $this->assertSame([['7', '0', '3'], ['8', '1', '3']], $this->rows($con, "SELECT numerotipo, estado, COUNT(*) FROM comprobante_det WHERE tipo_comp = {$reversalType} GROUP BY 1, 2 ORDER BY 1"));
        $this->assertSame([['2']], $this->rows($con, "SELECT COUNT(*) FROM comprobante_cab WHERE tipo_comp = {$type->voucherType()} AND estado = '1'"));
        $this->assertNull($this->repository()->find($type, 7));
        $this->assertSame(7, $this->repository()->pendingLiquidation($type, 7)?->number);

        [$function, $number, $json] = $this->rows($con, "SELECT nombre_funcion, consecutivo, detalle FROM auditoria WHERE accion = 'anular'")[0];
        $this->assertSame([$type->title(), '7'], [$function, $number]);
        $detail = json_decode($json, true);
        $this->assertContains('Estado|Reversada → Pendiente de recaudo', $detail['cabecera']);
        $this->assertContains('Concepto reversión anulada|POR ERROR', $detail['cabecera']);
        $this->assertCount(3, $detail['detalle']['contenido']);
    }

    #[DataProvider('types')]
    public function test_it_can_be_reversed_again_and_the_voucher_has_only_the_new_lines(TipoLiquidacion $type): void
    {
        $con = $this->reversionDatabase();
        $this->liquidation($con, $type, 7);
        $this->reverse($con, $type, 7);
        $this->annul($con, $type, 7);

        $this->reverse($con, $type, 7, '2026-03-20', 'DE NUEVO');

        $reversal = $this->repository()->find($type, 7)?->toArray();
        $this->assertSame(['2026-03-20', 'DE NUEVO', 1000.0, 1000.0, true], [$reversal['date'], $reversal['concept'], $reversal['debit_total'], $reversal['credit_total'], $reversal['has_active_voucher']]);
        $this->assertSame([['1', '1']], $this->rows($con, "SELECT COUNT(*), SUM(estado) FROM comprobante_cab WHERE tipo_comp = {$type->reversalVoucherType()}"));
    }

    public function test_a_legacy_reversal_leaves_its_301_row_annulled(): void
    {
        $con = $this->reversionDatabase();
        $type = TipoLiquidacion::IngresosInternos;
        $this->liquidation($con, $type, 7, status: 'R');
        $con->query("INSERT INTO tesosinrecaudos (id_recaudo, id_comp, fecha, vigencia, concepto, tercero, valortotal, estado, tipo_mov, cc) VALUES (7, 900, '2026-03-12', '2026', 'POR DOBLE INGRESO', '900', 1000, 'R', '301', '01')");

        $this->annul($con, $type, 7);

        $this->assertSame([['101', 'S'], ['301', 'N']], $this->rows($con, 'SELECT tipo_mov, estado FROM tesosinrecaudos ORDER BY 1'));
        $detail = $this->rows($con, 'SELECT detalle FROM auditoria')[0][0];
        $this->assertContains('Concepto reversión anulada|POR DOBLE INGRESO', json_decode($detail, true)['cabecera']);
    }

    #[DataProvider('types')]
    public function test_only_a_reversed_liquidation_is_annulled(TipoLiquidacion $type): void
    {
        $con = $this->reversionDatabase();
        $this->liquidation($con, $type, 7);

        foreach ([7, 9] as $number) {
            try {
                $this->annul($con, $type, $number);
                $this->fail('Se anuló una reversión que no existe.');
            } catch (InvalidReversion $e) {
                $this->assertSame("La liquidación {$number} no existe o no está reversada.", $e->getMessage());
            }
        }
    }

    public function test_a_period_closed_on_the_reversal_date_changes_nothing_even_without_a_voucher(): void
    {
        $con = $this->reversionDatabase();
        $type = TipoLiquidacion::OtrosTributos;
        $this->liquidation($con, $type, 7);
        $this->reverse($con, $type, 7);
        $con->query("UPDATE comprobante_cab SET estado = '0' WHERE tipo_comp = 2002");
        $con->query("UPDATE dominios SET valor_final = '2026-04-01' WHERE nombre_dominio = 'PERMISO_MODIFICA_DOC'");

        try {
            $this->annul($con, $type, 7);
            $this->fail('Se anuló en un periodo cerrado.');
        } catch (InvalidComprobanteWrite) {
        }

        $this->assertSame([['R', '1']], $this->rows($con, 'SELECT (SELECT estado FROM tesorecaudos), (SELECT COUNT(*) FROM auditoria)'));
    }

    private function annul(mysqli $con, TipoLiquidacion $type, int $number): void
    {
        (new ReversionAnnulment($con))->annul($type, $number, $this->guard($con), $this->auditContext());
    }

    private function reverse(mysqli $con, TipoLiquidacion $type, int $number, string $date = '2026-03-10', string $concept = 'POR ERROR'): void
    {
        (new ReversionRecorder($con))->record($type, new NuevaReversion($number, $date, $concept), $this->guard($con), $this->auditContext());
    }

    private function guard(mysqli $con): WriteGuard
    {
        return WriteGuard::forUser(new PeriodoCerrado($con), 'jdoe');
    }
}

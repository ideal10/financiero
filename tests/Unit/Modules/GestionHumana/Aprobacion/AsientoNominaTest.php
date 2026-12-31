<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Aprobacion;

use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\GestionHumana\Aprobacion\AsientoNomina;
use Modules\GestionHumana\Aprobacion\LineaAsiento;
use Modules\GestionHumana\Liquidacion\InvalidLiquidacion;
use mysqli;
use PHPUnit\Framework\TestCase;

final class AsientoNominaTest extends TestCase
{
    use TablasAprobacion;

    /**
     * Se conserva lo de siempre: la cuenta más nueva del concepto, la más antigua del descuento y,
     * en inversión, la del sector.
     */
    public function test_el_pago_de_cada_empleado_con_sus_descuentos_y_aportes(): void
    {
        $asiento = (new AsientoNomina($this->tablasAprobacion()))->lineas(5, 'Abril', '2026-04-10');

        $this->assertSame([
            ['510101', '11', 'SUELDO mes de Abril', '1000', '0'],
            ['251101', '11', 'SUELDO mes de Abril', '0', '1000'],
            ['251101', '11', 'LIBRANZA mes de Abril', '50', '0'],
            ['242490', '900', 'LIBRANZA mes de Abril', '0', '50'],
            ['251101', '11', 'Aporte salud empleado mes de Abril', '40', '0'],
            ['242402', '800', 'Aporte salud empleado mes de Abril', '0', '40'],
            ['510106', '11', 'PRIMA mes de Abril', '200', '0'],
            ['251106', '11', 'PRIMA mes de Abril', '0', '200'],
        ], self::ver(LineaAsiento::de($asiento, '11')));
        $this->assertSame([['550101', '12', 'SUELDO mes de Abril', '500', '0'], ['251101', '12', 'SUELDO mes de Abril', '0', '500']], self::ver(LineaAsiento::de($asiento, '12')));
    }

    public function test_la_planilla_causa_lo_que_aporta_la_entidad(): void
    {
        $asiento = (new AsientoNomina($this->tablasAprobacion()))->lineas(6, 'Abril', '2026-04-10');

        $this->assertSame([
            ['510303', '800', 'Aporte salud empleador mes de Abril', '85', '0'],
            ['242403', '800', 'Aporte salud empleador mes de Abril', '0', '85'],
            ['510302', '803', 'Aporte caja compensación mes de Abril', '30', '0'],
            ['242404', '803', 'Aporte caja compensación mes de Abril', '0', '30'],
        ], self::ver(LineaAsiento::de($asiento)));
    }

    public function test_un_sueldo_sin_neto_no_lleva_su_linea(): void
    {
        $con = $this->tablasAprobacion();
        $con->query('UPDATE humnomina_det SET netopagar = 0');

        $this->assertSame('LIBRANZA mes de Abril', $this->detalles($con)[0]);
    }

    public function test_un_descuento_sin_situacion_de_fondos_va_a_la_cuenta_del_medio_de_pago(): void
    {
        $con = $this->tablasAprobacion();
        $con->query("UPDATE humretenempleados SET modo_pago = 'SSF'");
        $con->query("INSERT INTO tesomediodepagossf VALUES (7, '138490')");

        $linea = LineaAsiento::de((new AsientoNomina($con))->lineas(5, 'Abril', '2026-04-10'))[3];
        $this->assertSame(['138490', '899'], [$linea->account, $linea->thirdParty]);
    }

    /** Antes ese pago se quedaba por fuera del comprobante sin avisar. */
    public function test_dice_a_que_le_falta_la_cuenta(): void
    {
        $con = $this->tablasAprobacion();
        $con->query("DELETE FROM conceptoscontables_det WHERE codigo = '06'");

        $this->expectException(InvalidLiquidacion::class);
        $this->expectExceptionMessage('No tiene cuenta contable: PRIMA, centro de costo 01');
        $this->detalles($con);
    }

    /** @return list<string> */
    private function detalles(mysqli $con): array
    {
        return array_column(LineaAsiento::de((new AsientoNomina($con))->lineas(5, 'Abril', '2026-04-10')), 'detail');
    }

    /**
     * @param  list<ComprobanteLine>  $lineas
     * @return list<list<string>>
     */
    private static function ver(array $lineas): array
    {
        return array_map(static fn (ComprobanteLine $una): array => [$una->account, $una->thirdParty, $una->detail, $una->debit, $una->credit], $lineas);
    }
}

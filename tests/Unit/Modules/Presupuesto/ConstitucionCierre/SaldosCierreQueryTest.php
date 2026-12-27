<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\ConstitucionCierre;

use Modules\Presupuesto\ConstitucionCierre\LineaConstitucion;
use Modules\Presupuesto\ConstitucionCierre\SaldosCierreQuery;
use Modules\Presupuesto\ConstitucionCierre\TipoConstitucion;
use PHPUnit\Framework\TestCase;

/**
 * Qué se puede constituir al cierre de 2025 (ver ConstitucionDatabase).
 */
final class SaldosCierreQueryTest extends TestCase
{
    use ConstitucionDatabase;

    protected function setUp(): void
    {
        $this->constitucionDatabase();
    }

    /**
     * @param  list<LineaConstitucion>  $lineas
     * @return list<array{string, float}>
     */
    private static function valores(array $lineas): array
    {
        return array_map(static fn (LineaConstitucion $linea): array => [$linea->rp, $linea->valor], $lineas);
    }

    public function test_las_reservas_son_compromisos_menos_obligaciones(): void
    {
        $saldos = (new SaldosCierreQuery($this->db))->saldos(TipoConstitucion::Reservas, '2025');

        $this->assertSame([['1', 450.0], ['1', 300.0], ['5', 300.0]], self::valores($saldos['lineas']));
        $linea = $saldos['lineas'][0];
        $this->assertSame(
            ['11', '2025-02-01', '123', 'JUAN PEREZ', 'Objeto 1', 'C-1', '2.1.1.01-1.2.1', '1.2.1', '16', 950.0, 500.0, ''],
            [$linea->cdp, $linea->fechaRp, $linea->documento, $linea->tercero, $linea->objeto, $linea->contrato, $linea->rubro, $linea->fuente, $linea->dependencia, $linea->compromiso, $linea->obligacion, $linea->soporte],
        );
    }

    /**
     * Lo pagado después del corte sigue por pagar a 31 de diciembre.
     */
    public function test_las_cuentas_por_pagar_son_obligaciones_menos_pagos_con_su_soporte(): void
    {
        $saldos = (new SaldosCierreQuery($this->db))->saldos(TipoConstitucion::CuentasPorPagar, '2025');

        $this->assertSame([['2', 150.0], ['5', 200.0]], self::valores($saldos['lineas']));
        $this->assertSame([['Nómina 7', false], ['Orden 15', true]], array_map(static fn (LineaConstitucion $linea): array => [$linea->soporte, $linea->anticipo], $saldos['lineas']));
    }

    public function test_lo_que_ya_era_rezago_fenece_y_no_se_ofrece(): void
    {
        $query = new SaldosCierreQuery($this->db);

        $this->assertSame([['4', 40.0]], self::valores($query->saldos(TipoConstitucion::Reservas, '2025')['fenecen']));
        $this->assertSame([['4', 60.0]], self::valores($query->saldos(TipoConstitucion::CuentasPorPagar, '2025')['fenecen']));
    }

    /**
     * Se constituye en enero, con el año anterior ya bloqueado.
     */
    public function test_se_ofrecen_las_vigencias_hasta_la_actual_aunque_esten_bloqueadas(): void
    {
        $this->assertSame(['2026', '2025'], (new SaldosCierreQuery($this->db))->vigencias('2026-12-22'));
    }

    /**
     * La orden 10 se pagó en parte: lo que falta es una cuenta por pagar, con su soporte.
     */
    public function test_lo_que_falta_de_un_pago_parcial_queda_por_pagar(): void
    {
        $this->pagoParcial($this->db, 20, 10, 0.4);
        $this->db->table('tesoegresos')->where('id_egreso', 20)->update(['valortotal' => 200]);

        $lineas = (new SaldosCierreQuery($this->db))->saldos(TipoConstitucion::CuentasPorPagar, '2025')['lineas'];

        $this->assertSame([['1', 300.0], ['2', 150.0], ['5', 200.0]], self::valores($lineas));
        $this->assertSame('Orden 10', $lineas[0]->soporte);
    }
}

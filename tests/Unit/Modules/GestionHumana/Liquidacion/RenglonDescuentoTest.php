<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Liquidacion;

use Modules\GestionHumana\Liquidacion\RenglonDescuento;
use PHPUnit\Framework\TestCase;

final class RenglonDescuentoTest extends TestCase
{
    public function test_con_dos_cargos_en_el_mes_se_resta_una_vez_del_mayor(): void
    {
        $renglones = [$this->renglon('01', 900), $this->renglon('05', 5000), $this->renglon('01', 2100)];

        $this->assertSame([2, 2, 1], [RenglonDescuento::deDescuentos($renglones, '01'), RenglonDescuento::deRetencion($renglones, '01'), RenglonDescuento::deRetencion($renglones, '05')]);
    }

    public function test_sin_sueldo_los_descuentos_salen_de_la_incapacidad_y_la_retencion_no(): void
    {
        $renglones = [$this->renglon('01', 3000, 2), $this->renglon('01', 800, 1)];

        $this->assertSame([1, null], [RenglonDescuento::deDescuentos($renglones, '01'), RenglonDescuento::deRetencion($renglones, '01')]);
        $this->assertSame(2, RenglonDescuento::deDescuentos([...$renglones, $this->renglon('01', 100)], '01'));
        $this->assertNull(RenglonDescuento::deDescuentos($renglones, '40'));
    }

    /** @return array<string, mixed> */
    private function renglon(string $tipo, float $total, ?int $novedad = null): array
    {
        return ['tipo' => $tipo, 'total' => $total] + ($novedad === null ? [] : ['novedad' => $novedad]);
    }
}

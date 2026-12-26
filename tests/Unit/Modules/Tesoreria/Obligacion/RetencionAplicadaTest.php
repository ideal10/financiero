<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Obligacion;

use Modules\Tesoreria\Obligacion\RetencionAplicada;
use PHPUnit\Framework\TestCase;

final class RetencionAplicadaTest extends TestCase
{
    private const array WITHHOLDING = ['id' => '5', 'code' => '05', 'name' => 'RETEFUENTE', 'percentage' => 3.5, 'on_vat' => false];

    public function test_se_calcula_en_pesos_sobre_la_base_o_el_iva(): void
    {
        $this->assertSame([1010.0, 35.0], $this->amounts(RetencionAplicada::of(self::WITHHOLDING, 1010, 190, false)));
        $this->assertSame([190.0, 7.0], $this->amounts(RetencionAplicada::of(['on_vat' => true] + self::WITHHOLDING, 1010, 190, false)));
        $this->assertSame([100000.0, 4000.0], $this->amounts(RetencionAplicada::of(self::WITHHOLDING, 100000, 0, true)), 'redondeada a miles');
        $this->assertSame('05 - RETEFUENTE', RetencionAplicada::of(self::WITHHOLDING, 1, 0, false)->label());
    }

    public function test_la_base_o_el_valor_escritos_mandan(): void
    {
        $base = RetencionAplicada::of(self::WITHHOLDING, 1000, 0, false, 2000.0);
        $value = RetencionAplicada::of(self::WITHHOLDING, 1000, 0, true, null, 0.0);

        $this->assertSame([2000.0, 70.0, true, false], [...$this->amounts($base), $base->isBaseWritten, $base->isValueWritten]);
        $this->assertSame([1000.0, 0.0, false, true], [...$this->amounts($value), $value->isBaseWritten, $value->isValueWritten]);
    }

    /**
     * @return array{float, float}
     */
    private function amounts(RetencionAplicada $withholding): array
    {
        return [$withholding->base, $withholding->value];
    }
}

<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Nomina;

use Modules\Tesoreria\Nomina\PorcentajeRubroNomina;
use PHPUnit\Framework\TestCase;

final class PorcentajeRubroNominaTest extends TestCase
{
    public function test_a_payment_in_one_rubro_per_section_is_left_as_it_was(): void
    {
        $rows = [$this->row(600, '60'), $this->row(400, '40', ['seccionPresu' => '17']), $this->row(50, null, ['tipoPago' => '06'])];

        $this->assertSame($rows, PorcentajeRubroNomina::apply($rows));
    }

    public function test_the_rubros_of_a_payment_without_contract_percentage_share_the_whole(): void
    {
        $rows = PorcentajeRubroNomina::apply([$this->row(750, null), $this->row(250, null, ['fuente' => 'B'])]);

        $this->assertSame([75.0, 25.0], array_column($rows, 'porcentaje'));
    }

    public function test_the_rubros_of_a_section_share_the_percentage_of_the_contract(): void
    {
        $rows = PorcentajeRubroNomina::apply([
            $this->row(450, '60'), $this->row(150, '60', ['cuentaPresu' => '2.2']), $this->row(400, '40', ['centroCosto' => '02']),
        ]);

        $this->assertEquals([45, 15, 40], array_column($rows, 'porcentaje'));
    }

    /**
     * @param  array<string, string>  $change
     * @return array<string, mixed>
     */
    private function row(float $value, ?string $percentage, array $change = []): array
    {
        return ['codFuncionario' => '5', 'tipoPago' => '01', 'tipoGasto' => 'F', 'seccionPresu' => '16', 'centroCosto' => '01', 'cuentaPresu' => '2.1', 'fuente' => 'A', 'valor' => $value, 'porcentaje' => $percentage, ...$change];
    }
}

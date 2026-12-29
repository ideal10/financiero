<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ExogenaTesoreria;

use Modules\Contabilidad\ExogenaTesoreria\Certificado\CertificadoCalculator;
use PHPUnit\Framework\TestCase;

final class CertificadoCalculatorTest extends TestCase
{
    private const array COLUMNS = [
        ['codigo' => '101', 'nombre' => 'PAGOS POR SALARIOS'],
        ['codigo' => '119', 'nombre' => 'Aportes obligatorios por salud a cargo del trabajador'],
        ['codigo' => '120', 'nombre' => 'Aportes obligatorios a fondos de pensiones y solidaridad pensional'],
        ['codigo' => '125', 'nombre' => 'Valor de las retenciones en la fuente.'],
        ['codigo' => '108', 'nombre' => 'Pagos por prestaciónes'],
        ['codigo' => '123', 'nombre' => 'Aportes a cuentas AFC'],
    ];

    public function test_boxes_start_at_36_and_contributions_are_sorted_after_the_income(): void
    {
        $result = CertificadoCalculator::calculate(self::COLUMNS, ['101' => '1000', '108' => '500', '125' => '30', '119' => '999'], ['salud' => '40', 'pension' => null]);

        $this->assertSame(
            [['101', 'Pagos por salarios', 36, '1000'], ['108', 'Pagos por prestaciones', 40, '500']],
            array_map(array_values(...), $result['columnas_ingresos']),
        );
        $this->assertSame(1500, $result['total_ingresos']);
        $this->assertSame(41, $result['renglon_ingreso']);
        $this->assertSame(45, $result['renglon_aporte']);
        $this->assertSame(['123', '120', '119', '125'], array_column($result['columnas_aportes'], 'codigo'));
        $this->assertSame([42, 43, 44, 45], array_column($result['columnas_aportes'], 'renglon'));
    }

    public function test_health_and_pension_come_from_the_payroll_not_from_the_run(): void
    {
        $result = CertificadoCalculator::calculate(self::COLUMNS, ['119' => '999', '120' => '999'], ['salud' => '40', 'pension' => null]);
        $values = array_column($result['columnas_aportes'], 'valor', 'codigo');

        $this->assertSame('40', $values['119']);
        $this->assertNull($values['120']);
    }

    public function test_the_workers_rows_follow_the_last_box_and_name_the_year(): void
    {
        $rows = CertificadoCalculator::empleado(81, '2025');

        $this->assertSame(['nombre' => 'Arrendamientos', 'renglon1' => 82, 'renglon2' => 90], $rows[0]);
        $this->assertSame('Totales (Valor recibido: Sume 82 a 87),(Valor retenido: Sume 90 a 95)', $rows[6]['nombre']);
        $this->assertSame('Total retenciones año gravable 2025 (Sume 81 + 96)', $rows[7]['nombre']);
        $this->assertSame(['', 97], [$rows[7]['renglon1'], $rows[7]['renglon2']]);
    }
}

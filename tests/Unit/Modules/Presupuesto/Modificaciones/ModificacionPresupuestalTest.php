<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Modificaciones;

use Modules\Presupuesto\Modificaciones\ModificacionPresupuestal;
use Modules\Presupuesto\Modificaciones\ModificacionPresupuestalLine;
use App\Pdf\Signatory;
use PHPUnit\Framework\TestCase;

final class ModificacionPresupuestalTest extends TestCase
{
    public function test_it_reads_the_act_detail_of_the_modifications_model(): void
    {
        $signatory = new Signatory('ANA PÉREZ', 'SECRETARIA DE HACIENDA');

        $modification = ModificacionPresupuestal::fromActDetail($this->act(), 1, 'CERTIFICADO DE ADICIÓN PRESUPUESTAL', [$signatory]);

        $this->assertSame('CERTIFICADO DE ADICIÓN PRESUPUESTAL', $modification->title);
        $this->assertSame('15', $modification->number);
        $this->assertSame('02/03/2026', $modification->date);
        $this->assertSame('2026', $modification->fiscalYear);
        $this->assertSame(ModificacionPresupuestal::ADDITION, $modification->kind);
        $this->assertSame('ACUERDO 004 DE 2026', $modification->administrativeAct);
        $this->assertSame(3000.0, $modification->amount);
        $this->assertSame([$signatory], $modification->signatories);
        $this->assertEquals(
            new ModificacionPresupuestalLine('1.1.02', 'Impuesto predial', '1.2.1', 'ICLD', 3000.0, 0.0),
            $modification->lines[0],
        );
    }

    public function test_the_requested_modification_sets_the_kind_and_its_amount(): void
    {
        $act = ['adicion' => '5', 'reduccion' => '7', 'traslado' => '10'];

        $addition = ModificacionPresupuestal::fromActDetail($act, 1, '');
        $reduction = ModificacionPresupuestal::fromActDetail($act, 2, '');
        $transfer = ModificacionPresupuestal::fromActDetail($act, 3, '');

        $this->assertSame(ModificacionPresupuestal::ADDITION, $addition->kind);
        $this->assertFalse($addition->isTransfer());
        $this->assertSame(5.0, $addition->amount);
        $this->assertSame(ModificacionPresupuestal::REDUCTION, $reduction->kind);
        $this->assertSame(7.0, $reduction->amount);
        $this->assertSame(ModificacionPresupuestal::TRANSFER, $transfer->kind);
        $this->assertTrue($transfer->isTransfer());
        $this->assertSame(10.0, $transfer->amount);
    }

    public function test_each_total_adds_its_own_column(): void
    {
        $modification = ModificacionPresupuestal::fromActDetail($this->act(), 1, '');

        $this->assertSame(3000.0, $modification->totalIncome());
        $this->assertSame(3000.0, $modification->totalExpense());
    }

    public function test_funding_sources_add_up_their_lines_in_order_of_appearance(): void
    {
        $modification = ModificacionPresupuestal::fromActDetail($this->act(), 1, '');

        $this->assertSame([
            ['code' => '1.2.1', 'name' => 'ICLD', 'income' => 3000.0, 'expense' => 1000.0],
            ['code' => '1.3.2', 'name' => 'SGP', 'income' => 0.0, 'expense' => 2000.0],
        ], $modification->fundingSources());
    }

    public function test_an_act_without_detail_has_no_lines(): void
    {
        $modification = ModificacionPresupuestal::fromActDetail([], 1, '');

        $this->assertSame([], $modification->lines);
        $this->assertSame('', $modification->fiscalYear);
        $this->assertSame([], $modification->fundingSources());
    }

    /**
     * @return array<string, mixed>
     */
    private function act(): array
    {
        $line = fn (string $item, string $source, string $sourceName, float $income, float $expense): array => [
            'rubro' => $item,
            'nombre_rubro' => 'Impuesto predial',
            'fuente' => ['codigo' => $source, 'nombre' => $sourceName],
            'ingreso' => ['valor' => $income],
            'gasto' => ['valor' => $expense],
        ];

        return [
            'id' => '193',
            'consecutivo' => '15',
            'descripcion' => ' ACUERDO 004 DE 2026 ',
            'adicion' => '3000',
            'reduccion' => '0',
            'traslado' => '0',
            'fecha' => '2026-03-02',
            'fecha_formato' => '02/03/2026',
            'detalle' => [
                $line('1.1.02', '1.2.1', 'ICLD', 3000.0, 0.0),
                $line('2.3.2', '1.2.1', 'ICLD', 0.0, 1000.0),
                $line('2.3.3', '1.3.2', 'SGP', 0.0, 2000.0),
            ],
        ];
    }
}

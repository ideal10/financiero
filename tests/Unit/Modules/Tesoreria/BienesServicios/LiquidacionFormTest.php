<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\BienesServicios;

use Modules\Tesoreria\BienesServicios\InvalidLiquidacion;
use Modules\Tesoreria\BienesServicios\LiquidacionCatalog;
use Modules\Tesoreria\BienesServicios\LiquidacionForm;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LiquidacionFormTest extends TestCase
{
    use SettlementTables;

    public function test_it_reads_the_income_from_the_database_and_not_from_the_screen(): void
    {
        $settlement = $this->form()->settlement($this->input([
            'lineas' => json_encode([[...self::LINE, 'gravado' => 'N', 'concepto' => '99', 'nombre' => 'OTRO']]),
        ]));

        $line = $settlement->lines[0];
        $this->assertSame(['SOFTWARE', '03', '01', 190.0, 1000.0, 1190.0], [$line->incomeName, $line->accountingConcept, $line->vatCode, $line->vatValue, $line->netValue, $line->totalValue]);
        $this->assertSame(['2026-03-10', '2026', '1', '01', 'venta', '900'], [$settlement->date, $settlement->fiscalYear, $settlement->causation, $settlement->costCenter, $settlement->concept, $settlement->thirdParty]);
        $this->assertSame(['6', '06 - ESTAMPILLAS', '2', 20.0], [$settlement->withholdings[0]->id, $settlement->withholdings[0]->name, $settlement->withholdings[0]->percentage, $settlement->withholdings[0]->value]);
    }

    public function test_an_untaxed_income_has_no_vat_next_to_a_taxed_one(): void
    {
        $settlement = $this->form()->settlement($this->input([
            'lineas' => json_encode([self::LINE, ['codigo' => '02', 'cc' => '02', 'fuente' => '', 'valor' => '500']]),
        ]));

        $this->assertSame([190.0, 0.0], array_column($settlement->lines, 'vatValue'));
        $this->assertSame('', $settlement->costCenter, 'Con varios centros de costo la cabecera no lleva ninguno.');
    }

    /**
     * @param  array<string, mixed>  $change
     */
    #[DataProvider('refusals')]
    public function test_it_refuses_what_cannot_be_saved(array $change, string $message): void
    {
        $this->expectException(InvalidLiquidacion::class);
        $this->expectExceptionMessage($message);

        $this->form()->settlement($this->input(array_map(static fn (mixed $value): mixed => is_array($value) ? json_encode($value) : $value, $change)));
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function refusals(): array
    {
        $withholding = ['id' => '6', 'percentage' => '2', 'value' => '20'];

        return [
            'fecha' => [['fecha' => '2026-02-30'], 'Escriba una fecha válida.'],
            'contribuyente vacío' => [['tercero' => ''], 'Elija un contribuyente que exista.'],
            'contribuyente que no existe' => [['tercero' => '123'], 'Elija un contribuyente que exista.'],
            'concepto' => [['concepto' => ' '], 'Escriba el concepto.'],
            'concepto largo' => [['concepto' => str_repeat('ñ', 201)], 'El concepto no puede pasar de 200 caracteres.'],
            'sin ingresos' => [['lineas' => []], 'Agregue al menos un ingreso.'],
            'ingreso que no existe' => [['lineas' => [[...self::LINE, 'codigo' => '77']]], 'El ingreso 77 no existe o está inactivo.'],
            'ingreso sin parametrizar' => [['lineas' => [[...self::LINE, 'codigo' => '03']]], 'El ingreso 03 - INCOMPLETO no está parametrizado'],
            'centro de costo' => [['lineas' => [[...self::LINE, 'cc' => '9']]], 'Elija el centro de costo.'],
            'sin fuente' => [['lineas' => [[...self::LINE, 'fuente' => '']]], 'Elija la fuente.'],
            'fuente de otro' => [['lineas' => [[...self::LINE, 'fuente' => '9.9']]], 'La fuente 9.9 no es del ingreso 01.'],
            'valor' => [['lineas' => [[...self::LINE, 'valor' => '0.001']]], 'El valor debe ser mayor a cero.'],
            'retención que no existe' => [['retenciones' => [[...$withholding, 'id' => '8']]], 'Una de las retenciones no existe o está inactiva.'],
            'retención repetida' => [['retenciones' => [$withholding, $withholding]], 'La retención 06 - ESTAMPILLAS está repetida.'],
            'retención sin valor' => [['retenciones' => [[...$withholding, 'value' => '0']]], 'Cada retención debe tener un valor mayor a cero.'],
            'porcentaje' => [['retenciones' => [[...$withholding, 'percentage' => '101']]], 'debe estar entre 0 y 100.'],
            'retenciones de más' => [['retenciones' => [[...$withholding, 'value' => '1190.01']]], 'Las retenciones no pueden sumar más que la liquidación.'],
        ];
    }

    public function test_the_draft_may_be_incomplete(): void
    {
        $draft = $this->form()->draft(['fecha' => '2026-03-10', 'causacion' => '2', 'retenciones' => json_encode([['id' => '6', 'percentage' => '2', 'value' => '']])]);

        $this->assertSame([[], [], false], [$draft->lines, $draft->withholdings, $draft->hasCausation()]);
    }

    public function test_it_warns_of_a_taxed_income_settled_without_vat(): void
    {
        $form = $this->form("UPDATE conceptoscontables SET tipo = 'IV'");

        $settlement = $form->settlement($this->input());

        $this->assertSame(0.0, $settlement->lines[0]->vatValue);
        $this->assertCount(1, $form->warnings($settlement));
        $this->assertStringContainsString('El ingreso 01 - SOFTWARE es gravado, pero se liquida sin IVA', $form->warnings($settlement)[0]);
        $this->assertSame([], $this->form()->warnings($this->form()->settlement($this->input())));
    }

    private const array LINE = ['codigo' => '01', 'cc' => '01', 'fuente' => '1.2.1', 'valor' => '1,190'];

    /**
     * @param  array<string, mixed>  $change
     * @return array<string, mixed>
     */
    private function input(array $change = []): array
    {
        return [
            'fecha' => '2026-03-10',
            'causacion' => '1',
            'concepto' => 'venta',
            'tercero' => '900',
            'lineas' => json_encode([self::LINE]),
            'retenciones' => json_encode([['id' => '6', 'percentage' => '2', 'value' => '20']]),
            ...$change,
        ];
    }

    private function form(string $change = ''): LiquidacionForm
    {
        $con = $this->settlementDatabase();
        foreach (array_filter([
            "INSERT INTO tesoingresos_ventas VALUES ('01', 'SOFTWARE', 'S', 'S', '', 'normal', 'S', '01'), ('02', 'ARRIENDO', 'S', 'S', '', 'normal', 'N', '-1'), ('03', 'INCOMPLETO', 'S', 'S', '', 'normal', 'N', '-1')",
            "INSERT INTO tesoingresos_ventas_det (codigo, concepto, cuentapres, vigencia) VALUES ('01', '03', '4.1', '2026'), ('02', '04', '4.2', '2026')",
            "INSERT INTO tesoingresos_ventas_fuentes VALUES ('01', '1.2.1', 'S')",
            "INSERT INTO ccpet_fuentes_cuipo VALUES ('1.2.1', 'INGRESOS CORRIENTES')",
            "INSERT INTO conceptoscontables VALUES ('01', 'IVA GENERADO', '4', 'IG', '19')",
            "INSERT INTO tesoretenciones (id, codigo, nombre, estado, retencion) VALUES (6, '06', 'ESTAMPILLAS', 'S', '2'), (8, '08', 'INACTIVA', 'N', '1')",
            $change,
        ]) as $sql) {
            $con->query($sql);
        }

        return new LiquidacionForm(new LiquidacionCatalog($con), ['01', '02'], static fn (string $document): string => $document === '900' ? 'ANA PEREZ' : '');
    }
}

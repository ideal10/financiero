<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\IngresosInternos;

use Modules\Tesoreria\IngresosInternos\InvalidLiquidacion;
use Modules\Tesoreria\IngresosInternos\LiquidacionForm;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LiquidacionFormTest extends TestCase
{
    use LiquidacionTables;

    public function test_it_reads_the_names_and_computes_the_total(): void
    {
        $this->settlementDatabase();

        $settlement = $this->settlement(['tercero' => ' 555-X ', 'lineas' => [
            ['ingreso' => '13', 'seccion' => '16', 'fuente' => '1.2.3', 'valor' => '0.1', 'nombre' => 'otro'],
            ['ingreso' => '14', 'seccion' => '21', 'fuente' => '', 'valor' => '1,000.2'],
        ]]);

        $this->assertSame(['Arriendo', 'ADMINISTRACION CENTRAL', 'RECURSOS PROPIOS'], [$settlement->lines[0]->incomeName, $settlement->lines[0]->sectionName, $settlement->lines[0]->sourceName]);
        $this->assertSame(1000.3, $settlement->total());
        $this->assertSame('2026', $settlement->fiscalYear());
        // El tercero se guarda como se eligió, sin buscarlo otra vez.
        $this->assertSame('555-X', $settlement->thirdParty);
    }

    public function test_legacy_quirk_the_concept_loses_accents_and_punctuation_and_goes_in_capitals(): void
    {
        $this->settlementDatabase();

        $this->assertSame('ARRIENDO DEL SALON NINO JESUS 2026', $this->settlement(['concepto' => " Arriendo del   salón, 'Niño Jesús'; #2026 "])->concept);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    #[DataProvider('refused')]
    public function test_it_refuses(array $input, string $message): void
    {
        $this->settlementDatabase();
        $this->expectException(InvalidLiquidacion::class);
        $this->expectExceptionMessage($message);

        $this->settlement($input);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function refused(): array
    {
        $line = ['ingreso' => '13', 'seccion' => '16', 'fuente' => '1.2.3', 'valor' => '10'];

        return [
            'fecha que no existe' => [['fecha' => '2026-02-30'], 'Escriba una fecha válida.'],
            'sin causación elegida' => [['causacion' => ''], 'Elija si lleva causación contable.'],
            'sin medio de pago' => [['mediopago' => ''], 'Elija el medio de pago.'],
            'todo lo que falta' => [['tercero' => '', 'concepto' => ' ', 'lineas' => []], 'Elija el tercero. Escriba el concepto. Agregue al menos un ingreso.'],
            'concepto largo' => [['concepto' => str_repeat('A', 201)], 'El concepto no puede pasar de 200 caracteres.'],
            'líneas que no son JSON' => [['lineas' => 'x'], 'Agregue al menos un ingreso.'],
            'ingreso que no existe' => [['lineas' => [['ingreso' => '99'] + $line]], 'El ingreso 99 no existe.'],
            'sin ingreso' => [['lineas' => [['ingreso' => ''] + $line]], 'Elija el ingreso de la línea 1.'],
            'sin sección' => [['lineas' => [$line, ['seccion' => ''] + $line]], 'Elija la sección presupuestal de la línea 2.'],
            'valor cero' => [['lineas' => [['valor' => '0'] + $line]], 'El valor de la línea 1 debe ser mayor a cero.'],
            'valor negativo' => [['lineas' => [['valor' => '-5'] + $line]], 'El valor de la línea 1 debe ser mayor a cero.'],
        ];
    }

    public function test_the_draft_can_be_incomplete(): void
    {
        $this->settlementDatabase();

        $draft = (new LiquidacionForm($this->catalog()))->draft($this->posted(['tercero' => '', 'concepto' => '', 'lineas' => []]));

        $this->assertSame(['', '', []], [$draft->thirdParty, $draft->concept, $draft->lines]);
    }
}

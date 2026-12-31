<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Descuento;

use App\Pdf\Issuer;
use DateTimeImmutable;
use Modules\GestionHumana\Descuento\DescuentoEncontrado;
use Modules\GestionHumana\Descuento\DescuentoFinder;
use Modules\GestionHumana\Descuento\DescuentoReader;
use Modules\GestionHumana\Descuento\DescuentoSearch;
use Modules\GestionHumana\Descuento\DescuentosSpreadsheet;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DescuentoFinderTest extends TestCase
{
    use TablasDescuento;

    public function test_dice_lo_pagado_y_lo_que_hay_que_revisar(): void
    {
        $filas = array_column(array_map(static fn (DescuentoEncontrado $descuento): array => $descuento->fila(), $this->buscar([])['descuentos']), null, 'id');

        $this->assertSame([7, 6, 5], array_keys($filas));
        $this->assertSame(['ANA RUÍZ', '10', 100.0, '1 de 3', ''], [$filas[5]['nombre'], $filas[5]['documento'], $filas[5]['pagado'], $filas[5]['cuotas'], $filas[5]['aviso']]);
        $this->assertSame(['Persona retirada', 'EVA GIL'], [$filas[6]['aviso'], $filas[6]['nombre']]);
        $this->assertSame(['MAYOR VALOR PAGADO', true, ''], [$filas[7]['variable'], $filas[7]['activable'], $filas[7]['aviso']]);
    }

    /** La de diciembre queda atrasada en enero; la de noviembre no, porque ya está en una nómina. */
    public function test_una_cuota_de_un_mes_que_paso_sin_nomina_esta_atrasada(): void
    {
        $avisos = (new DescuentoFinder($this->pantallaDatabase()));

        $this->assertSame(['retirado' => 1, 'atrasado' => 0], $avisos->avisos(new DateTimeImmutable('2026-12-31')));
        $this->assertSame(['retirado' => 1, 'atrasado' => 1], $avisos->avisos(new DateTimeImmutable('2027-01-01')));
    }

    /**
     * @param  array<string, string>  $filtros
     * @param  list<int>  $esperados
     */
    #[DataProvider('filtros')]
    public function test_filtra(array $filtros, array $esperados): void
    {
        $this->assertSame($esperados, array_column($this->buscar($filtros)['descuentos'], 'id'));
    }

    /** @return iterable<string, array{array<string, string>, list<int>}> */
    public static function filtros(): iterable
    {
        yield 'el número ignora lo demás' => [['numero' => '5', 'estado' => 'N', 'texto' => 'x', 'fecha_inicial' => '2027-01-01'], [5]];
        yield 'el texto no mira tildes ni fechas' => [['texto' => 'ruiz sindicato', 'fecha_inicial' => '2027-01-01'], [5]];
        yield 'el contrato no mira fechas' => [['contrato' => '3', 'fecha_inicial' => '2027-01-01'], [6]];
        yield 'la variable con su modo de pago' => [['variable' => 'SSF:1'], [7]];
        yield 'el mes de una cuota' => [['mes' => '2026-12'], [7, 5]];
        yield 'el valor' => [['valor' => '300.00'], [5]];
        yield 'el aviso' => [['aviso' => 'retirado'], [6]];
        yield 'las fechas' => [['fecha_inicial' => '2026-10-01', 'fecha_final' => '2026-10-31'], [5]];
        yield 'el estado' => [['estado' => 'P'], [7]];
        yield 'la página' => [['por_pagina' => '2', 'pagina' => '2'], [5]];
    }

    public function test_cuenta_los_estados_sin_el_del_filtro_y_exporta_los_encontrados(): void
    {
        $busqueda = $this->buscar(['estado' => 'P']);
        $this->assertEquals(['S' => ['count' => 2], 'P' => ['count' => 1]], $busqueda['estados']);

        $hoja = (new DescuentosSpreadsheet(new Issuer('ENTIDAD', '1'), DescuentoSearch::fromInput(['estado' => 'P', 'mes' => '2026-12'])->label(), $busqueda['descuentos'], '31/12/2026'))->build()->getActiveSheet();
        $texto = (string) json_encode($hoja->toArray(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $this->assertStringContainsString('LUIS PAZ', $texto);
        $this->assertStringContainsString('Mes de la cuota: 12/2026   ·   Estado: Pagado', $texto);
        $this->assertStringNotContainsString('ANA', $texto);
    }

    public function test_lee_uno_con_la_nomina_y_el_egreso_de_cada_cuota(): void
    {
        $lector = new DescuentoReader($this->pantallaDatabase());
        $descuento = $lector->leer(5);

        $this->assertSame(['pagada', 'en_nomina', 'pendiente'], array_column($descuento['cuotas'], 'estado'));
        $this->assertSame([30, 9, 70, '2.1'], [$descuento['cuotas'][0]['liquidacion'], $descuento['cuotas'][0]['aprobacion'], $descuento['cuotas'][0]['egreso'], $descuento['cuotas'][0]['cuenta']]);
        $this->assertSame([31, null], [$descuento['cuotas'][1]['liquidacion'], $descuento['cuotas'][1]['egreso']]);
        $this->assertSame(['2026-11-15', true, 'EVA GIL'], [$lector->leer(6)['retiro'], $lector->leer(6)['retirado'], $lector->leer(6)['contrato']['name']]);
        $this->assertSame([['anterior' => 5, 'siguiente' => 7], ['anterior' => 6, 'siguiente' => null]], [$lector->vecinos(6), $lector->vecinos(7)]);
        $this->assertNull($lector->leer(99));
    }

    /** @return array<string, mixed> */
    private function buscar(array $input): array
    {
        return (new DescuentoFinder($this->pantallaDatabase()))->buscar(DescuentoSearch::fromInput($input + ['por_pagina' => '25']), new DateTimeImmutable('2026-12-31'));
    }
}

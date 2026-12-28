<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\DeclaracionRetenciones;

use Modules\Tesoreria\DeclaracionRetenciones\ConceptoDeclarado;
use Modules\Tesoreria\DeclaracionRetenciones\ConsultaDeclaracion;
use Modules\Tesoreria\DeclaracionRetenciones\InvalidDeclaracion;
use Modules\Tesoreria\DeclaracionRetenciones\TipoInforme;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ConsultaDeclaracionTest extends TestCase
{
    public function test_it_reads_the_filters(): void
    {
        $request = ConsultaDeclaracion::fromInput(['fecha_inicial' => '2026-03-01', 'fecha_final' => '2026-03-31', 'destino' => 'N', 'clase' => 'R', 'conceptos' => ['R-08', 'R-08', '']]);

        $this->assertSame(['R-08'], $request->keys);
        $this->assertSame('Del 01/03/2026 al 31/03/2026', $request->heading(TipoInforme::Documento, '')->period());
        $this->assertSame('Destino: Nacional · Retenciones · Solo R-08', $request->filtersLabel());
    }

    /**
     * @param  array<string, string>  $dates
     */
    #[DataProvider('invalidDates')]
    public function test_it_refuses_dates_that_are_not_a_period(array $dates, string $message): void
    {
        $this->expectException(InvalidDeclaracion::class);
        $this->expectExceptionMessage($message);

        ConsultaDeclaracion::fromInput($dates);
    }

    /**
     * @return iterable<string, array{array<string, string>, string}>
     */
    public static function invalidDates(): iterable
    {
        yield 'sin fechas' => [[], 'La fecha inicial no es válida.'];
        yield 'inyección' => [['fecha_inicial' => "2026-01-01' OR '1'='1", 'fecha_final' => '2026-01-31'], 'La fecha inicial no es válida.'];
        yield 'día que no existe' => [['fecha_inicial' => '2026-02-01', 'fecha_final' => '2026-02-30'], 'La fecha final no es válida.'];
        yield 'al revés' => [['fecha_inicial' => '2026-02-02', 'fecha_final' => '2026-02-01'], 'La fecha inicial no puede ser mayor que la final.'];
    }

    public function test_it_selects_by_destination_kind_and_key(): void
    {
        $national = new ConceptoDeclarado('R', '22', '12', 'SERVICIOS', ['N']);
        $income = new ConceptoDeclarado('I', '12', '12', 'ESTAMPILLA');
        $select = static fn (string $destination, string $kind = '', array $keys = []): array => (new ConsultaDeclaracion('2026-01-01', '2026-01-31', $destination, $kind, $keys))->select([$national, $income]);

        $this->assertSame([$national, $income], $select(''));
        $this->assertSame([$national], $select('N'));
        $this->assertSame([$income], $select('O'));
        // La pantalla de pagos no distinguía la retención 12 del ingreso 12.
        $this->assertSame([$income], $select('', '', ['I-12']));
        $this->expectException(InvalidDeclaracion::class);
        $select('N', 'I');
    }
}

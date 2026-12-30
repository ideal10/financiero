<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Contrato;

use Modules\GestionHumana\Contrato\DuracionContrato;
use Modules\GestionHumana\Contrato\InvalidContrato;
use Modules\GestionHumana\Contrato\TipoContrato;
use Modules\GestionHumana\Contrato\TipoVinculacion;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DuracionContratoTest extends TestCase
{
    public function test_el_trabajador_oficial_escoge(): void
    {
        $fijo = DuracionContrato::leer(TipoVinculacion::TrabajadorOficial, 2, '2026-01-01', '2028-01-01');
        $this->assertSame([TipoContrato::Fijo, '2028-01-01'], [$fijo->tipo, $fijo->terminacion]);

        $indefinido = DuracionContrato::leer(TipoVinculacion::TrabajadorOficial, 1, '2026-01-01', '2028-01-01');
        $this->assertSame([TipoContrato::Indefinido, null], [$indefinido->tipo, $indefinido->terminacion]);
    }

    public function test_el_aprendiz_siempre_tiene_contrato_de_aprendizaje(): void
    {
        $this->assertSame(TipoContrato::Aprendizaje, DuracionContrato::leer(TipoVinculacion::Aprendiz, 1, '2026-01-01', '2026-12-31')->tipo);
    }

    public function test_sin_contrato_de_trabajo_la_fecha_es_opcional_y_se_conserva_lo_guardado(): void
    {
        $alcalde = DuracionContrato::leer(TipoVinculacion::EleccionPopular, 2, '2024-01-01', '2027-12-31');
        $this->assertSame([TipoContrato::NoAplica, '2027-12-31'], [$alcalde->tipo, $alcalde->terminacion]);

        $anterior = DuracionContrato::leer(TipoVinculacion::EmpleadoPublico, 0, '2024-01-01', '0000-00-00', 1);
        $this->assertSame([TipoContrato::Indefinido, null], [$anterior->tipo, $anterior->terminacion]);

        // El 4 cambia la cuenta del sueldo al aprobar la nómina: no puede quedarle a un empleado.
        $this->assertSame(TipoContrato::NoAplica, DuracionContrato::leer(TipoVinculacion::EmpleadoPublico, 0, '2024-01-01', '', 4)->tipo);
    }

    #[DataProvider('rechazos')]
    public function test_rechaza(TipoVinculacion $vinculacion, int $tipo, string $terminacion, string $mensaje): void
    {
        $this->expectException(InvalidContrato::class);
        $this->expectExceptionMessage($mensaje);
        DuracionContrato::leer($vinculacion, $tipo, '2026-01-01', $terminacion);
    }

    /** @return iterable<string, array{TipoVinculacion, int, string, string}> */
    public static function rechazos(): iterable
    {
        yield 'sin vinculación' => [TipoVinculacion::PorDefinir, 1, '', 'Escoja el tipo de vinculación'];
        yield 'oficial sin tipo' => [TipoVinculacion::TrabajadorOficial, 0, '', 'indefinido o fijo'];
        yield 'oficial de aprendizaje' => [TipoVinculacion::TrabajadorOficial, 4, '2026-12-31', 'indefinido o fijo'];
        yield 'fijo sin fecha' => [TipoVinculacion::TrabajadorOficial, 2, '', 'fecha de terminación'];
        yield 'fijo de más de dos años' => [TipoVinculacion::TrabajadorOficial, 2, '2028-01-02', 'más de 2 años'];
        yield 'aprendiz de más de tres años' => [TipoVinculacion::Aprendiz, 4, '2029-01-02', 'más de 3 años'];
        yield 'termina antes de empezar' => [TipoVinculacion::EleccionPopular, 0, '2025-12-31', 'menor a la de ingreso'];
        yield 'fecha que no existe' => [TipoVinculacion::Aprendiz, 4, '2026-02-31', 'no es válida'];
    }
}

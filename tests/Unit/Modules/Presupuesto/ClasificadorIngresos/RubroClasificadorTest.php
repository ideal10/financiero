<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\ClasificadorIngresos;

use Modules\Presupuesto\ClasificadorIngresos\RubroClasificador;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RubroClasificadorTest extends TestCase
{
    /**
     * @param  list<string>  $partes
     */
    #[DataProvider('codigos')]
    public function test_it_reads_the_parts_from_the_end(string $codigo, array $partes, bool $completo): void
    {
        $rubro = RubroClasificador::desdeCodigo($codigo);

        self::assertSame($partes, [$rubro->cuenta, $rubro->fuente, $rubro->dependencia, $rubro->vigenciaGasto, $rubro->medioPago]);
        self::assertSame($completo, $rubro->esCompleto());
        self::assertSame($codigo, $rubro->codigo());
    }

    /**
     * @return array<string, array{string, list<string>, bool}>
     */
    public static function codigos(): array
    {
        return [
            'completo' => ['1.1.01.01-1.2.1-16-1-CSF', ['1.1.01.01', '1.2.1', '16', '1', 'CSF'], true],
            'cuenta con auxiliar' => ['1.1.02-01-1.2.1-16-1-SSF', ['1.1.02-01', '1.2.1', '16', '1', 'SSF'], true],
            'viejo' => ['1.1.01.01-1.2.1', ['1.1.01.01', '1.2.1', '', '', ''], false],
            'viejo con auxiliar' => ['1.1.02-01-1.2.1', ['1.1.02-01', '1.2.1', '', '', ''], false],
            'sin medio de pago' => ['1.1.01.01-1.2.1-16-1-', ['1.1.01.01', '1.2.1', '16', '1', ''], true],
        ];
    }
}

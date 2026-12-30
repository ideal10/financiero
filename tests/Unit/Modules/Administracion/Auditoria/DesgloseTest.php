<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Administracion\Auditoria;

use Modules\Administracion\Auditoria\AuditoriaSearch;
use Modules\Administracion\Auditoria\Desglose;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DesgloseTest extends TestCase
{
    /**
     * @param  array<string, string>  $input
     */
    #[DataProvider('filters')]
    public function test_it_is_the_first_level_without_a_filter(?Desglose $expected, array $input): void
    {
        $this->assertSame($expected, Desglose::of(AuditoriaSearch::fromInput($input)));
    }

    /**
     * @return iterable<string, array{Desglose|null, array<string, string>}>
     */
    public static function filters(): iterable
    {
        yield 'no filters' => [Desglose::Modulo, []];
        yield 'only an action' => [Desglose::Modulo, ['accion' => 'crear']];
        yield 'only a function, which several modules may share' => [Desglose::Modulo, ['funcion' => 'Pago terceros']];
        yield 'a module' => [Desglose::Funcion, ['modulo' => '4']];
        yield 'the module zero, Administración' => [Desglose::Funcion, ['modulo' => '0']];
        yield 'a module and an action' => [Desglose::Funcion, ['modulo' => '4', 'accion' => 'crear']];
        yield 'a module and a function' => [Desglose::Accion, ['modulo' => '4', 'funcion' => 'Cdp']];
        yield 'all three' => [null, ['modulo' => '4', 'funcion' => 'Cdp', 'accion' => 'sin_clasificar']];
    }

    public function test_an_empty_value_is_named(): void
    {
        $this->assertSame(['Sin módulo', 'Sin función', 'Sin clasificar'], array_map(static fn (Desglose $by): string => $by->label(''), Desglose::cases()));
        $this->assertSame('Anular', Desglose::Accion->label('anular'));
    }
}

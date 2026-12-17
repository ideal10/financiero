<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Routing;

use App\Http\Controllers\Administracion\Reportes\AuditoriaController;
use App\Http\Routing\LegacyFallback;
use PHPUnit\Framework\TestCase;

final class LegacyFallbackTest extends TestCase
{
    private LegacyFallback $fallback;

    protected function setUp(): void
    {
        $this->fallback = new LegacyFallback(dirname(__DIR__, 4));
    }

    public function test_the_first_segment_naming_a_controller_picks_it_and_the_next_is_the_method(): void
    {
        $this->assertSame([
            'outcome' => 'controller',
            'class' => AuditoriaController::class,
            'method' => 'pdf',
            'params' => '7,X-y',
            'route' => 'administracion/reportes/auditoria/pdf/7/x-y//',
        ], $this->fallback->resolve('Administracion/Reportes/Auditoria/pdf/7/X-y'));
    }

    public function test_without_a_method_segment_the_method_is_the_controller_name(): void
    {
        $resolution = $this->fallback->resolve('administracion/reportes/auditoria');

        $this->assertSame('Auditoria', $resolution['method']);
        $this->assertSame('', $resolution['params']);
    }

    public function test_php_extensions_are_dropped_from_the_names_and_params(): void
    {
        $resolution = $this->fallback->resolve('Administracion/Reportes/Auditoria.php/pdf.php/7.php');

        $this->assertSame(AuditoriaController::class, $resolution['class']);
        $this->assertSame('pdf', $resolution['method']);
        $this->assertSame('7', $resolution['params']);
    }

    public function test_nothing_found_is_a_404_for_a_static_asset_and_home_otherwise(): void
    {
        $this->assertSame(['outcome' => 'asset404'], $this->fallback->resolve('assets/img/x.png'));
        $this->assertSame(['outcome' => 'home'], $this->fallback->resolve('no/existe/nada'));
    }

    public function test_a_helper_class_that_is_not_a_controller_is_not_found(): void
    {
        $this->assertSame(['outcome' => 'home'], $this->fallback->resolve('Presupuesto/Reportes/Ejecuciones/EjecucionCuentasUtiles'));
    }
}

<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\CatalogoCuentas;

use Modules\Contabilidad\CatalogoCuentas\CatalogoCuentasFilters;
use PHPUnit\Framework\TestCase;

final class CatalogoCuentasFiltersTest extends TestCase
{
    public function test_it_reads_the_fields_the_screen_posts(): void
    {
        $filters = CatalogoCuentasFilters::fromInput([
            'search_cuenta' => ' 1105 ',
            'search_descripcion' => 'caja',
            'select_naturaleza' => 'DEBITO',
            'select_estado' => 'N',
            'select_tipo_catalogo' => '1',
        ]);

        $this->assertEquals(new CatalogoCuentasFilters('1105', 'caja', 'DEBITO', 'N', true), $filters);
        $this->assertSame(
            ['sql' => ' AND cuenta LIKE ? AND nombre LIKE ? AND naturaleza = ? AND estado = ?', 'parameters' => ['%1105%', '%caja%', 'DEBITO', 'N']],
            $filters->conditions(),
        );
        $this->assertSame('Catálogo con auxiliares   ·   Número: 1105   ·   Nombre: caja   ·   Naturaleza: DEBITO   ·   Estado: Inactivo', $filters->filterLabel());
    }

    public function test_empty_filters_do_not_restrict_and_only_type_1_is_the_auxiliary_catalog(): void
    {
        $filters = CatalogoCuentasFilters::fromInput(['select_tipo_catalogo' => '2', 'search_cuenta' => ['array']]);

        $this->assertFalse($filters->withAuxiliariesOnly);
        $this->assertSame(['sql' => '', 'parameters' => []], $filters->conditions());
        $this->assertSame('Todas las cuentas', $filters->filterLabel());
        $this->assertFalse(CatalogoCuentasFilters::fromInput([])->withAuxiliariesOnly);
        $this->assertTrue((new CatalogoCuentasFilters())->withAuxiliariesOnly);
    }

    public function test_the_status_labels(): void
    {
        $this->assertSame('Activo', CatalogoCuentasFilters::statusLabel('S'));
        $this->assertSame('Inactivo', CatalogoCuentasFilters::statusLabel('N'));
    }
}

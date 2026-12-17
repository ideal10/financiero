<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Almacen\Adquisiciones;

use Modules\Almacen\Adquisiciones\ProcurementMethod;
use PHPUnit\Framework\TestCase;

final class ProcurementMethodTest extends TestCase
{
    public function test_it_names_the_known_methods(): void
    {
        $this->assertSame('Contratación directa', ProcurementMethod::label('CONTRATACION_DIRECTA'));
        $this->assertSame('Contratación de mínima cuantía', ProcurementMethod::label(' contratacion_minima_cuantia '));
        $this->assertSame('Licitación pública de obra pública', ProcurementMethod::label('LICITACION OBRA PUBLICA'));
    }

    public function test_an_unknown_method_reads_as_a_sentence(): void
    {
        $this->assertSame('Convenio interadministrativo', ProcurementMethod::label('CONVENIO__INTERADMINISTRATIVO'));
        $this->assertSame('Mínima cuantía', ProcurementMethod::label('Mínima cuantía'));
        $this->assertSame('', ProcurementMethod::label(''));
    }
}

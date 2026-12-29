<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Catalogo;

use Modules\GestionHumana\Catalogo\CodigosNomina;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class CodigosNominaTest extends TestCase
{
    use CatalogoNominaTables;

    public function test_el_numero_de_la_ruta_encuentra_el_codigo_con_su_cero(): void
    {
        $this->catalogoDatabase();
        $codigos = new CodigosNomina($this->throwawayConnection(), 'ccpethumvariables');

        $this->assertSame(['07', '', ''], [$codigos->deNumero(7), $codigos->deNumero(8), $codigos->deNumero(0)]);
        $this->assertSame(['anterior' => 1, 'siguiente' => 27], $codigos->vecinos(7));
        $this->assertSame(['anterior' => 50, 'siguiente' => 0], $codigos->vecinos(PHP_INT_MAX));
    }

    /** La pantalla anterior guardaba el 8 como "8" y, después del 99, volvía a empezar. */
    public function test_el_siguiente_tiene_dos_cifras_y_no_pasa_de_99(): void
    {
        $con = $this->catalogoDatabase();
        $codigos = new CodigosNomina($this->throwawayConnection(), 'ccpethumvariables');
        $this->assertSame('51', $codigos->siguiente());

        $con->query("DELETE FROM ccpethumvariables WHERE codigo IN ('27', '50')");
        $this->assertSame('08', $codigos->siguiente());

        $con->query("UPDATE ccpethumvariables SET codigo = '99' WHERE codigo = '07'");
        $this->expectException(RuntimeException::class);
        $codigos->siguiente();
    }
}

<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\CierreCostos;

use Modules\Contabilidad\CierreCostos\ParametrosCierreCostos;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Contabilidad\ParametrosDatabase;

final class ParametrosCierreCostosTest extends TestCase
{
    use ParametrosDatabase;

    /** Las cuentas de 8 cifras de la base real no están en el plan. */
    public function test_lee_las_filas_con_el_nombre_de_cada_cuenta(): void
    {
        $this->cuentas();

        $this->assertSame([
            ['cerrar' => ['code' => '750203', 'name' => 'Sueldos'], 'cierre' => ['code' => '75029501', 'name' => ''], 'traslado' => ['code' => '63600101', 'name' => '']],
        ], $this->parametros()->formulario());
    }

    public function test_guarda_lo_que_cambio_y_no_revisa_las_que_ya_estaban(): void
    {
        $con = $this->cuentas();

        $this->assertTrue($this->guardar([['750203', '75029501', '63600101'], ['7503', '750395001', '636001001']]));
        $this->assertSame([['750203', '75029501', '63600101'], ['7503', '750395001', '636001001']], $this->filas($con, 'SELECT * FROM contparametroscierrecostos'));
        $this->assertSame(['editar', 'Parámetros de cierre de costos', '', [], ['Agregada|7503|750395001|636001001']], $this->auditado($con));

        $this->assertFalse($this->guardar([['7503', '750395001', '636001001'], ['750203', '75029501', '63600101']]));
        $this->assertTrue($this->guardar([]));
        $this->assertSame([], $this->filas($con, 'SELECT * FROM contparametroscierrecostos'));
        $this->assertSame([], $this->parametros()->formulario());
        $this->assertSame([['2']], $this->filas($con, 'SELECT COUNT(*) FROM auditoria'));
    }

    public function test_lo_que_no_se_deja_guardar(): void
    {
        $con = $this->cuentas();
        $vieja = ['750203', '75029501', '63600101'];

        foreach ([
            'Complete cada fila o quítela.' => [['7503', '', '636001001']],
            'La fila de la cuenta 750203 está repetida.' => [$vieja, $vieja],
            'La cuenta 6360 no es de la clase 7.' => [['6360', '750395001', '636001001']],
            'La cuenta 7503 no es auxiliar.' => [['7503', '7503', '636001001']],
            'La cuenta 750395001 no es de la clase 6.' => [['7503', '750395001', '750395001']],
            'La cuenta 799 no existe o está inactiva.' => [['799', '750395001', '636001001']],
        ] as $mensaje => $filas) {
            $this->assertRechaza($mensaje, 'filas', fn () => $this->guardar($filas));
        }
        $this->assertSame([$vieja], $this->filas($con, 'SELECT * FROM contparametroscierrecostos'));
    }

    /** El cierre toma las que empiezan por ella: la 7502 ya incluye la 750203. */
    public function test_ninguna_cuenta_se_cierra_dos_veces(): void
    {
        $this->cuentas();
        $vieja = ['750203', '75029501', '63600101'];

        $this->assertRechaza('Las cuentas 7502 y 750203 se cerrarían dos veces: una contiene a la otra.', 'filas', fn () => $this->guardar([$vieja, ['7502', '750395001', '636001001']]));
        $this->assertRechaza('Las cuentas 750203 y 750203 se cerrarían dos veces: una contiene a la otra.', 'filas', fn () => $this->guardar([$vieja, ['750203', '750395001', '636001001']]));
    }

    private function cuentas(): mysqli
    {
        return $this->parametrosDatabase(
            "INSERT INTO contparametroscierrecostos VALUES ('750203', '75029501', '63600101')",
            "INSERT INTO cuentasnicsp VALUES ('7502', 'EDUCACION', 'Mayor', 'S'), ('750203', 'Sueldos', 'Mayor', 'S'), ('7503', 'SALUD', 'Mayor', 'S'), ('750395001', 'TRASLADO', 'Auxiliar', 'S'), ('6360', 'VENTAS', 'Mayor', 'S'), ('636001001', 'SERVICIOS', 'Auxiliar', 'S')",
        );
    }

    /**
     * @param  list<array{string, string, string}>  $filas
     */
    private function guardar(array $filas): bool
    {
        return $this->parametros()->guardar(['filas' => json_encode(array_map(static fn (array $fila): array => ['cerrar' => $fila[0], 'cierre' => $fila[1], 'traslado' => $fila[2]], $filas))], $this->auditoria());
    }

    private function parametros(): ParametrosCierreCostos
    {
        return new ParametrosCierreCostos($this->throwawayConnection());
    }
}

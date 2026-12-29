<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Parafiscal;

use Modules\GestionHumana\Catalogo\InvalidParametroNomina;
use Modules\GestionHumana\Parafiscal\Parafiscal;
use Modules\GestionHumana\Parafiscal\ParafiscalRecorder;
use Modules\GestionHumana\Parafiscal\ParafiscalRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\GestionHumana\Catalogo\CatalogoNominaTables;

final class ParafiscalTest extends TestCase
{
    use CatalogoNominaTables;

    private const array LINEA = ['sector' => 'N/A', 'funcionamiento' => '01', 'temp_funcionamiento' => '01', 'inversion' => '01', 'temp_inversion' => '01', 'comercio' => '', 'temp_comercio' => ''];

    public function test_crear_guarda_las_filas_y_audita_todo(): void
    {
        $con = $this->catalogoDatabase();

        $this->assertSame('30', $this->recorder()->crear($this->parafiscal(), $this->auditoria()));

        $this->assertSame(['5', '30', 'ICBF', 'A', '3', 'S'], $con->query("SELECT * FROM humparafiscalesccpet WHERE codigo = '30'")->fetch_row());
        $this->assertSame(['14', '30', '01', '01', '01', '01', '', '', 'N/A', 'S'], $con->query("SELECT * FROM humparafiscalesccpet_det WHERE codigo = '30'")->fetch_row());
        $this->assertSame(['crear 30', 'Código|30', 'Nombre|ICBF', 'Tipo|Aporte', 'Porcentaje|3 %', 'N/A|01|01|01|01||'], $this->auditado($con));
    }

    /** El concepto 99 no existe, pero ya estaba; y las filas no se vuelven a escribir. */
    public function test_editar_el_porcentaje_no_toca_las_filas(): void
    {
        $con = $this->catalogoDatabase();
        $lineas = [['funcionamiento' => '07', 'temp_funcionamiento' => '07', 'inversion' => '99'] + self::LINEA];

        $this->assertFalse($this->recorder()->editar('29', $this->parafiscal(['nombre' => 'ARL', 'porcentaje' => '0.5222', 'lineas' => $lineas]), $this->auditoria()));
        $this->assertTrue($this->recorder()->editar('29', $this->parafiscal(['nombre' => 'ARL', 'porcentaje' => '0.522', 'lineas' => $lineas]), $this->auditoria()));

        $this->assertSame([['0.522', '5', '99']], $con->query("SELECT porcentaje, id_det, inversion FROM humparafiscalesccpet JOIN humparafiscalesccpet_det USING (codigo) WHERE codigo = '29'")->fetch_all());
        $this->assertSame(['editar 29', 'Parafiscal|29 - ARL', 'Porcentaje|0.5222 % → 0.522 %'], $this->auditado($con));
    }

    public function test_editar_las_filas_audita_la_quitada_y_la_agregada(): void
    {
        $con = $this->catalogoDatabase();

        $this->recorder()->editar('25', $this->parafiscal(['nombre' => 'PENSION', 'porcentaje' => '12', 'lineas' => [['sector' => 'privado'] + self::LINEA, ['sector' => 'publico'] + self::LINEA]]), $this->auditoria());

        $this->assertSame([['privado', '01'], ['publico', '01']], $con->query("SELECT sector, funcionamiento FROM humparafiscalesccpet_det WHERE codigo = '25' ORDER BY id_det")->fetch_all());
        $this->assertSame(['editar 25', 'Parafiscal|25 - PENSION', 'Eliminada|publico|07|07|01|01||', 'Agregada|publico|01|01|01|01||'], $this->auditado($con));
    }

    public function test_no_se_inactiva_el_que_usan_los_parametros(): void
    {
        $con = $this->catalogoDatabase();
        $codigo = $this->recorder()->crear($this->parafiscal(), $this->auditoria());
        $this->recorder()->cambiarEstado($codigo, false, $this->auditoria());
        $this->assertSame([['30']], $con->query("SELECT codigo FROM humparafiscalesccpet WHERE estado = 'N'")->fetch_all());

        $this->expectExceptionObject(new InvalidParametroNomina('No se puede inactivar: está en Parámetros de nómina, en Pensión, empleador.'));
        $this->recorder()->cambiarEstado('25', false, $this->auditoria());
    }

    /**
     * @param  array<string, mixed>  $cambios
     */
    #[DataProvider('rechazados')]
    public function test_lo_que_no_se_puede_guardar_no_escribe_nada(array $cambios, string $campo, string $mensaje): void
    {
        $con = $this->catalogoDatabase();

        try {
            $this->recorder()->crear($this->parafiscal($cambios), $this->auditoria());
            $this->fail('Se guardó.');
        } catch (InvalidParametroNomina $error) {
            $this->assertSame([$campo, $mensaje], [$error->campo, $error->getMessage()]);
        }
        $this->assertSame([2, 3, 0], [$con->query('SELECT 1 FROM humparafiscalesccpet')->num_rows, $con->query('SELECT 1 FROM humparafiscalesccpet_det')->num_rows, $con->query('SELECT 1 FROM auditoria')->num_rows]);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string, string}>
     */
    public static function rechazados(): iterable
    {
        yield 'tipo' => [['tipo' => 'X'], 'tipo', 'Escoja si es un aporte o un descuento.'];
        yield 'porcentaje mayor que 100' => [['porcentaje' => '100.5'], 'porcentaje', 'Escriba un porcentaje de 0 a 100, con cuatro decimales como máximo.'];
        yield 'porcentaje con SQL' => [['porcentaje' => '4, estado = 1'], 'porcentaje', 'Escriba un porcentaje de 0 a 100, con cuatro decimales como máximo.'];
        yield 'nombre repetido' => [['nombre' => 'arl'], 'nombre', 'Ya existe un parafiscal con ese nombre.'];
        yield 'sin filas' => [['lineas' => []], 'lineas', 'Agregue al menos una fila de conceptos contables.'];
        yield 'sin un concepto obligatorio' => [['lineas' => [['inversion' => ''] + self::LINEA]], 'lineas', 'No aplica: escoja el concepto de Inversión.'];
        yield 'concepto que no existe' => [['lineas' => [['inversion' => '99'] + self::LINEA]], 'lineas', 'No aplica: el concepto de Inversión no existe.'];
        yield 'sector repetido' => [['lineas' => [self::LINEA, self::LINEA]], 'lineas', 'El sector No aplica está repetido: la nómina solo usa la primera fila de cada uno.'];
    }

    public function test_buscar_muestra_el_porcentaje_completo(): void
    {
        $this->catalogoDatabase();

        $this->assertSame([['id' => 29, 'codigo' => '29', 'nombre' => 'ARL', 'tipo' => 'Aporte', 'porcentaje' => '0.5222', 'estado' => 'S']], (new ParafiscalRepository($this->throwawayConnection()))->buscar('arl', 'S'));
    }

    /**
     * @param  array<string, mixed>  $cambios
     */
    private function parafiscal(array $cambios = []): Parafiscal
    {
        $entrada = $cambios + ['nombre' => 'ICBF', 'tipo' => 'A', 'porcentaje' => '3', 'lineas' => [self::LINEA]];

        return Parafiscal::fromInput(['lineas' => json_encode($entrada['lineas'])] + $entrada);
    }

    private function recorder(): ParafiscalRecorder
    {
        return new ParafiscalRecorder($this->throwawayConnection());
    }
}

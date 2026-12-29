<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Norma;

use Closure;
use Modules\GestionHumana\Norma\InvalidCita;
use Modules\GestionHumana\Norma\NormaRecorder;
use mysqli;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class NormaRecorderTest extends TestCase
{
    use NormasTables;

    public function test_crear_guarda_la_norma_activa_y_audita_todo(): void
    {
        $con = $this->normasDatabase();

        $id = $this->recorder()->crear($this->cita(['vigencia' => '2027']), $this->auditoria());

        $this->assertSame(['13', 'uvt', '2027', 'S'], $con->query("SELECT id, concepto, vigencia, estado FROM hum_normas WHERE id = {$id}")->fetch_row());
        $this->assertSame([['crear', '13', [
            'Concepto|Unidad de Valor Tributario (UVT)', 'Vigencia|2027', 'Norma|Resolución DIAN 238 de 2025', 'Artículo|Artículo 1',
            'Enlace|https://normograma.dian.gov.co/dian/compilacion/docs/resolucion_dian_0238_2025.htm', 'Qué dice|Fija la UVT de 2026 en $52.374.', 'Estado|Activa',
        ]]], $this->auditado($con));
    }

    public function test_editar_audita_solo_lo_que_cambio_y_conserva_el_estado(): void
    {
        $con = $this->normasDatabase();
        $con->query("UPDATE hum_normas SET estado = 'N' WHERE id = 1");

        $this->assertTrue($this->recorder()->editar(1, $this->cita(['articulo' => 'Artículo 2']), $this->auditoria()));
        $this->assertFalse($this->recorder()->editar(1, $this->cita(['articulo' => 'Artículo 2']), $this->auditoria()));

        $this->assertSame(['Artículo 2', 'N'], $con->query('SELECT articulo, estado FROM hum_normas WHERE id = 1')->fetch_row());
        $this->assertSame([['editar', '1', ['Norma cargada|Resolución DIAN 238 de 2025', 'Artículo|Artículo 1 → Artículo 2']]], $this->auditado($con));
    }

    public function test_inactivar_y_reactivar_auditan_el_cambio(): void
    {
        $con = $this->normasDatabase();

        $this->recorder()->cambiarEstado(1, false, $this->auditoria());
        $this->recorder()->cambiarEstado(1, true, $this->auditoria());

        $this->assertSame(['Estado|Activa → Inactiva', 'Estado|Inactiva → Activa'], array_map(static fn (array $fila): string => $fila[2][1], $this->auditado($con)));
    }

    /**
     * @param  Closure(self): mixed  $accion
     */
    #[DataProvider('rechazadas')]
    public function test_lo_que_no_se_puede_no_escribe_nada(Closure $accion, string $campo, string $mensaje): void
    {
        $con = $this->normasDatabase();
        // La 1 repetida, inactiva: no se puede reactivar mientras la 1 esté activa.
        $con->query("INSERT INTO hum_normas (concepto, vigencia, norma, articulo, enlace, dice, estado) SELECT concepto, vigencia, norma, articulo, enlace, dice, 'N' FROM hum_normas WHERE id = 1");
        $antes = $con->query('SELECT * FROM hum_normas')->fetch_all();

        try {
            $accion($this);
            $this->fail('Se guardó.');
        } catch (InvalidCita $error) {
            $this->assertSame([$campo, $mensaje], [$error->campo, $error->getMessage()]);
        }
        $this->assertSame($antes, $con->query('SELECT * FROM hum_normas')->fetch_all());
        $this->assertSame([], $this->auditado($con));
    }

    /**
     * @return iterable<string, array{Closure(self): mixed, string, string}>
     */
    public static function rechazadas(): iterable
    {
        $repetida = 'Esta norma ya está cargada para el mismo concepto y vigencia, con el código %d.';

        yield 'crear una repetida' => [static fn (self $prueba) => $prueba->recorder()->crear($prueba->cita(), $prueba->auditoria()), 'norma', sprintf($repetida, 1)];
        yield 'crear una repetida que rige siempre' => [static fn (self $prueba) => $prueba->recorder()->crear($prueba->cita(['concepto' => 'arl', 'vigencia' => '', 'norma' => 'Decreto 1772 de 1994', 'articulo' => 'Artículos 11 y 13']), $prueba->auditoria()), 'norma', sprintf($repetida, 10)];
        yield 'reactivar una repetida' => [static fn (self $prueba) => $prueba->recorder()->cambiarEstado(13, true, $prueba->auditoria()), 'norma', sprintf($repetida, 1)];
        yield 'reactivar una activa' => [static fn (self $prueba) => $prueba->recorder()->cambiarEstado(1, true, $prueba->auditoria()), '', 'La norma ya está activa.'];
        yield 'no existe' => [static fn (self $prueba) => $prueba->recorder()->editar(99, $prueba->cita(), $prueba->auditoria()), '', 'La norma no existe.'];
    }

    /**
     * @return list<array{string, string, list<string>}>
     */
    private function auditado(mysqli $con): array
    {
        return array_map(
            static fn (array $fila): array => [$fila[0], $fila[1], json_decode($fila[2], true)['cabecera']],
            $con->query('SELECT accion, consecutivo, detalle FROM auditoria ORDER BY id')->fetch_all(),
        );
    }

    private function recorder(): NormaRecorder
    {
        return new NormaRecorder($this->throwawayConnection());
    }
}

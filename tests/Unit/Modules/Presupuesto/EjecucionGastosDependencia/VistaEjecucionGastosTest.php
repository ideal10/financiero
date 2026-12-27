<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionGastosDependencia;

use PHPUnit\Framework\TestCase;

/**
 * Los registros de la ejecución salen de la vista de la base: esta prueba crea
 * la de la migración …000131 y mira sus egresos.
 */
final class VistaEjecucionGastosTest extends TestCase
{
    use EjecucionDependenciaDatabase;

    public function test_la_vista_toma_lo_que_pago_cada_egreso_y_completo_si_no_tiene_detalle(): void
    {
        $this->dependenciaDatabase();
        $migracion = (string) file_get_contents(dirname(__DIR__, 5).'/Database/Migraciones/2026_12_27_000131_alter_vw_ejecucion_gastos_pagos_parciales.php');
        preg_match('/\$sql = "(.*?)";/s', $migracion, $sql);
        $select = array_values(array_filter(explode('UNION ALL', $sql[1]), static fn (string $parte): bool => str_contains($parte, 'JOIN tesoegresos cab')));
        $this->assertCount(1, $select);
        $this->db->statement("ALTER TABLE tesoordenpago_det ADD COLUMN area VARCHAR(10) DEFAULT ''");
        $this->pagoParcial($this->db, 1, 1, 0.4);

        $valores = array_map(static fn (object $fila): float => (float) array_last((array) $fila), $this->db->select($select[0].' ORDER BY cab.id_egreso'));

        $this->assertSame([200.0, 600.0], $valores, 'El egreso 1 pagó 200 de 500; el 2 no tiene detalle y pagó los 600.');
    }
}

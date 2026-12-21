<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\PresupuestoInicial;

use Illuminate\Database\Connection;

/**
 * La tabla del cierre del presupuesto inicial, como la crea la migración
 * 2026_12_20_000081_create_ccpet_presupuesto_inicial_cierre, y una vigencia
 * finalizada en ella.
 */
trait VigenciaFinalizada
{
    private function crearTablaCierre(Connection $db): void
    {
        $db->statement("CREATE TABLE IF NOT EXISTS ccpet_presupuesto_inicial_cierre (
            vigencia VARCHAR(4) NOT NULL PRIMARY KEY, id_acuerdo INT NOT NULL, acto VARCHAR(300) NOT NULL, base VARCHAR(100) NOT NULL,
            ingresos DOUBLE NOT NULL DEFAULT 0, gastos DOUBLE NOT NULL DEFAULT 0, usuario_id INT NOT NULL DEFAULT 0, fecha DATETIME NULL DEFAULT NULL)");
    }

    private function finalizarVigencia(Connection $db, string $vigencia, int $acto = 1): void
    {
        $this->crearTablaCierre($db);
        $db->table('ccpet_presupuesto_inicial_cierre')->insert([
            'vigencia' => $vigencia, 'id_acuerdo' => $acto, 'acto' => 'N° 1 del 10/12/2025', 'base' => $db->getDatabaseName(),
            'ingresos' => 1000, 'gastos' => 1000, 'usuario_id' => 1, 'fecha' => '2026-12-20 10:00:00',
        ]);
    }
}

<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Rp;

use Illuminate\Database\Connection;

/**
 * Whether a third party has travel-allowance obligations (`tesoordenpago`
 * 201 marked as a commission) not yet fully legalized or returned, as
 * validarComision() in funciones.inc told the RP básico screen. The screen
 * only warns: it saves the RP anyway.
 *
 * Kept quirks, each with a test:
 * - an obligation counts unless it is in state R (an annulled one, N,
 *   counts);
 * - only legalizations and returns in state S add up, and the share
 *   legalized is truncated to a whole percent before it is compared
 *   with 100.
 *
 * Unlike the legacy function, an obligation of value 0 is not pending
 * (the legacy one failed on the division by zero).
 */
final readonly class ComisionesPorLegalizarQuery
{
    public function __construct(private Connection $db)
    {
    }

    public function hasPending(string $document): bool
    {
        $obligations = $this->db->table('tesoordenpago as ord')
            ->join('tesoordenpago_comision as co', 'co.orden_id', '=', 'ord.id_orden')
            ->where('co.comision', 'S')
            ->where('ord.tercero', $document)
            ->where('ord.tipo_mov', '201')
            ->where('ord.estado', '!=', 'R')
            ->select('ord.id_orden', 'ord.valorpagar')
            ->get();
        if ($obligations->isEmpty()) {
            return false;
        }

        $settled = [];
        foreach ([['teso_legalizacion', 'valor_legalizacion'], ['teso_devolucion_comision', 'valor_devolucion']] as [$table, $column]) {
            $rows = $this->db->table($table.' as l')
                ->join('tesoordenpago as orden', 'orden.id_orden', '=', 'l.cod_obligacion')
                ->join('tesoordenpago_comision as co', 'co.orden_id', '=', 'orden.id_orden')
                ->where('l.estado', 'S')
                ->where('l.id', '!=', 0)
                ->where('orden.tercero', $document)
                ->where('co.comision', 'S')
                ->select('l.cod_obligacion', "l.{$column} as valor")
                ->get();
            foreach ($rows as $row) {
                $key = (string) (int) $row->cod_obligacion;
                $settled[$key] = ($settled[$key] ?? 0.0) + (float) $row->valor;
            }
        }

        foreach ($obligations as $obligation) {
            $value = (float) $obligation->valorpagar;
            if ($value <= 0) {
                continue;
            }
            if ((int) (($settled[(string) (int) $obligation->id_orden] ?? 0.0) / $value * 100) < 100) {
                return true;
            }
        }

        return false;
    }
}

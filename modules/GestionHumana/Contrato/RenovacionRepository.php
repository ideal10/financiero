<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Contrato;

use Illuminate\Database\Connection;

/** Las condiciones con que se renovaron los contratos. */
final readonly class RenovacionRepository
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * Las que rigen a esa fecha: una renovación registrada antes de tiempo espera a la suya.
     *
     * @param  string  $fecha  Y-m-d
     * @return array<int, object>  por contrato, con `tipo`, `periodo` y `fecha_final`
     */
    public function vigentes(string $fecha): array
    {
        $condiciones = [];
        $filas = $this->db->table('hum_contratos_renovacion as r')->join('hum_contratos_novedades as n', 'n.id', '=', 'r.novedad_id')
            ->where('r.fecha_inicial', '<=', "$fecha 23:59:59")->orderBy('r.fecha_inicial')->orderBy('r.id')->get(['n.contrato_id', 'r.tipo', 'r.periodo', 'r.fecha_final']);
        foreach ($filas as $fila) {
            $condiciones[(int) $fila->contrato_id] = $fila;
        }

        return $condiciones;
    }
}

<?php

declare(strict_types=1);

namespace Modules\Planeacion\TableroProyectos;

use Illuminate\Database\Connection;
use Modules\Planeacion\RadiografiaProyecto\EstadoCuadre;
use Modules\Planeacion\RadiografiaProyecto\RadiografiaQuery;
use Modules\Planeacion\SeguimientoPdt\SeguimientoPdt;
use Modules\Planeacion\SeguimientoPdt\SeguimientoPdtQuery;
use Modules\Presupuesto\EjecucionGastosDependencia\MesesEjecucion;

/** Lee el tablero con las consultas del Seguimiento PDT y de la Radiografía. */
final readonly class TableroProyectosQuery
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @param  array<array-key, mixed>  $input  SeguimientoSearch::fromInput()
     * @param  string  $hoy  Y-m-d
     */
    public function tablero(array $input, string $hoy): TableroProyectos
    {
        $seguimiento = $this->seguimiento($input, $hoy);
        if ($seguimiento->search->vigencia === '') {
            return new TableroProyectos($seguimiento);
        }
        $cuadres = [];
        foreach ((new RadiografiaQuery($this->db))->deVigencia($seguimiento->search->vigencia, $hoy) as $proyecto) {
            $cuadres[$proyecto->bpin] = EstadoCuadre::de($proyecto->hallazgos());
        }

        return new TableroProyectos($seguimiento, $cuadres);
    }

    /**
     * Lo acumulado al final de cada mes hasta la fecha de corte: el seguimiento
     * con otra fecha de corte, para que el último mes sea el total del tablero.
     *
     * @param  array<array-key, mixed>  $input
     * @return list<array<string, float|string|null>>  mes y TableroProyectos::valores(); vacía en el cuatrienio
     */
    public function meses(array $input, string $hoy): array
    {
        $search = $this->seguimiento($input, $hoy)->search;
        if ($search->vigencia === '') {
            return [];
        }

        return array_map(fn (array $mes): array => ['mes' => $mes['nombre']] + TableroProyectos::valores(
            $this->seguimiento(['plan' => (string) $search->plan, 'vigencia' => $search->vigencia, 'corte' => $mes['fecha_final']] + $input, $hoy)->total()->valores(),
        ), MesesEjecucion::entre("{$search->vigencia}-01-01", $search->corte));
    }

    /**
     * @param  array<array-key, mixed>  $input
     */
    private function seguimiento(array $input, string $hoy): SeguimientoPdt
    {
        return (new SeguimientoPdtQuery($this->db))->seguimiento($input, $hoy);
    }
}

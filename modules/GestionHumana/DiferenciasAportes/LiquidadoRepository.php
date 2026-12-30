<?php

declare(strict_types=1);

namespace Modules\GestionHumana\DiferenciasAportes;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Tesoreria\Tercero\TerceroRecord;

/** Lo que quedó guardado en los pagos y las planillas activas. Los retroactivos no entran. */
final readonly class LiquidadoRepository
{
    public function __construct(private Connection $db)
    {
    }

    /** @return array<int, list<int>>  los meses con pagos de cada vigencia, la última primero */
    public function periodos(): array
    {
        $periodos = [];
        foreach ($this->pagos()->distinct()->orderByDesc('vigencia')->orderBy('mes')->get(['vigencia', 'mes']) as $fila) {
            $periodos[(int) $fila->vigencia][] = (int) $fila->mes;
        }

        return $periodos;
    }

    /**
     * Los pagos del mes, cada uno con su preliquidación y su planilla.
     *
     * @return array<int, array{novedad: int, planilla: int}>  por su número; planilla 0 si no está en ninguna
     */
    public function delMes(int $vigencia, int $mes): array
    {
        $planillas = $this->db->table('humnomina_planilla_det as d')
            ->join('humnomina as p', 'p.id_nom', '=', 'd.id_planilla')
            ->where('p.estado', '<>', 'N')->where('d.estado', '<>', 'N')
            ->pluck('d.id_planilla', 'd.id_nom');

        return $this->pagos()->where('vigencia', (string) $vigencia)->where('mes', $mes)->orderBy('id_nom')->get(['id_nom', 'novedad_id'])
            ->mapWithKeys(static fn (object $fila): array => [(int) $fila->id_nom => ['novedad' => (int) $fila->novedad_id, 'planilla' => (int) ($planillas[$fila->id_nom] ?? 0)]])
            ->all();
    }

    /**
     * @param  list<int>  $numeros  de pagos o de planillas
     * @param  list<Aporte>  $aportes
     * @return array<string, array<string, float>>  por 'd' y el documento, y el campo del aporte
     */
    public function sumas(array $numeros, array $aportes): array
    {
        $sumas = [];
        foreach ($this->db->table('humnomina_det')->whereIn('id_nom', $numeros)->get(['cedulanit', ...array_map(static fn (Aporte $aporte): string => $aporte->columna(), $aportes)]) as $fila) {
            $clave = 'd'.$fila->cedulanit;
            foreach ($aportes as $aporte) {
                $sumas[$clave][$aporte->value] = ($sumas[$clave][$aporte->value] ?? 0.0) + (float) $fila->{$aporte->columna()};
            }
        }

        return $sumas;
    }

    /**
     * @param  list<string>  $claves  'd' y el documento
     * @return array<string, string>
     */
    public function nombres(array $claves): array
    {
        $documentos = array_map(static fn (string $clave): string => substr($clave, 1), $claves);

        return $this->db->table('terceros')->whereIn('cedulanit', $documentos)->get(['cedulanit', ...TerceroRecord::NAME_COLUMNS])
            ->mapWithKeys(static fn (object $fila): array => ['d'.$fila->cedulanit => TerceroRecord::name($fila)])->all();
    }

    private function pagos(): Builder
    {
        return $this->db->table('humnomina')->where('tipo', 1)->where('estado', '<>', 'N')->where('retroactivo', 0)->where('novedad_id', '>', 0);
    }
}

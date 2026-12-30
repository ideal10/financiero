<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Liquidacion;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/** Lee de las liquidaciones guardadas lo que cada empleado ya cotizó en el mes. */
final readonly class AportesDelMesRepository
{
    public const string VACACIONES = 'VACACIONES - SUELDO PERSONAL DE NOMINA';

    public function __construct(private Connection $db)
    {
    }

    /**
     * El pago de las vacaciones no cuenta: sus días están en la nómina del mes
     * en que se disfrutan. Tampoco los renglones que no cotizan a pensión, que
     * también se guardan con su valor en `ibc`.
     *
     * @param  list<int>  $novedades  las preliquidaciones que se calculan: si ya están liquidadas, no se cuentan; sus retroactivos sí
     * @param  list<int>  $liquidaciones  otras que tampoco se cuentan, por ejemplo las de la planilla que se calcula
     * @return array<string, AportesDelMes>  por 'd' y el documento
     */
    public function otras(int $vigencia, int $mes, array $novedades, array $liquidaciones = []): array
    {
        $filas = $this->db->table('humnomina_det as d')
            ->join('humnomina as h', 'h.id_nom', '=', 'd.id_nom')
            ->where('h.tipo', 1)->where('h.estado', '<>', 'N')
            ->where('h.vigencia', (string) $vigencia)->where('h.mes', $mes)
            ->whereNot(static fn (Builder $q): Builder => $q->whereIn('h.novedad_id', $novedades)->where('h.retroactivo', 0))
            ->whereNotIn('h.id_nom', $liquidaciones)
            ->where('d.tipopago', '<>', RenglonNomina::VACACIONES)
            ->where(fn (Builder $q): Builder => $q->where('d.pension', '>', 0)
                ->orWhere(fn (Builder $q): Builder => $q->where('d.detalle', self::VACACIONES)->whereIn('d.cedulanit', $this->conVacacionesQueCotizan($vigencia, $mes))))
            ->get(['d.cedulanit', 'd.detalle', 'd.ibc', 'd.fondosolid']);

        return $filas->groupBy(static fn (object $fila): string => 'd'.$fila->cedulanit)
            ->map(static fn ($grupo): AportesDelMes => new AportesDelMes(
                base: (float) $grupo->sum('ibc'),
                baseVacaciones: (float) $grupo->where('detalle', self::VACACIONES)->sum('ibc'),
                fondo: (float) $grupo->where('detalle', '<>', self::VACACIONES)->sum('fondosolid'),
            ))->all();
    }

    private function conVacacionesQueCotizan(int $vigencia, int $mes): Builder
    {
        return $this->db->table('hum_vacaciones_det as v')
            ->join('hum_vacaciones as c', 'c.num_vaca', '=', 'v.num_vaca')
            ->where('v.vigencia', (string) $vigencia)->where('v.mes', $mes)
            ->where('c.estado', 'S')->where('c.paga_ibc', 'S')
            ->select('v.doc_funcionario');
    }
}

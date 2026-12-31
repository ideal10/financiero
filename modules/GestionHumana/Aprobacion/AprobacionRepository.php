<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Aprobacion;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;

/**
 * Lee de la base lo que se aprueba. La pantalla solo dice el número: antes también mandaba
 * los totales, el CDP y los RP.
 */
final readonly class AprobacionRepository
{
    /** Tipo de movimiento de un documento de presupuesto que no es una reversión. */
    private const string MOVIMIENTO = '201';

    public function __construct(private ConnectionInterface $db)
    {
    }

    /**
     * La liquidación, si está activa y sin aprobar, y tiene solicitud y CDP: las
     * mismas de disponibles().
     */
    public function porAprobar(int $nomina): ?LiquidacionPorAprobar
    {
        $fila = $this->sinAprobar()->where('l.nomina', $nomina)
            ->orderBy('l.id')
            ->first(['l.nomina', 'l.vigencia', 'l.solicitud', 'l.cdp', 'n.tipo', 'n.descripcion', 'n.mes', 's.total as total_solicitud', 'c.valor as total_cdp']);
        if ($fila === null) {
            return null;
        }

        $rps = $this->db->table('ccpetrp')->where('idcdp', $fila->cdp)->where('vigencia', $fila->vigencia)
            ->where('tipo_mov', self::MOVIMIENTO)->where('estado', 'S');
        $deLaNomina = (clone $rps)
            ->whereExists(static fn (Builder $query) => $query->selectRaw('1')->from('hum_nom_cdp_rp as l')
                ->whereColumn('l.rp', 'ccpetrp.consvigencia')->where('l.nomina', $nomina)->where('l.cdp', $fila->cdp)->where('l.vigencia', $fila->vigencia)->where('l.estado', 'S'))
            ->orderBy('consvigencia')->get(['consvigencia', 'tercero', 'valor']);

        return new LiquidacionPorAprobar(
            (int) $fila->nomina,
            (int) $fila->tipo,
            (string) $fila->descripcion,
            (int) $fila->mes,
            (int) $fila->vigencia,
            (int) $fila->solicitud,
            (int) $fila->cdp,
            (float) $fila->total_solicitud,
            (float) $fila->total_cdp,
            (float) (clone $rps)->sum('valor'),
            (string) (clone $rps)->max('fecha'),
            array_values($deLaNomina->map(static fn (object $rp): array => ['rp' => (int) $rp->consvigencia, 'tercero' => (string) $rp->tercero, 'valor' => (float) $rp->valor])->all()),
        );
    }

    /** Cuántas liquidaciones se pueden aprobar. */
    public function pendientes(): int
    {
        return $this->sinAprobar()->distinct()->count('l.nomina');
    }

    /** @return list<array{id: int, descripcion: string, mes: string, planilla: bool, total: float}>  las que se pueden aprobar, la más reciente primero */
    public function disponibles(): array
    {
        return array_values($this->sinAprobar()->orderByDesc('n.id_nom')->distinct()
            ->get(['n.id_nom', 'n.descripcion', 'n.mes', 'n.tipo', 'l.vigencia', 's.total'])
            ->map(static fn (object $fila): array => [
                'id' => (int) $fila->id_nom,
                'descripcion' => (string) $fila->descripcion,
                'mes' => sprintf('%04d-%02d', (int) $fila->vigencia, (int) $fila->mes),
                'planilla' => (int) $fila->tipo === LiquidacionPorAprobar::PLANILLA,
                'total' => (float) $fila->total,
            ])->all());
    }

    /** Las liquidaciones activas con solicitud y CDP que no tienen aprobación. */
    private function sinAprobar(): Builder
    {
        return $this->db->table('hum_nom_cdp_rp as l')
            ->join('humnomina as n', 'n.id_nom', '=', 'l.nomina')
            ->join('ccpetcdp as c', static fn ($join) => $join->on('c.consvigencia', '=', 'l.cdp')->on('c.vigencia', '=', 'l.vigencia'))
            ->join('ccpet_solicitudnomina_cdp_cab as s', static fn ($join) => $join->on('s.consecutivo', '=', 'l.solicitud')->on('s.vigencia', '=', 'l.vigencia'))
            ->where('l.estado', 'S')->where('n.estado', 'S')->where('s.estado', 'S')
            ->where('c.tipo_mov', self::MOVIMIENTO)
            ->whereNotExists(static fn (Builder $query) => $query->selectRaw('1')->from('humnomina_aprobado as a')->whereColumn('a.id_nom', 'l.nomina')->where('a.estado', 'S'));
    }
}

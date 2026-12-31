<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Aprobacion;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;

/**
 * Lee de la base lo que se aprueba y lo que se anula. La pantalla solo dice el
 * número: antes también mandaba los totales, el CDP, los RP y la fecha.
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
     * mismas que muestra la ventana (HelperPaginacion::aprobarLiquidaciones).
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
            ->orderBy('consvigencia')->get(['consvigencia', 'tercero']);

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
            array_values($deLaNomina->map(static fn (object $rp): array => ['rp' => (int) $rp->consvigencia, 'tercero' => (string) $rp->tercero])->all()),
        );
    }

    /** Cuántas liquidaciones se pueden aprobar. */
    public function pendientes(): int
    {
        return $this->sinAprobar()->distinct()->count('l.nomina');
    }

    /**
     * Una aprobación activa, para anularla.
     *
     * @return array{nomina: int, fecha: string, tercero: string}|null
     */
    public function activa(int $aprobacion): ?array
    {
        $fila = $this->db->table('humnomina_aprobado')->where('id_aprob', $aprobacion)
            ->where('tipo_mov', self::MOVIMIENTO)->where('estado', 'S')->first(['id_nom', 'fecha', 'tercero']);

        return $fila === null ? null : ['nomina' => (int) $fila->id_nom, 'fecha' => (string) $fila->fecha, 'tercero' => (string) $fila->tercero];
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

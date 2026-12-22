<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Las solicitudes de CDP de nómina sin CDP, como las listaba
 * CdpNominaModel::get_solicitudes(): activas (S) y con su nómina ligada en
 * `hum_nom_cdp_rp` en estado S y con cdp = 0, de cualquier vigencia y la
 * última primero.
 *
 * Diferencia deliberada: el vínculo se busca por solicitud, nómina y
 * vigencia (el legacy solo miraba la solicitud), y no se ofrece la
 * solicitud de una nómina anulada.
 */
final readonly class SolicitudNominaPendienteQuery
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @return list<SolicitudNominaPendiente>
     */
    public function pending(): array
    {
        return $this->query()->orderByDesc('s.id')->get()
            ->map(static fn ($row): SolicitudNominaPendiente => SolicitudNominaPendiente::fromRow((array) $row))
            ->values()->all();
    }

    /**
     * La solicitud si sigue pendiente.
     *
     * @param  bool  $lock  la bloquea hasta el final de la transacción, para guardar su CDP
     */
    public function find(int $id, bool $lock = false): ?SolicitudNominaPendiente
    {
        $query = $this->query()->where('s.id', $id);
        $row = ($lock ? $query->lockForUpdate() : $query)->first();

        return $row === null ? null : SolicitudNominaPendiente::fromRow((array) $row);
    }

    /**
     * Las filas de `hum_nom_cdp_rp` que ligan la solicitud con su nómina y
     * esperan el CDP.
     */
    public function links(SolicitudNominaPendiente $request): Builder
    {
        return $this->db->table('hum_nom_cdp_rp')
            ->where('solicitud', $request->number)
            ->where('nomina', $request->payrollId)
            ->where('vigencia', $request->fiscalYear)
            ->where('estado', 'S')
            ->where('cdp', 0);
    }

    /**
     * La primera fecha que puede llevar el CDP: la de la solicitud o, si la
     * entidad restringe las fechas (`configbasica.restriccion_fechas`), la
     * del último CDP activo o completo del año, la que sea mayor. Es la
     * regla del CDP básico.
     *
     * @return string Y-m-d
     */
    public function minimumDate(SolicitudNominaPendiente $request): string
    {
        if ($this->db->table('configbasica')->value('restriccion_fechas') !== 'S') {
            return $request->requestDate;
        }
        $latest = $this->db->table('ccpetcdp')
            ->where('vigencia', $request->fiscalYear)
            ->where('tipo_mov', '201')
            ->whereIn('estado', ['S', 'C'])
            ->max('fecha');

        return max($request->requestDate, (string) $latest);
    }

    private function query(): Builder
    {
        return $this->db->table('ccpet_solicitudnomina_cdp_cab as s')
            ->join('humnomina as n', 'n.id_nom', '=', 's.id_nom')
            ->select('s.id', 's.consecutivo', 's.vigencia', 's.fecha', 's.id_nom', 's.descripcion', 's.total')
            ->where('s.estado', 'S')
            ->where('n.estado', '!=', 'N')
            ->whereExists(static fn (Builder $link) => $link->selectRaw('1')->from('hum_nom_cdp_rp as h')
                ->whereColumn('h.solicitud', 's.consecutivo')
                ->whereColumn('h.nomina', 's.id_nom')
                ->whereColumn('h.vigencia', 's.vigencia')
                ->where('h.estado', 'S')
                ->where('h.cdp', 0));
    }
}

<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Recorrido;

use DateTimeImmutable;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\GestionHumana\Aprobacion\AprobacionRepository;
use Modules\GestionHumana\Descuento\DescuentoFinder;

/**
 * Cuántos documentos esperan cada paso del menú de nómina. Cada cuenta es la de la lista
 * que ofrece ese paso.
 */
final readonly class PendientesNomina
{
    private const string SUELDO = '01';

    public function __construct(private Connection $db)
    {
    }

    /** @return array<string, int>  por la dirección de cada opción */
    public function contar(DateTimeImmutable $hoy): array
    {
        return [
            'descuentos' => array_sum((new DescuentoFinder($this->db))->avisos($hoy)),
            'retenciones' => $this->sinPago()->whereNotExists(static fn (Builder $query) => $query->selectRaw('1')->from('hum_retencionesfun_cab as r')->whereColumn('r.novedad_id', 'p.id')->where('r.estado', 'S'))->count(),
            'pagos' => $this->sinPago()->count(),
            'planilla' => $this->sinPlanilla(),
            'solicitud' => $this->sinSolicitud(),
            'aprobar' => (new AprobacionRepository($this->db))->pendientes(),
        ];
    }

    /** Las preliquidaciones activas que todavía no tienen pago de empleados. */
    private function sinPago(): Builder
    {
        return $this->db->table('hum_novedadespagos_cab as p')->where('p.estado', 'S')->where('p.prenomina', 0);
    }

    /** Las liquidaciones con sueldo que no están en una planilla. Las de solo primas no llevan aportes. */
    private function sinPlanilla(): int
    {
        return $this->db->table('humnomina as n')->where('n.tipo', 1)->where('n.estado', '<>', 'N')
            ->whereExists(static fn (Builder $query) => $query->selectRaw('1')->from('humnomina_det as d')->whereColumn('d.id_nom', 'n.id_nom')->where('d.tipopago', self::SUELDO))
            ->whereNotExists(static fn (Builder $query) => $query->selectRaw('1')->from('humnomina_planilla_det as l')->whereColumn('l.id_nom', 'n.id_nom')->where('l.estado', '<>', 'N'))
            ->count();
    }

    private function sinSolicitud(): int
    {
        return $this->db->table('humnomina as n')->where('n.estado', 'S')
            ->whereExists(static fn (Builder $query) => $query->selectRaw('1')->from('hum_nom_cdp_rp as l')->whereColumn('l.nomina', 'n.id_nom')->whereColumn('l.vigencia', 'n.vigencia')->where('l.solicitud', 0))
            ->count();
    }
}

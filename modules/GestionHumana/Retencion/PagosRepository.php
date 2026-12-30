<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Retencion;

use Illuminate\Database\Connection;
use Modules\GestionHumana\Liquidacion\AportesDelMesRepository;

/** Lee de las liquidaciones activas lo pagado a cada empleado, por mes. */
final readonly class PagosRepository
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * Los días de vacaciones de la nómina no cuentan: se pagaron, y se les
     * retuvo, con el pago de las vacaciones. El retroactivo de la preliquidación
     * que se calcula sí cuenta: es otro pago.
     *
     * @param  list<string>  $documentos
     * @param  int  $novedad  la preliquidación que se calcula: la suya no se cuenta
     * @return array<string, array<int, PagosMes>>  por 'd' y el documento, y el número del mes de SemestreRetencion
     */
    public function porMes(int $desde, int $hasta, array $documentos, int $novedad): array
    {
        $filas = $this->db->table('humnomina_det as d')
            ->join('humnomina as h', 'h.id_nom', '=', 'd.id_nom')
            ->where('h.tipo', 1)->where('h.estado', '<>', 'N')
            ->whereRaw('h.vigencia * 12 + h.mes - 1 BETWEEN ? AND ?', [$desde, $hasta])
            ->whereNot(static fn ($q) => $q->where('h.novedad_id', $novedad)->where('h.retroactivo', 0))
            ->whereIn('d.cedulanit', $documentos)
            ->where('d.detalle', '<>', AportesDelMesRepository::VACACIONES)
            ->groupBy('d.cedulanit', 'h.vigencia', 'h.mes', 'd.tipopago')
            ->orderBy('h.vigencia')->orderBy('h.mes')
            ->selectRaw('d.cedulanit, h.vigencia * 12 + h.mes - 1 AS numero, d.tipopago, SUM(d.devendias) AS valor, SUM(d.salud + d.pension + d.fondosolid) AS aportes, SUM(d.retefte) AS retenido')
            ->get();

        $pagos = [];
        foreach ($filas as $fila) {
            $numero = (int) $fila->numero;
            $pago = PagosMes::pago((string) $fila->tipopago, (float) $fila->valor, (float) $fila->aportes, (float) $fila->retenido);
            $pagos['d'.$fila->cedulanit][$numero] = ($pagos['d'.$fila->cedulanit][$numero] ?? new PagosMes())->mas($pago);
        }

        return $pagos;
    }
}

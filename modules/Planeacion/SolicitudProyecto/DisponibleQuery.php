<?php

declare(strict_types=1);

namespace Modules\Planeacion\SolicitudProyecto;

use Illuminate\Database\Connection;
use Modules\Planeacion\CertificadoProyecto\CupoQuery;
use Modules\Planeacion\Documentos\Renglon;
use Modules\Planeacion\ModificacionProyecto\ModificacionesPorIncorporarQuery;

/**
 * El disponible para solicitar. El certificado no lo usa: allí vale solo el
 * cupo (CupoQuery), porque lo que Presupuesto no tiene no se puede certificar.
 */
final readonly class DisponibleQuery
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @param  list<Renglon>  $renglones
     * @return array<string, Disponible>  por Renglon::llave()
     */
    public function deRenglones(array $renglones, string $vigencia): array
    {
        $cupos = (new CupoQuery($this->db))->deRenglones($renglones, $vigencia);
        $modificaciones = (new ModificacionesPorIncorporarQuery($this->db))->deVigencia($vigencia);
        $proyectos = $this->db->table('plan_banco_proyectos')->whereIn('id', array_unique(array_map(static fn (Renglon $renglon): int => $renglon->proyecto, $renglones)))
            ->get(['id', 'bpin', 'dependencia'])->keyBy('id');

        $disponibles = [];
        foreach ($renglones as $renglon) {
            $proyecto = $proyectos->get($renglon->proyecto);
            $delProyecto = $proyecto === null ? [] : $modificaciones["{$proyecto->bpin}|{$proyecto->dependencia}"] ?? [];
            $cupo = $cupos[$renglon->llave()];
            $sinMeta = Renglon::sinMeta($renglon->rubro());
            // Si comparte el cupo, también las modificaciones de las otras metas; si no, las suyas y las que no dicen meta.
            $suyas = static fn (string $rubro): bool => $cupo->sinMeta ? Renglon::sinMeta($rubro) === $sinMeta : in_array($rubro, [$renglon->rubro(), $sinMeta], true);
            $disponibles[$renglon->llave()] = new Disponible($cupo->disponible(), round(array_sum(array_filter($delProyecto, $suyas, ARRAY_FILTER_USE_KEY)), 2), $cupo->rubro);
        }

        return $disponibles;
    }
}

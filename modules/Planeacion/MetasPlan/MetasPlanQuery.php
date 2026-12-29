<?php

declare(strict_types=1);

namespace Modules\Planeacion\MetasPlan;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Planeacion\CertificadoProyecto\CertificadoProyecto;
use Modules\Planeacion\Documentos\Renglon;

/** Lee las metas de los planes de desarrollo. */
final readonly class MetasPlanQuery
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * Los planes activos, con los años de su periodo de gobierno.
     *
     * @return list<array{id: int, nombre: string, vigencias: list<string>}>
     */
    public function planes(): array
    {
        return $this->db->table('plan_pdt as p')->join('para_periodos_gobierno as g', 'g.id', '=', 'p.periodo_gobierno_id')->where('p.estado', 'S')->orderBy('p.id')
            ->get(['p.id', 'p.nombre_pdt', 'g.vigencia_inicial', 'g.vigencia_final'])
            ->map(static fn (\stdClass $plan): array => [
                'id' => (int) $plan->id,
                'nombre' => (string) $plan->nombre_pdt,
                'vigencias' => array_map(strval(...), range((int) $plan->vigencia_inicial, (int) $plan->vigencia_final)),
            ])->values()->all();
    }

    /**
     * @param  string  $corte  Y-m-d: solo lo certificado hasta ese día; vacío, todo
     * @return array<string, MetaPlan>  por llave()
     */
    public function metas(string $corte = ''): array
    {
        // Un certificado anulado no quita sus cantidades: por eso se mira su estado.
        $certificado = [];
        foreach ($this->db->table('plan_certificado_metas as m')->join('contrasolicitudproyecto as c', 'c.codigo', '=', 'm.cab_id')->join('plan_banco_proyectos as b', 'b.id', '=', 'm.banco_proyecto_id')
            ->where('c.estado', CertificadoProyecto::VIGENTE)->when($corte !== '', static fn (Builder $consulta): Builder => $consulta->where('c.fecha', '<=', $corte))
            ->get(['b.pdt_id', 'b.bpin', 'm.indicador', 'm.codigo', 'm.periodo', 'm.cantidad']) as $fila) {
            $cantidad = &$certificado[self::llave((int) $fila->pdt_id, (string) $fila->indicador, (string) $fila->codigo)][trim((string) $fila->periodo)][trim((string) $fila->bpin)];
            $cantidad = ($cantidad ?? 0.0) + (float) $fila->cantidad;
            unset($cantidad);
        }
        $lineas = $this->db->table('plan_indicativo_det_lineas as l')->join('plan_eje_estrategico as e', 'e.id', '=', 'l.linea_id')->orderBy('e.id')->get(['l.plan_id', 'e.id', 'e.nombre'])->groupBy('plan_id');

        $metas = [];
        // Si el plan repite la meta vale la primera, como en RenglonesQuery; antes, la de un plan indicativo activo.
        foreach ($this->db->table('plan_indicativo_det_metas as m')->join('plan_indicativo_cab as i', 'i.id', '=', 'm.plan_id')->orderByRaw("i.estado = 'S' DESC")->orderBy('m.id')
            ->get(['i.pdt_id', 'i.estado', 'm.*']) as $fila) {
            $llave = self::llave((int) $fila->pdt_id, (string) $fila->indicador, (string) $fila->codigo);
            $metas[$llave] ??= new MetaPlan(
                (int) $fila->pdt_id,
                trim((string) $fila->indicador),
                trim((string) $fila->codigo),
                trim((string) $fila->nombre),
                trim((string) ($fila->unidad ?? '')),
                $fila->estado === 'S',
                $fila->tendencia !== 'no acumulada',
                (float) $fila->linea_base,
                (float) $fila->cantidad,
                self::programado((string) $fila->cuatrenio),
                $certificado[$llave] ?? [],
                $lineas->get($fila->plan_id)?->pluck('nombre', 'id')->all() ?? [],
            );
        }

        return $metas;
    }

    /** La misma meta puede estar en otro plan, y un código en varios indicadores. */
    public static function llave(int $plan, string $indicador, string $codigo): string
    {
        return Renglon::llaveDeMeta($plan, $indicador, $codigo);
    }

    /**
     * Lo de `cuatrenio`: `[{"periodo", "cantidad"}]`.
     *
     * @return array<array-key, float>  año => cantidad
     */
    private static function programado(string $cuatrenio): array
    {
        $programado = [];
        $periodos = json_decode($cuatrenio, true);
        foreach (is_array($periodos) ? $periodos : [] as $periodo) {
            $programado[(string) ($periodo['periodo'] ?? '')] ??= (float) ($periodo['cantidad'] ?? 0);
        }

        return $programado;
    }
}

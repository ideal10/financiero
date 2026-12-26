<?php

declare(strict_types=1);

namespace Modules\Planeacion\Documentos;

use Illuminate\Database\Connection;
use Illuminate\Support\Collection;

/**
 * Los renglones de una solicitud o los que un proyecto tiene en el banco en
 * una vigencia, con los nombres de sus códigos y la cantidad de cada meta que
 * el plan indicativo programa para ese año.
 */
final readonly class RenglonesQuery
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @param  string  $vigencia  la de la solicitud, no la actual
     * @return list<Renglon>
     */
    public function deSolicitud(int $solicitud, string $vigencia): array
    {
        return $this->conNombres($this->db->table('plan_solicitud_proyectos_det')->where('solicitud_id', $solicitud)->orderBy('id')->get(), $vigencia);
    }

    /**
     * @return list<Renglon>  su valor es el asignado en el banco
     */
    public function delBanco(int $proyecto, string $vigencia): array
    {
        return $this->deProyectos([$proyecto], $vigencia);
    }

    /**
     * Los de varios proyectos, en una sola lectura.
     *
     * @param  list<int>  $proyectos
     * @return list<Renglon>  su valor es el asignado en el banco
     */
    public function deProyectos(array $proyectos, string $vigencia): array
    {
        return $this->conNombres(
            $this->db->table('plan_banco_proyectos_det')->whereIn('banco_proyecto_id', $proyectos)->where('vigencia', $vigencia)
                ->orderBy('indicador')->orderBy('meta')->orderBy('fuente')->orderBy('medio_pago')->get(),
            $vigencia,
        );
    }

    /**
     * @param  Collection<int, \stdClass>  $filas
     * @return list<Renglon>
     */
    private function conNombres(Collection $filas, string $vigencia): array
    {
        $indicadores = $this->db->table('ccpetproductos')->whereIn('codigo_indicador', $filas->pluck('indicador')->unique())->get(['codigo_indicador', 'indicador_producto', 'unidad_medida'])->keyBy('codigo_indicador');
        $fuentes = $this->db->table('ccpet_fuentes_cuipo')->whereIn('codigo_fuente', $filas->pluck('fuente')->unique())->pluck('nombre', 'codigo_fuente');
        $metas = [];
        foreach ($this->db->table('plan_indicativo_det_metas as m')
            ->join('plan_indicativo_cab as i', 'i.id', '=', 'm.plan_id')
            ->join('plan_banco_proyectos as b', 'b.pdt_id', '=', 'i.pdt_id')
            ->whereIn('b.id', $filas->pluck('banco_proyecto_id')->unique())->whereIn('m.indicador', $filas->pluck('indicador')->unique())
            ->orderBy('m.id')->get(['b.id as proyecto', 'm.indicador', 'm.codigo', 'm.nombre', 'm.cuatrenio']) as $meta) {
            // Si el plan repite la meta vale la primera, como siempre.
            $metas[Renglon::llaveDeMeta((int) $meta->proyecto, (string) $meta->indicador, (string) $meta->codigo)] ??= $meta;
        }

        return $filas->map(static function (\stdClass $fila) use ($indicadores, $fuentes, $metas, $vigencia): Renglon {
            $indicador = $indicadores->get($fila->indicador);
            $meta = $metas[Renglon::llaveDeMeta((int) $fila->banco_proyecto_id, (string) $fila->indicador, (string) $fila->meta)] ?? null;

            return new Renglon(
                (int) $fila->banco_proyecto_id,
                (string) $fila->indicador,
                (string) $fila->meta,
                (string) $fila->fuente,
                (string) $fila->medio_pago,
                (float) $fila->valor,
                (string) $indicador?->indicador_producto,
                (string) $indicador?->unidad_medida,
                (string) $meta?->nombre,
                (string) $fuentes->get($fila->fuente),
                $meta === null ? null : self::programada((string) $meta->cuatrenio, $vigencia),
            );
        })->values()->all();
    }

    /** Lo que `cuatrenio` (`[{"periodo", "cantidad"}]`) programa para ese año, o null. */
    private static function programada(string $cuatrenio, string $vigencia): ?float
    {
        $periodos = json_decode($cuatrenio, true);
        foreach (is_array($periodos) ? $periodos : [] as $periodo) {
            if ((string) ($periodo['periodo'] ?? '') === $vigencia) {
                return (float) ($periodo['cantidad'] ?? 0);
            }
        }

        return null;
    }
}

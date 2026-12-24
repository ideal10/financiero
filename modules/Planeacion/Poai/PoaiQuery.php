<?php

declare(strict_types=1);

namespace Modules\Planeacion\Poai;

use Illuminate\Database\Connection;
use Illuminate\Support\Collection;

/**
 * Lee el POAI del detalle del banco de proyectos. Reemplaza
 * Modelos/Planeacion/Reportes/PoaiModel.php, que recorría las metas del plan
 * indicativo y les ponía todos los proyectos del programa.
 *
 * Diferencias deliberadas (docs/es/planeacion/poai.md): el recurso se busca
 * por su meta y no solo por el indicador, que varias metas comparten; no salen
 * los proyectos que no invierten en la meta ni los recursos en cero; y vale la
 * inscripción de esa vigencia o de una anterior, porque es una sola para todo
 * el cuatrienio.
 */
final readonly class PoaiQuery
{
    /** Cuántos códigos se escriben en un aviso. */
    private const int CODIGOS_POR_AVISO = 12;

    public function __construct(private Connection $db)
    {
    }

    /**
     * Los planes activos con sus vigencias.
     *
     * @return list<array{id: int, nombre: string, vigencias: list<int>}>
     */
    public function planes(): array
    {
        return array_values($this->db->table('plan_pdt')->where('estado', 'S')->orderBy('id')->get(['id', 'nombre_pdt', 'fecha_inicio', 'fecha_final'])
            ->map(static fn (object $plan): array => [
                'id' => (int) $plan->id,
                'nombre' => (string) $plan->nombre_pdt,
                'vigencias' => range((int) substr((string) $plan->fecha_inicio, 0, 4), (int) substr((string) $plan->fecha_final, 0, 4)),
            ])->all());
    }

    /**
     * @throws InvalidPoai si el plan no existe o está inactivo
     */
    public function poai(FiltrosPoai $filtros): Poai
    {
        $plan = $this->db->table('plan_pdt')->where('id', $filtros->plan)->where('estado', 'S')->value('nombre_pdt');
        if ($plan === null) {
            throw new InvalidPoai('El plan de desarrollo no existe o está inactivo.');
        }

        $recursos = $this->recursos($filtros);
        $metas = $this->metas($filtros->plan);
        $inscritos = $this->inscritos($filtros);
        $conInscripcion = $recursos->filter(static fn (object $recurso): bool => $inscritos->has($recurso->id));
        $renglones = $this->renglones($conInscripcion->filter(static fn (object $recurso): bool => (float) $recurso->valor !== 0.0), $metas, $filtros->vigencia);

        return new Poai(
            $filtros,
            (string) $plan,
            array_values(array_filter($renglones, $filtros->incluye(...))),
            $this->avisos($filtros->vigencia, $recursos, $conInscripcion, $inscritos, $metas),
            $this->opciones($renglones),
        );
    }

    /**
     * Lo que cada proyecto activo invierte en la vigencia, por meta y fuente.
     *
     * @return Collection<int, object>
     */
    private function recursos(FiltrosPoai $filtros): Collection
    {
        return $this->db->table('plan_banco_proyectos_det as d')
            ->join('plan_banco_proyectos as b', 'b.id', '=', 'd.banco_proyecto_id')
            ->where('b.pdt_id', $filtros->plan)->where('b.estado', 'S')->where('d.vigencia', (string) $filtros->vigencia)
            ->groupBy('b.id', 'b.bpin', 'b.objeto', 'b.responsable', 'b.sector', 'b.programa', 'b.subprograma', 'd.indicador', 'd.meta', 'd.fuente', 'd.medio_pago')
            ->selectRaw('b.id, b.bpin, b.objeto, b.responsable, b.sector, b.programa, b.subprograma, d.indicador, d.meta, d.fuente, d.medio_pago, SUM(d.valor) AS valor')
            ->get();
    }

    /**
     * Las metas del plan indicativo, por indicador y código.
     *
     * @return Collection<string, object>
     */
    private function metas(int $plan): Collection
    {
        return $this->db->table('plan_indicativo_det_metas as m')
            ->join('plan_indicativo_cab as c', 'c.id', '=', 'm.plan_id')
            ->where('c.pdt_id', $plan)->orderBy('m.id')
            ->get(['m.plan_id', 'm.codigo', 'm.nombre', 'm.indicador', 'm.cantidad', 'm.linea_base', 'm.cuatrenio'])
            ->keyBy(static fn (object $meta): string => $meta->indicador.'|'.$meta->codigo);
    }

    /**
     * La inscripción activa de cada proyecto, hecha en la vigencia o antes.
     *
     * @return Collection<int, object>
     */
    private function inscritos(FiltrosPoai $filtros): Collection
    {
        return $this->db->table('plan_inscripcion_proyectos as i')
            ->join('plan_banco_proyectos as b', 'b.id', '=', 'i.banco_proyecto_id')
            ->where('b.pdt_id', $filtros->plan)->where('i.estado', 'S')->where('i.vigencia', '<=', $filtros->vigencia)
            ->orderBy('i.vigencia')->orderBy('i.id')
            ->get(['i.banco_proyecto_id'])->keyBy('banco_proyecto_id');
    }

    /**
     * @param  Collection<int, object>  $recursos
     * @param  Collection<string, object>  $metas
     * @return list<RenglonPoai>
     */
    private function renglones(Collection $recursos, Collection $metas, int $vigencia): array
    {
        $productos = $this->db->table('ccpetproductos')->whereIn('codigo_indicador', $recursos->pluck('indicador')->unique()->values()->all())
            ->orderBy('version')->get(['codigo_indicador', 'producto', 'indicador_producto', 'unidad_medida'])->keyBy('codigo_indicador');
        $sectores = $this->db->table('ccpetsectores')->orderBy('version')->pluck('nombre', 'codigo');
        $programas = $this->db->table('ccpetprogramas')->orderBy('version')->get(['codigo', 'nombre', 'codigo_subprograma', 'nombre_subprograma']);
        $nombresPrograma = $programas->pluck('nombre', 'codigo');
        $subprogramas = $programas->mapWithKeys(static fn (object $programa): array => [$programa->codigo.'|'.$programa->codigo_subprograma => $programa->nombre_subprograma]);
        $fuentes = $this->db->table('ccpet_fuentes_cuipo')->orderBy('version')->pluck('nombre', 'codigo_fuente');
        $dependencias = $this->db->table('planacareas')->pluck('nombrearea', 'codarea');
        $actividades = $this->db->table('plan_banco_proyectos_det_actividades')->whereIn('banco_proyecto_id', $recursos->pluck('id')->unique()->values()->all())
            ->orderBy('id')->get(['banco_proyecto_id', 'indicador', 'descripcion'])
            ->groupBy(static fn (object $actividad): string => $actividad->banco_proyecto_id.'|'.$actividad->indicador);
        $lineas = $this->db->table('plan_indicativo_det_lineas as l')->join('plan_eje_estrategico as e', 'e.id', '=', 'l.linea_id')
            ->whereIn('l.plan_id', $metas->pluck('plan_id')->unique()->values()->all())->orderBy('e.id')
            ->get(['l.plan_id', 'e.id', 'e.nombre'])->groupBy('plan_id');

        $renglones = $recursos->map(static function (object $recurso) use ($metas, $vigencia, $productos, $sectores, $nombresPrograma, $subprogramas, $fuentes, $dependencias, $actividades, $lineas): RenglonPoai {
            $meta = $metas->get($recurso->indicador.'|'.$recurso->meta);
            $producto = $productos->get($recurso->indicador);
            // El banco lo guarda con el programa adelante (19050300) y el catálogo no (0300).
            $subprograma = substr((string) $recurso->subprograma, strlen((string) $recurso->programa));

            return new RenglonPoai(
                (int) $recurso->id,
                (string) $recurso->bpin,
                trim((string) $recurso->objeto),
                (int) $recurso->responsable,
                (string) ($dependencias[$recurso->responsable] ?? 'Sin dependencia responsable'),
                $meta === null ? [] : ($lineas->get($meta->plan_id)?->pluck('nombre', 'id')->all() ?? []),
                (string) $recurso->sector,
                (string) ($sectores[$recurso->sector] ?? ''),
                (string) $recurso->programa,
                (string) ($nombresPrograma[$recurso->programa] ?? ''),
                $subprograma,
                (string) ($subprogramas[$recurso->programa.'|'.$subprograma] ?? ''),
                substr((string) $recurso->indicador, 0, 7),
                (string) ($producto->producto ?? ''),
                (string) $recurso->indicador,
                (string) ($producto->indicador_producto ?? ''),
                (string) ($producto->unidad_medida ?? ''),
                (string) $recurso->meta,
                (string) ($meta->nombre ?? 'Meta fuera del plan indicativo'),
                (float) ($meta->linea_base ?? 0),
                (float) ($meta->cantidad ?? 0),
                $meta === null ? null : self::programado($meta, $vigencia),
                array_values($actividades->get($recurso->id.'|'.$recurso->indicador)?->pluck('descripcion')->map(static fn (string $texto): string => trim($texto))->all() ?? []),
                (string) $recurso->fuente,
                (string) ($fuentes[$recurso->fuente] ?? ''),
                (string) $recurso->medio_pago,
                round((float) $recurso->valor, 2),
            );
        })->values()->all();

        usort($renglones, static fn (RenglonPoai $a, RenglonPoai $b): int => [$a->nombreDependencia, $a->sector, $a->programa, $a->bpin, $a->proyecto] <=> [$b->nombreDependencia, $b->sector, $b->programa, $b->bpin, $b->proyecto]
            ?: strnatcmp($a->meta, $b->meta) ?: strcmp($a->indicador, $b->indicador) ?: strnatcmp($a->fuente, $b->fuente) ?: strcmp($a->medioPago, $b->medioPago));

        return $renglones;
    }

    /** La cantidad de la meta en la vigencia, del JSON del plan indicativo. */
    private static function programado(object $meta, int $vigencia): float
    {
        foreach (json_decode((string) $meta->cuatrenio, true) ?: [] as $periodo) {
            if ((int) ($periodo['periodo'] ?? 0) === $vigencia) {
                return (float) ($periodo['cantidad'] ?? 0);
            }
        }

        return 0.0;
    }

    /**
     * @param  Collection<int, object>  $recursos
     * @param  Collection<int, object>  $conInscripcion
     * @param  Collection<int, object>  $inscritos
     * @param  Collection<string, object>  $metas
     * @return list<string>
     */
    private function avisos(int $vigencia, Collection $recursos, Collection $conInscripcion, Collection $inscritos, Collection $metas): array
    {
        $avisos = [];

        $sinInscripcion = $recursos->filter(static fn (object $recurso): bool => ! $inscritos->has($recurso->id) && (float) $recurso->valor !== 0.0);
        if ($sinInscripcion->isNotEmpty()) {
            $avisos[] = 'Proyectos con recursos pero sin inscripción activa, que no entran: '.self::codigos($sinInscripcion->pluck('bpin')).' ($'.number_format((float) $sinInscripcion->sum('valor'), 2).').';
        }

        $conValor = $conInscripcion->filter(static fn (object $recurso): bool => (float) $recurso->valor !== 0.0);
        $noProgramadas = $conValor->filter(static function (object $recurso) use ($metas, $vigencia): bool {
            $meta = $metas->get($recurso->indicador.'|'.$recurso->meta);

            return $meta === null || self::programado($meta, $vigencia) <= 0;
        });
        if ($noProgramadas->isNotEmpty()) {
            $avisos[] = "Metas con recursos sin cantidad programada para {$vigencia}: ".self::codigos($noProgramadas->pluck('meta')).'.';
        }

        return $avisos;
    }

    /**
     * Cuántos son y los primeros, en orden.
     *
     * @param  Collection<array-key, mixed>  $codigos
     */
    private static function codigos(Collection $codigos): string
    {
        $unicos = $codigos->map(static fn (mixed $codigo): string => (string) $codigo)->unique()->sort(strnatcmp(...))->values();
        $resto = $unicos->count() - self::CODIGOS_POR_AVISO;

        return $unicos->count().' — '.$unicos->take(self::CODIGOS_POR_AVISO)->implode(', ').($resto > 0 ? " y {$resto} más" : '');
    }

    /**
     * @param  list<RenglonPoai>  $renglones
     * @return array{lineas: array<array-key, string>, sectores: array<array-key, string>, dependencias: array<array-key, string>, fuentes: array<array-key, string>}
     */
    private function opciones(array $renglones): array
    {
        $opciones = ['lineas' => [], 'sectores' => [], 'dependencias' => [], 'fuentes' => []];
        foreach ($renglones as $renglon) {
            $opciones['lineas'] += $renglon->lineas;
            $opciones['sectores'][$renglon->sector] = $renglon->sector.' - '.$renglon->nombreSector;
            $opciones['dependencias'][$renglon->dependencia] = $renglon->nombreDependencia;
            $opciones['fuentes'][$renglon->fuente] = $renglon->fuente.' - '.$renglon->nombreFuente;
        }
        ksort($opciones['lineas']);
        ksort($opciones['sectores']);
        asort($opciones['dependencias']);
        uksort($opciones['fuentes'], strnatcmp(...));

        return $opciones;
    }
}

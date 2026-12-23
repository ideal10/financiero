<?php

declare(strict_types=1);

namespace Modules\Planeacion\Documentos;

use Illuminate\Database\Connection;

/**
 * El detalle de una solicitud como lo leen Componente::fromRow() (los PDF) y
 * las pantallas: proyecto > indicador > meta > fuentes.
 */
final readonly class RecursosDocumento
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @param  array<string, float|null>  $cantidades  lo certificado de cada meta, por Renglon::llaveMeta()
     * @return array{detalle: list<array<string, mixed>>, renglones: list<Renglon>, actividades: list<array{proyecto: int, indicador: string, descripcion: string}>}
     */
    public function deSolicitud(int $solicitud, string $vigencia, array $cantidades = []): array
    {
        $renglones = (new RenglonesQuery($this->db))->deSolicitud($solicitud, $vigencia);
        $actividades = $this->db->table('plan_solicitud_proyectos_det_actividades')->where('solicitud_id', $solicitud)->orderBy('id')->get()
            ->map(static fn (\stdClass $fila): array => ['proyecto' => (int) $fila->banco_proyecto_id, 'indicador' => (string) $fila->indicador, 'descripcion' => (string) $fila->descripcion])
            ->values()->all();

        $proyectos = $this->proyectos(array_values(array_unique(array_map(static fn (Renglon $renglon): int => $renglon->proyecto, $renglones))));
        $arbol = [];
        foreach ($renglones as $renglon) {
            $proyecto = &$arbol[$renglon->proyecto];
            $proyecto ??= $proyectos[$renglon->proyecto] + ['total_proyecto' => 0.0, 'indicadores_seleccionados' => []];
            $proyecto['total_proyecto'] = round($proyecto['total_proyecto'] + $renglon->valor, 2);

            $indicador = &$proyecto['indicadores_seleccionados'][$renglon->indicador];
            $indicador ??= [
                'codigo' => $renglon->indicador,
                'nombre' => $renglon->nombreIndicador,
                'unidad' => $renglon->unidad,
                'actividades' => array_values(array_filter($actividades, static fn (array $actividad): bool => $actividad['proyecto'] === $renglon->proyecto && $actividad['indicador'] === $renglon->indicador)),
                'metas_seleccionadas' => [],
            ];

            $meta = &$indicador['metas_seleccionadas'][$renglon->meta];
            $meta ??= [
                'codigo' => $renglon->meta,
                'nombre' => $renglon->nombreMeta,
                'cantidad_programada' => $renglon->programada,
                'cantidad' => $cantidades[$renglon->llaveMeta()] ?? null,
                'llave' => $renglon->llaveMeta(),
                'total_fuentes' => 0.0,
                'fuentes_seleccionadas' => [],
            ];
            $meta['total_fuentes'] = round($meta['total_fuentes'] + $renglon->valor, 2);
            $meta['fuentes_seleccionadas'][] = [
                'codigo' => $renglon->fuente,
                'nombre' => $renglon->nombreFuente,
                'medio_pago' => $renglon->medioPago,
                'valor' => $renglon->valor,
                'llave' => $renglon->llave(),
            ];
            unset($proyecto, $indicador, $meta);
        }

        return ['detalle' => self::sinLlaves($arbol), 'renglones' => $renglones, 'actividades' => $actividades];
    }

    /**
     * Los datos de esos proyectos; uno que ya no está en el banco sale vacío.
     *
     * @param  list<int>  $ids
     * @return array<int, array<string, mixed>>  por id
     */
    public function proyectos(array $ids): array
    {
        $filas = $this->db->table('plan_banco_proyectos')->whereIn('id', $ids)->get()->keyBy('id');
        $sectores = $this->db->table('ccpetsectores')->whereIn('codigo', $filas->pluck('sector'))->pluck('nombre', 'codigo');
        $programas = $this->db->table('ccpetprogramas')->whereIn('codigo', $filas->pluck('programa'))->pluck('nombre', 'codigo');

        $proyectos = [];
        foreach ($ids as $id) {
            $fila = $filas->get($id);
            $proyectos[$id] = [
                'id' => $id,
                'bpin' => (string) $fila?->bpin,
                'objeto' => (string) $fila?->objeto,
                'sector' => ['codigo' => (string) $fila?->sector, 'nombre' => (string) $sectores->get((string) $fila?->sector)],
                'programa' => ['codigo' => (string) $fila?->programa, 'nombre' => (string) $programas->get((string) $fila?->programa)],
            ];
        }

        return $proyectos;
    }

    /**
     * @param  array<int, array<string, mixed>>  $arbol
     * @return list<array<string, mixed>>
     */
    private static function sinLlaves(array $arbol): array
    {
        return array_values(array_map(static fn (array $proyecto): array => [
            ...$proyecto,
            'indicadores_seleccionados' => array_values(array_map(
                static fn (array $indicador): array => [...$indicador, 'metas_seleccionadas' => array_values($indicador['metas_seleccionadas'])],
                $proyecto['indicadores_seleccionados'],
            )),
        ], $arbol));
    }
}

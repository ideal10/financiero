<?php

declare(strict_types=1);

namespace Modules\Planeacion\RadiografiaProyecto;

use Illuminate\Database\Connection;
use Modules\Planeacion\Documentos\Renglon;
use Modules\Planeacion\Documentos\RenglonesQuery;

/**
 * Lo que Planeación registró de un proyecto: su plan, sus fechas, sus
 * inscripciones, sus actividades y la cantidad programada de cada meta.
 */
final readonly class FichaQuery
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @return array{plan: string, sector: string, estado_proyecto: string, dependencia: string, fecha_registro: string, fecha_actualizacion: string, inscripciones: list<array{numero: int, fecha: string, vigencia: string, valor: float, vigente: bool}>, actividades: list<array{indicador: string, descripcion: string}>, metas: list<array{codigo: string, nombre: string, indicador: string, nombre_indicador: string, unidad: string, programada: float|null, valor: float}>}|null
     */
    public function deProyecto(int $id, string $vigencia): ?array
    {
        $banco = $this->db->table('plan_banco_proyectos')->where('id', $id)->first();
        if ($banco === null) {
            return null;
        }
        $metas = [];
        foreach ((new RenglonesQuery($this->db))->delBanco($id, $vigencia) as $renglon) {
            $meta = $metas[$renglon->llaveMeta()] ?? self::meta($renglon);
            $meta['valor'] = round($meta['valor'] + $renglon->valor, 2);
            $metas[$renglon->llaveMeta()] = $meta;
        }

        return [
            'plan' => (string) $this->db->table('plan_pdt')->where('id', $banco->pdt_id)->value('nombre_pdt'),
            'sector' => trim($banco->sector.' - '.$this->db->table('ccpetsectores')->where('codigo', $banco->sector)->value('nombre'), ' -'),
            'estado_proyecto' => (string) $banco->estado_proyecto,
            'dependencia' => trim($banco->dependencia.' - '.$this->db->table('pptouniejecu')->where('id_cc', $banco->dependencia)->value('nombre'), ' -'),
            'fecha_registro' => (string) $banco->fecha_registro,
            'fecha_actualizacion' => (string) $banco->fecha_actualizacion,
            'inscripciones' => $this->db->table('plan_inscripcion_proyectos')->where('banco_proyecto_id', $id)->orderByDesc('id')->get()
                ->map(static fn (\stdClass $fila): array => ['numero' => (int) $fila->id, 'fecha' => (string) $fila->fecha, 'vigencia' => (string) $fila->vigencia, 'valor' => (float) $fila->valor, 'vigente' => $fila->estado === 'S'])->all(),
            'actividades' => $this->db->table('plan_banco_proyectos_det_actividades')->where('banco_proyecto_id', $id)->orderBy('id')->get()
                ->map(static fn (\stdClass $fila): array => ['indicador' => (string) $fila->indicador, 'descripcion' => (string) $fila->descripcion])->all(),
            'metas' => array_values($metas),
        ];
    }

    /**
     * @return array{codigo: string, nombre: string, indicador: string, nombre_indicador: string, unidad: string, programada: float|null, valor: float}
     */
    private static function meta(Renglon $renglon): array
    {
        return [
            'codigo' => trim($renglon->meta),
            'nombre' => $renglon->nombreMeta,
            'indicador' => $renglon->indicador,
            'nombre_indicador' => $renglon->nombreIndicador,
            'unidad' => $renglon->unidad,
            'programada' => $renglon->programada,
            'valor' => 0.0,
        ];
    }
}

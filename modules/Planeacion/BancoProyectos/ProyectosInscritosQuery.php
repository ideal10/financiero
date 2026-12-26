<?php

declare(strict_types=1);

namespace Modules\Planeacion\BancoProyectos;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Planeacion\Documentos\Renglon;
use Modules\Planeacion\Documentos\RenglonesQuery;
use Modules\Planeacion\SolicitudProyecto\Disponible;
use Modules\Planeacion\SolicitudProyecto\DisponibleQuery;

/**
 * Los proyectos que se pueden pedir en una solicitud: activos, inscritos y con
 * recursos en el banco en esa vigencia.
 */
final readonly class ProyectosInscritosQuery
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * Todos los de la vigencia, con lo que la ventana necesita para buscar y
     * filtrar sin volver al servidor: son decenas. Primero los que tienen algo
     * disponible y, entre ellos, los más nuevos.
     *
     * `disponible` suma el de cada recurso (DisponibleQuery), sin restar
     * los que ya se pasaron: es lo que se puede pedir.
     *
     * @return list<array{id: int, bpin: string, objeto: string, codigo_programa: string, programa: string, disponible: float, recursos: int, fuentes: list<array{code: string, name: string}>, indicadores: list<array{code: string, name: string}>, metas: list<array{code: string, name: string}>}>
     */
    public function deVigencia(string $vigencia): array
    {
        $proyectos = $this->db->table('plan_banco_proyectos as b')->where('b.estado', 'S')->where('b.inscrito', 1)
            ->whereExists(static fn (Builder $recurso): Builder => $recurso->selectRaw('1')->from('plan_banco_proyectos_det as d')->whereColumn('d.banco_proyecto_id', 'b.id')->where('d.vigencia', $vigencia))
            ->orderByDesc('b.id')->get(['b.id', 'b.bpin', 'b.objeto', 'b.programa']);
        $programas = $this->db->table('ccpetprogramas')->whereIn('codigo', $proyectos->pluck('programa')->unique())->pluck('nombre', 'codigo');

        $renglones = (new RenglonesQuery($this->db))->deProyectos($proyectos->map(static fn (\stdClass $proyecto): int => (int) $proyecto->id)->all(), $vigencia);
        $disponibles = (new DisponibleQuery($this->db))->deRenglones($renglones, $vigencia);
        $porProyecto = [];
        foreach ($renglones as $renglon) {
            $porProyecto[$renglon->proyecto][] = $renglon;
        }

        $filas = $proyectos->map(static function (\stdClass $proyecto) use ($programas, $porProyecto, $disponibles): array {
            $propios = $porProyecto[(int) $proyecto->id] ?? [];

            return [
                'id' => (int) $proyecto->id,
                'bpin' => (string) $proyecto->bpin,
                'objeto' => (string) $proyecto->objeto,
                'codigo_programa' => (string) $proyecto->programa,
                'programa' => trim($proyecto->programa.' - '.$programas->get($proyecto->programa), ' -'),
                'disponible' => Disponible::sumar(array_map(static fn (Renglon $renglon): Disponible => $disponibles[$renglon->llave()], $propios)),
                'recursos' => count($propios),
                'fuentes' => self::distintos($propios, static fn (Renglon $renglon): array => [$renglon->fuente, $renglon->nombreFuente]),
                'indicadores' => self::distintos($propios, static fn (Renglon $renglon): array => [$renglon->indicador, $renglon->nombreIndicador]),
                'metas' => self::distintos($propios, static fn (Renglon $renglon): array => [$renglon->meta, $renglon->nombreMeta]),
            ];
        })->all();
        usort($filas, static fn (array $uno, array $otro): int => ($otro['disponible'] > 0) <=> ($uno['disponible'] > 0));

        return $filas;
    }

    /**
     * @param  list<Renglon>  $renglones
     * @param  callable(Renglon): array{string, string}  $de  código y nombre
     * @return list<array{code: string, name: string}>
     */
    private static function distintos(array $renglones, callable $de): array
    {
        $distintos = [];
        foreach ($renglones as $renglon) {
            [$codigo, $nombre] = $de($renglon);
            $distintos['c'.$codigo] = ['code' => $codigo, 'name' => $nombre];
        }

        return array_values($distintos);
    }
}

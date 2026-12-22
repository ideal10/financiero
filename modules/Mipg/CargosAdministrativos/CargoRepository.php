<?php

declare(strict_types=1);

namespace Modules\Mipg\CargosAdministrativos;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * The administrative positions (`planaccargos`) and what their form offers:
 * bosses, dependencies, salary levels and the requirements of
 * Caracterización de cargos.
 */
final class CargoRepository
{
    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * @return list<array{code: string, name: string, boss: string, dependency: string, level: string, active: bool}>
     */
    public function all(): array
    {
        return $this->db->table('planaccargos as c')
            ->leftJoin('planaccargos as j', 'j.codcargo', '=', 'c.codpadre')
            ->leftJoin('planacareas as d', 'd.codarea', '=', 'c.dependencia')
            ->leftJoin('humnivelsalarial as n', 'n.id_nivel', '=', 'c.clasificacion')
            ->select('c.codcargo', 'c.codpadre', 'c.nombrecargo', 'c.estado', 'j.nombrecargo as jefe', 'd.nombrearea', 'n.nombre as nivel')
            ->orderBy('c.codcargo')
            ->get()
            ->map(fn (object $row): array => [
                'code' => (string) $row->codcargo,
                'name' => (string) $row->nombrecargo,
                'boss' => (int) $row->codpadre === 0 ? 'NINGUNO' : (string) $row->jefe,
                'dependency' => (string) $row->nombrearea,
                'level' => (string) $row->nivel,
                'active' => (string) $row->estado === 'S',
            ])
            ->all();
    }

    /**
     * @return array{code: string, name: string, boss: int, dependency: int, level: int, type: string, grade: int, active: bool, requirements: list<int>}|null
     */
    public function find(string $code): ?array
    {
        $row = $this->db->table('planaccargos')->where('codcargo', $code)->first();
        if ($row === null) {
            return null;
        }

        return [
            'code' => (string) $row->codcargo,
            'name' => (string) $row->nombrecargo,
            'boss' => (int) $row->codpadre,
            'dependency' => (int) $row->dependencia,
            'level' => (int) $row->clasificacion,
            'type' => (string) $row->tipo,
            'grade' => (int) $row->grado,
            'active' => (string) $row->estado === 'S',
            'requirements' => $this->activeRequirements()
                ->join('planaccargos_requisitos as p', 'p.requisito_id', '=', 'r.id')
                ->where('p.cargo_id', $code)
                ->distinct()
                ->pluck('r.id')
                ->map(fn (mixed $id): int => (int) $id)
                ->all(),
        ];
    }

    /**
     * Every position, active or not, as the legacy lists offered them.
     *
     * @return list<array{code: int, name: string}>
     */
    public function positions(): array
    {
        return $this->options('planaccargos', 'codcargo', 'nombrecargo');
    }

    /**
     * @return list<array{code: int, name: string}>
     */
    public function dependencies(): array
    {
        return $this->options('planacareas', 'codarea', 'nombrearea');
    }

    /**
     * @return list<array{code: int, name: string}>
     */
    public function levels(): array
    {
        return $this->options('humnivelsalarial', 'id_nivel', 'nombre');
    }

    /**
     * The active requirements by section and type; what has none is left out.
     *
     * @return list<array{name: string, types: list<array{name: string, requirements: list<array{id: int, name: string}>}>}>
     */
    public function requirements(): array
    {
        $sections = [];
        $rows = $this->activeRequirements()
            ->select('r.id', 'r.nombre', 'f.id as seccion', 'f.nombre as seccion_nombre', 't.id as tipo', 't.nombre as tipo_nombre')
            ->orderBy('f.orden')->orderBy('f.id')->orderBy('t.orden')->orderBy('t.id')->orderBy('r.id')
            ->get();
        foreach ($rows as $row) {
            $sections[$row->seccion]['name'] = (string) $row->seccion_nombre;
            $sections[$row->seccion]['types'][$row->tipo]['name'] = (string) $row->tipo_nombre;
            $sections[$row->seccion]['types'][$row->tipo]['requirements'][] = ['id' => (int) $row->id, 'name' => (string) $row->nombre];
        }

        return array_values(array_map(fn (array $section): array => [...$section, 'types' => array_values($section['types'])], $sections));
    }

    private function activeRequirements(): Builder
    {
        return $this->db->table('hum_caracterizacion_requisito as r')
            ->join('hum_caracterizacion_tipo as t', 't.id', '=', 'r.tipo_id')
            ->join('hum_caracterizacion_funciones as f', 'f.id', '=', 't.funcion_id')
            ->where('r.estado', 'S')->where('t.estado', 'S')->where('f.estado', 'S');
    }

    /**
     * @return list<array{code: int, name: string}>
     */
    private function options(string $table, string $code, string $name): array
    {
        return $this->db->table($table)->select("{$code} as codigo", "{$name} as nombre")->orderBy($code)->get()
            ->map(fn (object $row): array => ['code' => (int) $row->codigo, 'name' => (string) $row->nombre])
            ->all();
    }
}

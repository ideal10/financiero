<?php

declare(strict_types=1);

namespace Modules\Mipg\AsignacionCargos;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Which position each employee holds (`planestructura_terceros`).
 */
final class AsignacionRepository
{
    /** Names first, then the legal name, as mipg-asignarCargosBuscar.php showed them. */
    private const string PERSON_NAME = "CONCAT_WS(' ', NULLIF(t.nombre1, ''), NULLIF(t.nombre2, ''), NULLIF(t.apellido1, ''), NULLIF(t.apellido2, ''), NULLIF(t.razonsocial, ''))";

    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * A row whose position or third party is gone is listed too, without
     * that name.
     *
     * @return list<array{code: string, position: string, position_name: string, dependency: string, document: string, employee: string, active: bool}>
     */
    public function all(): array
    {
        return $this->query()->orderBy('p.codestter')->get()->map(fn (object $row): array => self::assignment($row))->all();
    }

    /**
     * @return array{code: string, position: string, position_name: string, dependency: string, document: string, employee: string, active: bool}|null
     */
    public function find(string $code): ?array
    {
        $row = $this->query()->where('p.codestter', $code)->first();

        return $row === null ? null : self::assignment($row);
    }

    /**
     * The active third parties marked as employees.
     *
     * @return list<array{document: string, name: string}>
     */
    public function employees(): array
    {
        return $this->db->table('terceros as t')->select('t.cedulanit')->selectRaw(self::PERSON_NAME.' AS nombre')
            ->where('t.estado', 'S')->where('t.empleado', '1')
            ->orderBy('nombre')
            ->get()
            ->map(fn (object $row): array => ['document' => (string) $row->cedulanit, 'name' => (string) $row->nombre])
            ->all();
    }

    private function query(): Builder
    {
        return $this->db->table('planestructura_terceros as p')
            ->leftJoin('planaccargos as c', 'c.codcargo', '=', 'p.codcargo')
            ->leftJoin('planacareas as d', 'd.codarea', '=', 'c.dependencia')
            ->leftJoin('terceros as t', 't.cedulanit', '=', 'p.cedulanit')
            ->select('p.codestter', 'p.codcargo', 'p.cedulanit', 'p.estado', 'c.nombrecargo', 'd.nombrearea')
            ->selectRaw(self::PERSON_NAME.' AS funcionario');
    }

    /**
     * @return array{code: string, position: string, position_name: string, dependency: string, document: string, employee: string, active: bool}
     */
    private static function assignment(object $row): array
    {
        return [
            'code' => (string) $row->codestter,
            'position' => (string) $row->codcargo,
            'position_name' => (string) $row->nombrecargo,
            'dependency' => (string) $row->nombrearea,
            'document' => (string) $row->cedulanit,
            'employee' => (string) $row->funcionario,
            'active' => (string) $row->estado === 'S',
        ];
    }
}

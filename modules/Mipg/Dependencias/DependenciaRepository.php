<?php

declare(strict_types=1);

namespace Modules\Mipg\Dependencias;

use Illuminate\Database\Connection;

/**
 * The dependencies of the entity (`planacareas`) and the one each belongs to.
 */
final class DependenciaRepository
{
    private const string NO_PARENT = '0 - NINGUNO';

    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * Kept from mipg-dependencias_buscar.php: a parent that is gone is shown
     * as none.
     *
     * @return list<array{code: string, name: string, parent: string, active: bool}>
     */
    public function all(): array
    {
        return $this->db->table('planacareas as d')
            ->leftJoin('planacareas as p', 'p.codarea', '=', 'd.codpadrearea')
            ->select('d.codarea', 'd.nombrearea', 'd.codpadrearea', 'd.estado', 'p.nombrearea as padre')
            ->orderBy('d.codarea')
            ->get()
            ->map(fn (object $row): array => [
                'code' => (string) $row->codarea,
                'name' => (string) $row->nombrearea,
                'parent' => (string) $row->padre === '' ? self::NO_PARENT : "{$row->codpadrearea} - {$row->padre}",
                'active' => (string) $row->estado === 'S',
            ])
            ->all();
    }

    /**
     * @return array{code: string, name: string, parent: int, parent_name: string, active: bool}|null
     */
    public function find(string $code): ?array
    {
        $row = $this->db->table('planacareas')->where('codarea', $code)->first();
        if ($row === null) {
            return null;
        }
        $parent = $this->db->table('planacareas')->where('codarea', $row->codpadrearea)->first();

        return [
            'code' => (string) $row->codarea,
            'name' => (string) $row->nombrearea,
            'parent' => $parent === null ? 0 : (int) $parent->codarea,
            'parent_name' => $parent === null ? self::NO_PARENT : "{$parent->codarea} - {$parent->nombrearea}",
            'active' => (string) $row->estado === 'S',
        ];
    }

    /**
     * The active dependencies, which another one may belong to.
     *
     * @return list<array{code: int, name: string}>
     */
    public function active(): array
    {
        return $this->db->table('planacareas')->select('codarea', 'nombrearea')->where('estado', 'S')->orderBy('codarea')->get()
            ->map(fn (object $row): array => ['code' => (int) $row->codarea, 'name' => (string) $row->nombrearea])
            ->all();
    }
}

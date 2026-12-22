<?php

declare(strict_types=1);

namespace Modules\Mipg\Areas;

use Illuminate\Database\Connection;

/**
 * The areas (`admareas`). Their code is a text of two characters: "1" and
 * "01" are two areas, which some databases have.
 */
final class AreaRepository
{
    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * @return list<array{code: string, name: string, active: bool}>
     */
    public function all(): array
    {
        return $this->db->table('admareas')->select('id_cc', 'nombre', 'estado')->orderBy('id_cc')->get()
            ->map(fn (object $row): array => self::area($row))
            ->all();
    }

    /**
     * @return array{code: string, name: string, active: bool}|null
     */
    public function find(string $code): ?array
    {
        $row = $this->db->table('admareas')->where('id_cc', $code)->first();

        return $row === null ? null : self::area($row);
    }

    /**
     * @return array{code: string, name: string, active: bool}
     */
    private static function area(object $row): array
    {
        return ['code' => (string) $row->id_cc, 'name' => (string) $row->nombre, 'active' => (string) $row->estado === 'S'];
    }
}

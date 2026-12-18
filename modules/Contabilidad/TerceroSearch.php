<?php

declare(strict_types=1);

namespace Modules\Contabilidad;

use Illuminate\Database\Connection;

/**
 * Finds active third parties (`terceros`) by a part of their document or
 * name, in the order of the legacy picker (terceros-ventana1.php): by
 * surnames, then names.
 */
final class TerceroSearch
{
    /** The most third parties one search returns. */
    public const int LIMIT = 100;

    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * @return list<array{document: string, name: string}>
     */
    public function search(string $term): array
    {
        return $this->db->table('terceros')
            ->select('cedulanit', 'nombre1', 'nombre2', 'apellido1', 'apellido2', 'razonsocial')
            ->where('estado', 'S')
            ->whereRaw("CONCAT_WS(' ', nombre1, nombre2, apellido1, apellido2, razonsocial, cedulanit) LIKE ?", ['%'.trim($term).'%'])
            ->orderBy('apellido1')
            ->orderBy('apellido2')
            ->orderBy('nombre1')
            ->orderBy('nombre2')
            ->limit(self::LIMIT)
            ->get()
            ->map(fn (object $row): array => [
                'document' => (string) $row->cedulanit,
                'name' => implode(' ', array_filter([$row->nombre1, $row->nombre2, $row->apellido1, $row->apellido2, $row->razonsocial])),
            ])
            ->all();
    }
}

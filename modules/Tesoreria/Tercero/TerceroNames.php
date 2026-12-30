<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Tercero;

use Illuminate\Database\Connection;

/**
 * Los nombres de varios terceros por su documento, para las listas que los
 * muestran. Se leen aparte y no con un JOIN: la collation de `terceros` cambia
 * de una entidad a otra, y con algunas la base rechaza compararla con la de
 * otra tabla o con un CAST ("Illegal mix of collations").
 */
final readonly class TerceroNames
{
    /**
     * Sin los que no están en `terceros`. Si un documento está repetido, el primero.
     *
     * @param  iterable<int|string|null>  $documents
     * @param  string  $text  solo los que lo tienen en el nombre; vacío, todos
     * @return array<int|string, string> por documento, sin espacios a los lados
     */
    public static function of(Connection $db, iterable $documents, string $text = ''): array
    {
        $unique = [];
        foreach ($documents as $document) {
            $unique[trim((string) $document)] = true;
        }
        $query = $db->table('terceros')->whereIn('cedulanit', array_map(strval(...), array_keys($unique)));
        if ($text !== '') {
            $query->whereRaw(self::searchable().' LIKE ?', ['%'.$text.'%']);
        }

        $names = [];
        foreach ($query->get(['cedulanit', ...TerceroRecord::NAME_COLUMNS]) as $row) {
            $names[trim((string) $row->cedulanit)] ??= TerceroRecord::name($row);
        }

        return $names;
    }

    /** Los cuatro nombres y la razón social, unidos por un solo espacio. */
    private static function searchable(): string
    {
        return "CONCAT_WS(' ', ".implode(', ', array_map(
            static fn (string $column): string => "NULLIF(TRIM({$column}), '')",
            ['nombre1', 'nombre2', 'apellido1', 'apellido2', 'razonsocial'],
        )).')';
    }
}

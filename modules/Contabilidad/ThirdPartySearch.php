<?php

declare(strict_types=1);

namespace Modules\Contabilidad;

use App\Query;
use mysqli;

/**
 * Finds active third parties (`terceros`) by a part of their document or
 * name, in the order of the legacy picker (terceros-ventana1.php): by
 * surnames, then names.
 */
final class ThirdPartySearch
{
    /** The most third parties one search returns. */
    public const int LIMIT = 100;

    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * @return list<array{document: string, name: string}>
     */
    public function search(string $term): array
    {
        return array_map(
            fn (array $row): array => [
                'document' => (string) $row['cedulanit'],
                'name' => implode(' ', array_filter([$row['nombre1'], $row['nombre2'], $row['apellido1'], $row['apellido2'], $row['razonsocial']])),
            ],
            Query::select(
                $this->connection,
                "SELECT cedulanit, nombre1, nombre2, apellido1, apellido2, razonsocial FROM terceros
                  WHERE estado = 'S' AND CONCAT_WS(' ', nombre1, nombre2, apellido1, apellido2, razonsocial, cedulanit) LIKE ?
                  ORDER BY apellido1, apellido2, nombre1, nombre2
                  LIMIT ".self::LIMIT,
                ['%'.trim($term).'%'],
            ),
        );
    }
}

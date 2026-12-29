<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Contraloria;

use App\Query;
use mysqli;

/** The entity as the reports name it: the last active row of `configbasica`. */
final readonly class Entidad
{
    public function __construct(
        public string $nit = '',
        public string $name = '',
        public string $contaduriaCode = '',
    ) {
    }

    public static function current(mysqli $connection): self
    {
        $rows = Query::select($connection, "SELECT nit, razonsocial, codcontaduria FROM configbasica WHERE estado = 'S'");
        $row = $rows === [] ? [] : $rows[array_key_last($rows)];

        return new self((string) ($row['nit'] ?? ''), (string) ($row['razonsocial'] ?? ''), (string) ($row['codcontaduria'] ?? ''));
    }
}

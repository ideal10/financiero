<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Chip;

use Illuminate\Database\Connection;

/**
 * The reporting entity as the CHIP files name it: the last active
 * `configbasica` row.
 */
final readonly class EntidadChip
{
    public function __construct(public string $nit, public string $name, public string $code)
    {
    }

    public static function current(Connection $db): self
    {
        $row = $db->table('configbasica')->where('estado', 'S')->get()->last();

        return new self((string) ($row->nit ?? ''), (string) ($row->razonsocial ?? ''), (string) ($row->codcontaduria ?? ''));
    }
}

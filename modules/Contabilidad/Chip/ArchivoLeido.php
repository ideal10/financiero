<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Chip;

/**
 * An uploaded file read completely, before anything is replaced.
 */
final readonly class ArchivoLeido
{
    /**
     * @param  list<array<string, string>>  $rows  as the table's columns, in the file's order
     * @param  int  $skipped  lines with something in them that are not a record
     */
    public function __construct(
        public array $rows,
        public int $skipped = 0,
    ) {
    }
}

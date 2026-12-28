<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Exogena\Carga;

/**
 * The three catalogs of the exogenous information as the template has them.
 */
final readonly class CargaBase
{
    /**
     * @param  list<array{format: string, name: string}>  $formats
     * @param  list<array{format: string, code: string, name: string}>  $concepts
     * @param  list<array{calculated: bool, name: string}>  $columns  in the order the report shows them
     */
    public function __construct(public array $formats, public array $concepts, public array $columns)
    {
    }
}

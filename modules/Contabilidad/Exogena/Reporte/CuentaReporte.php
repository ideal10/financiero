<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Exogena\Reporte;

use Modules\Contabilidad\Exogena\TipoValor;

/**
 * An account of a concept and the calculated column it adds to. Main accounts
 * are those of a column whose limit is above zero.
 */
final readonly class CuentaReporte
{
    /**
     * @param  TipoValor|null  $type  null when the stored one is not known: the account then adds nothing
     */
    public function __construct(public string $concept, public string $account, public int $column, public ?TipoValor $type, public bool $isMain)
    {
    }
}

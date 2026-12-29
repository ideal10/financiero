<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Exogena\Formato;

/**
 * An account of a concept with the calculated column it adds to; 0 is none.
 */
final readonly class CuentaFormato
{
    public function __construct(public string $concept, public string $account, public int $type, public int $column)
    {
    }

    /** The same account taking another amount is not the same line. */
    public function key(): string
    {
        return "{$this->concept}|{$this->account}|{$this->type}";
    }
}

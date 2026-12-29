<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Contraloria\CuentasBancarias;

use Modules\Contabilidad\Contraloria\Fecha;
use Modules\Contabilidad\Contraloria\InvalidContraloria;

final readonly class FiltrosF03
{
    public function __construct(public string $dateFrom, public string $dateTo)
    {
    }

    /**
     * @param  array<string, mixed>  $input  fecha and fecha2 (Y-m-d)
     *
     * @throws InvalidContraloria
     */
    public static function fromInput(array $input): self
    {
        return new self(Fecha::read($input, 'fecha', 'fecha inicial'), Fecha::read($input, 'fecha2', 'fecha final'));
    }

    /** The first day of the last date's month, which the bank statement is saved with. */
    public function statementFrom(): string
    {
        return substr($this->dateTo, 0, 8).'01';
    }
}

<?php

declare(strict_types=1);

namespace Modules\Contabilidad\TrazabilidadAlmacen;

/**
 * A payment order or a warehouse entry traced from a stock filing: its
 * number, its date (Y-m-d) and its value, as the legacy page listed them.
 */
final readonly class DocumentoTrazado
{
    public function __construct(
        public string $number,
        public string $date,
        public float $amount,
    ) {
    }

    /**
     * @return array{number: string, date: string, date_formatted: string, amount: float, amount_formatted: string}
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'date' => $this->date,
            'date_formatted' => TrazaFormat::date($this->date),
            'amount' => $this->amount,
            'amount_formatted' => TrazaFormat::amount($this->amount),
        ];
    }
}

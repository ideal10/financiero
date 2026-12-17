<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReciboCaja;

/**
 * One line of a cash receipt's detail: an income code, its name and the
 * amount, as the Recibo de Caja screens listed them and as
 * `tesoreciboscaja_det` keeps them.
 */
final readonly class CashReceiptLine
{
    /**
     * @param  string  $value  the amount as read or computed, so it is written as the legacy screen wrote it
     */
    public function __construct(
        public string $code,
        public string $name,
        public string $value,
    ) {
    }

    /**
     * @return array{code: string, name: string, value: float}
     */
    public function toArray(): array
    {
        return ['code' => $this->code, 'name' => $this->name, 'value' => (float) $this->value];
    }
}

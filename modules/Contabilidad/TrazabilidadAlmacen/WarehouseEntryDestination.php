<?php

declare(strict_types=1);

namespace Modules\Contabilidad\TrazabilidadAlmacen;

/**
 * A budget line of a purchase destination filing traced from a warehouse
 * entry: the filing's id, the line's budget account and the name of its
 * purchase destination (blank when the code is not in `almdestinocompra`).
 */
final readonly class WarehouseEntryDestination
{
    public function __construct(
        public string $filingId,
        public string $account,
        public string $purchaseDestinationName,
    ) {
    }

    /**
     * @return array{filing_id: string, account: string, purchase_destination_name: string}
     */
    public function toArray(): array
    {
        return [
            'filing_id' => $this->filingId,
            'account' => $this->account,
            'purchase_destination_name' => $this->purchaseDestinationName,
        ];
    }
}

<?php

declare(strict_types=1);

namespace Modules\Contabilidad\TrazabilidadAlmacen;

/**
 * One row of Trazabilidad entradas almacén: a warehouse entry
 * (`almginventario`, tipomov 1) with its register type, the sum of its lines
 * and the RP (`solicitud`) of one of them, next to the budget lines of the
 * purchase destination filings of that RP.
 *
 * `budgetCommitment` is null for an entry with no lines. `destinations` are
 * the lines the legacy page printed under the entry: those of every entry of
 * the report with the same number, in the report's order (see
 * WarehouseEntryTraceCalculator).
 */
final readonly class WarehouseEntryTrace
{
    /**
     * @param  string  $date  Y-m-d
     * @param  list<WarehouseEntryDestination>  $destinations
     */
    public function __construct(
        public string $number,
        public string $registerType,
        public string $date,
        public float $amount,
        public ?string $budgetCommitment,
        public array $destinations,
    ) {
    }

    /**
     * @return array{
     *     number: string,
     *     register_type: string,
     *     date: string,
     *     date_formatted: string,
     *     amount: float,
     *     amount_formatted: string,
     *     budget_commitment: ?string,
     *     destinations: list<array{filing_id: string, account: string, purchase_destination_name: string}>
     * }
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'register_type' => $this->registerType,
            'date' => $this->date,
            'date_formatted' => TraceFormat::date($this->date),
            'amount' => $this->amount,
            'amount_formatted' => TraceFormat::amount($this->amount),
            'budget_commitment' => $this->budgetCommitment,
            'destinations' => array_map(fn (WarehouseEntryDestination $destination): array => $destination->toArray(), $this->destinations),
        ];
    }
}

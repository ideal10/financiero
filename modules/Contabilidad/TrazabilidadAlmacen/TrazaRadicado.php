<?php

declare(strict_types=1);

namespace Modules\Contabilidad\TrazabilidadAlmacen;

/**
 * One row of Trazabilidad documentos radicados stock de almacén: an active
 * purchase destination filing (`ccpetdc`) with stock lines, the value of
 * those lines and their RP, next to the payment orders of the RP and the
 * warehouse entries made against it, each list with its total.
 *
 * `repetitions` is how many times the legacy page printed the orders and the
 * entries under the filing: once per filing of the report with the same RP
 * (see StockPurchaseTraceCalculator).
 */
final readonly class TrazaRadicado
{
    /**
     * @param  string  $date  Y-m-d
     * @param  list<DocumentoTrazado>  $paymentOrders
     * @param  list<DocumentoTrazado>  $warehouseEntries
     */
    public function __construct(
        public string $filingId,
        public string $date,
        public string $budgetCommitment,
        public float $amount,
        public array $paymentOrders,
        public float $paymentOrdersTotal,
        public array $warehouseEntries,
        public float $warehouseEntriesTotal,
        public int $repetitions = 1,
    ) {
    }

    /**
     * @return array{
     *     filing_id: string,
     *     date: string,
     *     date_formatted: string,
     *     budget_commitment: string,
     *     amount: float,
     *     amount_formatted: string,
     *     payment_orders: list<array{number: string, date: string, date_formatted: string, amount: float, amount_formatted: string}>,
     *     payment_orders_total: float,
     *     payment_orders_total_formatted: string,
     *     warehouse_entries: list<array{number: string, date: string, date_formatted: string, amount: float, amount_formatted: string}>,
     *     warehouse_entries_total: float,
     *     warehouse_entries_total_formatted: string,
     *     repetitions: int
     * }
     */
    public function toArray(): array
    {
        return [
            'filing_id' => $this->filingId,
            'date' => $this->date,
            'date_formatted' => TrazaFormat::date($this->date),
            'budget_commitment' => $this->budgetCommitment,
            'amount' => $this->amount,
            'amount_formatted' => TrazaFormat::amount($this->amount),
            'payment_orders' => array_map(fn (DocumentoTrazado $order): array => $order->toArray(), $this->paymentOrders),
            'payment_orders_total' => $this->paymentOrdersTotal,
            'payment_orders_total_formatted' => TrazaFormat::amount($this->paymentOrdersTotal),
            'warehouse_entries' => array_map(fn (DocumentoTrazado $entry): array => $entry->toArray(), $this->warehouseEntries),
            'warehouse_entries_total' => $this->warehouseEntriesTotal,
            'warehouse_entries_total_formatted' => TrazaFormat::amount($this->warehouseEntriesTotal),
            'repetitions' => $this->repetitions,
        ];
    }
}

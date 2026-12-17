<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReciboCaja;

/**
 * The filters of a screen that lists cash receipts (`tesoreciboscaja`, alias
 * `r`): Recibo de caja › Buscar (CashReceiptSearch) and Anular recibo de
 * caja (Annulment\AnnulmentSearch). CashReceiptRepository::search() lists
 * what they match and CashReceiptSpreadsheet describes them.
 */
interface CashReceiptFilters
{
    /** The page sizes of the legacy screens; any other value shows every receipt. */
    public const array PAGE_SIZES = [10, 20, 30, 50, 100];

    public const int DEFAULT_PAGE_SIZE = 10;

    /**
     * Whether the screen searches at all; it asked to use the filter otherwise.
     */
    public function isFiltered(): bool;

    /**
     * The SQL conditions on `r` the receipts must meet besides a non-empty
     * status, each starting with AND, and their parameters in order.
     *
     * @return array{sql: string, parameters: list<string>}
     */
    public function conditions(): array;

    /**
     * What the receipts were searched by, for the Excel heading.
     */
    public function filterLabel(): string;

    public function page(): int;

    /**
     * The rows per page, or null for every receipt.
     */
    public function perPage(): ?int;

    /**
     * The same search with every receipt on one page, for the Excel file.
     */
    public function allRows(): static;
}

<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ConciliacionBancaria;

/**
 * What the Conciliación bancaria screen sends to its PDF and Excel exports:
 * the filters, the balances as the screen shows them (after the user's
 * changes, not recalculated) and its vouchers.
 *
 * Which vouchers each export lists depends on the "Exportar conciliados"
 * switch: off, the not reconciled ones; on, the reconciled ones. "Exportar
 * Excel Todos" adds the reconciled ones to the Excel either way.
 */
final readonly class ReconciliationExport
{
    /**
     * @param  string  $dateFrom  Y-m-d
     * @param  string  $dateTo  Y-m-d
     * @param  list<ReconciliationEntry>  $entries
     */
    public function __construct(
        public string $dateFrom,
        public string $dateTo,
        public string $account,
        public string $accountName,
        public float $statementBalance,
        public float $openingBalance,
        public float $closingBalance,
        public float $pendingDebit,
        public float $pendingCredit,
        public float $reconciledDebit,
        public float $reconciledCredit,
        public float $calculatedStatementBalance,
        public float $difference,
        public bool $exportReconciled,
        public bool $includeAll,
        public array $entries,
    ) {
    }

    /**
     * The screen's export request: fecha_inicial, fecha_final, cuenta,
     * nombre, the balances (extracto_banco, saldo_inicial, saldo_final,
     * debito_noconciliado, credito_noconciliado, debito_conciliado,
     * credito_conciliado, extracto_calculado, diferencia), conciliados
     * (the switch), todos (Excel Todos) and filas (JSON, its rows).
     *
     * @param  array<string, mixed>  $input
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key): string => trim(is_scalar($input[$key] ?? null) ? (string) $input[$key] : '');
        $amount = fn (string $key): float => (float) $text($key);
        $rows = json_decode($text('filas'), true);

        return new self(
            $text('fecha_inicial'),
            $text('fecha_final'),
            $text('cuenta'),
            $text('nombre'),
            $amount('extracto_banco'),
            $amount('saldo_inicial'),
            $amount('saldo_final'),
            $amount('debito_noconciliado'),
            $amount('credito_noconciliado'),
            $amount('debito_conciliado'),
            $amount('credito_conciliado'),
            $amount('extracto_calculado'),
            $amount('diferencia'),
            filter_var($input['conciliados'] ?? false, FILTER_VALIDATE_BOOL),
            filter_var($input['todos'] ?? false, FILTER_VALIDATE_BOOL),
            array_map(ReconciliationEntry::fromInput(...), is_array($rows) ? array_values(array_filter($rows, 'is_array')) : []),
        );
    }

    /**
     * The status the exports print: reconciled when the difference is from
     * 0 to 1.
     */
    public function statusLabel(): string
    {
        return $this->difference >= 0 && $this->difference <= 1 ? 'Conciliado' : 'No conciliado';
    }

    /**
     * The period as the exports print it: "Desde 01/10/2026 Hasta 31/10/2026".
     */
    public function periodLabel(): string
    {
        return 'Desde '.self::displayDate($this->dateFrom).' Hasta '.self::displayDate($this->dateTo);
    }

    /**
     * The vouchers of the "No conciliados" section, empty when the export
     * does not print it.
     *
     * @return list<ReconciliationEntry>
     */
    public function pendingSection(): array
    {
        return $this->exportReconciled ? [] : array_values(array_filter($this->entries, fn (ReconciliationEntry $entry): bool => $entry->exportsAsPending()));
    }

    /**
     * The vouchers of the "Conciliados" section, empty when the export does
     * not print it.
     *
     * @return list<ReconciliationEntry>
     */
    public function reconciledSection(bool $includeAll = false): array
    {
        return $this->exportReconciled || $includeAll ? array_values(array_filter($this->entries, fn (ReconciliationEntry $entry): bool => $entry->exportsAsReconciled())) : [];
    }

    /**
     * A Y-m-d date as d/m/Y; anything else, as the legacy exports split it,
     * with its parts reversed around slashes.
     */
    public static function displayDate(string $date): string
    {
        $parts = explode('-', $date);

        return ($parts[2] ?? '').'/'.($parts[1] ?? '').'/'.$parts[0];
    }
}

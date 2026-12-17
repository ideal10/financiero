<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ConciliacionBancaria;

/**
 * One voucher of the bank account on the Conciliación bancaria screen: its
 * lines on the account added up, and where it stands in the reconciliation.
 *
 * - isChecked: whether it counts as reconciled (the screen's switch);
 * - inReconciledTab: whether it was reconciled in the period when the screen
 *   loaded it (the "Conciliados" tab; it does not move when the switch
 *   changes);
 * - canToggle: whether the screen shows the switch and saving writes it; a
 *   voucher reconciled in a period outside the year up to the end date shows
 *   that period's end and has no switch;
 * - reconciledFrom and reconciledThrough: the period it was reconciled in
 *   (Y-m-d), blank when it was not; saving writes reconciledThrough back;
 * - reconciliationDate: the "Fecha conciliación" column (d/m/Y), which the
 *   exports sort the vouchers by. It is reconciledThrough when the screen
 *   loads; after a save the screen sets it to its end date or blanks it.
 * - voucherTypeCode and voucherCategory: the code and category of its
 *   `tipo_comprobante` row, which the voucher screen opens it by.
 */
final readonly class ReconciliationEntry
{
    public function __construct(
        public string $voucherKey,
        public string $voucherId,
        public string $voucherType,
        public string $voucherNumber,
        public string $voucherTypeName,
        public string $date,
        public string $concept,
        public string $lineId,
        public string $account,
        public string $thirdParty,
        public string $thirdPartyName,
        public string $costCenter,
        public string $check,
        public float $debit,
        public float $credit,
        public bool $isChecked = false,
        public bool $inReconciledTab = false,
        public bool $canToggle = false,
        public string $reconciledFrom = '',
        public string $reconciledThrough = '',
        public string $reconciliationDate = '',
        public string $voucherTypeCode = '',
        public string $voucherCategory = '',
    ) {
    }

    /**
     * @param  array<string, mixed>  $row  a voucher of the account, as ReconciliationCalculator reads it
     */
    public static function fromRow(array $row): self
    {
        $text = fn (string $key): string => (string) ($row[$key] ?? '');

        return new self(
            $text('id_comp_det'),
            $text('id_comp'),
            $text('tipo_comp'),
            $text('numerotipo'),
            $text('nombre_comp'),
            $text('fecha'),
            $text('concepto'),
            $text('id_det'),
            $text('cuenta'),
            $text('tercero'),
            $text('nombre_tercero'),
            $text('centrocosto'),
            $text('cheque'),
            (float) ($row['debito'] ?? 0),
            (float) ($row['credito'] ?? 0),
            voucherTypeCode: $text('codigo_comp') !== '' ? $text('codigo_comp') : $text('tipo_comp'),
            voucherCategory: $text('categoria_comp'),
        );
    }

    /**
     * A row of the screen as it posts its rows back to save or export them.
     * Missing text is blank and amounts that are not numbers are zero.
     *
     * @param  array<string, mixed>  $input
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null) ? (string) $input[$key] : '';
        $amount = fn (string $key): float => is_numeric($input[$key] ?? null) ? (float) $input[$key] : 0.0;
        $flag = fn (string $key): bool => filter_var($input[$key] ?? false, FILTER_VALIDATE_BOOL);

        return new self(
            $text('voucher_key'),
            $text('voucher_id'),
            $text('voucher_type'),
            $text('voucher_number'),
            $text('voucher_type_name'),
            $text('date'),
            $text('concept'),
            $text('line_id'),
            $text('account'),
            $text('third_party'),
            $text('third_party_name'),
            $text('cost_center'),
            $text('check'),
            $amount('debit'),
            $amount('credit'),
            $flag('is_checked'),
            $flag('in_reconciled_tab'),
            $flag('can_toggle'),
            $text('reconciled_from'),
            $text('reconciled_through'),
            $text('reconciliation_date'),
            $text('voucher_type_code'),
            $text('voucher_category'),
        );
    }

    public function with(bool $isChecked, bool $inReconciledTab, bool $canToggle, string $reconciledFrom, string $reconciledThrough): self
    {
        return new self(
            $this->voucherKey,
            $this->voucherId,
            $this->voucherType,
            $this->voucherNumber,
            $this->voucherTypeName,
            $this->date,
            $this->concept,
            $this->lineId,
            $this->account,
            $this->thirdParty,
            $this->thirdPartyName,
            $this->costCenter,
            $this->check,
            $this->debit,
            $this->credit,
            $isChecked,
            $inReconciledTab,
            $canToggle,
            $reconciledFrom,
            $reconciledThrough,
            self::displayDate($reconciledThrough),
            $this->voucherTypeCode,
            $this->voucherCategory,
        );
    }

    /**
     * Whether the exports list it as reconciled: by its reconciliation date,
     * not by the switch on the screen.
     */
    public function exportsAsReconciled(): bool
    {
        return $this->reconciliationDate !== '' && $this->canToggle;
    }

    /**
     * Whether the exports list it as not reconciled: without a reconciliation
     * date, or reconciled in a period the screen cannot change.
     */
    public function exportsAsPending(): bool
    {
        return ($this->reconciliationDate === '' && $this->canToggle) || ($this->reconciliationDate !== '' && ! $this->canToggle);
    }

    /**
     * A Y-m-d date as d/m/Y, as the screen and the exports print dates.
     */
    public static function displayDate(string $date): string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1 ? "{$parts[3]}/{$parts[2]}/{$parts[1]}" : '';
    }

    /**
     * @return array<string, string|float|bool>
     */
    public function toArray(): array
    {
        return [
            'voucher_key' => $this->voucherKey,
            'voucher_id' => $this->voucherId,
            'voucher_type' => $this->voucherType,
            'voucher_number' => $this->voucherNumber,
            'voucher_type_name' => $this->voucherTypeName,
            'date' => $this->date,
            'date_display' => self::displayDate($this->date),
            'concept' => $this->concept,
            'line_id' => $this->lineId,
            'account' => $this->account,
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'cost_center' => $this->costCenter,
            'check' => $this->check,
            'debit' => $this->debit,
            'credit' => $this->credit,
            'is_checked' => $this->isChecked,
            'in_reconciled_tab' => $this->inReconciledTab,
            'can_toggle' => $this->canToggle,
            'reconciled_from' => $this->reconciledFrom,
            'reconciled_through' => $this->reconciledThrough,
            'reconciliation_date' => $this->reconciliationDate,
            'voucher_type_code' => $this->voucherTypeCode,
            'voucher_category' => $this->voucherCategory,
        ];
    }
}

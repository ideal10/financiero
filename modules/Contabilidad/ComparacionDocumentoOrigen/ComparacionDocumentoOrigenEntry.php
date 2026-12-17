<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComparacionDocumentoOrigen;

/**
 * One row of the source document screens: a movement of the account (a
 * voucher, or a voucher and a third party) and, when its type has a source
 * document, the vouchers of that document with their amount.
 *
 * The amounts are as the legacy pages computed them, not rounded. A movement
 * with no crossed vouchers (`isCrossed` false) has no amount and no
 * difference: the screen shows dashes. `crossedNumbers` lists the numbers of
 * the crossed vouchers joined by " - ", as the legacy Recaudo / Egreso column
 * printed them.
 *
 * `hoverOn` and `hoverOff` are the ids (`{type}_{number}`) of the rows the
 * crossed vouchers' cell highlights and clears when the pointer enters and
 * leaves it, and `toggleIds` the rows a click on the row highlights or
 * clears; each is empty where the legacy page had no such behaviour.
 * voucherCategory and voucherTypeCode are what the voucher screen opens the
 * movement's voucher by; a blank category means the row does not open it.
 */
final readonly class ComparacionDocumentoOrigenEntry
{
    /**
     * @param  string  $date  Y-m-d
     * @param  string  $voucherTypeLabel  the voucher type as the Tipo comp column shows it
     * @param  list<string>  $toggleIds
     */
    public function __construct(
        public int $position,
        public string $date,
        public string $voucherTypeCode,
        public string $voucherTypeLabel,
        public string $voucherNumber,
        public string $costCenter,
        public string $thirdPartyName,
        public string $detail,
        public float $debit,
        public float $credit,
        public ?float $balanceBefore,
        public ?float $balanceAfter,
        public bool $isCrossed,
        public string $crossedNumbers,
        public ?float $amount,
        public ?float $difference,
        public ComparacionDocumentoOrigenStatus $status,
        public string $voucherCategory,
        public string $hoverOn = '',
        public string $hoverOff = '',
        public array $toggleIds = [],
    ) {
    }

    /**
     * The id of the row in the highlighting of the crossed vouchers.
     */
    public function rowId(): string
    {
        return $this->voucherTypeCode.'_'.$this->voucherNumber;
    }

    /**
     * The amounts also come formatted as the report prints them: two
     * decimals, comma decimal and dot thousands (1.234,00).
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'position' => $this->position,
            'date' => $this->date,
            'date_formatted' => self::displayDate($this->date),
            'voucher_type_code' => $this->voucherTypeCode,
            'voucher_type_label' => $this->voucherTypeLabel,
            'voucher_number' => $this->voucherNumber,
            'cost_center' => $this->costCenter,
            'third_party_name' => $this->thirdPartyName,
            'detail' => $this->detail,
            'debit' => $this->debit,
            'debit_formatted' => self::format($this->debit),
            'credit' => $this->credit,
            'credit_formatted' => self::format($this->credit),
            'balance_before_formatted' => $this->balanceBefore === null ? null : self::format($this->balanceBefore),
            'balance_after_formatted' => $this->balanceAfter === null ? null : self::format($this->balanceAfter),
            'is_crossed' => $this->isCrossed,
            'crossed_numbers' => $this->crossedNumbers,
            'amount' => $this->amount,
            'amount_formatted' => $this->amount === null ? null : self::format($this->amount),
            'difference' => $this->difference,
            'difference_formatted' => $this->difference === null ? null : self::format($this->difference),
            'status' => $this->status->value,
            'voucher_category' => $this->voucherCategory,
            'row_id' => $this->rowId(),
            'hover_on' => $this->hoverOn,
            'hover_off' => $this->hoverOff,
            'toggle_ids' => $this->toggleIds,
        ];
    }

    public static function displayDate(string $date): string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1 ? "{$parts[3]}/{$parts[2]}/{$parts[1]}" : $date;
    }

    private static function format(float $amount): string
    {
        return number_format($amount, 2, ',', '.');
    }
}

<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoPorClasificar\Identificacion;

/**
 * The collection picked on the Identificar screen, with what the legacy page
 * took from it on every request (see IdentificationRepository::collection()):
 * the taxpayer and the cost center of its last row, every line of
 * `tesosinidentificar_det` whatever its movement, and the bank.
 *
 * The bank has two accounts: `bankAccount` is the accounting account the
 * voucher credits and `bankAccountNumber` the number at the bank the
 * identification stores, with the holder's NIT as its bank (`bankHolder`).
 * The last two, the number and the holder, and the names are blank when the
 * collection's account is not an active one of a named holder, which is when
 * the legacy screen refused to save ("nbanco" empty).
 */
final readonly class RecaudoPorIdentificar
{
    /**
     * @param  list<IdentificacionLine>  $lines
     */
    public function __construct(
        public string $number,
        public string $date,
        public string $fiscalYear,
        public string $concept,
        public string $thirdParty,
        public string $thirdPartyName,
        public string $costCenter,
        public string $costCenterName,
        public string $bankAccount,
        public string $bankAccountNumber,
        public string $bankHolder,
        public string $bankHolderName,
        public string $bankName,
        public string $bankType,
        public array $lines,
    ) {
    }

    /**
     * Whether the screen had a bank to show: the legacy validation asked for
     * the holder's name (`nbanco`) before saving.
     */
    public function hasBank(): bool
    {
        return $this->bankHolderName !== '';
    }

    /**
     * The sum of the lines, as the screen added it up.
     */
    public function total(): int|float
    {
        return array_reduce($this->lines, fn (int|float $total, IdentificacionLine $line): int|float => $total + $line->amount(), 0);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'date' => $this->date,
            'fiscal_year' => $this->fiscalYear,
            'concept' => $this->concept,
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'cost_center' => $this->costCenter,
            'cost_center_name' => $this->costCenterName,
            'bank_account' => $this->bankAccount,
            'bank_account_number' => $this->bankAccountNumber,
            'bank_holder' => $this->bankHolder,
            'bank_holder_name' => $this->bankHolderName,
            'bank_name' => $this->bankName,
            'bank_type' => $this->bankType,
            'has_bank' => $this->hasBank(),
            'lines' => array_map(fn (IdentificacionLine $line): array => ['code' => $line->incomeCode, 'name' => $line->incomeName, 'value' => $line->value], $this->lines),
            'total' => (float) $this->total(),
        ];
    }
}

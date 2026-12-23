<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoPorClasificar\Identificacion;

use App\LegacyNumber;

/**
 * A saved identification as teso-editaidentificar.php showed it (see
 * IdentificationRepository::find()), movement 201.
 */
final readonly class IdentificacionDetail
{
    /** Estado => nombre; P (afectado en presupuesto) también es activo. */
    public const array STATUSES = ['S' => 'Activo', 'N' => 'Anulado', 'R' => 'Reversado'];

    /**
     * @param  string  $collection  the number of the collection it identified (`idcomp`)
     * @param  string  $bankAccount  the bank's accounting account
     * @param  list<array{code: string, name: string, value: string}>  $lines
     * @param  list<array{account: string, name: string, detail: string, debit: float, credit: float}>  $accountingEntries  las líneas de su comprobante (tipo 35)
     * @param  string  $collectionDate  la fecha del recaudo, o '' si ya no existe
     * @param  string  $collectionStatus  el estado del recaudo (S por clasificar, I identificado, N anulado, R reversado)
     * @param  string  $voucherStatus  el estado del comprobante 35: 1 activo, otro no, '' si no tiene
     */
    public function __construct(
        public string $number,
        public string $collection,
        public string $date,
        public string $fiscalYear,
        public string $status,
        public string $concept,
        public string $thirdParty,
        public string $thirdPartyName,
        public string $costCenter,
        public string $costCenterName,
        public string $bankAccountNumber,
        public string $bankName,
        public string $bankAccount,
        public array $lines,
        public array $accountingEntries = [],
        public string $collectionDate = '',
        public string $collectionStatus = '',
        public string $voucherStatus = '',
    ) {
    }

    public function statusLabel(): string
    {
        return self::labelOf($this->status);
    }

    public static function labelOf(string $status): string
    {
        return $status === 'P' ? self::STATUSES['S'] : (self::STATUSES[$status] ?? $status);
    }

    public function debitTotal(): float
    {
        return array_sum(array_column($this->accountingEntries, 'debit'));
    }

    public function creditTotal(): float
    {
        return array_sum(array_column($this->accountingEntries, 'credit'));
    }

    public function isActive(): bool
    {
        return in_array($this->status, ['S', 'P'], true);
    }

    /**
     * The sum of the lines, as the screen added it up.
     */
    public function total(): int|float
    {
        return array_reduce($this->lines, function (int|float $total, array $line): int|float {
            $amount = LegacyNumber::of($line['value']);

            return $total + (is_int($amount) || is_float($amount) ? $amount : 0);
        }, 0);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'collection' => $this->collection,
            'collection_date' => $this->collectionDate,
            'collection_status' => $this->collectionStatus,
            'voucher_status' => $this->voucherStatus,
            'date' => $this->date,
            'fiscal_year' => $this->fiscalYear,
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'concept' => $this->concept,
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'cost_center' => $this->costCenter,
            'cost_center_name' => $this->costCenterName,
            'bank_account_number' => $this->bankAccountNumber,
            'bank_name' => $this->bankName,
            'bank_account' => $this->bankAccount,
            'lines' => $this->lines,
            'total' => (float) $this->total(),
            'accounting_entries' => $this->accountingEntries,
            'debit_total' => $this->debitTotal(),
            'credit_total' => $this->creditTotal(),
        ];
    }
}

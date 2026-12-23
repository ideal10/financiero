<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoPorClasificar;

use App\LegacyNumber;

/**
 * A saved unclassified collection as teso-editasinidentificar.php showed it
 * (see RecaudoRepository::find()), movement 201.
 */
final readonly class RecaudoDetail
{
    /**
     * Cómo se llama cada estado en la pantalla y en el Excel. Uno activo falta
     * por identificar; si ya tiene un ingreso identificado activo, se muestra
     * identificado aunque su estado no haya cambiado (hay recaudos viejos así).
     */
    public const array STATUSES = ['S' => 'Pendiente de identificar', 'I' => 'Identificado', 'N' => 'Anulado', 'R' => 'Reversado'];

    /** The status of a collection that has been identified by hand (`estado` I). */
    public const string IDENTIFIED = 'I';

    /** The manual identification can be saved: the screen's "Identificar manual" mode. */
    public const string MANUAL_OPEN = 'open';

    /** The collection was identified and the screen shows "Con comprobante", read only. */
    public const string MANUAL_LOCKED = 'locked';

    /** Not identified yet. */
    public const string MANUAL_PENDING = 'pending';

    /**
     * @param  string  $bankAccount  the bank's accounting account
     * @param  list<array{code: string, name: string, value: string}>  $lines
     * @param  string  $manualVoucher  the manual voucher number typed, or "Con comprobante" when locked
     * @param  string|null  $identification  the number of the identification (`tesoidentificar`) of the collection, the active one when it has several, null when none
     * @param  bool  $isIdentificationActive  si ese ingreso identificado está activo
     * @param  list<array{account: string, name: string, detail: string, debit: float, credit: float}>  $accountingEntries
     */
    public function __construct(
        public string $number,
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
        public string $manualMode,
        public string $manualVoucher,
        public ?string $identification = null,
        public bool $isIdentificationActive = false,
        public array $accountingEntries = [],
    ) {
    }

    /**
     * How the screen offered the manual identification: with a voucher
     * saved (even blank-looking ones, "0" included, count as none) it can be
     * changed; identified without one, it is locked as "Con comprobante";
     * otherwise it is pending.
     *
     * @return array{mode: string, voucher: string}
     */
    public static function manualState(string $status, ?string $voucher): array
    {
        if ($voucher !== null && $voucher !== '' && $voucher !== '0') {
            return ['mode' => self::MANUAL_OPEN, 'voucher' => $voucher];
        }
        if ($status === self::IDENTIFIED) {
            return ['mode' => self::MANUAL_LOCKED, 'voucher' => 'Con comprobante'];
        }

        return ['mode' => self::MANUAL_PENDING, 'voucher' => ''];
    }

    /**
     * El estado que se muestra (ver STATUSES).
     */
    public function shownStatus(): string
    {
        return $this->isActive() ? ($this->isIdentificationActive ? self::IDENTIFIED : 'S') : $this->status;
    }

    /**
     * Si se puede editar y anular: activo y sin identificar. El periodo se
     * revisa aparte.
     */
    public function canChange(): bool
    {
        return $this->status === 'S' && ! $this->isIdentificationActive;
    }

    /**
     * El estado como lo imprime el PDF: ACTIVO (S and P), IDENTIFICADO, REVERSADO or ANULADO (any other).
     */
    public function statusLabel(): string
    {
        return match ($this->status) {
            'S', 'P' => 'ACTIVO',
            'I' => 'IDENTIFICADO',
            'R' => 'REVERSADO',
            default => 'ANULADO',
        };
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
            'date' => $this->date,
            'fiscal_year' => $this->fiscalYear,
            'status' => $this->shownStatus(),
            'status_label' => self::STATUSES[$this->shownStatus()] ?? $this->shownStatus(),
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
            'manual_mode' => $this->manualMode,
            'manual_voucher' => $this->manualVoucher,
            'identification' => $this->identification,
            'accounting_entries' => $this->accountingEntries,
            'debit_total' => array_sum(array_column($this->accountingEntries, 'debit')),
            'credit_total' => array_sum(array_column($this->accountingEntries, 'credit')),
        ];
    }
}

<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Reflejo\ReciboCaja;

/**
 * A cash receipt (`tesoreciboscaja`) as cont-recibocaja-reflejar.php showed
 * it and reflected it: the header it read from the receipt and its
 * settlement, how the money was collected, and the detail of incomes.
 */
final readonly class ReflectedReceipt
{
    public const string PROPERTY_TAX = '1';

    public const string INDUSTRY_AND_COMMERCE = '2';

    public const string OTHER_COLLECTIONS = '3';

    public const string BY_AGREEMENT = '1';

    public const string BY_SETTLEMENT = '2';

    /**
     * @param  string  $collectionType  1 property tax, 2 industry and commerce, 3 other collections
     * @param  string  $propertyTaxKind  1 a payment agreement, 2 a settlement (property tax only)
     * @param  string  $settlement  the settlement (or agreement) the receipt collects
     * @param  string  $date  Y-m-d, blank when the screen found none
     * @param  string  $mode  caja or banco; blank when collected through the bridge account
     * @param  string  $bankAccount  the receipt's bank account (`cuentabanco`)
     * @param  string  $roundingAccount  the account the industry and commerce rounding adjustment goes to: the receipt's cash account when collected in cash, its bank account otherwise
     * @param  bool  $hasSettlementPayments  whether the settlement has property tax payments (`tesoabono`), which collect it through the bridge account
     * @param  string  $bridgeAccount  the treasury bridge account, when the receipt is collected through it
     * @param  string  $collectedValue  the settlement's value, as read
     * @param  bool  $isFound  whether the screen found the settlement, and so listed the detail
     * @param  list<ReflectedReceiptLine>  $lines
     * @param  string  $cashAccount  the treasury cash account (`tesoparametros.cuentacaja`)
     * @param  string  $feeCode  the income of the charge per receipt of the user's year, blank when there is none
     * @param  string  $bankNumber  the number of the bank account (`ncuentaban`) when the screen listed it
     * @param  string  $bankType  its type (savings, checking...)
     * @param  string|null  $bankName  the bank's name when the screen listed the bank account, null when it showed no bank
     * @param  bool  $isBankListed  whether the bank account is an active one, which the screen could select
     * @param  array{code: string, name: string}|null  $lastIncome  the income the detail listed for the settlement's last year (property tax)
     */
    public function __construct(
        public int $number,
        public string $collectionType,
        public string $propertyTaxKind,
        public string $settlement,
        public string $date,
        public string $fiscalYear,
        public string $statusLabel,
        public bool $isVoucherActive,
        public string $mode,
        public string $bankAccount,
        public string $roundingAccount,
        public bool $hasSettlementPayments,
        public string $bridgeAccount,
        public string $concept,
        public string $thirdParty,
        public string $thirdPartyName,
        public string $collectedValue,
        public bool $isFound,
        public array $lines,
        public string $cashAccount,
        public string $chargesEnvironmentalSurcharge,
        public string $feeCode,
        public string $bankNumber,
        public string $bankType,
        public ?string $bankName,
        public bool $isBankListed,
        public ?array $lastIncome,
        public string $note,
    ) {
    }

    /**
     * Whether it is collected through the bridge account: a property tax
     * settlement with payments.
     */
    public function usesBridge(): bool
    {
        return $this->hasSettlementPayments && $this->settlement !== '';
    }

    /**
     * What the legacy screen required before reflecting: a date and where
     * the money went (an active bank account, the cash, or the bridge
     * account). The mode is shown as caja when it is not banco.
     */
    public function missingData(): bool
    {
        if ($this->date === '') {
            return true;
        }
        if ($this->hasSettlementPayments) {
            return $this->settlement === '' || $this->bridgeAccount === '';
        }

        return $this->mode === 'banco' && ! $this->isBankListed;
    }

    /**
     * The account the collected money is debited to: the cash account,
     * the bank account or the bridge account; blank when the receipt names
     * none.
     */
    public function debitAccount(): string
    {
        if ($this->usesBridge()) {
            return $this->bridgeAccount;
        }

        return match ($this->mode) {
            'caja' => $this->cashAccount,
            'banco' => $this->bankAccount,
            default => '',
        };
    }

    public function collectionTypeLabel(): string
    {
        return match ($this->collectionType) {
            self::PROPERTY_TAX => 'Predial',
            self::INDUSTRY_AND_COMMERCE => 'Industria y Comercio',
            self::OTHER_COLLECTIONS => 'Otros Recaudos',
            default => '',
        };
    }

    public function propertyTaxKindLabel(): string
    {
        return match ($this->propertyTaxKind) {
            self::BY_AGREEMENT => 'Por Acuerdo',
            self::BY_SETTLEMENT => 'Por Liquidacion',
            default => 'Sin Especificar',
        };
    }

    public function settlementLabel(): string
    {
        return $this->propertyTaxKind === self::BY_AGREEMENT ? 'No. Acuerdo' : 'No Liquidación';
    }

    public function total(): float
    {
        $total = 0;
        foreach ($this->lines as $line) {
            $total += $line->value;
        }

        return $total;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'collection_type' => $this->collectionType,
            'collection_type_label' => $this->collectionTypeLabel(),
            'property_tax_kind' => $this->propertyTaxKind,
            'property_tax_kind_label' => $this->propertyTaxKindLabel(),
            'settlement' => $this->settlement,
            'settlement_label' => $this->settlementLabel(),
            'date' => $this->date,
            'fiscal_year' => $this->fiscalYear,
            'status_label' => $this->statusLabel,
            'mode' => $this->mode,
            'uses_bridge' => $this->usesBridge(),
            'bridge_account' => $this->bridgeAccount,
            'bank_account' => $this->bankAccount,
            'bank_number' => $this->bankNumber,
            'bank_type' => $this->bankType,
            'bank_name' => $this->bankName,
            'is_bank_listed' => $this->isBankListed,
            'concept' => $this->concept,
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'collected_value' => $this->collectedValue,
            'note' => $this->note,
            'lines' => array_map(fn (ReflectedReceiptLine $line): array => $line->toArray(), $this->lines),
            'total' => $this->total(),
            'missing_data' => $this->missingData(),
        ];
    }
}

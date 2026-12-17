<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Nomina;

use App\Pdf\Signatory;

/**
 * A payroll disbursement (egreso de nómina) as its voucher prints it: the
 * employees' pay, the social security form (planilla) or the deductions
 * paid to one beneficiary, with the budget lines it pays.
 */
final readonly class PayrollDisbursement
{
    public const int EMPLOYEES = 1;

    public const int SOCIAL_SECURITY = 2;

    public const int DEDUCTIONS = 3;

    private const array TITLES = [
        self::EMPLOYEES => 'Comprobante empleado egreso de nómina',
        self::SOCIAL_SECURITY => 'Comprobante planilla egreso de nómina',
        self::DEDUCTIONS => 'Comprobante descuentos egreso de nómina',
    ];

    /**
     * @param  list<array{type: string, document: string, name: string, costCenter: string, budgetAccount: string, source: string, value: float}>  $lines
     * @param  list<Signatory>  $signatories
     */
    public function __construct(
        public int $kind,
        public string $number,
        public string $date,
        public string $fiscalYear,
        public float $amount,
        public string $amountInWords = '',
        public string $paymentOrder = '',
        public string $beneficiaryName = '',
        public string $beneficiaryDocument = '',
        public string $detail = '',
        public string $paymentMethod = '',
        public string $paymentForm = '',
        public string $bankName = '',
        public string $bankAccount = '',
        public string $checkNumber = '',
        public array $lines = [],
        public array $signatories = [],
        public string $madeBy = '',
        public string $status = 'S',
    ) {
    }

    public function title(): string
    {
        return self::TITLES[$this->kind] ?? 'Comprobante egreso de nómina';
    }

    public function isVoided(): bool
    {
        return $this->status === 'N';
    }

    public function isReversed(): bool
    {
        return $this->status === 'R';
    }
}

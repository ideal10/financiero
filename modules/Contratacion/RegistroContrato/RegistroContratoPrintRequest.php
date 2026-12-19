<?php

declare(strict_types=1);

namespace Modules\Contratacion\RegistroContrato;

/**
 * What the PDF of a contract registration prints from the registration
 * itself; RegistroContratoQuery::printRequest() builds it from the saved
 * one. fromForm() reads the fields the legacy screens posted.
 */
final readonly class RegistroContratoPrintRequest
{
    public const int CONTRACT = 1;

    public const int ADMINISTRATIVE_ACT = 2;

    public function __construct(
        public string $number,
        public string $date,
        public string $cdpNumber,
        public float $amount = 0.0,
        public string $procurementPlan = '',
        public string $procurementMethod = '',
        public int $documentType = 0,
        public int $contractType = 0,
        public string $contractNumber = '',
        public string $actNumber = '',
        public string $actDate = '',
        public string $durationMonths = '',
        public string $durationDays = '',
        public bool $hasGuarantees = false,
        public string $contractorDocument = '',
        public string $contractorName = '',
        public string $bankAccount = '',
        public string $purpose = '',
        public string $paymentTerms = '',
        public string $status = '',
    ) {
    }

    /**
     * Reads the screen's form fields (consecutivo, fecha, codCdp, valor,
     * codPaa, nombreModalidad, tipoDocumento, tipoContrato, numeroContrato,
     * numero_acto, fecha_acto, duracion_meses, duracion_dias, garantias,
     * terceroDoc, terceroName, numCuentaBanco, objeto, formaPago, estado).
     * The value comes formatted ("1,234,567.89").
     *
     * @param  array<string, mixed>  $form
     */
    public static function fromForm(array $form): self
    {
        $text = fn (string $field): string => (string) ($form[$field] ?? '');

        return new self(
            number: $text('consecutivo'),
            date: $text('fecha'),
            cdpNumber: $text('codCdp'),
            amount: (float) preg_replace('/[^0-9.]/', '', $text('valor')),
            procurementPlan: $text('codPaa'),
            procurementMethod: $text('nombreModalidad'),
            documentType: (int) $text('tipoDocumento'),
            contractType: (int) $text('tipoContrato'),
            contractNumber: $text('numeroContrato'),
            actNumber: $text('numero_acto'),
            actDate: $text('fecha_acto'),
            durationMonths: $text('duracion_meses'),
            durationDays: $text('duracion_dias'),
            hasGuarantees: $text('garantias') === 'S',
            contractorDocument: $text('terceroDoc'),
            contractorName: $text('terceroName'),
            bankAccount: $text('numCuentaBanco'),
            purpose: $text('objeto'),
            paymentTerms: $text('formaPago'),
            status: $text('estado'),
        );
    }

    /**
     * The fiscal year of the registration: its date's year.
     */
    public function fiscalYear(): string
    {
        return substr($this->date, 0, 4);
    }

    /**
     * A Y-m-d date of the form as d/m/Y ('' when it is not one).
     */
    public static function printedDate(string $date): string
    {
        $parsed = \DateTime::createFromFormat('!Y-m-d', $date);

        return $parsed === false ? '' : $parsed->format('d/m/Y');
    }

    public function isVoided(): bool
    {
        return $this->status === 'N';
    }
}

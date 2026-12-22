<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Rp;

/**
 * What the RP screen (presupuesto/procesos/registro-presupuestal/ver, before
 * it ccp-rpVisualizar.php) posts to print a certificate: the RP, its CDP and movement, the fields shown on screen and
 * the detail rows' budget sections, expense validities and payment means.
 */
final readonly class RpPrintRequest
{
    /**
     * @param  list<string>  $budgetSections  "code - name" of each row's budget section
     * @param  list<string>  $expenseValidities  "code - name" of each row's expense validity
     * @param  list<string>  $paymentMeans  each row's payment means
     */
    public function __construct(
        public string $number,
        public string $cdpNumber,
        public string $fiscalYear,
        public string $date,
        public string $movementType,
        public string $beneficiaryDocument = '',
        public string $beneficiaryName = '',
        public string $purpose = '',
        public string $contractNumber = '',
        public string $requestingArea = '',
        public string $madeByLogin = '',
        public string $status = '',
        public array $budgetSections = [],
        public array $expenseValidities = [],
        public array $paymentMeans = [],
    ) {
    }

    /**
     * Reads the screen's form fields (idcomp, numerocdp, vigencia, fecha,
     * tipomov, tercero, ntercero, objeto, ncontrato, solicita, user,
     * estadoc, dsecPresupuestal[], dvigGasto[], dmedioPago[]).
     *
     * @param  array<string, mixed>  $form
     */
    public static function fromForm(array $form): self
    {
        $list = fn (string $field): array => array_values(array_map(
            fn (mixed $value): string => (string) $value,
            (array) ($form[$field] ?? []),
        ));

        return new self(
            number: (string) ($form['idcomp'] ?? ''),
            cdpNumber: (string) ($form['numerocdp'] ?? ''),
            fiscalYear: (string) ($form['vigencia'] ?? ''),
            date: (string) ($form['fecha'] ?? date('Y-m-d')),
            movementType: (string) ($form['tipomov'] ?? ''),
            beneficiaryDocument: (string) ($form['tercero'] ?? ''),
            beneficiaryName: (string) ($form['ntercero'] ?? ''),
            purpose: (string) ($form['objeto'] ?? ''),
            contractNumber: (string) ($form['ncontrato'] ?? ''),
            requestingArea: (string) ($form['solicita'] ?? ''),
            madeByLogin: (string) ($form['user'] ?? ''),
            status: (string) ($form['estadoc'] ?? ''),
            budgetSections: $list('dsecPresupuestal'),
            expenseValidities: $list('dvigGasto'),
            paymentMeans: $list('dmedioPago'),
        );
    }

    /**
     * What rp_ver.js posts of a saved RP.
     *
     * @param  array<string, mixed>  $rp  RpRepository::find()
     */
    public static function fromSaved(array $rp): self
    {
        return self::fromForm([
            'idcomp' => $rp['number'], 'numerocdp' => $rp['cdp'], 'vigencia' => $rp['fiscalYear'], 'fecha' => $rp['date'], 'tipomov' => $rp['movementType'],
            'tercero' => $rp['thirdParty'], 'ntercero' => $rp['thirdPartyName'], 'objeto' => $rp['purpose'], 'ncontrato' => $rp['contract'],
            'solicita' => $rp['requestedBy'], 'user' => $rp['user'], 'estadoc' => $rp['statusName'],
            'dsecPresupuestal' => array_map(fn (array $line): string => $line['budgetSection'].' - '.$line['budgetSectionName'], $rp['lines']),
            'dvigGasto' => array_map(fn (array $line): string => $line['expenseValidity'].' - '.$line['expenseValidityName'], $rp['lines']),
            'dmedioPago' => array_column($rp['lines'], 'paymentMethod'),
        ]);
    }

    /**
     * The RP's date as d/m/Y.
     */
    public function printedDate(): string
    {
        $time = strtotime($this->date);

        return $time === false ? $this->date : date('d/m/Y', $time);
    }

    /**
     * Whether the movement reverses the RP (401 total, 402 partial).
     */
    public function isReversal(): bool
    {
        return in_array($this->movementType, ['401', '402'], true);
    }

    public function isVoided(): bool
    {
        return $this->status === 'ANULADO';
    }
}

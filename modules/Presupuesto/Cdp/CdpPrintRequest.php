<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

/**
 * What the CDP screen (ccp-cdpVisualizar.php) posts to print a certificate:
 * the CDP and its movement, the fields shown on screen and the detail rows'
 * values, budget sections, expense validities and payment means.
 */
final readonly class CdpPrintRequest
{
    /** The movement that creates a CDP; any other is a reversal. */
    public const string CREATION = '201';

    /**
     * @param  list<string>  $lineValues  the detail rows' values, in screen order
     * @param  list<string>  $budgetSections  "code - name" of each row's budget section
     * @param  list<string>  $expenseValidities  "code - name" of each row's expense validity
     * @param  list<string>  $paymentMeans  each row's payment means
     */
    public function __construct(
        public string $number,
        public string $fiscalYear,
        public string $date,
        public string $movementType,
        public string $requestingArea = '',
        public string $purpose = '',
        public string $madeByLogin = '',
        public string $status = '',
        public array $lineValues = [],
        public array $budgetSections = [],
        public array $expenseValidities = [],
        public array $paymentMeans = [],
    ) {
    }

    /**
     * Reads the screen's form fields (idcomp, vigencia, fecha, tipomov,
     * solicita, objeto, user, estado, dvalor[], dsecPresupuestal[],
     * dvigGasto[], dmedioPago[]).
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
            number: (string) ($form['idcomp'] ?? 0),
            fiscalYear: (string) ($form['vigencia'] ?? ''),
            date: (string) ($form['fecha'] ?? date('Y-m-d')),
            movementType: (string) ($form['tipomov'] ?? ''),
            requestingArea: (string) ($form['solicita'] ?? ''),
            purpose: (string) ($form['objeto'] ?? ''),
            madeByLogin: (string) ($form['user'] ?? ''),
            status: (string) ($form['estado'] ?? ''),
            lineValues: $list('dvalor'),
            budgetSections: $list('dsecPresupuestal'),
            expenseValidities: $list('dvigGasto'),
            paymentMeans: $list('dmedioPago'),
        );
    }

    /**
     * What cdp_ver.js posts of a saved CDP.
     *
     * @param  array<string, mixed>  $cdp  CdpRepository::find()
     */
    public static function fromSaved(array $cdp): self
    {
        return self::fromForm([
            'idcomp' => $cdp['number'], 'vigencia' => $cdp['fiscalYear'], 'fecha' => $cdp['date'], 'tipomov' => $cdp['movementType'], 'solicita' => $cdp['requestedBy'],
            'objeto' => $cdp['purpose'], 'user' => $cdp['user'], 'estado' => $cdp['status'], 'dvalor' => array_column($cdp['lines'], 'value'),
            'dsecPresupuestal' => array_map(fn (array $line): string => $line['budgetSection'].' - '.$line['budgetSectionName'], $cdp['lines']),
            'dvigGasto' => array_map(fn (array $line): string => $line['expenseValidity'].' - '.$line['expenseValidityName'], $cdp['lines']),
            'dmedioPago' => array_column($cdp['lines'], 'paymentMethod'),
        ]);
    }

    /**
     * The CDP's date as d/m/Y.
     */
    public function printedDate(): string
    {
        return date('d/m/Y', strtotime($this->date));
    }

    /**
     * The CDP's expiry date, 120 days after its date, as d/m/Y.
     */
    public function expiryDate(): string
    {
        $date = \DateTime::createFromFormat('d/m/Y', $this->printedDate());
        $expiry = new \DateTime($date ? $date->format('Y-m-d') : date('Y-m-d'));

        return $expiry->modify('+120 days')->format('d/m/Y');
    }

    /**
     * Whether the movement reverses the CDP, whose printed values are then
     * the screen's instead of the stored ones.
     */
    public function isReversal(): bool
    {
        return in_array($this->movementType, ['401', '402'], true);
    }

    public function isCreation(): bool
    {
        return $this->movementType === self::CREATION;
    }

    public function isVoided(): bool
    {
        return $this->status === 'N';
    }
}

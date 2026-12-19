<?php

declare(strict_types=1);

namespace Modules\Contratacion\RegistroContrato;

/**
 * A contract registration as the create and edit screens post it, checked
 * as the legacy screen checked it before saving. Its fiscal year is the
 * year of its date.
 */
final readonly class RegistroContratoForm
{
    /** `tipo_documento`: a contract. */
    public const int CONTRACT = 1;

    /** `tipo_documento`: an administrative act. */
    public const int ADMINISTRATIVE_ACT = 2;

    public const string MISSING_DATA = 'Todos los campos con (*) son obligatorios.';

    /** The longest text each column takes. */
    private const array MAX_LENGTHS = [
        'objeto' => 800,
        'número de contrato' => 100,
        'código SECOP' => 100,
        'URL SECOP' => 255,
    ];

    /**
     * @param  string  $months  the term in months as typed (it may carry a fraction); '' when not given
     * @param  list<ItemContrato>  $items  free items, or warehouse articles when $goesToWarehouse
     */
    public function __construct(
        public string $date,
        public int $cdp,
        public string $purpose,
        public string $thirdParty,
        public int $governmentType = 1,
        public int $secopType = 4,
        public string $startDate = '',
        public bool $isAddition = false,
        public int $principalId = 0,
        public bool $isReserve = false,
        public int $documentType = 0,
        public int $contractType = 0,
        public string $contractNumber = '',
        public string $actNumber = '',
        public string $actDate = '',
        public string $bankAccount = '',
        public string $supervisor = '',
        public string $assignee = '',
        public float $value = 0.0,
        public string $months = '',
        public int $days = 0,
        public string $guarantees = '',
        public string $paymentTerms = '',
        public string $secopUrl = '',
        public string $secopCode = '',
        public bool $goesToWarehouse = false,
        public array $items = [],
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  date, start_date (Y-m-d), cdp, is_addition, principal_id,
     *                                       is_reserve, government_type, secop_type, document_type,
     *                                       contract_type, contract_number, act_number, act_date,
     *                                       purpose, third_party, bank_account, supervisor, assignee,
     *                                       value, months, days, guarantees (S/N), payment_terms,
     *                                       secop_url, secop_code, goes_to_warehouse (S/N),
     *                                       items (JSON list, see ItemContrato::fromInput())
     *
     * @throws InvalidRegistroContrato
     */
    public static function fromInput(array $input): self
    {
        $text = static fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
        $int = static fn (string $key): int => preg_match('/^\d+$/', $text($key)) === 1 ? (int) $text($key) : 0;
        $flag = static fn (string $key): bool => in_array($text($key), ['1', 'true', 'S'], true);
        $date = static fn (string $key): string => self::isDate($text($key)) ? $text($key) : '';

        $goesToWarehouse = $text('goes_to_warehouse') === 'S';
        $items = json_decode($text('items') !== '' ? $text('items') : '[]', true);
        if (! is_array($items) || ! array_is_list($items)) {
            throw new InvalidRegistroContrato('Los items del contrato no son válidos.');
        }

        $form = new self(
            date: $date('date'),
            cdp: $int('cdp'),
            purpose: $text('purpose'),
            thirdParty: $text('third_party'),
            governmentType: $int('government_type'),
            secopType: $int('secop_type'),
            startDate: $date('start_date'),
            isAddition: $flag('is_addition'),
            principalId: $int('principal_id'),
            isReserve: $flag('is_reserve'),
            documentType: $int('document_type'),
            contractType: $int('contract_type'),
            contractNumber: $text('contract_number'),
            actNumber: $text('act_number'),
            actDate: $date('act_date'),
            bankAccount: $text('bank_account'),
            supervisor: $text('supervisor'),
            assignee: $text('assignee'),
            value: is_numeric($text('value')) ? (float) $text('value') : 0.0,
            months: is_numeric($text('months')) ? $text('months') : '',
            days: $int('days'),
            guarantees: in_array($text('guarantees'), ['S', 'N'], true) ? $text('guarantees') : '',
            /* The legacy screen stored the payment terms as typed, spaces included. */
            paymentTerms: is_scalar($input['payment_terms'] ?? null) ? (string) $input['payment_terms'] : '',
            secopUrl: $text('secop_url'),
            secopCode: $text('secop_code'),
            goesToWarehouse: $goesToWarehouse,
            items: array_map(static fn (mixed $item): ItemContrato => ItemContrato::fromInput(is_array($item) ? $item : [], $goesToWarehouse), $items),
        );
        $form->check();

        return $form;
    }

    public function fiscalYear(): string
    {
        return substr($this->date, 0, 4);
    }

    /**
     * Whether the contract number and SECOP code are required and must be
     * unique in the fiscal year: a contract (not an act) that is not a
     * reserve; the uniqueness is not asked of an addition, which repeats
     * its principal's.
     */
    public function needsContractNumber(): bool
    {
        return $this->documentType !== self::ADMINISTRATIVE_ACT && ! $this->isReserve;
    }

    /**
     * The end date the term gives, null without a start date.
     */
    public function endDate(): ?string
    {
        return $this->startDate === '' ? null : PlazoContrato::endDate($this->startDate, (float) $this->months, $this->days);
    }

    public function itemsTotal(): float
    {
        return round(array_sum(array_map(static fn (ItemContrato $item): float => $item->total(), $this->items)), 2);
    }

    /**
     * @throws InvalidRegistroContrato
     */
    private function check(): void
    {
        if ($this->isAddition && $this->principalId === 0) {
            throw new InvalidRegistroContrato('Debe seleccionar el consecutivo principal.');
        }
        if ($this->needsContractNumber() && $this->contractNumber === '') {
            throw new InvalidRegistroContrato('El número de contrato no puede quedar vacío.');
        }
        if ($this->needsContractNumber() && $this->secopCode === '') {
            throw new InvalidRegistroContrato('El código SECOP no puede quedar vacío.');
        }
        if ($this->governmentType === 0) {
            throw new InvalidRegistroContrato('Debe seleccionar el tipo de contrato de gobernación.');
        }
        if ($this->secopType === 0) {
            throw new InvalidRegistroContrato('Debe seleccionar el tipo de contratación SECOP.');
        }
        if ($this->date === '' || $this->cdp === 0 || $this->purpose === '' || $this->thirdParty === '') {
            throw new InvalidRegistroContrato(self::MISSING_DATA);
        }
        $lengths = [
            'objeto' => $this->purpose,
            'número de contrato' => $this->contractNumber,
            'código SECOP' => $this->secopCode,
            'URL SECOP' => $this->secopUrl,
        ];
        foreach ($lengths as $field => $value) {
            if (mb_strlen($value) > self::MAX_LENGTHS[$field]) {
                throw new InvalidRegistroContrato('El campo '.$field.' no puede tener más de '.self::MAX_LENGTHS[$field].' caracteres.');
            }
        }
    }

    private static function isDate(string $value): bool
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value;
    }
}

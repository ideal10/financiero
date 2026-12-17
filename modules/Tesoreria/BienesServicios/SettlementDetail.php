<?php

declare(strict_types=1);

namespace Modules\Tesoreria\BienesServicios;

/**
 * A saved goods and services settlement as the Ver screen and its PDF show
 * it (see SettlementRepository::find()).
 */
final readonly class SettlementDetail
{
    /**
     * @param  bool  $showsCausation  what Causación contable shows: whether
     *                                the first line's income is taxed
     * @param  list<array{income_code: string, income_name: string, cost_center: string, source: string, value: float, vat: float, total: float}>  $lines
     * @param  list<SettlementWithholding>  $withholdings
     */
    public function __construct(
        public string $number,
        public string $date,
        public string $fiscalYear,
        public bool $showsCausation,
        public string $concept,
        public string $thirdParty,
        public string $thirdPartyName,
        public string $status,
        public array $lines,
        public array $withholdings,
    ) {
    }

    /**
     * The same settlement with other withholdings: the Ver screen let the
     * user add and remove withholdings, without saving them, and its PDF
     * printed the ones on the screen.
     *
     * @param  list<SettlementWithholding>  $withholdings
     */
    public function withWithholdings(array $withholdings): self
    {
        return new self($this->number, $this->date, $this->fiscalYear, $this->showsCausation, $this->concept, $this->thirdParty, $this->thirdPartyName, $this->status, $this->lines, $withholdings);
    }

    /**
     * The value with VAT of all the lines.
     */
    public function total(): float
    {
        return array_sum(array_column($this->lines, 'total'));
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
            'causation' => $this->showsCausation ? 'Si' : 'No',
            'concept' => $this->concept,
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'status' => $this->status,
            'lines' => $this->lines,
            'withholdings' => array_map(fn (SettlementWithholding $withholding): array => $withholding->toArray(), $this->withholdings),
            'total' => $this->total(),
        ];
    }
}

<?php

declare(strict_types=1);

namespace Modules\Tesoreria\OtrosTributos;

/**
 * An income code as Editar loads it: its header, its active price, its
 * active sources and the lines of its latest year (`vigencia`), the ones the
 * receipts are posted with.
 */
final readonly class IngresoDetalle
{
    /**
     * @param  int|null  $thirdParty  `is_tercero` as stored
     * @param  int|null  $affectsBudget  `is_cuenta` as stored (NULL and 0 load as 2, as the legacy form did)
     * @param  list<array{line: IngresoLinea, concept_name: string, account_name: string, classifier: string, classifier_name: string, source_name: string, section_name: string}>  $lines
     * @param  list<array{code: string, name: string}>  $sources
     */
    public function __construct(
        public string $code,
        public string $name,
        public string $type,
        public string $status,
        public ?int $thirdParty,
        public string $destination,
        public string $incomeType,
        public string $accounted,
        public ?int $affectsBudget,
        public string $price,
        public array $lines,
        public array $sources,
    ) {
    }

    /**
     * @return list<IngresoLinea>
     */
    public function lineValues(): array
    {
        return array_map(static fn (array $line): IngresoLinea => $line['line'], $this->lines);
    }

    /**
     * @return list<string>
     */
    public function sourceCodes(): array
    {
        return array_map(static fn (array $source): string => $source['code'], $this->sources);
    }

    /**
     * The `is_cuenta` value the form shows: NULL and 0 count as 2 (it affects the budget).
     */
    public function affectsBudgetValue(): int
    {
        return in_array($this->affectsBudget, [1, 2], true) ? $this->affectsBudget : 2;
    }

    /**
     * The stored code as the audit detail's header shows it, to compare with IngresoForm::auditHeader().
     *
     * @return array<string, string>
     */
    public function auditHeader(): array
    {
        return [
            'Nombre' => $this->name,
            'Tipo' => $this->type === IngresoForm::SIMPLE ? 'Simple' : 'Compuesto',
            'Terceros' => $this->thirdParty === 1 ? 'Si' : 'No',
            'Destino' => Ingreso::DESTINATIONS[$this->destination] ?? $this->destination,
            'Tipo ingreso' => IngresoForm::INCOME_TYPES[$this->incomeType] ?? $this->incomeType,
            'Contabilizar liquidación' => $this->accounted === 'S' ? 'Si' : 'No',
            'Afecta presupuesto' => $this->affectsBudgetValue() === 2 ? 'Si' : 'No',
            'Precio venta' => IngresoForm::priceLabel($this->price),
            'Fuentes' => implode(', ', $this->sourceCodes()),
        ];
    }

    /**
     * @return array{code: string, name: string, type: string, status: string, third_party: string, destination: string, income_type: string, accounted: string, affects_budget: string, price: string, lines: list<array<string, string>>, sources: list<array{code: string, name: string}>}
     */
    public function toArray(): array
    {
        return [
            'code' => $this->code,
            'name' => $this->name,
            'type' => $this->type,
            'status' => $this->status,
            'third_party' => in_array($this->thirdParty, [1, 2], true) ? (string) $this->thirdParty : '',
            'destination' => $this->destination,
            'income_type' => $this->incomeType,
            'accounted' => $this->accounted,
            'affects_budget' => (string) $this->affectsBudgetValue(),
            'price' => $this->price,
            'lines' => array_map(static fn (array $line): array => $line['line']->toArray() + [
                'concepto_nombre' => $line['concept_name'],
                'cuenta_nombre' => $line['account_name'],
                'clasificador' => $line['classifier'],
                'clasificadora_nombre' => $line['classifier_name'],
                'fuente_nombre' => $line['source_name'],
                'seccion_nombre' => $line['section_name'],
            ], $this->lines),
            'sources' => $this->sources,
        ];
    }
}

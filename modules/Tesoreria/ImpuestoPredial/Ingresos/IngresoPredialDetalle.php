<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ImpuestoPredial\Ingresos;

/**
 * A property tax income code as Editar loads it: its header and the lines
 * of its latest year (`vigencia`), the ones the accounting posts with.
 */
final readonly class IngresoPredialDetalle
{
    /**
     * @param  string  $year  the latest `vigencia` of its lines ('' when they have none)
     * @param  list<array{line: IngresoPredialLinea, concept_name: string, account_name: string}>  $lines
     */
    public function __construct(
        public string $code,
        public string $name,
        public string $status,
        public string $year,
        public array $lines,
    ) {
    }

    /**
     * @return list<IngresoPredialLinea>
     */
    public function lineValues(): array
    {
        return array_map(static fn (array $line): IngresoPredialLinea => $line['line'], $this->lines);
    }

    /**
     * @return array{code: string, name: string, status: string, year: string, locked: bool, lines: list<array{concepto: string, concepto_nombre: string, cuenta: string, cuenta_nombre: string, clasificadora: string, fuente: string, porcentaje: string}>}
     */
    public function toArray(): array
    {
        return [
            'code' => $this->code,
            'name' => $this->name,
            'status' => $this->status,
            'year' => $this->year,
            'locked' => IngresoPredial::isLockedCode($this->code),
            'lines' => array_map(static fn (array $line): array => [
                'concepto' => $line['line']->concept,
                'concepto_nombre' => $line['concept_name'],
                'cuenta' => $line['line']->budgetAccount,
                'cuenta_nombre' => $line['account_name'],
                'clasificadora' => $line['line']->classifierAccount,
                'fuente' => $line['line']->source,
                'porcentaje' => $line['line']->percentage,
            ], $this->lines),
        ];
    }
}

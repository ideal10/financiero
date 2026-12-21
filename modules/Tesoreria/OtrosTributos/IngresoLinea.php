<?php

declare(strict_types=1);

namespace Modules\Tesoreria\OtrosTributos;

/**
 * One accounting line of an income code (`tesoingresos_det`): which concept
 * it books, its percentage, and, when the code posts to the budget, under
 * which income budget account, classifier account, source and budget
 * section.
 *
 * ContabilizacionOtrosRecaudos and RecaudoRecorder post the receipts with
 * these lines (the code's latest `vigencia`): a budget line by percentage for
 * each line with an account, and the concept's accounts.
 */
final readonly class IngresoLinea
{
    /** The width of `tesoingresos_det.porcentaje` (varchar(5)). */
    public const int PERCENTAGE_LENGTH = 5;

    public function __construct(
        public string $concept,
        public string $percentage,
        public string $budgetAccount = '',
        public string $classifierAccount = '',
        public string $source = '',
        public string $section = '',
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  concepto, porcentaje, cuenta, clasificadora, fuente, seccion
     *
     * @throws InvalidIngreso when the concept is missing or the percentage is not a number above 0 of up to 5 characters
     */
    public static function fromInput(array $input): self
    {
        $text = static fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
        $line = new self($text('concepto'), $text('porcentaje'), $text('cuenta'), $text('clasificadora'), $text('fuente'), $text('seccion'));

        if ($line->concept === '') {
            throw new InvalidIngreso('Cada línea debe tener concepto contable.');
        }
        if (! is_numeric($line->percentage) || (float) $line->percentage <= 0 || strlen($line->percentage) > self::PERCENTAGE_LENGTH) {
            throw new InvalidIngreso('El porcentaje debe ser un número mayor que 0 de hasta 5 caracteres.');
        }

        return $line;
    }

    /**
     * @param  object|array<string, mixed>  $row  a `tesoingresos_det` row
     */
    public static function fromRow(object|array $row): self
    {
        $row = (object) $row;

        return new self(
            (string) $row->concepto,
            (string) $row->porcentaje,
            (string) $row->cuentapres,
            (string) $row->cuenta_clasificadora,
            (string) $row->fuente,
            (string) $row->seccion,
        );
    }

    /**
     * The same line without what only a code that posts to the budget keeps.
     */
    public function withoutBudget(): self
    {
        return new self($this->concept, $this->percentage, section: $this->section);
    }

    /**
     * The line as the audit detail's table shows it.
     *
     * @return list<string>
     */
    public function toAuditRow(): array
    {
        return [$this->concept, $this->budgetAccount, $this->classifierAccount, $this->source, $this->section, $this->percentage];
    }

    /**
     * @return array{concepto: string, porcentaje: string, cuenta: string, clasificadora: string, fuente: string, seccion: string}
     */
    public function toArray(): array
    {
        return [
            'concepto' => $this->concept,
            'porcentaje' => $this->percentage,
            'cuenta' => $this->budgetAccount,
            'clasificadora' => $this->classifierAccount,
            'fuente' => $this->source,
            'seccion' => $this->section,
        ];
    }
}

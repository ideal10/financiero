<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ImpuestoPredial\Ingresos;

/**
 * One accounting line of a property tax income code
 * (`tesoingresos_predial_det`): which concept it books, under which income
 * budget account, classifier account and source, and its percentage.
 *
 * These lines are what the property tax receipts AMS sends are posted with
 * (ContabilizacionReciboCaja::incomeConcepts() reads concept, budget account
 * and source of the code's latest year).
 */
final readonly class IngresoPredialLinea
{
    /** The width of `tesoingresos_predial_det.porcentaje` (varchar(5)). */
    public const int PERCENTAGE_LENGTH = 5;

    public function __construct(
        public string $concept,
        public string $budgetAccount,
        public string $classifierAccount,
        public string $source,
        public string $percentage,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  concepto, cuenta, clasificadora, fuente, porcentaje
     *
     * @throws InvalidIngresoPredial when the concept or the percentage is missing or the percentage is not a number
     */
    public static function fromInput(array $input): self
    {
        $text = static fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
        $line = new self($text('concepto'), $text('cuenta'), $text('clasificadora'), $text('fuente'), $text('porcentaje'));

        if ($line->concept === '' || $line->concept === '-1') {
            throw new InvalidIngresoPredial('Cada línea debe tener concepto contable.');
        }
        if (! is_numeric($line->percentage) || (float) $line->percentage < 0 || strlen($line->percentage) > self::PERCENTAGE_LENGTH) {
            throw new InvalidIngresoPredial('El porcentaje de cada línea debe ser un número de hasta 5 caracteres.');
        }

        return $line;
    }

    /**
     * @param  object|array<string, mixed>  $row  a `tesoingresos_predial_det` row
     */
    public static function fromRow(object|array $row): self
    {
        $row = (object) $row;

        return new self((string) $row->concepto, (string) $row->cuentapres, (string) $row->cuenta_clasificadora, (string) $row->fuente, (string) $row->porcentaje);
    }

    /**
     * The line as the audit detail's table shows it.
     *
     * @return list<string>
     */
    public function toAuditRow(): array
    {
        return [$this->concept, $this->budgetAccount, $this->classifierAccount, $this->source, $this->percentage];
    }
}

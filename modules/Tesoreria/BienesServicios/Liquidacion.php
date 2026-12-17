<?php

declare(strict_types=1);

namespace Modules\Tesoreria\BienesServicios;

/**
 * A goods and services settlement to save, as the Liquidar Bienes y Servicios
 * screen posts it: fecha (Y-m-d), vigencia, causacion (1 Si, 2 No), cc,
 * concepto, tercero, gravado (whether the last income looked up was taxed),
 * lineas and retenciones (JSON lists of LiquidacionLine::toArray() and
 * RetencionLiquidacion::toArray()).
 */
final readonly class Liquidacion
{
    public const string NO_CAUSATION = '2';

    /** The note the legacy screen put before the concept of a settlement without causation. */
    public const string NO_CAUSATION_NOTE = 'ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE - ';

    /**
     * @param  bool  $isTaxed  whether the last income looked up on the screen
     *                         was taxed: the legacy screen booked the VAT of
     *                         every line by it, not by each line's income
     * @param  list<LiquidacionLine>  $lines
     * @param  list<RetencionLiquidacion>  $withholdings
     */
    public function __construct(
        public string $date,
        public string $fiscalYear,
        public string $causation,
        public string $costCenter,
        public string $concept,
        public string $thirdParty,
        public bool $isTaxed,
        public array $lines,
        public array $withholdings,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws InvalidLiquidacion when the date or the lines are missing, as the screen checked
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null) ? (string) $input[$key] : '';
        $list = function (string $key) use ($input): array {
            $value = $input[$key] ?? [];
            $value = is_string($value) ? json_decode($value, true) : $value;

            return is_array($value) ? array_values(array_filter($value, 'is_array')) : [];
        };

        $date = trim($text('fecha'));
        $lines = array_map(LiquidacionLine::fromInput(...), $list('lineas'));
        if (! self::isDate($date) || $lines === []) {
            throw new InvalidLiquidacion('Faltan datos para completar el registro');
        }

        return new self(
            $date,
            trim($text('vigencia')),
            $text('causacion') === self::NO_CAUSATION ? self::NO_CAUSATION : '1',
            $text('cc'),
            $text('concepto'),
            $text('tercero'),
            $text('gravado') === 'S',
            $lines,
            array_map(RetencionLiquidacion::fromInput(...), $list('retenciones')),
        );
    }

    public function hasCausation(): bool
    {
        return $this->causation !== self::NO_CAUSATION;
    }

    /**
     * The concept as it is saved: in capitals (ASCII only, as strtoupper()
     * did) and, without causation, after the note that says so.
     */
    public function savedConcept(): string
    {
        return strtoupper(($this->hasCausation() ? '' : self::NO_CAUSATION_NOTE).$this->concept);
    }

    /**
     * The sum of the net values: the settlement's value and its voucher's
     * debits and credits.
     */
    public function netTotal(): float
    {
        return array_sum(array_map(fn (LiquidacionLine $line): float => $line->netValue, $this->lines));
    }

    private static function isDate(string $date): bool
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1 && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }
}

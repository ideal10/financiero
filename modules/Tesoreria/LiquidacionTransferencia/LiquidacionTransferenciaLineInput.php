<?php

declare(strict_types=1);

namespace Modules\Tesoreria\LiquidacionTransferencia;

/**
 * One income line as the user posted it: the codes of the income, budget
 * section and source and the value as typed. The names are read from the
 * database, never trusted from the browser.
 */
final readonly class LiquidacionTransferenciaLineInput
{
    public const string MISSING_INCOME = 'El ingreso de la línea %d es obligatorio.';

    public const string MISSING_SECTION = 'La sección presupuestal de la línea %d es obligatoria.';

    public const string INVALID_VALUE = 'El valor de la línea %d debe ser un número mayor a cero.';

    public function __construct(
        public string $income,
        public string $section,
        public string $source,
        public string $value,
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  ingreso, seccion, fuente, valor
     * @param  int  $position  the line's number in the list, from 1
     *
     * @throws InvalidLiquidacionTransferencia when the income, the section or the value is missing or wrong
     */
    public static function fromInput(array $input, int $position): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';

        $income = $text('ingreso');
        if ($income === '') {
            throw new InvalidLiquidacionTransferencia(sprintf(self::MISSING_INCOME, $position));
        }
        $section = $text('seccion');
        if ($section === '') {
            throw new InvalidLiquidacionTransferencia(sprintf(self::MISSING_SECTION, $position));
        }
        $value = $text('valor');
        if (preg_match('/^\d+(\.\d+)?$/', $value) !== 1 || (float) $value <= 0.0) {
            throw new InvalidLiquidacionTransferencia(sprintf(self::INVALID_VALUE, $position));
        }

        return new self($income, $section, $text('fuente'), $value);
    }
}

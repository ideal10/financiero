<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Superavit;

/**
 * A surplus as the Crear screen posts it: the date, the fiscal year, the
 * agreement whose income additions it collects, the concept and the values
 * typed over the additions' values (by `ccpet_adiciones.id_adicion`; a line
 * not typed keeps its addition's value).
 */
final readonly class Superavit
{
    public const string MISSING_DATA = 'Falta informacion para guardar.';

    public const string NEGATIVE = 'Valor digitado menor a 0, error de digitacion';

    public const string ABOVE_ADDITION = 'Valor digitado mayor al original, error digitacion';

    /**
     * @param  array<int, float>  $values  typed value by addition id
     */
    public function __construct(
        public string $date,
        public string $fiscalYear,
        public int $agreement,
        public string $concept,
        public array $values = [],
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  fecha (Y-m-d), vigencia, acuerdo, concepto, valores (JSON object id_adicion => valor)
     *
     * @throws InvalidSuperavit when a header field is missing or a value is not a number
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
        $date = $text('fecha');
        $fiscalYear = $text('vigencia');
        $agreement = $text('acuerdo');
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1 || preg_match('/^\d{4}$/', $fiscalYear) !== 1
            || preg_match('/^\d+$/', $agreement) !== 1 || $text('concepto') === '') {
            throw new InvalidSuperavit(self::MISSING_DATA);
        }

        $values = [];
        $posted = json_decode(is_string($input['valores'] ?? null) ? $input['valores'] : '{}', true);
        foreach (is_array($posted) ? $posted : [] as $id => $value) {
            if (! is_numeric($value)) {
                throw new InvalidSuperavit(self::NEGATIVE);
            }
            $values[(int) $id] = (float) $value;
        }

        // The legacy screen saved the concept as typed (it only lost what followed a comma).
        return new self($date, $fiscalYear, (int) $agreement, (string) $input['concepto'], $values);
    }

    /**
     * The value the line is saved with: the one typed, or the addition's.
     *
     * @throws InvalidSuperavit when it is negative or above the addition's
     */
    public function valueOf(AdicionIngreso $line): float
    {
        if (! array_key_exists($line->id, $this->values)) {
            return $line->value;
        }

        return self::checkedValue($this->values[$line->id], $line->value);
    }

    /**
     * A line value checked as the legacy screen did: the whole parts
     * (parseInt) are compared, so 100.9 passes over a ceiling of 100.
     *
     * @throws InvalidSuperavit when it is negative or above the ceiling
     */
    public static function checkedValue(float $value, float $ceiling): float
    {
        if ((int) $value < 0) {
            throw new InvalidSuperavit(self::NEGATIVE);
        }
        if ((int) $value > (int) $ceiling) {
            throw new InvalidSuperavit(self::ABOVE_ADDITION);
        }

        return $value;
    }
}

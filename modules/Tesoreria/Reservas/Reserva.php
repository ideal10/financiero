<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Reservas;

/**
 * A reserve collection as the Crear screen posts it: the date, the fiscal
 * year, the agreement whose income additions it collects, the concept and
 * the values typed over the additions' values (by
 * `ccpet_adiciones.id_adicion`; a line not typed keeps its addition's value).
 */
final readonly class Reserva
{
    public const string MISSING_DATA = 'Falta información para guardar. Verifique que todos los campos estén diligenciados.';

    public const string NEGATIVE = 'Valor digitado menor a 0, error digitacion';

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
     * @throws InvalidReserva when a header field is missing or a value is not a number
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
        $date = $text('fecha');
        $fiscalYear = $text('vigencia');
        $agreement = $text('acuerdo');
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1 || preg_match('/^\d{4}$/', $fiscalYear) !== 1
            || preg_match('/^\d+$/', $agreement) !== 1 || $text('concepto') === '') {
            throw new InvalidReserva(self::MISSING_DATA);
        }

        return new self($date, $fiscalYear, (int) $agreement, (string) $input['concepto'], self::postedValues($input));
    }

    /**
     * The value the line is saved with: the one typed, or the addition's.
     *
     * @throws InvalidReserva when it is negative or above the addition's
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
     * @throws InvalidReserva when it is negative or above the ceiling
     */
    public static function checkedValue(float $value, float $ceiling): float
    {
        if ((int) $value < 0) {
            throw new InvalidReserva(self::NEGATIVE);
        }
        if ((int) $value > (int) $ceiling) {
            throw new InvalidReserva(self::ABOVE_ADDITION);
        }

        return $value;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<int, float>
     *
     * @throws InvalidReserva when a value is not a number
     */
    public static function postedValues(array $input): array
    {
        $values = [];
        $posted = json_decode(is_string($input['valores'] ?? null) ? $input['valores'] : '{}', true);
        foreach (is_array($posted) ? $posted : [] as $id => $value) {
            if (! is_numeric($value)) {
                throw new InvalidReserva(self::NEGATIVE);
            }
            $values[(int) $id] = (float) $value;
        }

        return $values;
    }
}

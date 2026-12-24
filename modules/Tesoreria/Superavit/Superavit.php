<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Superavit;

/**
 * Un superávit como lo envía Crear: la fecha, el acto cuyos ingresos recauda,
 * el concepto y los valores escritos (por `ccpet_adiciones.id_adicion`; un
 * ingreso sin valor escrito recauda todo lo que le falta). La vigencia es la
 * del acto.
 */
final readonly class Superavit
{
    /** Lo que cabe en `tesosuperavit.concepto`. */
    public const int CONCEPT_LENGTH = 200;

    public const string MISSING_DATA = 'Falta información para guardar: la fecha, el acto administrativo y el concepto son obligatorios.';

    public const string LONG_CONCEPT = 'El concepto no puede tener más de 200 caracteres.';

    public const string NEGATIVE = 'Hay un valor que no es un número o es menor que 0.';

    public const string ABOVE_ADDITION = 'Hay un valor mayor que lo que falta por recaudar de su ingreso.';

    /**
     * @param  array<int, float>  $values  el valor escrito, por id de la adición
     */
    public function __construct(
        public string $date,
        public int $agreement,
        public string $concept,
        public array $values = [],
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  fecha (Y-m-d), acuerdo, concepto, valores (JSON id_adicion => valor)
     *
     * @throws InvalidSuperavit si falta un dato o un valor no es un número
     */
    public static function fromInput(array $input): self
    {
        $agreement = self::text($input, 'acuerdo');
        if (! ctype_digit($agreement)) {
            throw new InvalidSuperavit(self::MISSING_DATA);
        }

        return new self(self::date($input), (int) $agreement, self::concept($input), self::values($input));
    }

    /**
     * El valor con que se guarda el ingreso.
     *
     * @throws InvalidSuperavit si es negativo o mayor que lo que falta
     */
    public function valueOf(AdicionIngreso $line): float
    {
        return isset($this->values[$line->id]) ? self::checkedValue($this->values[$line->id], $line->pending()) : $line->pending();
    }

    /**
     * @throws InvalidSuperavit si es negativo o pasa del tope
     */
    public static function checkedValue(float $value, float $ceiling): float
    {
        $value = round($value, 2);
        if ($value < 0) {
            throw new InvalidSuperavit(self::NEGATIVE);
        }
        if ($value > round($ceiling, 2)) {
            throw new InvalidSuperavit(self::ABOVE_ADDITION);
        }

        return $value;
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public static function date(array $input): string
    {
        $date = self::text($input, 'fecha');
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) !== 1 || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            throw new InvalidSuperavit(self::MISSING_DATA);
        }

        return $date;
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public static function concept(array $input): string
    {
        $concept = self::text($input, 'concepto');
        if ($concept === '') {
            throw new InvalidSuperavit(self::MISSING_DATA);
        }
        if (mb_strlen($concept) > self::CONCEPT_LENGTH) {
            throw new InvalidSuperavit(self::LONG_CONCEPT);
        }

        return $concept;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<int, float>
     */
    public static function values(array $input): array
    {
        $values = [];
        $posted = json_decode(self::text($input, 'valores') ?: '{}', true);
        foreach (is_array($posted) ? $posted : [] as $id => $value) {
            if (! is_numeric($value)) {
                throw new InvalidSuperavit(self::NEGATIVE);
            }
            $values[(int) $id] = (float) $value;
        }

        return $values;
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public static function text(array $input, string $key): string
    {
        return is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
    }
}

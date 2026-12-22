<?php

declare(strict_types=1);

namespace Modules\Almacen\Adquisiciones;

use DateTimeImmutable;

/**
 * One plan entry as the create and view screens post it: the line of a bulk
 * load, so both follow the same rules, plus the two dates its file lacks.
 */
final readonly class DatosPaa
{
    /**
     * @param  string  $registeredOn  Y-m-d
     * @param  string  $startDate  Y-m-d, the estimated start
     */
    public function __construct(
        public string $registeredOn,
        public string $startDate,
        public LineaPaa $line,
    ) {
    }

    /**
     * Reads registered_on, start_date, responsible_name,
     * responsible_position and the keys of LineaPaa::toArray().
     *
     * @param  array<array-key, mixed>  $input
     */
    public static function fromInput(array $input): self
    {
        $text = static fn (string $key): string => is_scalar($input[$key] ?? null) ? TextoPaa::line((string) $input[$key]) : '';
        $startDate = $text('start_date');

        return new self($text('registered_on'), $startDate, LineaPaa::fromInput([
            ...$input,
            'month' => self::isDate($startDate) ? (string) (int) substr($startDate, 5, 2) : '',
            'month_text' => '',
            'responsible' => self::joinResponsible($text('responsible_name'), $text('responsible_position')),
        ]));
    }

    /**
     * `contacto_respon` keeps the name and the position in one text,
     * "NAME-POSITION".
     */
    public static function joinResponsible(string $name, string $position): string
    {
        return $position === '' ? $name : $name.'-'.$position;
    }

    /**
     * The name and the position of a `contacto_respon`: what goes before and
     * after its first hyphen. The legacy form lost what followed a second one.
     *
     * @return array{name: string, position: string}
     */
    public static function splitResponsible(string $responsible): array
    {
        $parts = array_map(trim(...), explode('-', $responsible, 2));

        return ['name' => $parts[0], 'position' => $parts[1] ?? ''];
    }

    /**
     * @throws InvalidPaa with the first thing to correct
     */
    public function assertValid(CarguePaaValidator $validator): void
    {
        if (! self::isDate($this->registeredOn)) {
            throw new InvalidPaa('La fecha de creación no es válida.');
        }
        if (! self::isDate($this->startDate)) {
            throw new InvalidPaa('La fecha estimada de inicio no es válida.');
        }

        $errors = $validator->errors($this->line);
        if ($errors !== []) {
            throw new InvalidPaa(reset($errors), array_keys($errors) === ['existing']);
        }
    }

    private static function isDate(string $date): bool
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }
}

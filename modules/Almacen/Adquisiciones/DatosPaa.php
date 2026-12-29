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
    /** An email address, with the label before it. */
    private const string EMAIL = '/(?:\b(?:correo(?: electr[oó]nico)?|e-?mail)\b[\s.:]*)?[^\s\/,;:|()<>]+@[^\s\/,;|()<>]+/iu';

    /** A phone number of seven digits or more, however it is grouped, with its label and extension. */
    private const string PHONE = '/(?:\b(?:tel(?:[eé]fono)?s?|cel(?:ular)?|m[oó]vil|whatsapp)\b[\s.:]*)?[+(]*\d(?:[ .()-]*\d){6,}(?:\s*ext(?:ensi[oó]n)?\b[\s.:]*\d+)?/iu';

    /** The words a position starts with, as TextoPaa::key() reads them. */
    private const string POSITIONS = '/^(SUB)?(SECRETARI[OA]|DIRECTORA?|GERENTE)$|^(ALCALDE(SA)?|JEFE|COORDINADORA?|PROFESIONAL|TESORER[OA]|ALMACENISTA|ASESORA?|PERSONER[OA]|COMISARI[OA]|INSPECTORA?|TECNIC[OA]|AUXILIAR|CONTADORA?|ADMINISTRADORA?|SUPERVISORA?|LIDER|ENCARGAD[OA])$/';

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
     * The contact cell of a plan sheet as `contacto_respon` keeps it: only
     * the name and the position, without the email addresses and phone numbers
     * the official format also asks for. It has one column for all, and each
     * entity separates them its own way: a slash, a hyphen, a line break, a
     * run of spaces, or nothing. In that last case the position starts at the
     * first word that names one; when there is none, all of it is the name.
     */
    public static function readResponsible(string $cell): string
    {
        // A line break in their place: what they were between stays apart.
        $cell = self::trimSeparators((string) preg_replace([self::EMAIL, self::PHONE], "\n", str_replace("\u{A0}", ' ', $cell)));
        foreach (['/\//', '/-/', '/\R|\s{3,}/'] as $separator) {
            $parts = preg_split($separator, $cell, 2) ?: [];
            if (count($parts) === 2) {
                return self::joinResponsible(self::trimSeparators($parts[0]), self::trimSeparators($parts[1]));
            }
        }

        $words = explode(' ', TextoPaa::line($cell));
        foreach ($words as $index => $word) {
            if ($index > 0 && preg_match(self::POSITIONS, TextoPaa::key($word)) === 1) {
                return self::joinResponsible(implode(' ', array_slice($words, 0, $index)), implode(' ', array_slice($words, $index)));
            }
        }

        return implode(' ', $words);
    }

    private static function trimSeparators(string $text): string
    {
        return trim($text, " \t\r\n-/,;:|");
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

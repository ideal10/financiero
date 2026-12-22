<?php

declare(strict_types=1);

namespace Modules\Almacen\Adquisiciones;

/**
 * What is wrong with each line of a bulk load, by the field to correct. The
 * screen asks it again after every correction and PaaRecorder before saving,
 * so both follow the same rules.
 */
final readonly class CarguePaaValidator
{
    public const int DESCRIPTION_LENGTH = 800;

    public const int RESPONSIBLE_LENGTH = 255;

    /** @var array<string, string> the number of each existing line, by LineaPaa::identity() */
    private array $existingByIdentity;

    /** @var array<string, array{number: string, description: string, total: float}> the existing lines by description */
    private array $existingByDescription;

    /**
     * @param  list<string>  $methods  the codes of the procurement methods
     * @param  list<string>  $sources  the codes of the funding sources
     * @param  array<string, true>  $products  the UNSPSC codes that exist, by code
     * @param  list<array{number: string, description: string, total: float}>  $existing  the lines the year already has
     */
    public function __construct(private array $methods, private array $sources, private array $products, array $existing)
    {
        $byIdentity = [];
        $byDescription = [];
        foreach ($existing as $entry) {
            $byIdentity[LineaPaa::identity($entry['description'], $entry['total'])] ??= $entry['number'];
            $byDescription[TextoPaa::key($entry['description'])] ??= $entry;
        }
        $this->existingByIdentity = $byIdentity;
        $this->existingByDescription = $byDescription;
    }

    /**
     * The errors of a line by field: codes, description, month, duration,
     * method, source, total, current_year, future, responsible and
     * existing. Empty when it can be saved.
     *
     * @return array<string, string>
     */
    public function errors(LineaPaa $line): array
    {
        return array_filter([
            'codes' => $this->codes($line->codes),
            'description' => self::length($line->description, 'La descripción', self::DESCRIPTION_LENGTH),
            'month' => $line->month >= 1 && $line->month <= 12 ? '' : self::unknown('el mes', $line->monthText),
            'duration' => $line->months + $line->days > 0 ? '' : self::unknown('la duración', $line->durationText),
            'method' => in_array($line->method, $this->methods, true) ? '' : self::unknown('la modalidad', $line->methodText),
            'source' => in_array($line->source, $this->sources, true) ? '' : self::unknown('la fuente', $line->sourceText),
            'total' => $line->total !== null && $line->total > 0 ? '' : 'El valor total estimado debe ser un número mayor que cero.',
            'current_year' => self::currentYear($line),
            'future' => self::future($line),
            'responsible' => self::length($line->responsible, 'El responsable', self::RESPONSIBLE_LENGTH),
            'existing' => $this->existing($line),
        ], static fn (string $error): bool => $error !== '');
    }

    /**
     * The number of the plan entry with the line's description and value,
     * or null.
     */
    public function existingNumber(LineaPaa $line): ?string
    {
        return $this->existingByIdentity[LineaPaa::identity($line->description, $line->total)] ?? null;
    }

    /**
     * Something to look at that does not stop the load, or ''.
     */
    public function warning(LineaPaa $line): string
    {
        if ($line->description === '' || $this->existingNumber($line) !== null) {
            return '';
        }
        $entry = $this->existingByDescription[TextoPaa::key($line->description)] ?? null;

        return $entry === null ? '' : "El PAA {$entry['number']} de la vigencia tiene la misma descripción con otro valor ($".number_format($entry['total'], 2, ',', '.').').';
    }

    /**
     * @param  list<string>  $codes
     */
    private function codes(array $codes): string
    {
        if ($codes === []) {
            return 'Escriba por lo menos un código UNSPSC.';
        }
        $invalid = array_filter($codes, static fn (string $code): bool => preg_match('/^\d{8}$/', $code) !== 1);
        if ($invalid !== []) {
            return 'Deben tener 8 dígitos: '.implode(', ', $invalid).'.';
        }
        $missing = array_filter($codes, fn (string $code): bool => ! isset($this->products[$code]));
        if ($missing !== []) {
            return 'No existen en el catálogo: '.implode(', ', $missing).'.';
        }

        return '';
    }

    private static function length(string $value, string $field, int $limit): string
    {
        return match (true) {
            $value === '' => "{$field} no puede estar en blanco.",
            mb_strlen($value) > $limit => "{$field} tiene ".mb_strlen($value)." caracteres; el máximo es {$limit}.",
            default => '',
        };
    }

    private static function unknown(string $field, string $text): string
    {
        return $text === '' ? "Falta {$field}." : "No se reconoce {$field} «{$text}».";
    }

    private static function currentYear(LineaPaa $line): string
    {
        return match (true) {
            $line->currentYear === null || $line->currentYear <= 0 => 'El valor en la vigencia debe ser un número mayor que cero.',
            $line->total !== null && $line->currentYear > $line->total => 'El valor en la vigencia no puede ser mayor que el valor total.',
            default => '',
        };
    }

    private static function future(LineaPaa $line): string
    {
        $isRequired = $line->futureYears === 'Si';

        return match (true) {
            ! in_array($line->futureYears, LineaPaa::FUTURE_YEARS, true) => 'Indique si requiere vigencias futuras.',
            ! in_array($line->futureStatus, LineaPaa::FUTURE_STATUSES, true) => 'Elija el estado de las vigencias futuras.',
            $isRequired && $line->futureStatus === LineaPaa::FUTURE_NOT_APPLICABLE => 'Si requiere vigencias futuras, el estado no puede ser NA.',
            ! $isRequired && $line->futureStatus !== LineaPaa::FUTURE_NOT_APPLICABLE => 'Si no requiere vigencias futuras, el estado debe ser NA.',
            default => '',
        };
    }

    private function existing(LineaPaa $line): string
    {
        $number = $line->acceptsExisting ? null : $this->existingNumber($line);

        return $number === null ? '' : "Ya existe en la vigencia con el PAA {$number}.";
    }
}

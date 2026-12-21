<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoTransferenciaSgr;

use DateTimeImmutable;

/**
 * What the user typed to save an SGR transfer collection: date, concept,
 * destination (N, D or M), the bank account it was collected in (its
 * number at the bank), the cost center, the contributor, the income lines
 * (a payment source of `tesomediodepago` and a value) and the discounts of
 * the "Retención ingresos propios" tab (a withholding of `tesoretenciones`
 * and a value). Everything else (accounts, names) the server reads.
 *
 * Kept from teso-recaudotransferenciasgr.php, each with a test: a municipal
 * (M) collection needs discounts whose total equals the collection's, both
 * compared without their decimals as parseInt() did; a national or
 * departmental one may have discounts or not, and any total.
 *
 * Fixed on purpose (docs/es/tesoreria/recaudo-transferencia-sgr.md): the legacy page
 * saved a collection without income lines (value 0) and without a
 * contributor, and accepted discounts of 0; the destination, which it
 * required to add a line, is required to save.
 */
final readonly class NuevoRecaudoSgr
{
    public const array DESTINATIONS = ['N' => 'Nacional', 'D' => 'Departamental', 'M' => 'Municipal'];

    public const string MISSING_DATA = 'Faltan datos para completar el registro.';

    public const string NO_LINES = 'Agregue por lo menos un ingreso al recaudo.';

    public const string INVALID_VALUE = 'El valor de cada ingreso y de cada retención debe ser mayor a cero.';

    public const string CONCEPT_TOO_LONG = 'El concepto no puede tener más de 200 caracteres.';

    public const string NO_DISCOUNTS = 'Faltan agregar retencion ingresos propios';

    public const string TOTALS_DIFFER = 'El valor del recaudo y el total de retenciones ingresos no coinciden.';

    /**
     * @param  list<array{source: string, value: float}>  $lines
     * @param  list<array{withholding: string, value: float}>  $discounts
     */
    public function __construct(
        public string $date,
        public string $concept,
        public string $destination,
        public string $bankAccount,
        public string $costCenter,
        public string $thirdParty,
        public array $lines,
        public array $discounts = [],
    ) {
    }

    /**
     * Reads fecha (Y-m-d), concepto, destino, cuenta_bancaria, centro_costo,
     * tercero, ingresos (JSON list of {fuente, valor}) and retenciones (JSON
     * list of {retencion, valor}).
     *
     * @param  array<array-key, mixed>  $input
     *
     * @throws InvalidRecaudoSgr
     */
    public static function fromInput(array $input): self
    {
        $text = fn (mixed $value): string => is_scalar($value) ? trim((string) $value) : '';
        $date = $text($input['fecha'] ?? null);
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $record = new self(
            $parsed !== false && $parsed->format('Y-m-d') === $date ? $date : '',
            $text($input['concepto'] ?? null),
            $text($input['destino'] ?? null),
            $text($input['cuenta_bancaria'] ?? null),
            $text($input['centro_costo'] ?? null),
            $text($input['tercero'] ?? null),
            self::rows($input['ingresos'] ?? null, 'fuente', 'source'),
            self::rows($input['retenciones'] ?? null, 'retencion', 'withholding'),
        );
        $record->assertValid();

        return $record;
    }

    /**
     * @throws InvalidRecaudoSgr
     */
    public function assertValid(): void
    {
        if (in_array('', [$this->date, $this->concept, $this->bankAccount, $this->costCenter, $this->thirdParty], true) || ! isset(self::DESTINATIONS[$this->destination])) {
            throw new InvalidRecaudoSgr(self::MISSING_DATA);
        }
        if (mb_strlen($this->concept) > 200) {
            throw new InvalidRecaudoSgr(self::CONCEPT_TOO_LONG);
        }
        if ($this->lines === []) {
            throw new InvalidRecaudoSgr(self::NO_LINES);
        }
        foreach ([...$this->lines, ...$this->discounts] as $row) {
            if (! ($row['value'] > 0)) {
                throw new InvalidRecaudoSgr(self::INVALID_VALUE);
            }
        }
        if ($this->destination === 'M') {
            if ($this->discounts === []) {
                throw new InvalidRecaudoSgr(self::NO_DISCOUNTS);
            }
            // parseInt() of both totals: the decimals do not count.
            if ((int) $this->total() !== (int) $this->discountsTotal()) {
                throw new InvalidRecaudoSgr(self::TOTALS_DIFFER);
            }
        }
    }

    public function total(): float
    {
        return round(array_sum(array_column($this->lines, 'value')), 2);
    }

    public function discountsTotal(): float
    {
        return round(array_sum(array_column($this->discounts, 'value')), 2);
    }

    /**
     * The concept as stored: strtoupper(), which only changes ASCII letters.
     */
    public function storedConcept(): string
    {
        return strtoupper($this->concept);
    }

    /**
     * @return list<array<string, string|float>>
     *
     * @throws InvalidRecaudoSgr
     */
    private static function rows(mixed $json, string $codeKey, string $field): array
    {
        if ($json === null || $json === '') {
            return [];
        }
        $rows = is_string($json) ? json_decode($json, true) : null;
        if (! is_array($rows)) {
            throw new InvalidRecaudoSgr(self::MISSING_DATA);
        }
        $list = [];
        foreach ($rows as $row) {
            $row = is_array($row) ? $row : [];
            $code = is_scalar($row[$codeKey] ?? null) ? trim((string) $row[$codeKey]) : '';
            $value = is_scalar($row['valor'] ?? null) ? trim((string) $row['valor']) : '';
            if ($code === '' || ! is_numeric($value)) {
                throw new InvalidRecaudoSgr(self::MISSING_DATA);
            }
            $list[] = [$field => $code, 'value' => round((float) $value, 2)];
        }

        return $list;
    }
}

<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoTransferenciaSgr;

use DateTimeImmutable;

/**
 * Lo que se escribe para guardar un recaudo por transferencia SGR: fecha,
 * concepto, destino (N, D o M), la cuenta bancaria en que entró (su cuenta
 * contable, que no se repite), el centro de costo, el contribuyente, los
 * ingresos (una fuente de `tesomediodepago` y un valor) y las retenciones de
 * ingresos propios (una de `tesoretenciones` y un valor). Las cuentas y los
 * nombres los lee el servidor.
 *
 * Se conserva a propósito, cada cosa con su prueba: un recaudo municipal (M)
 * necesita retenciones que sumen lo mismo que él, comparados sin decimales
 * como hacía parseInt(); uno nacional o departamental puede llevarlas o no, por
 * cualquier total.
 *
 * Cambia a propósito (docs/es/tesoreria/recaudo-transferencia-sgr.md): la
 * página vieja guardaba recaudos sin ingresos (valor 0) y sin contribuyente, y
 * aceptaba retenciones en 0.
 */
final readonly class NuevoRecaudoSgr
{
    public const array DESTINATIONS = ['N' => 'Nacional', 'D' => 'Departamental', 'M' => 'Municipal'];

    public const string MISSING_DATA = 'Faltan datos para completar el registro.';

    public const string NO_LINES = 'Agregue por lo menos un ingreso al recaudo.';

    public const string INVALID_VALUE = 'El valor de cada ingreso y de cada retención debe ser mayor a cero.';

    public const string CONCEPT_TOO_LONG = 'El concepto no puede tener más de 200 caracteres.';

    public const string NO_DISCOUNTS = 'Un recaudo municipal debe llevar sus retenciones de ingresos propios.';

    public const string TOTALS_DIFFER = 'En un recaudo municipal, las retenciones deben sumar lo mismo que el recaudo.';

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
     * Lee fecha (Y-m-d), concepto, destino, cuenta (la contable del banco),
     * centro_costo, tercero, ingresos (lista JSON de {fuente, valor}) y
     * retenciones (lista JSON de {retencion, valor}).
     *
     * @param  array<array-key, mixed>  $input
     *
     * @throws InvalidRecaudoSgr
     */
    public static function fromInput(array $input): self
    {
        $record = self::draft($input);
        $record->assertValid();

        return $record;
    }

    /**
     * Lo mismo a medio llenar, para la vista previa: solo rechaza las listas
     * que no se pueden leer.
     *
     * @param  array<array-key, mixed>  $input
     *
     * @throws InvalidRecaudoSgr
     */
    public static function draft(array $input): self
    {
        $text = fn (mixed $value): string => is_scalar($value) ? trim((string) $value) : '';
        $date = $text($input['fecha'] ?? null);
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return new self(
            $parsed !== false && $parsed->format('Y-m-d') === $date ? $date : '',
            $text($input['concepto'] ?? null),
            $text($input['destino'] ?? null),
            $text($input['cuenta'] ?? null),
            $text($input['centro_costo'] ?? null),
            $text($input['tercero'] ?? null),
            self::rows($input['ingresos'] ?? null, 'fuente', 'source'),
            self::rows($input['retenciones'] ?? null, 'retencion', 'withholding'),
        );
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
            // parseInt() de los dos totales: los decimales no cuentan.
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
     * El concepto como se guarda: strtoupper() solo cambia las letras sin tilde.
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

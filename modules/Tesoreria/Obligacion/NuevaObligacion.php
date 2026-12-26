<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Obligacion;

/**
 * Una obligación por guardar, al crear o al editar, como la envía la pantalla:
 * fecha (Y-m-d), rp, tercero, concepto, iva, cuenta_iva (la del IVA descontable;
 * vacía si no aplica), pago_anterior (lo pagado en otra vigencia que también es
 * base de las retenciones), anticipo y comision ('1' o vacío) y, en JSON:
 *
 * - rubros: {linea (el id del rubro en el RP), valor, debito, credito};
 * - retenciones: {id, base, valor}, con base y valor vacíos si son los calculados;
 * - pagos: {orden, valor}, lo que se amortiza de cada obligación anterior.
 *
 * Los rubros, sus saldos, los porcentajes y las cuentas que se pueden usar los
 * lee el servidor (ObligacionRecorder).
 */
final readonly class NuevaObligacion
{
    public const string INVALID_DATE = 'Escriba una fecha válida.';

    public const string NO_RP = 'Elija el RP que se va a obligar.';

    public const string NO_THIRD_PARTY = 'Elija el tercero.';

    public const string NO_CONCEPT = 'Escriba el concepto de la obligación.';

    public const string NO_VAT = 'Escriba el IVA de la obligación, o 0 si no lleva.';

    public const string NO_LINES = 'Escriba el valor de al menos un rubro.';

    public const string INVALID_AMOUNT = 'Los valores deben ser números mayores o iguales a cero.';

    public const string REPEATED = 'Un rubro, una retención o un pago anterior está repetido.';

    /** El tamaño de la columna: la base cortaba lo que sobrara, sin avisar. */
    public const int CONCEPT_LENGTH = 300;

    /**
     * @param  list<array{line: int, value: float, debit: string, credit: string}>  $lines  solo las que tienen valor
     * @param  list<array{id: string, base: ?float, value: ?float}>  $withholdings  base y value en null si son los calculados
     * @param  list<array{order: int, value: float}>  $amortizations
     */
    public function __construct(
        public string $date,
        public int $rp,
        public string $thirdParty,
        public string $concept,
        public float $vat,
        public string $vatAccount,
        public float $paidBefore,
        public bool $isAdvance,
        public bool $isCommission,
        public array $lines,
        public array $withholdings = [],
        public array $amortizations = [],
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input
     *
     * @throws InvalidObligacion si falta algo o no sirve
     */
    public static function fromInput(array $input): self
    {
        $order = self::draft($input);
        foreach ([
            self::NO_RP => $order->rp <= 0,
            self::NO_THIRD_PARTY => $order->thirdParty === '',
            self::NO_CONCEPT => $order->concept === '',
            self::NO_LINES => $order->lines === [],
            // Vacío no es cero: quien obliga responde por decir que no lleva IVA.
            self::NO_VAT => self::amount($input['iva'] ?? null) === null,
        ] as $message => $isMissing) {
            if ($isMissing) {
                throw new InvalidObligacion($message);
            }
        }

        return $order;
    }

    /**
     * Lo que se lleva escrito, para la vista previa: el RP, el tercero, el
     * concepto y los rubros pueden faltar todavía.
     *
     * @param  array<array-key, mixed>  $input
     *
     * @throws InvalidObligacion si la fecha, el concepto o un valor no sirven
     */
    public static function draft(array $input): self
    {
        $date = self::text($input['fecha'] ?? null);
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $date, $parts) !== 1 || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            throw new InvalidObligacion(self::INVALID_DATE);
        }
        // El concepto se escribe en un cuadro de varios renglones; se guarda en uno.
        $concept = (string) preg_replace('/\s*[\r\n]+\s*/', ' ', self::text($input['concepto'] ?? null));
        if (mb_strlen($concept) > self::CONCEPT_LENGTH) {
            throw new InvalidObligacion('El concepto no puede pasar de '.self::CONCEPT_LENGTH.' caracteres.');
        }

        $lines = array_map(static fn (array $row): array => [
            'line' => (int) self::text($row['linea'] ?? null),
            'value' => self::amount($row['valor'] ?? null) ?? 0.0,
            'debit' => self::text($row['debito'] ?? null),
            'credit' => self::text($row['credito'] ?? null),
        ], self::rows($input['rubros'] ?? null));
        $withholdings = array_map(static fn (array $row): array => [
            'id' => self::text($row['id'] ?? null),
            'base' => self::amount($row['base'] ?? null),
            'value' => self::amount($row['valor'] ?? null),
        ], self::rows($input['retenciones'] ?? null));
        $amortizations = array_map(static fn (array $row): array => [
            'order' => (int) self::text($row['orden'] ?? null),
            'value' => self::amount($row['valor'] ?? null) ?? 0.0,
        ], self::rows($input['pagos'] ?? null));
        foreach ([array_column($lines, 'line'), array_column($withholdings, 'id'), array_column($amortizations, 'order')] as $keys) {
            if (count(array_unique($keys)) !== count($keys)) {
                throw new InvalidObligacion(self::REPEATED);
            }
        }

        $hasValue = static fn (array $row): bool => $row['value'] > 0;

        return new self(
            $date,
            (int) self::text($input['rp'] ?? null),
            self::text($input['tercero'] ?? null),
            $concept,
            self::amount($input['iva'] ?? null) ?? 0.0,
            self::text($input['cuenta_iva'] ?? null),
            self::amount($input['pago_anterior'] ?? null) ?? 0.0,
            self::text($input['anticipo'] ?? null) === '1',
            self::text($input['comision'] ?? null) === '1',
            array_values(array_filter($lines, $hasValue)),
            $withholdings,
            array_values(array_filter($amortizations, $hasValue)),
        );
    }

    /** El año del RP y de la obligación. */
    public function year(): string
    {
        return substr($this->date, 0, 4);
    }

    /** Lo obligado, antes de retenciones. */
    public function total(): float
    {
        return round(array_sum(array_column($this->lines, 'value')), 2);
    }

    /**
     * @return list<array<array-key, mixed>>
     */
    private static function rows(mixed $json): array
    {
        $rows = json_decode(self::text($json), true);

        return array_values(array_filter(is_array($rows) ? $rows : [], is_array(...)));
    }

    /**
     * Null si viene vacío.
     *
     * @throws InvalidObligacion si no es un número o es negativo
     */
    private static function amount(mixed $value): ?float
    {
        $text = self::text($value);
        if ($text === '') {
            return null;
        }
        $amount = is_numeric($text) ? round((float) $text, 2) : -1.0;
        if ($amount < 0 || ! is_finite($amount)) {
            throw new InvalidObligacion(self::INVALID_AMOUNT);
        }

        return $amount;
    }

    private static function text(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }
}

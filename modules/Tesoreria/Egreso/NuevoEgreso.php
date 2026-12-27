<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Egreso;

use DateTimeImmutable;

/**
 * Lo que envía Crear para pagar una obligación: la fecha, la obligación, cuánto
 * se paga de cada rubro, con qué se paga (una cuenta bancaria y un número de
 * cheque o transferencia, efectivo o un medio de pago) y el concepto. La
 * obligación, sus valores y las cuentas los vuelve a leer el servidor.
 *
 * También envía el saldo que se veía en la pantalla: si ya no es el mismo, otra
 * persona pagó mientras tanto o se envió dos veces, y no se guarda.
 */
final readonly class NuevoEgreso
{
    public const string MISSING_DATA = 'Falta información para guardar el egreso.';

    public const string CONCEPT_TOO_LONG = 'El concepto no puede pasar de 300 caracteres.';

    public const string BAD_LINES = 'Los valores por rubro no se pudieron leer.';

    public const int CONCEPT_LENGTH = 300;

    /**
     * @param  array<int, float>|null  $lines  id de la línea de la obligación => lo que se paga; null, todo el saldo
     * @param  float|null  $balance  el saldo que mostraba la pantalla
     */
    public function __construct(
        public string $date,
        public string $order,
        public string $paymentType,
        public string $bankAccount,
        public string $document,
        public string $mediumId,
        public string $concept,
        public ?array $lines = null,
        public ?float $balance = null,
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  fecha (Y-m-d), orden, tipo_pago (cheque, transferencia, caja o medio), cuenta_bancaria, documento, medio, concepto, saldo y rubros (JSON [{linea, valor}]; vacío paga todo el saldo)
     *
     * @throws InvalidEgreso si falta algo o no sirve
     */
    public static function fromInput(array $input): self
    {
        $egreso = self::draft($input);

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $egreso->date);
        if ($date === false || $date->format('Y-m-d') !== $egreso->date || ! ctype_digit($egreso->order) || $egreso->concept === '' || $egreso->balance === null) {
            throw new InvalidEgreso(self::MISSING_DATA);
        }
        if (mb_strlen($egreso->concept) > self::CONCEPT_LENGTH) {
            throw new InvalidEgreso(self::CONCEPT_TOO_LONG);
        }
        if (! $egreso->hasPayment()) {
            throw new InvalidEgreso(self::MISSING_DATA);
        }

        return $egreso;
    }

    /**
     * Lo que se lleva escrito, aunque falten datos.
     *
     * @param  array<array-key, mixed>  $input  los campos de fromInput()
     *
     * @throws InvalidEgreso si los valores por rubro no se pueden leer
     */
    public static function draft(array $input): self
    {
        $text = static fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';

        return new self(
            $text('fecha'),
            $text('orden'),
            $text('tipo_pago'),
            $text('cuenta_bancaria'),
            $text('documento'),
            $text('medio'),
            $text('concepto'),
            self::lines($text('rubros')),
            is_numeric($text('saldo')) ? round((float) $text('saldo'), 2) : null,
        );
    }

    /** Si ya se dijo con qué se paga. */
    public function hasPayment(): bool
    {
        return match ($this->paymentType) {
            FormaPago::CHEQUE, FormaPago::TRANSFER => $this->bankAccount !== '' && $this->document !== '',
            FormaPago::CASH => true,
            FormaPago::MEDIUM => $this->mediumId !== '',
            default => false,
        };
    }

    public function year(): string
    {
        return substr($this->date, 0, 4);
    }

    /**
     * @return array<int, float>|null
     */
    private static function lines(string $json): ?array
    {
        if ($json === '') {
            return null;
        }
        $rows = json_decode($json, true);
        if (! is_array($rows)) {
            throw new InvalidEgreso(self::BAD_LINES);
        }
        $lines = [];
        foreach ($rows as $row) {
            if (! is_array($row) || ! is_numeric($row['linea'] ?? null) || ! is_numeric($row['valor'] ?? null) || ! is_finite((float) $row['valor']) || isset($lines[(int) $row['linea']])) {
                throw new InvalidEgreso(self::BAD_LINES);
            }
            $lines[(int) $row['linea']] = round((float) $row['valor'], 2);
        }

        return $lines;
    }
}

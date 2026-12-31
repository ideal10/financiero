<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReciboCaja;

use Modules\Tesoreria\CambioBanco\TipoRecibo;

/**
 * A cash receipt to save, as the Recibo de Caja screen posts it: tipo (1
 * property tax, 2 industry and commerce, 3 other collections), liquidacion,
 * fecha (Y-m-d), vigencia (the year on the screen), numero (the number the
 * screen shows), modo (caja or banco), cuenta (the bank account number),
 * cash_box (the id of the cash box, `teso_cajas`), concepto and nota.
 * acepta_aviso is the receipt of the date notice the user accepted
 * (ReciboCajaAvisoFecha). tercero is the taxpayer the user put on the receipt,
 * empty for the settlement's (ContribuyenteRecibo). cuenta is only read for banco and cash_box only for caja.
 *
 * pago, recibido y mayor_destino dicen si entró más o menos de lo liquidado:
 * 'mayor' o 'menor', cuánto entró y, si fue más, si lo que sobra es un 'ingreso'
 * o un 'saldo' a favor. cuentas es la lista JSON [{number, value}] de las cuentas
 * bancarias si fueron varias, la primera la misma de cuenta. Los valores los
 * revisa PagoRecibo, que conoce la liquidación.
 *
 * As on the legacy screen, the settlement's lines, value and installments
 * are read again when it is saved; only the taxpayer and the concept the user
 * chose are kept, and the settlement's concept is used when it is empty.
 */
final readonly class ReciboCaja
{
    public const string CASH = 'caja';

    public const string BANK = 'banco';

    /**
     * @param  string  $paymentKind  PagoRecibo::EXCESS, PagoRecibo::SHORT o '' si entró lo liquidado
     * @param  float  $received  lo que entró; no se lee si entró lo liquidado
     * @param  bool  $isExcessIncome  si lo que sobra es un ingreso; si no, es un saldo a favor
     * @param  list<CuentaRecaudo>  $bankAccounts  las cuentas bancarias, si fueron varias
     */
    public function __construct(
        public TipoRecibo $type,
        public string $settlement,
        public string $date,
        public string $fiscalYear,
        public string $screenNumber,
        public string $mode,
        public string $bankAccountNumber,
        public string $concept,
        public string $note,
        public ?int $cashBox = null,
        public ?int $acceptedNotice = null,
        public string $thirdParty = '',
        public string $paymentKind = '',
        public float $received = 0.0,
        public bool $isExcessIncome = false,
        public array $bankAccounts = [],
    ) {
    }

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws InvalidReciboCaja when the date, the type, the collection mode, the bank account or the cash box are missing
     */
    public static function fromInput(array $input): self
    {
        $raw = fn (string $key): string => is_scalar($input[$key] ?? null) ? (string) $input[$key] : '';
        $text = fn (string $key): string => trim($raw($key));

        $type = TipoRecibo::tryFrom($text('tipo'));
        $date = $text('fecha');
        $mode = $text('modo');
        // The number is looked up as the picker gave it, spaces included.
        $bankAccountNumber = $mode === self::BANK ? $raw('cuenta') : '';
        $cashBox = $mode === self::CASH && preg_match('/^[1-9]\d*$/', $text('cash_box')) === 1 ? (int) $text('cash_box') : null;
        if ($type === null || ! self::isDate($date) || ! in_array($mode, [self::CASH, self::BANK], true) || ($mode === self::BANK && trim($bankAccountNumber) === '') || ($mode === self::CASH && $cashBox === null)) {
            throw new InvalidReciboCaja('Faltan datos para completar el registro');
        }

        ConceptoRecibo::assertFits($raw('concepto'));
        $fiscalYear = $text('vigencia');
        if (preg_match('/^\d{4}$/', $fiscalYear) !== 1) {
            throw new InvalidReciboCaja('La vigencia no es válida.');
        }

        return new self(
            $type,
            $text('liquidacion'),
            $date,
            $fiscalYear,
            $text('numero'),
            $mode,
            $bankAccountNumber,
            // The concept and the note are saved as typed, spaces included.
            $raw('concepto'),
            $raw('nota'),
            $cashBox,
            self::acceptedNotice($text('acepta_aviso')),
            $text('tercero'),
            ...self::payment($input),
        );
    }

    /**
     * Lo que se lleva escrito en Crear, para la vista previa: puede faltar en
     * dónde se recaudó (modo, cuenta o caja).
     *
     * @param  array<string, mixed>  $input
     *
     * @throws InvalidReciboCaja si falta el tipo de recaudo, la fecha o la vigencia
     */
    public static function draft(array $input): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
        $hasDestination = match ($text('modo')) {
            self::BANK => $text('cuenta') !== '',
            self::CASH => preg_match('/^[1-9]\d*$/', $text('cash_box')) === 1,
            default => false,
        };
        if ($hasDestination) {
            return self::fromInput($input);
        }

        $type = TipoRecibo::tryFrom($text('tipo'));
        if ($type === null || ! self::isDate($text('fecha')) || preg_match('/^\d{4}$/', $text('vigencia')) !== 1) {
            throw new InvalidReciboCaja('Elija el tipo de recaudo, la fecha y la vigencia.');
        }

        return new self($type, $text('liquidacion'), $text('fecha'), $text('vigencia'), '', '', '', '', '', null, null, $text('tercero'), ...self::payment($input));
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{string, float, bool, list<CuentaRecaudo>}
     *
     * @throws InvalidReciboCaja si no los envió la pantalla
     */
    private static function payment(array $input): array
    {
        $text = fn (mixed $value): string => is_scalar($value) ? trim((string) $value) : '';
        $kind = $text($input['pago'] ?? '');
        $accounts = $text($input['cuentas'] ?? '');
        $rows = $accounts === '' ? [] : json_decode($accounts, true, 4);
        if (! in_array($kind, ['', PagoRecibo::EXCESS, PagoRecibo::SHORT], true) || ! is_array($rows) || array_any($rows, static fn (mixed $row): bool => ! is_array($row))) {
            throw new InvalidReciboCaja('El valor recibido o las cuentas bancarias no son válidos; recargue la pantalla.');
        }

        return [
            $kind,
            self::amount($text($input['recibido'] ?? '')),
            $text($input['mayor_destino'] ?? '') === 'ingreso',
            // El número va como lo dio la ventana de cuentas, con sus espacios.
            array_map(static fn (array $row): CuentaRecaudo => new CuentaRecaudo(is_scalar($row['number'] ?? null) ? (string) $row['number'] : '', self::amount($text($row['value'] ?? ''))), array_values($rows)),
        ];
    }

    /** Lo que no es un valor queda en 0, que PagoRecibo no acepta. */
    private static function amount(string $value): float
    {
        return preg_match('/^\d{1,13}(\.\d+)?$/', $value) === 1 ? (float) $value : 0.0;
    }

    /**
     * El recibo del aviso de la fecha que aceptó el usuario, o null.
     */
    public static function acceptedNotice(string $input): ?int
    {
        return preg_match('/^[1-9]\d*$/', $input) === 1 ? (int) $input : null;
    }

    public static function isDate(string $date): bool
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1 && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }
}

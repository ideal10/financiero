<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReciboCaja;

use Modules\Tesoreria\CambioBanco\ReceiptType;

/**
 * A cash receipt to save, as the Recibo de Caja screen posts it: tipo (1
 * property tax, 2 industry and commerce, 3 other collections), liquidacion,
 * fecha (Y-m-d), vigencia (the year on the screen), numero (the number the
 * screen shows), modo (caja or banco), cuenta (the bank account number),
 * cash_box (the id of the cash box, `teso_cajas`), concepto and nota.
 * cuenta is only read for banco and cash_box only for caja.
 *
 * As on the legacy screen, the settlement's lines, value, taxpayer and
 * installments are read again when it is saved; only the concept the user
 * typed is kept, and the settlement's concept is used when it is empty.
 */
final readonly class CashReceipt
{
    public const string CASH = 'caja';

    public const string BANK = 'banco';

    public function __construct(
        public ReceiptType $type,
        public string $settlement,
        public string $date,
        public string $fiscalYear,
        public string $screenNumber,
        public string $mode,
        public string $bankAccountNumber,
        public string $concept,
        public string $note,
        public ?int $cashBox = null,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws InvalidCashReceipt when the date, the type, the collection mode, the bank account or the cash box are missing
     */
    public static function fromInput(array $input): self
    {
        $raw = fn (string $key): string => is_scalar($input[$key] ?? null) ? (string) $input[$key] : '';
        $text = fn (string $key): string => trim($raw($key));

        $type = ReceiptType::tryFrom($text('tipo'));
        $date = $text('fecha');
        $mode = $text('modo');
        // The number is looked up as the picker gave it, spaces included.
        $bankAccountNumber = $mode === self::BANK ? $raw('cuenta') : '';
        $cashBox = $mode === self::CASH && preg_match('/^[1-9]\d*$/', $text('cash_box')) === 1 ? (int) $text('cash_box') : null;
        if ($type === null || ! self::isDate($date) || ! in_array($mode, [self::CASH, self::BANK], true) || ($mode === self::BANK && trim($bankAccountNumber) === '') || ($mode === self::CASH && $cashBox === null)) {
            throw new InvalidCashReceipt('Faltan datos para completar el registro');
        }

        $fiscalYear = $text('vigencia');
        if (preg_match('/^\d{4}$/', $fiscalYear) !== 1) {
            throw new InvalidCashReceipt('La vigencia no es válida.');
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
        );
    }

    private static function isDate(string $date): bool
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1 && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }
}

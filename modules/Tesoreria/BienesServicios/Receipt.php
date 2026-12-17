<?php

declare(strict_types=1);

namespace Modules\Tesoreria\BienesServicios;

/**
 * A goods and services receipt to save, as the Ingresos Bienes y Servicios
 * screen posts it: fecha (Y-m-d), modo (caja or banco), cuenta (the bank
 * account number) and banco (its name, only checked), liquidacion, concepto,
 * tercero, valor (the settlement's total), lineas and retenciones (JSON lists
 * of ReceiptLine::toArray() and ReceiptWithholding::toArray()), reteiva and
 * retegeneral (what the settlement withheld, by kind).
 *
 * As on the legacy screen, everything but the date, the collection mode, the
 * bank account, the concept and the added withholdings comes from the
 * settlement as the screen loaded it, and a receipt may be saved without a
 * settlement.
 */
final readonly class Receipt
{
    public const string CASH = 'caja';

    public const string BANK = 'banco';

    /**
     * @param  list<ReceiptLine>  $lines
     * @param  list<ReceiptWithholding>  $withholdings
     * @param  float  $vatWithheld  the settlement's withholdings marked as VAT (reteiva)
     * @param  float  $generalWithheld  the settlement's other withholdings (retegeneral)
     */
    public function __construct(
        public string $date,
        public string $mode,
        public string $bankAccountNumber,
        public string $settlement,
        public string $concept,
        public string $thirdParty,
        public float $value,
        public array $lines,
        public array $withholdings,
        public float $vatWithheld,
        public float $generalWithheld,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws InvalidReceipt when the date, the collection mode or the bank are missing, as the screen checked
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null) ? (string) $input[$key] : '';
        $number = fn (string $key): float => is_numeric($input[$key] ?? null) ? (float) $input[$key] : 0.0;
        $list = function (string $key) use ($input): array {
            $value = $input[$key] ?? [];
            $value = is_string($value) ? json_decode($value, true) : $value;

            return is_array($value) ? array_values(array_filter($value, 'is_array')) : [];
        };

        $date = trim($text('fecha'));
        $mode = $text('modo');
        if (! self::isDate($date) || ! in_array($mode, [self::CASH, self::BANK], true)) {
            throw new InvalidReceipt('Faltan datos para completar el registro');
        }
        if ($mode === self::BANK && trim($text('banco')) === '') {
            throw new InvalidReceipt('Faltan cuenta bancaria');
        }

        return new self(
            $date,
            $mode,
            $mode === self::BANK ? $text('cuenta') : '',
            $text('liquidacion'),
            $text('concepto'),
            $text('tercero'),
            $number('valor'),
            array_map(ReceiptLine::fromInput(...), $list('lineas')),
            array_map(ReceiptWithholding::fromInput(...), $list('retenciones')),
            $number('reteiva'),
            $number('retegeneral'),
        );
    }

    /**
     * The year of the date: the legacy screen saved it, not the Vigencia it
     * showed.
     */
    public function fiscalYear(): string
    {
        return substr($this->date, 0, 4);
    }

    /**
     * Every withholding on the screen, the settlement's and the added ones.
     */
    public function withheldTotal(): float
    {
        return array_sum(array_map(fn (ReceiptWithholding $withholding): float => $withholding->value, $this->withholdings));
    }

    /**
     * What the legacy screen took off every causation line: the total
     * withheld less the settlement's withholdings, that is, the added ones.
     */
    public function addedWithheld(): float
    {
        $fromSettlement = array_filter($this->withholdings, fn (ReceiptWithholding $withholding): bool => $withholding->isFromSettlement());

        return $this->withheldTotal() - array_sum(array_map(fn (ReceiptWithholding $withholding): float => $withholding->value, $fromSettlement));
    }

    /**
     * The value collected: the settlement's total less the withholdings plus
     * the VAT.
     */
    public function netValue(float $vatTotal): float
    {
        return $this->value - $this->withheldTotal() + $vatTotal;
    }

    private static function isDate(string $date): bool
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1 && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }
}

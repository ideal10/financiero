<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoPorClasificar;

/**
 * An unclassified collection to save, as the Recaudo por clasificar screen
 * (teso-sinidentificar.php, movement 201) posts it: consecutivo (the number
 * the screen showed), fecha (Y-m-d), cuenta_contable (the bank's accounting
 * account), cuenta (its number at the bank), tercero_banco (the holder's
 * NIT) and banco (its name, only checked), concepto, tercero, cc and valores
 * (a JSON list with the value of each line).
 *
 * As on the legacy screen, nothing but the number, the date, the bank and
 * the values is checked: the concept and the taxpayer may be blank. Every
 * line takes the income the administrator set for unclassified collections
 * (`dominios` INGRESOS_IDENTIFICAR), as the screen's income field did.
 */
final readonly class Collection
{
    public const string MISSING_DATA = 'Falta informacion para Crear la Cuenta';

    public const string MISSING_LINE_DATA = 'Falta informacion para poder Agregar';

    /**
     * @param  list<CollectionLine>  $lines
     */
    public function __construct(
        public int $number,
        public string $date,
        public string $bankAccount,
        public string $bankAccountNumber,
        public string $bankHolder,
        public string $concept,
        public string $thirdParty,
        public string $costCenter,
        public array $lines,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array{code: string, name: string}|null  $income  the income of the lines, null when none is set up
     *
     * @throws InvalidCollection when the number, the date, the bank or a value are missing, as the screen checked
     */
    public static function fromInput(array $input, ?array $income): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null) ? (string) $input[$key] : '';

        $number = trim($text('consecutivo'));
        $date = trim($text('fecha'));
        if (preg_match('/^\d+$/', $number) !== 1 || (int) $number < 1 || ! self::isDate($date) || trim($text('banco')) === '') {
            throw new InvalidCollection(self::MISSING_DATA);
        }

        $values = $input['valores'] ?? [];
        $values = is_string($values) ? json_decode($values, true) : $values;
        $lines = [];
        foreach (is_array($values) ? $values : [] as $value) {
            $value = is_scalar($value) ? trim((string) $value) : '';
            if ($income === null || ! is_numeric($value) || (float) $value <= 0) {
                throw new InvalidCollection(self::MISSING_LINE_DATA);
            }
            $lines[] = new CollectionLine($income['code'], $income['name'], $value);
        }

        return new self(
            (int) $number,
            $date,
            $text('cuenta_contable'),
            $text('cuenta'),
            $text('tercero_banco'),
            $text('concepto'),
            $text('tercero'),
            $text('cc'),
            $lines,
        );
    }

    /**
     * The sum of the lines' values, which the header saves as its total.
     */
    public function total(): int|float
    {
        return array_reduce($this->lines, fn (int|float $total, CollectionLine $line): int|float => $total + $line->amount(), 0);
    }

    private static function isDate(string $date): bool
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1 && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }
}

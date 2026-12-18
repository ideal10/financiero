<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

/**
 * A total (401) or partial (402) reversal of a CDP as the screen posts it:
 * the reversal date (day/month/year, its year is the CDP's fiscal year),
 * the CDP's number, the description and the value to reverse on each line
 * of the CDP, by line id.
 */
final readonly class ReversionCdp
{
    public const string TOTAL = '401';

    public const string PARTIAL = '402';

    public const string MISSING_DATA = 'Falta información para reversar el cdp. Verifique que todos los campos esten diligenciados.';

    /**
     * @param  string  $date  Y-m-d
     * @param  array<int, float>  $values  the value to reverse, by `id_cdpdetalle`
     */
    public function __construct(
        public string $movementType,
        public string $date,
        public int $cdpNumber,
        public string $description,
        public array $values,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  movement_type, date (d/m/Y), cdp, description and
     *                                       values (an object, or its JSON, line id => value)
     *
     * @throws InvalidCdpBasico
     */
    public static function fromInput(array $input): self
    {
        $text = static fn (string $key): string => is_scalar($input[$key] ?? null) ? (string) $input[$key] : '';

        $movementType = trim($text('movement_type'));
        $date = CdpBasico::parseDate(trim($text('date')));
        $number = trim($text('cdp'));
        $description = $text('description');
        $values = $input['values'] ?? [];
        $values = is_string($values) ? json_decode($values, true) : $values;
        if (! in_array($movementType, [self::TOTAL, self::PARTIAL], true) || $date === null
            || preg_match('/^\d+$/', $number) !== 1 || trim($description) === '' || ! is_array($values) || $values === []) {
            throw new InvalidCdpBasico(self::MISSING_DATA);
        }

        $parsed = [];
        foreach ($values as $lineId => $value) {
            $value = is_scalar($value) ? trim((string) $value) : '';
            if (! is_numeric($value)) {
                throw new InvalidCdpBasico(self::MISSING_DATA);
            }
            $parsed[(int) $lineId] = (float) $value;
        }

        return new self($movementType, $date, (int) $number, $description, $parsed);
    }

    public function fiscalYear(): string
    {
        return substr($this->date, 0, 4);
    }
}

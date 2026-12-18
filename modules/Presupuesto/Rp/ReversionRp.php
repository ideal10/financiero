<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Rp;

use Modules\Presupuesto\Cdp\CdpBasico;

/**
 * A total (401) or partial (402) reversal of an RP as the screen posts it:
 * the reversal date (day/month/year, its year is the RP's fiscal year), the
 * RP's number, the description and, for a partial one, the value to reverse
 * on each line of the RP, by line id. A total reversal takes every line's
 * whole balance.
 */
final readonly class ReversionRp
{
    public const string TOTAL = '401';

    public const string PARTIAL = '402';

    public const string MISSING_DATA = 'Falta información para reversar el rp. Verifique que todos los campos esten diligenciados.';

    /**
     * @param  string  $date  Y-m-d
     * @param  array<int, float>  $values  the value to reverse, by `ccpetrp_detalle.id_cdpdetalle`
     */
    public function __construct(
        public string $movementType,
        public string $date,
        public int $rpNumber,
        public string $description,
        public array $values,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  movement_type, date (d/m/Y), rp, description and, for
     *                                       402, values (an object, or its JSON, line id => value)
     *
     * @throws InvalidRpBasico
     */
    public static function fromInput(array $input): self
    {
        $text = static fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';

        $movementType = $text('movement_type');
        $date = CdpBasico::parseDate($text('date'));
        $number = $text('rp');
        $values = $input['values'] ?? [];
        $values = is_string($values) ? json_decode($values, true) : $values;
        if (! in_array($movementType, [self::TOTAL, self::PARTIAL], true) || $date === null || preg_match('/^\d+$/', $number) !== 1
            || $text('description') === '' || ! is_array($values) || ($movementType === self::PARTIAL && $values === [])) {
            throw new InvalidRpBasico(self::MISSING_DATA);
        }

        $parsed = [];
        foreach ($movementType === self::PARTIAL ? $values : [] as $lineId => $value) {
            $value = is_scalar($value) ? trim((string) $value) : '';
            if (! is_numeric($value)) {
                throw new InvalidRpBasico(self::MISSING_DATA);
            }
            $parsed[(int) $lineId] = (float) $value;
        }

        return new self($movementType, $date, (int) $number, (string) $input['description'], $parsed);
    }

    public function fiscalYear(): string
    {
        return substr($this->date, 0, 4);
    }

    public function isTotal(): bool
    {
        return $this->movementType === self::TOTAL;
    }
}

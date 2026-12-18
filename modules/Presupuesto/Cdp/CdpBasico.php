<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

use DateTimeImmutable;

/**
 * A new CDP básico (movement 201) as the screen posts it: the date
 * (day/month/year, its year is the fiscal year), who requests it, its
 * purpose and its lines.
 */
final readonly class CdpBasico
{
    public const string MISSING_DATA = 'Falta información para guardar el cdp. Verifique que todos los campos esten diligenciados.';

    public const string DUPLICATE_LINE = 'Detalle repetido. Debe tener el rubro o alguno de sus clasificadores diferentes a los detalles que se han agregado.';

    /**
     * @param  string  $date  Y-m-d
     * @param  list<CdpBasicoLine>  $lines
     */
    public function __construct(
        public string $date,
        public string $requestedBy,
        public string $purpose,
        public array $lines,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  date (d/m/Y), requested_by, purpose and lines (a
     *                                       list, or its JSON, of CdpBasicoLine::fromInput() inputs)
     *
     * @throws InvalidCdpBasico
     */
    public static function fromInput(array $input): self
    {
        $text = static fn (string $key): string => is_scalar($input[$key] ?? null) ? (string) $input[$key] : '';

        $date = self::parseDate(trim($text('date')));
        $purpose = $text('purpose');
        $lines = $input['lines'] ?? [];
        $lines = is_string($lines) ? json_decode($lines, true) : $lines;
        if ($date === null || trim($purpose) === '' || ! is_array($lines) || $lines === []) {
            throw new InvalidCdpBasico(self::MISSING_DATA);
        }

        $parsed = [];
        $keys = [];
        foreach ($lines as $line) {
            $line = CdpBasicoLine::fromInput(is_array($line) ? $line : []);
            if (isset($keys[$line->duplicateKey()])) {
                throw new InvalidCdpBasico(self::DUPLICATE_LINE);
            }
            $keys[$line->duplicateKey()] = true;
            $parsed[] = $line;
        }

        return new self($date, $text('requested_by'), $purpose, $parsed);
    }

    public function fiscalYear(): string
    {
        return substr($this->date, 0, 4);
    }

    /**
     * The sum of the lines, the header's value and balance.
     */
    public function total(): float
    {
        return array_sum(array_map(static fn (CdpBasicoLine $line): float => $line->value, $this->lines));
    }

    /**
     * A day/month/year date as Y-m-d, or null when it is not a real date.
     */
    public static function parseDate(string $date): ?string
    {
        $parsed = DateTimeImmutable::createFromFormat('!d/m/Y', $date);

        return $parsed !== false && $parsed->format('d/m/Y') === $date ? $parsed->format('Y-m-d') : null;
    }
}

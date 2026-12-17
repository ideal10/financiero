<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoPorClasificar;

use DateTimeImmutable;

/**
 * The filters of the Reporte de recaudos por clasificar
 * (teso-reporteidentificados.php): fecha_inicial and fecha_final (Y-m-d) and
 * estado. As on the legacy report, both dates give a range, one date alone
 * gives "from" or "up to" that day, and without dates every collection is
 * listed. The estado is compared as given (the screen offers "I" and "S").
 * A date that is not a real Y-m-d day is dropped, where the legacy report
 * built a broken date out of it.
 */
final readonly class IdentificationReportFilters
{
    /** Collections still waiting to be identified, as the collection table stores them. */
    public const string PENDING = 'S';

    /** Collections already identified. */
    public const string IDENTIFIED = 'I';

    public string $dateFrom;

    public string $dateTo;

    public function __construct(string $dateFrom = '', string $dateTo = '', public string $status = '')
    {
        $this->dateFrom = self::validDate($dateFrom);
        $this->dateTo = self::validDate($dateTo);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';

        return new self($text('fecha_inicial'), $text('fecha_final'), $text('estado'));
    }

    private static function validDate(string $date): string
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return $parsed !== false && $parsed->format('Y-m-d') === $date ? $date : '';
    }
}

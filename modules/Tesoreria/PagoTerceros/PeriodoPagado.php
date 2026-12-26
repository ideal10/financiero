<?php

declare(strict_types=1);

namespace Modules\Tesoreria\PagoTerceros;

/**
 * El periodo que paga un documento guardado. Hasta agosto de 2026 solo se
 * guardaba el mes (`mes` y `anos`): se lee como el mes completo.
 */
final readonly class PeriodoPagado
{
    /**
     * @param  string  $from  Y-m-d; vacío si no se sabe
     * @param  string  $to  Y-m-d; vacío si no se sabe
     */
    public function __construct(public string $from, public string $to)
    {
    }

    /**
     * @param  array<string, mixed>  $row  desde, hasta, mes y anos de `tesopagoterceros`
     */
    public static function fromRow(array $row): self
    {
        $from = (string) $row['desde'];
        $to = (string) $row['hasta'];
        if (! str_starts_with($from, '0000') && $from !== '' && ! str_starts_with($to, '0000') && $to !== '') {
            return new self($from, $to);
        }
        $month = (int) $row['mes'];
        $year = (int) $row['anos'];
        if (! checkdate($month, 1, max(1, $year)) || $year < 1900) {
            return new self('', '');
        }
        $first = sprintf('%04d-%02d-01', $year, $month);

        return new self($first, date('Y-m-t', (int) strtotime($first)));
    }

    public function overlaps(string $from, string $to): bool
    {
        return $this->from !== '' && $this->from <= $to && $this->to >= $from;
    }

    public function contains(string $date): bool
    {
        return $this->overlaps($date, $date);
    }
}

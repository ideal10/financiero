<?php

declare(strict_types=1);

namespace Modules\Tesoreria\LiquidacionTransferencia;

/**
 * What the Buscar screen of the transfer settlements was searched by: the
 * date range, the settlement's number, the contributor's document and a free
 * text matched against the start of the concept and of the number.
 * LiquidacionTransferenciaRepository::search() reads them; the Excel heading
 * prints them.
 *
 * Legacy rules kept (each with a test): a date that is not Y-m-d is dropped,
 * and the search is by `fecha BETWEEN from AND to`, so a missing date is
 * 0000-00-00 (without a start it lists everything up to the end, without an
 * end it lists nothing); and the dates are not applied at all when the text,
 * the number or the document is set (isDateRangeApplied()).
 */
final readonly class LiquidacionTransferenciaFilters
{
    public function __construct(
        public string $dateFrom = '',
        public string $dateTo = '',
        public string $number = '',
        public string $document = '',
        public string $text = '',
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  fecha_inicial, fecha_final, codigo, documento, buscar
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
        $date = fn (string $key): string => preg_match('/^\d{4}-\d{2}-\d{2}$/', $text($key)) === 1 ? $text($key) : '';

        return new self(
            $date('fecha_inicial'),
            $date('fecha_final'),
            $text('codigo'),
            $text('documento'),
            $text('buscar'),
        );
    }

    /**
     * The legacy screen dropped the date range as soon as any other filter was set.
     */
    public function isDateRangeApplied(): bool
    {
        return $this->text === '' && $this->number === '' && $this->document === '';
    }

    /**
     * The filters in words, for the Excel heading; "Sin filtros" when none is set.
     */
    public function label(): string
    {
        $parts = array_filter([
            $this->isDateRangeApplied() && $this->dateFrom !== '' && $this->dateTo !== '' ? 'Del '.self::displayDate($this->dateFrom).' al '.self::displayDate($this->dateTo) : '',
            $this->number !== '' ? 'Código: '.$this->number : '',
            $this->document !== '' ? 'CC/NIT: '.$this->document : '',
            $this->text !== '' ? 'Buscar: '.$this->text : '',
        ]);

        return $parts === [] ? 'Sin filtros' : implode('   ·   ', $parts);
    }

    private static function displayDate(string $date): string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1 ? "{$parts[3]}/{$parts[2]}/{$parts[1]}" : $date;
    }
}

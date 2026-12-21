<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoTransferencia;

/**
 * What the Buscar screen of the transfer collections was searched by: the
 * date range, the collection's number, its settlement, the taxpayer's
 * document and a free text matched against the concept and the number.
 * RecaudoTransferenciaRepository::search() reads them; the Excel heading
 * prints them. A date that is not Y-m-d is dropped, and the search is by
 * `fecha BETWEEN from AND to` as the legacy one was, so a missing date is
 * 0000-00-00: without a start it lists everything up to the end, without an
 * end it lists nothing.
 */
final readonly class RecaudoTransferenciaFilters
{
    public function __construct(
        public string $dateFrom = '',
        public string $dateTo = '',
        public string $number = '',
        public string $settlement = '',
        public string $document = '',
        public string $text = '',
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  fecha_inicial, fecha_final, codigo, liquidacion, documento, buscar
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
        $date = fn (string $key): string => preg_match('/^\d{4}-\d{2}-\d{2}$/', $text($key)) === 1 ? $text($key) : '';

        return new self(
            $date('fecha_inicial'),
            $date('fecha_final'),
            $text('codigo'),
            $text('liquidacion'),
            $text('documento'),
            $text('buscar'),
        );
    }

    /**
     * The filters in words, for the Excel heading; "Sin filtros" when none is set.
     */
    public function label(): string
    {
        $parts = array_filter([
            $this->dateFrom !== '' && $this->dateTo !== '' ? 'Del '.self::displayDate($this->dateFrom).' al '.self::displayDate($this->dateTo) : '',
            $this->number !== '' ? 'Código: '.$this->number : '',
            $this->settlement !== '' ? 'Liquidación: '.$this->settlement : '',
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

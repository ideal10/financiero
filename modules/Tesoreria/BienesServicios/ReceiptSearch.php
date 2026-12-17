<?php

declare(strict_types=1);

namespace Modules\Tesoreria\BienesServicios;

/**
 * The filters of the receipt search (teso-buscarIngresosBienesServicios.php):
 * numero, concepto, documento, fecha_inicial and fecha_final (Y-m-d). As on
 * the legacy screen, the number is a LIKE pattern without wildcards, the
 * concept is searched anywhere, the document is compared as a number, any of
 * them replaces the dates, and giving two or more finds nothing.
 */
final readonly class ReceiptSearch
{
    public function __construct(
        public string $number = '',
        public string $concept = '',
        public string $document = '',
        public string $dateFrom = '',
        public string $dateTo = '',
    ) {
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null) ? (string) $input[$key] : '';

        return new self($text('numero'), $text('concepto'), $text('documento'), $text('fecha_inicial'), $text('fecha_final'));
    }

    /**
     * How many of the number, the concept and the document were given: the
     * legacy screen joined their conditions without AND, so more than one
     * made the query fail.
     */
    public function filterCount(): int
    {
        return count(array_filter([$this->number, $this->concept, $this->document], fn (string $filter): bool => $filter !== ''));
    }

    /**
     * The document as the legacy screen compared it: written into the SQL
     * unquoted, so digits became a number (leading zeros dropped) and
     * anything else broke the query (null).
     */
    public function documentPattern(): ?string
    {
        if (preg_match('/^\d+$/', $this->document) !== 1) {
            return null;
        }

        $digits = ltrim($this->document, '0');

        return $digits === '' ? '0' : $digits;
    }
}

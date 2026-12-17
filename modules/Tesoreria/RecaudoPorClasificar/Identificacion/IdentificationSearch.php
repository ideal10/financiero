<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoPorClasificar\Identificacion;

/**
 * The filters of the identification search (teso-buscaidentificar.php):
 * numero, concepto, fecha_inicial and fecha_final (Y-m-d). As on the legacy
 * screen, the number and the concept are LIKE patterns taken as typed (so
 * only "%" and "_" widen them), the dates are the Fecha inicial to the Fecha
 * final (today when it is blank), a Fecha final without a Fecha inicial is
 * ignored, and without any filter nothing is searched.
 */
final readonly class IdentificationSearch
{
    public function __construct(
        public string $number = '',
        public string $concept = '',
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

        return new self($text('numero'), $text('concepto'), $text('fecha_inicial'), $text('fecha_final'));
    }

    /**
     * Whether any filter was given: the legacy screen asked for one ("Utilice
     * el filtro de busqueda") and listed nothing without it.
     */
    public function hasFilter(): bool
    {
        return $this->number !== '' || $this->concept !== '' || $this->dateFrom !== '' || $this->dateTo !== '';
    }

    /**
     * The dates the search covers, or null when it has none: the Fecha
     * inicial to the Fecha final, or to $today when that is blank.
     *
     * @return array{from: string, to: string}|null
     */
    public function period(string $today): ?array
    {
        if ($this->dateFrom === '') {
            return null;
        }

        return ['from' => $this->dateFrom, 'to' => $this->dateTo !== '' ? $this->dateTo : $today];
    }
}

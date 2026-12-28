<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CambioBanco;

use App\Search\FilterLabel;
use App\Search\SearchInput;

/**
 * Los filtros del historial de cambios de banco. Las fechas son las del cambio.
 */
final readonly class HistorialSearch
{
    /**
     * @param  int|null  $number  el número del documento
     * @param  int|null  $perPage  null trae todas las filas
     */
    public function __construct(
        public string $text = '',
        public ?int $number = null,
        public ?TipoDocumento $type = null,
        public string $dateFrom = '',
        public string $dateTo = '',
        public int $page = 1,
        public ?int $perPage = SearchInput::PER_PAGE,
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  numero, texto, tipo, fecha_inicial, fecha_final, pagina y por_pagina (vacío para todas)
     */
    public static function fromInput(array $input): self
    {
        $filters = new SearchInput($input);

        return new self(
            text: $filters->text('texto'),
            number: $filters->number('numero'),
            type: TipoDocumento::tryFrom($filters->text('tipo')),
            dateFrom: $filters->date('fecha_inicial'),
            dateTo: $filters->date('fecha_final'),
            page: $filters->page(),
            perPage: $filters->perPage(),
        );
    }

    public function isDateRangeApplied(): bool
    {
        return $this->number === null && $this->text === '';
    }

    /**
     * Los filtros en palabras, para el encabezado del Excel.
     */
    public function label(): string
    {
        if ($this->number !== null) {
            return FilterLabel::of(['Documento' => $this->number]);
        }

        return FilterLabel::of(
            ['Buscar' => $this->text, 'Tipo' => $this->type?->ficha()->plural],
            $this->isDateRangeApplied() ? $this->dateFrom : '',
            $this->isDateRangeApplied() ? $this->dateTo : '',
        );
    }
}

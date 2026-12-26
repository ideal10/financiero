<?php

declare(strict_types=1);

namespace Modules\Tesoreria\LegalizacionComision;

use App\Search\FilterLabel;
use App\Search\SearchInput;

/**
 * Los filtros de Buscar y su página. El número busca solo esa legalización, sin
 * los demás filtros; el texto y la obligación no miran las fechas.
 */
final readonly class LegalizacionComisionSearch
{
    public function __construct(
        public string $text = '',
        public string $dateFrom = '',
        public string $dateTo = '',
        public int $page = 1,
        public ?int $perPage = SearchInput::PER_PAGE,
        public string $status = '',
        public ?int $number = null,
        public ?string $value = null,
        public ?int $obligation = null,
        public string $concept = '',
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  numero, obligacion, concepto, texto, valor, estado, fecha_inicial, fecha_final, pagina y por_pagina (vacío para todas)
     */
    public static function fromInput(array $input): self
    {
        $filters = new SearchInput($input);

        return new self(
            text: $filters->text('texto'),
            dateFrom: $filters->date('fecha_inicial'),
            dateTo: $filters->date('fecha_final'),
            page: $filters->page(),
            perPage: $filters->perPage(),
            status: $filters->choice('estado', LegalizacionComisionDetail::STATUSES),
            number: $filters->number('numero'),
            value: $filters->amount('valor'),
            obligation: $filters->number('obligacion'),
            concept: $filters->text('concepto'),
        );
    }

    public function isDateRangeApplied(): bool
    {
        return $this->text === '' && $this->number === null && $this->obligation === null;
    }

    /**
     * Los filtros en palabras, para el encabezado del Excel.
     */
    public function label(): string
    {
        if ($this->number !== null) {
            return FilterLabel::of(['Legalización' => $this->number]);
        }

        return FilterLabel::of(
            [
                'Buscar' => $this->text,
                'Obligación' => $this->obligation,
                'Concepto' => $this->concept,
                'Valor' => FilterLabel::amount($this->value),
                'Estado' => LegalizacionComisionDetail::STATUSES[$this->status] ?? '',
            ],
            $this->isDateRangeApplied() ? $this->dateFrom : '',
            $this->isDateRangeApplied() ? $this->dateTo : '',
        );
    }
}

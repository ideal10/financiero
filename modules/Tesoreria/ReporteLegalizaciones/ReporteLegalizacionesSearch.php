<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReporteLegalizaciones;

use App\Search\FilterLabel;
use App\Search\SearchInput;

/**
 * Los filtros del reporte y su página. El número de la obligación busca solo esa,
 * sin los demás filtros; el texto y los números de legalización y de devolución no
 * miran las fechas, que son las de la obligación.
 */
final readonly class ReporteLegalizacionesSearch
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
        public ?int $settlement = null,
        public ?int $refund = null,
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  numero, legalizacion, devolucion, texto, valor, estado, fecha_inicial, fecha_final, pagina y por_pagina (vacío para todas)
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
            status: $filters->choice('estado', Comision::STATUSES),
            number: $filters->number('numero'),
            value: $filters->amount('valor'),
            settlement: $filters->number('legalizacion'),
            refund: $filters->number('devolucion'),
        );
    }

    public function isDateRangeApplied(): bool
    {
        return $this->text === '' && $this->number === null && $this->settlement === null && $this->refund === null;
    }

    /**
     * Los filtros en palabras, para el encabezado del Excel.
     */
    public function label(): string
    {
        if ($this->number !== null) {
            return FilterLabel::of(['Obligación' => $this->number]);
        }

        return FilterLabel::of(
            [
                'Buscar' => $this->text,
                'Legalización' => $this->settlement,
                'Devolución' => $this->refund,
                'Valor' => FilterLabel::amount($this->value),
                'Estado' => Comision::STATUSES[$this->status] ?? '',
            ],
            $this->isDateRangeApplied() ? $this->dateFrom : '',
            $this->isDateRangeApplied() ? $this->dateTo : '',
        );
    }
}

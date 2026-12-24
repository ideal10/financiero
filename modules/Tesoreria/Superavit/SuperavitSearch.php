<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Superavit;

use App\Search\FilterLabel;
use App\Search\SearchInput;

/**
 * Los filtros de Buscar superávit y su página: número exacto, número del acto
 * administrativo, texto (concepto o acto), valor exacto, fuente, estado y
 * fechas.
 *
 * El número exacto busca solo ese documento: los demás filtros no se aplican.
 */
final readonly class SuperavitSearch
{
    public function __construct(
        public string $text = '',
        public string $status = '',
        public string $dateFrom = '',
        public string $dateTo = '',
        public int $page = 1,
        public ?int $perPage = SearchInput::PER_PAGE,
        public ?int $number = null,
        public ?string $value = null,
        public ?int $agreement = null,
        public string $source = '',
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  numero, acto, fuente, texto, valor, estado, fecha_inicial, fecha_final, pagina y por_pagina (vacío para todas)
     */
    public static function fromInput(array $input, bool $allPages = false): self
    {
        $filters = new SearchInput($input);

        return new self(
            text: $filters->text('texto'),
            status: $filters->choice('estado', SuperavitDetail::STATUSES),
            dateFrom: $filters->date('fecha_inicial'),
            dateTo: $filters->date('fecha_final'),
            page: $allPages ? 1 : $filters->page(),
            perPage: $allPages ? null : $filters->perPage(),
            number: $filters->number('numero'),
            value: $filters->amount('valor'),
            agreement: $filters->number('acto'),
            source: $filters->text('fuente'),
        );
    }

    /**
     * Las fechas no se aplican al buscar por texto, por número o por acto: así se encuentra de cualquier año.
     */
    public function isDateRangeApplied(): bool
    {
        return $this->text === '' && $this->number === null && $this->agreement === null;
    }

    /**
     * Los filtros en palabras, para el encabezado del Excel.
     */
    public function label(): string
    {
        if ($this->number !== null) {
            return FilterLabel::of(['Superávit' => $this->number]);
        }

        return FilterLabel::of(
            [
                'Buscar' => $this->text,
                'Acto administrativo' => $this->agreement,
                'Fuente' => $this->source,
                'Valor' => FilterLabel::amount($this->value),
                'Estado' => SuperavitDetail::STATUSES[$this->status] ?? '',
            ],
            $this->isDateRangeApplied() ? $this->dateFrom : '',
            $this->isDateRangeApplied() ? $this->dateTo : '',
        );
    }
}

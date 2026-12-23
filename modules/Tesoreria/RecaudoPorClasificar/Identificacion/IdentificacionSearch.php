<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoPorClasificar\Identificacion;

use App\Search\FilterLabel;
use App\Search\SearchInput;

/**
 * Los filtros de Buscar y su página: número exacto del ingreso, número del
 * recaudo que identificó, texto (contribuyente, concepto o uno de los
 * números), valor exacto, cuenta bancaria, estado y fechas (cada una por su
 * lado).
 *
 * El número exacto busca solo ese documento: los demás filtros no se aplican.
 */
final readonly class IdentificacionSearch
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
        public ?int $collection = null,
        public string $account = '',
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  numero, recaudo, cuenta, texto, valor, estado, fecha_inicial, fecha_final, pagina y por_pagina (vacío para todas)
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
            status: $filters->choice('estado', IdentificacionDetail::STATUSES),
            number: $filters->number('numero'),
            value: $filters->amount('valor'),
            collection: $filters->number('recaudo'),
            account: $filters->text('cuenta'),
        );
    }

    /**
     * Los mismos filtros con todas las páginas.
     */
    public function allPages(): self
    {
        return new self(
            text: $this->text,
            dateFrom: $this->dateFrom,
            dateTo: $this->dateTo,
            status: $this->status,
            perPage: null,
            number: $this->number,
            value: $this->value,
            collection: $this->collection,
            account: $this->account,
        );
    }

    /**
     * Las fechas no se aplican al buscar por texto, por número o por recaudo: así se encuentra de cualquier año.
     */
    public function isDateRangeApplied(): bool
    {
        return $this->text === '' && $this->number === null && $this->collection === null;
    }

    /**
     * Los filtros en palabras, para el encabezado del Excel.
     */
    public function label(): string
    {
        if ($this->number !== null) {
            return FilterLabel::of(['Ingreso' => $this->number]);
        }

        return FilterLabel::of(
            [
                'Buscar' => $this->text,
                'Recaudo' => $this->collection,
                'Cuenta bancaria' => $this->account,
                'Valor' => FilterLabel::amount($this->value),
                'Estado' => IdentificacionDetail::STATUSES[$this->status] ?? '',
            ],
            $this->isDateRangeApplied() ? $this->dateFrom : '',
            $this->isDateRangeApplied() ? $this->dateTo : '',
        );
    }
}

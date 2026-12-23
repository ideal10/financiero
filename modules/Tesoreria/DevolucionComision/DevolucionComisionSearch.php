<?php

declare(strict_types=1);

namespace Modules\Tesoreria\DevolucionComision;

use App\Search\FilterLabel;
use App\Search\SearchInput;

/**
 * Los filtros de Buscar y su página: número exacto, número de la obligación,
 * texto (beneficiario, detalle o uno de los números), valor exacto de la
 * devolución, cuenta bancaria, estado y fechas (cada una por su lado).
 *
 * El número exacto busca solo ese documento: los demás filtros no se aplican.
 */
final readonly class DevolucionComisionSearch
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
        public string $account = '',
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  numero, obligacion, cuenta, texto, valor, estado, fecha_inicial, fecha_final, pagina y por_pagina (vacío para todas)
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
            status: $filters->choice('estado', DevolucionComisionDetail::STATUSES),
            number: $filters->number('numero'),
            value: $filters->amount('valor'),
            obligation: $filters->number('obligacion'),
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
            obligation: $this->obligation,
            account: $this->account,
        );
    }

    /**
     * Las fechas no se aplican al buscar por texto, por número o por obligación: así se encuentra de cualquier año.
     */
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
            return FilterLabel::of(['Devolución' => $this->number]);
        }

        return FilterLabel::of(
            [
                'Buscar' => $this->text,
                'Obligación' => $this->obligation,
                'Cuenta bancaria' => $this->account,
                'Valor' => FilterLabel::amount($this->value),
                'Estado' => DevolucionComisionDetail::STATUSES[$this->status] ?? '',
            ],
            $this->isDateRangeApplied() ? $this->dateFrom : '',
            $this->isDateRangeApplied() ? $this->dateTo : '',
        );
    }
}

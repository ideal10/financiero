<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReversionLiquidacion;

use App\Search\FilterLabel;
use App\Search\SearchInput;

/**
 * Los filtros de Buscar y su página: número exacto de la liquidación
 * reversada, texto (tercero, concepto de la liquidación o de la reversión),
 * valor exacto, año de la liquidación y fechas de la reversión (cada una por
 * su lado).
 *
 * El número exacto busca solo esa liquidación: los demás filtros no se aplican.
 */
final readonly class ReversionSearch
{
    public function __construct(
        public string $text = '',
        public string $dateFrom = '',
        public string $dateTo = '',
        public int $page = 1,
        public ?int $perPage = SearchInput::PER_PAGE,
        public ?int $number = null,
        public ?string $value = null,
        public ?int $fiscalYear = null,
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  numero, texto, valor, vigencia, fecha_inicial, fecha_final, pagina y por_pagina (vacío para todas)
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
            number: $filters->number('numero'),
            value: $filters->amount('valor'),
            fiscalYear: $filters->number('vigencia'),
        );
    }

    /**
     * Las fechas no se aplican al buscar por texto o por número: así se encuentra de cualquier año.
     */
    public function isDateRangeApplied(): bool
    {
        return $this->text === '' && $this->number === null;
    }

    /** Las páginas que llenan $total filas, al menos una. */
    public function pages(int $total): int
    {
        return $this->perPage === null ? 1 : max(1, (int) ceil($total / $this->perPage));
    }

    /**
     * Los filtros en palabras, para el encabezado del Excel.
     */
    public function label(): string
    {
        if ($this->number !== null) {
            return FilterLabel::of(['Liquidación' => $this->number]);
        }

        return FilterLabel::of(
            [
                'Buscar' => $this->text,
                'Valor' => FilterLabel::amount($this->value),
                'Vigencia de la liquidación' => $this->fiscalYear,
            ],
            $this->isDateRangeApplied() ? $this->dateFrom : '',
            $this->isDateRangeApplied() ? $this->dateTo : '',
        );
    }
}

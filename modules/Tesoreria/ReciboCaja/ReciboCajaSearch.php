<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReciboCaja;

use App\Search\FilterLabel;
use App\Search\SearchInput;
use Modules\Tesoreria\CambioBanco\TipoRecibo;

/**
 * Los filtros de Buscar recibos de caja y su página: número exacto, número de
 * la liquidación, texto (contribuyente, concepto o código catastral), valor
 * exacto, tipo de recaudo, cuenta donde se recaudó, estado y fechas.
 *
 * El número exacto busca solo ese recibo: los demás filtros no se aplican.
 */
final readonly class ReciboCajaSearch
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
        public ?int $settlement = null,
        public string $account = '',
        public string $type = '',
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  numero, liquidacion, tipo, cuenta, texto, valor, estado, fecha_inicial, fecha_final, pagina y por_pagina (vacío para todas)
     */
    public static function fromInput(array $input): self
    {
        $filters = new SearchInput($input);

        return new self(
            text: $filters->text('texto'),
            status: $filters->choice('estado', ReciboCajaDetail::STATUSES),
            dateFrom: $filters->date('fecha_inicial'),
            dateTo: $filters->date('fecha_final'),
            page: $filters->page(),
            perPage: $filters->perPage(),
            number: $filters->number('numero'),
            value: $filters->amount('valor'),
            settlement: $filters->number('liquidacion'),
            account: $filters->text('cuenta'),
            type: TipoRecibo::tryFrom($filters->text('tipo'))->value ?? '',
        );
    }

    /**
     * Los mismos filtros con todas las páginas.
     */
    public function allPages(): self
    {
        return new self(
            text: $this->text,
            status: $this->status,
            dateFrom: $this->dateFrom,
            dateTo: $this->dateTo,
            perPage: null,
            number: $this->number,
            value: $this->value,
            settlement: $this->settlement,
            account: $this->account,
            type: $this->type,
        );
    }

    /**
     * Las fechas no se aplican al buscar por texto, por número o por liquidación: así se encuentra de cualquier año.
     */
    public function isDateRangeApplied(): bool
    {
        return $this->text === '' && $this->number === null && $this->settlement === null;
    }

    /**
     * Los filtros en palabras, para el encabezado del Excel.
     */
    public function label(): string
    {
        if ($this->number !== null) {
            return FilterLabel::of(['Recibo' => $this->number]);
        }

        return FilterLabel::of(
            [
                'Buscar' => $this->text,
                'Liquidación' => $this->settlement,
                'Tipo' => TipoRecibo::labelOf($this->type),
                'Cuenta' => $this->account,
                'Valor' => FilterLabel::amount($this->value),
                'Estado' => ReciboCajaDetail::STATUSES[$this->status] ?? '',
            ],
            $this->isDateRangeApplied() ? $this->dateFrom : '',
            $this->isDateRangeApplied() ? $this->dateTo : '',
        );
    }
}

<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoPorClasificar;

use App\Search\FilterLabel;
use App\Search\SearchInput;

/**
 * Los filtros de Buscar y su página: número exacto del recaudo, número del
 * ingreso con que se identificó, texto (contribuyente, concepto o uno de los
 * números), valor exacto, cuenta bancaria, estado y fechas (cada una por su
 * lado).
 *
 * El número exacto busca solo ese documento: los demás filtros no se aplican.
 */
final readonly class RecaudoSearch
{
    /**
     * @param  int|null  $perPage  null trae todas las filas
     * @param  int|null  $identification  el número del ingreso identificado
     * @param  string  $account  el número de la cuenta en el banco
     */
    public function __construct(
        public string $text = '',
        public string $dateFrom = '',
        public string $dateTo = '',
        public int $page = 1,
        public ?int $perPage = SearchInput::PER_PAGE,
        public string $status = '',
        public ?int $number = null,
        public ?string $value = null,
        public ?int $identification = null,
        public string $account = '',
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  numero, identificacion, cuenta, texto, valor, estado, fecha_inicial, fecha_final, pagina y por_pagina (vacío para todas)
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
            status: $filters->choice('estado', RecaudoDetail::STATUSES),
            number: $filters->number('numero'),
            value: $filters->amount('valor'),
            identification: $filters->number('identificacion'),
            account: $filters->text('cuenta'),
        );
    }

    /**
     * Las fechas no se aplican al buscar por texto, por número o por identificación: así se encuentra de cualquier año.
     */
    public function isDateRangeApplied(): bool
    {
        return $this->text === '' && $this->number === null && $this->identification === null;
    }

    /**
     * Los filtros en palabras, para el encabezado del Excel.
     */
    public function label(): string
    {
        if ($this->number !== null) {
            return FilterLabel::of(['Recaudo' => $this->number]);
        }

        return FilterLabel::of(
            [
                'Buscar' => $this->text,
                'Ingreso identificado' => $this->identification,
                'Cuenta bancaria' => $this->account,
                'Valor' => FilterLabel::amount($this->value),
                'Estado' => RecaudoDetail::STATUSES[$this->status] ?? '',
            ],
            $this->isDateRangeApplied() ? $this->dateFrom : '',
            $this->isDateRangeApplied() ? $this->dateTo : '',
        );
    }
}

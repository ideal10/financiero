<?php

declare(strict_types=1);

namespace Modules\Tesoreria\NotaBancaria;

use App\Search\FilterLabel;
use App\Search\SearchInput;

/**
 * Los filtros de Buscar y su página: número exacto, texto (concepto, documento
 * del banco, cuenta o banco), valor exacto, cuenta bancaria, gasto o ingreso
 * bancario, estado y fechas.
 *
 * El número busca solo esa nota; el texto, en todas las fechas.
 */
final readonly class NotaBancariaSearch
{
    /**
     * @param  int|null  $perPage  null trae todas las filas
     * @param  string  $account  el número de la cuenta en el banco
     * @param  string  $charge  el código del gasto o ingreso bancario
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
        public string $account = '',
        public string $charge = '',
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  numero, texto, valor, cuenta, gasto, estado, fecha_inicial, fecha_final, pagina y por_pagina (vacío para todas)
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
            status: $filters->choice('estado', NotaBancariaDetail::STATUSES),
            number: $filters->number('numero'),
            value: $filters->amount('valor'),
            account: $filters->text('cuenta'),
            charge: $filters->text('gasto'),
        );
    }

    public function isDateRangeApplied(): bool
    {
        return $this->text === '' && $this->number === null;
    }

    /**
     * Los filtros en palabras, para el encabezado del Excel.
     */
    public function label(): string
    {
        if ($this->number !== null) {
            return FilterLabel::of(['Nota bancaria' => $this->number]);
        }

        return FilterLabel::of(
            [
                'Buscar' => $this->text,
                'Cuenta bancaria' => $this->account,
                'Gasto o ingreso' => $this->charge,
                'Valor' => FilterLabel::amount($this->value),
                'Estado' => NotaBancariaDetail::STATUSES[$this->status] ?? '',
            ],
            $this->isDateRangeApplied() ? $this->dateFrom : '',
            $this->isDateRangeApplied() ? $this->dateTo : '',
        );
    }
}

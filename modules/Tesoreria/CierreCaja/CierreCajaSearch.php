<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CierreCaja;

use App\Search\FilterLabel;
use App\Search\SearchInput;

/**
 * Los filtros de Buscar y su página: número exacto del cierre, texto
 * (observación, ingreso o quien lo hizo), valor recaudado exacto, si lo contado
 * cuadró, estado y el rango de días cerrados.
 *
 * El número busca solo ese cierre; el texto, en todas las fechas.
 */
final readonly class CierreCajaSearch
{
    /** El valor del filtro "Conteo" => lo que muestra. */
    public const array BALANCES = ['1' => 'Con diferencia', '0' => 'Sin diferencia'];

    /**
     * @param  int|null  $perPage  null trae todas las filas
     * @param  string  $balance  una llave de BALANCES, o ''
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
        public string $balance = '',
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  numero, texto, valor, conteo, estado, fecha_inicial, fecha_final, pagina y por_pagina (vacío para todas)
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
            status: $filters->choice('estado', CierreCajaDetail::STATUSES),
            number: $filters->number('numero'),
            value: $filters->amount('valor'),
            balance: $filters->choice('conteo', self::BALANCES),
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
            return FilterLabel::of(['Cierre' => $this->number]);
        }

        return FilterLabel::of(
            [
                'Buscar' => $this->text,
                'Valor recaudado' => FilterLabel::amount($this->value),
                'Conteo' => self::BALANCES[$this->balance] ?? '',
                'Estado' => CierreCajaDetail::STATUSES[$this->status] ?? '',
            ],
            $this->isDateRangeApplied() ? $this->dateFrom : '',
            $this->isDateRangeApplied() ? $this->dateTo : '',
        );
    }
}

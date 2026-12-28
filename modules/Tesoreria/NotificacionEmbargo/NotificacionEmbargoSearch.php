<?php

declare(strict_types=1);

namespace Modules\Tesoreria\NotificacionEmbargo;

use App\Search\FilterLabel;
use App\Search\SearchInput;

/**
 * Los filtros de Buscar y su página: número exacto, texto (tercero, juzgado,
 * oficio, proceso u observación), valor exacto, estado y fechas de notificación.
 */
final readonly class NotificacionEmbargoSearch
{
    /**
     * @param  int|null  $perPage  null trae todas las filas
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
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  numero, texto, valor, estado, fecha_inicial, fecha_final, pagina y por_pagina (vacío para todas)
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
            status: $filters->choice('estado', Embargo::STATUSES),
            number: $filters->number('numero'),
            value: $filters->amount('valor'),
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
            return FilterLabel::of(['Notificación' => $this->number]);
        }

        return FilterLabel::of(
            ['Buscar' => $this->text, 'Valor' => FilterLabel::amount($this->value), 'Estado' => Embargo::STATUSES[$this->status] ?? ''],
            $this->isDateRangeApplied() ? $this->dateFrom : '',
            $this->isDateRangeApplied() ? $this->dateTo : '',
        );
    }
}

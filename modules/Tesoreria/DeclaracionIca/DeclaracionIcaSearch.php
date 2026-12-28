<?php

declare(strict_types=1);

namespace Modules\Tesoreria\DeclaracionIca;

use App\Search\FilterLabel;
use App\Search\SearchInput;

/**
 * Los filtros de Buscar y su página: número exacto, recibo exacto, texto
 * (contribuyente), valor exacto, estado, año gravable, actividad y fechas de la
 * declaración.
 */
final readonly class DeclaracionIcaSearch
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
        public ?int $receipt = null,
        public ?string $value = null,
        public string $taxYear = '',
        public string $activity = '',
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  numero, recibo, texto, valor, estado, anio, actividad, fecha_inicial, fecha_final, pagina y por_pagina (vacío para todas)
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
            status: $filters->choice('estado', EstadoDeclaracion::labels()),
            number: $filters->number('numero'),
            receipt: $filters->number('recibo'),
            value: $filters->amount('valor'),
            taxYear: $filters->text('anio'),
            activity: $filters->text('actividad'),
        );
    }

    public function isDateRangeApplied(): bool
    {
        return $this->text === '' && $this->number === null && $this->receipt === null;
    }

    /**
     * Los filtros en palabras, para el encabezado del Excel.
     */
    public function label(): string
    {
        if ($this->number !== null) {
            return FilterLabel::of(['Declaración' => $this->number]);
        }

        return FilterLabel::of(
            [
                'Recibo de caja' => $this->receipt,
                'Buscar' => $this->text,
                'Valor' => FilterLabel::amount($this->value),
                'Estado' => EstadoDeclaracion::tryFrom($this->status)?->label(),
                'Año gravable' => $this->taxYear,
                'Actividad' => $this->activity,
            ],
            $this->isDateRangeApplied() ? $this->dateFrom : '',
            $this->isDateRangeApplied() ? $this->dateTo : '',
        );
    }
}

<?php

declare(strict_types=1);

namespace Modules\Planeacion\BancoProyectos;

use App\Search\FilterLabel;
use App\Search\SearchInput;

/**
 * Los filtros de Buscar proyectos y su página. El código exacto busca solo ese
 * proyecto; el texto y el número de una solicitud buscan en todas las fechas.
 */
final readonly class BancoProyectosSearch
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
        public ?int $request = null,
        public string $program = '',
        public string $dependency = '',
        public string $viability = '',
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  numero, solicitud, texto, valor, estado, programa, dependencia, viabilidad, fecha_inicial, fecha_final, pagina y por_pagina
     */
    public static function fromInput(array $input): self
    {
        $filters = new SearchInput($input);

        return new self(
            text: $filters->text('texto'),
            status: $filters->choice('estado', EstadoProyecto::nombres()),
            dateFrom: $filters->date('fecha_inicial'),
            dateTo: $filters->date('fecha_final'),
            page: $filters->page(),
            perPage: $filters->perPage(),
            number: $filters->number('numero'),
            value: $filters->amount('valor'),
            request: $filters->number('solicitud'),
            program: $filters->text('programa'),
            dependency: $filters->text('dependencia'),
            viability: $filters->text('viabilidad'),
        );
    }

    public function isDateRangeApplied(): bool
    {
        return $this->text === '' && $this->number === null && $this->request === null;
    }

    /** Los filtros en palabras, para el encabezado del Excel. */
    public function label(): string
    {
        if ($this->number !== null) {
            return FilterLabel::of(['Código' => $this->number]);
        }

        return FilterLabel::of(
            [
                'Buscar' => $this->text,
                'Solicitud' => $this->request,
                'Valor' => FilterLabel::amount($this->value),
                'Estado' => EstadoProyecto::nombres()[$this->status] ?? '',
                'Programa' => $this->program,
                'Dependencia' => $this->dependency,
                'Estado del proyecto' => ucfirst($this->viability),
            ],
            $this->isDateRangeApplied() ? $this->dateFrom : '',
            $this->isDateRangeApplied() ? $this->dateTo : '',
        );
    }
}

<?php

declare(strict_types=1);

namespace Modules\Planeacion\CertificadoProyecto;

use App\Search\FilterLabel;
use App\Search\SearchInput;

/**
 * Los filtros de Buscar certificados y su página. El número exacto trae el de
 * cada vigencia, porque el consecutivo empieza de nuevo cada año; el texto y
 * el número de la solicitud buscan en todas las fechas.
 */
final readonly class CertificadoProyectoSearch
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
        public string $area = '',
        public string $program = '',
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  numero, solicitud, texto, valor, estado, area, programa, fecha_inicial, fecha_final, pagina y por_pagina
     */
    public static function fromInput(array $input): self
    {
        $filters = new SearchInput($input);

        return new self(
            text: $filters->text('texto'),
            status: $filters->choice('estado', CertificadoProyecto::ESTADOS),
            dateFrom: $filters->date('fecha_inicial'),
            dateTo: $filters->date('fecha_final'),
            page: $filters->page(),
            perPage: $filters->perPage(),
            number: $filters->number('numero'),
            value: $filters->amount('valor'),
            request: $filters->number('solicitud'),
            area: $filters->text('area'),
            program: $filters->text('programa'),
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
            return FilterLabel::of(['Certificado' => $this->number]);
        }

        return FilterLabel::of(
            [
                'Buscar' => $this->text,
                'Solicitud' => $this->request,
                'Valor' => FilterLabel::amount($this->value),
                'Estado' => CertificadoProyecto::ESTADOS[$this->status] ?? '',
                'Área' => $this->area,
                'Programa' => $this->program,
            ],
            $this->isDateRangeApplied() ? $this->dateFrom : '',
            $this->isDateRangeApplied() ? $this->dateTo : '',
        );
    }
}

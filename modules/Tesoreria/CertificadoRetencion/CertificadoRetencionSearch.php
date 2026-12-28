<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CertificadoRetencion;

use App\Search\FilterLabel;
use App\Search\SearchInput;

/**
 * Los filtros de Buscar y su página: número exacto, obligación certificada,
 * texto (tercero, retención o quien lo expidió), valor retenido exacto, tipo,
 * estado y el rango de fechas de expedición.
 *
 * El número busca solo ese certificado; el texto y la obligación, en todas las fechas.
 */
final readonly class CertificadoRetencionSearch
{
    /**
     * @param  int|null  $perPage  null trae todas las filas
     * @param  string  $type  un valor de TipoRetencion, o ''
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
        public string $type = '',
        public ?int $order = null,
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  numero, obligacion, texto, valor, tipo, estado, fecha_inicial, fecha_final, pagina y por_pagina (vacío para todas)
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
            status: $filters->choice('estado', CertificadoRetencionDetail::STATUSES),
            number: $filters->number('numero'),
            value: $filters->amount('valor'),
            type: $filters->choice('tipo', TipoRetencion::options()),
            order: $filters->number('obligacion'),
        );
    }

    public function isDateRangeApplied(): bool
    {
        return $this->text === '' && $this->number === null && $this->order === null;
    }

    /**
     * Los filtros en palabras, para el encabezado del Excel.
     */
    public function label(): string
    {
        if ($this->number !== null) {
            return FilterLabel::of(['Certificado' => $this->number]);
        }

        return FilterLabel::of(
            [
                'Obligación' => $this->order,
                'Buscar' => $this->text,
                'Total retenido' => FilterLabel::amount($this->value),
                'Tipo' => TipoRetencion::tryFrom($this->type)?->label() ?? '',
                'Estado' => CertificadoRetencionDetail::STATUSES[$this->status] ?? '',
            ],
            $this->isDateRangeApplied() ? $this->dateFrom : '',
            $this->isDateRangeApplied() ? $this->dateTo : '',
        );
    }
}

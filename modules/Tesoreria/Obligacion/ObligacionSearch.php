<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Obligacion;

use App\Search\FilterLabel;
use App\Search\SearchInput;

/**
 * Los filtros de Buscar y su página: número exacto, texto (concepto o tercero),
 * valor exacto, RP, egreso, clase, estado y fechas.
 *
 * El número busca solo esa obligación; el texto, el RP y el egreso, en todas
 * las fechas. Como el número del RP se repite cada año, puede traer varias
 * vigencias.
 */
final readonly class ObligacionSearch
{
    public const array KINDS = ['anticipo' => 'Anticipos', 'comision' => 'Comisiones', 'ssf' => 'Sin situación de fondos'];

    /**
     * @param  int|null  $perPage  null trae todas las filas
     * @param  int|null  $payment  el número del egreso que la pagó
     * @param  string  $kind  una de KINDS, o ''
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
        public ?int $rp = null,
        public ?int $payment = null,
        public string $kind = '',
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  numero, texto, valor, rp, egreso, clase, estado, fecha_inicial, fecha_final, pagina y por_pagina (vacío para todas)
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
            status: $filters->choice('estado', ObligacionDetail::STATUSES),
            number: $filters->number('numero'),
            value: $filters->amount('valor'),
            rp: $filters->number('rp'),
            payment: $filters->number('egreso'),
            kind: $filters->choice('clase', self::KINDS),
        );
    }

    public function isDateRangeApplied(): bool
    {
        return $this->text === '' && $this->number === null && $this->rp === null && $this->payment === null;
    }

    /**
     * Los filtros en palabras, para el encabezado del Excel.
     */
    public function label(): string
    {
        if ($this->number !== null) {
            return FilterLabel::of(['Obligación' => $this->number]);
        }

        return FilterLabel::of(
            [
                'Buscar' => $this->text,
                'RP' => $this->rp,
                'Egreso' => $this->payment,
                'Clase' => self::KINDS[$this->kind] ?? '',
                'Valor' => FilterLabel::amount($this->value),
                'Estado' => ObligacionDetail::STATUSES[$this->status] ?? '',
            ],
            $this->isDateRangeApplied() ? $this->dateFrom : '',
            $this->isDateRangeApplied() ? $this->dateTo : '',
        );
    }
}

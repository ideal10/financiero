<?php

declare(strict_types=1);

namespace Modules\Tesoreria\BienesServicios;

use App\Search\FilterLabel;
use App\Search\SearchInput;

/**
 * Los filtros de Buscar y su página: número exacto, número del recibo que la
 * recaudó, texto (contribuyente o concepto), total exacto con IVA, estado y
 * fechas.
 *
 * El número exacto busca solo ese documento: los demás filtros no se aplican.
 */
final readonly class LiquidacionSearch
{
    public const string PENDING = 'S';

    /** Activa y con un recibo activo: en la tabla sigue en S. */
    public const string COLLECTED = 'P';

    public const string ANNULLED = 'N';

    /** estado => nombre, para el filtro. */
    public const array STATUSES = [
        self::PENDING => 'Pendiente de recaudo',
        self::COLLECTED => 'Recaudada',
        self::ANNULLED => 'Anulada',
    ];

    public function __construct(
        public string $text = '',
        public string $status = '',
        public string $dateFrom = '',
        public string $dateTo = '',
        public int $page = 1,
        public ?int $perPage = SearchInput::PER_PAGE,
        public ?int $number = null,
        public ?string $value = null,
        public ?int $receipt = null,
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  numero, recaudo, texto, valor, estado, fecha_inicial, fecha_final, pagina y por_pagina (vacío para todas)
     */
    public static function fromInput(array $input): self
    {
        $filters = new SearchInput($input);

        return new self(
            text: $filters->text('texto'),
            status: $filters->choice('estado', self::STATUSES),
            dateFrom: $filters->date('fecha_inicial'),
            dateTo: $filters->date('fecha_final'),
            page: $filters->page(),
            perPage: $filters->perPage(),
            number: $filters->number('numero'),
            value: $filters->amount('valor'),
            receipt: $filters->number('recaudo'),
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
            receipt: $this->receipt,
        );
    }

    /**
     * Las fechas no se aplican al buscar por texto, por número o por recaudo: así se encuentra de cualquier año.
     */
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
            return FilterLabel::of(['Liquidación' => $this->number]);
        }

        return FilterLabel::of(
            [
                'Buscar' => $this->text,
                'Recaudo' => $this->receipt,
                'Total' => FilterLabel::amount($this->value),
                'Estado' => self::STATUSES[$this->status] ?? '',
            ],
            $this->isDateRangeApplied() ? $this->dateFrom : '',
            $this->isDateRangeApplied() ? $this->dateTo : '',
        );
    }
}

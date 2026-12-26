<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoTransferenciaSgr;

use App\Search\FilterLabel;
use App\Search\SearchInput;

/**
 * Los filtros de Buscar y su página: número exacto del recaudo, texto
 * (contribuyente o concepto), valor exacto, destino, cuenta bancaria, estado y
 * fechas (cada una por su lado).
 *
 * El número exacto busca solo ese documento: los demás filtros no se aplican.
 */
final readonly class RecaudoSgrSearch
{
    /** Los estados que se pueden escoger: no hay recaudos en los demás. */
    public const array STATUSES = ['S' => 'Activo', 'N' => 'Anulado'];

    /**
     * @param  int|null  $perPage  null trae todas las filas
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
        public string $destination = '',
        public string $account = '',
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  numero, texto, valor, destino, cuenta, estado, fecha_inicial, fecha_final, pagina y por_pagina (vacío para todas)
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
            status: $filters->choice('estado', self::STATUSES),
            number: $filters->number('numero'),
            value: $filters->amount('valor'),
            destination: $filters->choice('destino', NuevoRecaudoSgr::DESTINATIONS),
            account: $filters->text('cuenta'),
        );
    }

    /**
     * Las fechas no se aplican al buscar por texto o por número: así se encuentra de cualquier año.
     */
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
            return FilterLabel::of(['Recaudo' => $this->number]);
        }

        return FilterLabel::of(
            [
                'Buscar' => $this->text,
                'Destino' => NuevoRecaudoSgr::DESTINATIONS[$this->destination] ?? '',
                'Cuenta bancaria' => $this->account,
                'Valor' => FilterLabel::amount($this->value),
                'Estado' => self::STATUSES[$this->status] ?? '',
            ],
            $this->isDateRangeApplied() ? $this->dateFrom : '',
            $this->isDateRangeApplied() ? $this->dateTo : '',
        );
    }
}

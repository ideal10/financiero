<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Cierre;

use App\Search\SearchInput;

/**
 * The filters of the Buscar of Cierre de resultados and Cierre de costos, as
 * every Buscar works: the exact number finds only that voucher and ignores
 * the rest; the text of the concept looks in every date; the exact value adds
 * to the others.
 */
final readonly class CierreSearch
{
    /** `comprobante_cab.estado` */
    public const array STATUS_NAMES = ['1' => 'Activo', '0' => 'Anulado', '2' => 'Reversado'];

    /**
     * @param  int|null  $perPage  rows per page; null lists every voucher
     */
    public function __construct(
        public ?int $number = null,
        public string $text = '',
        public ?string $value = null,
        public string $dateFrom = '',
        public string $dateTo = '',
        public string $status = '',
        public int $page = 1,
        public ?int $perPage = SearchInput::PER_PAGE,
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  numero, texto, valor, estado, fecha_inicial, fecha_final, pagina and por_pagina
     */
    public static function fromInput(array $input): self
    {
        $filters = new SearchInput($input);

        return new self(
            number: $filters->number('numero'),
            text: $filters->text('texto'),
            value: $filters->amount('valor'),
            dateFrom: $filters->date('fecha_inicial'),
            dateTo: $filters->date('fecha_final'),
            status: $filters->choice('estado', self::STATUS_NAMES),
            page: $filters->page(),
            perPage: $filters->perPage(),
        );
    }
}

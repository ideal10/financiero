<?php

declare(strict_types=1);

namespace Modules\Tesoreria\TrasladoBancario;

use App\Search\FilterLabel;
use App\Search\SearchInput;

/**
 * Los filtros de Buscar y su página: número exacto, texto (concepto, número de
 * la transacción, cuenta o banco), valor exacto, cuenta bancaria (de origen o de
 * destino), clase de traslado, estado y fechas.
 *
 * El número busca solo ese traslado; el texto, en todas las fechas.
 */
final readonly class TrasladoSearch
{
    public const array KINDS = [
        'interno' => 'Entre cuentas propias',
        'salida' => 'A otra entidad',
        'entrada' => 'De otra entidad',
        'ssf' => 'SSF',
        'pendiente' => 'SSF por devolver',
        'devolucion' => 'Devuelve un SSF',
        'antiguo' => 'Sin definir (antiguos)',
    ];

    /**
     * @param  int|null  $perPage  null trae todas las filas
     * @param  string  $account  el número de la cuenta en el banco
     * @param  string  $kind  una clave de KINDS, o vacío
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
        public string $account = '',
        public string $kind = '',
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  numero, cuenta, clase, texto, valor, estado, fecha_inicial, fecha_final, pagina y por_pagina (vacío para todas)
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
            status: $filters->choice('estado', TrasladoDetail::STATUSES),
            number: $filters->number('numero'),
            value: $filters->amount('valor'),
            account: $filters->text('cuenta'),
            kind: $filters->choice('clase', self::KINDS),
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
            return FilterLabel::of(['Traslado' => $this->number]);
        }

        return FilterLabel::of(
            [
                'Buscar' => $this->text,
                'Clase' => self::KINDS[$this->kind] ?? '',
                'Cuenta bancaria' => $this->account,
                'Valor' => FilterLabel::amount($this->value),
                'Estado' => TrasladoDetail::STATUSES[$this->status] ?? '',
            ],
            $this->isDateRangeApplied() ? $this->dateFrom : '',
            $this->isDateRangeApplied() ? $this->dateTo : '',
        );
    }
}

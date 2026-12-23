<?php

declare(strict_types=1);

namespace Modules\Planeacion\ActoAdministrativo;

use App\Search\FilterLabel;
use App\Search\SearchInput;

/**
 * Los filtros de Buscar actos administrativos de Planeación y su página. El
 * número exacto trae el de cada vigencia y tipo de acto, porque se repite entre
 * ellos; el texto busca en todas las fechas.
 */
final readonly class ActoPlaneacionSearch
{
    /** Los estados de un acto, dichos por lo que le falta. */
    public const array ESTADOS = ['S' => 'Pendiente de finalizar', 'F' => 'Finalizado', 'N' => 'Anulado'];

    /** Los valores de un acto: la columna de cada uno y cómo se nombra. */
    public const array MODIFICACIONES = ['valoradicion' => 'Adición', 'valorreduccion' => 'Reducción', 'valortraslado' => 'Traslado'];

    public function __construct(
        public string $text = '',
        public string $status = '',
        public string $dateFrom = '',
        public string $dateTo = '',
        public int $page = 1,
        public ?int $perPage = SearchInput::PER_PAGE,
        public ?int $number = null,
        public ?string $value = null,
        public string $kind = '',
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  numero, texto, valor, estado, modificacion, fecha_inicial, fecha_final, pagina y por_pagina
     */
    public static function fromInput(array $input): self
    {
        $filters = new SearchInput($input);

        return new self(
            text: $filters->text('texto'),
            status: $filters->choice('estado', self::ESTADOS),
            dateFrom: $filters->date('fecha_inicial'),
            dateTo: $filters->date('fecha_final'),
            page: $filters->page(),
            perPage: $filters->perPage(),
            number: $filters->number('numero'),
            value: $filters->amount('valor'),
            kind: $filters->choice('modificacion', self::MODIFICACIONES),
        );
    }

    public function isDateRangeApplied(): bool
    {
        return $this->text === '' && $this->number === null;
    }

    /** Los filtros en palabras, para el encabezado del Excel. */
    public function label(): string
    {
        if ($this->number !== null) {
            return FilterLabel::of(['Acto' => $this->number]);
        }

        return FilterLabel::of(
            [
                'Buscar' => $this->text,
                'Valor' => FilterLabel::amount($this->value),
                'Estado' => self::ESTADOS[$this->status] ?? '',
                'Modificación' => self::MODIFICACIONES[$this->kind] ?? '',
            ],
            $this->isDateRangeApplied() ? $this->dateFrom : '',
            $this->isDateRangeApplied() ? $this->dateTo : '',
        );
    }
}

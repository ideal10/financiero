<?php

declare(strict_types=1);

namespace Modules\Planeacion\ModificacionProyecto;

use App\Search\FilterLabel;
use App\Search\SearchInput;

/**
 * Los filtros de Buscar modificaciones al proyecto y su página. El número
 * exacto es el del acto; el texto busca en todas las fechas.
 */
final readonly class ModificacionProyectoSearch
{
    public const string PENDIENTE = 'S';

    public const string COMPLETA = 'C';

    public const string FINALIZADA = 'F';

    /** Lo que le falta a la modificación. */
    public const array ESTADOS = [self::PENDIENTE => 'Pendiente de rubros', self::COMPLETA => 'Pendiente de finalizar', self::FINALIZADA => 'Finalizada'];

    public const array TIPOS = [1 => 'Adición', 2 => 'Reducción', 3 => 'Traslado'];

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
            kind: $filters->choice('modificacion', self::TIPOS),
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
                'Modificación' => self::TIPOS[(int) $this->kind] ?? '',
            ],
            $this->isDateRangeApplied() ? $this->dateFrom : '',
            $this->isDateRangeApplied() ? $this->dateTo : '',
        );
    }
}

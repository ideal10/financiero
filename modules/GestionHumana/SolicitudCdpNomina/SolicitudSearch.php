<?php

declare(strict_types=1);

namespace Modules\GestionHumana\SolicitudCdpNomina;

use App\Search\FilterLabel;
use App\Search\SearchInput;
use App\Search\TextMatch;

/**
 * Los filtros de Solicitud de CDP > Buscar, como en todos los Buscar: el número exacto encuentra
 * solo esa; el texto y los números de la liquidación y del CDP no miran las fechas.
 */
final readonly class SolicitudSearch
{
    /**
     * @param  string|null  $valor  el total
     * @param  int|null  $porPagina  null las trae todas
     */
    public function __construct(
        public ?int $numero = null,
        public string $texto = '',
        public ?int $liquidacion = null,
        public ?int $cdp = null,
        public ?string $valor = null,
        public string $desde = '',
        public string $hasta = '',
        public string $estado = '',
        public int $pagina = 1,
        public ?int $porPagina = SearchInput::PER_PAGE,
    ) {
    }

    /** @param  array<array-key, mixed>  $input  los mismos nombres, con fecha_inicial, fecha_final y por_pagina */
    public static function fromInput(array $input): self
    {
        $filtros = new SearchInput($input);

        return new self(
            numero: $filtros->number('numero'),
            texto: $filtros->text('texto'),
            liquidacion: $filtros->number('liquidacion'),
            cdp: $filtros->number('cdp'),
            valor: $filtros->amount('valor'),
            desde: $filtros->date('fecha_inicial'),
            hasta: $filtros->date('fecha_final'),
            estado: $filtros->choice('estado', EstadoSolicitud::labels()),
            pagina: $filtros->page(),
            porPagina: $filtros->perPage(),
        );
    }

    /** Si cumple los filtros, sin mirar el estado: así se cuenta cuántas hay en cada uno. */
    public function encuentra(SolicitudEncontrada $una): bool
    {
        if ($this->numero !== null) {
            return $una->numero === $this->numero;
        }

        return ($this->liquidacion === null || $una->liquidacion === $this->liquidacion)
            && ($this->cdp === null || $una->cdp === $this->cdp)
            && ($this->valor === null || abs($una->total - (float) $this->valor) < 0.005)
            && ($this->sinFechas() || (($this->desde === '' || $una->fecha >= $this->desde) && ($this->hasta === '' || $una->fecha <= $this->hasta)))
            && TextMatch::allWords($this->texto, $una->descripcion);
    }

    /** El estado, que el número exacto no mira. */
    public function enEstado(SolicitudEncontrada $una): bool
    {
        return $this->numero !== null || $this->estado === '' || $una->estado->value === $this->estado;
    }

    /** Los filtros en palabras, para el encabezado del Excel. */
    public function label(): string
    {
        if ($this->numero !== null) {
            return FilterLabel::of(['Número' => $this->numero]);
        }

        return FilterLabel::of([
            'Buscar' => $this->texto,
            'Liquidación' => $this->liquidacion,
            'CDP' => $this->cdp,
            'Total' => FilterLabel::amount($this->valor),
            'Estado' => EstadoSolicitud::tryFrom($this->estado)?->label() ?? '',
        ], $this->sinFechas() ? '' : $this->desde, $this->sinFechas() ? '' : $this->hasta);
    }

    private function sinFechas(): bool
    {
        return $this->texto !== '' || $this->liquidacion !== null || $this->cdp !== null;
    }
}

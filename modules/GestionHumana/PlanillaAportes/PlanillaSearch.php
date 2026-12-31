<?php

declare(strict_types=1);

namespace Modules\GestionHumana\PlanillaAportes;

use App\Search\FilterLabel;
use App\Search\SearchInput;
use App\Search\TextMatch;
use Modules\GestionHumana\Pago\EstadoPago;

/**
 * Los filtros de Planilla > Buscar, como en todos los Buscar: el número exacto encuentra
 * solo esa; el texto y los números del pago y de la solicitud no miran las fechas.
 */
final readonly class PlanillaSearch
{
    /**
     * @param  string  $mes  AAAA-MM
     * @param  string|null  $valor  el total de la planilla
     * @param  int|null  $porPagina  null las trae todas
     */
    public function __construct(
        public ?int $numero = null,
        public string $texto = '',
        public ?int $pago = null,
        public ?int $solicitud = null,
        public string $mes = '',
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
            pago: $filtros->number('pago'),
            solicitud: $filtros->number('solicitud'),
            mes: preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $filtros->text('mes')) === 1 ? $filtros->text('mes') : '',
            valor: $filtros->amount('valor'),
            desde: $filtros->date('fecha_inicial'),
            hasta: $filtros->date('fecha_final'),
            estado: $filtros->choice('estado', EstadoPago::labels()),
            pagina: $filtros->page(),
            porPagina: $filtros->perPage(),
        );
    }

    /** Si cumple los filtros, sin mirar el estado: así se cuenta cuántas hay en cada uno. */
    public function encuentra(PlanillaEncontrada $una): bool
    {
        if ($this->numero !== null) {
            return $una->id === $this->numero;
        }

        return ($this->pago === null || in_array($this->pago, $una->pagos, true))
            && ($this->solicitud === null || $una->solicitud === $this->solicitud)
            && ($this->mes === '' || $una->mes === $this->mes)
            && ($this->valor === null || abs($una->total - (float) $this->valor) < 0.005)
            && ($this->sinFechas() || (($this->desde === '' || $una->fecha >= $this->desde) && ($this->hasta === '' || $una->fecha <= $this->hasta)))
            && TextMatch::allWords($this->texto, $una->buscable);
    }

    /** El estado, que el número exacto no mira. */
    public function enEstado(PlanillaEncontrada $una): bool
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
            'Pago de empleados' => $this->pago,
            'Solicitud de CDP' => $this->solicitud,
            'Mes' => implode('/', array_reverse(explode('-', $this->mes))),
            'Total' => FilterLabel::amount($this->valor),
            'Estado' => EstadoPago::tryFrom($this->estado)?->label() ?? '',
        ], $this->sinFechas() ? '' : $this->desde, $this->sinFechas() ? '' : $this->hasta);
    }

    private function sinFechas(): bool
    {
        return $this->texto !== '' || $this->pago !== null || $this->solicitud !== null;
    }
}

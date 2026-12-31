<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Preliquidacion;

use App\Search\FilterLabel;
use App\Search\SearchInput;
use App\Search\TextMatch;

/**
 * Los filtros de Preliquidación > Buscar, como en todos los Buscar: el número exacto encuentra
 * solo esa; el texto y el número de la liquidación no miran las fechas.
 */
final readonly class PreliquidacionSearch
{
    /**
     * @param  string  $mes  AAAA-MM, el que se paga
     * @param  string  $variable  el código de algo que paga
     * @param  int|null  $porPagina  null las trae todas
     */
    public function __construct(
        public ?int $numero = null,
        public string $texto = '',
        public ?int $liquidacion = null,
        public string $variable = '',
        public string $mes = '',
        public ?string $valor = null,
        public string $desde = '',
        public string $hasta = '',
        public string $estado = '',
        public int $pagina = 1,
        public ?int $porPagina = SearchInput::PER_PAGE,
    ) {
    }

    /** @param  array<array-key, mixed>  $input  numero, texto, liquidacion, variable, mes, valor, estado, fecha_inicial, fecha_final, pagina y por_pagina */
    public static function fromInput(array $input): self
    {
        $filtros = new SearchInput($input);

        return new self(
            numero: $filtros->number('numero'),
            texto: $filtros->text('texto'),
            liquidacion: $filtros->number('liquidacion'),
            variable: $filtros->text('variable'),
            mes: preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $filtros->text('mes')) === 1 ? $filtros->text('mes') : '',
            valor: $filtros->amount('valor'),
            desde: $filtros->date('fecha_inicial'),
            hasta: $filtros->date('fecha_final'),
            estado: $filtros->choice('estado', PreliquidacionEncontrada::ESTADOS),
            pagina: $filtros->page(),
            porPagina: $filtros->perPage(),
        );
    }

    /** Si cumple los filtros, sin mirar el estado: así se cuenta cuántas hay en cada uno. */
    public function encuentra(PreliquidacionEncontrada $una): bool
    {
        if ($this->numero !== null) {
            return $una->id === $this->numero;
        }

        return ($this->liquidacion === null || $una->liquidacion === $this->liquidacion)
            && ($this->variable === '' || in_array($this->variable, $una->variables, true))
            && ($this->mes === '' || $una->mes === $this->mes)
            && ($this->valor === null || abs($una->total - (float) $this->valor) < 0.005)
            && ($this->sinFechas() || (($this->desde === '' || $una->fecha >= $this->desde) && ($this->hasta === '' || $una->fecha <= $this->hasta)))
            && TextMatch::allWords($this->texto, $una->buscable);
    }

    /** El estado, que el número exacto no mira. */
    public function enEstado(PreliquidacionEncontrada $una): bool
    {
        return $this->numero !== null || $this->estado === '' || $una->estado === $this->estado;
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
            'Pago' => $this->variable,
            'Mes' => implode('/', array_reverse(explode('-', $this->mes))),
            'Valor' => FilterLabel::amount($this->valor),
            'Estado' => PreliquidacionEncontrada::ESTADOS[$this->estado] ?? '',
        ], $this->sinFechas() ? '' : $this->desde, $this->sinFechas() ? '' : $this->hasta);
    }

    private function sinFechas(): bool
    {
        return $this->texto !== '' || $this->liquidacion !== null;
    }
}

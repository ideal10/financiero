<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Pago;

use App\Search\FilterLabel;
use App\Search\SearchInput;
use App\Search\TextMatch;

/**
 * Los filtros de Pago de empleados > Buscar, como en todos los Buscar: el número exacto encuentra
 * solo ese; el texto y los números de la preliquidación, la solicitud y la planilla no miran las fechas.
 */
final readonly class PagoSearch
{
    /** Los documentos relacionados: propiedad => su nombre. */
    private const array RELACIONADOS = ['preliquidacion' => 'Preliquidación', 'solicitud' => 'Solicitud de CDP', 'planilla' => 'Planilla'];

    /**
     * @param  string  $mes  AAAA-MM, el que se paga
     * @param  string  $tipo  uno de PagoEncontrado::TIPOS, o vacío
     * @param  int|null  $porPagina  null los trae todos
     */
    public function __construct(
        public ?int $numero = null,
        public string $texto = '',
        public ?int $preliquidacion = null,
        public ?int $solicitud = null,
        public ?int $planilla = null,
        public string $mes = '',
        public string $tipo = '',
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
            preliquidacion: $filtros->number('preliquidacion'),
            solicitud: $filtros->number('solicitud'),
            planilla: $filtros->number('planilla'),
            mes: preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $filtros->text('mes')) === 1 ? $filtros->text('mes') : '',
            tipo: $filtros->choice('tipo', PagoEncontrado::TIPOS),
            valor: $filtros->amount('valor'),
            desde: $filtros->date('fecha_inicial'),
            hasta: $filtros->date('fecha_final'),
            estado: $filtros->choice('estado', EstadoPago::labels()),
            pagina: $filtros->page(),
            porPagina: $filtros->perPage(),
        );
    }

    /** Si cumple los filtros, sin mirar el estado: así se cuenta cuántos hay en cada uno. */
    public function encuentra(PagoEncontrado $uno): bool
    {
        if ($this->numero !== null) {
            return $uno->id === $this->numero;
        }

        return array_all(self::RELACIONADOS, fn (string $nombre, string $campo): bool => $this->{$campo} === null || $uno->{$campo} === $this->{$campo})
            && ($this->mes === '' || $uno->mes === $this->mes)
            && ($this->tipo === '' || $uno->tipo === $this->tipo)
            && ($this->valor === null || abs($uno->neto - (float) $this->valor) < 0.005)
            && ($this->sinFechas() || (($this->desde === '' || $uno->fecha >= $this->desde) && ($this->hasta === '' || $uno->fecha <= $this->hasta)))
            && TextMatch::allWords($this->texto, $uno->buscable);
    }

    /** El estado, que el número exacto no mira. */
    public function enEstado(PagoEncontrado $uno): bool
    {
        return $this->numero !== null || $this->estado === '' || $uno->estado->value === $this->estado;
    }

    /** Los filtros en palabras, para el encabezado del Excel. */
    public function label(): string
    {
        if ($this->numero !== null) {
            return FilterLabel::of(['Número' => $this->numero]);
        }

        return FilterLabel::of([
            'Buscar' => $this->texto,
            ...array_combine(self::RELACIONADOS, array_map(fn (string $campo): ?int => $this->{$campo}, array_keys(self::RELACIONADOS))),
            'Mes' => implode('/', array_reverse(explode('-', $this->mes))),
            'Tipo de pago' => PagoEncontrado::TIPOS[$this->tipo] ?? '',
            'Valor' => FilterLabel::amount($this->valor),
            'Estado' => EstadoPago::tryFrom($this->estado)?->label() ?? '',
        ], $this->sinFechas() ? '' : $this->desde, $this->sinFechas() ? '' : $this->hasta);
    }

    private function sinFechas(): bool
    {
        return $this->texto !== '' || array_any(array_keys(self::RELACIONADOS), fn (string $campo): bool => $this->{$campo} !== null);
    }
}

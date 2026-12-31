<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Novedad;

use App\Search\FilterLabel;
use App\Search\SearchInput;
use App\Search\TextMatch;

/**
 * Los filtros de Vacaciones e Incapacidades > Buscar, como en todos los Buscar: el número
 * exacto encuentra solo esa; el texto y el número del contrato no miran las fechas.
 */
final readonly class NovedadSearch
{
    /**
     * @param  string  $mes  AAAA-MM, con días en ese mes
     * @param  bool  $revisar  solo las que la nómina descontó con otros días
     * @param  int|null  $porPagina  null los trae todos
     */
    public function __construct(
        public ClaseNovedad $clase,
        public ?int $numero = null,
        public string $texto = '',
        public ?int $contrato = null,
        public string $tipo = '',
        public string $mes = '',
        public ?string $valor = null,
        public bool $revisar = false,
        public string $desde = '',
        public string $hasta = '',
        public string $estado = '',
        public int $pagina = 1,
        public ?int $porPagina = SearchInput::PER_PAGE,
    ) {
    }

    /** @param  array<array-key, mixed>  $input  numero, texto, contrato, tipo, mes, valor, revisar, estado, fecha_inicial, fecha_final, pagina y por_pagina */
    public static function fromInput(ClaseNovedad $clase, array $input): self
    {
        $filtros = new SearchInput($input);

        return new self(
            clase: $clase,
            numero: $filtros->number('numero'),
            texto: $filtros->text('texto'),
            contrato: $filtros->number('contrato'),
            tipo: $filtros->choice('tipo', $clase->tipos()),
            mes: preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $filtros->text('mes')) === 1 ? $filtros->text('mes') : '',
            valor: $filtros->amount('valor'),
            revisar: $filtros->text('revisar') === '1',
            desde: $filtros->date('fecha_inicial'),
            hasta: $filtros->date('fecha_final'),
            estado: $filtros->choice('estado', NovedadEncontrada::ESTADOS),
            pagina: $filtros->page(),
            porPagina: $filtros->perPage(),
        );
    }

    /** Si cumple los filtros, sin mirar el estado: así se cuenta cuántas hay en cada uno. */
    public function encuentra(NovedadEncontrada $novedad): bool
    {
        if ($this->numero !== null) {
            return $novedad->id === $this->numero;
        }

        return ($this->contrato === null || $novedad->contrato === $this->contrato)
            && ($this->tipo === '' || $novedad->tipo === $this->tipo)
            && ($this->mes === '' || (substr($novedad->desde, 0, 7) <= $this->mes && substr($novedad->hasta, 0, 7) >= $this->mes))
            && ($this->valor === null || abs($novedad->valor - (float) $this->valor) < 0.005)
            && (! $this->revisar || $novedad->difiere)
            && ($this->sinFechas() || (($this->desde === '' || $novedad->fecha >= $this->desde) && ($this->hasta === '' || $novedad->fecha <= $this->hasta)))
            && TextMatch::allWords($this->texto, "{$novedad->documento} {$novedad->nombre} {$novedad->textos}");
    }

    /** El estado, que el número exacto no mira. */
    public function enEstado(NovedadEncontrada $novedad): bool
    {
        return $this->numero !== null || $this->estado === '' || $novedad->estado === $this->estado;
    }

    /** Los filtros en palabras, para el encabezado del Excel. */
    public function label(): string
    {
        if ($this->numero !== null) {
            return FilterLabel::of(['Número' => $this->numero]);
        }

        return FilterLabel::of([
            'Buscar' => $this->texto,
            'Contrato' => $this->contrato,
            'Tipo' => $this->clase->tipos()[$this->tipo] ?? '',
            'Mes' => implode('/', array_reverse(explode('-', $this->mes))),
            'Valor' => FilterLabel::amount($this->valor),
            'Por revisar' => $this->revisar ? 'La nómina descontó otros días' : '',
            'Estado' => NovedadEncontrada::ESTADOS[$this->estado] ?? '',
        ], $this->sinFechas() ? '' : $this->desde, $this->sinFechas() ? '' : $this->hasta);
    }

    private function sinFechas(): bool
    {
        return $this->texto !== '' || $this->contrato !== null;
    }
}

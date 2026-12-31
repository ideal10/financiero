<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Descuento;

use App\Search\FilterLabel;
use App\Search\SearchInput;
use Illuminate\Support\Str;

/**
 * Los filtros de Descuentos > Buscar, como en todos los Buscar: el número exacto encuentra
 * solo ese descuento; el texto y el número del contrato no miran las fechas.
 */
final readonly class DescuentoSearch
{
    /**
     * @param  string  $variable  "CSF:02" o "SSF:1"; vacío para todas
     * @param  string  $mes  AAAA-MM, con una cuota ese mes
     * @param  int|null  $porPagina  null los trae todos
     */
    public function __construct(
        public ?int $numero = null,
        public string $texto = '',
        public ?int $contrato = null,
        public string $variable = '',
        public string $mes = '',
        public ?string $valor = null,
        public ?AvisoDescuento $aviso = null,
        public string $desde = '',
        public string $hasta = '',
        public string $estado = '',
        public int $pagina = 1,
        public ?int $porPagina = SearchInput::PER_PAGE,
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  numero, texto, contrato, variable, mes, valor, aviso, estado, fecha_inicial, fecha_final, pagina y por_pagina
     */
    public static function fromInput(array $input): self
    {
        $filtros = new SearchInput($input);

        return new self(
            numero: $filtros->number('numero'),
            texto: $filtros->text('texto'),
            contrato: $filtros->number('contrato'),
            variable: $filtros->text('variable'),
            mes: preg_match(DescuentoForm::MES, $filtros->text('mes')) === 1 ? $filtros->text('mes') : '',
            valor: $filtros->amount('valor'),
            aviso: AvisoDescuento::tryFrom($filtros->text('aviso')),
            desde: $filtros->date('fecha_inicial'),
            hasta: $filtros->date('fecha_final'),
            estado: $filtros->choice('estado', DescuentoEncontrado::ESTADOS),
            pagina: $filtros->page(),
            porPagina: $filtros->perPage(),
        );
    }

    /** Si cumple los filtros, sin mirar el estado: así se cuenta cuántos hay en cada uno. */
    public function encuentra(DescuentoEncontrado $descuento): bool
    {
        if ($this->numero !== null) {
            return $descuento->id === $this->numero;
        }

        return ($this->contrato === null || $descuento->contrato === $this->contrato)
            && ($this->variable === '' || $descuento->variable === $this->variable)
            && ($this->mes === '' || $descuento->enMes($this->mes))
            && ($this->valor === null || abs($descuento->valor - (float) $this->valor) < 0.005)
            && ($this->aviso === null || $descuento->aviso() === $this->aviso)
            && ($this->sinFechas() || $this->enFechas($descuento->fecha))
            && ($this->texto === '' || $this->conTexto("{$descuento->documento} {$descuento->nombre} {$descuento->descripcion}"));
    }

    /** El estado, que el número exacto no mira. */
    public function enEstado(DescuentoEncontrado $descuento): bool
    {
        return $this->numero !== null || $this->estado === '' || $descuento->estado === $this->estado;
    }

    /**
     * Los filtros en palabras, para el encabezado del Excel.
     *
     * @param  string  $variable  el nombre de la variable buscada
     */
    public function label(string $variable = ''): string
    {
        if ($this->numero !== null) {
            return FilterLabel::of(['Descuento' => $this->numero]);
        }

        return FilterLabel::of([
            'Buscar' => $this->texto,
            'Contrato' => $this->contrato,
            'Variable' => $variable,
            'Mes de la cuota' => implode('/', array_reverse(explode('-', $this->mes))),
            'Valor' => FilterLabel::amount($this->valor),
            'Por revisar' => $this->aviso?->nombre(),
            'Estado' => DescuentoEncontrado::ESTADOS[$this->estado] ?? '',
        ], $this->sinFechas() ? '' : $this->desde, $this->sinFechas() ? '' : $this->hasta);
    }

    private function sinFechas(): bool
    {
        return $this->texto !== '' || $this->contrato !== null;
    }

    private function enFechas(string $fecha): bool
    {
        return ($this->desde === '' || $fecha >= $this->desde) && ($this->hasta === '' || $fecha <= $this->hasta);
    }

    /** Todas las palabras, sin importar el orden, las tildes ni las mayúsculas. */
    private function conTexto(string $donde): bool
    {
        $simple = static fn (string $texto): string => Str::lower(Str::ascii($texto));
        $donde = $simple($donde);

        return array_all(preg_split('/\s+/', $simple($this->texto)) ?: [], static fn (string $palabra): bool => str_contains($donde, $palabra));
    }
}

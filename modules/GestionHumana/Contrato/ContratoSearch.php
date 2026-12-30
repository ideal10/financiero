<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Contrato;

use App\Search\FilterLabel;
use App\Search\SearchInput;
use Illuminate\Support\Str;

/**
 * Los filtros de Contratos laborales > Buscar, como en todos los Buscar: el número
 * exacto encuentra solo ese contrato; el texto (nombre, documento o cargo) no mira
 * las fechas, que son las de ingreso.
 */
final readonly class ContratoSearch
{
    /** El filtro de los que no tienen tipo de vinculación, que se guarda vacío. */
    public const string SIN_VINCULACION = 'sin';

    /**
     * @param  string  $vinculacion  un TipoVinculacion, SIN_VINCULACION o vacío para todas
     * @param  int|null  $porPagina  null los trae todos
     */
    public function __construct(
        public ?int $numero = null,
        public string $texto = '',
        public string $vinculacion = '',
        public ?TipoContrato $contrato = null,
        public ?int $cargo = null,
        public ?AvisoContrato $aviso = null,
        public string $desde = '',
        public string $hasta = '',
        public string $estado = '',
        public int $pagina = 1,
        public ?int $porPagina = SearchInput::PER_PAGE,
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  numero, texto, vinculacion, contrato, cargo, aviso, estado, fecha_inicial, fecha_final, pagina y por_pagina
     */
    public static function fromInput(array $input): self
    {
        $filtros = new SearchInput($input);
        $contrato = $filtros->number('contrato');

        return new self(
            numero: $filtros->number('numero'),
            texto: $filtros->text('texto'),
            vinculacion: $filtros->choice('vinculacion', self::vinculaciones()),
            contrato: $contrato === null ? null : TipoContrato::tryFrom($contrato),
            cargo: $filtros->number('cargo'),
            aviso: AvisoContrato::tryFrom($filtros->text('aviso')),
            desde: $filtros->date('fecha_inicial'),
            hasta: $filtros->date('fecha_final'),
            estado: $filtros->choice('estado', ContratoEncontrado::ESTADOS),
            pagina: $filtros->page(),
            porPagina: $filtros->perPage(),
        );
    }

    /** @return array<string, string>  valor => nombre */
    public static function vinculaciones(): array
    {
        $nombres = [];
        foreach (TipoVinculacion::cases() as $tipo) {
            $nombres[$tipo === TipoVinculacion::PorDefinir ? self::SIN_VINCULACION : $tipo->value] = $tipo->nombre();
        }

        return $nombres;
    }

    /** Si el contrato cumple los filtros, sin mirar el estado: así se cuenta cuántos hay en cada uno. */
    public function encuentra(ContratoEncontrado $contrato): bool
    {
        if ($this->numero !== null) {
            return $contrato->id === $this->numero;
        }

        return ($this->vinculacion === '' || $contrato->vinculacion->value === ($this->vinculacion === self::SIN_VINCULACION ? '' : $this->vinculacion))
            && ($this->contrato === null || $contrato->contrato === $this->contrato)
            && ($this->cargo === null || $contrato->cargoId === $this->cargo)
            && ($this->aviso === null || $contrato->tieneAviso($this->aviso))
            && ($this->texto === '' ? $this->enFechas($contrato->ingreso) : $this->conTexto("{$contrato->documento} {$contrato->nombre} {$contrato->cargo}"));
    }

    /** El estado, que el número exacto no mira. */
    public function enEstado(ContratoEncontrado $contrato): bool
    {
        return $this->numero !== null || $this->estado === '' || $contrato->estado === $this->estado;
    }

    /**
     * Los filtros en palabras, para el encabezado del Excel.
     *
     * @param  string  $cargo  el nombre del cargo buscado
     */
    public function label(string $cargo = ''): string
    {
        if ($this->numero !== null) {
            return FilterLabel::of(['Contrato' => $this->numero]);
        }

        return FilterLabel::of([
            'Buscar' => $this->texto,
            'Vinculación' => self::vinculaciones()[$this->vinculacion] ?? '',
            'Tipo de contrato' => $this->contrato?->nombre(),
            'Cargo' => $this->cargo === null ? '' : $cargo,
            'Pendiente' => $this->aviso?->nombre(),
            'Estado' => ContratoEncontrado::ESTADOS[$this->estado] ?? '',
        ], $this->texto === '' ? $this->desde : '', $this->texto === '' ? $this->hasta : '');
    }

    private function enFechas(?string $ingreso): bool
    {
        return ($this->desde === '' || $ingreso >= $this->desde) && ($this->hasta === '' || ($ingreso !== null && $ingreso <= $this->hasta));
    }

    /** Todas las palabras, sin importar el orden, las tildes ni las mayúsculas. */
    private function conTexto(string $donde): bool
    {
        $simple = static fn (string $texto): string => Str::lower(Str::ascii($texto));
        $donde = $simple($donde);

        return array_all(preg_split('/\s+/', $simple($this->texto)) ?: [], static fn (string $palabra): bool => str_contains($donde, $palabra));
    }
}

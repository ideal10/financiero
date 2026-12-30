<?php

declare(strict_types=1);

namespace Modules\Almacen\Inventario;

use App\Search\FilterLabel;
use App\Search\SearchInput;

/**
 * Los filtros de Buscar de entradas, salidas y traslados, como los de todo
 * Buscar: el número exacto ignora los demás, y el texto busca en toda fecha.
 * Cada tipo numera los suyos, así que un número puede dar varios documentos.
 */
final readonly class DocumentoSearch
{
    public const array ESTADOS = ['registrado' => 'Registrado', 'reversado' => 'Reversado', 'reversion' => 'Reversión'];

    public function __construct(
        public Lado $lado,
        public ?int $numero = null,
        public string $texto = '',
        public ?string $valor = null,
        public string $tipo = '',
        public string $control = '',
        public ?int $bodega = null,
        public string $desde = '',
        public string $hasta = '',
        public string $estado = '',
        public int $pagina = 1,
        public ?int $porPagina = SearchInput::PER_PAGE,
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  numero, texto, valor, tipo, control, bodega, estado, fecha_inicial, fecha_final, pagina y por_pagina
     */
    public static function fromInput(Lado $lado, array $input): self
    {
        $filtros = new SearchInput($input);

        return new self(
            $lado,
            $filtros->number('numero'),
            $filtros->text('texto'),
            $filtros->amount('valor'),
            $filtros->choice('tipo', self::tipos($lado)),
            Control::tryFrom($filtros->text('control'))->value ?? '',
            $filtros->number('bodega'),
            $filtros->date('fecha_inicial'),
            $filtros->date('fecha_final'),
            $filtros->choice('estado', self::ESTADOS),
            $filtros->page(),
            $filtros->perPage(),
        );
    }

    /**
     * @return array<string, string> valor => nombre
     */
    public static function tipos(Lado $lado): array
    {
        return array_combine(array_column($lado->tipos(), 'value'), array_map(static fn (TipoMovimiento $tipo): string => $tipo->label(), $lado->tipos()));
    }

    public function conFechas(): bool
    {
        return $this->numero === null && $this->texto === '';
    }

    /**
     * Los filtros en palabras, para el Excel.
     */
    public function label(string $bodega = ''): string
    {
        if ($this->numero !== null) {
            return FilterLabel::of(['Número' => $this->numero]);
        }

        return FilterLabel::of([
            'Buscar' => $this->texto,
            'Tipo' => self::tipos($this->lado)[$this->tipo] ?? '',
            'Control' => Control::tryFrom($this->control)?->label(),
            'Bodega' => $bodega,
            'Valor' => FilterLabel::amount($this->valor),
            'Estado' => self::ESTADOS[$this->estado] ?? '',
        ], $this->conFechas() ? $this->desde : '', $this->conFechas() ? $this->hasta : '');
    }
}

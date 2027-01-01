<?php

declare(strict_types=1);

namespace Modules\Almacen\Kardex;

/**
 * Cómo trabaja el kardex en la entidad (`kardex_parametros`).
 */
final readonly class Parametros
{
    public const string TABLE = 'kardex_parametros';

    public const array ENTIDADES = ['publica' => 'Pública', 'privada' => 'Privada', 'mixta' => 'Mixta'];

    public const array IMPUESTOS = ['linea' => 'Se escoge en cada línea', 'sumar' => 'Siempre hace parte del costo', 'no_sumar' => 'Nunca hace parte del costo'];

    public const array AVISOS = ['bloquear' => 'Impedir', 'advertir' => 'Solo avisar'];

    public const array ENTRADA_USADA = ['bloquear' => 'Impedir', 'autorizar' => 'Permitir con autorización'];

    public const array METODOS_DISTINTOS = ['bloquear' => 'Impedir en lo contable', 'permitir' => 'Permitir'];

    /**
     * @param  list<Metodo>  $metodos  los que puede escoger una bodega
     * @param  string  $cerradoHasta  Y-m-d, o '' si no hay cierre propio
     */
    public function __construct(
        public string $entidad = 'publica',
        public array $metodos = [Metodo::Promedio, Metodo::Peps],
        public string $moneda = 'COP',
        public int $decimales = 2,
        public string $impuesto = 'linea',
        public bool $separaFlujos = true,
        public string $stockNegativo = 'bloquear',
        public string $soporteDuplicado = 'bloquear',
        public string $entradaUsada = 'bloquear',
        public string $metodosDistintos = 'bloquear',
        public string $cerradoHasta = '',
    ) {
    }

    public static function fromRow(object $row): self
    {
        return new self(
            (string) $row->entidad,
            array_values(array_filter(array_map(Metodo::tryFrom(...), explode(',', (string) $row->metodos)))),
            (string) $row->moneda,
            (int) $row->decimales,
            (string) $row->impuesto,
            (bool) $row->separa_flujos,
            (string) $row->stock_negativo,
            (string) $row->soporte_duplicado,
            (string) $row->entrada_usada,
            (string) $row->metodos_distintos,
            (string) $row->cerrado_hasta,
        );
    }

    /**
     * Como los guarda la tabla y los lee la pantalla.
     *
     * @return array<string, string|int|null>
     */
    public function toRow(): array
    {
        return [
            'entidad' => $this->entidad, 'metodos' => implode(',', array_column($this->metodos, 'value')), 'moneda' => $this->moneda, 'decimales' => $this->decimales, 'impuesto' => $this->impuesto,
            'separa_flujos' => (int) $this->separaFlujos, 'stock_negativo' => $this->stockNegativo, 'soporte_duplicado' => $this->soporteDuplicado, 'entrada_usada' => $this->entradaUsada,
            'metodos_distintos' => $this->metodosDistintos, 'cerrado_hasta' => $this->cerradoHasta ?: null,
        ];
    }
}

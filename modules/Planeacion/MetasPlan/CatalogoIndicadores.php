<?php

declare(strict_types=1);

namespace Modules\Planeacion\MetasPlan;

use Illuminate\Database\Connection;

/** Los nombres del sector, el programa y el producto de un indicador, que salen de su código. */
final readonly class CatalogoIndicadores
{
    /** @var array<array-key, \stdClass> */
    private array $productos;

    /** @var array<array-key, string> */
    private array $sectores;

    /** @var array<array-key, string> */
    private array $programas;

    public function __construct(Connection $db)
    {
        $this->productos = $db->table('ccpetproductos')->get(['codigo_indicador', 'producto', 'indicador_producto', 'unidad_medida'])->keyBy('codigo_indicador')->all();
        $this->sectores = $db->table('ccpetsectores')->pluck('nombre', 'codigo')->all();
        $this->programas = $db->table('ccpetprogramas')->pluck('nombre', 'codigo')->all();
    }

    public function de(string $indicador): ClasificacionIndicador
    {
        $producto = $this->productos[$indicador] ?? null;
        [$sector, $programa] = [substr($indicador, 0, 2), substr($indicador, 0, 4)];

        return new ClasificacionIndicador(
            $sector,
            (string) ($this->sectores[$sector] ?? ''),
            $programa,
            (string) ($this->programas[$programa] ?? ''),
            substr($indicador, 0, 7),
            (string) $producto?->producto,
            (string) $producto?->indicador_producto,
            (string) $producto?->unidad_medida,
        );
    }
}

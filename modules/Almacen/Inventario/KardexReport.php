<?php

declare(strict_types=1);

namespace Modules\Almacen\Inventario;

use App\Pagination;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Lee el Kardex. Cada movimiento ya tiene el saldo que dejó, así que nada se
 * vuelve a calcular.
 */
final readonly class KardexReport
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * Lo que se movió un artículo en una bodega entre dos días, con lo que
     * había antes.
     *
     * @param  string  $desde  Y-m-d
     * @param  string  $hasta  Y-m-d
     * @return array{inicial: array{cantidad: float, unitario: float, costo: float}, filas: list<array<string, mixed>>, totales: array<string, float>}
     */
    public function articulo(int $articulo, int $bodega, Control $control, string $desde, string $hasta): array
    {
        $movimientos = fn (): Builder => $this->db->table('inventario_movimientos as m')->join('inventario_existencias as e', 'e.id', '=', 'm.existencia_id')
            ->where(['e.articulo_id' => $articulo, 'e.bodega_id' => $bodega, 'e.control' => $control->value]);
        $anterior = $movimientos()->where('m.fecha', '<', $desde)->orderByDesc('m.id')->first(['m.saldo_cantidad', 'm.saldo_costo']);
        $inicial = [self::cantidad($anterior->saldo_cantidad ?? '0'), self::valor($anterior->saldo_costo ?? '0')];

        $totales = ['entra_cantidad' => 0, 'entra_costo' => 0, 'sale_cantidad' => 0, 'sale_costo' => 0];
        $filas = [];
        $consulta = $movimientos()->join('inventario_lineas as l', 'l.id', '=', 'm.linea_id')->join('inventario_documentos as d', 'd.id', '=', 'l.documento_id')
            ->leftJoin('inventario_documentos as o', 'o.id', '=', 'd.reversa_id')
            ->whereBetween('m.fecha', [$desde, $hasta])->orderBy('m.id')
            ->get(['m.*', 'd.id as documento_id', 'd.tipo', 'd.numero', 'd.descripcion', 'd.soporte', 'o.numero as reversa', 'l.referencia']);
        foreach ($consulta as $movimiento) {
            $cantidad = self::cantidad($movimiento->cantidad);
            $costo = self::valor($movimiento->costo);
            $lado = $cantidad > 0 ? 'entra' : 'sale';
            $totales["{$lado}_cantidad"] += abs($cantidad);
            $totales["{$lado}_costo"] += abs($costo);
            $saldo = self::saldo(self::cantidad($movimiento->saldo_cantidad), self::valor($movimiento->saldo_costo));
            $tipo = TipoMovimiento::from($movimiento->tipo);
            $filas[] = [
                'id' => (int) $movimiento->id, 'fecha' => $movimiento->fecha, 'documento_id' => (int) $movimiento->documento_id, 'lado' => $tipo->lado()->value,
                'documento' => $tipo->label()." {$movimiento->numero}".($movimiento->reversa === null ? '' : " (reversa el {$movimiento->reversa})"),
                'descripcion' => $movimiento->descripcion, 'soporte' => $movimiento->soporte, 'referencia' => $movimiento->referencia,
                'unitario' => Decimales::unitario(abs($costo), abs($cantidad)) / 100.0,
                'entra_cantidad' => $cantidad > 0 ? $cantidad / 10_000.0 : null, 'entra_costo' => $cantidad > 0 ? $costo / 100.0 : null,
                'sale_cantidad' => $cantidad < 0 ? -$cantidad / 10_000.0 : null, 'sale_costo' => $cantidad < 0 ? -$costo / 100.0 : null,
                'saldo_cantidad' => $saldo['cantidad'], 'saldo_unitario' => $saldo['unitario'], 'saldo_costo' => $saldo['costo'],
            ];
        }

        return ['inicial' => self::saldo(...$inicial), 'filas' => $filas, 'totales' => [
            'entra_cantidad' => $totales['entra_cantidad'] / 10_000.0, 'entra_costo' => $totales['entra_costo'] / 100.0,
            'sale_cantidad' => $totales['sale_cantidad'] / 10_000.0, 'sale_costo' => $totales['sale_costo'] / 100.0,
        ]];
    }

    /**
     * Lo que había al terminar un día, con el movimiento que lo dejó así.
     *
     * @param  string  $fecha  Y-m-d
     * @return array{filas: list<array<string, mixed>>, paginacion: Pagination, costo: float}
     */
    public function existencias(string $fecha, string $texto, ?int $bodega, ?int $grupo, Control $control, ?int $porPagina, int $pagina): array
    {
        $like = '%'.addcslashes($texto, '%_\\').'%';
        $ultimos = $this->db->table('inventario_movimientos')->selectRaw('MAX(id)')->where('fecha', '<=', $fecha)->groupBy('existencia_id');
        $consulta = fn (): Builder => $this->db->table('inventario_movimientos as m')->join('inventario_existencias as e', 'e.id', '=', 'm.existencia_id')
            ->join('inventario_articulos as a', 'a.id', '=', 'e.articulo_id')->join('inventario_grupos as g', 'g.id', '=', 'a.grupo_id')->join('inventario_bodegas as b', 'b.id', '=', 'e.bodega_id')
            ->whereIn('m.id', $ultimos)->where('m.saldo_cantidad', '>', 0)->where('e.control', $control->value)
            ->when($bodega !== null, static fn (Builder $filtro): Builder => $filtro->where('e.bodega_id', $bodega))
            ->when($grupo !== null, static fn (Builder $filtro): Builder => $filtro->where('a.grupo_id', $grupo))
            ->when($texto !== '', static fn (Builder $filtro): Builder => $filtro->where(static fn (Builder $donde): Builder => $donde->where('a.codigo', 'like', $like)->orWhere('a.nombre', 'like', $like)));
        $resumen = $consulta()->selectRaw('COUNT(*) AS cuantos, SUM(m.saldo_costo) AS costo')->first();
        $paginacion = new Pagination((int) $resumen->cuantos, $pagina, $porPagina);
        $filas = $consulta()->join('inventario_lineas as l', 'l.id', '=', 'm.linea_id')->join('inventario_documentos as d', 'd.id', '=', 'l.documento_id')
            ->orderBy('g.codigo')->orderBy('a.nombre')->orderBy('m.id')
            ->when($porPagina !== null, static fn (Builder $filtro): Builder => $filtro->offset($paginacion->offset())->limit((int) $porPagina))
            ->get(['m.id', 'm.fecha', 'm.cantidad', 'm.saldo_cantidad', 'm.saldo_costo', 'a.id as articulo_id', 'a.codigo', 'a.nombre', 'a.unidad', 'g.nombre as grupo', 'b.id as bodega_id', 'b.nombre as bodega', 'd.tipo', 'd.numero'])
            ->map(static fn (object $fila): array => [
                'id' => (int) $fila->id, 'articulo_id' => (int) $fila->articulo_id, 'codigo' => $fila->codigo, 'nombre' => $fila->nombre, 'unidad' => $fila->unidad, 'grupo' => $fila->grupo,
                'bodega_id' => (int) $fila->bodega_id, 'bodega' => $fila->bodega, 'fecha' => $fila->fecha, 'documento' => TipoMovimiento::from($fila->tipo)->label()." {$fila->numero}",
                'movimiento' => (float) $fila->cantidad > 0 ? 'Entrada' : 'Salida',
            ] + self::saldo(self::cantidad($fila->saldo_cantidad), self::valor($fila->saldo_costo)))->all();

        return ['filas' => $filas, 'paginacion' => $paginacion, 'costo' => (float) $resumen->costo];
    }

    /**
     * @return array{cantidad: float, unitario: float, costo: float}
     */
    private static function saldo(int $cantidad, int $costo): array
    {
        return ['cantidad' => $cantidad / 10_000.0, 'unitario' => Decimales::unitario($costo, $cantidad) / 100.0, 'costo' => $costo / 100.0];
    }

    private static function cantidad(mixed $texto): int
    {
        return (int) Decimales::leer((string) $texto, Decimales::CANTIDAD);
    }

    private static function valor(mixed $texto): int
    {
        return (int) Decimales::leer((string) $texto, Decimales::VALOR);
    }
}

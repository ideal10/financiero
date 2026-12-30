<?php

declare(strict_types=1);

namespace Modules\Almacen\Inventario;

use App\Pagination;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Lee los catálogos del inventario y lo que ofrecen sus formularios.
 */
final readonly class CatalogoRepository
{
    /** Las cuentas de lo que se compra para vender o entregar gratis; lo de consumo propio va en 1514. */
    private const string CUENTA_PARA_DISTRIBUIR = '1510';

    /**
     * @param  string  $hoy  Y-m-d
     */
    public function __construct(private Connection $db, private string $hoy)
    {
    }

    /**
     * @return array{filas: list<array<string, mixed>>, paginacion: Pagination}
     */
    public function buscar(Catalogo $catalogo, string $texto, ?int $porPagina = null, int $pagina = 1): array
    {
        $like = '%'.addcslashes($texto, '%_\\').'%';
        $consulta = fn (): Builder => $this->db->table($catalogo->value.' as c')->when($texto !== '', fn (Builder $filtro): Builder => $filtro
            ->where(fn (Builder $donde): Builder => $donde->where('c.codigo', 'like', $like)->orWhere('c.nombre', 'like', $like)));
        $paginacion = new Pagination($consulta()->count(), $pagina, $porPagina);
        $filas = $consulta()->select('c.*')
            ->when($catalogo === Catalogo::Articulos, static fn (Builder $filtro): Builder => $filtro->join('inventario_grupos as g', 'g.id', '=', 'c.grupo_id')->addSelect('g.nombre as grupo'))
            ->orderBy('c.codigo')
            ->when($porPagina !== null, static fn (Builder $filtro): Builder => $filtro->offset($paginacion->offset())->limit((int) $porPagina))
            ->get()->map(static fn (object $fila): array => ['activo' => (bool) $fila->activo] + (array) $fila)->all();

        if ($catalogo === Catalogo::Grupos) {
            $conceptos = array_column($this->conceptosInventario(), null, 'codigo');
            $filas = array_map(static fn (array $fila): array => $fila + [
                'metodo_nombre' => MetodoValoracion::from($fila['metodo'])->label(),
                'cuenta' => $conceptos[$fila['concepto']]['cuenta'] ?? '',
                'concepto_nombre' => $conceptos[$fila['concepto']]['nombre'] ?? '',
            ], $filas);
        }

        return ['filas' => $filas, 'paginacion' => $paginacion];
    }

    /**
     * @return array<string, mixed>|null null si no hay uno con ese código
     */
    public function articulo(string $codigo): ?array
    {
        $fila = $this->db->table('inventario_articulos')->where('codigo', $codigo)->first(['id', 'codigo', 'nombre', 'unidad']);

        return $fila === null ? null : (array) $fila;
    }

    /**
     * Los conceptos contables que puede tener un grupo, con la cuenta que rige hoy.
     *
     * @return list<array{codigo: string, nombre: string, cuenta: string}>
     */
    public function conceptosInventario(): array
    {
        return $this->conceptos(['AE'], 'debito');
    }

    /**
     * Las contrapartidas que ofrece un tipo de documento, según los conceptos
     * de Almacén; vacía, cualquier cuenta auxiliar.
     *
     * @return list<array{codigo: string, nombre: string, cuenta: string}>
     */
    public function contrapartidas(TipoMovimiento $tipo): array
    {
        return $tipo->conceptos() === [] ? [] : array_values(array_filter($this->conceptos($tipo->conceptos(), null), static fn (array $concepto): bool => $concepto['cuenta'] !== ''));
    }

    /**
     * @return list<string> las unidades que ya se usan
     */
    public function unidades(): array
    {
        return $this->db->table('inventario_articulos')->distinct()->orderBy('unidad')->pluck('unidad')->all();
    }

    /**
     * @return array{bodegas: list<array<string, mixed>>, centros: list<array<string, mixed>>, dependencias: list<array<string, mixed>>} codigo y nombre de cada uno
     */
    public function opciones(): array
    {
        $listar = static fn (Builder $consulta): array => $consulta->get()->map(static fn (object $fila): array => (array) $fila)->all();

        return [
            'bodegas' => $listar($this->db->table('inventario_bodegas')->select('id', 'codigo', 'nombre')->where('activo', 1)->orderBy('codigo')),
            'centros' => $listar($this->db->table('centrocosto')->select('id_cc as codigo', 'nombre')->where('estado', 'S')->where('entidad', 'S')->orderBy('id_cc')),
            'dependencias' => $listar($this->db->table('planacareas')->select('codarea as codigo', 'nombrearea as nombre')->where('estado', 'S')->orderBy('nombrearea')),
        ];
    }

    /**
     * Los artículos para un documento, con lo que hay en la bodega: para una
     * entrada, los activos; para lo demás, los que tienen existencia.
     *
     * @return array{filas: list<array<string, mixed>>, paginacion: Pagination}
     */
    public function articulosPara(Lado $lado, int $bodega, Control $control, string $texto, ?int $porPagina, int $pagina): array
    {
        $like = '%'.addcslashes($texto, '%_\\').'%';
        $consulta = fn (): Builder => $this->db->table('inventario_articulos as a')
            ->join('inventario_grupos as g', 'g.id', '=', 'a.grupo_id')
            ->leftJoin('inventario_existencias as e', static fn ($union) => $union->on('e.articulo_id', '=', 'a.id')->where('e.bodega_id', $bodega)->where('e.control', $control->value))
            ->when($lado === Lado::Entrada, static fn (Builder $filtro): Builder => $filtro->where('a.activo', 1), static fn (Builder $filtro): Builder => $filtro->where('e.cantidad', '>', 0))
            ->when($texto !== '', static fn (Builder $filtro): Builder => $filtro->where(static fn (Builder $donde): Builder => $donde->where('a.codigo', 'like', $like)->orWhere('a.nombre', 'like', $like)));
        $paginacion = new Pagination($consulta()->count(), $pagina, $porPagina);
        $cuentas = array_column($this->conceptosInventario(), 'cuenta', 'codigo');
        $filas = $consulta()->select('a.id', 'a.codigo', 'a.nombre', 'a.unidad', 'g.metodo', 'g.concepto')->selectRaw('COALESCE(e.cantidad, 0) AS existencia')
            ->orderBy('a.nombre')->orderBy('a.id')
            ->when($porPagina !== null, static fn (Builder $filtro): Builder => $filtro->offset($paginacion->offset())->limit((int) $porPagina))
            ->get()->map(static fn (object $fila): array => [
                'id' => (int) $fila->id, 'codigo' => $fila->codigo, 'nombre' => $fila->nombre, 'unidad' => $fila->unidad, 'existencia' => (float) $fila->existencia,
                'pide_referencia' => $fila->metodo === MetodoValoracion::Especifica->value,
                'para_distribuir' => str_starts_with($cuentas[$fila->concepto] ?? '', self::CUENTA_PARA_DISTRIBUIR),
            ])->all();

        return ['filas' => $filas, 'paginacion' => $paginacion];
    }

    /**
     * Las series y lotes de los que puede salir un artículo.
     *
     * @return list<array{id: int, referencia: string, cantidad: float}>
     */
    public function capas(int $articulo, int $bodega, Control $control): array
    {
        return $this->db->table('inventario_capas as c')->join('inventario_existencias as e', 'e.id', '=', 'c.existencia_id')
            ->where(['e.articulo_id' => $articulo, 'e.bodega_id' => $bodega, 'e.control' => $control->value])->where('c.cantidad', '>', 0)
            ->orderBy('c.id')->get(['c.id', 'c.referencia', 'c.cantidad'])
            ->map(static fn (object $capa): array => ['id' => (int) $capa->id, 'referencia' => $capa->referencia, 'cantidad' => (float) $capa->cantidad])->all();
    }

    /**
     * @param  list<string>  $tipos
     * @param  string|null  $lado  'debito' o 'credito' para solo esas cuentas
     * @return list<array{codigo: string, nombre: string, cuenta: string}> una fila por cuenta; la de un concepto sin cuentas queda vacía
     */
    private function conceptos(array $tipos, ?string $lado): array
    {
        $conceptos = $this->db->table('conceptoscontables')->where('modulo', '5')->whereIn('tipo', $tipos)->orderBy('tipo')->orderBy('codigo')->get(['codigo', 'nombre', 'tipo']);
        $cuentas = $this->db->table('conceptoscontables_det')->where('modulo', '5')->whereIn('tipo', $tipos)->where('estado', 'S')->where('cuenta', '<>', '')->where('fechainicial', '<=', $this->hoy)
            ->when($lado !== null, static fn (Builder $filtro): Builder => $filtro->where((string) $lado, 'S'))
            ->orderByDesc('fechainicial')->orderByDesc('id_det')->get(['codigo', 'tipo', 'cuenta', 'fechainicial'])->groupBy(static fn (object $fila): string => "{$fila->tipo}|{$fila->codigo}");

        $filas = [];
        foreach ($conceptos as $concepto) {
            $suyas = $cuentas["{$concepto->tipo}|{$concepto->codigo}"] ?? collect();
            // Un concepto puede tener varias cuentas que rigen desde el mismo día.
            $vigentes = $suyas->where('fechainicial', $suyas->first()?->fechainicial)->pluck('cuenta')->unique()->sort()->values()->all() ?: [''];
            foreach ($lado === null ? $vigentes : [$suyas->first()->cuenta ?? ''] as $cuenta) {
                $filas[] = ['codigo' => (string) $concepto->codigo, 'nombre' => trim((string) $concepto->nombre), 'cuenta' => (string) $cuenta];
            }
        }

        return $filas;
    }
}

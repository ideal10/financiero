<?php

declare(strict_types=1);

namespace Modules\Almacen\Inventario;

use App\Pagination;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Tesoreria\Tercero\TerceroRecord;

/**
 * Lee los documentos del inventario.
 */
final readonly class DocumentoRepository
{
    /** Cómo quedó un documento: no se edita, así que sale de sus reversiones. */
    private const string ESTADO = "CASE WHEN d.reversa_id IS NOT NULL THEN 'reversion' WHEN r.id IS NOT NULL THEN 'reversado' ELSE 'registrado' END";

    private const string COSTO = '(SELECT COALESCE(SUM(l.costo), 0) FROM inventario_lineas l WHERE l.documento_id = d.id)';

    public function __construct(private Connection $db)
    {
    }

    /**
     * @return array{filas: list<array<string, mixed>>, paginacion: Pagination}
     */
    public function search(DocumentoSearch $search): array
    {
        $consulta = fn (): Builder => $this->conFiltros($search)
            ->when($search->numero === null && $search->estado !== '', static fn (Builder $filtro): Builder => $filtro->whereRaw(self::ESTADO.' = ?', [$search->estado]));
        $paginacion = new Pagination($consulta()->count(), $search->pagina, $search->porPagina);
        $filas = $this->conDatos($consulta())->orderByDesc('d.fecha')->orderByDesc('d.id')
            ->when($search->porPagina !== null, static fn (Builder $filtro): Builder => $filtro->offset($paginacion->offset())->limit((int) $search->porPagina))
            ->get()->map(self::fila(...))->all();

        return ['filas' => $filas, 'paginacion' => $paginacion];
    }

    /**
     * Cuántos hay en cada estado con los demás filtros, y cuánto suman.
     *
     * @return array<string, array{count: int, amount: float}>
     */
    public function statusTotals(DocumentoSearch $search): array
    {
        $totales = array_fill_keys(array_keys(DocumentoSearch::ESTADOS), ['count' => 0, 'amount' => 0.0]);
        foreach ($this->conFiltros($search)->selectRaw(self::ESTADO.' AS estado, COUNT(*) AS cuantos, SUM('.self::COSTO.') AS costo')->groupBy('estado')->get() as $fila) {
            $totales[$fila->estado] = ['count' => (int) $fila->cuantos, 'amount' => (float) $fila->costo];
        }

        return $totales;
    }

    /**
     * Un documento con sus líneas y los números que lo rodean en su tipo; null si no es
     * de ese lado.
     *
     * @return array<string, mixed>|null
     */
    public function find(Lado $lado, int $id): ?array
    {
        $fila = $this->conDatos($this->desde($lado))->where('d.id', $id)
            ->addSelect('d.soporte', 'd.rp', 'd.rp_vigencia', 'd.comprobante_tipo', 'd.comprobante_numero', 'd.dependencia', 'd.creado_en', 'o.numero as reversa_numero', 'o.id as reversa_id', 'r.id as reversion_id', 'r.numero as reversion_numero')
            ->leftJoin('inventario_documentos as o', 'o.id', '=', 'd.reversa_id')->first();
        if ($fila === null) {
            return null;
        }
        $vecino = fn (string $signo, string $orden): ?int => ((int) $this->db->table('inventario_documentos')->where('tipo', $fila->tipo)->where('numero', $signo, $fila->numero)->orderBy('numero', $orden)->value('numero')) ?: null;

        return self::fila($fila) + [
            'soporte' => $fila->soporte,
            'rp' => $fila->rp === null ? '' : "{$fila->rp} de {$fila->rp_vigencia}",
            'comprobante' => $fila->comprobante_numero === null ? '' : "{$fila->comprobante_tipo} - {$fila->comprobante_numero}",
            'dependencia' => $fila->dependencia === null ? '' : (string) $this->db->table('planacareas')->where('codarea', $fila->dependencia)->value('nombrearea'),
            'creado_en' => $fila->creado_en,
            'usuario' => (string) $this->db->table('usuarios')->where('id_usu', $fila->usuario_id)->value('nom_usu'),
            'reversa' => $fila->reversa_id === null ? null : ['id' => (int) $fila->reversa_id, 'numero' => (int) $fila->reversa_numero],
            'reversion' => $fila->reversion_id === null ? null : ['id' => (int) $fila->reversion_id, 'numero' => (int) $fila->reversion_numero],
            'anterior' => $vecino('<', 'desc'),
            'siguiente' => $vecino('>', 'asc'),
            'lineas' => $this->lineas($id),
        ];
    }

    /**
     * El id de un número de un tipo, para las flechas de Ver.
     */
    public function idDe(TipoMovimiento $tipo, int $numero): ?int
    {
        return ((int) $this->db->table('inventario_documentos')->where(['tipo' => $tipo->value, 'numero' => $numero])->value('id')) ?: null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function lineas(int $documento): array
    {
        return $this->db->table('inventario_lineas as l')->join('inventario_articulos as a', 'a.id', '=', 'l.articulo_id')
            ->leftJoin('centrocosto as c', 'c.id_cc', '=', 'l.centro_costo')->leftJoin('cuentasnicsp as n', 'n.cuenta', '=', 'l.cuenta')
            ->where('l.documento_id', $documento)->orderBy('l.orden')
            ->get(['l.id', 'a.codigo', 'a.nombre', 'a.unidad', 'l.cantidad', 'l.costo', 'l.referencia', 'l.centro_costo', 'c.nombre as centro_nombre', 'l.cuenta', 'n.nombre as cuenta_nombre'])
            ->map(static fn (object $linea): array => [
                'cantidad' => (float) $linea->cantidad, 'costo' => (float) $linea->costo,
                'unitario' => Decimales::unitario((int) Decimales::leer((string) $linea->costo, Decimales::VALOR), (int) Decimales::leer((string) $linea->cantidad, Decimales::CANTIDAD)) / 100,
            ] + (array) $linea)->all();
    }

    private function desde(Lado $lado): Builder
    {
        return $this->db->table('inventario_documentos as d')->leftJoin('inventario_documentos as r', 'r.reversa_id', '=', 'd.id')
            ->join('inventario_bodegas as b', 'b.id', '=', 'd.bodega_id')->leftJoin('inventario_bodegas as t', 't.id', '=', 'd.bodega_destino_id')
            // Con la codificación de `terceros`, que es otra, para que use su índice.
            ->leftJoin('terceros as p', 'p.cedulanit', '=', $this->db->raw('CONVERT(d.tercero USING utf8) COLLATE utf8_spanish2_ci'))
            ->whereIn('d.tipo', array_column($lado->tipos(), 'value'));
    }

    private function conFiltros(DocumentoSearch $search): Builder
    {
        $consulta = $this->desde($search->lado);
        if ($search->numero !== null) {
            return $consulta->where('d.numero', $search->numero);
        }
        $like = '%'.addcslashes($search->texto, '%_\\').'%';

        return $consulta
            ->when($search->texto !== '', static fn (Builder $filtro): Builder => $filtro->where(static fn (Builder $donde): Builder => $donde
                ->where('d.descripcion', 'like', $like)->orWhere('d.soporte', 'like', $like)->orWhere('d.tercero', 'like', $like)
                ->orWhereRaw(TerceroRecord::nameSql('p').' LIKE ?', [$like])
                ->orWhereExists(static fn (Builder $linea): Builder => $linea->from('inventario_lineas as l')->join('inventario_articulos as a', 'a.id', '=', 'l.articulo_id')
                    ->whereColumn('l.documento_id', 'd.id')->where(static fn (Builder $articulo): Builder => $articulo->where('a.nombre', 'like', $like)->orWhere('a.codigo', 'like', $like)))))
            ->when($search->valor !== null, static fn (Builder $filtro): Builder => $filtro->whereRaw(self::COSTO.' = ROUND(?, 2)', [$search->valor]))
            ->when($search->tipo !== '', static fn (Builder $filtro): Builder => $filtro->where('d.tipo', $search->tipo))
            ->when($search->control !== '', static fn (Builder $filtro): Builder => $filtro->where('d.control', $search->control))
            ->when($search->bodega !== null, static fn (Builder $filtro): Builder => $filtro->where(static fn (Builder $donde): Builder => $donde->where('d.bodega_id', $search->bodega)->orWhere('d.bodega_destino_id', $search->bodega)))
            ->when($search->conFechas() && $search->desde !== '', static fn (Builder $filtro): Builder => $filtro->where('d.fecha', '>=', $search->desde))
            ->when($search->conFechas() && $search->hasta !== '', static fn (Builder $filtro): Builder => $filtro->where('d.fecha', '<=', $search->hasta));
    }

    private function conDatos(Builder $consulta): Builder
    {
        return $consulta->select('d.id', 'd.tipo', 'd.numero', 'd.fecha', 'd.control', 'd.descripcion', 'd.tercero', 'd.usuario_id', 'b.nombre as bodega', 't.nombre as destino')
            ->selectRaw(self::ESTADO.' AS estado, '.self::COSTO.' AS costo, '.TerceroRecord::nameSql('p').' AS tercero_nombre');
    }

    /**
     * @return array<string, mixed>
     */
    private static function fila(object $fila): array
    {
        return [
            'id' => (int) $fila->id, 'tipo' => $fila->tipo, 'tipo_nombre' => TipoMovimiento::from($fila->tipo)->label(), 'numero' => (int) $fila->numero, 'fecha' => $fila->fecha,
            'control' => $fila->control, 'control_nombre' => Control::from($fila->control)->label(), 'descripcion' => $fila->descripcion,
            'tercero' => $fila->tercero, 'tercero_nombre' => (string) $fila->tercero_nombre, 'bodega' => $fila->bodega, 'destino' => (string) $fila->destino,
            'costo' => (float) $fila->costo, 'estado' => $fila->estado,
        ];
    }
}

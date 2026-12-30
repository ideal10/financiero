<?php

declare(strict_types=1);

namespace Modules\Almacen\Inventario;

use App\Pagination;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Tesoreria\Tercero\TerceroRecord;

/**
 * Las compras del inventario que llegaron por un registro presupuestal. Las
 * reversadas no cuentan.
 */
final readonly class EntradasPorRp
{
    /** El destino de compra de lo que va al almacén (`almdestinocompra`). */
    private const string DESTINO_ALMACEN = '01';

    public function __construct(private Connection $db)
    {
    }

    /**
     * @param  int|null  $vigencia  null: de cualquiera
     */
    public function total(int $rp, ?int $vigencia = null): float
    {
        // Hasta que alguien inicie sesión después de actualizar, la entidad no tiene las tablas.
        if (! $this->db->getSchemaBuilder()->hasTable('inventario_documentos')) {
            return 0.0;
        }

        return (float) $this->compras()->join('inventario_lineas as l', 'l.documento_id', '=', 'd.id')->where('d.rp', $rp)
            ->when($vigencia !== null, static fn (Builder $filtro): Builder => $filtro->where('d.rp_vigencia', $vigencia))->sum('l.costo');
    }

    /**
     * @return list<array{numero: int, fecha: string, costo: float}>
     */
    public function documentos(int $rp, int $vigencia): array
    {
        return $this->compras()->join('inventario_lineas as l', 'l.documento_id', '=', 'd.id')->where(['d.rp' => $rp, 'd.rp_vigencia' => $vigencia])
            ->groupBy('d.id', 'd.numero', 'd.fecha')->orderBy('d.numero')->selectRaw('d.numero, d.fecha, SUM(l.costo) AS costo')->get()
            ->map(static fn (object $fila): array => ['numero' => (int) $fila->numero, 'fecha' => (string) $fila->fecha, 'costo' => (float) $fila->costo])->all();
    }

    /**
     * Las compras de esos días, tengan RP o no: numero, fecha, rp y costo.
     */
    public function entre(string $desde, string $hasta): Builder
    {
        return $this->compras()->join('inventario_lineas as l', 'l.documento_id', '=', 'd.id')->whereBetween('d.fecha', [$desde, $hasta])
            ->groupBy('d.id', 'd.numero', 'd.fecha', 'd.rp')->orderBy('d.numero')->selectRaw('d.numero, d.fecha, d.rp, SUM(l.costo) AS costo');
    }

    /**
     * Los RP con compras para el almacén, los más nuevos primero, y cuánto de
     * cada uno falta por entrar: en las tablas de antes y en estas.
     *
     * @return array{filas: list<array<string, mixed>>, paginacion: Pagination}
     */
    public function buscarRp(string $texto, ?int $porPagina, int $pagina): array
    {
        $consulta = $this->db->table('ccpetrp as r')
            ->joinSub(
                $this->db->table('ccpetdc_detalle')->where('destino_compra', self::DESTINO_ALMACEN)->groupBy('idrp', 'vigencia')->selectRaw('idrp, vigencia, SUM(valor) AS valor'),
                'c',
                static fn ($cruce) => $cruce->on('c.idrp', '=', 'r.consvigencia')->on('c.vigencia', '=', 'r.vigencia'),
            )
            ->where('r.tipo_mov', '201')->whereNotIn('r.estado', ['N', 'R'])
            ->when($texto !== '', static fn (Builder $filtro): Builder => $filtro->where(static fn (Builder $donde): Builder => $donde
                ->where('r.consvigencia', 'like', $texto.'%')->orWhere('r.detalle', 'like', '%'.addcslashes($texto, '%_\\').'%')));
        $paginacion = new Pagination((clone $consulta)->count(), $pagina, $porPagina);
        $filas = $consulta->orderByDesc('r.vigencia')->orderByDesc('r.consvigencia')
            ->when($porPagina !== null, static fn (Builder $filtro): Builder => $filtro->offset($paginacion->offset())->limit((int) $porPagina))
            ->select('r.consvigencia', 'r.vigencia', 'r.detalle', 'r.tercero', 'c.valor')
            ->selectSub($this->db->table('terceros as p')->selectRaw(TerceroRecord::nameSql('p'))->whereRaw('p.cedulanit = CONVERT(r.tercero USING utf8) COLLATE utf8_spanish2_ci')->limit(1), 'tercero_nombre')->get()
            ->map(fn (object $fila): array => [
                'rp' => (int) $fila->consvigencia, 'vigencia' => (int) $fila->vigencia, 'detalle' => (string) $fila->detalle, 'tercero' => (string) $fila->tercero, 'tercero_nombre' => (string) $fila->tercero_nombre,
                'valor' => (float) $fila->valor,
                'saldo' => round((float) $fila->valor - $this->total((int) $fila->consvigencia, (int) $fila->vigencia) - $this->totalAnterior((int) $fila->consvigencia, (int) $fila->vigencia), 2),
            ])->all();

        return ['filas' => $filas, 'paginacion' => $paginacion];
    }

    private function totalAnterior(int $rp, int $vigencia): float
    {
        // Una entidad que nunca llevó almacén puede no tener la tabla.
        if (! $this->db->getSchemaBuilder()->hasTable('almginventario')) {
            return 0.0;
        }

        return (float) $this->db->table('almginventario')->where(['codmov' => (string) $rp, 'vigenciadoc' => $vigencia, 'tipomov' => 1, 'tiporeg' => '01', 'estado' => 'S'])->sum('valortotal');
    }

    private function compras(): Builder
    {
        return $this->db->table('inventario_documentos as d')->where('d.tipo', TipoMovimiento::Compra->value)->whereNull('d.reversa_id')
            ->whereNotExists(static fn (Builder $reversion): Builder => $reversion->from('inventario_documentos as r')->whereColumn('r.reversa_id', 'd.id'));
    }
}

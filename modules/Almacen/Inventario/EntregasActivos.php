<?php

declare(strict_types=1);

namespace Modules\Almacen\Inventario;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Lo que Almacén entregó a activos fijos, para su orden de activación. Las
 * reversadas no cuentan.
 */
final readonly class EntregasActivos
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @param  string  $fecha  Y-m-d
     * @return list<array{numero: int, descripcion: string, fecha: string, costo: float}>
     */
    public function hasta(string $fecha): array
    {
        // Hasta que alguien inicie sesión después de actualizar, la entidad no tiene las tablas.
        if (! $this->db->getSchemaBuilder()->hasTable('inventario_documentos')) {
            return [];
        }

        return $this->db->table('inventario_documentos as d')->join('inventario_lineas as l', 'l.documento_id', '=', 'd.id')
            ->where('d.tipo', TipoMovimiento::EntregaActivos->value)->where('d.control', Control::Contable->value)->where('d.fecha', '<=', $fecha)->whereNull('d.reversa_id')
            ->whereNotExists(static fn (Builder $reversion): Builder => $reversion->from('inventario_documentos as r')->whereColumn('r.reversa_id', 'd.id'))
            ->groupBy('d.id', 'd.numero', 'd.descripcion', 'd.fecha')->orderBy('d.numero')->selectRaw('d.numero, d.descripcion, d.fecha, SUM(l.costo) AS costo')->get()
            ->map(static fn (object $fila): array => ['numero' => (int) $fila->numero, 'descripcion' => (string) $fila->descripcion, 'fecha' => (string) $fila->fecha, 'costo' => (float) $fila->costo])->all();
    }
}

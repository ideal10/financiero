<?php

declare(strict_types=1);

namespace Modules\Almacen\Kardex;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Los cuatro reportes, todos calculados de `kardex_movimientos`.
 */
final readonly class ReporteRepository
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @return array{filas: list<array<string, mixed>>, totales: array<string, float>}
     */
    public function read(Reporte $reporte, FiltrosReporte $filtros): array
    {
        return match ($reporte) {
            Reporte::Existencias => $this->existencias($filtros),
            Reporte::Kardex => $this->kardex($filtros),
            Reporte::Movimientos => $this->movimientos($filtros),
            Reporte::Correcciones => $this->correcciones($filtros),
        };
    }

    /**
     * Lo que había al cierre de una fecha. El tipo de documento deja solo lo
     * que tuvo movimientos de ese tipo: la existencia sigue completa.
     *
     * @return array{filas: list<array<string, mixed>>, totales: array<string, float>}
     */
    private function existencias(FiltrosReporte $filtros): array
    {
        $rows = $this->base($filtros)->join('kardex_categorias as g', 'g.id', '=', 'a.categoria_id')
            ->when($filtros->tipo !== null, static fn (Builder $query): Builder => $query->whereExists(static fn (Builder $tipo) => $tipo->selectRaw('1')->from(Libro::MOVIMIENTOS.' as mt')->join(DocumentoRepository::TABLE.' as dt', 'dt.id', '=', 'mt.documento_id')
                ->whereColumn('mt.articulo_id', 'm.articulo_id')->whereColumn('mt.bodega_id', 'm.bodega_id')->whereColumn('mt.flujo', 'm.flujo')->where('mt.fecha', '<=', $filtros->hasta)->where('dt.tipo_id', $filtros->tipo)))
            ->groupBy('a.id', 'a.codigo', 'a.nombre', 'g.nombre', 'u.sigla', 'b.id', 'b.codigo', 'b.nombre', 'b.metodo', 'm.flujo')
            ->when(! $filtros->conCeros, static fn (Builder $query): Builder => $query->havingRaw('SUM(m.cantidad) <> 0 OR SUM(m.valor) <> 0'))
            ->orderBy('a.codigo')->orderBy('b.codigo')->orderBy('m.flujo')
            ->get(['a.id', 'a.codigo', 'a.nombre', 'g.nombre as categoria', 'u.sigla', 'b.id as bodega_id', 'b.codigo as bodega_codigo', 'b.nombre as bodega_nombre', 'b.metodo', 'm.flujo', $this->db->raw('SUM(m.cantidad) AS cantidad'), $this->db->raw('SUM(m.valor) AS valor')]);

        $filas = $rows->map(static fn (object $row): array => [
            'id' => "{$row->id}-{$row->bodega_id}-{$row->flujo}", 'articulo_id' => (int) $row->id, 'bodega_id' => (int) $row->bodega_id, 'flujo_valor' => (string) $row->flujo,
            'codigo' => (string) $row->codigo, 'articulo' => (string) $row->nombre, 'categoria' => (string) $row->categoria, 'bodega' => "{$row->bodega_codigo} - {$row->bodega_nombre}", 'flujo' => DatosDocumento::FLUJOS[$row->flujo],
            'metodo' => self::metodo((string) $row->metodo), 'unidad' => (string) $row->sigla, 'cantidad' => (float) $row->cantidad, 'unitario' => self::unitario((float) $row->valor, (float) $row->cantidad), 'valor' => (float) $row->valor,
        ])->all();

        return ['filas' => $filas, 'totales' => ['valor' => self::suma($filas, 'valor')]];
    }

    /**
     * Cada movimiento con el saldo que dejó. Lo que revierte una salida entra,
     * y lo que revierte una entrada sale: así el saldo inicial, más lo que
     * entró, menos lo que salió, da siempre el final.
     *
     * @return array{filas: list<array<string, mixed>>, totales: array<string, float>}
     */
    private function kardex(FiltrosReporte $filtros): array
    {
        $antes = $filtros->desde === '' ? null : $this->db->table(Libro::MOVIMIENTOS)->where(['articulo_id' => $filtros->articulo, 'bodega_id' => $filtros->bodega, 'flujo' => $filtros->flujo])->where('fecha', '<', $filtros->desde)
            ->selectRaw('SUM(cantidad) AS cantidad, SUM(valor) AS valor')->first();
        $cantidad = Cifras::cantidad($antes?->cantidad);
        $valor = Cifras::valor($antes?->valor);
        $vacia = array_fill_keys(['entrada_cantidad', 'entrada_unitario', 'entrada_valor', 'salida_cantidad', 'salida_unitario', 'salida_valor'], null);
        $saldo = static fn (int $cantidad, int $valor): array => ['saldo_cantidad' => $cantidad / Cifras::CANTIDAD, 'saldo_unitario' => self::unitario($valor / Cifras::VALOR, $cantidad / Cifras::CANTIDAD), 'saldo_valor' => $valor / Cifras::VALOR];
        $filas = [['id' => 0, 'documento_id' => null, 'fecha' => '', 'documento' => 'Saldo inicial', 'detalle' => '', 'clase' => ''] + $vacia + $saldo($cantidad, $valor)];
        $suma = ['entrada_cantidad' => 0, 'entrada_valor' => 0, 'salida_cantidad' => 0, 'salida_valor' => 0];

        $movimientos = $this->base($filtros)->leftJoin(Libro::MOVIMIENTOS.' as o', 'o.id', '=', 'm.revierte_id')->leftJoin(DocumentoRepository::TABLE.' as od', 'od.id', '=', 'o.documento_id')->leftJoin('kardex_tipos as ot', 'ot.id', '=', 'od.tipo_id')
            ->orderBy('m.fecha')->orderBy('m.id')->select(['m.*', 't.nombre as tipo', 'd.numero', 'd.tercero_nombre', 'd.observacion'])->selectRaw("CONCAT(ot.nombre, ' ', od.numero) AS revierte")->get();
        foreach ($movimientos as $row) {
            $mueve = Cifras::cantidad($row->cantidad);
            $vale = Cifras::valor($row->valor);
            $cantidad += $mueve;
            $valor += $vale;
            // Una regularización no lleva unidades: su signo lo da el valor.
            $lado = ($mueve ?: $vale) > 0 ? 'entrada' : 'salida';
            $suma["{$lado}_cantidad"] += abs($mueve);
            $suma["{$lado}_valor"] += abs($vale);
            $filas[] = [
                'id' => (int) $row->id, 'documento_id' => (int) $row->documento_id, 'fecha' => (string) $row->fecha, 'documento' => "{$row->tipo} {$row->numero}", 'clase' => (string) $row->clase,
                'detalle' => match ($row->clase) {
                    Apunte::REVERSION => "Revierte {$row->revierte}",
                    Apunte::REGULARIZACION => 'Corrige el costo de lo que salió sin existencia',
                    default => (string) ($row->tercero_nombre ?: $row->observacion),
                },
                "{$lado}_cantidad" => $mueve === 0 ? null : abs($mueve) / Cifras::CANTIDAD, "{$lado}_unitario" => $mueve === 0 ? null : self::unitario($vale, $mueve / Cifras::CANTIDAD * Cifras::VALOR), "{$lado}_valor" => abs($vale) / Cifras::VALOR,
            ] + $vacia + $saldo($cantidad, $valor);
        }

        return ['filas' => $filas, 'totales' => [
            'entrada_cantidad' => $suma['entrada_cantidad'] / Cifras::CANTIDAD, 'entrada_valor' => $suma['entrada_valor'] / Cifras::VALOR,
            'salida_cantidad' => $suma['salida_cantidad'] / Cifras::CANTIDAD, 'salida_valor' => $suma['salida_valor'] / Cifras::VALOR,
        ] + array_filter($saldo($cantidad, $valor), static fn (?float $cifra): bool => $cifra !== null)];
    }

    /**
     * @return array{filas: list<array<string, mixed>>, totales: array<string, float>}
     */
    private function movimientos(FiltrosReporte $filtros): array
    {
        $filas = $this->base($filtros)->when($filtros->tipo !== null, static fn (Builder $query): Builder => $query->where('d.tipo_id', $filtros->tipo))
            ->when($filtros->estado !== null, static fn (Builder $query): Builder => $query->where('d.estado', $filtros->estado->value))
            ->when($filtros->texto !== '', static fn (Builder $query): Builder => $query->whereRaw("CONCAT_WS(' ', t.nombre, d.numero, d.tercero_nombre, d.soporte_numero, d.usuario_nombre) LIKE ?", ["%{$filtros->texto}%"]))
            ->orderBy('m.fecha')->orderBy('m.id')->get($this->columns())
            ->map(static fn (object $row): array => self::movimiento($row) + ['estado_nombre' => EstadoDocumento::from((string) $row->estado)->label(), 'estado_tono' => EstadoDocumento::from((string) $row->estado)->tone(), 'tercero' => (string) $row->tercero_nombre])->all();

        return ['filas' => $filas, 'totales' => ['valor' => self::suma($filas, 'valor')]];
    }

    /**
     * @return array{filas: list<array<string, mixed>>, totales: array<string, float>}
     */
    private function correcciones(FiltrosReporte $filtros): array
    {
        $filas = $this->base($filtros)->where('m.clase', Apunte::REVERSION)->join(Libro::MOVIMIENTOS.' as o', 'o.id', '=', 'm.revierte_id')->join(DocumentoRepository::TABLE.' as od', 'od.id', '=', 'o.documento_id')->join('kardex_tipos as ot', 'ot.id', '=', 'od.tipo_id')
            ->when($filtros->tipo !== null, static fn (Builder $query): Builder => $query->where('od.tipo_id', $filtros->tipo))
            ->when($filtros->texto !== '', static fn (Builder $query): Builder => $query->whereRaw("CONCAT_WS(' ', t.nombre, d.numero, ot.nombre, od.numero, d.motivo, d.usuario_nombre) LIKE ?", ["%{$filtros->texto}%"]))
            ->orderBy('m.fecha')->orderBy('m.id')->get([...$this->columns(), 'd.motivo', 'd.autorizado', 'd.corrige_id', 'ot.nombre as original_tipo', 'od.numero as original_numero', 'od.fecha as original_fecha', 'o.cantidad as movido',
                $this->db->raw(str_replace(['m.cantidad', 'm.id'], ['o.cantidad', 'o.id'], DocumentoRepository::pendingSql()).' AS pendiente')])
            ->map(static fn (object $row): array => self::movimiento($row) + [
                'original' => "{$row->original_tipo} {$row->original_numero}", 'original_id' => (int) $row->corrige_id, 'original_fecha' => (string) $row->original_fecha, 'movido' => abs((float) $row->movido), 'pendiente' => abs((float) $row->pendiente),
                'motivo' => (string) $row->motivo, 'autorizado' => $row->autorizado ? 'Sí' : '',
            ])->all();

        return ['filas' => $filas, 'totales' => ['valor' => self::suma($filas, 'valor')]];
    }

    /**
     * Los movimientos con su documento (d, t), artículo (a, u) y bodega (b),
     * con los filtros que comparten los reportes.
     */
    private function base(FiltrosReporte $filtros): Builder
    {
        $rows = $this->db->table(Libro::MOVIMIENTOS.' as m')->join(DocumentoRepository::TABLE.' as d', 'd.id', '=', 'm.documento_id')->join('kardex_tipos as t', 't.id', '=', 'd.tipo_id')
            ->join('kardex_articulos as a', 'a.id', '=', 'm.articulo_id')->join('kardex_unidades as u', 'u.id', '=', 'a.unidad_id')->join('kardex_bodegas as b', 'b.id', '=', 'm.bodega_id')->where('m.fecha', '<=', $filtros->hasta);
        foreach (['m.articulo_id' => $filtros->articulo, 'a.categoria_id' => $filtros->categoria, 'm.bodega_id' => $filtros->bodega, 'm.flujo' => $filtros->flujo] as $column => $value) {
            if ($value !== null && $value !== '') {
                $rows->where($column, $value);
            }
        }

        return $filtros->desde === '' ? $rows : $rows->where('m.fecha', '>=', $filtros->desde);
    }

    /**
     * @return list<string> lo que lee movimiento()
     */
    private function columns(): array
    {
        return ['m.id', 'm.documento_id', 'm.fecha', 'm.clase', 'm.flujo', 'm.cantidad', 'm.valor', 't.nombre as tipo', 'd.numero', 'd.estado', 'd.tercero_nombre', 'd.usuario_nombre', 'a.codigo', 'a.nombre as articulo', 'b.codigo as bodega_codigo', 'b.nombre as bodega_nombre'];
    }

    /**
     * @return array<string, mixed>
     */
    private static function movimiento(object $row): array
    {
        return [
            'id' => (int) $row->id, 'documento_id' => (int) $row->documento_id, 'fecha' => (string) $row->fecha, 'documento' => "{$row->tipo} {$row->numero}", 'clase' => (string) $row->clase, 'articulo' => "{$row->codigo} - {$row->articulo}",
            'bodega' => "{$row->bodega_codigo} - {$row->bodega_nombre}", 'flujo' => DatosDocumento::FLUJOS[$row->flujo], 'cantidad' => (float) $row->cantidad, 'unitario' => self::unitario((float) $row->valor, (float) $row->cantidad), 'valor' => (float) $row->valor,
            'usuario' => (string) $row->usuario_nombre,
        ];
    }

    private static function unitario(float $valor, float $cantidad): ?float
    {
        return $cantidad === 0.0 ? null : round($valor / $cantidad, 2);
    }

    private static function metodo(string $metodo): string
    {
        return $metodo === Metodo::Promedio->value ? 'Promedio' : mb_strtoupper($metodo);
    }

    /**
     * @param  list<array<string, mixed>>  $filas
     */
    private static function suma(array $filas, string $clave): float
    {
        return round(array_sum(array_column($filas, $clave)), 2);
    }
}

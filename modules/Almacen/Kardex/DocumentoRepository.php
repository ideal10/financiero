<?php

declare(strict_types=1);

namespace Modules\Almacen\Kardex;

use App\Audit\AuditDetail;
use App\Pagination;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Tesoreria\Tercero\TerceroRecord;

/**
 * Lee los documentos del kardex.
 */
final readonly class DocumentoRepository
{
    public const string TABLE = 'kardex_documentos';

    public const string LINEAS = 'kardex_lineas';

    public const array LINE_LABELS = ['articulo' => 'Artículo', 'bodega' => 'Bodega', 'destino' => 'Destino', 'cantidad' => 'Cantidad', 'costo_unitario' => 'Costo unitario', 'impuesto' => 'Impuesto', 'costo_total' => 'Costo'];

    /** El costo de la línea: lo que movió en su bodega o, en un borrador, lo digitado. */
    private const string LINE_COST = "COALESCE((SELECT ABS(SUM(m.valor)) FROM kardex_movimientos m WHERE m.linea_id = l.id AND m.documento_id = l.documento_id AND m.bodega_id = l.bodega_id AND m.clase <> 'regularizacion'), l.costo_total)";

    /** Un traslado saca y entra lo mismo: vale una vez. Un borrador, lo digitado. */
    private const string TOTAL = "COALESCE(
        (SELECT GREATEST(SUM(IF(m.valor > 0, m.valor, 0)), SUM(IF(m.valor < 0, -m.valor, 0))) FROM kardex_movimientos m WHERE m.documento_id = d.id AND m.clase <> 'regularizacion'),
        (SELECT SUM(l.costo_total) FROM kardex_lineas l WHERE l.documento_id = d.id), 0)";

    public function __construct(private Connection $db)
    {
    }

    /**
     * @return array{filas: list<array<string, mixed>>, total: int, paginas: int, estados: array<string, array{count: int}>}
     */
    public function search(DocumentoSearch $search): array
    {
        $matches = $this->matches($search);
        $counts = $this->matches($search)->groupBy('d.estado')->select('d.estado')->selectRaw('COUNT(*) AS cantidad')->pluck('cantidad', 'estado');
        if ($search->estado !== null && $search->numero === null) {
            $matches->where('d.estado', $search->estado->value);
        }
        $pagination = new Pagination((clone $matches)->count(), $search->page, $search->perPage);
        if ($search->perPage !== null) {
            $matches->limit($search->perPage)->offset($pagination->offset());
        }
        $filas = $matches->leftJoin(self::TABLE.' as c', 'c.id', '=', 'd.corrige_id')->leftJoin('kardex_tipos as ct', 'ct.id', '=', 'c.tipo_id')
            ->orderByDesc('d.fecha')->orderByDesc('d.id')->select(['d.*', 't.nombre as tipo', 't.naturaleza'])->selectRaw("CONCAT(ct.nombre, ' ', c.numero) AS corrige, ".self::TOTAL.' AS total')
            ->selectRaw('EXISTS(SELECT 1 FROM '.self::TABLE." r WHERE r.corrige_id = d.id AND r.accion = 'reversion') AS revertido")->get();

        return [
            'filas' => $filas->map(static fn (object $row): array => [
                'id' => (int) $row->id, 'numero' => (int) $row->numero, 'tipo' => (string) $row->tipo, 'naturaleza' => (string) $row->naturaleza, 'fecha' => (string) $row->fecha, 'flujo' => DatosDocumento::FLUJOS[$row->flujo],
                'tercero' => (string) $row->tercero_nombre, 'soporte' => (string) $row->soporte_numero, 'detalle' => (string) ($row->motivo ?: $row->observacion), 'corrige' => (string) $row->corrige,
                'total' => (float) $row->total, 'usuario' => (string) $row->usuario_nombre, 'revertido' => (bool) $row->revertido,
            ] + self::estado((string) $row->estado))->all(),
            'total' => $pagination->total, 'paginas' => $pagination->totalPages(),
            'estados' => array_map(static fn (string $estado): array => ['count' => (int) ($counts[$estado] ?? 0)], array_combine(array_keys(EstadoDocumento::options()), array_keys(EstadoDocumento::options()))),
        ];
    }

    /**
     * El documento con sus líneas, lo que movió y lo que lo corrigió.
     *
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        $row = $this->db->table(self::TABLE.' as d')->join('kardex_tipos as t', 't.id', '=', 'd.tipo_id')->where('d.id', $id)
            ->select(['d.*', 't.nombre as tipo', 't.naturaleza', 't.costo'])->selectRaw(self::TOTAL.' AS total')->first();
        if ($row === null) {
            return null;
        }

        return [
            'id' => (int) $row->id, 'tipo_id' => (int) $row->tipo_id, 'tipo' => (string) $row->tipo, 'naturaleza' => (string) $row->naturaleza, 'costo' => (string) $row->costo,
            'numero' => (int) $row->numero, 'nombre' => "{$row->tipo} {$row->numero}", 'fecha' => (string) $row->fecha, 'flujo' => (string) $row->flujo, 'flujo_nombre' => DatosDocumento::FLUJOS[$row->flujo],
            'tercero' => (string) $row->tercero_documento, 'tercero_nombre' => (string) $row->tercero_nombre, 'soporte' => (string) $row->soporte_numero, 'soporte_fecha' => (string) $row->soporte_fecha,
            'observacion' => (string) $row->observacion, 'motivo' => (string) $row->motivo, 'accion' => (string) $row->accion, 'autorizado' => (bool) $row->autorizado, 'llave' => (string) $row->llave,
            'usuario' => (string) $row->usuario_nombre, 'creado_en' => (string) $row->creado_en, 'confirmado_en' => (string) $row->confirmado_en, 'total' => (float) $row->total,
            'origen' => $this->named($row->origen_id === null ? null : (int) $row->origen_id), 'corrige' => $this->named($row->corrige_id === null ? null : (int) $row->corrige_id),
            'relacionados' => $this->related($id), 'lineas' => $this->lines($id), 'movimientos' => $this->movements($id),
        ] + self::estado((string) $row->estado);
    }

    public function idOf(int $tipo, int $numero): ?int
    {
        $id = $this->db->table(self::TABLE)->where(['tipo_id' => $tipo, 'numero' => $numero])->value('id');

        return $id === null ? null : (int) $id;
    }

    public function idOfLlave(string $llave): ?int
    {
        $id = $this->db->table(self::TABLE)->where('llave', $llave)->value('id');

        return $id === null ? null : (int) $id;
    }

    /**
     * @return array{previous: int|null, next: int|null} por número, en su tipo
     */
    public function neighbours(int $tipo, int $numero): array
    {
        $previous = $this->db->table(self::TABLE)->where('tipo_id', $tipo)->where('numero', '<', $numero)->max('numero');
        $next = $this->db->table(self::TABLE)->where('tipo_id', $tipo)->where('numero', '>', $numero)->min('numero');

        return ['previous' => $previous === null ? null : (int) $previous, 'next' => $next === null ? null : (int) $next];
    }

    /**
     * @throws InvalidKardex
     */
    public function terceroNombre(string $documento): string
    {
        $row = $this->db->table('terceros')->where('cedulanit', $documento)->first(TerceroRecord::NAME_COLUMNS);

        return $row === null ? throw new InvalidKardex('El tercero no existe.') : mb_substr(TerceroRecord::name($row), 0, 255);
    }

    /**
     * Los movimientos que puede devolver una devolución: salidas si entra,
     * entradas si sale. Con d, el documento.
     */
    public function returnable(string $naturaleza): Builder
    {
        return $this->db->table(Libro::MOVIMIENTOS.' as m')->join(self::TABLE.' as d', 'd.id', '=', 'm.documento_id')->join('kardex_tipos as t', 't.id', '=', 'd.tipo_id')
            ->where('m.clase', Apunte::NORMAL)->where('d.estado', EstadoDocumento::Confirmado->value)->whereNull('m.origen_id')->where('t.naturaleza', $naturaleza === 'entrada' ? 'salida' : 'entrada');
    }

    /**
     * Las líneas de un documento que todavía se pueden devolver.
     *
     * @return array{filas: list<array<string, mixed>>, paginacion: Pagination}
     */
    public function returnables(string $naturaleza, string $flujo, string $text, ?int $perPage, int $page): array
    {
        $matches = $this->returnable($naturaleza)->join('kardex_articulos as a', 'a.id', '=', 'm.articulo_id')->join('kardex_unidades as u', 'u.id', '=', 'a.unidad_id')->join('kardex_bodegas as b', 'b.id', '=', 'm.bodega_id')
            ->where('m.flujo', $flujo)->whereRaw('ABS('.self::pendingSql().') > 0')
            ->whereRaw("CONCAT_WS(' ', t.nombre, d.numero, d.tercero_nombre, d.soporte_numero, a.codigo, a.nombre) LIKE ?", ["%{$text}%"]);
        $pagination = new Pagination((clone $matches)->count(), $page, $perPage);
        if ($perPage !== null) {
            $matches->limit($perPage)->offset($pagination->offset());
        }
        $filas = $matches->orderByDesc('m.id')->select(['m.id', 'm.articulo_id', 'm.bodega_id', 'm.cantidad', 'm.valor', 'd.fecha', 'd.numero', 't.nombre as tipo', 'a.codigo', 'a.nombre', 'u.sigla', 'u.decimales', 'b.codigo as bodega_codigo', 'b.nombre as bodega_nombre'])
            ->selectRaw('ABS('.self::pendingSql().') AS pendiente')->get();

        return ['filas' => $filas->map(static fn (object $row): array => [
            'id' => (int) $row->id, 'documento' => "{$row->tipo} {$row->numero}", 'fecha' => (string) $row->fecha, 'articulo_id' => (int) $row->articulo_id, 'codigo' => (string) $row->codigo, 'articulo' => (string) $row->nombre, 'sigla' => (string) $row->sigla,
            'decimales' => (bool) $row->decimales, 'bodega_id' => (int) $row->bodega_id, 'bodega' => "{$row->bodega_codigo} - {$row->bodega_nombre}", 'pendiente' => (float) $row->pendiente, 'unitario' => round((float) $row->valor / (float) $row->cantidad, 2),
        ])->all(), 'paginacion' => $pagination];
    }

    /**
     * Lo que hay de un artículo en una bodega, para quien llena una línea.
     *
     * @return array{cantidad: float, unitario: float|null, ultimo: float|null} ultimo es el costo de la última entrada
     */
    public function existencia(int $articulo, int $bodega, string $flujo): array
    {
        $movimientos = $this->db->table(Libro::MOVIMIENTOS)->where(['articulo_id' => $articulo, 'bodega_id' => $bodega, 'flujo' => $flujo]);
        $saldo = (clone $movimientos)->selectRaw('COALESCE(SUM(cantidad), 0) AS cantidad, COALESCE(SUM(valor), 0) AS valor')->first();
        $ultima = $movimientos->where('clase', Apunte::NORMAL)->where('cantidad', '>', 0)->orderByDesc('id')->first(['cantidad', 'valor']);
        $unitario = static fn (?object $row): ?float => $row === null || (float) $row->cantidad === 0.0 ? null : round((float) $row->valor / (float) $row->cantidad, 2);

        return ['cantidad' => (float) $saldo->cantidad, 'unitario' => $unitario($saldo), 'ultimo' => $unitario($ultima)];
    }

    /**
     * El documento como lo muestra la auditoría.
     *
     * @param  array<string, mixed>  $documento  el de find()
     * @return array{array<string, string>, list<list<string>>} sus datos y sus líneas
     */
    public static function shown(array $documento): array
    {
        return [
            [
                'Documento' => $documento['nombre'], 'Estado' => $documento['estado_nombre'], 'Fecha' => $documento['fecha'], 'Flujo' => $documento['flujo_nombre'],
                'Tercero' => trim("{$documento['tercero']} {$documento['tercero_nombre']}"), 'Soporte' => trim("{$documento['soporte']} {$documento['soporte_fecha']}"),
                'Devuelve' => $documento['origen']['nombre'] ?? '', 'Observación' => $documento['observacion'],
            ],
            array_map(static fn (array $linea): array => [
                "{$linea['codigo']} {$linea['articulo']}", $linea['bodega'], $linea['destino'], Cifras::leida(Cifras::cantidad($linea['cantidad'])), $documento['costo'] === 'digitado' ? AuditDetail::amount($linea['costo_unitario']) : '',
                $linea['impuesto'] > 0 ? "{$linea['impuesto']} %".($linea['suma_impuesto'] ? ' en el costo' : '') : '', $documento['costo'] !== 'digitado' && $linea['costo_total'] === 0.0 ? 'Por calcular' : AuditDetail::amount($linea['costo_total']),
            ], $documento['lineas']),
        ];
    }

    /**
     * Lo que falta por revertir o devolver de m, con su signo. Lo mismo que
     * Libro::pendiente(), para una lista.
     */
    public static function pendingSql(): string
    {
        return '(m.cantidad + COALESCE((SELECT SUM(r.cantidad) FROM kardex_movimientos r WHERE r.revierte_id = m.id OR r.origen_id = m.id), 0)
            + COALESCE((SELECT SUM(r2.cantidad) FROM kardex_movimientos r2 JOIN kardex_movimientos dv ON dv.id = r2.revierte_id WHERE dv.origen_id = m.id), 0))';
    }

    private function matches(DocumentoSearch $search): Builder
    {
        $matches = $this->db->table(self::TABLE.' as d')->join('kardex_tipos as t', 't.id', '=', 'd.tipo_id');
        if ($search->tipo !== null) {
            $matches->where('d.tipo_id', $search->tipo);
        }
        if ($search->numero !== null) {
            return $matches->where('d.numero', $search->numero);
        }
        if ($search->texto !== '') {
            $like = "%{$search->texto}%";
            $matches->where(static fn (Builder $query): Builder => $query->where('d.tercero_nombre', 'like', $like)->orWhere('d.tercero_documento', 'like', "{$search->texto}%")->orWhere('d.soporte_numero', 'like', $like)
                ->orWhere('d.observacion', 'like', $like)->orWhere('d.motivo', 'like', $like)
                ->orWhereExists(static fn (Builder $lines) => $lines->selectRaw('1')->from(self::LINEAS.' as l')->join('kardex_articulos as a', 'a.id', '=', 'l.articulo_id')->whereColumn('l.documento_id', 'd.id')
                    ->where(static fn (Builder $article): Builder => $article->where('a.nombre', 'like', $like)->orWhere('a.codigo', 'like', "{$search->texto}%"))));
        } else {
            $matches->when($search->desde !== '', static fn (Builder $query): Builder => $query->where('d.fecha', '>=', $search->desde))->when($search->hasta !== '', static fn (Builder $query): Builder => $query->where('d.fecha', '<=', $search->hasta));
        }
        if ($search->bodega !== null) {
            $matches->where(static fn (Builder $query): Builder => $query->whereExists(static fn (Builder $lines) => $lines->selectRaw('1')->from(self::LINEAS.' as l')->whereColumn('l.documento_id', 'd.id')->whereRaw('? IN (l.bodega_id, l.destino_id)', [$search->bodega]))
                ->orWhereExists(static fn (Builder $moves) => $moves->selectRaw('1')->from(Libro::MOVIMIENTOS.' as m')->whereColumn('m.documento_id', 'd.id')->where('m.bodega_id', $search->bodega)));
        }
        if ($search->valor !== null) {
            $matches->whereRaw(self::TOTAL.' = ?', [$search->valor]);
        }

        return $matches;
    }

    /**
     * @return array{id: int, nombre: string}|null
     */
    private function named(?int $id): ?array
    {
        $row = $id === null ? null : $this->db->table(self::TABLE.' as d')->join('kardex_tipos as t', 't.id', '=', 'd.tipo_id')->where('d.id', $id)->first(['d.id', 't.nombre', 'd.numero']);

        return $row === null ? null : ['id' => (int) $row->id, 'nombre' => "{$row->nombre} {$row->numero}"];
    }

    /**
     * Lo que lo corrigió o lo devolvió.
     *
     * @return list<array<string, mixed>>
     */
    private function related(int $id): array
    {
        return $this->db->table(self::TABLE.' as d')->join('kardex_tipos as t', 't.id', '=', 'd.tipo_id')->where('d.estado', '<>', EstadoDocumento::Borrador->value)
            ->where(static fn (Builder $query): Builder => $query->where('d.corrige_id', $id)->orWhere('d.origen_id', $id))->orderBy('d.id')
            ->get(['d.id', 't.nombre', 'd.numero', 'd.fecha', 'd.motivo', 'd.usuario_nombre', 'd.estado'])
            ->map(static fn (object $row): array => ['id' => (int) $row->id, 'nombre' => "{$row->nombre} {$row->numero}", 'fecha' => (string) $row->fecha, 'motivo' => (string) $row->motivo, 'usuario' => (string) $row->usuario_nombre] + self::estado((string) $row->estado))->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function lines(int $id): array
    {
        return $this->db->table(self::LINEAS.' as l')->join('kardex_articulos as a', 'a.id', '=', 'l.articulo_id')->join('kardex_unidades as u', 'u.id', '=', 'a.unidad_id')->join('kardex_bodegas as b', 'b.id', '=', 'l.bodega_id')
            ->leftJoin('kardex_bodegas as x', 'x.id', '=', 'l.destino_id')->leftJoin(Libro::MOVIMIENTOS.' as o', 'o.id', '=', 'l.origen_id')->leftJoin(self::TABLE.' as od', 'od.id', '=', 'o.documento_id')->leftJoin('kardex_tipos as ot', 'ot.id', '=', 'od.tipo_id')
            ->where('l.documento_id', $id)->orderBy('l.id')->select(['l.*', 'a.codigo', 'a.nombre as articulo', 'u.sigla', 'u.decimales'])
            ->selectRaw("CONCAT(b.codigo, ' - ', b.nombre) AS bodega, CONCAT(x.codigo, ' - ', x.nombre) AS destino, CONCAT(ot.nombre, ' ', od.numero) AS origen")->selectRaw(self::LINE_COST.' AS costo')->get()
            ->map(static fn (object $row): array => [
                'id' => (int) $row->id, 'articulo_id' => (int) $row->articulo_id, 'codigo' => (string) $row->codigo, 'articulo' => (string) $row->articulo, 'sigla' => (string) $row->sigla, 'decimales' => (bool) $row->decimales,
                'bodega_id' => (int) $row->bodega_id, 'bodega' => (string) $row->bodega, 'destino_id' => $row->destino_id === null ? null : (int) $row->destino_id, 'destino' => (string) $row->destino,
                'origen_id' => $row->origen_id === null ? null : (int) $row->origen_id, 'origen' => (string) $row->origen, 'cantidad' => (float) $row->cantidad, 'costo_unitario' => (float) $row->costo_unitario,
                'impuesto' => (float) $row->impuesto, 'suma_impuesto' => (bool) $row->suma_impuesto, 'costo_total' => (float) $row->costo,
            ])->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function movements(int $id): array
    {
        $capas = $this->db->table(Libro::CAPAS.' as c')->leftJoin(Libro::MOVIMIENTOS.' as e', 'e.id', '=', 'c.entrada_id')->leftJoin(self::TABLE.' as d', 'd.id', '=', 'e.documento_id')->leftJoin('kardex_tipos as t', 't.id', '=', 'd.tipo_id')
            ->whereIn('c.movimiento_id', fn (Builder $query) => $query->select('id')->from(Libro::MOVIMIENTOS)->where('documento_id', $id))->orderBy('c.id')
            ->select(['c.movimiento_id', 'c.cantidad', 'c.valor', 'c.provisional', 'c.entrada_id'])->selectRaw("CONCAT(t.nombre, ' ', d.numero) AS documento")->get()->groupBy('movimiento_id');

        return $this->db->table(Libro::MOVIMIENTOS.' as m')->join('kardex_articulos as a', 'a.id', '=', 'm.articulo_id')->join('kardex_unidades as u', 'u.id', '=', 'a.unidad_id')->join('kardex_bodegas as b', 'b.id', '=', 'm.bodega_id')
            ->where('m.documento_id', $id)->orderBy('m.id')->select(['m.*', 'a.codigo', 'a.nombre', 'u.sigla', 'u.decimales'])->selectRaw("CONCAT(b.codigo, ' - ', b.nombre) AS bodega, ABS(".self::pendingSql().') AS pendiente')->get()
            ->map(static fn (object $row): array => [
                'id' => (int) $row->id, 'codigo' => (string) $row->codigo, 'articulo' => "{$row->codigo} {$row->nombre}", 'articulo_id' => (int) $row->articulo_id, 'sigla' => (string) $row->sigla, 'decimales' => (bool) $row->decimales,
                'bodega' => (string) $row->bodega, 'bodega_id' => (int) $row->bodega_id, 'clase' => (string) $row->clase, 'metodo' => Metodo::from((string) $row->metodo)->value, 'cantidad' => (float) $row->cantidad, 'valor' => (float) $row->valor,
                'unitario' => (float) $row->cantidad === 0.0 ? null : round((float) $row->valor / (float) $row->cantidad, 2), 'pendiente' => $row->clase === Apunte::NORMAL ? (float) $row->pendiente : 0.0,
                'capas' => array_map(self::layerText(...), $capas->get($row->id)?->filter(static fn (object $capa): bool => $capa->entrada_id !== null || $capa->provisional)->values()->all() ?? []),
            ])->all();
    }

    /**
     * "10 de Compra 1 a $1,000.00"
     */
    private static function layerText(object $capa): string
    {
        $cantidad = Cifras::leida(abs(Cifras::cantidad($capa->cantidad)));
        $unitario = number_format((float) $capa->valor / (float) $capa->cantidad, 2);

        return $capa->provisional ? "{$cantidad} sin existencia, a \${$unitario} provisional" : "{$cantidad} de {$capa->documento} a \${$unitario}";
    }

    /**
     * @return array{estado: string, estado_nombre: string, estado_tono: string}
     */
    private static function estado(string $estado): array
    {
        $case = EstadoDocumento::from($estado);

        return ['estado' => $case->value, 'estado_nombre' => $case->label(), 'estado_tono' => $case->tone()];
    }
}

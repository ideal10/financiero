<?php

declare(strict_types=1);

namespace Modules\Almacen\Kardex;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use Closure;
use Illuminate\Database\Connection;

/**
 * Lo que comparten los que escriben en el kardex: quién y cuándo, los
 * bloqueos, las reglas de la fecha, la numeración y la auditoría.
 *
 * El orden de los bloqueos es siempre documento, artículos, bodegas y tipo, y
 * van antes de cualquier otra lectura: así lo que se lee es lo último guardado.
 */
final readonly class Registro
{
    /**
     * @param  Closure(string): bool  $isOpen  si Contabilidad le deja al usuario registrar en esa fecha (Y-m-d)
     */
    public function __construct(public Connection $db, public AuditContext $audit, public string $usuario, private Closure $isOpen)
    {
    }

    public function parametros(): Parametros
    {
        return Parametros::fromRow($this->db->table(Parametros::TABLE)->where('id', 1)->first() ?? throw new InvalidKardex('Faltan los parámetros del kardex.'));
    }

    public function hoy(): string
    {
        return substr($this->audit->recordedAt, 0, 10);
    }

    /**
     * El documento, bloqueado.
     *
     * @throws InvalidKardex
     */
    public function documento(int $id): object
    {
        return $this->db->table(DocumentoRepository::TABLE)->where('id', $id)->lockForUpdate()->first() ?? throw new InvalidKardex('El documento no existe.');
    }

    /**
     * Nadie más mueve estos artículos hasta que termine la transacción.
     *
     * @param  list<int>  $ids
     * @return array<int, object> por id
     */
    public function articulos(array $ids): array
    {
        return $this->db->table(Catalogo::Articulos->table())->whereIn('id', array_unique($ids))->orderBy('id')->lockForUpdate()->get()->keyBy('id')->all();
    }

    /**
     * El método de estas bodegas no cambia hasta que termine la transacción.
     *
     * @param  list<int|null>  $ids
     * @return array<int, object> por id
     */
    public function bodegas(array $ids): array
    {
        return $this->db->table(Catalogo::Bodegas->table())->whereIn('id', array_unique(array_filter($ids)))->orderBy('id')->sharedLock()->get()->keyBy('id')->all();
    }

    public function clave(object $articulo, object $bodega, string $flujo): Clave
    {
        return new Clave((int) $articulo->id, (int) $bodega->id, $flujo, Metodo::from((string) $bodega->metodo), "{$articulo->nombre} en {$bodega->codigo} - {$bodega->nombre}");
    }

    /**
     * Ni futura, ni en un periodo cerrado, ni anterior a lo último de cada
     * artículo en su bodega: cambiaría costos que ya se usaron.
     *
     * @param  list<Clave>  $claves
     *
     * @throws InvalidKardex
     */
    public function assertFecha(string $fecha, array $claves, Libro $libro, Parametros $parametros): void
    {
        if ($fecha > $this->hoy()) {
            throw new InvalidKardex('La fecha no puede ser futura.');
        }
        if ($parametros->cerradoHasta !== '' && $fecha <= $parametros->cerradoHasta) {
            throw new InvalidKardex('El kardex está cerrado hasta el '.self::dia($parametros->cerradoHasta).'.');
        }
        if (! ($this->isOpen)($fecha)) {
            throw new InvalidKardex('El periodo de esa fecha está cerrado en Contabilidad para su usuario.');
        }
        foreach ($claves as $clave) {
            $ultima = $libro->ultimaFecha($clave);
            if ($ultima > $fecha) {
                throw new InvalidKardex("{$clave->nombre} ya tiene movimientos del ".self::dia($ultima).'. La fecha no puede ser anterior.');
            }
        }
    }

    /**
     * En lo contable, un artículo no se costea de dos maneras a la vez.
     *
     * @param  list<Clave>  $claves  lo que recibió unidades
     *
     * @throws InvalidKardex
     */
    public function assertMismoMetodo(array $claves, Parametros $parametros): void
    {
        if ($parametros->metodosDistintos === 'permitir') {
            return;
        }
        foreach ($claves as $clave) {
            if ($clave->flujo !== 'contable') {
                continue;
            }
            $otra = $this->db->table(Libro::MOVIMIENTOS.' as m')->join(Catalogo::Bodegas->table().' as b', 'b.id', '=', 'm.bodega_id')
                ->where('m.articulo_id', $clave->articulo)->where('m.flujo', $clave->flujo)->where('b.metodo', '<>', $clave->metodo->value)
                ->groupBy('b.id', 'b.codigo', 'b.nombre')->havingRaw('SUM(m.cantidad) <> 0')->first(['b.codigo', 'b.nombre']);
            if ($otra !== null) {
                throw new InvalidKardex("No se puede dejar {$clave->nombre}: también hay en {$otra->codigo} - {$otra->nombre}, que tiene otro método de valuación. Los parámetros del kardex dicen si se permite.");
            }
        }
    }

    /**
     * Guarda un documento con el número que sigue en su tipo.
     *
     * @param  array<string, mixed>  $values  con su tipo_id
     */
    public function insertar(array $values): int
    {
        $this->db->table(Catalogo::Tipos->table())->where('id', $values['tipo_id'])->lockForUpdate()->first(['id']);
        $numero = 1 + (int) $this->db->table(DocumentoRepository::TABLE)->where('tipo_id', $values['tipo_id'])->lockForUpdate()->max('numero');

        return (int) $this->db->table(DocumentoRepository::TABLE)->insertGetId($values + ['numero' => $numero, 'usuario_id' => $this->audit->userId, 'usuario_nombre' => $this->usuario, 'creado_en' => $this->audit->recordedAt]);
    }

    public function auditar(AuditAction $action, string $funcion, string $referencia, AuditDetail $detail): void
    {
        (new ConnectionAuditLog($this->db))->record(new AuditEntry($this->audit, $action, $funcion, $referencia, $detail));
    }

    public static function dia(string $fecha): string
    {
        return implode('/', array_reverse(explode('-', $fecha)));
    }
}

<?php

declare(strict_types=1);

namespace Modules\Almacen\Inventario\Migracion;

use App\Query;
use Modules\Almacen\Inventario\Control;
use Modules\Almacen\Inventario\Corte;
use Modules\Almacen\Inventario\Decimales;
use Modules\Almacen\Inventario\DocumentoBorrador;
use Modules\Almacen\Inventario\InvalidInventario;
use Modules\Almacen\Inventario\InventarioRecorder;
use Modules\Almacen\Inventario\LineaBorrador;
use Modules\Almacen\Inventario\MetodoValoracion;
use Modules\Almacen\Inventario\TipoMovimiento;
use mysqli;
use Throwable;

/**
 * Pasa una entidad de las tablas de almacén de antes a las del inventario
 * permanente: los catálogos y, por bodega y control, un documento de saldo
 * inicial. Las tablas de antes no cambian: quedan como historia.
 *
 * Usa mysqli porque el saldo inicial lo registra InventarioRecorder y todo va
 * en su transacción.
 */
final readonly class MigracionInventario
{
    /** La unidad de un artículo que no decía cuál. */
    public const string SIN_UNIDAD = 'Por definir';

    /**
     * El saldo inicial no trae serie ni lote, que un grupo de identificación
     * específica exige.
     */
    private const string SIN_REFERENCIA = 'Saldo inicial';

    /** La unidad principal de un artículo `a`, o la primera. */
    private const string UNIDAD = "COALESCE((SELECT TRIM(u.unidad) FROM almarticulos_det u WHERE u.articulo = CONCAT(a.grupoinven, a.codigo) AND TRIM(u.unidad) NOT IN ('', '0', 'null') ORDER BY u.principal DESC, u.id_det LIMIT 1), '".self::SIN_UNIDAD."')";

    /** Para que el detalle de la auditoría quepa en su columna. */
    private const int LINEAS_POR_DOCUMENTO = 500;

    /** Tabla de antes `v`, una columna suya, el código y la tabla nueva. */
    private const array CATALOGOS = [
        ['almbodegas', 'id_cc', 'v.id_cc', 'inventario_bodegas'],
        ['almgrupoinv', 'codigo', 'v.codigo', 'inventario_grupos'],
        ['almarticulos', 'codigo', 'CONCAT(v.grupoinven, v.codigo)', 'inventario_articulos'],
    ];

    private SaldosAnteriores $anteriores;

    public function __construct(private mysqli $connection)
    {
        $this->anteriores = new SaldosAnteriores($connection);
    }

    /**
     * Lo que haría, sin escribir nada.
     *
     * @param  string  $fecha  Y-m-d, el corte
     */
    public function plan(string $fecha): PlanMigracion
    {
        if (! $this->anteriores->tiene('inventario_corte')) {
            return new PlanMigracion([], [], ['Faltan las tablas nuevas. Se crean solas cuando alguien inicia sesión en la entidad.'], []);
        }
        $bloqueos = [];
        $avisos = [];
        $corte = $this->corte();
        if ($corte !== null) {
            $bloqueos[] = "La entidad ya se migró, con corte al {$corte}.";
        } elseif ($this->contar('SELECT COUNT(*) FROM inventario_documentos') > 0) {
            $bloqueos[] = 'El inventario nuevo ya tiene documentos.';
        }

        [$bodegas, $articulos] = $this->revisarCatalogos($bloqueos, $avisos);
        $saldos = [];
        $residuos = 0;
        foreach ($this->anteriores->leer() as $saldo) {
            $donde = "{$saldo['articulo']} en la bodega {$saldo['bodega']} ({$saldo['control']->label()})";
            if ($saldo['ultimo'] > $fecha) {
                $bloqueos[] = "{$donde}: tiene un movimiento del {$saldo['ultimo']}, después del corte.";
            }
            if ($saldo['cantidad'] === 0) {
                $residuos += $saldo['costo'];
                if (abs($saldo['costo']) > 100) {
                    $avisos[] = "{$donde}: no queda nada, pero sus valores no cuadran por ".Decimales::texto($saldo['costo'], Decimales::VALOR).'.';
                }

                continue;
            }
            if ($saldo['cantidad'] < 0 || $saldo['costo'] < 0) {
                $bloqueos[] = "{$donde}: queda en negativo (".Decimales::cantidad($saldo['cantidad']).' por '.Decimales::texto($saldo['costo'], Decimales::VALOR).').';
            } elseif ($saldo['costo'] === 0) {
                $avisos[] = "{$donde}: queda sin valor.";
            }
            if (! isset($bodegas[$saldo['bodega']])) {
                $bloqueos[] = "{$donde}: la bodega no existe.";
            }
            if (! isset($articulos[$saldo['articulo']])) {
                $bloqueos[] = "{$donde}: el artículo no existe.";
            }
            $saldos[] = $saldo;
        }
        if ($this->contar("SELECT COUNT(*) FROM opciones WHERE llave = 'opciones.inventario.6'") === 0) {
            $bloqueos[] = 'El menú no tiene las opciones nuevas. Se crean solas cuando alguien inicia sesión en la entidad.';
        }
        if ($residuos !== 0) {
            $avisos[] = 'Lo que ya salió por completo deja '.Decimales::texto($residuos, Decimales::VALOR).' por redondeos, que no pasan.';
        }

        return new PlanMigracion([
            'bodegas' => count(array_diff_key($bodegas, $this->codigos('inventario_bodegas'))),
            'grupos' => $this->contar($this->anteriores->tiene('almgrupoinv', 'codigo') ? 'SELECT COUNT(*) FROM almgrupoinv g WHERE NOT EXISTS (SELECT 1 FROM inventario_grupos n WHERE n.codigo = g.codigo)' : 'SELECT 0'),
            'artículos' => count(array_diff_key($articulos, $this->codigos('inventario_articulos'))),
        ], $saldos, $bloqueos, $avisos);
    }

    /**
     * Crea los catálogos que falten, sin tocar los que ya estén: así la entidad
     * puede escoger antes el método de cada grupo.
     *
     * @return array<string, int> los que creó
     *
     * @throws InvalidInventario
     */
    public function catalogos(string $fecha): array
    {
        return $this->enTransaccion(function () use ($fecha): array {
            $plan = $this->posible($fecha);
            $this->crearCatalogos();

            return $plan->catalogos;
        });
    }

    /**
     * Todo o nada: catálogos, saldos iniciales y el corte.
     *
     * @param  int  $usuario  usuarios.id_usu
     * @param  string  $ahora  Y-m-d H:i:s
     * @return list<string> los documentos de saldo inicial
     *
     * @throws InvalidInventario
     * @throws \Modules\Contabilidad\Comprobante\InvalidComprobanteWrite
     */
    public function migrar(InventarioRecorder $recorder, string $fecha, int $usuario, string $ahora): array
    {
        return $this->enTransaccion(function () use ($recorder, $fecha, $usuario, $ahora): array {
            $plan = $this->posible($fecha);
            [$bodegas, $articulos] = $this->crearCatalogos();
            $documentos = [];
            foreach ($plan->saldos as $saldo) {
                $documentos[$saldo['bodega']."\n".$saldo['control']->value][] = new LineaBorrador($articulos[$saldo['articulo']], $saldo['cantidad'], $saldo['costo'], self::SIN_REFERENCIA);
            }

            $hechos = [];
            foreach ($documentos as $llave => $todas) {
                [$bodega, $control] = explode("\n", (string) $llave);
                $control = Control::from($control);
                foreach (array_chunk($todas, self::LINEAS_POR_DOCUMENTO) as $lineas) {
                    $guardado = $recorder->registrar(new DocumentoBorrador(TipoMovimiento::SaldoInicial, $control, $fecha, $bodegas[$bodega], 'Existencias que traía el almacén a la fecha de corte', $lineas));
                    $hechos[] = "{$guardado->tipo->label()} {$guardado->numero}: bodega {$bodega}, {$control->label()}, ".count($lineas).' artículos';
                }
            }
            $this->desactivar();
            $this->pasarPermisos();
            Query::execute($this->connection, 'INSERT INTO inventario_corte (id, fecha, usuario_id, creado_en) VALUES (1, ?, ?, ?)', [$fecha, $usuario, $ahora]);

            return $hechos;
        });
    }

    /**
     * Compara los saldos iniciales con lo que dicen hoy las tablas de antes.
     *
     * @return list<string> las diferencias; ninguna si todo pasó
     */
    public function verificar(): array
    {
        if (! $this->anteriores->tiene('inventario_corte') || $this->corte() === null) {
            return ['La entidad no se ha migrado.'];
        }
        $diferencias = [];
        foreach (self::CATALOGOS as [$antes, $columna, $codigo, $ahora]) {
            $faltan = $this->anteriores->tiene($antes, $columna) ? $this->contar("SELECT COUNT(*) FROM {$antes} v WHERE NOT EXISTS (SELECT 1 FROM {$ahora} n WHERE n.codigo = {$codigo})") : 0;
            if ($faltan > 0) {
                $diferencias[] = "{$ahora}: faltan {$faltan} de {$antes}.";
            }
        }

        $nuevos = [];
        foreach (Query::select($this->connection, "SELECT d.control, b.codigo AS bodega, a.codigo AS articulo, SUM(l.cantidad) AS cantidad, SUM(l.costo) AS costo
               FROM inventario_documentos d JOIN inventario_lineas l ON l.documento_id = d.id JOIN inventario_bodegas b ON b.id = d.bodega_id JOIN inventario_articulos a ON a.id = l.articulo_id
              WHERE d.tipo = ? GROUP BY 1, 2, 3", [TipoMovimiento::SaldoInicial->value]) as $fila) {
            $nuevos["{$fila['articulo']} en la bodega {$fila['bodega']} (".Control::from((string) $fila['control'])->label().')'] = Decimales::cantidad((int) Decimales::leer((string) $fila['cantidad'], Decimales::CANTIDAD))." por {$fila['costo']}";
        }
        $viejos = [];
        foreach ($this->anteriores->leer() as $saldo) {
            if ($saldo['cantidad'] !== 0) {
                $viejos["{$saldo['articulo']} en la bodega {$saldo['bodega']} ({$saldo['control']->label()})"] = Decimales::cantidad($saldo['cantidad']).' por '.Decimales::texto($saldo['costo'], Decimales::VALOR);
            }
        }
        foreach ($viejos + $nuevos as $donde => $_) {
            if (($viejos[$donde] ?? 'nada') !== ($nuevos[$donde] ?? 'nada')) {
                $diferencias[] = "{$donde}: antes ".($viejos[$donde] ?? 'nada').', ahora '.($nuevos[$donde] ?? 'nada').'.';
            }
        }

        return $diferencias;
    }

    /**
     * @param  list<string>  $bloqueos
     * @param  list<string>  $avisos
     * @return array{array<string, true>, array<string, true>} los códigos de antes: bodegas y artículos
     */
    private function revisarCatalogos(array &$bloqueos, array &$avisos): array
    {
        $bodegas = $this->anteriores->tiene('almbodegas') ? array_fill_keys(array_map(strval(...), array_column(Query::select($this->connection, 'SELECT id_cc FROM almbodegas'), 'id_cc')), true) : [];
        if (! $this->anteriores->tiene('almarticulos', 'codigo')) {
            return [$bodegas, []];
        }

        $articulos = [];
        $sinUnidad = 0;
        foreach (Query::select($this->connection, 'SELECT CONCAT(a.grupoinven, a.codigo) AS codigo, a.grupoinven, a.nombre, g.codigo AS grupo, '.self::UNIDAD.' AS unidad FROM almarticulos a LEFT JOIN almgrupoinv g ON g.codigo = a.grupoinven') as $fila) {
            $codigo = (string) $fila['codigo'];
            $motivo = match (true) {
                preg_match('/^\d{9}$/', $codigo) !== 1 => 'su código no son nueve cifras',
                $fila['grupo'] === null => "su grupo {$fila['grupoinven']} no existe",
                isset($articulos[$codigo]) => 'su código está repetido',
                default => null,
            };
            if ($motivo !== null) {
                $bloqueos[] = "Artículo {$codigo}: {$motivo}.";
            }
            if (trim((string) $fila['nombre']) === '') {
                $avisos[] = "Artículo {$codigo}: no tiene nombre.";
            }
            $sinUnidad += $fila['unidad'] === self::SIN_UNIDAD ? 1 : 0;
            $articulos[$codigo] = true;
        }
        if ($sinUnidad > 0) {
            $avisos[] = "{$sinUnidad} artículos no dicen su unidad: pasan como \"".self::SIN_UNIDAD.'".';
        }

        return [$bodegas, $articulos];
    }

    /**
     * Todos activos, para que reciban su saldo; desactivar() los deja después
     * como estaban.
     *
     * @return array{array<string, int>, array<string, int>} id por código: bodegas y artículos
     */
    private function crearCatalogos(): array
    {
        if ($this->anteriores->tiene('almbodegas')) {
            Query::execute($this->connection, 'INSERT INTO inventario_bodegas (codigo, nombre) SELECT v.id_cc, TRIM(v.nombre) FROM almbodegas v WHERE NOT EXISTS (SELECT 1 FROM inventario_bodegas n WHERE n.codigo = v.id_cc) ORDER BY v.id_cc');
        }
        if ($this->anteriores->tiene('almgrupoinv', 'codigo')) {
            Query::execute($this->connection, "INSERT INTO inventario_grupos (codigo, nombre, metodo, concepto)
                SELECT v.codigo, TRIM(v.nombre), ?, COALESCE((SELECT c.codigo FROM conceptoscontables c WHERE c.modulo = '5' AND c.tipo = 'AE' AND c.codigo = TRIM(v.concepent) LIMIT 1), '')
                  FROM almgrupoinv v WHERE NOT EXISTS (SELECT 1 FROM inventario_grupos n WHERE n.codigo = v.codigo) ORDER BY v.codigo", [MetodoValoracion::Promedio->value]);
        }
        if ($this->anteriores->tiene('almarticulos', 'codigo')) {
            // Devolutivo, lo que alguna vez se entregó a activos fijos: antes no se decía.
            $clase = $this->anteriores->tiene('almginventario_det') ? "IF(EXISTS (SELECT 1 FROM almginventario_det d WHERE d.codart = CONCAT(a.grupoinven, a.codigo) AND d.tipomov = 2 AND d.tiporeg = '03'), 'devolutivo', 'consumo')" : "'consumo'";
            Query::execute($this->connection, "INSERT INTO inventario_articulos (grupo_id, codigo, nombre, unspsc, unidad, clase)
                SELECT g.id, CONCAT(a.grupoinven, a.codigo), IF(TRIM(a.nombre) = '', CONCAT('Sin nombre ', a.grupoinven, a.codigo), LEFT(TRIM(a.nombre), 300)), LEFT(COALESCE(a.codunspsc, ''), 10), ".self::UNIDAD.", {$clase}
                  FROM almarticulos a JOIN inventario_grupos g ON g.codigo = a.grupoinven
                 WHERE NOT EXISTS (SELECT 1 FROM inventario_articulos n WHERE n.codigo = CONCAT(a.grupoinven, a.codigo)) ORDER BY a.grupoinven, a.codigo");
        }

        return [$this->codigos('inventario_bodegas'), $this->codigos('inventario_articulos')];
    }

    /**
     * Lo que estaba inactivo antes.
     */
    private function desactivar(): void
    {
        foreach (self::CATALOGOS as [$antes, $columna, $codigo, $ahora]) {
            if ($this->anteriores->tiene($antes, $columna)) {
                Query::execute($this->connection, "UPDATE {$ahora} n JOIN {$antes} v ON n.codigo = {$codigo} SET n.activo = 0 WHERE v.estado <> 'S'");
            }
        }
    }

    /**
     * Quien podía usar una opción de antes puede usar la que la reemplaza. Las
     * opciones existen desde que alguien inicia sesión después de actualizar.
     */
    private function pasarPermisos(): void
    {
        foreach (Corte::PERMISOS as $nueva => $anterior) {
            $opciones = [$nueva, $anterior];
            Query::execute($this->connection, 'UPDATE rol_priv n JOIN opciones o ON o.id_opcion = n.id_opcion AND o.llave = ? JOIN opciones p ON p.llave = ?
                JOIN rol_priv v ON v.id_opcion = p.id_opcion AND v.id_rol = n.id_rol AND v.usuario_id = n.usuario_id
                SET n.r = GREATEST(n.r, v.r), n.w = GREATEST(n.w, v.w), n.u = GREATEST(n.u, v.u), n.d = GREATEST(n.d, v.d)', $opciones);
            Query::execute($this->connection, 'INSERT INTO rol_priv (id_rol, id_opcion, est_rolpriv, usuario_id, r, w, u, d)
                SELECT v.id_rol, o.id_opcion, v.est_rolpriv, v.usuario_id, v.r, v.w, v.u, v.d
                  FROM rol_priv v JOIN opciones p ON p.id_opcion = v.id_opcion JOIN opciones o ON o.llave = ?
                 WHERE p.llave = ? AND NOT EXISTS (SELECT 1 FROM rol_priv n WHERE n.id_opcion = o.id_opcion AND n.id_rol = v.id_rol AND n.usuario_id = v.usuario_id)', $opciones);
        }
    }

    /**
     * @throws InvalidInventario
     */
    private function posible(string $fecha): PlanMigracion
    {
        $plan = $this->plan($fecha);

        return $plan->bloqueos === [] ? $plan : throw new InvalidInventario(implode("\n", $plan->bloqueos));
    }

    /**
     * @return array<string, int> id por código
     */
    private function codigos(string $tabla): array
    {
        return array_column(Query::select($this->connection, "SELECT id, codigo FROM {$tabla}"), 'id', 'codigo');
    }

    private function corte(): ?string
    {
        return Query::select($this->connection, 'SELECT fecha FROM inventario_corte')[0]['fecha'] ?? null;
    }

    private function contar(string $sql): int
    {
        return (int) array_values(Query::select($this->connection, $sql)[0])[0];
    }

    /**
     * @template T
     *
     * @param  callable(): T  $trabajo
     * @return T
     */
    private function enTransaccion(callable $trabajo): mixed
    {
        $this->connection->begin_transaction();
        try {
            $resultado = $trabajo();
            $this->connection->commit();

            return $resultado;
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }
    }
}

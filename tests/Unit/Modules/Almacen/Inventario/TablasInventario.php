<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Almacen\Inventario;

use App\Audit\AuditContext;
use Modules\Almacen\Inventario\Control;
use Modules\Almacen\Inventario\DocumentoBorrador;
use Modules\Almacen\Inventario\DocumentoGuardado;
use Modules\Almacen\Inventario\InventarioRecorder;
use Modules\Almacen\Inventario\LineaBorrador;
use Modules\Almacen\Inventario\MetodoValoracion;
use Modules\Almacen\Inventario\TipoMovimiento;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use mysqli;
use Tests\Unit\ThrowawayDatabase;

/**
 * Las tablas del inventario, como las crea su migración, y las que usan sus
 * comprobantes, con las columnas de producción:
 * - bodegas 1 (01) y 2 (02); grupos por método: 1 promedio, 2 PEPS y 3
 *   identificación específica, los tres con el concepto 23 (151490001);
 * - el usuario 900 puede cambiar documentos desde el 2026-01-01; hoy es
 *   2026-01-31;
 * - la entidad es el NIT 800; el tercero 123 y la dependencia 5 existen.
 */
trait TablasInventario
{
    use ThrowawayDatabase;

    private const string HOY = '2026-01-31';

    private function inventario(): mysqli
    {
        $con = $this->throwawayDatabase();
        $con->query("SET SESSION sql_mode = ''");
        $migracion = (string) file_get_contents(dirname(__DIR__, 5).'/Database/Migraciones/2026_12_30_000145_create_inventario.php');
        preg_match_all("/'(inventario_\w+)' => \"(.+?)\",\n/s", $migracion, $tablas, PREG_SET_ORDER);
        foreach ($tablas as [, $tabla, $columnas]) {
            $con->query("CREATE TABLE {$tabla} (".stripslashes($columnas).') ENGINE=InnoDB DEFAULT CHARSET=latin1');
        }
        $this->createConceptAccountsTable($con);
        $this->createVoucherTables($con);
        foreach ([
            // Migración 146.
            'ALTER TABLE inventario_documentos ADD COLUMN rp INT NULL AFTER soporte, ADD COLUMN rp_vigencia SMALLINT NULL AFTER rp',
            'CREATE TABLE inventario_corte (id TINYINT NOT NULL DEFAULT 1 PRIMARY KEY, fecha DATE NOT NULL, usuario_id INT NOT NULL, creado_en DATETIME NOT NULL)',
            'CREATE TABLE ccpetrp (vigencia VARCHAR(4), consvigencia SMALLINT, estado VARCHAR(1), tercero VARCHAR(30), tipo_mov VARCHAR(3), detalle VARCHAR(800))',
            'CREATE TABLE ccpetdc_detalle (idrp INT, vigencia VARCHAR(4), destino_compra VARCHAR(2), valor DOUBLE)',
            'CREATE TABLE almginventario (codigo INT AUTO_INCREMENT PRIMARY KEY, fecha DATE, tipomov INT, tiporeg VARCHAR(2), codmov VARCHAR(6), valortotal DOUBLE, estado VARCHAR(1), consec DOUBLE, vigenciadoc SMALLINT)',
            'CREATE TABLE acticrearact (codigo INT, origen VARCHAR(5), documento VARCHAR(4), valor DOUBLE, estado VARCHAR(1))',
            'CREATE TABLE alm_salida_activos_cab (consecutivo INT, estado VARCHAR(1))',
            "CREATE TABLE opciones (id_opcion INT AUTO_INCREMENT PRIMARY KEY, llave VARCHAR(100), estado INT DEFAULT 1, menu_principal INT DEFAULT 0, niv_opcion INT DEFAULT 0, orden INT DEFAULT 0)",
            'CREATE TABLE rol_priv (id_rolpriv INT AUTO_INCREMENT PRIMARY KEY, id_rol INT NOT NULL, id_opcion INT NOT NULL, est_rolpriv VARCHAR(1) NOT NULL, usuario_id INT NOT NULL, r TINYINT, w TINYINT, u TINYINT, d TINYINT)',
            "INSERT INTO opciones (llave) VALUES ('opciones.legacy.212'), ('opciones.legacy.197'), ('opciones.legacy.224'), ('opciones.inventario.1'), ('opciones.inventario.4'), ('opciones.inventario.6')",
            "CREATE TABLE auditoria (id BIGINT AUTO_INCREMENT PRIMARY KEY, modulo_id INT NOT NULL, opcion_id INT NOT NULL, usuario_id INT NOT NULL, accion ENUM('crear','editar','anular','eliminar','reversar') NULL, ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300) NULL, fecha DATETIME NOT NULL, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL)",
            'CREATE TABLE dominios (nombre_dominio VARCHAR(50), valor_inicial VARCHAR(50), valor_final VARCHAR(50))',
            'CREATE TABLE configbasica (nit VARCHAR(20), estado VARCHAR(1))',
            'CREATE TABLE centrocosto (id_cc VARCHAR(2) PRIMARY KEY, nombre VARCHAR(100), estado VARCHAR(1), entidad VARCHAR(1))',
            'CREATE TABLE cuentasnicsp (cuenta VARCHAR(20) PRIMARY KEY, nombre VARCHAR(400), naturaleza VARCHAR(10), centrocosto VARCHAR(1), tercero VARCHAR(1), tipo VARCHAR(10), estado VARCHAR(1))',
            'CREATE TABLE conceptoscontables (codigo VARCHAR(5), nombre VARCHAR(200), modulo VARCHAR(2), tipo VARCHAR(2), almacen VARCHAR(1))',
            'CREATE TABLE planacareas (codarea INT PRIMARY KEY, nombrearea VARCHAR(100), estado VARCHAR(2))',
            'CREATE TABLE terceros (id_tercero INT AUTO_INCREMENT PRIMARY KEY, cedulanit VARCHAR(50), persona INT, nombre1 VARCHAR(50), nombre2 VARCHAR(50), apellido1 VARCHAR(50), apellido2 VARCHAR(50), razonsocial VARCHAR(200)) DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_spanish2_ci',
            'CREATE TABLE usuarios (id_usu INT PRIMARY KEY, nom_usu VARCHAR(100))',
            "INSERT INTO dominios VALUES ('PERMISO_MODIFICA_DOC', '900', '2026-01-01')",
            "INSERT INTO configbasica VALUES ('800', 'S')",
            "INSERT INTO centrocosto VALUES ('01', 'ADMINISTRACION', 'S', 'S'), ('02', 'PERSONERIA', 'S', 'S'), ('03', 'VIEJO', 'N', 'S')",
            "INSERT INTO cuentasnicsp VALUES ('151490001', 'Otros materiales', 'DEBITO', 'N', 'N', 'Auxiliar', 'S'), ('240101001', 'Bienes', 'CREDITO', 'N', 'N', 'Auxiliar', 'S'), ('511114001', 'Materiales', 'DEBITO', 'N', 'N', 'Auxiliar', 'S'), ('5111', 'Generales', 'DEBITO', 'N', 'N', 'Mayor', 'S')",
            "INSERT INTO conceptoscontables VALUES ('23', 'OTROS MATERIALES', '5', 'AE', 'S'), ('04', 'MATERIALES Y SUMINISTROS', '5', 'AG', 'S')",
            "INSERT INTO conceptoscontables_det (codigo, tipo, tipocuenta, cuenta, cc, debito, credito, estado, modulo, fechainicial) VALUES
                ('23', 'AE', 'N', '151490001', '01', 'S', 'N', 'S', '5', '2018-01-01'), ('04', 'AG', 'N', '511114001', '01', 'S', 'N', 'S', '5', '2018-01-01')",
            "INSERT INTO planacareas VALUES (5, 'HACIENDA', 'S')",
            "INSERT INTO terceros (cedulanit, persona, razonsocial) VALUES ('123', 1, 'PAPELERIA SAS')",
            "INSERT INTO usuarios VALUES (7, 'ALMACENISTA')",
            "INSERT INTO inventario_bodegas (codigo, nombre) VALUES ('01', 'GENERAL'), ('02', 'AUXILIAR')",
            "INSERT INTO inventario_grupos (codigo, nombre, metodo, concepto) VALUES ('1001', 'PAPELERIA', 'promedio', '23'), ('1002', 'ASEO', 'peps', '23'), ('1003', 'EQUIPOS', 'especifica', '23')",
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }

    private function recorder(?mysqli $con = null): InventarioRecorder
    {
        $con ??= $this->con;

        return new InventarioRecorder($con, WriteGuard::forUser(new PeriodoCerrado($con), '900'), new AuditContext(5, 9, 7, '10.0.0.1', '2026-01-31 08:00:00'), self::HOY);
    }

    private function articulo(MetodoValoracion $metodo = MetodoValoracion::Promedio, string $nombre = 'RESMA'): int
    {
        $grupo = array_search($metodo, [1 => MetodoValoracion::Promedio, 2 => MetodoValoracion::Peps, 3 => MetodoValoracion::Especifica], true);
        $siguiente = (int) $this->valor('SELECT COUNT(*) FROM inventario_articulos') + 1;
        $this->con->query("INSERT INTO inventario_articulos (grupo_id, codigo, nombre, unidad, clase) VALUES ({$grupo}, '100{$grupo}0000{$siguiente}', '{$nombre}', 'UNIDAD', 'consumo')");

        return (int) $this->con->insert_id;
    }

    /**
     * @param  int  $cantidad  en unidades
     * @param  int  $costo  en pesos
     */
    private function entra(int $articulo, int $cantidad, int $costo, string $fecha = '2026-01-10', string $referencia = '', Control $control = Control::Contable, TipoMovimiento $tipo = TipoMovimiento::Compra): DocumentoGuardado
    {
        return $this->documento($tipo, [new LineaBorrador($articulo, $cantidad * 10_000, $costo * 100, $referencia, null, '01', '240101001')], $fecha, $control);
    }

    private function sale(int $articulo, int $cantidad, string $fecha = '2026-01-20', ?int $capa = null, Control $control = Control::Contable): DocumentoGuardado
    {
        return $this->documento(TipoMovimiento::Consumo, [new LineaBorrador($articulo, $cantidad * 10_000, null, '', $capa, '01', '511114001')], $fecha, $control);
    }

    /**
     * @param  list<LineaBorrador>  $lineas
     */
    private function documento(TipoMovimiento $tipo, array $lineas, string $fecha, Control $control = Control::Contable, ?int $destino = null): DocumentoGuardado
    {
        return $this->recorder()->registrar(new DocumentoBorrador($tipo, $control, $fecha, 1, 'Prueba', $lineas, $destino, $tipo->pideTercero() ? '123' : '', $tipo->pideDependencia() ? 5 : null, 'ACTA 1'));
    }

    private function costoDe(DocumentoGuardado $documento): string
    {
        return (string) $this->valor("SELECT SUM(costo) FROM inventario_lineas WHERE documento_id = {$documento->id}");
    }

    private function saldoDe(int $articulo, int $bodega = 1, Control $control = Control::Contable): string
    {
        return (string) $this->valor("SELECT CONCAT(cantidad, '|', costo) FROM inventario_existencias WHERE articulo_id = {$articulo} AND bodega_id = {$bodega} AND control = '{$control->value}'");
    }

    private function valor(string $sql): mixed
    {
        return $this->con->query($sql)->fetch_row()[0] ?? null;
    }

    /**
     * Haga lo que haga una prueba, los movimientos, la existencia y las capas dicen lo mismo.
     */
    private function assertElKardexCuadra(): void
    {
        $descuadres = $this->con->query(
            "SELECT e.id, e.cantidad, e.costo FROM inventario_existencias e
               JOIN inventario_articulos a ON a.id = e.articulo_id JOIN inventario_grupos g ON g.id = a.grupo_id
               LEFT JOIN (SELECT existencia_id, SUM(cantidad) q, SUM(costo) c, MAX(id) ultimo FROM inventario_movimientos GROUP BY existencia_id) m ON m.existencia_id = e.id
               LEFT JOIN inventario_movimientos u ON u.id = m.ultimo
               LEFT JOIN (SELECT existencia_id, SUM(cantidad) q, SUM(costo) c FROM inventario_capas GROUP BY existencia_id) k ON k.existencia_id = e.id
              WHERE e.cantidad < 0 OR e.costo < 0 OR (e.cantidad = 0 AND e.costo <> 0)
                 OR e.cantidad <> COALESCE(m.q, 0) OR e.costo <> COALESCE(m.c, 0) OR e.cantidad <> COALESCE(u.saldo_cantidad, 0) OR e.costo <> COALESCE(u.saldo_costo, 0)
                 OR (g.metodo <> 'promedio' AND (e.cantidad <> COALESCE(k.q, 0) OR e.costo <> COALESCE(k.c, 0)))"
        )->fetch_all();
        $this->assertSame([], $descuadres);
        $this->assertSame('0', (string) $this->valor('SELECT COUNT(*) FROM (SELECT 1 FROM comprobante_det GROUP BY tipo_comp, numerotipo HAVING ROUND(SUM(valdebito) - SUM(valcredito), 2) <> 0) d'));
    }
}

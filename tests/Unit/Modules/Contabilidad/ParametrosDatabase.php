<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad;

use App\Audit\AuditContext;
use Closure;
use Modules\Contabilidad\InvalidParametro;
use mysqli;
use Tests\Unit\ThrowawayDatabase;

/**
 * Las tablas de Parametrización > Contabilidad, con sus columnas de verdad, y
 * cómo se revisa lo que dejan en la auditoría.
 */
trait ParametrosDatabase
{
    use ThrowawayDatabase;

    private function parametrosDatabase(string ...$filas): mysqli
    {
        $con = $this->throwawayDatabase();
        foreach ([
            'CREATE TABLE centrocosto (id_cc VARCHAR(2) NOT NULL PRIMARY KEY, nombre VARCHAR(100) NOT NULL, estado VARCHAR(1) NOT NULL, entidad VARCHAR(1) NOT NULL, cuenta_patrimonio VARCHAR(20) NOT NULL) ENGINE=InnoDB',
            'CREATE TABLE centrocostos_seccionpresupuestal (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_sp INT NOT NULL, id_cc VARCHAR(3) NOT NULL) ENGINE=InnoDB',
            "CREATE TABLE pptoseccion_presupuestal (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_seccion_presupuestal VARCHAR(2) NOT NULL, id_unidad_ejecutora VARCHAR(2) NOT NULL DEFAULT '16', nombre VARCHAR(50) NOT NULL, estado ENUM('S','N') NOT NULL, vigencia INT NOT NULL) ENGINE=InnoDB",
            'CREATE TABLE categoria_compro (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(400) NOT NULL, estado VARCHAR(10) NOT NULL) ENGINE=InnoDB',
            'CREATE TABLE tipo_comprobante (id_tipo INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(300) NOT NULL, estado VARCHAR(1) NOT NULL, codigo VARCHAR(4) NOT NULL, fijo VARCHAR(1) NOT NULL, id_cat VARCHAR(5) NOT NULL, tipo_movimiento INT(1) NOT NULL) ENGINE=InnoDB',
            'CREATE TABLE contparametroscierrecostos (cuentacerrar VARCHAR(30) NOT NULL, cuentacierre VARCHAR(30) NOT NULL, cuentatras VARCHAR(30) NOT NULL, PRIMARY KEY (cuentacerrar, cuentacierre, cuentatras)) ENGINE=InnoDB',
            'CREATE TABLE dominios (valor_inicial VARCHAR(20), valor_final VARCHAR(20), descripcion_valor VARCHAR(100), nombre_dominio VARCHAR(100) NOT NULL, tipo VARCHAR(10), descripcion_dominio VARCHAR(200)) ENGINE=InnoDB',
            'CREATE TABLE param_cuentas_reporte (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, cuenta VARCHAR(100) NOT NULL, tipo_reporte VARCHAR(100) NOT NULL, corriente TINYINT NOT NULL, no_corriente TINYINT NOT NULL, ingresos_operacionales TINYINT NOT NULL, ingresos_no_operacionales TINYINT NOT NULL, gastos_operacionales TINYINT NOT NULL, gastos_no_operacionales TINYINT NOT NULL, costos_venta TINYINT NOT NULL) ENGINE=InnoDB',
            'CREATE TABLE cuentasnicsp (cuenta VARCHAR(20) NOT NULL PRIMARY KEY, nombre VARCHAR(400) NOT NULL, tipo VARCHAR(10) NOT NULL, estado VARCHAR(1) NOT NULL) ENGINE=InnoDB',
            'CREATE TABLE auditoria (id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT NOT NULL, opcion_id INT NOT NULL, usuario_id INT NOT NULL, accion VARCHAR(50) NOT NULL, ip VARCHAR(50) NOT NULL, nombre_funcion VARCHAR(100) NOT NULL, fecha DATETIME NOT NULL, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL) ENGINE=InnoDB',
            ...$filas,
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }

    private function auditoria(): AuditContext
    {
        return new AuditContext(13, 198, 7, '127.0.0.1', '2026-12-31 10:00:00');
    }

    /**
     * La última entrada: acción, función, consecutivo, encabezado y filas.
     *
     * @return array{string, string, string, array<string, string>, list<string>}
     */
    private function auditado(mysqli $con): array
    {
        $fila = $con->query('SELECT * FROM auditoria ORDER BY id DESC LIMIT 1')->fetch_assoc();
        $detalle = json_decode($fila['detalle'], true);
        $encabezado = array_map(static fn (string $par): array => explode('|', $par, 2), $detalle['cabecera']);

        return [$fila['accion'], $fila['nombre_funcion'], $fila['consecutivo'], array_column($encabezado, 1, 0), $detalle['detalle']['contenido']];
    }

    /**
     * @return list<list<string|null>>
     */
    private function filas(mysqli $con, string $sql): array
    {
        return $con->query($sql)->fetch_all();
    }

    /** No se deja, dice en qué campo está el problema y no escribe nada. */
    private function assertRechaza(string $mensaje, string $campo, Closure $guardar): void
    {
        $antes = $this->filas($this->con, 'SELECT COUNT(*) FROM auditoria');
        try {
            $guardar();
        } catch (InvalidParametro $error) {
            $this->assertSame([$mensaje, $campo], [$error->getMessage(), $error->campo]);
            $this->assertSame($antes, $this->filas($this->con, 'SELECT COUNT(*) FROM auditoria'));

            return;
        }
        $this->fail("Se guardó: {$mensaje}");
    }
}

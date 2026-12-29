<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Catalogo;

use App\Audit\AuditContext;
use mysqli;
use Tests\Unit\ThrowawayDatabase;

/**
 * Las tablas de la parametrización de nómina como en producción: variables 01
 * (sueldo, con conceptos vacíos guardados de las tres formas antiguas), 07 y 27,
 * y 50 inactiva; parafiscales 25 (dos sectores) y 29 (con un concepto que no
 * existe); y los parámetros que usan 01 y 25.
 */
trait CatalogoNominaTables
{
    use ThrowawayDatabase;

    private function catalogoDatabase(): mysqli
    {
        $con = $this->throwawayDatabase();
        $marcas = "pparafiscal ENUM('S','N') NOT NULL, estado ENUM('S','N') NOT NULL, provision ENUM('S','N') NOT NULL, psalud ENUM('S','N') NOT NULL, ppension ENUM('S','N') NOT NULL, parl ENUM('S','N') NOT NULL";
        $codigos = static fn (string ...$columnas): string => implode(', ', array_map(static fn (string $columna): string => $columna.' VARCHAR(8) NOT NULL', $columnas));
        foreach ([
            "CREATE TABLE ccpethumvariables (codigo VARCHAR(4) NOT NULL PRIMARY KEY, nombre VARCHAR(200) NOT NULL, {$marcas}, ".$codigos('funcionamiento', 'funtemporal', 'inversion', 'invtemporal', 'gastoscomerc', 'gastoscomerctemporal', 'servicios').') ENGINE=InnoDB',
            "INSERT INTO ccpethumvariables VALUES
                ('01', 'SUELDO', 'S', 'S', 'S', 'S', 'S', 'S', '01', '01', '-1', '0', '', '', ''),
                ('07', 'BONIFICACION POR SERVICIOS', 'S', 'S', 'N', 'N', 'N', 'N', '07', '', '', '', '', '', ''),
                ('27', 'CESANTIAS', 'N', 'S', 'N', 'N', 'N', 'N', '01', '', '', '', '', '', ''),
                ('50', 'VIEJA', 'N', 'N', 'N', 'N', 'N', 'N', '01', '', '', '', '', '', '')",
            "CREATE TABLE ccpethumvariables_pro (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo1 VARCHAR(4) NOT NULL, codigo2 VARCHAR(4) NOT NULL, estado ENUM('S','N') NOT NULL) ENGINE=InnoDB",
            "CREATE TABLE humparafiscalesccpet (id INT NOT NULL PRIMARY KEY, codigo VARCHAR(4) NOT NULL UNIQUE, nombre VARCHAR(200) NOT NULL, tipo ENUM('D','A') NOT NULL, porcentaje DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL) ENGINE=InnoDB",
            "INSERT INTO humparafiscalesccpet VALUES (1, '25', 'PENSION', 'A', 12, 'S'), (4, '29', 'ARL', 'A', 0.5222, 'S')",
            'CREATE TABLE humparafiscalesccpet_det (id_det INT NOT NULL PRIMARY KEY, '.$codigos('codigo', 'funcionamiento', 'funcionamientotemp', 'inversion', 'inversiontemp', 'gastoscomerc', 'gastoscomerctemp', 'sector').', estado VARCHAR(1) NOT NULL) ENGINE=InnoDB',
            "INSERT INTO humparafiscalesccpet_det VALUES
                (5, '29', '07', '07', '99', '01', '', '', 'N/A', 'S'),
                (12, '25', '01', '01', '01', '01', '', '', 'privado', 'S'), (13, '25', '07', '07', '01', '01', '', '', 'publico', 'S')",
            "CREATE TABLE conceptoscontables (codigo VARCHAR(5) NOT NULL, nombre VARCHAR(200) NOT NULL, modulo VARCHAR(2) NOT NULL, tipo VARCHAR(2) NOT NULL)",
            "INSERT INTO conceptoscontables VALUES ('01', 'Sueldo', '2', 'F'), ('07', 'Bonificacion', '2', 'F'), ('01', 'Sueldo', '2', 'FT'), ('07', 'Bonificacion', '2', 'FT'),
                ('01', 'Sueldo', '2', 'IN'), ('01', 'Sueldo', '2', 'IT'), ('27', 'Viaticos', '3', 'F2'), ('09', 'Otro modulo', '3', 'F')",
            "CREATE TABLE humparametrosliquida (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, aprueba VARCHAR(30) NOT NULL, ".$codigos(
                'sueldo',
                'prima_navidad',
                'prima_vacaciones',
                'indemni_vacaciones',
                'bonifica_direccion',
                'int_cesantias',
                'sub_alimentacion',
                'aux_transporte',
                'aux_cesantias',
                'recar_nocturno',
                'horaext_diurno',
                'horaext_nocturno',
                'horaord_dominical',
                'horaext_diurnadom',
                'horaext_noctdom',
                'cajacompensacion',
                'icbf',
                'sena',
                'iti',
                'esap',
                'arp',
                'salud_empleador',
                'salud_empleado',
                'pension_empleador',
                'pension_empleado',
                'provi_cesantias',
                'int_cesantiaspara',
                'incapacidades',
                'aprendiz_sena',
                'salario_retroactivo',
                'sub_alimentacion_retroactivo',
                'aux_transporte_retroactivo',
            ).', horas_mensuales INT NOT NULL DEFAULT 1, retencion DOUBLE NOT NULL) ENGINE=InnoDB',
            'CREATE TABLE hum_horas_mesuales (id INT NOT NULL PRIMARY KEY, valor INT NOT NULL, estado VARCHAR(1) NOT NULL)',
            "INSERT INTO hum_horas_mesuales VALUES (1, 230, 'S'), (2, 190, 'S')",
            'CREATE TABLE tesoretenciones (id INT NOT NULL PRIMARY KEY, codigo VARCHAR(4) NOT NULL, nombre VARCHAR(200) NOT NULL, estado VARCHAR(1) NOT NULL, nomina VARCHAR(1) NOT NULL)',
            "INSERT INTO tesoretenciones VALUES (36, '36', 'SALARIOS', 'S', '1'), (37, '37', 'COMPRAS', 'S', '0')",
            'CREATE TABLE terceros (cedulanit VARCHAR(30) NOT NULL PRIMARY KEY, persona VARCHAR(1) NOT NULL, nombre1 VARCHAR(100) NOT NULL, nombre2 VARCHAR(100) NOT NULL, apellido1 VARCHAR(100) NOT NULL, apellido2 VARCHAR(100) NOT NULL, razonsocial VARCHAR(200) NOT NULL, estado VARCHAR(1) NOT NULL)',
            "INSERT INTO terceros VALUES ('860', '1', '', '', '', '', 'ALCALDIA', 'S'), ('903', '1', '', '', '', '', 'CERRADA', 'N')",
            'CREATE TABLE auditoria (id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT NOT NULL, opcion_id INT NOT NULL, usuario_id INT NOT NULL, accion VARCHAR(50) NOT NULL, ip VARCHAR(50) NOT NULL, nombre_funcion VARCHAR(100) NOT NULL, fecha DATETIME NOT NULL, consecutivo VARCHAR(50) NOT NULL, detalle TEXT NOT NULL) ENGINE=InnoDB',
        ] as $sql) {
            $con->query($sql);
        }
        $con->query("INSERT INTO humparametrosliquida SET id = 9, aprueba = '', sueldo = '01', pension_empleador = '25', arp = '29', aprendiz_sena = '0', horas_mensuales = 1, retencion = 36, ".implode(', ', array_map(static fn (string $columna): string => $columna." = ''", [
            'prima_navidad', 'prima_vacaciones', 'indemni_vacaciones', 'bonifica_direccion', 'int_cesantias', 'sub_alimentacion', 'aux_transporte', 'aux_cesantias', 'recar_nocturno',
            'horaext_diurno', 'horaext_nocturno', 'horaord_dominical', 'horaext_diurnadom', 'horaext_noctdom', 'cajacompensacion', 'icbf', 'sena', 'iti', 'esap', 'salud_empleador',
            'salud_empleado', 'pension_empleado', 'provi_cesantias', 'int_cesantiaspara', 'incapacidades', 'salario_retroactivo', 'sub_alimentacion_retroactivo', 'aux_transporte_retroactivo',
        ])));

        return $con;
    }

    private function auditoria(): AuditContext
    {
        return new AuditContext(13, 913, 7, '10.0.0.1', '2026-12-29 10:00:00');
    }

    /**
     * @return list<string>  acción, función y consecutivo de cada entrada, y sus datos
     */
    private function auditado(mysqli $con): array
    {
        $entradas = [];
        foreach ($con->query('SELECT accion, consecutivo, detalle FROM auditoria ORDER BY id')->fetch_all() as [$accion, $consecutivo, $detalle]) {
            $datos = json_decode($detalle, true);
            array_push($entradas, "{$accion} {$consecutivo}", ...$datos['cabecera'], ...$datos['detalle']['contenido']);
        }

        return $entradas;
    }
}

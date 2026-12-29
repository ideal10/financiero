<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Chip;

use App\Audit\AuditContext;
use mysqli;
use Tests\Unit\ThrowawayDatabase;

/**
 * The tables of the CHIP loads and catalogs with the columns of production.
 */
trait TablasCatalogosChip
{
    use ThrowawayDatabase;

    private function chipDatabase(): mysqli
    {
        $con = $this->throwawayDatabase();
        $con->query("SET SESSION sql_mode = 'NO_ENGINE_SUBSTITUTION'");
        $latin1 = ' ENGINE=InnoDB DEFAULT CHARSET=latin1';
        foreach ([
            'CREATE TABLE chipcuentas (cuenta VARCHAR(10) NOT NULL PRIMARY KEY, nombre VARCHAR(250) NOT NULL)'.$latin1,
            'CREATE TABLE codigoscun (id_entidad INT NOT NULL, nit INT NOT NULL, cv INT NOT NULL, nombre VARCHAR(100) NOT NULL, depto VARCHAR(50) NOT NULL, municipio VARCHAR(50) NOT NULL, consecutivo VARCHAR(30) NOT NULL, PRIMARY KEY (id_entidad, nit))'.$latin1,
            'CREATE TABLE cuentasaldos (cuenta VARCHAR(20) NOT NULL, nommbre VARCHAR(400) NOT NULL, saldofinal VARCHAR(20) NOT NULL, vigencia INT NOT NULL, trimestre INT NOT NULL, id DOUBLE NOT NULL PRIMARY KEY)'.$latin1,
            'CREATE TABLE cuentasreciprocas (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, cuenta INT NOT NULL, tercero VARCHAR(30) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL)'.$latin1,
            'CREATE TABLE cuentasnicsp (cuenta VARCHAR(20) NOT NULL, nombre VARCHAR(400) NOT NULL, tipo VARCHAR(10) NOT NULL, estado VARCHAR(1) NOT NULL)'.$latin1,
            'CREATE TABLE auditoria (modulo_id INT NOT NULL, opcion_id INT NOT NULL, usuario_id INT NOT NULL, accion VARCHAR(50) NOT NULL, ip VARCHAR(50) NOT NULL, nombre_funcion VARCHAR(100) NOT NULL, fecha DATETIME NOT NULL, consecutivo VARCHAR(50) NOT NULL, detalle TEXT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }

    private function auditContext(): AuditContext
    {
        return new AuditContext(7, 70, 1, '127.0.0.1', '2026-12-28 10:00:00');
    }

    /**
     * @return list<string> the rows as "a|b|c"
     */
    private function dump(mysqli $con, string $sql): array
    {
        return array_map(static fn (array $row): string => implode('|', $row), $con->query($sql)->fetch_all());
    }

    private function lastAudit(mysqli $con): string
    {
        return (string) ($con->query('SELECT detalle FROM auditoria ORDER BY fecha DESC, consecutivo DESC')->fetch_row()[0] ?? '');
    }
}

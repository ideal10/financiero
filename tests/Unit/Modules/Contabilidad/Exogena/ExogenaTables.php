<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Exogena;

use App\Audit\AuditContext;
use Modules\Contabilidad\Exogena\Catalogo\CatalogoRepository;
use Modules\Contabilidad\Exogena\Concepto\ConfiguracionConceptoRepository;
use Modules\Contabilidad\Exogena\Formato\ConfiguracionFormatoRepository;
use mysqli;
use Tests\Unit\ThrowawayDatabase;

/**
 * The exogenous information tables with the columns and charset of
 * production:
 * - formats 1001, 1003 and 1005 (inactive);
 * - concepts 1001-5002, 1001-5004, 1003-01 and 1005-01;
 * - the 13 fixed columns (ids 1 to 13) and the calculated 14 Pagos,
 *   15 Retención and 16 Vieja (inactive);
 * - accounts 5111 and 2436 (Mayor), 2408 (inactive), 511101001 (Auxiliar).
 */
trait ExogenaTables
{
    use ThrowawayDatabase;

    private function exogenaDatabase(): mysqli
    {
        $con = $this->throwawayDatabase();
        $utf8 = ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        $latin1 = ' ENGINE=InnoDB DEFAULT CHARSET=latin1';
        $fixed = implode(', ', array_map(static fn (int $n): string => "('S', 1, 'Fija {$n}')", range(1, 13)));
        foreach ([
            'CREATE TABLE contexogenaformatos (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, formato VARCHAR(20) NOT NULL, nombre TEXT NOT NULL, estado VARCHAR(1) NOT NULL DEFAULT \'S\')'.$utf8,
            'CREATE TABLE contexogenaconceptos (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(20) NOT NULL, formato VARCHAR(20) NOT NULL, vigencia VARCHAR(20) NOT NULL, nombre TEXT NOT NULL, estado VARCHAR(1) NOT NULL DEFAULT \'S\')'.$utf8,
            'CREATE TABLE contexogenacolumnas (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, estado VARCHAR(1) NOT NULL DEFAULT \'S\', tipo TINYINT NOT NULL, nombre TEXT NOT NULL)'.$utf8,
            'CREATE TABLE contexogenaconce_cab (codigo VARCHAR(20) DEFAULT NULL, nombre TEXT DEFAULT NULL, estado VARCHAR(1) NOT NULL, vigencia VARCHAR(20) DEFAULT NULL, formato VARCHAR(20) DEFAULT NULL, id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, usuario VARCHAR(20) NOT NULL, fecha DATETIME NOT NULL DEFAULT current_timestamp())'.$latin1,
            'CREATE TABLE contexogenaconce_det (codigo INT DEFAULT NULL, cuenta VARCHAR(30) NOT NULL, tipo VARCHAR(10) NOT NULL, estado VARCHAR(1) NOT NULL, id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre TEXT NOT NULL)'.$latin1,
            'CREATE TABLE contexogenaparametros_cab (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, formato VARCHAR(20) NOT NULL, columna INT NOT NULL, valor INT NOT NULL, tipo TINYINT NOT NULL, visible TINYINT NOT NULL DEFAULT 0)'.$utf8,
            'CREATE TABLE contexogenaparametros_det (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, concepto VARCHAR(20) NOT NULL, formato VARCHAR(20) NOT NULL, columna_id INT NOT NULL, cuenta VARCHAR(30) NOT NULL, tipo INT NOT NULL)'.$utf8,
            'CREATE TABLE cuentasnicsp (cuenta VARCHAR(20) NOT NULL PRIMARY KEY, nombre VARCHAR(400) NOT NULL, tipo VARCHAR(10) NOT NULL, estado VARCHAR(1) NOT NULL)'.$latin1,
            'CREATE TABLE auditoria (modulo_id INT NOT NULL, opcion_id INT NOT NULL, usuario_id INT NOT NULL, accion VARCHAR(50) NOT NULL, ip VARCHAR(50) NOT NULL, nombre_funcion VARCHAR(100) NOT NULL, fecha DATETIME NOT NULL, consecutivo VARCHAR(50) NOT NULL, detalle TEXT NOT NULL)'.$utf8,
            "INSERT INTO contexogenaformatos (formato, nombre, estado) VALUES ('1001', 'Pagos', 'S'), ('1003', 'Retenciones', 'S'), ('1005', 'IVA', 'N')",
            "INSERT INTO contexogenaconceptos (codigo, formato, vigencia, nombre) VALUES ('5002', '1001', '2024', 'Honorarios'), ('5004', '1001', '2024', 'Servicios'), ('01', '1003', '2024', 'Renta'), ('01', '1005', '2024', 'IVA descontable')",
            "INSERT INTO contexogenacolumnas (estado, tipo, nombre) VALUES {$fixed}, ('S', 2, 'Pagos'), ('S', 2, 'Retención'), ('N', 2, 'Vieja')",
            "INSERT INTO cuentasnicsp VALUES ('5111', 'GENERALES ', 'Mayor', 'S'), ('2436', 'RETENCION', 'Mayor', 'S'), ('2408', 'IVA', 'Mayor', 'N'), ('511101001', 'VIGILANCIA', 'Auxiliar', 'S')",
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }

    /**
     * Concept 1001-5002 (id 1) with accounts 5111 (4) and 2436 (2).
     */
    private function configuredConcept(mysqli $con): void
    {
        $con->query("INSERT INTO contexogenaconce_cab (codigo, formato, estado, usuario, fecha) VALUES ('5002', '1001', 'S', 'ANA', '2026-01-02 08:00:00')");
        $con->query("INSERT INTO contexogenaconce_det (codigo, cuenta, tipo, estado, nombre) VALUES (1, '5111', '4', '', 'GENERALES'), (1, '2436', '2', '', 'RETENCION')");
    }

    private function catalogs(): CatalogoRepository
    {
        return new CatalogoRepository($this->throwawayConnection());
    }

    private function concepts(): ConfiguracionConceptoRepository
    {
        return new ConfiguracionConceptoRepository($this->throwawayConnection());
    }

    private function formats(): ConfiguracionFormatoRepository
    {
        return new ConfiguracionFormatoRepository($this->throwawayConnection(), $this->concepts());
    }

    private function audit(): AuditContext
    {
        return new AuditContext(12, 1820, 7, '10.0.0.1', '2026-12-28 09:00:00');
    }

    /**
     * @return list<list<string|null>>
     */
    private function rows(mysqli $con, string $sql): array
    {
        return array_map(static fn (array $row): array => array_map(static fn (mixed $value): ?string => $value === null ? null : (string) $value, $row), $con->query($sql)->fetch_all());
    }

    /**
     * @return array{cabecera: list<string>, detalle: array{columnas: list<string>, contenido: list<string>}}
     */
    private function lastAuditDetail(mysqli $con): array
    {
        $rows = $this->rows($con, 'SELECT detalle FROM auditoria');

        return json_decode((string) end($rows)[0], true, flags: JSON_THROW_ON_ERROR);
    }
}

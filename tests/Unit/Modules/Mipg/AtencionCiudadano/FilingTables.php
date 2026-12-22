<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Mipg\AtencionCiudadano;

use App\Audit\AuditContext;
use App\Query;
use App\Storage;
use Modules\Mipg\AtencionCiudadano\ArchivosRadicacion;
use Modules\Mipg\AtencionCiudadano\NuevaRadicacion;
use Modules\Mipg\AtencionCiudadano\RadicacionCatalog;
use Modules\Mipg\AtencionCiudadano\RadicacionRecorder;
use Modules\Mipg\AtencionCiudadano\RadicacionRepository;
use mysqli;
use Tests\Unit\ThrowawayDatabase;

/**
 * A throwaway database with the tables of the filings, with the columns of
 * the production ones, and:
 * - the types 1 Petición (15 business days, needs a file), 2 Informativo (no
 *   deadline), 3 Queja (10 calendar days), the inactive 4 and the task type 5;
 * - the dependencies 1 Hacienda and 2 Gobierno, with a position each;
 * - the employees 100 ANA PEREZ (Hacienda) and 200 LUIS DIAZ (Gobierno);
 * - the citizen 900 MARIA LOPEZ, without contact details but her address,
 *   and the company 800.
 */
trait FilingTables
{
    use ThrowawayDatabase;

    /**
     * @param  bool  $numericKind  `tipot` as a number, as some databases have it
     */
    private function filingDatabase(bool $numericKind = false): mysqli
    {
        $con = $this->throwawayDatabase();
        $con->query("SET SESSION sql_mode=''");
        $kind = $numericKind ? 'TINYINT(1) NOT NULL' : "ENUM('RA','TR') NOT NULL";
        $folios = $numericKind ? 'INT(11)' : 'VARCHAR(100)';
        foreach ([
            "CREATE TABLE planacradicacion (numeror INT(11) NOT NULL, codigobarras VARCHAR(20) NOT NULL, fechar DATE NOT NULL, horar TIME NOT NULL, usuarior VARCHAR(30) NOT NULL, tipor INT(11) NOT NULL, fechalimite DATE NOT NULL, idtercero VARCHAR(50) NOT NULL, descripcionr VARCHAR(200) NOT NULL, tescrito TINYINT(1) NOT NULL, ttelefono TINYINT(1) NOT NULL, temail TINYINT(1) NOT NULL, telefonot VARCHAR(30) NOT NULL, celulart VARCHAR(20) NOT NULL, direcciont VARCHAR(100) NOT NULL, emailt VARCHAR(100) NOT NULL, documento VARCHAR(100) NOT NULL, numeromod INT(11) NOT NULL, nfolios {$folios} NOT NULL, narchivosad INT(11) NOT NULL, estado VARCHAR(30) NOT NULL, tipot {$kind}, estado2 INT(1) NOT NULL, horalimite TIME NOT NULL, mrecepcion ENUM('O','F','E','P','N') NOT NULL, id DOUBLE NOT NULL PRIMARY KEY)",
            "CREATE TABLE planacresponsables (codigo DOUBLE NOT NULL AUTO_INCREMENT PRIMARY KEY, codradicacion VARCHAR(20) NOT NULL, fechasig DATE NOT NULL, fechares DATE NOT NULL, usuarioasig VARCHAR(20) NOT NULL, usuariocon VARCHAR(20) NOT NULL, estado VARCHAR(2) NOT NULL, archivos VARCHAR(200) NOT NULL, respuesta VARCHAR(1000) NOT NULL, codcargo INT(11) NOT NULL, tipot {$kind}, consulta VARCHAR(400) NOT NULL, idhistory INT(11) NOT NULL, horasig TIME NOT NULL, horresp TIME NOT NULL, proceso VARCHAR(400) NOT NULL)",
            "CREATE TABLE planacarchivosad (idarchivoad INT(11) NOT NULL PRIMARY KEY, idradicacion INT(11) NOT NULL, nomarchivo VARCHAR(100) NOT NULL, tipot {$kind})",
            'CREATE TABLE planarchresponsables (codigo DOUBLE NOT NULL, codresponsable DOUBLE NOT NULL, nomarchivo VARCHAR(100) NOT NULL)',
            'CREATE TABLE planradicacionsindoc (numeror VARCHAR(20) NOT NULL PRIMARY KEY, nombre VARCHAR(300), direccion VARCHAR(500), email VARCHAR(200), telefono VARCHAR(50), celular VARCHAR(50))',
            "CREATE TABLE plantiporadicacion (codigo INT(11) NOT NULL PRIMARY KEY, nombre VARCHAR(100) NOT NULL, descripcion VARCHAR(100) NOT NULL, dias INT(11) NOT NULL, tdias VARCHAR(2) NOT NULL, slectura VARCHAR(1) NOT NULL, adjunto VARCHAR(1) NOT NULL, estado VARCHAR(1) NOT NULL, radotar VARCHAR(2) NOT NULL, clasificacion ENUM('N','P','Q','R','S','D','F') NOT NULL)",
            'CREATE TABLE planacareas (codarea INT(11) NOT NULL PRIMARY KEY, nombrearea VARCHAR(100) NOT NULL, estado VARCHAR(2) NOT NULL)',
            'CREATE TABLE planaccargos (codcargo INT(11) NOT NULL PRIMARY KEY, nombrecargo VARCHAR(100) NOT NULL, dependencia INT(11) NOT NULL)',
            'CREATE TABLE planestructura_terceros (codestter INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, codcargo VARCHAR(20) NOT NULL, cedulanit VARCHAR(20) NOT NULL, estado VARCHAR(3) NOT NULL)',
            "CREATE TABLE terceros (cedulanit VARCHAR(50) NOT NULL PRIMARY KEY, nombre1 VARCHAR(50) NOT NULL, nombre2 VARCHAR(50) NOT NULL DEFAULT '', apellido1 VARCHAR(50) NOT NULL, apellido2 VARCHAR(50) NOT NULL DEFAULT '', razonsocial VARCHAR(200) NOT NULL DEFAULT '', direccion VARCHAR(100) NOT NULL DEFAULT '', telefono VARCHAR(50) NOT NULL DEFAULT '', celular VARCHAR(50) NOT NULL DEFAULT '', email VARCHAR(80) NOT NULL DEFAULT '', persona INT(11) NOT NULL DEFAULT 2, estado VARCHAR(1) NOT NULL DEFAULT 'S')",
            "CREATE TABLE auditoria (id BIGINT(20) NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT(11) NOT NULL, opcion_id INT(11) NOT NULL, usuario_id INT(11) NOT NULL, accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar','cerrar','reabrir') DEFAULT NULL, ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300) DEFAULT NULL, fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL)",
            "INSERT INTO plantiporadicacion VALUES (1, 'Petición', '', 15, 'H', 'S', 'S', 'S', 'RA', 'P'), (2, 'Informativo', '', 0, 'N', 'N', 'N', 'S', 'RA', 'N'), (3, 'Queja', '', 10, 'C', 'S', 'N', 'S', 'RA', 'Q'), (4, 'Anterior', '', 5, 'H', 'S', 'N', 'N', 'RA', 'N'), (5, 'Tarea', '', 5, 'H', 'S', 'N', 'S', 'TA', 'N')",
            "INSERT INTO planacareas VALUES (1, 'HACIENDA', 'S'), (2, 'GOBIERNO', 'S'), (3, 'CERRADA', 'N')",
            "INSERT INTO planaccargos VALUES (10, 'TESORERO', 1), (20, 'SECRETARIO', 2)",
            "INSERT INTO planestructura_terceros (codcargo, cedulanit, estado) VALUES ('10', '100', 'S'), ('20', '200', 'S'), ('20', '900', 'N')",
            "INSERT INTO terceros (cedulanit, nombre1, apellido1, direccion) VALUES ('100', 'ANA', 'PEREZ', ''), ('200', 'LUIS', 'DIAZ', ''), ('900', 'MARIA', 'LOPEZ', 'CALLE 1')",
            "INSERT INTO terceros (cedulanit, nombre1, apellido1, razonsocial, persona) VALUES ('800', '', '', 'ACME SAS', 1)",
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }

    private function repository(string $today = '2026-03-10'): RadicacionRepository
    {
        return new RadicacionRepository($this->throwawayConnection(), $today);
    }

    private function recorder(mysqli $con): RadicacionRecorder
    {
        return new RadicacionRecorder($con, new RadicacionCatalog($this->throwawayConnection()), new ArchivosRadicacion(Storage::uploads()));
    }

    private static function auditContext(): AuditContext
    {
        return new AuditContext(1, 2, 3, '10.0.0.1', '2026-03-02 09:30:00');
    }

    /**
     * @param  array<string, string>  $changes
     */
    private static function filing(array $changes = []): NuevaRadicacion
    {
        return NuevaRadicacion::fromInput([
            'tipo' => '3', 'descripcion' => "Queja por el alumbrado d'el barrio", 'escrita' => '1', 'telefonica' => '0', 'correo' => '0', 'folios' => '2', 'recepcion' => 'O',
            'documento' => '900', 'nombre' => 'LOPEZ MARIA', 'direccion' => 'CALLE 1', 'email' => '', 'telefono' => '', 'celular' => '',
            'responsables' => self::responsibles(['100', 10, 'E'], ['200', 20, 'LN']), 'original' => '100', 'archivos_quitados' => '[]',
            ...$changes,
        ]);
    }

    /**
     * @param  array{string, int, string}  ...$responsibles
     */
    private static function responsibles(array ...$responsibles): string
    {
        return (string) json_encode(array_map(fn (array $row): array => ['documento' => $row[0], 'cargo' => $row[1], 'tipo' => $row[2]], $responsibles));
    }

    /**
     * @return array{name: string, tmp_name: string, error: int, size: int}
     */
    private static function upload(string $name, string $contents = 'contenido'): array
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'radicacion-test');
        file_put_contents($file, $contents);

        return ['name' => $name, 'tmp_name' => $file, 'error' => UPLOAD_ERR_OK, 'size' => strlen($contents)];
    }

    /**
     * @param  array<string, scalar>  $values
     */
    private function insertFiling(mysqli $con, int $number, array $values = []): void
    {
        $this->insertRow($con, 'planacradicacion', [
            'numeror' => $number, 'codigobarras' => $number, 'fechar' => '2026-03-02', 'horar' => '09:00:00', 'usuarior' => '100', 'tipor' => 3, 'fechalimite' => '2026-03-20',
            'idtercero' => '900', 'descripcionr' => 'Descripción', 'estado' => 'AN', 'tipot' => 'RA', 'mrecepcion' => 'O',
            'id' => (int) (Query::select($con, 'SELECT COALESCE(MAX(id), 0) + 1 AS n FROM planacradicacion')[0]['n'] ?? 1), ...$values,
        ]);
    }

    /**
     * @param  array<string, scalar>  $values
     */
    private function insertResponsible(mysqli $con, int $number, array $values = []): void
    {
        $this->insertRow($con, 'planacresponsables', [
            'codradicacion' => $number, 'fechasig' => '2026-03-02', 'usuarioasig' => '100', 'usuariocon' => '100', 'estado' => 'AN', 'codcargo' => 10, 'tipot' => 'RA', 'horasig' => '09:00:00', ...$values,
        ]);
    }

    /**
     * @param  array<string, scalar>  $values
     */
    private function insertRow(mysqli $con, string $table, array $values): void
    {
        Query::execute($con, "INSERT INTO {$table} (".implode(', ', array_keys($values)).') VALUES ('.implode(', ', array_fill(0, count($values), '?')).')', array_values($values));
    }
}

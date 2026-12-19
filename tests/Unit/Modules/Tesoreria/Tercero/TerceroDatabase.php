<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Tercero;

use Illuminate\Database\Connection;
use Tests\Unit\ThrowawayDatabase;

/**
 * A throwaway database with the tables the third-party screens read and
 * write, with the columns of the production tables, in strict mode.
 */
trait TerceroDatabase
{
    use ThrowawayDatabase;

    private Connection $db;

    private function terceroDatabase(): void
    {
        $con = $this->throwawayDatabase();
        foreach ([
            "CREATE TABLE terceros (
                id_tercero INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre1 VARCHAR(50) NOT NULL, nombre2 VARCHAR(50) NOT NULL, apellido1 VARCHAR(50) NOT NULL,
                apellido2 VARCHAR(50) NOT NULL, razonsocial VARCHAR(200) NOT NULL, direccion VARCHAR(100) NOT NULL, telefono VARCHAR(50) NOT NULL,
                celular VARCHAR(50) NOT NULL, email VARCHAR(80) NOT NULL, web VARCHAR(80) NOT NULL, tipodoc INT NOT NULL, cedulanit VARCHAR(50) NOT NULL,
                codver VARCHAR(1) NOT NULL, depto VARCHAR(10) NOT NULL, mnpio VARCHAR(10) NOT NULL, persona INT NOT NULL, regimen INT NOT NULL,
                contribuyente VARCHAR(1) NOT NULL, proveedor VARCHAR(1) NOT NULL, empleado VARCHAR(1) NOT NULL, estado VARCHAR(1) NOT NULL,
                UNIQUE KEY cedulanit (cedulanit)
            ) DEFAULT CHARSET=latin1",
            'CREATE TABLE teso_cuentas_terceros (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_tercero INT NOT NULL, tipo_cuenta VARCHAR(9) NOT NULL, codigo_banco VARCHAR(3) NOT NULL, numero_cuenta VARCHAR(20) NOT NULL)',
            'CREATE TABLE hum_bancosfun (codigo VARCHAR(2) NOT NULL, nombre VARCHAR(100) NOT NULL, cuentanacional VARCHAR(2) NOT NULL DEFAULT \'\', estado VARCHAR(2) NOT NULL)',
            'CREATE TABLE personas (id_persona INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(50) NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE regimen (id_regimen INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(50) NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE docindentidad (id_tipodocid INT NOT NULL PRIMARY KEY, nombre VARCHAR(50) NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE documentopersona (tipodoc INT NOT NULL, persona INT NOT NULL, PRIMARY KEY (tipodoc, persona))',
            'CREATE TABLE danedpto (id_dpto INT NOT NULL DEFAULT 0, danedpto VARCHAR(7) NOT NULL, nombredpto VARCHAR(100) NOT NULL)',
            'CREATE TABLE danemnpio (id_mnpio INT NOT NULL AUTO_INCREMENT PRIMARY KEY, danedpto VARCHAR(7) NOT NULL, danemnpio VARCHAR(7) NOT NULL, nom_mnpio VARCHAR(100) NOT NULL)',
            'CREATE TABLE gen_funciones (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(50) NOT NULL)',
            'CREATE TABLE gen_auditoria (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, gen_funciones_id INT NOT NULL, accion TEXT NOT NULL, cedula VARCHAR(15) NOT NULL, usuario VARCHAR(25) NOT NULL, ip VARCHAR(30) NOT NULL, fecha_hora DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, consecutivo VARCHAR(30) NOT NULL)',
            "CREATE TABLE auditoria (
                id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT NOT NULL, opcion_id INT NOT NULL, usuario_id INT NOT NULL,
                accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar','cerrar','reabrir') DEFAULT NULL, ip VARCHAR(100) NOT NULL,
                nombre_funcion VARCHAR(300) DEFAULT NULL, fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL
            )",
        ] as $sql) {
            $con->query($sql);
        }
        $con->query("INSERT INTO personas VALUES (1, 'Juridica', '1'), (2, 'Natural', '1')");
        $con->query("INSERT INTO regimen VALUES (1, 'Responsable de IVA', '1'), (2, 'No Responsable de IVA', '1')");
        $con->query("INSERT INTO docindentidad VALUES (13, 'Cedula Ciudadania', '1'), (31, 'Nit', '1'), (41, 'Pasaporte', '0')");
        $con->query('INSERT INTO documentopersona VALUES (13, 2), (31, 1), (31, 2), (41, 2)');
        $con->query("INSERT INTO danedpto (danedpto, nombredpto) VALUES ('41', 'Huila'), ('05', 'Antioquia')");
        $con->query("INSERT INTO danemnpio (danedpto, danemnpio, nom_mnpio) VALUES ('41', '001', 'Neiva'), ('05', '001', 'Medellin')");
        $con->query("INSERT INTO hum_bancosfun (codigo, nombre, estado) VALUES ('07', 'Bancolombia', 'S'), ('01', 'Bogota', 'S'), ('09', 'Cerrado', 'N')");
        $con->query("INSERT INTO gen_funciones VALUES (1, 'Terceros')");

        $this->db = $this->throwawayConnection();
        $this->db->statement("SET SESSION sql_mode = 'STRICT_TRANS_TABLES'");
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function storedThirdParty(int $id, string $document, array $values = []): void
    {
        $this->db->table('terceros')->insert([
            'id_tercero' => $id, 'nombre1' => '', 'nombre2' => '', 'apellido1' => '', 'apellido2' => '', 'razonsocial' => '', 'direccion' => 'CALLE 1',
            'telefono' => '', 'celular' => '', 'email' => '', 'web' => '', 'tipodoc' => 13, 'cedulanit' => $document, 'codver' => '', 'depto' => '41',
            'mnpio' => '001', 'persona' => 2, 'regimen' => 2, 'contribuyente' => '1', 'proveedor' => '', 'empleado' => '', 'estado' => 'S',
            ...$values,
        ]);
    }
}

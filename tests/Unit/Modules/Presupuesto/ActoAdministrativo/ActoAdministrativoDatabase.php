<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\ActoAdministrativo;

use Illuminate\Database\Connection;
use mysqli;
use Tests\Unit\ThrowawayDatabase;

/**
 * Una base desechable con las tablas que leen y escriben las pantallas de
 * actos administrativos, con las columnas de producción, en modo estricto
 * para que falle una escritura que omita una columna obligatoria.
 */
trait ActoAdministrativoDatabase
{
    use ThrowawayDatabase;

    private Connection $db;

    private mysqli $mysqli;

    private function actoDatabase(): void
    {
        $con = $this->throwawayDatabase();
        foreach ([
            'CREATE TABLE ccpetacuerdos (
                id_acuerdo SMALLINT NOT NULL AUTO_INCREMENT PRIMARY KEY, consecutivo SMALLINT NOT NULL, numero_acuerdo VARCHAR(200) NOT NULL,
                fecha DATE NOT NULL, vigencia VARCHAR(4) NOT NULL, valoradicion DOUBLE NOT NULL, valorreduccion DOUBLE NOT NULL,
                valortraslado DOUBLE NOT NULL, valorinicial DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, tipo VARCHAR(1) NOT NULL,
                tipo_acto_adm INT(1) NOT NULL, archivo VARCHAR(255) NOT NULL, plan_acuerdo_id SMALLINT NOT NULL
            )',
            'CREATE TABLE ccpet_adiciones (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_acuerdo INT NOT NULL, vigencia VARCHAR(4) NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE ccpet_reducciones (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_acuerdo INT NOT NULL, vigencia VARCHAR(4) NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE ccpet_traslados (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_acuerdo INT NOT NULL, vigencia VARCHAR(4) NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE ccpet_funciones (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(50) NOT NULL)',
            'CREATE TABLE ccpet_auditoria (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, ccpet_funciones_id INT NOT NULL, nombre VARCHAR(255) NOT NULL, accion TEXT NOT NULL,
                cedula VARCHAR(15) NOT NULL, usuario VARCHAR(25) NOT NULL, ip VARCHAR(30) NOT NULL, fecha_hora DATETIME DEFAULT CURRENT_TIMESTAMP, consecutivo VARCHAR(30) NOT NULL
            )',
            "CREATE TABLE auditoria (
                id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT NOT NULL, opcion_id INT NOT NULL, usuario_id INT NOT NULL,
                accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar','cerrar','reabrir') DEFAULT NULL, ip VARCHAR(100) NOT NULL,
                nombre_funcion VARCHAR(300) DEFAULT NULL, fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL
            )",
        ] as $sql) {
            $con->query($sql);
        }
        $con->query("INSERT INTO ccpet_funciones (id, nombre) VALUES (9, 'Acto Administrativo')");
        $this->mysqli = $con;

        $this->db = $this->throwawayConnection();
        $this->db->statement("SET SESSION sql_mode = 'STRICT_TRANS_TABLES'");
    }

    /**
     * Un acto guardado; $values cambia los valores por defecto.
     *
     * @param  array<string, mixed>  $values
     */
    private function act(int $number, array $values = []): int
    {
        return (int) $this->db->table('ccpetacuerdos')->insertGetId([
            'consecutivo' => $number, 'numero_acuerdo' => 'Acto '.$number, 'fecha' => '2026-03-10', 'vigencia' => '2026',
            'valoradicion' => 0, 'valorreduccion' => 0, 'valortraslado' => 0, 'valorinicial' => 0, 'estado' => 'S', 'tipo' => 'M',
            'tipo_acto_adm' => 1, 'archivo' => '', 'plan_acuerdo_id' => 0, ...$values,
        ], 'id_acuerdo');
    }
}

<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\Agenda;

use Migration;
use Mysql;
use mysqli;
use Tests\Unit\Modules\Mipg\ParametroTables;

/**
 * The database of ParametroTables with the agenda as the legacy pages left
 * it, two events included, taken to its present columns by the migration.
 */
trait AgendaTables
{
    use ParametroTables;

    private function agendaDatabase(): mysqli
    {
        $con = $this->parameterDatabase();
        foreach ([
            'ALTER TABLE terceros ADD COLUMN persona INT(11) NOT NULL DEFAULT 2',
            'CREATE TABLE agenda (usremitente VARCHAR(30) NOT NULL, usrecibe VARCHAR(30) NOT NULL, fechaevento DATE NOT NULL, horainicial TIME NOT NULL, horafinal TIME NOT NULL, evento VARCHAR(2) NOT NULL, descripcion VARCHAR(200) NOT NULL, prioridad VARCHAR(2) NOT NULL, tiempoalerta VARCHAR(7) NOT NULL, frecuencia VARCHAR(7) NOT NULL, fechaverificacion DATETIME NOT NULL, estado VARCHAR(3) NOT NULL) ENGINE=InnoDB CHARSET=latin1',
            'CREATE TABLE alertasdiarias (codigo INT(11) NOT NULL, usuario VARCHAR(30) NOT NULL, fechaevento DATE NOT NULL, fechainicio DATETIME NOT NULL, frecuencia VARCHAR(7) NOT NULL, descripcion VARCHAR(200) NOT NULL, fechaverificacion DATETIME NOT NULL, estado VARCHAR(3) NOT NULL) ENGINE=InnoDB CHARSET=latin1',
            'CREATE TABLE dominios (valor_inicial VARCHAR(50) NOT NULL, valor_final VARCHAR(50) NULL, descripcion_valor VARCHAR(200) NOT NULL, nombre_dominio VARCHAR(50) NOT NULL, tipo VARCHAR(2) NULL, descripcion_dominio VARCHAR(200) NOT NULL) CHARSET=latin1',
            "INSERT INTO dominios VALUES ('10', NULL, 'Capacitación', 'TIPO_EVENTO_AG', NULL, ''), ('2', NULL, 'Reunión', 'TIPO_EVENTO_AG', NULL, 'Reuniones'), ('3', NULL, 'Congreso', 'TIPO_EVENTO_AG', 'N', ''),
                ('1', '#dc3545', 'Alta', 'PRIORIDAD_EVENTOS_AG', '', ''), ('2', '#ffbc9b', 'Media', 'PRIORIDAD_EVENTOS_AG', '', ''), ('2', NULL, 'Ajena', 'OTRO', NULL, '')",
            "INSERT INTO agenda VALUES ('900', '900', '2015-01-26', '08:00:00', '09:00:00', '2', 'Mismo día', '1', '0:0', '00:15', '0000-00-00 00:00:00', 'A'), ('900', '900', '2016-01-26', '08:00:00', '09:00:00', '2', 'Con tiempo', '1', '1:2', '00:15', '2016-01-01 08:00:00', 'C')",
        ] as $sql) {
            $con->query($sql);
        }
        self::migrate($con);

        return $con;
    }

    private static function migrate(mysqli $con): void
    {
        if (! class_exists('Mysql', false)) {
            eval('class Mysql { public ?mysqli $db = null; public function update(string $sql, array $values): bool { return (bool) $this->db->query($sql); } public function select_all(string $sql): array { return $this->db->query($sql)->fetch_all(MYSQLI_ASSOC); } }');
        }
        require_once __DIR__.'/../../../../../Librerias/core/Migration.php';
        $stand = new Mysql();
        $stand->db = $con;
        // Migration takes its connection from the variable the file finds as $con.
        $migration = (static function (Mysql $con): Migration {
            return require __DIR__.'/../../../../../Database/Migraciones/2026_12_22_000100_alter_agenda.php';
        })($stand);
        $migration->up();
        $migration->up();
    }
}

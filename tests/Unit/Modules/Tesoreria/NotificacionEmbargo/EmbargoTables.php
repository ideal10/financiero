<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\NotificacionEmbargo;

use App\Audit\AuditContext;
use Modules\Tesoreria\NotificacionEmbargo\DatosEmbargo;
use Modules\Tesoreria\NotificacionEmbargo\NotificacionEmbargoRepository;
use mysqli;
use Tests\Unit\ThrowawayDatabase;

/**
 * Una base temporal con la tabla de embargos como la dejó la pantalla anterior,
 * ya con su migración, y los terceros 900 (empresa) y 901 (persona).
 */
trait EmbargoTables
{
    use ThrowawayDatabase;

    private function embargoDatabase(): mysqli
    {
        $con = $this->throwawayDatabase();
        foreach ([
            "CREATE TABLE teso_notificacion_embargo (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, cedula VARCHAR(20) NOT NULL, fecha DATE NOT NULL DEFAULT CURRENT_TIMESTAMP(), concepto TEXT NOT NULL, ruta VARCHAR(100) NOT NULL, estado VARCHAR(1) NOT NULL DEFAULT 'S', KEY cedula (cedula)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE terceros (cedulanit VARCHAR(50) NOT NULL UNIQUE, persona INT NOT NULL, nombre1 VARCHAR(50) NOT NULL DEFAULT '', nombre2 VARCHAR(50) NOT NULL DEFAULT '', apellido1 VARCHAR(50) NOT NULL DEFAULT '', apellido2 VARCHAR(50) NOT NULL DEFAULT '', razonsocial VARCHAR(200) NOT NULL DEFAULT '') ENGINE=InnoDB DEFAULT CHARSET=latin1",
            "CREATE TABLE auditoria (id BIGINT(20) NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT(11) NOT NULL, opcion_id INT(11) NOT NULL, usuario_id INT(11) NOT NULL, accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar','cerrar','reabrir') DEFAULT NULL, ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300) DEFAULT NULL, fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, consecutivo VARCHAR(100) DEFAULT NULL, detalle LONGTEXT NOT NULL) CHARSET=utf8mb4",
            "INSERT INTO terceros (cedulanit, persona, nombre1, apellido1, razonsocial) VALUES ('900', 1, '', '', 'ASEO PEÑA S.A.S.'), ('901', 2, 'ANA', 'DÍAZ', '')",
            "INSERT INTO teso_notificacion_embargo (cedula, fecha, concepto, ruta, estado) VALUES ('901', '2024-02-01', 'Retener el 20%', 'notificacion_1_901_2024-02-01.pdf', 'S')",
        ] as $sql) {
            $con->query($sql);
        }
        $this->migrate($con);

        return $con;
    }

    private function migrate(mysqli $con): void
    {
        $path = dirname(__DIR__, 5).'/Database/Migraciones/2026_12_27_000137_alter_teso_notificacion_embargo.php';
        $source = str_replace('new class($con) extends Migration {', 'new class($con) { public $schema; public function __construct(private $con) { $this->schema = $con; }', substr((string) file_get_contents($path), 5), $count);
        $this->assertSame(1, $count);
        $legacy = new class ($con) {
            public function __construct(private readonly mysqli $db)
            {
            }

            /** @param list<mixed> $values */
            public function update(string $sql, array $values): void
            {
                $this->db->execute_query($sql, $values);
            }

            public function columnExists(string $table, string $column): bool
            {
                return $this->db->query("SHOW COLUMNS FROM {$table} LIKE '{$column}'")->num_rows > 0;
            }
        };

        (static fn ($con) => eval($source))($legacy)->up();
    }

    /**
     * @param  array<string, string>  $input
     */
    private function data(array $input = []): DatosEmbargo
    {
        return DatosEmbargo::fromInput($input + [
            'tercero' => '900', 'fecha' => '2026-03-10', 'entidad' => 'JUZGADO 2 CIVIL', 'oficio' => '045', 'proceso' => '50001-2026', 'limite' => '1,500,000.50', 'observacion' => 'Consignar al Banco Agrario',
        ], '2026-12-27');
    }

    private function repository(): NotificacionEmbargoRepository
    {
        return new NotificacionEmbargoRepository($this->throwawayConnection());
    }

    private function context(): AuditContext
    {
        return new AuditContext(4, 171, 5, '10.0.0.1', '2026-12-27 10:00:00');
    }
}

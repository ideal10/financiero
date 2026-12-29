<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Norma;

use App\Audit\AuditContext;
use Modules\GestionHumana\Norma\Cita;
use mysqli;
use Tests\Unit\RunsMigration;
use Tests\Unit\ThrowawayDatabase;

/** `hum_normas` como la deja su migración, y `auditoria`. */
trait NormasTables
{
    use RunsMigration;
    use ThrowawayDatabase;

    private const string MIGRACION = '2026_12_29_000145_create_hum_normas';

    private function normasDatabase(): mysqli
    {
        $con = $this->throwawayDatabase();
        $con->set_charset('utf8mb4');
        $con->query('CREATE TABLE auditoria (id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT NOT NULL, opcion_id INT NOT NULL, usuario_id INT NOT NULL, accion VARCHAR(50) NOT NULL, ip VARCHAR(50) NOT NULL, nombre_funcion VARCHAR(100) NOT NULL, fecha DATETIME NOT NULL, consecutivo VARCHAR(50) NOT NULL, detalle TEXT NOT NULL) DEFAULT CHARSET=utf8mb4');
        $this->migrate($con, self::MIGRACION);

        return $con;
    }

    /**
     * @param  array<string, string>  $cambios
     */
    private function cita(array $cambios = []): Cita
    {
        return Cita::fromInput($cambios + [
            'concepto' => 'uvt', 'vigencia' => '2026', 'norma' => 'Resolución DIAN 238 de 2025', 'articulo' => 'Artículo 1',
            'enlace' => 'https://normograma.dian.gov.co/dian/compilacion/docs/resolucion_dian_0238_2025.htm', 'dice' => 'Fija la UVT de 2026 en $52.374.',
        ]);
    }

    private function auditoria(): AuditContext
    {
        return new AuditContext(13, 137, 7, '10.0.0.1', '2026-12-29 10:00:00');
    }
}

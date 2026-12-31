<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Recorrido;

use DateTimeImmutable;
use Modules\GestionHumana\Recorrido\PendientesNomina;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\GestionHumana\Descuento\TablasDescuento;

final class PendientesNominaTest extends TestCase
{
    use TablasDescuento;

    public function test_cuenta_lo_que_espera_cada_paso(): void
    {
        $db = $this->pantallaDatabase();
        foreach ([
            // La 2 ya tiene retención; la 3, pago; la 4 está anulada.
            'CREATE TABLE hum_novedadespagos_cab (id INT PRIMARY KEY, mes VARCHAR(2) DEFAULT "1", vigencia VARCHAR(4) DEFAULT "2026", descripcion VARCHAR(200), prenomina INT, estado VARCHAR(1))',
            "INSERT INTO hum_novedadespagos_cab (id, prenomina, estado) VALUES (1, 0, 'S'), (2, 0, 'S'), (3, 30, 'S'), (4, 0, 'N')",
            'CREATE TABLE hum_retencionesfun_cab (id INT PRIMARY KEY, novedad_id INT, estado VARCHAR(1))',
            "INSERT INTO hum_retencionesfun_cab VALUES (1, 2, 'S'), (2, 1, 'N')",
            "ALTER TABLE humnomina ADD tipo TINYINT NOT NULL DEFAULT 1, ADD descripcion VARCHAR(50) NOT NULL DEFAULT ''",
            "INSERT INTO humnomina VALUES (33, 12, '2026', 'S', 1, ''), (34, 12, '2026', 'S', 1, 'prima')",
            'CREATE TABLE humnomina_det (id_nom INT, tipopago VARCHAR(4))',
            "INSERT INTO humnomina_det VALUES (30, '01'), (31, '01'), (32, '01'), (33, '01'), (34, '15')",
            'CREATE TABLE humnomina_planilla_det (id_nom INT, estado VARCHAR(1))',
            "INSERT INTO humnomina_planilla_det VALUES (30, 'S'), (31, 'N')",
            'CREATE TABLE hum_nom_cdp_rp (id INT PRIMARY KEY, nomina INT, cdp INT, solicitud INT, vigencia VARCHAR(4), estado VARCHAR(1))',
            // La 31, con dos registros del mismo CDP, se aprueba una vez.
            "INSERT INTO hum_nom_cdp_rp VALUES (1, 31, 7, 5, '2026', 'S'), (2, 31, 7, 5, '2026', 'S'), (3, 33, 0, 0, '2026', 'S'), (4, 34, 0, 6, '2026', 'S')",
            'CREATE TABLE ccpetcdp (consvigencia INT, vigencia VARCHAR(4), tipo_mov VARCHAR(3))',
            "INSERT INTO ccpetcdp VALUES (7, '2026', '201')",
            'CREATE TABLE ccpet_solicitudnomina_cdp_cab (consecutivo INT, vigencia VARCHAR(4), estado VARCHAR(1))',
            "INSERT INTO ccpet_solicitudnomina_cdp_cab VALUES (5, '2026', 'S'), (6, '2026', 'S')",
            'ALTER TABLE humnomina_aprobado ADD id_nom INT, ADD estado VARCHAR(1)',
        ] as $sql) {
            $db->statement($sql);
        }

        $this->assertSame(['descuentos' => 1, 'retenciones' => 1, 'pagos' => 2, 'planilla' => 2, 'solicitud' => 1, 'aprobar' => 1], (new PendientesNomina($db))->contar(new DateTimeImmutable('2026-12-31')));
    }
}

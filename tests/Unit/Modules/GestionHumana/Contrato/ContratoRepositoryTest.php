<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Contrato;

use Modules\GestionHumana\Contrato\ContratoRepository;
use Modules\GestionHumana\Contrato\InvalidContrato;
use Modules\GestionHumana\Contrato\TipoVinculacion;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class ContratoRepositoryTest extends TestCase
{
    use ThrowawayDatabase;

    private ContratoRepository $contratos;

    protected function setUp(): void
    {
        $con = $this->throwawayDatabase();
        $con->query("CREATE TABLE hum_contratos (id INT PRIMARY KEY, tercero VARCHAR(20), tipo TINYINT, tipo_vinculacion VARCHAR(20) NOT NULL DEFAULT '', periodo INT, fecha_inicial DATE, fecha_final DATE,
            automatico INT DEFAULT 0, cargo_id INT, banco VARCHAR(10), cuenta VARCHAR(50), estado VARCHAR(20))");
        $con->query("INSERT INTO hum_contratos (id, tercero, tipo, estado) VALUES (1, '10', 1, 'ACTIVO'), (2, '20', 4, 'ACTIVO'), (3, '30', 1, 'TERMINADO'), (4, '40', 2, 'RENOVADO')");
        $con->query('CREATE TABLE hum_contratos_ptto (id INT AUTO_INCREMENT PRIMARY KEY, contrato_id INT, vinculacion VARCHAR(1), ptto_salario VARCHAR(1), ptto_pago VARCHAR(1), ptto_para VARCHAR(1), unidad_id VARCHAR(10), seccion_id VARCHAR(10), cc_id VARCHAR(10), fuente VARCHAR(30), id_bpin VARCHAR(25), indicador VARCHAR(10), meta VARCHAR(200))');
        $con->query("INSERT INTO hum_contratos_ptto (contrato_id, vinculacion, cc_id) VALUES (1, 'P', '01')");
        $con->query('CREATE TABLE hum_contratos_seguridad (id INT AUTO_INCREMENT PRIMARY KEY, contrato_id INT, tercero_eps VARCHAR(30), tercero_arl VARCHAR(30), tercero_afp VARCHAR(30), tercero_fondo VARCHAR(30), fecha_eps DATE, fecha_arl DATE, fecha_afp DATE, fecha_fondo DATE, cesantias VARCHAR(1), riesgo_id INT, salud FLOAT, pension FLOAT)');
        $con->query("CREATE TABLE hum_contratos_ptto_pagos (id INT AUTO_INCREMENT PRIMARY KEY, contrato_id INT, unidad VARCHAR(10), seccion VARCHAR(10), centro VARCHAR(10), porcentaje INT, estado VARCHAR(1) DEFAULT 'S')");
        $this->contratos = new ContratoRepository($this->throwawayConnection());
    }

    public function test_cuenta_los_vigentes_por_definir_y_baja_al_clasificar(): void
    {
        $this->assertSame(3, $this->contratos->porDefinir());

        $this->assertSame(TipoVinculacion::EleccionPopular, $this->contratos->guardarVinculacion(1, 'eleccion_popular'));

        $this->assertSame(2, $this->contratos->porDefinir());
        $this->assertSame('eleccion_popular', $this->throwawayConnection()->table('hum_contratos')->where('id', 1)->value('tipo_vinculacion'));
    }

    public function test_sabe_si_falta_la_migracion(): void
    {
        $this->assertTrue($this->contratos->actualizada());

        $this->throwawayConnection()->statement('ALTER TABLE hum_contratos DROP COLUMN tipo_vinculacion');
        $this->assertFalse($this->contratos->actualizada());
    }

    public function test_un_rechazo_no_cambia_el_contrato(): void
    {
        foreach ([[2, 'empleado_publico'], [1, 'otro'], [99, 'aprendiz']] as [$id, $tipo]) {
            try {
                $this->contratos->guardarVinculacion($id, $tipo);
                $this->fail('Debía rechazarlo.');
            } catch (InvalidContrato) {
            }
        }

        $this->assertSame(3, $this->contratos->porDefinir());
    }

    public function test_la_auditoria_dice_que_se_guardo_y_que_cambio(): void
    {
        $nuevo = json_decode($this->contratos->auditar(1)->toJson(), true);
        $this->assertContains('Tercero|10', $nuevo['cabecera']);
        $this->assertContains('Tipo de vinculación|Por definir', $nuevo['cabecera']);
        $this->assertContains('Vinculación en presupuesto|P', $nuevo['cabecera']);

        $antes = $this->contratos->foto(1);
        $this->contratos->guardarVinculacion(1, 'empleado_publico');
        $this->throwawayConnection()->statement("INSERT INTO hum_contratos_ptto (contrato_id, vinculacion, cc_id) VALUES (1, 'P', '02')");
        $this->throwawayConnection()->statement("INSERT INTO hum_contratos_ptto_pagos (contrato_id, unidad, seccion, centro, porcentaje) VALUES (1, '01', '02', '03', 100)");

        $cambio = json_decode($this->contratos->auditar(1, $antes)->toJson(), true);
        $this->assertSame(['Tercero|10', 'Tipo de vinculación|Por definir → Empleado público', 'Centro de costo|01 → 02'], $cambio['cabecera']);
        $this->assertSame(['Agregada|01|02|03|100'], $cambio['detalle']['contenido']);
    }
}

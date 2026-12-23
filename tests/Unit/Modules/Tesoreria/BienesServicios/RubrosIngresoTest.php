<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\BienesServicios;

use Modules\Tesoreria\BienesServicios\AfectacionIngreso;
use Modules\Tesoreria\BienesServicios\IngresoLine;
use Modules\Tesoreria\BienesServicios\RubrosIngreso;
use PHPUnit\Framework\TestCase;

final class RubrosIngresoTest extends TestCase
{
    use IngresoTables;

    public function test_each_income_has_the_rubro_of_its_latest_year(): void
    {
        $this->rubroDatabase();

        $rows = $this->rubros([new IngresoLine('01', 'Software', '01', '1.2.1', 1000.0, 1190.0, 190.0)]);

        $this->assertSame([[
            'income' => '01', 'income_name' => 'Software',
            'rubro' => '1.1.02.01-1.2.1-16-1-CSF', 'rubro_name' => 'SOFTWARE  -1.2.1-RECURSOS PROPIOS',
            'source' => '1.2.1', 'source_name' => 'RECURSOS PROPIOS', 'value' => 1000.0,
        ]], $rows);
    }

    public function test_an_income_without_a_budget_account_has_no_rubro(): void
    {
        $this->rubroDatabase();

        $rows = $this->rubros([new IngresoLine('02', 'Asesoria', '01', '1.2.1', 5.0, 5.0, 0.0)]);

        $this->assertSame(['', '', 5.0], [$rows[0]['rubro'], $rows[0]['rubro_name'], $rows[0]['value']]);
        $this->assertSame([], $this->rubros([]));
    }

    /**
     * @param  list<IngresoLine>  $lines
     * @return list<array<string, mixed>>
     */
    private function rubros(array $lines): array
    {
        return (new RubrosIngreso($this->throwawayConnection()))->rows((new AfectacionIngreso($this->con ?? $this->fail('Falta la base.')))->rows($lines, '2026'));
    }

    /**
     * Las tablas que lee CatalogoRubros, con todas las partes del rubro de ingresos prendidas.
     */
    private function rubroDatabase(): void
    {
        $con = $this->collectionDatabase();
        $accounts = '(id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(100), codigo_auxiliar VARCHAR(20), nombre VARCHAR(600), nombre_auxiliar VARCHAR(200), dependencia VARCHAR(3), tipo VARCHAR(1))';
        foreach ([
            "CREATE TABLE cuentasccpet {$accounts}",
            "CREATE TABLE cuentasingresosccpet {$accounts}",
            'CREATE TABLE ccpet_parametros_rubro (tipo VARCHAR(20), cuenta INT, fuente INT, dependencia INT, vigencia INT, medio_pago INT, indicador INT, bpin INT, meta INT, subprograma INT)',
            'CREATE TABLE ccpproyectospresupuesto (codigo VARCHAR(50), nombre VARCHAR(200))',
            'CREATE TABLE plan_banco_proyectos (id INT, bpin VARCHAR(50), objeto VARCHAR(200))',
            'CREATE TABLE ccpetprogramas (codigo VARCHAR(10), codigo_subprograma VARCHAR(10))',
            'CREATE TABLE ccpet_vigenciadelgasto (codigo VARCHAR(50), nombre VARCHAR(300))',
            'CREATE TABLE ccpetproductos (codigo_indicador VARCHAR(20), indicador_producto VARCHAR(200))',
            'CREATE TABLE pptoseccion_presupuestal (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_seccion_presupuestal VARCHAR(5), nombre VARCHAR(200), estado VARCHAR(1), vigencia INT)',
            "INSERT INTO pptoseccion_presupuestal (id_seccion_presupuestal, nombre, estado, vigencia) VALUES ('16', 'ALCALDIA', 'S', 2026), ('21', 'SALUD', 'S', 2026)",
            "INSERT INTO cuentasingresosccpet (codigo, codigo_auxiliar, nombre, nombre_auxiliar, dependencia, tipo) VALUES ('1.1.02.01', '', 'SOFTWARE', '', '', 'C')",
            "INSERT INTO ccpet_fuentes_cuipo VALUES ('1.2.1', 'RECURSOS PROPIOS')",
            "INSERT INTO ccpet_parametros_rubro VALUES ('ingreso', 1, 1, 1, 1, 1, 0, 0, 0, 0)",
            "INSERT INTO tesoingresos_ventas_det (codigo, concepto, cuentapres, vigencia) VALUES ('01', '03', '1.1.99', '2025')",
        ] as $sql) {
            $con->query($sql);
        }
    }
}

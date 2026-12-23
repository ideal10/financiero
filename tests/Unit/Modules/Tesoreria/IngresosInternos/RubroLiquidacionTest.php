<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\IngresosInternos;

use Modules\Tesoreria\IngresosInternos\RubroLiquidacion;
use mysqli;
use PHPUnit\Framework\TestCase;

final class RubroLiquidacionTest extends TestCase
{
    use LiquidacionTables;

    public function test_the_code_has_the_parts_the_entity_chose_and_leaves_section_and_payment_to_fill_in(): void
    {
        $this->rubroDatabase("('ingreso', 1, 1, 1, 1, 1, 0, 0, 0, 0)");

        $source = $this->incomes()['13']['sources'][0];

        $this->assertSame('1.1.02.01-1.2.3-{seccion}-1-{medio}', $source['rubro']);
        $this->assertSame('ARRENDAMIENTOS  -1.2.3-RECURSOS PROPIOS', $source['rubro_name']);
    }

    public function test_a_part_that_is_off_is_not_in_the_code(): void
    {
        $this->rubroDatabase("('ingreso', 1, 0, 0, 0, 1, 0, 0, 0, 0)");

        $this->assertSame('1.1.02.01-{medio}', $this->incomes()['13']['sources'][0]['rubro']);
    }

    public function test_without_settings_the_code_is_the_account_and_the_source(): void
    {
        $this->rubroDatabase();

        $this->assertSame('1.1.02.01-1.2.3', $this->incomes()['13']['sources'][0]['rubro']);
    }

    public function test_each_line_of_a_compound_income_has_the_account_of_its_own_line(): void
    {
        $this->rubroDatabase();

        // La línea de 2025 no cuenta, y la fuente 9.9.9 no tiene nombre: se guarda en blanco.
        $this->assertSame(['1.1.02.03-1.2.3', '1.1.02.04-'], array_column($this->incomes()['16']['sources'], 'rubro'));
    }

    public function test_the_budget_rows_of_a_collection_have_the_complete_rubro(): void
    {
        $this->rubroDatabase("('ingreso', 1, 1, 1, 1, 1, 0, 0, 0, 0)");

        $rows = (new RubroLiquidacion($this->throwawayConnection()))->budget([['account' => '1.1.02.01', 'source' => '1.2.3', 'section' => '16', 'medium' => 'CSF', 'expenseValidity' => 1, 'value' => '10.5']]);

        $this->assertSame([['rubro' => '1.1.02.01-1.2.3-16-1-CSF', 'rubro_name' => 'ARRENDAMIENTOS  -1.2.3-RECURSOS PROPIOS', 'source' => '1.2.3', 'source_name' => 'RECURSOS PROPIOS', 'value' => 10.5]], $rows);
    }

    public function test_an_income_without_a_budget_account_has_no_rubro(): void
    {
        $con = $this->rubroDatabase();
        $con->query("UPDATE tesoingresos_det SET cuentapres = '' WHERE codigo = '16'");

        $this->assertSame(['', ''], array_column($this->incomes()['16']['sources'], 'rubro'));
        $this->assertSame([], $this->incomes()['19']['sources']);
    }

    public function test_a_stored_settlement_shows_the_rubro_of_each_line(): void
    {
        $con = $this->rubroDatabase("('ingreso', 1, 1, 1, 1, 1, 0, 0, 0, 0)");
        $con->query("INSERT INTO tesosinrecaudos_det (id_recaudo, ingreso, valor, estado, cc, fuente, seccion, cuentapres, cuenta_clasificadora) VALUES (10, '16', 1, 'S', '21', '9.9.9', '', '', ''), (10, '16', 1, 'S', '16', '7.7.7', '', '', ''), (10, '19', 1, 'S', '16', '', '', '', '')");

        $document = (new RubroLiquidacion($this->throwawayConnection()))->document($this->repository()->find(10));

        $this->assertSame([
            '13' => '1.1.02.01-1.2.3-{seccion}-1-{medio}',
            '14' => '1.1.02.02-1.2.3-{seccion}-1-{medio}',
        ], array_slice(array_column($document['lines'], 'rubro', 'income'), 0, 2, true));
        // La segunda línea del compuesto; una fuente que ya no está en la parametrización; y un ingreso sin cuenta.
        $this->assertSame(['1.1.02.04-9.9.9-{seccion}-1-{medio}', '', ''], array_slice(array_column($document['lines'], 'rubro'), 2));
        $this->assertSame(600.25, $document['lines'][0]['value']);
    }

    public function test_a_collected_settlement_shows_the_section_its_collection_used(): void
    {
        $con = $this->rubroDatabase("('ingreso', 1, 1, 1, 1, 1, 0, 0, 0, 0)");
        // Una liquidación vieja: con el centro de costo en lugar de la sección. La 12 la cobró el recaudo 1.
        $con->query("UPDATE tesosinrecaudos_det SET cc = '01' WHERE id_recaudo = 12");
        $con->query("INSERT INTO pptosinrecibocajappto (cuenta, idrecibo, fuente, seccion_presupuestal) VALUES ('1.1.02.01', 1, '1.2.3', '16'), ('1.1.02.01', 2, '1.2.3', '21')");

        $lines = (new RubroLiquidacion($this->throwawayConnection()))->document($this->repository()->find(12))['lines'];

        $this->assertSame(['01', '1.1.02.01-1.2.3-16-1-{medio}'], [$lines[0]['section'], $lines[0]['rubro']]);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function incomes(): array
    {
        return array_column((new RubroLiquidacion($this->throwawayConnection()))->incomes($this->catalog()->incomes()), null, 'code');
    }

    /**
     * La base de LiquidacionTables con las tablas que lee CatalogoRubros.
     *
     * @param  string  $settings  la fila de ccpet_parametros_rubro, si la entidad la configuró
     */
    private function rubroDatabase(string $settings = ''): mysqli
    {
        $con = $this->settlementDatabase();
        $accounts = '(id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(100), codigo_auxiliar VARCHAR(20), nombre VARCHAR(600), nombre_auxiliar VARCHAR(200), dependencia VARCHAR(3), tipo VARCHAR(1))';
        foreach ([
            "CREATE TABLE cuentasccpet {$accounts}",
            "CREATE TABLE cuentasingresosccpet {$accounts}",
            'CREATE TABLE pptosinrecibocajappto (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, cuenta VARCHAR(40), idrecibo DOUBLE, fuente VARCHAR(30), seccion_presupuestal VARCHAR(2))',
            'ALTER TABLE configbasica ADD meta INT NOT NULL DEFAULT 0',
            'CREATE TABLE ccpet_parametros_rubro (tipo VARCHAR(20), cuenta INT, fuente INT, dependencia INT, vigencia INT, medio_pago INT, indicador INT, bpin INT, meta INT, subprograma INT)',
            'CREATE TABLE ccpproyectospresupuesto (codigo VARCHAR(50), nombre VARCHAR(200))',
            'CREATE TABLE plan_banco_proyectos (id INT, bpin VARCHAR(50), objeto VARCHAR(200))',
            'CREATE TABLE ccpetprogramas (codigo VARCHAR(10), codigo_subprograma VARCHAR(10))',
            'CREATE TABLE ccpet_vigenciadelgasto (codigo VARCHAR(50), nombre VARCHAR(300))',
            'CREATE TABLE ccpetproductos (codigo_indicador VARCHAR(20), indicador_producto VARCHAR(200))',
            "INSERT INTO cuentasingresosccpet (codigo, codigo_auxiliar, nombre, nombre_auxiliar, dependencia, tipo) VALUES ('1.1.02.01', '', 'ARRENDAMIENTOS', '', '', 'C')",
            ...($settings === '' ? [] : ["INSERT INTO ccpet_parametros_rubro VALUES {$settings}"]),
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }
}

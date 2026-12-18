<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad;

use Modules\Contabilidad\CuentaSearch;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class CuentaSearchTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_it_finds_active_accounts_by_the_start_of_the_code_or_a_word_of_the_name(): void
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE cuentasnicsp (cuenta VARCHAR(20), nombre VARCHAR(400), tipo VARCHAR(10), estado VARCHAR(1))');
        $con->query("INSERT INTO cuentasnicsp VALUES ('1110', 'DEPOSITOS', 'Mayor', 'S'), ('111005001', 'BANCO UNO ', 'Auxiliar', 'S'),
            ('111005002', 'BANCO VIEJO', 'Auxiliar', 'N'), ('2110', 'CUENTAS BANCO', 'Mayor', 'S')");

        $search = new CuentaSearch($this->throwawayConnection());

        $this->assertSame(['1110', '111005001'], array_column($search->search('1110'), 'code'));
        $this->assertSame(['111005001', '2110'], array_column($search->search('banco'), 'code'));
        $this->assertSame([['code' => '111005001', 'name' => 'BANCO UNO', 'type' => 'Auxiliar']], $search->search('banco', auxiliaryOnly: true));
    }

    public function test_the_auxiliary_accounts_come_under_the_mayor_accounts_above_them(): void
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE cuentasnicsp (cuenta VARCHAR(20), nombre VARCHAR(400), tipo VARCHAR(10), estado VARCHAR(1))');
        $con->query("INSERT INTO cuentasnicsp VALUES ('1', 'ACTIVO', 'Mayor', 'S'), ('11', 'EFECTIVO', 'Mayor', 'S'), ('1105', 'CAJA', 'Mayor', 'S'),
            ('110501001', 'CAJA PRINCIPAL', 'Auxiliar', 'S'), ('1110', 'DEPOSITOS', 'Mayor', 'S'), ('111005', 'CUENTA CORRIENTE', 'Mayor', 'S'),
            ('111005001', 'BANCO UNO', 'Auxiliar', 'S'), ('111005002', 'BANCO VIEJO', 'Auxiliar', 'N'), ('1120', 'FONDOS SIN AUXILIARES', 'Mayor', 'S'),
            ('2', 'PASIVO', 'Mayor', 'S'), ('2110', 'CUENTAS BANCO', 'Mayor', 'S')");
        $search = new CuentaSearch($this->throwawayConnection());

        $this->assertSame(['1', '11', '1105', '110501001', '1110', '111005', '111005001'], array_column($search->searchAuxiliaryWithParents(''), 'code'));
        $this->assertSame(['1', '11', '1110', '111005', '111005001'], array_column($search->searchAuxiliaryWithParents('banco'), 'code'));
        $this->assertSame(['1', '11', '1105', '110501001'], array_column($search->searchAuxiliaryWithParents('caja'), 'code'));
        $this->assertSame(['1', '11', '1110', '111005', '111005001'], array_column($search->searchAuxiliaryWithParents('deposit'), 'code'));
        $this->assertSame([], $search->searchAuxiliaryWithParents('fondos'));
        $this->assertSame(['code' => '111005', 'name' => 'CUENTA CORRIENTE', 'type' => 'Mayor'], $search->searchAuxiliaryWithParents('111005')[3]);
    }

    public function test_an_empty_term_lists_every_active_account(): void
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE cuentasnicsp (cuenta VARCHAR(20), nombre VARCHAR(400), tipo VARCHAR(10), estado VARCHAR(1))');
        $rows = implode(', ', array_map(fn (int $i): string => "('".(100000 + $i)."', 'CUENTA {$i}', 'Auxiliar', 'S')", range(1, 150)));
        $con->query("INSERT INTO cuentasnicsp VALUES {$rows}, ('999999', 'INACTIVA', 'Auxiliar', 'N')");

        $codes = array_column((new CuentaSearch($this->throwawayConnection()))->search(''), 'code');

        $this->assertCount(150, $codes);
        $this->assertSame('100001', $codes[0]);
        $this->assertNotContains('999999', $codes);
    }
}

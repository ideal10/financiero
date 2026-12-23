<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoPorClasificar;

use Modules\Tesoreria\RecaudoPorClasificar\RecaudoCatalog;
use PHPUnit\Framework\TestCase;

final class RecaudoCatalogTest extends TestCase
{
    use CollectionTables;

    public function test_the_next_number_is_the_largest_of_any_movement_plus_one(): void
    {
        $con = $this->collectionDatabase();
        $catalog = new RecaudoCatalog($con);

        $this->assertSame(1, $catalog->nextNumber());

        $this->savedCollection($con, 4);
        $this->savedCollection($con, 9, movement: '401');
        $this->assertSame(10, $catalog->nextNumber());
    }

    public function test_the_income_is_the_last_row_of_the_domain(): void
    {
        $con = $this->collectionDatabase();
        $catalog = new RecaudoCatalog($con);

        $this->assertSame(['code' => '99', 'name' => 'Aportes ñandú'], $catalog->income());

        $con->query("INSERT INTO dominios (nombre_dominio, valor_inicial, descripcion_valor) VALUES ('INGRESOS_IDENTIFICAR', '98', 'Otro')");
        $this->assertSame(['code' => '98', 'name' => 'Otro'], $catalog->income());

        $con->query("DELETE FROM dominios WHERE nombre_dominio = 'INGRESOS_IDENTIFICAR'");
        $this->assertNull($catalog->income());
    }

    public function test_the_income_name_is_the_active_ones(): void
    {
        $con = $this->collectionDatabase();
        $con->query("INSERT INTO tesoingresos (codigo, nombre, tipo, estado) VALUES ('98', 'INACTIVO', 'N', 'N')");
        $catalog = new RecaudoCatalog($con);

        $this->assertSame('INGRESOS POR CLASIFICAR', $catalog->incomeName('99'));
        $this->assertSame('', $catalog->incomeName('98'));
        $this->assertSame('', $catalog->incomeName('77'));
    }

    public function test_only_the_active_cost_centers_are_listed(): void
    {
        $catalog = new RecaudoCatalog($this->collectionDatabase());

        $this->assertSame([['code' => '01', 'name' => 'ADMINISTRACION'], ['code' => '02', 'name' => 'SALUD']], $catalog->costCenters());
    }

    public function test_the_bank_accounts_are_the_active_ones_of_every_type_found_by_any_of_their_names(): void
    {
        $con = $this->collectionDatabase();
        $con->query("INSERT INTO cuentasnicsp VALUES ('111010', 'AHORROS', 'Auxiliar'), ('111015', 'CERRADA', 'Auxiliar')");
        $con->query("INSERT INTO tesobancosctas VALUES ('111010', '800', '777-1', 'Ahorros', 'S', ''), ('111015', '800', '888-2', 'Ahorros', 'N', '')");
        $catalog = new RecaudoCatalog($con);

        $all = $catalog->bankAccounts();
        $this->assertSame(['111005', '111010'], array_column($all, 'account'));
        $this->assertSame(
            ['holder' => '800', 'holder_name' => 'BANCO AGRARIO', 'account_name' => 'CUENTA CORRIENTE AGRARIO', 'account' => '111005', 'number' => '123-45', 'type' => 'Corriente'],
            $all[0],
        );
        $this->assertSame(['111010'], array_column($catalog->bankAccounts('777'), 'account'));
        $this->assertSame(['111005'], array_column($catalog->bankAccounts('corriente'), 'account'));
    }

    public function test_a_bank_account_is_found_by_its_accounting_account_while_it_is_active(): void
    {
        $con = $this->collectionDatabase();
        $catalog = new RecaudoCatalog($con);

        $this->assertSame(['holder' => '800', 'account' => '111005', 'number' => '123-45'], $catalog->bankAccount('111005'));
        $this->assertNull($catalog->bankAccount('999999'));
        $this->assertNull($catalog->bankAccount(''));

        $con->query("UPDATE tesobancosctas SET estado = 'N'");
        $this->assertNull($catalog->bankAccount('111005'));
    }

    public function test_a_collection_may_keep_the_income_it_was_saved_with(): void
    {
        $con = $this->collectionDatabase();
        $this->savedCollection($con, 5, values: ['10', '20']);
        $con->query("INSERT INTO tesoingresos (codigo, nombre, tipo, estado) VALUES ('98', 'EL NUEVO', 'N', 'S')");
        $catalog = new RecaudoCatalog($con);
        $this->assertSame([['code' => '99', 'name' => 'Aportes ñandú']], $catalog->incomes(5));

        $con->query("UPDATE dominios SET valor_inicial = '98', descripcion_valor = 'Nuevo' WHERE nombre_dominio = 'INGRESOS_IDENTIFICAR'");
        $this->assertSame([['code' => '98', 'name' => 'Nuevo']], $catalog->incomes());
        $this->assertSame([['code' => '98', 'name' => 'Nuevo'], ['code' => '99', 'name' => 'INGRESOS POR CLASIFICAR']], $catalog->incomes(5));

        $con->query("DELETE FROM dominios WHERE nombre_dominio = 'INGRESOS_IDENTIFICAR'");
        $this->assertSame([], $catalog->incomes());
    }
}

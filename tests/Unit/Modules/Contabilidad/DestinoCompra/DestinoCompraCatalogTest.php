<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\DestinoCompra;

use Modules\Contabilidad\DestinoCompra\DestinoCompraCatalog;
use mysqli;
use PHPUnit\Framework\TestCase;

final class DestinoCompraCatalogTest extends TestCase
{
    use PurchaseDestinationTables;

    public function test_it_lists_the_active_destinations_and_withholdings(): void
    {
        $this->seededPurchaseDestinations();
        $catalog = new DestinoCompraCatalog($this->throwawayConnection());

        $this->assertSame([['code' => '01', 'name' => 'GASTOS DE ADMINISTRACIÓN'], ['code' => '02', 'name' => 'GASTOS DE VENTAS']], $catalog->destinations());
        $withholdings = $catalog->withholdings();
        $this->assertSame(['2', '10'], array_column($withholdings, 'id'));
        $this->assertSame(['id' => '10', 'codigo' => '10', 'nombre' => 'RETEIVA', 'nombre_completo' => '10 - RETEIVA', 'tipo' => 'S', 'estado' => 'S', 'retencion' => '15', 'terceros' => '1', 'iva' => '1', 'destino' => 'N', 'nomina' => '0', 'participacion' => ''], $withholdings[1]);
        $this->assertSame(['id' => '11', 'code' => '11', 'name' => 'INACTIVA'], $catalog->withholding(11));
        $this->assertNull($catalog->withholding(99));
        $this->assertSame(10, $catalog->withholdingIdByCode('10'));
        $this->assertSame(0, $catalog->withholdingIdByCode('99'));
    }

    public function test_the_debit_accounts_come_from_the_concept_of_the_budget_account_and_the_cost_center_of_the_section(): void
    {
        $this->debitAccounts();
        $catalog = new DestinoCompraCatalog($this->throwawayConnection());

        $accounts = $catalog->debitAccounts('2.3.2.02.02.008-01', '45', '00', '1');

        $this->assertSame([
            ['account' => '510101001', 'credit_account' => '240101001', 'cost_center' => '01', 'name' => 'SUELDOS'],
            ['account' => '550705001', 'credit_account' => '240102001', 'cost_center' => '01', 'name' => 'GASTO SOCIAL'],
        ], $accounts);
        $this->assertSame(['510101001'], array_column($catalog->debitAccounts('2.3.2.02.02.008', '17', '00', '01'), 'account'));
        $this->assertSame(['510101001', '550705001', '550706001'], array_column($catalog->debitAccounts('2.3.2.02.02.008', '17', '01', '01'), 'account'));
    }

    public function test_there_are_no_debit_accounts_without_concept_or_cost_center(): void
    {
        $this->debitAccounts();
        $catalog = new DestinoCompraCatalog($this->throwawayConnection());

        $this->assertSame([], $catalog->debitAccounts('2.1.1.01', '45', '00', '1'));
        $this->assertSame([], $catalog->debitAccounts('2.3.2.02.02.008', '45', '00', '7'));
    }

    private function debitAccounts(): mysqli
    {
        $con = $this->purchaseDestinationTables();
        $con->query("INSERT INTO ccpetcuentas_concepto_contable VALUES ('2.3.2.02.02.008', '12', 'G', 'S'), ('2.1.1.01', '13', 'G', 'N')");
        $con->query("INSERT INTO centrocostos_seccionpresupuestal VALUES ('1', '01')");
        $con->query("INSERT INTO ccpet_cuentasectores VALUES ('45', '5507')");
        $con->query("INSERT INTO conceptoscontables_det (codigo, tipo, cuenta, cc, debito, destino_compra, asociado_a) VALUES
            ('12', 'G', '510101001', '01', 'S', '00', '240101001'),
            ('12', 'G', '510101001', '01', 'S', '01', '240101001'),
            ('12', 'G', '550705001', '01', 'S', '00', '240102001'),
            ('12', 'G', '550705001', '01', 'S', '01', '240102001'),
            ('12', 'G', '550706001', '01', 'S', '01', '240102001'),
            ('12', 'G', '240101001', '01', 'N', '00', ''),
            ('12', 'G', '510102001', '02', 'S', '00', '240101001')");
        $con->query("INSERT INTO cuentas VALUES ('510101001', '', 'Auxiliar')");
        $con->query("INSERT INTO cuentasnicsp VALUES ('510101001', 'SUELDOS', 'Auxiliar'), ('550705001', 'GASTO SOCIAL', 'Auxiliar')");

        return $con;
    }
}

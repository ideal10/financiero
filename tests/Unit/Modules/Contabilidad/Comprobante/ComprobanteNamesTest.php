<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Comprobante;

use Modules\Contabilidad\Comprobante\ComprobanteNames;
use PHPUnit\Framework\TestCase;

/**
 * The names shown next to the codes of the voucher screen.
 */
final class ComprobanteNamesTest extends TestCase
{
    use VoucherDatabase;

    public function test_only_auxiliary_accounts_have_a_line_name_whatever_their_status(): void
    {
        $con = $this->voucherDatabase();
        $con->query("INSERT INTO cuentasnicsp VALUES ('1105', 'CAJA', 'DEBITO', 'N', 'N', 'Mayor', 'S'), ('110505001', 'CAJA PRINCIPAL ', 'DEBITO', 'N', 'N', 'AUXILIAR', 'N')");
        $names = new ComprobanteNames($this->throwawayConnection());

        $this->assertSame('CAJA PRINCIPAL ', $names->auxiliaryAccount('110505001'));
        $this->assertNull($names->auxiliaryAccount('1105'));
        $this->assertNull($names->auxiliaryAccount('9999'));
    }

    public function test_a_typed_account_gives_its_name_and_type(): void
    {
        $con = $this->voucherDatabase();
        $con->query("INSERT INTO cuentasnicsp VALUES ('1105', 'CAJA', 'DEBITO', 'N', 'N', 'Mayor', 'S')");
        $names = new ComprobanteNames($this->throwawayConnection());

        $this->assertSame(['name' => 'CAJA', 'type' => 'Mayor'], $names->account('1105'));
        $this->assertNull($names->account('9999'));
    }

    public function test_a_third_party_is_named_by_its_company_name_else_its_name_parts_with_spaces_collapsed(): void
    {
        $con = $this->voucherDatabase();
        $con->query("INSERT INTO terceros (nombre1, nombre2, apellido1, apellido2, razonsocial, cedulanit) VALUES
            ('ANA', '', 'PEREZ', '', '', '1001'), ('X', '', '', '', 'MUNICIPIO  DE CUBARRAL ', '892000812')");
        $names = new ComprobanteNames($this->throwawayConnection());

        $this->assertSame('ANA PEREZ', $names->thirdParty('1001'));
        $this->assertSame('MUNICIPIO DE CUBARRAL', $names->thirdParty('892000812'));
        $this->assertNull($names->thirdParty('5'));
    }

    public function test_a_cost_center_is_named_whatever_its_status(): void
    {
        $con = $this->voucherDatabase();
        $con->query("INSERT INTO centrocosto VALUES ('02', 'VENTAS', 'N')");
        $names = new ComprobanteNames($this->throwawayConnection());

        $this->assertSame('VENTAS', $names->costCenter('02'));
        $this->assertNull($names->costCenter('03'));
    }
}

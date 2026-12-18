<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Comprobante;

use Modules\Contabilidad\Comprobante\ComprobantePickerSearch;
use PHPUnit\Framework\TestCase;

/**
 * The account and third party pickers of the voucher screens.
 */
final class ComprobantePickerSearchTest extends TestCase
{
    use VoucherDatabase;

    public function test_accounts_match_a_part_of_their_code_or_name_and_are_paged_in_code_order(): void
    {
        $con = $this->voucherDatabase();
        $con->query("INSERT INTO cuentasnicsp VALUES
            ('152405001', 'MUEBLES', 'DEBITO', 'N', 'N', 'Auxiliar', 'S'),
            ('152405', 'MUEBLES', 'DEBITO', 'N', 'N', 'Mayor', 'S'),
            ('240501001', 'CUENTAS POR PAGAR', 'CREDITO', 'N', 'N', 'Auxiliar', 'S'),
            ('240502001', 'OTRA 2405', 'CREDITO', 'N', 'N', 'Auxiliar', 'N'),
            ('110505001', 'Caja muebles', 'DEBITO', 'N', 'N', 'Auxiliar', 'S')");
        $search = new ComprobantePickerSearch($this->throwawayConnection());

        $page = $search->accounts('2405', 2, 1);
        $this->assertSame(['152405', '152405001'], array_column($page['rows'], 'code'));
        $this->assertSame(['code' => '152405', 'name' => 'MUEBLES', 'nature' => 'DEBITO', 'type' => 'Mayor'], $page['rows'][0]);
        $this->assertSame(2, $page['pagination']->totalPages());
        $this->assertSame(['240501001'], array_column($search->accounts('2405', 2, 2)['rows'], 'code'));
        $this->assertSame(['110505001', '152405', '152405001'], array_column($search->accounts('muebles', 25, 1)['rows'], 'code'));
        $this->assertCount(4, $search->accounts('', 25, 1)['rows']);

        $all = $search->accounts('', null, 3);
        $this->assertCount(4, $all['rows']);
        $this->assertSame(1, $all['pagination']->totalPages());
    }

    public function test_third_parties_match_the_start_of_their_document_or_a_part_of_their_name(): void
    {
        $con = $this->voucherDatabase();
        $con->query("INSERT INTO terceros (nombre1, nombre2, apellido1, apellido2, razonsocial, cedulanit) VALUES
            ('ANA', '', 'PEREZ', '', '', '1001'), ('', '', '', '', 'EMPRESA 892', '9001'), ('', '', '', '', 'MUNICIPIO', '892000812')");
        $search = new ComprobantePickerSearch($this->throwawayConnection());

        $this->assertSame([['document' => '9001', 'name' => 'EMPRESA 892'], ['document' => '892000812', 'name' => 'MUNICIPIO']], $search->thirdParties('892', 25, 1)['rows']);
        $this->assertSame([['document' => '1001', 'name' => 'ANA  PEREZ ']], $search->thirdParties('perez', 25, 1)['rows']);
        $this->assertSame([], $search->thirdParties('001', 25, 1)['rows']);

        $page = $search->thirdParties('', 2, 2);
        $this->assertSame(['892000812'], array_column($page['rows'], 'document'));
        $this->assertSame(2, $page['pagination']->totalPages());
        $this->assertCount(3, $search->thirdParties('', null, 1)['rows']);
    }
}

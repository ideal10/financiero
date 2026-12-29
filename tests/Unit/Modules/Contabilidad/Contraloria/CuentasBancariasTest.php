<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Contraloria;

use Modules\Contabilidad\Contraloria\CuentasBancarias\CsvF03;
use Modules\Contabilidad\Contraloria\CuentasBancarias\CuentaBancariaF03;
use Modules\Contabilidad\Contraloria\CuentasBancarias\CuentasBancariasReport;
use Modules\Contabilidad\Contraloria\CuentasBancarias\FiltrosF03;
use PHPUnit\Framework\TestCase;

final class CuentasBancariasTest extends TestCase
{
    use ContraloriaTables;

    public function test_balances_of_each_active_account(): void
    {
        $con = $this->contraloriaDatabase();
        $con->query("INSERT INTO tesobancosctas VALUES ('111005001', '800', '00123', 'S'), ('111006001', '801', '9', 'N')");
        $con->query("INSERT INTO terceros VALUES ('800', 1, '', '', '', '', 'BANCO, S.A.')");
        $con->query("INSERT INTO cuentasnicsp (cuenta, nombre) VALUES ('111005001', 'PROPIOS; LIBRE, DESTINO')");
        $con->query("INSERT INTO conciliacion_cab VALUES ('111005001', 55.555, '2026-06-01', '2026-06-30'), ('111005001', 1, '2026-05-01', '2026-05-31')");
        $this->voucher($con, 1, 102, '2017-12-31', [['111005001', 1000, 0]]);
        $this->voucher($con, 2, 6, '2026-02-01', [['111005001', 50, 0], ['111005001', 0, 20]]);
        $this->voucher($con, 3, 2006, '2026-02-01', [['111005001', 7, 0]]);
        $this->voucher($con, 4, 6, '2026-07-01', [['111005001', 9000, 0]]);

        $rows = (new CuentasBancariasReport($con))->rows(new FiltrosF03('2026-01-01', '2026-06-30'));

        $this->assertSame([['BANCO, S.A.', '111005001', '00123', 'PROPIOS LIBRE DESTINO', 50.0, 1037.0, 55.56, 1037.0]], array_map(static fn (CuentaBancariaF03 $row): array => $row->cells(), $rows));
    }

    public function test_the_file_is_joined_as_the_legacy_script_did(): void
    {
        $rows = [
            new CuentaBancariaF03('BANCO, S.A.', '111005', '00123', 'CUENTA #1', 0.0, -0.0, 1234.5, -1234.5),
            new CuentaBancariaF03('', '111006', '', '', 5.0, 1.0e15, 0.1, 100.0),
        ];

        $this->assertSame(
            "BANCO, S.A.,111005,00123,CUENTA #1,0,0,1234.5,0\n,111006,,,5,1000000000000000,0.1,1000000000000000",
            CsvF03::build($rows),
        );
        $this->assertSame('formato_202606_f03_agr.csv', CsvF03::fileName(new FiltrosF03('2026-01-01', '2026-06-30')));
    }
}

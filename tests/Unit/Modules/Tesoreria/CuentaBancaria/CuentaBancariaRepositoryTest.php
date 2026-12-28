<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\CuentaBancaria;

use App\Pdf\Issuer;
use Modules\Tesoreria\CuentaBancaria\CuentaBancariaRepository;
use Modules\Tesoreria\CuentaBancaria\CuentaBancariaSpreadsheet;
use Modules\Tesoreria\Parametrizacion\FiltroListado;
use PHPUnit\Framework\TestCase;

final class CuentaBancariaRepositoryTest extends TestCase
{
    use CuentasTables;

    public function test_la_lista_trae_todas_con_su_saldo_y_lo_que_esta_mal(): void
    {
        $this->accountsDatabase();

        $rows = $this->accountRepository()->search();

        $this->assertSame(['111005001', '111005003', '111006001', '111006002'], array_column($rows, 'code'));
        $this->assertSame([1000.0, 0.0, 0.0, 0.0], array_column($rows, 'balance'));
        $this->assertSame([0, 0, 1, 0], array_column($rows, 'sources'));
        $this->assertSame('BANCO AGRARIO', $rows[0]['bank_name']);
        $this->assertSame([], $rows[0]['anomalies']);
        $this->assertSame(['Cuenta contable que no existe'], array_column($rows[1]['anomalies'], 'type'));
    }

    public function test_busca_por_numero_o_banco_y_filtra_por_banco_y_tipo(): void
    {
        $this->accountsDatabase();
        $found = fn (array $input): array => array_column($this->accountRepository()->search(FiltroListado::fromInput($input, CuentaBancariaRepository::FILTERS)), 'code');

        $this->assertSame(['111005001'], $found(['texto' => '0045']));
        $this->assertSame(['111006001', '111006002'], $found(['texto' => 'bogotá']));
        $this->assertSame(['111005001', '111005003'], $found(['bank' => '800']));
        $this->assertSame([], $found(['bank' => '800', 'type' => 'Ahorros']));
        $this->assertSame(['111006002'], $found(['type' => 'Ahorros', 'situacion' => 'inactiva']));
    }

    public function test_solo_ofrece_auxiliares_activas_de_bancos_que_no_tiene_otra(): void
    {
        $this->accountsDatabase();

        $this->assertSame([['code' => '111006009', 'name' => 'NUEVA'], ['code' => '113210', 'name' => 'RESTRINGIDO']], $this->accountRepository()->freeAccounts());
        $this->assertSame(['113210'], array_column($this->accountRepository()->freeAccounts('restrin'), 'code'));
        $this->assertSame([], $this->accountRepository()->freeAccounts('%'));
        $this->assertFalse($this->accountRepository()->isFree('5120'));
    }

    public function test_lo_que_depende_de_una_cuenta(): void
    {
        $this->accountsDatabase();
        $repository = $this->accountRepository();
        $used = $repository->find('111005001');

        $this->assertTrue($repository->hasMovements('111005001'));
        $this->assertTrue($repository->numberIsUsed('0045'));
        $this->assertFalse($repository->numberIsUsed('45'));
        $this->assertSame(1, $repository->checkbooks($used));
        $this->assertSame([['code' => '1.2.1', 'name' => 'SGP']], $repository->sources('111006001'));
        $this->assertSame([['year' => '2018', 'debit' => 1000.0, 'credit' => 0.0, 'vouchers' => 1]], $repository->movements('111005001'));
        $this->assertSame(['previous' => '111005001', 'next' => '111006001'], $repository->neighbors('111005003'));
        $this->assertSame(['previous' => null, 'next' => '111005003'], $repository->neighbors('111005001'));
        $this->assertNull($repository->find(''));
    }

    public function test_el_excel_saca_lo_filtrado_y_dice_el_banco(): void
    {
        $this->accountsDatabase();
        $filter = new FiltroListado(propios: ['bank' => '800']);

        $sheet = (new CuentaBancariaSpreadsheet(new Issuer('Municipio', '1'), $filter, $this->accountRepository()->search($filter), '27/12/2026 10:30'))->build()->getActiveSheet();
        $cells = $sheet->toArray(null, false, false);

        $this->assertStringContainsString('Banco: BANCO AGRARIO', (string) json_encode($cells, JSON_UNESCAPED_UNICODE));
        $this->assertContains(['111005001', 'AGRARIO 45', '800', 'BANCO AGRARIO', '0045', 'Corriente', 'Activa', 1000.0, null], array_map(static fn (array $row): array => array_slice($row, 0, 9), $cells));
        $this->assertNotContains('111006001', array_column($cells, 0));
    }
}

<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Rp;

use Modules\Presupuesto\Cdp\CdpBasicoCatalog;
use Modules\Presupuesto\Cdp\SaldoCdpQuery;
use Modules\Presupuesto\Rp\RpBasicoQuery;
use Modules\Presupuesto\Rp\SaldoRpQuery;
use PHPUnit\Framework\TestCase;

final class RpBasicoQueryTest extends TestCase
{
    use RpBasicoDatabase;

    public function test_the_rp_comes_from_a_contract_registration_only_with_version_2(): void
    {
        $this->rpDatabase();
        $this->seed('configbasica', ['nit' => '800', 'version' => 2]);
        $this->assertSame(RpBasicoQuery::FROM_CONTRACT, $this->query()->origin());

        $this->db->table('configbasica')->update(['version' => 1]);
        $this->assertSame(RpBasicoQuery::FROM_CDP, $this->query()->origin());
    }

    public function test_the_next_number_follows_the_years_highest_201(): void
    {
        $this->rpDatabase();
        $this->seedRp(7, 1, '201', '2026-01-10', 10);
        $this->seedRp(40, 1, '401', '2026-01-10', 10);

        $this->assertSame(8, $this->query()->nextNumber('2026'));
        $this->assertSame(1, $this->query()->nextNumber('2027'));
    }

    public function test_it_offers_the_years_cdps_not_in_state_c_with_a_balance_on_the_rp_date_in_table_order(): void
    {
        $this->rpDatabase();
        $this->seedCdp(12, '2026-03-01', 500, 'Papelería');
        $this->seedCdp(10, '2026-03-01', 300, 'Combustible');
        $this->seedCdp(11, '2026-03-20', 300, 'Posterior a la fecha');
        $this->seedCdp(13, '2026-03-01', 300, 'Completo', 'C');
        $this->seedCdp(14, '2026-03-01', 300, 'Registrado');
        $this->seedRp(1, 14, '201', '2026-03-05', 300);

        $cdps = $this->query()->cdps('2026', '2026-03-15');

        $this->assertSame([[12, 500.0], [10, 300.0]], array_map(static fn (array $cdp): array => [$cdp['number'], $cdp['balance']], $cdps));
        $this->assertSame([10], array_column($this->query()->cdps('2026', '2026-03-15', 'combus'), 'number'));
    }

    public function test_a_cdp_comes_with_its_lines_newest_account_first_their_balances_and_its_payroll_flag(): void
    {
        $this->rpDatabase();
        $this->seedCdp(10, '2026-03-01', 500, 'Papelería');
        $this->seedCdpLine(['consvigencia' => 10, 'cuenta' => '2.1.2.02.02.008', 'valor' => 200]);
        $this->seedRp(1, 10, '201', '2026-03-05', 500);
        $this->seed('ccpetprogramarclasificadoresgastos', ['cuenta' => '2.1.2.02.02.008', 'clasificadores' => '3']);
        $this->seed('hum_nom_cdp_rp', ['nomina' => 3, 'cdp' => 10, 'rp' => 0, 'codaprobado' => 0, 'vigencia' => 2026, 'estado' => 'S']);

        $cdp = $this->query()->cdp('2026', 10, '2026-03-15');

        $this->assertSame(['2.1.2.02.02.008', ''], array_column($cdp['lines'], 'account'));
        $this->assertSame([200.0, 0.0], array_column($cdp['lines'], 'balance'));
        $this->assertSame(['3', ''], array_column($cdp['lines'], 'cpcClassifier'));
        $this->assertTrue($cdp['payroll']);
        $this->assertNull($this->query()->cdp('2026', 10, '2026-02-28'));
    }

    public function test_it_offers_the_contract_registrations_not_annulled_whose_cdp_is_not_complete_and_has_a_balance_once(): void
    {
        $this->rpDatabase();
        $this->seedCdp(10, '2026-03-01', 500, 'Papelería');
        $this->seedCdpHeader(['consvigencia' => 10, 'tipo_mov' => '402', 'fecha' => '2026-03-02']);
        $this->seedCdp(11, '2026-03-01', 500, 'Completo', 'C');
        $this->seedThirdParty('900123', 'PAPELERIA SAS');
        foreach ([[44, 10, 'A'], [45, 10, 'N'], [46, 11, 'S'], [47, 12, 'S']] as [$code, $cdp, $state]) {
            $this->seed('ccp_registro_contrato', [
                'codigo' => $code, 'contrato' => 'OC-'.$code, 'fecha' => '2026-03-02', 'vigencia' => '2026', 'cdp' => $cdp, 'tercero' => '900123',
                'valor' => 500, 'objeto' => 'Compra', 'estado' => $state, 'cuenta_banco' => '123456', 'cesion_contrato' => '',
            ]);
        }

        $registrations = $this->query()->contractRegistrations('2026', '2026-03-15');

        $this->assertSame([44], array_column($registrations, 'code'));
        $this->assertSame(['OC-44', 10, 'PAPELERIA SAS', '123456'], [$registrations[0]['contract'], $registrations[0]['cdp'],
            $registrations[0]['thirdPartyName'], $registrations[0]['bankAccount']]);
    }

    public function test_it_offers_the_years_rps_with_a_balance_whatever_their_state(): void
    {
        $this->rpDatabase();
        $this->seedRp(1, 10, '201', '2026-03-05', 500);
        $this->seedRp(2, 10, '201', '2026-03-05', 500);
        $this->seedRp(2, 10, '401', '2026-03-06', 500);
        $this->seedRp(3, 10, '201', '2026-03-05', 400);
        $this->seedRp(3, 10, '402', '2026-03-06', 100);
        $this->db->table('ccpetrp')->where('consvigencia', 3)->update(['estado' => 'R']);

        $this->assertSame([[1, 500.0], [3, 300.0]], array_map(static fn (array $rp): array => [$rp['number'], $rp['balance']], $this->query()->reversibleRps('2026')));
    }

    public function test_an_rp_to_reverse_comes_with_its_third_party_and_line_balances(): void
    {
        $this->rpDatabase();
        $this->seedThirdParty('900123', 'PAPELERIA SAS');
        $this->seedRp(1, 10, '201', '2026-03-05', 500);
        $this->db->table('ccpetrp')->update(['tercero' => '900123', 'detalle' => 'Compra']);
        $this->seedRp(1, 10, '402', '2026-03-06', 120);

        $rp = $this->query()->rp('2026', 1);

        $this->assertSame([1, '2026-03-05', 'PAPELERIA SAS', 'Compra', 10], [$rp['number'], $rp['date'], $rp['thirdPartyName'], $rp['purpose'], $rp['cdp']]);
        $this->assertSame([380.0], array_column($rp['lines'], 'balance'));
        $this->assertNull($this->query()->rp('2026', 2));
    }

    public function test_a_third_party_name_joins_its_parts_and_its_bank_accounts_carry_the_bank_name(): void
    {
        $this->rpDatabase();
        $this->seed('terceros', ['id_tercero' => 3, 'nombre1' => 'ANA', 'nombre2' => '', 'apellido1' => 'ROJAS', 'apellido2' => '', 'razonsocial' => '', 'cedulanit' => '52']);
        $this->seedThirdParty('900123', 'PAPELERIA SAS', '123456');

        $this->assertSame('ANA ROJAS', $this->query()->thirdPartyName('52'));
        $this->assertNull($this->query()->thirdPartyName('1'));
        $this->assertSame([['type' => 'Ahorros', 'bankCode' => '07', 'bankName' => 'BANCOLOMBIA', 'number' => '123456']], $this->query()->bankAccounts('900123'));
        $this->assertSame([], $this->query()->bankAccounts('52'));
    }

    private function seedCdp(int $number, string $date, float $value, string $purpose, string $state = 'S'): void
    {
        $this->seedCdpHeader(['consvigencia' => $number, 'fecha' => $date, 'valor' => $value, 'objeto' => $purpose, 'estado' => $state]);
        $this->seedCdpLine(['consvigencia' => $number, 'valor' => $value]);
    }

    private function query(): RpBasicoQuery
    {
        return new RpBasicoQuery($this->db, new SaldoCdpQuery($this->db), new SaldoRpQuery($this->db), new CdpBasicoCatalog($this->db));
    }
}

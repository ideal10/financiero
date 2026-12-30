<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Cdp;

use App\Audit\AuditContext;
use Modules\Presupuesto\Cdp\AuditoriaCdp;
use Modules\Presupuesto\Cdp\CdpBasicoCatalog;
use Modules\Presupuesto\Cdp\CdpNomina;
use Modules\Presupuesto\Cdp\CdpNominaRecorder;
use Modules\Presupuesto\Cdp\InvalidCdpNomina;
use Modules\Presupuesto\Cdp\LineasNominaQuery;
use Modules\Presupuesto\Cdp\SaldoRubroQuery;
use Modules\Presupuesto\Cdp\SolicitudNominaPendienteQuery;
use Modules\Presupuesto\Cdp\ParteNominaCdp;
use PHPUnit\Framework\TestCase;

final class CdpNominaRecorderTest extends TestCase
{
    use CdpBasicoDatabase;
    use NominaCdpSeeds;

    private const string LINE = '5-01-01-0';

    public function test_it_saves_the_cdp_with_the_next_number_and_links_the_payroll(): void
    {
        $this->pendingPayroll();
        $this->seedCdpHeader(['consvigencia' => 41, 'fecha' => '2026-12-08']);
        $this->seedCdpHeader(['consvigencia' => 77, 'vigencia' => 2025, 'fecha' => '2025-12-20']);

        $this->assertSame(42, $this->save());

        $header = (array) $this->db->table('ccpetcdp')->where('consvigencia', 42)->first();
        $this->assertSame(
            [2026, '2026-12-10', 1000.0, 'S', 'Talento humano', 'Nómina', 1000.0, '201', 'cvega'],
            [$header['vigencia'], $header['fecha'], $header['valor'], $header['estado'], $header['solicita'], $header['objeto'], $header['saldo'], $header['tipo_mov'], $header['user']],
        );
        $line = (array) $this->db->table('ccpetcdp_detalle')->where('consvigencia', 42)->sole();
        unset($line['id_cdpdetalle']);
        $this->assertSame([
            'vigencia' => '2026', 'consvigencia' => 42, 'cuenta' => self::SALARY_ACCOUNT, 'productoservicio' => '', 'fuente' => self::SOURCE, 'valor' => 1000.0,
            'estado' => 'S', 'saldo' => 1000.0, 'saldo_liberado' => 0.0, 'tipo_mov' => '201', 'indicador_producto' => '', 'medio_pago' => 'CSF', 'proyecto' => '',
            'codigo_vigenciag' => '1', 'codigo_politicap' => '', 'bpim' => '', 'seccion_presupuestal' => '16', 'tipo_gasto' => 'Funcionamiento', 'divipola' => '50223',
            'chip' => '1', 'area' => '', 'detalle_sectorial' => '', 'meta' => '',
        ], $line);
        $this->assertSame(42, $this->db->table('hum_nom_cdp_rp')->where('nomina', 668)->value('cdp'));
    }

    public function test_it_keeps_the_detail_by_employee_that_the_payroll_rp_and_payment_read(): void
    {
        $this->pendingPayroll();

        $this->save();

        $row = (array) $this->db->table('ccpetcdp_proyecto_aux')->sole();
        $this->assertSame(
            ['2026', 1, '10', 5, 'ANA RUIZ PAZ', '01', 1000.0, '16', '01', self::SALARY_ACCOUNT, '', '', self::SOURCE, 'F'],
            [$row['vigencia'], $row['consvigencia'], $row['documento'], $row['codFuncionario'], $row['nomFuncionario'], $row['tipoPago'], $row['valor'], $row['seccionPresu'], $row['centroCosto'], $row['cuentaPresu'], $row['proyecto'], $row['programatico'], $row['fuente'], $row['tipoGasto']],
        );
    }

    public function test_the_accrued_total_other_payroll_reports_read_is_filled_when_saving(): void
    {
        $this->pendingPayroll();
        $this->seedPayment(['id_nom' => 1]);
        $this->seedPayment(['tipopago' => '06', 'detalle' => LineasNominaQuery::VACATION_SALARY, 'devendias' => 300]);

        $this->save();

        $this->assertSame([1000.0, 0.0, 0.0], $this->db->table('humnomina_det')->orderBy('id')->pluck('totaldev')->all());
    }

    public function test_it_audits_with_the_detail_of_the_cdp(): void
    {
        $this->pendingPayroll();

        $this->save();

        $this->assertSame('Crear', $this->db->table('ccpet_auditoria')->value('accion'));
        $audit = $this->db->table('auditoria')->sole();
        $this->assertSame('crear', $audit->accion);
        $this->assertStringContainsString(self::SALARY_ACCOUNT, $audit->detalle);
        $this->assertStringContainsString('Talento humano', $audit->detalle);
    }

    public function test_a_rubro_with_several_cost_centers_and_employees_is_one_line_of_the_cdp(): void
    {
        $this->pendingPayroll(total: 1500);
        $this->seedPayment(['cedulanit' => '20', 'idfuncionario' => '6', 'cc' => '02', 'devendias' => 500]);

        $this->save([self::LINE => self::SOURCE, '6-01-01-0' => self::SOURCE]);

        $this->assertSame([1500.0], $this->db->table('ccpetcdp_detalle')->pluck('valor')->all());
        $this->assertSame(['01', '02'], $this->db->table('ccpetcdp_proyecto_aux')->pluck('centroCosto')->all());
    }

    public function test_the_employees_of_a_rubro_may_have_different_sources(): void
    {
        $this->pendingPayroll(total: 1500);
        $this->seedOperatingBudget(self::SALARY_ACCOUNT, self::OTHER_SOURCE, 500);
        $this->seedPayment(['cedulanit' => '20', 'idfuncionario' => '6', 'devendias' => 500]);

        $this->save([self::LINE => self::SOURCE, '6-01-01-0' => self::OTHER_SOURCE]);

        $this->assertSame([self::SOURCE => 1000.0, self::OTHER_SOURCE => 500.0], $this->db->table('ccpetcdp_detalle')->pluck('valor', 'fuente')->all());
    }

    public function test_an_investment_line_stores_its_project_and_indicator(): void
    {
        $this->payrollDatabase();
        $this->seedPayrollRequest();
        $this->seedPayment(['ptto_salario' => 'I', 'bpin' => self::PROJECT, 'indicador_producto' => self::PROGRAM, 'fuente' => self::SOURCE]);
        $this->seedInvestmentBudget(self::SOURCE, 1000);

        $this->save();

        $line = $this->db->table('ccpetcdp_detalle')->sole();
        $this->assertSame([self::PROJECT, self::PROGRAM, 'Inversion', self::INVESTMENT_ACCOUNT], [$line->bpim, $line->indicador_producto, $line->tipo_gasto, $line->cuenta]);
    }

    public function test_a_request_gets_only_one_cdp(): void
    {
        $this->pendingPayroll();
        $this->save();

        $this->assertInvalid('ya no está pendiente', fn () => $this->save(), cdps: 1);
    }

    public function test_it_only_links_the_payroll_of_the_request(): void
    {
        $this->pendingPayroll();
        $this->seed('hum_nom_cdp_rp', ['nomina' => 300, 'cdp' => 12, 'rp' => 9, 'codaprobado' => 0, 'vigencia' => 2025, 'estado' => 'S', 'solicitud' => 103]);

        $this->save();

        $this->assertSame([668 => 1, 300 => 12], $this->db->table('hum_nom_cdp_rp')->pluck('cdp', 'nomina')->all());
    }

    public function test_the_date_must_be_of_the_request_year_and_not_before_it(): void
    {
        $this->pendingPayroll();

        $this->assertInvalid('debe ser de 2026', fn () => $this->save(date: '2027-01-02'));
        $this->assertInvalid('anterior a la de la solicitud (07/12/2026)', fn () => $this->save(date: '2026-12-06'));
        $this->assertSame(1, $this->save(date: '2026-12-07'));
    }

    public function test_with_restricted_dates_it_may_not_predate_the_latest_cdp(): void
    {
        $this->pendingPayroll();
        $this->seedCdpHeader(['consvigencia' => 1, 'fecha' => '2026-12-15']);

        $this->assertInvalid('último CDP creado (15/12/2026)', fn () => $this->save(), cdps: 1);
        $this->db->table('configbasica')->update(['restriccion_fechas' => 'N']);
        $this->assertSame(2, $this->save());
    }

    public function test_a_payroll_that_no_longer_adds_up_to_its_request_is_refused(): void
    {
        $this->pendingPayroll();
        $this->db->table('humnomina_det')->update(['devendias' => 1200]);

        $this->assertInvalid('La nómina suma $1.200,00 y la solicitud es de $1.000,00', fn () => $this->save());
    }

    public function test_a_payroll_with_something_to_fix_is_refused_with_the_employee_and_concept(): void
    {
        $this->pendingPayroll();
        $this->db->table('humnomina_det')->update(['tipopago' => '40']);

        $this->assertInvalid('ANA RUIZ PAZ, VACACIONES: Falta parametrizar', fn () => $this->save());
    }

    public function test_a_request_without_payroll_values_is_refused(): void
    {
        $this->payrollDatabase();
        $this->seedPayrollRequest();

        $this->assertInvalid('no tiene valores', fn () => $this->save());
    }

    public function test_every_line_needs_a_source_of_its_rubro(): void
    {
        $this->pendingPayroll();

        $this->assertInvalid('Falta la fuente de la cuenta '.self::SALARY_ACCOUNT, fn () => $this->save([self::LINE => '']));
        $this->assertInvalid('no es de la cuenta', fn () => $this->save([self::LINE => self::OTHER_SOURCE]));
        $this->assertInvalid('La nómina cambió', fn () => $this->save(['9-01-01-0' => self::SOURCE]));
    }

    public function test_the_lines_that_spend_the_same_balance_are_checked_together(): void
    {
        $this->pendingPayroll(total: 1500, budget: 1400);
        $this->seedPayment(['cedulanit' => '20', 'idfuncionario' => '6', 'cc' => '02', 'devendias' => 500]);
        $sources = [self::LINE => self::SOURCE, '6-01-01-0' => self::SOURCE];

        $this->assertInvalid('tiene un saldo de $1.400,00 y la nómina necesita $1.500,00', fn () => $this->save($sources));
        $this->seedModification('ccpet_adiciones', ['cuenta' => self::SALARY_ACCOUNT, 'fuente' => self::SOURCE, 'valor' => 100]);
        $this->assertSame(1, $this->save($sources));
    }

    public function test_a_payment_may_be_split_among_other_sources_and_accounts(): void
    {
        $this->pendingPayroll(budget: 600);
        $this->seedOperatingBudget(self::SALARY_ACCOUNT, self::OTHER_SOURCE, 300);
        $this->seedOperatingBudget(self::BONUS_ACCOUNT, self::SOURCE, 100);

        $this->assertInvalid('tiene un saldo de $600,00', fn () => $this->save());
        $this->save([], splits: [self::LINE => [
            new ParteNominaCdp(self::SALARY_ACCOUNT, self::SOURCE, 600.0),
            new ParteNominaCdp(self::SALARY_ACCOUNT, self::OTHER_SOURCE, 300.0),
            new ParteNominaCdp(self::BONUS_ACCOUNT, self::SOURCE, 100.0),
        ]]);

        $expected = [[self::SALARY_ACCOUNT, self::SOURCE, 600.0], [self::SALARY_ACCOUNT, self::OTHER_SOURCE, 300.0], [self::BONUS_ACCOUNT, self::SOURCE, 100.0]];
        $this->assertSame(1000.0, $this->db->table('ccpetcdp')->value('valor'));
        $this->assertSame($expected, $this->db->table('ccpetcdp_detalle')->orderBy('id_cdpdetalle')->get()->map(static fn ($row): array => [$row->cuenta, $row->fuente, $row->valor])->all());
        $this->assertSame($expected, $this->db->table('ccpetcdp_proyecto_aux')->orderBy('id')->get()->map(static fn ($row): array => [$row->cuentaPresu, $row->fuente, $row->valor])->all());
        $this->assertSame(['01'], $this->db->table('ccpetcdp_proyecto_aux')->distinct()->pluck('tipoPago')->all());
    }

    public function test_the_parts_must_add_up_and_go_to_rubros_that_are_allowed(): void
    {
        $this->pendingPayroll();
        $this->seedOperatingBudget(self::BONUS_ACCOUNT, self::SOURCE, 5000);
        $this->seedOperatingBudget('2.1.1.99', self::SOURCE, 5000);
        $part = static fn (string $account, float $value, string $source = self::SOURCE): ParteNominaCdp => new ParteNominaCdp($account, $source, $value);
        $split = fn (ParteNominaCdp ...$parts): int => $this->save([], splits: [self::LINE => $parts]);

        $this->assertInvalid('lo repartido suma $900,00 y el valor es de $1.000,00', fn () => $split($part(self::SALARY_ACCOUNT, 500), $part(self::BONUS_ACCOUNT, 400)));
        $this->assertInvalid('repetida', fn () => $split($part(self::SALARY_ACCOUNT, 500), $part(self::SALARY_ACCOUNT, 500)));
        $this->assertInvalid('no se puede cargar a la cuenta 2.1.1.99', fn () => $split($part(self::SALARY_ACCOUNT, 500), $part('2.1.1.99', 500)));
        $this->assertInvalid('no es de la cuenta '.self::BONUS_ACCOUNT, fn () => $split($part(self::SALARY_ACCOUNT, 500), $part(self::BONUS_ACCOUNT, 500, self::OTHER_SOURCE)));
        $this->assertInvalid('La nómina cambió', fn () => $this->save(splits: [self::LINE => [$part(self::SALARY_ACCOUNT, 1000)]]));
    }

    private function pendingPayroll(float $total = 1000, float $budget = 5000): void
    {
        $this->payrollDatabase();
        $this->seedPayrollRequest(['total' => $total]);
        $this->seedPayment();
        $this->seedOperatingBudget(self::SALARY_ACCOUNT, self::SOURCE, $budget);
    }

    /**
     * @param  array<string, string>  $sources
     * @param  array<string, non-empty-list<ParteNominaCdp>>  $splits
     */
    private function save(array $sources = [self::LINE => self::SOURCE], string $date = '2026-12-10', array $splits = []): int
    {
        $recorder = new CdpNominaRecorder(
            $this->db,
            new SolicitudNominaPendienteQuery($this->db),
            new LineasNominaQuery($this->db, new CdpBasicoCatalog($this->db), new SaldoRubroQuery($this->db)),
            new SaldoRubroQuery($this->db),
        );

        return $recorder->create(
            new CdpNomina(7, $date, 'Talento humano', 'Nómina', $sources, $splits),
            'cvega',
            new AuditoriaCdp(new AuditContext(11, 6593, 1, '127.0.0.1', '2026-12-10 10:00:00'), '10', 'CARLOS VEGA', 'Certificado'),
        );
    }

    /**
     * Rechaza con ese mensaje y no deja nada escrito.
     */
    private function assertInvalid(string $message, callable $save, int $cdps = 0): void
    {
        try {
            $save();
            $this->fail('Se esperaba un rechazo: '.$message);
        } catch (InvalidCdpNomina $error) {
            $this->assertStringContainsString($message, $error->getMessage());
        }
        $this->assertSame($cdps, $this->db->table('ccpetcdp')->count());
    }
}

<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Rp;

use Modules\Presupuesto\Rp\CdpNominaPorRegistrar;
use Modules\Presupuesto\Rp\InvalidRpNomina;
use Modules\Presupuesto\Rp\LineaRpNomina;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CdpNominaPorRegistrarQueryTest extends TestCase
{
    use RpNominaDatabase;

    public function test_it_lists_the_active_payroll_cdps_with_a_balance_newest_first(): void
    {
        $this->payrollRpDatabase();
        $this->seedPayrollCdp();
        $this->seedPayrollCdp(['consvigencia' => 21, 'estado' => 'R']);
        $this->seedPayrollCdp(['consvigencia' => 22, 'estado' => 'C']);
        $this->seedPayrollCdp(['consvigencia' => 23, 'estado' => 'N']);
        $this->seedPayrollCdp(['consvigencia' => 24], payrollType: 2);
        $this->seedPayrollCdp(['consvigencia' => 25], payrollState: 'N');
        $this->seedPayrollCdp(['consvigencia' => 26]);
        $this->seedRp(1, 26, '201', '2026-03-12', 1000, self::SALARY);
        $this->seedRp(2, 26, '201', '2026-03-12', 150, self::BONUS);
        $this->seedCdpHeader(['consvigencia' => 27]);

        $this->assertSame([21, 20], array_map(static fn (CdpNominaPorRegistrar $cdp): int => $cdp->number, $this->query()->pending('2026')));
        $this->assertSame([], $this->query()->pending('2025'));
        $this->assertSame(
            ['number' => 20, 'fiscalYear' => '2026', 'date' => '2026-03-10', 'requestedBy' => 'Talento humano', 'purpose' => 'Nómina de marzo', 'payrollId' => 668, 'balance' => 1150.0],
            $this->query()->find('2026', 20)->toArray(),
        );
    }

    /**
     * @param  array<string, string>  $header
     */
    #[DataProvider('unavailableCdps')]
    public function test_it_says_why_a_cdp_cannot_be_registered_here(array $header, int $type, string $state, string $message): void
    {
        $this->payrollRpDatabase();
        $this->seedPayrollCdp($header, $type, $state);

        $this->expectException(InvalidRpNomina::class);
        $this->expectExceptionMessage($message);
        $this->query()->find('2026', 20);
    }

    /**
     * @return iterable<string, array{array<string, string>, int, string, string}>
     */
    public static function unavailableCdps(): iterable
    {
        yield 'anulado' => [['estado' => 'N'], 1, 'S', 'El CDP 20 de 2026 no es de nómina o ya no está activo.'];
        yield 'nómina anulada' => [[], 1, 'N', 'La nómina 668 del CDP 20 está anulada.'];
        yield 'planilla' => [[], 2, 'S', 'El CDP 20 es de una planilla. Regístrelo por el RP básico.'];
    }

    public function test_a_cdp_linked_to_several_payrolls_is_refused(): void
    {
        $this->payrollRpDatabase();
        $this->seedPayrollCdp();
        $this->seed('hum_nom_cdp_rp', ['nomina' => 700, 'cdp' => 20, 'rp' => 0, 'codaprobado' => 0, 'vigencia' => 2026, 'estado' => 'S', 'solicitud' => 9]);

        $this->expectExceptionMessage('El CDP 20 está ligado a varias nóminas (668, 700). Regístrelo por el RP básico.');
        $this->query()->find('2026', 20);
    }

    public function test_an_rp_dated_later_also_uses_the_balance(): void
    {
        $this->payrollRpDatabase();
        $this->seedPayrollCdp();
        $this->seedRp(1, 20, '201', '2026-11-30', 100, self::SALARY);

        $this->assertSame(1050.0, $this->query()->find('2026', 20)->balance);
    }

    public function test_it_groups_the_cdp_by_document_adding_what_repeats_a_rubro(): void
    {
        $this->payrollRpDatabase();
        $this->seedPayrollCdp();
        $this->seedEmployeeLine(['codFuncionario' => 9, 'valor' => 50.25]);

        $employees = $this->query()->employees($this->query()->find('2026', 20));

        $this->assertSame(['10', '20'], array_column($employees, 'document'));
        $this->assertSame([[650.25, 150.0], [400.0]], array_map(
            static fn ($employee): array => array_map(static fn (LineaRpNomina $line): float => $line->value, $employee->lines),
            $employees,
        ));
        $this->assertSame([800.25, 400.0], [$employees[0]->total(), $employees[1]->total()]);
        $this->assertSame([['number' => '111', 'bankName' => 'BANCOLOMBIA']], $employees[0]->bankAccounts);
        $this->assertSame([true, []], [$employees[1]->isThirdParty, $employees[1]->bankAccounts]);
    }

    public function test_it_leaves_out_who_already_has_an_rp_and_brings_back_the_annulled_and_reversed(): void
    {
        $this->payrollRpDatabase();
        $this->seedPayrollCdp();
        $this->seedRp(1, 20, '201', '2026-03-12', 400, self::SALARY);
        $this->db->table('ccpetrp')->update(['tercero' => '20']);
        $documents = fn (): array => array_column($this->query()->employees($this->query()->find('2026', 20)), 'document');

        $this->assertSame(['10'], $documents());

        $this->db->table('ccpetrp')->update(['estado' => 'N']);
        $this->assertSame(['10', '20'], $documents());

        $this->db->table('ccpetrp')->update(['estado' => 'R']);
        $this->seedRp(1, 20, '402', '2026-03-13', 100, self::SALARY);
        $this->assertSame(['10'], $documents());

        $this->db->table('ccpetrp_detalle')->where('tipo_mov', '402')->update(['valor' => 400]);
        $this->assertSame(['10', '20'], $documents());
    }

    public function test_an_employee_line_that_is_not_in_the_cdp_is_reported(): void
    {
        $this->payrollRpDatabase();
        $this->seedPayrollCdp();
        $this->seedEmployeeLine(['fuente' => '9.9', 'valor' => 5]);

        $this->expectExceptionMessage('La cuenta 2.1.1.01.01.001.01, fuente 9.9, de ANA RUIZ no está en el CDP 20.');
        $this->query()->employees($this->query()->find('2026', 20));
    }

    public function test_it_adds_up_each_rubro_with_its_cdp_balance(): void
    {
        $this->payrollRpDatabase();
        $this->seedPayrollCdp();
        $cdp = $this->query()->find('2026', 20);

        $rubros = $this->query()->rubros($cdp, $this->query()->employees($cdp));

        $this->assertSame([[1000.0, 1000.0], [150.0, 150.0]], array_values(array_map(static fn (array $rubro): array => [$rubro['balance'], $rubro['value']], $rubros)));
    }

    public function test_the_first_date_is_the_cdps_or_the_latest_rp_when_dates_are_restricted(): void
    {
        $this->payrollRpDatabase();
        $this->seedPayrollCdp();
        $cdp = $this->query()->find('2026', 20);
        $this->assertSame('2026-03-10', $this->query()->minimumDate($cdp));

        $this->seedRp(1, 99, '201', '2026-03-20', 10);
        $this->assertSame('2026-03-20', $this->query()->minimumDate($cdp));

        $this->db->table('ccpetrp')->update(['estado' => 'R']);
        $this->assertSame('2026-03-10', $this->query()->minimumDate($cdp));

        $this->db->table('ccpetrp')->update(['estado' => 'S']);
        $this->db->table('configbasica')->update(['restriccion_fechas' => 'N']);
        $this->assertSame('2026-03-10', $this->query()->minimumDate($cdp));
    }
}

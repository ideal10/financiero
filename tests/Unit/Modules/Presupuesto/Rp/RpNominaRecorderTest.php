<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Rp;

use Modules\Presupuesto\Rp\InvalidRpNomina;
use Modules\Presupuesto\Rp\RpNomina;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RpNominaRecorderTest extends TestCase
{
    use RpNominaDatabase;

    public function test_it_makes_one_rp_per_employee_with_consecutive_numbers(): void
    {
        $this->scenario();
        $this->seedRp(7, 99, '201', '2026-01-10', 10);
        $this->seedRp(30, 99, '402', '2026-01-10', 10);

        $this->assertSame([8, 9], $this->recorder()->create($this->rp(), 'cvega', $this->audit()));

        $headers = $this->db->table('ccpetrp')->where('idcdp', 20)->orderBy('consvigencia')->get()->map(static fn ($row): array => array_values((array) $row))->all();
        $this->assertSame([
            ['2026', 8, 20, 'S', '2026-03-15', '10', 750.0, 750.0, 'LIQ-668', '2026', '201', 'Pago de marzo', 'cvega', ''],
            ['2026', 9, 20, 'S', '2026-03-15', '20', 400.0, 400.0, 'LIQ-668', '2026', '201', 'Pago de marzo', 'cvega', ''],
        ], $headers);
        $this->assertSame([[8, '111'], [9, '']], $this->db->table('ccpetrp_banco')->orderBy('id')->get()->map(static fn ($row): array => [(int) $row->consvigencia, $row->banco])->all());
    }

    public function test_each_line_copies_the_classifiers_of_its_cdp_line(): void
    {
        $this->scenario();
        $this->db->table('ccpetcdp_detalle')->update(['productoservicio' => '83111', 'medio_pago' => 'SSF', 'codigo_vigenciag' => '2', 'area' => '5', 'detalle_sectorial' => '19']);

        $this->recorder()->create($this->rp(), 'cvega', $this->audit());

        $columns = ['cuenta', 'fuente', 'valor', 'saldo', 'estado', 'tipo_mov', 'seccion_presupuestal', 'tipo_gasto', 'divipola', 'chip', 'productoservicio', 'medio_pago', 'codigo_vigenciag', 'area', 'detalle_sectorial'];
        $lines = $this->db->table('ccpetrp_detalle')->where('consvigencia', 1)->orderBy('id_cdpdetalle')->get($columns)->map(static fn ($row): array => array_values((array) $row))->all();
        $rest = ['S', '201', '16', 'Funcionamiento', '50223', '1', '83111', 'SSF', '2', '5', '19'];
        $this->assertSame([
            ['2.1.1.01.01.001.01', '1.2.1.0.00', 600.0, 600.0, ...$rest],
            ['2.1.1.01.01.001.06', '1.2.1.0.00', 150.0, 150.0, ...$rest],
        ], $lines);
    }

    public function test_it_links_the_payroll_to_each_rp_keeping_its_request(): void
    {
        $this->scenario();
        $this->seedPayrollCdp(['consvigencia' => 21]);

        $this->recorder()->create($this->rp(), 'cvega', $this->audit());

        $this->assertSame([[668, 20, 1, 4, 103], [668, 20, 2, 4, 103], [669, 21, 0, 4, 103]], $this->links());
    }

    public function test_registering_again_a_reversed_employee_keeps_the_links_of_the_others(): void
    {
        $this->scenario();
        $this->recorder()->create($this->rp(), 'cvega', $this->audit());
        $this->db->table('ccpetrp')->where('consvigencia', 2)->update(['estado' => 'R']);
        $this->seedRp(2, 20, '401', '2026-03-16', 400, self::SALARY);

        $this->assertSame([3], $this->recorder()->create($this->rp(['bank_accounts' => '{"20":""}', 'date' => '17/03/2026']), 'cvega', $this->audit()));
        $this->assertSame([[668, 20, 1, 4, 103], [668, 20, 3, 4, 103]], $this->links());
    }

    public function test_it_does_not_approve_the_contract_registration_with_the_number_of_the_payroll(): void
    {
        $this->scenario();
        $this->seed('ccp_registro_contrato', [
            'codigo' => 668, 'contrato' => 'OC-1', 'fecha' => '2026-01-01', 'vigencia' => '2026', 'cdp' => 1, 'tercero' => '', 'id_paa' => 0, 'cod_paa' => 0, 'modalidad' => '',
            'tipo_contrato' => 0, 'valor' => 0, 'plazo' => '', 'plazo_dias' => 0, 'garantias' => 'N', 'anexo' => '', 'objeto' => '', 'estado' => 'S', 'forma_pago' => '', 'cuenta_banco' => '', 'cesion_contrato' => '',
        ]);

        $this->recorder()->create($this->rp(['contract' => '668']), 'cvega', $this->audit());

        $this->assertSame('S', $this->db->table('ccp_registro_contrato')->value('estado'));
    }

    public function test_it_audits_each_rp_with_its_detail(): void
    {
        $this->scenario();

        $this->recorder()->create($this->rp(), 'cvega', $this->audit());

        $this->assertSame(['1', '2'], $this->db->table('ccpet_auditoria')->where('accion', 'Crear')->orderBy('id')->pluck('consecutivo')->map(strval(...))->all());
        $entries = $this->db->table('auditoria')->orderBy('id')->get();
        $this->assertSame([['crear', '1'], ['crear', '2']], $entries->map(static fn ($row): array => [$row->accion, (string) $row->consecutivo])->all());
        $this->assertStringContainsString('Tercero|10', (string) $entries[0]->detalle);
        $this->assertStringContainsString('2.1.1.01.01.001.06', (string) $entries[0]->detalle);
        $this->assertStringContainsString('Tercero|20', (string) $entries[1]->detalle);
    }

    /**
     * @param  array<string, string>  $input
     */
    #[DataProvider('wrongSaves')]
    public function test_it_refuses_and_writes_nothing(array $input, string $message, ?string $change = null): void
    {
        $this->scenario();
        if ($change !== null) {
            $this->db->statement($change);
        }

        $this->assertRefused($this->rp($input), $message);
    }

    /**
     * @return iterable<string, array{0: array<string, string>, 1: string, 2?: string}>
     */
    public static function wrongSaves(): iterable
    {
        yield 'antes del CDP' => [['date' => '09/03/2026'], 'La fecha del RP no puede ser anterior a la del CDP (10/03/2026).'];
        yield 'otra vigencia' => [['date' => '15/03/2027'], 'El CDP 20 de 2027 no es de nómina o ya no está activo.'];
        yield 'cuenta sin escoger' => [['bank_accounts' => '{"10":"","20":""}'], 'Falta escoger la cuenta bancaria de ANA RUIZ (10).'];
        yield 'cuenta de otro' => [['bank_accounts' => '{"10":"111","20":"111"}'], 'La cuenta bancaria 111 no es de LUIS DIAZ (20).'];
        yield 'falta un funcionario' => [['bank_accounts' => '{"10":"111"}'], 'Los funcionarios por registrar cambiaron desde que se abrió el CDP. Escójalo otra vez.'];
        yield 'sobra un funcionario' => [['bank_accounts' => '{"10":"111","20":"","30":""}'], 'Los funcionarios por registrar cambiaron desde que se abrió el CDP. Escójalo otra vez.'];
        yield 'no es tercero' => [[], 'LUIS DIAZ (20) no está creado como tercero.', "DELETE FROM terceros WHERE cedulanit = '20'"];
        yield 'sin saldo en un rubro' => [
            [],
            'La cuenta 2.1.1.01.01.001.01, fuente 1.2.1.0.00, tiene un saldo de $999,50 en el CDP 20 y los funcionarios necesitan $1.000,00.',
            "UPDATE ccpetcdp_detalle SET valor = 999.5 WHERE cuenta = '2.1.1.01.01.001.01'",
        ];
    }

    public function test_the_date_may_not_predate_the_latest_rp(): void
    {
        $this->scenario();
        $this->seedRp(1, 99, '201', '2026-03-20', 10);

        $this->assertRefused($this->rp(), 'La fecha del RP no puede ser anterior a la del último RP creado (20/03/2026).');
    }

    public function test_a_cdp_is_registered_only_once(): void
    {
        $this->scenario();
        $this->recorder()->create($this->rp(), 'cvega', $this->audit());

        $this->assertRefused($this->rp(), 'El CDP 20 no tiene saldo por registrar.');
    }

    private function scenario(): void
    {
        $this->payrollRpDatabase();
        $this->seedPayrollCdp();
    }

    private function assertRefused(RpNomina $rp, string $message): void
    {
        $tables = ['ccpetrp', 'ccpetrp_detalle', 'ccpetrp_banco', 'auditoria', 'ccpet_auditoria'];
        $count = fn (): array => array_map(fn (string $table): int => $this->db->table($table)->count(), $tables);
        [$before, $links] = [$count(), $this->links()];
        try {
            $this->recorder()->create($rp, 'cvega', $this->audit());
            $this->fail('El RP se guardó.');
        } catch (InvalidRpNomina $e) {
            $this->assertSame($message, $e->getMessage());
        }
        $this->assertSame([$before, $links], [$count(), $this->links()]);
    }

    /**
     * @return list<array{int, int, int, int, int}>
     */
    private function links(): array
    {
        return $this->db->table('hum_nom_cdp_rp')->orderBy('nomina')->orderBy('rp')->get()
            ->map(static fn ($row): array => [(int) $row->nomina, (int) $row->cdp, (int) $row->rp, (int) $row->codaprobado, (int) $row->solicitud])->all();
    }
}

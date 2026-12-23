<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Rp;

use App\Audit\AuditContext;
use Modules\Presupuesto\Cdp\AuditoriaCdp;
use Modules\Presupuesto\Cdp\CdpBasicoCatalog;
use Modules\Presupuesto\Cdp\SaldoCdpQuery;
use Modules\Presupuesto\Rp\InvalidRpBasico;
use Modules\Presupuesto\Rp\ReversionRp;
use Modules\Presupuesto\Rp\RpBasico;
use Modules\Presupuesto\Rp\RpBasicoRecorder;
use Modules\Presupuesto\Rp\SaldoRpQuery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Throwable;

final class RpBasicoRecorderTest extends TestCase
{
    use RpBasicoDatabase;

    /** A CDP line with its CPC: id 1. */
    private const array GOODS_LINE = [
        'cuenta' => '2.1.2.02.01.003', 'productoservicio' => '3211101', 'fuente' => '1.2.1.0.00', 'valor' => 1000, 'tipo_gasto' => 'Funcionamiento',
        'indicador_producto' => '', 'bpim' => '', 'area' => '5', 'detalle_sectorial' => '19.01.17', 'meta' => '330105300',
    ];

    /** A CDP line of an account that takes a CPC, with none: id 2. */
    private const array SERVICES_LINE = [
        'cuenta' => '2.1.2.02.02.008', 'productoservicio' => '', 'fuente' => '1.2.1.0.00', 'valor' => 500, 'tipo_gasto' => 'Funcionamiento',
        'bpim' => '2025000039396', 'indicador_producto' => '3301053', 'medio_pago' => 'SSF',
    ];

    public function test_it_saves_the_rp_with_the_next_number_of_its_year_copying_the_cdp_lines(): void
    {
        $this->scenario();
        $this->seedRp(7, 99, '201', '2026-01-10', 10);
        $this->seedRp(30, 99, '402', '2026-01-10', 10);

        $number = $this->recorder()->create($this->rp(), 'cvega', $this->audit());

        $this->assertSame(8, $number);
        $header = (array) $this->db->table('ccpetrp')->where('consvigencia', 8)->first();
        $this->assertSame(
            ['2026', 10, 'S', '2026-03-15', '900123', 900.0, 900.0, 'OC-12', '2026', '201', 'Compra de papelería', 'cvega', ''],
            [$header['vigencia'], $header['idcdp'], $header['estado'], $header['fecha'], $header['tercero'], $header['valor'], $header['saldo'],
                $header['contrato'], $header['vigenciacdp'], $header['tipo_mov'], $header['detalle'], $header['user'], $header['supervisor']],
        );

        $lines = $this->rpLines(8);
        $this->assertSame(
            [
                ['2.1.2.02.02.008', '83111', 200.0, 200.0, 'SSF', '2025000039396', '3301053', null, ''],
                ['2.1.2.02.02.008', '83112', 100.0, 100.0, 'SSF', '2025000039396', '3301053', null, ''],
                ['2.1.2.02.01.003', '3211101', 600.0, 600.0, 'CSF', '', '', '5', '19.01.17'],
            ],
            array_map(static fn (array $line): array => [$line['cuenta'], $line['productoservicio'], $line['valor'], $line['saldo'], $line['medio_pago'],
                $line['bpim'], $line['indicador_producto'], $line['area'], $line['detalle_sectorial']], $lines),
        );
        $this->assertSame(['S', '201', 'Funcionamiento', '330105300', '1.2.1.0.00', '16', '1'], [$lines[2]['estado'], $lines[2]['tipo_mov'],
            $lines[2]['tipo_gasto'], $lines[2]['meta'], $lines[2]['fuente'], $lines[2]['seccion_presupuestal'], $lines[2]['codigo_vigenciag']]);
    }

    public function test_it_writes_the_bank_account_approves_the_contract_registration_and_links_the_cdp_payroll(): void
    {
        $this->scenario();
        $this->seedRegistration(44, 10);
        $this->seed('hum_nom_cdp_rp', ['nomina' => 3, 'cdp' => 10, 'rp' => 0, 'codaprobado' => 0, 'vigencia' => 2026, 'estado' => 'S']);
        $this->seed('hum_nom_cdp_rp', ['nomina' => 4, 'cdp' => 11, 'rp' => 0, 'codaprobado' => 0, 'vigencia' => 2026, 'estado' => 'S']);

        $number = $this->recorder()->create($this->rp(['contract_registration' => '44']), 'cvega', $this->audit());

        $bank = (array) $this->db->table('ccpetrp_banco')->first();
        $this->assertSame(['2026', '1', '123456', 'S'], [$bank['vigencia'], $bank['consvigencia'], $bank['banco'], $bank['estado']]);
        $this->assertSame('A', $this->db->table('ccp_registro_contrato')->where('codigo', 44)->value('estado'));
        $this->assertSame([3 => $number, 4 => 0], $this->db->table('hum_nom_cdp_rp')->pluck('rp', 'nomina')->map(fn ($rp): int => (int) $rp)->all());
    }

    public function test_it_writes_both_audit_logs_under_the_rp_function(): void
    {
        $this->scenario();

        $this->recorder()->create($this->rp(), 'cvega', $this->audit());

        $ccpet = (array) $this->db->table('ccpet_auditoria')->first();
        $this->assertSame([5, 'Crear', '1006856875', '1'], [$ccpet['ccpet_funciones_id'], $ccpet['accion'], $ccpet['cedula'], $ccpet['consecutivo']]);
        $general = (array) $this->db->table('auditoria')->first();
        $this->assertSame(['crear', 'Registro presupuestal', '1'], [$general['accion'], $general['nombre_funcion'], $general['consecutivo']]);
    }

    public function test_the_date_may_not_predate_the_latest_rp_of_the_year_not_annulled_or_reversed(): void
    {
        $this->scenario();
        $this->seedRp(2, 99, '201', '2026-03-20', 10);
        $this->seedRp(3, 99, '201', '2026-04-20', 10);
        $this->db->table('ccpetrp')->where('consvigencia', 3)->update(['estado' => 'N']);
        $this->seedRp(4, 99, '201', '2026-04-21', 10);
        $this->db->table('ccpetrp')->where('consvigencia', 4)->update(['estado' => 'R']);

        $this->assertRefused($this->rp(), 'La fecha no puede ser menor a la fecha de la RP anterior (20/03/2026).');

        $this->db->table('configbasica')->update(['restriccion_fechas' => 'N']);
        $this->assertSame(5, $this->recorder()->create($this->rp(), 'cvega', $this->audit()));
    }

    public function test_a_value_may_not_exceed_its_cdp_line_balance_on_the_rp_date_and_nothing_is_written(): void
    {
        $this->scenario();
        $this->db->table('configbasica')->update(['restriccion_fechas' => 'N']);
        $goods = array_diff_key(self::GOODS_LINE, ['valor' => 0]);
        $this->seedRp(1, 10, '201', '2026-03-10', 700, $goods);
        $this->seedRp(2, 10, '201', '2026-03-20', 100, $goods);

        $this->assertRefused($this->rp(), 'El valor no puede ser mayor al disponible. La cuenta 2.1.2.02.01.003 tiene un saldo de $300,00 en el cdp.');
        $this->assertSame(2, $this->db->table('ccpetrp')->count());
        $this->assertSame(0, $this->db->table('ccpetrp_banco')->count());
    }

    public function test_lines_with_no_value_are_not_written_and_an_rp_without_any_is_refused(): void
    {
        $this->scenario();

        $this->recorder()->create($this->rp(['lines' => ['1' => ['value' => '250'], '2' => ['value' => '0']]]), 'cvega', $this->audit());

        $this->assertSame(['3211101'], array_column($this->rpLines(1), 'productoservicio'));
        $this->assertRefused($this->rp(['lines' => ['1' => ['value' => '0']]]), 'El rp no tiene valor. Escriba el valor de al menos una cuenta.');
    }

    /**
     * @param  array<string, string>  $cpcs
     */
    #[DataProvider('wrongSplits')]
    public function test_a_line_without_cpc_needs_a_split_of_its_account_family_adding_up_to_the_line(array $cpcs, string $message): void
    {
        $this->scenario();

        $this->assertRefused($this->rp(['lines' => ['2' => ['value' => '300', 'cpcs' => $cpcs]]]), $message);
    }

    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function wrongSplits(): array
    {
        return [
            'no split' => [[], 'Falta agregar CPC. La cuenta 2.1.2.02.02.008 requiere el código CPC.'],
            'another family' => [['73111' => '300'], 'Código CPC equivocado. El código 73111 no pertenece a la cuenta 2.1.2.02.02.008.'],
            'unknown code' => [['83199' => '300'], 'Código CPC equivocado. El código 83199 no pertenece a la cuenta 2.1.2.02.02.008.'],
            'not adding up' => [['83111' => '100', '83112' => '100'], 'El valor total de los códigos CPC de la cuenta 2.1.2.02.02.008 no coincide con el valor del rubro.'],
        ];
    }

    public function test_the_third_party_must_exist_and_own_the_bank_account(): void
    {
        $this->scenario();
        $this->seedThirdParty('800555', 'OTRO SAS', '999999', 2);

        $this->assertRefused($this->rp(['third_party' => '111']), 'El tercero no existe. Este tercero no esta creado en el sistema.');
        $this->assertRefused($this->rp(['bank_account' => '999999']), 'La cuenta bancaria 999999 no pertenece al tercero.');
    }

    public function test_the_contract_registration_must_exist_and_not_be_annulled(): void
    {
        $this->scenario();
        $this->seedRegistration(45, 10, 'N');

        foreach (['45', '46'] as $code) {
            $this->assertRefused($this->rp(['contract_registration' => $code]), 'El registro de contrato no existe o está anulado.');
        }
    }

    public function test_a_contract_registration_of_another_cdp_or_year_is_accepted_for_additions_and_future_years(): void
    {
        $this->scenario();
        $this->seedRegistration(44, 11);
        $this->seedRegistration(47, 10);
        $this->db->table('ccp_registro_contrato')->where('codigo', 47)->update(['vigencia' => '2025']);

        $first = $this->recorder()->create($this->rp(['contract_registration' => '44', 'difference_accepted' => '1', 'lines' => ['1' => ['value' => '10']]]), 'cvega', $this->audit());
        $second = $this->recorder()->create($this->rp(['contract_registration' => '47', 'difference_accepted' => '1', 'lines' => ['1' => ['value' => '10']]]), 'cvega', $this->audit());

        $this->assertSame([$first + 1, 'A', 'A'], [$second, ...$this->db->table('ccp_registro_contrato')->whereIn('codigo', [44, 47])->orderBy('codigo')->pluck('estado')->all()]);
    }

    public function test_an_rp_with_another_value_than_its_contract_registration_needs_the_user_to_accept_it(): void
    {
        $this->scenario();
        $this->seedRegistration(44, 10);
        $input = ['contract_registration' => '44', 'contract_value' => '900', 'lines' => ['1' => ['value' => '600']]];

        $this->assertRefused($this->rp($input), 'El valor del rp ($600,00) es diferente al del registro de contrato 44 ($900,00). Debe aceptar la diferencia para continuar.');
        $this->assertSame([0, 0, 'S'], [$this->db->table('ccpetrp')->count(), $this->db->table('auditoria')->count(), $this->db->table('ccp_registro_contrato')->value('estado')]);

        $this->assertSame(1, $this->recorder()->create($this->rp([...$input, 'difference_accepted' => '1']), 'cvega', $this->audit()));
    }

    public function test_the_accepted_difference_has_its_own_audit_entry_with_both_values(): void
    {
        $this->scenario();
        $this->seedRegistration(44, 10);

        $this->recorder()->create($this->rp([
            'contract_registration' => '44', 'contract_value' => '900', 'difference_accepted' => '1', 'lines' => ['1' => ['value' => '600']],
        ]), 'cvega', $this->audit());

        $this->assertSame(['Crear', 'Aceptar diferencia con el contrato'], $this->db->table('ccpet_auditoria')->orderBy('id')->pluck('accion')->all());
        $this->assertSame(2, $this->db->table('auditoria')->count());
        $entry = (array) $this->db->table('auditoria')->where('nombre_funcion', 'Registro presupuestal - diferencia con el contrato aceptada')->first();
        $this->assertSame(['crear', '1', 77, '10.0.0.1'], [$entry['accion'], $entry['consecutivo'], (int) $entry['usuario_id'], $entry['ip']]);
        $this->assertSame([
            'RP|1 de 2026',
            'Registro de contrato|44 de 2026',
            'Contrato|OC-12',
            'Valor del registro de contrato|900.00',
            'Valor del RP|600.00',
            'Diferencia (RP - contrato)|-300.00',
            'Decisión|Leyó la alerta de que los valores son diferentes y aceptó continuar',
        ], json_decode($entry['detalle'], true)['cabecera']);
    }

    public function test_an_rp_with_the_value_of_its_contract_registration_records_no_acceptance(): void
    {
        $this->scenario();
        $this->seedRegistration(44, 10);

        $this->recorder()->create($this->rp(['contract_registration' => '44', 'contract_value' => '900', 'difference_accepted' => '1']), 'cvega', $this->audit());

        $this->assertSame(1, $this->db->table('auditoria')->count());
    }

    public function test_an_acceptance_over_a_contract_value_that_changed_is_refused(): void
    {
        $this->scenario();
        $this->seedRegistration(44, 10);

        $this->assertRefused(
            $this->rp(['contract_registration' => '44', 'contract_value' => '850', 'difference_accepted' => '1']),
            'El valor del registro de contrato 44 cambió a $900,00. Vuelva a escoger el contrato.',
        );
    }

    public function test_the_value_compared_is_the_registration_of_the_rps_year(): void
    {
        $this->scenario();
        $this->seedRegistration(44, 10);
        $this->db->table('ccp_registro_contrato')->update(['vigencia' => '2025', 'valor' => 5000]);
        $this->seedRegistration(44, 10);

        $this->assertSame(1, $this->recorder()->create($this->rp(['contract_registration' => '44']), 'cvega', $this->audit()));
    }

    public function test_a_cdp_in_state_c_or_a_line_of_another_cdp_is_refused(): void
    {
        $this->scenario();
        $this->seedCdpLine([...self::GOODS_LINE, 'consvigencia' => 12]);

        $this->assertRefused($this->rp(['lines' => ['3' => ['value' => '10']]]), 'Una de las cuentas no pertenece a este cdp. Vuelva a cargar el cdp.');

        $this->db->table('ccpetcdp')->update(['estado' => 'C']);
        $this->assertRefused($this->rp(), 'El cdp no tiene saldo. Este cdp no existe o no tiene saldo.');
    }

    public function test_the_contract_is_cut_to_the_columns_ten_characters(): void
    {
        $this->scenario();

        $this->recorder()->create($this->rp(['contract' => 'CPS-2026-00123']), 'cvega', $this->audit());

        $this->assertSame('CPS-2026-0', $this->db->table('ccpetrp')->value('contrato'));
    }

    public function test_a_total_reversal_takes_every_line_balance_and_marks_the_whole_rp_reversed(): void
    {
        $this->reversalScenario();

        $this->recorder()->reverse($this->reversal('401'), 'cvega', $this->audit());

        $this->assertSame(['201' => 'R', '401' => 'R'], $this->db->table('ccpetrp')->pluck('estado', 'tipo_mov')->all());
        $header = (array) $this->db->table('ccpetrp')->where('tipo_mov', '401')->first();
        $this->assertSame([10, '2026-04-01', '900123', 0.0, 0.0, '', 'Anulación del contrato'], [$header['idcdp'], $header['fecha'], $header['tercero'],
            $header['valor'], $header['saldo'], $header['contrato'], $header['detalle']]);
        $this->assertSame(
            [['2.1.2.02.02.008', 300.0, 'R'], ['2.1.2.02.01.003', 500.0, 'R']],
            array_map(static fn (array $line): array => [$line['cuenta'], $line['valor'], $line['estado']], $this->rpLines(8, '401')),
        );
        $this->assertSame('19.01.17', $this->rpLines(8, '401')[1]['detalle_sectorial']);
        $this->assertSame(0, $this->db->table('ccpetrp_banco')->count());
        $this->assertSame('Reversar', $this->db->table('ccpet_auditoria')->value('accion'));
    }

    public function test_a_reversal_puts_a_complete_cdp_left_with_a_balance_back_in_state_s(): void
    {
        $this->reversalScenario();
        $this->seedCdpHeader(['consvigencia' => 10, 'tipo_mov' => '402', 'estado' => 'C', 'fecha' => '2026-03-02']);
        $this->db->table('ccpetcdp')->where('consvigencia', 10)->update(['estado' => 'C']);
        [$goods] = array_column($this->rpLines(8), 'id_cdpdetalle');

        $this->recorder()->reverse($this->reversal('402', [$goods => '200']), 'cvega', $this->audit());

        $this->assertSame(['201' => 'S', '402' => 'C'], $this->db->table('ccpetcdp')->where('consvigencia', 10)->pluck('estado', 'tipo_mov')->all());
    }

    public function test_a_reversal_leaves_a_cdp_with_nothing_left_in_state_c(): void
    {
        $this->reversalScenario();
        $this->seedCdpHeader(['consvigencia' => 10, 'tipo_mov' => '401', 'estado' => 'C', 'fecha' => '2026-03-02']);
        $this->seedCdpLine([...self::GOODS_LINE, 'consvigencia' => 10, 'tipo_mov' => '401', 'valor' => 1400]);
        $this->db->table('ccpetcdp')->where('consvigencia', 10)->update(['estado' => 'C']);

        $this->recorder()->reverse($this->reversal('401'), 'cvega', $this->audit());

        $this->assertSame(['201' => 'C', '401' => 'C'], $this->db->table('ccpetcdp')->where('consvigencia', 10)->pluck('estado', 'tipo_mov')->all());
    }

    public function test_a_partial_reversal_takes_the_values_written_and_a_later_one_adds_lines_under_the_first_header(): void
    {
        $this->reversalScenario();
        [$goods, $services] = array_column($this->rpLines(8), 'id_cdpdetalle');

        $this->recorder()->reverse($this->reversal('402', [$goods => '200', $services => '0']), 'cvega', $this->audit());
        $this->recorder()->reverse($this->reversal('402', [$goods => '300', $services => '50'], '02/04/2026'), 'cvega', $this->audit());

        $this->assertSame(1, $this->db->table('ccpetrp')->where('tipo_mov', '402')->count());
        $this->assertSame('2026-04-01', $this->db->table('ccpetrp')->where('tipo_mov', '402')->value('fecha'));
        $this->assertSame(
            [['2.1.2.02.01.003', 200.0], ['2.1.2.02.02.008', 50.0], ['2.1.2.02.01.003', 300.0]],
            array_map(static fn (array $line): array => [$line['cuenta'], $line['valor']], $this->rpLines(8, '402')),
        );
    }

    public function test_a_reversed_value_may_not_exceed_its_line_balance_or_be_negative(): void
    {
        $this->reversalScenario();
        [$goods] = array_column($this->rpLines(8), 'id_cdpdetalle');

        $this->assertReversalRefused($this->reversal('402', [$goods => '500.01']), 'Valor inválido. El valor a reversar de la cuenta 2.1.2.02.01.003 no puede ser mayor a su saldo ($500,00).');
        $this->assertReversalRefused($this->reversal('402', [$goods => '-1']), 'Valor inválido. El valor a reversar no puede ser menor a cero.');
        $this->assertReversalRefused($this->reversal('402', [$goods => '0']), 'No hay valor para reversar. Escriba el valor de al menos una cuenta.');
        $this->assertReversalRefused($this->reversal('402', [999 => '1']), 'Una de las cuentas no pertenece a este rp. Vuelva a cargar el rp.');
    }

    public function test_a_reversal_may_not_predate_the_rp_and_needs_a_balance(): void
    {
        $this->reversalScenario();

        $this->assertReversalRefused($this->reversal('401', [], '04/03/2026'), 'La fecha de la reversión no puede ser anterior a la del rp (05/03/2026).');

        $this->recorder()->reverse($this->reversal('401'), 'cvega', $this->audit());
        $this->assertReversalRefused($this->reversal('401'), 'Sin saldo. No tiene saldo en este rp.');
    }

    public function test_the_number_is_reserved_before_anything_is_read_so_a_save_waiting_on_it_sees_the_rp_saved_before(): void
    {
        $this->scenario();
        $this->db->enableQueryLog();

        $this->recorder()->create($this->rp(), 'cvega', $this->audit());

        $this->assertMatchesRegularExpression('/^select max\\(`consvigencia`\\) as `aggregate` from `ccpetrp` .* for update$/', $this->db->getQueryLog()[0]['query']);
    }

    private function scenario(): void
    {
        $this->rpDatabase();
        $this->seed('configbasica', ['nit' => '800', 'restriccion_fechas' => 'S']);
        $this->seed('ccpet_funciones', ['id' => 4, 'nombre' => 'Cdp']);
        $this->seed('ccpet_funciones', ['id' => 5, 'nombre' => 'Rp']);
        $this->seedCdpHeader(['consvigencia' => 10, 'fecha' => '2026-03-01', 'valor' => 1500, 'saldo' => 1500]);
        $this->seedCdpLine([...self::GOODS_LINE, 'consvigencia' => 10]);
        $this->seedCdpLine([...self::SERVICES_LINE, 'consvigencia' => 10]);
        $this->seed('ccpetprogramarclasificadoresgastos', ['cuenta' => '2.1.2.02.02.008', 'clasificadores' => '3']);
        foreach (['83111' => 'Servicios de consultoría', '83112' => 'Servicios de auditoría', '73111' => 'Arrendamiento'] as $code => $name) {
            $this->seed('ccpetservicios', ['grupo' => $code, 'padre' => '', 'titulo' => $name, 'ciiu' => '', 'cpc' => '', 'version' => 1, 'concuipocpc' => '']);
        }
        $this->seedThirdParty('900123', 'PAPELERIA SAS', '123456');
    }

    /**
     * RP 8 of CDP 10 on March 5 with both lines (500 of services, 600 of
     * goods), 100 of the goods line already obliged.
     */
    private function reversalScenario(): void
    {
        $this->scenario();
        $this->seed('ccpetrp', [
            'vigencia' => '2026', 'consvigencia' => 8, 'idcdp' => 10, 'estado' => 'S', 'fecha' => '2026-03-05', 'tercero' => '900123',
            'valor' => 900, 'saldo' => 900, 'contrato' => 'OC-12', 'vigenciacdp' => '2026', 'tipo_mov' => '201', 'detalle' => '', 'user' => '', 'supervisor' => '',
        ]);
        foreach ([[...self::GOODS_LINE, 'valor' => 600], [...self::SERVICES_LINE, 'productoservicio' => '83111', 'valor' => 300]] as $line) {
            $this->seed('ccpetrp_detalle', [
                'vigencia' => '2026', 'consvigencia' => 8, 'estado' => 'S', 'saldo' => $line['valor'], 'saldo_liberado' => 0, 'tipo_mov' => '201',
                'medio_pago' => 'CSF', 'codigo_vigenciag' => '1', 'codigo_politicap' => '', 'seccion_presupuestal' => '16', 'divipola' => '', 'chip' => '',
                'detalle_sectorial' => '', 'meta' => '', ...$line,
            ]);
        }
        $this->seedObligation(1, 8, '201', 'S', 100, self::GOODS_LINE);
    }

    private function seedRegistration(int $code, int $cdp, string $state = 'S'): void
    {
        $this->seed('ccp_registro_contrato', [
            'codigo' => $code, 'contrato' => 'OC-12', 'fecha' => '2026-03-02', 'vigencia' => '2026', 'cdp' => $cdp, 'tercero' => '900123',
            'valor' => 900, 'objeto' => 'Compra de papelería', 'estado' => $state, 'cuenta_banco' => '123456', 'cesion_contrato' => '',
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function rpLines(int $number, string $movementType = '201'): array
    {
        return $this->db->table('ccpetrp_detalle')->where('consvigencia', $number)->where('tipo_mov', $movementType)->orderBy('id_cdpdetalle')
            ->get()->map(fn ($row): array => (array) $row)->all();
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function rp(array $input = []): RpBasico
    {
        return RpBasico::fromInput([
            'date' => '15/03/2026', 'cdp' => '10', 'contract' => 'OC-12', 'third_party' => '900123', 'bank_account' => '123456',
            'purpose' => 'Compra de papelería',
            'lines' => ['1' => ['value' => '600'], '2' => ['value' => '300', 'cpcs' => ['83111' => '200', '83112' => '100']]],
            ...$input,
        ]);
    }

    /**
     * @param  array<int, string>  $values
     */
    private function reversal(string $movementType, array $values = [], string $date = '01/04/2026'): ReversionRp
    {
        return ReversionRp::fromInput([
            'movement_type' => $movementType, 'date' => $date, 'rp' => '8', 'description' => 'Anulación del contrato', 'values' => $values,
        ]);
    }

    private function recorder(): RpBasicoRecorder
    {
        return new RpBasicoRecorder($this->db, new SaldoCdpQuery($this->db), new SaldoRpQuery($this->db), new CdpBasicoCatalog($this->db));
    }

    private function audit(): AuditoriaCdp
    {
        return new AuditoriaCdp(new AuditContext(11, 6700, 77, '10.0.0.1', '2026-03-15 10:00:00'), '1006856875', 'Carlos Vega', 'REGISTRO PRESUPUESTAL');
    }

    private function assertRefused(RpBasico $rp, string $message): void
    {
        try {
            $this->recorder()->create($rp, 'cvega', $this->audit());
        } catch (InvalidRpBasico $e) {
            $this->assertSame($message, $e->getMessage());

            return;
        } catch (Throwable $e) {
            $this->fail('Unexpected '.$e::class.': '.$e->getMessage());
        }
        $this->fail('The RP was saved.');
    }

    private function assertReversalRefused(ReversionRp $reversal, string $message): void
    {
        try {
            $this->recorder()->reverse($reversal, 'cvega', $this->audit());
        } catch (InvalidRpBasico $e) {
            $this->assertSame($message, $e->getMessage());

            return;
        }
        $this->fail('The RP was reversed.');
    }
}

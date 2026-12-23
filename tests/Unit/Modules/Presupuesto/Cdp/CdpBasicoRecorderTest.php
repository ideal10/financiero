<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Cdp;

use App\Audit\AuditContext;
use Modules\Presupuesto\Cdp\AuditoriaCdp;
use Modules\Presupuesto\Cdp\CdpBasico;
use Modules\Presupuesto\Cdp\CdpBasicoCatalog;
use Modules\Presupuesto\Cdp\CdpBasicoRecorder;
use Modules\Presupuesto\Cdp\InvalidCdpBasico;
use Modules\Presupuesto\Cdp\LineaCdp;
use Modules\Presupuesto\Cdp\ReversionCdp;
use Modules\Presupuesto\Cdp\SaldoCdpQuery;
use Modules\Presupuesto\Cdp\SaldoRubroQuery;
use PHPUnit\Framework\TestCase;
use Throwable;

final class CdpBasicoRecorderTest extends TestCase
{
    use CdpBasicoDatabase;

    private const string ACCOUNT = '2.1.2.02.01.003';

    public function test_it_saves_a_cdp_with_the_next_number_of_its_year(): void
    {
        $this->budget();
        $this->seedCdpHeader(['consvigencia' => 41, 'fecha' => '2026-01-10']);
        $this->seedCdpHeader(['consvigencia' => 90, 'tipo_mov' => '402', 'fecha' => '2026-01-10']);
        $this->seedCdpHeader(['consvigencia' => 77, 'vigencia' => 2025, 'fecha' => '2025-01-10']);

        $number = $this->recorder()->create($this->cdp([$this->line(['value' => '600.5'])]), 'cvega', $this->audit());

        $this->assertSame(42, $number);
        $header = (array) $this->db->table('ccpetcdp')->where('consvigencia', 42)->first();
        $this->assertSame(
            [2026, '2026-03-15', 600.5, 'S', 'Hacienda', 'Compra de papelería', 600.5, '201', 'cvega'],
            [$header['vigencia'], $header['fecha'], $header['valor'], $header['estado'], $header['solicita'], $header['objeto'], $header['saldo'], $header['tipo_mov'], $header['user']],
        );
        $line = (array) $this->db->table('ccpetcdp_detalle')->where('consvigencia', 42)->first();
        $this->assertSame(
            ['2026', self::ACCOUNT, '3215401', '1.2.1', 600.5, 'S', 600.5, 0.0, '201', '', 'CSF', '1', '', '16', '50223', '210150223', ''],
            [$line['vigencia'], $line['cuenta'], $line['productoservicio'], $line['fuente'], $line['valor'], $line['estado'], $line['saldo'], $line['saldo_liberado'], $line['tipo_mov'], $line['indicador_producto'], $line['medio_pago'], $line['codigo_vigenciag'], $line['bpim'], $line['seccion_presupuestal'], $line['divipola'], $line['chip'], $line['detalle_sectorial']],
        );
    }

    public function test_a_line_stores_the_expense_type_name_cut_to_fifteen_characters(): void
    {
        $this->budget();

        $this->recorder()->create($this->cdp([$this->line(['expense_type' => '2'])]), 'cvega', $this->audit());

        $this->assertSame('Servicio de la ', $this->db->table('ccpetcdp_detalle')->value('tipo_gasto'));
    }

    public function test_it_writes_both_audit_logs(): void
    {
        $this->budget();

        $this->recorder()->create($this->cdp([$this->line()]), 'cvega', $this->audit());

        $ccpet = (array) $this->db->table('ccpet_auditoria')->first();
        $this->assertSame([4, '', 'Crear', '1006856875', 'Carlos hernan vega murcia', '10.0.0.1', '1'], [$ccpet['ccpet_funciones_id'], $ccpet['nombre'], $ccpet['accion'], $ccpet['cedula'], $ccpet['usuario'], $ccpet['ip'], $ccpet['consecutivo']]);
        // ucfirst(strtolower()) as HelperVarios::auditoria(): strtolower() leaves accented capitals.
        $log = (array) $this->db->table('auditoria')->first();
        $this->assertSame([11, 6600, 77, 'crear', 'Cdp bÁsico', '2026-03-15 10:00:00', '1'], [$log['modulo_id'], $log['opcion_id'], $log['usuario_id'], $log['accion'], $log['nombre_funcion'], $log['fecha'], $log['consecutivo']]);
        $detail = json_decode($log['detalle'], true);
        $this->assertSame(['CDP|1 de 2026', 'Fecha|2026-03-15'], array_slice($detail['cabecera'], 0, 2));
        $this->assertSame(['Mov.', 'Dependencia', 'Medio de pago', 'Vig. gasto', 'Proyecto', 'Programático', 'Cuenta', 'Fuente', 'CPC', 'Valor'], $detail['detalle']['columnas']);
        $this->assertCount(1, $detail['detalle']['contenido']);
    }

    public function test_the_general_audit_log_needs_a_module(): void
    {
        $this->budget();

        $this->recorder()->create($this->cdp([$this->line()]), 'cvega', $this->audit(moduleId: 0));

        $this->assertSame(1, $this->db->table('ccpet_auditoria')->count());
        $this->assertSame(0, $this->db->table('auditoria')->count());
    }

    public function test_with_the_date_restriction_a_cdp_may_not_predate_the_latest_one(): void
    {
        $this->budget();
        $this->seedCdpHeader(['consvigencia' => 1, 'fecha' => '2026-03-20', 'estado' => 'C']);
        $this->seedCdpHeader(['consvigencia' => 2, 'fecha' => '2026-04-30', 'estado' => 'R']);

        $this->assertInvalid('La fecha del nuevo CDP basico no puede ser anterior a la del último CDP basico creado (2026-03-20)', fn () => $this->recorder()->create($this->cdp([$this->line()]), 'cvega', $this->audit()));

        $this->db->table('configbasica')->update(['restriccion_fechas' => 'N']);
        $this->assertSame(3, $this->recorder()->create($this->cdp([$this->line()]), 'cvega', $this->audit()));
    }

    public function test_a_line_may_not_exceed_its_balance_less_the_lines_before_it(): void
    {
        $this->budget();

        $this->assertInvalid(
            'No tiene este saldo disponible. El valor no puede ser mayor al saldo disponible (1.000,00) de la cuenta '.self::ACCOUNT.'.',
            fn () => $this->recorder()->create($this->cdp([$this->line(['value' => '600']), $this->line(['value' => '401', 'chip' => '1', 'cpc' => '3215402'])]), 'cvega', $this->audit()),
        );
        $this->assertSame(0, $this->db->table('ccpetcdp')->count());

        $this->recorder()->create($this->cdp([$this->line(['value' => '600']), $this->line(['value' => '400', 'cpc' => '3215402'])]), 'cvega', $this->audit());
        $this->assertSame(1000.0, (float) $this->db->table('ccpetcdp')->value('valor'));
    }

    public function test_an_account_with_a_cpc_classifier_needs_a_cpc_of_its_family(): void
    {
        $this->budget();

        $this->assertInvalid('Falta escoger el código CPC.', fn () => $this->recorder()->create($this->cdp([$this->line(['cpc' => ''])]), 'cvega', $this->audit()));
        $this->assertInvalid('Código CPC equivocado. Este código no pertenece a esta cuenta ccpet.', fn () => $this->recorder()->create($this->cdp([$this->line(['cpc' => '5411101'])]), 'cvega', $this->audit()));
        $this->assertInvalid('Código CPC equivocado. Este código no pertenece a esta cuenta ccpet.', fn () => $this->recorder()->create($this->cdp([$this->line(['cpc' => '3999999'])]), 'cvega', $this->audit()));
    }

    public function test_a_cpc_must_be_of_the_last_level(): void
    {
        $this->budget();

        $this->assertInvalid('Código CPC equivocado. Escoja el código CPC del último nivel (32154 tiene códigos más largos).', fn () => $this->recorder()->create($this->cdp([$this->line(['cpc' => '32154'])]), 'cvega', $this->audit()));
    }

    public function test_an_unknown_expense_type_is_refused(): void
    {
        $this->budget();

        $this->assertInvalid('Falta escoger el tipo de gasto.', fn () => $this->recorder()->create($this->cdp([$this->line(['expense_type' => '9'])]), 'cvega', $this->audit()));
    }

    public function test_a_purpose_with_quotes_is_saved_as_typed(): void
    {
        $this->budget();

        // The legacy INSERT broke on the quote and saved the lines without their header.
        $cdp = CdpBasico::fromInput(['date' => '15/03/2026', 'requested_by' => "O'Neil", 'purpose' => "Útiles 'de oficina'", 'lines' => [$this->line()]]);
        $this->recorder()->create($cdp, 'cvega', $this->audit());

        $this->assertSame(["O'Neil", "Útiles 'de oficina'"], array_values((array) $this->db->table('ccpetcdp')->select('solicita', 'objeto')->first()));
    }

    public function test_a_failed_save_writes_nothing(): void
    {
        $this->budget();
        $this->db->statement('DROP TABLE ccpet_auditoria');

        try {
            $this->recorder()->create($this->cdp([$this->line()]), 'cvega', $this->audit());
            $this->fail('The save should have failed.');
        } catch (Throwable) {
        }

        $this->assertSame([0, 0], [$this->db->table('ccpetcdp')->count(), $this->db->table('ccpetcdp_detalle')->count()]);
    }

    public function test_a_partial_reversal_marks_every_row_reversed_and_writes_every_line(): void
    {
        $this->budget();
        $this->seedIssuedCdp();

        $this->recorder()->reverse($this->reversal(ReversionCdp::PARTIAL, [1 => '100', 2 => '0']), 'ana', $this->audit());

        $this->assertSame(['R'], $this->db->table('ccpetcdp')->distinct()->pluck('estado')->all());
        $header = (array) $this->db->table('ccpetcdp')->where('tipo_mov', '402')->first();
        $this->assertSame(
            [2026, 5, '2026-06-01', 0.0, 'R', 'Hacienda', 'Se liberan recursos', 0.0, 'ana'],
            [$header['vigencia'], $header['consvigencia'], $header['fecha'], $header['valor'], $header['estado'], $header['solicita'], $header['objeto'], $header['saldo'], $header['user']],
        );
        $lines = $this->db->table('ccpetcdp_detalle')->where('tipo_mov', '402')->orderBy('id_cdpdetalle')->get()->map(fn ($row): array => (array) $row)->all();
        $this->assertSame([[self::ACCOUNT, 100.0, 'R', 'Funcionamiento'], ['2.1.1.01', 0.0, 'R', 'Funcionamiento']], array_map(fn (array $row): array => [$row['cuenta'], $row['valor'], $row['estado'], $row['tipo_gasto']], $lines));
        $this->assertSame('Reversar', $this->db->table('ccpet_auditoria')->value('accion'));
        $this->assertSame('reversar', $this->db->table('auditoria')->value('accion'));
        $detail = json_decode((string) $this->db->table('auditoria')->value('detalle'), true);
        $this->assertContains('Estado|S → R', $detail['cabecera']);
        $this->assertContains('Objeto (402)|(vacío) → Se liberan recursos', $detail['cabecera']);
        $this->assertSame(['Agregada', 'Agregada'], array_map(fn (string $row): string => explode('|', $row)[0], $detail['detalle']['contenido']));
    }

    public function test_a_line_left_out_reverses_its_whole_balance(): void
    {
        $this->budget();
        $this->seedIssuedCdp();

        $this->recorder()->reverse($this->reversal(ReversionCdp::TOTAL, [2 => '0']), 'ana', $this->audit());

        $this->assertSame([600.0, 0.0], $this->db->table('ccpetcdp_detalle')->where('tipo_mov', '401')->orderByDesc('cuenta')->pluck('valor')->all());
    }

    public function test_a_second_partial_reversal_only_adds_lines(): void
    {
        $this->budget();
        $this->seedIssuedCdp();

        $this->recorder()->reverse($this->reversal(ReversionCdp::PARTIAL, [1 => '100', 2 => '0']), 'ana', $this->audit());
        $this->recorder()->reverse($this->reversal(ReversionCdp::PARTIAL, [1 => '50', 2 => '0'], 'Segunda'), 'ana', $this->audit());

        $this->assertSame(1, $this->db->table('ccpetcdp')->where('tipo_mov', '402')->count());
        $this->assertSame(4, $this->db->table('ccpetcdp_detalle')->where('tipo_mov', '402')->count());
        $this->assertSame(850.0, (new SaldoCdpQuery($this->db))->balance(5, '2026', '2026-12-31'));
    }

    public function test_a_reversal_line_copies_the_sectoral_detail_area_and_goal_of_the_line_it_reverses(): void
    {
        $this->budget();
        $this->seedCdpHeader(['consvigencia' => 5, 'fecha' => '2026-03-01', 'solicita' => 'Gobierno', 'valor' => 600, 'saldo' => 600]);
        $this->seedCdpLine(['id_cdpdetalle' => 1, 'consvigencia' => 5, 'cuenta' => self::ACCOUNT, 'valor' => 600, 'area' => '4', 'detalle_sectorial' => '19.01.17', 'meta' => 'Meta 4']);
        $this->seedCdpLine(['id_cdpdetalle' => 2, 'consvigencia' => 5, 'cuenta' => '2.1.1.01', 'valor' => 0]);

        $this->recorder()->reverse($this->reversal(ReversionCdp::PARTIAL, [1 => '100', 2 => '0']), 'ana', $this->audit());

        $lines = $this->db->table('ccpetcdp_detalle')->where('tipo_mov', '402')->orderByDesc('cuenta')->get()->map(fn ($row): array => (array) $row)->all();
        $this->assertSame([['4', '19.01.17', 'Meta 4'], [null, '', '']], array_map(fn (array $row): array => [$row['area'], $row['detalle_sectorial'], $row['meta']], $lines));
        $line = LineaCdp::fromRow((array) $this->db->table('ccpetcdp_detalle')->where('id_cdpdetalle', 1)->first());
        $this->assertSame(500.0, (new SaldoCdpQuery($this->db))->balance(5, '2026', '2026-12-31', $line));
    }

    public function test_a_reversal_may_not_exceed_a_line_balance_nor_go_below_zero(): void
    {
        $this->budget();
        $this->seedIssuedCdp();

        $this->assertInvalid('Valor inválido. El valor a reversar no puede ser mayor al valor original (600,00)', fn () => $this->recorder()->reverse($this->reversal(ReversionCdp::PARTIAL, [1 => '600.01']), 'ana', $this->audit()));
        $this->assertInvalid('Valor inválido. El valor a reversar no puede ser menor a cero', fn () => $this->recorder()->reverse($this->reversal(ReversionCdp::PARTIAL, [1 => '-1']), 'ana', $this->audit()));
        $this->assertInvalid('El valor total a reversar debe ser mayor a cero.', fn () => $this->recorder()->reverse($this->reversal(ReversionCdp::PARTIAL, [1 => '0', 2 => '0']), 'ana', $this->audit()));
        $this->assertSame(['S'], $this->db->table('ccpetcdp')->distinct()->pluck('estado')->all());
    }

    public function test_a_cdp_without_balance_cannot_be_reversed(): void
    {
        $this->budget();
        $this->seedIssuedCdp();
        $this->seedRp(1, cdp: 5, movementType: '201', date: '2026-04-01', value: 1000);

        $this->assertInvalid('Sin saldo. No tiene saldo en este cdp.', fn () => $this->recorder()->reverse($this->reversal(ReversionCdp::TOTAL, [1 => '0']), 'ana', $this->audit()));
        $this->assertInvalid('Sin saldo. No tiene saldo en este cdp.', fn () => $this->recorder()->reverse(new ReversionCdp('401', '2026-06-01', 9, 'x', [1 => 1.0]), 'ana', $this->audit()));
    }

    public function test_the_number_is_reserved_before_anything_is_read_so_a_save_waiting_on_it_sees_the_cdp_saved_before(): void
    {
        $this->budget();
        $this->db->enableQueryLog();

        $this->recorder()->create($this->cdp([$this->line()]), 'cvega', $this->audit());

        $this->assertMatchesRegularExpression('/^select max\\(`consvigencia`\\) as `aggregate` from `ccpetcdp` .* for update$/', $this->db->getQueryLog()[0]['query']);
    }

    /**
     * The catalogs and a budget line with 1,000 available, in a database
     * with the date restriction on.
     */
    private function budget(): void
    {
        $this->cdpDatabase();
        $this->seed('configbasica', ['nit' => '800', 'restriccion_fechas' => 'S']);
        $this->seed('ccpet_funciones', ['id' => 4, 'nombre' => 'Cdp']);
        $this->seed('ccpettipo_gasto', ['id' => 1, 'nombre' => 'Funcionamiento', 'inicio_cuenta' => '2.1', 'estado' => 'S']);
        $this->seed('ccpettipo_gasto', ['id' => 2, 'nombre' => 'Servicio de la deuda', 'inicio_cuenta' => '2.2', 'estado' => 'S']);
        $this->seed('ccpetprogramarclasificadoresgastos', ['cuenta' => self::ACCOUNT, 'clasificadores' => '2']);
        foreach (['32154', '3215401', '3215402', '5411101'] as $code) {
            $table = $code[0] <= '4' ? 'ccpetbienestransportables' : 'ccpetservicios';
            $row = ['grupo' => $code, 'padre' => substr($code, 0, 5), 'titulo' => 'Papel '.$code, 'ciiu' => '', 'cpc' => '', 'version' => 1, 'concuipocpc' => ''];
            $this->seed($table, $table === 'ccpetbienestransportables' ? [...$row, 'ud' => '', 'sistema_armonizado' => ''] : $row);
        }
        foreach (['1', '2'] as $expenseType) {
            $this->seed('ccpetinicialgastosfun', [
                'cuenta' => self::ACCOUNT, 'fuente' => '1.2.1', 'seccion_presupuestal' => '16', 'vigencia_gasto' => '1', 'medio_pago' => 'CSF',
                'vigencia' => '2026', 'producto_servicio' => '', 'valor' => $expenseType === '1' ? 1000 : 0, 'finalizar' => 'S',
            ]);
        }
    }

    /**
     * CDP 5 of 2026: 600 on the account (line 1) and 400 on 2.1.1.01 (line 2).
     */
    private function seedIssuedCdp(): void
    {
        $this->seedCdpHeader(['consvigencia' => 5, 'fecha' => '2026-03-01', 'solicita' => 'Hacienda', 'objeto' => 'Compra', 'valor' => 1000, 'saldo' => 1000]);
        $this->seedCdpLine(['id_cdpdetalle' => 1, 'consvigencia' => 5, 'cuenta' => self::ACCOUNT, 'valor' => 600, 'tipo_gasto' => 'Funcionamiento']);
        $this->seedCdpLine(['id_cdpdetalle' => 2, 'consvigencia' => 5, 'cuenta' => '2.1.1.01', 'valor' => 400, 'tipo_gasto' => 'Funcionamiento']);
    }

    private function recorder(): CdpBasicoRecorder
    {
        return new CdpBasicoRecorder($this->db, new SaldoRubroQuery($this->db), new SaldoCdpQuery($this->db), new CdpBasicoCatalog($this->db));
    }

    private function audit(int $moduleId = 11): AuditoriaCdp
    {
        return new AuditoriaCdp(new AuditContext($moduleId, 6600, 77, '10.0.0.1', '2026-03-15 10:00:00'), '1006856875', 'Carlos hernan vega murcia muñoz', 'CDP BÁSICO');
    }

    /**
     * @param  list<array<string, string>>  $lines
     */
    private function cdp(array $lines): CdpBasico
    {
        return CdpBasico::fromInput(['date' => '15/03/2026', 'requested_by' => 'Hacienda', 'purpose' => 'Compra de papelería', 'lines' => $lines]);
    }

    /**
     * @param  array<string, string>  $values
     * @return array<string, string>
     */
    private function line(array $values = []): array
    {
        return [
            'expense_type' => '1', 'budget_section' => '16', 'payment_method' => 'CSF', 'expense_validity' => '1', 'account' => self::ACCOUNT,
            'source' => '1.2.1', 'value' => '100', 'cpc' => '3215401', 'divipola' => '50223', 'chip' => '210150223', ...$values,
        ];
    }

    /**
     * @param  array<int, string>  $values
     */
    private function reversal(string $movementType, array $values, string $description = 'Se liberan recursos'): ReversionCdp
    {
        return ReversionCdp::fromInput(['movement_type' => $movementType, 'date' => '01/06/2026', 'cdp' => '5', 'description' => $description, 'values' => $values]);
    }

    private function assertInvalid(string $message, callable $action): void
    {
        try {
            $action();
            $this->fail("Expected: {$message}");
        } catch (InvalidCdpBasico $e) {
            $this->assertSame($message, $e->getMessage());
        }
    }
}

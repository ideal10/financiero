<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Cdp;

use App\Audit\AuditContext;
use Modules\Presupuesto\Cdp\AuditoriaCdp;
use Modules\Presupuesto\Cdp\CdpBasicoCatalog;
use Modules\Presupuesto\Cdp\EdicionRubrosCdp;
use Modules\Presupuesto\Cdp\EdicionRubrosCdpRecorder;
use Modules\Presupuesto\Cdp\InvalidCdpBasico;
use Modules\Presupuesto\Cdp\SaldoRubroQuery;
use PHPUnit\Framework\TestCase;

final class EdicionRubrosCdpRecorderTest extends TestCase
{
    use CdpBasicoDatabase;

    private const string ACCOUNT = '2.1.2.02.01.003';

    public function test_a_value_may_rise_up_to_the_budget_line_balance_and_the_header_follows(): void
    {
        $this->scenario();

        $this->save(['lines' => [['id' => 1, 'value' => '1,000'], ['id' => 2, 'value' => '400']]]);

        $this->assertSame([1000.0, 1000.0], $this->line(1));
        $this->assertSame([1400.0, 1400.0], array_map('floatval', array_values((array) $this->db->table('ccpetcdp')->first(['valor', 'saldo']))));
        $this->assertSame(['Editar rubros', '5'], array_values((array) $this->db->table('ccpet_auditoria')->first(['accion', 'consecutivo'])));
        $detail = json_decode((string) $this->db->table('auditoria')->value('detalle'), true);
        $this->assertContains('Valor|1,000.00 → 1,400.00', $detail['cabecera']);
        $this->assertSame(['Eliminada', 'Agregada'], array_map(fn (string $row): string => explode('|', $row)[0], $detail['detalle']['contenido']));
        $this->assertStringEndsWith('|1,000.00', $detail['detalle']['contenido'][1]);
    }

    public function test_a_rise_over_the_balance_is_refused_and_nothing_changes(): void
    {
        $this->scenario();

        $this->assertInvalid('No tiene este saldo disponible. El aumento no puede ser mayor al saldo disponible ($400,00) de la cuenta '.self::ACCOUNT.'.', fn () => $this->save(['lines' => [['id' => 1, 'value' => '1000.01'], ['id' => 2, 'value' => '400']]]));
        $this->assertSame([600.0, 600.0], $this->line(1));
        $this->assertSame(0, $this->db->table('auditoria')->count());
    }

    public function test_each_line_gets_the_balance_left_on_its_budget_line_shared_with_the_lines_on_the_same_one(): void
    {
        $this->scenario();
        $this->seedCdpLine(['id_cdpdetalle' => 3, 'consvigencia' => 5, 'cuenta' => self::ACCOUNT, 'fuente' => '1.2.1', 'productoservicio' => '3215401', 'valor' => 100, 'saldo' => 100, 'tipo_gasto' => 'Funcionamiento']);
        $this->seedCdpLine(['id_cdpdetalle' => 4, 'consvigencia' => 6, 'cuenta' => self::ACCOUNT, 'fuente' => '1.2.1', 'valor' => 50, 'saldo' => 50, 'tipo_gasto' => 'Funcionamiento']);

        $this->assertSame([1 => 250.0, 2 => -400.0, 3 => 250.0], $this->recorder()->balances('2026', 5));
        $this->assertSame([], $this->recorder()->balances('2026', 9));
    }

    public function test_lowering_or_removing_a_line_is_allowed_even_on_a_budget_line_without_balance(): void
    {
        $this->scenario();

        $this->save(['lines' => [['id' => 2, 'value' => '300']]]);

        $this->assertSame([2], $this->db->table('ccpetcdp_detalle')->pluck('id_cdpdetalle')->map(fn ($id): int => (int) $id)->all());
        $this->assertSame([300.0, 300.0], $this->line(2));
        $this->assertSame(300.0, (float) $this->db->table('ccpetcdp')->value('valor'));
    }

    public function test_a_new_line_meets_the_cdp_basico_rules_and_the_balance(): void
    {
        $this->scenario();
        $kept = [['id' => 1, 'value' => '600'], ['id' => 2, 'value' => '400']];

        $this->assertInvalid('Falta escoger el código CPC.', fn () => $this->save(['lines' => $kept, 'new_lines' => [$this->newLine(['cpc' => ''])]]));
        $this->assertInvalid('No tiene este saldo disponible. El aumento no puede ser mayor al saldo disponible ($400,00) de la cuenta '.self::ACCOUNT.'.', fn () => $this->save(['lines' => $kept, 'new_lines' => [$this->newLine(['value' => '401'])]]));
        $this->assertInvalid('Detalle repetido. Debe tener el rubro o alguno de sus clasificadores diferentes a los detalles que ya tiene el CDP.', fn () => $this->save(['lines' => $kept, 'new_lines' => [$this->newLine(), $this->newLine()]]));

        $this->save(['lines' => $kept, 'new_lines' => [$this->newLine(['value' => '400'])]]);

        $added = $this->db->table('ccpetcdp_detalle')->where('id_cdpdetalle', '>', 2)->first();
        $this->assertSame([self::ACCOUNT, '3215401', '1.2.1', 400.0, 'S', 'Funcionamiento', '201'], [$added->cuenta, $added->productoservicio, $added->fuente, (float) $added->valor, $added->estado, $added->tipo_gasto, $added->tipo_mov]);
        $this->assertSame(1400.0, (float) $this->db->table('ccpetcdp')->value('valor'));
    }

    public function test_only_an_active_cdp_without_reversals_or_a_live_rp_changes_its_lines(): void
    {
        $this->scenario();
        $recorder = $this->recorder();

        $this->assertNull($recorder->refusal('2026', 5));
        $this->seedRp(3, 5, '201', '2026-03-05', 100);
        $this->db->table('ccpetrp')->update(['estado' => 'N']);
        $this->assertNull($recorder->refusal('2026', 5));
        $this->db->table('ccpetrp')->update(['estado' => 'S']);
        $this->assertSame('Los rubros del CDP 5 no se pueden modificar: ya tiene el RP 3.', $recorder->refusal('2026', 5));
        $this->assertInvalid('Los rubros del CDP 5 no se pueden modificar: ya tiene el RP 3.', fn () => $this->save(['lines' => [['id' => 1, 'value' => '500']]]));

        $this->db->table('ccpetrp')->delete();
        $this->seedCdpHeader(['consvigencia' => 5, 'tipo_mov' => '401', 'estado' => 'R']);
        $this->assertSame('Los rubros del CDP 5 no se pueden modificar: tiene reversiones.', $recorder->refusal('2026', 5));
        $this->db->table('ccpetcdp')->where('tipo_mov', '401')->delete();
        $this->db->table('ccpetcdp')->update(['estado' => 'N']);
        $this->assertSame('Los rubros del CDP 5 no se pueden modificar: no está activo.', $recorder->refusal('2026', 5));
        $this->assertSame('El CDP 9 no existe en la vigencia 2026.', $recorder->refusal('2026', 9));
    }

    public function test_a_cdp_made_from_a_request_is_changed_through_the_request(): void
    {
        $this->scenario();
        $this->seed('plan_solicitud_cdp', ['id' => 7, 'vigencia' => '2026', 'consecutivo' => 31]);
        $this->seed('ccpet_solicitud_cdp', ['id_solicitud_cdp' => 7, 'vigencia' => '2026', 'consecutivo' => 5]);
        $message = 'Este CDP se creó desde la solicitud de CDP Nº 31, así que sus rubros se cambian en la solicitud: '
            .'anule este CDP (la solicitud vuelve a quedar pendiente), edite los rubros de la solicitud y genere el CDP de nuevo desde ella.';

        $this->assertSame(['number' => 31, 'fiscalYear' => '2026'], $this->recorder()->request('2026', 5));
        $this->assertSame($message, $this->recorder()->refusal('2026', 5));
        $this->assertInvalid($message, fn () => $this->save(['lines' => [['id' => 1, 'value' => '500']]]));
        $this->assertNull($this->recorder()->request('2026', 6));
        $this->assertSame(['number' => 31, 'fiscalYear' => '2026'], (new \Modules\Presupuesto\Cdp\CdpRepository($this->db))->request('2026', 5));
    }

    public function test_the_input_keeps_a_line_with_a_value_and_only_lines_of_the_cdp(): void
    {
        $this->scenario();

        $this->assertInvalid('El CDP debe quedar con al menos un rubro.', fn () => EdicionRubrosCdp::fromInput(['fiscal_year' => '2026', 'cdp' => '5', 'lines' => '[]']));
        $this->assertInvalid('El valor de cada rubro debe ser mayor a cero.', fn () => EdicionRubrosCdp::fromInput(['fiscal_year' => '2026', 'cdp' => '5', 'lines' => json_encode([['id' => 1, 'value' => '0']])]));
        $this->assertInvalid('Uno de los rubros enviados no es del CDP; vuelva a cargarlo.', fn () => $this->save(['lines' => [['id' => 99, 'value' => '10']]]));
    }

    /**
     * The budget line of the account has 1000; CDP 5 takes 600 of it (line
     * 1) and 400 of an account without budget (line 2).
     */
    private function scenario(): void
    {
        $this->cdpDatabase();
        $this->seed('ccpet_funciones', ['id' => 4, 'nombre' => 'Cdp']);
        $this->seed('ccpettipo_gasto', ['id' => 1, 'nombre' => 'Funcionamiento', 'inicio_cuenta' => '2.1', 'estado' => 'S']);
        $this->seed('ccpetprogramarclasificadoresgastos', ['cuenta' => self::ACCOUNT, 'clasificadores' => '2']);
        $this->seed('ccpetbienestransportables', ['grupo' => '3215401', 'padre' => '32154', 'titulo' => 'Papel', 'ciiu' => '', 'cpc' => '', 'version' => 1, 'concuipocpc' => '', 'ud' => '', 'sistema_armonizado' => '']);
        $this->seed('ccpetinicialgastosfun', [
            'cuenta' => self::ACCOUNT, 'fuente' => '1.2.1', 'seccion_presupuestal' => '16', 'vigencia_gasto' => '1', 'medio_pago' => 'CSF',
            'vigencia' => '2026', 'producto_servicio' => '', 'valor' => 1000, 'finalizar' => 'S',
        ]);
        $this->seedCdpHeader(['consvigencia' => 5, 'valor' => 1000, 'saldo' => 1000, 'objeto' => 'Compra']);
        $this->seedCdpLine(['id_cdpdetalle' => 1, 'consvigencia' => 5, 'cuenta' => self::ACCOUNT, 'fuente' => '1.2.1', 'valor' => 600, 'saldo' => 600, 'tipo_gasto' => 'Funcionamiento']);
        $this->seedCdpLine(['id_cdpdetalle' => 2, 'consvigencia' => 5, 'cuenta' => '2.1.1.01', 'fuente' => '1.2.1', 'valor' => 400, 'saldo' => 400, 'tipo_gasto' => 'Funcionamiento']);
    }

    /**
     * @param  array<string, mixed>  $values  lines and new_lines as lists
     */
    private function save(array $values): void
    {
        $this->recorder()->update(EdicionRubrosCdp::fromInput([
            'fiscal_year' => '2026', 'cdp' => '5',
            'lines' => json_encode($values['lines'] ?? []), 'new_lines' => json_encode($values['new_lines'] ?? []),
        ]), new AuditoriaCdp(new AuditContext(11, 6593, 1, '10.0.0.1', '2026-03-15 10:00:00'), '900', 'Ana', 'GESTION CDP'));
    }

    /**
     * @param  array<string, string>  $values
     * @return array<string, string>
     */
    private function newLine(array $values = []): array
    {
        return [
            'expense_type' => '1', 'budget_section' => '16', 'payment_method' => 'CSF', 'expense_validity' => '1', 'account' => self::ACCOUNT,
            'source' => '1.2.1', 'value' => '100', 'cpc' => '3215401', 'divipola' => '50223', 'chip' => '210150223', ...$values,
        ];
    }

    /**
     * @return array{0: float, 1: float} value and balance
     */
    private function line(int $id): array
    {
        $row = $this->db->table('ccpetcdp_detalle')->where('id_cdpdetalle', $id)->first();

        return [(float) $row->valor, (float) $row->saldo];
    }

    private function recorder(): EdicionRubrosCdpRecorder
    {
        return new EdicionRubrosCdpRecorder($this->db, new SaldoRubroQuery($this->db), new CdpBasicoCatalog($this->db));
    }

    private function assertInvalid(string $message, callable $action): void
    {
        try {
            $action();
            $this->fail('Expected a refusal: '.$message);
        } catch (InvalidCdpBasico $e) {
            $this->assertSame($message, $e->getMessage());
        }
    }
}

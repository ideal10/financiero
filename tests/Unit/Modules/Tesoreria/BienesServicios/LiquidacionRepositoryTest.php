<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\BienesServicios;

use App\Audit\AuditContext;
use App\Audit\AuditLog;
use Modules\Contabilidad\LegacyNames;
use Modules\Tesoreria\BienesServicios\InvalidLiquidacion;
use Modules\Tesoreria\BienesServicios\LiquidacionRepository;
use Modules\Tesoreria\BienesServicios\LiquidacionSearch;
use Modules\Tesoreria\BienesServicios\RetencionLiquidacion;
use mysqli;
use PHPUnit\Framework\TestCase;

/**
 * The repository reads what the legacy Buscar and Ver screens showed, quirks
 * included; each quirk has its own test.
 */
final class LiquidacionRepositoryTest extends TestCase
{
    use SettlementTables;

    public function test_it_searches_the_period_newest_first(): void
    {
        $rows = $this->repository()->search(new LiquidacionSearch('', '', '2026-03-01', '2026-03-31'));

        $this->assertSame(['3', '2'], array_column($rows, 'number'));
        $this->assertSame(['ANA PEREZ', '2026-03-05', 'VENTA SOFTWARE'], [$rows[1]['third_party_name'], $rows[1]['date'], $rows[1]['concept']]);
    }

    public function test_each_settlement_found_carries_its_line_and_withholding_sums(): void
    {
        $rows = $this->repository()->search(new LiquidacionSearch('', '', '2026-03-01', '2026-03-31'));

        $this->assertSame([1500.0, 190.0, 1690.0, 20.0], [$rows[1]['value'], $rows[1]['vat'], $rows[1]['total'], $rows[1]['withholdings']]);
        $this->assertSame([10.0, 0.0, 10.0, 0.0], [$rows[0]['value'], $rows[0]['vat'], $rows[0]['total'], $rows[0]['withholdings']]);
    }

    public function test_lines_without_the_vat_column_are_read_with_no_vat(): void
    {
        $con = $this->settlementDatabase();
        $con->query('ALTER TABLE tesobienesservicios_det DROP COLUMN iva, DROP COLUMN cod_iva');
        $con->query("INSERT INTO tesobienesservicios VALUES (4, 4, '2026-03-05', '2026', '900', 800, 'VIEJA', 'S', '', '2')");
        $con->query("INSERT INTO tesobienesservicios_det (id_recaudo, ingreso, valor, estado, cc, fuente) VALUES (4, '01', 800, 'S', '01', '')");
        $repository = $this->repository($con);

        $rows = $repository->search(new LiquidacionSearch('', '', '2026-03-01', '2026-03-31'));

        $this->assertSame([800.0, 0.0, 800.0], [$rows[0]['value'], $rows[0]['vat'], $rows[0]['total']]);
        $this->assertSame(0.0, $repository->find('4')?->lines[0]['vat']);
    }

    public function test_the_number_and_the_concept_replace_the_dates_and_match_whole(): void
    {
        $repository = $this->repository();

        $this->assertSame(['1'], array_column($repository->search(new LiquidacionSearch('1', '', '2026-03-01', '2026-03-31')), 'number'));
        $this->assertSame([], $repository->search(new LiquidacionSearch('', 'venta')));
        $this->assertSame(['2'], array_column($repository->search(new LiquidacionSearch('', 'venta software')), 'number'));
        $this->assertSame(['3', '2', '1'], array_column($repository->search(new LiquidacionSearch('', '%')), 'number'));
    }

    public function test_the_number_and_the_concept_together_find_nothing(): void
    {
        $this->assertSame([], $this->repository()->search(new LiquidacionSearch('2', 'VENTA SOFTWARE')));
    }

    public function test_a_settlement_with_an_active_receipt_cannot_be_annulled(): void
    {
        $rows = $this->repository()->search(new LiquidacionSearch('', '%'));

        $this->assertSame([['3', '0', 'allowed'], ['2', '5', 'collected'], ['1', '6', 'annulled']], array_map(fn (array $row): array => [$row['number'], $row['receipt'], $row['annulment']], $rows));
    }

    public function test_annulling_leaves_the_voucher_active_as_the_legacy_screen_did(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (3, 41, '2026-03-20', 'X', 0, 1, 1, 0, '1')");

        $this->repository($con)->annul('3');

        $this->assertSame('N', $con->query('SELECT estado FROM tesobienesservicios WHERE id_recaudo = 3')->fetch_row()[0]);
        $this->assertSame('1', $con->query('SELECT estado FROM comprobante_cab WHERE numerotipo = 3')->fetch_row()[0]);
    }

    public function test_it_tells_one_settlements_receipt_and_whether_it_can_be_annulled(): void
    {
        $repository = $this->repository();

        $this->assertSame(['receipt' => '0', 'annulment' => 'allowed'], $repository->annulment('3'));
        $this->assertSame(['receipt' => '5', 'annulment' => 'collected'], $repository->annulment('2'));
        $this->assertSame(['receipt' => '6', 'annulment' => 'annulled'], $repository->annulment('1'));
        $this->assertNull($repository->annulment('99'));
    }

    public function test_annulling_writes_the_audit_log(): void
    {
        $con = $this->database();

        $this->repository($con)->annul('3', new AuditContext(4, 1922, 1, '10.0.0.1', '2026-03-21 08:00:00'));

        $row = $con->query('SELECT accion, nombre_funcion, consecutivo, detalle FROM auditoria')->fetch_row();
        $this->assertSame(['anular', 'Liquidación bienes y servicios', '3'], array_slice($row, 0, 3));
        $this->assertStringContainsString('Estado|Activa → Anulada', $row[3]);
    }

    public function test_a_refused_annulment_writes_no_audit_log(): void
    {
        $con = $this->database();

        try {
            $this->repository($con)->annul('2', new AuditContext(4, 1922, 1, '10.0.0.1', '2026-03-21 08:00:00'));
        } catch (InvalidLiquidacion) {
        }

        $this->assertSame('0', $con->query('SELECT COUNT(*) FROM auditoria')->fetch_row()[0]);
    }

    public function test_a_collected_settlement_is_not_annulled(): void
    {
        $con = $this->database();

        try {
            $this->repository($con)->annul('2');
            $this->fail('A collected settlement was annulled.');
        } catch (InvalidLiquidacion $e) {
            $this->assertSame('La liquidación 2 ya tiene el recaudo 5 y no se puede anular.', $e->getMessage());
        }
        $this->assertSame('S', $con->query('SELECT estado FROM tesobienesservicios WHERE id_recaudo = 2')->fetch_row()[0]);
    }

    public function test_an_annulled_or_missing_settlement_is_not_annulled_again(): void
    {
        $repository = $this->repository();

        foreach (['1' => 'La liquidación 1 ya está anulada.', '99' => 'La liquidación 99 no existe.'] as $number => $message) {
            try {
                $repository->annul((string) $number);
                $this->fail("Settlement {$number} was annulled.");
            } catch (InvalidLiquidacion $e) {
                $this->assertSame($message, $e->getMessage());
            }
        }
    }

    public function test_it_shows_a_settlement_as_the_legacy_screen_did(): void
    {
        $settlement = $this->repository()->find('2');

        $this->assertNotNull($settlement);
        $this->assertSame(['2', '2026-03-05', '2026', 'VENTA SOFTWARE', '900', 'ANA PEREZ'], [$settlement->number, $settlement->date, $settlement->fiscalYear, $settlement->concept, $settlement->thirdParty, $settlement->thirdPartyName]);
        $this->assertSame(1190.0 + 500.0, $settlement->total());
    }

    public function test_every_line_takes_the_first_lines_income_name_and_the_previous_lines_cost_center_name(): void
    {
        $lines = $this->repository()->find('2')->lines;

        $this->assertSame(['01', '02'], array_column($lines, 'income_code'));
        $this->assertSame(['SOFTWARE', 'SOFTWARE'], array_column($lines, 'income_name'));
        $this->assertSame(['01 - SOFTWARE', '02 - CENTRAL'], array_column($lines, 'cost_center'));
        $this->assertSame([[1000.0, 190.0, 1190.0], [500.0, 0.0, 500.0]], array_map(fn (array $line): array => [$line['value'], $line['vat'], $line['total']], $lines));
    }

    public function test_causation_shows_whether_the_first_income_is_taxed(): void
    {
        $repository = $this->repository();

        $this->assertSame('Si', $repository->find('2')->toArray()['causation']);
        $this->assertSame('No', $repository->find('3')->toArray()['causation']);
    }

    public function test_the_withholding_names_are_looked_up_by_code_with_the_id(): void
    {
        $settlement = $this->repository()->find('2', [new RetencionLiquidacion('9', ' - ', '1', 0.0)]);

        $this->assertSame([
            ['id' => '06', 'name' => 'NAMED BY CODE 06', 'percentage' => '2.00', 'value' => 20.0],
            ['id' => '9', 'name' => ' - ', 'percentage' => '1', 'value' => 0.0],
        ], array_map(fn (RetencionLiquidacion $withholding): array => $withholding->toArray(), $settlement->withholdings));
    }

    public function test_it_tells_the_settlements_before_and_after_a_number(): void
    {
        $repository = $this->repository();

        $this->assertSame(['previous' => '1', 'next' => '3'], $repository->neighbors('2'));
        $this->assertSame(['previous' => null, 'next' => '2'], $repository->neighbors('1'));
        $this->assertSame(['previous' => '2', 'next' => null], $repository->neighbors('3'));
        $this->assertSame(['previous' => '3', 'next' => null], $repository->neighbors('99'));
    }

    public function test_a_missing_settlement_is_null(): void
    {
        $this->assertNull($this->repository()->find('99'));
    }

    private ?mysqli $seeded = null;

    private function database(): mysqli
    {
        if ($this->seeded !== null) {
            return $this->seeded;
        }
        $con = $this->settlementDatabase();
        foreach ([
            "INSERT INTO tesobienesservicios VALUES (1, 1, '2026-02-01', '2026', '900', 10, 'OTRA', 'N', '', '1'), (2, 2, '2026-03-05', '2026', '900', 1500, 'VENTA SOFTWARE', 'S', '', '1'), (3, 3, '2026-03-20', '2026', '800', 10, 'NUBE', 'S', '', '1')",
            "INSERT INTO tesobienesservicios_det (id_recaudo, ingreso, valor, estado, cc, fuente, iva, cod_iva) VALUES (2, '01', 1000, 'S', '01', '1.2.1', 190, '01'), (2, '02', 500, 'S', '02', '1.2.1', 0, ''), (3, '03', 10, 'S', '01', '', 0, '')",
            "INSERT INTO tesobienesservicios_retenciones VALUES ('6', 2, 2, 20, 'S', '', '')",
            "INSERT INTO teso_ingreso_bienes_servicios (id_recibos, id_recaudo, estado) VALUES (5, 2, 'S'), (6, 1, 'N')",
            "INSERT INTO tesoingresos_ventas VALUES ('01', 'SOFTWARE', 'S', 'S', '', 'normal', 'S', '01'), ('02', 'NUBE', 'S', 'S', '', 'normal', 'S', '01'), ('03', 'OTRO', 'S', 'S', '', 'normal', 'N', '-1')",
            "INSERT INTO centrocosto VALUES ('01', 'CENTRAL', 'S'), ('02', 'NORTE', 'S')",
            "INSERT INTO terceros (cedulanit, nombre1, apellido1) VALUES ('900', 'ANA', 'PEREZ')",
            "INSERT INTO tesoretenciones (id, codigo, nombre, estado, retencion) VALUES (6, '01', 'ESTAMPILLAS', 'S', '2'), (7, '06', 'NAMED BY CODE 06', 'S', '1')",
        ] as $sql) {
            $con->query($sql);
        }

        return $this->seeded = $con;
    }

    private function repository(?mysqli $con = null): LiquidacionRepository
    {
        $con ??= $this->database();

        return new LiquidacionRepository($this->throwawayConnection(), new LegacyNames($con), new AuditLog($con));
    }
}

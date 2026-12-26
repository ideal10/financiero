<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ComparacionNomina;

use Modules\Contabilidad\ComparacionBancoEgreso\ComparacionBancoEgresoCriteria;
use Modules\Contabilidad\ComparacionNomina\ComparacionNominaCalculator;
use Modules\Contabilidad\ComparacionNomina\ComparacionNominaEntry;
use Modules\Contabilidad\ComparacionNomina\ComparacionNominaStatus;
use Modules\Contabilidad\ComparacionNomina\ComparacionNominaSource;
use Modules\Contabilidad\LegacyNames;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * The calculator reproduces the three legacy payroll comparison pages
 * (cont-comparacion-liquidacionNomina.php, ...liquidacionNomina2026.php and
 * ...egresoNomina2026.php), quirks included; each quirk has its own test so a
 * later fix is a deliberate change.
 */
final class ComparacionNominaCalculatorTest extends TestCase
{
    use ThrowawayDatabase;

    private const string BANK = '111005001';

    public function test_a_settlement_that_matches_its_voucher(): void
    {
        $con = $this->database();
        $this->payroll($con, 7, type: 2, costCenter: '01');
        $this->approval($con, 31, 7, '2026-03-05', requestId: 9);
        $this->detail($con, 7, ['totaldev' => 1000, 'netopagar' => 800, 'cajacf' => 40, 'sena' => 10]);
        $this->voucher($con, 7, 4, [[self::BANK, 50, 0], ['5101', 0, 50]], concept: 'Liquidación de marzo');

        $this->assertSame([[
            'document_label' => '7 (31)',
            'date' => '2026-03-05',
            'date_formatted' => '05/03/2026',
            'concept' => 'Liquidación de marzo',
            'payroll_amount' => 1050.0,
            'payroll_amount_formatted' => '1.050,00',
            'voucher_amount' => 50.0,
            'voucher_amount_formatted' => '50,00',
            'difference' => 1000.0,
            'difference_formatted' => '1.000,00',
            'status' => 'difference',
            'voucher_type' => '4',
            'voucher_category' => '1',
            'voucher_number' => '7',
        ]], array_map(fn (ComparacionNominaEntry $entry): array => $entry->toArray(), $this->calculate($con, ComparacionNominaSource::PayrollSettlement)));
    }

    public function test_the_settlements_are_the_approved_ones_of_the_period_from_the_first_payroll_to_the_last(): void
    {
        $con = $this->database();
        foreach ([[22, 3], [20, 1], [21, 2], [23, 4]] as [$payroll, $approval]) {
            $this->payroll($con, $payroll);
            $this->approval($con, $approval, $payroll, '2026-03-10');
        }
        $this->approval($con, 5, 20, '2026-03-11', status: 'N');
        $this->approval($con, 6, 21, '2026-04-01');
        $this->approval($con, 7, 22, '2026-02-28');

        $this->assertSame(['20 (1)', '21 (2)', '22 (3)', '23 (4)'], $this->labels($this->calculate($con, ComparacionNominaSource::PayrollSettlement)));
    }

    public function test_an_inverted_period_lists_nothing(): void
    {
        $con = $this->database();
        $this->payroll($con, 1);
        $this->approval($con, 1, 1, '2026-03-10');

        foreach (ComparacionNominaSource::cases() as $source) {
            $this->assertSame([], $this->calculate($con, $source, '2026-03-31', '2026-03-01'));
        }
    }

    public function test_the_payroll_value_adds_the_active_lines_and_is_zero_without_them(): void
    {
        $con = $this->database();
        $this->payroll($con, 1);
        $this->approval($con, 1, 1, '2026-03-05', requestId: 0);
        $this->detail($con, 1, ['totaldev' => 100, 'netopagar' => 1]);
        $this->detail($con, 1, ['totaldev' => 50, 'netopagar' => 1]);
        $this->detail($con, 1, ['totaldev' => 900, 'netopagar' => 1], status: 'N');
        $this->payroll($con, 2);
        $this->approval($con, 2, 2, '2026-03-05', requestId: 0);

        [$withLines, $withoutLines] = $this->calculate($con, ComparacionNominaSource::PayrollSettlement);

        $this->assertSame([150.0, 0.0], [$withLines->payrollAmount, $withoutLines->payrollAmount]);
    }

    public function test_quirk_the_total_development_counts_only_when_there_is_a_net_to_pay(): void
    {
        $con = $this->database();
        $this->payroll($con, 1);
        $this->approval($con, 1, 1, '2026-03-05', requestId: 0);
        $this->detail($con, 1, ['totaldev' => 100, 'netopagar' => 0, 'salud' => 7]);

        $this->assertSame(7.0, $this->calculate($con, ComparacionNominaSource::PayrollSettlement)[0]->payrollAmount);
    }

    public function test_quirk_the_settlement_formula_depends_on_the_request_the_type_and_the_cost_center(): void
    {
        $con = $this->database();
        $columns = ['totaldev' => 1000, 'netopagar' => 1, 'cajacf' => 1, 'sena' => 2, 'icbf' => 4, 'instecnicos' => 8, 'esap' => 16, 'arp' => 32, 'salud' => 64, 'saludemp' => 128, 'pension' => 256, 'pensionemp' => 512, 'fondosolid' => 1024, 'retefte' => 2048, 'otrasdeduc' => 4096];
        foreach ([[1, 1, '-1', 0], [2, 1, '-1', 5], [3, 1, '01', 5], [4, 2, '01', 5], [5, 1, '-2', 5]] as [$id, $type, $costCenter, $request]) {
            $this->payroll($con, $id, $type, $costCenter);
            $this->approval($con, $id, $id, '2026-03-05', requestId: $request);
            $this->detail($con, $id, $columns);
        }

        $amounts = array_map(fn (ComparacionNominaEntry $entry): float => $entry->payrollAmount, $this->calculate($con, ComparacionNominaSource::PayrollSettlement));

        // request 0 and type 1 with cc -1: everything; type 1 otherwise: the employee's side; other types: the employer's side.
        $this->assertSame([1000.0 + 8191.0, 1000.0 + 8191.0, 1000.0 + 64 + 256 + 1024 + 2048 + 4096, 1000.0 + 1 + 2 + 4 + 8 + 16 + 32 + 128 + 512, 1000.0 + 64 + 256 + 1024 + 2048 + 4096], $amounts);
    }

    public function test_the_bank_value_is_debit_minus_credit_of_the_lines_with_a_debit(): void
    {
        $con = $this->database();
        $this->payroll($con, 1);
        $this->approval($con, 1, 1, '2026-03-05');
        $this->detail($con, 1, ['totaldev' => 500, 'netopagar' => 1]);
        $this->voucher($con, 1, 4, [['5101', 700, 100], ['2505', 0, 600], [self::BANK, 50, 0]]);
        $this->voucher($con, 1, 17, [[self::BANK, 999, 0]]);

        $entry = $this->calculate($con, ComparacionNominaSource::PayrollSettlement)[0];

        $this->assertSame([650.0, -150.0], [$entry->voucherAmount, $entry->difference]);
    }

    public function test_a_document_without_a_voucher_has_no_concept_and_a_zero_bank_value(): void
    {
        $con = $this->database();
        $this->payroll($con, 1);
        $this->approval($con, 1, 1, '2026-03-05');
        $this->detail($con, 1, ['totaldev' => 200, 'netopagar' => 1]);

        $entry = $this->calculate($con, ComparacionNominaSource::PayrollSettlement)[0];

        $this->assertSame(['', 0.0, 200.0, ComparacionNominaStatus::Difference], [$entry->concept, $entry->voucherAmount, $entry->difference, $entry->status]);
    }

    public function test_a_difference_of_cents_is_flagged_but_not_below_it(): void
    {
        $con = $this->database();
        foreach ([[1, 100.004], [2, 100.01]] as [$id, $value]) {
            $this->payroll($con, $id);
            $this->approval($con, $id, $id, '2026-03-05');
            $this->detail($con, $id, ['totaldev' => $value, 'netopagar' => 1]);
            $this->voucher($con, $id, 4, [[self::BANK, 100, 0]]);
        }

        $this->assertSame([ComparacionNominaStatus::Matching, ComparacionNominaStatus::Difference], $this->statuses($this->calculate($con, ComparacionNominaSource::PayrollSettlement)));
    }

    public function test_quirk_a_voucher_that_needs_no_posting_is_marked_only_when_there_is_a_difference(): void
    {
        $con = $this->database();
        foreach ([1 => 300, 2 => 100] as $id => $value) {
            $this->payroll($con, $id);
            $this->approval($con, $id, $id, '2026-03-05');
            $this->detail($con, $id, ['totaldev' => $value, 'netopagar' => 1]);
            $this->voucher($con, $id, 4, [[self::BANK, 100, 0]], concept: 'ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE - ajuste');
        }

        $this->assertSame([ComparacionNominaStatus::NoPostingRequired, ComparacionNominaStatus::Matching], $this->statuses($this->calculate($con, ComparacionNominaSource::PayrollSettlement)));
    }

    public function test_quirk_the_concept_is_read_from_the_first_header(): void
    {
        $con = $this->database();
        $this->payroll($con, 1);
        $this->approval($con, 1, 1, '2026-03-05');
        $this->voucher($con, 1, 4, [], concept: 'Primero');
        $this->voucher($con, 1, 4, [], concept: 'Segundo');

        $this->assertSame('Primero', $this->calculate($con, ComparacionNominaSource::PayrollSettlement)[0]->concept);
    }

    public function test_the_2026_settlements_run_from_the_last_approval_to_the_first_and_name_the_third_party(): void
    {
        $con = $this->database();
        $this->thirdParty($con, '900123', 'Ana', 'María', 'Gómez', '', '');
        $this->thirdParty($con, '800456', '', '', '', '', 'Fondo de Salud SA');
        foreach ([[10, 1, '900123'], [12, 2, '800456'], [11, 3, '700000']] as [$approval, $payroll, $third]) {
            $this->payroll($con, $payroll, type: 2);
            $this->approval($con, $approval, $payroll, '2026-03-05', third: $third);
            $this->voucher($con, $approval, 4, [], concept: "Concepto {$approval}");
        }

        $entries = $this->calculate($con, ComparacionNominaSource::PayrollSettlement2026);

        $this->assertSame(['12 (2)', '11 (3)', '10 (1)'], $this->labels($entries));
        $this->assertSame(['Concepto 12 - Fondo de Salud SA', 'Concepto 11 - ', 'Concepto 10 - Ana María Gómez'], array_map(fn (ComparacionNominaEntry $entry): string => $entry->concept, $entries));
    }

    public function test_quirk_the_2026_voucher_is_read_by_the_payroll_number_with_cost_center_minus_2_and_opens_the_approval(): void
    {
        $con = $this->database();
        $this->payroll($con, 5, type: 2, costCenter: '-2');
        $this->payroll($con, 6, type: 2, costCenter: '01');
        $this->approval($con, 50, 5, '2026-03-05');
        $this->approval($con, 60, 6, '2026-03-05');
        $this->voucher($con, 5, 4, [[self::BANK, 10, 0]], concept: 'Por liquidación');
        $this->voucher($con, 60, 4, [[self::BANK, 20, 0]], concept: 'Por aprobación');
        $this->voucher($con, 50, 4, [[self::BANK, 999, 0]], concept: 'No se lee');

        [$second, $first] = $this->calculate($con, ComparacionNominaSource::PayrollSettlement2026);

        $this->assertSame(['Por liquidación - ', 10.0, '50'], [$first->concept, $first->voucherAmount, $first->voucherNumber]);
        $this->assertSame(['Por aprobación - ', 20.0, '60'], [$second->concept, $second->voucherAmount, $second->voucherNumber]);
    }

    public function test_the_2026_settlement_of_type_1_is_the_third_partys_unless_the_cost_center_is_minus_1_or_minus_2(): void
    {
        $con = $this->database();
        foreach ([[1, '01'], [2, '-1'], [3, '-2']] as [$id, $costCenter]) {
            $this->payroll($con, $id, type: 1, costCenter: $costCenter);
            $this->approval($con, $id, $id, '2026-03-05', third: '900123');
            $this->detail($con, $id, ['totaldev' => 100, 'netopagar' => 1, 'salud' => 5], cedula: '900123');
            $this->detail($con, $id, ['totaldev' => 200, 'netopagar' => 1, 'salud' => 7], cedula: '800999');
        }

        $amounts = array_map(fn (ComparacionNominaEntry $entry): float => $entry->payrollAmount, $this->calculate($con, ComparacionNominaSource::PayrollSettlement2026));

        $this->assertSame([312.0, 312.0, 105.0], $amounts);
    }

    public function test_the_2026_settlement_of_another_type_is_the_employers_side(): void
    {
        $con = $this->database();
        $this->payroll($con, 1, type: 2);
        $this->approval($con, 1, 1, '2026-03-05', third: '900123');
        $this->detail($con, 1, ['totaldev' => 100, 'netopagar' => 1, 'salud' => 5, 'saludemp' => 11, 'pensionemp' => 13]);

        $this->assertSame(124.0, $this->calculate($con, ComparacionNominaSource::PayrollSettlement2026)[0]->payrollAmount);
    }

    public function test_quirk_the_state_filter_keeps_the_documents_whose_unrounded_difference_is_not_zero(): void
    {
        $con = $this->database();
        foreach ([[1, 100.0], [2, 100.004], [3, 150.0]] as [$id, $value]) {
            $this->payroll($con, $id, type: 2);
            $this->approval($con, $id, $id, '2026-03-05');
            $this->detail($con, $id, ['totaldev' => $value, 'netopagar' => 1]);
            $this->voucher($con, $id, 4, [[self::BANK, 100, 0]]);
        }

        $all = $this->calculate($con, ComparacionNominaSource::PayrollSettlement2026);
        $withDifferences = $this->calculate($con, ComparacionNominaSource::PayrollSettlement2026, onlyDifferences: true);

        $this->assertSame(['3 (3)', '2 (2)', '1 (1)'], $this->labels($all));
        $this->assertSame(['3 (3)', '2 (2)'], $this->labels($withDifferences));
        $this->assertSame([ComparacionNominaStatus::Difference, ComparacionNominaStatus::Matching], $this->statuses($withDifferences));
    }

    public function test_the_first_settlement_screen_has_no_state_filter(): void
    {
        $con = $this->database();
        $this->payroll($con, 1);
        $this->approval($con, 1, 1, '2026-03-05');
        $this->detail($con, 1, ['totaldev' => 100, 'netopagar' => 1]);
        $this->voucher($con, 1, 4, [[self::BANK, 100, 0]]);

        $this->assertCount(1, $this->calculate($con, ComparacionNominaSource::PayrollSettlement, onlyDifferences: true));
    }

    public function test_the_disbursements_are_the_active_ones_from_the_last_to_the_first_with_their_order_and_third_party(): void
    {
        $con = $this->database();
        $this->thirdParty($con, '900123', 'Ana', '', 'Gómez', '', '');
        $this->disbursement($con, 40, 7, '2026-03-05', '900123', [600, 400]);
        $this->disbursement($con, 42, 8, '2026-03-20', '900123', [100]);
        $this->disbursement($con, 41, 9, '2026-03-10', '900123', [100], status: 'N');
        $this->disbursement($con, 43, 9, '2026-04-02', '900123', [100]);
        $this->voucher($con, 40, 17, [[self::BANK, 1000, 0], ['2505', 0, 1000]], concept: 'Egreso de nómina');

        $entries = $this->calculate($con, ComparacionNominaSource::PayrollDisbursement2026);

        $this->assertSame(['42 (8)', '40 (7)'], $this->labels($entries));
        $this->assertSame([['Egreso de nómina - Ana Gómez', 1000.0, 1000.0, 0.0, ComparacionNominaStatus::Matching, '17', '40']], array_map(
            fn (ComparacionNominaEntry $entry): array => [$entry->concept, $entry->payrollAmount, $entry->voucherAmount, $entry->difference, $entry->status, $entry->voucherType, $entry->voucherNumber],
            [$entries[1]],
        ));
    }

    public function test_only_the_not_annulled_disbursement_lines_add_up(): void
    {
        $con = $this->database();
        $this->disbursement($con, 40, 7, '2026-03-05', '1', [100, 50], annulledLines: [900]);
        $this->disbursement($con, 41, 7, '2026-03-05', '1', []);

        [$second, $first] = $this->calculate($con, ComparacionNominaSource::PayrollDisbursement2026);

        $this->assertSame([150.0, 0.0], [$first->payrollAmount, $second->payrollAmount]);
    }

    public function test_a_voucher_type_missing_from_the_catalogue_leaves_the_category_blank(): void
    {
        $con = $this->database();
        $con->query("DELETE FROM tipo_comprobante WHERE codigo = '17'");
        $this->disbursement($con, 40, 7, '2026-03-05', '1', [100]);

        $this->assertSame('', $this->calculate($con, ComparacionNominaSource::PayrollDisbursement2026)[0]->voucherCategory);
    }

    public function test_an_entity_without_the_payroll_tables_lists_nothing(): void
    {
        $con = $this->database();
        $con->query('DROP TABLE humnomina_aprobado');

        $this->assertSame([], $this->calculate($con, ComparacionNominaSource::PayrollSettlement));
    }

    /**
     * @return list<ComparacionNominaEntry>
     */
    private function calculate(mysqli $con, ComparacionNominaSource $source, string $dateFrom = '2026-03-01', string $dateTo = '2026-03-31', bool $onlyDifferences = false): array
    {
        return (new ComparacionNominaCalculator($this->throwawayConnection(), new LegacyNames($con)))->calculate($source, new ComparacionBancoEgresoCriteria($dateFrom, $dateTo), $onlyDifferences);
    }

    /**
     * @param  list<ComparacionNominaEntry>  $entries
     * @return list<string>
     */
    private function labels(array $entries): array
    {
        return array_map(fn (ComparacionNominaEntry $entry): string => $entry->documentLabel, $entries);
    }

    /**
     * @param  list<ComparacionNominaEntry>  $entries
     * @return list<ComparacionNominaStatus>
     */
    private function statuses(array $entries): array
    {
        return array_map(fn (ComparacionNominaEntry $entry): ComparacionNominaStatus => $entry->status, $entries);
    }

    private function payroll(mysqli $con, int $id, int $type = 2, string $costCenter = '01'): void
    {
        $con->query("INSERT INTO humnomina (id_nom, tipo, cc) VALUES ({$id}, {$type}, '{$costCenter}')");
    }

    private function approval(mysqli $con, int $id, int $payroll, string $date, string $status = 'S', int $requestId = 1, string $third = ''): void
    {
        $con->query("INSERT INTO humnomina_aprobado (id_aprob, id_nom, fecha, estado, tercero, id_solicitud) VALUES ({$id}, {$payroll}, '{$date}', '{$status}', '{$third}', {$requestId})");
    }

    /**
     * @param  array<string, float|int>  $columns  the amounts of the line, the rest are zero
     */
    private function detail(mysqli $con, int $payroll, array $columns, string $status = 'S', string $cedula = '1'): void
    {
        $values = array_merge(array_fill_keys(['totaldev', 'netopagar', 'cajacf', 'sena', 'icbf', 'instecnicos', 'esap', 'arp', 'salud', 'saludemp', 'pension', 'pensionemp', 'fondosolid', 'retefte', 'otrasdeduc'], 0), $columns);
        $names = implode(', ', array_keys($values));
        $amounts = implode(', ', array_map(fn (float|int $value): string => (string) (float) $value, $values));
        $con->query("INSERT INTO humnomina_det (id_nom, cedulanit, estado, {$names}) VALUES ({$payroll}, '{$cedula}', '{$status}', {$amounts})");
    }

    /**
     * @param  list<float|int>  $lineValues  one active detail line each
     * @param  list<float|int>  $annulledLines  detail lines that do not count
     */
    private function disbursement(mysqli $con, int $id, int $order, string $date, string $third, array $lineValues, string $status = 'S', array $annulledLines = []): void
    {
        $con->query("INSERT INTO tesoegresosnomina (id_egreso, id_orden, fecha, tercero, estado) VALUES ({$id}, {$order}, '{$date}', '{$third}', '{$status}')");
        foreach ($lineValues as $value) {
            $con->query("INSERT INTO tesoegresosnomina_det (id_egreso, valor, estado) VALUES ({$id}, ".(float) $value.", 'S')");
        }
        foreach ($annulledLines as $value) {
            $con->query("INSERT INTO tesoegresosnomina_det (id_egreso, valor, estado) VALUES ({$id}, ".(float) $value.", 'N')");
        }
    }

    private function thirdParty(mysqli $con, string $document, string $first, string $second, string $surname, string $secondSurname, string $company): void
    {
        $statement = $con->prepare("INSERT INTO terceros (cedulanit, nombre1, nombre2, apellido1, apellido2, razonsocial, estado) VALUES (?, ?, ?, ?, ?, ?, 'S')");
        $statement->bind_param('ssssss', $document, $first, $second, $surname, $secondSurname, $company);
        $statement->execute();
    }

    /**
     * @param  list<array{0: string, 1: float|int, 2: float|int}>  $lines  account, debit, credit
     */
    private function voucher(mysqli $con, int $number, int $type, array $lines, string $concept = ''): void
    {
        $statement = $con->prepare("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (?, ?, '2026-03-05', ?, 0, 0, 0, 0, '1')");
        $statement->bind_param('iis', $number, $type, $concept);
        $statement->execute();
        foreach ($lines as $line) {
            $statement = $con->prepare("INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo, numacti, cantarticulo, cedula_catastral)
                VALUES (?, ?, '1001', '01', '', '', ?, ?, 'S', '2026', ?, ?, 0, 0, '')");
            $idComp = "{$type} {$number}";
            $statement->bind_param('ssddii', $idComp, $line[0], $line[1], $line[2], $type, $number);
            $statement->execute();
        }
    }

    /**
     * The payroll and treasury tables with the legacy columns the reports
     * read (the production types), the third parties, the voucher tables and
     * the voucher type catalogue.
     */
    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createVoucherTables($con);
        $con->query('CREATE TABLE tipo_comprobante (id_tipo INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(300) NOT NULL, estado VARCHAR(1) NOT NULL, codigo VARCHAR(4) NOT NULL, fijo VARCHAR(1) NOT NULL, id_cat VARCHAR(5) NOT NULL, tipo_movimiento INT NOT NULL)');
        foreach (['4', '17'] as $code) {
            $con->query("INSERT INTO tipo_comprobante (nombre, estado, codigo, fijo, id_cat, tipo_movimiento) VALUES ('TIPO {$code}', 'S', '{$code}', 'S', '1', 0)");
        }
        $con->query('CREATE TABLE humnomina (id_nom INT NOT NULL PRIMARY KEY, tipo TINYINT NOT NULL, cc VARCHAR(4) NOT NULL)');
        $con->query('CREATE TABLE humnomina_aprobado (id_aprob INT NOT NULL PRIMARY KEY, id_nom INT NOT NULL, fecha DATE NOT NULL, estado VARCHAR(1) NOT NULL, tercero VARCHAR(50) NOT NULL, id_solicitud INT NOT NULL)');
        $con->query('CREATE TABLE humnomina_det (id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_nom INT NOT NULL, cedulanit VARCHAR(30) NOT NULL, estado VARCHAR(1) NOT NULL, totaldev DOUBLE NOT NULL, netopagar DOUBLE NOT NULL, cajacf DOUBLE NOT NULL, sena DOUBLE NOT NULL, icbf DOUBLE NOT NULL, instecnicos DOUBLE NOT NULL, esap DOUBLE NOT NULL, arp DOUBLE NOT NULL, salud DOUBLE NOT NULL, saludemp DOUBLE NOT NULL, pension DOUBLE NOT NULL, pensionemp DOUBLE NOT NULL, fondosolid DOUBLE NOT NULL, retefte DOUBLE NOT NULL, otrasdeduc DOUBLE NOT NULL)');
        $con->query('CREATE TABLE tesoegresosnomina (id_egreso DOUBLE NOT NULL PRIMARY KEY, id_orden DOUBLE NOT NULL, fecha DATE NOT NULL, tercero VARCHAR(40) NOT NULL, estado VARCHAR(1) NOT NULL)');
        $con->query('CREATE TABLE tesoegresosnomina_det (id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_egreso INT NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL)');
        $con->query('CREATE TABLE terceros (id_tercero INT NOT NULL AUTO_INCREMENT PRIMARY KEY, cedulanit VARCHAR(50) NOT NULL, nombre1 VARCHAR(50) NOT NULL, nombre2 VARCHAR(50) NOT NULL, apellido1 VARCHAR(50) NOT NULL, apellido2 VARCHAR(50) NOT NULL, razonsocial VARCHAR(200) NOT NULL, estado VARCHAR(1) NOT NULL, persona INT NOT NULL DEFAULT 2)');

        return $con;
    }
}

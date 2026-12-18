<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ComparacionTesoreria;

use Modules\Contabilidad\ComparacionBancoEgreso\ComparacionBancoEgresoCriteria;
use Modules\Contabilidad\ComparacionTesoreria\ComparacionTesoreriaCalculator;
use Modules\Contabilidad\ComparacionTesoreria\ComparacionTesoreriaEntry;
use Modules\Contabilidad\ComparacionTesoreria\ComparacionTesoreriaStatus;
use Modules\Contabilidad\ComparacionTesoreria\ComparacionTesoreriaSource;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * The calculator reproduces the endpoint behind cont-comparartrasladosbancos.php,
 * cont-compararrecaudoterceros.php and cont-compararotrosegresos.php, quirks
 * included; each quirk has its own test so a later fix is a deliberate change.
 */
final class ComparacionTesoreriaCalculatorTest extends TestCase
{
    use ThrowawayDatabase;

    private const string BANK = '111005001';

    private const string TRANSFER_BANK = '111005002';

    private const string LOCAL_UNIT = '01';

    public function test_a_bank_transfer_out_that_matches_its_voucher(): void
    {
        $con = $this->database();
        $this->transfer($con, 10, '2026-03-05', 'SDF', [1000, 500], origin: self::LOCAL_UNIT, concept: 'Traslado a fiducia');
        $this->voucher($con, 10, 10, [[self::TRANSFER_BANK, 0, 1500], ['1105', 1500, 0]]);

        $this->assertSame([[
            'document_id' => '10',
            'date' => '2026-03-05',
            'date_formatted' => '05/03/2026',
            'treasury_status' => 'S',
            'bank_account' => '111005001',
            'cost_center' => null,
            'transfer_type' => 'SDF',
            'direction' => 'SALIDA',
            'concept' => 'Traslado a fiducia',
            'treasury_amount' => 1500.0,
            'treasury_amount_formatted' => '1.500,00',
            'voucher_status' => 'S',
            'debit' => 0.0,
            'debit_formatted' => '0,00',
            'credit' => 1500.0,
            'credit_formatted' => '1.500,00',
            'difference' => 0.0,
            'difference_formatted' => '0,00',
            'status' => '',
            'voucher_type' => '10',
        ]], array_map(fn (ComparacionTesoreriaEntry $entry): array => $entry->toArray(), $this->calculate($con, ComparacionTesoreriaSource::BankTransfer)));
    }

    public function test_the_three_difference_formulas_of_the_bank_transfers(): void
    {
        $con = $this->database();
        $this->transfer($con, 11, '2026-03-05', 'INT', [1000], origin: self::LOCAL_UNIT);
        $this->voucher($con, 11, 10, [[self::TRANSFER_BANK, 100, 900]]);
        $this->transfer($con, 12, '2026-03-05', 'EXT', [1000], origin: self::LOCAL_UNIT);
        $this->voucher($con, 12, 10, [[self::TRANSFER_BANK, 100, 900]]);
        $this->transfer($con, 13, '2026-03-05', 'SDF', [1000], origin: '02');
        $this->voucher($con, 13, 10, [[self::TRANSFER_BANK, 800, 100]]);

        [$entry, $other, $internal] = $this->calculate($con, ComparacionTesoreriaSource::BankTransfer);

        /* Entrada: debit minus credit; salida: credit minus debit; internal: the amount twice against both. */
        $this->assertSame(['ENTRADA', 300.0], [$entry->direction, $entry->difference]);
        $this->assertSame(['SALIDA', 200.0], [$other->direction, $other->difference]);
        $this->assertSame(['SALIDA', 1000.0], [$internal->direction, $internal->difference]);
    }

    public function test_only_the_lines_of_accounts_starting_with_1110_count_for_the_transfers(): void
    {
        $con = $this->database();
        $this->transfer($con, 14, '2026-03-05', 'SDF', [700], origin: self::LOCAL_UNIT);
        $this->voucher($con, 14, 10, [['111005001', 0, 400], ['1110', 0, 300], ['1112', 0, 999], ['1105', 0, 50]]);
        $this->voucher($con, 14, 12, [['111005001', 0, 999]]);

        $entry = $this->calculate($con, ComparacionTesoreriaSource::BankTransfer)[0];

        $this->assertSame([700.0, 0.0], [$entry->credit, $entry->difference]);
    }

    public function test_the_transfers_without_an_origin_are_dropped_and_the_rest_come_from_the_last_id(): void
    {
        $con = $this->database();
        $this->transfer($con, 22, '2026-03-31', 'SDF', [100], origin: self::LOCAL_UNIT);
        $this->transfer($con, 20, '2026-03-01', 'SDF', [100], origin: '02');
        $this->transfer($con, 21, '2026-03-10', 'SDF', [100], origin: '');
        $this->transfer($con, 23, '2026-04-01', 'SDF', [100], origin: self::LOCAL_UNIT);
        $this->transfer($con, 19, '2026-02-28', 'SDF', [100], origin: self::LOCAL_UNIT);

        $this->assertSame(['22', '20'], $this->ids($this->calculate($con, ComparacionTesoreriaSource::BankTransfer, '2026-03-01', '2026-03-31')));
    }

    public function test_quirk_every_transfer_is_an_entrada_when_the_entity_has_no_own_unit(): void
    {
        $con = $this->database();
        $this->transfer($con, 15, '2026-03-05', 'SDF', [100], origin: self::LOCAL_UNIT);

        $entry = (new ComparacionTesoreriaCalculator($this->throwawayConnection(), fn (): ?string => null))->calculate(ComparacionTesoreriaSource::BankTransfer, new ComparacionBancoEgresoCriteria('2026-03-05', '2026-03-05'))[0];

        $this->assertSame(['ENTRADA', 100.0], [$entry->direction, $entry->difference]);
    }

    public function test_quirk_the_origin_is_compared_loosely_with_the_own_unit(): void
    {
        $con = $this->database();
        $this->transfer($con, 16, '2026-03-05', 'SDF', [100], origin: '1');

        $entry = (new ComparacionTesoreriaCalculator($this->throwawayConnection(), fn (): ?string => '01'))->calculate(ComparacionTesoreriaSource::BankTransfer, new ComparacionBancoEgresoCriteria('2026-03-05', '2026-03-05'))[0];

        $this->assertSame('SALIDA', $entry->direction);
    }

    public function test_a_third_party_payment_matches_the_credit_to_its_bank_account(): void
    {
        $con = $this->database();
        $this->thirdPartyPayment($con, 'tesopagoterceros', 30, '2026-03-05', 1500, concept: 'Pago retenciones', costCenter: '01');
        $this->voucher($con, 30, 12, [[self::BANK, 0, 1500], ['2436', 1500, 0]]);

        $this->assertSame([[
            'document_id' => '30',
            'date' => '2026-03-05',
            'date_formatted' => '05/03/2026',
            'treasury_status' => 'S',
            'bank_account' => '111005001',
            'cost_center' => '01',
            'transfer_type' => null,
            'direction' => null,
            'concept' => 'Pago retenciones',
            'treasury_amount' => 1500.0,
            'treasury_amount_formatted' => '1.500,00',
            'voucher_status' => 'S',
            'debit' => 0.0,
            'debit_formatted' => '0,00',
            'credit' => 1500.0,
            'credit_formatted' => '1.500,00',
            'difference' => 0.0,
            'difference_formatted' => '0,00',
            'status' => '',
            'voucher_type' => '12',
        ]], array_map(fn (ComparacionTesoreriaEntry $entry): array => $entry->toArray(), $this->calculate($con, ComparacionTesoreriaSource::ThirdPartyPayment)));
    }

    public function test_only_the_lines_of_the_exact_bank_account_count_for_the_payments(): void
    {
        $con = $this->database();
        $this->thirdPartyPayment($con, 'tesopagoterceros', 31, '2026-03-05', 700);
        $this->voucher($con, 31, 12, [[self::BANK, 50, 400], [self::BANK, 0, 300], [self::TRANSFER_BANK, 0, 999], ['2436', 0, 700]]);
        $this->voucher($con, 31, 15, [[self::BANK, 0, 999]]);

        $entry = $this->calculate($con, ComparacionTesoreriaSource::ThirdPartyPayment)[0];

        $this->assertSame([50.0, 700.0, 50.0, ComparacionTesoreriaStatus::Difference], [$entry->debit, $entry->credit, $entry->difference, $entry->status]);
    }

    public function test_an_adjusted_third_party_payment_is_rounded_to_thousands_of_pesos(): void
    {
        $con = $this->database();
        $this->thirdPartyPayment($con, 'tesopagoterceros', 32, '2026-03-05', 1499.4, adjustment: 'S');
        $this->thirdPartyPayment($con, 'tesopagoterceros', 33, '2026-03-05', 1500, adjustment: 'S');
        $this->thirdPartyPayment($con, 'tesopagoterceros', 34, '2026-03-05', 1499.4, adjustment: '');
        $this->thirdPartyPayment($con, 'tesopagoterceros', 35, '2026-03-05', 1499.4, adjustment: '0');
        $this->thirdPartyPayment($con, 'tesopagoterceros', 36, '2026-03-05', 1499.4, adjustment: null);

        /* From the last id: no adjustment (null), '0' and 'S' round, blank does not. */
        $this->assertSame([1499.4, 1000.0, 1499.4, 2000.0, 1000.0], array_map(
            fn (ComparacionTesoreriaEntry $entry): float => $entry->treasuryAmount,
            $this->calculate($con, ComparacionTesoreriaSource::ThirdPartyPayment),
        ));
    }

    public function test_the_other_disbursements_have_no_adjustment_and_their_own_voucher_type(): void
    {
        $con = $this->database();
        $this->thirdPartyPayment($con, 'tesopagotercerosvigant', 40, '2026-03-05', 1499.4, concept: 'Vigencia anterior');
        $this->thirdPartyPayment($con, 'tesopagoterceros', 41, '2026-03-05', 999);
        $this->voucher($con, 40, 15, [[self::BANK, 0, 1499.4]]);
        $this->voucher($con, 40, 12, [[self::BANK, 0, 1]]);

        $entries = $this->calculate($con, ComparacionTesoreriaSource::OtherDisbursement);

        $this->assertSame(['40'], $this->ids($entries));
        $this->assertSame([1499.4, 1499.4, 0.0, '15', 'Vigencia anterior', null], [$entries[0]->treasuryAmount, $entries[0]->credit, $entries[0]->difference, $entries[0]->voucherType, $entries[0]->concept, $entries[0]->transferType]);
    }

    public function test_the_payments_are_listed_inside_the_period_from_the_last_id(): void
    {
        $con = $this->database();
        $this->thirdPartyPayment($con, 'tesopagoterceros', 52, '2026-03-31', 100);
        $this->thirdPartyPayment($con, 'tesopagoterceros', 50, '2026-03-01', 100);
        $this->thirdPartyPayment($con, 'tesopagoterceros', 53, '2026-04-01', 100);
        $this->thirdPartyPayment($con, 'tesopagoterceros', 49, '2026-02-28', 100);

        $this->assertSame(['52', '50'], $this->ids($this->calculate($con, ComparacionTesoreriaSource::ThirdPartyPayment, '2026-03-01', '2026-03-31')));
    }

    public function test_a_document_without_a_voucher_is_not_active_and_its_sums_are_zero(): void
    {
        $con = $this->database();
        $this->thirdPartyPayment($con, 'tesopagoterceros', 60, '2026-03-05', 800);

        $entry = $this->calculate($con, ComparacionTesoreriaSource::ThirdPartyPayment)[0];

        $this->assertSame([false, 'N', 0.0, 0.0, 800.0, ComparacionTesoreriaStatus::StatusMismatch], [$entry->isVoucherActive, $entry->voucherStatus(), $entry->debit, $entry->credit, $entry->difference, $entry->status]);
    }

    public function test_the_four_statuses_from_the_last_id(): void
    {
        $con = $this->database();
        $this->thirdPartyPayment($con, 'tesopagoterceros', 70, '2026-03-05', 100);
        $this->voucher($con, 70, 12, [[self::BANK, 0, 100]]);
        $this->thirdPartyPayment($con, 'tesopagoterceros', 71, '2026-03-05', 100);
        $this->voucher($con, 71, 12, [[self::BANK, 0, 60]]);
        $this->thirdPartyPayment($con, 'tesopagoterceros', 72, '2026-03-05', 100, status: 'N');
        $this->voucher($con, 72, 12, [[self::BANK, 0, 100]], status: '0');
        $this->thirdPartyPayment($con, 'tesopagoterceros', 73, '2026-03-05', 100, status: 'N');
        $this->voucher($con, 73, 12, [[self::BANK, 0, 60]], status: '0');
        $this->thirdPartyPayment($con, 'tesopagoterceros', 74, '2026-03-05', 100, status: 'N');
        $this->voucher($con, 74, 12, [[self::BANK, 0, 100]]);
        $this->thirdPartyPayment($con, 'tesopagoterceros', 75, '2026-03-05', 100);
        $this->voucher($con, 75, 12, [[self::BANK, 0, 100]], status: '0');
        $this->thirdPartyPayment($con, 'tesopagoterceros', 76, '2026-03-05', 100, status: 'R');
        $this->voucher($con, 76, 12, [[self::BANK, 0, 100]]);

        $this->assertSame([
            ComparacionTesoreriaStatus::StatusMismatch,
            ComparacionTesoreriaStatus::StatusMismatch,
            ComparacionTesoreriaStatus::StatusMismatch,
            ComparacionTesoreriaStatus::StatusMismatch,
            ComparacionTesoreriaStatus::Annulled,
            ComparacionTesoreriaStatus::Difference,
            ComparacionTesoreriaStatus::Matching,
        ], $this->statuses($this->calculate($con, ComparacionTesoreriaSource::ThirdPartyPayment)));
    }

    public function test_quirk_a_voucher_status_that_is_not_numeric_counts_as_active(): void
    {
        $con = $this->database();
        $this->thirdPartyPayment($con, 'tesopagoterceros', 80, '2026-03-05', 100);
        $this->voucher($con, 80, 12, [[self::BANK, 0, 100]], status: 'S');

        $entry = $this->calculate($con, ComparacionTesoreriaSource::ThirdPartyPayment)[0];

        $this->assertSame([true, ComparacionTesoreriaStatus::Matching], [$entry->isVoucherActive, $entry->status]);
    }

    public function test_quirk_the_status_is_read_from_the_first_header_and_the_lines_are_not_repeated(): void
    {
        $con = $this->database();
        $this->thirdPartyPayment($con, 'tesopagoterceros', 81, '2026-03-05', 100);
        $this->voucher($con, 81, 12, [[self::BANK, 0, 100]]);
        $this->voucher($con, 81, 12, [], status: '0');

        $entry = $this->calculate($con, ComparacionTesoreriaSource::ThirdPartyPayment)[0];

        $this->assertSame([100.0, true, ComparacionTesoreriaStatus::Matching], [$entry->credit, $entry->isVoucherActive, $entry->status]);
    }

    public function test_the_difference_is_not_rounded(): void
    {
        $con = $this->database();
        $this->thirdPartyPayment($con, 'tesopagoterceros', 82, '2026-03-05', 100.5);
        $this->voucher($con, 82, 12, [[self::BANK, 0, 100]]);

        $entry = $this->calculate($con, ComparacionTesoreriaSource::ThirdPartyPayment)[0];

        $this->assertSame([0.5, '0,50', ComparacionTesoreriaStatus::Difference], [$entry->difference, $entry->toArray()['difference_formatted'], $entry->status]);
    }

    /**
     * @return list<ComparacionTesoreriaEntry>
     */
    private function calculate(mysqli $con, ComparacionTesoreriaSource $source, string $dateFrom = '2026-03-01', string $dateTo = '2026-03-31'): array
    {
        return (new ComparacionTesoreriaCalculator($this->throwawayConnection(), fn (): ?string => self::LOCAL_UNIT))->calculate($source, new ComparacionBancoEgresoCriteria($dateFrom, $dateTo));
    }

    /**
     * @param  list<ComparacionTesoreriaEntry>  $entries
     * @return list<string>
     */
    private function ids(array $entries): array
    {
        return array_map(fn (ComparacionTesoreriaEntry $entry): string => $entry->documentId, $entries);
    }

    /**
     * @param  list<ComparacionTesoreriaEntry>  $entries
     * @return list<ComparacionTesoreriaStatus>
     */
    private function statuses(array $entries): array
    {
        return array_map(fn (ComparacionTesoreriaEntry $entry): ComparacionTesoreriaStatus => $entry->status, $entries);
    }

    /**
     * @param  list<float|int>  $lineValues  one transfer line each
     */
    private function transfer(mysqli $con, int $id, string $date, string $type, array $lineValues, string $origin, string $status = 'S', string $concept = ''): void
    {
        $statement = $con->prepare('INSERT INTO tesotraslados_cab (id_consignacion, fecha, estado, concepto, origen) VALUES (?, ?, ?, ?, ?)');
        $statement->bind_param('issss', $id, $date, $status, $concept, $origin);
        $statement->execute();
        foreach ($lineValues as $value) {
            $amount = (float) $value;
            $bank = '111005001';
            $statement = $con->prepare('INSERT INTO tesotraslados (id_trasladocab, fecha, ncuentaban1, valor, tipo_traslado) VALUES (?, ?, ?, ?, ?)');
            $statement->bind_param('issds', $id, $date, $bank, $amount, $type);
            $statement->execute();
        }
    }

    private function thirdPartyPayment(mysqli $con, string $table, int $id, string $date, float|int $value, string $status = 'S', string $concept = '', string $costCenter = '', ?string $adjustment = ''): void
    {
        $amount = (float) $value;
        $bank = self::BANK;
        if ($table === 'tesopagoterceros') {
            $statement = $con->prepare('INSERT INTO tesopagoterceros (id_pago, banco, valor, concepto, cc, estado, fecha, ajuste) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $statement->bind_param('isdsssss', $id, $bank, $amount, $concept, $costCenter, $status, $date, $adjustment);
        } else {
            $statement = $con->prepare('INSERT INTO tesopagotercerosvigant (id_pago, banco, valor, concepto, cc, estado, fecha) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $statement->bind_param('isdssss', $id, $bank, $amount, $concept, $costCenter, $status, $date);
        }
        $statement->execute();
    }

    /**
     * @param  list<array{0: string, 1: float|int, 2: float|int}>  $lines  account, debit, credit
     */
    private function voucher(mysqli $con, int $number, int $type, array $lines, string $status = '1'): void
    {
        $statement = $con->prepare("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (?, ?, '2026-03-05', '', 0, 0, 0, 0, ?)");
        $statement->bind_param('iis', $number, $type, $status);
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
     * The treasury tables with the legacy columns the reports read (the
     * production types: float payment ids, a text adjustment) and the voucher tables.
     */
    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createVoucherTables($con);
        $con->query("CREATE TABLE tesotraslados (id_traslado INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_trasladocab INT NOT NULL, fecha DATE NOT NULL, ncuentaban1 VARCHAR(50) NOT NULL, valor DOUBLE NOT NULL, tipo_traslado ENUM('SDF','INT','EXT') NOT NULL)");
        $con->query('CREATE TABLE tesotraslados_cab (id_consignacion INT NOT NULL AUTO_INCREMENT PRIMARY KEY, fecha DATE NOT NULL, estado VARCHAR(1) NOT NULL, concepto VARCHAR(200) NOT NULL, origen VARCHAR(5) NOT NULL)');
        $con->query('CREATE TABLE tesopagoterceros (id_pago FLOAT NOT NULL PRIMARY KEY, banco VARCHAR(30) NOT NULL, valor DOUBLE NOT NULL, concepto VARCHAR(150) NOT NULL, cc VARCHAR(4) NOT NULL, estado VARCHAR(1) NOT NULL, fecha DATE NOT NULL, ajuste VARCHAR(4) NULL)');
        $con->query('CREATE TABLE tesopagotercerosvigant (id_pago FLOAT NOT NULL PRIMARY KEY, banco VARCHAR(30) NOT NULL, valor DOUBLE NOT NULL, concepto VARCHAR(250) NOT NULL, cc VARCHAR(4) NOT NULL, estado VARCHAR(1) NOT NULL, fecha DATE NOT NULL)');

        return $con;
    }
}

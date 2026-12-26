<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\IntegridadComprobantes;

use Modules\Contabilidad\IntegridadComprobantes\IntegridadComprobantesCalculator;
use Modules\Contabilidad\IntegridadComprobantes\IntegridadComprobantesEntry;
use Modules\Contabilidad\IntegridadComprobantes\IntegridadComprobantesResult;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * The calculator reproduces cont-cuentasdiferentesvig.php,
 * cont-cuentasnoexistentes.php, cont-cabecerarepetida.php and
 * cont-comprobantesnegativos.php, quirks included; each quirk has its own
 * test so a later fix is a deliberate change.
 */
final class IntegridadComprobantesCalculatorTest extends TestCase
{
    use ThrowawayDatabase;

    private const string FROM = '2026-03-01';

    private const string TO = '2026-03-31';

    private const string BANK = '111005001';

    private const string PARENT = '1110';

    public function test_the_non_auxiliary_accounts_are_those_not_as_long_as_every_level_together(): void
    {
        $con = $this->database();
        $this->voucher($con, 6, 1, '2026-03-02', [[self::BANK, 10, 0], [self::PARENT, 5, 0], ['', 0, 3]]);
        $this->voucher($con, 6, 2, '2026-03-02', [[self::BANK, 10, 0]]);

        $result = $this->calculator($con)->nonAuxiliaryAccounts(self::FROM, self::TO);

        $this->assertSame(['6-1'], $this->numbers($result));
        $this->assertContains($result->entries[0]->account, [self::PARENT, '']);
        $this->assertSame([5.0, 3.0, 5.0, 3.0], [$result->entries[0]->debit, $result->entries[0]->credit, $result->debit, $result->credit]);
    }

    public function test_the_level_digits_count_whatever_the_level_status_and_with_no_levels_nothing_is_listed(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO nivelesctas VALUES (6, 'Extra', 2, 'N')");
        $this->voucher($con, 6, 1, '2026-03-02', [[self::BANK, 10, 0]]);

        $this->assertSame(['6-1'], $this->numbers($this->calculator($con)->nonAuxiliaryAccounts(self::FROM, self::TO)));
        $con->query('DELETE FROM nivelesctas');
        $this->assertSame([], $this->calculator($con)->nonAuxiliaryAccounts(self::FROM, self::TO)->entries);
    }

    public function test_the_non_auxiliary_accounts_leave_out_type_101_and_annulled_or_other_vouchers(): void
    {
        $con = $this->database();
        $this->voucher($con, 101, 1, '2026-03-02', [[self::PARENT, 1, 0]]);
        $this->voucher($con, 6, 1, '2026-03-02', [[self::PARENT, 1, 0]], status: '0');
        $this->voucher($con, 6, 2, '2026-04-02', [[self::PARENT, 1, 0]]);

        $this->assertSame([], $this->calculator($con)->nonAuxiliaryAccounts(self::FROM, self::TO)->entries);
    }

    public function test_the_non_auxiliary_accounts_come_by_type_and_number(): void
    {
        $con = $this->database();
        $this->voucher($con, 12, 1, '2026-03-02', [[self::PARENT, 1, 0]]);
        $this->voucher($con, 6, 9, '2026-03-02', [[self::PARENT, 1, 0]]);
        $this->voucher($con, 6, 3, '2026-03-02', [[self::PARENT, 1, 0]]);

        $this->assertSame(['6-3', '6-9', '12-1'], $this->numbers($this->calculator($con)->nonAuxiliaryAccounts(self::FROM, self::TO)));
    }

    public function test_the_unknown_accounts_are_those_not_auxiliary_in_the_nicsp_chart_by_account_as_the_grouping_leaves_them(): void
    {
        $con = $this->database();
        $this->voucher($con, 6, 1, '2026-03-02', [[self::BANK, 1, 0], [self::PARENT, 1, 0], ['999999999', 1, 0], ['', 1, 0]], lineStatus: '0');

        $result = $this->calculator($con)->unknownAccounts(self::FROM, self::TO);

        $this->assertSame(['', '1110', '999999999'], array_map(fn (IntegridadComprobantesEntry $entry): string => $entry->account, $result->entries));
    }

    public function test_an_inactive_auxiliary_account_still_exists(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO cuentasnicsp VALUES ('222222222', 'Vieja', 'Auxiliar', 'N')");
        $this->voucher($con, 6, 1, '2026-03-02', [['222222222', 1, 0]]);

        $this->assertSame([], $this->calculator($con)->unknownAccounts(self::FROM, self::TO)->entries);
    }

    public function test_the_repeated_headers_show_the_first_voucher_by_date_and_concept_of_any_date(): void
    {
        $con = $this->database();
        $this->voucher($con, 6, 1, '2026-03-05', [], concept: 'Segundo');
        $this->voucher($con, 6, 1, '2026-03-05', [], concept: 'Primero');
        $this->voucher($con, 6, 1, '2026-02-01', [], concept: 'Febrero');
        $this->voucher($con, 6, 1, '2026-03-06', [], status: '0', concept: 'Anulado');
        $this->voucher($con, 6, 2, '2026-03-05', []);
        $this->voucher($con, 6, 3, '2026-03-05', []);
        $this->voucher($con, 6, 3, '2026-02-05', []);

        $result = $this->calculator($con)->repeatedHeaders(self::FROM, self::TO);

        $this->assertSame([['6', '1', '2026-02-01', 'Febrero', '']], array_map(
            fn (IntegridadComprobantesEntry $entry): array => [$entry->voucherTypeCode, $entry->voucherNumber, $entry->date, $entry->concept, $entry->reflectPage],
            $result->entries,
        ));
    }

    public function test_the_negative_lines_list_each_account_of_each_voucher_by_type_and_number(): void
    {
        $con = $this->database();
        $this->voucher($con, 12, 1, '2026-03-02', [[self::BANK, -1, 0]]);
        $this->voucher($con, 6, 2, '2026-03-02', [[self::BANK, -1, 0], [self::BANK, 0, -2], [self::PARENT, 0, -3], ['240101001', 5, 0]], lineStatus: '0');

        $result = $this->calculator($con)->negativeLines(self::FROM, self::TO);

        $this->assertSame(['6-2', '6-2', '12-1'], $this->numbers($result));
        $this->assertEqualsCanonicalizing([self::BANK, self::PARENT], [$result->entries[0]->account, $result->entries[1]->account]);
        $this->assertSame('contabilidad/herramientas/pago-recaudo-terceros/ver', $result->entries[2]->reflectPage);
    }

    public function test_the_type_is_the_first_whose_code_is_the_voucher_type_as_a_number_of_any_status(): void
    {
        $con = $this->database();
        $this->voucher($con, 1, 1, '2026-03-02', [[self::BANK, -1, 0]]);
        $this->voucher($con, 15, 1, '2026-03-02', [[self::BANK, -1, 0]]);
        $this->voucher($con, 99, 1, '2026-03-02', [[self::BANK, -1, 0]]);

        $this->assertSame([['Traslado', '1', '1', ''], ['Pago terceros', '15', '5', 'cont-pagotercerosvigant-reflejar.php'], ['', '', '', '']], array_map(
            fn (IntegridadComprobantesEntry $entry): array => [$entry->voucherTypeName, $entry->voucherTypeCode, $entry->voucherCategory, $entry->reflectPage],
            $this->calculator($con)->negativeLines(self::FROM, self::TO)->entries,
        ));
    }

    private function calculator(mysqli $con): IntegridadComprobantesCalculator
    {
        return new IntegridadComprobantesCalculator($this->throwawayConnection());
    }

    /**
     * @return list<string>
     */
    private function numbers(IntegridadComprobantesResult $result): array
    {
        return array_map(fn (IntegridadComprobantesEntry $entry): string => $entry->voucherTypeCode.'-'.$entry->voucherNumber, $result->entries);
    }

    /**
     * @param  list<array{0: string, 1: float|int, 2: float|int}>  $lines  account, debit, credit
     */
    private function voucher(mysqli $con, int $type, int $number, string $date, array $lines, string $status = '1', string $lineStatus = '1', string $concept = 'Concepto'): void
    {
        $statement = $con->prepare('INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (?, ?, ?, ?, 0, 0, 0, 0, ?)');
        $statement->bind_param('iisss', $number, $type, $date, $concept, $status);
        $statement->execute();
        foreach ($lines as $line) {
            $statement = $con->prepare("INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo, numacti, cantarticulo, cedula_catastral)
                VALUES (?, ?, '1001', '01', '', '', ?, ?, ?, '2026', ?, ?, 0, 0, '')");
            $idComp = "{$type} {$number}";
            $statement->bind_param('ssddsii', $idComp, $line[0], $line[1], $line[2], $lineStatus, $type, $number);
            $statement->execute();
        }
    }

    /**
     * Account levels of 1, 1, 2, 2 and 3 digits (an auxiliary account has 9),
     * the NICSP chart with the bank account and its parent, and the voucher
     * types (one inactive).
     */
    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createVoucherTables($con);
        $con->query('CREATE TABLE tipo_comprobante (id_tipo INT, nombre VARCHAR(300), estado VARCHAR(1), codigo VARCHAR(4), fijo VARCHAR(1), id_cat VARCHAR(5), tipo_movimiento INT)');
        $con->query("INSERT INTO tipo_comprobante VALUES (1, 'Egreso', 'S', '6', 'S', '3', 0), (2, 'Nomina', 'S', '12', 'S', '4', 0), (3, 'Pago terceros', 'S', '15', 'S', '5', 0), (4, 'Traslado', 'N', '1', 'S', '1', 0)");
        $con->query('CREATE TABLE nivelesctas (id_nivel INT, nombre VARCHAR(50), digitos INT, estado VARCHAR(1))');
        $con->query("INSERT INTO nivelesctas VALUES (1, 'Clase', 1, 'S'), (2, 'Grupo', 1, 'S'), (3, 'Cuenta', 2, 'S'), (4, 'Subcuenta', 2, 'S'), (5, 'Auxiliar', 3, 'S')");
        $con->query('CREATE TABLE cuentasnicsp (cuenta VARCHAR(20), nombre VARCHAR(200), tipo VARCHAR(20), estado VARCHAR(1))');
        $con->query("INSERT INTO cuentasnicsp VALUES ('".self::BANK."', 'Bancos', 'Auxiliar', 'S'), ('".self::PARENT."', 'Depositos', 'Mayor', 'S')");

        return $con;
    }
}

<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\InconsistenciasDetalle;

use Modules\Contabilidad\InconsistenciasDetalle\InconsistenciasDetalleCalculator;
use Modules\Contabilidad\InconsistenciasDetalle\InconsistenciasDetalleEntry;
use Modules\Contabilidad\InconsistenciasDetalle\InconsistenciasDetalleResult;
use Modules\Contabilidad\ComprobanteReportCriteria;
use Modules\Contabilidad\LegacyNames;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * The calculator reproduces cont-compsincuenta.php and cont-companulados.php,
 * quirks included; each quirk has its own test so a later fix is a
 * deliberate change.
 */
final class InconsistenciasDetalleCalculatorTest extends TestCase
{
    use ThrowawayDatabase;

    private const string BANK = '111005001';

    public function test_the_vouchers_without_account_have_a_blank_na_or_sin_cuenta_line(): void
    {
        $con = $this->database();
        $this->voucher($con, 6, 1, '2026-03-02', [['', 10, 0]]);
        $this->voucher($con, 6, 2, '2026-03-02', [['N/A', 0, 20]]);
        $this->voucher($con, 6, 3, '2026-03-02', [['Sin Cuenta', 5, 5]]);
        $this->voucher($con, 6, 4, '2026-03-02', [[self::BANK, 5, 5]]);

        $this->assertSame(['6-1', '6-2', '6-3'], $this->numbers($this->calculator($con)->withoutAccount($this->march())));
    }

    public function test_a_voucher_without_account_shows_one_of_its_lines_and_its_own_date_and_concept(): void
    {
        $con = $this->database();
        $this->voucher($con, 6, 1, '2026-03-02', [[self::BANK, 99, 0], ['', 10, 0, '900'], ['N/A', 0, 20, '800']], concept: 'Pago luz');

        $result = $this->calculator($con)->withoutAccount($this->march());

        $this->assertCount(1, $result->entries);
        $entry = $result->entries[0];
        $this->assertSame(['Egreso', '6', '3', '1', '2026-03-02', 'Pago luz'], [$entry->voucherTypeName, $entry->voucherTypeCode, $entry->voucherCategory, $entry->voucherNumber, $entry->date, $entry->concept]);
        $this->assertContains([$entry->account, $entry->thirdParty, $entry->debit, $entry->credit], [['', '900', 10.0, 0.0], ['N/A', '800', 0.0, 20.0]]);
        $this->assertSame([0.0, 0.0], [$result->debit, $result->credit]);
    }

    public function test_the_vouchers_without_account_take_annulled_lines_but_only_active_vouchers(): void
    {
        $con = $this->database();
        $this->voucher($con, 6, 1, '2026-03-02', [['', 10, 0]], lineStatus: '0');
        $this->voucher($con, 6, 2, '2026-03-02', [['', 10, 0]], status: '0');
        $this->voucher($con, 6, 3, '2026-04-02', [['', 10, 0]]);

        $this->assertSame(['6-1'], $this->numbers($this->calculator($con)->withoutAccount($this->march())));
    }

    public function test_the_rows_come_by_number_then_type(): void
    {
        $con = $this->database();
        $this->voucher($con, 12, 1, '2026-03-02', [['', 1, 0]]);
        $this->voucher($con, 6, 2, '2026-03-02', [['', 1, 0]]);
        $this->voucher($con, 6, 1, '2026-03-02', [['', 1, 0]]);

        $this->assertSame(['6-1', '12-1', '6-2'], $this->numbers($this->calculator($con)->withoutAccount($this->march())));
        $this->voucher($con, 12, 1, '2026-03-02', [[self::BANK, 1, 0]], lineStatus: '0', header: false);
        $this->voucher($con, 6, 2, '2026-03-02', [[self::BANK, 1, 0]], lineStatus: '0', header: false);
        $this->voucher($con, 6, 1, '2026-03-02', [[self::BANK, 1, 0]], lineStatus: '0', header: false);
        $this->assertSame(['6-1', '12-1', '6-2'], $this->numbers($this->calculator($con)->annulled($this->march())));
    }

    public function test_the_type_filter_compares_the_line_type(): void
    {
        $con = $this->database();
        $this->voucher($con, 6, 1, '2026-03-02', [['', 1, 0]]);
        $this->voucher($con, 12, 1, '2026-03-02', [['', 1, 0]], status: '0');

        $criteria = new ComprobanteReportCriteria('2026-03-01', '2026-03-31', '12');
        $this->assertSame([], $this->numbers($this->calculator($con)->withoutAccount($criteria)));
        $this->assertSame(['12-1'], $this->numbers($this->calculator($con)->annulled($criteria)));
    }

    public function test_the_type_comes_only_from_an_active_type_with_the_same_code(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO tipo_comprobante VALUES (4, 'Inactivo', 'N', '30', 'S', '7', 0)");
        $this->voucher($con, 30, 1, '2026-03-02', [['', 1, 0]]);
        $this->voucher($con, 15, 1, '2026-03-02', [['', 1, 0]]);

        $entries = $this->calculator($con)->withoutAccount($this->march())->entries;

        $this->assertSame([['Pago terceros', '15', '5', 'cont-pagotercerosvigant-reflejar.php'], ['', '', '', '']], array_map(
            fn (InconsistenciasDetalleEntry $entry): array => [$entry->voucherTypeName, $entry->voucherTypeCode, $entry->voucherCategory, $entry->reflectPage],
            $entries,
        ));
    }

    public function test_the_annulled_vouchers_are_annulled_headers_or_active_ones_with_an_annulled_line(): void
    {
        $con = $this->database();
        $this->voucher($con, 6, 1, '2026-03-02', [[self::BANK, 10, 0]], status: '0');
        $this->voucher($con, 6, 2, '2026-03-02', [[self::BANK, 10, 0], [self::BANK, 0, 7, '1001', 'Anulada']], lineStatus: '0');
        $this->voucher($con, 6, 3, '2026-03-02', [[self::BANK, 10, 0]]);
        $this->voucher($con, 6, 4, '2026-03-02', [], status: '0');
        $this->voucher($con, 6, 5, '2026-04-02', [[self::BANK, 10, 0]], status: '0');

        $this->assertSame(['6-1', '6-2'], $this->numbers($this->calculator($con)->annulled($this->march())));
    }

    public function test_an_annulled_voucher_shows_its_line_detail_and_the_totals_add_the_lines_shown(): void
    {
        $con = $this->database();
        $this->voucher($con, 6, 1, '2026-03-02', [[self::BANK, 10, 0, '1001', 'Primera']], status: '0', concept: 'Encabezado');
        $this->voucher($con, 6, 2, '2026-03-03', [[self::BANK, 0, 7.5, '1001', 'Segunda']], status: '0');

        $result = $this->calculator($con)->annulled($this->march());

        $this->assertSame([['Primera', '2026-03-02', self::BANK, '1001', 'Ana Maria Ruiz'], ['Segunda', '2026-03-03', self::BANK, '1001', 'Ana Maria Ruiz']], array_map(
            fn (InconsistenciasDetalleEntry $entry): array => [$entry->concept, $entry->date, $entry->account, $entry->thirdParty, $entry->thirdPartyName],
            $result->entries,
        ));
        $this->assertSame([10.0, 7.5, '10.00', '7.50'], [$result->debit, $result->credit, $result->toArray()['debit_formato'], $result->toArray()['credit_formato']]);
    }

    public function test_the_filter_lists_the_active_types_by_name(): void
    {
        $this->assertSame(['Egreso', 'Nomina', 'Pago terceros'], array_column($this->calculator($this->database())->voucherTypes(), 'name'));
    }

    private function march(): ComprobanteReportCriteria
    {
        return new ComprobanteReportCriteria('2026-03-01', '2026-03-31');
    }

    private function calculator(mysqli $con): InconsistenciasDetalleCalculator
    {
        return new InconsistenciasDetalleCalculator($this->throwawayConnection(), new LegacyNames($con));
    }

    /**
     * @return list<string>
     */
    private function numbers(InconsistenciasDetalleResult $result): array
    {
        return array_map(fn (InconsistenciasDetalleEntry $entry): string => $entry->voucherTypeCode.'-'.$entry->voucherNumber, $result->entries);
    }

    /**
     * @param  list<array{0: string, 1: float|int, 2: float|int, 3?: string, 4?: string}>  $lines  account, debit, credit, third party, detail
     */
    private function voucher(mysqli $con, int $type, int $number, string $date, array $lines, string $status = '1', string $lineStatus = '1', string $concept = 'Concepto', bool $header = true): void
    {
        if ($header) {
            $statement = $con->prepare('INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (?, ?, ?, ?, 0, 0, 0, 0, ?)');
            $statement->bind_param('iisss', $number, $type, $date, $concept, $status);
            $statement->execute();
        }
        foreach ($lines as $line) {
            $statement = $con->prepare("INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo, numacti, cantarticulo, cedula_catastral)
                VALUES (?, ?, ?, '01', ?, '', ?, ?, ?, '2026', ?, ?, 0, 0, 'CAT-1')");
            $idComp = "{$type} {$number}";
            $thirdParty = $line[3] ?? '1001';
            $detail = $line[4] ?? '';
            $statement->bind_param('ssssddsii', $idComp, $line[0], $thirdParty, $detail, $line[1], $line[2], $lineStatus, $type, $number);
            $statement->execute();
        }
    }

    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createVoucherTables($con);
        $con->query('CREATE TABLE tipo_comprobante (id_tipo INT, nombre VARCHAR(300), estado VARCHAR(1), codigo VARCHAR(4), fijo VARCHAR(1), id_cat VARCHAR(5), tipo_movimiento INT)');
        $con->query("INSERT INTO tipo_comprobante VALUES (1, 'Egreso', 'S', '6', 'S', '3', 0), (2, 'Nomina', 'S', '12', 'S', '4', 0), (3, 'Pago terceros', 'S', '15', 'S', '5', 0)");
        $con->query('CREATE TABLE terceros (cedulanit VARCHAR(20), nombre1 VARCHAR(50), nombre2 VARCHAR(50), apellido1 VARCHAR(50), apellido2 VARCHAR(50), razonsocial VARCHAR(200), persona INT NOT NULL DEFAULT 2)');
        $con->query("INSERT INTO terceros (cedulanit, nombre1, nombre2, apellido1, apellido2, razonsocial) VALUES ('1001', 'Ana', 'Maria', 'Ruiz', '', '')");

        return $con;
    }
}

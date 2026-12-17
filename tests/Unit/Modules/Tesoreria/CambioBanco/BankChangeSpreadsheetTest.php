<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\CambioBanco;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use Modules\Tesoreria\CambioBanco\BankChangeRecord;
use Modules\Tesoreria\CambioBanco\BankChangeSearch;
use Modules\Tesoreria\CambioBanco\BankChangeSpreadsheet;
use Modules\Tesoreria\CambioBanco\DisbursementBook;
use Modules\Tesoreria\CambioBanco\DisbursementSummary;
use Modules\Tesoreria\CambioBanco\InternalIncomeReceiptSummary;
use Modules\Tesoreria\CambioBanco\ReceiptBankChangeRecord;
use Modules\Tesoreria\CambioBanco\ReceiptSummary;
use Modules\Tesoreria\CambioBanco\TransferCollectionBankChangeRecord;
use Modules\Tesoreria\CambioBanco\TransferCollectionSummary;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PHPUnit\Framework\TestCase;

final class BankChangeSpreadsheetTest extends TestCase
{
    private const string GENERATED_AT = '12/12/2026 09:00';

    public function test_the_disbursements_list_every_row_under_the_screen_headings_with_their_total(): void
    {
        $sheet = $this->sheet(BankChangeSpreadsheet::disbursements($this->issuer(), 'Modificar banco egreso', DisbursementBook::Regular, new BankChangeSearch('pago', '', 1, null), [
            new DisbursementSummary(120, 45, '2026-03-10', '0012345', 'ANA PEREZ', 1500.5, 'Pago contrato', 'S'),
            new DisbursementSummary(119, 44, '2026-03-09', '900123', 'OBRAS SAS', 2000.0, 'Anticipo', 'S'),
        ], self::GENERATED_AT));

        $this->assertSame('Egresos', $sheet->getTitle());
        $this->assertSame(
            ['Egreso', 'Orden de pago', 'Cédula / Nit', 'Tercero', 'Fecha', 'Valor', 'Concepto', 'Estado'],
            $sheet->rangeToArray('A6:H6', null, false, false)[0],
        );
        $this->assertSame(120, $sheet->getCell('A7')->getValue());
        $this->assertSame('0012345', $sheet->getCell('C7')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('C7')->getDataType());
        $this->assertSame('10/03/2026', $sheet->getCell('E7')->getFormattedValue());
        $this->assertSame(1500.5, $sheet->getCell('F7')->getValue());
        $this->assertSame('Activo', $sheet->getCell('H7')->getValue());
        $this->assertSame('TOTAL 2 EGRESOS', $sheet->getCell('A9')->getValue());
        $this->assertSame(3500.5, $sheet->getCell('F9')->getValue());
        $this->assertStringContainsString('Buscar: pago', $this->text($sheet));
    }

    public function test_the_payroll_disbursements_name_their_payroll_column(): void
    {
        $sheet = $this->sheet(BankChangeSpreadsheet::disbursements($this->issuer(), 'Modificar banco egreso nómina', DisbursementBook::Payroll, new BankChangeSearch(), [
            new DisbursementSummary(7, 3, '2026-03-10', '1001', 'ANA PEREZ', 100.0, 'Nómina marzo', 'S'),
        ], self::GENERATED_AT));

        $this->assertSame('Nómina', $sheet->getCell('B6')->getValue());
        $this->assertSame('TOTAL 1 EGRESO', $sheet->getCell('A8')->getValue());
    }

    public function test_the_disbursement_changes_show_the_accounts_and_payment_methods(): void
    {
        $sheet = $this->sheet(BankChangeSpreadsheet::disbursementChanges($this->issuer(), 'Modificar banco egreso', DisbursementBook::Regular, new BankChangeSearch(), [
            new BankChangeRecord(120, 45, '2026-03-10', 'ANA PEREZ', '2026-03-15', 'jdoe', 'Cuenta errada', '11100501', '11100502', '123-45', '678-90', '', '', 'cheque', 'transferencia'),
        ], self::GENERATED_AT));

        $this->assertSame('Cambios', $sheet->getTitle());
        $this->assertSame(
            ['Egreso', 'Orden de pago', 'Tercero', 'Fecha egreso', 'Fecha cambio', 'Usuario', 'Cuenta anterior', 'Cuenta nueva', 'Medio anterior', 'Medio nuevo', 'Causa'],
            $sheet->rangeToArray('A6:K6', null, false, false)[0],
        );
        $this->assertSame('15/03/2026', $sheet->getCell('E7')->getFormattedValue());
        $this->assertSame('11100501 - 123-45', $sheet->getCell('G7')->getValue());
        $this->assertSame('11100502 - 678-90', $sheet->getCell('H7')->getValue());
        $this->assertSame('Cuenta errada', $sheet->getCell('K7')->getValue());
        $this->assertStringContainsString('1 cambio de banco', $this->text($sheet));
    }

    public function test_the_receipts_leave_the_annulled_and_reversed_ones_out_of_the_total(): void
    {
        $sheet = $this->sheet(BankChangeSpreadsheet::receipts($this->issuer(), 'Modificar banco recibo de caja', new BankChangeSearch('', 'ANA'), [
            new ReceiptSummary(50, 10, '1', '2026-03-10', '1001', 'ANA PEREZ', 300.0, 'Predial 2026', 'S'),
            new ReceiptSummary(49, 9, '2', '2026-03-09', '1001', 'ANA PEREZ', 200.0, 'ICA', 'N'),
            new ReceiptSummary(48, 8, '3', '2026-03-08', '1001', 'ANA PEREZ', 100.0, 'Otro', 'R'),
        ], self::GENERATED_AT));

        $this->assertSame('Recibos', $sheet->getTitle());
        $this->assertSame(
            ['Recibo', 'Liquidación', 'Tipo', 'Cédula / Nit', 'Tercero', 'Fecha', 'Valor', 'Concepto', 'Estado'],
            $sheet->rangeToArray('A6:I6', null, false, false)[0],
        );
        $this->assertSame(['Predial', 'Industria y Comercio', 'Otros Recaudos'], [$sheet->getCell('C7')->getValue(), $sheet->getCell('C8')->getValue(), $sheet->getCell('C9')->getValue()]);
        $this->assertSame(['Activo', 'Anulado', 'Reversado'], [$sheet->getCell('I7')->getValue(), $sheet->getCell('I8')->getValue(), $sheet->getCell('I9')->getValue()]);
        $this->assertSame('TOTAL 1 RECIBO', $sheet->getCell('A10')->getValue());
        $this->assertSame(300.0, $sheet->getCell('G10')->getValue());
        $this->assertStringContainsString('2 recibos anulados o reversados, fuera del total', $this->text($sheet));
        $this->assertStringContainsString('Tercero: ANA', $this->text($sheet));
    }

    public function test_the_internal_income_receipts_show_who_collected_them(): void
    {
        $sheet = $this->sheet(BankChangeSpreadsheet::internalIncomeReceipts($this->issuer(), 'Modificar banco ingresos internos', new BankChangeSearch(), [
            new InternalIncomeReceiptSummary(30, 5, '2026-03-10', 'banco', '1001', 'ANA PEREZ', 80.0, 'Arriendo', 'S'),
        ], self::GENERATED_AT));

        $this->assertSame('Recaudado', $sheet->getCell('C6')->getValue());
        $this->assertSame('Banco', $sheet->getCell('C7')->getValue());
        $this->assertSame('TOTAL 1 RECIBO', $sheet->getCell('A8')->getValue());
        $this->assertStringContainsString('Sin filtros', $this->text($sheet));
    }

    public function test_the_transfer_collections_show_their_payment_medium(): void
    {
        $sheet = $this->sheet(BankChangeSpreadsheet::transferCollections($this->issuer(), 'Modificar banco recaudo transferencia', new BankChangeSearch(), [
            new TransferCollectionSummary(70, 12, '1', '2026-03-10', '1001', 'ANA PEREZ', 90.0, 'Transferencia', 'S'),
            new TransferCollectionSummary(69, 11, '2', '2026-03-09', '1001', 'ANA PEREZ', 60.0, 'Transferencia', 'S'),
        ], self::GENERATED_AT));

        $this->assertSame('Recaudos', $sheet->getTitle());
        $this->assertSame(['Recaudo', 'Medio de pago'], [$sheet->getCell('A6')->getValue(), $sheet->getCell('C6')->getValue()]);
        $this->assertSame(['CSF', 'SSF'], [$sheet->getCell('C7')->getValue(), $sheet->getCell('C8')->getValue()]);
        $this->assertSame('TOTAL 2 RECAUDOS', $sheet->getCell('A9')->getValue());
        $this->assertSame(150.0, $sheet->getCell('G9')->getValue());
    }

    public function test_the_receipt_changes_show_the_change_time_as_the_screen(): void
    {
        $sheet = $this->sheet(BankChangeSpreadsheet::receiptChanges($this->issuer(), 'Modificar banco recibo de caja', new BankChangeSearch(), [
            new ReceiptBankChangeRecord(50, '2026-03-10', 'ANA PEREZ', '2026-03-15 14:30:59', 'Juan Doe', '0123-45', '0678-90', 'Banco errado'),
            new ReceiptBankChangeRecord(49, '2026-03-09', 'ANA PEREZ', '2026-03-16 08:05:00', 'Juan Doe', '0678-90', '0123-45', 'Reverso'),
        ], self::GENERATED_AT));

        $this->assertSame(
            ['Recibo', 'Tercero', 'Fecha recibo', 'Fecha cambio', 'Usuario', 'Cuenta anterior', 'Cuenta nueva', 'Causa'],
            $sheet->rangeToArray('A6:H6', null, false, false)[0],
        );
        $this->assertSame('10/03/2026', $sheet->getCell('C7')->getFormattedValue());
        $this->assertSame('15/03/2026 14:30', $sheet->getCell('D7')->getValue());
        $this->assertSame('0123-45', $sheet->getCell('F7')->getValue());
        $this->assertStringContainsString('2 cambios de banco', $this->text($sheet));
    }

    public function test_the_transfer_collection_changes_name_the_collection_columns(): void
    {
        $sheet = $this->sheet(BankChangeSpreadsheet::transferCollectionChanges($this->issuer(), 'Modificar banco recaudo transferencia', new BankChangeSearch(), [
            new TransferCollectionBankChangeRecord(70, '2026-03-10', 'ANA PEREZ', '2026-03-15 14:30:00', 'Juan Doe', '0123-45', '0678-90', 'Banco errado'),
        ], self::GENERATED_AT));

        $this->assertSame(['Recaudo', 'Fecha recaudo'], [$sheet->getCell('A6')->getValue(), $sheet->getCell('C6')->getValue()]);
        $this->assertSame(70, $sheet->getCell('A7')->getValue());
        $this->assertSame('Banco errado', $sheet->getCell('H7')->getValue());
    }

    public function test_an_empty_search_keeps_its_headings_and_a_zero_total(): void
    {
        $sheet = $this->sheet(BankChangeSpreadsheet::receipts($this->issuer(), 'Modificar banco recibo de caja', new BankChangeSearch(), [], self::GENERATED_AT));

        $this->assertSame('Recibo', $sheet->getCell('A6')->getValue());
        $this->assertSame('TOTAL 0 RECIBOS', $sheet->getCell('A7')->getValue());
    }

    public function test_the_file_name_follows_the_tab(): void
    {
        $this->assertSame('cambio_banco_egresos_nomina_cambios.xlsx', BankChangeSpreadsheet::fileName('egresos nomina cambios'));
        $this->assertSame('cambio_banco_recibos_caja.xlsx', BankChangeSpreadsheet::fileName('recibos caja'));
    }

    private function issuer(): Issuer
    {
        return new Issuer('MUNICIPIO', '800123-1');
    }

    private function sheet(ListingSpreadsheet $spreadsheet): Worksheet
    {
        return $spreadsheet->build()->getActiveSheet();
    }

    /**
     * Every value on the sheet, to look for the filters and notes wherever
     * the layout puts them.
     */
    private function text(Worksheet $sheet): string
    {
        $values = [];
        foreach ($sheet->toArray(null, false, false, false) as $row) {
            foreach ($row as $value) {
                if ($value !== null) {
                    $values[] = (string) $value;
                }
            }
        }

        return implode("\n", $values);
    }
}

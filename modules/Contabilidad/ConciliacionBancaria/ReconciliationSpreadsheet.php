<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ConciliacionBancaria;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel of the Conciliación bancaria screen, in the interface palette
 * (see ListingSpreadsheet): the account and the period under the title; the
 * not reconciled vouchers (unless the "Exportar conciliados" switch is on)
 * and the reconciled ones (with the switch on, or for "Exportar Excel
 * Todos"), each section under its band and closed by its debits and
 * credits; and the balances as the screen shows them in the notes.
 *
 *     $spreadsheet = (new ReconciliationSpreadsheet($issuer, $export, '11/12/2026 10:30', Branding::logoPath()))->build();
 */
final readonly class ReconciliationSpreadsheet
{
    public const string FILE_NAME = 'conciliacion_bancaria.xlsx';

    private const array COLUMNS = [
        ['title' => 'Id', 'width' => 9, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Fecha', 'width' => 11, 'type' => ListingSpreadsheet::DATE],
        ['title' => 'Nombre comprobante', 'width' => 26],
        ['title' => 'Nro', 'width' => 10, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'C.C', 'width' => 6, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Tercero', 'width' => 30],
        ['title' => 'Detalle', 'width' => 40],
        ['title' => 'Fecha de conciliación', 'width' => 13, 'type' => ListingSpreadsheet::DATE],
        ['title' => 'Débito', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Crédito', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
    ];

    /**
     * @param  string  $generatedAt  when the file was made, as shown under the title
     * @param  string  $logoPath  the entity logo, left out when the file does not exist
     */
    public function __construct(
        private Issuer $issuer,
        private ReconciliationExport $export,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $export = $this->export;
        $rows = [
            ...$this->section('No conciliados', $export->pendingSection()),
            ...$this->section('Conciliados', $export->reconciledSection($export->includeAll)),
        ];

        return (new ListingSpreadsheet(
            $this->issuer,
            'Conciliación bancaria',
            'Cuenta '.$export->account.' - '.$export->accountName.'   ·   Del '.ReconciliationExport::displayDate($export->dateFrom).' al '.ReconciliationExport::displayDate($export->dateTo),
            self::COLUMNS,
            $rows,
            $this->generatedAt,
            notes: $this->balances(),
            logoPath: $this->logoPath,
            sheetName: 'Conciliación',
            subject: 'Contabilidad',
        ))->build();
    }

    /**
     * The balances as the screen shows them, one line per block of its
     * header.
     *
     * @return list<string>
     */
    public function balances(): array
    {
        $export = $this->export;
        $money = BankReconciliationLine::money(...);

        return [
            'Saldo extracto bancario: '.$money($export->statementBalance)
                .'   ·   Saldo inicial libros: '.$money($export->openingBalance)
                .'   ·   Saldo final libros: '.$money($export->closingBalance),
            'No conciliados: débito '.$money($export->pendingDebit).', crédito '.$money($export->pendingCredit)
                .'   ·   Conciliados: débito '.$money($export->reconciledDebit).', crédito '.$money($export->reconciledCredit),
            'Saldo extracto calculado: '.$money($export->calculatedStatementBalance)
                .'   ·   Diferencia: '.$money($export->difference)
                .'   ·   Estado: '.$export->statusLabel(),
        ];
    }

    /**
     * A band with the section's name, its vouchers and their debits and
     * credits; nothing when it has no vouchers.
     *
     * @param  list<ReconciliationEntry>  $entries
     * @return list<array{cells: list<string|int|float|null>, kind: string}>
     */
    private function section(string $title, array $entries): array
    {
        if ($entries === []) {
            return [];
        }

        $rows = [ListingSpreadsheet::row([$title], ListingSpreadsheet::GROUP)];
        $debit = $credit = 0.0;
        foreach ($entries as $entry) {
            $debit += $entry->debit;
            $credit += $entry->credit;
            $rows[] = ListingSpreadsheet::row([
                $entry->lineId,
                $entry->date,
                $entry->voucherTypeName,
                $entry->voucherNumber,
                $entry->costCenter,
                $entry->thirdPartyName,
                $entry->concept,
                $entry->reconciliationDate,
                $entry->debit,
                $entry->credit,
            ]);
        }
        $rows[] = ListingSpreadsheet::row(['', '', '', '', '', '', 'Total '.mb_strtolower($title), '', $debit, $credit], ListingSpreadsheet::SUBTOTAL);

        return $rows;
    }
}

<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CambioBanco;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;

/**
 * The Excel of the Tesorería > Cambio de banco searches: whichever tab the
 * screen shows (the documents that can change bank, or the history of the
 * changes), with every row of the search, not only the page on screen, and
 * the columns of the screen's table. The documents carry the total of the
 * active ones; the annulled and reversed ones are in grey and left out of
 * it.
 *
 *     $spreadsheet = BankChangeSpreadsheet::receipts($issuer, 'Modificar banco recibo de caja', $search, $rows, '12/12/2026 10:30', Branding::logoPath())->build();
 */
final class BankChangeSpreadsheet
{
    private const string ACTIVE = 'S';

    /**
     * Modificar banco egreso (and egreso nómina) › Egresos.
     *
     * @param  list<DisbursementSummary>  $disbursements
     */
    public static function disbursements(Issuer $issuer, string $title, DisbursementBook $book, BankChangeSearch $search, array $disbursements, string $generatedAt, string $logoPath = ''): ListingSpreadsheet
    {
        $columns = [
            ['title' => 'Egreso', 'width' => 10, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => $book === DisbursementBook::Payroll ? 'Nómina' : 'Orden de pago', 'width' => 12, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Cédula / Nit', 'width' => 15, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Tercero', 'width' => 32],
            ['title' => 'Fecha', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
            ['title' => 'Valor', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Concepto', 'width' => 60],
            ['title' => 'Estado', 'width' => 11, 'type' => ListingSpreadsheet::CODE],
        ];
        $rows = array_map(fn (DisbursementSummary $row): array => self::documentRow(
            [$row->number, $row->paymentOrder, $row->thirdParty, $row->thirdPartyName, $row->date, $row->value, $row->concept, ReceiptBankDetails::statusLabel($row->status)],
            $row->status,
        ), $disbursements);

        return self::documents($issuer, $title, 'Egresos', $search, $columns, $rows, array_map(fn (DisbursementSummary $row): array => [$row->status, $row->value], $disbursements), 'egreso', 'egresos', $generatedAt, $logoPath);
    }

    /**
     * Modificar banco egreso (and egreso nómina) › Cambios.
     *
     * @param  list<BankChangeRecord>  $changes
     */
    public static function disbursementChanges(Issuer $issuer, string $title, DisbursementBook $book, BankChangeSearch $search, array $changes, string $generatedAt, string $logoPath = ''): ListingSpreadsheet
    {
        $columns = [
            ['title' => 'Egreso', 'width' => 10, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => $book === DisbursementBook::Payroll ? 'Nómina' : 'Orden de pago', 'width' => 12, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Tercero', 'width' => 30],
            ['title' => 'Fecha egreso', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
            ['title' => 'Fecha cambio', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
            ['title' => 'Usuario', 'width' => 16],
            ['title' => 'Cuenta anterior', 'width' => 24],
            ['title' => 'Cuenta nueva', 'width' => 24],
            ['title' => 'Medio anterior', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Medio nuevo', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Causa', 'width' => 45],
        ];
        $rows = array_map(function (BankChangeRecord $change): array {
            $line = $change->toArray();

            return ListingSpreadsheet::row([
                $change->disbursement,
                $change->paymentOrder,
                $change->thirdPartyName,
                $change->disbursementDate,
                $change->changedOn,
                $change->user,
                self::account($change->previousAccount, $change->previousBankAccountNumber),
                self::account($change->newAccount, $change->newBankAccountNumber),
                $line['previous_method'],
                $line['new_method'],
                $change->reason,
            ]);
        }, $changes);

        return self::changes($issuer, $title, $search, $columns, $rows, $generatedAt, $logoPath);
    }

    /**
     * Modificar banco recibo de caja › Recibos.
     *
     * @param  list<ReceiptSummary>  $receipts
     */
    public static function receipts(Issuer $issuer, string $title, BankChangeSearch $search, array $receipts, string $generatedAt, string $logoPath = ''): ListingSpreadsheet
    {
        $rows = array_map(fn (ReceiptSummary $row): array => self::documentRow(
            [$row->number, $row->settlement, ReceiptType::labelOf($row->type), $row->thirdParty, $row->thirdPartyName, $row->date, $row->value, $row->concept, ReceiptBankDetails::statusLabel($row->status)],
            $row->status,
        ), $receipts);

        return self::documents(
            $issuer,
            $title,
            'Recibos',
            $search,
            self::receiptColumns('Recibo', 'Tipo'),
            $rows,
            array_map(fn (ReceiptSummary $row): array => [$row->status, $row->value], $receipts),
            'recibo',
            'recibos',
            $generatedAt,
            $logoPath,
        );
    }

    /**
     * Modificar banco ingresos internos › Recibos.
     *
     * @param  list<InternalIncomeReceiptSummary>  $receipts
     */
    public static function internalIncomeReceipts(Issuer $issuer, string $title, BankChangeSearch $search, array $receipts, string $generatedAt, string $logoPath = ''): ListingSpreadsheet
    {
        $rows = array_map(fn (InternalIncomeReceiptSummary $row): array => self::documentRow(
            [$row->number, $row->settlement, mb_convert_case($row->collectedBy, MB_CASE_TITLE), $row->thirdParty, $row->thirdPartyName, $row->date, $row->value, $row->concept, ReceiptBankDetails::statusLabel($row->status)],
            $row->status,
        ), $receipts);

        return self::documents(
            $issuer,
            $title,
            'Recibos',
            $search,
            self::receiptColumns('Recibo', 'Recaudado'),
            $rows,
            array_map(fn (InternalIncomeReceiptSummary $row): array => [$row->status, $row->value], $receipts),
            'recibo',
            'recibos',
            $generatedAt,
            $logoPath,
        );
    }

    /**
     * Modificar banco recaudo transferencia › Recaudos.
     *
     * @param  list<TransferCollectionSummary>  $collections
     */
    public static function transferCollections(Issuer $issuer, string $title, BankChangeSearch $search, array $collections, string $generatedAt, string $logoPath = ''): ListingSpreadsheet
    {
        $rows = array_map(fn (TransferCollectionSummary $row): array => self::documentRow(
            [$row->number, $row->settlement, TransferCollectionBankDetails::paymentMediumLabel($row->paymentMedium), $row->thirdParty, $row->thirdPartyName, $row->date, $row->value, $row->concept, ReceiptBankDetails::statusLabel($row->status)],
            $row->status,
        ), $collections);

        return self::documents(
            $issuer,
            $title,
            'Recaudos',
            $search,
            self::receiptColumns('Recaudo', 'Medio de pago'),
            $rows,
            array_map(fn (TransferCollectionSummary $row): array => [$row->status, $row->value], $collections),
            'recaudo',
            'recaudos',
            $generatedAt,
            $logoPath,
        );
    }

    /**
     * Modificar banco recibo de caja / ingresos internos › Cambios.
     *
     * @param  list<ReceiptBankChangeRecord>  $changes
     */
    public static function receiptChanges(Issuer $issuer, string $title, BankChangeSearch $search, array $changes, string $generatedAt, string $logoPath = ''): ListingSpreadsheet
    {
        $rows = array_map(fn (ReceiptBankChangeRecord $change): array => ListingSpreadsheet::row([
            $change->receipt, $change->thirdPartyName, $change->receiptDate, self::dateTime($change->changedAt), $change->user,
            $change->previousBankAccountNumber, $change->newBankAccountNumber, $change->reason,
        ]), $changes);

        return self::changes($issuer, $title, $search, self::receiptChangeColumns('Recibo'), $rows, $generatedAt, $logoPath);
    }

    /**
     * Modificar banco recaudo transferencia › Cambios.
     *
     * @param  list<TransferCollectionBankChangeRecord>  $changes
     */
    public static function transferCollectionChanges(Issuer $issuer, string $title, BankChangeSearch $search, array $changes, string $generatedAt, string $logoPath = ''): ListingSpreadsheet
    {
        $rows = array_map(fn (TransferCollectionBankChangeRecord $change): array => ListingSpreadsheet::row([
            $change->collection, $change->thirdPartyName, $change->collectionDate, self::dateTime($change->changedAt), $change->user,
            $change->previousBankAccountNumber, $change->newBankAccountNumber, $change->reason,
        ]), $changes);

        return self::changes($issuer, $title, $search, self::receiptChangeColumns('Recaudo'), $rows, $generatedAt, $logoPath);
    }

    /**
     * The filters as the line under the title shows them.
     */
    public static function filterLabel(BankChangeSearch $search): string
    {
        $filters = array_filter([
            $search->term !== '' ? 'Buscar: '.$search->term : '',
            $search->thirdParty !== '' ? 'Tercero: '.$search->thirdParty : '',
        ]);

        return $filters === [] ? 'Sin filtros' : implode('   ·   ', $filters);
    }

    /**
     * The file name of a tab's Excel, e.g. "cambio_banco_recibos.xlsx".
     */
    public static function fileName(string $tab): string
    {
        return 'cambio_banco_'.preg_replace('/[^a-z0-9]+/', '_', mb_strtolower($tab)).'.xlsx';
    }

    /**
     * @return list<array{title: string, width: int, type?: string}>
     */
    private static function receiptColumns(string $document, string $kind): array
    {
        return [
            ['title' => $document, 'width' => 10, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Liquidación', 'width' => 11, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => $kind, 'width' => 16, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Cédula / Nit', 'width' => 15, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Tercero', 'width' => 32],
            ['title' => 'Fecha', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
            ['title' => 'Valor', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Concepto', 'width' => 55],
            ['title' => 'Estado', 'width' => 11, 'type' => ListingSpreadsheet::CODE],
        ];
    }

    /**
     * @return list<array{title: string, width: int, type?: string}>
     */
    private static function receiptChangeColumns(string $document): array
    {
        return [
            ['title' => $document, 'width' => 10, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Tercero', 'width' => 32],
            ['title' => 'Fecha '.mb_strtolower($document), 'width' => 12, 'type' => ListingSpreadsheet::DATE],
            ['title' => 'Fecha cambio', 'width' => 16, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Usuario', 'width' => 22],
            ['title' => 'Cuenta anterior', 'width' => 20, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Cuenta nueva', 'width' => 20, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Causa', 'width' => 50],
        ];
    }

    /**
     * @param  list<string|int|float>  $cells
     * @return array{cells: list<string|int|float|null>, kind: string}
     */
    private static function documentRow(array $cells, string $status): array
    {
        return ListingSpreadsheet::row($cells, $status === self::ACTIVE ? '' : ListingSpreadsheet::MUTED);
    }

    /**
     * @param  list<array{title: string, width: int, type?: string}>  $columns
     * @param  list<array{cells: list<string|int|float|null>, kind: string}>  $rows
     * @param  list<array{string, float}>  $values  status and value of each document
     */
    private static function documents(Issuer $issuer, string $title, string $tab, BankChangeSearch $search, array $columns, array $rows, array $values, string $singular, string $plural, string $generatedAt, string $logoPath): ListingSpreadsheet
    {
        $active = array_filter($values, fn (array $value): bool => $value[0] === self::ACTIVE);
        $total = array_sum(array_column($active, 1));
        $void = count($values) - count($active);
        $valueColumn = (int) array_search('Valor', array_column($columns, 'title'), true);

        return new ListingSpreadsheet(
            $issuer,
            "{$title} - {$tab}",
            self::filterLabel($search),
            $columns,
            $rows,
            $generatedAt,
            totals: [
                'label' => count($active) === 1 ? 'TOTAL 1 '.mb_strtoupper($singular) : 'TOTAL '.count($active).' '.mb_strtoupper($plural),
                'values' => [$valueColumn => $total],
            ],
            notes: $void === 0 ? [] : [$void === 1 ? "1 {$singular} anulado o reversado, fuera del total" : "{$void} {$plural} anulados o reversados, fuera del total"],
            logoPath: $logoPath,
            sheetName: $tab,
            subject: 'Tesorería',
        );
    }

    /**
     * @param  list<array{title: string, width: int, type?: string}>  $columns
     * @param  list<array{cells: list<string|int|float|null>, kind: string}>  $rows
     */
    private static function changes(Issuer $issuer, string $title, BankChangeSearch $search, array $columns, array $rows, string $generatedAt, string $logoPath): ListingSpreadsheet
    {
        return new ListingSpreadsheet(
            $issuer,
            "{$title} - Cambios",
            self::filterLabel($search),
            $columns,
            $rows,
            $generatedAt,
            notes: [count($rows) === 1 ? '1 cambio de banco' : count($rows).' cambios de banco'],
            logoPath: $logoPath,
            sheetName: 'Cambios',
            subject: 'Tesorería',
        );
    }

    private static function account(string $account, string $number): string
    {
        return implode(' - ', array_filter([trim($account), trim($number)], fn (string $part): bool => $part !== ''));
    }

    /**
     * Y-m-d H:i:s as d/m/Y H:i, as the screen shows it.
     */
    private static function dateTime(string $value): string
    {
        $parts = explode(' ', trim($value), 2);
        $date = explode('-', $parts[0]);
        $day = count($date) === 3 ? "{$date[2]}/{$date[1]}/{$date[0]}" : $parts[0];

        return trim($day.' '.substr($parts[1] ?? '', 0, 5));
    }
}

<?php

declare(strict_types=1);

namespace Modules\Contabilidad\EstadoComprobantes;

use App\Spreadsheet\ListingSpreadsheet;

/**
 * The Contabilidad > Herramientas > Estado comprobantes report screens that
 * list vouchers, with what their Excel holds: the title, the file name and
 * the columns of the screen's table (the reflect icon left out), each read
 * from a key of the report's toArray() rows, and the totals the table shows
 * under them.
 */
enum ComprobanteStatusReport: string
{
    case RepeatedHeaders = 'repeated_headers';
    case Annulled = 'annulled';
    case Complete = 'complete';
    case Unbalanced = 'unbalanced';
    case UnbalancedByCostCenter = 'unbalanced_by_cost_center';
    case Incomplete = 'incomplete';
    case NegativeLines = 'negative_lines';
    case Unposted = 'unposted';
    case WithoutAccount = 'without_account';
    case UnusedNumbers = 'unused_numbers';
    case NonAuxiliaryAccounts = 'non_auxiliary_accounts';
    case UnknownAccounts = 'unknown_accounts';

    public function title(): string
    {
        return match ($this) {
            self::RepeatedHeaders => 'Cabeceras repetidas',
            self::Annulled => 'Comprobantes anulados',
            self::Complete => 'Comprobantes completos',
            self::Unbalanced => 'Comprobantes descuadrados',
            self::UnbalancedByCostCenter => 'Comprobantes descuadrados por centro de costo',
            self::Incomplete => 'Comprobantes incompletos',
            self::NegativeLines => 'Comprobantes con valores negativos',
            self::Unposted => 'Comprobantes sin contabilización',
            self::WithoutAccount => 'Comprobantes sin cuenta',
            self::UnusedNumbers => 'Comprobantes sin utilizar',
            self::NonAuxiliaryAccounts => 'Cuentas no auxiliares',
            self::UnknownAccounts => 'Cuentas no existentes',
        };
    }

    public function fileName(): string
    {
        $ascii = strtr(mb_strtolower($this->title()), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n']);

        return trim((string) preg_replace('/[^a-z0-9]+/', '_', $ascii), '_').'.xlsx';
    }

    /**
     * The columns, in the screen's order.
     *
     * @return list<array{key: string, title: string, width: int, type: string}>
     */
    public function columns(): array
    {
        $type = ['key' => 'voucher_type_name', 'title' => 'Tipo comprobante', 'width' => 26, 'type' => ListingSpreadsheet::TEXT];
        $number = ['key' => 'voucher_number', 'title' => 'Comprobante', 'width' => 13, 'type' => ListingSpreadsheet::NUMBER];
        $date = ['key' => 'date', 'title' => 'Fecha', 'width' => 12, 'type' => ListingSpreadsheet::DATE];
        $concept = ['key' => 'concept', 'title' => 'Concepto', 'width' => 50, 'type' => ListingSpreadsheet::TEXT];
        $description = ['key' => 'description', 'title' => 'Concepto', 'width' => 50, 'type' => ListingSpreadsheet::TEXT];
        $account = ['key' => 'account', 'title' => 'Cuenta', 'width' => 16, 'type' => ListingSpreadsheet::CODE];
        $amount = fn (string $key, string $title): array => ['key' => $key, 'title' => $title, 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT];

        return match ($this) {
            self::RepeatedHeaders => [$type, $number, $date, ['title' => 'Objeto'] + $concept],
            self::Annulled => [$type, $number, $date, $account, ['key' => 'third_party_name', 'title' => 'Tercero', 'width' => 32, 'type' => ListingSpreadsheet::TEXT], $concept, $amount('debit', 'Débito'), $amount('credit', 'Crédito')],
            self::Complete => [$type, $number, $date, $concept, $amount('line_debit', 'Débito'), $amount('line_credit', 'Crédito')],
            self::Unbalanced => [$type, $number, $date, $description, $amount('debit', 'Débito'), $amount('credit', 'Crédito')],
            self::UnbalancedByCostCenter => [$type, $number, $date, $description, ['key' => 'cost_center', 'title' => 'CC', 'width' => 8, 'type' => ListingSpreadsheet::CODE], $amount('debit', 'Débito'), $amount('credit', 'Crédito')],
            self::Incomplete => [$type, $number, $date, $concept, $amount('header_debit', 'Débito'), $amount('header_credit', 'Crédito'), $amount('line_debit', 'Débito detalle'), $amount('line_credit', 'Crédito detalle')],
            self::NegativeLines, self::UnknownAccounts => [$type, $number, $date, $account],
            self::Unposted => [$type, $number, $date, $concept],
            self::WithoutAccount => [$type, $number, $date, ['key' => 'third_party', 'title' => 'Tercero', 'width' => 15, 'type' => ListingSpreadsheet::CODE], ['key' => 'third_party_name', 'title' => 'Nombre', 'width' => 32, 'type' => ListingSpreadsheet::TEXT], $concept, $amount('debit', 'Débito'), $amount('credit', 'Crédito')],
            self::UnusedNumbers => [$type, $number],
            self::NonAuxiliaryAccounts => [$type, $number, $date, $account, $amount('debit', 'Débito'), $amount('credit', 'Crédito')],
        };
    }

    /**
     * The keys of the report's totals, column key => report key, for the
     * screens whose table ends in a total row.
     *
     * @return array<string, string>
     */
    public function totals(): array
    {
        return match ($this) {
            self::Annulled, self::NonAuxiliaryAccounts => ['debit' => 'debit', 'credit' => 'credit'],
            self::Complete => ['line_debit' => 'line_debit', 'line_credit' => 'line_credit'],
            self::Unbalanced, self::UnbalancedByCostCenter => ['debit' => 'total_debits', 'credit' => 'total_credits'],
            self::Incomplete => ['header_debit' => 'header_debit', 'header_credit' => 'header_credit', 'line_debit' => 'line_debit', 'line_credit' => 'line_credit'],
            default => [],
        };
    }

    /** The noun counted under the rows ("12 comprobantes"). */
    public function noun(): string
    {
        return match ($this) {
            self::UnusedNumbers => 'número',
            self::NegativeLines, self::NonAuxiliaryAccounts, self::UnknownAccounts, self::RepeatedHeaders => 'fila',
            default => 'comprobante',
        };
    }
}

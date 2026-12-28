<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CambioBanco;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * Los dos Excel de Cambio de banco: los documentos de Buscar y el historial. Los
 * dos llevan todas las filas de la búsqueda, no solo la página en pantalla.
 *
 *     $spreadsheet = CambioBancoSpreadsheet::documents($issuer, TipoDocumento::Egreso, $search, $rows, '12/12/2026 10:30');
 */
final class CambioBancoSpreadsheet
{
    public const string HISTORY_FILE = 'cambios_de_banco.xlsx';

    public static function documentsFile(TipoDocumento $type): string
    {
        return 'cambio_banco_'.str_replace('-', '_', $type->value).'.xlsx';
    }

    /**
     * Los anulados salen en gris y no suman.
     *
     * @param  list<array{number: int, date: string, related: string, third_party: string, third_party_name: string, concept: string, account_number: string, bank_name: string, value: float, changes: int, status: string, status_label: string}>  $documents  las de DocumentoBancoRepository::search()
     */
    public static function documents(Issuer $issuer, TipoDocumento $type, DocumentoBancoSearch $search, array $documents, string $generatedAt, string $logoPath = ''): Spreadsheet
    {
        $ficha = $type->ficha();
        $columns = [
            ['title' => 'Número', 'width' => 11, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Fecha', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
            ['title' => $ficha->related[0] ?? 'Origen', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Cédula / Nit', 'width' => 15, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Tercero', 'width' => 34, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Concepto', 'width' => 55, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Cuenta bancaria', 'width' => 22, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Banco', 'width' => 28, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Valor', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Cambios de banco', 'width' => 18, 'type' => ListingSpreadsheet::CODE],
        ];
        $rows = array_map(static fn (array $row): array => ListingSpreadsheet::row(
            [$row['number'], $row['date'], $row['related'], $row['third_party'], $row['third_party_name'], $row['concept'], $row['account_number'], $row['bank_name'], $row['value'], $row['status_label']],
            $row['status'] === DocumentoBanco::INACTIVE ? ListingSpreadsheet::MUTED : '',
        ), $documents);
        $active = array_filter($documents, static fn (array $row): bool => $row['status'] !== DocumentoBanco::INACTIVE);

        return (new ListingSpreadsheet(
            $issuer,
            'Cambio de banco - '.$ficha->plural,
            $search->label($ficha),
            $columns,
            $rows,
            $generatedAt,
            totals: ['label' => 'TOTAL ACTIVOS: '.count($active), 'values' => [8 => round(array_sum(array_column($active, 'value')), 2)]],
            logoPath: $logoPath,
            sheetName: 'Documentos',
            subject: 'Tesorería',
        ))->build();
    }

    /**
     * @param  list<CambioRegistrado>  $changes
     */
    public static function history(Issuer $issuer, HistorialSearch $search, array $changes, string $generatedAt, string $logoPath = ''): Spreadsheet
    {
        $columns = [
            ['title' => 'Documento', 'width' => 32, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Número', 'width' => 11, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Cambio', 'width' => 9, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Fecha', 'width' => 18, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Usuario', 'width' => 30, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Cuenta anterior', 'width' => 22, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Contable anterior', 'width' => 17, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Cuenta nueva', 'width' => 22, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Contable nueva', 'width' => 17, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Pago anterior', 'width' => 22, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Pago nuevo', 'width' => 22, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Causa', 'width' => 60, 'type' => ListingSpreadsheet::TEXT],
        ];
        $rows = array_map(static function (CambioRegistrado $change): array {
            $row = $change->toArray();

            return ListingSpreadsheet::row([
                $row['type_label'], $row['number'], $row['order'], self::dateTime($change->changedAt), $row['user'],
                $row['previous_number'], $row['previous_account'], $row['new_number'], $row['new_account'],
                $row['previous_payment'], $row['new_payment'], $row['reason'],
            ]);
        }, $changes);

        return (new ListingSpreadsheet(
            $issuer,
            'Historial de cambios de banco',
            $search->label(),
            $columns,
            $rows,
            $generatedAt,
            notes: [count($changes) === 1 ? '1 cambio de banco' : count($changes).' cambios de banco'],
            logoPath: $logoPath,
            sheetName: 'Cambios',
            subject: 'Tesorería',
        ))->build();
    }

    /** "2026-12-12 10:30:00" → "12/12/2026 10:30". */
    private static function dateTime(string $value): string
    {
        [$date, $time] = [...explode(' ', $value, 2), ''];

        return trim(implode('/', array_reverse(explode('-', $date))).' '.($time === '00:00:00' ? '' : substr($time, 0, 5)));
    }
}

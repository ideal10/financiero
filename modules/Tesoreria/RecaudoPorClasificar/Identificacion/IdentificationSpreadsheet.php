<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoPorClasificar\Identificacion;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel of the Identificar recaudo por clasificar Buscar screen, on the
 * shared listing layout: the entity (with its logo), the title and the
 * filters on top, then one row per identification in the columns of the
 * screen's table (plus the collection it identified and the taxpayer's
 * document), the annulled and reversed ones in grey, and the total of the
 * others at the bottom. Every identification of the search is listed, not
 * only the page on screen.
 *
 *     $spreadsheet = (new IdentificationSpreadsheet($issuer, $search, $repository->search($search), '12/12/2026 10:30'))->build();
 */
final readonly class IdentificationSpreadsheet
{
    public const string FILE_NAME = 'ingresos_identificados.xlsx';

    public const string TITLE = 'Ingresos identificados';

    /** Status => label; any other status is shown as it is stored. */
    public const array STATUSES = ['S' => 'Activo', 'P' => 'Activo', 'N' => 'Anulado', 'R' => 'Reversado'];

    /** The statuses left out of the total. */
    private const array VOID_STATUSES = ['N', 'R'];

    /**
     * @param  list<array{number: string, collection: string, date: string, concept: string, third_party: string, third_party_name: string, value: float, status: string}>  $rows  as IdentificationRepository::search() returns them
     * @param  string  $generatedAt  when the file was made, as shown under the title
     * @param  string  $logoPath  the entity logo, left out when the file does not exist
     */
    public function __construct(
        private Issuer $issuer,
        private IdentificationSearch $search,
        private array $rows,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $columns = [
            ['title' => 'Número', 'width' => 11, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Recaudo', 'width' => 11, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Concepto', 'width' => 46, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Fecha', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
            ['title' => 'Documento', 'width' => 15, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Contribuyente', 'width' => 34, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Valor', 'width' => 16, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Estado', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
        ];

        $rows = [];
        $total = 0.0;
        $counted = 0;
        foreach ($this->rows as $identification) {
            $isVoid = in_array($identification['status'], self::VOID_STATUSES, true);
            if (! $isVoid) {
                $total += $identification['value'];
                $counted++;
            }
            $rows[] = ListingSpreadsheet::row([
                $identification['number'],
                $identification['collection'],
                $identification['concept'],
                $identification['date'],
                $identification['third_party'],
                $identification['third_party_name'],
                $identification['value'],
                self::STATUSES[$identification['status']] ?? $identification['status'],
            ], $isVoid ? ListingSpreadsheet::MUTED : '');
        }

        $void = count($this->rows) - $counted;
        $notes = match (true) {
            $void === 0 => [],
            $void === 1 => ['1 ingreso anulado o reversado, fuera del total'],
            default => ["{$void} ingresos anulados o reversados, fuera del total"],
        };

        return (new ListingSpreadsheet(
            $this->issuer,
            self::TITLE,
            $this->filterLabel(),
            $columns,
            $rows,
            $this->generatedAt,
            totals: ['label' => $counted === 1 ? 'TOTAL 1 INGRESO' : "TOTAL {$counted} INGRESOS", 'values' => [6 => $total]],
            notes: $notes,
            logoPath: $this->logoPath,
            sheetName: self::TITLE,
            subject: 'Tesorería',
        ))->build();
    }

    /**
     * What the rows were searched by: the number, the concept and the
     * dates, as given (a Fecha final alone does not filter, so it is not
     * shown).
     */
    public function filterLabel(): string
    {
        $parts = array_filter([
            $this->search->number !== '' ? 'Número: '.$this->search->number : '',
            $this->search->concept !== '' ? 'Concepto: '.$this->search->concept : '',
            match (true) {
                $this->search->dateFrom !== '' && $this->search->dateTo !== '' => 'Del '.self::displayDate($this->search->dateFrom).' al '.self::displayDate($this->search->dateTo),
                $this->search->dateFrom !== '' => 'Desde '.self::displayDate($this->search->dateFrom),
                default => '',
            },
        ]);

        return $parts === [] ? 'Sin filtros' : implode('   ·   ', $parts);
    }

    private static function displayDate(string $date): string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1 ? "{$parts[3]}/{$parts[2]}/{$parts[1]}" : $date;
    }
}

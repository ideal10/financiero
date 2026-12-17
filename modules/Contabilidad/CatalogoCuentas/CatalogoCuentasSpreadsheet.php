<?php

declare(strict_types=1);

namespace Modules\Contabilidad\CatalogoCuentas;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel of Catálogo de cuentas NICSP › Buscar, on the shared listing
 * layout: the entity (with its logo), the title and the filters on top,
 * then one row per account the search finds, the Mayor accounts in bold and
 * the inactive ones in grey, and the number of accounts at the bottom.
 *
 *     $spreadsheet = (new CatalogoCuentasSpreadsheet($issuer, $filters, $accounts, '11/12/2026 10:30', $logoPath))->build();
 */
final readonly class CatalogoCuentasSpreadsheet
{
    public const string FILE_NAME = 'catalogo_cuentas_contables.xlsx';

    /**
     * @param  list<array{code: string, name: string, nature: string, type: string, status: string}>  $accounts  as ChartOfAccountsRepository::search() returns them
     * @param  string  $generatedAt  when the file was made, as shown under the title
     * @param  string  $logoPath  the entity logo, left out when the file does not exist
     */
    public function __construct(
        private Issuer $issuer,
        private CatalogoCuentasFilters $filters,
        private array $accounts,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $columns = [
            ['title' => 'Número cuenta', 'width' => 16, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Descripción', 'width' => 62, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Tipo cuenta', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Naturaleza', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Estado', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
        ];

        $rows = array_map(
            fn (array $account): array => ListingSpreadsheet::row(
                [$account['code'], $account['name'], $account['type'], $account['nature'], CatalogoCuentasFilters::statusLabel($account['status'])],
                self::kind($account),
            ),
            $this->accounts,
        );

        $count = count($this->accounts);

        return (new ListingSpreadsheet(
            $this->issuer,
            'Catálogo de cuentas NICSP',
            $this->filters->filterLabel(),
            $columns,
            $rows,
            $this->generatedAt,
            totals: ['label' => $count === 1 ? 'TOTAL 1 CUENTA' : "TOTAL {$count} CUENTAS", 'values' => []],
            logoPath: $this->logoPath,
            sheetName: 'Catálogo de cuentas',
            subject: 'Contabilidad',
        ))->build();
    }

    /**
     * Inactive accounts in grey; otherwise the Mayor accounts in bold.
     *
     * @param  array{type: string, status: string}  $account
     */
    private static function kind(array $account): string
    {
        if ($account['status'] !== 'S') {
            return ListingSpreadsheet::MUTED;
        }

        return strcasecmp(rtrim($account['type']), 'Mayor') === 0 ? ListingSpreadsheet::BOLD : '';
    }
}

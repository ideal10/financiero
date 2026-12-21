<?php

declare(strict_types=1);

namespace Modules\Tesoreria\OtrosTributos;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel of Buscar: the codes the filter finds, with the columns the list
 * shows, on the shared listing layout; the codes whose account is missing or
 * not enabled are in bold, with the reason in the last column. The legacy
 * button opened teso-ingresosOtrosTributosExcel.php, a name that did not
 * exist on the server (the file was teso-IngresosOtrosTributosExcel.php).
 *
 *     $spreadsheet = (new IngresoSpreadsheet($issuer, $search, $repository->search($search), '21/12/2026 10:30'))->build();
 */
final readonly class IngresoSpreadsheet
{
    public const string FILE_NAME = 'ingresos_otros_tributos.xlsx';

    public const string TITLE = 'Ingresos otros tributos';

    public const array ACCOUNT_STATES = [Ingreso::ACCOUNT_MISSING => 'Cuenta sin asignar', Ingreso::ACCOUNT_DISABLED => 'Cuenta no habilitada'];

    /**
     * @param  list<Ingreso>  $rows
     * @param  string  $generatedAt  when the file was made, as shown under the title
     */
    public function __construct(
        private Issuer $issuer,
        private IngresoSearch $search,
        private array $rows,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $columns = [
            ['title' => 'Código', 'width' => 10, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Nombre', 'width' => 50, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Tipo', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Presupuesto', 'width' => 22, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Destino/Tercero', 'width' => 24, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Afecta presupuesto', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Concepto', 'width' => 40, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Tipo ingreso', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Observación', 'width' => 60, 'type' => ListingSpreadsheet::TEXT],
        ];
        $rows = array_map(static fn (Ingreso $row): array => ListingSpreadsheet::row(
            [$row->code, $row->name, $row->typeLabel(), $row->budgetAccount, $row->destination, $row->affectsBudget, $row->concept, $row->incomeType, self::observation($row)],
            self::observation($row) === '' ? '' : ListingSpreadsheet::BOLD,
        ), $this->rows);
        $count = count($this->rows);

        return (new ListingSpreadsheet(
            $this->issuer,
            self::TITLE,
            $this->search->label(),
            $columns,
            $rows,
            $this->generatedAt,
            notes: [$count === 1 ? '1 ingreso.' : "{$count} ingresos."],
            logoPath: $this->logoPath,
            sheetName: 'Otros tributos',
            subject: 'Tesorería',
        ))->build();
    }

    /**
     * What is wrong with the code: its parametrization problems, or, when it
     * has none to report, the state of its budget account.
     */
    private static function observation(Ingreso $row): string
    {
        $messages = $row->diagnosis?->messages() ?? [];

        return $messages === [] ? (self::ACCOUNT_STATES[$row->accountState] ?? '') : implode(' ', $messages);
    }
}

<?php

namespace App\Http\Controllers\Informes\Contabilidad;

use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\Issuer;
use App\Storage\Branding;
use Modules\Contabilidad\Contraloria\CuentasBancarias\CsvF03;
use Modules\Contabilidad\Contraloria\CuentasBancarias\CuentaBancariaF03;
use Modules\Contabilidad\Contraloria\CuentasBancarias\CuentasBancariasReport;
use Modules\Contabilidad\Contraloria\CuentasBancarias\ExcelF03;
use Modules\Contabilidad\Contraloria\CuentasBancarias\FiltrosF03;
use Modules\Contabilidad\Contraloria\InvalidContraloria;

/**
 * Informes Contraloría > F03 AGR, cuentas bancarias. Replaces
 * ccp-f03cuentasbancarias.php and its script and backend. See
 * docs/es/contabilidad/informes-contraloria.md.
 */
class CuentasBancariasContraloriaController extends Controller
{
    use PantallaContraloria;

    public function reporte(): void
    {
        $this->requirePermission('r');

        $this->render('f03', 'F03 AGR - Cuentas bancarias', 'Reporte', 1, [
            'js' => 'Informes/Contabilidad/contraloria_f03.js',
            'botones' => $this->reportButtons('f03-cuentas-bancarias') + [
                'excel' => ['mostrar' => true, 'funcion' => 'exportarExcel()'],
                'csv' => ['mostrar' => true, 'funcion' => 'exportarTxt()', 'nombre' => 'Exportar TXT'],
            ],
        ]);
    }

    /**
     * POST fecha, fecha2.
     */
    public function getReporte(): void
    {
        $this->requirePermission('r', json: true);

        $this->save(fn (): array => [
            'filas' => array_map(static fn (CuentaBancariaF03 $row): array => $row->cells(), $this->rows(FiltrosF03::fromInput($_POST))),
        ]);
    }

    /**
     * POST fecha, fecha2.
     */
    public function txt(): void
    {
        $this->requirePermission('r');

        $filters = $this->fileFilters();
        $this->send(CsvF03::build($this->rows($filters)), 'text/csv; charset=utf-8', CsvF03::fileName($filters));
    }

    /**
     * POST fecha, fecha2.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        $filters = $this->fileFilters();
        $spreadsheet = ExcelF03::build(Issuer::current(Database::mysqli()), $filters, $this->rows($filters), self::now()->format('d/m/Y H:i'), Branding::logoPath());
        $this->download($spreadsheet, ExcelF03::fileName($filters));
    }

    private function fileFilters(): FiltrosF03
    {
        try {
            return FiltrosF03::fromInput($_POST);
        } catch (InvalidContraloria $e) {
            $this->refuse($e->getMessage());
        }
    }

    /**
     * @return list<CuentaBancariaF03>
     */
    private function rows(FiltrosF03 $filters): array
    {
        return (new CuentasBancariasReport(Database::mysqli()))->rows($filters);
    }
}

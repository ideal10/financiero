<?php

namespace App\Http\Controllers\Informes\Contabilidad;

use App\Database;
use App\Http\Controllers\Controller;
use Modules\Contabilidad\BalancePrueba\BalancePruebaResult;
use Modules\Contabilidad\Contraloria\Anexo6\ExcelAnexo6;
use Modules\Contabilidad\Contraloria\Anexo6\FiltrosAnexo6;
use Modules\Contabilidad\Contraloria\Anexo6\PeriodosAnexo6;
use Modules\Contabilidad\Contraloria\BalanceContraloria;
use Modules\Contabilidad\Contraloria\Entidad;
use Modules\Contabilidad\Contraloria\Fecha;
use Modules\Contabilidad\Contraloria\InvalidContraloria;
use Modules\Contabilidad\Contraloria\ReglasBalance;
use Modules\Contabilidad\CuentaSearch;
use Modules\Contabilidad\VigenciaUsuario;

/**
 * Informes Contraloría > Anexo 6, balance de prueba. Replaces
 * cont-formatof01_balanceprueba.php and its Excel. See
 * docs/es/contabilidad/informes-contraloria.md.
 */
class Anexo6ContraloriaController extends Controller
{
    use PantallaContraloria;

    /** The level of the report's accounts (9 digits). */
    private const int LEVEL = 5;

    public function reporte(): void
    {
        $this->requirePermission('r');

        $this->render('anexo6', 'Anexo 6 - Balance de prueba', 'Reporte', 1, [
            'js' => 'Informes/Contabilidad/contraloria_anexo6.js',
            'botones' => $this->reportButtons('anexo-6') + [
                'pdf' => ['mostrar' => true, 'funcion' => 'exportarPdf()'],
                'excel' => ['mostrar' => true, 'funcion' => 'exportarExcel()'],
            ],
        ]);
    }

    /**
     * The three years up to the user's and the half-year periods.
     */
    public function getOpciones(): void
    {
        $this->requirePermission('r', json: true);

        $db = Database::mysqli();
        $year = (int) (new VigenciaUsuario($db))->of((string) ($_SESSION['cedulausu'] ?? ''));
        $year = $year > 0 ? $year : (int) self::now()->format('Y');

        $this->respond(['status' => true, 'vigencias' => [$year, $year - 1, $year - 2], 'periodos' => (new PeriodosAnexo6($db))->all()]);
    }

    /**
     * POST vigencia, periodo, cuenta1, cuenta2.
     */
    public function getReporte(): void
    {
        $this->requirePermission('r', json: true);

        $this->save(function (): array {
            $filters = $this->filters();

            return self::balanceJson($this->balance($filters)) + [
                'desde' => $filters->dateFrom(),
                'hasta' => date('Y-m-t', (int) strtotime(substr($filters->dateTo(), 0, 8).'01')),
            ];
        });
    }

    /**
     * POST the same filters.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        try {
            $filters = $this->filters();
            $balance = $this->balance($filters);
        } catch (InvalidContraloria $e) {
            $this->refuse($e->getMessage());
        }
        $entity = Entidad::current(Database::mysqli());

        $this->send(
            ExcelAnexo6::build($entity->name, $entity->nit, Fecha::dmy($filters->dateFrom()), Fecha::dmy($filters->dateTo()), $balance->lines),
            ExcelAnexo6::CONTENT_TYPE,
            ExcelAnexo6::FILE_NAME,
        );
    }

    /**
     * POST the same filters.
     */
    public function pdf(): void
    {
        $this->requirePermission('r');

        try {
            $filters = $this->filters();
            $balance = $this->balance($filters);
        } catch (InvalidContraloria $e) {
            $this->refuse($e->getMessage());
        }

        $this->balancePdf($balance, $filters->accountFrom, $filters->accountTo, $filters->dateFrom(), Fecha::dmy($filters->dateTo()));
    }

    /**
     * POST buscar: the accounts of the window of Cuenta inicial and final.
     */
    public function getCuentas(): void
    {
        $this->requirePermission('r', json: true);

        $search = is_scalar($_POST['buscar'] ?? null) ? (string) $_POST['buscar'] : '';
        $this->respond(['status' => true, 'data' => (new CuentaSearch(Database::connection()))->searchAuxiliaryWithParents($search)]);
    }

    /**
     * @throws InvalidContraloria
     */
    private function filters(): FiltrosAnexo6
    {
        return FiltrosAnexo6::fromInput($_POST, (new PeriodosAnexo6(Database::mysqli()))->all());
    }

    /**
     * @throws InvalidContraloria
     */
    private function balance(FiltrosAnexo6 $filters): BalancePruebaResult
    {
        [$from, $to] = $filters->accountRange();

        return (new BalanceContraloria(Database::mysqli()))->calculate(
            ReglasBalance::anexo6(),
            self::LEVEL,
            $filters->dateFrom(),
            $filters->dateTo(),
            $from,
            $to,
            [Database::mysqli()],
        );
    }
}

<?php

namespace App\Http\Controllers\Contabilidad\Procesos;

use Closure;
use InvalidArgumentException;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\CentroCostoRepository;
use Modules\Contabilidad\CierreResultados\CierreResultadosCalculator;
use Modules\Contabilidad\CierreResultados\CierreResultadosCriteria;
use Modules\Contabilidad\CierreResultados\CierreResultadosRecorder;
use Modules\Contabilidad\CierreResultados\CierreResultadosRequest;
use Modules\Contabilidad\CierreResultados\CierreResultadosResult;
use Modules\Contabilidad\CierreResultados\ComprobanteCierreResultados;
use App\Database;

/**
 * Contabilidad > Procesos > Cierre de Resultados. Replaces
 * cont-cierreresultados.php; the balances and the voucher lines come from
 * Modules\Contabilidad\CierreResultados, which reproduces the legacy page. This
 * controller only reads the request and answers. Like the legacy page,
 * saving recomputes the lines and needs only the menu option's read
 * permission.
 */
class CierreResultadosController extends CierreConBuscarController
{
    /** The legacy page allowed up to ten hours to save a closing. */
    private const int TIME_LIMIT = 36000;

    protected function option(): string
    {
        return 'contabilidad/procesos/cierre-resultados';
    }

    protected function permission(): string
    {
        return 'r';
    }

    protected function voucherType(): int
    {
        return ComprobanteCierreResultados::TYPE;
    }

    protected function searchTitle(): string
    {
        return 'Buscar Cierres de Resultados';
    }

    public function crear(): void
    {
        $this->page('Cierre de Resultados', 'cierre_resultados.js', $this->toolbar()->link('search', '/buscar')->windows(URL.'/cont-principal'));
    }

    /**
     * The options of the form: the user's fiscal year and the five before
     * it, and every active cost center.
     */
    public function getDatos(): void
    {
        $this->requirePermission(json: true);

        $this->respond([
            'status' => true,
            'vigencias' => CierreResultadosRequest::fiscalYears($this->userFiscalYear()),
            'centros' => (new CentroCostoRepository(Database::connection()))->active(),
        ]);
    }

    /**
     * Generar: POST vigencia and cc; the balances the closing would close.
     */
    public function getCierre(): void
    {
        $this->requirePermission(json: true);

        $this->answerStep(fn (CierreResultadosCalculator $calculator, CierreResultadosCriteria $criteria): CierreResultadosResult => $calculator->closing($criteria));
    }

    /**
     * Cerrar Cuentas: POST vigencia and cc; computes the closing again and
     * saves it as a type 13 voucher.
     */
    public function guardarCierre(): void
    {
        $this->requirePermission(json: true);

        $this->answerStep(fn (CierreResultadosCalculator $calculator, CierreResultadosCriteria $criteria): CierreResultadosResult => $calculator->closing($criteria), ComprobanteCierreResultados::Closing);
    }

    /**
     * Calcular Resultado: POST vigencia and cc; the balance of the closing
     * account the transfer would move.
     */
    public function getTraslado(): void
    {
        $this->requirePermission(json: true);

        $this->answerStep(fn (CierreResultadosCalculator $calculator, CierreResultadosCriteria $criteria): CierreResultadosResult => $calculator->transfer($criteria));
    }

    /**
     * Trasladar Resultado: POST vigencia and cc; computes the transfer again
     * and saves it as a type 13 voucher.
     */
    public function guardarTraslado(): void
    {
        $this->requirePermission(json: true);

        $this->answerStep(fn (CierreResultadosCalculator $calculator, CierreResultadosCriteria $criteria): CierreResultadosResult => $calculator->transfer($criteria), ComprobanteCierreResultados::Transfer);
    }

    /**
     * Computes a step with the posted form and, when $voucher is given,
     * saves its lines; answers with the balances, rounded to cents, and the voucher number.
     *
     * @param  Closure(CierreResultadosCalculator, CierreResultadosCriteria): CierreResultadosResult  $step
     */
    private function answerStep(Closure $step, ?ComprobanteCierreResultados $voucher = null): never
    {
        try {
            $criteria = CierreResultadosRequest::criteria($_POST);
        } catch (InvalidArgumentException $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        set_time_limit(self::TIME_LIMIT);
        $connection = Database::mysqli();
        $result = $step(new CierreResultadosCalculator(Database::connection(), new LegacyNames($connection)), $criteria);

        $number = $voucher === null ? null : $this->save(fn (WriteGuard $guard): int => (new CierreResultadosRecorder($connection))->record($voucher, $criteria, $result->lines, $guard));

        $report = $result->toArray();
        $this->respondStep([
            'balances' => array_map(self::rounded(...), $report['balances']),
            'totals' => $report['totals'] === null ? null : self::rounded($report['totals']),
        ], $number);
    }
}

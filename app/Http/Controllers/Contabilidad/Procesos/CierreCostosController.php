<?php

namespace App\Http\Controllers\Contabilidad\Procesos;

use Closure;
use InvalidArgumentException;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\CierreCostos\CierreCostosCalculator;
use Modules\Contabilidad\CierreCostos\CierreCostosCriteria;
use Modules\Contabilidad\CierreCostos\CierreCostosRecorder;
use Modules\Contabilidad\CierreCostos\CierreCostosRequest;
use Modules\Contabilidad\CierreCostos\CierreCostosResult;
use Modules\Contabilidad\CierreCostos\ComprobanteCierreCostos;
use Modules\Contabilidad\MesRepository;
use App\Database;

/**
 * Contabilidad > Procesos > Cierre de Costos. Replaces cont-cierrecostos.php;
 * the balances and the voucher lines come from Modules\Contabilidad\CierreCostos,
 * which reproduces the legacy page. This controller only reads the request
 * and answers. Like the legacy page, it needs the menu option's write
 * permission, and saving recomputes the lines.
 */
class CierreCostosController extends CierreConBuscarController
{
    protected function option(): string
    {
        return 'contabilidad/procesos/cierre-costos';
    }

    protected function permission(): string
    {
        return 'w';
    }

    protected function voucherType(): int
    {
        return ComprobanteCierreCostos::TYPE;
    }

    protected function searchTitle(): string
    {
        return 'Buscar Cierres de Costos';
    }

    public function crear(): void
    {
        $this->page('Cierre de Costos', 'cierre_costos.js', $this->toolbar()->link('search', '/buscar')->windows(URL.'/cont-principal'));
    }

    /**
     * The options of the form: the user's fiscal year and the four before
     * it, and the active months.
     */
    public function getDatos(): void
    {
        $this->requirePermission(json: true);

        $this->respond([
            'status' => true,
            'vigencias' => CierreCostosRequest::fiscalYears($this->userFiscalYear()),
            'meses' => (new MesRepository(Database::connection()))->active(),
        ]);
    }

    /**
     * Generar: POST vigencia and mes; the balances the closing would close.
     */
    public function getCierre(): void
    {
        $this->requirePermission(json: true);

        $this->answerStep(fn (CierreCostosCalculator $calculator, CierreCostosCriteria $criteria): CierreCostosResult => $calculator->closing($criteria));
    }

    /**
     * Cerrar Cuentas: POST vigencia and mes; computes the closing again and
     * saves it as a type 31 voucher.
     */
    public function guardarCierre(): void
    {
        $this->requirePermission(json: true);

        $this->answerStep(fn (CierreCostosCalculator $calculator, CierreCostosCriteria $criteria): CierreCostosResult => $calculator->closing($criteria), ComprobanteCierreCostos::Closing);
    }

    /**
     * Calcular Resultado: POST vigencia and mes; the balances of the closing
     * accounts the transfer would move.
     */
    public function getTraslado(): void
    {
        $this->requirePermission(json: true);

        $this->answerStep(fn (CierreCostosCalculator $calculator, CierreCostosCriteria $criteria): CierreCostosResult => $calculator->transfer($criteria));
    }

    /**
     * Trasladar Resultado: POST vigencia and mes; computes the transfer again
     * and saves it as a type 31 voucher.
     */
    public function guardarTraslado(): void
    {
        $this->requirePermission(json: true);

        $this->answerStep(fn (CierreCostosCalculator $calculator, CierreCostosCriteria $criteria): CierreCostosResult => $calculator->transfer($criteria), ComprobanteCierreCostos::Transfer);
    }

    /**
     * Computes a step with the posted form and, when $voucher is given,
     * saves its lines; answers with the balances, rounded to cents, and the voucher number.
     *
     * @param  Closure(CierreCostosCalculator, CierreCostosCriteria): CierreCostosResult  $step
     */
    private function answerStep(Closure $step, ?ComprobanteCierreCostos $voucher = null): never
    {
        try {
            $criteria = CierreCostosRequest::criteria($_POST);
        } catch (InvalidArgumentException $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $connection = Database::mysqli();
        $result = $step(new CierreCostosCalculator(Database::connection(), new LegacyNames($connection)), $criteria);

        $number = $voucher === null ? null : $this->save(fn (WriteGuard $guard): int => (new CierreCostosRecorder($connection))->record($voucher, $criteria, $result->lines, $guard));

        $report = $result->toArray();
        $this->respondStep([
            'balances' => array_map(self::rounded(...), $report['balances']),
            'totals' => $report['totals'] === null ? null : self::rounded($report['totals']),
        ], $number);
    }
}

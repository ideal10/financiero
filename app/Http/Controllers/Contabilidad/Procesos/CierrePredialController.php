<?php

namespace App\Http\Controllers\Contabilidad\Procesos;

use InvalidArgumentException;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\CentroCostoRepository;
use Modules\Contabilidad\CierrePredial\CierrePredialCalculator;
use Modules\Contabilidad\CierrePredial\CierrePredialRecorder;
use Modules\Contabilidad\CierrePredial\CierrePredialRequest;
use App\Database;

/**
 * Contabilidad > Procesos > Cierre Predial y Bomberil. Replaces
 * cont-cierrepredial.php; the balances and the voucher lines come from
 * Modules\Contabilidad\CierrePredial, which reproduces the legacy page. This
 * controller only reads the request and answers. Like the legacy page,
 * saving recomputes the lines and needs the menu option's write permission.
 */
class CierrePredialController extends CierreController
{
    protected function option(): string
    {
        return 'contabilidad/procesos/cierre-predial';
    }

    protected function permission(): string
    {
        return 'w';
    }

    public function crear(): void
    {
        $this->page('Cierre Predial y Bomberil', 'cierre_predial.js', $this->toolbar()->action('save')->windows(URL.'/cont-principal'));
    }

    /**
     * The options of the form: the user's fiscal year and the two before
     * it, and every active cost center.
     */
    public function getDatos(): void
    {
        $this->requirePermission(json: true);

        $this->respond([
            'status' => true,
            'vigencias' => CierrePredialRequest::fiscalYears($this->userFiscalYear()),
            'centros' => (new CentroCostoRepository(Database::connection()))->active(),
        ]);
    }

    /**
     * Generar: POST vigencia and cc; the balances the transfer would move.
     */
    public function getTraslado(): void
    {
        $this->requirePermission(json: true);

        $this->respondTransfer(save: false);
    }

    /**
     * Contabilizar: POST vigencia and cc; computes the transfer again and
     * saves it as a type 13 voucher.
     */
    public function guardarTraslado(): void
    {
        $this->requirePermission(json: true);

        $this->respondTransfer(save: true);
    }

    /**
     * Computes the transfer with the posted form and, when $save, saves its
     * lines; answers with the sections and totals, rounded to cents, and the voucher number.
     */
    private function respondTransfer(bool $save): never
    {
        try {
            $criteria = CierrePredialRequest::criteria($_POST);
        } catch (InvalidArgumentException $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $connection = Database::mysqli();
        $result = (new CierrePredialCalculator(Database::connection(), new LegacyNames($connection)))->transfer($criteria);

        $number = $save ? $this->save(fn (WriteGuard $guard): int => (new CierrePredialRecorder($connection))->record($criteria, $result->lines, $guard)) : null;

        $report = $result->toArray();
        $this->respondStep([
            'sections' => array_map(fn (array $section): array => [...$section, 'balances' => array_map(self::rounded(...), $section['balances'])], $report['sections']),
            'property_tax_totals' => self::rounded($report['property_tax_totals']),
            'fire_levy_totals' => self::rounded($report['fire_levy_totals']),
        ], $number);
    }
}

<?php

namespace App\Http\Controllers\Contabilidad\Procesos;

use App\Http\Controllers\Controller;
use Closure;
use InvalidArgumentException;
use Throwable;
use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\CentroCostoRepository;
use Modules\Contabilidad\CierreResultados\CierreResultadosCalculator;
use Modules\Contabilidad\CierreResultados\CierreResultadosCriteria;
use Modules\Contabilidad\CierreResultados\CierreResultadosRecorder;
use Modules\Contabilidad\CierreResultados\CierreResultadosRequest;
use Modules\Contabilidad\CierreResultados\CierreResultadosResult;
use Modules\Contabilidad\CierreResultados\ComprobanteCierreResultados;
use Modules\Contabilidad\VigenciaUsuario;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use App\Database;

/**
 * Contabilidad > Procesos > Cierre de Resultados. Replaces
 * cont-cierreresultados.php; the balances and the voucher lines come from
 * Modules\Contabilidad\CierreResultados, which reproduces the legacy page. This
 * controller only reads the request and answers. Like the legacy page,
 * saving recomputes the lines and needs only the menu option's read
 * permission.
 */
class CierreResultadosController extends Controller
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'contabilidad/procesos/cierre-resultados';

    private const string URL_PATH = '/contabilidad/procesos/cierre-resultados';

    /** The legacy page allowed up to ten hours to save a closing. */
    private const int TIME_LIMIT = 36000;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:contabilidad/procesos/cierre-resultados');
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    public function crear(): void
    {
        $this->requirePermission();

        $data['botones'] = [
            'nuevo' => ['mostrar' => true, 'url' => URL.self::URL_PATH],
            'buscar' => ['mostrar' => true, 'url' => URL.'/cont-buscaCierreResultados.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::URL_PATH],
        ];
        $data['titulo_pagina'] = 'Cierre de resultados';
        $data['nombre_tipo_pagina'] = 'Crear';
        $data['tipo_pagina'] = 1;
        $data['vue'] = true;
        $data['js'] = 'Contabilidad/Procesos/cierre_resultados.js';
        $this->view->getView($this, 'Contabilidad/Procesos/CierreResultados/crear', $data, true);
    }

    /**
     * The options of the form: the user's fiscal year and the five before
     * it, and every active cost center.
     */
    public function getDatos(): void
    {
        $this->requirePermission(json: true);

        $connection = Database::mysqli();
        $this->respond([
            'status' => true,
            'vigencias' => CierreResultadosRequest::fiscalYears((new VigenciaUsuario($connection))->of((string) ($_SESSION['cedulausu'] ?? ''))),
            'centros' => (new CentroCostoRepository(Database::connection()))->active(),
        ]);
    }

    /**
     * Generar: POST vigencia and cc; the balances the closing would close.
     */
    public function getCierre(): void
    {
        $this->requirePermission(json: true);

        $this->respondStep(fn (CierreResultadosCalculator $calculator, CierreResultadosCriteria $criteria): CierreResultadosResult => $calculator->closing($criteria));
    }

    /**
     * Cerrar Cuentas: POST vigencia and cc; computes the closing again and
     * saves it as a type 13 voucher.
     */
    public function guardarCierre(): void
    {
        $this->requirePermission(json: true);

        $this->respondStep(fn (CierreResultadosCalculator $calculator, CierreResultadosCriteria $criteria): CierreResultadosResult => $calculator->closing($criteria), ComprobanteCierreResultados::Closing);
    }

    /**
     * Calcular Resultado: POST vigencia and cc; the balance of the closing
     * account the transfer would move.
     */
    public function getTraslado(): void
    {
        $this->requirePermission(json: true);

        $this->respondStep(fn (CierreResultadosCalculator $calculator, CierreResultadosCriteria $criteria): CierreResultadosResult => $calculator->transfer($criteria));
    }

    /**
     * Trasladar Resultado: POST vigencia and cc; computes the transfer again
     * and saves it as a type 13 voucher.
     */
    public function guardarTraslado(): void
    {
        $this->requirePermission(json: true);

        $this->respondStep(fn (CierreResultadosCalculator $calculator, CierreResultadosCriteria $criteria): CierreResultadosResult => $calculator->transfer($criteria), ComprobanteCierreResultados::Transfer);
    }

    /**
     * Computes a step with the posted form and, when $voucher is given,
     * saves its lines; answers with the balances, formatted as the screen
     * shows them, and the voucher number.
     *
     * @param  Closure(CierreResultadosCalculator, CierreResultadosCriteria): CierreResultadosResult  $step
     */
    private function respondStep(Closure $step, ?ComprobanteCierreResultados $voucher = null): never
    {
        try {
            $criteria = CierreResultadosRequest::criteria($_POST);
        } catch (InvalidArgumentException $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        set_time_limit(self::TIME_LIMIT);
        $connection = Database::mysqli();
        $result = $step(new CierreResultadosCalculator(Database::connection(), new LegacyNames($connection)), $criteria);

        $number = null;
        if ($voucher !== null) {
            try {
                $number = (new CierreResultadosRecorder($connection))->record($voucher, $criteria, $result->lines, WriteGuard::forUser(new PeriodoCerrado($connection), (string) ($_SESSION['cedulausu'] ?? '')));
            } catch (InvalidComprobanteWrite $e) {
                $this->respond(['status' => false, 'msg' => $e->getMessage()]);
            } catch (Throwable $e) {
                error_log('Cierre de resultados: '.$e->getMessage());
                $this->respond(['status' => false, 'msg' => 'No se pudo guardar el comprobante de cierre.']);
            }
        }

        $amounts = ['debits', 'credits', 'balance'];
        $report = $result->toArray();
        $this->respond([
            'status' => true,
            'balances' => array_map(fn (array $balance): array => $this->withFormatted($balance, $amounts), $report['balances']),
            'totals' => $report['totals'] === null ? null : $this->withFormatted($report['totals'], $amounts),
            'lines' => count($result->lines),
            'number' => $number,
            'msg' => $number === null ? '' : "Se ha almacenado el comprobante de cierre {$number} con éxito.",
        ]);
    }

    /**
     * Adds "{key}_formato" with each amount formatted on the server, so the
     * half cents round as PHP rounds them.
     *
     * @param  array<string, mixed>  $row
     * @param  list<string>  $keys
     * @return array<string, mixed>
     */
    private function withFormatted(array $row, array $keys): array
    {
        foreach ($keys as $key) {
            $row["{$key}_formato"] = number_format((float) $row[$key], 2);
        }

        return $row;
    }

    private function requirePermission(bool $json = false): void
    {
        if (checkPermiso('r', self::OPTION)) {
            return;
        }

        if ($json) {
            $this->respond(['status' => false, 'msg' => 'No tiene permiso para esta acción.']);
        }

        header('location: '.URL);
        die();
    }

    /**
     * @param  array<string, mixed>  $response
     */
    private function respond(array $response): never
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        die();
    }
}

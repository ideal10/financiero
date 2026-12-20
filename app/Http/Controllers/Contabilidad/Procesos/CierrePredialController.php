<?php

namespace App\Http\Controllers\Contabilidad\Procesos;

use App\Http\Controllers\Controller;
use InvalidArgumentException;
use Throwable;
use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\CentroCostoRepository;
use Modules\Contabilidad\CierrePredial\CierrePredialCalculator;
use Modules\Contabilidad\CierrePredial\CierrePredialRecorder;
use Modules\Contabilidad\CierrePredial\CierrePredialRequest;
use Modules\Contabilidad\VigenciaUsuario;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use App\Database;

/**
 * Contabilidad > Procesos > Cierre Predial y Bomberil. Replaces
 * cont-cierrepredial.php; the balances and the voucher lines come from
 * Modules\Contabilidad\CierrePredial, which reproduces the legacy page. This
 * controller only reads the request and answers. Like the legacy page,
 * saving recomputes the lines and needs the menu option's write permission.
 */
class CierrePredialController extends Controller
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'contabilidad/procesos/cierre-predial';

    private const string URL_PATH = '/contabilidad/procesos/cierre-predial';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:contabilidad/procesos/cierre-predial');
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    public function crear(): void
    {
        $this->requirePermission();

        $data['botones'] = [
            'guardar' => ['mostrar' => true, 'funcion' => 'contabilizar()'],
            'nuevo' => ['mostrar' => true, 'url' => URL.self::URL_PATH],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::URL_PATH],
        ];
        $data['titulo_pagina'] = 'Cierre predial y bomberil';
        $data['nombre_tipo_pagina'] = 'Crear';
        $data['tipo_pagina'] = 1;
        $data['vue'] = true;
        $data['js'] = 'Contabilidad/Procesos/cierre_predial.js';
        $this->view->getView($this, 'Contabilidad/Procesos/CierrePredial/crear', $data, true);
    }

    /**
     * The options of the form: the user's fiscal year and the two before
     * it, and every active cost center.
     */
    public function getDatos(): void
    {
        $this->requirePermission(json: true);

        $connection = Database::mysqli();
        $this->respond([
            'status' => true,
            'vigencias' => CierrePredialRequest::fiscalYears((new VigenciaUsuario($connection))->of((string) ($_SESSION['cedulausu'] ?? ''))),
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
     * lines; answers with the sections and totals, formatted as the screen
     * shows them, and the voucher number.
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

        $number = null;
        if ($save) {
            try {
                $number = (new CierrePredialRecorder($connection))->record($criteria, $result->lines, WriteGuard::forUser(new PeriodoCerrado($connection), (string) ($_SESSION['cedulausu'] ?? '')));
            } catch (InvalidComprobanteWrite $e) {
                $this->respond(['status' => false, 'msg' => $e->getMessage()]);
            } catch (Throwable $e) {
                error_log('Cierre predial y bomberil: '.$e->getMessage());
                $this->respond(['status' => false, 'msg' => 'No se pudo guardar el comprobante de cierre.']);
            }
        }

        $amounts = ['debits', 'credits', 'balance'];
        $report = $result->toArray();
        $this->respond([
            'status' => true,
            'sections' => array_map(fn (array $section): array => [
                ...$section,
                'balances' => array_map(fn (array $balance): array => $this->withFormatted($balance, $amounts), $section['balances']),
            ], $report['sections']),
            'property_tax_totals' => $this->withFormatted($report['property_tax_totals'], $amounts),
            'fire_levy_totals' => $this->withFormatted($report['fire_levy_totals'], $amounts),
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
        if (checkPermiso('w', self::OPTION)) {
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

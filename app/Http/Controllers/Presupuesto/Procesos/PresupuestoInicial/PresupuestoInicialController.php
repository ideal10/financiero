<?php

declare(strict_types=1);

namespace App\Http\Controllers\Presupuesto\Procesos\PresupuestoInicial;

use App\Database;
use App\Http\Controllers\Controller;
use Modules\Presupuesto\LiquidacionPresupuesto\CierrePresupuestoInicial;
use Modules\Presupuesto\PresupuestoInicial\ResumenPresupuestoInicialQuery;
use Throwable;

/**
 * Presupuesto > Captura de presupuesto inicial: los pasos para armar el
 * presupuesto inicial de la vigencia, en orden y con lo capturado en cada
 * uno, y el resumen (ingresos, gastos, diferencia y fuentes descuadradas).
 * Reemplaza el menú de enlaces ccp-capturapresupuestoinicial.php, que ahora
 * redirige aquí y sigue siendo la opción del menú con los permisos de las
 * pantallas de captura (ver docs/es/presupuesto/presupuesto-inicial.md). El resumen
 * también lo leen Diferencia entre fuentes y las capturas.
 */
final class PresupuestoInicialController extends Controller
{
    use ConRedPresupuestal;

    private const string OPTION = 'ccp-capturapresupuestoinicial';

    /** La pantalla; las demás de la captura vuelven aquí con Atrás. */
    public const string URL_MENU = '/presupuesto/procesos/presupuesto-inicial/menu';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:ccp-capturapresupuestoinicial');
        if (! isset($_SESSION['login'])) {
            header('location: '.URL);
            die();
        }
    }

    /**
     * GET menu: la pantalla. La legacy no pedía permiso; ahora pide `r`.
     */
    public function menu(): void
    {
        $this->requirePermission('r');

        $data['botones'] = [
            'ventana' => ['mostrar' => true, 'url' => URL.'/ccp-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::URL_MENU],
        ];
        $data['titulo_pagina'] = 'Captura de presupuesto inicial';
        $data['nombre_tipo_pagina'] = 'Procesos';
        $data['tipo_pagina'] = 3;
        $data['modulo'] = 'presu';
        $data['vue'] = true;
        $data['js'] = 'Presupuesto/Procesos/PresupuestoInicial/presupuesto_inicial_menu.js';
        $this->view->getView($this, 'Presupuesto/Procesos/PresupuestoInicial/menu', $data, true);
    }

    /**
     * POST vigencia (vacía: la actual si no está bloqueada, si no la más
     * reciente sin bloquear): las vigencias y el resumen de la elegida.
     */
    public function getResumen(): void
    {
        $this->requirePermission('r', json: true);
        try {
            $query = new ResumenPresupuestoInicialQuery(Database::connection(), $this->secciones());
            $vigencias = $query->vigencias();
            $pedida = trim((string) ($_POST['vigencia'] ?? ''));
            $vigencia = in_array($pedida, $vigencias, true) ? $pedida : (in_array(date('Y'), $vigencias, true) ? date('Y') : ($vigencias[0] ?? date('Y')));
            $this->respond([
                'status' => true, 'vigencias' => $vigencias, 'vigencia' => $vigencia, ...$query->resumen($vigencia),
                'cierre' => (new CierrePresupuestoInicial(Database::connection()))->de($vigencia),
            ]);
        } catch (Throwable $error) {
            error_log('Captura de presupuesto inicial: '.$error->getMessage().' en '.$error->getFile().':'.$error->getLine());
            $this->respond(['status' => false, 'msg' => 'No se pudo leer el presupuesto inicial, inténtelo de nuevo.']);
        }
    }

    private function requirePermission(string $permission, bool $json = false): void
    {
        if (checkPermiso($permission, self::OPTION)) {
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

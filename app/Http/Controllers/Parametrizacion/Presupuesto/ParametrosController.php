<?php

declare(strict_types=1);

namespace App\Http\Controllers\Parametrizacion\Presupuesto;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Presupuesto\ParametrosRubro\InvalidParametrosRubro;
use Modules\Presupuesto\ParametrosRubro\ParametrosRubro;
use Modules\Presupuesto\ParametrosRubro\ParametrosRubroRepository;
use Throwable;

/**
 * Parametrización > Presupuesto > Parámetros: la configuración de rubros. La
 * opción abre esta pantalla; antes pasaba por un menú de una sola entrada. La
 * lógica está en Modules\Presupuesto\ParametrosRubro (ver
 * docs/es/presupuesto/parametros-rubro.md). Permisos: r para abrir, w o u
 * para guardar, como la legacy.
 */
class ParametrosController extends Controller
{
    /** La opción del menú, que lleva los permisos. */
    private const string OPTION = 'parametrizacion/presupuesto/parametros/rubro';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:parametrizacion/presupuesto/parametros/rubro');
        if (! isset($_SESSION['login'])) {
            header('location: '.URL);
            die();
        }
    }

    public function rubro(): void
    {
        if (! checkPermiso('r', self::OPTION)) {
            header('location: '.URL);
            die();
        }

        $data['editable'] = $this->canSave();
        $data['botones'] = [
            'guardar' => ['mostrar' => $data['editable'], 'funcion' => 'save()'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/principal/modulo/parametrizacion'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.'/'.self::OPTION],
        ];
        $data['titulo_pagina'] = 'Parámetros';
        $data['nombre_tipo_pagina'] = 'Configuración de rubros';
        $data['tipo_pagina'] = 1;
        $data['cargando'] = true;
        $data['vue'] = true;
        $data['js'] = 'Parametrizacion/Presupuesto/parametros_rubro.js';
        $this->view->getView($this, 'Parametrizacion/Presupuesto/Parametros/parametros-rubro', $data, true);
    }

    /** POST: la configuración que rige. */
    public function getDatos(): void
    {
        if (! checkPermiso('r', self::OPTION)) {
            $this->respond(['status' => false, 'msg' => 'No tiene permiso para esta acción.']);
        }

        $this->respond(['status' => true, 'data' => $this->repository()->leer()->toArray()]);
    }

    /** POST usa_meta y clases[clase][parte], cada uno 0 o 1. */
    public function guardar(): void
    {
        if (! $this->canSave()) {
            $this->respond(['status' => false, 'msg' => 'No tiene permiso para esta acción.']);
        }

        try {
            $guardado = $this->repository()->guardar(ParametrosRubro::fromInput($_POST), $this->audit(), 'Parámetros: configuración de rubros');
        } catch (InvalidParametrosRubro $error) {
            $this->respond(['status' => false, 'msg' => $error->getMessage()]);
        } catch (Throwable $error) {
            error_log('Parámetros de rubros: '.$error->getMessage().' en '.$error->getFile().':'.$error->getLine());
            $this->respond(['status' => false, 'msg' => 'Ha ocurrido un error, inténtelo de nuevo.']);
        }

        $this->respond(['status' => true, 'msg' => $guardado ? 'Configuración guardada.' : 'No había cambios que guardar.']);
    }

    private function canSave(): bool
    {
        return checkPermiso('w', self::OPTION) || checkPermiso('u', self::OPTION);
    }

    private function repository(): ParametrosRubroRepository
    {
        return new ParametrosRubroRepository(Database::connection());
    }

    private function audit(): AuditContext
    {
        $option = $_SESSION['opciones_permisos'][self::OPTION] ?? [];

        return new AuditContext(
            (int) ($option['modulo'] ?? 0),
            (int) ($option['id_opcion'] ?? 0),
            (int) ($_SESSION['id'] ?? 0),
            (string) getRealIP(),
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s'),
        );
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

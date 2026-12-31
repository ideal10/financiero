<?php

namespace App\Http\Controllers\Administracion\Recursos;

use App\Database;
use App\Http\Controllers\Controller;
use Modules\Administracion\Vigencia\VigenciaActual;

/**
 * Administración > Recursos > Iniciar año. La lógica está en
 * Modules\Administracion\Vigencia\VigenciaActual; ver
 * docs/es/administracion/iniciar-anio.md.
 */
class IniciarAnioController extends Controller
{
    use PantallaRecursos;

    private const string OPTION = 'adm-iniciage';

    private const string BASE_URL = '/';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:adm-iniciage');
        $this->requireLogin();
    }

    public function index(): void
    {
        $this->requirePermission('w', json: false);

        $this->page('Iniciar año', 'iniciar_anio.js', $this->toolbar()->action('save')->windows(URL.'/adm-principal')->link('back', 'adm-principal'), ['actual' => (new VigenciaActual(Database::connection()))->year()]);
    }

    /**
     * POST actual, la vigencia que se mostraba: responde la nueva.
     */
    public function guardar(): void
    {
        $this->requirePermission('w');
        $audit = $this->auditContext();

        $new = $this->attempt(static fn (): int => (new VigenciaActual(Database::connection()))->startNext((int) self::input('actual'), $audit));
        $this->respond(['status' => true, 'actual' => $new, 'msg' => "La vigencia actual es {$new}."]);
    }
}

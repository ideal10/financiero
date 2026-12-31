<?php

namespace App\Http\Controllers\Administracion\Recursos;

use App\Database;
use App\Http\Controllers\Controller;
use Modules\Administracion\Vigencia\BloqueoAnios;

/**
 * Administración > Recursos > Bloqueo año. La lógica está en
 * Modules\Administracion\Vigencia\BloqueoAnios; ver
 * docs/es/administracion/bloqueo-anio.md.
 */
class BloqueoAnioController extends Controller
{
    use PantallaRecursos;

    private const string OPTION = 'adm-bloqueoanio';

    private const string BASE_URL = '/';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:adm-bloqueoanio');
        $this->requireLogin();
    }

    public function index(): void
    {
        $this->screen(false);
    }

    /**
     * La dirección de la página anterior para agregar un año: la misma pantalla con su ventana abierta.
     */
    public function agregar(): void
    {
        $this->screen($this->can('w'));
    }

    public function datos(): void
    {
        $this->requirePermission('r');

        $this->respond($this->years());
    }

    /**
     * POST anio, bloqueado (S o N), cómo debe quedar, y motivo, opcional.
     */
    public function cambiar(): void
    {
        $this->requirePermission('u');
        $audit = $this->auditContext();
        $year = (int) self::input('anio');
        $isLocked = self::input('bloqueado') === 'S';

        $this->attempt(static fn () => (new BloqueoAnios(Database::connection()))->setLocked($year, $isLocked, $audit, self::input('motivo')));
        $this->respond([...$this->years(), 'msg' => "El año {$year} quedó ".($isLocked ? 'bloqueado.' : 'desbloqueado.')]);
    }

    /**
     * POST anio.
     */
    public function guardar(): void
    {
        $this->requirePermission('w');
        $audit = $this->auditContext();
        $year = (int) self::input('anio');

        $this->attempt(static fn () => (new BloqueoAnios(Database::connection()))->add($year, $audit));
        $this->respond([...$this->years(), 'msg' => "Se agregó el año {$year}, bloqueado."]);
    }

    private function screen(bool $isAdding): void
    {
        $this->requirePermission('r', json: false);

        $this->page('Bloqueo de años', 'bloqueo_anio.js', $this->toolbar()->action('new', $this->can('w'))->windows(URL.'/adm-principal')->link('back', 'adm-principal'), ['modifica' => $this->can('u'), 'agregando' => $isAdding, 'motivo' => BloqueoAnios::REASON_LENGTH]);
    }

    /**
     * @return array{status: true, anios: list<array{anio: string, bloqueado: bool}>, disponibles: list<int>}
     */
    private function years(): array
    {
        $years = new BloqueoAnios(Database::connection());

        return ['status' => true, 'anios' => $years->all(), 'disponibles' => $years->available()];
    }
}

<?php

namespace App\Http\Controllers\Administracion\Recursos;

use App\Database;
use App\Http\Controllers\Controller;
use Modules\Administracion\Vigencia\VigenciaActual;
use Modules\Administracion\Vigencia\VigenciasUsuarios;

/**
 * Administración > Recursos > Vigencias usuarios. La lógica está en
 * Modules\Administracion\Vigencia\VigenciasUsuarios; ver
 * docs/es/administracion/vigencias-usuarios.md.
 */
class VigenciasUsuariosController extends Controller
{
    use PantallaRecursos;

    private const string OPTION = 'adm-bloqueos';

    private const string BASE_URL = '/';

    /** Los años que se pueden escoger, contados desde la vigencia actual. */
    private const int YEARS_BEFORE = 20;

    private const int YEARS_AFTER = 5;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:adm-bloqueos');
        $this->requireLogin();
    }

    public function index(): void
    {
        $this->requirePermission('r', json: false);
        $current = (new VigenciaActual(Database::connection()))->year();

        $this->page('Vigencias de usuarios', 'vigencias_usuarios.js', $this->toolbar()->action('save', $this->can('w'))->windows(URL.'/adm-principal')->link('back', 'adm-principal'), [
            'anios' => array_map(strval(...), range($current - self::YEARS_BEFORE, $current + self::YEARS_AFTER)),
        ]);
    }

    public function datos(): void
    {
        $this->requirePermission('r');

        $this->respond($this->values());
    }

    /**
     * POST fecha y anio, los generales, y usuarios, un JSON con los que
     * cambian: {documento, fecha, anio, general}, si se marcó en Bloqueo general.
     */
    public function guardar(): void
    {
        $this->requirePermission('w');
        $audit = $this->auditContext();
        $changes = [];
        $input = json_decode(self::input('usuarios'), true);
        foreach (is_array($input) ? $input : [] as $user) {
            if (is_array($user) && isset($user['documento'], $user['fecha'], $user['anio']) && array_filter($user, is_scalar(...)) === $user) {
                $changes[(string) $user['documento']] = ['fecha' => (string) $user['fecha'], 'anio' => (string) $user['anio'], 'general' => (bool) ($user['general'] ?? false)];
            }
        }

        $this->attempt(fn (): int => $this->years()->save(['fecha' => self::input('fecha'), 'anio' => self::input('anio')], $changes, $audit));
        $this->respond([...$this->values(), 'msg' => 'Se actualizaron las fechas de bloqueo.']);
    }

    private function years(): VigenciasUsuarios
    {
        return new VigenciasUsuarios(Database::connection(), $this->accounts());
    }

    /**
     * @return array{status: true, general: array{fecha: string, anio: string}, usuarios: list<array<string, int|string>>}
     */
    private function values(): array
    {
        return ['status' => true, 'general' => $this->years()->general(), 'usuarios' => $this->years()->users()];
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Parametrizacion\Presupuesto;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use Closure;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Presupuesto\VigenciaRegalias\InvalidVigenciaRegalias;
use Modules\Presupuesto\VigenciaRegalias\VigenciaRegalias;
use Modules\Presupuesto\VigenciaRegalias\VigenciaRegaliasRepository;
use Throwable;

/**
 * Parametrización > Presupuesto > Vigencia Regalias: una sola pantalla para ver,
 * crear y activar bienios. La lógica está en Modules\Presupuesto\VigenciaRegalias
 * (ver docs/es/presupuesto/vigencia-regalias.md). Permisos: r para ver, w para
 * crear, u para activar.
 */
class VigenciaRegaliasController extends Controller
{
    /** La opción del menú, que lleva los permisos. */
    private const string OPTION = 'parametrizacion/presupuesto/vigencia-regalias';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:parametrizacion/presupuesto/vigencia-regalias');
        if (! isset($_SESSION['login'])) {
            header('location: '.URL);
            die();
        }
    }

    public function index(): void
    {
        if (! checkPermiso('r', self::OPTION)) {
            header('location: '.URL);
            die();
        }

        $crear = (bool) checkPermiso('w', self::OPTION);
        $data = [
            'botones' => [
                'guardar' => ['mostrar' => $crear, 'funcion' => 'save()'],
                'ventana' => ['mostrar' => true, 'url' => URL.'/principal/modulo/parametrizacion'],
                'duplicar_ventana' => ['mostrar' => true, 'url' => URL.'/'.self::OPTION],
            ],
            'titulo_pagina' => 'Vigencia de regalías',
            'nombre_tipo_pagina' => 'Configurar',
            'tipo_pagina' => 1,
            'cargando' => true,
            'vue' => true,
            'js' => 'Parametrizacion/Presupuesto/vigencia_regalias.js',
            'crear' => $crear,
            'activar' => (bool) checkPermiso('u', self::OPTION),
        ];
        $this->view->getView($this, 'Parametrizacion/Presupuesto/VigenciaRegalias/vigencia-regalias', $data, true);
    }

    /** POST: todas las vigencias. */
    public function getDatos(): void
    {
        $this->requireAction('r');

        $this->respond(['status' => true, 'data' => array_map(
            static fn (VigenciaRegalias $vigencia): array => $vigencia->toArray(),
            $this->repository()->todas(),
        )]);
    }

    /** POST inicial: crea el bienio y lo deja activo. */
    public function guardar(): void
    {
        $this->requireAction('w');

        $this->store(function (): array {
            $vigencia = VigenciaRegalias::bienio($_POST['inicial'] ?? '');
            $this->repository()->crear($vigencia, $this->audit(), 'Vigencia de regalías: crear');

            return ['msg' => "Vigencia {$vigencia->nombre()} creada y activa."];
        });
    }

    /** POST inicial y final: la deja como la única activa. */
    public function activar(): void
    {
        $this->requireAction('u');

        $this->store(function (): array {
            $inicial = is_string($_POST['inicial'] ?? null) ? $_POST['inicial'] : '';
            $final = is_string($_POST['final'] ?? null) ? $_POST['final'] : '';
            $guardado = $this->repository()->activar($inicial, $final, $this->audit(), 'Vigencia de regalías: activar');

            return ['msg' => $guardado ? "Vigencia {$inicial} - {$final} activa." : 'La vigencia ya estaba activa.'];
        });
    }

    /**
     * @param  Closure(): array<string, mixed>  $action
     */
    private function store(Closure $action): never
    {
        try {
            $response = ['status' => true, ...$action()];
        } catch (InvalidVigenciaRegalias $error) {
            $response = ['status' => false, 'msg' => $error->getMessage()];
        } catch (Throwable $error) {
            error_log('Vigencia de regalías: '.$error->getMessage().' en '.$error->getFile().':'.$error->getLine());
            $response = ['status' => false, 'msg' => 'Ha ocurrido un error, inténtelo de nuevo.'];
        }

        $this->respond($response);
    }

    private function requireAction(string $permission): void
    {
        if (! checkPermiso($permission, self::OPTION)) {
            $this->respond(['status' => false, 'msg' => 'No tiene permiso para esta acción.']);
        }
    }

    private function repository(): VigenciaRegaliasRepository
    {
        return new VigenciaRegaliasRepository(Database::connection());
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

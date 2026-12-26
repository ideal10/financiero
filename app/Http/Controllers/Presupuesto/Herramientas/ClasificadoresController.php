<?php

declare(strict_types=1);

namespace App\Http\Controllers\Presupuesto\Herramientas;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Presupuesto\Procesos\PresupuestoInicial\ConRedPresupuestal;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\Connection;
use Modules\Presupuesto\Clasificador\ClasificadorRecorder;
use Modules\Presupuesto\Clasificador\ClasificadorRepository;
use Modules\Presupuesto\Clasificador\ClasificadorSearch;
use Modules\Presupuesto\Clasificador\InvalidClasificador;
use Modules\Presupuesto\Clasificador\NuevoClasificador;
use Modules\Presupuesto\Clasificador\RubrosClasificables;
use Modules\Presupuesto\Clasificador\TipoClasificador;
use Modules\Presupuesto\Modificaciones\SeccionRed;

/**
 * Presupuesto > Herramientas > Clasificadores presupuestales: Crear, Buscar y
 * Ver de los clasificadores de rubros, los mismos para ingresos y gastos (ver
 * docs/es/presupuesto/clasificadores-ingresos.md y clasificadores-gastos.md).
 */
abstract class ClasificadoresController extends Controller
{
    use ConRedPresupuestal;

    /** La opción del menú (Clasificadores presupuestales), que lleva los permisos. */
    private const string OPTION = 'presupuesto/herramientas/clasificadores/menu';

    private ?RubrosClasificables $rubros = null;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:'.self::OPTION);
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    abstract protected function tipo(): TipoClasificador;

    /**
     * @param  list<SeccionRed>  $bases
     */
    abstract protected function rubrosClasificables(Connection $db, array $bases): RubrosClasificables;

    /**
     * Los textos que cambian entre las
     * dos pantallas.
     *
     * @return array{rubros: string, reportes: string, fuente_en_nombre: bool}
     */
    abstract protected function textos(): array;

    public function crear(): void
    {
        $this->requirePermission('w');

        $this->render('crear', 'Crear', 1, ['botones' => [
            'guardar' => ['mostrar' => true, 'funcion' => 'guardar()'],
            'buscar' => ['mostrar' => checkPermiso('r', self::OPTION), 'url' => $this->baseUrl().'buscar'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/ccp-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => $this->baseUrl().'crear'],
            'atras' => ['mostrar' => true, 'url' => URL.'/'.self::OPTION],
        ]]);
    }

    public function buscar(): void
    {
        $this->requirePermission('r');

        $this->render('buscar', 'Buscar', 3, ['botones' => [
            'nuevo' => ['mostrar' => checkPermiso('w', self::OPTION), 'url' => $this->baseUrl().'crear'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/ccp-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => $this->baseUrl().'buscar'],
            'atras' => ['mostrar' => true, 'url' => URL.'/'.self::OPTION],
        ]]);
    }

    public function ver(string $identificador = ''): void
    {
        $this->requirePermission('r');

        $number = (int) $identificador;
        $isActive = ($this->repository()->find($number)['status'] ?? '') === 'S';
        $this->render('ver', 'Ver', 2, ['consecutivo' => $number, 'botones' => [
            'nuevo' => ['mostrar' => checkPermiso('w', self::OPTION), 'url' => $this->baseUrl().'crear'],
            'guardar' => ['mostrar' => $isActive && checkPermiso('u', self::OPTION), 'funcion' => 'guardar()'],
            'anular' => ['mostrar' => $isActive && checkPermiso('d', self::OPTION), 'funcion' => 'anular()'],
            'buscar' => ['mostrar' => true, 'url' => $this->baseUrl().'buscar?documento='.$number],
            'ventana' => ['mostrar' => true, 'url' => URL.'/ccp-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => $this->baseUrl().'ver/'.$number],
            'atras' => ['mostrar' => true, 'url' => $this->baseUrl().'buscar?documento='.$number],
        ]]);
    }

    /**
     * POST vigencia (vacía, la actual): los rubros de su ejecución, los
     * nombres de sus cuentas mayores y las vigencias que se pueden elegir.
     */
    public function getRubros(): void
    {
        $this->requirePermission('r', json: true);

        $rubros = $this->rubros();
        $vigencias = $rubros->vigencias();
        $vigencia = is_scalar($_POST['vigencia'] ?? null) ? (string) $_POST['vigencia'] : '';
        if (! in_array($vigencia, $vigencias, true)) {
            $actual = $this->now('Y');
            $vigencia = in_array($actual, $vigencias, true) ? $actual : ($vigencias[0] ?? $actual);
        }
        $ejecucion = $rubros->de($vigencia);
        $this->respond([
            'status' => true,
            'vigencia' => $vigencia,
            'vigencias' => $vigencias === [] ? [$vigencia] : $vigencias,
            'rubros' => array_values($ejecucion['rubros']),
            'cuentas' => (object) $rubros->cuentasMayores($ejecucion['rubros']),
            'sin_leer' => $ejecucion['sin_leer'],
        ]);
    }

    /**
     * POST nombre, vigencia, rubros (JSON).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $number = $this->recorder()->create(NuevoClasificador::fromInput($_POST), (string) ($_SESSION['nickusu'] ?? ''), $this->now('Y-m-d'), $this->audit());
        } catch (InvalidClasificador $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Se guardó el clasificador {$number}.", 'consecutivo' => $number]);
    }

    /**
     * POST clasificador, nombre, vigencia, rubros (JSON).
     */
    public function actualizar(): void
    {
        $this->requirePermission('u', json: true);
        $number = $this->number();

        try {
            $changed = $this->recorder()->update($number, NuevoClasificador::fromInput($_POST), $this->audit());
        } catch (InvalidClasificador $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => $changed ? "Se actualizó el clasificador {$number}." : 'No había cambios que guardar.']);
    }

    /**
     * POST clasificador.
     */
    public function anular(): void
    {
        $this->requirePermission('d', json: true);
        $number = $this->number();

        try {
            $this->recorder()->annul($number, $this->audit());
        } catch (InvalidClasificador $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Se anuló el clasificador {$number}."]);
    }

    /**
     * POST los filtros (ver ClasificadorSearch::fromInput()).
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $search = ClasificadorSearch::fromInput($_POST);
        $repository = $this->repository();
        $result = $repository->search($search);
        $this->respond([
            'status' => true,
            'data' => $result['rows'],
            'total' => $result['total'],
            'paginas' => $result['pages'],
            'estados' => (object) $repository->statusTotals($search),
        ]);
    }

    /**
     * POST clasificador: sus datos, sus rubros descritos y sus vecinos.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $number = $this->number();
        $repository = $this->repository();
        $document = $repository->find($number);
        if ($document === null) {
            $this->respond(['status' => false, 'msg' => "El clasificador {$number} no existe.", 'vecinos' => $repository->neighbors($number)]);
        }
        $items = array_map($this->rubros()->describirCodigo(...), $document['items']);
        $this->respond([
            'status' => true,
            'documento' => ['items' => $items] + $document,
            'cuentas' => (object) $this->rubros()->cuentasMayores($items),
            'vecinos' => $repository->neighbors($number),
            'puede_editar' => $document['status'] === 'S' && checkPermiso('u', self::OPTION),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function render(string $view, string $pageName, int $pageType, array $data): void
    {
        $data['titulo_pagina'] = $this->tipo()->titulo();
        $data['nombre_tipo_pagina'] = $pageName;
        $data['tipo_pagina'] = $pageType;
        $data['modulo'] = 'presu';
        $data['clasificador'] = ['tipo' => $this->tipo()->value, 'ejecucion' => $this->tipo()->ejecucion()] + $this->textos();
        $data['vue'] = true;
        $data['js'] = 'Presupuesto/Herramientas/clasificadores.js';
        $this->view->getView($this, 'Presupuesto/Herramientas/Clasificadores/'.$view, $data, true);
    }

    private function baseUrl(): string
    {
        return URL.'/presupuesto/herramientas/clasificadores-'.$this->tipo()->value.'/';
    }

    private function rubros(): RubrosClasificables
    {
        return $this->rubros ??= $this->rubrosClasificables(Database::connection(), $this->secciones(['in_cuipo_report' => true]));
    }

    private function repository(): ClasificadorRepository
    {
        return new ClasificadorRepository(Database::connection(), $this->tipo());
    }

    private function recorder(): ClasificadorRecorder
    {
        return new ClasificadorRecorder(Database::connection(), $this->rubros());
    }

    private function number(): int
    {
        return is_scalar($_POST['clasificador'] ?? null) ? (int) $_POST['clasificador'] : 0;
    }

    /**
     * Quién actúa, desde dónde y cuándo, bajo la opción del menú de esta pantalla.
     */
    private function audit(): AuditContext
    {
        $option = $_SESSION['opciones_permisos'][self::OPTION] ?? [];

        return new AuditContext(
            (int) ($option['modulo'] ?? 0),
            (int) ($option['id_opcion'] ?? 0),
            (int) ($_SESSION['id'] ?? 0),
            (string) getRealIP(),
            $this->now('Y-m-d H:i:s'),
        );
    }

    private function now(string $format): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format($format);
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

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Presupuesto\Procesos\CreacionRubros;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\Connection;
use Modules\Presupuesto\CreacionRubros\CatalogoCreacionQuery;
use Modules\Presupuesto\CreacionRubros\CreacionRubrosRecorder;
use Modules\Presupuesto\CreacionRubros\InvalidCreacionRubro;
use Modules\Presupuesto\CreacionRubros\NuevosRubros;
use Modules\Presupuesto\CreacionRubros\RubrosExistentesQuery;
use Modules\Presupuesto\CreacionRubros\TipoRubro;
use Modules\Presupuesto\Modificaciones\CatalogoRubros;
use Throwable;

/**
 * Presupuesto > Creación de rubros: crea en la vigencia los rubros de
 * ingresos, funcionamiento e inversión que todavía no existen, para usarlos
 * en las modificaciones presupuestales. Reemplaza
 * App\Http\Controllers\Presupuesto\Procesos\CrearRubrosController y su
 * CrearRubrosModel. La lógica está en Modules\Presupuesto\CreacionRubros
 * (ver docs/es/presupuesto/creacion-rubros.md).
 */
class CreacionRubrosController extends Controller
{
    /** La opción del menú, que lleva los permisos. */
    private const string OPTION = 'presupuesto/procesos/creacion-rubros/crear';

    private const string BASE_URL = '/presupuesto/procesos/creacion-rubros/';

    private ?CatalogoRubros $catalogo = null;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:presupuesto/procesos/creacion-rubros/crear');
        if (! isset($_SESSION['login'])) {
            header('location: '.URL);
            die();
        }
    }

    /**
     * GET crear, o crear?tipo=I|G|IN para abrirla con ese tipo de cuenta
     * (como la abre la modificación presupuestal).
     */
    public function crear(): void
    {
        $this->requirePermission('w');

        $data['botones'] = [
            'nuevo' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'crear'],
            'guardar' => ['mostrar' => true, 'funcion' => 'save()'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/ccp-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'crear'],
        ];
        $data['titulo_pagina'] = 'Creación de rubros';
        $data['nombre_tipo_pagina'] = 'Crear';
        $data['tipo_pagina'] = 1;
        $data['vue'] = true;
        $data['js'] = 'Presupuesto/Procesos/CreacionRubros/creacion_rubros_crear.js';
        $data['tipo'] = (TipoRubro::desde($_GET['tipo'] ?? null) ?? TipoRubro::Ingreso)->value;
        $this->view->getView($this, 'Presupuesto/Procesos/CreacionRubros/crear', $data, true);
    }

    /**
     * POST: las dependencias, vigencias del gasto, sectores y programas, si
     * la entidad maneja metas y el formato del código de cada clase de rubro.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond([
            'status' => true,
            ...(new CatalogoCreacionQuery($this->db()))->listas($this->vigencia()),
            'usa_meta' => $this->catalogo()->usaMeta(),
            'formatos_rubro' => $this->catalogo()->formatos(),
            'vigencia' => $this->vigencia(),
        ]);
    }

    /**
     * POST tipo: los rubros de ese tipo que ya existen en la vigencia.
     */
    public function getExistentes(): void
    {
        $this->requirePermission('r', json: true);
        $tipo = TipoRubro::desde($_POST['tipo'] ?? null);
        if ($tipo === null) {
            $this->respond(['status' => false, 'msg' => 'Seleccione el tipo de cuenta.']);
        }

        $this->respond(['status' => true, 'rubros' => $this->existentes()->listar($tipo, $this->vigencia())]);
    }

    /**
     * POST lista (cuentas_gastos, cuentas_ingresos, fuentes, proyectos,
     * indicadores, metas), buscar, pagina y, según la lista, sector,
     * programa, proyecto, indicador y dependencia (las cuentas de gastos son
     * las marcadas para ella): una página de lo que se puede elegir.
     */
    public function getCatalogo(): void
    {
        $this->requirePermission('r', json: true);
        $lista = (string) ($_POST['lista'] ?? '');
        if (! in_array($lista, CatalogoCreacionQuery::LISTAS, true)) {
            $this->respond(['status' => false, 'msg' => 'Lista no válida.']);
        }
        $texto = fn (string $clave, int $largo): string => mb_substr(trim((string) ($_POST[$clave] ?? '')), 0, $largo);

        try {
            $resultado = (new CatalogoCreacionQuery($this->db()))->buscar(
                $lista,
                $texto('buscar', 100),
                [
                'sector' => $texto('sector', 3), 'programa' => $texto('programa', 5), 'proyecto' => (int) ($_POST['proyecto'] ?? 0),
                'indicador' => $texto('indicador', 11), 'dependencia' => $texto('dependencia', 5),
            ],
                $this->vigencia(),
                (int) ($_POST['pagina'] ?? 1),
                25,
            );
        } catch (InvalidCreacionRubro $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }
        $this->respond(['status' => true, ...$resultado]);
    }

    /**
     * POST tipo y rubros[n][cuenta|bpin|indicador|meta|fuente|dependencia|
     * vigencia_gasto|medio_pago]: crea los rubros.
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);
        $usaMeta = $this->catalogo()->usaMeta();
        try {
            $nuevos = NuevosRubros::fromInput($_POST, $usaMeta);
            $creados = (new CreacionRubrosRecorder($this->db(), $this->existentes()))
                ->crear($nuevos, $this->vigencia(), $usaMeta, $this->auditContext(), $this->auditName());
        } catch (InvalidCreacionRubro $error) {
            $this->respond(['status' => false, 'msg' => $error->getMessage(), 'errores' => $error->errors]);
        } catch (Throwable $error) {
            error_log('Creación de rubros: '.$error->getMessage().' en '.$error->getFile().':'.$error->getLine());
            $this->respond(['status' => false, 'msg' => 'Ha ocurrido un error, inténtelo de nuevo.']);
        }

        $this->respond(['status' => true, 'msg' => $creados === 1 ? 'Se creó el rubro.' : "Se crearon {$creados} rubros."]);
    }

    private function existentes(): RubrosExistentesQuery
    {
        return new RubrosExistentesQuery($this->db(), $this->catalogo());
    }

    private function catalogo(): CatalogoRubros
    {
        return $this->catalogo ??= new CatalogoRubros($this->db());
    }

    private function auditContext(): AuditContext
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

    /** El `auditoria.nombre_funcion`: el nombre de la opción del menú. */
    private function auditName(): string
    {
        $name = (string) ($_SESSION['opciones_permisos'][self::OPTION]['nombre'] ?? 'Creación de rubros');

        return ucfirst(strtolower($name));
    }

    /** La vigencia es el año en curso, como en la legacy (getVigenciaActual()). */
    private function vigencia(): string
    {
        return $this->now('Y');
    }

    private function now(string $format): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format($format);
    }

    private function db(): Connection
    {
        return Database::connection();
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

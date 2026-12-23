<?php

namespace App\Http\Controllers\Presupuesto\Procesos\ModificacionPresupuestal;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\Issuer;
use App\Pdf\Signatory;
use App\Providers\DatabaseServiceProvider;
use App\Storage\Branding;
use App\TenantNetwork;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Container\Container;
use Illuminate\Database\Connection;
use Illuminate\Database\Connectors\ConnectionFactory;
use Modules\Presupuesto\Modificaciones\ActoModificable;
use Modules\Presupuesto\Modificaciones\ActoModificacionQuery;
use Modules\Presupuesto\Modificaciones\BusquedaModificacionFilters;
use Modules\Presupuesto\Modificaciones\BusquedaModificacionPdf;
use Modules\Presupuesto\Modificaciones\BusquedaModificacionQuery;
use Modules\Presupuesto\Modificaciones\BusquedaModificacionSpreadsheet;
use Modules\Presupuesto\Modificaciones\BusquedaRubroQuery;
use Modules\Presupuesto\Modificaciones\CambioPlaneacion;
use Modules\Presupuesto\Modificaciones\CatalogoRubros;
use Modules\Presupuesto\Modificaciones\FiltrosRubro;
use Modules\Presupuesto\Modificaciones\JustificacionFuentesRepository;
use Modules\Presupuesto\Modificaciones\FilaModificacion;
use Modules\Presupuesto\Modificaciones\InvalidModificacion;
use Modules\Presupuesto\Modificaciones\LineaModificacion;
use Modules\Presupuesto\Modificaciones\ListadoModificaciones;
use Modules\Presupuesto\Modificaciones\ModificacionDetalleQuery;
use Modules\Presupuesto\Modificaciones\ModificacionPresupuestal;
use Modules\Presupuesto\Modificaciones\ModificacionPresupuestalPdf;
use Modules\Presupuesto\Modificaciones\ModificacionPresupuestalSpreadsheet;
use Modules\Presupuesto\Modificaciones\ModificacionRecorder;
use Modules\Presupuesto\Modificaciones\NuevaModificacion;
use Modules\Presupuesto\Modificaciones\RevisionPlaneacion;
use Modules\Presupuesto\Modificaciones\RevisionPlaneacionRepository;
use Modules\Presupuesto\Modificaciones\SeccionRed;
use Modules\Presupuesto\Modificaciones\TipoModificacion;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Presupuesto > Modificación a la programación presupuestal: registra las
 * adiciones, reducciones y traslados de un acto administrativo con sus
 * rubros en cada sección de la red, las busca y exporta, y muestra una para
 * editarla e imprimir su certificado en PDF y Excel. Reemplaza las pantallas
 * de Presupuesto de App\Http\Controllers\Presupuesto\Procesos\ModificacionesController,
 * que sigue atendiendo las modificaciones al proyecto de Planeación. La
 * lógica está en Modules\Presupuesto\Modificaciones (ver
 * docs/es/presupuesto/modificacion-presupuestal.md).
 */
class ModificacionPresupuestalController extends Controller
{
    /** La opción del menú, que lleva los permisos. */
    private const string OPTION = 'presupuesto/procesos/modificacion-programacion-presupuestal/crear';

    private const string BASE_URL = '/presupuesto/procesos/modificacion-programacion-presupuestal/';

    /** El tipo de documento de las firmas del certificado (`adm_firma`), como en la legacy. */
    private const int SIGNATURE = 4;

    /** @var list<SeccionRed>|null */
    private ?array $secciones = null;

    private ?CatalogoRubros $catalogo = null;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:presupuesto/procesos/modificacion-programacion-presupuestal/crear');
        if (! isset($_SESSION['login'])) {
            header('location: '.URL);
            die();
        }
    }

    /**
     * GET crear, o crear/{tipo}/{acto} de los enlaces legacy, que abre esa
     * modificación en Ver.
     */
    public function crear(string $tipo = '', string $acto = '', string $legacy = ''): void
    {
        if (TipoModificacion::desde($tipo) !== null && (int) $acto > 0) {
            header('location: '.URL.self::BASE_URL.'ver/'.(int) $tipo.'/'.(int) $acto);
            die();
        }
        $this->requirePermission('w');

        $data['botones'] = [
            'nuevo' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'crear'],
            'guardar' => ['mostrar' => true, 'funcion' => 'save()'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/ccp-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'crear'],
            'atras' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
        ];
        $this->page('Crear', 1, 'crear', 'modificacion_presupuestal_crear.js', $data);
    }

    /**
     * GET buscar, o buscar/{tipo}/{acto} de los enlaces de los auxiliares de
     * gastos e ingresos, que abre esa modificación en Ver.
     */
    public function buscar(string $tipo = '', string $acto = '', string $legacy = ''): void
    {
        if (TipoModificacion::desde($tipo) !== null && (int) $acto > 0) {
            header('location: '.URL.self::BASE_URL.'ver/'.(int) $tipo.'/'.(int) $acto);
            die();
        }
        $this->requirePermission('r');

        $data['botones'] = [
            'nuevo' => ['mostrar' => (bool) checkPermiso('w', self::OPTION), 'url' => URL.self::BASE_URL.'crear'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/ccp-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
            'pdf' => ['mostrar' => true, 'funcion' => 'pdf()'],
        ];
        $this->page('Buscar', 3, 'buscar', 'modificacion_presupuestal_buscar.js', $data);
    }

    /**
     * GET ver/{tipo}/{acto}: la modificación de ese tipo del acto.
     */
    public function ver(string $tipo = '', string $acto = ''): void
    {
        $this->requirePermission('r');
        $tipoModificacion = TipoModificacion::desde($tipo);
        $actoModificable = (new ActoModificacionQuery($this->db()))->find((int) $acto);
        if ($tipoModificacion === null || $actoModificable === null) {
            header('location: '.URL.self::BASE_URL.'buscar');
            die();
        }

        $url = $tipoModificacion->value.'/'.$actoModificable->id;
        $data['botones'] = [
            'nuevo' => ['mostrar' => (bool) checkPermiso('w', self::OPTION), 'url' => URL.self::BASE_URL.'crear'],
            'guardar' => ['mostrar' => (bool) checkPermiso('u', self::OPTION), 'funcion' => 'save()'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/ccp-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'ver/'.$url],
            'pdf' => ['mostrar' => true, 'funcion' => 'pdf()'],
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
            'atras' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
        ];
        $data['tipo'] = $tipoModificacion->value;
        $data['acto'] = $actoModificable->id;
        $this->page('Ver', 2, 'ver', 'modificacion_presupuestal_ver.js', $data);
    }

    /**
     * POST: las secciones de la red, las vigencias del gasto y si la entidad
     * maneja metas.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond([
            'status' => true,
            'secciones' => array_map(fn (SeccionRed $seccion): array => $seccion->toArray(), $this->secciones()),
            'usa_meta' => $this->catalogo()->usaMeta(),
            'formatos_rubro' => $this->catalogo()->formatos(),
            'vigencia' => $this->now('Y'),
        ]);
    }

    /**
     * POST tipo: los actos activos con valor para esa modificación.
     */
    public function getActos(): void
    {
        $this->requirePermission('r', json: true);
        $tipo = TipoModificacion::desde($_POST['tipo'] ?? null);
        if ($tipo === null) {
            $this->respond(['status' => false, 'msg' => 'Seleccione el tipo de modificación.']);
        }
        $actos = (new ActoModificacionQuery($this->db()))->actos($tipo, $this->now('Y'), soloActivos: true);

        $this->respond(['status' => true, 'actos' => array_map(fn (ActoModificable $acto): array => $acto->toArray(), $actos)]);
    }

    /**
     * POST tipo, acto y, si hay, acto_planeacion: el acto, sus rubros
     * guardados, los actos de Planeación que se le pueden enlazar, los
     * rubros del enlazado que le faltan (o, si se envía otro acto de
     * Planeación para cambiarlo, todos los de ese) y las llaves de los que
     * tiene, el motivo si se guardó con
     * fuentes descuadradas, si se puede editar y, en un acto sin finalizar,
     * lo que cambió Planeación (revisionPlaneacion()).
     */
    public function getDetalle(): void
    {
        $this->requirePermission('r', json: true);
        $tipo = TipoModificacion::desde($_POST['tipo'] ?? null);
        $actos = new ActoModificacionQuery($this->db());
        $acto = $actos->find((int) ($_POST['acto'] ?? 0));
        if ($tipo === null || $acto === null) {
            $this->respond(['status' => false, 'msg' => 'El acto administrativo no existe.']);
        }

        $detalle = $this->detalleQuery();
        $guardado = $detalle->leer($acto->id, $tipo);
        $enviado = $acto->estado === ActoModificable::ACTIVO ? max(0, (int) ($_POST['acto_planeacion'] ?? 0)) : 0;
        $actoPlaneacion = $enviado > 0 ? $enviado : $acto->actoPlaneacion;
        $seCambia = $acto->actoPlaneacion > 0 && $actoPlaneacion !== $acto->actoPlaneacion;
        $planeacion = $actoPlaneacion > 0
            ? $detalle->faltantesDePlaneacion($actoPlaneacion, $tipo, $seCambia ? [] : $guardado['lineas'])
            : ['lineas' => [], 'sin_leer' => [], 'total' => 0, 'planeacion' => []];
        $sinLeer = array_values(array_unique([...$guardado['sin_leer'], ...$planeacion['sin_leer']]));
        $esEditable = $acto->estado === ActoModificable::ACTIVO && $sinLeer === [];

        $this->respond([
            'status' => true,
            'acto' => $acto->toArray(),
            'valor' => $acto->valor($tipo),
            'lineas' => array_map(fn (LineaModificacion $linea): array => $linea->toArray(), $guardado['lineas']),
            'lineas_planeacion' => array_map(fn (LineaModificacion $linea): array => $linea->toArray(), $planeacion['lineas']),
            'total_planeacion' => $planeacion['total'],
            'llaves_planeacion' => array_map(fn (LineaModificacion $linea): string => $linea->llave(), $planeacion['planeacion']),
            'acto_planeacion' => $actoPlaneacion,
            'revision_planeacion' => $this->revisionPlaneacion($acto, $tipo, $actoPlaneacion, $planeacion['planeacion'], $guardado['lineas'], $sinLeer === []),
            'actos_planeacion' => array_map(
                fn (ActoModificable $plan): array => $plan->toArray(),
                $actos->actosPlaneacion($tipo, $acto->vigencia, $actoPlaneacion),
            ),
            'justificacion_fuentes' => (new JustificacionFuentesRepository($this->db()))->buscar($acto->id, $tipo),
            'sin_leer' => $sinLeer,
            'puede_editar' => $esEditable && (bool) checkPermiso('u', self::OPTION),
            'puede_crear' => $esEditable && (bool) checkPermiso('w', self::OPTION),
            'puede_reabrir' => $acto->estado === ActoModificable::FINALIZADO && (bool) checkPermiso('u', self::OPTION),
        ]);
    }

    /**
     * Los cambios de Planeación que la modificación guardada no tiene, desde
     * cuándo, y si el acto de Planeación enlazado fue anulado o ya no existe.
     * La huella vuelve al guardar, cuando el usuario ya los revisó.
     *
     * @param  list<LineaModificacion>  $planeacion
     * @param  list<LineaModificacion>  $guardadas
     * @return array{huella: string, desde: string, cambios: list<array<string, mixed>>, problema: string}
     */
    private function revisionPlaneacion(ActoModificable $acto, TipoModificacion $tipo, int $actoPlaneacion, array $planeacion, array $guardadas, bool $seLeyoTodo): array
    {
        $revision = ['huella' => $actoPlaneacion > 0 ? RevisionPlaneacion::de($planeacion)->huella() : '', 'desde' => '', 'cambios' => [], 'problema' => ''];
        if ($actoPlaneacion === 0 || $actoPlaneacion !== $acto->actoPlaneacion || $acto->estado !== ActoModificable::ACTIVO || $guardadas === [] || ! $seLeyoTodo) {
            return $revision;
        }
        $plan = (new ActoModificacionQuery($this->db()))->find($actoPlaneacion, planeacion: true);
        if ($plan === null || $plan->estado === ActoModificable::ANULADO) {
            // Sin acto vigente no hay nada que traer, y la revisión anterior se conserva.
            return [...$revision, 'huella' => '', 'problema' => $plan === null ? 'ya no existe en Planeación' : 'fue anulado en Planeación'];
        }
        $anterior = (new RevisionPlaneacionRepository($this->db()))->buscar($acto->id, $tipo, $actoPlaneacion);

        return [
            ...$revision,
            'desde' => $anterior === null ? '' : (new DateTimeImmutable($anterior->fecha))->format('d/m/Y H:i'),
            'cambios' => array_map(fn (CambioPlaneacion $cambio): array => $cambio->toArray(), CambioPlaneacion::pendientes($anterior, $planeacion, $guardadas)),
        ];
    }

    /**
     * POST seccion, clase (ingreso|gasto|inversion), tipo_gasto, texto,
     * rubro, los filtros (FiltrosRubro::fromInput()), page y per_page: una
     * página de rubros de esa sección con su saldo. Con con_filtros=1 manda
     * también las opciones de los filtros.
     */
    public function getRubros(): void
    {
        $this->requirePermission('r', json: true);
        $seccion = SeccionRed::buscar($this->secciones(), trim((string) ($_POST['seccion'] ?? '')));
        if ($seccion === null) {
            $this->respond(['status' => false, 'msg' => 'Seleccione la sección.']);
        }
        $clase = (string) ($_POST['clase'] ?? '');
        if (! in_array($clase, [BusquedaRubroQuery::INGRESO, BusquedaRubroQuery::GASTO, BusquedaRubroQuery::INVERSION], true)) {
            $this->respond(['status' => false, 'msg' => 'Clase de rubro no válida.']);
        }

        try {
            $query = new BusquedaRubroQuery($seccion, $this->catalogo(), $this->now('Y'));
            $resultado = $query->buscar(
                $clase,
                mb_substr(trim((string) ($_POST['texto'] ?? '')), 0, 100),
                (string) ($_POST['tipo_gasto'] ?? ''),
                mb_substr(trim((string) ($_POST['rubro'] ?? '')), 0, 120),
                (int) ($_POST['page'] ?? 1),
                min(100, max(1, (int) ($_POST['per_page'] ?? 25))),
                FiltrosRubro::fromInput($_POST),
            );
            $filtros = ($_POST['con_filtros'] ?? '') === '1' ? $query->opcionesFiltro($clase) : null;
        } catch (InvalidModificacion $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'data' => $resultado['filas'], 'total' => $resultado['total'], 'paginas' => $resultado['paginas'], 'filtros' => $filtros]);
    }

    /**
     * POST acto y motivo: quita el finalizado del acto (vuelve a Activo),
     * con el motivo en la auditoría (ModificacionRecorder::reabrir()).
     */
    public function reabrir(): void
    {
        $this->requirePermission('u', json: true);

        try {
            $reabrePlaneacion = (new ModificacionRecorder($this->db(), $this->secciones(), $this->catalogo()))
                ->reabrir((int) ($_POST['acto'] ?? 0), mb_substr((string) ($_POST['motivo'] ?? ''), 0, 1000), $this->auditContext(), $this->auditName());
        } catch (InvalidModificacion $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage(), 'errores' => $e->errors]);
        }

        $this->respond(['status' => true, 'msg' => $reabrePlaneacion
            ? 'Se quitó el finalizado: el acto y su acto de Planeación quedaron activos.'
            : 'Se quitó el finalizado: el acto quedó activo.']);
    }

    /**
     * POST los campos (ver NuevaModificacion::fromInput()).
     */
    public function guardar(): void
    {
        if (! checkPermiso('w', self::OPTION) && ! checkPermiso('u', self::OPTION)) {
            $this->respond(['status' => false, 'msg' => 'No tiene permiso para esta acción.']);
        }

        try {
            $modificacion = NuevaModificacion::fromInput($_POST);
            (new ModificacionRecorder($this->db(), $this->secciones(), $this->catalogo()))
                ->guardar($modificacion, $this->now('Y'), $this->auditContext(), $this->auditName());
        } catch (InvalidModificacion $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage(), 'errores' => $e->errors]);
        }

        $this->respond([
            'status' => true,
            'msg' => 'La modificación se guardó con éxito.',
            'url' => URL.self::BASE_URL.'ver/'.$modificacion->tipo->value.'/'.$modificacion->actoId,
        ]);
    }

    /**
     * POST los filtros (ver BusquedaModificacionFilters::fromInput()).
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $resultado = $this->busqueda()->buscar($this->filters($_POST));
        $this->respond([
            'status' => true,
            'data' => array_map(fn (FilaModificacion $fila): array => $fila->toArray(), $resultado['filas']),
            'total' => $resultado['total'],
            'paginas' => $resultado['paginas'],
            'sin_leer' => $resultado['sin_leer'],
        ]);
    }

    /**
     * POST los filtros: el Excel de todas las modificaciones que encuentran.
     */
    public function listadoExcel(): void
    {
        $this->requirePermission('r');

        $this->sendSpreadsheet(
            (new BusquedaModificacionSpreadsheet(Issuer::current(Database::mysqli()), $this->listing(), $this->now('d/m/Y H:i'), Branding::logoPath()))->build(),
            BusquedaModificacionSpreadsheet::FILE_NAME,
        );
    }

    /**
     * POST los filtros: el PDF de todas las modificaciones que encuentran.
     */
    public function listadoPdf(): void
    {
        $this->requirePermission('r');

        date_default_timezone_set('America/Bogota');
        (new BusquedaModificacionPdf(
            Issuer::current(Database::mysqli()),
            $this->listing(),
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            $this->now('d/m/Y H:i'),
        ))->build()->render()->Output(BusquedaModificacionPdf::FILE_NAME, 'I');
        die();
    }

    /**
     * GET pdf/{tipo}/{acto}: el certificado de la modificación, con las
     * firmas del documento 4 como lo hacía modificaciones-pdf.php.
     */
    public function pdf(string $tipo = '', string $acto = '', string $legacy = ''): void
    {
        $this->paraPlaneacion('pdf', $tipo, $acto, $legacy);
        $this->requirePermission('r');
        [$actoModificable, $certificado] = $this->certificado($tipo, $acto, withSignatures: true);

        date_default_timezone_set('America/Bogota');
        (new ModificacionPresupuestalPdf(
            Issuer::current(Database::mysqli())->withEmail((string) (getEntidadModulo(9)['correo'] ?? '')),
            $certificado,
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
        ))->render()->Output('certificado_'.strtr(mb_strtolower($certificado->kind), ['ó' => 'o']).'_presupuestal_'.$actoModificable->consecutivo.'.pdf', 'I');
        die();
    }

    /**
     * GET excel/{tipo}/{acto}: el certificado en Excel.
     */
    public function excel(string $tipo = '', string $acto = '', string $legacy = ''): void
    {
        $this->paraPlaneacion('excel', $tipo, $acto, $legacy);
        $this->requirePermission('r');
        [, $certificado] = $this->certificado($tipo, $acto, withSignatures: false);

        $spreadsheet = new ModificacionPresupuestalSpreadsheet(Issuer::current(Database::mysqli()), $certificado, $this->now('d/m/Y H:i'), Branding::logoPath());
        $this->sendSpreadsheet($spreadsheet->build(), $spreadsheet->fileName());
    }

    /**
     * La pantalla legacy de Planeación (modificaciones.js) imprime por esta
     * ruta con un 2 al final, el acto de plan_acuerdos: se le manda a la ruta
     * de Planeación, que sigue en ModificacionesController.
     */
    private function paraPlaneacion(string $formato, string $tipo, string $acto, string $legacy): void
    {
        if ($legacy === '2') {
            header('location: '.URL.'/planeacion/procesos/modificacion-proyecto/'.$formato.'/'.(int) $tipo.'/'.(int) $acto.'/2');
            die();
        }
    }

    /**
     * @return array{0: ActoModificable, 1: ModificacionPresupuestal}
     */
    private function certificado(string $tipo, string $acto, bool $withSignatures): array
    {
        $tipoModificacion = TipoModificacion::desde($tipo);
        $actoModificable = (new ActoModificacionQuery($this->db()))->find((int) $acto);
        if ($tipoModificacion === null || $actoModificable === null) {
            http_response_code(404);
            die();
        }

        $signatories = [];
        if ($withSignatures) {
            $signature = ['firma' => self::SIGNATURE, 'consecutivo' => $actoModificable->id, 'fecha' => $actoModificable->fecha];
            setFirmaPdf($signature);
            $signatories = array_map(
                fn (array $signer): Signatory => new Signatory((string) $signer['nombre'], (string) $signer['cargo']),
                getFirmaPdf($signature),
            );
        }

        $lineas = $this->detalleQuery()->leer($actoModificable->id, $tipoModificacion)['lineas'];

        $justificacion = (new JustificacionFuentesRepository($this->db()))->buscar($actoModificable->id, $tipoModificacion);

        return [$actoModificable, ModificacionPresupuestal::fromLineas($actoModificable, $tipoModificacion, $lineas, $signatories, $justificacion)];
    }

    private function sendSpreadsheet(\PhpOffice\PhpSpreadsheet\Spreadsheet $spreadsheet, string $fileName): never
    {
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.$fileName.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function filters(array $input): BusquedaModificacionFilters
    {
        return BusquedaModificacionFilters::fromInput($input, $this->now('Y'));
    }

    private function listing(): ListadoModificaciones
    {
        $filters = $this->filters([...$_POST, 'per_page' => '']);
        $resultado = $this->busqueda()->buscar($filters);

        return new ListadoModificaciones($filters, $resultado['filas'], $resultado['sin_leer']);
    }

    private function busqueda(): BusquedaModificacionQuery
    {
        return new BusquedaModificacionQuery($this->db(), $this->secciones());
    }

    private function detalleQuery(): ModificacionDetalleQuery
    {
        return new ModificacionDetalleQuery($this->secciones(), $this->catalogo());
    }

    private function catalogo(): CatalogoRubros
    {
        return $this->catalogo ??= new CatalogoRubros($this->db());
    }

    /**
     * Las secciones de la red que entran al reporte CUIPO, como las listaba
     * getBases(): la base propia se usa con la conexión de la petición; una
     * red sin miembros deja solo la propia.
     *
     * @return list<SeccionRed>
     */
    private function secciones(): array
    {
        if ($this->secciones !== null) {
            return $this->secciones;
        }
        $own = $this->db();
        $secciones = [];
        foreach (TenantNetwork::members(['in_cuipo_report' => true]) as $member) {
            $secciones[] = new SeccionRed(
                (string) $member['codigo'],
                (string) $member['nombre'],
                $member['base'] === $own->getDatabaseName()
                    ? fn (): Connection => $own
                    : fn (): Connection => (new ConnectionFactory(Container::getInstance()))->make(
                        DatabaseServiceProvider::connectionConfig(Database::configFor($member['base'], $member['usuario'])),
                        'red_'.$member['base'],
                    ),
            );
        }

        return $this->secciones = $secciones !== [] ? $secciones : [new SeccionRed((string) (configBasica()['id_sp'] ?? ''), 'Propia', fn (): Connection => $own)];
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

    /** El `auditoria.nombre_funcion` que escribía la legacy: el nombre de la opción. */
    private function auditName(): string
    {
        $name = (string) ($_SESSION['opciones_permisos'][self::OPTION]['nombre'] ?? 'Modificación a la programación presupuestal');

        return ucfirst(strtolower($name));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function page(string $type, int $typeNumber, string $view, string $script, array $data): void
    {
        $data['titulo_pagina'] = 'Modificación a la programación presupuestal';
        $data['nombre_tipo_pagina'] = $type;
        $data['tipo_pagina'] = $typeNumber;
        $data['vue'] = true;
        $data['js'] = 'Presupuesto/Procesos/ModificacionPresupuestal/'.$script;
        $this->view->getView($this, 'Presupuesto/Procesos/ModificacionPresupuestal/'.$view, $data, true);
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

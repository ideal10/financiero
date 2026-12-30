<?php

namespace App\Http\Controllers\GestionHumana\Procesos\Contratos\ContratosLaborales;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\Issuer;
use App\Storage;
use App\Storage\Branding;
use App\Stylebook\Toolbar;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Contabilidad\TerceroSearch;
use Modules\GestionHumana\Contrato\ArchivoContrato;
use Modules\GestionHumana\Contrato\AvisoContrato;
use Modules\GestionHumana\Contrato\CatalogoContrato;
use Modules\GestionHumana\Contrato\ContratoEncontrado;
use Modules\GestionHumana\Contrato\ContratoFinder;
use Modules\GestionHumana\Contrato\ContratoForm;
use Modules\GestionHumana\Contrato\ContratoPdf;
use Modules\GestionHumana\Contrato\ContratoReader;
use Modules\GestionHumana\Contrato\ContratoRecorder;
use Modules\GestionHumana\Contrato\ContratoRepository;
use Modules\GestionHumana\Contrato\ContratoSearch;
use Modules\GestionHumana\Contrato\ContratosSpreadsheet;
use Modules\GestionHumana\Contrato\DocumentoTrabajo;
use Modules\GestionHumana\Contrato\InvalidContrato;
use Modules\GestionHumana\Contrato\TipoContrato;
use Modules\GestionHumana\Contrato\TipoVinculacion;
use Modules\GestionHumana\Norma\ConceptoNorma;
use Modules\GestionHumana\Norma\NormaRepository;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

class ContratosLaboralesController extends Controller
{
    /** La opción del menú que lleva los permisos de todas. */
    private const string OPCION = 'gestion-humana/procesos/contratos/menu';

    private const string MODULO = URL.'/principal/modulo/gestion-humana';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:gestion-humana/procesos/contratos/menu');
        if (!isset($_SESSION['login'])) {
            header("location: ".URL);
            die();
        }
    }

    public function buscar(): void
    {
        $this->pagina('r', 'buscar', 'Buscar contratos laborales', $this->barra()
            ->link('new', 'contratos-laborales/crear', checkPermiso("w", self::OPCION))
            ->action('excel')
            ->windows(self::MODULO)
            ->link('back', 'menu'), [
                'editable' => checkPermiso("u", self::OPCION),
                'estados' => ContratoEncontrado::ESTADOS,
                'avisos' => AvisoContrato::nombres(),
                'contratos' => array_map(static fn (TipoContrato $tipo): array => ['value' => $tipo->value, 'label' => $tipo->nombre()], TipoContrato::cases()),
            ]);
    }

    /** POST los filtros: la página de contratos que encuentran. */
    public function busqueda(): never
    {
        $this->exigirPermiso("r");
        $busqueda = (new ContratoFinder(Database::connection()))->buscar(ContratoSearch::fromInput($_POST), $this->ahora());
        $this->responder([
            "status" => true,
            "data" => array_map(static fn (ContratoEncontrado $contrato): array => $contrato->fila(), $busqueda['contratos']),
            "total" => $busqueda['total'],
            "paginas" => $busqueda['paginas'],
            "estados" => $busqueda['estados'],
            "avisos" => $busqueda['avisos'],
            "cargos" => $busqueda['cargos'],
        ]);
    }

    /** POST los filtros: el Excel de todos los que encuentran. */
    public function excel(): never
    {
        $this->exigirPermiso("r");
        $search = ContratoSearch::fromInput([...$_POST, 'por_pagina' => '']);
        $busqueda = (new ContratoFinder(Database::connection()))->buscar($search, $this->ahora());
        $libro = (new ContratosSpreadsheet(
            Issuer::current(Database::mysqli()),
            $search->label(array_column($busqueda['cargos'], 'nombre', 'codigo')[$search->cargo ?? 0] ?? ''),
            $busqueda['contratos'],
            $this->ahora()->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.ContratosSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($libro, 'Xlsx')->save('php://output');
        die();
    }

    public function crear(): void
    {
        $this->pagina('w', 'crear', 'Crear contrato laboral', $this->barra()
            ->action('save')
            ->link('search', 'contratos-laborales/buscar')
            ->windows(self::MODULO)
            ->link('back', 'contratos-laborales/buscar'), []);
    }

    /** Un número que no existe vuelve a Buscar. */
    public function ver(string $id = ''): void
    {
        $contrato = (new ContratoRepository(Database::connection()))->vigente((int) $id);
        if ($contrato === null) {
            header("location: ".URL."/gestion-humana/procesos/contratos/contratos-laborales/buscar");
            die();
        }
        $terminado = Database::connection()->table('hum_contratos')->where('id', (int) $id)->value('estado') === 'TERMINADO';
        $editable = !$terminado && checkPermiso("u", self::OPCION);
        $titulo = ($editable ? 'Editar' : 'Ver').' contrato laboral';
        $this->pagina('r', 'ver', $titulo, $this->barra()
            ->link('new', 'contratos-laborales/crear', checkPermiso("w", self::OPCION))
            ->action('save', $editable)
            ->action('pdf')
            ->link('search', 'contratos-laborales/buscar')
            ->windows(self::MODULO)
            ->link('back', 'contratos-laborales/buscar?documento='.(int) $id), ['id' => (int) $id, 'titulo' => $titulo, 'terminado' => $terminado]);
    }

    /** POST: lo que se puede escoger y lo que se propone en un contrato nuevo. */
    public function opciones(): never
    {
        $this->exigirPermiso("r");
        $catalogo = new CatalogoContrato(Database::connection());
        $this->responder(["status" => true,"opciones" => $catalogo->listas() + [
            "aportes" => $catalogo->aportes(),
            "documento" => DocumentoTrabajo::propuesto()->toArray(),
        ]]);
    }

    /** POST id: el contrato guardado, con sus vecinos. */
    public function datos(): never
    {
        $this->exigirPermiso("r");
        $contratos = new ContratoReader(Database::connection());
        $contrato = $contratos->leer($this->entero('id'), $this->vigencia());
        if ($contrato === null) {
            $this->responder(["status" => false,"msg" => "El contrato no existe."]);
        }
        $contrato["anexo"] = (new ArchivoContrato(Storage::uploads()))->url($contrato["anexo"]);
        $this->responder(["status" => true,"contrato" => $contrato,"vecinos" => $contratos->vecinos($contrato["id"])]);
    }

    /** POST id (0, uno nuevo), datos (JSON, lo de ContratoForm) y el archivo pdf. */
    public function guardar(): never
    {
        $id = $this->entero('id');
        $this->exigirPermiso($id === 0 ? "w" : "u");
        $db = Database::connection();
        $archivos = new ArchivoContrato(Storage::uploads());
        $anexo = '';
        try {
            $form = ContratoForm::fromInput((array) json_decode($this->texto('datos'), true), (new CatalogoContrato($db))->conMeta());
            $anexo = $archivos->guardar($_FILES['pdf'] ?? null);
            $recorder = new ContratoRecorder($db);
            if ($id === 0) {
                $id = $recorder->crear($form, $anexo, $this->auditoria());
                $mensaje = "Contrato $id creado.";
            } else {
                $mensaje = $recorder->editar($id, $form, $anexo, $this->auditoria()) ? "Contrato actualizado." : "No había cambios para guardar.";
            }
        } catch (InvalidContrato $e) {
            $archivos->descartar($anexo);
            $this->responder(["status" => false,"msg" => $e->getMessage(),"campo" => $e->campo]);
        } catch (Throwable $e) {
            error_log('Contratos laborales: '.$e->getMessage().' en '.$e->getFile().':'.$e->getLine());
            $archivos->descartar($anexo);
            $this->responder(["status" => false,"msg" => "Ha ocurrido un error y no se guardó nada. Inténtelo de nuevo."]);
        }
        $this->responder(["status" => true,"msg" => $mensaje,"id" => $id]);
    }

    /** POST keyword, person: los terceros (Parametrizacion/Nomina/comun/campo_tercero.js). */
    public function terceros(): never
    {
        $this->exigirPermiso("r");
        $this->responder(["status" => true] + (new TerceroSearch(Database::connection()))->find($this->texto('keyword'), $this->texto('person')));
    }

    /** POST buscar: los cargos, con quien ocupa cada uno. */
    public function cargos(): never
    {
        $this->exigirPermiso("r");
        $this->responder(["status" => true] + (new CatalogoContrato(Database::connection()))->cargos($this->texto('buscar'), $this->vigencia()));
    }

    /** POST tercero: sus cuentas bancarias. */
    public function cuentas(): never
    {
        $this->exigirPermiso("r");
        $this->responder(["status" => true,"data" => (new CatalogoContrato(Database::connection()))->cuentas($this->texto('tercero'))]);
    }

    /** POST buscar: los proyectos de inversión del año. */
    public function proyectos(): never
    {
        $this->exigirPermiso("r");
        $this->responder(["status" => true] + (new CatalogoContrato(Database::connection()))->proyectos($this->texto('buscar'), $this->vigencia()));
    }

    /** POST buscar: las fuentes. */
    public function fuentes(): never
    {
        $this->exigirPermiso("r");
        $this->responder(["status" => true] + (new CatalogoContrato(Database::connection()))->fuentes($this->texto('buscar')));
    }

    /** El contrato de trabajo, de lo guardado. */
    public function pdf(string $id): never
    {
        $contrato = checkPermiso("r", self::OPCION) ? (new ContratoReader(Database::connection()))->impreso((int) $id, $this->vigencia()) : null;
        if ($contrato === null) {
            header("location: ".URL."/gestion-humana/procesos/contratos/contratos-laborales/buscar");
            die();
        }
        (new ContratoPdf(
            Issuer::current(Database::mysqli()),
            $contrato,
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
        ))->render()->Output("contrato_laboral_{$contrato->numero}.pdf", 'I');
        die();
    }

    /** Cambia el tipo de vinculación desde Buscar. POST contrato y vinculacion. */
    public function vinculacion(): never
    {
        $this->exigirPermiso("u");
        $intId = $this->entero('contrato');
        try {
            $tipo = (new ContratoRecorder(Database::connection()))->clasificar($intId, $this->texto('vinculacion'), $this->auditoria());
        } catch (InvalidContrato $e) {
            $this->responder(["status" => false,"msg" => $e->getMessage()]);
        }
        $busqueda = (new ContratoFinder(Database::connection()))->buscar(new ContratoSearch(numero: $intId), $this->ahora());
        $this->responder(["status" => true,"msg" => "Contrato $intId: ".$tipo->nombre().".","fila" => $busqueda['contratos'][0]->fila(),"avisos" => $busqueda['avisos']]);
    }

    private function exigirPermiso(string $permiso): void
    {
        $this->exigirActualizacion();
        if (!checkPermiso($permiso, self::OPCION)) {
            $this->responder(["status" => false,"msg" => "No tiene permiso para esta acción."]);
        }
    }

    private function responder(array $respuesta): never
    {
        header('Content-Type: application/json; charset=utf-8');
        die(json_encode($respuesta, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
    }

    private function ahora(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('America/Bogota'));
    }

    /** Sin la columna nueva no se puede leer ni guardar un contrato: se dice qué hacer en vez de fallar. */
    private function exigirActualizacion(): void
    {
        if (!(new ContratoRepository(Database::connection()))->actualizada()) {
            die(json_encode(["status" => false,"actualizar" => true,"msg" => "Hay una actualización pendiente. Cierre la sesión y vuelva a entrar para terminarla."], JSON_UNESCAPED_UNICODE));
        }
    }

    private function barra(): Toolbar
    {
        return new Toolbar(URL.'/gestion-humana/procesos/contratos/');
    }

    /** @param  array<string, mixed>  $pantalla  además de los tipos de vinculación y su norma, que usan las tres */
    private function pagina(string $permiso, string $script, string $titulo, Toolbar $barra, array $pantalla): void
    {
        if (!checkPermiso($permiso, self::OPCION)) {
            header("location: ".URL);
            die();
        }
        $this->view->getView($this, 'Templates/stylebook', [
            'titulo_pagina' => $titulo,
            'js' => "GestionHumana/Procesos/Contratos/ContratosLaborales/$script.js",
            'acciones' => $barra->toArray(),
            'menu_option' => self::OPCION,
            'pantalla' => $pantalla + [
                'vinculaciones' => TipoVinculacion::opciones(),
                'norma' => (new NormaRepository(Database::connection()))->catalogo(ConceptoNorma::TipoVinculacion)[ConceptoNorma::TipoVinculacion->value],
            ],
        ], true);
    }

    private function entero(string $campo): int
    {
        return (int) $this->texto($campo);
    }

    private function texto(string $campo): string
    {
        return is_scalar($_POST[$campo] ?? null) ? trim((string) $_POST[$campo]) : '';
    }

    private function vigencia(): int
    {
        return (int) $this->ahora()->format('Y');
    }

    private function auditoria(): AuditContext
    {
        $opcion = $_SESSION['opciones_permisos'][self::OPCION] ?? [];

        return new AuditContext((int) ($opcion['modulo'] ?? 0), (int) ($opcion['id_opcion'] ?? 0), (int) ($_SESSION['id'] ?? 0), (string) getRealIP(), $this->ahora()->format('Y-m-d H:i:s'));
    }
}

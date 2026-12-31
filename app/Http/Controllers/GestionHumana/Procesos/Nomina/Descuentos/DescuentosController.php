<?php

namespace App\Http\Controllers\GestionHumana\Procesos\Nomina\Descuentos;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\Issuer;
use App\Storage\Branding;
use App\Stylebook\Toolbar;
use DateTimeImmutable;
use DateTimeZone;
use Modules\GestionHumana\Descuento\AvisoDescuento;
use Modules\GestionHumana\Descuento\CargaDescuentos;
use Modules\GestionHumana\Descuento\CatalogoDescuento;
use Modules\GestionHumana\Descuento\DescuentoEncontrado;
use Modules\GestionHumana\Descuento\DescuentoFinder;
use Modules\GestionHumana\Descuento\DescuentoForm;
use Modules\GestionHumana\Descuento\DescuentoReader;
use Modules\GestionHumana\Descuento\DescuentoRecorder;
use Modules\GestionHumana\Descuento\DescuentoSearch;
use Modules\GestionHumana\Descuento\DescuentosSpreadsheet;
use Modules\GestionHumana\Descuento\InvalidDescuento;
use Modules\GestionHumana\Descuento\LimiteLibranza;
use Modules\GestionHumana\Descuento\PlantillaDescuentosSpreadsheet;
use Modules\GestionHumana\Norma\ConceptoNorma;
use Modules\GestionHumana\Norma\NormaRepository;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Exception as ReaderException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Throwable;

/**
 * Descuentos de nómina (docs/es/gestion-humana/descuentos.md). Permisos del menú de nómina:
 * r para buscar y ver, w para crear y cargar, u para editar, d para activar e inactivar.
 */
class DescuentosController extends Controller
{
    /** La opción del menú, con sus permisos. */
    private const string OPCION = 'gestion-humana/procesos/nomina/menu';

    private const string MODULO = URL.'/principal/modulo/gestion-humana';

    private const string BUSCAR = 'descuentos/buscar';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:'.self::OPCION);
        if (!isset($_SESSION['login'])) {
            header("location: ".URL);
            die();
        }
    }

    public function buscar(): void
    {
        $this->pagina('r', 'buscar', 'Buscar descuentos de nómina', $this->barra()
            ->link('new', 'descuentos/crear', checkPermiso("w", self::OPCION))
            ->custom('cargar', 'Cargar desde Excel', 'upload', checkPermiso("w", self::OPCION))
            ->action('excel')
            ->windows(self::MODULO)
            ->link('back', 'menu'), [
                'estados' => DescuentoEncontrado::ESTADOS,
                'avisos' => AvisoDescuento::nombres(),
                'variables' => (new CatalogoDescuento(Database::connection()))->nombres(),
                'cambiaEstado' => (bool) checkPermiso("d", self::OPCION),
                'plantilla' => URL.'/gestion-humana/procesos/nomina/descuentos/plantilla',
            ]);
    }

    public function crear(): void
    {
        $this->pagina('w', 'crear', 'Crear descuento de nómina', $this->barra()
            ->action('save')
            ->link('search', self::BUSCAR)
            ->windows(self::MODULO)
            ->link('back', self::BUSCAR));
    }

    /** Un número que no existe vuelve a Buscar. */
    public function ver(string $id = ''): void
    {
        if (!(new DescuentoReader(Database::connection()))->existe((int) $id)) {
            header("location: ".URL."/gestion-humana/procesos/nomina/descuentos/buscar");
            die();
        }
        $editable = (bool) checkPermiso("u", self::OPCION);
        $cambiaEstado = (bool) checkPermiso("d", self::OPCION);
        $this->pagina('r', 'ver', ($editable ? 'Editar' : 'Ver').' descuento de nómina', $this->barra()
            ->link('new', 'descuentos/crear', checkPermiso("w", self::OPCION))
            ->action('save', $editable)
            ->custom('inactivar', 'Inactivar', 'power', $cambiaEstado)
            ->custom('activar', 'Activar', 'power', $cambiaEstado)
            ->link('search', self::BUSCAR)
            ->windows(self::MODULO)
            ->link('back', self::BUSCAR.'?documento='.(int) $id), ['id' => (int) $id]);
    }

    /** La plantilla de Excel para cargar. */
    public function plantilla(): void
    {
        if (!checkPermiso("w", self::OPCION)) {
            header("location: ".URL);
            die();
        }
        $this->descargar((new PlantillaDescuentosSpreadsheet((new CatalogoDescuento(Database::connection()))->listas($this->ahora())))->build(), PlantillaDescuentosSpreadsheet::FILE_NAME);
    }

    /** POST los filtros: la página de descuentos que encuentran. */
    public function busqueda(): never
    {
        $this->exigirPermiso("r");
        $busqueda = (new DescuentoFinder(Database::connection()))->buscar(DescuentoSearch::fromInput($_POST), $this->ahora());
        $this->responder([
            "status" => true,
            "data" => array_map(static fn (DescuentoEncontrado $descuento): array => $descuento->fila(), $busqueda['descuentos']),
            "total" => $busqueda['total'],
            "paginas" => $busqueda['paginas'],
            "estados" => $busqueda['estados'],
            "avisos" => $busqueda['avisos'],
        ]);
    }

    /** POST los filtros: el Excel de todos los que encuentran. */
    public function excel(): never
    {
        $this->exigirPermiso("r");
        $db = Database::connection();
        $search = DescuentoSearch::fromInput([...$_POST, 'por_pagina' => '']);
        $this->descargar((new DescuentosSpreadsheet(
            Issuer::current(Database::mysqli()),
            $search->label((new CatalogoDescuento($db))->nombres()[$search->variable] ?? ''),
            (new DescuentoFinder($db))->buscar($search, $this->ahora())['descuentos'],
            $this->ahora()->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build(), DescuentosSpreadsheet::FILE_NAME);
    }

    /** POST: lo que se puede escoger. */
    public function opciones(): never
    {
        $this->exigirPermiso("r");
        $db = Database::connection();
        $this->responder(["status" => true,"opciones" => (new CatalogoDescuento($db))->listas($this->ahora()) + [
            "normas" => (new NormaRepository($db))->catalogo(ConceptoNorma::Descuentos),
        ]]);
    }

    /** POST id: el descuento guardado, con sus vecinos. */
    public function datos(): never
    {
        $this->exigirPermiso("r");
        $descuentos = new DescuentoReader(Database::connection());
        $descuento = $descuentos->leer($this->entero('id'));
        if ($descuento === null) {
            $this->responder(["status" => false,"msg" => "El descuento no existe."]);
        }
        $this->responder(["status" => true,"descuento" => $descuento,"vecinos" => $descuentos->vecinos($descuento['id'])]);
    }

    /** POST id, contrato, modo, variable y cuotas (JSON): cuánto cabe en cada mes. */
    public function cupo(): never
    {
        $this->exigirPermiso("r");
        $limite = new LimiteLibranza(Database::connection());
        $this->responder([
            "status" => true,
            "clase" => $limite->clase($this->texto('modo'), $this->texto('variable'))->value,
            "meses" => $limite->meses($this->entero('contrato'), array_values(array_filter((array) json_decode($this->texto('cuotas'), true), is_array(...))), $this->entero('id')),
        ]);
    }

    /** POST id (0, uno nuevo) y datos (JSON, lo de DescuentoForm). */
    public function guardar(): never
    {
        $id = $this->entero('id');
        $this->exigirPermiso($id === 0 ? "w" : "u");
        $this->intentar(function () use ($id): array {
            $form = DescuentoForm::fromInput((array) json_decode($this->texto('datos'), true));
            $recorder = new DescuentoRecorder(Database::connection());
            if ($id === 0) {
                $nuevo = $recorder->crear($form, $this->auditoria());

                return ["msg" => "Descuento $nuevo creado.","id" => $nuevo];
            }

            return ["msg" => $recorder->editar($id, $form, $this->auditoria()) ? "Descuento actualizado." : "No había cambios para guardar.","id" => $id];
        });
    }

    /** POST id y activo (1 o 0). */
    public function estado(): never
    {
        $this->exigirPermiso("d");
        $this->intentar(function (): array {
            $activar = $this->texto('activo') === '1';
            (new DescuentoRecorder(Database::connection()))->cambiarEstado($this->entero('id'), $activar, $this->auditoria());

            return ["msg" => 'Descuento '.$this->entero('id').($activar ? ' activado.' : ' inactivado.')];
        });
    }

    /** POST archivo: el Excel hecho con la plantilla. */
    public function cargar(): never
    {
        $this->exigirPermiso("w");
        $this->intentar(function (): array {
            $archivo = $_FILES['archivo'] ?? [];
            if (($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                throw new InvalidDescuento('No se recibió el archivo.', 'archivo');
            }
            try {
                $libro = IOFactory::load($archivo['tmp_name'], 0, [IOFactory::READER_XLSX, IOFactory::READER_XLS]);
            } catch (ReaderException) {
                throw new InvalidDescuento('El archivo no es de Excel o está dañado.', 'archivo');
            }

            return (new CargaDescuentos(Database::connection()))->cargar($libro, $this->ahora(), $this->auditoria());
        });
    }

    /** @param  callable(): array<string, mixed>  $accion  lo que se responde si sale bien */
    private function intentar(callable $accion): never
    {
        try {
            $respuesta = ["status" => true] + $accion();
        } catch (InvalidDescuento $e) {
            $respuesta = ["status" => false,"msg" => $e->getMessage(),"campo" => $e->campo];
        } catch (Throwable $e) {
            error_log('Descuentos de nómina: '.$e->getMessage().' en '.$e->getFile().':'.$e->getLine());
            $respuesta = ["status" => false,"msg" => "Ha ocurrido un error y no se guardó nada. Inténtelo de nuevo."];
        }
        $this->responder($respuesta);
    }

    private function descargar(Spreadsheet $libro, string $nombre): never
    {
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.$nombre.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($libro, 'Xlsx')->save('php://output');
        die();
    }

    private function exigirPermiso(string $permiso): void
    {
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

    private function barra(): Toolbar
    {
        return new Toolbar(URL.'/gestion-humana/procesos/nomina/');
    }

    /** @param  array<string, mixed>  $pantalla */
    private function pagina(string $permiso, string $script, string $titulo, Toolbar $barra, array $pantalla = []): void
    {
        if (!checkPermiso($permiso, self::OPCION)) {
            header("location: ".URL);
            die();
        }
        $this->view->getView($this, 'Templates/stylebook', [
            'titulo_pagina' => $titulo,
            'js' => "GestionHumana/Procesos/Nomina/Descuentos/$script.js",
            'acciones' => $barra->toArray(),
            'menu_option' => self::OPCION,
            'pantalla' => $pantalla + ['titulo' => $titulo],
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

    private function auditoria(): AuditContext
    {
        $opcion = $_SESSION['opciones_permisos'][self::OPCION] ?? [];

        return new AuditContext((int) ($opcion['modulo'] ?? 0), (int) ($opcion['id_opcion'] ?? 0), (int) ($_SESSION['id'] ?? 0), (string) getRealIP(), $this->ahora()->format('Y-m-d H:i:s'));
    }
}

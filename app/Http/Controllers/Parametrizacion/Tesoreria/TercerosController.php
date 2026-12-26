<?php

namespace App\Http\Controllers\Parametrizacion\Tesoreria;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\Issuer;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\Connection;
use Modules\Tesoreria\Tercero\AuditoriaTercero;
use Modules\Tesoreria\Tercero\BusquedaTerceroQuery;
use Modules\Tesoreria\Tercero\BusquedaTerceroSpreadsheet;
use Modules\Tesoreria\Tercero\DigitoVerificacion;
use Modules\Tesoreria\Tercero\InvalidTercero;
use Modules\Tesoreria\Tercero\TerceroCatalog;
use Modules\Tesoreria\Tercero\TerceroEncontrado;
use Modules\Tesoreria\Tercero\TerceroForm;
use Modules\Tesoreria\Tercero\TerceroQuery;
use Modules\Tesoreria\Tercero\TerceroRecorder;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Parametrización > Tesorería > Tercero contribuyente: searches the third
 * parties and exports them to Excel (replaces teso-buscaterceros.php),
 * creates one (replaces teso-terceros.php) and edits one (replaces
 * teso-editaterceros.php).
 *
 * The copies of the screen in other modules (cont-, ccp-, acti-, inve-,
 * trans-, serv-terceros*.php, through vue/terceros/js/terceros.js) read and
 * save through these same JSON endpoints. They post `opcion`, their search
 * option (one of SCREEN_OPTIONS), and the endpoint then checks that option's
 * permissions and names it in the audit, as their own pages check it.
 *
 * The logic lives in Modules\Tesoreria\Tercero; this controller only reads
 * the request and answers.
 */
class TercerosController extends Controller
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'parametrizacion/tesoreria/terceros/buscar';

    /**
     * The option's former path, which databases whose menu has not been
     * synced yet still carry the permissions under.
     */
    private const string LEGACY_OPTION = 'teso-buscaterceros';

    private const string ROUTE = '/parametrizacion/tesoreria/terceros/';

    /**
     * The search options of the module copies of the screen, which their
     * create and edit pages hang from.
     */
    private const array SCREEN_OPTIONS = ['cont-buscaterceros', 'ccp-buscaterceros', 'acti-buscaterceros', 'inve-buscaterceros', 'trans-buscaterceros', 'serv-tercerosBuscar'];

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

    public function buscar(): void
    {
        $this->requirePermission('r');

        $data['botones'] = [
            'nuevo' => ['mostrar' => (bool) checkPermiso('w', $this->option()), 'url' => URL.self::ROUTE.'crear'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/principal/modulo/parametrizacion'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::ROUTE.'buscar'],
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
        ];
        $this->page('Buscar', 3, 'buscar', 'terceros_buscar.js', $data);
    }

    /**
     * The legacy page asked for the write permission to open it.
     */
    public function crear(): void
    {
        $this->requirePermission('w');

        $data['botones'] = $this->formButtons(0);
        $data['id'] = 0;
        $data['editable'] = true;
        $this->page('Crear', 1, 'crear', 'terceros_formulario.js', $data);
    }

    public function editar(string $id): void
    {
        $this->requirePermission('r');
        $id = preg_match('/^\d{1,10}$/', $id) === 1 ? (int) $id : 0;

        $data['botones'] = $this->formButtons($id);
        $data['id'] = $id;
        $data['editable'] = (bool) checkPermiso('u', $this->option());
        $this->page('Editar', 2, 'editar', 'terceros_formulario.js', $data);
    }

    /**
     * The lists the form picks from.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('r', json: true);
        $catalog = new TerceroCatalog($this->db());

        $this->respond([
            'status' => true,
            'tipos_persona' => $catalog->personTypes(),
            'regimenes' => $catalog->regimes(),
            'tipos_documento' => $catalog->documentTypes(),
            'departamentos' => $catalog->departments(),
            'municipios' => $catalog->municipalities(),
            'bancos' => $catalog->banks(),
        ]);
    }

    /**
     * POST document, document_type: whether the document is free, and a NIT's check digit.
     */
    public function getDocumento(): void
    {
        $this->requirePermission('r', json: true);
        $document = self::text('document');
        if ((new TerceroQuery($this->db()))->isDocumentTaken($document)) {
            $this->respond(['status' => false, 'msg' => 'El documento digitado ya existe.']);
        }

        $this->respond([
            'status' => true,
            'digito' => (int) self::text('document_type') === TerceroForm::NIT ? (string) DigitoVerificacion::of($document) : '',
        ]);
    }

    /**
     * POST text, type, status, per_page ('' for all), page: one page of third parties.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);
        $perPage = (int) self::text('per_page');
        $perPage = $perPage > 0 ? $perPage : null;
        $result = (new BusquedaTerceroQuery($this->db()))->search(self::text('text'), $perPage, max(1, (int) self::text('page')), self::text('type'), self::text('status'));

        $this->respond([
            'status' => true,
            'data' => array_map(static fn (TerceroEncontrado $row): array => $row->toArray(), $result['rows']),
            'total' => $result['total'],
            'paginas' => $perPage === null ? 1 : max(1, (int) ceil($result['total'] / $perPage)),
        ]);
    }

    /**
     * POST text, type, status: the Excel of every third party it finds.
     */
    public function excel(): void
    {
        $this->requirePermission('r');
        $text = self::text('text');
        $rows = (new BusquedaTerceroQuery($this->db()))->search($text, null, 1, self::text('type'), self::text('status'))['rows'];
        $spreadsheet = (new BusquedaTerceroSpreadsheet(Issuer::current(Database::mysqli()), $text, $rows, $this->now()->format('d/m/Y H:i'), Branding::logoPath(), self::text('type'), self::text('status')))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.BusquedaTerceroSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * POST id: the third party as the edit screen shows it, with its neighbours.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);
        $id = (int) self::text('id');
        $query = new TerceroQuery($this->db());
        $tercero = $query->find($id);
        if ($tercero === null) {
            $this->respond(['status' => false, 'msg' => 'El tercero no existe.']);
        }

        $this->respond(['status' => true, 'tercero' => $tercero, 'vecinos' => $query->neighbours($id), 'puede_guardar' => (bool) checkPermiso('u', $this->option())]);
    }

    /**
     * POST the new third party (see TerceroForm::fromInput()).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $id = $this->recorder()->create(TerceroForm::fromInput($_POST), $this->audit());
        } catch (InvalidTercero $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'El tercero se guardó con éxito.', 'id' => $id]);
    }

    /**
     * POST id and the edited third party (see TerceroForm::fromInput()).
     */
    public function actualizar(): void
    {
        $this->requirePermission('u', json: true);
        $id = (int) self::text('id');
        $identity = (new TerceroQuery($this->db()))->identity($id);
        if ($identity === null) {
            $this->respond(['status' => false, 'msg' => 'El tercero no existe.']);
        }

        try {
            $this->recorder()->update($id, TerceroForm::fromInput($_POST, $identity), $this->audit());
        } catch (InvalidTercero $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'El tercero se actualizó con éxito.']);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function formButtons(int $id): array
    {
        return [
            'nuevo' => ['mostrar' => (bool) checkPermiso('w', $this->option()), 'url' => URL.self::ROUTE.'crear'],
            'guardar' => ['mostrar' => (bool) checkPermiso($id === 0 ? 'w' : 'u', $this->option()), 'funcion' => 'save()'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::ROUTE.'buscar'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/principal/modulo/parametrizacion'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::ROUTE.($id === 0 ? 'crear' : 'editar/'.$id)],
            'atras' => ['mostrar' => true, 'url' => URL.self::ROUTE.'buscar'],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function page(string $type, int $typeNumber, string $view, string $script, array $data): void
    {
        $data['titulo_pagina'] = 'Terceros';
        $data['nombre_tipo_pagina'] = $type;
        $data['tipo_pagina'] = $typeNumber;
        $data['cargando'] = true;
        $data['vue'] = true;
        $data['js'] = 'Parametrizacion/Tesoreria/Terceros/'.$script;
        $this->view->getView($this, 'Parametrizacion/Tesoreria/Terceros/'.$view, $data, true);
    }

    /**
     * Who acts, for the two audit logs, from the session and the screen's menu option.
     */
    private function audit(): AuditoriaTercero
    {
        $option = $_SESSION['opciones_permisos'][$this->option()] ?? [];

        return new AuditoriaTercero(
            new AuditContext((int) ($option['modulo'] ?? 0), (int) ($option['id_opcion'] ?? 0), (int) ($_SESSION['id'] ?? 0), (string) getRealIP(), $this->now()->format('Y-m-d H:i:s')),
            (string) ($_SESSION['cedulausu'] ?? ''),
            (string) ($_SESSION['usuario'] ?? ''),
            (string) ($option['nombre'] ?? ''),
        );
    }

    private function recorder(): TerceroRecorder
    {
        $db = $this->db();

        return new TerceroRecorder($db, new TerceroCatalog($db));
    }

    private function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('America/Bogota'));
    }

    private function db(): Connection
    {
        return Database::connection();
    }

    private static function text(string $key): string
    {
        return is_scalar($_POST[$key] ?? null) ? trim((string) $_POST[$key]) : '';
    }

    /**
     * The path the session's permissions for this screen are kept under.
     */
    private function option(): string
    {
        return self::optionFor(self::text('opcion'), is_array($_SESSION['opciones_permisos'] ?? null) ? $_SESSION['opciones_permisos'] : []);
    }

    /**
     * The module copy's option it posts, when it is one of SCREEN_OPTIONS
     * and the user's menu has it; otherwise this screen's option, under its
     * former path while the menu is not synced.
     *
     * @param  array<string, mixed>  $optionPermissions  $_SESSION['opciones_permisos']
     */
    public static function optionFor(string $screen, array $optionPermissions): string
    {
        if (in_array($screen, self::SCREEN_OPTIONS, true) && isset($optionPermissions[$screen])) {
            return $screen;
        }

        return isset($optionPermissions[self::OPTION]) ? self::OPTION : self::LEGACY_OPTION;
    }

    private function requirePermission(string $permission, bool $json = false): void
    {
        if (checkPermiso($permission, $this->option())) {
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

<?php

namespace App\Http\Controllers\Tesoreria\Recaudos;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\VigenciaUsuario;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;
use Modules\Tesoreria\RecaudoPorClasificar\Identificacion\Identificacion;
use Modules\Tesoreria\RecaudoPorClasificar\Identificacion\IdentificacionAnnulment;
use Modules\Tesoreria\RecaudoPorClasificar\Identificacion\IdentificacionPdf;
use Modules\Tesoreria\RecaudoPorClasificar\Identificacion\IdentificacionRecorder;
use Modules\Tesoreria\RecaudoPorClasificar\Identificacion\IdentificacionRepository;
use Modules\Tesoreria\RecaudoPorClasificar\Identificacion\IdentificacionSearch;
use Modules\Tesoreria\RecaudoPorClasificar\Identificacion\IdentificacionSpreadsheet;
use Modules\Tesoreria\RecaudoPorClasificar\Identificacion\InvalidIdentificacion;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Tesorería > Identificar recaudo por clasificar: crear, buscar and ver.
 * Replaces teso-identificar.php, teso-sinidentificar-ventana.php,
 * teso-buscaidentificar.php, teso-editaidentificar.php,
 * teso-pdfidentificar.php, teso-ingresosidentificarexcel.php and
 * reversar-identificar.php; the logic lives in
 * Modules\Tesoreria\RecaudoPorClasificar\Identificacion, which reproduces the
 * legacy pages. This controller only reads the request and answers.
 */
class IdentificarRecaudoController extends Controller
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'tesoreria/recaudos/identificar/crear';

    /**
     * The option's former path, which sessions started before the menu
     * pointed here still carry their permissions under.
     */
    private const string LEGACY_OPTION = 'teso-identificar';

    private const string CREATE_URL = '/tesoreria/recaudos/identificar/crear';

    private const string SEARCH_URL = '/tesoreria/recaudos/identificar/buscar';

    private const string VIEW_URL = '/tesoreria/recaudos/identificar/ver/';

    private const string TITLE = 'Identificar recaudo por clasificar';

    private const string SCRIPT = 'Tesoreria/Recaudos/identificar_recaudo.js';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:tesoreria/recaudos/identificar/crear');
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    public function crear(): void
    {
        $this->requirePermission('w');

        $data['botones'] = [
            'nuevo' => ['mostrar' => true, 'url' => URL.self::CREATE_URL],
            'guardar' => ['mostrar' => true, 'funcion' => 'save()'],
            'buscar' => ['mostrar' => checkPermiso('r', $this->option()), 'url' => URL.self::SEARCH_URL],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::CREATE_URL],
        ];
        $data['titulo_pagina'] = self::TITLE;
        $data['nombre_tipo_pagina'] = 'Crear';
        $data['tipo_pagina'] = 1;
        $data['vue'] = true;
        $data['js'] = self::SCRIPT;
        $this->view->getView($this, 'Tesoreria/Recaudos/IdentificarRecaudo/crear', $data, true);
    }

    public function buscar(): void
    {
        $this->requirePermission('r');

        $data['botones'] = [
            'nuevo' => ['mostrar' => checkPermiso('w', $this->option()), 'url' => URL.self::CREATE_URL],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
        ];
        $data['titulo_pagina'] = self::TITLE;
        $data['nombre_tipo_pagina'] = 'Buscar';
        $data['tipo_pagina'] = 3;
        $data['vue'] = true;
        $data['js'] = self::SCRIPT;
        $this->view->getView($this, 'Tesoreria/Recaudos/IdentificarRecaudo/buscar', $data, true);
    }

    /**
     * @param  string  $id  the identification number
     */
    public function ver(string $id = ''): void
    {
        $this->requirePermission('r');

        $number = (int) $id;
        $data['botones'] = [
            'nuevo' => ['mostrar' => checkPermiso('w', $this->option()), 'url' => URL.self::CREATE_URL],
            'buscar' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::VIEW_URL.$number],
            'pdf' => ['mostrar' => true, 'funcion' => 'pdf()'],
            'atras' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL."?recibo={$number}"],
        ];
        $data['titulo_pagina'] = self::TITLE;
        $data['nombre_tipo_pagina'] = 'Ver';
        $data['tipo_pagina'] = 2;
        $data['consecutivo'] = $number;
        $data['vue'] = true;
        $data['js'] = self::SCRIPT;
        $this->view->getView($this, 'Tesoreria/Recaudos/IdentificarRecaudo/ver', $data, true);
    }

    /**
     * The number the voucher will take when saved (the largest plus one, as
     * the legacy screen showed it) and the user's fiscal year.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('w', json: true);

        $connection = Database::mysqli();
        $this->respond([
            'status' => true,
            'consecutivo' => (new IdentificacionRepository($connection))->nextNumber(),
            'vigencia' => (new VigenciaUsuario($connection))->of($this->userDocument()),
        ]);
    }

    /**
     * POST buscar: the collections waiting to be identified, for the picker.
     */
    public function getRecaudosPendientes(): void
    {
        $this->requirePermission('w', json: true);

        $this->respond(['status' => true, 'data' => $this->repository()->pending($this->rawInput('buscar'))]);
    }

    /**
     * POST recaudo: the collection picked, with what it identifies.
     */
    public function getRecaudo(): void
    {
        $this->requirePermission('w', json: true);

        $collection = $this->repository()->collection($this->input('recaudo'));
        if ($collection === null) {
            $this->respond(['status' => false, 'msg' => IdentificacionRecorder::COLLECTION_MISSING]);
        }

        $this->respond(['status' => true, 'recaudo' => $collection->toArray(), 'letras' => $this->inWords((float) $collection->total())]);
    }

    /**
     * POST recaudo, fecha and concepto (see Modules\Tesoreria\RecaudoPorClasificar\Identificacion\Identificacion).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        $connection = Database::mysqli();
        try {
            $saved = (new IdentificacionRecorder($connection, new IdentificacionRepository($connection)))->record(
                Identificacion::fromInput($_POST),
                WriteGuard::forUser(new PeriodoCerrado($connection), $this->userDocument()),
            );
        } catch (InvalidIdentificacion|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'Se ha almacenado el Ingreso por identificar con Exito', 'consecutivo' => $saved['id']]);
    }

    /**
     * POST numero, concepto, fecha_inicial, fecha_final: the identifications
     * found, with whether the user may annul each.
     */
    public function getBuscar(): void
    {
        $this->requirePermission('r', json: true);

        $connection = Database::mysqli();
        $annulment = new IdentificacionAnnulment($connection);
        $user = $this->userDocument();
        $rows = array_map(
            fn (array $row): array => [...$row, 'can_annul' => $annulment->canAnnul($row['status'], $row['date'], $user)],
            (new IdentificacionRepository($connection))->search(IdentificacionSearch::fromInput($_POST)),
        );

        $this->respond(['status' => true, 'data' => $rows]);
    }

    /**
     * POST ingreso: annuls an active identification.
     */
    public function anular(): void
    {
        $this->requirePermission('w', json: true);

        $connection = Database::mysqli();
        try {
            (new IdentificacionAnnulment($connection))->annul(
                $this->input('ingreso'),
                WriteGuard::forUser(new PeriodoCerrado($connection), $this->userDocument()),
            );
        } catch (InvalidIdentificacion|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'Se anuló el ingreso identificado con éxito.']);
    }

    /**
     * POST numero, concepto, fecha_inicial, fecha_final: every identification
     * the Buscar filters find, as an Excel file.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        $connection = Database::mysqli();
        $search = IdentificacionSearch::fromInput($_POST);
        $spreadsheet = (new IdentificacionSpreadsheet(
            Issuer::current($connection),
            $search,
            (new IdentificacionRepository($connection))->search($search),
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.IdentificacionSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * POST ingreso: the identification as Ver shows it.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $number = $this->input('ingreso');
        $repository = $this->repository();
        $identification = $repository->find($number);
        if ($identification === null) {
            $this->respond(['status' => false, 'msg' => "El ingreso identificado {$number} no existe."]);
        }

        $this->respond([
            'status' => true,
            'ingreso' => $identification->toArray(),
            'letras' => $this->inWords((float) $identification->total()),
            'vecinos' => $repository->neighbors($number),
        ]);
    }

    /**
     * POST ingreso.
     */
    public function pdf(): void
    {
        $this->requirePermission('r');

        $connection = Database::mysqli();
        $identification = (new IdentificacionRepository($connection))->find($this->input('ingreso'));
        if ($identification === null) {
            http_response_code(404);
            die();
        }

        date_default_timezone_set('America/Bogota');
        $pdf = new IdentificacionPdf(
            Issuer::current($connection),
            $identification,
            $this->inWords((float) $identification->total()),
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            ['assets/img/anulado.png'],
        );
        $pdf->render()->Output('ingreso_identificado_'.$identification->number.'.pdf', 'I');
        die();
    }

    /**
     * The legacy convertir() (conversor.php) followed by "PESOS M/CTE".
     */
    private function inWords(float $amount): string
    {
        return convertir($amount).' PESOS M/CTE';
    }

    private function userDocument(): string
    {
        return (string) ($_SESSION['cedulausu'] ?? '');
    }

    private function input(string $key): string
    {
        return trim($this->rawInput($key));
    }

    /**
     * A posted value as it came, for what the legacy screen used untouched.
     */
    private function rawInput(string $key): string
    {
        return is_scalar($_POST[$key] ?? null) ? (string) $_POST[$key] : '';
    }

    private function repository(): IdentificacionRepository
    {
        return new IdentificacionRepository(Database::mysqli());
    }

    /**
     * The path the session's permissions for this screen are kept under.
     */
    private function option(): string
    {
        return isset($_SESSION['opciones_permisos'][self::OPTION]) ? self::OPTION : self::LEGACY_OPTION;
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

<?php

namespace App\Http\Controllers\Tesoreria\Recaudos;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\TerceroSearch;
use Modules\Contabilidad\VigenciaUsuario;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;
use Modules\Tesoreria\RecaudoPorClasificar\Collection;
use Modules\Tesoreria\RecaudoPorClasificar\CollectionAnnulment;
use Modules\Tesoreria\RecaudoPorClasificar\CollectionCatalog;
use Modules\Tesoreria\RecaudoPorClasificar\CollectionPdf;
use Modules\Tesoreria\RecaudoPorClasificar\CollectionRecorder;
use Modules\Tesoreria\RecaudoPorClasificar\CollectionRepository;
use Modules\Tesoreria\RecaudoPorClasificar\CollectionSearch;
use Modules\Tesoreria\RecaudoPorClasificar\CollectionSpreadsheet;
use Modules\Tesoreria\RecaudoPorClasificar\InvalidCollection;
use Modules\Tesoreria\RecaudoPorClasificar\ManualIdentification;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Tesorería > Recaudo por clasificar: crear, buscar and ver. Replaces
 * teso-sinidentificar.php, teso-buscasinidentificar.php,
 * teso-editasinidentificar.php, teso-pdfsinidentificar.php,
 * teso-sinidentificarpdf.php and teso-ingresossinidentificarexcel.php; the
 * logic lives in Modules\Tesoreria\RecaudoPorClasificar, which reproduces the
 * legacy pages. This controller only reads the request and answers.
 */
class RecaudoPorClasificarController extends Controller
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'tesoreria/recaudos/por-clasificar/crear';

    /**
     * The option's former path, which sessions started before the menu
     * pointed here still carry their permissions under.
     */
    private const string LEGACY_OPTION = 'teso-sinidentificar';

    private const string CREATE_URL = '/tesoreria/recaudos/por-clasificar/crear';

    private const string SEARCH_URL = '/tesoreria/recaudos/por-clasificar/buscar';

    private const string VIEW_URL = '/tesoreria/recaudos/por-clasificar/ver/';

    private const string TITLE = 'Recaudo por clasificar';

    private const string SCRIPT = 'Tesoreria/Recaudos/recaudo_por_clasificar.js';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:tesoreria/recaudos/por-clasificar/crear');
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
        $this->view->getView($this, 'Tesoreria/Recaudos/RecaudoPorClasificar/crear', $data, true);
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
        $this->view->getView($this, 'Tesoreria/Recaudos/RecaudoPorClasificar/buscar', $data, true);
    }

    /**
     * @param  string  $id  the collection number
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
        $this->view->getView($this, 'Tesoreria/Recaudos/RecaudoPorClasificar/ver', $data, true);
    }

    /**
     * The new collection's number, the income of its lines, the cost
     * centers, the user's lock date and fiscal year.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('w', json: true);

        $connection = Database::mysqli();
        $catalog = new CollectionCatalog($connection);
        $user = $this->userDocument();
        $this->respond([
            'status' => true,
            'consecutivo' => $catalog->nextNumber(),
            'ingreso' => $catalog->income(),
            'centros' => $catalog->costCenters(),
            'fecha_bloqueo' => $catalog->lockDate($user),
            'vigencia' => (new VigenciaUsuario($connection))->of($user),
            'letras' => $this->inWords(0),
        ]);
    }

    /**
     * POST total: the amount in words, as the screen shows it under the lines.
     */
    public function getLetras(): void
    {
        $this->requirePermission('w', json: true);

        $this->respond(['status' => true, 'letras' => $this->inWords((float) $this->input('total'))]);
    }

    /**
     * POST buscar: the third parties of the picker.
     */
    public function getTerceros(): void
    {
        $this->requirePermission('w', json: true);

        $this->respond(['status' => true, 'data' => (new TerceroSearch(Database::mysqli()))->search($this->input('buscar'))]);
    }

    /**
     * POST documento: the name of the third party typed on the screen.
     */
    public function getTercero(): void
    {
        $this->requirePermission('w', json: true);

        $name = (new LegacyNames(Database::mysqli()))->thirdParty($this->input('documento'));
        if ($name === '') {
            $this->respond(['status' => false, 'msg' => 'Tercero Incorrecto o no Existe']);
        }

        $this->respond(['status' => true, 'nombre' => $name]);
    }

    /**
     * POST buscar: the bank accounts of the picker.
     */
    public function getCuentasBancarias(): void
    {
        $this->requirePermission('w', json: true);

        $this->respond(['status' => true, 'data' => $this->catalog()->bankAccounts($this->input('buscar'))]);
    }

    /**
     * POST the collection (see Modules\Tesoreria\RecaudoPorClasificar\Collection).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        $connection = Database::mysqli();
        $catalog = new CollectionCatalog($connection);
        try {
            $collection = Collection::fromInput($_POST, $catalog->income());
            if (! $catalog->hasBankAccount($collection->bankAccount, $collection->bankAccountNumber, $collection->bankHolder)) {
                throw new InvalidCollection(Collection::MISSING_DATA);
            }
            $number = (new CollectionRecorder($connection, $catalog))->record(
                $collection,
                WriteGuard::forUser(new PeriodoCerrado($connection), $this->userDocument()),
                (string) ($_SESSION['usuario'] ?? ''),
            );
        } catch (InvalidCollection|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'Se ha almacenado el Ingreso por identificar con Exito', 'consecutivo' => $number]);
    }

    /**
     * POST numero, concepto, fecha_inicial, fecha_final: the collections
     * found, with whether the user may annul each.
     */
    public function getBuscar(): void
    {
        $this->requirePermission('r', json: true);

        $connection = Database::mysqli();
        $annulment = new CollectionAnnulment($connection);
        $user = $this->userDocument();
        $rows = array_map(
            fn (array $row): array => [...$row, 'can_annul' => $annulment->canAnnul($row['status'], $row['date'], $user)],
            (new CollectionRepository($connection))->search(CollectionSearch::fromInput($_POST)),
        );

        $this->respond(['status' => true, 'data' => $rows]);
    }

    /**
     * POST recaudo: annuls an active collection.
     */
    public function anular(): void
    {
        $this->requirePermission('w', json: true);

        $connection = Database::mysqli();
        try {
            (new CollectionAnnulment($connection))->annul(
                $this->input('recaudo'),
                WriteGuard::forUser(new PeriodoCerrado($connection), $this->userDocument()),
            );
        } catch (InvalidCollection|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'Se anuló el recaudo con éxito.']);
    }

    /**
     * POST numero, concepto, fecha_inicial, fecha_final: every collection
     * the Buscar filters find, as an Excel file.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        $connection = Database::mysqli();
        $search = CollectionSearch::fromInput($_POST);
        $spreadsheet = (new CollectionSpreadsheet(
            Issuer::current($connection),
            $search,
            (new CollectionRepository($connection))->search($search),
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.CollectionSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * POST recaudo: the collection as Ver shows it.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $number = $this->input('recaudo');
        $repository = $this->repository();
        $collection = $repository->find($number);
        if ($collection === null) {
            $this->respond(['status' => false, 'msg' => "El recaudo {$number} no existe."]);
        }

        $this->respond([
            'status' => true,
            'recaudo' => $collection->toArray(),
            'letras' => $this->inWords((float) $collection->total()),
            'vecinos' => $repository->neighbors($number),
        ]);
    }

    /**
     * POST recaudo and comprobante: saves the manual identification.
     */
    public function guardarIdentificacion(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $message = (new ManualIdentification(Database::mysqli()))->identify($this->input('recaudo'), $this->rawInput('comprobante'));
        } catch (InvalidCollection $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => $message]);
    }

    /**
     * POST recaudo.
     */
    public function pdf(): void
    {
        $this->requirePermission('r');

        $connection = Database::mysqli();
        $collection = (new CollectionRepository($connection))->find($this->input('recaudo'));
        if ($collection === null) {
            http_response_code(404);
            die();
        }

        date_default_timezone_set('America/Bogota');
        $pdf = new CollectionPdf(
            Issuer::current($connection),
            $collection,
            $this->inWords((float) $collection->total()),
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            ['assets/img/anulado.png'],
        );
        $pdf->render()->Output('recaudo_por_clasificar_'.$collection->number.'.pdf', 'I');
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
     * A posted value as it came, for what the legacy screen saved untouched.
     */
    private function rawInput(string $key): string
    {
        return is_scalar($_POST[$key] ?? null) ? (string) $_POST[$key] : '';
    }

    private function catalog(): CollectionCatalog
    {
        return new CollectionCatalog(Database::mysqli());
    }

    private function repository(): CollectionRepository
    {
        return new CollectionRepository(Database::mysqli());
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

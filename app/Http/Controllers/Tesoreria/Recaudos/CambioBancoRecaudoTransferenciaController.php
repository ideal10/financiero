<?php

namespace App\Http\Controllers\Tesoreria\Recaudos;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Contabilidad\PeriodoCerrado;
use App\Audit\AuditContext;
use App\Database;
use App\Identity\Identity;
use App\Pdf\Issuer;
use App\Storage\Branding;
use Modules\Tesoreria\CambioBanco\CuentaBancariaDirectory;
use Modules\Tesoreria\CambioBanco\CambioBancoSearch;
use Modules\Tesoreria\CambioBanco\CambioBancoSpreadsheet;
use Modules\Tesoreria\CambioBanco\InvalidCambioBanco;
use Modules\Tesoreria\CambioBanco\CambioBancoRecaudoTransferenciaRecorder;
use Modules\Tesoreria\CambioBanco\CambioBancoRecaudoTransferenciaRepository;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Tesorería > Cambio de banco > Modificar banco recaudo transferencia:
 * moves a transfer collection to another bank account and keeps the history
 * of those changes. Replaces teso-modificarBancoRecaudoBuscar.php and
 * teso-modificarBancoRecaudoEditar.php. The logic lives in
 * Modules\Tesoreria\CambioBanco; this controller only reads the request and
 * answers.
 */
class CambioBancoRecaudoTransferenciaController extends Controller
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'tesoreria/cambio-banco/menu';

    private const string SEARCH_URL = '/tesoreria/cambio-banco/recaudos-transferencia/buscar';

    private const string VIEW_URL = '/tesoreria/cambio-banco/recaudos-transferencia/ver/';

    private const string TITLE = 'Modificar banco recaudo transferencia';

    private const string SCRIPT = 'Tesoreria/Recaudos/cambio_banco_recaudo_transferencia.js';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:tesoreria/cambio-banco/menu');
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    public function buscar(): void
    {
        $this->requirePermission('r');

        $data['botones'] = [
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'atras' => ['mostrar' => true, 'url' => URL.'/tesoreria/cambio-banco/menu'],
        ];
        $data['titulo_pagina'] = self::TITLE;
        $data['nombre_tipo_pagina'] = 'Buscar';
        $data['tipo_pagina'] = 3;
        $data['vue'] = true;
        $data['js'] = self::SCRIPT;
        $this->view->getView($this, 'Tesoreria/Recaudos/CambioBancoRecaudoTransferencia/buscar', $data, true);
    }

    /**
     * @param  string  $id  the collection number
     */
    public function ver(string $id = ''): void
    {
        $this->requirePermission('r');

        $number = (int) $id;
        $collection = $this->repository()->collection($number);
        $data['botones'] = [
            'guardar' => ['mostrar' => $collection !== null && $this->canSave($collection->changeBlocker()), 'funcion' => 'save()'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::VIEW_URL.$number],
            'atras' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL."?recaudo={$number}"],
        ];
        $data['titulo_pagina'] = self::TITLE;
        $data['nombre_tipo_pagina'] = 'Ver';
        $data['tipo_pagina'] = 2;
        $data['consecutivo'] = $number;
        $data['vue'] = true;
        $data['js'] = self::SCRIPT;
        $this->view->getView($this, 'Tesoreria/Recaudos/CambioBancoRecaudoTransferencia/ver', $data, true);
    }

    /**
     * POST tipo (recaudos|cambios), buscar, tercero, pagina, por_pagina.
     */
    public function getBuscar(): void
    {
        $this->requirePermission('r', json: true);

        $search = CambioBancoSearch::fromInput($_POST);
        $repository = $this->repository();
        $result = ($_POST['tipo'] ?? '') === 'cambios' ? $repository->changes($search) : $repository->collections($search);

        $this->respond([
            'data' => array_map(fn ($row) => $row->toArray(), $result['rows']),
            ...$result['pagination']->toArray(),
        ]);
    }

    /**
     * POST data, the search as JSON (tipo recaudos|cambios, buscar, tercero): the
     * Excel of the tab on screen, with every row of the search and not only
     * the page.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        $input = json_decode((string) ($_POST['data'] ?? ''), true);
        $input = is_array($input) ? $input : [];
        $filters = CambioBancoSearch::fromInput($input);
        $search = new CambioBancoSearch($filters->term, $filters->thirdParty, 1, null);
        $connection = Database::mysqli();
        $issuer = Issuer::current($connection);
        $repository = $this->repository();
        $generatedAt = (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i');
        $isChanges = ($input['tipo'] ?? '') === 'cambios';
        $spreadsheet = ($isChanges
            ? CambioBancoSpreadsheet::transferCollectionChanges($issuer, self::TITLE, $search, $repository->changes($search)['rows'], $generatedAt, Branding::logoPath())
            : CambioBancoSpreadsheet::transferCollections($issuer, self::TITLE, $search, $repository->collections($search)['rows'], $generatedAt, Branding::logoPath()))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.CambioBancoSpreadsheet::fileName('recaudos transferencia'.($isChanges ? ' cambios' : '')).'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * POST recaudo: the collection, its neighbours and the bank accounts it
     * can move to.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $number = (int) ($_POST['recaudo'] ?? 0);
        $connection = Database::mysqli();
        $repository = new CambioBancoRecaudoTransferenciaRepository($connection, Identity::users());
        $collection = $repository->collection($number);
        if ($collection === null) {
            $this->respond(['status' => false, 'msg' => "El recaudo {$number} no existe."]);
        }

        $this->respond([
            'status' => true,
            'recaudo' => $collection->toArray(),
            'vecinos' => $repository->neighbours($number),
            'cuentas' => array_map(fn ($account) => $account->toArray(), (new CuentaBancariaDirectory($connection))->active()),
            'puede_guardar' => $this->canSave($collection->changeBlocker()),
        ]);
    }

    /**
     * POST recaudo, cuenta, causa.
     */
    public function guardar(): void
    {
        $this->requirePermission('u', json: true);

        $connection = Database::mysqli();
        $recorder = new CambioBancoRecaudoTransferenciaRecorder(new CambioBancoRecaudoTransferenciaRepository($connection, Identity::users()), new PeriodoCerrado($connection), new CuentaBancariaDirectory($connection));
        $option = $_SESSION['opciones_permisos'][self::OPTION] ?? [];
        $audit = new AuditContext(
            (int) ($option['modulo'] ?? 0),
            (int) ($option['id_opcion'] ?? 0),
            (int) ($_SESSION['id'] ?? 0),
            (string) getRealIP(),
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s'),
        );
        try {
            $recorder->record($_POST, (string) ($_SESSION['cedulausu'] ?? ''), $audit);
        } catch (InvalidCambioBanco $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'Se ha actualizado el recaudo con éxito.']);
    }

    private function canSave(?string $blocker): bool
    {
        return $blocker === null && checkPermiso('u', self::OPTION);
    }

    private function repository(): CambioBancoRecaudoTransferenciaRepository
    {
        return new CambioBancoRecaudoTransferenciaRepository(Database::mysqli(), Identity::users());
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

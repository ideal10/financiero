<?php

namespace App\Http\Controllers\Contabilidad\Herramientas\Reflejar;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\Issuer;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\RecaudoTransferencia\InvalidRecaudoTransferencia;
use Modules\Tesoreria\RecaudoTransferencia\RecaudoTransferenciaCatalog;
use Modules\Tesoreria\RecaudoTransferencia\RecaudoTransferenciaPdf;
use Modules\Tesoreria\RecaudoTransferencia\RecaudoTransferenciaRecorder;
use Modules\Tesoreria\RecaudoTransferencia\RecaudoTransferenciaRepository;
use Modules\Tesoreria\RecaudoTransferencia\RecaudoTransferenciaSearch;

/**
 * Contabilidad > Herramientas > Reflejar documentos > Comprobante de
 * transferencia: lists the transfer collections and writes the lines, budget
 * rows and voucher of one again from its settlement. Replaces the
 * `...TransferenciaReflejar` pages of RecaudosController; the collections are
 * read and reflected by Modules\Tesoreria\RecaudoTransferencia, and the
 * screen is the one of Tesorería's (same views and script) in its "reflejar"
 * mode. This controller only reads the request and answers.
 */
class ReflejarRecaudoTransferenciaController extends Controller
{
    /**
     * The menu options the screen hangs from, which carry its permissions:
     * the reflect menu, or the legacy one.
     */
    private const array OPTIONS = ['contabilidad/herramientas/reflejar/menu', 'cont-reflejardocsccpet'];

    private const string SEARCH_URL = '/contabilidad/herramientas/comprobante-transferencia/buscar';

    private const string VIEW_URL = '/contabilidad/herramientas/comprobante-transferencia/ver/';

    private const string MENU_URL = '/contabilidad/herramientas/reflejar/menu';

    private const string TITLE = 'Reflejar comprobante de transferencia';

    private const string SCRIPT = 'Tesoreria/Recaudos/recaudo_transferencia.js';

    private ?string $option = null;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    public function buscar(): void
    {
        $this->requirePermission('r');

        $data['botones'] = [
            'ventana' => ['mostrar' => true, 'url' => URL.'/cont-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'atras' => ['mostrar' => true, 'url' => URL.self::MENU_URL],
        ];
        $this->render('buscar', 'Buscar', 3, $data);
    }

    /**
     * @param  string  $id  the collection's number; blank opens the last one
     */
    public function ver(string $id = ''): void
    {
        $this->requirePermission('r');

        $repository = $this->repository();
        $number = (int) ($id !== '' ? $id : ($repository->latest() ?? 0));
        $collection = $number > 0 ? $repository->find($number) : null;
        $data['botones'] = [
            'reflejar' => ['mostrar' => $collection !== null && $collection->status !== 'N' && $this->canReflect(), 'funcion' => 'reflejar()'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'ventana' => ['mostrar' => true, 'url' => URL.'/cont-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::VIEW_URL.$number],
            'pdf' => ['mostrar' => true, 'funcion' => 'pdf()'],
            'atras' => ['mostrar' => true, 'url' => URL.self::MENU_URL],
        ];
        $data['consecutivo'] = $number;
        $this->render('ver', 'Ver', 2, $data);
    }

    /**
     * POST the filters (see RecaudoTransferenciaSearch::fromInput()): one page of collections.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $search = RecaudoTransferenciaSearch::fromInput($_POST);
        $result = $this->repository()->search($search);
        $this->respond([
            'status' => true,
            'data' => array_map(fn ($row): array => $row->toArray(), $result['rows']),
            'total' => $result['total'],
            'paginas' => $search->perPage === null ? 1 : max(1, (int) ceil($result['total'] / $search->perPage)),
        ]);
    }

    /**
     * POST recaudo: the collection as Ver shows it, with its neighbors.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, ['recaudo' => 'required|integer|min:0']);

        $number = (int) $input['recaudo'];
        $repository = $this->repository();
        $collection = $repository->find($number);
        if ($collection === null) {
            $this->respond(['status' => false, 'msg' => "El recaudo de transferencia {$number} no existe.", 'vecinos' => $repository->neighbors($number)]);
        }

        $this->respond(['status' => true, 'recaudo' => $collection->toArray(), 'vecinos' => $repository->neighbors($number)]);
    }

    /**
     * POST recaudo: writes the collection's voucher, lines and budget rows again.
     */
    public function reflejar(): void
    {
        $this->requirePermission('r', json: true);
        if (! $this->canReflect()) {
            $this->respond(['status' => false, 'msg' => 'No tiene permiso para esta acción.']);
        }
        $input = $this->validate($_POST, ['recaudo' => 'required|integer|min:1']);

        $guard = WriteGuard::forUser(new PeriodoCerrado(Database::mysqli()), (string) ($_SESSION['cedulausu'] ?? ''));
        try {
            $this->recorder()->reflect((int) $input['recaudo'], $guard, $this->audit());
        } catch (InvalidRecaudoTransferencia $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        } catch (InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => 'No se reflejó el recaudo: '.$e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'Datos reflejados.']);
    }

    /**
     * @param  string  $id  the collection's number
     */
    public function pdf(string $id = ''): void
    {
        $this->requirePermission('r');

        $collection = $this->repository()->find((int) $id);
        if ($collection === null) {
            http_response_code(404);
            die();
        }

        date_default_timezone_set('America/Bogota');
        (new RecaudoTransferenciaPdf(
            Issuer::current(Database::mysqli()),
            $collection,
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            [$collection->status === 'R' ? 'assets/img/reversado.png' : 'assets/img/anulado.png'],
        ))->render()->Output('transferencia_'.$collection->number.'.pdf', 'I');
        die();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function render(string $view, string $pageName, int $pageType, array $data): void
    {
        $data['titulo_pagina'] = self::TITLE;
        $data['nombre_tipo_pagina'] = $pageName;
        $data['tipo_pagina'] = $pageType;
        $data['modo'] = 'reflejar';
        $data['vue'] = true;
        $data['js'] = self::SCRIPT;
        $this->view->getView($this, 'Tesoreria/Recaudos/RecaudoTransferencia/'.$view, $data, true);
    }

    /**
     * Who acts, from where and when, under the reflect menu's option.
     */
    private function audit(): AuditContext
    {
        $option = $_SESSION['opciones_permisos'][$this->option] ?? [];

        return new AuditContext(
            (int) ($option['modulo'] ?? 0),
            (int) ($option['id_opcion'] ?? 0),
            (int) ($_SESSION['id'] ?? 0),
            (string) getRealIP(),
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s'),
        );
    }

    /** The legacy rule: whoever may create or edit in the reflect menu. */
    private function canReflect(): bool
    {
        return checkPermiso('w', (string) $this->option) || checkPermiso('u', (string) $this->option);
    }

    private function repository(): RecaudoTransferenciaRepository
    {
        return new RecaudoTransferenciaRepository(Database::connection());
    }

    private function recorder(): RecaudoTransferenciaRecorder
    {
        return new RecaudoTransferenciaRecorder(Database::mysqli(), new RecaudoTransferenciaCatalog(Database::connection()), $this->repository());
    }

    private function requirePermission(string $permission, bool $json = false): void
    {
        checkPermiso($permission); // loads the session's options before they are looked up
        foreach (self::OPTIONS as $option) {
            if (isset($_SESSION['opciones_permisos'][$option]) && checkPermiso($permission, $option)) {
                $this->option = $option;

                return;
            }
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

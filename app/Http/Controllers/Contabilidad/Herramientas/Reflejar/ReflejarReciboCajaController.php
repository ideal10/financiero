<?php

namespace App\Http\Controllers\Contabilidad\Herramientas\Reflejar;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Contabilidad\Reflejo\ReciboCaja\ReciboCajaReflector;
use Modules\Contabilidad\Reflejo\ReciboCaja\ReciboReflejadoPdf;
use Modules\Contabilidad\Reflejo\ReciboCaja\ReciboReflejadoRepository;
use Modules\Contabilidad\VigenciaUsuario;
use App\Audit\AuditContext;
use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;

/**
 * Contabilidad > Herramientas > Reflejar documentos > Recibos de caja:
 * writes the voucher (type 5) of a cash receipt again from the receipt.
 * Replaces cont-recibocaja-reflejar.php, which now forwards here; the
 * receipt is read by Modules\Contabilidad\Reflejo\ReciboCaja\
 * ReciboReflejadoRepository and booked by ReciboCajaReflector as the
 * legacy page booked it. This controller only reads the request and
 * answers.
 */
class ReflejarReciboCajaController extends Controller
{
    /**
     * The menu options the screen hangs from, which carry its permissions:
     * the reflect menu, or the legacy one.
     */
    private const array OPTIONS = ['contabilidad/herramientas/reflejar/menu', 'cont-reflejardocsccpet'];

    private const string VIEW_URL = '/contabilidad/herramientas/reflejar/recibo-caja/ver/';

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

    /**
     * @param  string  $id  the receipt number; blank opens the last one
     */
    public function ver(string $id = ''): void
    {
        $this->requirePermission();

        // The voucher report links (TipoComprobanteCatalog::REFLECT_PAGES) pass ?consecutivo=.
        $number = (int) ($id !== '' ? $id : ($_GET['consecutivo'] ?? $_GET['idrecibo'] ?? 0));
        $data['botones'] = [
            'reflejar' => ['mostrar' => true, 'funcion' => 'reflejar()'],
            'pdf' => ['mostrar' => true, 'funcion' => 'pdf()'],
            'buscar' => ['mostrar' => true, 'url' => URL.'/cont-buscarecibocaja-reflejar.php'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/cont-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::VIEW_URL.($number > 0 ? $number : '')],
            'atras' => ['mostrar' => true, 'url' => URL.'/contabilidad/herramientas/reflejar/menu'],
        ];
        $data['titulo_pagina'] = 'Reflejar recibo de caja';
        $data['nombre_tipo_pagina'] = 'Ver';
        $data['tipo_pagina'] = 2;
        $data['consecutivo'] = $number;
        $data['vue'] = true;
        $data['js'] = 'Contabilidad/Herramientas/Reflejar/recibo_caja.js';
        $this->view->getView($this, 'Contabilidad/Herramientas/Reflejar/ReciboCaja/ver', $data, true);
    }

    /**
     * POST recibo (blank or 0: the last one): the receipt as the screen
     * reflects it, its total in words and the receipts that exist before and
     * after it, where the arrows go.
     */
    public function getDatos(): void
    {
        $this->requirePermission(json: true);

        $repository = new ReciboReflejadoRepository(Database::connection());
        $number = (int) ($_POST['recibo'] ?? 0);
        $number = $number > 0 ? $number : (int) $repository->latestNumber();
        $receipt = $repository->find($number, $this->userFiscalYear());
        $neighbours = ['anterior' => $repository->previousNumber($number), 'siguiente' => $repository->nextNumber($number)];
        if ($receipt === null) {
            $this->respond(['status' => false, 'msg' => "El recibo {$number} no existe.", ...$neighbours]);
        }

        $this->respond([
            'status' => true,
            'recibo' => $receipt->toArray(),
            'letras' => convertir($receipt->total()).' PESOS M/CTE',
            ...$neighbours,
        ]);
    }

    /**
     * POST recibo: writes its voucher again.
     */
    public function reflejar(): void
    {
        $this->requirePermission(json: true);

        $connection = Database::mysqli();
        $number = (int) ($_POST['recibo'] ?? 0);
        $userFiscalYear = $this->userFiscalYear();
        $receipt = (new ReciboReflejadoRepository(Database::connection()))->find($number, $userFiscalYear);
        if ($receipt === null) {
            $this->respond(['status' => false, 'msg' => "El recibo {$number} no existe."]);
        }

        $option = $_SESSION['opciones_permisos'][$this->option] ?? [];
        $audit = new AuditContext(
            (int) ($option['modulo'] ?? 0),
            (int) ($option['id_opcion'] ?? 0),
            (int) ($_SESSION['id'] ?? 0),
            (string) getRealIP(),
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s'),
        );
        $this->respond((new ReciboCajaReflector($connection))->reflect($receipt, (string) ($_SESSION['cedulausu'] ?? ''), $userFiscalYear, $audit));
    }

    /**
     * POST recibo: the receipt's PDF, with the annulled watermark when its
     * voucher is not active.
     */
    public function pdf(): void
    {
        $this->requirePermission();

        $connection = Database::mysqli();
        $receipt = (new ReciboReflejadoRepository(Database::connection()))->find((int) ($_POST['recibo'] ?? 0), $this->userFiscalYear());
        if ($receipt === null) {
            http_response_code(404);
            die();
        }

        date_default_timezone_set('America/Bogota');
        $pdf = new ReciboReflejadoPdf(
            Issuer::current($connection),
            $receipt,
            convertir($receipt->total()).' PESOS M/CTE',
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            $receipt->isVoucherActive ? [] : ['assets/img/anulado.png'],
        );
        $pdf->render()->Output('recibo_caja_'.$receipt->number.'.pdf', 'I');
        die();
    }

    private function userFiscalYear(): string
    {
        return (new VigenciaUsuario(Database::mysqli()))->of((string) ($_SESSION['cedulausu'] ?? ''));
    }

    private function requirePermission(bool $json = false): void
    {
        checkPermiso('r'); // loads the session's options before they are looked up
        foreach (self::OPTIONS as $option) {
            if (isset($_SESSION['opciones_permisos'][$option]) && checkPermiso('r', $option)) {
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

<?php

namespace App\Http\Controllers\Contabilidad\Herramientas\Reflejar;

use App\Http\Controllers\Controller;
use Modules\Contabilidad\Reflejo\TrasladoBancario\TrasladoBancarioPdf;
use Modules\Contabilidad\Reflejo\TrasladoBancario\ContabilizacionTrasladoBancario;
use Modules\Contabilidad\Reflejo\TrasladoBancario\TrasladoBancarioRepository;
use Modules\Contabilidad\Reflejo\ComprobanteReflector;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\ComprobanteDraft;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;

/**
 * Contabilidad > Herramientas > Reflejar documentos > Traslados bancarios:
 * writes the voucher (type 10) of a bank transfer again from the transfer.
 * Replaces cont-trasladosreflejar.php, which now forwards here; the transfer
 * is read by Modules\Contabilidad\Reflejo\TrasladoBancario\TrasladoBancarioRepository
 * and booked by ContabilizacionTrasladoBancario as the legacy page booked it. This
 * controller only reads the request and answers.
 */
class ReflejarTrasladosBancariosController extends Controller
{
    /**
     * The menu options the screen hangs from, which carry its permissions:
     * the reflect menu, or the legacy one that listed this page.
     */
    private const array OPTIONS = ['contabilidad/herramientas/reflejar/menu', 'cont-reflejardocsccpet'];

    private const string VIEW_URL = '/contabilidad/herramientas/reflejar/traslados-bancarios/ver/';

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
     * @param  string  $id  the transfer number; blank opens the last one
     */
    public function ver(string $id = ''): void
    {
        $this->requirePermission();

        $number = (int) $id;
        $data['botones'] = [
            'reflejar' => ['mostrar' => true, 'funcion' => 'reflejar()'],
            'pdf' => ['mostrar' => true, 'funcion' => 'pdf()'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/cont-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::VIEW_URL.($number > 0 ? $number : '')],
            'atras' => ['mostrar' => true, 'url' => URL.'/cont-reflejardocsccpet.php'],
        ];
        $data['titulo_pagina'] = 'Reflejar traslados bancarios';
        $data['nombre_tipo_pagina'] = 'Ver';
        $data['tipo_pagina'] = 2;
        $data['consecutivo'] = $number;
        $data['vue'] = true;
        $data['js'] = 'Contabilidad/Herramientas/Reflejar/traslados_bancarios.js';
        $this->view->getView($this, 'Contabilidad/Herramientas/Reflejar/TrasladosBancarios/ver', $data, true);
    }

    /**
     * POST traslado (blank or 0: the last one): the transfer, its total in
     * words and the first and last numbers, which bound the arrows.
     */
    public function getDatos(): void
    {
        $this->requirePermission(json: true);

        $repository = new TrasladoBancarioRepository(Database::mysqli());
        $range = $repository->range();
        $number = (int) ($_POST['traslado'] ?? 0);
        $number = $number > 0 ? $number : (int) $range['max'];
        $transfer = $repository->find($number);
        if ($transfer === null) {
            $this->respond(['status' => false, 'msg' => "El traslado {$number} no existe.", 'rango' => $range]);
        }

        $this->respond([
            'status' => true,
            'traslado' => $transfer->toArray(),
            'letras' => convertir($transfer->total()).' Pesos',
            'rango' => $range,
        ]);
    }

    /**
     * POST traslado: writes its voucher again.
     */
    public function reflejar(): void
    {
        $this->requirePermission(json: true);

        $connection = Database::mysqli();
        $number = (int) ($_POST['traslado'] ?? 0);
        $transfer = (new TrasladoBancarioRepository($connection))->find($number);
        if ($transfer === null) {
            $this->respond(['status' => false, 'msg' => "El traslado {$number} no existe."]);
        }

        $draft = new ComprobanteDraft(new ComprobanteKey(ContabilizacionTrasladoBancario::VOUCHER_TYPE, $transfer->number), $transfer->date, $transfer->concept, replaces: true);
        foreach (ContabilizacionTrasladoBancario::lines($transfer) as $line) {
            $draft->add($line);
        }
        try {
            (new ComprobanteReflector($connection))->reflect($draft, (string) ($_SESSION['cedulausu'] ?? ''), $transfer->isActive());
        } catch (InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'Se ha reflejado los Traslados con Exito']);
    }

    /**
     * POST traslado: the transfer's PDF, with the annulled or reversed
     * watermark when it is not active.
     */
    public function pdf(): void
    {
        $this->requirePermission();

        $connection = Database::mysqli();
        $transfer = (new TrasladoBancarioRepository($connection))->find((int) ($_POST['traslado'] ?? 0));
        if ($transfer === null) {
            http_response_code(404);
            die();
        }

        $watermark = match ($transfer->status) {
            'N' => ['assets/img/anulado.png'],
            'R' => ['assets/img/reversado.png'],
            default => [],
        };
        date_default_timezone_set('America/Bogota');
        $pdf = new TrasladoBancarioPdf(
            Issuer::current($connection),
            $transfer,
            convertir($transfer->total()).' Pesos',
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            $watermark,
        );
        $pdf->render()->Output('traslado_bancario_'.$transfer->number.'.pdf', 'I');
        die();
    }

    private function requirePermission(bool $json = false): void
    {
        checkPermiso('r'); // loads the session's options before they are looked up
        foreach (self::OPTIONS as $option) {
            if (isset($_SESSION['opciones_permisos'][$option]) && checkPermiso('r', $option)) {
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

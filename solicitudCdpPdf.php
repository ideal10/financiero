<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();

use Modules\Presupuesto\Cdp\SolicitudCdpPdf;
use Modules\Presupuesto\Cdp\SolicitudCdpPrintRequest;
use Modules\Presupuesto\Cdp\SolicitudCdpRepository;
use App\Pdf\Issuer;
use App\Storage\Branding;
use App\Identity\Identity;

require_once 'comun.inc';
date_default_timezone_set('America/Bogota');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$linkbd = conectar_v7();
$linkbd->set_charset('utf8');

$print = SolicitudCdpPrintRequest::fromForm($_POST);

$pdf = new SolicitudCdpPdf(
    Issuer::current($linkbd),
    (new SolicitudCdpRepository(App\Database::connection()))->request(
        $print,
        Identity::users()->byDocument((string) ($_SESSION['cedulausu'] ?? ''))?->displayName ?? '',
        Branding::path('imagenes/Firma_Fabian.png'),
    ),
    Branding::logoPath(),
    (string) ($_SESSION['nickusu'] ?? ''),
    (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
    $print->isVoided() ? ['assets/img/anulado.png'] : [],
);
$pdf->render()->Output('solicitud_cdp.pdf', 'I');

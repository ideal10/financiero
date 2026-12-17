<?php

use Modules\Presupuesto\Cdp\CdpRequestPdf;
use Modules\Presupuesto\Cdp\CdpRequestPrintRequest;
use Modules\Presupuesto\Cdp\CdpRequestRepository;
use App\Pdf\Issuer;
use App\Storage\Branding;
use App\Users\UserRepository;

require_once 'comun.inc';
date_default_timezone_set('America/Bogota');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$linkbd = conectar_v7();
$linkbd->set_charset('utf8');

$print = CdpRequestPrintRequest::fromForm($_POST);

$pdf = new CdpRequestPdf(
    Issuer::current($linkbd),
    (new CdpRequestRepository($linkbd))->request(
        $print,
        (new UserRepository($linkbd))->nameByDocument((string) ($_SESSION['cedulausu'] ?? '')),
        Branding::path('imagenes/Firma_Fabian.png'),
    ),
    Branding::logoPath(),
    (string) ($_SESSION['nickusu'] ?? ''),
    (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
    $print->isVoided() ? ['assets/img/anulado.png'] : [],
);
$pdf->render()->Output('solicitud_cdp.pdf', 'I');

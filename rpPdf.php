<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();

use Modules\Presupuesto\Rp\CertificadoRpPdf;
use Modules\Presupuesto\Rp\CertificadoRpRepository;
use Modules\Presupuesto\Rp\RpPrintRequest;
use App\Pdf\Issuer;
use App\Storage\Branding;

require_once 'comun.inc';
date_default_timezone_set('America/Bogota');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$linkbd = conectar_v7();
$linkbd->set_charset('utf8');

$print = RpPrintRequest::fromForm($_POST);

$watermarks = [];
if ($print->isReversal()) {
    $watermarks[] = 'assets/img/reversado.png';
}
if ($print->isVoided()) {
    $watermarks[] = 'assets/img/anulado.png';
}

$pdf = new CertificadoRpPdf(
    Issuer::current($linkbd),
    (new CertificadoRpRepository(App\Database::connection()))->certificate($print),
    Branding::logoPath(),
    (string) ($_SESSION['nickusu'] ?? ''),
    (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
    $watermarks,
);
$pdf->render()->Output('certificado_rp.pdf', 'I');

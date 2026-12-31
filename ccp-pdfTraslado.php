<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();

use Modules\Presupuesto\FirmanteRepository;
use Modules\Presupuesto\Traslados\CertificadoTraslado;
use Modules\Presupuesto\Traslados\CertificadoTrasladoPdf;
use App\Pdf\Issuer;
use App\Storage\Branding;

require 'comun.inc';
require 'funciones.inc';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$linkbd = conectar_v7();
$linkbd->set_charset('utf8');

$signatories = (new FirmanteRepository(App\Database::connection()))->forDocument(
    FirmanteRepository::TRANSFER,
    (string) ($_POST['vigencia'] ?? ''),
    (string) ($_POST['tercero'] ?? ''),
);
$certificate = CertificadoTraslado::fromRequest($_POST, $signatories);

$pdf = new CertificadoTrasladoPdf(
    Issuer::current($linkbd),
    $certificate,
    Branding::logoPath(),
    (string) ($_SESSION['spdecimal'] ?? '.'),
    (string) ($_SESSION['spmillares'] ?? ','),
);
$pdf->render()->Output('traslado-presupuestal-'.$certificate->number.'.pdf', 'I');

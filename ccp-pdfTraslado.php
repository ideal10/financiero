<?php

use Modules\Presupuesto\SignatoryRepository;
use Modules\Presupuesto\Traslados\TransferCertificate;
use Modules\Presupuesto\Traslados\TransferCertificatePdf;
use App\Pdf\Issuer;
use App\Storage\Branding;

require 'comun.inc';
require 'funciones.inc';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$linkbd = conectar_v7();
$linkbd->set_charset('utf8');

$signatories = (new SignatoryRepository($linkbd))->forDocument(
    SignatoryRepository::TRANSFER,
    (string) ($_POST['vigencia'] ?? ''),
    (string) ($_POST['tercero'] ?? ''),
);
$certificate = TransferCertificate::fromRequest($_POST, $signatories);

$pdf = new TransferCertificatePdf(
    Issuer::current($linkbd),
    $certificate,
    Branding::logoPath(),
    (string) ($_SESSION['spdecimal'] ?? '.'),
    (string) ($_SESSION['spmillares'] ?? ','),
);
$pdf->render()->Output('traslado-presupuestal-'.$certificate->number.'.pdf', 'I');

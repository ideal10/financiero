<?php

use App\Pdf\Signatory;
use Modules\Almacen\Adquisiciones\CertificadoPaaPdf;
use Modules\Almacen\Adquisiciones\CertificadoPaaRepository;
use App\Pdf\Issuer;
use App\Storage\Branding;
use App\Identity\Identity;

$linkbd = App\Database::mysqli();

$certificate = (new CertificadoPaaRepository(App\Database::connection()))->certificate((int) ($data['id'] ?? 0));
if ($certificate === null) {
    die();
}

$signature = ['firma' => $certificate::SIGNATURE, 'consecutivo' => $certificate->number, 'fecha' => $certificate->issuedOn];
setFirmaPdf($signature);
$signatories = array_map(Signatory::fromSignedDocumentRow(...), getFirmaPdf($signature));

$pdf = new CertificadoPaaPdf(
    Issuer::current($linkbd),
    $certificate,
    Branding::logoPath(),
    (string) ($_SESSION['nickusu'] ?? ''),
    (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
    Identity::users()->byDocument((string) ($_SESSION['cedulausu'] ?? ''))?->displayName ?? '',
    'assets/img/anulado.png',
    $signatories,
);
$pdf->render()->Output('certificado_plan_anual_adquisicion_'.$certificate->number.'.pdf', 'I');

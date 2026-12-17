<?php

use App\Budget\Signatory;
use Modules\Almacen\Adquisiciones\ProcurementPlanCertificatePdf;
use Modules\Almacen\Adquisiciones\ProcurementPlanCertificateRepository;
use App\Pdf\Issuer;
use App\Storage\Branding;
use App\Users\UserRepository;

$linkbd = App\Database::mysqli();

$certificate = (new ProcurementPlanCertificateRepository($linkbd))->certificate((int) ($data['id'] ?? 0));
if ($certificate === null) {
    die();
}

$signature = ['firma' => $certificate::SIGNATURE, 'consecutivo' => $certificate->number, 'fecha' => $certificate->issuedOn];
setFirmaPdf($signature);
$signatories = array_map(Signatory::fromSignedDocumentRow(...), getFirmaPdf($signature));

$pdf = new ProcurementPlanCertificatePdf(
    Issuer::current($linkbd),
    $certificate,
    Branding::logoPath(),
    (string) ($_SESSION['nickusu'] ?? ''),
    (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
    (new UserRepository($linkbd))->nameByDocument((string) ($_SESSION['cedulausu'] ?? '')),
    'assets/img/anulado.png',
    $signatories,
);
$pdf->render()->Output('certificado_plan_anual_adquisicion_'.$certificate->number.'.pdf', 'I');

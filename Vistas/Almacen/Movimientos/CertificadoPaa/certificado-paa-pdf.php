<?php

use App\Inventory\Procurement\ProcurementPlanCertificatePdf;
use App\Inventory\Procurement\ProcurementPlanCertificateRepository;
use App\Pdf\Issuer;
use App\Storage\Branding;
use App\Users\UserRepository;

$linkbd = App\Database::mysqli();

$certificate = (new ProcurementPlanCertificateRepository($linkbd))->certificate((int) ($data['id'] ?? 0));
if ($certificate === null) {
    die();
}

$pdf = new ProcurementPlanCertificatePdf(
    Issuer::current($linkbd),
    $certificate,
    Branding::logoPath(),
    (string) ($_SESSION['nickusu'] ?? ''),
    (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
    (new UserRepository($linkbd))->nameByDocument((string) ($_SESSION['cedulausu'] ?? '')),
    'assets/img/anulado.png',
);
$pdf->render()->Output('certificado_plan_anual_adquisicion_'.$certificate->number.'.pdf', 'I');

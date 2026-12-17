<?php

use Modules\Contabilidad\CostCenterRepository;
use Modules\Contabilidad\BalancePrueba\TrialBalancePdf;
use Modules\Contabilidad\BalancePrueba\TrialBalanceReport;
use App\Pdf\Issuer;
use App\Storage\Branding;

require 'comun.inc';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set('America/Bogota');

$linkbd = conectar_v7();
$linkbd->set_charset('utf8');

$costCenterId = trim((string) ($_POST['cc'] ?? ''));
$costCenter = $costCenterId !== '' ? (new CostCenterRepository($linkbd))->activeName($costCenterId) ?? '' : '';
$report = TrialBalanceReport::fromRequest($_POST, $costCenter);

$pdf = (new TrialBalancePdf(
    Issuer::current($linkbd),
    $report,
    Branding::logoPath(),
    (string) ($_SESSION['nickusu'] ?? ''),
    (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
    date('d/m/Y H:i'),
))->build();
$pdf->render()->Output(TrialBalancePdf::FILE_NAME, 'I');

<?php

use App\Inventory\Procurement\ProcurementPlanList;
use App\Inventory\Procurement\ProcurementPlanListPdf;
use App\Pdf\Issuer;
use App\Storage\Branding;
use App\Users\UserRepository;

require_once 'comun.inc';
date_default_timezone_set('America/Bogota');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION) || ($_POST['action'] ?? '') !== 'pdf') {
    die();
}

$linkbd = conectar_v7();
$linkbd->set_charset('utf8');

$data = json_decode((string) ($_POST['data'] ?? '[]'), true);

$pdf = new ProcurementPlanListPdf(
    Issuer::current($linkbd),
    ProcurementPlanList::fromScreen(is_array($data) ? $data : []),
    date('d/m/Y'),
    Branding::logoPath(),
    (string) ($_SESSION['nickusu'] ?? ''),
    (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
    (new UserRepository($linkbd))->nameByDocument((string) ($_SESSION['cedulausu'] ?? '')),
    date('d/m/Y H:i:s'),
);
$pdf->render()->Output('plan_anual_adquisiciones.pdf', 'I');

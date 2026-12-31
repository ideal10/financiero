<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();

use Modules\Contabilidad\CentroCostoRepository;
use Modules\Contabilidad\BalancePrueba\BalancePruebaPdf;
use Modules\Contabilidad\BalancePrueba\BalancePruebaReport;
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
$costCenter = $costCenterId !== '' ? (new CentroCostoRepository(App\Database::connection()))->activeName($costCenterId) ?? '' : '';
$report = BalancePruebaReport::fromRequest($_POST, $costCenter);

$pdf = (new BalancePruebaPdf(
    Issuer::current($linkbd),
    $report,
    Branding::logoPath(),
    (string) ($_SESSION['nickusu'] ?? ''),
    (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
    date('d/m/Y H:i'),
))->build();
$pdf->render()->Output(BalancePruebaPdf::FILE_NAME, 'I');

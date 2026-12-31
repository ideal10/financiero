<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();

use Modules\Almacen\Adquisiciones\ListadoPaa;
use Modules\Almacen\Adquisiciones\ListadoPaaPdf;
use App\Pdf\Issuer;
use App\Storage\Branding;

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

$now = new DateTimeImmutable('now', new DateTimeZone('America/Bogota'));

$pdf = (new ListadoPaaPdf(
    Issuer::current($linkbd),
    ListadoPaa::fromScreen(is_array($data) ? $data : []),
    $now->format('d/m/Y'),
    Branding::logoPath(),
    (string) ($_SESSION['nickusu'] ?? ''),
    (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
    $now->format('d/m/Y H:i'),
))->build();
$pdf->render()->Output(ListadoPaaPdf::FILE_NAME, 'I');

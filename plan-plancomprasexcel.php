<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();

use Modules\Almacen\Adquisiciones\ListadoPaa;
use Modules\Almacen\Adquisiciones\ListadoPaaSpreadsheet;
use App\Pdf\Issuer;
use App\Storage\Branding;
use PhpOffice\PhpSpreadsheet\IOFactory;

require_once 'comun.inc';
date_default_timezone_set('America/Bogota');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION) || ($_POST['action'] ?? '') !== 'excel') {
    die();
}

$linkbd = conectar_v7();
$linkbd->set_charset('utf8');

$data = json_decode((string) ($_POST['data'] ?? '[]'), true);

$spreadsheet = (new ListadoPaaSpreadsheet(
    Issuer::current($linkbd),
    ListadoPaa::fromScreen(is_array($data) ? $data : []),
    (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
    Branding::logoPath(),
))->build();

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="'.ListadoPaaSpreadsheet::FILE_NAME.'"');
header('Cache-Control: max-age=0');
IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');

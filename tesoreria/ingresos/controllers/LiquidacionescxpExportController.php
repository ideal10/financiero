<?php
require_once __DIR__.'/../../../vendor/autoload.php';
App\Http\LoginRequired::check();
  use PhpOffice\PhpSpreadsheet\IOFactory;

  require_once '../../../Librerias/core/Helpers.php';
  require_once '../../../Librerias/core/Mysql.php';
  if (session_status() === PHP_SESSION_NONE) {
      session_start();
  }
  ini_set('display_errors', '1');
  ini_set('display_startup_errors', '1');
  error_reporting(E_ERROR);

  class LiquidacionescxpExportController{
    public function exportPdf(){
        $arrFullData = json_decode($_POST['data'] ?? '[]', true);
        $linkbd = App\Database::mysqli();
        $now = new DateTimeImmutable('now', new DateTimeZone('America/Bogota'));

        $pdf = (new Modules\Tesoreria\OrdenPago\ListadoOrdenesPagoPdf(
            App\Pdf\Issuer::current($linkbd),
            Modules\Tesoreria\OrdenPago\ListadoOrdenesPago::fromScreen(is_array($arrFullData) ? $arrFullData : []),
            $now->format('d/m/Y'),
            App\Storage\Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            $now->format('d/m/Y H:i'),
        ))->build();
        $pdf->render()->Output(Modules\Tesoreria\OrdenPago\ListadoOrdenesPagoPdf::FILE_NAME, 'I');
        die();
    }

    public function exportExcel(){
        $arrFullData = json_decode($_POST['data'] ?? '[]', true);
        $linkbd = App\Database::mysqli();

        $spreadsheet = (new Modules\Tesoreria\OrdenPago\ListadoOrdenesPagoSpreadsheet(
            App\Pdf\Issuer::current($linkbd),
            Modules\Tesoreria\OrdenPago\ListadoOrdenesPago::fromScreen(is_array($arrFullData) ? $arrFullData : []),
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            App\Storage\Branding::logoPath(),
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.Modules\Tesoreria\OrdenPago\ListadoOrdenesPagoSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        exit;
    }
  }

  if($_POST){
    $obj = new LiquidacionescxpExportController();
    if($_POST['action'] == "pdf"){
            $obj->exportPdf();
    }else if($_POST['action'] == "excel"){
            $obj->exportExcel();
        }
}

?> 
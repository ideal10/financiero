<?php
    require_once '../../../Librerias/core/Helpers.php';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    class RegistroExportController {
        public function exportPdf(){
            if(!empty($_SESSION)){
                $linkbd = App\Database::mysqli();
                $print = Modules\Contratacion\RegistroContrato\RegistroContratoPrintRequest::fromForm($_POST);
                $printedBy = (new App\Users\UserRepository($linkbd))->nameByDocument((string) ($_SESSION['cedulausu'] ?? ''));

                $pdf = new Modules\Contratacion\RegistroContrato\RegistroContratoPdf(
                    App\Pdf\Issuer::current($linkbd),
                    (new Modules\Contratacion\RegistroContrato\RegistroContratoRepository(App\Database::connection()))->registration($print, $printedBy),
                    App\Storage\Branding::logoPath(),
                    (string) ($_SESSION['nickusu'] ?? ''),
                    (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
                    $print->isVoided() ? ['../../../assets/img/anulado.png'] : [],
                );
                $pdf->render()->Output('registro_contrato_'.$print->number.'.pdf', 'I');
            }
            die();
        }
    }

    if($_POST){
        $obj = new RegistroExportController();
        if($_POST['action'] == "pdf"){
            $obj->exportPdf();
        }
    }

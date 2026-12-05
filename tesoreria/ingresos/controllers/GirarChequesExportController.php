<?php
  use PhpOffice\PhpSpreadsheet\Cell\DataType;
  use PhpOffice\PhpSpreadsheet\IOFactory;
  use PhpOffice\PhpSpreadsheet\Spreadsheet;
  use PhpOffice\PhpSpreadsheet\Style\Alignment;
  use PhpOffice\PhpSpreadsheet\Style\Border;
  use PhpOffice\PhpSpreadsheet\Style\Fill;

  require_once '../../../Librerias/core/Helpers.php';
require_once '../../../Librerias/core/Mysql.php';
  if (session_status() === PHP_SESSION_NONE) {
      session_start();
  }
  ini_set('display_errors', '1');
  ini_set('display_startup_errors', '1');
  error_reporting(E_ERROR);

  class GirarChequesExportController{
    public function exportPdf(){
        $arrFullData = json_decode($_POST['data'] ?? '[]', true);
        $linkbd = App\Database::mysqli();

        $pdf = new App\Treasury\Disbursement\DisbursementListPdf(
            App\Pdf\Issuer::current($linkbd),
            App\Treasury\Disbursement\DisbursementList::fromScreen(is_array($arrFullData) ? $arrFullData : []),
            date('d/m/Y'),
            App\Storage\Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            (new App\Users\UserRepository($linkbd))->nameByDocument((string) ($_SESSION['cedulausu'] ?? '')),
            date('d/m/Y H:i:s'),
        );
        $pdf->render()->Output('GIRO_CHEQUES.pdf', 'I');
        die();
    }



    public function exportExcel(){
      $arrFullData = json_decode($_POST['data'],true);
                  $objPHPExcel = new Spreadsheet();
                  $objPHPExcel->getActiveSheet()->getStyle('A:H')->applyFromArray(
                      [
                          'alignment' => [
                              'horizontal' => Alignment::HORIZONTAL_LEFT,
                              'vertical' => Alignment::VERTICAL_CENTER
                          ]
                      ]
                  );

      //----Propiedades----
      $objPHPExcel->getProperties()
              ->setCreator("IDEAL 10")
              ->setLastModifiedBy("IDEAL 10")
              ->setTitle("Exportar Excel con PHP")
              ->setSubject("Documento de prueba")
              ->setDescription("Documento generado con PHPExcel")
              ->setKeywords("usuarios phpexcel")
              ->setCategory("PAGO");

      //----Cuerpo de Documento----
      $objPHPExcel->setActiveSheetIndex(0)
          ->mergeCells('A1:H1')
          ->mergeCells('A2:H2')
          ->setCellValue('A1', 'TESORERIA - GIRO CHEQUES')
          ->setCellValue('A2', 'GIRO CHEQUES');

          $objPHPExcel-> getActiveSheet ()
          -> getStyle ("A1")
          -> getFill ()
          -> setFillType (Fill :: FILL_SOLID)
          -> getStartColor ()
          -> setRGB ('C8C8C8');

          $objPHPExcel-> getActiveSheet ()
          -> getStyle ("A1:A2")
          -> getFont ()
          -> setBold ( true ) 
          -> setName ( 'Verdana' ) 
          -> setSize ( 10 ) 
          -> getColor ()
          -> setRGB ('000000');

          $objPHPExcel-> getActiveSheet ()
          -> getStyle ('A1:A2')
          -> getAlignment ()
          -> applyFromArray ( [ 'horizontal'  =>  Alignment :: HORIZONTAL_CENTER ,] );

          $objPHPExcel-> getActiveSheet ()
          -> getStyle ('A3:H3')
          -> getAlignment ()
          -> applyFromArray ( [ 'horizontal'  =>  Alignment :: VERTICAL_JUSTIFY ,] ); 

          $objPHPExcel-> getActiveSheet ()
          -> getStyle ("A2")
          -> getFill ()
          -> setFillType (Fill :: FILL_SOLID)
          -> getStartColor ()
          -> setRGB ('ffffff');

          $objPHPExcel-> getActiveSheet ()
          -> getStyle ("A3:H3")
          -> getFill ()
          -> setFillType (Fill :: FILL_SOLID)
          -> getStartColor ()
          -> setRGB ('99ddff');

          $borders = [
              'borders' => [
                  'allBorders' => [
                      'borderStyle' => Border::BORDER_THIN,
                  'color' => ['argb' => 'FF000000'],
                  ]
              ],
          ];
          $objPHPExcel->getActiveSheet()->getStyle('A1:H1')->applyFromArray($borders);
          $objPHPExcel->getActiveSheet()->getStyle('A2:H2')->applyFromArray($borders);
          $objPHPExcel->getActiveSheet()->getStyle('A3:H3')->applyFromArray($borders);
          $objWorksheet = $objPHPExcel->getActiveSheet();

          $row=4;

          $objPHPExcel->setActiveSheetIndex(0)
                      ->setCellValue('A3', 'Egreso')
                      ->setCellValue('B3', 'Orden de paogo')
                      ->setCellValue('C3', 'Nombre')
                      ->setCellValue('D3', 'Fecha')
                      ->setCellValue('E3', 'Valor')
                      ->setCellValue('F3', 'Concepto')
                      ->setCellValue('G3', 'Medio de Pago')
                      ->setCellValue('H3','Estado');


                  $valor=0;

                  $estadosMap = [
                    'S' => 'Activado',
                    'N' => 'Anulado',
                    'R' => 'Reservado'
                ];
          
           foreach ($arrFullData as $data) {
              $valor +=  $data['valor'];
              $estado = $estadosMap[$data['estado']] ?? 'Desconocido';


              $objPHPExcel->setActiveSheetIndex(0)
              ->setCellValueExplicit ("A$row",$data['id_egreso'], DataType :: TYPE_STRING)
              ->setCellValueExplicit ("B$row", $data['id_orden'], DataType :: TYPE_STRING)
              ->setCellValueExplicit ("C$row", $data['nombre'], DataType :: TYPE_STRING)
              ->setCellValueExplicit ("D$row", $data['fecha'], DataType :: TYPE_STRING)
              ->setCellValueExplicit ("E$row", $data['valortotal'], DataType :: TYPE_STRING)
              ->setCellValueExplicit ("F$row", $data['concepto'], DataType :: TYPE_STRING)
              ->setCellValueExplicit ("G$row", $data['pago'], DataType :: TYPE_STRING)
              ->setCellValueExplicit ("H$row", $estado, DataType :: TYPE_STRING);
              
              $objPHPExcel->getActiveSheet()->getStyle("A$row:H$row")->applyFromArray($borders);
              $row ++;
          }



          //----Propiedades de la hoja
          $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true); 
          $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true); 
          $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true); 
          $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true); 
          $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true); 
          $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
          $objPHPExcel->getActiveSheet()->setTitle('Giro Cheques');
          $objPHPExcel->setActiveSheetIndex(0);

          //----Guardar documento----
          header('Content-Type: application/vnd.ms-excel');
          header('Content-Disposition: attachment;filename="Giro-Cheques.xls"');
          header('Cache-Control: max-age=0');
          
          $objWriter=IOFactory::createWriter($objPHPExcel,'Xls');
          $objWriter->save('php://output');
          exit;

  }

  }

  if($_POST){
    $obj = new GirarChequesExportController();
    if($_POST['action'] == "pdf"){
            $obj->exportPdf();
    }else if($_POST['action'] == "excel"){
            $obj->exportExcel();
        }
}

?> 
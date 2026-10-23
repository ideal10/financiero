<?php
  require_once '../../../Librerias/core/Helpers.php';
require_once '../../../Librerias/core/Mysql.php';
  require_once '../../../PHPExcel/Classes/PHPExcel.php';
  require_once '../../../tcpdf/tcpdf_include.php';
  require_once '../../../tcpdf/tcpdf.php';
  if (session_status() === PHP_SESSION_NONE) { session_start(); }
  ini_set('display_errors', '1');
  ini_set('display_startup_errors', '1');
  error_reporting(E_ERROR);

  class GirarChequesExportController{
    public function exportPdf(){
        $arrFullData = json_decode($_POST['data'] ?? '[]', true);
        if (!is_array($arrFullData)) {
            $arrFullData = [];
        }
        $rawFecha = (is_array($arrFullData) && isset($arrFullData['fecha'])) ? $arrFullData['fecha'] : date('d/m/Y');
        $arrFecha = explode("/", $rawFecha);
        $strFecha = (count($arrFecha) >= 3) ? ($arrFecha[2]."/".$arrFecha[1]."/".$arrFecha[0]) : date('d/m/Y');
        if (!defined("ID")) {
            define("ID", (is_array($arrFullData) && isset($arrFullData['id'])) ? $arrFullData['id'] : '');
        }
        if (!defined("FECHA")) {
            define("FECHA", $strFecha);
        }
        if (!defined("ESTADO")) {
            define("ESTADO", (is_array($arrFullData) && isset($arrFullData['estado'])) ? $arrFullData['estado'] : '');
        }






        $pdf = new MYPDF('L','mm','Letter', true, 'iso-8859-1', false);
        $pdf->SetDocInfoUnicode (true);
        $pdf->SetCreator(PDF_CREATOR);
        $pdf->SetAuthor('IDEALSAS');
        $pdf->SetTitle('GIRO CHEQUES');
        $pdf->SetSubject('GIRO CHEQUES');
        $pdf->SetKeywords('TCPDF, PDF, example, test, guide');
        $pdf->SetMargins(10, 38, 10);
        $pdf->SetHeaderMargin(38);
        $pdf->SetFooterMargin(17);
        $pdf->SetAutoPageBreak(TRUE, 10);

        
        
        $pdf->AddPage();
        $pdf->SetFont('helvetica','B',10);
        $pdf->Cell(277,6,'','T',0,'C',false,0,1); 
        $pdf->SetFont('helvetica','B',6);


        $pdf->SetFillColor(153,221,255);
        $pdf->SetTextColor(0,0,0);
        $pdf->SetFont('Helvetica','b',9);

        $pdf->ln(4);
        $pdf->line(10,45,287,45);
        $pdf->SetFont('times','B',10);
        $pdf->GetY();
        $pdf->SetY(46);
        $pdf->Cell(0.1);

        $pdf->MultiCell(12,5,"Egreso","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(12,5,"Orden Pago","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(58,5,"Nombre","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,5,"Fecha","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(15,5,"Valor","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(128,5,"Concepto","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,5,"Medio Pago","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(12,5,"Estado","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);

        $pdf->ln();
        $pdf->SetFillColor(255,255,255);
        $pdf->SetTextColor(0,0,0);
        $pdf->SetFont('Helvetica','',9);

        foreach($arrFullData as $data){
            if ($pdf->GetY() > 180) {
                $pdf->AddPage();
            }
            $pdf->MultiCell(12,5,$data['id_egreso'],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(12,5,$data['id_orden'],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(58,5,$data['nombre'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(20,5,$data['fecha'],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(15,5,formatNum($data['valortotal']),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(128,5,$data['concepto'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(20,5,$data['pago'],"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
            
            $estado = '';
            switch($data['estado']) {
                case 'S':
                    $estado = 'Activado';
                    break;
                case 'N':
                    $estado = 'Anulado';
                    break;
                case 'R':
                    $estado = 'Reservado';
                    break;
                default:
                    $estado = 'Desconocido';
                    break;
                }
            $pdf->MultiCell(12,5,$estado,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);           
            $pdf->ln();
        }

        $pdf->Output('GIRO_CHEQUES.pdf');
        die();
    }



    public function exportExcel(){
      $arrFullData = json_decode($_POST['data'],true);
                  $objPHPExcel = new PHPExcel();
                  $objPHPExcel->getActiveSheet()->getStyle('A:H')->applyFromArray(
                      array(
                          'alignment' => array(
                              'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_LEFT,
                              'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER
                          )
                      )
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
          -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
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
          -> applyFromArray (array ( 'horizontal'  =>  PHPExcel_Style_Alignment :: HORIZONTAL_CENTER ,) );

          $objPHPExcel-> getActiveSheet ()
          -> getStyle ('A3:H3')
          -> getAlignment ()
          -> applyFromArray (array ( 'horizontal'  =>  PHPExcel_Style_Alignment :: VERTICAL_JUSTIFY ,) ); 

          $objPHPExcel-> getActiveSheet ()
          -> getStyle ("A2")
          -> getFill ()
          -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
          -> getStartColor ()
          -> setRGB ('ffffff');

          $objPHPExcel-> getActiveSheet ()
          -> getStyle ("A3:H3")
          -> getFill ()
          -> setFillType (PHPExcel_Style_Fill :: FILL_SOLID)
          -> getStartColor ()
          -> setRGB ('99ddff');

          $borders = array(
              'borders' => array(
                  'allborders' => array(
                      'style' => PHPExcel_Style_Border::BORDER_THIN,
                  'color' => array('argb' => 'FF000000'),
                  )
              ),
          );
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

                  $estadosMap = array(
                    'S' => 'Activado',
                    'N' => 'Anulado',
                    'R' => 'Reservado'
                );
          
           foreach ($arrFullData as $data) {
              $valor +=  $data['valor'];
              $estado = isset($estadosMap[$data['estado']]) ? $estadosMap[$data['estado']] : 'Desconocido';


              $objPHPExcel->setActiveSheetIndex(0)
              ->setCellValueExplicit ("A$row",$data['id_egreso'], PHPExcel_Cell_DataType :: TYPE_STRING)
              ->setCellValueExplicit ("B$row", $data['id_orden'], PHPExcel_Cell_DataType :: TYPE_STRING)
              ->setCellValueExplicit ("C$row", $data['nombre'], PHPExcel_Cell_DataType :: TYPE_STRING)
              ->setCellValueExplicit ("D$row", $data['fecha'], PHPExcel_Cell_DataType :: TYPE_STRING)
              ->setCellValueExplicit ("E$row", $data['valortotal'], PHPExcel_Cell_DataType :: TYPE_STRING)
              ->setCellValueExplicit ("F$row", $data['concepto'], PHPExcel_Cell_DataType :: TYPE_STRING)
              ->setCellValueExplicit ("G$row", $data['pago'], PHPExcel_Cell_DataType :: TYPE_STRING)
              ->setCellValueExplicit ("H$row", $estado, PHPExcel_Cell_DataType :: TYPE_STRING);
              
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
          
          $objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel5');
          $objWriter->save('php://output');
          exit;

  }

  }

  class MYPDF extends TCPDF{
    public function Header()
		{
			$request = configBasica();
            $strNit = $request['nit'];
            $strRazon = $request['razonsocial'];

			//Parte Izquierda
			$this->Image('../../../imagenes/escudo.jpg',  13, 13, 20, 20, 'JPG', '', 'T', true, 300, '', false, false, 0, false, false, false);// Logo
			$this->SetFont('helvetica','B',8);
			$this->SetY(10);
			$this->RoundedRect(10, 10, 277, 25, 1,'');
			$this->Cell(0.1);
			$this->Cell(26,25,'','R',0,'L');
			$this->SetY(8);
			$this->SetX(80);
			$this->SetFont('helvetica','B',9);
			$this->Cell(160,15,strtoupper("$strRazon"),0,0,'C');
			$this->SetFont('helvetica','B',7);
			$this->SetY(12);
			$this->SetX(80);
			$this->Cell(160 ,15,'NIT: '.$strNit,0,0,'C');
			//*****************************************************************************************************************************
			$this->SetFont('helvetica','B',9);
			$this->SetY(23);
			$this->SetX(36);
            $this->cell(251,12,"Liquidaciones CxP","T",0,"C");


            // $this->SetFont('helvetica','B',7);
			// $this->SetY(10);
			// $this->SetX(167);
			// $this->Cell(30,7," NUMERO: ".ID,"L",0,'L');
			$this->SetY(10);
			$this->SetX(257);
			$this->Cell(30,13," FECHA: ". date("d/m/Y"),"L",0,'L');

			//**********************************************************
			$this->SetFont('times','B',10);
			$this->ln(12);
			//**********************************************************
            if((defined('ESTADO') ? constant('ESTADO') : '') == "R"){
                $img_file = "../../../assets/img/reversado.png";
                $this->SetAlpha(0.35);
                $this->Image($img_file, 0, 20, 250, 280, '', '', '', false, 300, '', false, false, 300);
                $this->SetAlpha(1);
            }
		}
        public function Footer(){

			$request = configBasica();
            $strDireccion = $request['direccion'] != "" ? "Dirección: ".strtoupper($request['direccion']) : "";
            $strWeb = $request['web'] != "" ? "Pagina web: ".strtoupper($request['web']) :"";
            $strEmail = $request['email'] !="" ? "Email: ".strtoupper($request['email']) :"";
            $strTelefono = $request['telefono'] != "" ? "Telefonos: ".$request['telefono'] : "";
            $strUsuario = searchUser($_SESSION['cedulausu'])['nom_usu'];
			$strNick = $_SESSION['nickusu'];
			$strFecha = date("d/m/Y H:i:s");
			$strIp = $_SERVER['REMOTE_ADDR'];

			$this->SetFont('helvetica', 'I', 8);
			$txt = <<<EOD
			$strDireccion $strTelefono
			$strEmail $strWeb
			EOD;
			$this->SetFont('helvetica', 'I', 6);
			$this->Cell(277,10,'','T',0,'T');
			$this->ln(2);
			$this->Write(0, $txt , '', 0, 'C', true, 0, false, false, 0);

			$this->Cell(25, 10, 'Hecho por: '.$strUsuario, 00, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(25, 10, 'Impreso por: '.$strNick, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(107, 10, 'IP: '.$strIp, 0, false, 'C',0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'Fecha: '.$strFecha, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(107, 10, 'IDEAL.10 S.A.S', 0, false, 'C', 0, '', 0, false, 'T', 'M');
            $this->Cell(20, 10, 'Pagina '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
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
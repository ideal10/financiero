<?php
require_once __DIR__.'/../../vendor/autoload.php';
App\Http\LoginRequired::check();

use App\Identity\Identity;

    use PhpOffice\PhpSpreadsheet\Cell\DataType;
    use PhpOffice\PhpSpreadsheet\IOFactory;
    use PhpOffice\PhpSpreadsheet\Spreadsheet;
    use PhpOffice\PhpSpreadsheet\Style\Alignment;
    use PhpOffice\PhpSpreadsheet\Style\Border;
    use PhpOffice\PhpSpreadsheet\Style\Fill;

    require '../../comun.inc';
    require_once '../../Librerias/core/Helpers.php';
    require_once '../../tcpdf/tcpdf_include.php';
    require_once '../../tcpdf/tcpdf.php';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/
    class ReporteContratos {
        public function exportPdf(){
            if(!empty($_SESSION)){
                $arrData = json_decode($_POST['data'],true);
                if(!empty($arrData)){
                    $arrFecha = explode("-",$arrData['fecha']);
                    $strFecha = $arrFecha[2]."/".$arrFecha[1]."/".$arrFecha[0];
                    define("FECHA",$strFecha);
                    define("ID",$arrData['id_recaudo']);
                    define("ESTADO",$arrData['estado']);
                    $arrDet = $arrData['det'];

                    $pdf = new MYPDF('P','mm','Letter', true, 'iso-8859-1', false);
                    $pdf->SetDocInfoUnicode (true);
                    // set document information
                    $pdf->SetCreator(PDF_CREATOR);
                    $pdf->SetAuthor('IDEALSAS');
                    $pdf->SetTitle('CONTRATOS');
                    $pdf->SetSubject('REPORTE DE CONTRATOS');
                    $pdf->SetKeywords('TCPDF, PDF, example, test, guide');
                    $pdf->SetMargins(10, 38, 10);// set margins
                    $pdf->SetHeaderMargin(38);// set margins
                    $pdf->SetFooterMargin(17);// set margins
                    $pdf->SetAutoPageBreak(TRUE, 20);// set auto page breaks
                    // set some language-dependent strings (optional)
                    if (@file_exists(__DIR__.'/lang/spa.php'))
                    {
                        require_once(__DIR__.'/lang/spa.php');
                        $pdf->setLanguageArray($l);
                    }
                    $pdf->AddPage();
                    $pdf->SetFillColor(164,244,207);
                    $pdf->SetTextColor(0,96,69);
                    $pdf->SetFont('Helvetica','b',11);
                    $pdf->MultiCell(40,4,"Contribuyente","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->SetFillColor(255,255,255);
                    $pdf->SetTextColor(0,0,0);
                    $pdf->SetFont('Helvetica','',11);
                    $pdf->MultiCell(150,4,$arrData['nombre_tercero'],"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->ln();
                    $pdf->SetFillColor(164,244,207);
                    $pdf->SetTextColor(0,96,69);
                    $pdf->SetFont('Helvetica','b',11);
                    $pdf->MultiCell(40,4,"CC o NIT","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->SetFillColor(255,255,255);
                    $pdf->SetTextColor(0,0,0);
                    $pdf->SetFont('Helvetica','',11);
                    $pdf->MultiCell(150,4,$arrData['tercero'],"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->ln();
                    $pdf->SetFillColor(164,244,207);
                    $pdf->SetTextColor(0,96,69);
                    $pdf->SetFont('Helvetica','b',11);
                    $pdf->MultiCell(40,4,"Total","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->SetFillColor(255,255,255);
                    $pdf->SetTextColor(0,0,0);
                    $pdf->SetFont('Helvetica','',11);
                    $pdf->MultiCell(150,4,formatNum($arrData['valortotal']),"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->ln();
                    $pdf->ln();
                    $pdf->SetFillColor(164,244,207);
                    $pdf->SetTextColor(0,96,69);
                    $pdf->SetFont('Helvetica','b',11);
                    $pdf->MultiCell(190,4,"Detalle","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->ln();

                    if(!empty($arrDet)){
                        $pdf->SetFillColor(208,250,229);
                        $pdf->SetFont('helvetica','B',10);
                        $pdf->SetTextColor(0,0,0);
                        $pdf->MultiCell(150,4,"Descripcion","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(40,4,"Valor","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->ln();
                        $fill = true;
                        foreach ($arrDet as $data) {
                            $pdf->SetFillColor(245,245,245);
                            $pdf->SetFont('helvetica','',9);
                            $height = 5;
                            $pdf->MultiCell(150,$height,$data['codigo_ingreso']." ".$data['nombre_ingreso'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
                            $pdf->MultiCell(40,$height,formatNum($data['valor']),"",'R',$fill,0,'','',true,0,false,true,0,'M',true);
                            $pdf->ln();
                            $fill = !$fill;
                            if($pdf->GetY()>230){
                                $pdf->AddPage();
                            }
                        }
                        $pdf->SetFillColor(208,250,229);
                        $pdf->SetFont('helvetica','B',9);
                        $pdf->SetTextColor(0,0,0);
                        $pdf->MultiCell(150,4,"Total","",'R',true,0,'','',true,0,false,true,0,'M',true);

                        $pdf->SetFillColor(255,255,255);
                        $pdf->SetTextColor(0,0,0);
                        $pdf->MultiCell(40,4,formatNum($arrData['valortotal']),"",'R',0,0,'','',true,0,false,true,0,'M',true);
                    }

                    $linkbd = conectar_v7();
	                $linkbd -> set_charset("utf8");

                    $sql_comprobantes = "SELECT cuenta, detalle, SUM(valdebito) AS valdebito, SUM(valcredito) AS valcredito FROM comprobante_det WHERE tipo_comp = '26' AND numerotipo = '".ID."' GROUP BY cuenta ORDER BY cuenta ASC";
                    $row_comprobantes = ($legacyQueryResult = mysqli_query($linkbd, $sql_comprobantes)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];

                    foreach ($row_comprobantes as $key => $comprobante) {
                        $sql_cuenta = "SELECT nombre FROM cuentasnicsp WHERE cuenta = '$comprobante[cuenta]'";
                        $row_cuenta = ($legacyQueryResult = mysqli_query($linkbd, $sql_cuenta)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
                        $row_comprobantes[$key]["nombre_cuenta"] = $row_cuenta["nombre"] != "" ? $row_cuenta["nombre"] : "Cuenta no creada";
                    }
                    $pdf->ln();
                    $pdf->ln();
                    if (!empty($row_comprobantes)) {
                        $pdf->SetFont('helvetica','B',8);
                        $pdf->SetFillColor(208,250,229);
                        $pdf->MultiCell(190,5,"DISCRIMINACIÓN CONTABLE","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->ln();
                        $pdf->MultiCell(30,10,"Cuenta","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(40,10,"Nombre","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(60,10,"Detalle","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(30,10,"Debito","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(30,10,"Credito","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->ln();
                        $pdf->SetFont('helvetica','',8);
                        $pdf->SetFillColor(255,255,255);
                        $totalDebito = $totalCredito = 0;
                        foreach ($row_comprobantes as $comprobante) {
                            $saldoCuenta = round($comprobante["valdebito"],2) - round($comprobante["valcredito"], 2);
                            if($saldoCuenta < 0){
                                $ValDebito = 0;
                                $ValCredito = $saldoCuenta*(-1);
                            }else{
                                $ValDebito = $saldoCuenta;
                                $ValCredito = 0;
                            }
                            $height = $pdf->getNumLines($comprobante['detalle'])*7;
                            $pdf->MultiCell(30,$height,"$comprobante[cuenta]","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                            $pdf->MultiCell(40,$height,"$comprobante[nombre_cuenta]","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                            $pdf->MultiCell(60,$height,"$comprobante[detalle]","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                            $pdf->MultiCell(30,$height,"$".number_format((float) ($ValDebito ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
                            $pdf->MultiCell(30,$height,"$".number_format((float) ($ValCredito ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);

                            $totalDebito += $ValDebito;
                            $totalCredito += $ValCredito;
                            $pdf->ln();
                            $getY = $pdf->getY();
                            if ($getY > 220) {
                                $pdf->AddPage();
                            }
                        }

                        $pdf->SetFont('helvetica','B',8);
                        $pdf->MultiCell(130,5,"TOTALES:","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(30,5,"$".number_format((float) ($totalDebito ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(30,5,"$".number_format((float) ($totalCredito ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
                    }

                    $pdf->ln();
                    $pdf->ln();
                    $pdf->ln();
                    $pdf->ln();
                    $pdf->ln();
                    $pdf->ln();
                    //Campo para recibido y sello
                    $getY = $pdf->getY();
                    $pdf->setX(60);
                    $pdf->SetFont('helvetica','B',9);
                    $pdf->SetFillColor(164,244,207);
                    $pdf->SetTextColor(0,96,69);
                    $pdf->cell(95,4,'Recibido y sello','LRTB',0,'C',1);
                    $pdf->ln();
                    $pdf->setX(60);
                    $pdf->SetFont('helvetica','',7);
                    $pdf->SetTextColor(0,0,0);
                    $pdf->SetFillColor(255,255,255);
                    $pdf->cell(95,20,'','LRTB',0,'L',1);
                    $pdf->ln();
                    $pdf->Output('recibo_liquidacion_recaudo.pdf', 'I');
                }
            }
            die();
        }

        public function exportPdfBuscar(){
            $arrFullData =  json_decode($_POST['data'], true);
            $arrFecha = explode("/",$arrFullData['fecha']);
            $strFecha = $arrFecha[2]."/".$arrFecha[1]."/".$arrFecha[0];
            define("ID",$arrFullData['id']);
    
            define("FECHA",$strFecha);
    
            $pdf = new MYPDFBuscar('L','mm','Letter', true, 'iso-8859-1', false);
            $pdf->SetDocInfoUnicode (true);
            $pdf->SetCreator(PDF_CREATOR);
            $pdf->SetAuthor('IDEALSAS');
            $pdf->SetTitle('LIQUIDACION INGRSO INTERNO');
            $pdf->SetSubject('LIQUIDACION INGRSO INTERNO');
            $pdf->SetKeywords('TCPDF, PDF, example, test, guide');
            $pdf->SetMargins(10, 38, 10);
            $pdf->SetHeaderMargin(38);
            $pdf->SetFooterMargin(17);
            $pdf->SetAutoPageBreak(TRUE, 10);
    
            
            
            $pdf->AddPage();
            $pdf->SetFont('helvetica','B',10);
            $pdf->Cell(277,6,'','T',0,'C',false,0,1); 
            $pdf->SetFont('helvetica','B',6);
    
    
            $pdf->SetFillColor(208,250,229);
            $pdf->SetTextColor(0,0,0);
            $pdf->SetFont('Helvetica','b',9);
    
            $pdf->ln(4);
            $pdf->line(10,45,287,45);
            $pdf->SetFont('times','B',10);
            $pdf->GetY();
            $pdf->SetY(46);
            $pdf->Cell(0.1);
    
            $pdf->MultiCell(10,5,"Codigo","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(139,5,"Concepto ","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(15,5,"Fecha","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(20,5,"CC/NIT","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(58,5,"Contribuyente","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(20,5,"Total","LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(15,5,"Estado","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    
            $pdf->ln();
            $pdf->SetFillColor(255,255,255);
            $pdf->SetTextColor(0,0,0);
            $pdf->SetFont('Helvetica','',9);
    
            foreach($arrFullData as $data){
                if ($pdf->GetY() > 180) {
                    $pdf->AddPage();
                }
                $pdf->MultiCell(10,5,$data['id_recaudo'],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(139,5,$data['concepto'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(15,5,$data['fecha'],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(20,5,$data['tercero'],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(58,5,$data['nombre'],"LRBT",'lL',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(20,5,formatNum($data['valortotal']),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
                $estado = '';
                switch($data['estado']) {
                    case 'S':
                        $estado = 'Activo';
                        break;
                    case 'N':
                        $estado = 'Anulado';
                        break;
                    case 'R':
                        $estado = 'Reservado';
                        break;
                    default:
                        $estado = 'Pagado';
                        break;
                    }
                $pdf->MultiCell(15,5,$estado,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);           
                $pdf->ln();
            }
    
            $pdf->Output('Liquidacion_ingreso_interno.pdf');
            die();
        }
    
    
    
        public function exportExcel(){
          $arrFullData = json_decode($_POST['data'],true);
                      $objPHPExcel = new Spreadsheet();
                      $objPHPExcel->getActiveSheet()->getStyle('A:M')->applyFromArray(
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
                  ->setCategory("contratos");
    
          //----Cuerpo de Documento----
          $objPHPExcel->setActiveSheetIndex(0)
              ->mergeCells('A1:N1')
              ->mergeCells('A2:N2')
              ->setCellValue('A1', 'CONTRATACIÓN')
              ->setCellValue('A2', 'REPORTE DE CONTRATOS');
    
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
              -> setName ( 'SansSerif' ) 
              -> setSize ( 7 ) 
              -> getColor ()
              -> setRGB ('000000');
    
              $objPHPExcel-> getActiveSheet ()
              -> getStyle ('A1:A2')
              -> getAlignment ()
              -> applyFromArray ( [ 'horizontal'  =>  Alignment :: HORIZONTAL_CENTER ,] );
    
              $objPHPExcel-> getActiveSheet ()
              -> getStyle ('A3:N3')
              -> getAlignment ()
              -> applyFromArray ( [ 'horizontal'  =>  Alignment :: VERTICAL_JUSTIFY ,] ); 
    
              $objPHPExcel-> getActiveSheet ()
              -> getStyle ("A2")
              -> getFill ()
              -> setFillType (Fill :: FILL_SOLID)
              -> getStartColor ()
              -> setRGB ('ffffff');
    
              $objPHPExcel-> getActiveSheet ()
              -> getStyle ("A3:N3")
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
                  'font' => [
                        'name' => 'SansSerif',
                        'size' => 7,
                    ],
              ];
              $objPHPExcel->getActiveSheet()->getStyle('A1:N1')->applyFromArray($borders);
              $objPHPExcel->getActiveSheet()->getStyle('A2:N2')->applyFromArray($borders);
              $objPHPExcel->getActiveSheet()->getStyle('A3:N3')->applyFromArray($borders);
              $objWorksheet = $objPHPExcel->getActiveSheet();
    
              $row=4;
    
              $objPHPExcel->setActiveSheetIndex(0)
                          ->setCellValue('A3', 'Contrato')
                          ->setCellValue('B3', 'Fecha Contrato')
                          ->setCellValue('C3', 'Fecha Terminación')
                          ->setCellValue('D3', 'Registro Presupuestal')
                          ->setCellValue('E3', 'Vigencia')
                          ->setCellValue('F3', 'CDP')
                          ->setCellValue('G3', 'Concepto')
                          ->setCellValue('H3', 'Contratista')
                          ->setCellValue('I3', 'Valor Contrato')
                          ->setCellValue('J3', 'Total')
                          ->setCellValue('K3', 'Pagos')
                          ->setCellValue('L3','Saldo por ejecutar')
                          ->setCellValue('M3','No. de Obligaciones')
                          ->setCellValue('N3','No. de Egresos');

               foreach ($arrFullData as $data) {
                  
                  $objPHPExcel->setActiveSheetIndex(0)
                  ->setCellValueExplicit ("A$row",$data[0], DataType :: TYPE_STRING)
                  ->setCellValueExplicit ("B$row", $data[5], DataType :: TYPE_STRING)
                  ->setCellValueExplicit ("C$row", $data[13], DataType :: TYPE_STRING)
                  ->setCellValueExplicit ("D$row", $data[1], DataType :: TYPE_STRING)
                  ->setCellValueExplicit ("E$row", $data[2], DataType :: TYPE_STRING)
                  ->setCellValueExplicit ("F$row", $data[3], DataType :: TYPE_STRING)
                  ->setCellValueExplicit ("G$row", $data[4], DataType :: TYPE_STRING)
                  ->setCellValueExplicit ("H$row", $data[6] . " - " . $data[7], DataType :: TYPE_STRING)
                  ->setCellValueExplicit ("I$row", (float) $data[8], DataType :: TYPE_NUMERIC)
                  ->setCellValueExplicit ("J$row", (float) $data[12], DataType :: TYPE_NUMERIC)
                  ->setCellValueExplicit ("K$row", (float) $data[9], DataType :: TYPE_NUMERIC)
                  ->setCellValueExplicit ("L$row", (float) $data[10], DataType :: TYPE_NUMERIC)
                  ->setCellValueExplicit ("M$row", (float) $data[14], DataType :: TYPE_NUMERIC)
                  ->setCellValueExplicit ("N$row", (float) $data[15], DataType :: TYPE_NUMERIC);

                $objPHPExcel->getActiveSheet()->getStyle("I$row")->getNumberFormat()->setFormatCode('#,##0');
                $objPHPExcel->getActiveSheet()->getStyle("J$row")->getNumberFormat()->setFormatCode('#,##0');
                $objPHPExcel->getActiveSheet()->getStyle("K$row")->getNumberFormat()->setFormatCode('#,##0');
                $objPHPExcel->getActiveSheet()->getStyle("L$row")->getNumberFormat()->setFormatCode('#,##0');
                  
                  $objPHPExcel->getActiveSheet()->getStyle("A$row:N$row")->applyFromArray($borders);
                  $row ++;
              }
    
    
    
              //----Propiedades de la hoja
              $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setWidth(10);
              $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
              $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
              $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
              $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
              $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
              $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setWidth(40);
              $objPHPExcel->getActiveSheet()->getColumnDimension('H')->setAutoSize(true);
              $objPHPExcel->getActiveSheet()->getColumnDimension('I')->setAutoSize(true);
              $objPHPExcel->getActiveSheet()->getColumnDimension('J')->setAutoSize(true);
              $objPHPExcel->getActiveSheet()->getColumnDimension('K')->setAutoSize(true);
              $objPHPExcel->getActiveSheet()->getColumnDimension('L')->setAutoSize(true);
              $objPHPExcel->getActiveSheet()->getColumnDimension('M')->setAutoSize(true);
              $objPHPExcel->getActiveSheet()->getColumnDimension('N')->setAutoSize(true);
              $objPHPExcel->getActiveSheet()->setTitle('REGISTROS');
              $objPHPExcel->setActiveSheetIndex(0);
    
              //----Guardar documento----
              header('Content-Type: application/vnd.ms-excel');
              header('Content-Disposition: attachment;filename="ReporteRegistros.xls"');
              header('Cache-Control: max-age=0');
              
              $objWriter=IOFactory::createWriter($objPHPExcel,'Xls');
              $objWriter->save('php://output');
              exit;
    
      }

    }
     

    class MYPDF extends TCPDF {

		public function Header()
		{
			$request = configBasica();
            $strNit = $request['nit'];
            $strRazon = $request['razonsocial'];

			//Parte Izquierda
			$this->Image(App\Storage\Branding::logoPath(),  13, 13, 20, 20, 'JPG', '', 'T', true, 300, '', false, false, 0, false, false, false);// Logo
			$this->SetFont('helvetica','B',8);
			$this->SetY(10);
			$this->RoundedRect(10, 10, 190, 25, 1,'');
			$this->Cell(0.1);
			$this->Cell(26,25,'','R',0,'L');
			$this->SetY(8);
			$this->SetX(40);
			$this->SetFont('helvetica','B',9);
			$this->Cell(140,15,strtoupper("$strRazon"),0,0,'C');
			$this->SetFont('helvetica','B',7);
			$this->SetY(12);
			$this->SetX(40);
			$this->Cell(140,15,'NIT: '.$strNit,0,0,'C');
			//*****************************************************************************************************************************
			$this->SetFont('helvetica','B',9);
			$this->SetY(23);
			$this->SetX(36);
            $this->Cell(164,12,"RECIBO RECONOCIMIENTO DE INGRESOS",'T',0,'C');


            $this->SetFont('helvetica','B',7);
			$this->SetY(10);
			$this->SetX(167);
			$this->Cell(30,7," NUMERO: ".ID,"L",0,'L');
			$this->SetY(17);
			$this->SetX(167);
            $this->Cell(35,6," FECHA: ". FECHA,"L",0,'L');

			//**********************************************************
			$this->SetFont('times','B',10);
			$this->ln(12);
			//**********************************************************
            if((defined('ESTADO') ? constant('ESTADO') : '')=="R"){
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
            $strUsuario = Identity::users()->byDocument((string) ($_SESSION['cedulausu'] ?? ''))?->displayName ?? '';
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

			$this->Cell(50, 10, 'Hecho por: '.$strUsuario, 00, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'Impreso por: '.$strNick, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'IP: '.$strIp, 0, false, 'C',0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'Fecha: '.$strFecha, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'IDEAL.10 S.A.S', 0, false, 'C', 0, '', 0, false, 'T', 'M');
            $this->Cell(20, 10, 'Pagina '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
		}
	}

    class MYPDFBuscar extends TCPDF{
        public function Header()
            {
                $request = configBasica();
                $strNit = $request['nit'];
                $strRazon = $request['razonsocial'];
    
                //Parte Izquierda
                $this->Image(App\Storage\Branding::logoPath(),  13, 13, 20, 20, 'JPG', '', 'T', true, 300, '', false, false, 0, false, false, false);// Logo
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
                $this->cell(251,12,"LIQUIDACION INGRESOS INTERNOS","T",0,"C");
    
    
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
                if((defined('ESTADO') ? constant('ESTADO') : '')=="R"){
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
                $strUsuario = Identity::users()->byDocument((string) ($_SESSION['cedulausu'] ?? ''))?->displayName ?? '';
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
        $obj = new ReporteContratos();
        if($_POST['action'] == "pdf"){
            $obj->exportPdf();
        }else if($_POST['action'] == "excel"){
            $obj->exportExcel();
        }else if($_POST["action"] == "pdfBuscar"){
            $obj->exportPdfBuscar();
        }
    }

?>
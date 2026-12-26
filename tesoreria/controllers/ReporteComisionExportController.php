<?php

use App\Identity\Identity;

    use PhpOffice\PhpSpreadsheet\IOFactory;
    use PhpOffice\PhpSpreadsheet\Spreadsheet;
    use PhpOffice\PhpSpreadsheet\Style\Alignment;
    use PhpOffice\PhpSpreadsheet\Style\Border;
    use PhpOffice\PhpSpreadsheet\Style\Fill;

    require_once '../../Librerias/core/Helpers.php';
    require_once '../models/ReporteComisionModel.php';

    require_once '../../tcpdf/tcpdf_include.php';
    require_once '../../tcpdf/tcpdf.php';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/
    class ReporteComisionExportController {
        public function exportExcel(){
            if(!empty($_SESSION)){
                $arrData = json_decode($_POST['data'],true);
                if(!empty($arrData)){
                    $request = configBasica();
                    $strRazon = $request['razonsocial'];
                    $strFileName = "reporte_comision_".strtolower($strRazon)."_".(random_int(0, mt_getrandmax())*1000).".xlsx";
                    $arrFechaInicial = explode("-",$_POST['fecha_inicial']);
                    $arrFechaFinal = explode("-",$_POST['fecha_final']);
                    $strFechaInicial = $arrFechaInicial[2]."/".$arrFechaInicial[1]."/".$arrFechaInicial[0];
                    $strFechaFinal = $arrFechaFinal[2]."/".$arrFechaFinal[1]."/".$arrFechaFinal[0];

                    $objPHPExcel = new Spreadsheet();
                    $objPHPExcel->getActiveSheet()->getStyle('A:F')->applyFromArray(
                        [
                            'alignment' => [
                                'horizontal' => Alignment::HORIZONTAL_LEFT,
                                'vertical' => Alignment::VERTICAL_CENTER
                            ]
                        ]
                    );
                    $objPHPExcel->getProperties()
                    ->setCreator("IDEAL 10")
                    ->setLastModifiedBy("IDEAL 10")
                    ->setTitle("Exportar Excel con PHP")
                    ->setSubject("Documento de prueba")
                    ->setDescription("Documento generado con PHPExcel")
                    ->setKeywords("usuarios phpexcel")
                    ->setCategory("reportes");

                    //----Cuerpo de Documento----
                    $objPHPExcel->setActiveSheetIndex(0)
                    ->mergeCells('A1:F1')
                    ->mergeCells('A2:F2')
                    ->mergeCells('B3:F3')
                    ->setCellValue('A1', 'TESORERÍA - '.$strRazon)
                    ->setCellValue('A2', 'REPORTE DE COMISIONES')
                    ->setCellValue('A3', 'FECHA')
                    ->setCellValue('B3', "Desde ".$strFechaInicial." Hasta ".$strFechaFinal);
                    $objPHPExcel-> getActiveSheet ()
                    -> getStyle ("A3")
                    -> getFill ()
                    -> setFillType (Fill :: FILL_SOLID)
                    -> getStartColor ()
                    -> setRGB ('3399cc');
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
                    -> getStyle ("A2")
                    -> getFill ()
                    -> setFillType (Fill :: FILL_SOLID);

                    $borders = [
                        'borders' => [
                            'allBorders' => [
                                'borderStyle' => Border::BORDER_THIN,
                            'color' => ['argb' => 'FF000000'],
                            ]
                        ],
                    ];
                    $row = 4;
                    foreach ($arrData as $data) {
                        $arrDet = $data['detalle'];
                        $objPHPExcel->setActiveSheetIndex(0)
                        ->mergeCells("E$row:F$row")
                        ->setCellValue("A$row", "No. Obligación")
                        ->setCellValue("B$row", "Concepto")
                        ->setCellValue("C$row", "CC/NIT")
                        ->setCellValue("D$row", "Nombre")
                        ->setCellValue("E$row", "Valor");

                        $objPHPExcel-> getActiveSheet ()
                            -> getStyle ("A$row:F$row")
                            -> getFill ()
                            -> setFillType (Fill :: FILL_SOLID)
                            -> getStartColor ()
                            -> setRGB ('3399cc');
                        $objPHPExcel->getActiveSheet()->getStyle("A$row:F$row")->getFont()->setBold(true);
                        $objPHPExcel->getActiveSheet()->getStyle("A$row:F$row")->applyFromArray($borders);
                        $objPHPExcel->getActiveSheet()->getStyle("A$row:F$row")->getFont()->getColor()->setRGB("ffffff");
                        $row++;

                        $objPHPExcel->setActiveSheetIndex(0)
                        ->mergeCells("E$row:F$row")
                        ->setCellValue("A$row", $data['obligacion'])
                        ->setCellValue("B$row", $data['concepto'])
                        ->setCellValue("C$row", $data['tercero'])
                        ->setCellValue("D$row", $data['nombre_tercero'])
                        ->setCellValue("E$row", $data['valor_obligacion']);
                        $objPHPExcel->getActiveSheet()->getStyle("A$row:F$row")->applyFromArray($borders);
                        $row++;

                        $objPHPExcel->setActiveSheetIndex(0)
                        ->setCellValue("A$row", "Consecutivo")
                        ->setCellValue("B$row", "Detalle")
                        ->setCellValue("C$row", "Tipo")
                        ->setCellValue("D$row", "Fecha")
                        ->setCellValue("E$row", "Porcentaje")
                        ->setCellValue("F$row", "Valor");
                        $objPHPExcel-> getActiveSheet ()
                            -> getStyle ("A$row:F$row")
                            -> getFill ()
                            -> setFillType (Fill :: FILL_SOLID)
                            -> getStartColor ()
                            -> setRGB ('d1f0ff');
                        $objPHPExcel->getActiveSheet()->getStyle("A$row:F$row")->getFont()->setBold(true);
                        $objPHPExcel->getActiveSheet()->getStyle("A$row:F$row")->applyFromArray($borders);
                        $row++;
                        foreach ($arrDet as $det) {

                            $objPHPExcel->setActiveSheetIndex(0)
                            ->setCellValue("A$row", $det['consecutivo'])
                            ->setCellValue("B$row", $det['detalle'])
                            ->setCellValue("C$row", $det['tipo'])
                            ->setCellValue("D$row", $det['fecha'])
                            ->setCellValue("E$row", $det['porcentaje'])
                            ->setCellValue("F$row", $det['valor']);
                            $objPHPExcel->getActiveSheet()->getStyle("A$row:F$row")->applyFromArray($borders);
                            $row++;
                        }

                        $objPHPExcel->setActiveSheetIndex(0)
                        ->mergeCells("A$row:D$row")
                        ->setCellValue("A$row", "Total")
                        ->setCellValue("E$row", $data['total_porcentaje'])
                        ->setCellValue("F$row", $data['total_valor']);

                        $objPHPExcel-> getActiveSheet ()
                            -> getStyle ("A$row:F$row")
                            -> getFill ()
                            -> setFillType (Fill :: FILL_SOLID)
                            -> getStartColor ()
                            -> setRGB ('dbeafe');
                        $objPHPExcel->getActiveSheet()->getStyle("A$row:F$row")->getFont()->setBold(true);
                        $objPHPExcel->getActiveSheet()->getStyle("A$row:F$row")->applyFromArray($borders);
                        $row++;
                    }

                    $objPHPExcel->getActiveSheet()->getStyle('A1:F1')->applyFromArray($borders);
                    $objPHPExcel->getActiveSheet()->getStyle('A2:F2')->applyFromArray($borders);
                    $objPHPExcel->getActiveSheet()->getStyle('A3:F3')->applyFromArray($borders);
                    $objPHPExcel->getActiveSheet()->getStyle("A3")->getFont()->getColor()->setRGB("ffffff");
                    $objPHPExcel->getActiveSheet()->getStyle("A3")->getFont()->setBold(true);

                    $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setWidth(50);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
                    $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);

                    //----Guardar documento----
                    header('Content-Type: application/vnd.ms-excel');
                    header('Content-Disposition: attachment;filename="'.$strFileName.'"');
                    header('Cache-Control: max-age=0');
                    $objWriter=IOFactory::createWriter($objPHPExcel,'Xlsx');
                    $objWriter->save('php://output');
                }
            }
            die();
        }
        public function exportPdf(){
            if(!empty($_SESSION)){
                $arrData = json_decode($_POST['data'],true);
                if(!empty($arrData)){
                    $request = configBasica();
                    $strRazon = $request['razonsocial'];
                    $arrFechaInicial = explode("-",$_POST['fecha_inicial']);
                    $arrFechaFinal = explode("-",$_POST['fecha_final']);
                    $strFechaInicial = $arrFechaInicial[2]."/".$arrFechaInicial[1]."/".$arrFechaInicial[0];
                    $strFechaFinal = $arrFechaFinal[2]."/".$arrFechaFinal[1]."/".$arrFechaFinal[0];
                    $strFileName = "reporte_comision_".strtolower($strRazon)."_".(random_int(0, mt_getrandmax())*1000).".pdf";

                    $pdf = new MYPDF('P','mm','Letter', true, 'iso-8859-1', false);
                    $pdf->SetDocInfoUnicode (true);
                    // set document information
                    $pdf->SetCreator(PDF_CREATOR);
                    $pdf->SetAuthor('IDEALSAS');
                    $pdf->SetTitle('REPORTE DE COMISIONES');
                    $pdf->SetSubject('REPORTE DE COMISIONES');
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
                    $pdf->SetFont('Helvetica','b',9);
                    $pdf->MultiCell(40,4,"Fecha","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->SetFillColor(255,255,255);
                    $pdf->SetTextColor(0,0,0);
                    $pdf->SetFont('Helvetica','',9);
                    $pdf->MultiCell(150,4,"Desde ".$strFechaInicial." Hasta ".$strFechaFinal,"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->ln();
                    $pdf->ln();
                    foreach ($arrData as $data) {
                        $arrDet = $data['detalle'];
                        $pdf->SetFillColor(164,244,207);
                        $pdf->SetTextColor(0,96,69);
                        $pdf->SetFont('Helvetica','b',9);
                        $pdf->MultiCell(20,4,"No.obligacion","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(80,4,"Concepto","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(20,4,"CC/NIT","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(40,4,"Nombre","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(30,4,"Valor","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->ln();

                        $pdf->SetFillColor(255, 255, 255);
                        $pdf->SetTextColor(0,0,0);
                        $pdf->SetFont('Helvetica','',9);
                        $intNumLinesNombre = $pdf->getNumLines($data['nombre_tercero']);
                        $intNumLinesConcepto = $pdf->getNumLines($data['concepto']);
                        $intHeight = max($intNumLinesNombre,$intNumLinesConcepto)*5;
                        $pdf->MultiCell(20,$intHeight,$data['obligacion'],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(80,$intHeight,$data['concepto'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(20,$intHeight,$data['tercero'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(40,$intHeight,$data['nombre_tercero'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(30,$intHeight,formatNum($data['valor_obligacion']),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->ln();

                        $pdf->SetFillColor(208,250,229);
                        $pdf->SetTextColor(0,0,0);
                        $pdf->SetFont('Helvetica','b',9);
                        $pdf->MultiCell(20,4,"Consecutivo","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(80,4,"Detalle","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(20,4,"Tipo","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(20,4,"Fecha","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(20,4,"Porcentaje","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(30,4,"Valor","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->ln();
                        foreach ($arrDet as $det) {
                            $intNumLinesConcepto = $pdf->getNumLines($det['detalle']);
                            $intHeight = $pdf->getNumLines($det['detalle'])*5;
                            $pdf->SetFillColor(255, 255, 255);
                            $pdf->SetTextColor(0,0,0);
                            $pdf->SetFont('Helvetica','',9);
                            $pdf->MultiCell(20,$intHeight,$det['consecutivo'],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                            $pdf->MultiCell(80,$intHeight,$det['detalle'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                            $pdf->MultiCell(20,$intHeight,$det['tipo'],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                            $pdf->MultiCell(20,$intHeight,$det['fecha'],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                            $pdf->MultiCell(20,$intHeight,$det['porcentaje']."%","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                            $pdf->MultiCell(30,$intHeight,formatNum($det['valor']),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
                            if($pdf->getY() > 240){
                                $pdf->addPage();
                            }
                            $pdf->ln();
                        }
                        $pdf->SetFillColor(208,250,229);
                        $pdf->SetTextColor(0,0,0);
                        $pdf->SetFont('Helvetica','b',9);
                        $pdf->MultiCell(140,5,"Total","LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(20,5,$data['total_porcentaje']."%","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(30,5,formatNum($data['total_valor']),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->ln();
                        if($pdf->getY() > 240){
                            $pdf->addPage();
                        }

                    }

                    $pdf->Output($strFileName, 'I');
                }
            }
            die();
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
            $this->Cell(164,12,"REPORTE DE COMISIONES",'T',0,'C');


            $this->SetFont('helvetica','B',7);
			$this->SetY(10);
			$this->SetX(167);
			$this->Cell(30,7," FECHA: ". date("d/m/Y"),"L",0,'L');
			$this->SetY(17);
			$this->SetX(167);
            $this->Cell(35,6,"","L",0,'L');

			//**********************************************************
			$this->SetFont('times','B',10);
			$this->ln(12);
			//**********************************************************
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

    if($_POST){
        $obj = new ReporteComisionExportController();
        if($_POST['action'] == "excel"){
            $obj->exportExcel();
        }else if($_POST['action'] == "pdf"){
            $obj->exportPdf();
        }
    }

?>

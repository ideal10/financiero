<?php
require_once __DIR__.'/../../../vendor/autoload.php';
App\Http\LoginRequired::check();

use App\Identity\Identity;

    use PhpOffice\PhpSpreadsheet\Cell\DataType;
    use PhpOffice\PhpSpreadsheet\IOFactory;
    use PhpOffice\PhpSpreadsheet\Spreadsheet;
    use PhpOffice\PhpSpreadsheet\Style\Alignment;
    use PhpOffice\PhpSpreadsheet\Style\Border;
    use PhpOffice\PhpSpreadsheet\Style\Fill;

    require '../../../comun.inc';
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../../../tcpdf/tcpdf_include.php';
    require_once '../../../tcpdf/tcpdf.php';
    
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/
    class IngresoInternoExportController {
        public function exportPdf(){
            if(!empty($_SESSION)){
                $arrData = json_decode($_POST['data'],true);
                $arrBanco = json_decode($_POST['banco'],true);
                $arrPres = json_decode($_POST["pres"], true);
                $totalPres = $_POST["totalPres"];
                if(!empty($arrData)){
                    $arrFecha = explode("-",$arrData['fecha']);
                    $strFecha = (count($arrFecha) >= 3) ? ($arrFecha[2]."/".$arrFecha[1]."/".$arrFecha[0]) : date('d/m/Y');
        
                    $strConcepto = $arrData['concepto'];
                    $strTipoRecaudo = ucfirst($arrData['recaudado']);
                    $strRecaudado = $arrData['recaudado'] == "banco" ? $arrBanco['nombre']." - ".$arrBanco['cuenta_banco'] : $strTipoRecaudo;
        
                    if (!defined("FECHA")) { define("FECHA", $strFecha); }
                    if (!defined("ID")) { define("ID", $arrData['id_recibos']); }
                    if (!defined("ESTADO")) { define("ESTADO", $arrData['estado']); }
                    $arrDet = $arrData['det'];

                    $pdf = new MYPDF('P','mm','Letter', true, 'iso-8859-1', false);
                    $pdf->SetDocInfoUnicode (true);
                    // set document information
                    $pdf->SetCreator(PDF_CREATOR);
                    $pdf->SetAuthor('IDEALSAS');
                    $pdf->SetTitle('INGRESO');
                    $pdf->SetSubject('INGRESO');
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
                    $pdf->MultiCell(40,4,"Liquidacion","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->SetFillColor(255,255,255);
                    $pdf->SetTextColor(0,0,0);
                    $pdf->SetFont('Helvetica','',11);
                    $pdf->MultiCell(150,4,$arrData['id_recaudo'],"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->ln();
                    $pdf->SetFillColor(164,244,207);
                    $pdf->SetTextColor(0,96,69);
                    $pdf->SetFont('Helvetica','b',11);
                    $pdf->MultiCell(40,4,"Recibido de","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->SetFillColor(255,255,255);
                    $pdf->SetTextColor(0,0,0);
                    $pdf->SetFont('Helvetica','',11);
                    $pdf->MultiCell(150,4,$arrData['nombre'],"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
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
                    $pdf->MultiCell(150,4,formatNum($arrData['valor'], 2),"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->ln();
                    $pdf->SetFillColor(164,244,207);
                    $pdf->SetTextColor(0,96,69);
                    $pdf->SetFont('Helvetica','b',11);
                    $pdf->MultiCell(40,4,"Forma de pago","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->SetFillColor(255,255,255);
                    $pdf->SetTextColor(0,0,0);
                    $pdf->SetFont('Helvetica','',11);
                    $pdf->MultiCell(150,4,$strRecaudado,"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->ln();
                    $pdf->SetFillColor(164,244,207);
                    $pdf->SetTextColor(0,96,69);
                    $pdf->SetFont('Helvetica','b',9);
                    $pdf->MultiCell(40,6,"Concepto","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->SetFillColor(255,255,255);
                    $pdf->SetTextColor(0,0,0);
                    $pdf->SetFont('Helvetica','',11);
                    $pdf->MultiCell(150,6,$strConcepto,"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->ln();
                    $pdf->ln();
                    $pdf->SetFillColor(164,244,207);
                    $pdf->SetTextColor(0,96,69);
                    $pdf->SetFont('Helvetica','b',11);
                    $pdf->MultiCell(190,4,"Detalle","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->ln();

                    $agrupadoPorCodigo = [];

                    foreach ($arrDet as $item) {
                        $codigo = $item['codigo_ingreso'];
                        $agrupadoPorCodigo[$codigo] ??= [
                            'codigo_ingreso' => $codigo,
                            'nombre_ingreso' => $item['nombre_ingreso'],
                            'valor' => 0
                        ];
                        $agrupadoPorCodigo[$codigo]['valor'] += $item['valor'];
                    }

                    // Convertir el array agrupado a un array indexado
                    $arrDetAgrupado = array_values($agrupadoPorCodigo);

                    if(!empty($arrDetAgrupado)){
                        $pdf->SetFillColor(208,250,229);
                        $pdf->SetFont('helvetica','B',10);
                        $pdf->SetTextColor(0,0,0);
                        $pdf->MultiCell(150,4,"Descripcion","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(40,4,"Valor","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->ln();
                        $fill = true;
                        foreach ($arrDetAgrupado as $data) {
                            $pdf->SetFillColor(245,245,245);
                            $pdf->SetFont('helvetica','',9);
                            $height = 5;
                            $pdf->MultiCell(150,$height,$data['codigo_ingreso']." ".$data['nombre_ingreso'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
                            $pdf->MultiCell(40,$height,formatNum($data['valor'], 2),"",'R',$fill,0,'','',true,0,false,true,0,'M',true);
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
                        $pdf->MultiCell(40,4,formatNum($arrData['valor'], 2),"",'R',0,0,'','',true,0,false,true,0,'M',true);
                    }
                    $pdf->ln();
                    $pdf->SetFillColor(164,244,207);
                    $pdf->SetTextColor(0,96,69);
                    $pdf->SetFont('Helvetica','b',11);
                    $pdf->MultiCell(190,4,"Discriminación presupuestal","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->ln();
                    if (!empty($arrPres)) {
                        $pdf->SetFillColor(208,250,229);
                        $pdf->SetFont('helvetica','B',10);
                        $pdf->SetTextColor(0,0,0);
                        $pdf->MultiCell(150,4,"Descripcion","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(40,4,"Valor","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->ln();
                        $fill = true;

                        foreach ($arrPres as $data) {
                            $pdf->SetFillColor(245,245,245);
                            $pdf->SetFont('helvetica','',9);
                            $height = 5;
                            $pdf->MultiCell(150,$height,$data['cuenta']." ".$data['nombre'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
                            $pdf->MultiCell(40,$height,formatNum($data['valor'], 2),"",'R',$fill,0,'','',true,0,false,true,0,'M',true);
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
                        $pdf->MultiCell(40,4,formatNum($totalPres, 2),"",'R',0,0,'','',true,0,false,true,0,'M',true);
                    }

                    $linkbd = conectar_v7();
	                $linkbd -> set_charset("utf8");

                    $sql_comprobantes = "SELECT cuenta, detalle, SUM(valdebito) AS valdebito, SUM(valcredito) AS valcredito FROM comprobante_det WHERE tipo_comp = '25' AND numerotipo = '".ID."' GROUP BY cuenta ORDER BY cuenta ASC";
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
                        $pdf->SetTextColor(0,0,0);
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
                    //Campo para recibido y sello --> Elaboró
                    $getY = $pdf->getY();
                    $pdf->setX(60);
                    $pdf->SetFont('helvetica','B',9);
                    $pdf->SetFillColor(164,244,207);
                    $pdf->SetTextColor(0,96,69);
                    $pdf->cell(95,4,'Elaboró','LRTB',0,'C',1);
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
        public function exportExcel(){
            if(!empty($_SESSION)){
                $arrData = json_decode($_POST['full_data'],true);
                $objPHPExcel = new Spreadsheet();
                $objPHPExcel->getActiveSheet()->getStyle('A:J')->applyFromArray(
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
                $objPHPExcel->setActiveSheetIndex(0)
                    ->mergeCells('A1:G1')
                    ->mergeCells('A2:G2')
                    ->setCellValue('A1', 'TESORERÍA')
                    ->setCellValue('A2', 'REPORTE COMPROBANTE DE INGRESOS');
                $objPHPExcel->setActiveSheetIndex(0)
                    ->setCellValue('A3', 'Código')
                    ->setCellValue('B3', 'Liquidación')
                    ->setCellValue('C3', 'Concepto')
                    ->setCellValue('D3', 'Fecha')
                    ->setCellValue('E3', 'CC/NIT')
                    ->setCellValue('F3', 'Nombre')
                    ->setCellValue('G3', 'Total');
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
                    -> getStyle ("A3:G3")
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

                $objPHPExcel->getActiveSheet()->getStyle('A1:G1')->applyFromArray($borders);
                $objPHPExcel->getActiveSheet()->getStyle('A2:G2')->applyFromArray($borders);
                $objPHPExcel->getActiveSheet()->getStyle('A3:G3')->applyFromArray($borders);

                $objPHPExcel->getActiveSheet()->getStyle("A3:G3")->getFont()->setBold(true);
                $row = 4;
                foreach ($arrData as $data) {
                    $objPHPExcel->setActiveSheetIndex(0)
                    ->setCellValueExplicit ("A$row", $data['id_recibos'], DataType :: TYPE_STRING)
                    ->setCellValueExplicit ("B$row", $data['id_recaudo'], DataType :: TYPE_STRING)
                    ->setCellValueExplicit ("C$row", $data['concepto'], DataType :: TYPE_STRING)
                    ->setCellValueExplicit ("D$row", $data['fecha'], DataType :: TYPE_STRING)
                    ->setCellValueExplicit ("E$row", $data['tercero'], DataType :: TYPE_STRING)
                    ->setCellValueExplicit ("F$row", getNombreTercero($data['tercero']), DataType :: TYPE_STRING)
                    ->setCellValueExplicit ("G$row", (float) $data['valor'], DataType :: TYPE_NUMERIC);
                    $objPHPExcel->getActiveSheet()->getStyle("A$row:G$row")->applyFromArray($borders);
                    $row++;
                }

                $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
                $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
                $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setWidth(30);
                $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
                $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
                $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
                $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true);
                $objPHPExcel->getActiveSheet()->getColumnDimension('H')->setAutoSize(true);
                //----Guardar documento----
                header('Content-Type: application/vnd.ms-excel');
                header('Content-Disposition: attachment;filename="reporte_comprobante_ingresos.xlsx"');
                header('Cache-Control: max-age=0');
                $objWriter=IOFactory::createWriter($objPHPExcel,'Xlsx');
                $objWriter->save('php://output');
            }
            die();
        }

        public function exportPdfBuscar(){
            $arrFullData = json_decode($_POST['full_data'] ?? '[]', true);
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

            $pdf = new MYPDFBuscar('L','mm','Letter', true, 'iso-8859-1', false);
            $pdf->SetDocInfoUnicode (true);
            $pdf->SetCreator(PDF_CREATOR);
            $pdf->SetAuthor('IDEALSAS');
            $pdf->SetTitle('INGRESO INTERNO');
            $pdf->SetSubject('INGRESO INTERNO');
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
    
            $pdf->MultiCell(11,5,"Codigo","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(11,5,"Liquidacion","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(121,5,"Concepto","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(12,5,"Fecha","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(15,5,"CC/NIT","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(80,5,"Nombre","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(15,5,"Total","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(12,5,"Estado","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    
    
    
            $pdf->ln();
            $pdf->SetFillColor(255,255,255);
            $pdf->SetTextColor(0,0,0);
            $pdf->SetFont('Helvetica','',9);
    
            foreach($arrFullData as $data){
                if ($pdf->GetY() > 180) {
                    $pdf->AddPage();
                }
                $pdf->MultiCell(11,5,$data['id_recibos'],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(11,5,$data['id_recaudo'],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(121,5,$data['concepto'],"LRBT",'lL',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(12,5,$data['fecha'],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(15,5,$data['tercero'],"LRBT",'lL',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(80,5,$data['nombre'],"LRBT",'lL',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(15,5,formatNum($data['valor']),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);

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
                $pdf->MultiCell(12,5,$estado,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);           
                $pdf->ln();
            }
    
            $pdf->Output('ingreso_interno.pdf');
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
            $this->Cell(164,12,"RECIBO INGRESO",'T',0,'C');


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
                $this->cell(251,12,"INGRSOS INTERNOS","T",0,"C");
    
    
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
        $obj = new IngresoInternoExportController();
        if($_POST['action'] == "pdf"){
            $obj->exportPdf();
        }else if($_POST['action']=="excel"){
            $obj->exportExcel();
        }else if($_POST['action']=="pdfBuscar"){ 
            $obj->exportPdfBuscar();

        }
    }

?>

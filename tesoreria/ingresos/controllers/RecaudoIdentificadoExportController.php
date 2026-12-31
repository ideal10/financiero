<?php
require_once __DIR__.'/../../../vendor/autoload.php';
App\Http\LoginRequired::check();

use App\Identity\Identity;

/**
 * RETIRED: the backend of an unfinished Vue search that nothing linked to,
 * replaced by Modules\Tesoreria\RecaudoPorClasificar\Identificacion (see docs/es/tesoreria/identificar-recaudo.md). It built its SQL from the
 * request, so it answers nothing; the code below is kept only as a record.
 */
http_response_code(410);
exit;
?>
<?php
    use PhpOffice\PhpSpreadsheet\Cell\DataType;
    use PhpOffice\PhpSpreadsheet\IOFactory;
    use PhpOffice\PhpSpreadsheet\Spreadsheet;
    use PhpOffice\PhpSpreadsheet\Style\Alignment;
    use PhpOffice\PhpSpreadsheet\Style\Border;
    use PhpOffice\PhpSpreadsheet\Style\Fill;

    require_once '../../../Librerias/core/Helpers.php';
	require_once '../../../Librerias/core/Mysql.php';
	require_once '../../../tcpdf/tcpdf_include.php';
	require_once '../../../tcpdf/tcpdf.php';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);
    class RecaudoIdentificadoExportController{
        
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

            $pdf = new MYPDF('P','mm','Letter', true, 'iso-8859-1', false);
            $pdf->SetDocInfoUnicode (true);
            $pdf->SetCreator(PDF_CREATOR);
            $pdf->SetAuthor('IDEALSAS');
            $pdf->SetTitle('RECAUDO IDENTIFICADO');
            $pdf->SetSubject('RECAUDO IDENTIFICADO');
            $pdf->SetKeywords('TCPDF, PDF, example, test, guide');
            $pdf->SetMargins(10, 38, 10);
            $pdf->SetHeaderMargin(38);
            $pdf->SetFooterMargin(17);
            $pdf->SetAutoPageBreak(TRUE, 20);

            
            
            $pdf->AddPage();
			$pdf->SetFont('helvetica','B',10);
			$pdf->Cell(190,6,'','T',0,'C',false,0,1); 
			$pdf->SetFont('helvetica','B',6);
	

            $pdf->SetFillColor(208,250,229);
            $pdf->SetTextColor(0,0,0);
            $pdf->SetFont('Helvetica','b',9);

			$pdf->ln(4);
			$pdf->line(10,45,202,45);
			$pdf->SetFont('times','B',10);
			$pdf->SetY(46);
			$pdf->Cell(0.1);

            $pdf->MultiCell(12,5,"Codigo","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(96,5,"Concepto","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(20,5,"Fecha","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(32,5,"Contribuyente","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(20,5,"Valor","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(12,5,"Estado","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);

            $pdf->ln();
            $pdf->SetFillColor(255,255,255);
            $pdf->SetTextColor(0,0,0);
            $pdf->SetFont('Helvetica','',9);

            foreach($arrFullData as $data){
                $pdf->MultiCell(12,5,$data['id'],"    ",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(96,5,$data['concepto'],"LRBT",'lL',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(20,5,$data['fecha'],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(32,5,$data['tercero'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(20,5,formatNum($data['valortotal']),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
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
                $pdf->MultiCell(12,5,$estado,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);                $pdf->ln();
            }

            $pdf->Output('recaudo_identificado.pdf');
            die();
        }
        

        public function exportExcel(){
            $arrFullData = json_decode($_POST['data'],true);
                        $objPHPExcel = new Spreadsheet();
                        $objPHPExcel->getActiveSheet()->getStyle('A:F')->applyFromArray(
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
                    ->setCategory("reportes");

            //----Cuerpo de Documento----
            $objPHPExcel->setActiveSheetIndex(0)
                ->mergeCells('A1:F1')
                ->mergeCells('A2:F2')
                ->setCellValue('A1', 'TESORERÍA - RECAUDO')
                ->setCellValue('A2', 'CLASIFICAR RECAUDO IDENTIFICADO');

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
                -> getStyle ('A3:F3')
                -> getAlignment ()
                -> applyFromArray ( [ 'horizontal'  =>  Alignment :: VERTICAL_JUSTIFY ,] ); 

                $objPHPExcel-> getActiveSheet ()
                -> getStyle ("A2")
                -> getFill ()
                -> setFillType (Fill :: FILL_SOLID)
                -> getStartColor ()
                -> setRGB ('ffffff');

                $objPHPExcel-> getActiveSheet ()
                -> getStyle ("A3:F3")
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
                $objPHPExcel->getActiveSheet()->getStyle('A1:F1')->applyFromArray($borders);
                $objPHPExcel->getActiveSheet()->getStyle('A2:F2')->applyFromArray($borders);
                $objPHPExcel->getActiveSheet()->getStyle('A3:F3')->applyFromArray($borders);
                $objWorksheet = $objPHPExcel->getActiveSheet();

                $row=4;

                $objPHPExcel->setActiveSheetIndex(0)
                            ->setCellValue('A3', 'Codigo')
                            ->setCellValue('B3', 'Concepto')
                            ->setCellValue('C3', 'Fecha')
                            ->setCellValue('D3', 'Contribuyente')
                            ->setCellValue('E3', 'Valor')
                            ->setCellValue('F3', 'Estado');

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
                    ->setCellValueExplicit ("A$row",$data['id'], DataType :: TYPE_STRING)
                    ->setCellValueExplicit ("B$row", $data['concepto'], DataType :: TYPE_STRING)
                    ->setCellValueExplicit ("C$row", $data['fecha'], DataType :: TYPE_STRING)
                    ->setCellValueExplicit ("D$row", $data['tercero'], DataType :: TYPE_STRING)
					->setCellValueExplicit ("E$row", $data['valortotal'], DataType :: TYPE_STRING)
                    ->setCellValueExplicit ("F$row", $estado, DataType :: TYPE_STRING);
                    $objPHPExcel->getActiveSheet()->getStyle("A$row:F$row")->applyFromArray($borders);
                    $row ++;
                }



                //----Propiedades de la hoja
                $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true); 
                $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true); 
                $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true); 
                $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true); 
                $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true); 
                $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
                $objPHPExcel->getActiveSheet()->setTitle('Identificar Recaudo');
                $objPHPExcel->setActiveSheetIndex(0);

                //----Guardar documento----
                header('Content-Type: application/vnd.ms-excel');
                header('Content-Disposition: attachment;filename="Teso-Recaudo-Clasificar.xls"');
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
			$this->Cell(115,15,strtoupper("$strRazon"),0,0,'C');
			$this->SetFont('helvetica','B',7);
			$this->SetY(12);
			$this->SetX(40);
			$this->Cell(115 ,15,'NIT: '.$strNit,800,0,'C');
			//*****************************************************************************************************************************
			$this->SetFont('helvetica','B',9);
			$this->SetY(23);
			$this->SetX(36);
            $this->cell(164,12,"RECAUDO IDENTIFICADO","T",0,"C");


            // $this->SetFont('helvetica','B',7);
			// $this->SetY(10);
			// $this->SetX(167);
			// $this->Cell(30,7," NUMERO: ".ID,"L",0,'L');
			$this->SetY(10);
			$this->SetX(167);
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
			$this->Cell(190,10,'','T',0,'T');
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
        $obj = new RecaudoIdentificadoExportController();
        if($_POST['action'] == "pdf"){
                $obj->exportPdf();
        }else if($_POST['action'] == "excel"){
                $obj->exportExcel();
            }
    }
?>
<?php
namespace App\Http\Controllers;

use TCPDF;

    use PhpOffice\PhpSpreadsheet\IOFactory;
    use PhpOffice\PhpSpreadsheet\Spreadsheet;
    use PhpOffice\PhpSpreadsheet\Style\Alignment;
    use PhpOffice\PhpSpreadsheet\Style\Border;
    use PhpOffice\PhpSpreadsheet\Style\Fill;

    class TransLiquidacionTramiteExportController extends Controller{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            if(empty($_SESSION)){
                header("location: ".URL);
                die();
            }
        }
        public function exportPdf(){
            if(!empty($_SESSION)){
                if($_POST){
                    $arrData = json_decode($_POST['data'],true);
                    if(!empty($arrData)){
                        $strFileName = "recibo_liquidacion_recaudo_".random_int(0, mt_getrandmax())*1000;
                        $strModulo = "ÁREA DE MOVILIDAD";
                        $strTitulo = "RECIBO LIQUIDACIÓN DE TRÁMITE";
                        $arrFecha = explode("-",$arrData['fecha']);
                        $strFecha = $arrFecha[2]."/".$arrFecha[1]."/".$arrFecha[0];
                        $arrDet = $arrData['det'];
                        $strConcepto = $arrData['concepto'];

                        $pdf = new PdfRecibo('P','mm','Letter', true, 'iso-8859-1', false);
                        $pdf->setHeaderData("",0,"","$arrData[id_recaudo],$strFecha,$arrData[estado],$strTitulo,$strModulo");
                        $pdf->SetDocInfoUnicode (true);
                        // set document information
                        $pdf->SetCreator(PDF_CREATOR);
                        $pdf->SetAuthor('IDEALSAS');
                        $pdf->SetTitle($strTitulo);
                        $pdf->SetSubject($strTitulo);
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
                        $pdf->MultiCell(40,4,"Contribuyente","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->SetFillColor(255,255,255);
                        $pdf->SetTextColor(0,0,0);
                        $pdf->SetFont('Helvetica','',9);
                        $pdf->MultiCell(150,4,$arrData['nombre_tercero'],"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->ln();
                        $pdf->SetFillColor(164,244,207);
                        $pdf->SetTextColor(0,96,69);
                        $pdf->SetFont('Helvetica','b',9);
                        $pdf->MultiCell(40,4,"CC o NIT","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->SetFillColor(255,255,255);
                        $pdf->SetTextColor(0,0,0);
                        $pdf->SetFont('Helvetica','',9);
                        $pdf->MultiCell(150,4,$arrData['tercero'],"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->ln();
                        $pdf->SetFillColor(164,244,207);
                        $pdf->SetTextColor(0,96,69);
                        $pdf->SetFont('Helvetica','b',9);
                        $pdf->MultiCell(40,4,"Total","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->SetFillColor(255,255,255);
                        $pdf->SetTextColor(0,0,0);
                        $pdf->SetFont('Helvetica','',9);
                        $pdf->MultiCell(150,4,formatNum($arrData['valortotal']),"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->ln();
                        $pdf->SetFillColor(164,244,207);
                        $pdf->SetTextColor(0,96,69);
                        $pdf->SetFont('Helvetica','b',9);
                        $pdf->MultiCell(40,6,"Concepto","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->SetFillColor(255,255,255);
                        $pdf->SetTextColor(0,0,0);
                        $pdf->SetFont('Helvetica','',9);
                        $pdf->MultiCell(150,6,$strConcepto,"RBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->ln();
                        $pdf->ln();
                        $pdf->SetFillColor(164,244,207);
                        $pdf->SetTextColor(0,96,69);
                        $pdf->SetFont('Helvetica','b',9);
                        $pdf->MultiCell(190,4,"Detalle","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->ln();

                        if(!empty($arrDet)){
                            $pdf->SetFillColor(208,250,229);
                            $pdf->SetFont('helvetica','B',9);
                            $pdf->SetTextColor(0,0,0);
                            $pdf->MultiCell(150,4,"Descripcion","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                            $pdf->MultiCell(40,4,"Valor","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                            $pdf->ln();
                            $fill = true;
                            foreach ($arrDet as $data) {
                                $pdf->SetFillColor(245,245,245);
                                $pdf->SetFont('helvetica','',9);
                                $height = 5;
                                $pdf->MultiCell(150,$height,$data['codigo_ingreso']." ".$data['nombre'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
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

                        $pdf->ln();
                        $pdf->ln();

                        $pdf->SetFont('helvetica', 'B', 10);

                        // Agregar texto con Cell()
                        $pdf->Cell(0, 8, 'Por favor consignar a la cuenta NO. 08503-0000019-5 del banco Agrario.', 0, 1, 'C');

                        $pdf->ln();
                        $pdf->ln();
                        $pdf->Output($strFileName.'.pdf', 'I');
                    }
                }
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function exportBuscarPdf(){
            if(!empty($_SESSION)){
                if($_POST){
                    $arrData = json_decode($_POST['data'],true);
                    if(!empty($arrData)){
                        $strFileName = "reporte_liquidacion_tramites_".random_int(0, mt_getrandmax())*1000;
                        $strModulo = "ÁREA DE MOVILIDAD";
                        $strTitulo = "REPORTE LIQUIDACIÓN DE TRÁMITES";
                        $strFecha = date_format(date_create("now"),"d/m/Y");
                        $pdf = new PdfBuscar('P','mm','Letter', true, 'iso-8859-1', false);
                        $pdf->setHeaderData("",0,"",",$strFecha,$arrData[estado],$strTitulo,$strModulo");
                        $pdf->SetDocInfoUnicode (true);
                        // set document information
                        $pdf->SetCreator(PDF_CREATOR);
                        $pdf->SetAuthor('IDEALSAS');
                        $pdf->SetTitle($strTitulo);
                        $pdf->SetSubject($strTitulo);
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
                        $pdf->SetFillColor(208,250,229);
                        $pdf->SetFont('helvetica','B',8);
                        $pdf->SetTextColor(0,0,0);
                        $pdf->MultiCell(15,4,"Código","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(15,4,"Placa","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(18,4,"CC/NIT","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(40,4,"Nombre","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(50,4,"Concepto","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(17,4,"Fecha","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(20,4,"Total","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(15,4,"Estado","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->ln();
                        $fill = true;
                        foreach ($arrData as $data) {
                            $pdf->SetFillColor(245,245,245);
                            $pdf->SetFont('helvetica','',8);
                            $data['nombre'] = getNombreTercero($data['tercero']);
                            $nombre = $pdf->getNumLines($data['nombre'],40);
                            $concepto = $pdf->getNumLines($data['concepto'],50);
                            $max = max($nombre,$concepto);
                            $height = 5*$max;
                            $pdf->MultiCell(15,$height,$data['id_recaudo'],"",'C',$fill,0,'','',true,0,false,true,0,'M',true);
                            $pdf->MultiCell(15,$height,$data['placa'],"",'C',$fill,0,'','',true,0,false,true,0,'M',true);
                            $pdf->MultiCell(18,$height,$data['tercero'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
                            $pdf->MultiCell(40,$height,$data['nombre'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
                            $pdf->MultiCell(50,$height,$data['concepto'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
                            $pdf->MultiCell(17,$height,$data['fecha'],"",'C',$fill,0,'','',true,0,false,true,0,'M',true);
                            $pdf->MultiCell(20,$height,formatNum($data['valortotal']),"",'R',$fill,0,'','',true,0,false,true,0,'M',true);
                            $pdf->MultiCell(15,$height,getEstado($data['estado'])['nombre'],"",'C',$fill,0,'','',true,0,false,true,0,'M',true);
                            $pdf->ln();
                            $fill = !$fill;
                            if($pdf->GetY()>260){
                                $pdf->AddPage();
                                $pdf->SetFillColor(208,250,229);
                                $pdf->SetFont('helvetica','B',8);
                                $pdf->SetTextColor(0,0,0);
                                $pdf->MultiCell(15,4,"Código","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                                $pdf->MultiCell(15,4,"Placa","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                                $pdf->MultiCell(20,4,"CC/NIT","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                                $pdf->MultiCell(40,4,"Nombre","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                                $pdf->MultiCell(50,4,"Concepto","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                                $pdf->MultiCell(15,4,"Fecha","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                                $pdf->MultiCell(20,4,"Total","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                                $pdf->MultiCell(15,4,"Estado","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                                $pdf->ln();
                            }
                        }
                        $pdf->Output($strFileName.'.pdf', 'I');
                    }
                }
            }else {
                header("location: ".URL);
                die();
            }
        }
        public function exportExcel(){
            if(!empty($_SESSION)){
                $strFileName = "reporte_liquidacion_tramites_".random_int(0, mt_getrandmax())*1000;
                $strModulo = "ÁREA DE MOVILIDAD";
                $strTitulo = "REPORTE LIQUIDACIÓN DE TRÁMITES";
                $arrData = json_decode($_POST['data'],true);
                $objPHPExcel = new Spreadsheet();
                $objPHPExcel->getActiveSheet()->getStyle('A:H')->applyFromArray(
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
                    ->mergeCells('A1:H1')
                    ->mergeCells('A2:H2')
                    ->setCellValue('A1', $strModulo)
                    ->setCellValue('A2', $strTitulo);
                $objPHPExcel->setActiveSheetIndex(0)
                    ->setCellValue('A3', 'Código')
                    ->setCellValue('B3', 'Placa')
                    ->setCellValue('C3', 'CC/NIT')
                    ->setCellValue('D3', 'Nombre')
                    ->setCellValue('E3', 'Concepto')
                    ->setCellValue('F3', 'Fecha')
                    ->setCellValue('G3', 'Total')
                    ->setCellValue('H3', 'Estado');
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

                $objPHPExcel->getActiveSheet()->getStyle("A3:H3")->getFont()->setBold(true);
                $row = 4;
                foreach ($arrData as $data) {
                    $objPHPExcel->setActiveSheetIndex(0)
                    ->setCellValue ("A$row", $data['id_recaudo'])
                    ->setCellValue ("B$row", $data['placa'])
                    ->setCellValue ("C$row", $data['tercero'])
                    ->setCellValue ("D$row", $data['nombre'])
                    ->setCellValue ("E$row", $data['concepto'])
                    ->setCellValue ("F$row", $data['fecha'])
                    ->setCellValue ("G$row", $data['valortotal'])
                    ->setCellValue ("H$row", getEstado($data['estado'])['nombre']);
                    $objPHPExcel->getActiveSheet()->getStyle("A$row:H$row")->applyFromArray($borders);
                    $row++;
                }

                $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
                $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
                $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
                $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
                $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setWidth(30);
                $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
                $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true);
                $objPHPExcel->getActiveSheet()->getColumnDimension('H')->setAutoSize(true);
                //----Guardar documento----
                header('Content-Type: application/vnd.ms-excel');
                header('Content-Disposition: attachment;filename="'.$strFileName.'.xlsx"');
                header('Cache-Control: max-age=0');
                $objWriter=IOFactory::createWriter($objPHPExcel,'Xlsx');
                $objWriter->save('php://output');
            }else{
                header("location: ".URL);
                die();
            }
        }

    }
    class PdfRecibo extends TCPDF {
        private $intConsecutivo;
        private $strFecha;
        private $strTitulo;
        private $strModulo;
        private $strEstado;
		public function Header()
		{
            $arrData = explode(",",$this->getHeaderData()['string']);
            $this->intConsecutivo = $arrData[0];
            $this->strFecha = $arrData[1];
            $this->strEstado = $arrData[2];
            $this->strTitulo = $arrData[3];
            $this->strModulo = $arrData[4];
			$request = configBasica();
            $strNit = $request['nit'];
            $strRazon = $request['razonsocial'];

			//Parte Izquierda
			$this->Image(\App\Storage\Branding::logoPath(),  13, 13, 20, 20, 'JPG', '', 'T', true, 300, '', false, false, 0, false, false, false);// Logo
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
            $this->Cell(164,12,$this->strModulo." - " .$this->strTitulo,'T',0,'C');


            $this->SetFont('helvetica','B',7);
			$this->SetY(10);
			$this->SetX(167);
			$this->Cell(30,7," FECHA: ".$this->strFecha,"L",0,'L');
            $this->SetY(17);
            $this->SetX(167);
            $this->Cell(35,6," NUMERO: ". $this->intConsecutivo,"L",0,'L');

			//**********************************************************
			$this->SetFont('times','B',10);
			$this->ln(12);
			//**********************************************************
            if($this->strEstado=="R"){
                $img_file = media()."/img/reversado.png";
                $this->SetAlpha(0.35);
                $this->Image($img_file, 0, 20, 250, 280, '', '', '', false, 300, '', false, false, 300);
                $this->SetAlpha(1);
            }else if($this->strEstado == "N"){
                $img_file = media()."/img/anulado.png";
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

            $this->setY(230);
            $this->setX(60);
            $this->SetFont('helvetica','B',9);
            $this->SetFillColor(164,244,207);
            $this->SetTextColor(0,96,69);
            $this->cell(85,4,'Recibido y sello','LRTB',0,'C',1);
            $this->ln();
            $this->setX(60);
            $this->SetFont('helvetica','',7);
            $this->SetTextColor(0,0,0);
            $this->SetFillColor(255,255,255);
            $this->cell(85,20,'','LRTB',0,'L',1);


            $this->ln();
            $this->ln();

			$this->SetFont('helvetica', 'I', 8);
			$txt = <<<EOD
			$strDireccion $strTelefono
			$strEmail $strWeb
			EOD;
			$this->SetFont('helvetica', 'I', 6);
			$this->Cell(195,10,'','T',0,'T');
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
    class PdfBuscar extends TCPDF {
        private $intConsecutivo;
        private $strFecha;
        private $strTitulo;
        private $strModulo;
        private $strEstado;
		public function Header()
		{
            $arrData = explode(",",$this->getHeaderData()['string']);
            $this->intConsecutivo = $arrData[0];
            $this->strFecha = $arrData[1];
            $this->strEstado = $arrData[2];
            $this->strTitulo = $arrData[3];
            $this->strModulo = $arrData[4];
			$request = configBasica();
            $strNit = $request['nit'];
            $strRazon = $request['razonsocial'];

			//Parte Izquierda
			$this->Image(\App\Storage\Branding::logoPath(),  13, 13, 20, 20, 'JPG', '', 'T', true, 300, '', false, false, 0, false, false, false);// Logo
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
            $this->Cell(164,12,$this->strModulo." - " .$this->strTitulo,'T',0,'C');


            $this->SetFont('helvetica','B',7);
			$this->SetY(10);
			$this->SetX(167);
			$this->Cell(30,7," FECHA: ".$this->strFecha,"L",0,'L');
            $this->SetY(17);
            $this->SetX(167);
            $this->Cell(35,6,"","L",0,'L');

			//**********************************************************
			$this->SetFont('times','B',10);
			$this->ln(12);
			//**********************************************************
            if($this->strEstado=="R"){
                $img_file = media()."/img/reversado.png";
                $this->SetAlpha(0.35);
                $this->Image($img_file, 0, 20, 250, 280, '', '', '', false, 300, '', false, false, 300);
                $this->SetAlpha(1);
            }else if($this->strEstado == "N"){
                $img_file = media()."/img/anulado.png";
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

            $this->setY(270);
            $this->ln();
            $this->ln();

			$this->SetFont('helvetica', 'I', 8);
			$txt = <<<EOD
			$strDireccion $strTelefono
			$strEmail $strWeb
			EOD;
			$this->SetFont('helvetica', 'I', 6);
			$this->Cell(195,10,'','T',0,'T');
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
?>

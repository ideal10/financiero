<?php
require_once __DIR__.'/../../vendor/autoload.php';
App\Http\LoginRequired::check();

use App\Identity\Identity;

    require_once '../../Librerias/core/Helpers.php';
    require_once '../../tcpdf/tcpdf.php';
    require_once '../../Librerias/core/Mysql.php';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);
    class OrdenActivacion {
        public function exportPdf(){
            if(!empty($_SESSION)){
                $con = new Mysql();
                $responsable = $_POST["responsable"];
                $nomResponsable = $_POST["nomResponsable"];
                $arr_det = json_decode($_POST["data_det"], true);
                
                $pdf = new MYPDF('P','mm','Letter', true, 'iso-8859-1', false);
                $pdf->SetDocInfoUnicode (true);
                // set document information
                $pdf->SetCreator(PDF_CREATOR);
                $pdf->SetAuthor('IDEALSAS');
                $pdf->SetTitle('CERTIFICADO DE BIENES');
                $pdf->SetSubject('CERTIFICADO DE BIENES');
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
                $pdf->SetFillColor(255,255,255);
                $pdf->AddPage();
            

                $pdf->SetFont('helvetica','B',9);
                $pdf->SetFillColor(208,250,229);
                $pdf->MultiCell(190,6,"INFORMACIÓN CERTIFICADO","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->ln();
                $pdf->SetFillColor(255,255,255);
                $pdf->SetTextColor(0,0,0);
                $pdf->SetFont('Helvetica','',8);
                $pdf->MultiCell(30,8,"DOCUMENTO RESPONSABLE:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(30,8,$responsable,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(30,8,"NOMBRE RESPONSABLE:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(100,8,$nomResponsable,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->ln();
                $pdf->MultiCell(30,15,"DESCRIPCIÓN:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(160,15,"CERTIFICADO DE RESPONSABILIDAD DE BIENES EN SERVICIOS DE LOS DIFERENTES INVENTARIOS DE BIENES Y MUEBLES, ENSERES, EQUIPO DE OFICINA, EQUIPO DE COMUNICACIÓN Y COMPUTACIÓN","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
                

                if (!empty($arr_det)) {
                    $pdf->ln();
                    $pdf->SetFont('helvetica','B',9);
                    $pdf->SetFillColor(208,250,229);
                    $pdf->MultiCell(190,6,"DISCRIMINACIÓN DE BIENES EN SERVICIO","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->ln();
                    $pdf->MultiCell(9,10,"Item","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->MultiCell(18,10,"Placa","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->MultiCell(57,10,"Nombre","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->MultiCell(22,10,"Dependencia","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->MultiCell(20,10,"Referencia","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->MultiCell(20,10,"Modelo","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->MultiCell(20,10,"Serial","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->MultiCell(24,10,"Valor","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);


                    $pdf->ln();
                    $pdf->SetFillColor(255,255,255);
                    $pdf->SetTextColor(0,0,0);
                    $pdf->SetFont('Helvetica','',8);
                    
                    foreach ($arr_det as $key => $det) {
                        $height = $pdf->getNumLines($det[1]) * 8;
                        $pdf->MultiCell(9,$height,$key+1,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(18,$height,"$det[0]","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(57,$height,"$det[1]","LRBT",'J',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(22,$height,"$det[5]","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(20,$height,"$det[6]","LRBT",'J',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(20,$height,"$det[7]","LRBT",'J',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(20,$height,"$det[8]","LRBT",'J',true,0,'','',true,0,false,true,0,'M',true);
                        $pdf->MultiCell(24,$height,"$".number_format((float) ($det[9] ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);

                        $pdf->ln();
                        $getY = $pdf->getY();
                        if ($getY > 210) {
                            $pdf->AddPage();
                        }
                    }
                }

                $pdf->Output("certificado_bienes_$nomResponsable.pdf", 'I');
            }
            die();
        }

    }
    class MYPDF extends TCPDF {
        protected $last_page_flag = false;

        public function Close() {
            $this->last_page_flag = true;
            parent::Close();
        }

		public function Header(){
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
            $this->Cell(164,12,"CERTIFICADO DE BIENES EN SERVICIO",'T',0,'C');

			//**********************************************************
			$this->SetFont('times','B',10);
			$this->ln(12);
           
			//**********************************************************
            if((defined('ESTADO') ? constant('ESTADO') : '') == "N"){
                $img_file = "../../assets/img/anulado.png";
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
            
            if ($this->last_page_flag)  {
                $con = new Mysql();
                $responsable = $_POST["responsable"];
                $nomResponsable = $_POST["nomResponsable"];

                $this->setY(240);
                $this->setX(30);
                $this->SetFont('helvetica','B',6);
                $this->SetFillColor(208,250,229);
                $this->cell(70,4,'DATOS DE JEFE DE ALMACEN','LRTB',0,'C',1);
                $this->setX(110);
                $this->cell(70,4,'DATOS DE RESPONSABLE','LRTB',0,'C',1);
                $this->ln();
                $this->setX(30);
                $this->SetFont('helvetica','B',6);
                $this->SetFillColor(255,255,255);
                $this->MultiCell(70,4," NOMBRE: ","LRTB",'L',true,0,'','',true,0,false,true,0,'M',true);
                $this->setX(110);
                $this->cell(70,4," NOMBRE: $responsable",'LRTB',0,'L',1);
                $this->ln();
                $this->setX(30);
                $this->SetFont('helvetica','B',6);
                $this->SetFillColor(255,255,255);
                $this->MultiCell(70,4," DOCUMENTO: ","LRTB",'L',true,0,'','',true,0,false,true,0,'M',true);
                $this->setX(110);
                $this->MultiCell(70,4," DOCUMENTO: $nomResponsable","LRTB",'L',true,0,'','',true,0,false,true,0,'M',true);
                $this->ln();
                $this->setX(30);
                $this->SetFont('helvetica','',6);
                $this->SetFillColor(255,255,255);
                $this->cell(70,20,'Firma','LRTB',0,'C',1);
                $this->setX(110);
                $this->cell(70,20,'Firma','LRTB',0,'C',1);
            }

            $this->setY(280);
			$this->SetFont('helvetica', 'I', 8);
			$txt = <<<EOD
			$strDireccion $strTelefono
			$strEmail $strWeb
			EOD;
			$this->SetFont('helvetica', 'I', 6);
			$this->Cell(190,10,'','T',0,'T');
			$this->ln(2);
			$this->Write(0, $txt , '', 0, 'C', true, 0, false, false, 0);

			$this->Cell(50, 10, 'Hecho por: '.$strNick, 00, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'Impreso por: '.$strNick, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'IP: '.$strIp, 0, false, 'C',0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'Fecha: '.$strFecha, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'IDEAL.10 S.A.S', 0, false, 'C', 0, '', 0, false, 'T', 'M');
            $this->Cell(20, 10, 'Pagina '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
		}
	}

    if($_POST){
        $obj = new OrdenActivacion();
        if($_POST['action'] == "pdf"){
            $obj->exportPdf();
        }
    }

?>

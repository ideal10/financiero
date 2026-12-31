<?php
require_once __DIR__.'/../../vendor/autoload.php';
App\Http\LoginRequired::check();

use App\Identity\Identity;

    require_once '../../tcpdf/tcpdf_include.php';
    require_once '../../tcpdf/tcpdf.php';
    require_once '../../Librerias/core/Helpers.php';

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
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
            $this->Cell(164,12,"PAZ Y SALVO DE IMPUESTO VEHICULAR",'T',0,'C');


            $this->SetFont('helvetica','B',7);
			$this->SetY(10);
			$this->SetX(167);
			$this->Cell(30,7," FECHA: ". date("d/m/Y"),"L",0,'L');
			$this->SetY(17);
			$this->SetX(167);
            $this->Cell(35,6,"","L",0,'L');

            $this->SetFont('helvetica','B',7);
			$this->SetY(15);
			$this->SetX(167);
			$this->Cell(30,7," CÓDIGO: ". ID,"L",0,'L');
			$this->SetY(25);
			$this->SetX(167);
            $this->Cell(35,6,"","",0,'L');

			//**********************************************************
			$this->SetFont('times','B',10);
			$this->ln(12);
			//**********************************************************
            if((defined('ESTADO') ? constant('ESTADO') : '')=="N"){
                $img_file = '../../assets/img/anulado.png';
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

            $this->setY(230);
            $this->setX(60);
            $this->SetFont('helvetica','B',9);
            $this->SetFillColor(164,244,207);
            $this->SetTextColor(0,96,69);
            $this->cell(85,4,'Firma','LRTB',0,'C',1);
            $this->ln();
            $this->setX(60);
            $this->SetFont('helvetica','',7);
            $this->SetTextColor(0,0,0);
            $this->SetFillColor(255,255,255);
            $this->cell(85,20,'','LRTB',0,'L',1);
            $this->ln();
            $this->setX(60);
            $this->cell(85,4," Nombre: GODOY SIBO ASTRID",'LRTB',0,'L',1);
            $this->ln();
            $this->setX(60);
            $this->cell(85,4," Cargo: AUXILIAR ADMINISTRATIVO ÁREA DE MOVILIDAD",'LRTB',0,'L',1);


            $this->ln();
            $this->ln();
            $this->ln();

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
    class PazSalvoImpuestoExportController{

        public function exportPdf(){
            if(!empty($_SESSION)){
                $arrData = json_decode($_POST['data'],true);
                if(!empty($arrData)){
                    $arrConfig = configBasica();
                    $arrFecha = explode("/",$arrData['fecha']);
                    $arrMeses = getMeses();
                    define("ID",$arrData['id']);
                    define("FECHA",$arrData['fecha']);
                    define("NOMBRE",$arrData['nombre']);
                    define("CC",$arrData['propietario']);
                    define("ESTADO",$arrData['estado']);
                    $strFileName = 'paz_salvo_impuesto_vehicular_'.$arrData['nombre']."_".$arrFecha[2].'.pdf';

                    $pdf = new MYPDF('P','mm','Letter', true, 'iso-8859-1', false);
                    $pdf->SetDocInfoUnicode (true);
                    // set document information
                    $pdf->SetCreator(PDF_CREATOR);
                    $pdf->SetAuthor('IDEALSAS');
                    $pdf->SetTitle('PAZ Y SALVO DE IMPUESTO VEHICULAR');
                    $pdf->SetSubject("PAZ Y SALVO DE IMPUESTO VEHICULAR");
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
                    $strTexto = "Que, la placa ".$arrData['placa']." a nombre de ".$arrData['nombre']." con CC o NIT ".$arrData['propietario'];
                    $strTexto .=" se encuentra a paz y salvo con el impuesto  sobre vehículos automotores hasta la vigencia ".$arrFecha[2].".";
                    $strTextTiempo = "Se firma en ".$arrConfig['nombre_municipio']." a los ".$arrFecha[0]." dias del mes de ".$arrMeses[$arrFecha[1]];
                    $strTextTiempo.=" de ".$arrFecha[2]." a solicitud del interesado.";
                    $pdf->AddPage();
                    $pdf->SetFillColor(255, 255, 255);
                    $pdf->SetTextColor(0,0,0);
                    $pdf->SetFont('Helvetica','b',10);
                    $pdf->MultiCell(190,10,"","",'C',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->ln();
                    $pdf->MultiCell(190,4,"Paz y salvo","",'C',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->ln();
                    $pdf->SetFont('Helvetica','',10);
                    $pdf->MultiCell(190,20,$strTexto ,"",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->ln();

                    $pdf->MultiCell(190,20,$strTextTiempo ,"",'L',true,0,'','',true,0,false,true,0,'M',true);
                    $pdf->Output($strFileName, 'I');
                }
            }
            die();
        }
    }

    if($_POST){
        $obj = new PazSalvoImpuestoExportController();
        if($_POST['action']=="pdf"){
            $obj->exportPdf();
        }

    }

?>

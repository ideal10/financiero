<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
    require_once("tcpdf/tcpdf.php");
	require('comun.inc');
	require "funciones.inc";
    require 'funcionesSP.inc.php';
	date_default_timezone_set("America/Bogota");
	if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
	class MYPDF extends TCPDF {
        protected $last_page_flag = false;

        public function Close() {
            $this->last_page_flag = true;
            parent::Close();
        }

		public function Header() {
			$linkbd = conectar_v7();
			$linkbd -> set_charset("utf8");
			$sqlr="SELECT * FROM configbasica WHERE estado='S'";
			$res=mysqli_query($linkbd, $sqlr);
			while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
				$nit = $row[0];
				$rs  = $row[1];
			}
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
			$this->Cell(140,15,strtoupper("$rs"),0,0,'C');
			$this->SetFont('helvetica','B',7);
			$this->SetY(12);
			$this->SetX(40);
			$this->Cell(140,15,'NIT: '.$nit,0,0,'C');
			//*****************************************************************************************************************************
			$this->SetFont('helvetica','B',9);
			$this->SetY(23);
			$this->SetX(36);
            $this->Cell(164,12,"SERVICIOS PÚBLICOS - CIERRE DIARIO",'T',0,'C');


            $this->SetFont('helvetica','B',9);
			$this->SetY(10);
			$this->SetX(167);
            $arrFecha = explode("-",$_POST['fecha']);
            $strFecha = $arrFecha[2]."/".$arrFecha[1]."/".$arrFecha[0];
			$this->Cell(30,7," FECHA: ". $strFecha,"L",0,'L');
			$this->SetY(17);
			$this->SetX(167);
            $this->Cell(35,6,"","L",0,'L');

            $this->SetFont('helvetica','B',9);
			$this->SetY(15);
			$this->SetX(167);
			$this->Cell(30,7," NRO: ". $_POST['consecutivo'],"L",0,'L');
			$this->SetY(25);
			$this->SetX(167);
            $this->Cell(35,6,"","",0,'L');

			//**********************************************************
			$this->SetFont('times','B',10);
			$this->ln(12);
			//**********************************************************
		}
		public function Footer()
		{
			$linkbd = conectar_v7();
			$linkbd -> set_charset("utf8");
			$sqlr="SELECT direccion,telefono,web,email FROM configbasica WHERE estado='S'";
			$resp=mysqli_query($linkbd, $sqlr);
			$user = $_SESSION['nickusu'];
            $cedula = $_SESSION['cedulausu'];
			$fecha = date("Y-m-d H:i:s");
			$ip = $_SERVER['REMOTE_ADDR'];
			while($row=$resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null)
			{
				$direcc=strtoupper($row[0]);
				$telefonos=$row[1];
				$dirweb=strtoupper($row[3]);
				$coemail=strtoupper($row[2]);
			}
			if($direcc!=''){$vardirec="Dirección: $direcc, ";}
			else {$vardirec="";}
			if($telefonos!=''){$vartelef="Telefonos: $telefonos";}
			else{$vartelef="";}
			if($dirweb!=''){$varemail="Email: $dirweb, ";}
			else {$varemail="";}
			if($coemail!=''){$varpagiw="Pagina Web: $coemail";}
			else{$varpagiw="";}

            if ($this->last_page_flag) {
                $this->setY(240);
                $this->setX(70);
                $this->SetFont('helvetica','B',6);
                $this->SetFillColor(208,250,229);
                $this->cell(70,4,'DATOS DE QUIEN CERTIFICA','LRTB',0,'C',1);
                $this->ln();
                $this->setX(70);
                $this->SetFont('helvetica','B',6);
                $this->SetFillColor(255,255,255);
                $this->MultiCell(70,4," NOMBRE: ","LRTB",'L',true,0,'','',true,0,false,true,0,'M',true);
                $this->ln();
                $this->setX(70);
                $this->SetFont('helvetica','B',6);
                $this->SetFillColor(255,255,255);
                $this->MultiCell(70,4," DOCUMENTO: ","LRTB",'L',true,0,'','',true,0,false,true,0,'M',true);
                $this->ln();
                $this->setX(70);
                $this->SetFont('helvetica','',6);
                $this->SetFillColor(255,255,255);
                $this->cell(70,15,'Firma','LRTB',0,'C',1);
                
            }

            $this->setY(280);
			$this->SetFont('helvetica', 'I', 8);
			$txt = <<<EOD
			$vardirec $vartelef
			$varemail $varpagiw
			EOD;
			$this->SetFont('helvetica', 'I', 6);
			$this->Cell(277,10,'','T',0,'T');
			$this->ln(2);
			$this->Write(0, $txt , '', 0, 'C', true, 0, false, false, 0);

			$this->Cell(50, 10, 'Hecho por: '.$user, 00, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'Impreso por: '.$user, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'IP: '.$ip, 0, false, 'C',0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'Fecha: '.$fecha, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'IDEAL.10 S.A.S', 0, false, 'C', 0, '', 0, false, 'T', 'M');
            $this->Cell(20, 10, 'Pagina '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
		}
	}

    $strFileName = "cierre_diario_$_POST[consecutivo]";
    $consecutivo = $_POST['consecutivo'];
    $arrFecha = explode("-",$_POST['fecha']);
    $strFecha = $arrFecha[2]."/".$arrFecha[1]."/".$arrFecha[0];
    $arrFechaCierre = explode("-",$_POST['fecha_cierre']);
    $fechaCierre = $arrFecha[2]."/".$arrFecha[1]."/".$arrFecha[0];
    $totalCaja = $_POST['total_caja'];
    $totalBanco = $_POST['total_banco'];
    $totalRecaudo = $_POST['total_recaudo'];
    $arrDetalle = json_decode($_POST['items'], true);

    $pdf = new MYPDF('P','mm','Letter', true, 'iso-8859-1', false);
    $pdf->setHeaderData("",0,"","$dataCab[id],$strFecha,$strTitulo,$strModulo");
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
    $pdf->MultiCell(30,5,"N° Cierre:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->SetFillColor(255,255,255);
    $pdf->SetTextColor(0,0,0);
    $pdf->SetFont('Helvetica','',9);
    $pdf->MultiCell(30,5,$consecutivo,"RBT",'C',true,0,'','',true,0,false,true,0,'M',true);

    $pdf->SetFillColor(164,244,207);
    $pdf->SetTextColor(0,96,69);
    $pdf->SetFont('Helvetica','b',9);
    $pdf->MultiCell(30,5,"Fecha:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->SetFillColor(255,255,255);
    $pdf->SetTextColor(0,0,0);
    $pdf->SetFont('Helvetica','',9);
    $pdf->MultiCell(35,5,$strFecha,"RBT",'C',true,0,'','',true,0,false,true,0,'M',true);

    $pdf->SetFillColor(164,244,207);
    $pdf->SetTextColor(0,96,69);
    $pdf->SetFont('Helvetica','b',9);
    $pdf->MultiCell(30,5,"Fecha cierre:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->SetFillColor(255,255,255);
    $pdf->SetTextColor(0,0,0);
    $pdf->SetFont('Helvetica','',9);
    $pdf->MultiCell(35,5,$fechaCierre,"RBT",'C',true,0,'','',true,0,false,true,0,'M',true);

    $pdf->ln();

    $pdf->SetFillColor(164,244,207);
    $pdf->SetTextColor(0,96,69);
    $pdf->SetFont('Helvetica','b',9);
    $pdf->MultiCell(30,5,"Total caja:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->SetFillColor(255,255,255);
    $pdf->SetTextColor(0,0,0);
    $pdf->SetFont('Helvetica','',9);
    $pdf->MultiCell(30,5,"$".$totalCaja,"RBT",'C',true,0,'','',true,0,false,true,0,'M',true);

    $pdf->SetFillColor(164,244,207);
    $pdf->SetTextColor(0,96,69);
    $pdf->SetFont('Helvetica','b',9);
    $pdf->MultiCell(30,5,"Total banco:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->SetFillColor(255,255,255);
    $pdf->SetTextColor(0,0,0);
    $pdf->SetFont('Helvetica','',9);
    $pdf->MultiCell(35,5,$totalBanco,"RBT",'C',true,0,'','',true,0,false,true,0,'M',true);

    $pdf->SetFillColor(164,244,207);
    $pdf->SetTextColor(0,96,69);
    $pdf->SetFont('Helvetica','b',9);
    $pdf->MultiCell(30,5,"Total recaudo:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->SetFillColor(255,255,255);
    $pdf->SetTextColor(0,0,0);
    $pdf->SetFont('Helvetica','',9);
    $pdf->MultiCell(35,5,$totalRecaudo,"RBT",'C',true,0,'','',true,0,false,true,0,'M',true);


    $pdf->ln();
    $pdf->ln();
    $pdf->SetFillColor(164,244,207);
    $pdf->SetTextColor(0,96,69);
    $pdf->SetFont('Helvetica','b',9);
    $pdf->MultiCell(190,5,"Detalle de recaudos","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();

    if(!empty($arrDetalle)) {
        $pdf->SetFillColor(208,250,229);
        $pdf->SetFont('helvetica','B',9);
        $pdf->SetTextColor(0,0,0);
        $pdf->MultiCell(30,4,"Tipo de recaudo","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(30,4,"Consecutivo","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(65,4,"Detalle","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(30,4,"Forma de pago","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(35,4,"Valor","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        
        $pdf->ln();
        $fill = true;  

        foreach ($arrDetalle as $data) {
            if($pdf->GetY()>220){
                $pdf->AddPage();
            }

            $pdf->SetFillColor(245,245,245);
            $pdf->SetFont('helvetica','',9);
            $height = 5;
            $pdf->MultiCell(30,$height,$data[3],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(30,$height,$data[0],"",'C',$fill,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(65,$height,$data[1],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(30,$height,$data[4],"",'C',$fill,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(35,$height,"$".number_format((float) ($data[2] ?? 0), 2),"",'R',$fill,0,'','',true,0,false,true,0,'M',true);
            
            $pdf->ln();
            $fill = !$fill;
        }
    }
   


    $pdf->Output($strFileName.'.pdf', 'I');
?>

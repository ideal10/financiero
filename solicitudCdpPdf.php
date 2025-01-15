<?php
    require_once("tcpdf/tcpdf_include.php");
	require('comun.inc');
	require "funciones.inc";
    require 'funcionesSP.inc.php';
	date_default_timezone_set("America/Bogota");
	session_start();
	class MYPDF extends TCPDF {
		public function Header() {
			$linkbd = conectar_v7();
			$linkbd -> set_charset("utf8");
			$sqlr="SELECT * FROM configbasica WHERE estado='S'";
			$res=mysqli_query($linkbd, $sqlr);
			while($row=mysqli_fetch_row($res)) {
				$nit = $row[0];
				$rs  = $row[1];
			}
			//Parte Izquierda
			$this->Image('imagenes/escudo.jpg',  13, 13, 20, 20, 'JPG', '', 'T', true, 300, '', false, false, 0, false, false, false);// Logo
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
            $this->Cell(164,12,"SOLICITUD DE CDP N° " . CONSECUTIVO,'T',0,'C');


            $this->SetFont('helvetica','B',6);
			$this->SetY(10);
			$this->SetX(167);
			$this->Cell(30,7," FECHA: ". FECHA,"L",0,'L');
			$this->SetY(17);
			$this->SetX(167);
			$this->Cell(35,6," VENCIMIENTO: ".VENCIMIENTO,"L",0,'L');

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
			while($row=mysqli_fetch_row($resp))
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
			$this->SetFont('helvetica', 'I', 8);
			$txt = <<<EOD
			$vardirec $vartelef
			$varemail $varpagiw
			EOD;
			$this->SetFont('helvetica', 'I', 6);
			$this->Cell(277,10,'','T',0,'T');
			$this->ln(2);
			$this->Write(0, $txt , '', 0, 'C', true, 0, false, false, 0);


            $sqlrcc="SELECT * FROM `usuarios` WHERE `cc_usu` = '$cedula'";
            $respcc=mysqli_query($linkbd, $sqlrcc);
            $rowcc=mysqli_fetch_row($respcc);
            //echo $rowcc[1];

			$this->Cell(50, 10, 'Hecho por: '.$rowcc[1], 00, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'Impreso por: '.$user, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'IP: '.$ip, 0, false, 'C',0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'Fecha: '.$fecha, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'IDEAL.10 S.A.S', 0, false, 'C', 0, '', 0, false, 'T', 'M');
            $this->Cell(20, 10, 'Pagina '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
		}
	}

	// if($_POST['data']){
        $data = json_decode($_POST['data'],true);
        define("CONSECUTIVO", $_POST["consecutivo"]);
        define("FECHA", $_POST["fechaSolicitud"]);
        define("VENCIMIENTO", $_POST["fechaVencimiento"]);
        define("MOV","101");
        $pdf = new MYPDF('P','mm','Letter', true, 'iso-8859-1', false);
        $pdf->SetDocInfoUnicode (true);
        // set document information
        $pdf->SetCreator(PDF_CREATOR);
        $pdf->SetAuthor('IDEALSAS');
        $pdf->SetTitle('ACUERDO DE PAGO SERVICIOS PUBLICOS');
        $pdf->SetSubject('ACUERDO DE PAGO SERVICIOS PUBLICOS');
        $pdf->SetKeywords('TCPDF, PDF, example, test, guide');
        $pdf->SetMargins(10, 38, 10);// set margins
        $pdf->SetHeaderMargin(38);// set margins
        $pdf->SetFooterMargin(17);// set margins
        $pdf->SetAutoPageBreak(TRUE, 20);// set auto page breaks
        // set some language-dependent strings (optional)
        if (@file_exists(dirname(__FILE__).'/lang/spa.php'))
        {
            require_once(dirname(__FILE__).'/lang/spa.php');
            $pdf->setLanguageArray($l);
        }
        $pdf->SetFillColor(255,255,255);
        $pdf->AddPage();
        /*if($arrCabecera['tipomovimiento']=="401"){
            $pdf->SetTextColor(255,0,0);
            $pdf->SetFont('Helvetica','B',30);
            $pdf->Cell(190, 10, 'REVERSADO', 00, false, 'C', 0, '', 0, false, 'T', 'M');
            $pdf->ln();
        }*/
        $pdf->SetTextColor(0,0,0);
        $pdf->SetFont('Helvetica','',9);
        $pdf->MultiCell(20,4,"Código PAA:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,4,$_POST["codPaa"],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(30,4,"Modalidad:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(60,4,$_POST["modalidad"],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,4,"Valor:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(40,4,"$".number_format($_POST["valorTotal"], 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->MultiCell(20,8,"Objeto:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(170,8,$_POST["objeto"],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        
        $pdf->ln();
        $pdf->ln();
        // if(!empty($arrDetalle)){
            $pdf->MultiCell(190,4,"Cuenta CCPET y clasificadores complementarios","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->ln();
            $pdf->SetFillColor(153,221,255);
            $pdf->SetFont('helvetica','B',6);
            $pdf->MultiCell(15,10,"Tipo presupuesto","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(21,10,"Dependendencia","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(12,10,"Medio pago","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(12,10,"Vig de gasto","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(20,10,"Cuenta","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(18,10,"Fuente","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(12,10,"CPC","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(16,10,"Indicador","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(19,10,"BPIN","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(15,10,"Det sectorial","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(12,10,"Politica","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(18,10,"Valor","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->ln();
            $pdf->SetFillColor(245,245,245);
            $pdf->SetFont('helvetica','',6);
            $fill = true;

            foreach ($data as $d) {
                $tipoPresupuesto = ($d["tipoPresupuesto"] == 1) ? "Funcionamiento" :  "Inversión";
                
                $pdf->MultiCell(15,10,$tipoPresupuesto,"",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(21,10,$d["nameDependencia"],"",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(12,10,$d["medioPago"],"",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(12,10,$d["nameVigGasto"],"",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(20,10,$d["cuenta"],"",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(18,10,$d["codFuente"],"",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(12,10,$d["cpc"],"",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(16,10,$d["codIndicador"],"",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(19,10,$d["bpin"],"",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(15,10,$d["codSectorial"],"",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(12,10,$d["cpc"],"",'C',true,0,'','',true,0,false,true,0,'M',true);
                $pdf->MultiCell(18,10,"$".number_format($d["valor"], 2),"",'C',true,0,'','',true,0,false,true,0,'M',true);
                
                $pdf->ln();
                $fill = !$fill;
            }
        
            $pdf->ln();
            $pdf->ln();
            $pdf->ln();
        // }

        //Campo para recibido y sello
        $getY = $pdf->getY();
        $pdf->setX(60);
        $pdf->SetFont('helvetica','B',9);
        $pdf->SetFillColor(153,221,255);
        $pdf->cell(95,4,'Firma','LRTB',0,'C',1);
        $pdf->ln();
        $pdf->setX(60);
        $pdf->SetFont('helvetica','',7);
        $pdf->SetFillColor(255,255,255);
        $pdf->cell(95,20,'','LRTB',0,'L',1);
        $pdf->ln();
        $pdf->Output('solicitud_cdp_'.CONSECUTIVO.'.pdf', 'I');
    // }
?>

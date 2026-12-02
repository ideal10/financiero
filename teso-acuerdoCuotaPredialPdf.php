<?php
    require_once("tcpdf/tcpdf_include.php");
	require('comun.inc');
	require "funciones.inc";
    require 'funcionesSP.inc.php';
	date_default_timezone_set("America/Bogota");
	if (session_status() === PHP_SESSION_NONE) { session_start(); }
	class MYPDF extends TCPDF
	{
		public function Header()
		{
			$linkbd = conectar_v7();
			$linkbd -> set_charset("utf8");
			$sqlr="select *from configbasica where estado='S' ";
			//echo $sqlr;
			$res=mysqli_query($linkbd, $sqlr);
			while($row=($res ? mysqli_fetch_row($res) : null))
			{
				$nit=$row[0];
				$rs=$row[1];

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
            $this->Cell(164,12,"CUOTA DE ACUERDO DE PAGO DE PREDIAL",'T',0,'C');


            $this->SetFont('helvetica','B',7);
			$this->SetY(10);
			$this->SetX(167);
			$this->Cell(30,7," FECHA: ". FECHA,"L",0,'L');
			$this->SetY(17);
			$this->SetX(167);
			$this->Cell(35,6," NO. ACUERDO: ".CONSECUTIVO,"L",0,'L');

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
			while($row=($resp ? mysqli_fetch_row($resp) : null))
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
            $rowcc=($respcc ? mysqli_fetch_row($respcc) : null);
            //echo $rowcc[1];

			$this->Cell(50, 10, 'Hecho por: '.$rowcc[1], 00, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'Impreso por: '.$user, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'IP: '.$ip, 0, false, 'C',0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'Fecha: '.$fecha, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'IDEAL.10 S.A.S', 0, false, 'C', 0, '', 0, false, 'T', 'M');
            $this->Cell(20, 10, 'Pagina '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
		}
	}

	if($_POST['data']){
        $arrData = json_decode($_POST['data'],true);
        $arrCabecera = $arrData['cabecera'];
        $arrDetalle = $arrData['detalle'];
        $arrPredio = $arrData['predio'];
        $arrCuotas = $arrData['cuotas'];
        $cuota = $_POST['cuota'];
        $idx = array_search($cuota, array_column($arrCuotas, 'cuota'));
        $valorCuota = $arrCuotas[$idx]['valor_pago'];
        $fechaPago = $arrCuotas[$idx]['fecha'];

        define("CONSECUTIVO",$arrCabecera['idacuerdo']);
        define("FECHA",$arrCabecera['fecha']);

        $pdf = new MYPDF('P','mm','Letter', true, 'iso-8859-1', false);
        $pdf->SetDocInfoUnicode (true);
        // set document information
        $pdf->SetCreator(PDF_CREATOR);
        $pdf->SetAuthor('IDEALSAS');
        $pdf->SetTitle('ACUERDO DE PAGO PREDIAL');
        $pdf->SetSubject('ACUERDO DE PAGO PREDIAL');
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
        $pdf->AddPage();

        $pdf->SetFont('helvetica','B',9);
        $pdf->SetFillColor(208,250,229);
        $pdf->MultiCell(190,8,"INFORMACIÓN DE ACUERDO DE PAGO","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->SetFillColor(255,255,255);
        $pdf->SetTextColor(0,0,0);
        $pdf->SetFont('Helvetica','',8);
        $pdf->MultiCell(30,5,"NÚMERO DE ACUERDO:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(15,5,$arrCabecera['idacuerdo'],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(30,5,"FECHA DE ACUERDO:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(20,5,$arrCabecera['fecha'],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(25,5,"TOTAL CUOTAS:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(15,5,$arrCabecera['cuotas'],"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(25,5,"TOTAL ACUERDO:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(30,5,"$ " . number_format((float)($arrCabecera['valor_pago'] ?? 0), 2),"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();

        $pdf->SetFont('helvetica','B',9);
        $pdf->SetFillColor(208,250,229);
        $pdf->MultiCell(190,8,"INFORMACIÓN PREDIAL","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();


        $pdf->SetFillColor(255,255,255);
        $pdf->SetTextColor(0,0,0);
        $pdf->SetFont('Helvetica','',8);
        
        $pdf->MultiCell(50,5,"CÓDIGO CATASTRAL:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(140,5,$arrPredio['codigo_catastro'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        
        $pdf->MultiCell(50,5,"DIRECCIÓN:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(140,5,$arrPredio['direccion'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        
        $pdf->SetFont('Helvetica','',8);
        $pdf->MultiCell(50,5,"NOMBRE DE PROPIETARIO:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(140,5,$arrPredio['nombre_propietario'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        
        $pdf->MultiCell(50,5,"NRO DOCUMENTO:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(140,5,$arrPredio['documento'],"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        

        $pdf->SetFont('Helvetica','',8);
        $pdf->MultiCell(50,5,"DESCRIPCIÓN:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(140,5,"PAGO DE LA CUOTA NÚMERO $cuota DEL ACUERDO DE PAGO","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        
        
        $pdf->MultiCell(50,5,"VALOR DE CUOTA:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(140,5,"$ " . number_format((float)($valorCuota ?? 0), 2),"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        
        $pdf->MultiCell(50,5,"PAGUE HASTA:","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(140,5,$fechaPago,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->ln();

        $linkbd = conectar_v7();
	    $linkbd -> set_charset("utf8");
        $sqlr = "SELECT codigo, codini FROM codigosbarras WHERE estado='S' AND tipo='01'";
        $res = (($__q = mysqli_query($linkbd, $sqlr)) ? $__q->fetch_assoc() : null);
        $fecdi = explode('/', $fechaPago);
        $codini = $res['codini'];
        $cod01 = $res['codigo'];//codigo GS1 Asignado
        //$cod02 = date("Y"); //codigo tipo recaudo
        $cod02 = "04";
        $cod03 = str_pad($arrCabecera['idacuerdo'], 7, "0", STR_PAD_LEFT);//Numero Liquidacion
        //$cod04="$fecdi[0]$fecdi[1]".substr($fecdi[2],-2);//fecha de Liquidacion
        $cod04 = "111005057";
        $cod05 = "";//codigo cuenta bancaria
        $cod06 = str_pad($valorCuota, 10, "0", STR_PAD_LEFT);//total a pagar
        $cod07 = "$fecdi[2]$fecdi[1]$fecdi[0]";//fecha limite
        $codtotn = "($codini)$cod01(8020)$cod02$cod03$cod04$cod05(3900)$cod06(96)$cod07";
        $codtot = chr(241) . $codini . $cod01 . "8020" . "$cod02$cod03$cod04$cod05" . chr(241) . "3900" . $cod06 . chr(241) . "96" . $cod07;
        $codtotn = "($codini)$cod01(8020)$cod02$cod03$cod04$cod05(3900)$cod06(96)$cod07";
        $codtot = chr(241) . $codini . $cod01 . "8020" . "$cod02$cod03$cod04$cod05" . chr(241) . "3900" . $cod06 . chr(241) . "96" . $cod07;
        
        
        $pdf->ln();
        $pdf->MultiCell(180,5,"COPIA CONTRIBUYENTE","",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->Line(10, 110, 200, 110);
        $pdf->ln();
        $pdf->ln();
        $pdf->ln();
        
        
        $pdf->SetFillColor(255,255,255);
        $pdf->SetTextColor(0,0,0);
        $pdf->SetFont('Helvetica','',8);
        $pdf->MultiCell(60,8,"PÁGUESE HASTA:","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(35,8,$fechaPago,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(60,8,"VALOR:","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(35,8,"$ " . number_format((float)($valorCuota ?? 0), 2),"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->ln();
        
        $pdf->write1DBarcode($codtot, 'C128', 50, '', 160, 16, 0.25, $style, 'N');
        $pdf->ln();
        $pdf->Cell(170, 2, $codtotn, 0, 1, 'C', FALSE);
        
        $pdf->ln();
        $pdf->ln();
        $pdf->ln();

        $pdf->MultiCell(180,5,"COPIA BANCO","",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->Line(10, 180, 200, 180);
        $pdf->ln();
        $pdf->ln();
        $pdf->ln();
        $pdf->SetFillColor(255,255,255);
        $pdf->SetTextColor(0,0,0);
        $pdf->SetFont('Helvetica','',8);
        $pdf->MultiCell(60,8,"PÁGUESE HASTA:","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(35,8,$fechaPago,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(60,8,"VALOR:","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(35,8,"$ " . number_format((float)($valorCuota ?? 0), 2),"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->ln();
        $pdf->ln();
        $pdf->write1DBarcode($codtot, 'C128', 50, '', 160, 16, 0.25, $style, 'N');
        $pdf->ln();
        $pdf->Cell(170, 2, $codtotn, 0, 1, 'C', FALSE);

        $pdf->Output('acuerdo_predial_'.CONSECUTIVO.'.pdf', 'I');
    }
?>

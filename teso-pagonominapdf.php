<?php
	require_once("tcpdf/tcpdf_include.php");
	require('comun.inc');
	require('funciones.inc');
	if (session_status() === PHP_SESSION_NONE) { session_start(); }
	date_default_timezone_set("America/Bogota");
	$val = 0;
	$codigo_dominio = $_SESSION['codigo_dominio'];

	if ($codigo_dominio) {
		$logo1 = "assets/img/logos/escudo".$codigo_dominio.".jpg";
		
	} else {
		$logo1 = 'imagenes/escudo.jpg';
	}
	class MYPDF extends TCPDF {
		public function Header() {
			global $logo1;
			$linkbd = conectar_v7();
			$linkbd -> set_charset("utf8");
			$sqlr="SELECT nit, razonsocial FROM configbasica WHERE estado='S'";
			$resp=mysqli_query($linkbd,$sqlr);
			while($row=($resp ? mysqli_fetch_row($resp) : null)){$nit=$row[0];$rs=strtoupper($row[1]);}
			if($_POST['estado']!='S'){
				$this->StartTransform();
				$this->SetY(14);
				$this->Setx(100);
				$this->SetFont('helvetica','B',66);
				$this->SetTextColor(255,192,203);
				$this->Rotate(6);
				$this->Cell(10,0,'ANULADO',0,0,'L',false,0,0,false,'T','C');
				$this->StopTransform();
			}
			$this->SetTextColor(0,0,0);
			$this->Image($logo1,  13, 13, 20, 20, 'JPG', '', 'T', true, 300, '', false, false, 0, false, false, false);// Logo
			$this->SetFont('helvetica','B',8);
			$this->SetY(10);
			$this->RoundedRect(10, 10, 277, 25, 1,'1111'); //Borde del encabezado
			$this->Cell(26,25,'','R',0,'L');  //Linea que separa el encabazado verticalmente
			$this->SetY(8);
			$this->SetX(80);
			$this->SetFont('helvetica','B',9);
			$this->Cell(160,15,"$rs",0,0,'C'); 
			$this->SetY(12);
			$this->SetX(80);
			$this->SetFont('helvetica','B',7);
			$this->Cell(160,15,'NIT: '.$nit,0,0,'C');
			$this->SetY(23);
			$this->SetX(36);
			$this->SetFont('helvetica','B',9);
			$this->Cell(251,12,"COMPROBANTE EGRESO DE NOMINA",'T',0,'C');
			$this->SetFont('helvetica','I',10);
			$this->SetY(27);
			$this->SetX(62);

			$mov='';
			if(isset($_POST['movimiento']))
			{
				if($_POST['movimiento']=='401' || $_POST['movimiento']=='402'){$mov="DOCUMENTO DE REVERSION";}
			}
            $this->SetFont('helvetica','B',6);
			$this->SetY(10);
			$this->SetX(257);
			$this->Cell(30,4," NÚMERO: ".$_POST['egreso'],"L",0,'L');
			$this->SetY(14);
			$this->SetX(257);
			$this->Cell(35,5," FECHA: ".$_POST['fecha'],"L",0,'L');
			$this->SetY(19);
			$this->SetX(257);
            $fechavig=explode('/',$_POST['fecha']);
			$this->Cell(35,4," VIGENCIA: ".$fechavig[2],"L",0,'L');

			$this->SetFont('helvetica','B',8);
			$this->SetY(25);
			
			$this->cell(248,8,'NETO A PAGAR: ',0,0,'R');
			$this->RoundedRect(257.5, 26 ,27, 6, 1,'');
			$this->cell(26,8,'$'.number_format((float)($_POST['valorpagar'] ?? 0),2),0,0,'R');
		}
		public function Footer() 
		{
			$linkbd=conectar_v7();
			$linkbd -> set_charset("utf8");
			$sqlr="SELECT direccion,telefono,web,email FROM configbasica WHERE estado='S'";
			$resp=mysqli_query($linkbd,$sqlr);
			while($row=($resp ? mysqli_fetch_row($resp) : null))
			{
				$direcc=iconv($_SESSION["VERCARPDFINI"], $_SESSION["VERCARPDFFIN"]."//TRANSLIT",strtoupper($row[0]));
				$telefonos=$row[1];
				$dirweb=iconv($_SESSION["VERCARPDFINI"], $_SESSION["VERCARPDFFIN"]."//TRANSLIT",strtoupper($row[3]));
				$coemail=iconv($_SESSION["VERCARPDFINI"], $_SESSION["VERCARPDFFIN"]."//TRANSLIT",strtoupper($row[2]));
			}
			if($direcc!=''){$vardirec="Dirección: $direcc, ";}
			else {$vardirec="";}
			if($telefonos!=''){$vartelef="Telefonos: $telefonos";}
			else{$vartelef="";}
			if($dirweb!=''){$varemail="Email: $dirweb, ";}
			else {$varemail="";}
			if($coemail!=''){$varpagiw="Pagina Web: $coemail";}
			else{$varpagiw="";}
			$resp=mysqli_query($linkbd, $sqlr);
			$user = $_SESSION['nickusu'];	
			$fecha = date("Y-m-d H:i:s");
			$ip = $_SERVER['REMOTE_ADDR'];
			$useri = $_POST['user'];
			//$this->SetY(-16);
			$this->SetFont('helvetica', 'I', 6);
			$txt = <<<EOD
			$vardirec $vartelef
			$varemail $varpagiw
			EOD;
			$this->Cell(277,8,'','T',0,'T');
			$this->ln(2);
			$this->Write(0, $txt , '', 0, 'C', true, 0, false, false, 0);
			$this->Cell(50, 8, 'Impreso por: '.$user, 0, false, 'L', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 8, 'IP: '.$ip, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(117, 8, 'Fecha: '.$fecha, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 8, 'IDEAL.10 S.A.S', 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(58, 8, 'Pagina '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'R', 0, '', 0, false, 'T', 'M');
			
			
			
		}
	}
	$pdf = new MYPDF('L','mm','Letter', true, 'iso-8859-1', false);// create new PDF document
	$pdf->SetDocInfoUnicode (true); 
	// set document information
	$pdf->SetCreator(PDF_CREATOR);
	$pdf->SetAuthor('G&CSAS');
	$pdf->SetTitle('Certificados');
	$pdf->SetSubject('Certificado de Disponibilidad');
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
	// ---------------------------------------------------------
	$pdf->AddPage();


	$pdf->SetFillColor(245,245,245);
	$pdf->cell(0.2);
	$pdf->SetFont('helvetica','B',7);
	$pdf->cell(23,4,'Beneficiario: ','LT',0,'L',1);
	$pdf->SetFont('helvetica','',7);
	$ntercero = $_POST['ntercero'];
	$pdf->cell(90,4,''.substr(ucwords($ntercero),0,100),'T',0,'L',1);
	 
	$pdf->SetFont('helvetica','B',7);
	$pdf->cell(23,4,'C.C o NIT: ','T',0,'L',1);
	$pdf->SetFont('helvetica','',7);
	$pdf->cell(141,4,''.$_POST['tercero'],'TR',1,'L',1);
	
	$pdf->SetFont('helvetica','B',7);
	


	$pdf->cell(0.2);

	$concepto = ucfirst(strtolower($_POST['concepto']));
	$lineass = $pdf->getNumLines($concepto, 254);
	$alturadt=(4*$lineass);
	$pdf->MultiCell(23,$alturadt,'Detalle: ', 'LB', 'J', 0, 0, '', '', true, 0, false, true, $alturadt, 'T');
	$pdf->SetFont('helvetica','',8);
	$pdf->MultiCell(254,$alturadt,$concepto,'RB','L',false,1,'','',true,0,false,true,$alturadt,'T',false);

	//	$pdf->Cell(199,$altura,"CONCEPTO:  ".iconv($_SESSION["VERCARPDFINI"], $_SESSION["VERCARPDFFIN"]."//TRANSLIT",strtoupper($_POST['concepto'])),'LR','L',true,1,'','',true,0,false,true,$altura,'M',false);

	
	$pdf->SetFillColor(245,245,245);
	$pdf->SetFont('helvetica','B',7);
	$pdf->cell(0.2);
	$pdf->cell(23,4,'No CxP:','L',0,'L',1);
	$pdf->SetFont('helvetica','',7);
	$pdf->cell(90,4,''.$_POST['orden'],0,0,'L',1);
	$pdf->SetFont('helvetica','B',7);
	$pdf->cell(23,4,'Forma Pago:',0,0,'L',1);
	$pdf->SetFont('helvetica','',7);
	$pdf->cell(141,4,''.strtoupper($_POST['tipop']),'R',1,'L',1);
	$pdf->SetFillColor(255,255,255);
	$pdf->SetFont('helvetica','B',7);
	$pdf->cell(0.2);
	$pdf->cell(23,4,'Banco: ','L',0,'L',1);
	$pdf->SetFont('helvetica','',7);
	$pdf->cell(90,4,''.substr(strtoupper($_POST['nbanco']),0,80),0,0,'L',1);
	$pdf->SetFont('helvetica','B',7);
	$pdf->cell(23,4,'N Cta.:',0,0,'L',1);
	$pdf->SetFont('helvetica','',7);
	$pdf->cell(141,4,''.$_POST['tcta'].' '.$_POST['cb'],'R',1,'L',1);
	$pdf->SetFillColor(245,245,245);
	$pdf->SetFont('helvetica','B',7);
	$pdf->cell(0.2);
	$pdf->cell(23,4,'Cheque/Tranf.:','L',0,'L',1);
	$pdf->SetFont('helvetica','',7);
	$pdf->cell(254,4,''.$_POST['ntransfe'].$_POST['ncheque'],'R',1,'L',1);
	$pdf->SetFillColor(255,255,255);
	$pdf->SetFont('helvetica','B',7);
	$pdf->cell(0.2);
	$pdf->cell(23,4,'Valor Pago:','L',0,'L',1);
	$pdf->SetFont('helvetica','',7);
	$pdf->cell(90,4,'$'.number_format((float)($_POST['valororden'] ?? 0),2),0,0,'L',1);
	$pdf->SetFont('helvetica','B',7);
	$pdf->cell(23,4,'Retenciones: ',0,0,'L',1);
	$pdf->SetFont('helvetica','',7);
	$pdf->cell(141,4,'$'.number_format((float)($_POST['retenciones'] ?? 0),2),'R',1,'L',1);
	$pdf->SetFont('helvetica','B',7);
	
	$pdf->SetFillColor(245,245,245);
	$pdf->SetFont('helvetica','B',7);
	$pdf->cell(0.2);
	$pdf->cell(23,4,'Neto a Pagar:','L',0,'L',1);
	$pdf->SetFont('helvetica','',7);
	$pdf->cell(254,4,'$'.number_format((float)($_POST['valorpagar'] ?? 0),2),'R',1,'L',1);
	$pdf->SetFillColor(255,255,255);
	$pdf->SetFont('helvetica','B',7);
	$pdf->cell(0.2);
	$pdf->cell(23,4,'Son: ','LB',0,'L',1);
	$pdf->SetFont('helvetica','',7);
	$pdf->cell(254,4,''.strtoupper($_POST['letras']),'BR',0,'L',1);


	$pdf->ln(6);


	$y=$pdf->GetY();
	$pdf->SetY($y);
	/* $pdf->SetFillColor(222,222,222);
	$pdf->SetFont('helvetica','B',7);
	$pdf->Cell(0.1);
	$pdf->Cell(277,4,'RETENCIONES',0,0,'C',1); 
	$pdf->ln(5); */ 
	$y=$pdf->GetY();
	$pdf->SetFillColor(222,222,222);
	$pdf->SetFont('helvetica','B',7);
	$y=$pdf->GetY();
	$pdf->SetY($y);
	$pdf->Cell(30,4,'Nit',0,0,'C',1);
    $pdf->SetY($y);
    $pdf->Cell(31);
	$pdf->Cell(164,4,'Tercero',0,0,'C',1);
    $pdf->SetY($y);
    $pdf->Cell(196);
	$pdf->Cell(35,4,'CC',0,0,'C',1);
	$pdf->SetY($y);
	$pdf->Cell(232);
	$pdf->Cell(45,4,'Valor',0,0,'C',1);
	$pdf->SetFont('helvetica','',7);
	$cont=0;
	$pdf->ln(5);
	for($x=0;$x<count(is_array($_POST['decuentas'] ?? null) ? $_POST['decuentas'] : []);$x++)
	{
		if ($con%2==0){$pdf->SetFillColor(255,255,255);}
		else {$pdf->SetFillColor(245,245,245);}
		$pdf->Cell(31,4,''.$_POST['decuentas'][$x],'',0,'C',1);
        $pdf->Cell(165,4,''.$_POST['dencuentas'][$x],'',0,'L',1);
        $pdf->Cell(36,4,$_POST['deccs'][$x],'',0,'C',1);
		$pdf->Cell(45,4,'$'.number_format((float)($_POST['devalores'][$x] ?? 0),2),'0',1,'R',1);
		$con=$con+1;
	}

	preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'],$fecha);
	$fechaf = "$fecha[3]-$fecha[2]-$fecha[1]";
	$firmas = buscarfirmaspdf('2',$fechaf,$_POST['ntercero'],$_POST['tercero']);
    $pdf->ln(14);
	for($x=0;$x<count(is_array($firmas[0] ?? null) ? $firmas[0] : []);$x++)
	{
        $pdf->setFont('helvetica','B',7);
        $v = $pdf->gety();
        if($v>=180)
        {
            $pdf->AddPage();
            $pdf->ln(14);
            $v=$pdf->gety();
        }
        if (($x%2)==0) {
			if(isset($firmas[0][$x+1]))
			{
				$pdf->Line(40,$v,130,$v);	
				$pdf->Line(170,$v,260,$v);
				$v2=$pdf->gety();
				$pdf->Cell(150,3,''.$firmas[0][$x],0,1,'C',false,0,0,false,'T','C');
				$pdf->Cell(150,3,''.$firmas[1][$x],0,1,'C',false,0,0,false,'T','C');
				$pdf->SetY($v2);
				$pdf->Cell(410,3,''.$firmas[0][$x+1],0,1,'C',false,0,0,false,'T','C');
				$pdf->Cell(410,3,''.$firmas[1][$x+1],0,1,'C',false,0,0,false,'T','C');
				if(count(is_array($firmas[0] ?? null) ? $firmas[0] : []) > 2)
				{
					$pdf->ln(10);
				}
				
			}
			else
			{
				$v = $v + 5;
				$pdf->ln(5);
				
				$pdf->Line(105,$v,195,$v);
				$pdf->Cell(280,3,''.$firmas[0][$x],0,1,'C',false,0,0,false,'T','C');
				$pdf->Cell(280,3,''.$firmas[1][$x],0,0,'C',false,0,0,false,'T','C');
			}
			$v3 = $pdf->gety();
		}
		/* $pdf->SetY($v3);
		$pdf->SetFont('helvetica','',7); */
	}

	$pdf->Output();
?>  
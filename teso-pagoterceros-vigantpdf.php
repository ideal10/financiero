<?php
	require_once("tcpdf/tcpdf_include.php");
	require('comun.inc');
	require('funciones.inc');
	require('conversor.php');
	session_start();
	date_default_timezone_set("America/Bogota");
	$val = 0;
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	$codigo_dominio = $_SESSION['codigo_dominio'];

	if ($codigo_dominio) {
		$logo1 = "assets/img/logos/escudo".$codigo_dominio.".jpg";
		
	} else {
		$logo1 = 'imagenes/escudo.jpg';
	}
	class MYPDF extends TCPDF {
		public function Header() {
			global $logo1;
			$linkbd=conectar_v7();
			$linkbd -> set_charset("utf8");
			$sqlr="SELECT nit, razonsocial FROM configbasica WHERE estado='S'";
			$resp=mysqli_query($linkbd,$sqlr);
			while($row=$resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null){$nit=$row[0];$rs=strtoupper($row[1]);}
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
			$this->Cell(251,12,"COMPROBANTE OTROS EGRESOS",'T',0,'C'); 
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
			$this->Cell(30,5," NUMERO: ".$_POST['idcomp'],"L",0,'L');
			$this->SetY(13.5);
			$this->SetX(257);
			$this->Cell(35,6," FECHA: ".$_POST['fecha'],"L",0,'L');
			$this->SetY(18);
			$this->SetX(257);
			$this->Cell(35,5," VIGENCIA: ".$_POST['vigencia'],"L",0,'L');

			$this->SetFont('helvetica','B',8);
			$this->SetY(25);
			$sqlsumret = "SELECT * FROM tesopagotercerosvigant_retenciones WHERE id_egreso = '".$_POST['idcomp']."'";
			$ressumret = mysqli_query($linkbd,$sqlsumret);
			$valorret = 0;
			while($rowsumret = $ressumret instanceof \mysqli_result ? mysqli_fetch_row($ressumret) : null){
				$valorret = $valorret + $rowsumret[3];
			}
			$valorneto = $_POST['valorpagar'] - $valorret;
			$this->cell(248,8,'NETO A PAGAR: ',0,0,'R');
			$this->RoundedRect(257.5, 26 ,27, 6, 1,'');
			$this->cell(26,8,'$'.number_format((float) ($valorneto ?? 0),2),0,0,'R');
			}
		public function Footer() 
		{
			$linkbd=conectar_v7();
			$linkbd -> set_charset("utf8");
			$sqlr="SELECT direccion,telefono,web,email FROM configbasica WHERE estado='S'";
			$resp=mysqli_query($linkbd,$sqlr);
			while($row=$resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null)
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
	if (@file_exists(__DIR__.'/lang/spa.php')) 
	{
		require_once(__DIR__.'/lang/spa.php');
		$pdf->setLanguageArray($l);
	}
	// ---------------------------------------------------------
	$pdf->AddPage();
	$sqlsumret = "SELECT * FROM tesopagotercerosvigant_retenciones WHERE id_egreso = '".$_POST['idcomp']."'";
	$ressumret = mysqli_query($linkbd,$sqlsumret);
	$valorret = 0;
	while($rowsumret = $ressumret instanceof \mysqli_result ? mysqli_fetch_row($ressumret) : null){
		$valorret = $valorret + $rowsumret[3];
	}
	$pdf->SetFillColor(245,245,245);
	$pdf->cell(0.2);
	$pdf->SetFont('helvetica','B',7);
	$pdf->cell(23,4,'Beneficiario: ','LT',0,'L',1);
	$pdf->SetFont('helvetica','',7);
	$ntercero = $_POST['ntercero'];
	$pdf->cell(90,4,''.ucwords($ntercero),'T',0,'L',1);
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
	$meses=['','Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
	$pdf->cell(23,4,'Mes::','L',0,'L',1);
	$pdf->SetFont('helvetica','',7);
	$pdf->cell(90,4,''.$meses[$_POST['mes']],0,0,'L',1);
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
	$pdf->cell(90,4,'$'.number_format((float) ($_POST['valorpagar'] ?? 0),2),0,0,'L',1);
	$pdf->SetFont('helvetica','B',7);
	$pdf->cell(23,4,'Retenciones: ',0,0,'L',1);
	$pdf->SetFont('helvetica','',7);
	$pdf->cell(48,4,'$'.number_format((float) ($valorret ?? 0),2),0,0,'L',1);
	$pdf->SetFont('helvetica','B',7);
	$pdf->cell(16,4,'Iva: ',0,0,'L',1);
	$pdf->SetFont('helvetica','',7);
	$pdf->cell(77,4,'$'.number_format((float) ($_POST['iva'] ?? 0),2),'R',1,'L',1);
	$pdf->SetFillColor(245,245,245);
	$pdf->SetFont('helvetica','B',7);
	$pdf->cell(0.2);
	$pdf->cell(23,4,'Neto a Pagar:','L',0,'L',1);
	$pdf->SetFont('helvetica','',7);
	$valorneto = $_POST['valorpagar'] - $valorret;
	$pdf->cell(254,4,'$'.number_format((float) ($valorneto ?? 0),2),'R',1,'L',1);
	$pdf->SetFillColor(255,255,255);
	$pdf->SetFont('helvetica','B',7);
	$pdf->cell(0.2);
	$pdf->cell(23,4,'Son: ','LB',0,'L',1);
	$pdf->SetFont('helvetica','',7);
	$resultado = convertir($valorneto);
	$pdf->cell(254,4,''.strtoupper($resultado)." PESOS M/CTE",'BR',0,'L',1);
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
	$pdf->Cell(186,4,'Retenciones e Ingresos',0,0,'C',1);
	$pdf->SetY($y);
	$pdf->Cell(187);
	$pdf->Cell(90,4,'Valor',0,1,'C',1);
	$pdf->SetFont('helvetica','',7);
	$cont=0;
	for($x=0;$x<count((array) $_POST['ddescuentos']);$x++)
	{
		if ($con%2==0){$pdf->SetFillColor(255,255,255);}
		else {$pdf->SetFillColor(245,245,245);}
		$pdf->Cell(187,4,''.$_POST['dndescuentos'][$x],'',0,'L',1);
		$pdf->Cell(90,4,'$'.$_POST['dfvalores'][$x],'0',1,'R',1);
		$con=$con+1;
	}
	$pdf-> ln(1);
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	$sqlret = "SELECT * FROM tesopagotercerosvigant_retenciones WHERE id_egreso = '".$_POST['idcomp']."'";
	$resret = mysqli_query($linkbd,$sqlret);
	$cont = 0;
	$cont1 = 0;
	while($rowret = $resret instanceof \mysqli_result ? mysqli_fetch_row($resret) : null){
		if ($cont1 == 0){
			$y=$pdf->GetY();
			$pdf->SetFillColor(222,222,222);
			$pdf->SetFont('helvetica','B',7);
			$y=$pdf->GetY();
			$pdf->SetY($y);
			$pdf->Cell(20,4,'Código',0,0,'C',1);
			$pdf->SetY($y);
			$pdf->Cell(21);
			$pdf->Cell(165,4,'Retención',0,0,'C',1);
			$pdf->SetY($y);
			$pdf->Cell(187);
			$pdf->Cell(90,4,'Valor',0,1,'C',1);
			$pdf->SetFont('helvetica','',7);
		}
		
		if ($cont%2==0){$pdf->SetFillColor(255,255,255);}
		else {$pdf->SetFillColor(245,245,245);}
		$sqlnomret ="SELECT * FROM tesoretenciones WHERE id = $rowret[1]";
		$resnomret = mysqli_query($linkbd,$sqlnomret);
		$rownomdet =  $resnomret instanceof \mysqli_result ? mysqli_fetch_row($resnomret) : null;
		
		$pdf->Cell(21,4,$rownomdet[1],'',0,'C',1);
		$pdf->Cell(166,4,$rownomdet[2] ,'',0,'L',1);
		$pdf->Cell(90,4,'$'.number_format((float) ($rowret[3] ?? 0),2),'0',1,'R',1);
		$cont++;
		$cont1++;
	}
	$sqlr="select id_cargo,id_comprobante from pptofirmas where id_comprobante='11' and vigencia='".$_POST['vigencia']."'";
	$res=mysqli_query($linkbd,$sqlr);
	while($row=$res instanceof \mysqli_result ? mysqli_fetch_assoc($res) : null)
	{
		if($row["id_cargo"]=='0')
		{
			$_POST['ppto'][]=buscatercero($_POST['tercero']);
			$_POST['nomcargo'][]='BENEFICIARIO';
		}
		else
		{
			$sqlr1="select cedulanit,(select nombrecargo from planaccargos where codcargo='".$row["id_cargo"]."') from planestructura_terceros where codcargo='".$row["id_cargo"]."' and estado='S'";
			$res1=mysqli_query($linkbd,$sqlr1);
			$row1=$res1 instanceof \mysqli_result ? mysqli_fetch_row($res1) : null;
			$_POST['ppto'][]=buscar_empleado($row1[0]);
			$_POST['nomcargo'][]=$row1[1];
		}
	}

	$pdf->ln(14);
	$tamFirmas = count((array) $_POST['ppto']);
	for($x=0;$x<$tamFirmas;$x++)
	{
		$pdf->setFont('helvetica','B',7);
		if (($x%2)==0) {
			$v = $pdf->gety();
			if($v>=180)
			{
				$pdf->AddPage();
				$pdf->ln(14);
				$v=$pdf->gety();
			}
			if(isset($_POST['ppto'][$x+1]))
			{
				$pdf->Line(40,$v,130,$v);	
				$pdf->Line(170,$v,260,$v);
				$v2=$pdf->gety();
				$pdf->Cell(150,3,''.$_POST['ppto'][$x],0,1,'C',false,0,0,false,'T','C');
				$pdf->Cell(150,3,''.$_POST['nomcargo'][$x],0,1,'C',false,0,0,false,'T','C');
				$pdf->SetY($v2);
				$pdf->Cell(410,3,''.$_POST['ppto'][$x+1],0,1,'C',false,0,0,false,'T','C');
				$pdf->Cell(410,3,''.$_POST['nomcargo'][$x+1],0,1,'C',false,0,0,false,'T','C');
				if($tamFirmas > 2)
				{
					$pdf->ln(10);
				}

			}
			else
			{
				$v = $v + 5;
				$pdf->ln(5);

				$pdf->Line(105,$v,195,$v);
				$pdf->Cell(280,3,''.$_POST['ppto'][$x],0,1,'C',false,0,0,false,'T','C');
				$pdf->Cell(280,3,''.$_POST['nomcargo'][$x],0,0,'C',false,0,0,false,'T','C');
			}
			$v3 = $pdf->gety();
		}
		/* $pdf->SetY($v3);
		$pdf->SetFont('helvetica','',7); */
	}

	$pdf->Output();
?>
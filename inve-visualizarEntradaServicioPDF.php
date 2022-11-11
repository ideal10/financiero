<?php
	require_once("tcpdf/tcpdf_include.php");
	require('comun.inc');
	require "funciones.inc";
	require 'funcionesnomima.inc';
	session_start();
	class MYPDF extends TCPDF 
	{
		public function Header() 
		{
			$linkbd = conectar_v7();
			$linkbd -> set_charset("utf8");
			$sqlr = "SELECT * FROM configbasica WHERE estado='S'";
			$res = mysqli_query($linkbd,$sqlr);
			$row = mysqli_fetch_row($res);
			$nit = $row[0];
			$rs = $row[1];
			$sql1 = "SELECT nombredpto FROM danedpto WHERE danedpto = '$row[14]'";
			$res1 = mysqli_query($linkbd,$sql1);
			$row1 = mysqli_fetch_row($res1);
			$dept = $row1[0];
			$sql1 = "SELECT nom_mnpio FROM danemnpio WHERE danemnpio = '$row[15]' AND danedpto = '$row[14]'";
			$res1 = mysqli_query($linkbd,$sql1);
			$row1 = mysqli_fetch_row($res1);
			$mcipio = $row1[0];

			$sqlr = "SELECT codnovedad FROM hum_prenomina WHERE num_liq ='".$_POST['idcomp']."'";
			$res = mysqli_query($linkbd,$sqlr);
			$row=  mysqli_fetch_row($res);

			$sqlrcc = "SELECT T1.descripcion FROM hum_novedadespagos_cab AS T1 INNER JOIN hum_prenomina AS T2 ON T1.prenomina = T2.codigo WHERE num_liq = '".$_POST['idcomp']."'";
			$rowcc = mysqli_fetch_row(mysqli_query($linkbd,$sqlrcc));
			$descrip = $rowcc[0];
			$this->Image('imagenes/escudo.jpg', 22, 12, 25, 23.9, 'JPG', '', 'T', true, 300, '', false, false, 0, false, false, false);// 
			$this->SetFont('helvetica','B',7);
			$this->SetY(10);
			//$this->RoundedRect(10, 10, 199, 31, 2,'' );
		
			
			$this->SetY(10);
			$this->SetX(58);
			$this->SetFont('helvetica','B',12);
			$this->Cell(142,5,"REPUBLICA DE COLOMBIA",0,2,'C',0,'',0);
			$this->Cell(142,5,"DEPARTAMENTO DEL $dept",0,2,'C',0,'',0);
			//$this->Cell(142,5,"MUNICIPIO DE $mcipio",0,2,'C',0,'',0);
			$this->Cell(142,5,strtoupper($rs),0,2,'C',0,'',0);
			$this->Cell(142,5,"NIT. $nit",0,2,'C',0,'',0);
			$this->Line(20,40,200,40);
		}
		public function Footer() 
		{
			$linkbd = conectar_v7();
			$linkbd -> set_charset("utf8");
			$sql1="SELECT lema FROM interfaz01 ";
			$res1 = mysqli_query($linkbd,$sql1);
			$row1 = mysqli_fetch_row($res1);
			$lema = $row1[0];

			$sqlr = "SELECT direccion,telefono,web,email FROM configbasica WHERE estado='S'";
			$resp = mysqli_query($linkbd,$sqlr);
			$row = mysqli_fetch_row($resp);
			$direcc = $row[0];
			$telefonos = $row[1];
			$dirweb = $row[3];
			$coemail = $row[2];
			if($direcc!=''){$vardirec="Dirección: $direcc, ";}
			else {$vardirec="";}
			if($telefonos!=''){$vartelef="Telefonos: $telefonos";}
			else{$vartelef="";}
			if($dirweb!=''){$varemail="Email: $dirweb, ";}
			else {$varemail="";}
			if($coemail!=''){$varpagiw="Pagina Web: $coemail";}
			else{$varpagiw="";}
			//$this->SetY(-16);
			$this->SetFont('helvetica', 'I', 8);
			$txt = <<<EOD
$lema
$vardirec $vartelef
$varemail $varpagiw
EOD;
			$this->Write(0, $txt, '', 0, 'C', true, 0, false, false, 0);
			$this->Cell(0, 4, 'Page '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
			
		}
	}

	$pdf = new MYPDF('P','mm','Letter', true, 'UTF-8', false);// create new PDF document
	$pdf->SetDocInfoUnicode (true); 
	// set document information
	$pdf->SetCreator(PDF_CREATOR);
	$pdf->SetAuthor('G&CSAS');
	$pdf->SetTitle('Certificados');
	$pdf->SetSubject('Certificado de Disponibilidad');
	$pdf->SetKeywords('TCPDF, PDF, example, test, guide');
	$pdf->SetMargins(10, 45, 10);// set margins
	$pdf->SetHeaderMargin(45);// set margins
	$pdf->SetFooterMargin(20);// set margins
	$pdf->SetAutoPageBreak(TRUE, 20);// set auto page breaks
	// set some language-dependent strings (optional)
	if (@file_exists(dirname(__FILE__).'/lang/spa.php')) 
	{
		require_once(dirname(__FILE__).'/lang/spa.php');
		$pdf->setLanguageArray($l);
	}
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	// ---------------------------------------------------------
	$pdf->AddPage();

	//Información entrada servicio
	$consecutivo = $_POST['consecutivo'];
	$sql1 = "SELECT fecha, user FROM  alm_entrada_servicio_cab WHERE consecutivo = '$consecutivo'";
	$res1 = mysqli_query($linkbd,$sql1);
	$row1 = mysqli_fetch_row($res1);
	$dia1 = date('d',strtotime($row1[0]));
	$dmes1 = date('m',strtotime($row1[0]));
	$dmesl1 = mesletras((int)$dmes1);
	$ano1 = date('Y',strtotime($row1[0]));

	
	$descripcion1 = $_POST['descripcion'];
	$descripcion1a = $_POST['descripcion'];
	
	//Información RP
	$fechadiv = explode('-', $_POST['fechaRP']);
	$vigenciarp = $fechadiv[0];
	$idrp = $_POST['rp'];
	$sql1 = "SELECT tercero, detalle, supervisor FROM  ccpetrp WHERE vigencia = '$vigenciarp' AND consvigencia='$idrp'";
	$res1 = mysqli_query($linkbd,$sql1);
	$row1 = mysqli_fetch_row($res1);

	$fulanito1 = buscatercero($row1[2]);;
	$documento1 = $row1[2];
	$fulanito2 = buscatercero($row1[0]);
	$documento2 = number_format($row1[0],0,',','.');
	$descripcion2 = $row1[1];

	$sql1 = "SELECT nombrecargo FROM  planaccargos AS T1 INNER JOIN planestructura_terceros AS T2 ON T1.codcargo = T2.codcargo WHERE T2.cedulanit = '$documento1' AND T1.estado = 'S'";
	$res1 = mysqli_query($linkbd,$sql1);
	$row1 = mysqli_fetch_row($res1);
	$cargof1 = $row1[0];

	$chachara = "Yo, $fulanito1 como $cargof1 y SUPERVISOR del $descripcion1, por medio del presente documento hago constar que $fulanito2, identificada con la Cédular de Ciudadanía N° $documento2 CUMPLIÓ a cabalidad con lo estipulado en el $descripcion1 con Objeto $descripcion2 de la siguiente manera:";
	$html = "<h1 style=\"text-align:center;\">ACTA DE RECIBO</h1><p></p>
	<table>
		<tr>
			<td  style=\"width: 5%;\"></td>
			<td  style=\"width: 95%; font-size:12px; font-weight:normal; text-align: justify; text-justify: inter-word; \"><label>Yo, </label><label style=\"font-weight:bold;\">$fulanito1</label><label> como </label><label style=\"font-weight:bold;\">$cargof1</label><label> y SUPERVISOR del </label><label style=\"text-transform:lowercase\">$descripcion1</label><label>, por medio del presente documento hago constar que </label><label style=\"font-weight:bold;\">$fulanito2</label><label>, identificada con la Cédular de Ciudadanía N° $documento2 CUMPLIÓ a cabalidad con lo estipulado en el </label><label style=\"font-weight:bold;\">$descripcion1</label><label> con Objeto  </label><label style=\"font-weight:bold;\">$descripcion2</label><label> de la siguiente manera:</label>
			</td>
		</tr>
	</table>";
	$pdf->writeHTML($html, true, false, true, false,'');
	$pdf->ln(4);
	$pdf->SetX(19);
	$pdf->SetFont('helvetica','B',10);
	$pdf->Cell(30,5,"Código",1,0,'C',0,'',0);
	$pdf->Cell(90,5,"Nombre",1,0,'C',0,'',0);
	$pdf->Cell(20,5,"Cantidad",1,0,'C',0,'',0);
	$pdf->Cell(41,5,"Valor",1,1,'C',0,'',0);
	$pdf->SetFont('helvetica','',10);
	$sql1 = "SELECT cod_articulo, nom_articulo, cantidad, valor FROM alm_entrada_servicio_articulos WHERE consecutivo = '$consecutivo'";
	$res1 = mysqli_query($linkbd,$sql1);
	while($row1 = mysqli_fetch_row($res1)){
		$altura = 5;
		$altini = 6;
		$ancini = 25;
		$altaux = 0;
		$colst01 = strlen($row1[1]);
		if($colst01 > $ancini){
			$cant_espacios = $colst01/$ancini;
			$rendondear = ceil($cant_espacios);
			$altaux = $altini * $rendondear;
		}
		if($altaux > $altura){
			$altura=$altaux;
		}
		if ($concolor == 0){
			$pdf->SetFillColor(200,200,200);
			$concolor=1;
		}else{
			$pdf->SetFillColor(255,255,255);
			$concolor=0;
		}
		$v = $pdf->gety();
		if($v >= 270){ 
			$pdf->AddPage();
		}
		$pdf->SetX(19);
		$pdf->Cell(30,$altura,$row1[0],1,0,'C',1,'',0);
		$pdf->MultiCell(90,$altura,$row1[1],1,'L',true,0,'','',true,4,false,true,$altura);
		$pdf->Cell(20,$altura,$row1[2],1,0,'C',1,'',0);
		$pdf->Cell(41,$altura, "$".number_format($row1[3],0,',','.').' ',1,1,'R',1,'',0);
	}
	$pdf->ln(10);
	$pdf->SetFont('helvetica','',12);
	$pdf->SetX(19);
	if($dia1 == '01' || $dia1 == '1'){
		$rete = "el primer día";
	}else{
		$rete = "a los ".$dia1." días";
	}
	$pdf->Cell(149,5,"Lo anterior se firma $rete del mes de $dmesl1 de $ano1",0,1,'L',0,'',0);
	$pdf->ln(24);
	$pdf->SetX(19);
	$pdf->SetFont('helvetica','',12);
	$pdf->Cell(30,5,"QUIEN RECIBE",0,0,'L',0,'',0);
	$pdf->SetX(110);
	$pdf->Cell(30,5,"QUIEN ENTREGA",0,0,'L',0,'',0);

	$pdf->ln(25);
	$pdf->SetX(19);
	$pdf->SetFont('helvetica','B',12);
	$pdf->Cell(80,5,$fulanito1,'T',0,'L',0,'',0);
	$pdf->SetX(110);
	$pdf->Cell(80,5,$fulanito2,'T',1,'L',0,'',0);
	$pdf->SetFont('helvetica','',11);
	$pdf->SetX(19);
	$pdf->Cell(30,5,$cargof1,0,0,'L',0,'',0);
	$pdf->SetX(110);
	$pdf->Cell(30,5,$documento2,0,1,'L',0,'',0);
	
	$pdf->Output('solicitudcdp.pdf', 'I');
?>



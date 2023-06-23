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
			$consecutivo = $_POST['consecutivo'];
			$this->Image('imagenes/escudo.jpg', 25, 12, 25, 23.9, 'JPG', '', 'T', true, 300, '', false, false, 0, false, false, false);// Logo
			$this->SetFont('helvetica','B',8);
			$this->SetY(10);
			$this->RoundedRect(15, 10, 186, 31, 1,'' );
			$this->Cell(0.1);
			$this->Cell(50,31,'','R',0,'L'); 
			$this->SetY(11);
			$this->SetX(60);
			$this->SetFont('helvetica','B',12);
			$this->Cell(141,12,strtoupper($rs),0,0,'C'); 
			$this->SetFont('helvetica','B',8);
			$this->SetY(18);
			$this->SetX(60);
			$this->SetFont('helvetica','B',11);
			$this->Cell(141,10,"$nit",0,0,'C');
			$this->SetFont('helvetica','B',14);
			$this->SetY(27);
			$this->SetX(60);
			$descrip="ACTA DE RECIBO N° $consecutivo";
			$numerapagina = $this->getAliasNumPage().'/'.$this->getAliasNbPages();
			$this->Cell(141,9,"$descrip",'T',1,'C');
			$this->SetFont('helvetica', 'B', 9);
			$this->SetX(68);
			$this->Cell(141, 5, "Página ".$numerapagina  , 0, 0, 'C');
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
		}
	}
	$pdf = new MYPDF('P','mm','LETTER', true, 'UTF-8', false);// create new PDF document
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

	$sql2 = "SELECT cod_articulo FROM alm_entrada_servicio_articulos WHERE consecutivo = '$consecutivo'";
	$res2 = mysqli_query($linkbd,$sql2);
	$totalarticulos = mysqli_num_rows($res2);

	if($totalarticulos > 0){
		$infoadicional = '<label> de la siguiente manera:</label>';
	}else{
		$infoadicional = '';
	}
	$pdf->ln(6);
	$html = "
	<table>
		<tr>
			<td  style=\"width: 5%;\"></td>
			<td  style=\"width: 95%; font-size:12px; font-weight:normal; text-align: justify; text-justify: inter-word; \"><label>Yo, </label><label style=\"font-weight:bold;\">$fulanito1</label><label> como </label><label style=\"font-weight:bold;\">$cargof1</label><label> y SUPERVISOR del </label><label style=\"text-transform:lowercase\">$descripcion1</label><label>, por medio del presente documento hago constar que </label><label style=\"font-weight:bold;\">$fulanito2</label><label>, identificada con la cédula de Ciudadanía N° $documento2 CUMPLIÓ a cabalidad con lo estipulado en el </label><label style=\"font-weight:bold;\">$descripcion1</label><label> con Objeto  </label><label style=\"font-weight:bold;\">$descripcion2</label>$infoadicional
			</td>
		</tr>
	</table>";
	$pdf->writeHTML($html, true, false, true, false,'');
	if($totalarticulos > 0){
		$pdf->ln(4);
		$pdf->SetX(19);
		$pdf->SetFont('helvetica','B',10);
		$pdf->Cell(30,5,"Código",1,0,'C',0,'',0);
		$pdf->Cell(90,5,"Nombre",1,0,'C',0,'',0);
		$pdf->Cell(20,5,"Cantidad",1,0,'C',0,'',0);
		$pdf->Cell(41,5,"Valor",1,1,'C',0,'',0);
		$pdf->SetFont('helvetica','',10);
		$pdf->SetAutoPageBreak(false); // Deshabilitar el salto automático de página
		$pdf->SetY(20); // Establecer la posición inicial del cursor vertical en la página

		$sql1 = "SELECT cod_articulo, nom_articulo, cantidad, valor FROM alm_entrada_servicio_articulos WHERE consecutivo = '$consecutivo' ORDER BY CONVERT(cod_articulo, INT)";
		$res1 = mysqli_query($linkbd, $sql1);

		$alturaInicial = 5;
		$altura = $alturaInicial;

		while ($row1 = mysqli_fetch_row($res1)) {
		$altini = 6;
		$ancini = 25;
		$altaux = 0;
		$colst01 = strlen($row1[1]);

		if ($colst01 > $ancini) {
			$cant_espacios = $colst01 / $ancini;
			$rendondear = ceil($cant_espacios);
			$altaux = $altini * $rendondear;
		}

		if ($altaux > $altura) {
			$altura = $altaux;
		}

		if ($concolor == 0) {
			$pdf->SetFillColor(200, 200, 200);
			$concolor = 1;
		} else {
			$pdf->SetFillColor(255, 255, 255);
			$concolor = 0;
		}

		$v = $pdf->GetY();
		if ($v + $altura > 270) {
			// Agregar nueva página y establecer la posición inicial
			$pdf->AddPage();
			$pdf->SetY(20);
			$altura = $alturaInicial;
		}

		$pdf->SetX(19);
		$pdf->Cell(30, $altura, $row1[0], 1, 0, 'C', 1, '', 0);

		// Calcular la cantidad de texto que cabe en la celda actual de la página
		$availableWidth = 90; // Ancho disponible para la celda de descripción
		$cellHeight = $altura;
		$textToFit = $row1[1];
		$pdf->SetX(49);
		$pdf->SetFont('Helvetica', '', 10);
		
		// Verificar si el texto cabe en la celda actual
		if ($pdf->GetStringWidth($textToFit) > $availableWidth) {
			// Paginación manual
			$textLines = $pdf->MultiCell($availableWidth, $cellHeight, $textToFit, 0, 'L', false, 1);
			
			$remainingText = '';
			$textLinesCount = count($textLines);
			
			if ($textLinesCount > 1) {
				// Obtener el texto restante que no cupo en la primera página
				$remainingText = $textLines[$textLinesCount - 1];
				unset($textLines[$textLinesCount - 1]);
				
				// Imprimir las líneas de texto en la celda actual de la página
				foreach ($textLines as $line) {
					$pdf->SetX(49);
					$pdf->Cell($availableWidth, $altura, $line, 1, 0, 'L', true);
					$pdf->Ln();
				}
				
				// Agregar nueva página y establecer la posición inicial
				$pdf->AddPage();
				$pdf->SetY(20);
				$altura = $alturaInicial;
				
				$pdf->SetX(49);
				$pdf->SetFont('Helvetica', '', 10);
				$pdf->Cell($availableWidth, $altura, $remainingText, 1, 0, 'L', true);
			} else {
				// El texto completo no cupo en la primera página, se imprimirá en la siguiente página
				$pdf->Cell($availableWidth, $altura, $textToFit, 1, 0, 'L', true);
			}
		} else {
			// El texto cabe en la celda actual, se imprime normalmente
			$pdf->Cell($availableWidth, $altura, $textToFit, 1, 0, 'L', true);
		}

		$pdf->Cell(20, $altura, $row1[2], 1, 0, 'C', 1, '', 0);
		$pdf->Cell(41, $altura, "$" . number_format($row1[3], 0, ',', '.') . ' ', 1, 1, 'R', 1, '', 0);
		}

	}
	$pdf->ln(10);
	$v = $pdf->gety();
	if($v >= 251){ 
		$pdf->AddPage();
	}
	$pdf->SetFont('helvetica','',12);
	$pdf->SetX(19);
	if($dia1 == '01' || $dia1 == '1'){
		$rete = "el primer día";
	}else{
		$rete = "a los ".$dia1." días";
	}
	$pdf->Cell(149,5,"Lo anterior se firma $rete del mes de $dmesl1 de $ano1",0,1,'L',0,'',0);
	$pdf->ln(12);
	$pdf->SetX(19);
	$pdf->SetFont('helvetica','',12);
	$pdf->Cell(80,5,"QUIEN RECIBE",0,0,'C',0,'',0);
	$pdf->SetX(110);
	$pdf->Cell(80,5,"QUIEN ENTREGA",0,0,'C',0,'',0);
	$pdf->ln(20);
	$pdf->SetX(19);
	$pdf->SetFont('helvetica','B',12);
	$pdf->Cell(80,5,$fulanito1,'T',0,'C',0,'',0);
	$pdf->SetX(110);
	$pdf->Cell(80,5,$fulanito2,'T',2,'C',0,'',0);
	$pdf->SetFont('helvetica','',11);
	$pdf->SetX(19);
	$pdf->Cell(80,5,$cargof1,0,0,'C',0,'',0);
	$pdf->SetX(110);
	$pdf->Cell(80,5,$documento2,0,1,'C',0,'',0);
	if($totalarticulos > 0){
		$sqlr="SELECT funcionario, nomcargo FROM firmaspdf_det WHERE idfirmas='6' AND estado ='S'";
		$res=mysqli_query($linkbd,$sqlr);
		$row=mysqli_fetch_row($res);
		$fulanito3 = $row[0];
		$cargof3 = $row[1];
		$pdf->ln(12);
		$v = $pdf->gety();
		if($v>=251){ 
			$pdf->AddPage();
			$pdf->ln(20);
			$v=$pdf->gety();
		}
		$pdf->SetFont('helvetica','',12);
		$pdf->Cell(190,5,"QUIEN CERTIFICA",0,0,'C',0,'',0);
		$pdf->ln(20);
		$v = $pdf->gety();
		$pdf->Line(50,$v,160,$v);
		
		$pdf->SetFont('helvetica','B',12);
		$pdf->Cell(190,4,$fulanito3,0,1,'C',false,0,0,false,'T','C');
		$pdf->SetFont('helvetica','',11);
		$pdf->Cell(190,4,$cargof3,0,0,'C',false,0,0,false,'T','C');
	}


	$pdf->Output('Acta de Recibo.pdf', 'I');
?>



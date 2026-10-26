<?php
	require_once("tcpdf2/tcpdf_include.php");
	require('comun.inc');
	require"funciones.inc";
	if (session_status() === PHP_SESSION_NONE) { session_start(); }
	class MYPDF extends TCPDF 
	{
		public function Header() {}
		public function Footer() {}
	}
	$pdf = new MYPDF('P','mm','Letter', true, 'iso-8859-1', false);// create new PDF document
	$pdf->SetDocInfoUnicode (true); 
	// set document information
	$pdf->SetCreator(PDF_CREATOR);
	$pdf->SetAuthor('G&CSAS');
	$pdf->SetTitle('Factura');
	$pdf->SetSubject('Factura');
	$pdf->SetKeywords('');
	$pdf->SetMargins(0, 0, 0);// set margins
	$pdf->SetHeaderMargin(0);// set margins
	$pdf->SetFooterMargin(0);// set margins
	$pdf->SetAutoPageBreak(TRUE, 0);// set auto page breaks
	// set some language-dependent strings (optional)
	if (@file_exists(dirname(__FILE__).'/lang/spa.php')) 
	{
		require_once(dirname(__FILE__).'/lang/spa.php');
		$pdf->setLanguageArray($l);
	}
	// ---------------------------------------------------------
	$pdf->AddPage();
	$style = array(
		'position' => '',
		'align' => 'C',
		'stretch' => false,
		'fitwidth' => true,
		'cellfitalign' => '',
		'border' => false,
		'hpadding' => 'auto',
		'vpadding' => 'auto',
		'fgcolor' => array(0,0,0),
		'bgcolor' => false, //array(255,255,255),
		'text' => false,
		'font' => 'helvetica',
		'fontsize' => 8,
		'stretchtext' => 1);
	$mxcor=0;//margen de correccion horizontal
	$mycor=1.5;//margen de correccion veritcal
	$linkbd=conectar_bd();
	$sqlr="SELECT diasplazo,observacion FROM servparametros";
	$row =mysql_fetch_row(mysql_query($sqlr,$linkbd));
	$diaplazo=$row[0];
	$observaciones=$row[1];
	preg_match("/([0-9]{2,4})-([0-9]{1,2})-([0-9]{1,2})/", $_POST['fecha'] ?? "", $fecha);
	$fechaimp=mktime(0,0,0,$fecha[2],$fecha[3],$fecha[1]);
	$fechapagop=$fechaimp+($diaplazo*24*60*60);
	$nfactura=$_POST['idfactura'];
	$totalpago=$_POST['totalrec'];
	$estadofac=$_POST['estadofac'];
	$ruta=$_POST['rutafa'];
	$cedcatastral=$_POST['codcat'];
	$codsuscriptor=$_POST['codusu'];
	$ciclo=$_POST['cortefac'];
	$nomsuscriptor=$_POST['nomusu'];
	$direccion=$_POST['direcc'];
	$barrio=$_POST['barriofa'];
	$uso=strtoupper($_POST['usofac']);
	$estrato=$_POST['estfac'];
	$nmedidor="";
	$vmes=$_POST['mesini'];
	$vmesf=$_POST['mesfin'];
	$lecactual="";//Ingresar Lectura Actual
	$lecanterior="";//Ingresar Lectura Anteriror
	$consumo=$lecactual-$lecanterior;//Ingresar El Consumo
	$justificacion="";//Ingresar La Justificacion
	$u6consumo1="";//Ultimo Seis consumos, Consumo 1
	$u6consumo2="";//Ultimo Seis consumos, Consumo 2
	$u6consumo3="";//Ultimo Seis consumos, Consumo 3
	$u6consumo4="";//Ultimo Seis consumos, Consumo 4
	$u6consumo5="";//Ultimo Seis consumos, Consumo 5
	$u6consumo6="";//Ultimo Seis consumos, Consumo 6
	$promediocom=(($u6consumo1+$u6consumo2+$u6consumo3+$u6consumo4+$u6consumo5+$u6consumo6)/6);
	$pageen="CAJA";//PAGUESE EN 
	$fecimpresion=date('d-m-Y',strtotime($_POST['fecha']));//Ingresar Fecha de Impresion
	$fecpagoopt=date("d-m-Y",$fechapagop);//Ingresar Fecha de Pago Oportuno
	$pagorecargo=date("d-m-Y",$fechapagop);//Ingresar Pago con Recargo
	$sumafactura=$_POST['totaltarifa'];
	$sumasubsidios=$_POST['totalsub'];
	$totaldeudant=$_POST['totalsald'];
	$totalsobrecos=$_POST['totalcontr'];
	//echo "$sumafactura-$sumasubsidios+$totaldeudant+$totalsobrecos";
	//$totalpagor=$sumafactura-$sumasubsidios+$totaldeudant+$totalsobrecos;//Ingresar Total a Pagar con Recargo
	$totalpagor=$_POST['totalrec'];
	$sqlr="SELECT codigo,codini,cuenta,tipocuenta,codbanco,cheques FROM codigosbarras WHERE estado='S' AND tipo='03'";
	$res=mysql_query($sqlr,$linkbd);
	$row=mysql_fetch_row($res);
	$ncuenta=$row[2];
	$tipocuenta=$row[3];
	$sqlrb="SELECT nombre FROM  hum_bancosfun WHERE codigo=$row[4]";
	$resb=mysql_query($sqlrb,$linkbd);
	$rowb=mysql_fetch_row($resb);
	$nombanco=$rowb[0];
	$cod00=$row[1];
	if($row[0]!='' || $row[0]!= NULL){$cod01=$row[0];/*codigo GS1 Asignado*/}
	else {$cod01='0000000000000';/*codigo sin asignar*/}
	$cod01="7709998328310";	//codigo GS1 Asignado
	$cod02=str_pad($nfactura,10,"0", STR_PAD_LEFT);//Numero Liquidacion	
	$cod03=str_pad($totalpago,10,"0", STR_PAD_LEFT);//total a pagar
	$cod04=date("Ymd",$fechapagop);//fecha limite
	$codtotn="($cod00)$cod01(8020)$cod02(3900)$cod03(96)$cod04";
	$codtot=chr(241)."$cod00".$cod01."8020".$cod02.chr(241)."3900".$cod03.chr(241)."96".$cod04.chr(241);
	
	//***************Bloque Informacion Inicial********************
	//ingresar Numero factura
	$pdf->SetFont('helvetica', '', 10);
	$y=$pdf->GetY();
	$y=$y+1;	
	$pdf->SetY($y+6.1+$mycor);
    $pdf->Cell(164+$mxcor);
	$pdf->Cell(30,0,str_pad($nfactura,10,"0", STR_PAD_LEFT),0,0,'R',FALSE);
	$pdf->write1DBarcode(''.$codtot, 'C128', 106, ''.$y+13,94, 18,  0.25, $style, 'N');
	$pdf->SetFont('helvetica', '', 7);
	$pdf->SetY($y+29.1+$mycor);
    $pdf->Cell(106+$mxcor);
	$pdf->Cell(95.5,0,$codtotn,0,0,'C',FALSE);
	$pdf->SetFont('helvetica', '', 10);
	//***estado fac
	switch ($estadofac) 
	{
		case 'S': 	$estexto='';break;
		case 'P':	$estexto='PAGO';break;
		case 'V':	$estexto='VENCIDA';break;
		case 'L':	$estexto='LIQUIDADA SIN FACTURAR';break;
	}
	$pdf->SetY($y+6.1+$mycor);
    $pdf->Cell(104+$mxcor);
	$pdf->Cell(30,0,''.$estexto,0,0,'R',FALSE);
	//ingresar La Ruta
	$pdf->SetY($y+40+$mycor);
    $pdf->Cell(36+$mxcor);
	$pdf->Cell(21.5,0,$ruta,0,0,'C',FALSE);
	//ingresar El Codigo Catastral
	$pdf->Cell(0.1);
	$pdf->Cell(37,0,$cedcatastral,0,0,'C',FALSE);	
	//ingresar El Codigo del Suscriptor
	$pdf->Cell(0.1);
	$pdf->Cell(36,0,$codsuscriptor,0,0,'C',FALSE);
	//ingresar El Ciclo
	$pdf->Cell(0.1);
	$pdf->Cell(19.5,0,$ciclo,0,0,'C',FALSE);
	//***************Bloque Informacion General********************
	//ingresar El Nombre del Suscriptor
	$pdf->SetFont('helvetica', '', 7);
	$pdf->SetY($y+53.5+$mycor);
	$pdf->Cell(17+$mxcor);
	$pdf->Cell(62,0,$nomsuscriptor,0,0,'L',FALSE);
	//ingresar La Direccion
	$pdf->SetY($y+60+$mycor);
	$pdf->Cell(17+$mxcor);
	$pdf->Cell(62,0,substr($direccion,0,28),0,0,'L',FALSE);
	//ingresar El Barrio
	$pdf->SetY($y+67+$mycor);
	$pdf->Cell(17+$mxcor);
	$pdf->Cell(62,0,substr($barrio,0,28),0,0,'L',FALSE);
	//ingresar El Uso
	$pdf->SetY($y+74+$mycor);
	$pdf->Cell(17+$mxcor);
	$pdf->Cell(40,0,substr($uso,0,21),0,0,'L',FALSE);
	//ingresar El Estrato
	$pdf->Cell(1);
	$pdf->Cell(20,0,$estrato,0,0,'L',FALSE);
	//ingresar El Numero de Medidor
	$pdf->SetY($y+80+$mycor);
	$pdf->Cell(17+$mxcor);
	$pdf->Cell(62,0,$nmedidor,0,0,'L',FALSE);
	//***************Bloque Periodo Facturado********************
	//Ingresar Fecha Inicial Periodo Facturado
	$pdf->SetFont('helvetica', '', 10);
	$pdf->SetY($y+52+$mycor);
	$pdf->Cell(81+$mxcor);
	$pdf->Cell(37,0,"$vmes - $_POST[vigenciafac]",0,0,'C',FALSE);
	//Ingresar Fecha Final Periodo Facturado
	$pdf->Cell(1);
	$pdf->Cell(37,0,"$vmesf - $_POST[vigenciafac]",0,0,'C',FALSE);
	//Ingresar Lectura Actual
	$pdf->SetFont('helvetica', '', 8);
	$pdf->SetY($y+61.5+$mycor);
	$pdf->Cell(78+$mxcor);
	$pdf->Cell(17,0,$lecactual,0,0,'R',FALSE);
	//Ingresar Lectura Anterior
	$pdf->Cell(1);
	$pdf->Cell(16.5,0,$lecanterior,0,0,'R',FALSE);
	//Ingresar El Consumo
	$pdf->Cell(1);
	$pdf->Cell(20,0,$consumo,0,0,'R',FALSE);
	//Ingresar La Justificacion
	$pdf->Cell(0.1);
	$pdf->Cell(18,0,$justificacion,0,0,'L',FALSE);
	//Ultimo Seis Consumos, Ingresar Consumo 1
	$pdf->SetY($y+68.5+$mycor);
	$pdf->Cell(79+$mxcor);
	$pdf->Cell(12.5,0,$u6consumo1,0,0,'R',FALSE);
	//Ultimo Seis Consumos, Ingresar Consumo 2
	$pdf->Cell(1);
	$pdf->Cell(9.5,0,$u6consumo2,0,0,'R',FALSE);	
	//Ultimo Seis Consumos, Ingresar Consumo 3
	$pdf->Cell(1);
	$pdf->Cell(7.5,0,$u6consumo3,0,0,'R',FALSE);		
	//Ultimo Seis Consumos, Ingresar Consumo 4
	$pdf->Cell(1);
	$pdf->Cell(9,0,$u6consumo4,0,0,'R',FALSE);
	//Ultimo Seis Consumos, Ingresar Consumo 5
	$pdf->Cell(1);
	$pdf->Cell(9,0,$u6consumo5,0,0,'R',FALSE);
	//Ultimo Seis Consumos, Ingresar Consumo 6
	$pdf->Cell(1);
	$pdf->Cell(8.5,0,$u6consumo6,0,0,'R',FALSE);
	//Ultimo Seis Consumos, Ingresar promedio
	$pdf->Cell(1);
	$pdf->Cell(11,0,$promediocom,0,0,'R',FALSE);	
	//***************Bloque Informacion Otros Cobros  ********************
	$pdf->SetFont('helvetica', '', 8);
	$con=0;
	$saltoy=1;
	//otros cobros
	$totalsubsidios=$totalotros=0;
	for($con=0;$con<count(is_array($_POST['varcodigos'] ?? null) ? $_POST['varcodigos'] : []);$con++)
	{	
		$pdf->SetY($y+115+$mycor+$saltoy);
		$pdf->Cell(17+$mxcor);
		$pdf->Cell(14,0,"".$_POST['varcodigos'][$con],0,0,'L',false,0,0,false,'T','C');
		$pdf->Cell(42,0,$_POST['varconceptos'][$con],0,0,'L',false,0,0,false,'T','C');
		$pdf->Cell(19,0,number_format((float)($_POST['vartarifas'][$con] ?? 0),0,".",","),0,0,'R',false,0,0,false,'T','C');
		$pdf->Cell(19,0,number_format((float)($_POST['varsubsidios'][$con] ?? 0),0,".",","),0,0,'R',false,0,0,false,'T','C');
		$pdf->Cell(19,0,number_format((float)($_POST['varcontribuciones'][$con] ?? 0),0,".",","),0,0,'R',false,0,0,false,'T','C');
		$pdf->Cell(19,0,number_format((float)($_POST['varvaloresreales'][$con] ?? 0),0,".",","),0,0,'R',false,0,0,false,'T','C');
		$totalsubsidios+=$_POST['varsubsidios'][$con];
		$totalotros+=$_POST['varcontribuciones'][$con];
		$saltoy=$saltoy+3.5;
		switch ($_POST['varcodigos'][$con]) 
		{
			case "01": $totalacueducto=$_POST['vartarifas'][$con];break;
			case "02": $totalalcanta=$_POST['vartarifas'][$con];break;
			case "03": $totalaseo=$_POST['vartarifas'][$con];break;
		}
	}  
	//if($intereses>0){$totalotros=$intereses;}
	$totalmes=($totalacueducto+$totalalcanta+$totalaseo+$totalotros-$totalsubsidios+$totalsobrecos);
	if($totalpago==0){$intereses=0;}
	else {$intereses=$totalpago-$totalmes-$totaldeudant;}
	$pdf->SetFont('helvetica', '', 10);
	$pdf->SetY($y+138+$mycor);
	$pdf->Cell(58+$mxcor);
	$pdf->Cell(30,0,"$".number_format((float)($totalpago ?? 0),0,".",","),0,0,'L',FALSE);
	$pdf->Cell(22);
	$pdf->Cell(19.5,0,$pageen,0,0,'L',FALSE);
	//***************Bloque Informacion Resumen Factura  ********************
	$mycor+=8;
	//ingresar Datos Acueducto
	$pdf->SetY($y+98+$mycor);
	$pdf->Cell(160+$mxcor);
	$pdf->Cell(37.5,0,'$'.number_format((float)($totalacueducto ?? 0),0,".",","),0,0,'R',FALSE);
	//ingresar Datos Alcantarillado
	$pdf->SetY($y+105+$mycor);
	$pdf->Cell(160+$mxcor);
	$pdf->Cell(37.5,0,'$'.number_format((float)($totalalcanta ?? 0),0,".",","),0,0,'R',FALSE);
	//ingresar Datos Aseo
	$pdf->SetY($y+112+$mycor);
	$pdf->Cell(160+$mxcor);
	$pdf->Cell(37.5,0,'$'.number_format((float)($totalaseo ?? 0),0,".",","),0,0,'R',FALSE);
	//ingresar Datos Total Otros Pagos
	$pdf->SetY($y+118.5+$mycor);
	$pdf->Cell(160+$mxcor);
	if($intereses>0){$pdf->Cell(37.5,0,'Interes Mora:   $'.number_format((float)($intereses ?? 0),0,".",","),0,0,'R',FALSE);}
	else{$pdf->Cell(37.5,0,'$'.number_format((float)($totalotros ?? 0),0,".",","),0,0,'R',FALSE);}
	//ingresar Datos Total Subsidios
	$pdf->SetY($y+125.5+$mycor);
	$pdf->Cell(160+$mxcor);
	$pdf->Cell(37.5,0,'-$'.number_format((float)($totalsubsidios ?? 0),0,".",","),0,0,'R',FALSE);
	//ingresar Datos Total Sobrecostos
	$pdf->SetY($y+132.5+$mycor);
	$pdf->Cell(160+$mxcor);
	$pdf->Cell(37.5,0,'$'.number_format((float)($totalsobrecos ?? 0),0,".",","),0,0,'R',FALSE);
	//ingresar Datos Deuda Anterior
	$pdf->SetY($y+139.5+$mycor);
	$pdf->Cell(160+$mxcor);
	$pdf->Cell(37.5,0,'$'.number_format((float)($totaldeudant ?? 0),0,".",","),0,0,'R',FALSE);
	//ingresar Datos Total Mes
	$pdf->SetY($y+146.5+$mycor);
	$pdf->Cell(160+$mxcor);
	$pdf->Cell(37.5,0,'$'.number_format((float)($totalmes ?? 0),0,".",","),0,0,'R',FALSE);
	//ingresar Datos Total A Pagar
	$pdf->SetY($y+153.5+$mycor);
	$pdf->Cell(160+$mxcor);
	$pdf->Cell(37.5,0,'$'.number_format((float)($totalpago ?? 0),0,".",","),0,0,'R',FALSE);
	//***************Bloque Informacion Dia y Costo de Pagos********************
	$pdf->SetFont('helvetica', '', 10);
	$mycor-=8;
	//ingresar La Fecha de Impresion
	$pdf->SetY($y+41.5+$mycor);
	$pdf->Cell(161+$mxcor);
	$pdf->Cell(37.5,0,$fecimpresion,0,0,'C',FALSE);
	//ingresar La Fecha de Pago Oportuno
	$pdf->SetY($y+51+$mycor);
	$pdf->Cell(161+$mxcor);
	$pdf->Cell(37.5,0,$fecpagoopt,0,0,'C',FALSE);
	//ingresar Total a Pagar
	$pdf->SetY($y+60+$mycor);
	$pdf->Cell(161+$mxcor);
	$pdf->Cell(37.5,0,"$".number_format((float)($totalpago ?? 0),0,".",","),0,0,'C',FALSE);
	//ingresar Pago con Recargo
	$pdf->SetY($y+69+$mycor);
	$pdf->Cell(161+$mxcor);
	$pdf->Cell(37.5,0,$pagorecargo,0,0,'C',FALSE);
	//ingresar Total a Pagar con Recargo
	$pdf->SetY($y+78+$mycor);
	$pdf->Cell(161+$mxcor);
	$pdf->Cell(37.5,0,"$".number_format((float)($totalpagor ?? 0),0,".",","),0,0,'C',FALSE);
	//***************Bloque Informacion Adicional********************
	//ingresar Comentarios
	$pdf->SetFont('helvetica', '', 8);
	$pdf->SetY($y+142+$mycor);
	$pdf->Cell(16.2+$mxcor);
	$pdf->Cell(135,0,$observaciones,0,0,'L',FALSE);
	//***************Bloque Informacion Tirilla de pago 1********************
	//ingresar Fecha Impesion
	$pdf->SetFont('helvetica', '', 10);
	$pdf->SetY($y+191.5+$mycor);
	$pdf->Cell(53.5+$mxcor);
	$pdf->Cell(27,0,$fecimpresion,0,0,'C',FALSE);
	//ingresar Numero de Factura
	$pdf->Cell(2);
	$pdf->Cell(26,0,$nfactura,0,0,'C',FALSE);
	//ingresar Codigo Suscriptor
	$pdf->SetY($y+201.5+$mycor);
	$pdf->Cell(19+$mxcor);
	$pdf->Cell(44,0,$codsuscriptor,0,0,'L',FALSE);
	//ingresar Page En
	$pdf->Cell(3);
	$pdf->Cell(42,0,$pageen,0,0,'L',FALSE);
	//ingresar Nombre Suscriptor
	$pdf->SetFont('helvetica', '', 7);
	$pdf->SetY($y+211.5+$mycor);
	$pdf->Cell(19+$mxcor);
	$pdf->Cell(44,0,substr($nomsuscriptor,0,35),0,0,'L',FALSE);
	//ingresar Periodo Facturado
	$pdf->Cell(3);
	$pdf->Cell(42,0,$vmes." - ".$vmesf,0,0,'C',FALSE);
	//ingresar Pago Oportuno
	$pdf->SetFont('helvetica', '', 10);
	$pdf->SetY($y+224+$mycor);
	$pdf->Cell(19+$mxcor);
	$pdf->Cell(44,0,substr($fecpagoopt,0,23),0,0,'C',FALSE);
	//ingresar Pago con Recargo
	$pdf->Cell(3);
	$pdf->Cell(42,0,$pagorecargo,0,0,'C',FALSE);
	//ingresar Valor pago oportuno
	$pdf->SetY($y+233+$mycor);
	$pdf->Cell(19+$mxcor);
	$pdf->Cell(44,0,"$".number_format((float)($totalpago ?? 0),0,".",","),0,0,'C',FALSE);
	//ingresar Valor Pago con Recargo
	$pdf->Cell(3);
	$pdf->Cell(42,0,"$".number_format((float)($totalpagor ?? 0),0,".",","),0,0,'C',FALSE);
	//***************Bloque Informacion Tirilla de pago 2********************
	//ingresar Fecha Impesion
	$pdf->SetFont('helvetica', '', 10);
	$pdf->SetY($y+190+$mycor);
	$pdf->Cell(148+$mxcor);
	$pdf->Cell(27,0,$fecimpresion,0,0,'C',FALSE);
	//ingresar Numero de Factura
	$pdf->Cell(1);
	$pdf->Cell(26,0,$nfactura,0,0,'C',FALSE);
	//ingresar Codigo Suscriptor
	$pdf->SetY($y+201.5+$mycor);
	$pdf->Cell(112.5+$mxcor);
	$pdf->Cell(44,0,$codsuscriptor,0,0,'L',FALSE);
	//ingresar Page En
	$pdf->Cell(3);
	$pdf->Cell(42,0,$pageen,0,0,'L',FALSE);
	//ingresar Nombre Suscriptor
	$pdf->SetFont('helvetica', '', 7);
	$pdf->SetY($y+211.5+$mycor);
	$pdf->Cell(112.5+$mxcor);
	$pdf->Cell(40,0,substr($nomsuscriptor,0,35),0,0,'L',FALSE);
	//ingresar Periodo Facturado
	$pdf->Cell(7);
	$pdf->Cell(42,0,$vmes." - ".$vmesf,0,0,'C',FALSE);
	//ingresar Pago Oportuno
	$pdf->SetFont('helvetica', '', 10);
	$pdf->SetY($y+224+$mycor);
	$pdf->Cell(112.5+$mxcor);
	$pdf->Cell(42,0,substr($fecpagoopt,0,50),0,0,'C',FALSE);
	//ingresar Pago con Recargo
	$pdf->Cell(3);
	$pdf->Cell(44,0,$pagorecargo,0,0,'C',FALSE);
	//ingresar Valor pago oportuno
	$pdf->SetY($y+233+$mycor);
	$pdf->Cell(112.5+$mxcor);
	$pdf->Cell(44,0,"$".number_format((float)($totalpago ?? 0),0,".",","),0,0,'C',FALSE);
	//ingresar Valor Pago con Recargo
	$pdf->Cell(3);
	$pdf->Cell(44,0,"$".number_format((float)($totalpagor ?? 0),0,".",","),0,0,'C',FALSE);
	
	//***************CODIGOS DE BARRAS********************
	// Standard 2 of 5
	$pdf->Ln();
	$posy=$pdf->GetY();
	$pdf->write1DBarcode(''.$codtot, 'C128', 15, ''.$posy+10, 94, 18, 0.25, $style, 'N');
	$pdf->write1DBarcode(''.$codtot, 'C128', 111, ''.$posy+10, 94, 18, 0.25, $style, 'N');
	$pdf->SetFont('helvetica', '', 7);
	$pdf->SetY($posy+27);
    $pdf->Cell(17.5+$mxcor);
	$pdf->Cell(95.5,0,$codtotn,0,0,'C',FALSE);
	$pdf->Cell(1+$mxcor);
	$pdf->Cell(90.5,0,$codtotn,0,0,'C',FALSE);
	//___
	$pdf->SetY(275);
	$pdf->Setx(0);
	$pdf->StartTransform();
	$pdf->Rotate(90);
	$pdf->SetFont('helvetica', 'B', 10);
	$pdf->Cell(10,5,"Nombre del banco: $nombanco",0,1,'L',0,'');
	$pdf->Cell(10,5,"Numero de la cuenta Recaudadora: $ncuenta",10,1,'L',0,'');
	$pdf->Cell(10,5,"Tipo de cuenta: $tipocuenta",0,0,'L',0,'');
	$pdf->StopTransform();
	// ---------------------------------------------------------
	$pdf->Output('Listadofacturas.pdf', 'I');//Close and output PDF document
?>
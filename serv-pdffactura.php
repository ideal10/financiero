<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
	// Include the main TCPDF library (search for installation path). PDF_PAGE_FORMAT
	require_once('barras/tcpdf_include.php');
	//require_once('barras/lang/spa.php');	
	date_default_timezone_set('America/Bogota'); //puedes cambiar Guayaquil por tu Ciudad
	setlocale(LC_ALL, 'es_ES');

	// create new PDF document
	$pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, 'letter', true, 'UTF-8', false);
	// set document information
	$pdf->SetCreator('');
	$pdf->SetAuthor('');
	$pdf->SetTitle('');
	$pdf->SetSubject('');
	$pdf->SetKeywords('');
	// set default header data
	//$pdf->SetHeaderData('', PDF_HEADER_LOGO_WIDTH, 'FACTURA SERVICIOS PUBLICOS', '');
	// set header and footer fonts
	$pdf->setHeaderFont([PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN]);
	$pdf->setFooterFont([PDF_FONT_NAME_DATA, '', PDF_FONT_SIZE_DATA]);
	// set default monospaced font
	$pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);
	// set margins
	$pdf->SetMargins(0, 0, 0);
	$pdf->SetHeaderMargin(0);
	$pdf->SetFooterMargin(0);
	// set auto page breaks
	$pdf->SetAutoPageBreak(TRUE,0);
	// set image scale factor
	$pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);
	// set some language-dependent strings (optional)
	if (@file_exists(__DIR__.'/lang/eng.php')) {
		require_once(__DIR__.'/lang/eng.php');
		$pdf->setLanguageArray($l);
	}
	// ---------------------------------------------------------
	// set a barcode on the page footer


	//$pdf->setBarcode(date('Y-m-d H:i:s'));
	// set font
	$pdf->SetFont('helvetica', '', 11);

	// add a page
	preg_match( "#([0-9]{2,4})\\-([0-9]{1,2})\\-([0-9]{1,2})#m", $_POST['fecha'] ?? '',$fecha);
	$fechaf=$fecha[3]."-".$fecha[2]."-".$fecha[1];
	 $fechaimp=mktime(0,0,0,$fecha[2],$fecha[3],$fecha[1]);
	 $_POST['fecha']=$fechaimp;
	 $fechaini=mktime(0,0,0,$_POST['periodo'],"01",$_POST['vigencia']);
	 $ultdia=date("d",mktime(0,0,0,$_POST['periodo2']+1,0,$_POST['vigencia']));
	 $fechafin=mktime(0,0,0,$_POST['periodo2'],$ultdia,$_POST['vigencia']);
	 $fechapagop=$fechaimp+($_POST['diaplazo']*24*60*60);
	 $_POST['totalreg']=1055;
	$tam=$_POST['factmin']+$_POST['totalreg'];
	$tmin=$_POST['factmin'];
	//$tam=100;
	//$pdf->SetY(50.5);
    //$pdf->Cell(14);
	//$pdf->Cell(30,0,"FJKDJKDSJKDSAJKFD".$tmin,0,0,'R',FALSE);		
	$pdf->AddPage();	
//$pdf->SetAutoPageBreak(true,20);
	// print a message
	//$txt = "You can also export 1D barcodes in other formats (PNG, SVG, HTML). Check the examples inside the barcodes directory.\n";
	//$pdf->MultiCell(70, 50, $txt, 0, 'J', false, 1, 125, 30, true, 0, false, true, 0, 'T', false);
	//$pdf->SetY(30);
	// -----------------------------------------------------------------------------
	$pdf->SetFont('helvetica', '', 10);
	// define barcode style
	$style = [
		'position' => '',
		'align' => 'C',
		'stretch' => false,
		'fitwidth' => true,
		'cellfitalign' => '',
		'border' => true,
		'hpadding' => 'auto',
		'vpadding' => 'auto',
		'fgcolor' => [0,0,0],
		'bgcolor' => false, //array(255,255,255),
		'text' => true,
		'font' => 'helvetica',
		'fontsize' => 8,
		'stretchtext' => 4];
	// PRINT VARIOUS 1D BARCODES
	// CODE 39 EXTENDED + CHECKSUM
	//$pdf->Cell(0, 0, 'CODE 39 EXTENDED + CHECKSUM', 0, 1);
	//$pdf->write1DBarcode('CODE 39 E+', 'C39E+', '', '', '', 18, 0.4, $style, 'N');
	$sumafactura=0;
	$sumaintereses=0;
	$sumasubsidios=0;
	$sumasaldoant=0;
	$sumafactura=is_array($_POST['dtarifas']) ? array_sum($_POST['dtarifas']) : null;
	$sumasubsidios=is_array($_POST['dsubsidios']) ? array_sum($_POST['dsubsidios']) : null;
	$sumasaldoant=is_array($_POST['dsaldos']) ? array_sum($_POST['dsaldos']) : null;	
	$sumaintereses=is_array($_POST['dinteres']) ? array_sum($_POST['dinteres']) : null;
	$mxcor=0;//margen de correccion horizontal
	$mycor=1.5;//margen de correccion veritcal
	$nfactura=substr("0000000000".$_POST['idrecaudo'],-10);//Ingresar Numero de Factura
 	$ruta=$_POST['ruta']; //Ingresar Ruta
	$cedcatastral=$_POST['codcatastral'];//Ingresar Cedula catastral
	$codsuscriptor=$_POST['concepto'];//Ingresar el Codigo del Suscriptor
	$ciclo="";//ingresar Ciclo
	$nomsuscriptor=mb_convert_encoding($_POST['ntercero'], 'ISO-8859-1');//Ingresar el Nombre del Suscriptor
	$direccion=$_POST['direccion'];//ingresar Direccio
	$barrio=$_POST['barrio'];//Ingresar Barrio
	$uso=$_POST['uso'];//Ingresar Barrio
	//$estrato=substr($_POST[festrato][$yx],strrchr($_POST[festrato][$yx],"-"),strlen($_POST[festrato][$yx]));
	$tes=strlen(strrchr($_POST['festrato'][$yx+1],"-"));
	$estrato=substr(strrchr($_POST['festrato'][$yx+1],"-"),2,$tes);
	//Ingresar Estrato
	$nmedidor="";//Ingresar el Numero de Medidor
	$feciperiodo=date("d-m-Y",$fechaini);//teIngresar Fecha Inicial Periodo Facturado
	$fecfperiodo=date("d-m-Y",$fechafin);//Ingresar Fecha Final Periodo Facturado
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
	$fecimpresion=date("d-m-Y",$_POST['fecha']);//Ingresar Fecha de Impresion
	$fecpagoopt=date("d-m-Y",$fechapagop);//Ingresar Fecha de Pago Oportuno

	$pagorecargo=date("d-m-Y",$fechapagop);//Ingresar Pago con Recargo
	for($s=0;$s<count((array) $_POST['dcoding']);$s++)
	{
	switch ($_POST['dcoding'][$s])
	{
	case '01':
	$totalacueducto=$_POST['dtarifas'][$s];
	break;
	case '02':
	$totalalcanta=$_POST['dtarifas'][$s];
	break;
	case '03':
	$totalaseo=$_POST['dtarifas'][$s];
	break;
	}
	}
	//$totalacueducto=$_POST[totalfact]["01"];//Ingresar total acueducto
	//$totalalcanta=$_POST[totalfact]["02"];//Ingresar Total Alcantarillado
	//$totalaseo=$_POST[totalfact]["03"];//Ingresar Total Aseo
	$totalotros="0";//Ingresar Tolal Otros pagos
	$totalsubsidios=$sumasubsidios;//Ingresar Total Subsidios
	$totalsobrecos="0";//Ingresar Total Sobre Costos
	$totaldeudant=$sumasaldoant+$sumaintereses;//Ingresar Total Deuda Anterior
	$comentarios=$_POST['obs'];
	$pageen="CAJA";//PAGUESE EN 
	$cfacueducto="2000";//Ingresar Cargo Fijo Acueducto
	$cfsubsidio="2000";//Ingresar Cargo Fijo Subsidio
	$cfsobrecosto="2000";//Ingresar Cargo Fijo Sobrecosto
	$totalpago=$sumafactura-$sumasubsidios+$totaldeudant+$totalsobrecos;//Ingresar Total a Pagar
	$totalpagor=$sumafactura-$sumasubsidios+$totaldeudant+$totalsobrecos;//Ingresar Total a Pagar con Recargo
	//Ingresar Informacion Estado de Cuenta y Financiacion
	$limecf=4;
	$_POST['comceptoecf']=[];
	$_POST['valorecf']=[];
	for($x=0;$x<$limecf;$x++)
	{
		$_POST['comceptoecf'][]="123456789012345678901234";
		$_POST['valorecf'][]="15000";
	}
	//Ingresar Informacion Liquidacion Servicio Acueducto
	$limlsa=3;
	$_POST['consumolsa']=[];
	$_POST['acueductolsa']=[];
	$_POST['subsidiolsa']=[];
	$_POST['sobrecostolsa']=[];

/*
	for($s=0;$s<$cser;$s++)
	{	
	if($_POST[servicios][$s]!="")
		{
		$servi=$_POST[servicios][$s];
		$_POST[consumolsa][]=$_POST[totalfact][$yx+1][$servi];
		$_POST[acueductolsa][]="10000";
		$_POST[subsidiolsa][]="20000";
		$_POST[sobrecostolsa][]="30000";
		}
	}*/
	//Ingresar Informacion de Otros Cobros
	$limlsa=5;
	$cser=count((array) $_POST['dcoding']);
	$_POST['occodigo']=[];
		$_POST['occomcepto']=[];
		$_POST['ocvalor']=[];
		$_POST['ocsubsidio']=[];
		$_POST['ocsobrecosto']=[];
		$_POST['ocvalorreal']=[];
	for($s=0;$s<$cser;$s++)
	{
	if($_POST['dcoding'][$s]!="")
		{
		$servi=$_POST['dcoding'][$s];
		$_POST['occodigo'][]=$_POST['dcoding'][$s];
		$_POST['occomcepto'][]=$_POST['dncoding'][$s];
		$_POST['ocvalor'][]=$_POST['dtarifas'][$s];
		$_POST['ocsubsidio'][]=$_POST['dsubsidios'][$s];
		$_POST['ocsobrecosto'][]=0;
		$_POST['ocvalorreal'][]=$_POST['dtarifas'][$s]-$_POST['dsubsidios'][$s];
		}
	}
	//***************Bloque Informacion Inicial********************
	//ingresar Numero factura
	$pdf->SetFont('helvetica', '', 10);
	$y=$pdf->GetY();	
	$pdf->SetY($y+19.5+$mycor);
    $pdf->Cell(164+$mxcor);
	$pdf->Cell(30,0,$nfactura,0,0,'R',FALSE);
	//ingresar La Ruta
	$pdf->SetY($y+40+$mycor);
    $pdf->Cell(36+$mxcor);
	$pdf->Cell(21.5,0,$ruta,0,0,'C',FALSE);
	//ingresar El Codigo Catastral
	$pdf->SetFont('helvetica', '', 7);
	$pdf->Cell(0.1);
	$pdf->Cell(37,0,$cedcatastral,0,0,'C',FALSE);	
	//ingresar El Codigo del Suscriptor
	$pdf->SetFont('helvetica', '', 10);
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
	$pdf->Cell(62,0,substr($nomsuscriptor,0,40),0,0,'L',FALSE);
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
	$pdf->Cell(37,0,$feciperiodo,0,0,'C',FALSE);
	//Ingresar Fecha Final Periodo Facturado
	$pdf->Cell(1);
	$pdf->Cell(37,0,$fecfperiodo,0,0,'C',FALSE);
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
	//***************Bloque Informacion Estado de Cuenta y Financiacion********************
	$pdf->SetFont('helvetica', '', 7);
	$con=0;
	$saltoy=0;
	/*
	while ($con<count($_POST[comceptoecf]))
	{	
		$pdf->SetY($y+93.5+$mycor+$saltoy);
		$pdf->Cell(16.2+$mxcor);
		$pdf->Cell(32,0,$_POST[comceptoecf][$con],0,0,'L',FALSE);
		$pdf->Cell(1);
		$pdf->Cell(29,0,'$'.number_format((float)($_POST[valorecf][$con] ?? 0),0,".",","),0,0,'R',FALSE);
		$saltoy=$saltoy+2.5;
		$con=$con+1;
	}*/
	//***************Bloque Informacion Liquidacion Servicio Acueducto  ********************
	$pdf->SetFont('helvetica', '', 8);
	$con=0;
	$saltoy=0;
	$subtotalacue=0;
	$subtotalsubs=0;
	$subtotalsobr=0;
	//***cuando es por medidor
	/*while ($con<count($_POST['consumolsa']))
	{	
		$pdf->SetY($y+84+$mycor+$saltoy);
		$pdf->Cell(80+$mxcor);
		$pdf->Cell(15,0,number_format((float)($_POST[consumolsa][$con] ?? 0),0,".",","),0,0,'R',FALSE);
		$pdf->Cell(1);
		$pdf->Cell(18,0,number_format((float)($_POST[acueductolsa][$con] ?? 0),0,".",","),0,0,'R',FALSE);
		$pdf->Cell(1);
		$pdf->Cell(19.5,0,number_format((float)($_POST[subsidiolsa][$con] ?? 0),0,".",","),0,0,'R',FALSE);
		$pdf->Cell(1);
		$pdf->Cell(19,0,number_format((float)($_POST[sobrecostolsa][$con] ?? 0),0,".",","),0,0,'R',FALSE);
		$saltoy=$saltoy+3.5;
		$subtotalacue=$subtotalacue+$_POST[acueductolsa][$con];
		$subtotalsubs=$subtotalsubs+$_POST[subsidiolsa][$con];
		$subtotalsobr=$subtotalsobr+$_POST[sobrecostolsa][$con];
		$con=$con+1;
	} */ 
	//Ingresar Subtotales                           
	/*$pdf->SetY($y+94.5+$mycor);
	$pdf->Cell(96+$mxcor);
	$pdf->Cell(18,0,number_format((float)($subtotalacue ?? 0),0,".",","),0,0,'R',FALSE);
	$pdf->Cell(1);
	$pdf->Cell(19.5,0,number_format((float)($subtotalsubs ?? 0),0,".",","),0,0,'R',FALSE);
	$pdf->Cell(1);
	$pdf->Cell(19,0,"".number_format((float)($sumaintereses ?? 0),0,".",","),0,0,'R',FALSE);
	//Ingresar Cargos Fijos
	$pdf->SetY($y+98+$mycor);
	$pdf->Cell(96+$mxcor);
	$pdf->Cell(18,0,number_format((float)($cfacueducto ?? 0),0,".",","),0,0,'R',FALSE);
	$pdf->Cell(1);
	$pdf->Cell(19,0,number_format((float)($cfsubsidio ?? 0),0,".",","),0,0,'R',FALSE);
	$pdf->Cell(1);
	$pdf->Cell(19,0,number_format((float)($cfsobrecosto ?? 0),0,".",","),0,0,'R',FALSE);
	//Ingresar Total Liquidacion
	$pdf->SetY($y+102+$mycor);
	$pdf->Cell(96+$mxcor);
	$pdf->Cell(18,0,number_format(($subtotalacue+$cfacueducto),0,".",","),0,0,'R',FALSE);
	$pdf->Cell(1);
	$pdf->Cell(19.5,0,number_format(($subtotalsubs+$cfsubsidio),0,".",","),0,0,'R',FALSE);
	$pdf->Cell(1);
	$pdf->Cell(19,0,number_format(($subtotalsobr+$cfsobrecosto),0,".",","),0,0,'R',FALSE);*/
	//***************Bloque Informacion Otros Cobros  ********************
	$pdf->SetFont('helvetica', '', 8);
	$con=0;
	$saltoy=0;
	//otros cobros

	while ($con<count((array) $_POST['occodigo']))
	{	
		$pdf->SetY($y+115+$mycor+$saltoy);
		$pdf->Cell(17+$mxcor);
		$pdf->Cell(21,0,"".$_POST['occodigo'][$con],0,0,'L',FALSE);
		$pdf->Cell(0.1);
		$pdf->Cell(37,0,$_POST['occomcepto'][$con],0,0,'L',FALSE);
		$pdf->Cell(0.1);
		$pdf->Cell(19,0,number_format((float) ($_POST['ocvalor'][$con] ?? 0),0,".",","),0,0,'R',FALSE);
		$pdf->Cell(0.1);
		$pdf->Cell(19,0,number_format((float) ($_POST['ocsubsidio'][$con] ?? 0),0,".",","),0,0,'R',FALSE);
		$pdf->Cell(0.1);
		$pdf->Cell(19,0,number_format((float) ($_POST['ocsobrecosto'][$con] ?? 0),0,".",","),0,0,'R',FALSE);
		$pdf->Cell(0.1);
		$pdf->Cell(19,0,number_format((float) ($_POST['ocvalorreal'][$con] ?? 0),0,".",","),0,0,'R',FALSE);
		$saltoy=$saltoy+3.5;
		$con=$con+1;
	}  
	$octotal=is_array($_POST['ocvalorreal']) ? array_sum($_POST['ocvalorreal']) : null;
	$oclugar=$pageen;
	$pdf->SetFont('helvetica', '', 10);
	$pdf->SetY($y+137+$mycor);
	$pdf->Cell(57+$mxcor);
	$pdf->Cell(30,0,"$".number_format((float) ($octotal ?? 0),0,".",","),0,0,'L',FALSE);
	$pdf->Cell(22);
	$pdf->Cell(19.5,0,$oclugar,0,0,'L',FALSE);

	//***************Bloque Informacion Resumen Factura  ********************
	$pdf->SetFont('helvetica', '', 10);
	//ingresar Datos Acueducto
	$pdf->SetY($y+98+$mycor);
	$pdf->Cell(160+$mxcor);
	$pdf->Cell(37.5,0,'$'.number_format((float) ($totalacueducto ?? 0),0,".",","),0,0,'R',FALSE);
	//ingresar Datos Alcantarillado
	$pdf->SetY($y+105+$mycor);
	$pdf->Cell(160+$mxcor);
	$pdf->Cell(37.5,0,'$'.number_format((float) ($totalalcanta ?? 0),0,".",","),0,0,'R',FALSE);
	//ingresar Datos Aseo
	$pdf->SetY($y+112+$mycor);
	$pdf->Cell(160+$mxcor);
	$pdf->Cell(37.5,0,'$'.number_format((float) ($totalaseo ?? 0),0,".",","),0,0,'R',FALSE);
	//ingresar Datos Total Otros Pagos
	$pdf->SetY($y+118.5+$mycor);
	$pdf->Cell(160+$mxcor);
	$pdf->Cell(37.5,0,'$'.number_format((float) ($totalotros ?? 0),0,".",","),0,0,'R',FALSE);
	//ingresar Datos Total Subsidios
	$pdf->SetY($y+125.5+$mycor);
	$pdf->Cell(160+$mxcor);
	$pdf->Cell(37.5,0,'-$'.number_format((float) ($totalsubsidios ?? 0),0,".",","),0,0,'R',FALSE);
	//ingresar Datos Total Sobrecostos
	$pdf->SetY($y+132.5+$mycor);
	$pdf->Cell(160+$mxcor);
	$pdf->Cell(37.5,0,'$'.number_format((float) ($totalsobrecos ?? 0),0,".",","),0,0,'R',FALSE);
	//ingresar Datos Deuda Anterior
	$pdf->SetY($y+139.5+$mycor);
	$pdf->Cell(160+$mxcor);
	$pdf->Cell(37.5,0,'$'.number_format((float) ($totaldeudant ?? 0),0,".",","),0,0,'R',FALSE);
	//ingresar Datos Total Mes
	$totalmes=($totalacueducto+$totalalcanta+$totalaseo+$totalotros-$totalsubsidios+$totalsobrecos);
	$pdf->SetY($y+146.5+$mycor);
	$pdf->Cell(160+$mxcor);
	$pdf->Cell(37.5,0,'$'.number_format((float) ($totalmes ?? 0),0,".",","),0,0,'R',FALSE);
	//ingresar Datos Total A Pagar
	//$totalpago=($totalmes+$totaldeudant);
	$pdf->SetY($y+153.5+$mycor);
	$pdf->Cell(160+$mxcor);
	$pdf->Cell(37.5,0,'$'.number_format((float) ($totalpago ?? 0),0,".",","),0,0,'R',FALSE);
	//***************Bloque Informacion Dia y Costo de Pagos********************
	$pdf->SetFont('helvetica', '', 10);
	//ingresar La Fecha de Impresion
	$pdf->SetY($y+40.5+$mycor);
	$pdf->Cell(161+$mxcor);
	$pdf->Cell(37.5,0,$fecimpresion,0,0,'C',FALSE);
	//ingresar La Fecha de Pago Oportuno
	$pdf->SetY($y+50+$mycor);
	$pdf->Cell(161+$mxcor);
	$pdf->Cell(37.5,0,$fecpagoopt,0,0,'C',FALSE);
	//ingresar Total a Pagar
	$pdf->SetY($y+59+$mycor);
	$pdf->Cell(161+$mxcor);
	$pdf->Cell(37.5,0,"$".number_format((float) ($totalpago ?? 0),0,".",","),0,0,'C',FALSE);
	//ingresar Pago con Recargo
	$pdf->SetY($y+68+$mycor);
	$pdf->Cell(161+$mxcor);
	$pdf->Cell(37.5,0,$pagorecargo,0,0,'C',FALSE);
	//ingresar Total a Pagar con Recargo
	$pdf->SetY($y+77+$mycor);
	$pdf->Cell(161+$mxcor);
	$pdf->Cell(37.5,0,"$".number_format((float) ($totalpagor ?? 0),0,".",","),0,0,'C',FALSE);
	//***************Bloque Informacion Adicional********************
	//ingresar Cometarios
	$pdf->SetFont('helvetica', '', 8);
	$pdf->SetY($y+142+$mycor);
	$pdf->Cell(16.2+$mxcor);
	$pdf->Cell(135,0,$comentarios,0,0,'L',FALSE);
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
	$pdf->Cell(42,0,$feciperiodo." - ".$fecfperiodo,0,0,'C',FALSE);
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
	$pdf->Cell(44,0,"$".number_format((float) ($totalpago ?? 0),0,".",","),0,0,'C',FALSE);
	//ingresar Valor Pago con Recargo
	$pdf->Cell(3);
	$pdf->Cell(42,0,"$".number_format((float) ($totalpagor ?? 0),0,".",","),0,0,'C',FALSE);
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
	$pdf->Cell(42,0,$feciperiodo." - ".$fecfperiodo,0,0,'C',FALSE);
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
	$pdf->Cell(44,0,"$".number_format((float) ($totalpago ?? 0),0,".",","),0,0,'C',FALSE);
	//ingresar Valor Pago con Recargo
	$pdf->Cell(3);
	$pdf->Cell(44,0,"$".number_format((float) ($totalpagor ?? 0),0,".",","),0,0,'C',FALSE);
	// Standard 2 of 5
//$pdf->Cell(0, 0, 'Standard 2 of 5', 0, 1);
//$pdf->write1DBarcode(''.$nfactura, 'S25', '', '', '', 18, 0.4, $style, 'N');
//$pdf->write1DBarcode(''.$nfactura, 'S25', '', '', 90, 18, 0.2, $style, 'N');

// ---------------------------------------------------------

//Close and output PDF document
$pdf->Output('facturas.pdf', 'I');

//============================================================+
// END OF FILE
//============================================================+
?>
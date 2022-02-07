<?php
	require_once("tcpdf2/tcpdf_include.php");
	include ('jpgraph-4.3.5/src/jpgraph.php');
	include ('jpgraph-4.3.5/src/jpgraph_line.php');//lineas
	require_once ('jpgraph-4.3.5/src/jpgraph_bar.php');//barras
	require('comun.inc');
	require"funciones.inc";
	session_start();
	class MYPDF extends TCPDF 
	{
		public function Header() {}
		public function Footer() {
			
		}
	}
	$orientacion = 'P';	//vertical
	$unidadpdf = 'mm';	//unidad de medida
	$tamanohoja = 'A4';	//tamaño de la hoja
	$unicode = true;	//Formato Unicode
	$format = 'UTF-8';	//codificación formato caracteres
	$tablacon = false;	//se va a agregar la pagina a una tabla de contenido
	$pdf = new MYPDF($orientacion,$unidadpdf,$tamanohoja , $unicode, $format, $tablacon);
	$pdf->SetDocInfoUnicode (true);
	// set document information
	$pdf->SetCreator(PDF_CREATOR);
	$pdf->SetAuthor('IDEAL10');
	$pdf->SetTitle('Factura');
	$pdf->SetSubject('Factura');
	$pdf->SetKeywords('');
	$pdf->SetMargins(0, 0, 0);
	$pdf->SetHeaderMargin(0);
	$pdf->SetFooterMargin(0);
	$pdf->SetAutoPageBreak(TRUE, 0);
	if (@file_exists(dirname(__FILE__).'/lang/spa.php')) 
	{
		require_once(dirname(__FILE__).'/lang/spa.php');
		$pdf->setLanguageArray($l);
	}
	ini_set('max_execution_time', 7200);
	$yy=0;
	$xx=0;
	$linkbd=conectar_v7();
	for($numfac = $_POST['facturaInicial']; $numfac<=$_POST['facturaFinal']; $numfac++)
	{
		$pdf->AddPage();
		//VARIABLES
		{
			$codcliente = $_POST['codigocliente'][$numfac];
			$fechaimpresion = date('d/m/Y',strtotime($_POST['fechaimpresion']));
			$fechainicial = date('d/m/Y',strtotime($_POST['fechainicial']));
			$fechafinal = date('d/m/Y',strtotime($_POST['fechafinal']));
			$periodofac = $fechainicial.' al '.$fechafinal;
			$nomcliente = $_POST['tercerocliente'][$numfac];
			$nombarrio = $_POST['barriocliente'][$numfac];
			$direccionpredio = $_POST['direccioncliente'][$numfac];
			$direccionenvio = $_POST['direccioncliente'][$numfac];
			$codcatastral = $_POST['codigocatastral'][$numfac];
			$usosuelo = $_POST['usosuelocliente'][$numfac];
			if($_POST['estadocliente'][$numfac] == 'S'){$estadocliente = 'Activo';}
			else {$estadocliente = 'Inactivo';}
			if ($_POST['estratoclientenum'][$numfac]< 7){$estrato = $_POST['estratoclientenum'][$numfac]." - ".$_POST['estratocliente'][$numfac];}
			else {$estrato = $_POST['estratocliente'][$numfac];}
			$codruta = $_POST['codruta'][$numfac];
			$serialmedidor = '';
			$diametromedidor = '';
			$marcamedidor = '';
			$fechainsmedidor = '';

			$acu_cf_tarifa = 0;
			$acu_cf_subcont = 0;
			$acu_cf_vlrsub = 0;
			$acu_cf_vlrcontr = 0;
			$acu_cf_precio = 0;
			$acu_cf_cant = 0;
			$acu_cf_valor = 0;

			$acu_cb_tarifa = 0;
			$acu_cb_subcont = 0;
			$acu_cb_vlrsub = 0;
			$acu_cb_vlrcontr = 0;
			$acu_cb_precio = 0;
			$acu_cb_cant = 0;
			$acu_cb_valor = 0;

			$acu_cc_tarifa = 0;
			$acu_cc_subcont = 0;
			$acu_cc_vlrsub = 0;
			$acu_cc_vlrcontr = 0;
			$acu_cc_precio = 0;
			$acu_cc_cant = 0;
			$acu_cc_valor = 0;

			$acu_cs_tarifa = 0;
			$acu_cs_subcont = 0;
			$acu_cs_vlrsub = 0;
			$acu_cs_vlrcontr = 0;
			$acu_cs_precio = 0;
			$acu_cs_cant = 0;
			$acu_cs_valor = 0;

			$acu_tu_tarifa = 0;
			$acu_tu_subcont = 0;
			$acu_tu_vlrsub = 0;
			$acu_tu_vlrcontr = 0;
			$acu_tu_precio = 0;
			$acu_tu_cant = 0;
			$acu_tu_valor = 0;

			$acu_total = 0;

			$alc_cf_tarifa = 0;
			$alc_cf_subcont = 0;
			$alc_cf_vlrsub = 0;
			$alc_cf_vlrcontr = 0;
			$alc_cf_precio = 0;
			$alc_cf_cant = 0;
			$alc_cf_valor = 0;

			$alc_cb_tarifa = 0;
			$alc_cb_subcont = 0;
			$alc_cb_vlrsub = 0;
			$alc_cb_vlrcontr = 0;
			$alc_cb_precio = 0;
			$alc_cb_cant = 0;
			$alc_cb_valor = 0;

			$alc_cc_tarifa = 0;
			$alc_cc_subcont = 0;
			$alc_cc_vlrsub = 0;
			$alc_cc_vlrcontr = 0;
			$alc_cc_precio = 0;
			$alc_cc_cant = 0;
			$alc_cc_valor = 0;

			$alc_cs_tarifa = 0;
			$alc_cs_subcont = 0;
			$alc_cs_vlrsub = 0;
			$alc_cs_vlrcontr = 0;
			$alc_cs_precio = 0;
			$alc_cs_cant = 0;
			$alc_cs_valor = 0;

			$alc_tr_tarifa = 0;
			$alc_tr_subcont = 0;
			$alc_tr_vlrsub = 0;
			$alc_tr_vlrcontr = 0;
			$alc_tr_precio = 0;
			$alc_tr_cant = 0;
			$alc_tr_valor = 0;

			$alc_total = 0;

			$ase_cf_tarifa = 0;
			$ase_cf_subcont = 0;
			$ase_cf_vlrsub = 0;
			$ase_cf_vlrcontr = 0;
			$ase_cf_precio = 0;
			$ase_cf_cant = 0;
			$ase_cf_valor = 0;

			$ase_cv_tarifa = 0;
			$ase_cv_subcont = 0;
			$ase_cv_vlrsub = 0;
			$ase_cv_vlrcontr = 0;
			$ase_cv_precio = 0;
			$ase_cv_cant = 0;
			$ase_cv_valor = 0;

			$ase_total = 0;
			
			$total_otros = 0;

			$total_servicios = $acu_total + $alc_total + $ase_total;
			$total_factura = $total_servicios + $total_otros;
			$fechap = explode('-', $_POST['fechalimite']);
			
			//codigo barras
			$cod00=415;//primer separador
			$cod01 = '0000000000000';//codigo GS1 Asignado
			$cod02 = str_pad($numfac,18,"0", STR_PAD_LEFT);//numero factura
			$cod03 = str_pad($totalfactura,10,"0", STR_PAD_LEFT);//valor total factura
			$cod04 = $fechap[0].$fechap[1].$fechap[2];//fecha limite
			$codtotn = "($cod00)$cod01(8020)$cod02(3900)$cod03(96)$cod04";//codigo mostrar
			$codtot =chr(241)."$cod00".$cod01."8020".$cod02.chr(241)."3900".$cod03.chr(241)."96".$cod04;//codigo para banco
			
			//estilo del codigo de barras
			$style = array(
			'position' => 'C',
			'align' => 'C',
			'stretch' => false,
			'fitwidth' => true,
			'cellfitalign' => '',
			'border' => false,
			'hpadding' => 'auto',
			'vpadding' => 'auto',
			'fgcolor' => array(0,0,0),
			'bgcolor' => false,
			'text' => true,
			'font' => 'helvetica',
			'fontsize' => 8,
			'stretchtext' => 1);
			
			$lectura_anterior = 0;
			$lectura_actual = 0;
			$consumo = 0;
			
			$mes1 = 'JUN';
			$mes2 = 'JUL';
			$mes3 = 'AGO';
			$mes4 = 'SEP';
			$mes5 = 'OCT';
			$mes6 = 'NOV';
			$mes7 = 'DIC';
			
		}
		
		//cuadro 1 
		{
			$pdf->SetY(10+$yy);
			$pdf->SetFont('helvetica', 'B', 8);
			$pdf->Cell(208,0,'MUNICIPIO DE EL CASTILLO',0,1,'C',false,0,0,false,'T','C');
			$pdf->Cell(208,0,'AGUAS DEL CASTILLO S.A. E.S.P',0,1,'C',false,0,0,false,'T','C');
			$pdf->Cell(208,0,'NIT 901119669-8',0,1,'C',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', '', 8);
			$pdf->Cell(208,0,'CALLE 11 # 8-75 CON CARRERA 9 # 11-05',0,1,'C',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', '', 6.5);
			$pdf->Cell(208,0,'www.aguasdelcastillo.com.co celular 3142112101',0,1,'C',false,0,0,false,'T','C');
			$pdf->Cell(208,0,'FACTURA DE SERVICIOS PUBLICOS DE ACUEDUCTO. ALCANTARILLADO Y ASEO',0,1,'C',false,0,0,false,'T','C');
		}
		//cuadro 2 
		{
			$pdf->SetY(10+$yy);
			$pdf->Cell(55,0,'','RTL',1,'C',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', 'B', 9);
			$pdf->Cell(25,0,'FACTURA No.','L',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(30,0,$numfac,'R',1,'L',false,0,0,false,'T','C');
			$pdf->Cell(25,0,'CÓDIGO','L',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(30,0,$codcliente,'R',1,'L',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', '', 7);
			$pdf->Cell(25,0,'Periodo','L',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(30,0,$periodofac,'R',1,'L',false,0,0,false,'T','C');
			$pdf->Cell(25,0,'Fecha Impresión:','L',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(30,0,$fechaimpresion,'R',1,'L',false,0,0,false,'T','C');
			$pdf->Cell(55,0,'','RBL',1,'C',false,0,0,false,'T','C');
		}
		//cuadro 3 
		{
			$pdf->Cell(55,0,'','LR',1,'L',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', 'B', 8);
			$pdf->Cell(55,0,'DATOS SUSCRIPTOR','LR',1,'L',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', '', 7);
			$pdf->Cell(12,0,'NOMBRE:','L',0,'L',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', 'B', 7);
			$pdf->Cell(43,0,substr($nomcliente,0,26),'R',1,'L',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', '', 7);
			$pdf->Cell(55,0,substr("BARRIO: $nombarrio",0,32),'LR',1,'L',false,0,0,false,'T','C');
			$pdf->Cell(26,0,'DIRECCIÓN PREDIO:','L',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(29,0,substr($direccionpredio,0,24),'R',1,'L',false,0,0,false,'T','C');
			$pdf->Cell(26,0,'DIRECCIÓN ENVÍO:','L',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(29,0,substr($direccionenvio,0,24),'R',1,'L',false,0,0,false,'T','C');
			$pdf->Cell(55,0,"CEDULA CATASTRAL: $codcatastral",'LR',1,'L',false,0,0,false,'T','C');
			$pdf->Cell(55,0,'','LR',1,'L',false,0,0,false,'T','C');

			$pdf->SetFont('helvetica', 'B', 8);
			$pdf->Cell(55,0,'CLASIFICACIÓN DEL PREDIO','LR',1,'L',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', '', 7);
			$pdf->Cell(11,0,'Uso:','L',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(24,0,$usosuelo,'',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(10,0,'Estado:','',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(10,0,$estadocliente,'R',1,'L',false,0,0,false,'T','C');
			$pdf->Cell(11,0,'Estrato:','L',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(44,0,$estrato,'R',1,'L',false,0,0,false,'T','C');
			$pdf->Cell(11,0,'Ruta:','L',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(44,0,$codruta,'R',1,'L',false,0,0,false,'T','C');
			$pdf->Cell(55,0,'','LR',1,'L',false,0,0,false,'T','C');

			$pdf->SetFont('helvetica', 'B', 8);
			$pdf->Cell(55,0,'DATOS DEL MEDIDOR','LR',1,'L',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', '', 7);
			$pdf->Cell(11,0,'Serial:','L',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(24,0,'',$serialmedidor,0,'L',false,0,0,false,'T','C');
			$pdf->Cell(10,0,'Diametro:','',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(10,0,$diametromedidor,'R',1,'L',false,0,0,false,'T','C');
			$pdf->Cell(11,0,'Marca:','L',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(44,0,$marcamedidor,'R',1,'L',false,0,0,false,'T','C');
			$pdf->Cell(11,0,'Fec/Instac:','L',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(44,0,$fechainsmedidor,'R',1,'L',false,0,0,false,'T','C');
			$pdf->Cell(55,0,'','LR',1,'L',false,0,0,false,'T','C');

			$pdf->SetFont('helvetica', 'B', 8);
			$pdf->Cell(55,0,'CARTERA','LR',1,'L',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', '', 7);
			$pdf->Cell(25,0,'Facturas Vencidas:','L',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(30,0,$Facvencidas,'R',1,'L',false,0,0,false,'T','C');
			$pdf->Cell(55,0,'','LR',1,'L',false,0,0,false,'T','C');
		}
		//cuadro 4
		{
			$pdf->SetFont('helvetica', 'B', 8);
			$pdf->Cell(140,0,'LIQUIDACIÓN DE LA FACTURA','RTL',1,'C',false,0,0,false,'T','C');
			//ACUEDUCTO
			{
				$pdf->Cell(140,0,'ACUEDUCTO','LR',1,'l',false,0,0,false,'T','C');
				$pdf->SetFont('helvetica', '', 7);
				$pdf->Cell(31,0,'Descripción','L',0,'L',false,0,0,false,'T','C');
				$pdf->Cell(15,0,'Tarifa','',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(19,0,'%sub. o cont.','',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,'Vlr. Sub.','',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,'Vlr. Contr.','',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,'Precio','',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,'Cant.','',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,'Valor','R',1,'C',false,0,0,false,'T','C');

				$pdf->Cell(31,0,'Cargo Fijo','L',0,'L',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cf_tarifa,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(19,0,number_format($acu_cf_subcont,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cf_vlrsub,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cf_vlrcontr,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cf_precio,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cf_cant,0,".",","),'',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cf_valor,2,".",","),'R',1,'R',false,0,0,false,'T','C');

				$pdf->Cell(31,0,'Consumo Básico','L',0,'L',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cb_tarifa,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(19,0,number_format($acu_cb_subcont,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cb_vlrsub,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cb_vlrcontr,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cb_precio,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cb_cant,0,".",","),'',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cb_valor,2,".",","),'R',1,'R',false,0,0,false,'T','C');

				$pdf->Cell(31,0,'Consumo Complementario','L',0,'L',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cc_tarifa,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(19,0,number_format($acu_cc_subcont,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cc_vlrsub,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cc_vlrcontr,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cc_precio,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cc_cant,0,".",","),'',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cc_valor,2,".",","),'R',1,'R',false,0,0,false,'T','C');
				
				$pdf->Cell(31,0,'Consumo Suntuario','L',0,'L',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cs_tarifa,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(19,0,number_format($acu_cs_subcont,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cs_vlrsub,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cs_vlrcontr,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cs_precio,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cs_cant,0,".",","),'',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cs_valor,2,".",","),'R',1,'R',false,0,0,false,'T','C');
				
				$pdf->Cell(31,0,'Tasa de Uso de Agua','L',0,'L',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_tu_tarifa,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(19,0,number_format($acu_tu_subcont,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_tu_vlrsub,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_tu_vlrcontr,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_tu_precio,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_tu_cant,0,".",","),'',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_tu_valor,2,".",","),'R',1,'R',false,0,0,false,'T','C');
				
				$pdf->Cell(110,0,'Total Acueducto:','L',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(30,0,number_format($acu_total,2,".",","),1,1,'R',false,0,0,false,'T','C');
			}
			//ALCANTARILLADO
			{
				$pdf->SetFont('helvetica', 'B', 8);
				$pdf->Cell(140,0,'ALCANTARILLADO','LR',1,'l',false,0,0,false,'T','C');
				$pdf->SetFont('helvetica', '', 7);
				$pdf->Cell(31,0,'Descripción','L',0,'L',false,0,0,false,'T','C');
				$pdf->Cell(15,0,'Tarifa','',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(19,0,'%sub. o cont.','',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,'Vlr. Sub.','',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,'Vlr. Contr.','',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,'Precio','',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,'Cant.','',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,'Valor','R',1,'C',false,0,0,false,'T','C');
				
				$pdf->Cell(31,0,'Cargo Fijo','L',0,'L',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cf_tarifa,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(19,0,number_format($alc_cf_subcont,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cf_vlrsub,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cf_vlrcontr,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cf_precio,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cf_cant,0,".",","),'',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cf_valor,2,".",","),'R',1,'R',false,0,0,false,'T','C');

				$pdf->Cell(31,0,'Consumo Básico','L',0,'L',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cb_tarifa,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(19,0,number_format($alc_cb_subcont,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cb_vlrsub,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cb_vlrcontr,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cb_precio,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cb_cant,0,".",","),'',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cb_valor,2,".",","),'R',1,'R',false,0,0,false,'T','C');

				$pdf->Cell(31,0,'Consumo Complementario','L',0,'L',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cc_tarifa,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(19,0,number_format($alc_cc_subcont,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cc_vlrsub,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cc_vlrcontr,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cc_precio,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cc_cant,0,".",","),'',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cc_valor,2,".",","),'R',1,'R',false,0,0,false,'T','C');
				
				$pdf->Cell(31,0,'Consumo Suntuario','L',0,'L',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cs_tarifa,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(19,0,number_format($alc_cs_subcont,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cs_vlrsub,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cs_vlrcontr,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cs_precio,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cs_cant,0,".",","),'',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cs_valor,2,".",","),'R',1,'R',false,0,0,false,'T','C');
				
				$pdf->Cell(31,0,'Tasa Retributiva','L',0,'L',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_tr_tarifa,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(19,0,number_format($alc_tr_subcont,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_tr_vlrsub,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_tr_vlrcontr,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_tr_precio,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_tr_cant,0,".",","),'',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_tr_valor,2,".",","),'R',1,'R',false,0,0,false,'T','C');
				
				$pdf->Cell(110,0,'Total Alcantarillado:','L',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(30,0,number_format($alc_total,2,".",","),1,1,'R',false,0,0,false,'T','C');
			}
			//ASEO
			{
				$pdf->SetFont('helvetica', 'B', 8);
				$pdf->Cell(140,0,'ASEO','LR',1,'l',false,0,0,false,'T','C');
				$pdf->SetFont('helvetica', '', 7);
				$pdf->Cell(31,0,'Descripción','L',0,'L',false,0,0,false,'T','C');
				$pdf->Cell(15,0,'Tarifa','',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(19,0,'%sub. o cont.','',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,'Vlr. Sub.','',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,'Vlr. Contr.','',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,'Precio','',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,'Cant.','',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,'Valor','R',1,'C',false,0,0,false,'T','C');
				
				$pdf->Cell(31,0,'Cargo Fijo','L',0,'L',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($ase_cf_tarifa,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(19,0,number_format($ase_cf_subcont,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($ase_cf_vlrsub,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($ase_cf_vlrcontr,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($ase_cf_precio,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($ase_cf_cant,0,".",","),'',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($ase_cf_valor,2,".",","),'R',1,'R',false,0,0,false,'T','C');

				$pdf->Cell(31,0,'CVNA','L',0,'L',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($ase_cv_tarifa,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(19,0,number_format($ase_cv_subcont,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($ase_cv_vlrsub,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($ase_cv_vlrcontr,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($ase_cv_precio,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($ase_cv_cant,0,".",","),'',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($ase_cv_valor,2,".",","),'R',1,'R',false,0,0,false,'T','C');
				
				$pdf->Cell(110,0,'Total Aseo:','L',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(30,0,number_format($ase_total,2,".",","),1,1,'R',false,0,0,false,'T','C');
			}
			$pdf->SetFont('helvetica', 'B', 8);
			$pdf->Cell(110,0,'TOTAL:','LB',0,'R',false,0,0,false,'T','C');
			$pdf->Cell(30,0,number_format($total_servicios,2,".",","),1,1,'R',false,0,0,false,'T','C');
		}
		//cuadro 5
		{
			$pdf->SetFont('helvetica', 'B', 8);
			$pdf->MultiCell(140,0,'Apreciado Usuario: Si usted no cancela la factura al siguiente dia de la fecha limite de pago se SUSPENDERA EL SERVICIO y se generara cobro por suspensión y reinstalción.',0,'C',false,1,'','',true,0,false,true,19,'T',false);
			$pdf->Cell(140,0,'',0,1,'R',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', '', 6);
			$pdf->Cell(140,0,'Vigilada por la Superintendencia de Servicios Publicos Domiciliarios S.S.P.D.',0,1,'C',false,0,0,false,'T','C');
		}
		//cuadro 6
		{
			$pdf->SetFont('helvetica', '', 10);
			$pdf->Cell(25,0,'Código:','LT',0,'L',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', 'B', 10);
			$pdf->Cell(181,0,$codcliente,'RT',1,'L',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', '', 10);
			$pdf->Cell(25,0,'Suscriptor:','L',0,'L',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', 'B', 10);
			$pdf->Cell(181,0,substr($nomcliente,0,50),'R',1,'L',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', '', 10);
			$pdf->Cell(25,0,'Dirección:','L',0,'L',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', 'B', 10);
			$pdf->Cell(181,0,substr($direccionpredio,0,50),'R',1,'L',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', '', 10);
			$pdf->Cell(25,0,'Periodo:','L',0,'L',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', 'B', 10);
			$pdf->Cell(181,0,$periodofac,'R',1,'L',false,0,0,false,'T','C');
			$pdf->Cell(206,0,'','RL',1,'L',false,0,0,false,'T','C');
			$pdf->Cell(206,0,'','RL',1,'L',false,0,0,false,'T','C');
			$pdf->Cell(206,0,'','RL',1,'L',false,0,0,false,'T','C');
			$pdf->Cell(206,0,'','RL',1,'L',false,0,0,false,'T','C');
			$pdf->Cell(206,0,'','RL',1,'L',false,0,0,false,'T','C');
			$pdf->Cell(206,0,'','RL',1,'L',false,0,0,false,'T','C');
			$pdf->Cell(206,0,'Banco Agrario Cuenta Corriente 345120000525','RLB',1,'C',false,0,0,false,'T','C');
			$pdf->write1DBarcode($codtotn, 'C128',50,207,160, 18, 0.25, $style, 'N');
		}
		//cuadro 7
		{
			//grafico lineal
			//$ydata = array(11,3,8,12,5,1,9,13,5,7);
			//$graph = new Graph(350,250,"auto");
			//$graph->SetScale("textlin");
			//$lineplot = new LinePlot($ydata);
			//$lineplot->SetColor("blue");
			//$graph->Add($lineplot);
			
			$datay = array(11,5,7,12,8,15,6);
			$graph = new Graph(350,220,'auto');
			$graph->SetScale("textlin");
			$graph->yaxis->SetTickPositions(array(0,5,10,15,20,25), array(2.5,7.5,12.5,17.5,22.5));
			$graph->SetBox(false);
			$graph->ygrid->SetFill(false);
			$graph->xaxis->SetTickLabels(array($mes1,$mes2,$mes3,$mes4,$mes5,$mes6,$mes7));
			$graph->yaxis->HideLine(false);
			$graph->yaxis->HideTicks(false,false);
			$b1plot = new BarPlot($datay);
			$graph->Add($b1plot);
			$b1plot->SetColor("white");
			$b1plot->SetFillGradient("#4B0082","white",GRAD_LEFT_REFLECTION);
			$b1plot->SetWidth(35);
			//$graph->title->Set("Bar Gradient(Left reflection)");
			$grafica = 'graficobarras.jpg';
			unlink('informacion/temp/'.$grafica);
			$sArchivo = 'informacion/temp/'.$grafica;
			$graph->Stroke($sArchivo);
			$ruta_relativa = 'informacion/temp/';
			$html = '
			<table cellpadding="1" cellspacing="1" border="1" style="text-align:center;width:70%;">
			<tr><td style="text-align:center;"><img src="'.$ruta_relativa.$grafica.'" border="0" height="120" width="350" align="middle" /></td></tr>
			</table>';
			
			$pdf->SetY(30.3+$yy);
			$pdf->SetX(55+$xx);
			$pdf->SetFont('helvetica', 'B', 7);
			$pdf->Cell(151,0,'DATOS CONSUMOS','RT',1,'C',false,0,0,false,'T','C');
			
			$pdf->SetX(55+$xx);
			$pdf->Cell(151,0,'ACUEDUCTO Y ALCANTARILLADO','R',1,'L',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', '', 7);
			
			$pdf->SetX(55+$xx);
			$pdf->Cell(40,0,'Novedad de Lectura','',0,'C',false,0,0,false,'T','C');
			$pdf->Cell(37,0,'Lectura Anterior','',0,'C',false,0,0,false,'T','C');
			$pdf->Cell(37,0,'Lectura Actual','',0,'C',false,0,0,false,'T','C');
			$pdf->Cell(37,0,'Consumo (m3)','R',1,'C',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', 'B', 7);
			
			$pdf->SetX(55+$xx);
			$pdf->Cell(40,0,'LECTURA INICIAL','',0,'L',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', '', 7);
			$pdf->Cell(37,0,$lectura_anterior,'',0,'C',false,0,0,false,'T','C');
			$pdf->Cell(37,0,$lectura_actual,'',0,'C',false,0,0,false,'T','C');
			$pdf->Cell(37,0,$consumo,'R',1,'C',false,0,0,false,'T','C');
			$pdf->SetX(55+$xx);
			$pdf->Cell(151,0,'','R',1,'L',false,0,0,false,'T','C');
			$pdf->SetX(55+$xx);
			$pdf->Cell(151,0,'','R',1,'L',false,0,0,false,'T','C');
			$pdf->SetY(43.3+$yy);
			$pdf->SetX(55+$xx);
			$pdf->writeHTML($html, 1, 0, 1, 0, '');
			$pdf->SetX(55+$xx);
			
		}
	}

	$pdf->Output('Listadofacturas.pdf', 'I');
?>
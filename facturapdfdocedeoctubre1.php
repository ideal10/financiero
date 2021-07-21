<?php
	require_once("tcpdf2/tcpdf_include.php");
	require('comun.inc');
	require"funciones.inc";
	session_start();
	class MYPDF extends TCPDF 
	{
		public function Header() {}
		public function Footer() 
		{
			
		}
	}
	$pdf = new MYPDF('P','mm','A4', true, 'iso-8859-1', false);
	$pdf->SetDocInfoUnicode (true);
	// set document information
	$pdf->SetCreator(PDF_CREATOR);
	$pdf->SetAuthor('G&CSAS');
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
	for($numfac=$_POST['facturaInicial'];$numfac<=$_POST['facturaFinal'];$numfac++)
	{
		$pdf->AddPage();
		
		////////////////////////////////////////////////////////////
		
		$pdf->SetFont('helvetica', '', 9);
		$pdf->SetY(30+$yy);
		$pdf->Cell(74+$mxcor);
		$pdf->Cell(30,0,date('d/m/Y',strtotime($_POST['fechaimpresion'])),0,0,'L',FALSE);
		
		$pdf->SetFont('helvetica', '', 10);
		$pdf->SetY(40+$yy);
		$pdf->Cell(50+$mxcor);
		$pdf->Cell(30,0,date('d/m/Y',strtotime($_POST['fechainicial'])),0,0,'L',FALSE);
		
		$pdf->SetY(40+$yy);
		$pdf->Cell(74+$mxcor);
		$pdf->Cell(30,0,date('d/m/Y',strtotime($_POST['fechafinal'])),0,0,'L',FALSE);
		
		$pdf->SetY(40+$yy);
		$pdf->Cell(90+$mxcor);
		$pdf->Cell(30,0,$numfac,0,0,'R',FALSE);
		
		////////////////////////////////////////////////////////////
		
		$pdf->SetFont('helvetica', '', 9);
		$pdf->SetY(51+$yy);
		$pdf->Cell(38+$mxcor);
		$pdf->Cell(30,0,$_POST['codigocliente'][$numfac],0,0,'L',FALSE);
		
		$pdf->SetY(51+$yy);
		$pdf->Cell(102+$mxcor);
		$pdf->Cell(30,0,$_POST['estratocliente'][$numfac],0,0,'L',FALSE);
		
		$pdf->SetY(56+$yy);
		$pdf->Cell(38+$mxcor);
		$pdf->Cell(30,0,$_POST['tercerocliente'][$numfac],0,0,'L',FALSE);
		
		$pdf->SetY(56+$yy);
		$pdf->Cell(102+$mxcor);
		$pdf->Cell(30,0,$_POST['usosuelocliente'][$numfac],0,0,'L',FALSE);
		
		$pdf->SetY(61+$yy);
		$pdf->Cell(38+$mxcor);
		$pdf->Cell(30,0,$_POST['direccioncliente'][$numfac],0,0,'L',FALSE);
		
		$pdf->SetY(61+$yy);
		$pdf->Cell(102+$mxcor);
		$pdf->Cell(30,0,$_POST['barriocliente'][$numfac],0,0,'L',FALSE);
		
		////////////////////////////////////////////////////////////
		if($_POST["servicio$numfac"][1][1]!=''){$cargofijo = $_POST["servicio$numfac"][1][1];}
		else {$cargofijo = 0;}
		if($_POST["servicio$numfac"][1][2]!=''){$consumo = $_POST["servicio$numfac"][1][2];}
		else {$consumo = 0;}
		if($_POST["servicio$numfac"][1][4]!=''){$otroscobros = $_POST["servicio$numfac"][1][4];}
		else {$otroscobros=0;}
		if($_POST["servicio$numfac"][1][5]!=''){$subsidios = $_POST["servicio$numfac"][1][5];}
		else {$subsidios = 0;}
		if($_POST["servicio$numfac"][1][6]!=''){$exoneraciones = $_POST["servicio$numfac"][1][6];}
		else {$exoneraciones = 0;}
		if($_POST["servicio$numfac"][1][7]!=''){$contribucion = $_POST["servicio$numfac"][1][7];}
		else {$contribucion = 0;}
		$saldoanterior = 0;
		$saldoafavor = $subsidios + $exoneraciones;
		$otros = $otroscobros + $contribucion;
		
		$pdf->SetFont('helvetica', '', 9);
		
		$pdf->SetY(74+$yy);
		$pdf->Cell(105+$mxcor);
		$pdf->Cell(30,0,$cargofijo,0,0,'R',FALSE);
		
		$pdf->SetY(78+$yy);
		$pdf->Cell(105+$mxcor);
		$pdf->Cell(30,0,$consumo,0,0,'R',FALSE);
		
		$pdf->SetY(82+$yy);
		$pdf->Cell(105+$mxcor);
		$pdf->Cell(30,0,$saldoanterior,0,0,'R',FALSE);
		
		$pdf->SetY(86+$yy);
		$pdf->Cell(105+$mxcor);
		$pdf->Cell(30,0,$saldoafavor,0,0,'R',FALSE);
		
		$pdf->SetY(90+$yy);
		$pdf->Cell(105+$mxcor);
		$pdf->Cell(30,0,$otros,0,0,'R',FALSE);
		
		$pdf->SetY(97+$yy);
		$pdf->Cell(105+$mxcor);
		$pdf->Cell(30,0,array_sum($_POST["servicio$numfac"][1]),0,0,'R',FALSE);
		
		$pdf->SetFont('helvetica', '', 16);
		$pdf->SetY(110+$yy);
		$pdf->Cell(105+$mxcor);
		$pdf->Cell(30,0,array_sum($_POST["servicio$numfac"][1]),0,0,'R',FALSE);
		
		$fechap = explode('-', $_POST['fechalimite']);
		$nuevafecha = "$fechap[2] de ".mesletras($fechap[1])." de $fechap[0]";
		$pdf->SetFont('helvetica', '', 9);
		$pdf->SetY(120+$yy);
		$pdf->Cell(105+$mxcor);
		$pdf->Cell(30,0,$nuevafecha,0,0,'R',FALSE);
		
		////////////////////////////////////////////////////////////
		
		$pdf->SetFont('helvetica', '', 9);
		$pdf->SetY(28+$yy);
		$pdf->Cell(150+$mxcor);
		$pdf->Cell(30,0,$_POST['codigocliente'][$numfac],0,0,'L',FALSE);
		
		$pdf->SetY(38+$yy);
		$pdf->Cell(150+$mxcor);
		$pdf->MultiCell(40,0,$_POST['tercerocliente'][$numfac],0,'L',false,1,'','',true,0,false,true,19,'T',false);
		
		$pdf->SetY(48+$yy);
		$pdf->Cell(150+$mxcor);
		$pdf->MultiCell(40,0,$_POST['direccioncliente'][$numfac],0,'L',false,1,'','',true,0,false,true,19,'T',false);
		
		$pdf->SetFont('helvetica', '', 8);
		$pdf->SetY(64+$yy);
		$pdf->Cell(175+$mxcor);
		$pdf->Cell(30,0,date('d/m/Y',strtotime($_POST['fechaimpresion'])),0,0,'L',FALSE);
		
		$pdf->SetFont('helvetica', '', 10);
		$pdf->SetY(68+$yy);
		$pdf->Cell(150+$mxcor);
		$pdf->Cell(30,0,date('d/m/Y',strtotime($_POST['fechainicial']))."  ".date('d/m/Y',strtotime($_POST['fechafinal'])),0,0,'L',FALSE);
		
		$pdf->SetY(85+$yy);
		$pdf->Cell(150+$mxcor);
		$pdf->Cell(30,0,$numfac,0,0,'R',FALSE);
		
		$pdf->SetFont('helvetica', '', 16);
		$pdf->SetY(100+$yy);
		$pdf->Cell(150+$mxcor);
		$pdf->Cell(30,0,array_sum($_POST["servicio$numfac"][1]),0,0,'R',FALSE);
		
		$pdf->SetFont('helvetica', '', 9);
		$pdf->SetY(115+$yy);
		$pdf->Cell(150+$mxcor);
		$pdf->Cell(30,0,$nuevafecha,0,0,'R',FALSE);
	}

	$pdf->Output('Listadofacturas.pdf', 'I');
?>
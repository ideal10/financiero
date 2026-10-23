<?php
	require('comun.inc');
	require('fpdf.php');
	require "funciones.inc";
	if (session_status() === PHP_SESSION_NONE) { session_start(); }
	require_once("tcpdf/tcpdf_include.php");
	//require_once('barras/tcpdf_include.php');
	date_default_timezone_set("America/Bogota");
	class MYPDF extends TCPDF 
	{

		//Cabecera de página
		function Header()
		{	
    		$linkbd = conectar_v7();
			$linkbd -> set_charset("utf8");
			$sqlr="select *from configbasica where estado='S'";
			//echo $sqlr;
			$res=mysqli_query($linkbd, $sqlr);
			while($row=($res ? mysqli_fetch_row($res) : null))
			{
				$nit=$row[0];
				$rs=$row[1];
			}
	  		//Parte Izquierda
			$this->Image('imagenes/eng.jpg',23,10,25,25);
			$this->SetFont('Helvetica','B',10);
			$this->SetY(10);
			$this->RoundedRect(10, 10, 260, 31, 2.5,'' );
			$this->Cell(0.1);
			$this->Cell(50,31,'','R',0,'L'); 
			$this->SetY(31);
			$this->Cell(0.1);
			$this->Cell(50,5,'',0,0,'C'); 
			$this->SetFont('Helvetica','B',8);
			$this->SetY(35);
			$this->Cell(0.1);
			$this->Cell(50,5,''.$nit,0,0,'C'); //Cuadro Izquierda
	
			//*****************************************************************************************************************************
			$this->SetFont('Helvetica','B',14);
			$this->SetY(12);
			$this->Cell(54.1);
			$this->Cell(200,10,$rs,0,1,'C'); 
			$this->SetFont('Helvetica','B',12);
			$this->SetY(22);
			$this->Cell(54.1);
			$this->Cell(200,8,'AUXILIAR CUENTA CONTABLE',0,1,'C'); 
			$this->SetFont('Helvetica','B',10);
			$this->SetY(30);
			$this->Cell(54);
			$this->Cell(200,5,'Cuenta: '.$_POST['cuenta'].' '.$_POST['ncuenta'],0,0,'C');
			$this->SetY(35);
			$this->Cell(54);
			$this->Cell(200,5,'Desde: '.$_POST['fecha'].' Hasta:'.$_POST['fecha2'],0,0,'C');
	
			//********************************************************************************************************************************
			$this->line(10.1,42,269,42);
			$this->RoundedRect(10,43, 260, 9, 1.2,'' );	
			$this->SetFont('Helvetica','B',9);
			$this->SetY(43);
			$this->Cell(0.1);
			$this->Cell(15,5,'Fecha ',0,0,'C'); 
			$this->SetY(43);
			$this->Cell(10);
			$this->Cell(65,5,'Tipo Comp - No Comp',0,0,'C');
			$this->SetY(43);
        	$this->Cell(75.1);
			$this->Cell(41,5,'Tercero',0,0,'C');
			$this->SetY(43);
        	$this->Cell(101.1);
			$this->Cell(75,5,'CC',0,0,'C');			
			$this->SetY(43);
        	$this->Cell(150.1);
			$this->Cell(31,5,'Saldo Anterior',0,0,'C');
			$this->SetY(43);
        	$this->Cell(177.1);
			$this->Cell(62,5,'Movimiento Periodo',0,0,'C');
			$this->SetY(43);
        	$this->Cell(233.1);
			$this->Cell(31,5,'Saldo Final',0,0,'C');
			$this->SetY(47);
        	$this->Cell(180.1);
			$this->Cell(31,5,'Debitos',0,1,'C');
			$this->SetY(47);
        	$this->Cell(205.1);
			$this->Cell(31,5,'Creditos',0,1,'C');
			$this->line(10.1,53,269,53);
			$this->ln(4);
			//***********************************************************************************************************************************
		}
		//Pie de página
		function Footer()
		{

			$this->SetY(-15);
			$this->SetFont('Helvetica','I',10);
			$this->Cell(0, 10, 'Impreso por: Software - Ideal 10 SAS. Pagina '.$this->getAliasNumPage().' de '.$this->getAliasNbPages(), 0, false, 'R', 0, '', 0, false, 'T', 'M');
		}
	}

	$pdf = new MYPDF('L','mm','Letter', true, 'iso-8859-1', false);// create new PDF document // Orientacion del pdf
	$pdf->SetDocInfoUnicode (true); 
	// set document information
	$pdf->SetCreator(PDF_CREATOR);
	$pdf->SetAuthor('Ideal10sas');
	$pdf->SetTitle('Certificados');
	$pdf->SetSubject('Certificado de Disponibilidad');
	$pdf->SetKeywords('TCPDF, PDF, example, test, guide');
	$pdf->SetMargins(10, 60, 10);// set margins // Posicion de los valores de cada columna
	$pdf->SetHeaderMargin(90);// set margins
	$pdf->SetFooterMargin(20);// set margins
	$pdf->SetAutoPageBreak(TRUE, 20);// set auto page breaks
	// set some language-dependent strings (optional)
	if (@file_exists(dirname(__FILE__).'/lang/spa.php')) 
	{
		require_once(dirname(__FILE__).'/lang/spa.php');
		$pdf->setLanguageArray($l);
	}
	
	$pdf->AddPage();

	$pdf->SetFont('Times','',8);

	$pdf->SetAutoPageBreak(true,10);

	$pdf->SetY(54);   
	$con=0;

	//while ($con<15)
	while ($con<count(is_array($_POST['tipocomps'] ?? null) ? $_POST['tipocomps'] : []))
	{
		if ($con%2==0)
		{
			$pdf->SetFillColor(255,255,255);
		}
		else
		{
			$pdf->SetFillColor(245,245,245);
		}
	

		$pdf->Cell(15,4,''.$_POST['fechas'][$con],0,0,'L',1);//descrip

		$pdf->Cell(65,4,substr(''.$_POST['tipocomps'][$con].'-'.$_POST['ncomps'][$con],0,50),0,0,'L',1);//descrip

		$pdf->Cell(60,4,''.$_POST['terceros'][$con].' - '.substr($_POST['nterceros'][$con],0,50),0,0,'L',1);//descrip
		
		$pdf->Cell(2,4,''.$_POST['ccs'][$con],0,0,'R',1);//descrip

		$pdf->Cell(31,4,''.number_format((float)($_POST['saldanteriores'][$con] ?? 0),2),0,0,'R',1);//descrip
		$pdf->Cell(30,4,''.number_format((float)($_POST['debitos'][$con] ?? 0),2),0,0,'R',1);//descrip

		$pdf->Cell(25,4,''.number_format((float)($_POST['creditos'][$con] ?? 0),2),0,0,'R',1);//descrip

		$pdf->Cell(31,4,''.number_format((float)($_POST['nuevosaldos'][$con] ?? 0),2),0,0,'R',1);
		$pdf->ln(4);	

		$con=$con+1;
	}
	$pdf->ln(6);	
	$pdf->SetFont('Times','B',10);

	$pdf->Cell(141,5,'Total','T',0,'R');
	$pdf->Cell(30,5,''.number_format((float)($_POST['totiniciales'] ?? 0),2,".",","),'T',0,'R');
	$pdf->Cell(31,5,''.number_format((float)($_POST['sumadebitos'] ?? 0),2,".",","),'T',0,'R');
	$pdf->Cell(25,5,''.number_format((float)($_POST['sumacreditos'] ?? 0),2,".",","),'T',0,'R');
	$pdf->Cell(31,5,''.number_format((float)($_POST['totnuevosaldos'] ?? 0),2,".",","),'T',0,'R');

	$pdf->Output();
?> 



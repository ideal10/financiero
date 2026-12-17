<?php
/**
 * RETIRED: the identified income receipt is now printed from
 * tesoreria/recaudos/identificar/ver/{number}
 * (Modules\Tesoreria\RecaudoPorClasificar\Identificacion\IdentificacionPdf),
 * with every line of the identification. Nothing links to this page any more,
 * so it answers 410 Gone; the code below is kept only as a record.
 */
http_response_code(410);
exit;
?>
<?php
	require_once("tcpdf/tcpdf_include.php");
	require('comun.inc');
	require "funciones.inc";
	if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
   	date_default_timezone_set("America/Bogota");
	//*****las variables con los contenidos***********
	//**********pdf*******
	//$pdf=new TCPDF('P','mm','Letter'); 
	class MYPDF extends TCPDF
	{

		//Cabecera de página
		public function Header()
		{	
			$linkbd=conectar_v7();
			$linkbd -> set_charset("utf8");
			$sqlr="select * from configbasica where estado='S'";
			//echo $sqlr;
			$res=mysqli_query($linkbd,$sqlr);
			while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
			{
				$nit=$row[0];
				$rs=$row[1];
 			}

			 if($_POST['estado']!='ACTIVO')
			 {
				 $this->StartTransform();
				 $this->SetY(18);
				 $this->Setx(64);
				 $this->SetFont('helvetica','B',66);
				 $this->SetTextColor(255,192,203);
				 $this->Rotate(7);
				 $this->Cell(10,0,''.$_POST['estado'],0,0,'L',false,0,0,false,'T','C');
				 $this->StopTransform();
			 }
			 $this->SetTextColor(0,0,0);
			
			//Parte Izquierda
			$this->Image(App\Storage\Branding::path('imagenes/eng.jpg'),23,10,25,25);
			$this->SetFont('helvetica','B',10);
			$this->SetY(10);
			$this->RoundedRect(10, 10, 195, 31, 2,'1111','');
			$this->Cell(0.1);
			$this->Cell(50,31,'','R',0,'L'); 
			$this->SetY(31);
			$this->Cell(0.1);
			$this->Cell(50,5,''.$rs,0,0,'C'); 
			$this->SetFont('helvetica','B',8);
			$this->SetY(35);
			$this->Cell(0.1);
			$this->Cell(50,5,''.$nit,0,0,'C'); //Cuadro Izquierdawsx
	
			//*****************************************************************************************************************************
			$this->SetFont('helvetica','B',14);
			$this->SetY(10);
			$this->Cell(50.1);
			$this->Cell(145,31,'',0,1,'C'); 

			$this->SetY(10);
			$this->Cell(50.1);
			$this->Cell(107,25,'RECIBO INGRESOS IDENTIFICADOS',0,0,'C'); 
			//************************************
			$this->SetFont('helvetica','B',9);
	
			$this->SetY(26);
			$this->Cell(157.1);
			$this->Cell(38,15,'','LT',0,'L');
	
	 		$this->SetFont('helvetica','B',10);
	
			$this->SetY(26);
			$this->Cell(50.2);
			$this->multiCell(110.7,7,''.$_POST['concepto'].' Cta:'.$_POST['cb'],'T','L');
			
			$this->SetY(27);
			$this->Cell(158);
			$this->Cell(35,5,'NUMERO : '.$_POST['idcomp'],0,0,'L');
			$this->SetY(35);
			$this->Cell(158);
			$this->Cell(35,5,'FECHA: '.$_POST['fecha'],0,0,'L');

		}
		//Pie de página
		public function Footer()
		{

			$this->SetY(-15);
			$this->SetFont('helvetica','I',10);
			$this->Cell(0,10,'Pagina '.$this->PageNo().' de {:ptp:}',0,0,'R'); // el parametro {:ptp:}
		}
	}

	//Creación del objeto de la clase heredada
	//$pdf=new PDF('P','mm',array(210,140));
	$pdf = new MYPDF('P','mm','Letter', true, 'iso-8859-1', false);
	$pdf->SetDocInfoUnicode (true); 
	$pdf->AddPage();

	$pdf->SetAutoPageBreak(true,20);
	$pdf->SetCreator(PDF_CREATOR);
	$pdf->SetAuthor('G&CSAS');
	$pdf->SetTitle('Modulo Tesoreria');
	$pdf->SetSubject('Recibo de Caja');
	$pdf->SetKeywords('TCPDF, PDF, example, test, guide');
	$pdf->SetMargins(10, 42, 10);// set margins
	$pdf->SetHeaderMargin(42);// set margins
	$pdf->SetFooterMargin(20);// set margins
	$pdf->SetAutoPageBreak(TRUE, 20);// set auto page breaks
	// set some language-dependent strings (optional)
	if (@file_exists(__DIR__.'/lang/spa.php')) 
	{
		require_once(__DIR__.'/lang/spa.php');
		$pdf->setLanguageArray($l);
	}

	$pdf->SetFont('helvetica','B',12);
	//$pdf->SetFillColor(255,255,153);				
	$pdf->SetY(46);   
	$pdf->cell(120);
	$pdf->cell(27,8,'VALOR: ',0,0,'R');
	$pdf->RoundedRect(157, 46 ,48 , 8, 2,'1111','');
	$pdf->cell(48,8,'$'.$_POST['totalcf'],0,0,'R');

	$pdf->SetFont('helvetica','B',10);

	$pdf->SetY(54);   

	//cuadro

	//$pdf->cell(195,22,'',1,0);
	$pdf->SetFillColor(255,255,255);
	$pdf->SetY(55);
	$pdf->cell(0.2);
	$pdf->cell(35,5,'CONTRIBUYENTE: ',0,0,'L',1);
	$pdf->SetFont('helvetica','',10);
	$pdf->cell(165,5,''.substr(ucwords(strtolower($_POST['ntercero'])),0,100),0,0,'L',1);


	$pdf->SetY(60); 
	$pdf->cell(0.2);  
	$pdf->SetFillColor(245,245,245);
	$pdf->SetFont('helvetica','B',10);
	$pdf->cell(29,5,'C.C. o NIT: ',0,0,'L',1);
	$pdf->SetFont('helvetica','',10);
	$pdf->cell(165.5,5,''.$_POST['tercero'],0,0,'L',1);

	$pdf->SetY(65); 
	$pdf->cell(0.2);  
	$pdf->SetFillColor(255,255,255);
	$pdf->SetFont('helvetica','B',10);
	$pdf->cell(29,5,'LA SUMA DE: ',0,0,'L',1);
	$pdf->SetFont('helvetica','',8);
	$pdf->cell(165,5,''.$_POST['letras'],0,0,'L',1);

	$pdf->SetY(70);
	$pdf->cell(0.2);   
	$pdf->SetFillColor(245,245,245);
	$pdf->cell(0.01);
	$pdf->SetFont('helvetica','B',10);

	$pdf->RoundedRect(10, 54 ,195 , 18, 2,'1111','');

	$pdf->ln(4);	
	$pdf->cell(156,5,'DESCRIPCION ','B',0,'C',0);
	$pdf->cell(39,5,'VALOR ','LB',1,'C',0);
	$pdf->ln(1);
	$pdf->cell(0.1);
	$pdf->SetFont('helvetica','I',10);
	$con=0;
	//while ($con<<count($_POST[balan]))
	while ($con<10)
	{	
		if ($con%2==0)
		{
			$pdf->SetFillColor(245,245,245);
		}
		else
		{
			$pdf->SetFillColor(255,255,255);
		}
		if ($_POST['dcoding'][$con]!='')
		{
			$pdf->Cell(156,4,''.$_POST['dcoding'][$con]." - ".substr(ucwords(strtolower($_POST['dncoding'][$con])),0,70),0,0,'L',1);//descrip
			$pdf->Cell(39,4,''.number_format((float) ($_POST['dvalores'][$con] ?? 0),2),0,0,'R',1);
		}
		else
		{
		 	$pdf->Cell(156,4,'',0,0,'L',1);//descrip
			$pdf->Cell(39,4,'',0,0,'L',1);
		}
		$pdf->ln(4);
 		$con=$con+1;   
	}
	$niy=$pdf->Gety();
	$pdf->RoundedRect(10, 73 ,195 ,$niy-73 , 2,'1111','');

	$pdf->SetFont('helvetica','B',7);
	$pdf->ln(10);
	$pdf->cell(60);
	$pdf->Cell(80,5,'RECIBIDO Y SELLO','T',0,'C');

	$pdf->sety(78);

	$ny=$niy-78;
	$pdf->cell(156,$niy-78,'',0,0);
	$pdf->cell(39,$niy-78,'','L',0);

//********************************************************************************************************************************
	//$pdf->SetY(77); //**********CUADRO
    //$pdf->Cell(5);
   // $pdf->Cell(185,44,'',1,0,'R');

//***********************************************************************************************************************************************
//************************************************************************************************************************************************
	
//**********************************************************************************************************
$pdf->Output();
?> 



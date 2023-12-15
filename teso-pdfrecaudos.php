<?php
//V 1000 12/12/16 
	require_once("tcpdf/tcpdf_include.php");
	require('comun.inc');
	session_start();
	date_default_timezone_set("America/Bogota");
	//*****las variables con los contenidos***********
	//**********pdf*******
	//$pdf=new FPDF('P','mm','Letter'); 
	class MYPDF extends TCPDF 
	{
		//Cabecera de página
		function Header()
		{	
			$linkbd=conectar_v7();
			$sqlr="select *from configbasica where estado='S'";
			//echo $sqlr;
			$res=mysqli_query($linkbd,$sqlr);
			while($row=mysqli_fetch_row($res))
			{
				$nit=$row[0];
				$rs=$row[1];
			}
			if ($_POST['estadoc']=='ANULADO'){
				$this->Image('imagenes/anulado.jpg',50,15,100,40);
			}
			//Parte Izquierda
			$this->Image('imagenes/eng.jpg',18,12,30,30);
			$this->SetFont('helvetica','B',12);
			$this->SetY(10);
			$this->RoundedRect(10, 10, 195, 31, 2,'' );
			$this->Cell(0.1); //Cuadro Izquierdawsx
			$this->Cell(50,31,'','R',0,'L'); 	
			$this->SetY(5);
			$this->Cell(0.1);
			$this->Cell(200,16,''.$rs,0,0,'C'); 
			
			$this->SetFont('helvetica','B',8);
			$this->SetY(15);
			$this->Cell(0.1);
			$this->Cell(200,4,''.$nit,0,0,'C');
			
			//*****************************************************************************************************************************
			$this->SetFont('helvetica','B',12);
			$this->SetY(10);
			$this->Cell(50.1);
			$this->Cell(145,31,'',0,1,'C'); 

			$this->SetY(10);
			$this->Cell(50.1);
			$this->Cell(107,26,'RECIBO LIQUIDACION RECAUDOS',0,0,'C'); 
			//************************************
			$this->SetFont('helvetica','B',10);
			
			$this->SetY(26);
			$this->Cell(157.1);
			$this->Cell(38,15,'','LT',0,'L');
			
			$this->SetFont('helvetica','B',10);
			
			$this->SetY(26);
			$this->Cell(50.2);
			$this->multiCell(110.7,7,''.$_POST['concepto'],'T','L');
			
			$this->SetY(27);
			$this->Cell(158);
			$this->Cell(35,5,'NUMERO : '.$_POST['idcomp'],0,0,'L');
			$this->SetY(35);
			$this->Cell(158);
			$this->Cell(35,5,'FECHA: '.$_POST['fecha'],0,0,'L');
		}
		//Pie de página
		function Footer()
		{
			$linkbd = conectar_v7();
			$linkbd -> set_charset("utf8");
			$sqlr="SELECT direccion,telefono,web,email FROM configbasica WHERE estado='S'";
			$resp=mysqli_query($linkbd, $sqlr);
			$user = $_SESSION['nickusu'];	
			$fecha = date("Y-m-d H:i:s");
			$ip = $_SERVER['REMOTE_ADDR'];
			$useri = $_POST['user'];
			while($row=mysqli_fetch_row($resp))
			{
				$direcc=strtoupper($row[0]);
				$telefonos=$row[1];
				$dirweb=strtoupper($row[3]);
				$coemail=strtoupper($row[2]);
			}
			if($direcc!=''){$vardirec="Dirección: $direcc, ";}
			else {$vardirec="";}
			if($telefonos!=''){$vartelef="Telefonos: $telefonos";}
			else{$vartelef="";}
			if($dirweb!=''){$varemail="Email: $dirweb, ";}
			else {$varemail="";}
			if($coemail!=''){$varpagiw="Pagina Web: $coemail";}
			else{$varpagiw="";}
			
			$txt = <<<EOD
			$vardirec $vartelef
			$varemail $varpagiw
			EOD;
			$this->SetFont('helvetica', 'I', 7);
			$this->Cell(190,7,'','T',0,'T');
			$this->ln(1);
			$this->Write(0, $txt , '', 0, 'C', true, 0, false, false, 0);
			//$this->Cell(12, 7, 'Hecho por: '.$useri, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(15, 7, 'Impreso por: '.$user, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(57, 7, 'IP: '.$ip, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(50, 7, 'Fecha: '.$fecha, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(54, 7, 'IDEAL.10 S.A.S', 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(25, 7, 'Pagina '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
		}
	}

	//Creación del objeto de la clase heredada
	//$pdf=new PDF('P','mm',array(210,140));
	$pdf = new MYPDF('P','mm','Letter', true, 'iso-8859-1', false);
	$pdf->SetDocInfoUnicode (true); 
	// set document information
	$pdf->SetCreator(PDF_CREATOR);
	$pdf->SetAuthor('IDEALSAS');
	$pdf->SetTitle('Certificados');
	$pdf->SetSubject('BALANCE DE PRUEBA');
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
	$pdf->AddPage();

	$pdf->SetAutoPageBreak(true,20);

	$pdf->SetFont('helvetica','B',12);
	//$pdf->SetFillColor(255,255,153);				
	$pdf->SetY(46);   
	$pdf->cell(120);
	$pdf->cell(27,8,'VALOR: ',0,0,'R');
	$pdf->RoundedRect(157, 46 ,48 , 8, 2,'' );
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

	$pdf->RoundedRect(10, 54 ,195 , 18, 2,'' );

	$pdf->ln(4);	
	$pdf->cell(156,5,'DESCRIPCION ','B',0,'C',0);
	$pdf->cell(39,5,'VALOR ','LB',1,'C',0);
	$pdf->ln(1);
	$pdf->cell(0.1);
	$pdf->SetFont('helvetica','I',10);
	$con=0;
	//while ($con<<count($_POST[balan]))
	while ($con<10)
	{	if ($con%2==0)
		{$pdf->SetFillColor(245,245,245);
		}
		else
		{$pdf->SetFillColor(255,255,255);
		}
		if ($_POST['dcoding'][$con]!='')
		{
		$pdf->Cell(156,4,''.$_POST['dcoding'][$con]." - ".substr(ucwords(strtolower($_POST['dncoding'][$con])),0,70),0,0,'L',1);//descrip
		$pdf->Cell(39,4,''.number_format($_POST['dvalores'][$con],2),0,0,'R',1);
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
	$pdf->RoundedRect(10, 73 ,195 ,$niy-73 , 2,'' );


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

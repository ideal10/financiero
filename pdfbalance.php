<?php
	//V 1000 12/12/16 
	//require('fpdf.php');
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
    		$linkbd = conectar_v7();
			$linkbd -> set_charset("utf8");
			$sqlr="select *from configbasica where estado='S'";
			$res=mysqli_query($linkbd, $sqlr);
			while($row=mysqli_fetch_row($res))
			{
				$nit=$row[0];
				$rs=$row[1];
			}
	  		//Parte Izquierda
			$this->Image('imagenes/eng.jpg',23,10,25,25);
			$this->SetFont('helvetica','B',8);
			$this->SetY(10);
			$this->RoundedRect(10, 10, 199, 31, 2.5,'' );
			$this->Cell(0.1);
			$this->Cell(50,31,'','R',0,'L'); 
			$this->SetY(31);
			$this->Cell(0.1);
			$this->SetFont('helvetica','B',8);
			$this->SetY(35);
			$this->Cell(0.1);
			//*****************************************************************************************************************************
			$this->SetFont('helvetica','B',12);
			$this->SetY(6);
			$this->Cell(50.1);
			$this->Cell(149,21,strtoupper($rs),0,1,'C'); 
			$this->SetFont('helvetica','B',12);
			$this->SetY(12);
			$this->Cell(50.1);
			$this->Cell(149,21,$nit,0,1,'C'); 
			$this->line(60.1,27,209,27);
			$this->SetY(27);
			$this->Cell(50.1);
			$this->Cell(100,14,'BALANCE DE PRUEBA','R',0,'C');
			$this->SetFont('helvetica','B',9);
			$this->SetY(28);
			$this->Cell(150);
			$this->Cell(45,5,'Cuenta: '.$_POST['cuenta1'].' - Cuenta: '.$_POST['cuenta2'],0,0,'L');
			$this->SetY(32);
			$this->Cell(150);
			$this->Cell(45,5,'Desde: '.$_POST['fecha'],0,0,'L');
			$this->SetY(36);
			$this->Cell(150);
			$this->Cell(45,5,'Hasta:'.$_POST['fecha2'],0,0,'L');
			$this->SetY(35);
			$this->Cell(54);
			if(isset($_POST['cc']) ){
				if(!empty($_POST['cc'])){
					$sqlr="select nombre from centrocosto where estado='S' AND id_cc='$_POST[cc]' ";
					$res=mysqli_query($linkbd, $sqlr);
					$row = mysqli_fetch_row($res);
					$this->Cell(135,5,'Centro de Costo: '.$row[0],0,0,'C');
				}
			}
	
	
			//********************************************************************************************************************************
			$this->line(10.1,42,209,42);
			$this->RoundedRect(10,43, 199, 9, 1.2,'' );	
			$this->SetFont('helvetica','B',10);
			$this->SetY(43);
			$this->Cell(0.1);
			$this->Cell(22,5,'Cod. Cuenta ',0,0,'C'); 
			$this->SetY(43);
			$this->Cell(22.1);
			$this->Cell(53,5,'Nombre de la Cuenta',0,0,'C');
			$this->SetY(43);
        	$this->Cell(75.1);
			$this->Cell(31,5,'Saldo Anterior',0,0,'C');
			$this->SetY(43);
        	$this->Cell(106.1);
			$this->Cell(62,5,'Movimiento Mes',0,0,'C');
			$this->SetY(43);
        	$this->Cell(168.1);
			$this->Cell(31,5,'Saldo Final',0,0,'C');
			$this->SetY(47);
        	$this->Cell(106.1);
			$this->Cell(31,5,'Debitos',0,1,'C');
			$this->SetY(47);
        	$this->Cell(137.1);
			$this->Cell(31,5,'Creditos',0,1,'C');
			$this->line(10.1,53,209,53);
			$this->ln(4);
			//***********************************************************************************************************************************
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

	$pdf->SetFont('Times','',10);


	$pdf->SetAutoPageBreak(true,20);



	$pdf->SetY(54);   
	$con=0;


	//while ($con<15)
	while ($_POST['dcuentas'] != null && $con<count($_POST['dcuentas']))
	{	
		if ($con%2==0)
		{
			$pdf->SetFillColor(255,255,255);
		}
		else
		{
			$pdf->SetFillColor(245,245,245);
		}
	

    	$pdf->Cell(22,4,''.$_POST['dcuentas'][$con],0,0,'L',1);//descrip

    	$pdf->Cell(53,4,substr(''.$_POST['dncuentas'][$con],0,25),0,0,'L',1);//descrip

		$pdf->Cell(31,4,''.($_POST['dsaldoant'][$con]),0,0,'R',1);//descrip

    	$pdf->Cell(31,4,''.($_POST['ddebitos'][$con]),0,0,'R',1);//descrip

    	$pdf->Cell(31,4,''.($_POST['dcreditos'][$con]),0,0,'R',1);//descrip

  		$pdf->Cell(31,4,''.($_POST['dsaldo'][$con]),0,0,'R',1);
		$pdf->ln(4);	

		$con=$con+1;
	}
	$pdf->ln(6);	
	$pdf->SetFont('Times','B',10);

	$pdf->Cell(75,5,'Total','T',0,'R');
	$pdf->Cell(31,5,''.number_format($_POST['tsaldoant'],2,".",","),'T',0,'R');
	$pdf->Cell(31,5,''.number_format($_POST['tdebito'],2,".",","),'T',0,'R');
	$pdf->Cell(31,5,''.number_format($_POST['tcredito'],2,".",","),'T',0,'R');
	$pdf->Cell(31,5,''.number_format($_POST['tsaldofinal'],2,".",","),'T',0,'R');

	$pdf->Output();
?> 



<?php
	require 'fpdf.php';
	require_once("tcpdf/tcpdf_include.php");
	require 'comun.inc';
	date_default_timezone_set("America/Bogota");
	//**********pdf*******
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

	$sqlD = "DELETE FROM tesorecaudo_factura_elec WHERE id_tesorecaudo = '".$_POST['idcomp']."'";
	mysqli_query($linkbd, $sqlD);

	$sqlI = "INSERT INTO tesorecaudo_factura_elec (id_tesorecaudo, factura_electronica) VALUE ('".$_POST['idcomp']."', '".$_POST['facturaElectronica']."')";
	mysqli_query($linkbd, $sqlI);

	$sqlr="Select * from configbasica";
	$resp = mysqli_query($linkbd, $sqlr);
	while ($row = mysqli_fetch_row($resp)){
		$nit = $row[0];
		$razon = $row[1];
		$direccion = $row[2];
		$telefono = $row[3];
		$web = $row[4];
		$_POST['email']=$row[5];
		$ntercero=$row[6];
		$fecharesol=$row[8];
		$resolucion=$row[9];
		$tipofact=$row[11];
		$rangofact=$row[12];
		$tercero=$row[13];
		$dpto=$row[14];
		$mnpio=$row[15];
	}
	$sqlr = "Select codver,direccion,telefono,celular,email,depto,mnpio from terceros where cedulanit='$_POST[tercero]'";
	$resp = mysqli_query($linkbd,$sqlr);
	while ($r = mysqli_fetch_row($resp)){
		$_POST['codver']=$r[0];
		$_POST['dircli']=$r[1];
		$_POST['telcli']=$r[2];
		$_POST['telcli'].=" ".$r[3];
		$_POST['emailcli']=$r[4];
		$_POST['deptocli']=$r[5];
		$_POST['mnpiocli']=$r[6];
	}
	if($_POST['codver']!=""){
		$_POST['tercero'].='-'.$_POST['codver'];
	}
	//$pdf=new FPDF('P','mm','Letter');
	class MYPDF extends TCPDF
	{
		//Cabecera de p�gina
		function Header()
		{
			//Logo
			$razon ='';
			$this->Image('imagenes/eng.jpg',20,10,25,25);
			$this->SetFont('helvetica','B',18);
			$this->SetY(5);
			$this->Cell(180,20,''.$razon,0,0,'C');
			$this->SetFont('helvetica','B',12);
			$this->SetY(17);
			$this->Cell(42);
			$this->Cell(96,6,'SECRETARIA DE HACIENDA MUNICIPAL',0,0,'C');
			$this->SetFont('helvetica','B',10);
			$this->SetY(22);
			$this->Cell(42);
			$this->Cell(96,6,'DIRECCION DE IMPUESTOS MUNICIPALES',0,0,'C');
	
	
			if ($_SESSION['cabec'][8]==1){
				   // $this->Image('anulado.jpg',60,75,100,100);
			}
			//******************
			$this->SetFont('helvetica','B',14);
			$this->SetY(14);
			$this->Cell(141);
			$this->Cell(55,10,' FACTURA DE VENTA',1,1,'L','0');
			//************************************
			$this->SetFont('times','B',14);
			$this->SetY(24);
			$this->Cell(141);
			$this->Cell(55,10,$_POST['facturaElectronica'],1,0,'C',0);

			//*****************************************************************************************************************************************
			//*************************************************************************************************************************************
			$this->SetFont('helvetica','B',11);
			$this->SetY(45);
			$this->Cell(10);
			$this->Cell(185,7,'Señores: ',1,1,'L');
			//...................................................................
			$this->SetFont('helvetica','I',8);
			$this->SetY(45);
			$this->Cell(30);
			
			$this->MultiCell(120,7,''.$_POST['ntercero'],0,'L',0,0,'','',true,0,false,true,0,'M',true);
			//*************************************************************
			$this->SetFont('helvetica','B',11);
			$this->SetY(52);
			$this->Cell(10);
			$this->Cell(140,7,'Direccion: ',1,0,'L');

			$this->SetFont('helvetica','B',11);
			$this->SetY(52);
			$this->Cell(70);
			$this->Cell(80,7,'Correo: ',1,0,'L');

			$this->SetFont('helvetica','I',12);
			$this->SetY(52);
			$this->Cell(85);
			$this->Cell(80,7,''.$_POST['emailcli'],0,0,'L');
			//.................................................................
			$this->SetFont('helvetica','I',8);
			$this->SetY(52);
			$this->Cell(30);
			$this->MultiCell(40,7,''.$_POST['dircli'],0,'L',false,0,'','',true,0,false,true,0,'M',true);
			//***************************************************************
			$this->SetFont('helvetica','B',11);
			$this->SetY(59);
			$this->Cell(10);
			$this->Cell(60,7,'NIT: ',1,0,'L');
			//...................................................................
			$this->SetFont('helvetica','I',8);
			$this->SetY(59);
			$this->Cell(20);
			$this->Cell(60,7,''.$_POST['tercero'],0,0,'L');
			//***************************************************************
			$this->SetFont('helvetica','B',11);
			$this->SetY(66);
			$this->Cell(10);
			$this->Cell(185,10,'Concepto: ',1,0,'L');
			//*******
			$this->SetFont('helvetica','I',7);
			$this->SetY(66);
			$this->Cell(32);
			$this->MultiCell(163,10,''.$_POST['concepto'],0,'L',false,0,'','',true,0,false,true,0,'M',true);

			//******************************************************************
			$this->SetFont('helvetica','B',11);
			$this->SetY(59);
			$this->Cell(70);
			$this->Cell(80,7,'Tel: ',1,0,'L');
			//...........................................................
			$this->SetFont('helvetica','I',12);
			$this->SetY(59);
			$this->Cell(80);
			$this->Cell(80,7,''.$_POST['telcli'],0,0,'L');
			//***************************************************************
			$this->SetY(45);
			$this->Cell(150);
			$this->Cell(45,14,' ',1,0,'L');//CUADRO
			$this->SetFont('helvetica','B',11);
			$this->SetY(45);
			$this->Cell(150);
			$this->Cell(45,7,'Fecha:',0,0,'L');
			//.......................................................
			$this->SetFont('helvetica','I',8);
			$this->SetY(45);
			$this->Cell(165);
			$this->Cell(45,7,''.$_POST['fecha'],0,0,'L');
			//            //****************************************************************
			$this->SetFont('helvetica','B',11);
			$this->SetY(52);
			$this->Cell(150);
			$this->Cell(45,7,' ',0,0,'L');//vence
			//............................................................
			$this->SetFont('helvetica','I',12);
			$this->SetY(52);
			$this->Cell(165);
			$this->Cell(45,7,'Bogota',0,0,'L');
	//***********************************************************************************************************
	$this->SetFont('helvetica','B',11);
	$this->SetY(77);
	$this->Cell(10);
	$this->Cell(15,7,'Cod. ',1,0,'C','0');
	//************************************
 	$this->SetY(77);
	$this->Cell(25);
	$this->Cell(105,7,'Descripcion ',1,0,'C','0');
		//************************************
	$this->SetY(77);
	$this->Cell(130);
	$this->Cell(15,7,'Cant. ',1,0,'C','0');
	//************************************
	$this->SetY(77);
	$this->Cell(145);
	$this->Cell(25,7,'V/Unit.',1,0,'C','0');
	//************************************
	$this->SetY(77);
	$this->Cell(170);
	$this->Cell(25,7,'V/Total',1,1,'C','0');
	//************************************
	
	
	//***********************************************************************************************************

	
}

//Pie de p�gina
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
	$this->SetX(10);
	$this->Cell(190,7,'','T',0,'T');
	$this->ln(1);
	$this->Write(0, $txt , '', 0, 'C', true, 0, false, false, 0);
	//$this->Cell(12, 7, 'Hecho por: '.$useri, 0, false, 'C', 0, '', 0, false, 'T', 'M');
	$this->Cell(20, 7, 'Impreso por: '.$user, 0, false, 'C', 0, '', 0, false, 'T', 'M');
	$this->Cell(57, 7, 'IP: '.$ip, 0, false, 'C', 0, '', 0, false, 'T', 'M');
	$this->Cell(50, 7, 'Fecha: '.$fecha, 0, false, 'C', 0, '', 0, false, 'T', 'M');
	$this->Cell(54, 7, 'IDEAL.10 S.A.S', 0, false, 'C', 0, '', 0, false, 'T', 'M');
	$this->Cell(25, 7, 'Pagina '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
}
}

//Creaci�n del objeto de la clase heredada

	$pdf = new MYPDF('P','mm','Letter', true, 'iso-8859-1', false);// create new PDF document
	$pdf->SetDocInfoUnicode (true); 
	// set document information
	$pdf->SetCreator(PDF_CREATOR);
	$pdf->SetAuthor('G&CSAS');
	$pdf->SetTitle('Modulo Tesoreria');
	$pdf->SetSubject('Recibo de Caja');
	$pdf->SetKeywords('TCPDF, PDF, example, test, guide');
	$pdf->SetMargins(4, 42, 4);// set margins
	$pdf->SetHeaderMargin(42);// set margins
	$pdf->SetFooterMargin(20);// set margins
	$pdf->SetAutoPageBreak(TRUE, 20);// set auto page breaks
	// set some language-dependent strings (optional)
	if (@file_exists(dirname(__FILE__).'/lang/spa.php')) 
	{
		require_once(dirname(__FILE__).'/lang/spa.php');
		$pdf->setLanguageArray($l);
	}
	// ---------------------------------------------------------
	$pdf->AddPage();

		$pdf->SetFont('helvetica','',9);
		for($i=0;$_POST['dcoding'] != null && $i<count($_POST['dcoding']);$i++)
		{
		 if($_POST['dcoding'][$i]!="" && $_POST['dcoding'][$i] != 'P08')
		  {	
			$pdf->SetY(81+($i*3.7));
			$pdf->Cell(10);
			$pdf->Cell(15,10,$_POST['dcoding'][$i],0,1,'C');//codigo
			$pdf->SetY(81+($i*3.7));
			$pdf->Cell(25);
			$pdf->Cell(105,10,ucfirst(strtolower($_POST['dncoding'][$i])),0,1);//descrip
			$pdf->SetY(81+($i*3.7));
			$pdf->Cell(130);
			$pdf->Cell(15,10,$_POST['dcan'][$i],0,1,'C');//cant
			$pdf->SetY(81+($i*3.7));
			$pdf->Cell(145);
			$pdf->Cell(25,10,number_format($_POST['dvalores'][$i],2,",","."),0,1,'R');//v/u
			$pdf->SetY(81+($i*3.7));
			$pdf->Cell(170);
			$pdf->Cell(25,10,number_format($_POST['dvalores'][$i],2,",","."),0,1,'R');//v/tot
			$totalSinIva += $_POST['dvalores'][$i];
		  }
		 else
		 {
			 $totaliva = $_POST['dvalores'][$i];
		 }
			//echo  $totaliva."holadfeda <br>";
		}
//********************************************************************
	 //$pdf->SetFont('helvetica','B',8);
	 //$pdf->Cell(30);
	 //$pdf->Cell(20,5,'Empresa:',0,0,'R');//
	 //$pdf->SetFont('helvetica','I',9);
	 //$pdf->Cell(20,5,''.$_SESSION[cabec][20],0,1,'L');// 
	 
	  //$pdf->SetFont('helvetica','B',8);
	  //$pdf->Cell(30);
	  //$pdf->Cell(20,5,'Tipo de Servicio:',0,0,'R');//
	  //$pdf->SetFont('helvetica','I',9);
	  //$pdf->Cell(20,5,'.'.$_SESSION[cabec][11],0,1,'L');//
		 
	  
	   

//********************************************************************************************************************************

		$pdf->SetFont('helvetica','B',11);
	$pdf->SetY(205); //****SUBTOTAL
	$pdf->Cell(165);
	$pdf->Cell(30,6,'$ '.number_format($totalSinIva,1,",","."),1,0,'R');
	$pdf->SetY(211); //****IVA
	$pdf->Cell(165);
	$pdf->Cell(30,6,'$ '.number_format($totaliva,1,",","."),1,0,'R');
	$pdf->SetFont('helvetica','B',12);
	$pdf->SetY(217); //***TOTAL
	$pdf->Cell(165);
	$pdf->Cell(30,6,'$ '.$_POST['totalcf'],1,0,'R');
		
	$pdf->SetFont('helvetica','',11);
	$pdf->SetY(205); //****SUBTOTAL
	$pdf->Cell(140);
	$pdf->Cell(25,6,'Subtotal',1,0,'R');
	$pdf->SetY(211); //****IVA
	$pdf->Cell(140);
	$pdf->Cell(25,6,'IVA',1,0,'R');
	$pdf->SetY(217); //***TOTAL
	$pdf->Cell(140);
	$pdf->Cell(25,6,'TOTAL',1,0,'R');

	$pdf->SetY(77); //**********CUADRO
	$pdf->Cell(10);
	$pdf->Cell(185,128,'',1,0,'R');

	$pdf->SetY(205); 
	$pdf->Cell(10);
	$pdf->Cell(30,5,'Son:',0,0,'L');
		$pdf->SetFont('helvetica','',9);
		$conson=strlen($_POST['letras']);
		if($conson<60){$pdf->SetFont('helvetica','',9);}
		else{$pdf->SetFont('helvetica','',7);}
		$pdf->SetY(203); //**********CUADRO "son:"
		$pdf->Cell(10);
   		$pdf->Cell(130,18,"$_POST[letras] MCTE",0,'2','L');
			   $pdf->SetY(213); 
 		   	  $pdf->Cell(10);
  			  //$pdf->Cell(30,5,' MCTE',0,0,'L');
		$pdf->SetFont('helvetica','',9);
		$pdf->SetY(205); //**********CUADRO "son:"
		$pdf->Cell(10);
   		$pdf->Cell(130,18,'',1,'2','L');
//**************************************************
//set_locale(LC_ALL,"es_ES@euro","es_ES","esp");
$m=array("Enero","Febrero","Marzo","Abril","Mayo","Junio","Julio","Agosto","Septiembre","Octubre","Noviembre","Diciembre");
		$pdf->SetY(59); //observaciones
		$pdf->Cell(150);
   		$pdf->Cell(45,7,'Pago: '.$_SESSION['cabec'][21],1,'2','L');

		$pdf->SetY(217); //observaciones
		$pdf->Cell(10);
   		$pdf->Cell(130,6,'Observaciones: '.ucfirst(strtolower($_SESSION['cabec'][16])),1,'2','L');
//***********************************************************************************************************************************************
	   	$pdf->SetFont('helvetica','B',9);
  		$pdf->SetY(24);
		$pdf->Cell(10);
		//$pdf->Cell(99,10,'ASESORIAS EN SALUD OCUPACIONAL DE LOS LLANOS LTDA',0,2,'L','L');

		$pdf->SetFont('helvetica','B',18);
		$pdf->SetY(10);
		$pdf->SetX(52);
		$pdf->Cell(96,7,''.$razon,0,0,'C'); 
		$pdf->SetFont('helvetica','B',11);
  		$pdf->SetY(27);
		$pdf->SetX(52);
		$pdf->Cell(96,6,'Nit. '.$nit.'',0,0,'C','0');
		$pdf->SetFont('helvetica','B',9);
		$pdf->SetY(32); 
		$pdf->SetX(52);
		$pdf->Cell(96,6,''.$direccion,0,0,'C');
		$pdf->SetY(36); 
		$pdf->SetX(52);
		$pdf->Cell(96,6,'Tels: '.$telefono,0,0,'C');
		//$pdf->Cell(50,10,'Calle 33 No. 39-30 Barrio Barzal Alto Tels: 670 18 80 - 670 53 02 Cel: 314 443 89 42 - Villavicencio - Colombia');
		 $pdf->SetFont('helvetica','',9);
		
		 $pdf->SetY(229);
		 $pdf->Cell(10);
		 $pdf->Cell(185,5,'Autoriza DIAN 18764015033052, Fecha: 2021-07-12, Prefijo MC, Factura 501 al 3000.',0,0,'J');
		$pdf->SetY(232);
		$pdf->Cell(10);
		$pdf->Cell(185,5,'Liquidacion de recaudo asociado: '.$_POST['idcomp'],0,0,'J');

//************************************************************************************************************************************************
		$pdf->SetFont('helvetica','',10);		

		$pdf->SetY(239);
		$pdf->Cell(10);
		$pdf->Cell(110,5,'Aceptada:',0,1,'L');
			$pdf->SetY(239);
			$pdf->Cell(10);
			$pdf->Cell(112,10,' ',1,0,'C');  //cuadro de "recibi"

		$pdf->SetY(239);
		$pdf->Cell(123);
		$pdf->Cell(90,5,'Firma Autorizada:',0,1,'L');
			$pdf->SetY(239);
			$pdf->Cell(123);
			$pdf->Cell(72,20,' ',1,0,'C');//cuadro de "firma autorizada"

		$pdf->SetY(249);
		$pdf->Cell(10);
		$pdf->Cell(28,5,'Fecha:AA/MM/DD',0,1,'L');
			$pdf->SetY(249);
			$pdf->Cell(10);
			$pdf->Cell(30,10,' ',1,0,'C');//cuadro de " Elabor�"
		
		$pdf->SetY(249);
		$pdf->Cell(40);
		$pdf->Cell(27,5,'Elaboro',0,1,'L');
			$pdf->SetY(249);
			$pdf->Cell(40);
			$pdf->Cell(26,10,' ',1,0,'C');//cuadro de "reviso"

		$pdf->SetY(249);
		$pdf->Cell(66);
		$pdf->Cell(27,5,'Aprobo:',0,1,'L');
			$pdf->SetY(249);
			$pdf->Cell(66);
			$pdf->Cell(28,10,' ',1,0,'C');//cuadro de "aprobo"

		$pdf->SetY(249);
		$pdf->Cell(94);
		$pdf->Cell(27,5,'Contabilizo:',0,1,'L');
			$pdf->SetY(249);
			$pdf->Cell(94);
			$pdf->Cell(28,10,' ',1,0,'C');//cuadro de "contabilizo"
//*****************************************************************************************************	
//**********************************************************************************************************
//**********************************************************************************************************
$pdf->Output();
?>
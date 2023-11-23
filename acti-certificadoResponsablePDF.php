<?php
	require('fpdf.php');
	require('comun.inc');
	session_start();
	$nomuser = $_SESSION['usuario'];
	date_default_timezone_set("America/Bogota");
	//*****las variables con los contenidos***********
	//**********pdf*******
	//$pdf=new FPDF('P','mm','Letter'); 
	class PDF extends FPDF{
		//Cabecera de página
		function Header(){	
			$linkbd = conectar_v7();
			$linkbd -> set_charset("utf8");
			$sqlr="select *from configbasica where estado='S'";
			$res = mysqli_query($linkbd, $sqlr);
			while($row = mysqli_fetch_row($res)){
				$nit=$row[0];
				$rs=$row[1];
 			}
	  	//Parte Izquierda
    	$this->Image('imagenes/eng.jpg',23,10,25,25);
		$this->SetFont('Arial','B',10);
		$this->SetY(10);
		$this->RoundedRect(10, 10, 260, 38, 5,'' );
		$this->Cell(0.1);
    	$this->Cell(50,38,'','R',0,'C'); 
		$this->SetY(31);
    	$this->Cell(0.1);
    	$this->Cell(50,18,''.$rs,0,0,'C'); 
		$this->SetFont('Arial','B',8);
		$this->SetY(35);
    	$this->Cell(0.1);
    	$this->Cell(50,18,''.$nit,0,0,'C'); //Cuadro Izquierda
//*****************************************************************************************************************************
		$this->SetFont('Arial','B',14);
		$this->SetY(7);
	    $this->Cell(50.1);
		$this->Cell(149,20,'CERTIFICADO DE RESPONSABILIDAD DE ACTIVOS',0,1,'C'); 
		$this->SetY(8);
    	$this->Cell(50.1);
//************************************
	    $this->SetFont('Arial','B',10);
	
		$this->SetY(27);
		$this->Cell(50.2);
		$nomResponsable = $_POST['nomResponsable'];
		$this->multiCell(209.5,4,utf8_decode("CERTIFICADO DE ENTREGA A $nomResponsable DE INVENTARIO DE BIENES MUEBLES, ENSERES Y EQUIPO DE OFICINA, EQUIPOS DE COMUNICACIÓN Y COMPUTACIÓN DE LAS DIFERENTES OFICINAS DE LA ADMINISTRACIÓN MUNICIPAL DE $rs."),'T','L');
	
		$this->SetY(10);
    	$this->Cell(222.1);
		$this->Cell(37.8,17,'','L',0,'L');

	    $this->SetFont('Arial','B',8);

        $hoy = date("d/m/Y");

		$this->SetY(16);
		$this->Cell(223);
		$this->Cell(35,5,'FECHA : '.$hoy,0,0,'L');
	
		$this->SetY(27);
		$this->Cell(50.2);

		$this->MultiCell(110.7,4,'',0,'L');		
	
//********************************************************************************************************************************
		$this->line(10.1,52,269,52);
		$this->RoundedRect(10,53, 260, 9, 1.2,'' );	
        $this->SetFont('Arial','B',9);
        $this->SetY(55);
    	$this->Cell(15,5,'Item ',0,0,'C'); 
		$this->SetY(55);
    	$this->Cell(7);
    	// $this->Cell(30,5,'UNSPSC ',0,0,'C'); 
		$this->SetY(55);
   		$this->Cell(26);
		$this->Cell(15,5,'Placa activo',0,0,'C');
		$this->SetY(55);
   		$this->Cell(80.1);
		$this->Cell(15,5,'Nombre del activo',0,0,'C');
		$this->SetY(55);
   		$this->Cell(110.1);
		$this->Cell(65,5,'Fecha compra',0,0,'C');			
		$this->SetY(55);
   		$this->Cell(155.1);
		// $this->Cell(31,5,'Ubicacion',0,0,'C');
		$this->SetY(55);
   		$this->Cell(182.1);
		$this->Cell(-10,5,'Ubicacion',0,0,'C');
		$this->SetY(55);
       	$this->Cell(198);
		$this->Cell(62,5,'Dependencia',0,0,'C');
		$this->line(10.1,63,269,63);
		$this->ln(4);
//********************************************************************************************************************************
	}
//Pie de página
	function Footer(){
		
			$nomuser = $_SESSION['usuario'];
			$fechaActual = date("d-m-Y h:i:s");

			$this->SetFont('helvetica', 'I', 8);
			$txt = <<< EOD
			$nomuser - $fechaActual
EOD;

	    $this->SetY(-15);
		$this->SetFont('Arial','I',10);
		$this->Write(0, $txt, '');
		$this->Cell(0,10,'Pagina '.$this->PageNo().' de {nb}',0,0,'R'); // el parametro {nb} 
	}
}
//Creación del objeto de la clase heredada
//$pdf=new PDF('P','mm',array(210,140));
$pdf=new PDF('L','mm','Letter'); 
$pdf->AliasNbPages();
$pdf->AddPage();

$linkbd = conectar_v7();
$linkbd -> set_charset("utf8");
$pdf->SetFont('Times','',8);

$pdf->SetAutoPageBreak(true,20);

$pdf->SetY(65);   
$con=0;
$total=0;

$cant=0;
$cont=1;
for ($i=0; $i < count($_POST['placa']); $i++) { 

	$v=$pdf->gety();
    if($v>=160){
        $pdf->AddPage();
        $pdf->ln(10);
        $v=$pdf->gety();
	}
	
	if ($con%2==0){
		$pdf->SetFillColor(255,255,255);
	}
    else{
		$pdf->SetFillColor(245,245,245);
	}
	$cant=$row[3];
	if($cant==0)
		$cant=$row[4];
    $pdf->Cell(2);
    $pdf->Cell(22,4,$cont,0,0,'L',1);//descrip
    $pdf->Cell(30,4,$_POST['placa'][$i],0,0,'L',1);//descrip
	$pdf->MultiCell(70,4,utf8_decode($_POST['nombre'][$i]),0,'L',true);//descrip
	$w=$pdf->gety();
	$pdf->SetY($v);
	$pdf->SetX(143);
	$pdf->Cell(24,4,$_POST['fecha'][$i],0,0,'L',1);//descrip
	// $pdf->Cell(8,4,$row[7],0,0,'R',1);//descrip
    $pdf->MultiCell(60,4,utf8_decode($_POST['ubicacion'][$i]),0,'L',true);
    $w=$pdf->gety();
	$pdf->SetY($v);
	$pdf->SetX(225);
    $pdf->MultiCell(42,4,utf8_decode($_POST['dependencia'][$i]),0,'L',true);
    $w=$pdf->gety();
	$pdf->SetY($v);
	$total=$total+$row[6];		
    $con=$con+1;
	$cont+=1;
	$pdf->SetY($w);
}
$pdf->ln(7);
$v=$pdf->gety();
$x=$pdf->getx();
$pdf->line(10.1,$v-2,269,$v-2);
$pdf->Cell(185);
$pdf->SetFont('Arial','B',9);
$pdf->ln(3);

$linkbd = conectar_v7();
$linkbd -> set_charset("utf8");
	$sqlr="SELECT funcionario, nomcargo FROM firmaspdf_det WHERE idfirmas='6' AND estado ='S'";
	$res=mysqli_query($linkbd,$sqlr);
	$rowCargo=mysqli_fetch_row($res);

if($_POST['tipomov']==1)
{
    $v=$pdf->gety();
    if($v>=160){
        $pdf->AddPage();
        $pdf->ln(10);
        $v=$pdf->gety();
    }
    $x=$pdf->getx();
	$pdf->RoundedRect($x+7, $v, 120 , 40, 1.2,'' );
	$pdf->RoundedRect($x+130, $v, 120 , 40, 1.2,'' );
    $pdf->Cell(8);
    $pdf->Cell(125,6,'ENTREGA: ',0,0,'L');
    $pdf->Cell(200,6,'RECIBIO: ',0,0,'L');
    $pdf->ln(5.5);
    $pdf->Cell(8);
    $pdf->Cell(125,6,'Firma: ',0,0,'L');
    $pdf->Cell(125,6,'Firma: ',0,0,'L');
    $w=$pdf->gety();
    $pdf->line(30,$w+4,80,$w+4);
    $pdf->line(155,$w+4,210,$w+4);
    $pdf->ln(5.5);
    $pdf->Cell(8);
    $pdf->Cell(125,6,'Nombre: ',0,0,'L');
    $pdf->Cell(200,6,'Nombre: '.utf8_decode($rowCargo[0]),0,0,'L');
    $w=$pdf->gety();
    $pdf->line(35,$w+4,130,$w+4);
    $pdf->ln(5.5);
    $pdf->Cell(8);
    $pdf->Cell(125,6,'C.C: ',0,0,'L');
    $pdf->Cell(200,6,'Cargo: '.utf8_decode($rowCargo[1]),0,0,'L');
    $w=$pdf->gety();
    $pdf->line(30,$w+4,100,$w+4);
    $pdf->ln(5.5);
    $pdf->Cell(8);
    $pdf->Cell(125,6,'Direccion: ',0,0,'L');
    $w=$pdf->gety();
    $pdf->line(36,$w+4,130,$w+4);
    $pdf->ln(5.5);
    $pdf->Cell(8);
    $pdf->Cell(125,6,'Telefono: ',0,0,'L');
    $w=$pdf->gety();
    $pdf->line(35,$w+4,80,$w+4);
    $pdf->ln(5.5);
    $pdf->Cell(8);
    $pdf->Cell(125,6,'Correo Electronico: ',0,0,'L');
    $w=$pdf->gety();
	$pdf->line(50,$w+4,130,$w+4);

	for($x=0; $x<$_GET['beneficiario'];$x++)
	{
		$v=$pdf->gety();
		if($v>=160){
			$pdf->AddPage();
			$pdf->ln(10);
			$v=$pdf->gety();
		}
		$x=$pdf->getx();
		$pdf->RoundedRect($x+7, $v, 120 , 40, 1.2,'' );
		$pdf->RoundedRect($x+130, $v, 120 , 40, 1.2,'' );
		$pdf->Cell(8);
		$pdf->Cell(125,6,'ENTREGA: ',0,0,'L');
		$pdf->Cell(200,6,'RECIBIO: ',0,0,'L');
		$pdf->ln(5.5);
		$pdf->Cell(8);
		$pdf->Cell(125,6,'Firma: ',0,0,'L');
		$pdf->Cell(125,6,'Firma: ',0,0,'L');
		$w=$pdf->gety();
		$pdf->line(30,$w+4,80,$w+4);
		$pdf->line(155,$w+4,210,$w+4);
		$pdf->ln(5.5);
		$pdf->Cell(8);
		$pdf->Cell(125,6,'Nombre: ',0,0,'L');
		$pdf->Cell(200,6,'Nombre: ' . utf8_decode($rowCargo[0]),0,0,'L');
		$w=$pdf->gety();
		$pdf->line(35,$w+4,130,$w+4);
		$pdf->ln(5.5);
		$pdf->Cell(8);
		$pdf->Cell(125,6,'C.C: ',0,0,'L');
		$pdf->Cell(200,6,'Cargo: ' . utf8_decode($rowCargo[1]),0,0,'L');
		$w=$pdf->gety();
		$pdf->line(30,$w+4,100,$w+4);
		$pdf->ln(5.5);
		$pdf->Cell(8);
		$pdf->Cell(125,6,'Direccion: ',0,0,'L');
		$w=$pdf->gety();
		$pdf->line(36,$w+4,130,$w+4);
		$pdf->ln(5.5);
		$pdf->Cell(8);
		$pdf->Cell(125,6,'Telefono: ',0,0,'L');
		$w=$pdf->gety();
		$pdf->line(35,$w+4,80,$w+4);
		$pdf->ln(5.5);
		$pdf->Cell(8);
		$pdf->Cell(125,6,'Correo Electronico: ',0,0,'L');
		$w=$pdf->gety();
		$pdf->line(50,$w+4,130,$w+4);
	}
}
else
{
    $v=$pdf->gety();
    if($v>=160){
        $pdf->AddPage();
        $pdf->ln(10);
        $v=$pdf->gety();
    }
    $x=$pdf->getx();
	$pdf->RoundedRect($x+7, $v, 120 , 40, 1.2,'' );
	$pdf->RoundedRect($x+130, $v, 120 , 40, 1.2,'' );
    $pdf->Cell(8);
    $pdf->Cell(125,6,'RECIBIO: ',0,0,'L');
    $pdf->Cell(200,6,'ENTREGA: ',0,0,'L');
    $pdf->ln(5.5);
    $pdf->Cell(8);
    $pdf->Cell(125,6,'Firma: ',0,0,'L');
    $pdf->Cell(125,6,'Firma: ',0,0,'L');
    $w=$pdf->gety();
    $pdf->line(30,$w+4,80,$w+4);
    $pdf->line(155,$w+4,210,$w+4);
    $pdf->ln(5.5);
    $pdf->Cell(8);
    $pdf->Cell(125,6,'Nombre: ',0,0,'L');
    $pdf->Cell(200,6,'Nombre: ' . utf8_decode($rowCargo[0]),0,0,'L');
    $w=$pdf->gety();
    $pdf->line(35,$w+4,130,$w+4);
    $pdf->ln(5.5);
    $pdf->Cell(8);
    $pdf->Cell(125,6,'C.C: ',0,0,'L');
    $pdf->Cell(200,6,'Cargo: ' . utf8_decode($rowCargo[1]),0,0,'L');
    $w=$pdf->gety();
    $pdf->line(30,$w+4,100,$w+4);
    $pdf->ln(5.5);
    $pdf->Cell(8);
    $pdf->Cell(125,6,'Direccion: ',0,0,'L');
    $w=$pdf->gety();
    $pdf->line(36,$w+4,130,$w+4);
    $pdf->ln(5.5);
    $pdf->Cell(8);
    $pdf->Cell(125,6,'Telefono: ',0,0,'L');
    $w=$pdf->gety();
    $pdf->line(35,$w+4,80,$w+4);
    $pdf->ln(5.5);
    $pdf->Cell(8);
    $pdf->Cell(125,6,'Correo Electronico: ',0,0,'L');
    $w=$pdf->gety();
	$pdf->line(50,$w+4,130,$w+4);
	$pdf->ln(10);

	$contabene = $_GET['beneficiario']-1;
	for($z=0; $z<$contabene;$z++)
	{
		$v=$pdf->gety();
		if($v>=160){
			$pdf->AddPage();
			$pdf->ln(10);
			$v=$pdf->gety();
		}
		$x=$pdf->getx();

		if($contabene%2=='0')
		{
			$pdf->RoundedRect($x+7, $v, 120 , 22, 1.2,'' );
			$pdf->RoundedRect($x+130, $v, 120 , 22, 1.2,'' );
			$pdf->Cell(8);
			$pdf->Cell(125,6,'RECIBIO: ',0,0,'L');
			$pdf->Cell(200,6,'RECIBIO: ',0,0,'L');
			$pdf->ln(5.5);
			$pdf->Cell(8);
			$pdf->Cell(125,6,'Firma: ',0,0,'L');
			$pdf->Cell(125,6,'Firma: ',0,0,'L');
			$w=$pdf->gety();
			$pdf->line(30,$w+4,80,$w+4);
			$pdf->line(155,$w+4,210,$w+4);
			$pdf->ln(5.5);
			$pdf->Cell(8);
			$pdf->Cell(125,6,'Nombre: ',0,0,'L');
			$pdf->Cell(200,6,'Nombre: ',0,0,'L');
			$w=$pdf->gety();
			$pdf->line(35,$w+4,130,$w+4);
			$pdf->line(250,$w+4,160,$w+4);
			$pdf->ln(5.5);
			$pdf->Cell(8);
			$pdf->Cell(125,6,'C.C: ',0,0,'L');
			$pdf->Cell(200,6,'C.C:',0,0,'L');
			$pdf->line(50,$w+4,130,$w+4);
			$pdf->ln(10);
			$z=$z+1;
		}
		else
		{
			if($contabene-$z < '2')
			{
				$pdf->RoundedRect($x+7, $v, 120 , 22, 1.2,'' );
				$pdf->Cell(8);
				$pdf->Cell(125,6,'RECIBIO: ',0,0,'L');
				$pdf->ln(5.5);
				$pdf->Cell(8);
				$pdf->Cell(125,6,'Firma: ',0,0,'L');
				$w=$pdf->gety();
				$pdf->line(30,$w+4,80,$w+4);
				$pdf->ln(5.5);
				$pdf->Cell(8);
				$pdf->Cell(125,6,'Nombre: ',0,0,'L');
				$w=$pdf->gety();
				$pdf->line(35,$w+4,130,$w+4);
				$pdf->ln(5.5);
				$pdf->Cell(8);
				$pdf->Cell(125,6,'C.C: ',0,0,'L');
				$pdf->line(50,$w+4,130,$w+4);
				$pdf->ln(10);
			}
			else
			{
				$pdf->RoundedRect($x+7, $v, 120 , 22, 1.2,'' );
				$pdf->RoundedRect($x+130, $v, 120 , 22, 1.2,'' );
				$pdf->Cell(8);
				$pdf->Cell(125,6,'RECIBIO: ',0,0,'L');
				$pdf->Cell(200,6,'RECIBIO: ',0,0,'L');
				$pdf->ln(5.5);
				$pdf->Cell(8);
				$pdf->Cell(125,6,'Firma: ',0,0,'L');
				$pdf->Cell(125,6,'Firma: ',0,0,'L');
				$w=$pdf->gety();
				$pdf->line(30,$w+4,80,$w+4);
				$pdf->line(155,$w+4,210,$w+4);
				$pdf->ln(5.5);
				$pdf->Cell(8);
				$pdf->Cell(125,6,'Nombre: ',0,0,'L');
				$pdf->Cell(200,6,'Nombre: ',0,0,'L');
				$w=$pdf->gety();
				$pdf->line(35,$w+4,130,$w+4);
				$pdf->line(250,$w+4,160,$w+4);
				$pdf->ln(5.5);
				$pdf->Cell(8);
				$pdf->Cell(125,6,'C.C: ',0,0,'L');
				$pdf->Cell(200,6,'C.C:',0,0,'L');
				$pdf->line(50,$w+4,130,$w+4);
				$pdf->ln(10);
				$z=$z+1;
			}
		}
	}
}

$pdf->Output();
?> 



<?php
//V 1000 12/12/16 
require('fpdf.php');
require('comun.inc');
session_start();
date_default_timezone_set("America/Bogota");
//*****las variables con los contenidos***********
//**********pdf*******
//$pdf=new FPDF('P','mm','Letter'); 
class PDF extends FPDF
{

//Cabecera de página
function Header()
{	
    $linkbd=conectar_bd();
$sqlr="select *from configbasica where estado='S'";
//echo $sqlr;
$res=mysql_query($sqlr,$linkbd);
while($row=mysql_fetch_row($res))
 {
  $nit=$row[0];
  $rs=$row[1];
 }
  //$rs="Municipio de Cubarral";
 //$nit="892000812-0";
 //$nalca="RIVERA RINCON JAIRO ";
	  //Parte Izquierda
    $this->Image('imagenes/eng.jpg',23,10,25,25);
	$this->SetFont('Arial','B',8);
	$this->SetY(10);
	$this->RoundedRect(10, 10, 199, 31, 2.5,'' );
	$this->Cell(0.1);
    $this->Cell(50,31,'','R',0,'L'); 
	$this->SetY(31);
    $this->Cell(0.1);
    $this->Cell(50,5,''.$rs,0,0,'C'); 
	$this->SetFont('Arial','B',8);
	$this->SetY(35);
    $this->Cell(0.1);
    $this->Cell(50,5,''.$nit,0,0,'C'); //Cuadro Izquierda
	
	//TRIMESTRE Y VIGENCIA CHIP
	$arrper=array('','Ene-Mar','Abr-Jun','Jul-Sep','Oct-Dic');
	if($_POST[nperiodo]<4){
		$trimchip=$_POST[nperiodo]-1;
		$vigchip=$_POST[vigencias];
	}
	else{
		$trimchip=4;
		$vigchip=$_POST[vigencias]-1;
	}
	//FIN CHIP
    //*****************************************************************************************************************************
	$this->SetFont('Arial','B',14);
	$this->SetY(10);
    $this->Cell(50.1);
    $this->Cell(149,21,'VALIDAR SALDOS CHIP',0,1,'C'); 
    $this->SetFont('Arial','B',10);
	$this->SetY(25);
    $this->Cell(54);
	$this->Cell(135,5,'Trimestre: '.$arrper[$_POST[nperiodo]].' - Vigencia: '.$_POST[vigencias],0,0,'C');
//	$this->SetY(31);
// 	$this->Cell(54);
//	$this->Cell(135,5,'Desde: '.$_POST[fecha].' Hasta:'.$_POST[fecha2],0,0,'C');
	
	//********************************************************************************************************************************
	$this->line(10.1,42,209,42);
	$this->RoundedRect(10,43, 199, 9, 1.2,'' );	
	$this->SetFont('Arial','B',10);
	$this->SetY(43);
    $this->Cell(0.1);
    $this->Cell(22,5,'Cuenta ',0,0,'C'); 
	$this->SetY(43);
   	$this->Cell(22.1);
	$this->Cell(53,5,'Nombre de la Cuenta',0,0,'C');
	$this->SetY(43);
   	$this->Cell(75.1);
	$this->Cell(70,5,'Saldo Inicial Balance '.$arrper[$_POST[nperiodo]].' '.$_POST[vigencias],0,0,'C');
	$this->SetY(43);
   	$this->Cell(135.1);
	$this->Cell(70,5,'Saldo Final CHIP '.$arrper[$trimchip].' '.$vigchip,0,0,'C');
	$this->line(10.1,53,209,53);
	$this->ln(12);
//***********************************************************************************************************************************
}
//Pie de página
function Footer()
{

    $this->SetY(-15);
	$this->SetFont('Arial','I',10);
	$this->Cell(0,10,'Pagina '.$this->PageNo().' de {nb}',0,0,'R'); // el parametro {nb} 
}
}

//Creación del objeto de la clase heredada
//$pdf=new PDF('P','mm',array(210,140));
$pdf=new PDF('P','mm','Letter'); 
$pdf->AliasNbPages();
$pdf->AddPage();

//TRIMESTRE Y VIGENCIA CHIP
$arrper=array('','Ene-Mar','Abr-Jun','Jul-Sep','Oct-Dic');
if($_POST[nperiodo]<4){
	$trimchip=$_POST[nperiodo]-1;
	$vigchip=$_POST[vigencias];
}
else{
	$trimchip=4;
	$vigchip=$_POST[vigencias]-1;
}
//FIN CHIP

$pdf->SetFont('Times','',10);
$pdf->SetAutoPageBreak(true,20);

$pdf->SetY(54);   
$con=0;
while ($con<count($_POST[dcuentas]))
{	
	$miles=$_POST[dsaldoant][$con]/1000;
	if((strlen($_POST[dcuentas][$con])==6)&&(number_format($miles)!=number_format($_POST[dsaldochip][$con]))){
		$pdf->SetFillColor(255,255,0);
	}
	else{
		$pdf->SetFillColor(255,255,255);
	}	
	
    $pdf->Cell(22,4,''.$_POST[dcuentas][$con],0,0,'L',1);//descrip
    $pdf->Cell(58,4,substr(''.$_POST[dncuentas][$con],0,25),0,0,'L',1);//descrip
	$pdf->Cell(55,4,''.number_format($miles,0,',','.'),0,0,'R',1);//descrip
    $pdf->Cell(60,4,''.number_format($_POST[dsaldochip][$con],0,',','.'),0,0,'R',1);//descrip
	$pdf->ln(4);	
$con=$con+1;
}
$pdf->ln(6);	
$pdf->Output();
?> 



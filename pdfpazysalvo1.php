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
public function Header()
{	
$linkbd=conectar_bd();
$sqlr="select *from configbasica where estado='S'";
//echo $sqlr;
$res=mysql_query($sqlr,$linkbd);
while($row=mysql_fetch_row($res))
 {
  $nit=$row[0];
  $rs=$row[1];
//  $mnpio=$row[1];
 }
 /* $rs="Municipio de Cubarral";
 $nit="892000812-0";
 $nalca="RIVERA RINCON JAIRO ";*/
     //Parte Izquierda
    $this->Image('imagenes/eng.jpg',23,10,25,25);
	$this->SetFont('Arial','B',10);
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



    //*****************************************************************************************************************************
	$this->SetFont('Arial','B',14);
	$this->SetY(10);
    $this->Cell(50.1);
    $this->Cell(149,31,'',0,1,'C'); 


	$this->SetY(8);
    $this->Cell(50.1);
    $this->Cell(149,20,'PAZ Y SALVO',0,0,'C'); 
	//************************************
    $this->SetFont('Arial','B',10);

	$this->SetY(27);
	$this->Cell(50.2);
	$this->multiCell(110.7,7,'Fecha Expedicion: '.$_POST['fecha'].' - Cod Catastral: '.$_POST['codcat'],'T','L');
	$this->Cell(50.2);
	$this->multiCell(110.7,7,'Recibo de Caja No: '.$_POST['recibo'],'','L');
	$this->SetY(27);
    $this->Cell(161.1);
	$this->Cell(37.8,14,'','TL',0,'L');

	$this->SetY(28.5);
    $this->Cell(161);
	$this->Cell(38,5,'NUMERO','B',0,'C');

	$this->SetY(34.5);
    $this->Cell(161);
	$this->Cell(38,5,''.$_POST['numpredial'],'0',0,'C');

	//$this->SetY(35.5);
    //$this->Cell(162);
	//$this->Cell(35,5,'FECHA: '.$_POST[fecha],0,0,'L');

	$this->SetY(27);
	$this->Cell(50.2);

	$this->MultiCell(105.7,4,'',0,'L');		



//********************************************************************************************************************************
//	$this->line(10.1,42,209,42);
//	$this->RoundedRect(10,42.7, 199, 4, 1.2,'' );
	$this->SetFont('times','B',10);
//	$this->SetY(42.5);
 //   $this->Cell(0.1);
//	$this->Cell(199,5,'IDENTIFICACION DEL PREDIO',0,1,'C');




	//		$this->SetY(48);
     //   	$this->Cell(101);
///			$this->Cell(36,5,'DETALLE',0,1,'C');
//			$this->SetY(48);
//        	$this->Cell(96.5);
//			$this->Cell(5,5,'C.C.',0,1,'C');
//			$this->SetY(48);
 //       	$this->Cell(137);

//			$this->Cell(31,5,'DEBITO',0,1,'C');
//			$this->SetY(48);
 //       	$this->Cell(168);
//			$this->Cell(31,5,'CREDITO',0,1,'C');
			//$this->line(10.1,49,209,49);
				$this->ln(2);

//************************	***********************************************************************************************************
}
//Pie de página
public function Footer()
{


    $this->SetY(-15);
	$this->SetFont('Arial','I',10);
	$this->Cell(0,10,'Pagina '.$this->PageNo().' de {nb}',0,0,'R'); // el parametro {nb} 
	
	
}
}

$linkbd=conectar_bd();
$sqlr="select *from configbasica where estado='S'";
//echo $sqlr;
$res=mysql_query($sqlr,$linkbd);
while($row=mysql_fetch_row($res))
 {
  $nit=$row[0];
  $rs=$row[1];
//  $mnpio=$row[1];
 }
 /* $rs="Municipio de Cubarral";
 $nit="892000812-0";
 $nalca="RIVERA RINCON JAIRO ";*/
//Creación del objeto de la clase heredada
//$pdf=new PDF('P','mm',array(210,140));
$pdf=new PDF('P','mm','Letter'); 
$pdf->AliasNbPages();
$pdf->AddPage();

$pdf->SetFont('Times','',10);


$pdf->SetAutoPageBreak(true,20);
$sqlr="select *from  tesoparametros where estado='S'";
//echo $sqlr;
$res=mysql_query($sqlr,$linkbd);
while($row=mysql_fetch_row($res))
 {
  //$ppto=$row[0];
  $teso=$row[4];
 }
	$pdf->SetFont('times','B',14);
	$pdf->SetY(43.7);
	$pdf->ln(18);
    $pdf->Cell(20);
	$pdf->Cell(150,4,'LA TESORERA DEL '.strtoupper($rs),'',1,'C'); 
		$pdf->ln(14);
	$pdf->SetFont('times','',12);	
	$otros="";
	if($_POST['tot']>'001')
	$otros=" y OTROS ";
$texto=mb_convert_encoding("Que el Predio No. ", 'ISO-8859-1').$_POST['codcat'].mb_convert_encoding(" Inscrito en el Listado de Catastro para este Municipio a nombre de ", 'ISO-8859-1').$_POST['ntercero'].mb_convert_encoding(" CC/NIT ", 'ISO-8859-1').$_POST['tercero'].$otros.mb_convert_encoding(" Denominado ", 'ISO-8859-1').$_POST['direccion'].mb_convert_encoding(" con una Extension de ", 'ISO-8859-1').$_POST['ha'].mb_convert_encoding(" Hectareas, ", 'ISO-8859-1').$_POST['mt2'].mb_convert_encoding(" Metros y ", 'ISO-8859-1').$_POST['areac'].mb_convert_encoding(" AC. Avaluo de $", 'ISO-8859-1').$_POST['avaluo'].mb_convert_encoding(" Se halla a PAZ Y SALVO con el Tesoro Municipal, Por concepto de IMPUESTO PREDIAL hasta el Treinta y Uno (31) de Diciembre de ", 'ISO-8859-1').substr($_POST['fecha'],6,4);
	$pdf->MultiCell(0,4,$texto,0,'J');
	$pdf->ln(10);
	$texto=mb_convert_encoding("Valido para: ".$_POST['destino'], 'ISO-8859-1');
	$pdf->MultiCell(0,4,$texto,0,'J');
	$pdf->ln(6);

	$sql1="select *from tesopredios where cedulacatastral='$_POST[codcat]'";
	//echo $sql1;
	//$pdf->MultiCell(0,4,$sql1,0,'J');
	$res1=mysql_query($sql1,$linkbd);
	$nota=true;
	$texto='';
	while($row1=mysql_fetch_row($res1))
	{
		if ($row1[2]>=002) {
			if ($nota) {
				$texto=$texto.mb_convert_encoding("Nota: El predio No. ", 'ISO-8859-1').$_POST['codcat'].mb_convert_encoding(" tiene ", 'ISO-8859-1').($row1[2]+0).mb_convert_encoding(" propietarios: ", 'ISO-8859-1').$row1[6].mb_convert_encoding(' identificado con el documento ', 'ISO-8859-1').$row1[5];
				$nota=false;
			}else{
				$texto=$texto.', '.$row1[6].mb_convert_encoding(' identificado con el documento ', 'ISO-8859-1').$row1[5].".";
			}

		}
	}
	$pdf->SetFont('Arial','I',9);
	$pdf->MultiCell(0,4,$texto,0,'J');
	$pdf->SetFont('times','',12);	
	$pdf->ln(6);
				
	

	$pdf->ln(6);
	$meses=["","Enero","Febrero","Marzo","Abril","Mayo","Junio","Julio","Agosto","Septiembre","Octubre","Noviembre","Diciembre"];
	$mm=substr($_POST['fecha'],3,2)*1;
	$texto=mb_convert_encoding("Se Expide, a los ", 'ISO-8859-1').substr($_POST['fecha'],0,2).mb_convert_encoding(" dias del Mes de ", 'ISO-8859-1').$meses[$mm].mb_convert_encoding(" de ", 'ISO-8859-1').substr($_POST['fecha'],6,4);
	$pdf->MultiCell(0,4,$texto,0,'J');
	$pdf->ln(30);
	$pdf->SetFont('times','B',9);
	$pdf->Cell(50);
	$pdf->Cell(80,4,''.$teso,'T',1,'C');
	$pdf->Cell(50);
	$pdf->Cell(80,4,'JEFE TESORERIA','',1,'C');

$pdf->Output();
?>
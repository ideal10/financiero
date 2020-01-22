<?php
//V 1000 12/12/16 
require('fpdf.php');
require('comun.inc');
require('funciones.inc');
date_default_timezone_set("America/Bogota");
//*****las variables con los contenidos***********
//**********pdf*******
//$pdf=new FPDF('P','mm','Letter'); 
class PDF extends FPDF
{

//Cabecera de p�gina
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
  $nalca=$row[6];
 }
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
    $this->Cell(149,20,'COMPROBANTE OTROS EGRESOS',0,0,'C'); 
	//************************************
    $this->SetFont('Arial','I',10);
	
	$this->SetY(27);
	$this->Cell(50.2);
	$this->multiCell(110.7,7,''.strtoupper($_POST[concepto]),'T','L');
	    $this->SetFont('Arial','B',10);
	$this->SetY(27);
    $this->Cell(161.1);
	$this->Cell(37.8,14,'','TL',0,'L');
	
	$this->SetY(27);
    $this->Cell(162);
	$this->Cell(35,5,'NUMERO : '.$_POST[idcomp],0,0,'L');
	$this->SetY(31);
    $this->Cell(162);
	$this->Cell(35,5,'FECHA: '.$_POST[fecha],0,0,'L');
	$this->SetY(35);
    $this->Cell(162);
	$this->Cell(35,5,'VIGENCIA: '.$_SESSION[vigencia],0,0,'L');

	$this->SetY(27);
	$this->Cell(50.2);

	$this->MultiCell(105.7,4,'',0,'L');		
	

	
//********************************************************************************************************************************
//	$this->line(10.1,42,209,42);
//	$this->RoundedRect(10,42.7, 199, 4, 1.2,'' );
	$this->SetFont('times','B',10);
				$this->ln(12);
			
//************************	***********************************************************************************************************
}
//Pie de p�gina
function Footer()
{
    $this->SetY(-15);
	$this->SetFont('Arial','I',10);
	$this->Cell(0,10,'Pagina '.$this->PageNo().' de {nb}',0,0,'R'); // el parametro {nb} 	
}
}

//Creaci�n del objeto de la clase heredada
//$pdf=new PDF('P','mm',array(210,140));
$pdf=new PDF('P','mm','Letter'); 
$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetFont('Times','',10);
$pdf->SetAutoPageBreak(true,20);

$pdf->SetFont('Arial','B',12);
//$pdf->SetFillColor(255,255,153);				
$pdf->SetY(46);   
$pdf->cell(125);
$pdf->cell(27,8,'NETO A PAGAR: ',0,0,'R');
$pdf->RoundedRect(161, 46 ,48 , 8, 2,'');
$pdf->cell(45,8,'$'.number_format($_POST[valorpagar],2),0,'C');

$pdf->ln(10);

$pdf->SetFillColor(255,255,255);
$pdf->cell(0.2);
$pdf->SetFont('Arial','B',10);
$pdf->cell(35,5,'Beneficiario: ',0,0,'L',1);
$pdf->SetFont('Arial','',10);
$pdf->cell(165,5,''.substr(ucwords(strtolower($_POST[ntercero])),0,100),0,1,'L',1);

$pdf->cell(0.2);  
$pdf->SetFillColor(245,245,245);
$pdf->SetFont('Arial','B',10);
$pdf->cell(35,5,'C.C. o NIT: ',0,0,'L',1);
$pdf->SetFont('Arial','',10);
$pdf->cell(163,5,''.$_POST[tercero],0,1,'L',1);
 $meses=array('','Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre');
$pdf->SetFillColor(255,255,255);
$pdf->SetFont('Arial','B',10);
$pdf->cell(0.2);
$pdf->cell(35,5,'MES:',0,0,'L',1);
$pdf->SetFont('Arial','',10);
$pdf->cell(40,5,''.$meses[$_POST[mes]],0,0,'L',1);
$pdf->SetFont('Arial','B',10);
$pdf->cell(35,5,'FORMA PAGO:',0,0,'L',1);
$pdf->SetFont('Arial','',10);
$pdf->cell(40,5,''.strtoupper($_POST[tipop]),0,1,'L',1);

$pdf->SetFillColor(245,245,245);
$pdf->SetFont('Arial','B',10);
$pdf->cell(35,5,'BANCO: ',0,0,'L',1);
$pdf->SetFont('Arial','',10);
$pdf->cell(91,5,''.substr(strtoupper($_POST[nbanco]),0,80),0,0,'L',1);
$pdf->SetFont('Arial','B',10);
$pdf->cell(15,5,'N Cta.:',0,0,'L',1);
$pdf->SetFont('Arial','',10);
$pdf->cell(35,5,''.$_POST[tcta].' '.$_POST[cb],0,1,'L',1);

$pdf->SetFont('Arial','B',10);
$pdf->cell(37,5,'CHEQUE/TRANSF.:',0,0,'L',0);
$pdf->SetFont('Arial','',10);
$pdf->cell(35,5,''.$_POST[ntransfe].$_POST[ncheque],0,1,'L',0);


$pdf->SetFillColor(245,245,245);
$pdf->SetFont('Arial','B',10);
$pdf->cell(0.2);
$pdf->cell(35,5,'Valor Pago:',0,0,'L',1);
$pdf->SetFont('Arial','',10);
$pdf->cell(40,5,'$'.number_format($_POST[valorpagar],2),0,0,'L',1);
$pdf->SetFont('Arial','B',10);
$pdf->cell(25,5,'Retenciones: ',0,0,'L',1);
$pdf->SetFont('Arial','',10);
$pdf->cell(35,5,'$'.number_format($_POST[retenciones],2),0,0,'L',1);
$pdf->SetFont('Arial','B',10);
$pdf->cell(25,5,'Neto a Pagar:',0,0,'L',1);
$pdf->SetFont('Arial','',10);
$pdf->cell(38,5,'$'.number_format($_POST[valorpagar],2),0,1,'L',1);

$pdf->RoundedRect(10, 54 ,199 , 35, 2,'' );

$pdf->ln(6);	
$y=$pdf->GetY();	
	$pdf->SetY($y);
$pdf->SetFillColor(222,222,222);
$pdf->SetFont('Arial','B',10);
    $pdf->Cell(0.1);
    $pdf->Cell(199,5,'DETALLE',0,0,'C',1); 
 $pdf->ln(6); 

	 $y=$pdf->GetY();	
	$pdf->SetFillColor(222,222,222);
	$pdf->SetFont('Arial','B',10);
	$pdf->SetY($y);
    $pdf->Cell(0.1);
   	$pdf->Cell(154,5,'Nombre',0,0,'C',1);
		$pdf->SetY($y);
       	$pdf->Cell(155);
		$pdf->Cell(44,5,'Valor',0,0,'C',1);

$pdf->SetFont('Arial','',8);
	 	$cont=0;
			 $pdf->ln(5); 
 for($x=0;$x<count($_POST[ddescuentos]);$x++)
			  {		 
	  if ($con%2==0)
	  {$pdf->SetFillColor(255,255,255);
	  }
      else
	  {$pdf->SetFillColor(245,245,245);
	  }
		$pdf->Cell(154,4,''.$_POST[dndescuentos][$x],'',0,'L',1);
		$pdf->Cell(44,4,'$'.$_POST[dfvalores][$x],'',1,'R',1);				
		$con=$con+1;
   }
$pdf->ln(8);


$linkbd=conectar_bd();
$sqlr="select *from configbasica where estado='S'";
//echo $sqlr;
$res=mysql_query($sqlr,$linkbd);
while($row=mysql_fetch_row($res))
 {
  $nit=$row[0];
  $rs=$row[1];
  $nalca=$row[6];
 }
$sqlr="select *from  tesoparametros where estado='S'";
//echo $sqlr;
$res=mysql_query($sqlr,$linkbd);
while($row=mysql_fetch_row($res))
 {
  //$ppto=$row[0];
  $teso=$row[4];
 }
 //FIRMAS PDF INICIO
 $sqlr="select id_cargo,id_comprobante from pptofirmas TB1,pptotipo_comprobante TB2 where TB1.id_comprobante=TB2.id_tipo and TB2.tipo='P02' and TB1.vigencia='".$_POST[vigencia]."'";
 $res=mysql_query($sqlr,$linkbd);
 while($row=mysql_fetch_assoc($res))
 {
	 if($row["id_cargo"]=='0')
	 {
		 $_POST[ppto][]=utf8_decode(buscatercero($_POST[tercero]));
		 $_POST[nomcargo][]='BENEFICIARIO';
	 }
	 else
	 {
		 $sqlr1="select cedulanit,(select nombrecargo from planaccargos where codcargo='".$row["id_cargo"]."') from planestructura_terceros where codcargo='".$row["id_cargo"]."' and estado='S'";
		 $res1=mysql_query($sqlr1,$linkbd);
		 $row1=mysql_fetch_row($res1);
		 $_POST[ppto][]=buscar_empleado($row1[0]);
		 $_POST[nomcargo][]=$row1[1];
	 }
	 
 }
 for($x=0;$x<count($_POST[ppto]);$x++)
 {
	 $pdf->ln(25);
	 $v=$pdf->gety();
	 $pdf->setFont('times','B',10);
	 $pdf->Line(50,$v,160,$v);
	 $pdf->Cell(190,6,''.utf8_encode($_POST[ppto][$x]),0,1,'C',false,0,0,false,'T','C');
	 $pdf->Cell(190,6,''.utf8_encode($_POST[nomcargo][$x]),0,0,'C',false,0,0,false,'T','C');
	 $pdf->SetFont('helvetica','',7);
 }
//FIN 
	$pdf->SetFont('times','',10);
		$pdf->cell(25);
	$pdf->Cell(55,4,'',0,1,'L'); 

$pdf->Output();
?>
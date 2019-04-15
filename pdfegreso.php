<?php
require('fpdf.php');
require('comun.inc');
require('funciones.inc');
session_start();
   date_default_timezone_set("America/Bogota");
$val = 0;
//*****las variables con los contenidos***********
//**********pdf*******
//$pdf=new FPDF('P','mm','Letter'); 
class PDF extends FPDF
{

//Cabecera de página
function Header()
{	
if ($_POST[estadoc]=='ANULADO'){
		    $this->Image('imagenes/anulado.jpg',30,15,150,80);
	}
if ($_POST[estado]=='N'){
		    $this->Image('imagenes/anulado.jpg',60,75,100,100);
	}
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
 // $rs="Municipio de Cubarral";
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
	

	
    //*****************************************************************************************************************************
	$this->SetFont('Arial','B',14);
	$this->SetY(10);
    $this->Cell(50.1);
    $this->Cell(149,31,'',0,1,'C'); 


	$this->SetY(8);
    $this->Cell(50.1);
    $this->Cell(149,20,'COMPROBANTE EGRESO',0,0,'C'); 
	//************************************
    $this->SetFont('Arial','I',7);
	
	$this->SetY(27);
	$this->Cell(50.2);
	$concepto = ($val==0) ? utf8_decode($_POST[concepto]) : iconv('UTF-8', 'windows-1252', $_POST[concepto]);
	$this->multiCell(110.7,3,''.strtoupper($concepto),'T','L');
	    $this->SetFont('Arial','B',10);
	$this->SetY(27);
    $this->Cell(161.1);
	$this->Cell(37.8,14,'','TL',0,'L');
	
	$this->SetY(27);
    $this->Cell(162);
	$this->Cell(35,5,'NUMERO : '.$_POST[egreso],0,0,'L');
	$this->SetY(31);
    $this->Cell(162);
	$this->Cell(35,5,'FECHA: '.$_POST[fecha],0,0,'L');
	$this->SetY(35);
    $this->Cell(162);
	$this->Cell(35,5,'VIGENCIA: '.$_POST[vigencia],0,0,'L');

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
//Pie de página
function Footer()
{
    $this->SetY(-15);
	$this->SetFont('Arial','I',10);
	$this->Cell(0,10,'Impreso por: Software SPID - G&C Tecnoinversiones SAS. - Pagina '.$this->PageNo().' de {nb}',0,0,'R'); // el parametro {nb} 	
}
}

//Creación del objeto de la clase heredada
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
$ntercero = ($val==0) ? utf8_decode($_POST[ntercero]) : iconv('UTF-8', 'windows-1252', $_POST[ntercero]);
$pdf->cell(165,5,''.substr(ucwords(strtolower($ntercero)),0,100),0,1,'L',0);

$pdf->cell(0.2);  
$pdf->SetFillColor(245,245,245);
$pdf->SetFont('Arial','B',10);
$pdf->cell(35,5,'C.C. o NIT: ',0,0,'L',1);
$pdf->SetFont('Arial','',10);
//$pdf->cell(163,5,''.$_POST[tercero],0,1,'L',1);
//$pdf->SetFont('Arial','',10);
$pdf->cell(40,5,''.$_POST[tercero],0,0,'L',1);
$pdf->SetFont('Arial','B',10);
$pdf->cell(35,5,'Cta Beneficiario: ',0,0,'L',1);
$pdf->SetFont('Arial','',9);
$pdf->cell(88,5,$_POST[tercerocta],0,1,'L',1);

$pdf->SetFillColor(255,255,255);
$pdf->SetFont('Arial','B',10);
$pdf->cell(0.2);
$pdf->cell(35,5,'No CxP::',0,0,'L',1);
$pdf->SetFont('Arial','',10);
$pdf->cell(40,5,''.$_POST[orden],0,0,'L',1);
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
$pdf->SetFillColor(255,255,255);
$pdf->SetFont('Arial','B',10);
$pdf->cell(37,5,'CHEQUE/TRANSF.:',0,0,'L',1);
$pdf->SetFont('Arial','',10);
$pdf->cell(35,5,''.$_POST[ntransfe].$_POST[ncheque],0,1,'L',1);


$pdf->SetFillColor(245,245,245);
$pdf->SetFont('Arial','B',10);
$pdf->cell(0.2);
$pdf->cell(35,5,'Valor Pago:',0,0,'L',1);
$pdf->SetFont('Arial','',10);
$pdf->cell(40,5,'$'.number_format($_POST[valororden],2),0,0,'L',1);
$pdf->SetFont('Arial','B',10);
$pdf->cell(25,5,'Retenciones: ',0,0,'L',1);
$pdf->SetFont('Arial','',10);
$pdf->cell(35,5,'$'.number_format($_POST[retenciones],2),0,0,'L',1);
$pdf->SetFont('Arial','B',10);
$pdf->cell(25,5,'Iva: ',0,0,'L',1);
$pdf->SetFont('Arial','',10);
$pdf->cell(35,5,'$'.number_format($_POST[iva],2),0,1,'L',1);
$pdf->SetFillColor(255,255,255);
$pdf->SetFont('Arial','B',10);
$pdf->cell(25,5,'Neto a Pagar:',0,0,'L',1);
$pdf->SetFont('Arial','',10);
$pdf->cell(38,5,'$'.number_format($_POST[valorpagar],2),0,1,'L',1);
$pdf->SetFillColor(245,245,245);
$pdf->SetFont('Arial','B',10);
$pdf->cell(35,5,'Son: ',0,0,'L',1);
$pdf->SetFont('Arial','',8);
$pdf->cell(121,5,''.strtoupper($_POST[letras]),0,0,'L',1);
$pdf->RoundedRect(10, 56 ,199 , 40, 2,'' );


$pdf->ln(8);

$y=$pdf->GetY();	
	$pdf->SetY($y);
$pdf->SetFillColor(222,222,222);
$pdf->SetFont('Arial','B',10);
    $pdf->Cell(0.1);
    $pdf->Cell(199,5,'RETENCIONES',0,0,'C',1); 
 $pdf->ln(6); 

	 $y=$pdf->GetY();	
	$pdf->SetFillColor(222,222,222);
	$pdf->SetFont('Arial','B',10);
	$pdf->SetY($y);
    $pdf->Cell(0.1);
    $pdf->Cell(22,5,'Codigo ',0,0,'C',1); 
		$pdf->SetY($y);
    	$pdf->Cell(23.1);
		$pdf->Cell(110,5,'Retencion',0,0,'C',1);
		$pdf->SetY($y);
       	$pdf->Cell(134.1);
		$pdf->Cell(20,5,'Porcentaje',0,0,'C',1);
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
		$pdf->Cell(22,4,''.$_POST[ddescuentos][$x],'',0,'C',1);
		$pdf->Cell(110,4,''.$_POST[dndescuentos][$x],'',0,'L',1);
		$pdf->Cell(20,4,''.$_POST[dporcentajes][$x].'%','',0,'R',1);		
		$pdf->Cell(47,4,'$'.number_format($_POST[ddesvalores][$x],2),'',1,'R',1);				
		$con=$con+1;
	 }

	
	if(count($_POST[dcuenta])>0){

		$pdf->ln(5);
		$pdf->SetFillColor(222,222,222);
		$pdf->SetFont('Arial','B',10);
	    $pdf->Cell(0.1);
	    $pdf->Cell(199,5,utf8_decode('AFECTACIÓN PRESUPUESTAL'),0,0,'C',1); 
	    $pdf->ln(6); 
		$pdf->SetFont('helvetica','',10);
		$pdf->Cell(44,6,'CUENTA ',1,0,'C',true,'',0,false,'T','C');
		$pdf->Cell(115,6,utf8_decode('DESCRIPCIÓN '),1,0,'C',true,'',1,false,'T','C');
		$pdf->Cell(40,6,'VALOR ',1,1,'C',true,'',1,false,'T','C');
		$pdf->ln(1);
		$pdf->SetFont('helvetica','I',10);
		$con=0;
		$ltrb = '';
		
		for($i=0;$i<count($_POST[dcuenta]);$i++){
			$gdcuenta[$_POST[dcuenta][$i]][0]=$_POST[dcuenta][$i];
			$gdcuenta[$_POST[dcuenta][$i]][1]=$_POST[ncuenta][$i];
			$gdcuenta[$_POST[dcuenta][$i]][2]=$gdcuenta[$_POST[dcuenta][$i]][2]+str_replace(',','',$_POST[rvalor][$i]);
		}
		
		foreach($gdcuenta as $val){
			if ($con%2==0){
				$pdf->SetFillColor(245,245,245);
			}
	   	 	else{
	   	 		$pdf->SetFillColor(255,255,255);
	   	 	}
			$niy=$pdf->Gety();
	   	 	if($niy >= 269.5) $ltrb = 'B';
	   	 	if($niy >= 275.5) $ltrb = 'T';
			$pdf->Cell(44,6,''.$val[0],'L'.$ltrb,0,'C',true,'',1,false,'T','C');
			$pdf->Cell(115,6,''.$val[1],'L'.$ltrb,0,'L',true,'',1,false,'T','C');
			$pdf->Cell(40,6,''.number_format($val[2],2,".",","),'LR'.$ltrb,1,'R',true,'',1,false,'T','C');
			$ltrb = '';
			
			$con=$con+1; 
		}
		
		if ($con%2==0){
			$pdf->SetFillColor(245,245,245);
		}
		else{
			$pdf->SetFillColor(255,255,255);
		}
		$pdf->Cell(159,6,'Total: ','TLB',0,'R',true,'',1,false,'T','C');
		$pdf->Cell(40,6,''.$_POST[varto],'TLRB',1,'R',true,'',0,false,'T','C');

	}
	
	 
$linkbd=conectar_bd();
$sqlr="select id_cargo,id_comprobante from pptofirmas where id_comprobante='11' and vigencia='".$_POST[vigencia]."'";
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
	$pdf->ln(14);
	$v=$pdf->gety();
	if($v>=251){ 
		$pdf->AddPage();
		$pdf->ln(20);
		$v=$pdf->gety();
	}
	$pdf->setFont('times','B',8);
	if (($x%2)==0) {
		if(isset($_POST[ppto][$x+1])){
			$pdf->Line(17,$v,107,$v);
			$pdf->Line(112,$v,202,$v);
			$v2=$pdf->gety();
			$pdf->Cell(104,4,''.utf8_decode($_POST[ppto][$x]),0,1,'C',false,0,0,false,'T','C');
			$pdf->Cell(104,4,''.utf8_decode($_POST[nomcargo][$x]),0,1,'C',false,0,0,false,'T','C');
			$pdf->SetY($v2);
			$pdf->Cell(295,4,''.utf8_decode($_POST[ppto][$x+1]),0,1,'C',false,0,0,false,'T','C');
			$pdf->Cell(295,4,''.utf8_decode($_POST[nomcargo][$x+1]),0,1,'C',false,0,0,false,'T','C');
		}else{
			$pdf->Line(50,$v,160,$v);
			$pdf->Cell(190,4,''.utf8_decode($_POST[ppto][$x]),0,1,'C',false,0,0,false,'T','C');
			$pdf->Cell(190,4,''.utf8_decode($_POST[nomcargo][$x]),0,0,'C',false,0,0,false,'T','C');
		}
		$v3=$pdf->gety();
	}
	$pdf->SetY($v3);
	$pdf->SetFont('helvetica','',7);
}

	$pdf->SetFont('times','',10);
		$pdf->cell(25);
	$pdf->Cell(55,4,'',0,1,'L'); 

$pdf->Output();
?>
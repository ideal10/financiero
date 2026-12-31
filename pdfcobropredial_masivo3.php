<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
require_once('tcpdf/tcpdf_include.php');
require('comun.inc');
require('funciones.inc');
require("conversor.php");
ini_set("max-execution-time",9000000000);
ini_set('memory_limit', 51200000000);
//session_start();
   date_default_timezone_set("America/Bogota");
//*****las variables con los contenidos***********
//**********pdf*******
//$pdf=new TCPDF('P','mm','Letter'); 
class PDF extends TCPDF
{
	
	//Cabecera de página
	public function Header()
	{	
		$linkbd = conectar_v7();
		$linkbd -> set_charset("utf8");
		$sqlr="select *from configbasica where estado='S'";
		$res=mysqli_query($linkbd, $sqlr);
		while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
		{
			$nit=$row[0];
			$rs=$row[1];
			$nalca=$row[6];
		}
			//Parte Izquierda
		$this->Image(App\Storage\Branding::path('imagenes/eng.jpg'),23,10,25,25);
		$this->SetFont('Arial','B',10);
		$this->SetY(10);
		$this->RoundedRect(10, 10, 199, 31, 1.5,'1111','');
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
		$this->Cell(149,20,'DETERMINACION IMPUESTO PREDIAL UNIFICADO',0,1,'C'); 
		$this->SetFont('Arial','B',9);
		$this->Cell(250,-10,mb_convert_encoding('LIQUIDACION OFICIAL - SECRETARIA DE HACIENDA', 'ISO-8859-1'),0,0,'C'); 			
		//************************************
		$this->SetFont('Arial','B',10);

		$this->SetY(27);
		$this->Cell(161.1);
		$this->Cell(37.8,14,'','TL',0,'L');

		$this->SetY(28.5);
		$this->Cell(161);
		$this->Cell(38,5,'FECHA','B',0,'C');

		$this->SetY(34.5);
		$this->Cell(161);
		$this->Cell(38,5,'  '.date('d-m-Y'),'0',0,'C');


		$this->SetY(27);
		$this->Cell(50.2);

		$this->MultiCell(105.7,4,'',0,'L');		



		//********************************************************************************************************************************

		$this->SetFont('times','B',10);

					$this->ln(2);

	//************************	***********************************************************************************************************
	}
	//Pie de página
	public function Footer()
	{
		$linkbd = conectar_v7();
		$linkbd -> set_charset("utf8");
		$sql="SELECT planacareas_info.correo FROM planacareas_info,planacareas WHERE planacareas_info.codarea=planacareas.codarea AND planacareas.nombrearea LIKE '%SECRETARI_ DE HACIENDA%' AND planacareas.estado='S' ";
		$res=mysqli_query($linkbd, $sql);
		$correo=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
		$sql="SELECT web,direccion,telefono,email FROM configbasica";
		$res=mysqli_query($linkbd, $sql);
		$datBasicos=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
	    $this->SetY(-17);
		$this->SetFont('Arial','I',10);
		$this->Cell(0,10,' URL '.$datBasicos[0].' / e-mail: '.$datBasicos[3],0,0,'C'); 
		$this->ln(5);
		$this->Cell(0,10,' '.$datBasicos[1].' / Cel. '.$datBasicos[2],0,0,'C'); 
		
	}
}

//Creación del objeto de la clase heredada
//$pdf=new PDF('P','mm',array(210,140));
$linkbd = conectar_v7();
$linkbd -> set_charset("utf8");
$pdf=new PDF('P', 'mm', 'LEGAL', false, 'ISO-8859-1', false);
$pdf->SetMargins(10,10,10); $pdf->SetAutoPageBreak(true,20); $pdf->SetCellPadding(1); 

$dvigencias=[];
$dcodcatas=[];
$dpredial=[];
$dipredial=[];
$dimpuesto1=[];
$dinteres1=[];
$dimpuesto2=[];
$dinteres2=[];
$ddescuentos=[];
$dtasavig=[];
$dvaloravaluo=[];
$numresolucion=[];
$fecha=[];
$totalpagar=[];
	if ($_POST['nombre']!="")
			$crit1="and codcatastral LIKE '%$_POST[nombre]%'";
	if($_POST['numresolucion']!=""){
			$crit2="and numresolucion='$_POST[numresolucion]'";
		}
	if($_POST['numbusqueda']!=""){
			$crit3="and idconsulta='$_POST[numbusqueda]'";
		}
$sql="select *from tesocobroreporte where idtesoreporte>-1 $crit1 $crit2 $crit3 ";
$result = mysqli_query($linkbd, $sql);
$i=0;
while($row=$result instanceof \mysqli_result ? mysqli_fetch_array($result) : null){
	$dvigencias[$i]=$row[2];
	$dcodcatas[$i]=$row[3];
	$dpredial[$i]=$row[4];
	$dipredial[$i]=$row[5];
	$dimpuesto1[$i]=$row[6];
	$dinteres1[$i]=$row[7];
	$dimpuesto2[$i]=$row[8];
	$dinteres2[$i]=$row[9];
	$ddescuentos[$i]=$row[10];
	$dtasavig[$i]=$row[14];
	$dvaloravaluo[$i]=$row[15];
	$numresolucion[$i]=$row[16];
	$totalpagar[$i]=$row[12];
	$totage[$i]=$row[12];
	$fecharesolucion[$i]=$row[17];
	$i++;
}
//$pdf->AddPage();
//$disc=0;
$sqlr="select *from configbasica where estado='S'";
$res=mysqli_query($linkbd, $sqlr);
while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
{
  $nit=$row[0];
  $rs=$row[1];
  $nalca=$row[6];
}
$nr=selconsecutivo('tesocobroreportepdf','numresolucion');
$fecharesol=date('Y-m-d');

$disc=count($dcodcatas);
$nuevo="";
$actual="";
for($v=0;$v<$disc;$v++)
{
	if($nuevo=="")
	{
		//$actual=$_POST[vigencias][$v];
	$nuevo=1;
	}

	if($dcodcatas[$v]!=$actual)
	{

		$pdf->AddPage();
		$direccion="";
		$tercero="";
		$ntercero="";

		$sqlr="select *from tesopredios where cedulacatastral='".$dcodcatas[$v]."' and estado='S'";
		//echo $sqlr;
		$res=mysqli_query($linkbd, $sqlr);
		while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
		{
			$direccion=$row[7];
			$tercero=$row[5];
			$ntercero=$row[6];

 		}
		$actual=$dcodcatas[$v];
		$cont=$v;
		$igual=1;
		$totdeuda=0;
		while($igual==1)
	 	{	
	 		if($dcodcatas[$v]==$dcodcatas[$cont])
	 		{
				$totdeuda+=$totage[$cont];
				$cont+=1;
			}
			else
			{
			$igual=0;
	 		}
	 	}
		$pdf->SetFont('Times','B',10);
		$pdf->SetY(27);
		$pdf->Cell(50.2);
		$pdf->multiCell(110.7,7,'FACTURA No '.$numresolucion[$v],'T','R');

		$posy=$pdf->GetY();
    	$pdf->SetY($posy+10);
		$pdf->Cell(1);
		$pdf->SetFont('Times','',10);
		$pdf->MultiCell(195,4,mb_convert_encoding("Por medio de la presente liquidación oficial se determina una obligación a favor del Municipio de Puerto Rico por valor de ($ ".number_format((float) ($totdeuda ?? 0),2,',','.').") por concepto de Impuesto Predial Unificado, Sobretasa Bomberil y Sobretasa Ambiental más intereses a cargo del propietario o poseedor actual del predio con Cedula Catastral No. ".$dcodcatas[$v].", ubicado en la siguiente dirección ".$direccion.", que aparece actualmente en la base catastral del Instituto Geografico Agustin Codazzi como propiedad de: ".$ntercero.", en uso de las facultades legales y que le confiere el Art. 415 del Estatuto Rentas Municipal, acuerdo 026 de diciembre de 2016 al suscrito secretario de Hacienda Municipal, así:", 'ISO-8859-1'),0,'J');		
		$pdf->Cell(1);
		$pdf->SetFont('Times','B',10);
		//$pdf->MultiCell(200,4,"CONSIDERANDO \n ",0,'C');	
		//$pdf->SetFont('Times','',10);
		//$pdf->MultiCell(195,4,utf8_decode('Que conforme a la liquidación que se detalla en la parte resolutiva de esta resolución, el propietario o poseedor del predio identificado con la cedula catastral No. '.$dcodcatas[$v].', adeuda al '.$rs.' (Meta) por concepto de Impuesto Predial Unificado, Sobretasa Bomberil y Sobretasa Ambiental, la suma de ($'.number_format($totdeuda,2,",",".").'), correspondiente al capital de las vigencias que se detallan, mas los intereses que se causen hasta el momento en que se haga efectivo el pago total de la obligación.'),0,'J');	
		//$pdf->MultiCell(195,4,utf8_decode('Que el Articulo 34 del Acuerdo 018 de 2016, establece: "CAUSACIÓN DEL IMPUESTO PREDIAL.  El impuesto predial se causa el primero (1) de enero del respectivo período fiscal. En el '.$rs.' (Meta) su liquidación será anual y vencidos los plazos establecidos en el presente Estatuto, se empezará a cobrar el interés moratorio diario legal vigente, estipulado por  la Superintendencia Financiera, en cumplimiento de la Ley 1066 de 2006 o las normas que la modifiquen o adicionen".'),0,'J');	
		//$pdf->MultiCell(195,4,utf8_decode("Que la administración Municipal estableció los plazos para pagar las vigencias antes señaladas, y el contribuyente incumplió con su obligación tributaria de hacerlo."),0,'J');
		//$pdf->Cell(195,4,utf8_decode("Que de conformidad con lo anterior, las vigencias antes indicadas son exigibles por parte de la administración."),0,1); 
		/*$pdf->MultiCell(195,4,utf8_decode("Que para efectuar la determinacion de la obligacion se toma como base el avaluo catastral determinado por el Instituto Geografico Agustin Codazzi - IGAC, de conformidad con lo dispuesto en el articulo 34 y el articulo 50 del Estatuto de Rentas Municipal  y demas normas concordantes."),0,'J');
		$pdf->MultiCell(195,4,'Que con fundamento en lo previsto en el articulo 48 del Estatuto de Rentas Municipal, las tarifas del Impuesto Predial Unificado se aplicaran de conformidad con la estratificación adoptada por el municipio establecida en el mismo cuerpo normativo.',0,'J');
		$pdf->MultiCell(195,4,utf8_decode("En mérito de lo anteriormente expuesto, este despacho, \n \n"),0,'J');	
		$pdf->SetFont('Times','B',10);
		$pdf->MultiCell(195,4,"\nRESUELVE  \n",0,'L');	
		$pdf->SetFont('Times','',10);
		$pdf->MultiCell(195,4,utf8_decode("\nPRIMERO - DETERMINAR a cargo de ".$ntercero.", o de quien sea que ostente a la fecha la calidad propietario o poseedor este o no inscrito en la base catastral del Instituto Geografico Agustin Codazzi, y por ende sujeta pasivo del Impuesto Predial, del Predio identificado con referencia catastral No ".$dcodcatas[$v].", la obligación de pagar a favor del ".$rs." (Meta), la suma de ($ ".number_format($totdeuda,2,',','.')."), correspondiente al capital adeudado por concepto de Impuesto Predial Unificado, Sobretasa Bomberil y Sobretasa Ambiental, según liquidación que se detalla a continuación, mas los intereses que se causen desde que se hizo exigible hasta el momento en que se haga efectivo el pago total de la obligación:"),0,'J');
		*/
		$dcodcatas1=$dcodcatas[$v];
		$cont=$v;

		$posy=$pdf->GetY();
	    $pdf->SetY($posy+10);
		$pdf->SetFont('times','B',9);
		$pdf->SetY($posy+5);
		$pdf->SetFillColor(220,220,220);
		$pdf->Cell(199,4,'LIQUIDACION IMPUESTO PREDIAL','TLBR',0,'C');		
		//	$pdf->ln(4);
		$posy=$pdf->GetY();
		$pdf->SetY($posy+5); 
		//	$pdf->Cell(1);	
		$pdf->Cell(25,4,'AVALUO','LBR',0,'C');
		$pdf->Cell(10,4,'A'.mb_convert_encoding('Ñ', 'ISO-8859-1').'O','LBR',0,'C');
		$pdf->Cell(10,4,'TASA','LBR',0,'C');
		$pdf->Cell(22,4,'CAPITAL','LBR',0,'C');
		$pdf->Cell(22,4,'INTERESES','LBR',0,'C');
		$pdf->Cell(22,4,'SOBRETASA','LBR',0,'C');
		$pdf->Cell(20,4,'INT/SOBRET','LBR',0,'C');
		$pdf->Cell(22,4,'BOMBEROS','LBR',0,'C');
		$pdf->Cell(20,4,'DESCTOS','LBR',0,'C');
		$pdf->Cell(26,4,'TOTAL A'.mb_convert_encoding('Ñ', 'ISO-8859-1').'O','LBR',0,'C');
		$posy=$pdf->GetY();
		$pdf->SetY($posy+5);
		$igual=1;
		while($igual==1)
		{	
	 		if($dcodcatas[$v]==$dcodcatas[$cont])
			{
				$interes=$dinteres1[$cont]+$dipredial[$cont];
				$pdf->Cell(25,4,''.number_format((float) ($dvaloravaluo[$cont] ?? 0),2),'LBR',0,'C');
				$pdf->Cell(10,4,''.$dvigencias[$cont],'LBR',0,'C');
				$pdf->Cell(10,4,''.$dtasavig[$cont].' xmil','LBR',0,'C');
				$pdf->Cell(22,4,''.number_format((float) ($dpredial[$cont] ?? 0),2),'LBR',0,'R');
				$pdf->Cell(22,4,''.number_format((float) ($interes ?? 0),2),'LBR',0,'R');
				$pdf->Cell(22,4,''.number_format((float) ($dimpuesto2[$cont] ?? 0),2),'LBR',0,'R');
				$pdf->Cell(20,4,''.number_format((float) ($dinteres2[$cont] ?? 0),2),'LBR',0,'R');
				$pdf->Cell(22,4,''.number_format((float) ($dimpuesto1[$cont] ?? 0),2),'LBR',0,'R');
				$pdf->Cell(20,4,''.number_format((float) ($ddescuentos[$cont] ?? 0),2),'LBR',0,'R');
				$pdf->Cell(26,4,''.number_format((float) ($totalpagar[$cont] ?? 0),2),'LBR',1,'R');

				$dvaloravaluo1=$dvaloravaluo[$cont];
				$dvigencias1=$dvigencias[$cont];
				$dtasavig1=$dtasavig[$cont];
				$dpredial1=$dpredial[$cont];

				$dimpuesto21=$dimpuesto2[$cont];
				$dinteres21=$dinteres2[$cont];
				$dimpuesto11=$dimpuesto1[$cont];
				$ddescuentos1=$ddescuentos[$cont];

				$cont+=1;

	 		}
	 		else
	 		{
				$igual=0;
	 		}
		}

		$sqlr="select *from  tesoparametros where estado='S'";
		//echo $sqlr;
		$res=mysqli_query($linkbd, $sqlr);

		while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
 		{
			//$ppto=$row[0];
			$teso=$row[4];
 		}
		$pdf->SetFont('Times','',10);
		//$pdf->MultiCell(195,4,utf8_decode("\nSEGUNDO: Por lo anterior, solicito a usted que dentro de los diez (10) días siguientes a la fecha de la presente liquidación, se acerque a este Despacho a efectuar el pago correspondiente o a suscribir acuerdo de pago, en caso contrario la administración Municipal se ve obligada a iniciar proceso de ejecución coactiva.\nTERCERO: Contra la presente resolución procede el recurso de reconsideración, el cual deberá interponerse ante la secretaria de Hacienda Municipal dentro de los dos(2) meses siguientes a su notificación. CUARTO: Una vez ejecutoriada la presente resolución, constituirá titulo ejecutivo en contra del sujeto pasivo del impuesto predial unificado, conforme a lo dispuesto en el numeral primero de la parte resolutiva de la presente resolución y en contra de sus herederos o legatarios. QUINTO: NOTIFICASE de conformidad con lo dispuesto en los artículos 431 y subsiguientes del Estatuto Tributario Municipal."),0,'J');
		$posy=$pdf->GetY();
		$pdf->SetY($posy+5);
		$pdf->MultiCell(194,4,mb_convert_encoding("Que la administración Municipal estableció los plazos para pagar las vigencias antes señaladas, y el contribuyente incumplió con su obligación tributaria de hacerlo.
		", 'ISO-8859-1'),0,'J');
		$pdf->MultiCell(195,4,mb_convert_encoding('En contra de la presente liquidación procede el recurso de reconsideración, el cual deberá interponerse ante la secretaria de Hacienda Municipal dentro de los dos (2) meses siguientes a su notificación y publicación, en virtud del Art. 720 del Estatuto Tributario Nacional.
		', 'ISO-8859-1'),0,'J');	
		$pdf->MultiCell(195,4,mb_convert_encoding('De conformidad con el decreto 2150 de 1995, la firma mecánica aquí plasmada tiene validez para todos los efectos legales', 'ISO-8859-1'),0,'J');	
		$pdf->SetFont('Times','B',10);
		$pdf->MultiCell(200,4," \n \n CONSTANCIA DE NOTIFICACION  \n \n ",0,'C');	
		$pdf->SetFont('Times','',10);
		$pdf->MultiCell(195,4,mb_convert_encoding("La notificación de la factura se realizará mediante inserción en la página web de la ".strtolower($rs)." ".$datBasicos[0]." y simultáneamente con la publicación en medios físicos en el registro, cartelera o hacienda - Alcaldía conforme al Art. No. 354 ley 1819 de 2016 y Art. No. 5 el Acuerdo 020 de 2017.
		", 'ISO-8859-1'),0,'J');
		$pdf->MultiCell(195,4,mb_convert_encoding("Lo anterior dado en ".strtolower($rs)." a los ".strtoupper(convertir(date('d')))." (".(date('d')).") días del mes de ".(strtolower(mesletras(date('n'))))." de ".strtoupper(convertir(date('Y')))." (".(date('Y')).").", 'ISO-8859-1'),0,'J');
		$pdf->SetFont('Times','B',10);

		$pdf->MultiCell(200,4," \n \n NOTIFIQUESE Y CUMPLASE \n \n ",0,'C');	
		$pdf->ln(20);
		$pdf->MultiCell(200,4," \n ".strtoupper($teso)." \n SECRETARIA HACIENDA MUNICIPAL",0,'C');			
		$posy3=$pdf->GetY();
		$pdf->Image(App\Storage\Branding::path('imagenes/firma_hernan.jpg'), 75 ,$posy3-40, 50 ,30,'jpg');
	$nr=$nr+1;
	}//fin de if



}//**fin de for

$pdf->Output();
?>
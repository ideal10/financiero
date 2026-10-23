<?php
	require('fpdf.php');
	require('comun.inc');
	require('funciones.inc');
	require "conversor.php";
	ini_set("max-execution-time",9000000000);
	ini_set('memory_limit', 51200000000);
	//session_start();
	date_default_timezone_set("America/Bogota");
	//*****las variables con los contenidos***********
	//**********pdf*******
	//$pdf=new FPDF('P','mm','Letter'); 
	class PDF extends FPDF
	{
		//Cabecera de página
		function Header()
		{
			$linkbd = conectar_v7();
			$linkbd -> set_charset("utf8");
			$sqlr="select *from configbasica where estado='S'";
			$res=mysqli_query($linkbd, $sqlr);
			while($row=($res ? mysqli_fetch_row($res) : null))
			{
				$nit=$row[0];
				$rs=$row[1];
				$nalca=$row[6];
			}
				//Parte Izquierda
			
			$this->Image('imagenes/eng.jpg',23,13,25,25);
			$this->SetFont('Arial','B',10);
			$this->SetY(10);
			$this->RoundedRect(10, 10, 199, 31, 1.5,'' );
			$this->Cell(0.1);
			$this->Cell(50,31,'','R',0,'L'); 
				

			//*****************************************************************************************************************************
			$this->SetFont('Arial','B',14);
			$this->SetY(10);
			$this->Cell(40);
			$this->Cell(149,31,'',0,1,''); 
			$this->SetY(8);
			$this->Cell(40);
			$this->Cell(110,20,'ALCALDIA MUNICIPAL',0,0,'C');
			$this->SetY(10);
			$this->Cell(40);
			$this->Cell(110,25,''.$rs,0,0,'C');
			$this->SetY(10);
			$this->Cell(40);
			$this->SetFont('Arial','B',12);
			$this->Cell(110,38,'NIT: '.$nit,0,0,'C');
				
			//************************************
				
			#lineas verticales **************
			$this->SetY(10);
			$this->Cell(135.1);
			$this->Cell(5,31,'','R',0,'L');
			
			$this->SetY(10);
			$this->Cell(165.1);
			$this->Cell(5,31,'','R',0,'L');
			//*******************************
			
			#lineas Horizontales **************
			$this->SetY(20.75);
			$this->Cell(140.5);
			$this->Cell(58.5,31,'','T',0,'L');

				
			$this->SetY(31.5);
			$this->Cell(140.5);
			$this->Cell(58.5,31,'','T',0,'L');

			$this->SetY(31.5);
			$this->Cell(50);
			$this->Cell(90,21,'','T',0,'L');
			
			
			//*******************************
			
			#Textos Horizontales 1 **************
			$this->SetFont('Arial','',10);
			
			$this->SetY(13);
			$this->Cell(135);
			$this->Cell(38,5,utf8_decode('CODIGO TRD:'),0,0,'C');
			
			$this->SetY(24);
			$this->Cell(135);
			$this->Cell(38,5,'VERSION:',0,0,'C');
			
			$this->SetY(33.75);
			$this->Cell(135);
			$this->Cell(38,5,utf8_decode('FECHA:'),0,0,'C');
				
			//*******************************
			
			#Textos Horizontales 2 **************			
			$this->SetY(13);
			$this->Cell(165);
			$this->Cell(38,5,'120.17.01',0,0,'C');
			
			$this->SetY(24);
			$this->Cell(165);
			$this->Cell(38,5,'3',0,0,'C');
			
			$this->SetY(33.75);
			$this->Cell(165);
			$this->Cell(38,5,'20-ENE-2022',0,0,'C');

			$this->SetY(15);
			$this->Cell(40);
			$this->SetFont('Arial','',10);
			$this->Cell(110,38,'DESPACHO DEL ALCALDE',0,0,'C');

			$this->SetY(20);
			$this->Cell(40);
			$this->SetFont('Arial','',10);
			$this->Cell(110,38,'SECRETARIA DE HACIENDA',0,0,'C');
			
			
			$this->ln(5);
				
				

			//************************************

			$this->SetY(27);
			$this->Cell(50.2);

			$this->MultiCell(105.7,4,'',0,'L');		
				

				
			//********************************************************************************************************************************

			$this->SetFont('times','B',10);

						$this->ln(2);
						
						
		//************************	***********************************************************************************************************
		}
		

		//Pie de página
		function Footer()
		{
			$linkbd = conectar_v7();
			$linkbd -> set_charset("utf8");
			
			$sql="SELECT web,direccion,telefono,email FROM configbasica";
			$res=mysqli_query($linkbd, $sql);
			$datBasicos=($res ? mysqli_fetch_row($res) : null);
			$sql2="SELECT lema FROM interfaz01";
			$res2=mysqli_query($linkbd, $sql2);
			$lema=($res2 ? mysqli_fetch_row($res2) : null);
			
			$this->SetY(-35);
			$this->SetFont('Arial','BI',14);
			$this->Cell(0,10,'"'.utf8_decode($lema[0]).'"',0,0,'C');
			$this->SetFont('Arial','I',10);
			$this->ln(5);
			$this->Cell(0,10,''.utf8_decode($datBasicos[1]),0,0,'C');
			$this->ln(5);
			$this->Cell(0,10,'Telefono '.$datBasicos[2],0,0,'C'); 
			$this->ln(5);
			$this->Cell(0,10,utf8_decode('Página Web: '.strtolower($datBasicos[0])),0,0,'C');
			$this->ln(5);
			$this->Cell(0,10,utf8_decode('Correo electrónico: '.strtolower($datBasicos[3])),0,0,'C');
			
		}
	}

	//Creación del objeto de la clase heredada
	//$pdf=new PDF('P','mm',array(210,140));

	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	$pdf=new PDF('P','mm','Legal');
	$pdf->AliasNbPages();
	$dvigencias=array();
	$dcodcatas=array();
	$dpredial=array();
	$dipredial=array();
	$dimpuesto1=array();
	$dinteres1=array();
	$dimpuesto2=array();
	$dinteres2=array();
	$ddescuentos=array();
	$dtasavig=array();
	$dvaloravaluo=array();
	$numresolucion=array();
	$fecha=Array();
	$totalpagar=array();
	if ($_POST['nombre']!="")
			$crit1="and codcatastral LIKE '%$_POST[nombre]%'";
	if($_POST['numresolucion']!=""){
			$crit2="and numresolucion='$_POST[numresolucion]'";
		}
	if($_POST['numbusqueda']!=""){
			$crit3="and idconsulta='$_POST[numbusqueda]'";
		}
	$sql="SELECT * FROM tesocobroreporte WHERE idtesoreporte>-1 $crit1 $crit2 $crit3 ORDER BY codcatastral, vigencia ASC";
	$result = mysqli_query($linkbd, $sql);
	$i=0;

	while($row=($result ? mysqli_fetch_array($result) : null)){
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
	while($row=($res ? mysqli_fetch_row($res) : null))
	{
		$nit=$row[0];
		$rs=$row[1];
		$nalca=$row[6];
	}
	$nr=selconsecutivo('tesocobroreportepdf','numresolucion');
	$fecharesol=date('Y-m-d');

	$disc=count(is_array($dcodcatas ?? null) ? $dcodcatas : []);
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
			$sqlr2="select tl.fecha, tp.* from tesopredios AS tp, tesocobroreporte AS tl where tp.cedulacatastral='".$dcodcatas[$v]."' and tp.cedulacatastral=tl.codcatastral and tp.estado='S' and tp.ord='001' $crit3 ";
			$res2=mysqli_query($linkbd, $sqlr2);
			while($row2=($res2 ? mysqli_fetch_row($res2) : null))
			{
				$fecha=$row2[0];
				$direccion=$row2[8];
				$tercero=$row2[6];
				$ntercero=$row2[7];
				$ha=$row2[9];
				$m2=$row2[10];
				$ac=$row2[11];
                if(substr($dcodcatas[$v],0,2) == '00'){
                    $zona='RURAL';
                }else{
                    $zona='URBANA';
                }
				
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
		
			$age = substr($fecha,0,4);
			$posy=$pdf->GetY();
			$pdf->SetY($posy+10);
			$pdf->Cell(0.5);
			$pdf->SetFont('Arial','B',10);		
			$pdf->MultiCell(195,7,'FACTURA No. '.$numresolucion[$v].' - '.$age,0,'C'); //'.$numresolucion[$v].'
			$pdf->MultiCell(195,8,utf8_decode('DETERMINACION DEL IMPUESTO PREDIAL UNIFICADO - ACTO DE LIQUIDACION OFICIAL SECRETARIA DE HACIENDA '.strtoupper($rs)),0,'C');
			$pdf->SetFont('Arial','',10);
			$pdf->MultiCell(195,4,utf8_decode('La Secretaria de hacienda '.$rs.' , en uso de sus facultades legales y especialmente las conferidas en el Art.66 Ley 383 de 1997; Art.59 Ley 788 de 2002; Acuerdo 012 de diciembre 15 de 2020, Estatuto Tributario Municipal profiere el presente acto de liquidación del Impuesto Predial Unificado, tasas y sobretasas, con relación al predio identificado  con cedula catastral No.'.$dcodcatas[$v].' denominado y/o ubicado en '.strtoupper($direccion).' zona '.$zona.', del '.$rs.', y con cargo al contribuyente '.$ntercero.' identificado con la C.C./Nit. No.'.$tercero.' y/o actual propietario, tenedor y/o poseedor del predio referido, deuda que equivale a la suma de '.convertir($totdeuda).' PESOS ($ '.number_format((float)($totdeuda ?? 0)).'.oo), discriminados en los siguientes de los siguientes periodos gravables y conceptos que permiten calcular el monto de la obligación, así:'),0,'J');	
		
			//********************************************************************************************************************************
			
			//1º cuadro *************************************************************************************************
		
			$pdf->ln(5);
			$pdf->RoundedRect(10, 105, 199, 24, 0.5, '1111', '');
			$pdf->SetFont('Arial','',8);
			$pdf->SetY(107);
			$pdf->Cell(50,4,utf8_decode('CÉDULA CATASTRAL'),0,0,'L');
			$pdf->Line(58,105,58,115);
			$pdf->Cell(90,4,utf8_decode('DIRECCIÓN'),0,0,'L');
			$pdf->Line(148,105,148,129);
			$pdf->Cell(50,4,utf8_decode('VEREDA'),0,0,'L');
			$pdf->SetY(111);
			$pdf->Cell(50,4,$dcodcatas[$v],0,0,'L');
			$pdf->Cell(90,4,substr(strtoupper($direccion),0,80),0,0,'L');
			$pdf->Cell(50,4,'',0,0,'L');
			$pdf->Line(10,115,209,115);
			$pdf->SetY(116);
			$pdf->Cell(80,4,utf8_decode('NOMBRE'),0,0,'L');
			$pdf->Line(88,115,88,129);
			$pdf->Cell(30,4,utf8_decode('CÉDULA / NIT'),0,0,'L');
			$pdf->Line(118,115,118,129);
			$pdf->Cell(10,4,utf8_decode('HA'),0,0,'L');
			$pdf->Line(128,115,128,129);
			$pdf->Cell(10,4,utf8_decode('M2'),0,0,'L');
			$pdf->Line(138,115,138,129);
			$pdf->Cell(10,4,utf8_decode('AC'),0,0,'L');
			$pdf->Cell(50,4,utf8_decode('FECHA DE LIQUIDACIÓN'),0,0,'L');
			$pdf->SetY(122);
			$pdf->Cell(80,4,utf8_decode(substr(strtoupper($ntercero),0,50)),0,0,'L');
			$pdf->Cell(30,4,$tercero,0,0,'L');
			$pdf->Cell(10,4,$ha,0,0,'L');
			$pdf->Cell(10,4,$m2,0,0,'L');
			$pdf->Cell(10,4,$ac,0,0,'L');
			$pdf->Cell(50,4,$fecha,0,0,'L');
		
			//************************************************************************************
			
			// 2º Tabla **************************************************************************
			$dcodcatas1=$dcodcatas[$v];
			$cont=$v;
					
			$pdf->SetFont('Arial','',6);
			$pdf->SetY(129.6);
			$pdf->SetX(10.6);
			$pdf->SetFillColor(150,150,150);
			$pdf->SetTextColor(255,255,255);
			$pdf->Cell(197.7,5,'',0,0,'C',1);
			//HORIZONTAL
			//$pdf->Line(10,115,209,115);
			//VERTICAL
			//$pdf->Line(20,108,20,168);
			//$pdf->Line(35,108,35,168);
			//$pdf->Line(60,108,60,168);
			//$pdf->Line(70,108,70,168);
			//$pdf->Line(95,108,95,168);
			//$pdf->Line(111,108,111,168);
			//$pdf->Line(127,108,127,168);
			//$pdf->Line(143,108,143,168);
			//$pdf->Line(159,108,159,168);
			//$pdf->Line(175,108,175,168);
			$pdf->SetY(130);
			$pdf->Cell(10,4,utf8_decode('AÑO'),0,0,'C');
			$pdf->Cell(15,4,utf8_decode('CONCEPTO'),0,0,'C');
			$pdf->Cell(25,4,utf8_decode('AVALÚO'),0,0,'C');
			$pdf->Cell(10,4,utf8_decode('TARIFA'),0,0,'C');
			$pdf->Cell(25,4,utf8_decode('IMPUESTO'),0,0,'C');
			$pdf->Cell(16,4,utf8_decode('INTERESES'),0,0,'C');
			$pdf->Cell(16,4,utf8_decode('SOBRETASA'),0,0,'C');
			$pdf->Cell(16,4,utf8_decode('INT/SOBRET'),0,0,'C');
			$pdf->Cell(16,4,utf8_decode('BOMBEROS'),0,0,'C');
			$pdf->Cell(16,4,utf8_decode('DESCUENTO'),0,0,'C');
			$pdf->Cell(25,4,utf8_decode('VALOR TOTAL'),0,0,'C');
			$pdf->SetTextColor(0,0,0);
			$pdf->RoundedRect(10, 129, 199,6.5, 0.5, '1111', '');
		
		
			//************************************************************************************
			$posy=$pdf->GetY();
			$pdf->SetY($posy+5.5);
			$igual=1;
			while($igual==1)
			{	
				//echo $dcodcatas[$v]." ---> $v ----> ".$dcodcatas[$cont]." ---> $cont <br>";
				if($dcodcatas[$v]==$dcodcatas[$cont])
				{
					$interes=$dinteres1[$cont]+$dipredial[$cont];
					$pdf->Cell(10,4,''.$dvigencias[$cont],'RL',0,'C'); //1
					$pdf->Cell(15,4,utf8_encode('PREDIAL'),'R',0,'C'); //2
					$pdf->Cell(25,4,''.number_format((float)($dvaloravaluo[$cont] ?? 0),2),'R',0,'C'); //3
					$pdf->Cell(10,4,''.$dtasavig[$cont].' xmil','R',0,'C');//4
					$pdf->Cell(24,4,''.number_format((float)($dpredial[$cont] ?? 0),2),'R',0,'C');//CAPITAL
					$pdf->Cell(18,4,''.number_format((float)($interes ?? 0),2),'R',0,'C');//6
					$pdf->Cell(14,4,''.number_format((float)($dimpuesto2[$cont] ?? 0),2),'R',0,'C');//7
					$pdf->Cell(18,4,''.number_format((float)($dinteres2[$cont] ?? 0),2),'R',0,'C');//8
					$pdf->Cell(14,4,''.number_format((float)($dimpuesto1[$cont] ?? 0),2),'R',0,'C');//9
					$pdf->Cell(17,4,''.number_format((float)($ddescuentos[$cont] ?? 0),2),'R',0,'C');//11
					$pdf->Cell(34,4,''.number_format((float)($totalpagar[$cont] ?? 0),2),'R',1,'C');//12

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
			$posy2=$pdf->GetY();
			$pdf->Line(10,$posy2,209,$posy2);
			$sqlr="select *from  tesoparametros where estado='S'";
			//echo $sqlr;
			$res=mysqli_query($linkbd, $sqlr);

			while($row=($res ? mysqli_fetch_row($res) : null))
			{
				//$ppto=$row[0];
				$teso=$row[4];
			}
		
			$posy2=$pdf->GetY();
			$pdf->SetY($posy2+5);
			$pdf->SetFont('Arial','B',10);
			$pdf->MultiCell(195,8,utf8_decode('RECURSOS'),0,'C');
			$pdf->SetFont('Arial','',10);
			$pdf->MultiCell(195,4,utf8_decode('Contra la presente Liquidación Oficial procede el Recurso de Reconsideración, el cual deberá interponerse ante el Alcalde Municipal, dentro de los dos (2) meses siguientes a la notificación del presente acto, en virtud de los Artículos 404 y siguientes del Acuerdo Municipal No.012 de 2020.Una vez en firme el presente acto administrativo presta merito ejecutivo.'),0,'J');
			$pdf->SetFont('Arial','B',10);
			$pdf->MultiCell(195,8,utf8_decode('CONSTANCIA DE NOTIFICACION'),0,'C');
			$pdf->SetFont('Arial','',10);
			$pdf->MultiCell(195,4,utf8_decode('La notificación de la factura se realizará mediante inserción en la página web de la Alcaldía del '.$rs.' '.strtolower($datBasicos[0]).' y, simultáneamente con la publicación en medios físicos en el registro, cartelera o lugar visible de la Secretaria de Hacienda Municipal- Alcaldía conforme al artículo No.354 Ley 1819 de 2016 y articulo No.29 Acuerdo Municipal No.012 de 2020.'),0,'J');
			$pdf->MultiCell(195,4,'',0,0,'');
			$pdf->MultiCell(195,4,utf8_decode('Los intereses de mora se liquidarán hasta el momento del pago total, calculados de conformidad con las normas legales vigentes.'),0,'J');
			$pdf->MultiCell(195,4,'',0,0,'');
			$pdf->MultiCell(195,4,utf8_decode('De conformidad con el decreto 2150 de 1995, la firma mecánica aquí plasmada tiene validez para todos los efectos legales.'),0,'J');
			$pdf->MultiCell(195,4,'',0,0,'');
			$meses = array("Enero","Febrero","Marzo","Abril","Mayo","Junio","Julio","Agosto","Septiembre","Octubre","Noviembre","Diciembre");
			$dias = substr($fecha,8,2);
			$mes = substr($fecha,5,2);
			$mes = (int) $mes;
			$pdf->MultiCell(195,4,utf8_decode('Dada en '.$rs.' a los '.strtoupper(convertir($dias)).' ('.$dias.') días del mes de '.$meses[$mes-1].' de '.strtoupper(convertir($age)).' ('.$age.').'),0,'J');
			$pdf->SetFont('Arial','B',10);		
			$pdf->MultiCell(200,6," \n \n NOTIFIQUESE Y CUMPLASE  \n ",0,'C');	
			$pdf->SetFont('Times','B',9);
			$pdf->ln(10);
			$pdf->MultiCell(200,6," \n ".utf8_decode(strtoupper($teso))." \n SECRETARIA DE HACIENDA MUNICIPAL",0,'C');	
			$posy3=$pdf->GetY();
			$pdf->Image('imagenes/firma_adriana.jpg', 75 ,$posy3-32, 70 ,20,'jpg');
            //$pdf->Image('imagenes/firma_adriana.png', 75, $posy3-32, 90, 0, 'PNG');
			$pdf->ln(4);
			$pdf->SetFont('times','',8);
			//$pdf->multicell(199,4,'* Contra la presente liquidaci'.utf8_decode(ó).'n procede el recurso de reconsideraci'.utf8_decode(ó).'n dentro de los dos (2) meses siguientes a su notificaci'.utf8_decode(ó).'n',0);
		

			$nr=$nr+1;
	}//fin de if



}//**fin de for

$pdf->Output();
?>
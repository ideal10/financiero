<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
	require('comun.inc');
	require "funciones.inc";
	if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
	require_once("tcpdf/tcpdf_include.php");
	//require_once('barras/tcpdf_include.php');
	date_default_timezone_set("America/Bogota");
	class MYPDF extends TCPDF 
	{

		//Cabecera de página
		public function Header()
		{	
			$linkbd = conectar_v7();
			$linkbd -> set_charset("utf8");
			$sqlr="select *from configbasica where estado='S'";
			//echo $sqlr;
			$res=mysqli_query($linkbd, $sqlr);
			while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
			{
				$nit=$row[0];
				$rs=$row[1];
			}
     		//Parte Izquierda
			$this->Image(App\Storage\Branding::path('imagenes/eng.jpg'),23,10,25,25);
			$this->SetFont('Helvetica','B',10);
			$this->SetY(10);
			$this->RoundedRect(10, 10, 199, 31, 2.5,'' );
			$this->Cell(0.1);
			$this->Cell(50,31,'','R',0,'L'); 
			$this->SetY(31);
			$this->Cell(0.1);
			$this->Cell(50,5,''.$rs,0,0,'C'); 
			$this->SetFont('Helvetica','B',8);
			$this->SetY(35);
			$this->Cell(0.1);
			$this->Cell(50,5,''.$nit,0,0,'C'); //Cuadro Izquierda

			//*****************************************************************************************************************************
			$this->SetFont('Helvetica','B',14);
			$this->SetY(10);
			$this->Cell(50.1);
			$this->Cell(149,31,'',0,1,'C'); 


			$this->SetY(8);
			$this->Cell(50.1);
			$this->Cell(149,20,'PRESCRIPCIONES IMPUESTO PREDIAL',0,0,'C'); 
			//************************************
			$this->SetFont('Helvetica','B',10);

			$this->SetY(27);
			$this->Cell(50.2);
			$this->multiCell(110.7,7,'PRESCRIPCION PREDIO: '.$_POST['codcat'],'T','L');

			$this->SetY(27);
			$this->Cell(161.1);
			$this->Cell(37.8,14,'','TL',0,'L');

			$this->SetY(28.5);
			$this->Cell(161);
			$this->Cell(38,5,'NUMERO','B',0,'C');

			$this->SetY(34.5);
			$this->Cell(161);
			$this->Cell(38,5,''.$_POST['idpres'],'0',0,'C');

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
			$this->ln(2);

			//************************	***********************************************************************************************************
		}
		//Pie de página
		public function Footer()
		{
			$this->SetY(-15);
			$this->SetFont('Helvetica','I',10);
			$this->Cell(0, 10, 'Impreso por: Software SPID - Ideal 10 SAS. Pagina '.$this->getAliasNumPage().' de '.$this->getAliasNbPages(), 0, false, 'R', 0, '', 0, false, 'T', 'M');
		}
	}

	//Creación del objeto de la clase heredada
	//$pdf=new PDF('P','mm',array(210,140));
	$pdf = new MYPDF('P', 'mm', 'A4', true, 'UTF-8', false);
	$pdf->SetFooterMargin(10);
	// set auto page breaks
	$pdf->SetAutoPageBreak(TRUE, 10);

	// set a barcode on the page footer
	$pdf->setBarcode(date('Y-m-d H:i:s'));
	$pdf->AddPage();

	$pdf->SetFont('Times','',10);


	$pdf->SetAutoPageBreak(true,20);

	$pdf->SetFont('times','B',9);
	$pdf->SetY(43.7);
    $pdf->Cell(0.1);
	$pdf->Cell(33,4,'FECHA IMPRESION:','B',1,'L'); 
	
	$pdf->SetFont('times','',9);
	$pdf->SetY(43.7);
    $pdf->Cell(33.1);
	$pdf->Cell(67,4,''.$_POST['fecha'],'B',1,'L'); 

	$pdf->SetFont('times','B',9);
	$pdf->SetY(43.7);
   	$pdf->Cell(100.1);
	$pdf->Cell(27,4,'No RESOLUCION: ','LB',1,'L');

	$pdf->SetFont('times','',9);
	$pdf->SetY(43.7);
    $pdf->Cell(127.1);
	$pdf->Cell(72,4,' '.$_POST['nresol'],'B',1,'L'); 
	
	$pdf->SetFont('times','B',9);
	$pdf->SetY(47.7);
    $pdf->Cell(0.1);
	$pdf->Cell(33,4,'PROPIETARIO:','B',1,'L'); 
	
	$pdf->SetFont('times','',9);
	$pdf->SetY(47.7);
    $pdf->Cell(27.1);
	$pdf->Cell(73,4,''.substr(strtoupper($_POST['propietario']),0,80),'B',1,'L'); 

	$pdf->SetFont('times','B',9);
	$pdf->SetY(47.7);
   	$pdf->Cell(100.1);
	$pdf->Cell(27,4,'DIRECCION:','LB',1,'L');

	$pdf->SetFont('times','',9);
	$pdf->SetY(47.7);
    $pdf->Cell(122.1);
	$pdf->Cell(77,4,''.substr(strtoupper($_POST['direccion']),0,80),'B',1,'L'); 
		
	$pdf->SetFont('times','B',9);
	$pdf->SetY(51.7);
    $pdf->Cell(0.1);
	$pdf->Cell(38,4,'CEDULA CIUDADANIA:','B',1,'L'); 
	
	$pdf->SetFont('times','',9);
	$pdf->SetY(51.7);
    $pdf->Cell(38.1);
	$pdf->Cell(62,4,''.$_POST['documento'],'B',1,'L'); 

	$pdf->SetFont('times','B',9);
	$pdf->SetY(51.7);
   	$pdf->Cell(100.1);
	$pdf->Cell(27,4,'VEREDA:','LB',1,'L');

	$pdf->SetFont('times','',9);
	$pdf->SetY(51.7);
    $pdf->Cell(117.1);
	$pdf->Cell(82,4,''.$_POST['vereda'],'B',1,'L'); 
	
	$pdf->SetFont('times','B',9);
	$pdf->SetY(55.7);
    $pdf->Cell(0.1);
	$pdf->Cell(36.7,4,'CEDULA CATASTRAL:','B',1,'L'); 
	
	$pdf->SetFont('times','',9);
	$pdf->SetY(55.7);
    $pdf->Cell(37.1);
	$pdf->Cell(63,4,''.$_POST['catastral'],'B',1,'L'); 

	$pdf->SetFont('times','B',9);
	$pdf->SetY(55.7);
   	$pdf->Cell(100.1);
	$pdf->Cell(12,4,'HA:','LB',1,'L');

	$pdf->SetFont('times','',9);
	$pdf->SetY(55.7);
    $pdf->Cell(112.1);
	$pdf->Cell(20,4,''.$_POST['ha'],'B',1,'L'); 
	
	$pdf->SetFont('times','B',9);
	$pdf->SetY(55.7);
   	$pdf->Cell(132.1);
	$pdf->Cell(8,4,'M2:','LB',1,'L');

	$pdf->SetFont('times','',9);
	$pdf->SetY(55.7);
    $pdf->Cell(140.1);
	$pdf->Cell(15,4,''.$_POST['mt2'],'B',1,'L'); 
	
	$pdf->SetFont('times','B',9);
	$pdf->SetY(55.7);
   	$pdf->Cell(155.1);
	$pdf->Cell(8,4,'AC:','LB',1,'L');

	$pdf->SetFont('times','',9);
	$pdf->SetY(55.7);
    $pdf->Cell(163.1);
	$pdf->Cell(36,4,''.$_POST['areac'],'B',1,'L'); 
	
	$pdf->SetFont('times','B',9);
	$pdf->SetY(59.7);
   	$pdf->Cell(100.1);
	$pdf->Cell(8,4,'Tipo:','L',0,'L');
	if($_POST['tipop']=='urbano')
	{
  		//$_POST['nestrato']=$_POST['nestrato'];
 	}
	if($_POST['tipop']=='rural')
 	{
   		$_POST['nestrato']=$_POST['nrango'];
 	}

	$pdf->SetFont('times','',9);
	$pdf->SetY(59.7);
    $pdf->Cell(108.1);
	$pdf->Cell(24,4,''.$_POST['tipop'],'',0,'L'); 
	
	$pdf->SetFont('times','B',9);
	$pdf->SetY(59.7);
   	$pdf->Cell(132.1);
	$pdf->Cell(8,4,'Estrato:','L',0,'L');

	$pdf->SetFont('times','',9);
	$pdf->SetY(59.7);
    $pdf->Cell(145.1);
	$pdf->Cell(75,4,''.substr($_POST['nestrato'],0,40),'',0,'L'); 
	
	$pdf->SetFont('times','B',9);
	$pdf->SetY(69.7);
	$pdf->SetFillColor(220,220,220);
	$pdf->Cell(199,4,'LIQUIDACION IMPUESTO PREDIAL','B',0,'C',1);	
	$pdf->SetY(73.7); 	
	$pdf->Cell(20,4,'AÑO','BR',0,'C');
	$pdf->Cell(35,4,'AVALUO','LBR',0,'C');
	$pdf->Cell(144,4,'DESCRIPCION','LBR',0,'C');
	$pdf->SetY(77.7);
	for($x=0;$x<count((array) $_POST['pvigencias']);$x++)
	{	
		//$interes=$_POST[dinteres1][$cont]+$_POST[dipredial][$cont];
		$pdf->Cell(20,4,''.$_POST['pvigencias'][$x],'BR',0,'C');
		$pdf->Cell(35,4,''.number_format((float) ($_POST['pavaluo'][$x] ?? 0),2),'LBR',0,'C');
		$pdf->Cell(144,4,'VIGENCIA PRESCRITA','LB',1,'C');
	}
	$cont=0;
	while($cont<(6-count((array) $_POST['pvigencias'])))
 	{
		$pdf->Cell(20,4,'---','BR',0,'C');
		$pdf->Cell(35,4,'---','LBR',0,'C');
		$pdf->Cell(144,4,'---','LB',1,'C');	 
		$cont=$cont +1;
 	}

 	preg_match("/([0-9]{4})\-([0-9]{2})\-([0-9]{2})/", $_POST['fecha'],$fecha);

 	$sqlr = "SELECT id_cargo, id_comprobante FROM pptofirmas WHERE id_comprobante='26' AND vigencia='$fecha[1]'";
	$res = isset($linkbd) ? mysqli_query($linkbd,$sqlr) : null;
	while($row=$res instanceof \mysqli_result ? mysqli_fetch_assoc($res) : null)
	{
		$sqlr1="SELECT cedulanit,(SELECT nombrecargo FROM planaccargos WHERE codcargo='".$row["id_cargo"]."') FROM planestructura_terceros WHERE codcargo='".$row["id_cargo"]."' AND estado='S'";
		$res1 = isset($linkbd) ? mysqli_query($linkbd,$sqlr1) : null;
		$row1 = $res1 instanceof \mysqli_result ? mysqli_fetch_row($res1) : null;
		$persona = buscatercero($row1[0]);
		$cargo = $row1[1];
	}

	$pdf->ln(6);
			
	$y=$pdf->GetY();		
		
	$pdf->RoundedRect(10, 43, 199, $y-87, 1.2,'' );
	$y=$pdf->GetY();	
	$pdf->RoundedRect(10, 69, 199, $y-69, 1.2,'' );
	$pdf->SetFont('times','B',9);
	$pdf->ln(20);
	$pdf->SetFont('times','B',9);
	$pdf->Cell(50);
	$pdf->Cell(80,4,$persona,'T',1,'C');
	$pdf->Cell(50);
	$pdf->Cell(80,4,$cargo,'',1,'C');

	$pdf->ln(20);
	$pdf->Cell(50);
	$pdf->SetFont('times','B',9);
	$pdf->Cell(80,4,''.strtoupper($_SESSION['usuario']),'T',1,'C');
	$pdf->Cell(50);
	$pdf->SetFont('times','B',9);
	$pdf->Cell(80,4,'ELABORO','',1,'C');
	$pdf->Output();
?> 



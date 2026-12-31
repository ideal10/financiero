<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
	require_once("tcpdf/tcpdf_include.php");
	require('comun.inc');
	require('funciones.inc');
	if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
	date_default_timezone_set("America/Bogota");
	class MYPDF extends TCPDF 
	{
		public function Header() //Cabecera de página
		{
			$linkbd=conectar_v7();
			$sqlr="select *from configbasica where estado='S'";
			//echo $sqlr;
			$res=mysqli_query($linkbd,$sqlr);
			while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
			{
				$nit=$row[0];
				$rs=$row[1];
			}
			//Parte Izquierda
			$this->Image(App\Storage\Branding::path('imagenes/eng.jpg'),15,10,25,25);
			$this->SetFont('dejavusans','B',18);
			$this->SetY(10);
			$this->Cell(270,5,''.$rs,0,0,'C'); 
			$this->SetFont('dejavusans','B',12);
			$this->SetY(10);
			//$this->Cell(270,20,'SECRETARÍA DE HACIENDA MUNICIPAL',0,0,'C'); 
			//$this->SetFont('dejavusans','B',10);
			//$this->SetY(15);
			$this->Cell(270,20,'PRESUPUESTO',0,0,'C'); 
			//$this->SetY(20);
			$this->SetY(15);
			preg_match( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST['fecha'],$fecha);
			$fechaf=$fecha[3]."-".$fecha[2]."-".$fecha[1];
			preg_match( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST['fecha2'],$fecha);
			$fechaf2=$fecha[3]."-".$fecha[2]."-".$fecha[1];	
			$this->Cell(270,20,'EJECUCION DE GASTOS DEL '.$fechaf.' AL '.$fechaf2,0,0,'C'); 
			$this->SetFont('dejavusans','',6);
			$this->RoundedRect(10, 36, 280, 8, 1.2, '1111', '');
			$this->SetY(36.5);
			$this->SetX(10.6);
			$this->SetFillColor(150,150,150);
			$this->SetTextColor(255,255,255);
			$this->Cell(279,6.8,'',0,0,'C',1);
			$this->SetY(38);
			$this->SetFont('dejavusans','',7);
			$this->Cell(20,4,'CUENTA',0,0,'C');
			$this->Cell(25,4,'NOMBRE',0,0,'C');
			$this->Cell(5,4,'FTES',0,0,'C');
			$this->Cell(20,4,'PRES.INI',0,0,'C');
			$this->Cell(20,4,'ADICION',0,0,'C');
			$this->Cell(20,4,'REDUC.',0,0,'C');
			$this->Cell(20,4,'CREDITO',0,0,'C');
			$this->Cell(20,4,'CONT.CRD',0,0,'C');
			$this->Cell(20,4,'PRES.DEF',0,0,'C');
			$this->Cell(20,4,'CDP',0,0,'C');
			$this->Cell(20,4,'COMPROM.',0,0,'C');
			$this->Cell(20,4,'OBLIGACIONES',0,0,'C');
			$this->Cell(20,4,'PAGOS',0,0,'C');
			$this->Cell(20,4,'SALDO',0,0,'C');
		}
		public function Footer()
		{
			$linkbd=conectar_v7();
			$sqlr="SELECT direccion,telefono,web,email FROM configbasica WHERE estado='S'";
			$resp=mysqli_query($linkbd,$sqlr);
			while($row=$resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null)
			{
				$direcc=iconv($_SESSION["VERCARPDFINI"], $_SESSION["VERCARPDFFIN"]."//TRANSLIT",strtoupper($row[0]));
				$telefonos=$row[1];
				$dirweb=iconv($_SESSION["VERCARPDFINI"], $_SESSION["VERCARPDFFIN"]."//TRANSLIT",strtoupper($row[3]));
				$coemail=iconv($_SESSION["VERCARPDFINI"], $_SESSION["VERCARPDFFIN"]."//TRANSLIT",strtoupper($row[2]));
			}
			if($direcc!=''){$vardirec="Dirección: $direcc, ";}
			else {$vardirec="";}
			if($telefonos!=''){$vartelef="Telefonos: $telefonos";}
			else{$vartelef="";}
			if($dirweb!=''){$varemail="Email: $dirweb, ";}
			else {$varemail="";}
			if($coemail!=''){$varpagiw="Pagina Web: $coemail";}
			else{$varpagiw="";}
			$this->SetFont('helvetica', 'I', 8);
			$txt = <<<EOD
$vardirec $vartelef
$varemail $varpagiw
EOD;
			$this->Write(0, $txt, '', 0, 'C', true, 0, false, false, 0);
			$this->Cell(0, 10, 'Page '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
		}
	}
	//$pdf = new MYPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
	$pdf = new MYPDF('L','mm','Legal', true, 'iso-8859-1', false);
	$pdf->SetDocInfoUnicode (true); 
	$pdf->SetAuthor('G&CSAS');
	$pdf->SetTitle('Certificados');
	$pdf->SetSubject('Certificado de Disponibilidad');
	$pdf->SetKeywords('TCPDF, PDF, example, test, guide');
	$pdf->SetMargins(11, 45, 11);// set margins
	$pdf->SetHeaderMargin(45);// set margins
	$pdf->SetFooterMargin(20);// set margins
	$pdf->SetAutoPageBreak(TRUE, 20);// set auto page breaks
	if (@file_exists(__DIR__.'/lang/spa.php')) 
	{
		require_once(__DIR__.'/lang/spa.php');
		$pdf->setLanguageArray($l);
	}
	$pdf->AddPage();
	$sumacdp=$sumarp=$sumaop=$sumap=$sumai=$sumapi=$sumapad=$sumapred=$sumapcr=$sumapccr=$cont=0;
	$pdf->SetFont('dejavusans','',6);
	for($x=0;$_POST['cuenta'] != null && $x<count((array) $_POST['cuenta']);$x++)
	{		 		
		$sumapcr+=(float)$_POST['cred'][$x];
		$sumapccr+=(float)$_POST['contra'][$x];
		$sumapred+=(float)$_POST['red'][$x];
		$sumapad+=(float)$_POST['adc'][$x];
		$sumapi+=(float)$_POST['pid'][$x];
		$sumai+=(float)$_POST['ppto'][$x]; 
		$sumacdp+=(float)$_POST['cdpd'][$x];
		$sumarp+=(float)$_POST['rpd'][$x];
		$sumaop+=(float)$_POST['cxpd'][$x];
		$sumap+=(float)$_POST['egd'][$x];
		$sumasaldo+=(float)$_POST['saldos'][$x];
		$nombrett=iconv($_SESSION["VERCARPDFINI"], $_SESSION["VERCARPDFFIN"]."//TRANSLIT",$_POST['nombre'][$x]);
		$lineas = $pdf->getNumLines($nombrett, 25);
		$altura=(3*$lineas);
		if ($con%2==0){$pdf->SetFillColor(255,255,255);}
		else {$pdf->SetFillColor(245,245,245);}
		$pdf->cell(20,$altura,$_POST['cuenta'][$x],0,0,'L',1);
		$pdf->MultiCell(25,$altura,$nombrett,0,'L',true,0,'','',true,0,false,true,0,'T',false);
		$pdf->cell(5,$altura,substr($_POST['fuente'][$x],0,1),0,0,'C',1);
		$pdf->cell(20,$altura,number_format((float) ($_POST['pid'][$x] ?? 0),2,',','.'),0,0,'R',1);
		$pdf->cell(20,$altura,number_format((float) ($_POST['adc'][$x] ?? 0),2,',','.'),0,0,'R',1);
		$pdf->cell(20,$altura,number_format((float) ($_POST['red'][$x] ?? 0),2,',','.'),0,0,'R',1);
		$pdf->cell(20,$altura,number_format((float) ($_POST['cred'][$x] ?? 0),2,',','.'),0,0,'R',1);
		$pdf->cell(20,$altura,number_format((float) ($_POST['contra'][$x] ?? 0),2,',','.'),0,0,'R',1);
		$pdf->cell(20,$altura,number_format((float) ($_POST['ppto'][$x] ?? 0),2,',','.'),0,0,'R',1);
		$pdf->cell(20,$altura,number_format((float) ($_POST['cdpd'][$x] ?? 0),2,',','.'),0,0,'R',1);
		$pdf->cell(20,$altura,number_format((float) ($_POST['rpd'][$x] ?? 0),2,',','.'),0,0,'R',1);
		$pdf->cell(20,$altura,number_format((float) ($_POST['cxpd'][$x] ?? 0),2,',','.'),0,0,'R',1);
		$pdf->cell(20,$altura,number_format((float) ($_POST['egd'][$x] ?? 0),2,',','.'),0,0,'R',1);
		$pdf->cell(20,$altura,number_format((float) ($_POST['saldos'][$x] ?? 0),2,',','.'),0,1,'R',1);
		$con=$con+1;
	}
	$pdf->SetFont('dejavusans','',5);
	$psumasaldo=round(fdiv((float)$sumacdp, (float)$sumai)*100,2);
	$pdf->SetFillColor(150,150,150);
	$pdf->SetTextColor(255,255,255);
	
	$linkbd=conectar_v7();
	$sqlr="select *from configbasica where estado='S'";
	$res=mysqli_query($linkbd,$sqlr);
	while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
	{
		$rs=$row[1];
		$nalca=$row[6];
	}
	$sqlr="select *from  tesoparametros where estado='S'";
	$res=mysqli_query($linkbd,$sqlr);
	while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){$teso=iconv($_SESSION["VERCARPDFINI"], $_SESSION["VERCARPDFFIN"]."//TRANSLIT",$row[4]);}
	$pdf->ln(20);
	$yy1=$pdf->gety();
	$pdf->Cell(40);
	$pdf->Cell(80,4,iconv($_SESSION["VERCARPDFINI"], $_SESSION["VERCARPDFFIN"]."//TRANSLIT",$nalca),'T',1,'C',0);
	$pdf->Cell(40);
	$pdf->Cell(80,4,iconv($_SESSION["VERCARPDFINI"], $_SESSION["VERCARPDFFIN"]."//TRANSLIT",$rs),'',1,'C');
	$pdf->ln(20);
	$pdf->SetY($yy1);
	$pdf->SetFont('times','B',9);
	$pdf->Cell(135);
	$pdf->Cell(80,4,''.$teso,'T',1,'C');
	$pdf->Cell(135);
	$pdf->Cell(80,4,'JEFE TESORERIA','',1,'C');
$pdf->Output();




?> 


	
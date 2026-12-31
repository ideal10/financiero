<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
	require_once("tcpdf/tcpdf_include.php");
	require('comun.inc');
	require "funciones.inc";
	date_default_timezone_set("America/Bogota");
	if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    class MYPDF extends TCPDF {

        // Load table data from file

        public function Header() 
		{
			if ($_POST['estado']=='R'){$this->Image('imagenes/reversado02.png',75,41.5,50,15);}
			$linkbd = conectar_v7();
			$linkbd -> set_charset("utf8");
			$sqlr="select *from configbasica where estado='S' ";
			//echo $sqlr;
			$res=mysqli_query($linkbd, $sqlr);
			while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
			{
				$nit=$row[0];
				$rs=$row[1];
				$nalca=$row[6];
			}
			$detallegreso = $_POST['detallegreso'];
			//Parte Izquierda
			$this->Image(App\Storage\Branding::logoPath(),  13, 13, 20, 20, 'JPG', '', 'T', true, 300, '', false, false, 0, false, false, false);// Logo
			$this->SetFont('helvetica','B',8);
			$this->SetY(10);
			$this->RoundedRect(10, 10, 277, 25, 1,'');
			$this->Cell(0.1);
			$this->Cell(26,25,'','R',0,'L'); 
			$this->SetY(8);
			$this->SetX(80);
			$this->SetFont('helvetica','B',9);
			$this->Cell(160,15,strtoupper("$rs"),0,0,'C'); 
			$this->SetFont('helvetica','B',7);
			$this->SetY(12);
			$this->SetX(80);
			$this->Cell(160,15,'NIT: '.$nit,0,0,'C');
			//*****************************************************************************************************************************
			$this->SetFont('helvetica','B',9);			 
			$this->SetY(23);
			$this->SetX(36);
			$this->Cell(251,12,"REPORTE DE RECAUDO",'T',0,'C'); 
			$mov='';
			if(isset($_POST['movimiento']))
			{
				if(!empty($_POST['movimiento']))
				{
					if($_POST['movimiento']=='401'){$mov="DOCUMENTO DE REVERSION";}
				}
			}

			$this->SetFont('helvetica','B',6);

			$this->SetY(10);
			$this->SetX(257);
			$this->Cell(35,6.8," FECHA: ".date("d/m/Y"),"L",0,'L');
			$this->SetY(17);
			$this->SetX(257);
			$this->Cell(35,6," VIGENCIA: ".vigencia_usuarios($_SESSION['cedulausu']),"L",0,'L');
			//**********************************************************
			$this->SetFont('times','B',10);
			$this->ln(12);
			//**********************************************************
		}
        public function Footer() 
		{
			$linkbd = conectar_v7();
			$linkbd -> set_charset("utf8");
			$sqlr="SELECT direccion,telefono,web,email FROM configbasica WHERE estado='S'";
			$resp=mysqli_query($linkbd, $sqlr);
			$user = $_SESSION['nickusu'];	
			$fecha = date("Y-m-d H:i:s");
			$ip = $_SERVER['REMOTE_ADDR'];
			$useri = $_POST['user'];
			while($row=$resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null)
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
			$this->SetFont('helvetica', 'I', 8);
			$txt = <<<EOD
			$vardirec $vartelef
			$varemail $varpagiw
			EOD;
			$this->SetFont('helvetica', 'I', 6);
			$this->Cell(277,10,'','T',0,'T');
			$this->ln(2);
			$this->Write(0, $txt , '', 0, 'C', true, 0, false, false, 0);
			//$this->Cell(25, 10, 'Hecho por: '.$useri, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(25, 10, 'Impreso por: '.$user, 0, false, 'C', 0, '', 0, false, 'T', 'M');
            $this->SetX(25);
			$this->Cell(107, 10, 'IP: '.$ip, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(35, 10, 'Fecha: '.$fecha, 0, false, 'C', 0, '', 0, false, 'T', 'M');
            $this->Cell(107, 10, 'IDEAL.10 S.A.S', 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(20, 10, 'Pagina '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T','M');

			
		}
        // Colored table
        public function ColoredTable($data) {
            // Colors, line width and bold font
            $this->SetFillColor(222, 222, 222);
            $this->SetTextColor(000);
            $this->SetDrawColor(128, 0, 0);
            $this->SetLineWidth(0.3);
            $this->SetFont('helvetica','',6);
            // Header
            $w = [25, 20, 50,20,20,20,20,50,20,32];
            $header =[
                "Consecutivo de recaudo",
                "Código de usuario",
                "Nombre",
                "Número de factura",
                "Fecha de recaudo",
                "Descuento",
                "Medio de pago",
                "Realiza",
                "Estado",
                "Valor pago"
            ];
            $num_headers = count($header);
            for ($i=0; $i < $num_headers; $i++) { 
                $this->Cell($w[$i], 7, $header[$i], 0, 0, 'C', 1);
            }
            $this->Ln();
            // Color and font restoration
            $this->SetFillColor(245,245,245);
            $this->SetTextColor(0);
            $this->SetFont('');
            // Data
            $fill = 0;
            $total = 0;
            foreach($data as $row) {
                $this->Cell($w[0], 6, $row['consecutivo'], '', 0, 'C', $fill);
                $this->Cell($w[1], 6, $row['cod_usuario'], '', 0, 'C', $fill);
                $this->Cell($w[2], 6, strtoupper($row['nombre']), '', 0, 'C', $fill);
                $this->Cell($w[3], 6, $row['numero_factura'], '', 0, 'C', $fill);
                $this->Cell($w[4], 6, $row['fecha_recaudo'], '', 0, 'C', $fill);
                $this->Cell($w[5], 6, $row['descuento'], '', 0, 'C', $fill);
                $this->Cell($w[6], 6, $row['medio_pago'], '', 0, 'C', $fill);
                $this->Cell($w[7], 6, strtoupper($row['realiza']), '', 0, 'C', $fill);
                $this->Cell($w[8], 6, $row['estado'], '', 0, 'C', $fill);
                $this->Cell($w[9], 6, '$'.number_format((float) ($row['valor_pago'] ?? 0)), '', 0, 'R', $fill);
                $this->Ln();
                $total += $row['valor_pago'];
                $fill=!$fill;
            }
            $this->Cell(array_sum($w), 0, '', '');
            $this->Ln();
            $this->SetFont('helvetica','B',8);
            $this->SetFillColor(245,245,245);
            $this->Cell(array_sum($w)-$w[9], 6, 'TOTAL:', '', 0, 'R');
            $this->Cell($w[count($w)-1], 6, '$'.number_format((float) ($total ?? 0)), '', 0, 'R');
        }
    }
    
    // create new PDF document
    $pdf = new MYPDF('L','mm','Letter', true, 'UTF-8', false);
    
    // set document information
    $pdf->SetCreator(PDF_CREATOR);
	$pdf->SetAuthor('IDEALSAS');
	$pdf->SetTitle('REPORTE DE RECAUDO');
	$pdf->SetSubject('REPORTE DE RECAUDO');
    $pdf->SetKeywords('TCPDF, PDF, example, test, guide');
    
    // set margins
    $pdf->SetMargins(10, 38, 10);// set margins
	$pdf->SetHeaderMargin(38);// set margins
	$pdf->SetFooterMargin(17);// set margins
	$pdf->SetAutoPageBreak(TRUE, 20);
    
    
    // set some language-dependent strings (optional)
    if (@file_exists(__DIR__.'/lang/eng.php')) {
        require_once(__DIR__.'/lang/eng.php');
        $pdf->setLanguageArray($l);
    }
    
    // ---------------------------------------------------------
    
    // set font
    $pdf->SetFont('helvetica', '', 12);
    
    // add a page
    $pdf->AddPage();
    
    // column titles
    $header = ['Country', 'Capital', 'Area (sq km)', 'Pop. (thousands)'];
    
    // data loading
    $linkbd=conectar_v7();
    $intCodigoUsuario = $_GET['codigo'];
	$intNumeroFactura = $_GET['factura'];
	$intConsecutivo = $_GET['consecutivo'];
	$dateInicio = $_GET['dateInicio'];
	$dateFinal = $_GET['dateFinal'];
	$dateRange ="";
	$total=0;

    if($dateInicio !="" && $dateFinal !=""){
		$arrFechaInicio = explode("/",$dateInicio);
		$arrFechaFinal = explode("/",$dateFinal);
		$dateInicio = ($legacyDate = date_create($arrFechaInicio[2]."-".$arrFechaInicio[1]."-".$arrFechaInicio[0])) instanceof \DateTimeInterface ? date_format($legacyDate,"Y-m-d") : false;
		$dateFinal = ($legacyDate = date_create($arrFechaFinal[2]."-".$arrFechaFinal[1]."-".$arrFechaFinal[0])) instanceof \DateTimeInterface ? date_format($legacyDate,"Y-m-d") : false;
		$dateRange = " AND fecha_recaudo >= '$dateInicio' AND fecha_recaudo <= '$dateFinal'";
	}
	$sql = "SELECT 
			codigo_recaudo as consecutivo,
			DATE_FORMAT(fecha_recaudo,'%d/%m/%Y') as fecha_recaudo,
			cod_usuario, 
			suscriptor as nombre,
			numero_factura,
			descuento_intereses as descuento,
			medio_pago,
			valor_pago,
			usuario as realiza,
			estado 
			FROM srv_recaudo_factura
			WHERE estado='ACTIVO' AND cod_usuario LIKE '$intCodigoUsuario%' AND numero_factura LIKE '$intNumeroFactura%'
			AND codigo_recaudo LIKE '$intConsecutivo%' $dateRange ORDER BY id ASC
	";
	$request = ($legacyQueryResult = mysqli_query($linkbd,$sql)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult,MYSQLI_ASSOC) : [];
    // print colored table
    $pdf->ColoredTable($request);
    
    // ---------------------------------------------------------
    
    // close and output PDF document
    $pdf->Output('reporte_recaudo.pdf', 'I');
    
    //============================================================+
    // END OF FILE
    //============================================================+
?> 



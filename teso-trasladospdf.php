<?php
	require_once("tcpdf/tcpdf_include.php");    
	require('comun.inc');
	if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }	
	date_default_timezone_set("America/Bogota");
	class MYPDF extends TCPDF {
		public function Header(){
			$linkbd=conectar_v7();
			$linkbd -> set_charset("utf8");
			$sqlr = "SELECT * FROM configbasica WHERE estado='S'";
			$res = mysqli_query($linkbd,$sqlr);
			while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
				$nit=$row[0];
				$rs=$row[1];
			}
			$this->Image(App\Storage\Branding::logoPath(), 12, 12, 25, 25, 'JPG', '', 'T', true, 300, '', false, false, 0, false, false, false);// Logo
			$this->SetFont('helvetica','B',8);
			$this->SetY(10);
			$this->RoundedRect(10, 10, 190, 29, 1,'1001' );
			$this->Cell(30,29,'','R',0,'L'); 
			$this->SetY(10);
			$this->SetX(40);
			$this->SetFont('helvetica','B',12);
			$this->Cell(127,13,"$rs",0,0,'C'); 
			$this->SetY(16);
			$this->SetX(40);
			$this->SetFont('helvetica','B',11);
			$this->Cell(127,10,"$nit",0,0,'C');
			//*****************************************************************************************************************************
			$this->SetFont('helvetica','B',14);
			$this->SetY(10);
			$this->Cell(50.1);
			$this->Cell(149,31,'',0,1,'C'); 
			$this->SetY(8);
			$this->Cell(50.1);
			//************************************
			$this->SetFont('helvetica','B',10);
			$this->SetY(10);
			$this->Cell(157);
			$this->Cell(33,15,'','LB',0,'L');
			$this->SetY(10);
			$this->Cell(157.5);
			$this->Cell(33,8,'Número: '.$_POST['idcomp'],0,0,'L');
			$this->SetY(18);
			$this->Cell(157.5);
			$this->Cell(33,7,'Fecha: '.$_POST['fecha'],0,0,'L');
			$this->SetY(20);
			$this->SetY(25);
			$this->SetX(40);
			$this->SetFont('helvetica','B',12);
			$this->Cell(127,14,'COMPROBANTE TRASLADOS','T',1,'C');
		}
		public function Footer(){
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
			
			$txt = <<<EOD
			$vardirec $vartelef
			$varemail $varpagiw
			EOD;
			$this->SetFont('helvetica', 'I', 5);
			$this->Cell(190,7,'','T',0,'T');
			$this->ln(1);
			$this->Write(0, $txt , '', 0, 'C', true, 0, false, false, 0);

			$usuario = $_POST["user"];
            $sql_usuario = "SELECT nom_usu FROM usuarios WHERE usu_usu = '$usuario'";
            $row_usuario = ($legacyQueryResult = mysqli_query($linkbd, $sql_usuario)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

			$this->Cell(50, 10, 'Hecho por: '.$row_usuario["nom_usu"], 00, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'Impreso por: '.$user, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'IP: '.$ip, 0, false, 'C',0, '', 0, false, 'T', 'M');
			//$this->Cell(30, 10, 'Fecha: '.$fecha, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, '', 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'IDEAL.10 S.A.S', 0, false, 'C', 0, '', 0, false, 'T', 'M');
            $this->Cell(20, 10, 'Pagina '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');

			switch ($_POST['estadoc']) {
				case 'ANULADO':
					$img_file = "assets/img/anulado.png";
					$this->SetAlpha(0.35);
					$this->Image($img_file, 0, 20, 230, 250, '', '', '', false, 300, '', false, false, 300);
					$this->SetAlpha(1);
					break;
				case 'REVERSADO':
					$img_file = "assets/img/reversado.png";
					$this->SetAlpha(0.35);
					$this->Image($img_file, 0, 20, 230, 280, '', '', '', false, 300, '', false, false, 300);
					$this->SetAlpha(1);
					break;
			}
		}
	}
	$pdf = new MYPDF('P','mm','Letter', true, 'utf8', false);
	$pdf->SetDocInfoUnicode (true); 
	// set document information
	$pdf->SetCreator(PDF_CREATOR);
	$pdf->SetAuthor('IDEAL10');
	$pdf->SetTitle('Comprobante');
	$pdf->SetSubject('Comprobante');
	$pdf->SetKeywords('Comprobante');
	$pdf->SetMargins(10, 38, 10);// set margins
    $pdf->SetHeaderMargin(38);// set margins
    $pdf->SetFooterMargin(17);// set margins
	$pdf->SetAutoPageBreak(TRUE, 20);// set auto page breaks
	// set some language-dependent strings (optional)
	if (@file_exists(__DIR__.'/lang/spa.php')){
		require_once(__DIR__.'/lang/spa.php');
		$pdf->setLanguageArray($l);
	}

	$pdf->AddPage();

	$pdf->Ln(3);
	$pdf->SetFont('helvetica','B',10);
	$lineas = $pdf->getNumLines($_POST['concepto'],160);
	$lineas2 = $lineas * 5;
	$pdf->Cell(30,$lineas2,'CONCEPTO:',0,0,'C');
	$pdf->SetFont('helvetica','',10);
	$pdf->MultiCell(160,$lineas2,$_POST['concepto'],0,'L',0,1,'','');

	$pdf ->ln(5);
	$yy=$pdf->GetY();	
	//$pdf->SetY($yy);
	//$yy=$pdf->GetY();	
	$pdf->SetFillColor(222,222,222);
	$pdf->SetFont('helvetica','B',7);
	$pdf->Cell(0.1);
	$pdf->Cell(36,5,'Banco',0,0,'C',1); 
	$pdf->Cell(26,5,'No TRANS.',0,0,'C',1);
	$pdf->Cell(14,5,'CC-O',0,0,'C',1);
	$pdf->SetFont('helvetica','B',7);
	$pdf->Cell(36,5,'CTA BANCO ORIGEN',0,0,'C',1);
	$pdf->MultiCell(14,5,'CC-D',0,'C',1,0,'','',true,'',false,true,0,'M',true);
	$pdf->MultiCell(36,5,'CTA BANCO DESTINO',0,'C',1,0,'','',true,'',false,true,0,'M',true);
	$pdf->MultiCell(28,5,'Valor',0,'C',1,0,'','',true,'',false,true,0,'M',true);
	$pdf->SetFont('helvetica','',6);
	$pdf->ln(5);
	$con=0;
	while ($con<count((array) $_POST['dnbancos'])){	
		if($vv>=170){ 
			$pdf->AddPage();
			$vv=$pdf->gety();
		}
		if ($con%2==0){
			$pdf->SetFillColor(245,245,245);
		}else{
			$pdf->SetFillColor(255,255,255);
		}	
		$pdf->MultiCell(36,4,''.$_POST['dnbancos'][$con],0,'L',true,0,'','',true,0,false,true,0,'M',true);
		$pdf->MultiCell(26,4,''.$_POST['dconsig'][$con],0,'C',true,0,'','',true,0,false,true,0,'M',true);
		$pdf->MultiCell(14,4,$_POST['dccs'][$con],0,'C',true,0,'','',true,0,false,true,0,'M',true);
		$pdf->MultiCell(36,4,$_POST['dcbs'][$con],0,'C',true,0,'','',true,0,false,true,0,'M',true);
		$pdf->MultiCell(14,4,''.$_POST['dccs2'][$con],0,'C',true,0,'','',true,0,false,true,0,'M',true);
		$pdf->MultiCell(36,4,$_POST['dcbs2'][$con],0,'C',true,0,'','',true,0,false,true,0,'M',true);
		$pdf->MultiCell(28,4,'$'.number_format((float) ($_POST['dvalores'][$con] ?? 0),2),0,'R',true,1,'','',true,0,false,true,0,'M',true);
		$con=$con+1;
	}
	$pdf->ln(2);
	$pdf->Cell(164,5,'Total','T',0,'R');
	$pdf->SetX(174);
	$pdf->Cell(26,5,$_POST['totalcf'],'T',0,'C');
	$pdf ->ln(5);	
	$pdf->SetFont('helvetica','B',9);
	$pdf->MultiCell(190,4,'SON: '.$_POST['letras'],'T','L');
	$pdf->ln(5);

	$linkbd = conectar_v7();
	$linkbd->set_charset("utf8");

	$sql_comp = "SELECT cuenta, detalle, SUM(valdebito) AS valdebito, SUM(valcredito) AS valcredito FROM comprobante_det WHERE tipo_comp = '10' AND numerotipo = '".$_POST['idcomp']."' GROUP BY cuenta ORDER BY cuenta ASC"; 
	$row_comp = ($legacyQueryResult = mysqli_query($linkbd, $sql_comp)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];

	foreach ($row_comp as $key => $comprobante) {
        $sql_cuenta = "SELECT nombre FROM cuentasnicsp WHERE cuenta = '$comprobante[cuenta]'";
        $row_cuenta = ($legacyQueryResult = mysqli_query($linkbd, $sql_cuenta)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
        $row_comp[$key]["nombre_cuenta"] = $row_cuenta["nombre"] != "" ? $row_cuenta["nombre"] : "Cuenta no creada";
    }

	if (!empty($row_comp)) {
		$pdf->SetFont('helvetica','B',8);
		$pdf->SetFillColor(208,250,229);
		$pdf->MultiCell(190,5,"DISCRIMINACIÓN CONTABLE","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
		$pdf->ln();
		$pdf->MultiCell(30,10,"Cuenta","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
		$pdf->MultiCell(40,10,"Nombre","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
		$pdf->MultiCell(60,10,"Detalle","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
		$pdf->MultiCell(30,10,"Debito","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
		$pdf->MultiCell(30,10,"Credito","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
		$pdf->ln();
        $pdf->SetFont('helvetica','',8);
        $pdf->SetFillColor(255,255,255);
        $totalDebito = $totalCredito = 0;
        foreach ($row_comp as $comprobante) {
            $saldoCuenta = round($comprobante["valdebito"],2) - round($comprobante["valcredito"], 2);
            if($saldoCuenta < 0){
                $ValDebito = 0;
                $ValCredito = $saldoCuenta*(-1);
            }else{
                $ValDebito = $saldoCuenta;
                $ValCredito = 0;
            }
            $height = $pdf->getNumLines($comprobante['detalle'])*7;
            $pdf->MultiCell(30,$height,"$comprobante[cuenta]","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(40,$height,"$comprobante[nombre_cuenta]","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(60,$height,"$comprobante[detalle]","LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(30,$height,"$".number_format((float) ($ValDebito ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
            $pdf->MultiCell(30,$height,"$".number_format((float) ($ValCredito ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);

            $totalDebito += $ValDebito;
            $totalCredito += $ValCredito;
            $pdf->ln();
            $getY = $pdf->getY();
            if ($getY > 220) {
                $pdf->AddPage();
            }
        }

        $pdf->SetFont('helvetica','B',8);
        $pdf->MultiCell(130,5,"TOTALES:","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(30,5,"$".number_format((float) ($totalDebito ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
        $pdf->MultiCell(30,5,"$".number_format((float) ($totalCredito ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
		
	}

	$pdf->ln(25);
	$sqlr = "SELECT funcionario,nomcargo FROM firmaspdf_det WHERE idfirmas='11' AND estado ='S' AND fecha < '" . $_POST['fecha'] . "' ORDER BY orden";
	$res = mysqli_query($linkbd, $sqlr);
	while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
		$_POST['ppto'][] = $row[0];
		$_POST['nomcargo'][] = $row[1];
	}
	for ($x = 0; $x < count((array) $_POST['ppto']); $x++) {
		$pdf->ln(14);
		$v = $pdf->gety();
		if ($v >= 251) {
			$pdf->AddPage();
			$pdf->ln(20);
			$v = $pdf->gety();
		}
		$pdf->setFont('helvetica', 'B', 8);
		if (($x % 2) == 0) {
			if (isset ($_POST['ppto'][$x + 1])) {
				$pdf->Line(17, $v, 107, $v);
				$pdf->Line(112, $v, 202, $v);
				$v2 = $pdf->gety();
				$pdf->Cell(104, 4, '' . $_POST['ppto'][$x], 0, 1, 'C', false, 0, 0, false, 'T', 'C');
				$pdf->Cell(104, 4, '' . $_POST['nomcargo'][$x], 0, 1, 'C', false, 0, 0, false, 'T', 'C');
				$pdf->SetY($v2);
				$pdf->Cell(295, 4, '' . $_POST['ppto'][$x + 1], 0, 1, 'C', false, 0, 0, false, 'T', 'C');
				$pdf->Cell(295, 4, '' . $_POST['nomcargo'][$x + 1], 0, 1, 'C', false, 0, 0, false, 'T', 'C');
			} else {
				$pdf->Line(50, $v, 160, $v);
				$pdf->Cell(190, 4, '' . $_POST['ppto'][$x], 0, 1, 'C', false, 0, 0, false, 'T', 'C');
				$pdf->Cell(190, 4, '' . $_POST['nomcargo'][$x], 0, 0, 'C', false, 0, 0, false, 'T', 'C');
			}
			$v3 = $pdf->gety();
		}
		$pdf->SetY($v3);
		$pdf->SetFont('helvetica', '', 7);
	}


	$pdf->Output();
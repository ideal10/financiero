<?php
    require_once("tcpdf/tcpdf.php");
	require('comun.inc');
	require "funciones.inc";
    require 'funcionesSP.inc.php';
	date_default_timezone_set("America/Bogota");
	if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
	class MYPDF extends TCPDF {
        protected $last_page_flag = false;

        public function Close() {
            $this->last_page_flag = true;
            parent::Close();
        }

		public function Header() {
			$linkbd = conectar_v7();
			$linkbd -> set_charset("utf8");
			$sqlr="SELECT * FROM configbasica WHERE estado='S'";
			$res=mysqli_query($linkbd, $sqlr);
			while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
				$nit = $row[0];
				$rs  = $row[1];
			}
			//Parte Izquierda
			$this->Image(App\Storage\Branding::logoPath(),  13, 13, 20, 20, 'JPG', '', 'T', true, 300, '', false, false, 0, false, false, false);// Logo
			$this->SetFont('helvetica','B',8);
			$this->SetY(10);
			$this->RoundedRect(10, 10, 190, 25, 1,'');
			$this->Cell(0.1);
			$this->Cell(26,25,'','R',0,'L');
			$this->SetY(8);
			$this->SetX(40);
			$this->SetFont('helvetica','B',9);
			$this->Cell(140,15,strtoupper("$rs"),0,0,'C');
			$this->SetFont('helvetica','B',7);
			$this->SetY(12);
			$this->SetX(40);
			$this->Cell(140,15,'NIT: '.$nit,0,0,'C');
			//*****************************************************************************************************************************
			$this->SetFont('helvetica','B',9);
			$this->SetY(23);
			$this->SetX(36);
            $this->Cell(164,12,"CERTIFICADO DE PLAN ANUAL DE ADQUISICIONES",'T',0,'C');


            $this->SetFont('helvetica','B',9);
			$this->SetY(10);
			$this->SetX(167);
			$this->Cell(30,7," FECHA: ". (($legacyDate = date_create(FECHA)) instanceof \DateTimeInterface ? date_format($legacyDate,'d/m/Y') : false),"L",0,'L');
			$this->SetY(17);
			$this->SetX(167);
            $this->Cell(35,6,"","L",0,'L');

            $this->SetFont('helvetica','B',9);
			$this->SetY(15);
			$this->SetX(167);
			$this->Cell(30,7," PAA: ". CODPAA,"L",0,'L');
			$this->SetY(25);
			$this->SetX(167);
            $this->Cell(35,6,"","",0,'L');

			//**********************************************************
			$this->SetFont('times','B',10);
			$this->ln(12);
			//**********************************************************
            if($_POST["estado"]=="N"){
                $img_file = "assets/img/anulado.png";
                $this->SetAlpha(0.35);
                $this->Image($img_file, 0, 20, 250, 280, '', '', '', false, 300, '', false, false, 300);
                $this->SetAlpha(1);
            }
		}
		public function Footer()
		{
			$linkbd = conectar_v7();
			$linkbd -> set_charset("utf8");
			$sqlr="SELECT direccion,telefono,web,email FROM configbasica WHERE estado='S'";
			$resp=mysqli_query($linkbd, $sqlr);
			$user = $_SESSION['nickusu'];
            $cedula = $_SESSION['cedulausu'];
			$fecha = date("Y-m-d H:i:s");
			$ip = $_SERVER['REMOTE_ADDR'];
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

            if ($this->last_page_flag) {
				$sql_firma = "SELECT funcionario, nomcargo FROM firmaspdf_det WHERE idfirmas = 6 AND estado = 'S' ORDER BY fecha DESC";
				$row_firma = ($legacyQueryResult = mysqli_query($linkbd, $sql_firma)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

				$nombre = strtoupper($row_firma["funcionario"]);
				$cargo = strtoupper($row_firma["nomcargo"]);

                $this->setY(240);
                $this->setX(70);
                $this->SetFont('helvetica','B',6);
                $this->SetFillColor(208,250,229);
                $this->cell(70,4,'DATOS DE AUTORIZANTE','LRTB',0,'C',1);
                $this->ln();
                $this->setX(70);
                $this->SetFont('helvetica','B',6);
                $this->SetFillColor(255,255,255);
                $this->MultiCell(70,4," NOMBRE: " . $nombre,"LRTB",'L',true,0,'','',true,0,false,true,0,'M',true);
                $this->ln();
                $this->setX(70);
                $this->SetFont('helvetica','B',6);
                $this->SetFillColor(255,255,255);
                $this->MultiCell(70,4," CARGO: " . $cargo,"LRTB",'L',true,0,'','',true,0,false,true,0,'M',true);
                $this->ln();
                $this->setX(70);
                $this->SetFont('helvetica','',6);
                $this->SetFillColor(255,255,255);
                $this->cell(70,15,'Firma','LRTB',0,'C',1);
            } else {
            // ... footer for the normal page ...
            }

            $this->setY(280);
			$this->SetFont('helvetica', 'I', 8);
			$txt = <<<EOD
			$vardirec $vartelef
			$varemail $varpagiw
			EOD;
			$this->SetFont('helvetica', 'I', 6);
			$this->Cell(277,10,'','T',0,'T');
			$this->ln(2);
			$this->Write(0, $txt , '', 0, 'C', true, 0, false, false, 0);


			$this->Cell(50, 10, 'Hecho por: '.$user, 00, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'Impreso por: '.$user, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'IP: '.$ip, 0, false, 'C',0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'Fecha: '.$fecha, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'IDEAL.10 S.A.S', 0, false, 'C', 0, '', 0, false, 'T', 'M');
            $this->Cell(20, 10, 'Pagina '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
		}
	}
    define("CODPAA", $_POST["codadquisicion"]);
    define("FECHA", $_POST["fecha"]);
	$consecutivo = $_POST["codigosol"];
	$codPaa = CODPAA;
	$vigencia = date("Y", strtotime(FECHA));
    $pdf = new MYPDF('P','mm','Letter', true, 'iso-8859-1', false);
    $pdf->SetDocInfoUnicode (true);
    // set document information
    $pdf->SetCreator(PDF_CREATOR);
    $pdf->SetAuthor('IDEALSAS');
    $pdf->SetTitle('CERTIFICADO PAA');
    $pdf->SetSubject('CERTIFICADO PAA');
    $pdf->SetKeywords('TCPDF, PDF, example, test, guide');
    $pdf->SetMargins(10, 38, 10);// set margins
    $pdf->SetHeaderMargin(38);// set margins
    $pdf->SetFooterMargin(17);// set margins
    $pdf->SetAutoPageBreak(TRUE, 20);// set auto page breaks
    // set some language-dependent strings (optional)
    if (@file_exists(__DIR__.'/lang/spa.php'))
    {
        require_once(__DIR__.'/lang/spa.php');
        $pdf->setLanguageArray($l);
    }
    $pdf->SetFillColor(255,255,255);
    $pdf->AddPage();

    $linkbd = conectar_v7();
    $linkbd -> set_charset("utf8");

	$sql_paa = "SELECT paa.duracionest,paa.dias, modalidad.nombre AS nombre_modalidad, fuente.nombre AS nombre_fuente, paa.fechaestinicio, paa.contacto_respon, paa.valortotalest AS valor_estimado, paa.descripcion FROM contraplancompras AS paa
	JOIN plan_modalidad_seleccion AS modalidad ON modalidad.codigo = paa.modalidad
	JOIN plan_fuentes_paa AS fuente ON fuente.codigo = paa.fuente
	WHERE paa.vigencia = '$vigencia' AND paa.codplan = $codPaa";
	$row_paa = ($legacyQueryResult = mysqli_query($linkbd, $sql_paa)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
	$nombreModalidad = $row_paa["nombre_modalidad"];
	$nombreFuente = $row_paa["nombre_fuente"];
	$codMes = $año = date("m", strtotime($row_paa["fechaestinicio"]));
	$duracionEstimada = $row_paa["duracionest"];
    $dias = $row_paa["dias"];
	$responsable = strtoupper($row_paa["contacto_respon"]);
	$valorEstimado = $row_paa["valor_estimado"];
	$descripcion = $row_paa["descripcion"];
	$sql_mes = "SELECT nombre FROM meses WHERE id = $codMes";
	$row_mes = ($legacyQueryResult = mysqli_query($linkbd, $sql_mes)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

	$sql_codigos = "SELECT codigosaprob FROM contrasolicitudpaa WHERE codigo = $consecutivo";
	$row_codigos = ($legacyQueryResult = mysqli_query($linkbd, $sql_codigos)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

	$arr_codigos = explode("-", $row_codigos["codigosaprob"]);

	$nombreMes = $row_mes["nombre"];
	$objeto = "QUE EL PLAN ANUAL DE ADQUSICIÓN MUNICIPAL CON CÓDIGO " . CODPAA . " CUYO OBJETO ES " . $descripcion . ", SE ENCUENTRAN INCLUIDOS LOS SERVICIOS Y/O ELEMENTOS QUE SE DETALLAN A CONTINUACIÓN";

    $pdf->SetFont('helvetica','B',9);
    $pdf->SetFillColor(208,250,229);
    $pdf->MultiCell(190,8,"EL FUNCIONARIO AUTORIZANTE HACE CONSTAR","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();
	$pdf->SetFillColor(255,255,255);
    $pdf->SetTextColor(0,0,0);
    $pdf->SetFont('Helvetica','',8);
    $pdf->MultiCell(25,5,"CERTIFICADO N°:","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(15,5,$consecutivo,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(25,5,"FECHA CERTIFICADO:","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(20,5,($legacyDate = date_create(FECHA)) instanceof \DateTimeInterface ? date_format($legacyDate,'d/m/Y') : false,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(25,5,"CODIGO PAA:","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(15,5,CODPAA,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
	$pdf->MultiCell(25,5,"VALOR ESTIMADO:","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
	$pdf->MultiCell(40,5,"$".number_format((float) ($valorEstimado ?? 0), 2),"LRBT",'R',true,0,'','',true,0,false,true,0,'M',true);
	$pdf->ln();
	$pdf->MultiCell(35,5,"MODALIDAD SELECCIÓN:","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(55,5,$nombreModalidad,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
	$pdf->MultiCell(35,5,"FUENTE:","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->MultiCell(65,5,$nombreFuente,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
	$pdf->ln();
	$pdf->MultiCell(25,8,"MES A CONTRATAR:","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
	$pdf->MultiCell(20,8,$nombreMes,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
	$pdf->MultiCell(25,8,"DURACIÓN ESTIMADA:","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
	$pdf->MultiCell(15,8,"$duracionEstimada meses y $dias dias","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
	$pdf->MultiCell(30,8,"RESPONSABLE:","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
	$pdf->MultiCell(75,8,$responsable,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);

	$pdf->ln();
	$pdf->MultiCell(35, 25, "CERTIFICA:", "LRBT", 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
    $pdf->MultiCell(155, 25, $objeto, "LRBT", 'J', true, 0, '', '', true, 0, false, true, 0, 'M', true);
	$pdf->ln();
    $pdf->SetFont('helvetica','B',9);
    $pdf->SetFillColor(208,250,229);
    $pdf->MultiCell(190,5,"PRODUCTOS INCLUIDOS EN EL PLAN ANUAL DE ADQUISICIÓN MUNICIPAL","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->SetFont('Helvetica','',8);
    $pdf->SetFillColor(255,255,255);
    $pdf->ln();
	$pdf->MultiCell(25,10,"Item","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
	$pdf->MultiCell(45,10,"UNSPSC","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
	$pdf->MultiCell(120,10,"Descripción","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
	$pdf->ln();
	$pdf->SetFont('helvetica','',8);
	$pdf->SetFillColor(255,255,255);
	$fill = true;
	foreach ($arr_codigos as $key => $codigo) {
        $getY = $pdf->getY();
		if ($getY > 220) {
            $pdf->AddPage();
		}

		$sql_unspsc = "SELECT  nombre FROM productospaa WHERE codigo = $codigo";
		$row_unspsc = ($legacyQueryResult = mysqli_query($linkbd, $sql_unspsc)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
        $strNombre = $row_unspsc['nombre'];
        $strNombre = $strNombre != "" ? strtoupper(replaceChar($row_unspsc["nombre"])) :$strNombre;
		$height = $pdf->getNumLines($strNombre)*5;

		$pdf->MultiCell(25,$height,$key+1,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
		$pdf->MultiCell(45,$height,$codigo,"LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
		$pdf->MultiCell(120,$height,$strNombre,"LRBT",'L',true,0,'','',true,0,false,true,0,'M',true);
		$pdf->ln();
		$fill = !$fill;
	}


    $pdf->ln();
    $pdf->ln();

    $pdf->Output('certificado_paa'.'.pdf', 'I');
?>

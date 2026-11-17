<?php
    require_once("tcpdf/tcpdf.php");
	require('comun.inc');
	require "funciones.inc";
    require 'funcionesSP.inc.php';
	date_default_timezone_set("America/Bogota");
	ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);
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
            $this->Cell(164,12,"INGRESO DE ALMACEN",'T',0,'C');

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
			$this->Cell(30,7," NRO: ". CONSECUTIVO,"L",0,'L');
			$this->SetY(25);
			$this->SetX(167);
            $this->Cell(35,6,"","",0,'L');

			//**********************************************************
			$this->SetFont('times','B',10);
			$this->ln(12);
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
				$rp = $_POST["rp"];
				$fechaRp = $_POST["fechaRP"];
				$vigenciaRp = date("Y", strtotime($fechaRp));
				$consecutivo = $_POST["consecutivo"];

				$sql_rp = "SELECT supervisor, tercero FROM ccpetrp WHERE vigencia = '$vigenciaRp' AND consvigencia = $rp";
				$row_rp = ($legacyQueryResult = mysqli_query($linkbd, $sql_rp)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
				
				$documentoSupervisor = $row_rp["supervisor"];
				$arrSupervisor = buscaNombreTercero($row_rp["supervisor"]);
				$nombreSupervisor = $arrSupervisor[0] != "" ? $arrSupervisor[0] : "NOMBRE SUPERVISOR";

				$documentoContratista = $row_rp["tercero"];
				$arrContratista = buscaNombreTercero($row_rp["tercero"]);
				$nombreContratista = $arrContratista[0] != "" ? $arrContratista[0] : "NOMBRE CONTRATISTA";

				$sql_almacenista = "SELECT documento, funcionario, nomcargo FROM firmaspdf_det WHERE idfirmas = 6 AND estado = 'S'";
				$row_almacenista = ($legacyQueryResult = mysqli_query($linkbd, $sql_almacenista)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

				$documentoAlmacenista = $row_almacenista["documento"];
				$nombreAlmacenista = $row_almacenista["funcionario"];
				$cargoAlmacenista = $row_almacenista["nomcargo"];

				$sql_entrada_cab = "SELECT certifica_alm FROM alm_entrada_servicio_cab WHERE consecutivo = $consecutivo";
				$row_entrada_cab = ($legacyQueryResult = mysqli_query($linkbd, $sql_entrada_cab)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

				$certifica = $row_entrada_cab["certifica_alm"];


				if ($certifica == 1) {
					$this->setY(220);
				} else {
					$this->setY(250);
				}

				$this->setX(30);
				$this->SetFont('helvetica','B',6);
				$this->SetFillColor(153,221,255);
				$this->cell(70,4,'DATOS DE CONTRATISTA','LRTB',0,'C',1);
				$this->cell(70,4,'DATOS DE SUPERVISOR','LRTB',0,'C',1);
				$this->ln();
				$this->setX(30);
				$this->SetFont('helvetica','B',6);
				$this->SetFillColor(255,255,255);
				$this->MultiCell(70,4," NOMBRE: $nombreContratista","LRTB",'L',true,0,'','',true,0,false,true,0,'M',true);
				$this->MultiCell(70,4," NOMBRE: $nombreSupervisor","LRTB",'L',true,0,'','',true,0,false,true,0,'M',true);
				$this->ln();
				$this->setX(30);
				$this->SetFont('helvetica','B',6);
				$this->SetFillColor(255,255,255);
				$this->MultiCell(70,4," DOCUMENTO: $documentoContratista","LRTB",'L',true,0,'','',true,0,false,true,0,'M',true);
				$this->MultiCell(70,4," DOCUMENTO: $documentoSupervisor","LRTB",'L',true,0,'','',true,0,false,true,0,'M',true);
				$this->ln();
				$this->setX(30);
				$this->SetFont('helvetica','',6);
				$this->SetFillColor(255,255,255);
				$this->cell(70,15,'Firma','LRTB',0,'C',1);                
				$this->cell(70,15,'Firma','LRTB',0,'C',1);                

				if ($certifica == 1) {
					$this->setY(250);
					$this->setX(65);
					$this->SetFont('helvetica','B',6);
					$this->SetFillColor(153,221,255);
					$this->cell(70,4,'DATOS DE ALMACENISTA','LRTB',0,'C',1);
					$this->ln();
					$this->setX(65);
					$this->SetFont('helvetica','B',6);
					$this->SetFillColor(255,255,255);
					$this->MultiCell(70,4," NOMBRE: $nombreAlmacenista","LRTB",'L',true,0,'','',true,0,false,true,0,'M',true);
					$this->ln();
					$this->setX(65);
					$this->SetFont('helvetica','B',6);
					$this->SetFillColor(255,255,255);
					$this->MultiCell(70,4," DOCUMENTO: $documentoAlmacenista","LRTB",'L',true,0,'','',true,0,false,true,0,'M',true);
					$this->ln();
					$this->setX(65);
					$this->SetFont('helvetica','',6);
					$this->SetFillColor(255,255,255);
					$this->cell(70,15,'Firma','LRTB',0,'C',1);            
				}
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


            $sql_funcion = "SELECT id FROM ccpet_funciones WHERE nombre = 'Solicitud Cdp'";
            $row_funcion = ($legacyQueryResult = mysqli_query($linkbd, $sql_funcion)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
            $sql_auditoria = "SELECT usuario FROM ccpet_auditoria WHERE ccpet_funciones_id = $row_funcion[id] AND consecutivo = '$_POST[consecutivo]'";
            $row_auditoria = ($legacyQueryResult = mysqli_query($linkbd, $sql_auditoria)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
            if ($row_auditoria["usuario"] != "") {
                $strUsuario = $row_auditoria["usuario"];
            } else {
                $sqlrcc="SELECT * FROM `usuarios` WHERE `cc_usu` = '$cedula'";
                $respcc=mysqli_query($linkbd, $sqlrcc);
                $rowcc=$respcc instanceof \mysqli_result ? mysqli_fetch_row($respcc) : null;
                $strUsuario = $rowcc[1];
            }

			$this->Cell(50, 10, 'Hecho por: '.$strUsuario, 00, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'Impreso por: '.$user, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'IP: '.$ip, 0, false, 'C',0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'Fecha: '.$fecha, 0, false, 'C', 0, '', 0, false, 'T', 'M');
			$this->Cell(30, 10, 'IDEAL.10 S.A.S', 0, false, 'C', 0, '', 0, false, 'T', 'M');
            $this->Cell(20, 10, 'Pagina '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
		}
	}

    define("CONSECUTIVO", $_POST["consecutivo"]);
    define("FECHA", $_POST["fecha"]);
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	$sqlr="SELECT * FROM configbasica WHERE estado='S'";
	$res=mysqli_query($linkbd, $sqlr);
	while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
		$nit = $row[0];
		$rs  = $row[1];
	}

	$consecutivo = $_POST["consecutivo"];
	$fecha = $_POST["fecha"];
	$descripcion = $_POST["descripcion"];
	$rp = $_POST["rp"];
	$fechaRp = $_POST["fechaRP"];
	$vigenciaRp = date("Y", strtotime($fechaRp));
	$valor = $_POST["valor"];
	$titulo01 = "Los abajo firmantes, mediante el presente documento, certificamos lo siguiente:";
	$titulo01 = strtoupper($titulo01);
	
	$sql_entrada_cab = "SELECT certifica_alm FROM alm_entrada_servicio_cab WHERE consecutivo = $consecutivo";
	$row_entrada_cab = ($legacyQueryResult = mysqli_query($linkbd, $sql_entrada_cab)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

	$certifica = $row_entrada_cab["certifica_alm"];

	$sql_rp = "SELECT supervisor, tercero, detalle FROM ccpetrp WHERE vigencia = '$vigenciaRp' AND consvigencia = $rp";
	$row_rp = ($legacyQueryResult = mysqli_query($linkbd, $sql_rp)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
	
	$documentoSupervisor = $row_rp["supervisor"];
	$arrSupervisor = buscaNombreTercero($row_rp["supervisor"]);
	$nombreSupervisor = $arrSupervisor[0] != "" ? $arrSupervisor[0] : "NOMBRE SUPERVISOR";

	$documentoContratista = $row_rp["tercero"];
	$arrContratista = buscaNombreTercero($row_rp["tercero"]);
	$nombreContratista = $arrContratista[0] != "" ? $arrContratista[0] : "NOMBRE CONTRATISTA";

	$detalle = strClean(replaceChar($row_rp["detalle"]));
	
	$titulo02 = "El suscrito supervisor del contrato con numero de RP $rp del $vigenciaRp y el tecnico operativo de almacen, proceden a realizar la presente acta de entrada por servicio de almacen, correspondiente a los elementos entregados por el contratista <b>$nombreContratista</b> identificado con el NIT <b>$row_rp[tercero]</b>, en cumplimiento del objeto contractual:  <b>$detalle</b>, de conformidad con las obligaciones contractuales establecidas.";

	$titulo02 = strtoupper($titulo02);
	

	$sql_almacenista = "SELECT documento, funcionario, nomcargo FROM firmaspdf_det WHERE idfirmas = 6 AND estado = 'S'";
	$row_almacenista = ($legacyQueryResult = mysqli_query($linkbd, $sql_almacenista)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

	$documentoAlmacenista = $row_almacenista["documento"];
	$nombreAlmacenista = $row_almacenista["funcionario"];
	$cargoAlmacenista = $row_almacenista["nomcargo"];

	$titulo03 = "$nombreAlmacenista, actuando en calidad de $cargoAlmacenista, certifica la entrada de los elementos relacionados.";
	$titulo03 = strtoupper($titulo03);

	$sql_articulos = "SELECT cod_articulo, nom_articulo, cantidad, valor FROM alm_entrada_servicio_articulos WHERE consecutivo = $consecutivo ORDER BY CAST(cod_articulo AS UNSIGNED) ASC";
	$arrArticulos = ($legacyQueryResult = mysqli_query($linkbd, $sql_articulos)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];

    $pdf = new MYPDF('P','mm','Letter', true, 'iso-8859-1', false);
    $pdf->SetDocInfoUnicode (true);
    // set document information
    $pdf->SetCreator(PDF_CREATOR);
    $pdf->SetAuthor('IDEALSAS');
    $pdf->SetTitle('CERTIFICADO DE SERVICIO');
    $pdf->SetSubject('CERTIFICADO DE SERVICIO');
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

	
    $pdf->SetFont('helvetica','B',9);
    $pdf->SetFillColor(255,255,255);
    $pdf->MultiCell(190,10,"ENTRADA POR SERVICIO","",'C',true,0,'','',true,0,false,true,0,'M',true);
    $pdf->ln();
	$pdf->ln(5);
    
	$pdf->SetFont('helvetica','B',9);
    $pdf->SetFillColor(255,255,255);
    $pdf->MultiCell(190,10,$titulo01,"",'L',true,0,'','',true,0,false,true,0,'M',true);

    $pdf->ln();

	$pdf->SetFont('helvetica','',9);
    $pdf->SetFillColor(255,255,255);
    $pdf->writeHTMLCell(190,30,'','',$titulo02,'',0,true,true,'L',true);

	$pdf->ln();

	
	$pdf->SetFillColor(153,221,255);
	$pdf->SetFont('helvetica','B',9);
	$pdf->SetTextColor(0,0,0);
	$pdf->MultiCell(30,5,"Código articulo","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
	$pdf->MultiCell(95,5,"Nombre","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
	$pdf->MultiCell(30,5,"Cantidad","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
	$pdf->MultiCell(35,5,"Valor total","LRBT",'C',true,0,'','',true,0,false,true,0,'M',true);
	$pdf->ln();
	$fill = true;  

	foreach ($arrArticulos as $data) {
		if($pdf->GetY()>210){
			$pdf->AddPage();
		}

		$widthNomArticulo = 95;
    	$heightNomArticulo = $pdf->getStringHeight($widthNomArticulo, $data['nom_articulo']);
    	$height = max(5, $heightNomArticulo);

		$pdf->SetFillColor(245,245,245);
		$pdf->SetFont('helvetica','',9);
		$height = 12;
		$pdf->MultiCell(30,$height,$data['cod_articulo'],"",'C',$fill,0,'','',true,0,false,true,0,'M',true);
		$pdf->MultiCell(95,$height,$data['nom_articulo'],"",'L',$fill,0,'','',true,0,false,true,0,'M',true);
		$pdf->MultiCell(30,$height,$data['cantidad'],"",'C',$fill,0,'','',true,0,false,true,0,'M',true);
		$pdf->MultiCell(35,$height,"$".number_format((float) ($data['valor'] ?? 0), 2),"",'R',$fill,0,'','',true,0,false,true,0,'M',true);
		
		$total += $data["valor"];

		$pdf->ln();
		$fill = !$fill;
	}
	$pdf->ln();
	$pdf->MultiCell(155,4,"TOTAL","",'C',$fill,0,'','',true,0,false,true,0,'M',true);
	$pdf->MultiCell(35,4,"$".number_format((float) ($total ?? 0), 2),"",'R',$fill,0,'','',true,0,false,true,0,'M',true);

    $pdf->Output("acta_recibido_$consecutivo.pdf", 'I');
?>

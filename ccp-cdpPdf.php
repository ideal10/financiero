<?php
	require_once ("tcpdf/tcpdf_include.php");
	require 'comun.inc';
	require "funciones.inc";
    require "conversor.php";
	date_default_timezone_set("America/Bogota");
	if (session_status() === PHP_SESSION_NONE) { session_start(); }
	$linkbd = conectar_v7();
	$linkbd->set_charset("utf8");
	$sqlr = "SELECT id_cargo, id_comprobante FROM pptofirmas WHERE id_comprobante='6' AND vigencia='" . $_POST['vigencia'] . "' ORDER BY id_cargo DESC";
	$res = mysqli_query($linkbd, $sqlr);
	while ($row = ($res ? mysqli_fetch_assoc($res) : null)) {
		if ($row["id_cargo"] == '0') {
			$_POST['ppto'][] = buscatercero($_POST['tercero']);
			$_POST['nomcargo'][] = 'BENEFICIARIO';
		} else {
			$sqlr1 = "SELECT cedulanit,(SELECT nombrecargo FROM planaccargos WHERE codcargo='" . $row["id_cargo"] . "') FROM planestructura_terceros WHERE codcargo='" . $row["id_cargo"] . "' AND estado='S'";
			$res1 = mysqli_query($linkbd, $sqlr1);
			$row1 = ($res1 ? mysqli_fetch_row($res1) : null);
			$_POST['ppto'][] = buscatercero($row1[0]);
			$_POST['nomcargo'][] = $row1[1];
		}
	}

	$codigo_dominio = $_SESSION['codigo_dominio'];
	
	if ($codigo_dominio) {
		$logo1 = "assets/img/logos/escudo".$codigo_dominio.".jpg";
		
	} else {
		$logo1 = 'imagenes/escudo.jpg';
	}
class MYPDF extends TCPDF{
	public function Header(){

		global $logo1;

		if ($_POST['tipomov'] == '401' || $_POST['tipomov'] == '402') {
			$this->Image('imagenes/reversado02.png', 220, 25, 40, 10);
		}else if($_POST['estadoc'] == 'ANULADO'){
            $img_file = "assets/img/anulado.png";
            $this->SetAlpha(0.35);
            $this->Image($img_file, 0, 30, 360, 180, '', '', '', false, 400, '', false, false, 400);
            //$this->Image('imagenes/anulado.png', 220, 25, 40, 10);
        }
		$linkbd = conectar_v7();
		$linkbd->set_charset("utf8");
		$sqlr = "select *from configbasica where estado='S' ";
		//echo $sqlr;
		$res = mysqli_query($linkbd, $sqlr);
		while ($row = ($res ? mysqli_fetch_row($res) : null)) {
			$nit = $row[0];
			$rs = $row[1];
			$nalca = $row[6];
		}
		$detallegreso = $_POST['detallegreso'];
		//Parte Izquierda
		$this->Image($logo1, 13, 13, 20, 20, 'JPG', '', 'T', true, 300, '', false, false, 0, false, false, false);// Logo
		$this->SetFont('helvetica', 'B', 8);
		$this->SetY(10);
		$this->RoundedRect(10, 10, 277, 25, 1, '1111');
		$this->Cell(0.1);
		$this->Cell(26, 25, '', 'R', 0, 'L');
		$this->SetY(8);
		$this->SetX(67);
		$this->SetFont('helvetica', 'B', 9);
		$this->Cell(160, 15, strtoupper("$rs"), 0, 0, 'C');
		$this->SetFont('helvetica', 'B', 7);
		$this->SetY(12);
		$this->SetX(67);
		$this->Cell(160, 15, 'NIT: ' . $nit, 0, 0, 'C');
		//*****************************************************************************************************************************
		$this->SetFont('helvetica', 'B', 9);
		$this->SetY(23);
		$this->SetX(36.2);
		$this->Cell(251, 12, '', 'T', 0, 'C');
		$this->SetY(23);
		$this->SetX(20);
		$this->Cell(251, 12, "CERTIFICADO DE DISPONIBILIDAD PRESUPUESTAL", '', 0, 'C');
		$this->SetFont('helvetica', 'B', 6);
		$this->SetY(10);
		$this->SetX(257);
		$this->Cell(30, 4, " NÚMERO: " . $_POST['idcomp'], "L", 0, 'L');
		$this->SetY(14);
		$this->SetX(257);
		$this->Cell(35, 5, " FECHA: " . $_POST['fecha'], "L", 0, 'L');
		$this->SetY(19);
		$this->SetX(257);
		$this->Cell(35, 4, " VIGENCIA: " . $_POST['vigencia'], "L", 0, 'L');
	}
	public function Footer(){
		$linkbd = conectar_v7();
		$linkbd->set_charset("utf8");
		$sqlr = "SELECT direccion,telefono,web,email FROM configbasica WHERE estado='S'";
		$resp = mysqli_query($linkbd, $sqlr);
		$user = $_SESSION['nickusu'];
		$fecha = date("Y-m-d H:i:s");
		$ip = $_SERVER['REMOTE_ADDR'];
		$useri = $_POST['user'];
		while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
			$direcc = strtoupper($row[0]);
			$telefonos = $row[1];
			$dirweb = strtoupper($row[3]);
			$coemail = strtoupper($row[2]);
		}
		if ($direcc != '') {
			$vardirec = "Dirección: $direcc, ";
		} else {
			$vardirec = "";
		}
		if ($telefonos != '') {
			$vartelef = "Telefonos: $telefonos";
		} else {
			$vartelef = "";
		}
		if ($dirweb != '') {
			$varemail = "Email: $dirweb, ";
		} else {
			$varemail = "";
		}
		if ($coemail != '') {
			$varpagiw = "Pagina Web: $coemail";
		} else {
			$varpagiw = "";
		}
		$this->SetFont('helvetica', 'I', 8);
		$txt = <<<EOD
			$vardirec $vartelef
			$varemail $varpagiw
			EOD;
		$this->SetFont('helvetica', 'I', 6);
		$this->Cell(277, 10, '', 'T', 0, 'T');
		$this->ln(2);
		$this->Write(0, $txt, '', 0, 'C', true, 0, false, false, 0);
		$this->Cell(25, 10, 'Hecho por: ' . $useri, 0, false, 'C', 0, '', 0, false, 'T', 'M');
		$this->Cell(100, 10, 'Impreso por: ' . $user, 0, false, 'C', 0, '', 0, false, 'T', 'M');
		$this->Cell(30, 10, 'IP: ' . $ip, 0, false, 'C', 0, '', 0, false, 'T', 'M');
		/* $this->Cell(102, 10, 'Fecha: ' . $fecha, 0, false, 'C', 0, '', 0, false, 'T', 'M'); */
		$this->Cell(102, 10, ' ', 0, false, 'C', 0, '', 0, false, 'T', 'M');
		$this->Cell(5, 10, 'IDEAL.10 S.A.S    Pagina ' . $this->getAliasNumPage() . '/' . $this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');

	}
}
$pdf = new MYPDF('L', 'mm', 'Letter', true, 'iso-8859-1', false);
$pdf->SetDocInfoUnicode(true);
// set document information
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('IDEALSAS');
$pdf->SetTitle('Certificados');
$pdf->SetSubject('Certificado de Disponibilidad');
$pdf->SetKeywords('TCPDF, PDF, example, test, guide');
$pdf->SetMargins(10, 38, 10);// set margins
$pdf->SetHeaderMargin(38);// set margins
$pdf->SetFooterMargin(17);// set margins
$pdf->SetAutoPageBreak(TRUE, 20);// set auto page breaks
// set some language-dependent strings (optional)
if (@file_exists(dirname(__FILE__) . '/lang/spa.php')) {
	require_once (dirname(__FILE__) . '/lang/spa.php');
	$pdf->setLanguageArray($l);
}
$pdf->AddPage();

$crit1 = " ";
$crit2 = " ";
$crit3 = " ";

$vig = vigencia_usuarios($_SESSION['cedulausu']);
if ($_POST['vigencia'] != "") {
	$crit1 = " AND TB1.vigencia ='" . $_POST['vigencia'] . "' ";
} else {
	$crit1 = " AND TB1.vigencia ='$vig' ";
}
if ($_POST['numero'] != "") {
	$crit2 = " AND TB1.consvigencia like '%" . $_POST['numero'] . "%' ";
}
if ($_POST['fechaini'] != "" and $_POST['fechafin'] != "") {
	preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechaini'], $fecha);
	$fechai = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
	preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechafin'], $fecha);
	$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
	$crit3 = " AND TB1.fecha between '$fechai' and '$fechaf'  ";
}

$pdf->SetFont('helvetica', 'B', 9);
$pdf->MultiCell(277, 5, 'EL SUSCRITO ' . strtoupper($_POST['nomcargo'][0]), '0', 'C');
$pdf->Cell(277, 4, 'CERTIFICA:', 0, 0, 'C');
$pdf->SetFont('helvetica', '', 9);
$pdf->ln(5);
$pdf->MultiCell(277, 4, 'Que de acuerdo con el Presupuesto General de Ingresos y Gastos, para la vigencia fiscal de ' . $_POST['vigencia'] . ', existe saldo disponible y no comprometido, para amparar el compromiso que se pretende adquirir a continuación:', 0, 'L', false, 1, '', '', true, 0, false, true, 0, 'T', false);
$pdf->ln(2);
$pdf->SetFont('helvetica', 'B', 8);
$y = $pdf->GetY();
$pdf->SetFillColor(245, 245, 245);
$pdf->Cell(25, 7, "SOLICITANTE:", 'RB', 0, 'L', true);
$pdf->SetFont('helvetica', '', 9);
$pdf->Cell(252, 7, $_POST['solicita'], 0, 1, 'L', false, 0, 0, false, '', 'C');
$pdf->SetFont('helvetica', 'B', 8);

$contobj = $pdf->getNumLines($_POST['objeto'], 252);
$altobj = $contobj * 4;

$pdf->SetFillColor(245, 245, 245);
$pdf->Cell(25, $altobj, "OBJETO:", 'R', 0, 'L', true);
$pdf->SetFont('helvetica', '', 9);
$pdf->MultiCell(252, $altobj, $_POST['objeto'], 'T', 'L', false, 1, '', '', true, 0, false, true, '', 'T', false);

$pdf->RoundedRect(10, $y, 277, $altobj + 7, 1, '1111');
$pdf->ln(2);
$y = $pdf->GetY();
$pdf->SetFillColor(222, 222, 222);
$pdf->SetFont('helvetica', 'B', 6);

$pdf->Cell(20, 5, 'Rubro', 0, 0, 'C', 1);
$pdf->SetY($y);
$pdf->Cell(21);
$pdf->Cell(30, 5, 'Dependencia', 0, 0, 'C', 1);
$pdf->SetY($y);
$pdf->Cell(52);
$pdf->Cell(20, 5, 'Medio pago', 0, 0, 'C', 1);
$pdf->SetY($y);
$pdf->Cell(73);
$pdf->Cell(25, 5, 'Vig gasto', 0, 0, 'C', 1);
$pdf->SetY($y);
$pdf->Cell(99);
$pdf->Cell(40, 5, 'Proyecto', 0, 0, 'C', 1);
$pdf->SetY($y);
$pdf->Cell(140);
$pdf->Cell(25, 5, 'Programático', 0, 0, 'C', 1);
$pdf->SetY($y);
$pdf->Cell(166);
$pdf->Cell(30, 5, 'CCPET', 0, 0, 'C', 1);
$pdf->SetY($y);
$pdf->Cell(197);
$pdf->Cell(30, 5, 'Fuente', 0, 0, 'C', 1);
$pdf->SetY($y);
$pdf->Cell(228);
$pdf->Cell(25, 5, 'CPC', 0, 0, 'C', 1);
$pdf->SetY($y);
$pdf->Cell(254);
$pdf->Cell(23, 5, 'Valor', 0, 1, 'C', 1);
$pdf->ln(1);
$con = 0;
while ($con < count(is_array($_POST['dcuenta'] ?? null) ? $_POST['dcuenta'] : [])) {
	$v = $pdf->gety();
	if ($v >= 155) {
		$pdf->AddPage();
	}
	if ($con % 2 == 0) {
		$pdf->SetFillColor(255, 255, 255);
	} else {
		$pdf->SetFillColor(245, 245, 245);
	}
	$rubro = '';
	$partsFuente = explode('-', $_POST['dfuente'][$con]);
	if ($_POST['dbpim'][$con] != '') {
		$rubro = $_POST['dprogramatico'][$con] . "-" . $_POST['dbpim'][$con] . "-" . $partsFuente[0];
	} else {
		$partsCuenta = explode("-", $_POST['dcuenta'][$con]);
		$rubro = $partsCuenta[0] . "-" . $partsFuente[0];
	}
	$contadorRubro = $pdf->getNumLines($rubro, 21);
	$contadorProyecto = $pdf->getNumLines($_POST['dbpim'][$con] . ' - ' . ucwords($_POST['nombreProyecto'][$con]), 41);
	$contadorProgramatico = $pdf->getNumLines($_POST['dprogramatico'][$con] . ' - ' . $_POST['indpro'][$con], 26);
	$contadorCCPET = $pdf->getNumLines($_POST['dcuenta'][$con], 31);
	$contadorFuente = $pdf->getNumLines($_POST['dfuente'][$con], 31);
	$contadorCPC = $pdf->getNumLines($_POST['dfuente'][$con], 26);
	$alturamax = max($contadorRubro, $contadorProyecto, $contadorProgramatico, $contadorCCPET, $contadorFuente, $contadorCPC);
	$altura = $alturamax * 3;
	//mostrar tabla
	$pdf->SetFont('helvetica', '', 6);
	$pdf->MultiCell(20, $altura, $rubro, 0, 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
	$pdf->MultiCell(31, $altura, ucwords($_POST['dsecPresupuestal'][$con]), 0, 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
	$pdf->MultiCell(21, $altura, $_POST['dmedioPago'][$con], 0, 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
	$pdf->MultiCell(26, $altura, $_POST['dvigGasto'][$con], 0, 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
	$pdf->MultiCell(41, $altura, $_POST['dbpim'][$con] . ' - ' . ucwords($_POST['nombreProyecto'][$con]), 0, 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
	$pdf->MultiCell(26, $altura, $_POST['dprogramatico'][$con] . ' - ' . $_POST['indpro'][$con], 0, 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
	$pdf->MultiCell(31, $altura, $_POST['dcuenta'][$con], 0, 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
	$pdf->MultiCell(31, $altura, $_POST['dfuente'][$con], 0, 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
	$pdf->MultiCell(26, $altura, $_POST['dproductoservicio'][$con] . ' - ' . $_POST['nomCpc'][$con], 0, 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
	$pdf->MultiCell(24, $altura, "$ " . number_format((float)($_POST['dvalor'][$con] ?? 0), 2, $_SESSION["spdecimal"], $_SESSION["spmillares"]), 0, 'R', true, 1, '', '', true, 0, false, true, 0, 'M', true);
	$con = $con + 1;

}
if(count(is_array($_POST['dvigenciafutura'] ?? null) ? $_POST['dvigenciafutura'] : []) > 0){
    $pdf->ln(4);
    $pdf->SetFont('helvetica', 'B', 8);
    $pdf->Cell(277, 5, 'VIGENCIAS FUTURAS:', 0, 1, 'L');
    $pdf->SetFont('helvetica', '', 8);
    $pdf->Cell(252, 7, $_POST['numacuerdo'] . ' - ' . $_POST['objacuerdo'], 0, 1, 'L', false, 0, 0, false, '', 'C');

    $pdf->SetFont('helvetica', '', 6);

    $y = $pdf->GetY();
    $pdf->SetFillColor(222, 222, 222);
    $pdf->SetFont('helvetica', 'B', 6);

    $pdf->Cell(20, 5, 'Vigencia', 0, 0, 'C', 1);
    $pdf->SetY($y);
    $pdf->Cell(21);
    $pdf->Cell(50, 5, 'Sector', 0, 0, 'C', 1);
    $pdf->SetY($y);
    $pdf->Cell(72);
    $pdf->Cell(80, 5, 'Fuente', 0, 0, 'C', 1);
    $pdf->SetY($y);
    $pdf->Cell(153);
    $pdf->Cell(93, 5, 'Proyecto', 0, 0, 'C', 1);
    $pdf->SetY($y);
    $pdf->Cell(247);
    $pdf->Cell(30, 5, 'Valor', 0, 0, 'C', 1);
    $pdf->SetY($y);
    $pdf->Cell(250);

    $pdf->ln(4);
    $y = $pdf->GetY();
    

    for ($i = 0; $i < count(is_array($_POST['dvigenciafutura'] ?? null) ? $_POST['dvigenciafutura'] : []); $i++) {
        $v = $pdf->gety();
        if ($v >= 155) {
            $pdf->AddPage();
        }
        $altura = 5;
        if ($i % 2 == 0) {
            $pdf->SetFillColor(255, 255, 255);
        } else {
            $pdf->SetFillColor(245, 245, 245);
        }
        //mostrar tabla
        $pdf->SetFont('helvetica', '', 6);
        $pdf->MultiCell(20, $altura, $_POST['dvigenciafutura'][$i], 0, 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
        $pdf->MultiCell(50, $altura, ucwords($_POST['dsectorfuturo'][$i]), 0, 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
        $pdf->MultiCell(80, $altura, ucwords($_POST['dfuentefutura'][$i]), 0, 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
        $pdf->MultiCell(93, $altura, ucwords($_POST['dproyectofuturo'][$i]), 0, 'C', true, 0, '', '', true, 0, false, true, 0, 'M', true);
        $pdf->MultiCell(33, $altura, "$ " . number_format((float)($_POST['dvalorfuturo'][$i] ?? 0), 2, $_SESSION["spdecimal"], $_SESSION["spmillares"]), 0, 'R', true, 1, '', '', true, 0, false, true, 0, 'M', true);
        $_POST['cuentagas2'] = $_POST['cuentagas2'] + $_POST['dvalorfuturo'][$i];
        
    }
    $resultado = convertir($_POST['cuentagas2']);
    $_POST['letras'] = $resultado . " Pesos";
    
}
$pdf->ln(4);
$pdf->SetFont('helvetica', 'B', 7);
$pdf->Cell(223, 5, 'SON: ' . strtoupper($_POST['letras'] . " M/CTE"), 'T', 0, 'L');
$pdf->SetFont('helvetica', '', 7);
$pdf->Cell(30, 5, 'Total:', 'T', 0, 'R');
$pdf->Cell(24, 5, '$' . number_format((float)($_POST['cuentagas2'] ?? 0), 2, $_SESSION["spdecimal"], $_SESSION["spmillares"]), 'T', 1, 'R');
//$pdf->ln(6);
for ($x = 0; $x < count(is_array($_POST['ppto'] ?? null) ? $_POST['ppto'] : []); $x++) {
	/* $pdf->ln(6);
		  $v=$pdf->gety();
		  if($v>=180){
			  $pdf->AddPage();
			  $pdf->ln(15);
			  $v=$pdf->gety();
		  } */
	$pdf->setFont('helvetica', 'B', 6);
	$pdf->ln(15);
	$v = $pdf->gety();
	if ($v >= 180) {
		$pdf->AddPage();
		$pdf->ln(180);
		$v = $pdf->gety();
	}
	$pdf->setFont('helvetica', 'B', 6);

	if (($x % 2) == 0) {
		if (isset($_POST['ppto'][$x + 1])) {
			$pdf->Line(40, $v, 130, $v);
			$pdf->Line(170, $v, 260, $v);
			$v2 = $pdf->gety();
            if($_POST['ppto'][$x] == 'YIMY RONEY HEREDIA ACHAGUA'){
                $pdf->Image('imagenes/firma_yimy.png', 60, $v-10, 60, 20, 'PNG');
            }
            if($_POST['ppto'][$x + 1] == 'MARULANDA LOPEZ ESNEIDER FABIAN'){
                $pdf->Image('imagenes/Firma_Fabian.png', 180, $v - 10, 80, 12, 'PNG');
            }
			$pdf->Cell(150, 4, '' . $_POST['ppto'][$x], 0, 1, 'C', false, 0, 0, false, 'T', 'C');
			$pdf->Cell(150, 4, '' . strtoupper($_POST['nomcargo'][$x]), 0, 1, 'C', false, 0, 0, false, 'T', 'C');
			$pdf->SetY($v2);
			$pdf->Cell(410, 4, '' . $_POST['ppto'][$x + 1], 0, 1, 'C', false, 0, 0, false, 'T', 'C');
			$pdf->Cell(410, 4, '' . strtoupper($_POST['nomcargo'][$x + 1]), 0, 1, 'C', false, 0, 0, false, 'T', 'C');

		} else {
			$v = $v + 5;
			$pdf->ln(5);

			$pdf->Line(105, $v, 195, $v);
			$pdf->Cell(280, 4, '' . $_POST['ppto'][$x], 0, 1, 'C', false, 0, 0, false, 'T', 'C');
			$pdf->Cell(280, 4, '' . strtoupper($_POST['nomcargo'][$x]), 0, 0, 'C', false, 0, 0, false, 'T', 'C');
		}
		$v3 = $pdf->gety();
	}
	$pdf->SetY($v3);
	$pdf->SetFont('helvetica', '', 7);
}
$pdf->Output();

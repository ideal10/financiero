<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
require "conversor.php";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
$scroll = $_GET['scrtop'];
$totreg = $_GET['totreg'];
$idcta = $_GET['idcta'];
$altura = $_GET['altura'];
$filtro1 = "'" . $_GET['filtro1'] . "'";
$filtro2 = "'" . $_GET['filtro2'] . "'";
$filtro3 = "'" . $_GET['filtro3'] . "'";
$filtro4 = "'" . $_GET['filtro4'] . "'";
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 - Tesoreria</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo filemtime('JQuery/jquery-2.1.4.min.js'); ?>"></script>
	<script>
		function validar() {
			document.form2.submit();
		}

		function buscater(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bt.value = '1';
				document.form2.submit();
			}
		}

		function pdf() {
			document.form2.action = "pdfpredial.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function buscar() {
			document.form2.buscav.value = '1';
			document.form2.submit();
		}

		function buscavigencias() {
			//document.form2.buscarvig.value='1';
			vtotalpred = document.getElementsByName("dpredial[]");
			vtotaliqui = document.getElementsByName("dhavaluos[]");
			vtotalbomb = document.getElementsByName("dimpuesto1[]");
			vtotalmedio = document.getElementsByName("dimpuesto2[]");
			vtotalintp = document.getElementsByName("dipredial[]");
			vtotalintb = document.getElementsByName("dinteres1[]");
			vtotalintma = document.getElementsByName("dinteres2[]");
			vtotaldes = document.getElementsByName("ddescuentos[]");
			sumar = 0;
			sumarp = 0;
			sumarb = 0;
			sumarma = 0;
			sumarint = 0;
			sumarintp = 0;
			sumarintb = 0;
			sumarintma = 0;
			sumardes = 0;
			for (x = 0; x < vtotaliqui.length; x++) {
				sumar = sumar + parseFloat(vtotaliqui.item(x).value);
				sumarp = sumarp + parseFloat(vtotalpred.item(x).value);
				sumarb = sumarb + parseFloat(vtotalbomb.item(x).value);
				sumarma = sumarma + parseFloat(vtotalmedio.item(x).value);
				sumarint = sumarint + parseFloat(vtotalintp.item(x).value) + parseFloat(vtotalintb.item(x).value) + parseFloat(vtotalintma.item(x).value);
				sumarintp = sumarintp + parseFloat(vtotalintp.item(x).value);
				sumarintb = sumarintb + parseFloat(vtotalintb.item(x).value);
				sumarintma = sumarintma + parseFloat(vtotalintma.item(x).value);
				sumardes = sumardes + parseFloat(vtotaldes.item(x).value);
			}
			document.form2.totliquida.value = sumar;
			document.form2.totliquida2.value = sumar;
			document.form2.totpredial.value = sumarp;
			document.form2.totbomb.value = sumarb;
			document.form2.totamb.value = sumarma;
			document.form2.totint.value = sumarint;
			document.form2.intpredial.value = sumarintp;
			document.form2.intbomb.value = sumarintb;
			document.form2.intamb.value = sumarintma;
			document.form2.totdesc.value = sumardes;
		}

		function adelante(scrtop, numpag, limreg, filtro1, filtro2, filtro3, filtro4, next) {
			var maximo = document.getElementById('maximo').value;
			var actual = document.getElementById('numpredial').value;
			if (parseFloat(maximo) > parseFloat(actual)) {
				document.getElementById('oculto').value = '1';
				document.getElementById('numpredial').value = next;
				var idcta = document.getElementById('numpredial').value;
				document.form2.action = "teso-predialver.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro1=" + filtro1 + "&filtro2=" + filtro2 + "&filtro3=" + filtro3 + "&filtro4=" + filtro4;
				document.form2.submit();
			}
		}

		function atrasc(scrtop, numpag, limreg, filtro1, filtro2, filtro3, filtro4, prev) {
			var minimo = document.getElementById('minimo').value;
			var actual = document.getElementById('numpredial').value;
			if (parseFloat(minimo) < parseFloat(actual)) {
				document.getElementById('oculto').value = '1';
				document.getElementById('numpredial').value = prev;
				var idcta = document.getElementById('numpredial').value;
				document.form2.action = "teso-predialver.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro1=" + filtro1 + "&filtro2=" + filtro2 + "&filtro3=" + filtro3 + "&filtro4=" + filtro4;
				document.form2.submit();
			}
		}

		function iratras(scrtop, numpag, limreg, filtro1, filtro2, filtro3, filtro4) {
			var idcta = document.getElementById('numpredial').value;
			location.href = "teso-buscapredial.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro1=" + filtro1 + "&filtro2=" + filtro2 + "&filtro3=" + filtro3 + "&filtro4=" + filtro4;
		}
	</script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

	<span id="todastablas2"></span>
	<?php
	$numpag = $_GET['numpag'];
	$limreg = $_GET['limreg'];
	$scrtop = 22 * (int) $totreg;
	?>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='teso-predial.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='teso-buscapredial.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Agenda</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Duplicar pantalla</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path>
				</svg>
			</button>
			<button type="button" onClick="pdf()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
			<button type="button" onClick="iratras(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro1; ?>, <?php echo $filtro2; ?>, <?php echo $filtro3; ?>, <?php echo $filtro4; ?>)" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<form name="form2" method="post" action="">
		<?php
		$vigencia = date('Y');
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
		if ($_GET['idpredial'] != "") {
			echo "<script>document.getElementById('codrec').value=$_GET[idpredial];</script>";
		}
		$sqlr = "select MIN(idpredial), MAX(idpredial) from tesoliquidapredial ORDER BY idpredial";
		$res = mysqli_query($linkbd, $sqlr);
		$r = ($res ? mysqli_fetch_row($res) : null);
		$_POST['minimo'] = $r[0];
		$_POST['maximo'] = $r[1];
		if ($_POST['oculto'] == "") {
			if ($_POST['codrec'] != "" || $_GET['idpredial'] != "") {
				if ($_POST['codrec'] != "") {
					$sqlr = "select *from tesoliquidapredial where idpredial='$_POST[codrec]'";
				} else {
					$sqlr = "select *from tesoliquidapredial where idpredial ='$_GET[idpredial]'";
				}
			} else {
				$sqlr = "select * from  tesoliquidapredial ORDER BY idpredial DESC";
			}
			$res = mysqli_query($linkbd, $sqlr);
			$row = ($res ? mysqli_fetch_row($res) : null);
			$_POST['idpredial'] = $row[0];
			$_POST['numpredial'] = $row[0];
		}
		//*********** 11050501	CAJA PRINCIPAL esta es la cuenta que va a credito en todas las consignacones
		$fec = date("d/m/Y");
		// $_POST[fecha]=$fec; 		 		  			 
		$_POST['vigencia'] = $_SESSION['vigencia'];
		$check1 = "checked";
		$sqlr = "select *from tesoliquidapredial where idpredial=$_POST[numpredial]";
		//echo $sqlr;
		$res = mysqli_query($linkbd, $sqlr);
		$r = ($res ? mysqli_fetch_row($res) : null);
		$_POST['idpredial'] = $r[0];
		$_POST['numpredial'] = $r[0];
		$_POST['codcat'] = $r[1];
		$_POST['fecha'] = $r[2];
		$_POST['fechaprueba'] = $r[2];
		preg_match("/([0-9]{4})\-([0-9]{2})\-([0-9]{2})/", $_POST['fecha'], $fecha);
		$_POST['fecha'] = $fecha[3] . "/" . $fecha[2] . "/" . $fecha[1];
		$_POST['vigencia'] = $r[3];
		if ($r[18] == 'S') {
			$valuees = "ACTIVO";
			$stylest = "width:100%; background-color:#0CD02A; color:white; text-align:center;";
		}
		if ($r[18] == 'P') {
			$valuees = "PAGO";
			$stylest = "width:100%; background-color:#00472D; color:white; text-align:center;";
		}
		if ($r[18] == 'N') {
			$valuees = "ANULADO";
			$stylest = "width:100%; background-color:#FF0000; color:white; text-align:center;";
		}
		//$_POST[fecha]=$r[2];					
		//*************TASAS ******
		$sqlr = "select *from tesotasainteres where vigencia=" . $_SESSION['vigencia'];
		//echo $sqlr;
		$res = mysqli_query($linkbd, $sqlr);
		$r = ($res ? mysqli_fetch_row($res) : null);
		$tasam = [];
		$tasam[0] = $r[6];
		$tasam[1] = $r[7];
		$tasam[2] = $r[8];
		$tasam[3] = $r[9];
		$tasamoratoria[0] = 0;
		$sqlr = "SELECT valor_inicial,valor_final,tipo FROM dominios WHERE nombre_dominio='COBRO_ALUMBRADO' AND tipo='S'";
		$res = mysqli_query($linkbd, $sqlr);
		while ($row = ($res ? mysqli_fetch_row($res) : null)) {
			$_POST['cobroalumbrado'] = $row[0];
			$_POST['vcobroalumbrado'] = $row[1];
			$_POST['tcobroalumbrado'] = $row[2];
		}
		preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
		//$fechaactual=$fecha[3]."-".$fecha[2]."-".$fecha[1];
		//echo $fecha[2];
		if ($fecha[2] <= 3) {
			$tasamoratoria[0] = $tasam[0];
		} else {
			if ($fecha[2] <= 6) {
				$tasamoratoria[0] = $tasam[1];
			} else {
				if ($fecha[2] <= 6) {
					$tasamoratoria[0] = $tasam[2];
				} else {
					$tasamoratoria[0] = $tasam[3];
				}
			}
		}
		$_POST['tasamora'] = $tasamoratoria[0];
		$_POST['tasa'] = 0;
		$_POST['predial'] = 0;
		$_POST['descuento'] = 0;
		//***** BUSCAR FECHAS DE INCENTIVOS
		preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
		$fechaactual = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
		$sqlr = "select *from tesodescuentoincentivo where vigencia=" . $_SESSION['vigencia'] . " and ingreso='01' and estado='S'";
		$res = mysqli_query($linkbd, $sqlr);
		while ($r = ($res ? mysqli_fetch_row($res) : null)) {
			if ($r[7] <= $fechaactual && $fechaactual <= $r[8]) {
				$fdescuento = $r[2];
				$_POST['descuento'] = $r[2];
			}
			if ($fechaactual > $r[9] && $fechaactual <= $r[10]) {
				$fdescuento = $r[2];
				$_POST['descuento'] = $r[3];
			}
			if ($fechaactual > $r[11] && $fechaactual <= $r[12]) {
				$fdescuento = $r[2];
				$_POST['descuento'] = $r[4];
			}
		}
		switch ($_POST['tabgroup1']) {
			case 1:
				$check1 = 'checked';
				break;
			case 2:
				$check2 = 'checked';
				break;
			case 3:
				$check3 = 'checked';
		}
		//NEXT
		$sqln = "select *from tesoliquidapredial WHERE idpredial > '$_POST[idpredial]' ORDER BY idpredial ASC LIMIT 1";
		$resn = mysqli_query($linkbd, $sqln);
		$row = ($resn ? mysqli_fetch_row($resn) : null);
		$next = "'" . $row[0] . "'";
		//PREV
		$sqlp = "select *from tesoliquidapredial WHERE idpredial < '$_POST[idpredial]' ORDER BY idpredial DESC LIMIT 1";
		$resp = mysqli_query($linkbd, $sqlp);
		$row = ($resp ? mysqli_fetch_row($resp) : null);
		$prev = "'" . $row[0] . "'";
		$_POST['dcuentas'] = [];
		$_POST['dncuentas'] = [];
		$_POST['dtcuentas'] = [];
		$_POST['dvalores'] = [];
		if (strlen($_POST['codcat']) == 15) {
			/* $sqlr_cod = "SELECT cod_nuevo FROM tesopredioscodcatastralnuevo WHERE cod_viejo = '" . $_POST['codcat'] . "'";
			$res_cod = mysqli_query($linkbd, $sqlr_cod);
			$row_cod = ($res_cod ? mysqli_fetch_row($res_cod) : null);
			$_POST['codcat'] = $row_cod[0]; */
			$sqlr = "select *from  tesopredios_2020 where cedulacatastral='" . $_POST['codcat'] . "' AND ord = '001'";

			/* $sqlr="select *from tesopredios where cedulacatastral='".$_POST['codcat']."' AND ord = '001'"; */
		} else {
			$sqlr = "select *from tesopredios where cedulacatastral='" . $_POST['codcat'] . "' AND ord = '001'";
		}

		//echo "s:$sqlr";
		$res = mysqli_query($linkbd, $sqlr);
		while ($row = ($res ? mysqli_fetch_row($res) : null)) {
			//$_POST[vigencia]=$row[0];
			$_POST['catastral'] = $row[0];
			$_POST['ord'] = $row[1];
			$_POST['tot'] = $row[2];
			$_POST['ntercero'] = $row[6];
			$_POST['tercero'] = $row[5];
			$_POST['direccion'] = $row[7];
			$_POST['ha'] = $row[8];
			$_POST['mt2'] = $row[9];
			$_POST['areac'] = $row[10];
			$_POST['avaluo'] = number_format((float) ($row[11] ?? 0), 2);
			$_POST['avaluo2'] = number_format((float) ($row[11] ?? 0), 2);
			$_POST['vavaluo'] = $row[11];
			$_POST['tipop'] = $row[14];
			if ($_POST['tipop'] == 'urbano') {
				$_POST['estrato'] = $row[15];
				$tipopp = $row[15];
			} else {
				$_POST['rangos'] = $row[15];
				$tipopp = $row[15];
			}
			// $_POST[dcuentas][]=$_POST[estrato];		
			$_POST['dtcuentas'][] = $row[1];
			$_POST['dvalores'][] = $row[5];
			$_POST['buscav'] = "";
			$sqlr2 = "select *from tesotarifaspredial where vigencia='" . $_SESSION['vigencia'] . "' and tipo='$_POST[tipop]' and estratos=$tipopp";
			$res2 = mysqli_query($linkbd, $sqlr2);
			while ($row2 = ($res2 ? mysqli_fetch_row($res2) : null)) {
				$_POST['tasa'] = $row2[5];
				$_POST['predial'] = ($row2[5] / 1000) * \App\LegacyNumber::of($_POST['vavaluo']);
				$_POST['predial'] = number_format((float) ($_POST['predial'] ?? 0), 2);
			}
		}
		// echo "dc:".$_POST[dcuentas];
		?>
		<div class="tabspre">
			<div class="tab">
				<input type="radio" id="tab-1" name="tabgroup1" value="1" <?php echo $check1; ?>>
				<label for="tab-1">Liquidacion Predial</label>
				<!--Pestaña Liquidacion Predial-->
				<div class="content">
					<table class="inicio" align="center">
						<tr>
							<td class="titulos" colspan="9">Liquidar Predial</td>
							<td style="width:7%" class="cerrar">
								<a href="teso-principal.php">Cerrar</a>
							</td>
						</tr>
						<tr>
							<td style="width:10%;" class="saludo1">No Liquidaci&oacute;n:</td>
							<td style="width:10%;">
								<a href="#" onClick="atrasc(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro1; ?>, <?php echo $filtro2; ?>, <?php echo $filtro3; ?>, <?php echo $filtro4; ?>, <?php echo $prev; ?>)"><img src="imagenes/back.png" alt="anterior" align="absmiddle"></a>
								<input id="numpredial" name="numpredial" type="text" value="<?php echo $_POST['numpredial'] ?>" style="width:50%" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" readonly>
								<a href="#" onClick="adelante(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro1; ?>, <?php echo $filtro2; ?>, <?php echo $filtro3; ?>, <?php echo $filtro4; ?>, <?php echo $next; ?>)"><img src="imagenes/next.png" alt="siguiente" align="absmiddle"></a>
								<input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo" id="maximo">
								<input type="hidden" value="<?php echo $_POST['minimo'] ?>" name="minimo" id="minimo">
								<input type="hidden" value="<?php echo $_POST['codrec'] ?>" name="codrec" id="codrec">

								<input id="ord" type="hidden" name="ord" value="<?php echo $_POST['ord'] ?>">
								<input id="tot" type="hidden" name="tot" value="<?php echo $_POST['tot'] ?>">
								<input type="hidden" name="cobroalumbrado" value="<?php echo  $_POST['cobroalumbrado'] ?>" />
								<input type="hidden" name="vcobroalumbrado" value="<?php echo  $_POST['vcobroalumbrado'] ?>" />
								<input type="hidden" name="tcobroalumbrado" value="<?php echo  $_POST['tcobroalumbrado'] ?>" />
							</td>
							<td style="width:7%;" class="saludo1">Fecha:</td>
							<td style="width:10%">
								<input name="fecha" id="fecha" type="text" value="<?php echo $_POST['fecha'] ?>" maxlength="10" style="width:100%" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" readonly>
								<input type="hidden" name="fechaprueba" id="fechaprueba" value="<?php echo $_POST['fechaprueba'] ?>">
							</td>
							<td style="width:7%;" class="saludo1">Vigencia:</td>
							<td style="width:10%">
								<input name="vigencia" type="text" value="<?php echo $_POST['vigencia'] ?>" maxlength="2" style="width:100%" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" readonly>
							</td>
							<td style="width:10%;" class="saludo1">Tasa Interes Mora:</td>
							<td style="width:7%">
								<input name="tasamora" type="text" value="<?php echo $_POST['tasamora'] ?>" style="width:80%" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" readonly>%
							</td>
							<td style="width:7%;" class="saludo1">Descuento:</td>
							<td style="width:7%">
								<input name="descuento" type="text" value="<?php echo $_POST['descuento'] ?>" style="width:80%" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" readonly>%
							</td>
						</tr>
						<tr>
							<td class="saludo1">C&oacute;digo Catastral:</td>
							<td>
								<input id="codcat" type="text" name="codcat" style="width:100%" onKeyUp="return tabular(event,this)" onBlur="buscar(event)" value="<?php echo $_POST['codcat'] ?>" readonly>
								<input type="hidden" value="0" name="bt">
								<input type="hidden" name="chacuerdo" value="1">
								<input type="hidden" value="1" name="oculto" id="oculto">
								<input type="hidden" value="<?php echo $_POST['buscav'] ?>" name="buscav">
							</td>
							<td class="saludo1">Avaluo Vigente:</td>
							<td>
								<input name="avaluo2" value="<?php echo $_POST['avaluo2'] ?>" type="text" style="width:100%" readonly>
								<input type="hidden" name="vavaluo" value="<?php echo $_POST['vavaluo'] ?>">
							</td>
							<td class="saludo1">Tasa Predial:</td>
							<td>
								<input name="tasa" value="<?php echo $_POST['tasa'] ?>" type="text" style="width:50%" readonly>xmil
							</td>
							<td class="saludo1">Estado:</td>

							<?php echo  "<td><input type='text' name='estado' id='estado' value='$valuees' style='$stylest' readonly /></td>" ?>
							<td> <input name="predial" value="<?php echo $_POST['predial'] ?>" type="hidden" readonly>

							</td>
						</tr>
					</table>
				</div>
			</div>
			<!--Pestaña Informacion Predio -->
			<div class="tab">
				<input type="radio" id="tab-2" name="tabgroup1" value="2" <?php echo $check2; ?>>
				<label for="tab-2">Informacion Predio</label>
				<div class="content">
					<table class="inicio">
						<tr>
							<td class="titulos" colspan="9">Informacion Predio</td>
							<td style="width:7%" class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
						</tr>
						<tr>
							<td style="width:3.5cm" class="saludo1">Codigo Catastral:</td>
							<td style="width:20%">
								<input type="hidden" value="<?php echo $_POST['nbanco'] ?>" name="nbanco">
								<input name="catastral" type="text" id="catastral" onBlur="buscater(event)" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['catastral'] ?>" style="width:100%" readonly>
							</td>
							<td style="width:2.5cm" class="saludo1">Avaluo:</td>
							<td style="width:10%">
								<input name="avaluo" type="text" id="avaluo" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['avaluo'] ?>" style="width:100%" readonly>
							</td>
							<td class="saludo1">Documento:</td>
							<td>
								<input name="tercero" type="text" id="tercero" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['tercero'] ?>" style="width:100%" readonly>
							</td>
							<td class="saludo1">Propietario:</td>
							<td colspan="5">
								<input type="hidden" value="<?php echo $_POST['nbanco'] ?>" name="nbanco">
								<input name="ntercero" type="text" id="propietario" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['ntercero'] ?>" style="width:78%" readonly>
							</td>
						</tr>
						<tr>
							<td class="saludo1">Direccion:</td>
							<td style="width:20%;">
								<input type="hidden" value="<?php echo $_POST['nbanco'] ?>" name="nbanco"> <input name="direccion" type="text" id="direccion" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['direccion'] ?>" style="width:100%" readonly>
							</td>
							<td style="width:1.5cm" class="saludo1">Ha:</td>
							<td style="width:10%">
								<input name="ha" type="text" id="ha" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['ha'] ?>" style="width:100%" readonly>
							</td>
							<td style="width:1.5cm" class="saludo1">Mt2:</td>
							<td style="width:7%">
								<input name="mt2" type="text" id="mt2" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['mt2'] ?>" style="width:100%" readonly>
							</td>
							<td style="width:2.5cm" class="saludo1">Area Cons:</td>
							<td style="width:25%">
								<input name="areac" type="text" id="areac" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['areac'] ?>" style="width:50%" readonly>
							</td>
						</tr>
						<tr>
							<td class="saludo1">Tipo:</td>
							<td style="width:20%;">
								<select name="tipop" onChange="validar();" disabled>
									<option value="">Seleccione ...</option>
									<option value="urbano" <?php if ($_POST['tipop'] == 'urbano') echo "SELECTED" ?>>Urbano</option>
									<option value="rural" <?php if ($_POST['tipop'] == 'rural') echo "SELECTED" ?>>Rural</option>
								</select>
							</td>
							<?php
							if ($_POST['tipop'] == 'urbano') {
							?>
								<td class="saludo1">Estratos:</td>
								<td>
									<select name="estrato" disabled>
										<option value="">Seleccione ...</option>
										<?php
										$sqlr = "select *from estratos where estado='S'";
										$res = mysqli_query($linkbd, $sqlr);
										while ($row = ($res ? mysqli_fetch_row($res) : null)) {
											echo "<option value=$row[0] ";
											$i = $row[0];
											if ($i == $_POST['estrato']) {
												echo "SELECTED";
												$_POST['nestrato'] = $row[1];
											}
											echo ">" . $row[1] . "</option>";
										}
										?>
									</select>
									<input type="hidden" value="<?php echo $_POST['nestrato'] ?>" name="nestrato">
								</td>
							<?php
							} else {
							?>
								<td class="saludo1">Rango Avaluo:</td>
								<td>
									<select name="rangos">
										<option value="">Seleccione ...</option>
										<?php
										$sqlr = "select *from rangoavaluos where estado='S'";
										$res = mysqli_query($linkbd, $sqlr);
										while ($row = ($res ? mysqli_fetch_row($res) : null)) {
											echo "<option value=$row[0] ";
											$i = $row[0];
											if ($i == $_POST['rangos']) {
												echo "SELECTED";
												$_POST['nrango'] = $row[1] . " - " . $row[2] . " SMMLV";
											}
											echo ">Entre " . $row[1] . " - " . $row[2] . " SMMLV</option>";
										}
										?>
									</select>
									<input type="hidden" value="<?php echo $_POST['nrango'] ?>" name="nrango">
									<input type="hidden" value="0" name="agregadet">
								</td>
							<?php
							}
							?>
						</tr>
					</table>
				</div>
			</div>
		</div>
		<div class="subpantallac4">
			<table class="inicio">
				<tr>
					<td colspan="13" class="titulos">Periodos a Liquidar </td>
				</tr>
				<tr>
					<td class="titulos2">Vigencia</td>
					<td class="titulos2">Codigo Catastral</td>
					<td class="titulos2">Predial</td>
					<td class="titulos2">Intereses</td>
					<td class="titulos2">Sobretasa Bombe</td>
					<td class="titulos2">Intereses</td>
					<td class="titulos2">Sobretasa Amb</td>
					<td class="titulos2">Intereses</td>
					<?php
					$siAlumbrado = 0;
					$sqlrDesc = "SELECT vigencia, descuentointpredial, descuentointbomberil, descuentointambiental, val_alumbrado FROM tesoliquidapredial_desc WHERE id_predial='$_POST[numpredial]' ORDER BY vigencia ASC";
					$resDesc = mysqli_query($linkbd, $sqlrDesc);
					while ($rowDesc = ($resDesc ? mysqli_fetch_assoc($resDesc) : null)) {
						$descuentointpredial[] = $rowDesc['descuentointpredial'];
						$descuentointbomberil[] = $rowDesc['descuentointbomberil'];
						$descuentointambiental[] = $rowDesc['descuentointambiental'];
						$val_alumbrado[] = $rowDesc['val_alumbrado'];
					}
					if (isset($val_alumbrado)) {
						$siAlumbrado =  array_sum($val_alumbrado);
						if ($siAlumbrado > 0) {
							echo "<td class='titulos2'>Alumbrado Publico</td>";
						}
					}

					?>
					<td class="titulos2">Descuentos</td>
					<td class="titulos2">Valor Total</td>
					<td class="titulos2">Dias Mora</td>
					<td width="3%" class="titulos2">Sel
						<input type='hidden' name='buscarvig' id='buscarvig'>
					</td>
				</tr>
				<?php
				$sqlr2 = "select *from tesoliquidapredial_det where idpredial=$_POST[idpredial]";
				$res3 = mysqli_query($linkbd, $sqlr2);
				$cuentavigencias = ($res ? mysqli_num_rows($res) : 0);
				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
				$fechaactual = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
				$sq = "select interespredial from tesoparametros ";
				$result = mysqli_query($linkbd, $sq);
				$rw = ($result ? mysqli_fetch_row($result) : null);
				$interespredial = $rw[0];
				$xx = 0;
				$interesesPredial = 0;
				$interesesBomberil = 0;
				$interesesAmbiental = 0;
				$descuentoPredial = 0;
				$_POST['totpredial'] = 0;
				$_POST['totbomb'] = 0;
				$_POST['totamb'] = 0;
				$_POST['totint'] = 0;
				$_POST['totdesc'] = 0;
				while ($r3 = ($res3 ? mysqli_fetch_row($res3) : null)) {
					$diasd = 0;
					$sqlr = "select *from tesodescuentoincentivo where vigencia='$vigusu' and ingreso='01' and estado='S'";
					$res = mysqli_query($linkbd, $sqlr);
					$r = ($res ? mysqli_fetch_row($res) : null);
					$ulfedes = explode("-", $r[12]);
					//echo "</br>".$_SESSION[vigencia];
					if ($cuentavigencias > 1) {
						if ($_SESSION['vigencia'] == $r3[1] && \App\LegacyNumber::of($_POST['descuento']) > 0) {
							$diasd = 0;
							$totalintereses = 0;
							$sidescuentos = 0;
						}
						//Si se cuentan los dias desde el principio del año 
						elseif ($interespredial == 'inicioanio') {
							//$fechaini=mktime(0,0,0,$ulfedes[1],$ulfedes[2],$r[0]);
							$fechaini = mktime(0, 0, 0, 1, 1, $r3[1]);
							$fechafin = mktime(0, 0, 0, $fecha[2], $fecha[1], $fecha[3]);
							$difecha = $fechafin - $fechaini;
							$diasd = $difecha / (24 * 60 * 60);
							$diasd = floor($diasd);
							$totalintereses = 0;
						} else //Si se cuentan los dias desde el final de descuento incentivo 
						{
							$fechaini = mktime(0, 0, 0, $ulfedes[1], $ulfedes[2], $r3[1]);
							//echo "Hola ".$r3[1];
							$fechafin = mktime(0, 0, 0, $fecha[2], $fecha[1], $fecha[3]);
							$difecha = $fechafin - $fechaini;
							$diasd = $difecha / (24 * 60 * 60);
							$diasd = floor($diasd);
							$totalintereses = 0;
						}
					} else {
						if ($_SESSION['vigencia'] == $r3[1] && \App\LegacyNumber::of($_POST['descuento']) > 0) {
							$diasd = 0;
							$totalintereses = 0;
							$sidescuentos = 0;
						} elseif ($interespredial == 'inicioanio') //Si se cuentan los dias desde el principio del año 
						{
							//$fechaini=mktime(0,0,0,$ulfedes[1],$ulfedes[2],$r[0]);
							//echo "aqui";
							$fechaini = mktime(0, 0, 0, 1, 1, $r3[0]);
							$fechafin = mktime(0, 0, 0, $fecha[2], $fecha[1], $fecha[3]);
							$difecha = $fechafin - $fechaini;
							$diasd = $difecha / (24 * 60 * 60);
							$diasd = floor($diasd);
							$totalintereses = 0;
						} else //Si se cuentan los dias desde el principio del año 
						{
							//echo "hola";
							$fechaini = mktime(0, 0, 0, $ulfedes[1], $ulfedes[2], $r3[0]);
							$fechafin = mktime(0, 0, 0, $fecha[2], $fecha[1], $fecha[3]);
							$difecha = $fechafin - $fechaini;
							$diasd = $difecha / (24 * 60 * 60);
							$diasd = floor($diasd);
							$totalintereses = 0;
						}
					}
					$valorAlumbrado = 0;
					$totalDeudaPotVigencia = 0;
					if ($_POST['tcobroalumbrado'] == 'S' && $_POST['tipop'] == 'rural' && $r3[1] > '2016') {
						$valorAlumbrado = round($r3[2] * (\App\LegacyNumber::divide($_POST['vcobroalumbrado'], 1000)), 0);
					}
					$totalDeudaPotVigencia = $r3[11];
					//*************	
					$interesesPredial = $r3[5] + $descuentointpredial[$xx];
					$interesesBomberil = $r3[7] + $descuentointbomberil[$xx];
					$interesesAmbiental = $r3[9] + $descuentointambiental[$xx];
					$descuentoPredial = $r3[10] + $descuentointpredial[$xx] + $descuentointbomberil[$xx] + $descuentointambiental[$xx];
					echo "
							<tr>
								<td class='saludo1'><input name='dvigencias[]' value='" . $r3[1] . "' type='text' size='4' readonly></td>
								<td class='saludo1'>
									<input name='dcodcatas[]' value='" . $_POST['codcat'] . "' type='text' size='16' readonly>
									<input name='dvaloravaluo[]' value='" . $r3[2] . "' type='hidden' >
									<input name='dtasavig[]' value='" . $r3[3] . "' type='hidden' >
								</td>
								<td class='saludo1'>
									<input name='dpredial[]' value='" . $r3[4] . "' type='text' size='12' readonly>
								</td>
								<td class='saludo1'>
									<input name='dipredial[]' value='" . $interesesPredial . "' type='text' size='7' readonly>
								</td>
								<td class='saludo1'>
									<input name='dimpuesto1[]' value='" . $r3[6] . "' type='text'  size='12' readonly>
								</td>
								<td class='saludo1'>
									<input name='dinteres1[]' value='" . $interesesBomberil . "' type='text' size='7' readonly>
								</td>
								<td class='saludo1'>
									<input name='dimpuesto2[]' value='" . $r3[8] . "' type='text'  size='12' readonly>
								</td>
								<td class='saludo1'>
									<input name='dinteres2[]' value='" . $interesesAmbiental . "' type='text' size='7' readonly>
								</td>";
					if ($siAlumbrado > 0) {
						echo "<td class='saludo1'>
									<input name='dvalorAlumbrado[]' value='" . $val_alumbrado[$xx] . "' type='text' size='10' readonly>
								</td>";
					}
					echo "
								<td class='saludo1'>
									<input type='text' name='ddescipredial[]' value='$descuentoPredial' size='6' readonly>
								</td>
								<td class='saludo1'>
									<input name='davaluos[]' value='" . number_format((float) ($totalDeudaPotVigencia ?? 0), 2) . "' type='text' size='10' readonly>
									<input name='dhavaluos[]' value='" . $totalDeudaPotVigencia . "' type='hidden' >
								</td>
								<td class='saludo1'>
									<input type='text' name='dias[]' value='$diasd' size='4' readonly>
								</td>
								<td class='saludo1'>
									<input type='hidden' name='dselvigencias[]' value='$r3[1]' onClick='buscavigencias(this)' >Ok</td>
							</tr>";
					$_POST['totalc'] = \App\LegacyNumber::of($_POST['totalc']) + $totalDeudaPotVigencia;
					$_POST['totalcf'] = number_format((float) ($_POST['totalc'] ?? 0), 2, ".", ",");
					$_POST['totliquida2'] = $_POST['totalcf'];
					$_POST['totliquida'] = $_POST['totalc'];
					$_POST['totpredial'] = \App\LegacyNumber::of($_POST['totpredial']) + ($r3[4]);
					$_POST['totbomb'] = \App\LegacyNumber::of($_POST['totbomb']) + ($r3[6]);
					$_POST['totamb'] = \App\LegacyNumber::of($_POST['totamb']) + ($r3[8]);
					$_POST['totint'] = \App\LegacyNumber::of($_POST['totint']) + $interesesPredial + $interesesBomberil + $interesesAmbiental;
					$_POST['totdesc'] = \App\LegacyNumber::of($_POST['totdesc']) + ($descuentoPredial);
					$xx++;
					//$ageliqui=$ageliqui." ".$_POST[dselvigencias][$x];
				}
				$resultado = convertir($_POST['totalc']);
				$_POST['letras'] = $resultado . " Pesos";
				?>
			</table>
		</div>
		<table class="inicio">
			<tr>
				<td class="saludo1">Total Liquidacion:</td>
				<td>
					<input type="text" name="totliquida2" value="<?php echo $_POST['totliquida2'] ?>" size="12" readonly>
					<input type="hidden" name="totliquida" value="<?php echo $_POST['totliquida'] ?>" size="12" readonly>
				</td>
				<td class="saludo1">Total Predial:</td>
				<td>
					<input type="hidden" name="intpredial" value="<?php echo $_POST['intpredial'] ?>">
					<input type="text" name="totpredial" value="<?php echo $_POST['totpredial'] ?>" size="9" readonly>
				</td>
				<td class="saludo1">Total Sobret Bomberil:</td>
				<td>
					<input type="hidden" name="intbomb" value="<?php echo $_POST['intbomb'] ?>">
					<input type="text" name="totbomb" value="<?php echo $_POST['totbomb'] ?>" size="9" readonly>
				</td>
				<td class="saludo1">Total Sobret Ambiental:</td>
				<td>
					<input type="hidden" name="intamb" value="<?php echo $_POST['intamb'] ?>">
					<input type="text" name="totamb" value="<?php echo $_POST['totamb'] ?>" size="9" readonly>
				</td>
				<td class="saludo1">Total Intereses:</td>
				<td>
					<input type="text" name="totint" value="<?php echo $_POST['totint'] ?>" size="9" readonly>
				</td>
				<td class="saludo1">Total Descuentos:</td>
				<td>
					<input type="text" name="totdesc" value="<?php echo $_POST['totdesc'] ?>" size="9" readonly>
				</td>
			</tr>
			<tr>
				<td class="saludo1">Son:</td>
				<td colspan="8"><input type="text" name="letras" value="<?php echo $_POST['letras'] ?>" size="155"><input name='idpredial' id="idpredial" value='<?php echo $_POST['idpredial'] ?>' type='hidden'></td>
			</tr>
		</table>
	</form>
	</div>
	</div>
</body>

</html>
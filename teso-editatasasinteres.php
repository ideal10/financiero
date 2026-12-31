<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
/**
 * RETIRED - predial retirement (gen-1 -> AMS).
 * Superseded by AMS Predial > Estatutos prediales (ams-treasury/property_tax/settings/statutes).
 * Kept in place because menu options are not moved; writes are blocked by
 * Modules\Tesoreria\ImpuestoPredial\RetiredScreen. Do not extend or reuse.
 */
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
$scroll = $_GET['scrtop'];
$totreg = $_GET['totreg'];
$idcta = $_GET['idcta'];
$altura = $_GET['altura'];
$filtro = "'" . $_GET['filtro'] . "'";
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 - Tesoreria</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo filemtime('JQuery/jquery-2.1.4.min.js'); ?>"></script>
	<script>
		function buscacta(e) {
			if (document.form2.cuenta.value != "") {
				document.form2.bc.value = '1';
				document.form2.submit();
			}
		}

		function validar() {
			document.form2.submit();
		}

		function buscater(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bt.value = '1';
				document.form2.submit();
			}
		}

		function agregardetalle() {
			if (document.form2.numero.value != "" && document.form2.valor.value > 0 && document.form2.banco.value != "") {
				document.form2.agregadet.value = 1;
				document.form2.submit();
			} else {
				alert("Falta informacion para poder Agregar");
			}
		}

		function guardar() {
			if (document.form2.vigencia.value != '') {
				if (confirm("Esta Seguro de Guardar")) {
					document.form2.oculto.value = '2';
					document.form2.submit();
				}
			} else {
				alert('Faltan datos para completar el registro');
			}
		}

		function eliminar(variable) {
			if (confirm("Esta Seguro de Eliminar")) {
				document.form2.elimina.value = variable;
				vvend = document.getElementById('elimina');
				vvend.value = variable;
				document.form2.submit();
			}
		}

		function adelante(scrtop, numpag, limreg, filtro, next) {
			var maximo = document.getElementById('maximo').value;
			var actual = document.getElementById('vigencia').value;
			if (parseFloat(maximo) > parseFloat(actual)) {
				document.getElementById('oculto').value = '1';
				document.getElementById('vigencia').value = next;
				var idcta = document.getElementById('vigencia').value;
				document.form2.action = "teso-editatasasinteres.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
				document.form2.submit();
			}
		}

		function atrasc(scrtop, numpag, limreg, filtro, prev) {
			var minimo = document.getElementById('minimo').value;
			var actual = document.getElementById('vigencia').value;
			if (parseFloat(minimo) < parseFloat(actual)) {
				document.getElementById('oculto').value = '1';
				document.getElementById('vigencia').value = prev;
				var idcta = document.getElementById('vigencia').value;
				document.form2.action = "teso-editatasasinteres.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
				document.form2.submit();
			}
		}

		function iratras(scrtop, numpag, limreg, filtro) {
			var idcta = document.getElementById('vigencia').value;
			location.href = "teso-buscatasasinteres.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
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
	$scrtop = 26 * (int) $totreg;
	?>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='teso-tasasinteres.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="guardar();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='teso-buscatasasinteres.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="iratras(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro; ?>)" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
		if ($_GET['is'] != "") {
			echo "<script>document.getElementById('codrec').value=$_GET[is];</script>";
		}
		$sqlr = "select MIN(CONVERT(vigencia, SIGNED INTEGER)), MAX(CONVERT(vigencia, SIGNED INTEGER)) from tesotasainteres ORDER BY CONVERT(vigencia, SIGNED INTEGER)";
		$res = mysqli_query($linkbd, $sqlr);
		$r = ($res ? mysqli_fetch_row($res) : null);
		$_POST['minimo'] = $r[0];
		$_POST['maximo'] = $r[1];
		if ($_POST['oculto'] == "") {
			if ($_POST['codrec'] != "" || $_GET['is'] != "") {
				if ($_POST['codrec'] != "") {
					$sqlr = "select *from tesotasainteres where vigencia='$_POST[codrec]'";
				} else {
					$sqlr = "select *from tesotasainteres where vigencia='$_GET[is]'";
				}
			} else {
				$sqlr = "select * from  tesotasainteres ORDER BY CONVERT(vigencia, SIGNED INTEGER) DESC";
			}
			$res = mysqli_query($linkbd, $sqlr);
			$row = ($res ? mysqli_fetch_row($res) : null);
			$_POST['vigencia'] = $row[0];
		}
		if ($_POST['oculto'] != "2") {
			$sqlr = "select *from tesotasainteres where tesotasainteres.vigencia=$_POST[vigencia]";
			$res = mysqli_query($linkbd, $sqlr);
			while ($row = ($res ? mysqli_fetch_row($res) : null)) {
				$p1 = substr($row[1], 0, 4);
				$p2 = substr($row[1], 5, 2);
				$p3 = substr($row[1], 8, 2);
				$_POST['fecha'] = $p3 . "-" . $p2 . "-" . $p1;
				$_POST['vigencia'] = $row[0];
				$_POST['incopri'] = $row[2];
				$_POST['incoseg'] = $row[3];
				$_POST['incoter'] = $row[4];
				$_POST['incocua'] = $row[5];
				$_POST['incoquin'] = $row[6];
				$_POST['incosex'] = $row[7];
				$_POST['incosep'] = $row[8];
				$_POST['incooct'] = $row[9];
				$_POST['inconov'] = $row[10];
				$_POST['incodec'] = $row[11];
				$_POST['incoonc'] = $row[12];
				$_POST['incodoc'] = $row[13];
				$_POST['inmopri'] = $row[14];
				$_POST['inmoseg'] = $row[15];
				$_POST['inmoter'] = $row[16];
				$_POST['inmocua'] = $row[17];
				$_POST['inmoquin'] = $row[18];
				$_POST['inmosex'] = $row[19];
				$_POST['inmosep'] = $row[20];
				$_POST['inmooct'] = $row[21];
				$_POST['inmonov'] = $row[22];
				$_POST['inmodec'] = $row[23];
				$_POST['inmoonc'] = $row[24];
				$_POST['inmodoc'] = $row[25];
			}
		}
		//NEXT
		$sqln = "select *from tesotasainteres WHERE vigencia > '$_POST[vigencia]' ORDER BY vigencia ASC LIMIT 1";
		$resn = mysqli_query($linkbd, $sqln);
		$row = ($resn ? mysqli_fetch_row($resn) : null);
		$next = "'" . $row[0] . "'";
		//PREV
		$sqlp = "select *from tesotasainteres WHERE vigencia < '$_POST[vigencia]' ORDER BY vigencia DESC LIMIT 1";
		$resp = mysqli_query($linkbd, $sqlp);
		$row = ($resp ? mysqli_fetch_row($resp) : null);
		$prev = "'" . $row[0] . "'";
		?>
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="11">Tasas de Interes</td>
				<td class="cerrar" style="width:7%" onClick="location.href='teso-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td style="width: 6% !important" class="saludo1">Fecha:</td>
				<td style="width: 6% !important"><input name="fecha" type="text" value="<?php echo $_POST['fecha'] ?>" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" style="width: 100%"></td>
				<td style="width: 6% !important" class="saludo1">Vigencia:</td>
				<td style="width: 6% !important"><input name="vigencia" id="vigencia" type="text" value="<?php echo $_POST['vigencia'] ?>" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" style="width: 100%">
					<input type="hidden" value="<?php echo $_POST['codrec'] ?>" name="codrec" id="codrec">
				</td>
				<td colspan="8">Fuente: www.superfinanciera.gov.co/</td>
			</tr>
			<tr>
				<td colspan="12" class="titulos">Intereses Corrientes<input name="oculto" type="hidden" value="1"></td>
			</tr>
			<tr>
				<td class="saludo1" style="width: 6% !important">Enero:</td>
				<td style="width: 6% !important"><input type="text" id="incopri" name="incopri" value="<?php echo $_POST['incopri'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> % </td>
				<td class="saludo1" style="width: 6% !important">Febrero:</td>
				<td style="width: 6% !important"><input type="text" id="incoseg" name="incoseg" value="<?php echo $_POST['incoseg'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> % </td>
				<td style="width: 6% !important" class="saludo1">Marzo:</td>
				<td style="width: 6% !important"><input type="text" id="incoter" name="incoter" value="<?php echo $_POST['incoter'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> % </td>
				<td style="width: 6% !important" class="saludo1">Abril:</td>
				<td style="width: 6% !important"><input type="text" id="incocua" name="incocua" value="<?php echo $_POST['incocua'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> % </td>
				<td style="width: 6% !important" class="saludo1">Mayo:</td>
				<td style="width: 6% !important"><input type="text" id="incoquin" name="incoquin" value="<?php echo $_POST['incoquin'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> % </td>
				<td style="width: 6% !important" class="saludo1">Junio:</td>
				<td style="width: 6% !important"><input type="text" id="incosex" name="incosex" value="<?php echo $_POST['incosex'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> % </td>
			</tr>
			<tr>
				<td class="saludo1">Julio:</td>
				<td style="width: 6% !important"><input type="text" id="incosep" name="incosep" value="<?php echo $_POST['incosep'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> % </td>
				<td class="saludo1">Agosto:</td>
				<td style="width: 6% !important"><input type="text" id="incooct" name="incooct" value="<?php echo $_POST['incooct'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> % </td>
				<td class="saludo1">Septiembre:</td>
				<td style="width: 6% !important"><input type="text" id="inconov" name="inconov" value="<?php echo $_POST['inconov'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> % </td>
				<td class="saludo1">Octubre:</td>
				<td style="width: 6% !important"><input type="text" id="incodec" name="incodec" value="<?php echo $_POST['incodec'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> % </td>
				<td class="saludo1">Noviembre:</td>
				<td style="width: 6% !important"><input type="text" id="incoonc" name="incoonc" value="<?php echo $_POST['incoonc'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> % </td>
				<td class="saludo1">Diciembre:</td>
				<td style="width: 6% !important"><input type="text" id="incodoc" name="incodoc" value="<?php echo $_POST['incodoc'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> % </td>
			</tr>
			<tr>
				<td colspan="12" class="titulos">Intereses Moratorios</td>
			</tr>
			<tr>
				<td class="saludo1" style="width: 6% !important">Enero:</td>
				<td><input type="text" id="inmopri" name="inmopri" value="<?php echo $_POST['inmopri'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> % </td>
				<td class="saludo1" style="width: 6% !important">Febrero:</td>
				<td><input type="text" id="inmoseg" name="inmoseg" value="<?php echo $_POST['inmoseg'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> % </td>
				<td class="saludo1" style="width: 6% !important">Marzo:</td>
				<td><input type="text" id="inmoter" name="inmoter" value="<?php echo $_POST['inmoter'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> % </td>
				<td class="saludo1" style="width: 6% !important">Abril:</td>
				<td><input type="text" id="inmocua" name="inmocua" value="<?php echo $_POST['inmocua'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> % </td>
				<td class="saludo1" style="width: 6% !important">Mayo:</td>
				<td><input type="text" id="inmoquin" name="inmoquin" value="<?php echo $_POST['inmoquin'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> % </td>
				<td class="saludo1" style="width: 6% !important">Junio:</td>
				<td><input type="text" id="inmosex" name="inmosex" value="<?php echo $_POST['inmosex'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> % </td>
			</tr>
			<tr>
				<td class="saludo1">Julio:</td>
				<td><input type="text" id="inmosep" name="inmosep" value="<?php echo $_POST['inmosep'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> % </td>
				<td class="saludo1">Agosto:</td>
				<td><input type="text" id="inmooct" name="inmooct" value="<?php echo $_POST['inmooct'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> % </td>
				<td class="saludo1">Septiembre:</td>
				<td><input type="text" id="inmonov" name="inmonov" value="<?php echo $_POST['inmonov'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> % </td>
				<td class="saludo1">Octubre:</td>
				<td><input type="text" id="inmodec" name="inmodec" value="<?php echo $_POST['inmodec'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> % </td>
				<td class="saludo1">Noviembre:</td>
				<td><input type="text" id="inmoonc" name="inmoonc" value="<?php echo $_POST['inmoonc'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> % </td>
				<td class="saludo1">Diciembre:</td>
				<td><input type="text" id="inmodoc" name="inmodoc" value="<?php echo $_POST['inmodoc'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> % </td>
			</tr>
		</table>
		<?php
		if ($_POST['oculto'] == '2') {
			require_once __DIR__ . '/vendor/autoload.php';
			\Modules\Tesoreria\ImpuestoPredial\RetiredScreen::blockPage('AMS Predial > Estatutos prediales (ams-treasury/property_tax/settings/statutes)');
			$sqlr = "select *from tesotasainteres where tesotasainteres.vigencia=$_POST[vigencia]";
			$resp = (mysqli_query($linkbd, $sqlr));
			$p1 = substr($_POST['fecha'], 0, 2);
			$p2 = substr($_POST['fecha'], 3, 2);
			$p3 = substr($_POST['fecha'], 6, 4);
			$fechaf = $p3 . "-" . $p2 . "-" . $p1;
			$sqlr = "update tesotasainteres set vigencia='$_POST[vigencia]',fecha='$fechaf',incopri='$_POST[incopri]',incoseg='$_POST[incoseg]',incoter='$_POST[incoter]',incocua='$_POST[incocua]',incoquin='$_POST[incoquin]',incosex='$_POST[incosex]',incosep='$_POST[incosep]',incooct='$_POST[incooct]',inconov='$_POST[inconov]',incodeci='$_POST[incodec]',incoonc='$_POST[incoonc]',incodoc='$_POST[incodoc]',inmopri='$_POST[inmopri]',inmoseg='$_POST[inmoseg]',inmoter='$_POST[inmoter]',inmocua='$_POST[inmocua]',inmoquin='$_POST[inmoquin]',inmosex='$_POST[inmosex]',inmosep='$_POST[inmosep]',inmooct='$_POST[inmooct]',inmonov='$_POST[inmonov]',inmodec='$_POST[inmodec]',inmoonc='$_POST[inmoonc]',inmodoc='$_POST[inmodoc]' where vigencia=$_POST[vigencia]";
			if (!mysqli_query($linkbd, $sqlr)) {
				echo "<table class='inicio'><tr><td class='saludo1'><center><font color=blue>Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petición: <br><font color=red><b>$sqlr</b></font></p>
						Ocurrió el siguiente problema:<br>
						<pre>
						</pre></center></td></tr></table>";
			} else {
				echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha almacenado la Cuenta con Exito</center></td></tr></table>";
			}
		}
		?>
	</form>
	</div>
	</div>
</body>

</html>
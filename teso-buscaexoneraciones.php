<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
/**
 * RETIRED - predial retirement (gen-1 -> AMS).
 * Superseded by AMS Predial > Exoneraciones y exentos.
 * Kept in place because menu options are not moved; writes are blocked by
 * Modules\Tesoreria\ImpuestoPredial\RetiredScreen. Do not extend or reuse.
 */
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";
require "conversor.php";
require "validaciones.inc";

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

if (session_status() === PHP_SESSION_NONE) { session_start(); }
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 - Tesoreria</title>
	<link href="favicon.ico" rel="shortcut icon" />

	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script>
		function verUltimaPos(idpres, filas, filtro) {
			var scrtop = $('#divdet').scrollTop();
			var altura = $('#divdet').height();
			var numpag = $('#nummul').val();
			var limreg = $('#numres').val();
			if ((numpag <= 0) || (numpag == ""))
				numpag = 0;
			if ((limreg == 0) || (limreg == ""))
				limreg = 10;
			numpag++;
			location.href = "teso-exoneracionver.php?idpres=" + idpres;
		}

		function verUltimaPos1(idpres, filas, filtro) {
			var scrtop = $('#divdet').scrollTop();
			var altura = $('#divdet').height();
			var numpag = $('#nummul').val();
			var limreg = $('#numres').val();
			if ((numpag <= 0) || (numpag == ""))
				numpag = 0;
			if ((limreg == 0) || (limreg == ""))
				limreg = 10;
			numpag++;
			location.href = "teso-exentosver.php?idpres=" + idpres;
		}

		function eliminar(idr) {
			if (confirm("Esta Seguro de Reversar el comprobante ")) {
				document.form2.oculto.value = 2;
				document.form2.var1.value = idr;
				document.form2.submit();
			}
		}


		function crearexcel() {
			document.form2.action = "teso-buscapredialexcel.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
			//refrescar();
		}

		function selpdf() {

			tipoex = document.form2.tabgroup1.value;
			switch (tipoex) {
				case "1":
					document.form2.action = "teso-pdfexoneraciones.php";
					break;

			}
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
	</script>

	<?php
	$scrtop = $_GET['scrtop'];
	if ($scrtop == "") $scrtop = 0;
	echo "<script>
				window.onload=function(){
					$('#divdet').scrollTop(" . $scrtop . ")
				}
			</script>";
	$gidcta = $_GET['idcta'];
	if (isset($_GET['filtro']))
		$_POST['nombre'] = $_GET['filtro'];
	?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='teso-exoneracionpredios.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="document.form2.submit();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="selpdf()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<tr>
		<td colspan="3" class="tablaprin">
			<?php
			if ($_GET['numpag'] != "") {
				$oculto = $_POST['oculto'];
				if (\App\LegacyNumber::of($oculto) != 2) {
					$_POST['numres'] = $_GET['limreg'];
					$_POST['numpos'] = \App\LegacyNumber::of($_GET['limreg']) * (\App\LegacyNumber::of($_GET['numpag']) - 1);
					$_POST['nummul'] = \App\LegacyNumber::of($_GET['numpag']) - 1;
				}
			} else {
				if ($_POST['nummul'] == "") {
					$_POST['numres'] = 10;
					$_POST['numpos'] = 0;
					$_POST['nummul'] = 0;
				}
			}
			?>
			<form name="form2" method="post" action="" action="teso-buscaexoneraciones.php">
				<?php
				if ($_POST['oculto'] == "") {
					$_POST['tabgroup1'] = 1;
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
						break;
				}
				?>
				<input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres']; ?>" />
				<input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos']; ?>" />
				<input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul']; ?>" />

				<table class="inicio" align="center">
					<tr>
						<td class="titulos" colspan="2">:. Buscar Predial Exonerado/Exento</td>
						<td style="width:7%" class="cerrar"><a href="teso-principal.php">Cerrar</a></td>

					</tr>
					<tr>
						<td style="width:3.5cm" class="saludo1">C&oacute;digo Catastral:</td>
						<td style="width:70%">
							<input name="nombre" id="nombre" type="search" style="width:60%" value="<?php echo $_POST['nombre'] ?>">
							<input type="button" name="bboton" onClick="limbusquedas();" value="&nbsp;&nbsp;Buscar&nbsp;&nbsp;" />
							<input name="oculto" id="oculto" type="hidden" value="<?php echo $_POST['oculto'] ?>">
							<input type="hidden" name="var1" id="var1" value="<?php echo $_POST['var1'] ?>" />
						</td>
					</tr>
				</table>
				<div class="tabsmeci" style="height:64.5%; width:99.6%;">
					<div class="tab">
						<input type="radio" id="tab-1" name="tabgroup1" value="1" <?php echo $check1; ?>>
						<label for="tab-1">Exoneraciones</label>
						<div class="content" style="overflow-x:hidden;">

							<?php

							$oculto = $_POST['oculto'];
							$crit1 = "";
							if ($_POST['nombre'] != "") {
								$crit1 = "and tesoexoneracion.cedulacatastral LIKE '%$_POST[nombre]%'";
							}
							//sacar el consecutivo 
							$sqlr = "select * from tesoexoneracion";
							$resp = mysqli_query($linkbd, $sqlr);
							$ntr = ($resp ? mysqli_num_rows($resp) : 0);
							$_POST['numtop'] = $ntr;
							$nuncilumnas = ceil(\App\LegacyNumber::divide($_POST['numtop'], $_POST['numres']));
							$cond2 = "";
							if ($_POST['numres'] != "-1") {
								$cond2 = "LIMIT $_POST[numpos], $_POST[numres]";
							}
							$sqlr = "select * from tesopredios tp, tesoexoneracion te where te.cedulacatastral=tp.cedulacatastral and tp.estado='S' order by id desc";
							$resp = mysqli_query($linkbd, $sqlr);

							$numcontrol = \App\LegacyNumber::of($_POST['nummul']) + 1;
							if (($nuncilumnas == $numcontrol) || ($_POST['numres'] == "-1")) {
								$imagenforward = "<img src='imagenes/forward02.png' style='width:17px'>";
								$imagensforward = "<img src='imagenes/skip_forward02.png' style='width:16px' >";
							} else {
								$imagenforward = "<img src='imagenes/forward01.png' style='width:17px' title='Siguiente' onClick='numsiguiente()'>";
								$imagensforward = "<img src='imagenes/skip_forward01.png' style='width:16px' title='Fin' onClick='saltocol(\"$nuncilumnas\")'>";
							}
							if ((\App\LegacyNumber::of($_POST['numpos']) == 0) || ($_POST['numres'] == "-1")) {
								$imagenback = "<img src='imagenes/back02.png' style='width:17px'>";
								$imagensback = "<img src='imagenes/skip_back02.png' style='width:16px'>";
							} else {
								$imagenback = "<img src='imagenes/back01.png' style='width:17px' title='Anterior' onClick='numanterior();'>";
								$imagensback = "<img src='imagenes/skip_back01.png' style='width:16px' title='Inicio' onClick='saltocol(\"1\")'>";
							}

							$con = 1;
							echo "<table class='inicio' align='center'>
			<tr>
				<td colspan='9' class='titulos'>.: Resultados Busqueda:</td>
				<td class='submenu'>
					<select name='renumres' id='renumres' onChange='cambionum();' style='width:100%'>
						<option value='10'";
							if ($_POST['renumres'] == '10') {
								echo 'selected';
							}
							echo ">10</option>
						<option value='20'";
							if ($_POST['renumres'] == '20') {
								echo 'selected';
							}
							echo ">20</option>
						<option value='30'";
							if ($_POST['renumres'] == '30') {
								echo 'selected';
							}
							echo ">30</option>
						<option value='50'";
							if ($_POST['renumres'] == '50') {
								echo 'selected';
							}
							echo ">50</option>
						<option value='100'";
							if ($_POST['renumres'] == '100') {
								echo 'selected';
							}
							echo ">100</option>
						<option value='-1'";
							if ($_POST['renumres'] == '-1') {
								echo 'selected';
							}
							echo ">Todos</option>
					</select>
				</td>
			</tr>
			<tr>
				<td colspan='10' class='saludo3'>Exoneraciones Encontradas: $ntr</td>
			</tr>
			<tr>
				<td width='150' class='titulos2' style='width:8%;'><center>Id exoneraci&oacute;n </center></td>
				<td class='titulos2' style='width:8%;'><center>Fecha</center></td>
				<td class='titulos2' style='width:6%;'><center>Resolucion</center></td>
				<td class='titulos2'><center>C&oacute;digo catastral</center></td>
				<td class='titulos2'><center>Propietario</center></td>
				<td class='titulos2'><center>Documento</center></td>
				<td class='titulos2'><center>Tipo Predio</center></td>
				<td class='titulos2'><center>Estado</center></td>
				<td class='titulos2'><center>Anular</center></td>
				<td class='titulos2'><center>Ver</center></td>
			
			</tr>";
							$iter = 'saludo1a';
							$iter2 = 'saludo2';
							$filas = 1;
							while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {

								if ($row[13] == 'S') {
									$imgsem = "src='imagenes/sema_verdeON.jpg' title='Exonerado'";
									$coloracti = "#0F0";
								} else {
									$imgsem = "src='imagenes/sema_rojoON.jpg' title='Reversado'";
									$coloracti = "#C00";;
								}

								$nter = buscatercero($row[4]);
								if ($gidcta != "") {
									if ($gidcta == $row[0]) {
										$estilo = 'background-color:#FF9';
									} else {
										$estilo = "";
									}
								} else {
									$estilo = "";
								}
								$idcta = "'$row[0]'";
								$idpres = "'$row[17]'";
								$numfil = "'$filas'";
								$filtro = "'$_POST[nombre]'";
								echo "<tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\"
			onMouseOut=\"this.style.backgroundColor=anterior\" onDblClick=\"verUltimaPos($idpres, $numfil, $filtro)\" style='text-transform:uppercase; $estilo' >
					<td style='text-align:center;'>$row[17]</td>
					<td style='text-align:center;'>$row[18]</td>
					<td style='text-align:center;'>$row[19]</td>
					<td>$row[0]</td>
					<td >$row[6]</td>
					<td >$row[5]</td>
					<td style='text-align:center;'> $row[14]</td>
					<td style='text-align:center;'><img $imgsem style='width:20px'/></td>";
								if ($row[13] == 'S') {
									echo "<td style='text-align:center;'><a href='#' onClick=eliminar($row[16])><img src='imagenes/anular.png' style='width:20px'></a></td>";
								}
								if ($row[13] != 'S') {
									echo "<td></td>";
								}
								echo "<td style='text-align:center;'>
								<a onClick=\"verUltimaPos($idpres, $numfil, $filtro)\" style='cursor:pointer;'>
									<img src='imagenes/lupa02.png' style='width:20px' title='Ver'>
								</a>
							</td>

				</tr>";
								$con += 1;
								$aux = $iter;
								$iter = $iter2;
								$iter2 = $aux;
								$filas++;
							}

							if (\App\LegacyNumber::of($_POST['oculto']) == 2) {
								require_once __DIR__ . '/vendor/autoload.php';
								\Modules\Tesoreria\ImpuestoPredial\RetiredScreen::blockPage('AMS Predial > Exoneraciones y exentos');
								$sqlr = "select * from tesoexoneracion where id=$_POST[var1]";
								$resp = mysqli_query($linkbd, $sqlr);
								$row = ($resp ? mysqli_fetch_row($resp) : null);
								//********Comprobante contable en 000000000000
								$sqlr = "update comprobante_cab set estado='0' where tipo_comp='32' and numerotipo=$row[0]";
								mysqli_query($linkbd, $sqlr);
								//echo $sqlr;
								$sqlr = "update comprobante_det set estado='0' where id_comp='32 $row[0]'";
								mysqli_query($linkbd, $sqlr);

								$sqlr = "update tesoexoneracion set estado='N' where id=$row[0]";
								mysqli_query($linkbd, $sqlr);

								$sqlr = "update tesoexoneracion_det set estado='N' where cedulacatastral=$row[3]";
								mysqli_query($linkbd, $sqlr);

								$sqlr = "update tesoprediosavaluos set pago='N' where codigocatastral=$row[3]";
								mysqli_query($linkbd, $sqlr);
							}
							echo "</table>
		<table class='inicio'>
			<tr>
				<td style='text-align:center;'>
					<a href='#'>$imagensback</a>&nbsp;
					<a href='#'>$imagenback</a>&nbsp;&nbsp;";
							if ($nuncilumnas <= 9) {
								$numfin = $nuncilumnas;
							} else {
								$numfin = 9;
							}
							for ($xx = 1; $xx <= $numfin; $xx++) {
								if ($numcontrol <= 9) {
									$numx = $xx;
								} else {
									$numx = $xx + ($numcontrol - 9);
								}
								if ($numcontrol == $numx) {
									echo "<a href='#' onClick='saltocol(\"$numx\")'; style='color:#24D915'> $numx </a>";
								} else {
									echo "<a href='#' onClick='saltocol(\"$numx\")'; style='color:#000000'> $numx </a>";
								}
							}
							echo "&nbsp;&nbsp;<a href='#'>$imagenforward</a>
						&nbsp;<a href='#'>$imagensforward</a>
				</td>
			</tr>
		</table>";

							?>
						</div>

					</div>
					<div class="tab">
						<input type="radio" id="tab-2" name="tabgroup1" value="2" <?php echo $check2; ?>>
						<label for="tab-2">Exentos</label>
						<div class="content" style="overflow-x:hidden;">
							<?php
							$oculto = $_POST['oculto'];
							$sqlr = "select * from tesopredios tp, tesoexentos te where te.cedulacatastral=tp.cedulacatastral and tp.estado='S' order by id desc";
							$resp = mysqli_query($linkbd, $sqlr);
							$ntr = ($resp ? mysqli_num_rows($resp) : 0);
							$con = 1;
							if (\App\LegacyNumber::of($_POST['iddeshff']) == 1) {
								$tff01 = 10;
								$tff02 = 11;
							} else {
								$tff01 = 9;
								$tff02 = 10;
							}
							echo "
                            <table class='inicio' align='center'>
                                <tr><td colspan='$tff01' class='titulos'>.: Resultados Busqueda:</td></tr>
                                <tr><td colspan='$tff02'>Prediales Exentos Encontrados: $ntr</td></tr>
                                <tr>
                                    <td class='titulos2' style='width:6%'>Id Exento</td>
                                    <td class='titulos2' style='width:8%'>Fecha</td>
                                    <td class='titulos2' style='width:8%'>Resolucion</td>
									<td class='titulos2' style='width:15%'>Codigo Catastral</td>
                                    <td class='titulos2'>Propietario</td>
                                    <td class='titulos2'>Documento</td>
                                    <td class='titulos2' style='width:14%'>Tipo Predio</td>
                                    <td class='titulos2' style='width:4%'>Estado</td>
									<td class='titulos2' style='width:4%'>Anular</td>
									<td class='titulos2' style='width:4%'>Ver</td>";

							// echo"<td class='titulos2' style='width:4%'>Ver</td></tr>";	
							$iter = 'zebra1';
							$iter2 = 'zebra2';
							while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
								if ($row[13] == 'S') {
									$imgsem = "src='imagenes/sema_verdeON.jpg' title='Exonerado'";
									$coloracti = "#0F0";
								} else {
									$imgsem = "src='imagenes/sema_rojoON.jpg' title='Reversado'";
									$coloracti = "#C00";;
								}
								$sqlr1 = "SELECT sum(saldo) from pptocdp_det_r where consvigencia=$row[2] and vigencia=$row[1]";
								$resp1 = mysqli_query($linkbd, $sqlr1);
								$row1 = ($resp1 ? mysqli_fetch_row($resp1) : null);
								$idcta = "'$row[0]'";
								$idpres = "'$row[17]'";
								$numfil = "'$filas'";
								$filtro = "'$_POST[nombre]'";
								echo "
								<tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\"
			onMouseOut=\"this.style.backgroundColor=anterior\" onDblClick=\"verUltimaPos1($idpres, $numfil, $filtro)\" style='text-transform:uppercase; $estilo' >
                                    <td>$row[17]</td>
                                    <td>$row[18]</td>
                                    <td style='text-align:right;'>$row[19]</td>
									<td style='text-align:right;'>$row[0]</td>
                                    <td>&nbsp;$row[6]</td>
                                    <td>$row[5]</td>
                                    <td style='text-align:center;'>$row[14]</td>
                                    <td style='text-align:center;'><img $imgsem style='width:20px'/></td>";
								if ($row[13] == 'S') {
									echo "<td style='text-align:center;'><a href='#' onClick=eliminar($row[16])><img src='imagenes/anular.png' style='width:20px'></a></td>";
								}
								if ($row[13] != 'S') {
									echo "<td></td>";
								}
								echo "<td style='text-align:center;'>
									<a onClick=\"verUltimaPos1($idpres, $numfil, $filtro)\" style='cursor:pointer;'>
										<img src='imagenes/lupa02.png' style='width:20px' title='Ver'>
									</a>
							</td>

				</tr>";

								// echo"
								// <td style='text-align:center;'><img src='imagenes/lupa02.png' class='icoop' title='Ver' onClick=\"location.href='presu-cdpver.php?is=$row[2]&vig=$row[1]'\"/></td>
								// </tr>";
								$con += 1;
								$aux = $iter;
								$iter = $iter2;
								$iter2 = $aux;
							}
							if (\App\LegacyNumber::of($_POST['oculto']) == 2) {
								require_once __DIR__ . '/vendor/autoload.php';
								\Modules\Tesoreria\ImpuestoPredial\RetiredScreen::blockPage('AMS Predial > Exoneraciones y exentos');

								$sqlr = "select * from tesoexentos where id=$_POST[var1]";
								$resp = mysqli_query($linkbd, $sqlr);
								$row = ($resp ? mysqli_fetch_row($resp) : null);
								//********Comprobante contable en 000000000000
								$sqlr = "update comprobante_cab set estado='0' where tipo_comp='33' and numerotipo=$row[0]";
								mysqli_query($linkbd, $sqlr);
								//echo $sqlr;
								$sqlr = "update comprobante_det set estado='0' where tipo_comp='33' and numerotipo=$row[0]";
								mysqli_query($linkbd, $sqlr);

								$sqlr = "update tesoexentos set estado='N' where id=$row[0]";
								mysqli_query($linkbd, $sqlr);

								$sqlr = "update tesoexentos_det set estado='N' where cedulacatastral=$row[3]";
								mysqli_query($linkbd, $sqlr);

								$sqlr = "update tesoprediosavaluos set pago='N' where codigocatastral=$row[3]";
								mysqli_query($linkbd, $sqlr);
							}
							echo "</table>";
							?>
						</div>
					</div>

				</div>
			</form>
			<br><br>
		</td>
	</tr>
	</table>
	</div>
	</div>
</body>

</html>
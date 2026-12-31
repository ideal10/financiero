<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=iso-8859-1");
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
//error_reporting(E_ALL);
//ini_set('display_errors', '1');
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 - Gestion humana</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function validar(formulario) {
			if (document.form2.nnomina.value == "") {
				document.form2.oculto2.value = '1';
				document.form2.action = "hum-reportenom.php";
				document.form2.submit();
			}
			if (document.form2.nnomina.value != "") {
				document.form2.oculto.value = '1';
				document.form2.action = "hum-reportenom.php";
				document.form2.submit();
			}
		}

		function excell() {
			document.form2.action = "hum-reportenominaexcel2.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function pdf() {
			document.form2.action = "pdfreportennom.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function despliegamodal2(_valor) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				document.getElementById('ventana2').src = "hum-nnomina.php";
			}
		}

		function despliegamodalm(_valor, _tip, mensa, pregunta, variable) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
			} else {
				switch (_tip) {
					case "1":
						document.getElementById('ventanam').src = "ventana-mensaje1.php?titulos=" + mensa;
						break;
					case "2":
						document.getElementById('ventanam').src = "ventana-mensaje3.php?titulos=" + mensa;
						break;
					case "3":
						document.getElementById('ventanam').src = "ventana-mensaje2.php?titulos=" + mensa;
						break;
					case "4":
						document.getElementById('ventanam').src = "ventana-consulta1.php?titulos=" + mensa + "&idresp=" + pregunta;
						break;
				}
			}
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'hum']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'hum']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick='validar()' class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('hum-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick='excell()' class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;"></IFRAME>
		</div>
	</div>
	<form name="form2" method="post" action="">
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="8">:: Buscar nomina</td>
				<td class="cerrar" style="width:7%" onClick="location.href='hum-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td class="saludo1" style='width:10%'>No Liquidacion:</td>
				<td style='width:10%'><input type="text" name="nnomina" id="nnomina" value="<?php echo @$_POST['nnomina'] ?>" onBlur="validar()" style='width:60%'>&nbsp;<img class="icobut" src="imagenes/find02.png" onClick="despliegamodal2('visible');" title="Listado de Nominas" /></td>
				<td class="saludo1" style='width:1%'>Vigencia:</td>
				<td><input type="text" name="vigencias" id="vigencias" value="<?php echo @$_POST['vigencias'] ?>" readonly /></td>
				<input name="oculto" type="hidden" value="0">
				<input name="oculto2" type="hidden" value="0">
			</tr>
		</table>

		<div class="subpantalla" style="height:68.5%; width:99.6%; overflow-x:hidden">
			<?php

			if ($_POST['oculto'] == '1') {
				$idNomina = $_POST['nnomina'];
				$sqlfc = "SELECT fecha FROM humnomina WHERE id_nom = '$idNomina'";
				$rowfc = ($legacyQueryResult = mysqli_query($linkbd, $sqlfc)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
				$fecha = $rowfc[0];
				echo "<input type='hidden' name='fecha' value='$rowfc[0]'/>";
				$con = 1;
				$iter = 'zebra1';
				$iter2 = 'zebra2';
				$_POST['totaldevini'] = $_POST['totalauxalim'] = $_POST['totalauxtra'] = $_POST['totalhorex'] = $_POST['totaldevtot'] = 0;
				$_POST['totalsalud'] = $_POST['totalpension'] = $_POST['totalfondosolida'] = $_POST['totalotrasreducciones'] = 0;
				$_POST['totaldeductot'] = $_POST['totalnetopago'] = $_POST['totalretef'] = 0;
				$sqlr = "SELECT * FROM humnomina WHERE id_nom = '$idNomina'";
				$resp = mysqli_query($linkbd, $sqlr);
				while ($row1 = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
					echo "<script> document.form2.vigencias.value = $row1[7]; </script>";
				}
				//$sqlrt = "SELECT id_nom, cedulanit, salbas, diaslab, SUM(devendias), SUM(ibc), SUM(auxalim), SUM(auxtran), SUM(valhorex), SUM(totaldev), SUM(salud), SUM(saludemp), SUM(pension), SUM(pensionemp), SUM(fondosolid), SUM(retefte), SUM(otrasdeduc), SUM(totaldeduc), SUM(netopagar), idfuncionario FROM humnomina_det WHERE id_nom = '".$_POST['nnomina']."' GROUP BY idfuncionario ";
				$sqlrt = "SELECT id_nom, cedulanit, MAX(salbas) , diaslab, SUM(devendias) as devendias, SUM(CASE WHEN salud != 0 OR saludemp != 0 OR pension != 0 OR pensionemp != 0 THEN ibc ELSE 0 END) as ibc, SUM(auxalim) as auxalim, SUM(auxtran) as auxtran, SUM(valhorex) as valhorex, SUM(totaldev) as totaldev, SUM(salud) as salud, SUM(saludemp) as saludemp, SUM(pension) as pension, SUM(pensionemp) as pensionemp, SUM(fondosolid) as fondosolid, SUM(retefte) as retefte, SUM(otrasdeduc) as otrasdeduc, SUM(totaldeduc) as totaldeduc, SUM(netopagar) as netopagar, idfuncionario FROM humnomina_det WHERE id_nom = '$idNomina' GROUP BY idfuncionario";
				$respt = mysqli_query($linkbd, $sqlrt);
				$ntr = $respt instanceof \mysqli_result ? mysqli_num_rows($respt) : null;
				echo "
						<table class='inicio' align='center' width='99%'>
							<tr><td colspan='19' class='titulos'>.: Resultados Busqueda: $ntr Empleados</td></tr>
							<tr>
								<td class='titulos2'>Id</td>
								<td class='titulos2'>SECTOR</td>
								<td class='titulos2' >EMPLEADO</td>
								<td class='titulos2'>Doc Id</td>
								<td class='titulos2' >SAL BAS</td>
								<td class='titulos2' >DIAS LIQ</td>
								<td class='titulos2' >Dias Novedad</td>
								<td class='titulos2' >DEVENGADO</td>
								<td class='titulos2' >AUX ALIM</td>
								<td class='titulos2' >AUX TRAN</td>
								<td class='titulos2' >Otros Pagos</td>
								<td class='titulos2' >TOT DEV</td>
								<td class='titulos2' >SALUD</td>
								<td class='titulos2' >PENSION</td>
								<td class='titulos2' >F SOLIDA</td>
								<td class='titulos2' >RETE FTE</td>
								<td class='titulos2' >OTRAS DEDUC</td>
								<td class='titulos2' >TOT DEDUC</td>
								<td class='titulos2' >NETO PAG</td>
							</tr>";
				while ($rowt = $respt instanceof \mysqli_result ? mysqli_fetch_row($respt) : null) {
					$empleado = buscatercero($rowt[1]);
					$diasla = $diasnov = $pagosubali = 0;
					$devenfun = $rowt[4];
					$sqldl = "SELECT diaslab,detalle FROM humnomina_det WHERE id_nom = '$idNomina' AND idfuncionario='$rowt[19]' AND tipopago='01'";
					$resdl = mysqli_query($linkbd, $sqldl);
					while ($rowdl = $resdl instanceof \mysqli_result ? mysqli_fetch_row($resdl) : null) {
						if ($rowdl[1] == 'nomina') {
							$diasla = $diasla + $rowdl[0];
						} else {
							$diasnov = $diasnov + $rowdl[0];
						}
					}
					
					$sqlsub = "SELECT netopagar FROM humnomina_det WHERE id_nom = '$idNomina' AND idfuncionario = '$rowt[19]' AND (tipopago = '04' OR tipopago = '50')";
					$ressub = mysqli_query($linkbd, $sqlsub);
					$rowsub = $ressub instanceof \mysqli_result ? mysqli_fetch_row($ressub) : null;
					if (@$rowsub[0] != '') {
						$pagosubali = $rowsub[0];
						$devenfun = $devenfun - $rowsub[0];
					} else {
						$pagosubali = $rowt[6];
					}
					$sqlsub = "SELECT netopagar FROM humnomina_det WHERE id_nom = '$idNomina' AND idfuncionario = '$rowt[19]' AND (tipopago = '05' OR tipopago = '51')";
					/* $sqlsub="SELECT devendias FROM humnomina_det WHERE id_nom = '".$_POST['nnomina']."' AND idfuncionario = '$rowt[19]' AND tipopago='05'"; */
					$ressub = mysqli_query($linkbd, $sqlsub);
					$rowsub = $ressub instanceof \mysqli_result ? mysqli_fetch_row($ressub) : null;
					if (@$rowsub[0] != '') {
						$pagosubtrans = $rowsub[0];
						$devenfun = $devenfun - $rowsub[0];
					} else {
						$pagosubtrans = $rowt[6];
					}
					$sqlsub = "SELECT SUM(netopagar) FROM humnomina_det WHERE id_nom = '$idNomina' AND idfuncionario = '$rowt[19]' AND tipopago <> '01' AND tipopago <> '04' AND tipopago <> '05'";
					/* $sqlsub="SELECT SUM(devendias) FROM humnomina_det WHERE id_nom = '".$_POST['nnomina']."' AND idfuncionario = '$rowt[19]' AND tipopago <> '01' AND tipopago <> '04' AND tipopago <> '05'" ; */
					$ressub = mysqli_query($linkbd, $sqlsub);
					$rowsub = $ressub instanceof \mysqli_result ? mysqli_fetch_row($ressub) : null;
					if (@$rowsub[0] != '') {
						$pagosotros = $rowsub[0];
						$devenfun = $devenfun - $rowsub[0];
					} else {
						$pagosotros = $rowt[6];
					}
					$sqlrn = "select fondopensionestipo from terceros_nomina where cedulanit='$rowt[1]' ";
					$rown = ($legacyQueryResult = mysqli_query($linkbd, $sqlrn)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
					$tipofondopension = $rown[0];
					if ($rowt[9] == 0) {
						$totaldv = $pagosotros + $pagosubtrans + $pagosubali + $devenfun;
					} else {
						$totaldv = $rowt[9];
					}
					echo "
							<tr  class='$iter' style='text-transform:uppercase'>
								<td style='font-size:10px;'>$con</td>
								<td style='font-size:10px;'>$tipofondopension</td>
								<td style='font-size:10px;'>$empleado</td>
								<td style='font-size:10px;'>$rowt[1]</td>
								<td style='text-align:right;font-size:10px;'>$" . number_format((float) ($rowt[2] ?? 0), 0) . " </td>
								<td style='font-size:10px;'>$diasla</td>
								<td style='font-size:10px;'>$diasnov</td>
								<td style='text-align:right;font-size:10px;'>$" . number_format((float) ($rowt[4] ?? 0), 0) . "</td>
								<td style='text-align:right;font-size:10px;'>$" . number_format((float) ($pagosubali ?? 0), 0) . "</td>
								<td style='text-align:right;font-size:10px;'>$" . number_format((float) ($pagosubtrans ?? 0), 0) . "</td>
								<td style='text-align:right;font-size:10px;'>$" . number_format((float) ($pagosotros ?? 0), 0) . "</td>
								<td style='text-align:right;font-size:10px;'>$" . number_format((float) ($totaldv ?? 0), 0) . "</td>
								<td style='text-align:right;font-size:10px;'>$" . number_format((float) ($rowt[10] ?? 0), 0) . "</td>
								<td style='text-align:right;font-size:10px;'>$" . number_format((float) ($rowt[12] ?? 0), 0) . "</td>
								<td style='text-align:right;font-size:10px;'>$" . number_format((float) ($rowt[14] ?? 0), 0) . "</td>
								<td style='text-align:right;font-size:10px;'>$" . number_format((float) ($rowt[15] ?? 0), 0) . "</td>
								<td style='text-align:right;font-size:10px;'>$" . number_format((float) ($rowt[16] ?? 0), 0) . "</td>
								<td style='text-align:right;font-size:10px;'>$" . number_format((float) ($rowt[17] ?? 0), 0) . "</td>
								<td style='text-align:right;font-size:10px;'>$" . number_format((float) ($rowt[18] ?? 0), 0) . "</td>
								<input type='hidden' name='cont[]' value='$con'/>
								<input type='hidden' name='empleados[]' value='$empleado'/>
								<input type='hidden' name='docempleados[]' value='$rowt[1]'/>
								<input type='hidden' name='dias[]' value='$diasla'/>
								<input type='hidden' name='diasn[]' value='$diasnov'/>
								<input type='hidden' name='basico[]' value='" . $rowt[2] . "'/>
								<input type='hidden' name='deveng[]' value='$devenfun'/>
								<input type='hidden' name='auxali[]' value='$pagosubali'/>
								<input type='hidden' name='auxtrans[]' value='$pagosubtrans'/>
								<input type='hidden' name='horas_ex[]' value='$pagosotros'/>
								<input type='hidden' name='totaldev[]' value='" . $totaldv . "'/>
								<input type='hidden' name='ibc[]' value='" . $rowt[5] . "'/>
								<input type='hidden' name='salud[]' value='" . $rowt[10] . "'/>
								<input type='hidden' name='pension[]' value='" . $rowt[12] . "'/>
								<input type='hidden' name='fsoli[]' value='" . $rowt[14] . "'/>
								<input type='hidden' name='retefuen[]' value='" . $rowt[15] . "'/>
								<input type='hidden' name='otrasded[]' value='" . $rowt[16] . "'/>
								<input type='hidden' name='totalded[]' value='" . $rowt[17] . "'/>
								<input type='hidden' name='netopag[]' value='$rowt[18]'/>
							</tr>
							";
					$con += 1;
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
					$_POST['totaldevini'] += $rowt[4];
					$_POST['totalauxalim'] += $pagosubali;
					$_POST['totalauxtra'] += $pagosubtrans;
					$_POST['totalhorex'] += $rowt[8];
					$_POST['totaldevtot'] += $rowt[4];
					$_POST['totalibc'] += $rowt[5];
					$_POST['totalsalud'] += $rowt[10];
					$_POST['totalpension'] += $rowt[12];
					$_POST['totalfondosolida'] += $rowt[14];
					$_POST['totalretef'] += $rowt[15];
					$_POST['totalotrasreducciones'] += $rowt[16];
					$_POST['totaldeductot'] += $rowt[17];
					$_POST['totalnetopago'] += $rowt[18];
				}
				echo "
							<tr class='saludo3'>
								<td colspan='7'></td>
								<td style='text-align:right;'>$" . number_format((float) ($_POST['totaldevini'] ?? 0), 0) . "</td>
								<td style='text-align:right;'>$" . number_format((float) ($_POST['totalauxalim'] ?? 0), 0) . "</td>
								<td style='text-align:right;'>$" . number_format((float) ($_POST['totalauxtra'] ?? 0), 0) . "</td>
								<td style='text-align:right;'>$" . number_format((float) ($_POST['totalhorex'] ?? 0), 0) . "</td>
								<td style='text-align:right;'>$" . number_format((float) ($_POST['totaldevtot'] ?? 0), 0) . "</td>
								<td style='text-align:right;'>$" . number_format((float) ($_POST['totalsalud'] ?? 0), 0) . "</td>
								<td style='text-align:right;'>$" . number_format((float) ($_POST['totalpension'] ?? 0), 0) . "</td>
								<td style='text-align:right;'>$" . number_format((float) ($_POST['totalfondosolida'] ?? 0), 0) . "</td>
								<td style='text-align:right;'>$" . number_format((float) ($_POST['totalretef'] ?? 0), 0) . "</td>
								<td style='text-align:right;'>$" . number_format((float) ($_POST['totalotrasreducciones'] ?? 0), 0) . "</td>
								<td style='text-align:right;'>$" . number_format((float) ($_POST['totaldeductot'] ?? 0), 0) . "</td>
								<td style='text-align:right;'>$" . number_format((float) ($_POST['totalnetopago'] ?? 0), 0) . "</td>
								<input type='hidden' name='totaldevini' value='" . @$_POST['totaldevini'] . "'>
								<input type='hidden' name='totalauxalim' value='" . @$_POST['totalauxalim'] . "'>
								<input type='hidden' name='totalauxtra' value='" . @$_POST['totalauxtra'] . "'>
								<input type='hidden' name='totalhorex' value='" . @$_POST['totalhorex'] . "'>
								<input type='hidden' name='totaldevtot' value='" . @$_POST['totaldevtot'] . "'>
								<input type='hidden' name='totalibc' value='" . @$_POST['totalibc'] . "'>
								<input type='hidden' name='totalsalud' value='" . @$_POST['totalsalud'] . "'>
								<input type='hidden' name='totalpension' value='" . @$_POST['totalpension'] . "'>
								<input type='hidden' name='totalfondosolida' value='" . @$_POST['totalfondosolida'] . "'>
								<input type='hidden' name='totalretef' value='" . @$_POST['totalretef'] . "'>
								<input type='hidden' name='totalotrasreducciones' value='" . @$_POST['totalotrasreducciones'] . "'>
								<input type='hidden' name='totaldeductot' value='" . @$_POST['totaldeductot'] . "'>
								<input type='hidden' name='totalnetopago' value='" . @$_POST['totalnetopago'] . "'>
							</tr>
						</table>";
			}
			?>
		</div>
		<div id="bgventanamodal2">
			<div id="ventanamodal2">
				<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME>
			</div>
		</div>
	</form>
	</div>
	</div>
</body>

</html>
<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=iso-8859-1");
require "comun.inc";
require "funciones.inc";
require "funcionesSP.inc.php";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
$scroll = $_GET['scrtop'];
$totreg = $_GET['totreg'];
$idcta = $_GET['idcta'];
$altura = $_GET['altura'];
$filtro = "'" . $_GET['filtro'] . "'";
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-type" content="text/html; charset=iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 - Servicios publicos</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/cssSP.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<style>
	</style>
	<script>
		function despliegamodalm(_valor, _tip, mensa, pregunta) {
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

		function funcionmensaje() {}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.form2.oculto.value = '2';
					document.form2.submit();
					break;
			}
		}

		function guardar() {
			var codigo = document.getElementById('codban').value;
			var servicio = document.getElementById('codser').value;

			if (codigo.trim() != '' && servicio.trim()) {
				despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
			} else {
				despliegamodalm('visible', '2', 'Falta informacion para crear el costo estandar');
			}
		}

		function cambiocheck() {
			if (document.getElementById('myonoffswitch').value == 'S') {
				document.getElementById('myonoffswitch').value = 'N';
			} else {
				document.getElementById('myonoffswitch').value = 'S';
			}

			document.form2.submit();
		}

		function despliegamodal2(_valor, _num) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;

			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				if (_num == 'servicios') {
					document.getElementById('ventana2').src = "serv-servicios_ventana01.php?idserv=codser&nomserv=nomser";
				}
				if (_num == 'estrato') {
					document.getElementById('ventana2').src = "serv-ventanaEstratos.php";
				}
			}
		}

		function buscaservicio() {
			document.form2.bser.value = '1';
			document.form2.submit();
		}

		function iratras(scrtop, numpag, limreg, filtro) {
			var idcta = document.getElementById('codban').value;

			location.href = "serv-costos_estandarbuscar.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
		}

		function adelante(scrtop, numpag, limreg, filtro) {
			var maximo = document.getElementById('maximo').value;
			var actual = document.getElementById('codban').value;

			actual = parseFloat(actual) + 1;

			if (actual <= parseFloat(maximo)) {
				if (actual < 10) {
					actual = "0" + actual;
				}

				location.href = "serv-costos_estandareditar.php?idban=" + actual + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
			}
		}

		function atrasc(scrtop, numpag, limreg, filtro, prev) {
			var minimo = document.getElementById('minimo').value;
			var actual = document.getElementById('codban').value;

			actual = parseFloat(actual) - 1;

			if (actual >= parseFloat(minimo)) {
				if (actual < 10) {
					actual = "0" + actual;
				}

				location.href = "serv-costos_estandareditar.php?idban=" + actual + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
			}
		}
	</script>

	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'serv']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'serv']); ?>

	<span id="todastablas2"></span>
	<?php
	$numpag = @$_GET['numpag'];
	$limreg = @$_GET['limreg'];
	$scrtop = 26 * (int) $totreg;
	?>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='serv-costos_estandar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onclick="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='serv-costos_estandarbuscar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Agenda</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z"></path>
				</svg>
			</button>
			<button type="button" onclick="mypop=window.open('serv-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Duplicar pantalla</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path>
				</svg>
			</button>
			<button type="button" onClick="iratras(<?php echo "$scrtop, $numpag, $limreg, $filtro"; ?>)" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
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
		<?php
		if (@$_POST['oculto'] == "") {
			$sqlr = "SELECT MIN(id), MAX(id) FROM srvcostos_estandar";
			$res  = mysqli_query($linkbd, $sqlr);
			$r    = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;

			$_POST['minimo'] = $r[0];
			$_POST['maximo'] = $r[1];

			$sqlr = "SELECT * FROM srvcostos_estandar WHERE id='" . $_GET['idban'] . "'";
			$resp = mysqli_query($linkbd, $sqlr);
			$row  = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null;

			$_POST['codban'] = $row[0];
			$_POST['codser'] = $row[1];
			$_POST['id_estrato'] = $row[2];
			$_POST['nombreEstrato'] = buscaEstratoConClase($row[2]);
			$_POST['valuni'] = $row[3];
			$_POST['vigencia'] = $row[4];
			$_POST['onoffswitch'] = $row[5];
			$_POST['concecont'] = $row[6];
			$_POST['cc'] = $row[7];

			$sqlr = "SELECT nombre FROM srvservicios WHERE id='$row[1]' ORDER BY id";
			$resp = mysqli_query($linkbd, $sqlr);
			$row  = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null;
			$_POST['nomser'] = $row[0];
		}

		if (@$_POST['bser'] == '1') {
			$sqlr = "SELECT nombre FROM srvservicios WHERE id='" . $_POST['codser'] . "' ORDER BY id";
			$resp = mysqli_query($linkbd, $sqlr);
			$row  = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null;

			if ($row[0] != '') {
				$_POST['nomser'] = $row[0];
			} else {
				$_POST['nomser'] = "";
			}
		}
		?>

		<table class="inicio ancho">
			<tr>
				<td class="titulos" colspan="10">.: Editar Costo Estandar</td>

				<td class="cerrar" style="width:7%" onClick="location.href='serv-principal.php'">Cerrar</td>
			</tr>

			<tr>
				<td class="tamano01" style="width:3cm;">C&oacute;digo:</td>

				<td style="width:15%; text-align:center;">
					<a onClick="atrasc(<?php echo "$scrtop, $numpag, $limreg, $filtro"; ?>)" class="icobut" title="Anterior"><img src="imagenes/back.png" /></a>

					<input type="text" name="codban" id="codban" onKeyUp="return tabular(event,this)" value="<?php echo @$_POST['codban']; ?>" style="width:60%; height:30px; text-align:center;" readonly />

					<a onClick="adelante(<?php echo "$scrtop, $numpag, $limreg, $filtro" ?>);" class="icobut" title="Sigiente"><img src="imagenes/next.png" /></a>
				</td>

				<td class="tamano01" style="width:3cm;">Servicio:</td>

				<td style="width:15%;">
					<input type="text" name="codser" id="codser" onKeyUp="return tabular(event,this)" value="<?php echo @$_POST['codser']; ?>" onChange="buscaservicio();" style="width:100%; text-align:center;" onDblClick="despliegamodal2('visible');" class="colordobleclik" autocomplete="off" readonly />
				</td>

				<td colspan="6">
					<input type="text" name="nomser" id="nomser" value="<?php echo @$_POST['nomser']; ?>" style="width:100%;height:30px;text-transform:uppercase" readonly />
				</td>
			</tr>

			<input type="hidden" name="bser" id="bser" value="0" />

			<tr>
				<td class="tamano01">Estrato:</td>

				<td>
					<input type="text" name="id_estrato" id="id_estrato" value="<?php echo $_POST['id_estrato'] ?>" class="colordobleclik" style="height: 30px; width:98%; text-align:center;" ondblclick="despliegamodal2('visible', 'estrato')" readonly>
				</td>

				<td colspan="4">
					<input type="text" name="nombreEstrato" id="nombreEstrato" value="<?php echo $_POST['nombreEstrato'] ?>" style="height: 30px; width:100%" readonly>
				</td>
			</tr>

			<tr>
				<td class="tamano01" style="width:3cm;">Concepto Contable:</td>

				<td>
					<select name="concecont" id="concecont" class="centrarSelect" style="width:100%;">
						<option class='aumentarTamaño' value="-1">SELECCIONE CONCEPTO</option>
						<?php
						$sqlr = "SELECT * FROM conceptoscontables WHERE modulo='10' AND tipo='SS' ORDER BY codigo";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if (@$_POST['concecont'] == $row[0]) {
								echo "<option class='aumentarTamaño' value='$row[0]' SELECTED>$row[0] - $row[3] - $row[1]</option>";
							} else {
								echo "<option class='aumentarTamaño' value='$row[0]'>$row[0] - $row[3] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>

				<td class="tamano01" style="width:3cm;">Centro Costo:</td>

				<td style="width: 15%;">
					<select name="cc" id="cc" class="centrarSelect" style="width: 100%;">
						<option class='aumentarTamaño' value="-1">SELECCIONE CENTRO DE COSTO</option>
						<?php
						$sqlCentroCosto = "SELECT * FROM centrocosto WHERE estado = 'S' AND entidad = 'S' ORDER BY id_cc";
						$resCentroCosto = mysqli_query($linkbd, $sqlCentroCosto);
						while ($rowCentroCosto = $resCentroCosto instanceof \mysqli_result ? mysqli_fetch_row($resCentroCosto) : null) {
							if (@$_POST['cc'] == $rowCentroCosto[0]) {
								echo "<option class='aumentarTamaño' value='$rowCentroCosto[0]' SELECTED>$rowCentroCosto[0] - $rowCentroCosto[1]</option>";
							} else {
								echo "<option class='aumentarTamaño' value='$rowCentroCosto[0]'>$rowCentroCosto[0] - $rowCentroCosto[1]</option>";
							}
						}
						?>
					</select>
				</td>
			</tr>

			<tr>
				<td class="tamano01" style="width:3cm;">Valor Fijo:</td>

				<td style="width:15%;">
					<input type="text" name="valuni" id="valuni" onKeyUp="return tabular(event,this)" value="<?php echo @$_POST['valuni']; ?>" style="width:100%;height:30px;" onKeyPress="javascript:return solonumeros(event)" />
				</td>

				<td class="tamano01" style="width:3cm; text-align:center;">Vigencia:</td>

				<td style="width: 15%">
					<select name="vigencia" id="vigencia" class="centrarSelect" style="width: 100% !important;">
						<option class="aumentarTamaño" value="-1">SELECCIONE VIGENCIA</option>
						<?php
						for ($y = 0; $y < 10; $y++) {
							$anini = date('Y');
							$anfin = $anini - $y;

							if ($anfin == $_POST['vigencia']) {
								echo "<option class='aumentarTamaño' value='$anfin' SELECTED>$anfin</option>";
							} else {
								echo "<option class='aumentarTamaño' value='$anfin'>$anfin</option>";
							}
						}
						?>
					</select>
				</td>

				<td class="tamano01" style="width:3cm;">Estado:</td>

				<td>
					<div class="onoffswitch">
						<input type="checkbox" name="onoffswitch" class="onoffswitch-checkbox" id="myonoffswitch" value="<?php echo @$_POST['onoffswitch']; ?>" <?php if (@$_POST['onoffswitch'] == 'S') {
																																									echo "checked";
																																								} ?> onChange="cambiocheck();" />
						<label class="onoffswitch-label" for="myonoffswitch">
							<span class="onoffswitch-inner"></span>
							<span class="onoffswitch-switch"></span>
						</label>
					</div>
				</td>
			</tr>
		</table>

		<input type="hidden" name="maximo" id="maximo" value="<?php echo @$_POST['maximo'] ?>" />
		<input type="hidden" name="minimo" id="minimo" value="<?php echo @$_POST['minimo'] ?>" />
		<input type="hidden" name="oculto" id="oculto" value="1" />

		<?php
		if (@$_POST['oculto'] == "2") {
			if (@$_POST['onoffswitch'] != 'S') {
				$valest = 'N';
			} else {
				$valest = 'S';
			}

			$sqlr = "UPDATE srvcostos_estandar SET id_servicio = '" . $_POST['codser'] . "', id_estrato = '" . $_POST['id_estrato'] . "', costo_unidad = '" . $_POST['valuni'] . "', estado = '$valest', concepto_contable='$_POST[concecont]', centro_costo='$_POST[cc]', vigencia = '$_POST[vigencia]' WHERE id='" . $_POST['codban'] . "' ";
			if (mysqli_query($linkbd, $sqlr)) {
				echo "<script>despliegamodalm('visible','3','Se ha almacenado con exito');</script>";
			} else {
				echo "<script>despliegamodalm('visible','2','No se pudo ejecutar la actualizacion');</script>";
			}
		}
		?>
	</form>

	<div id="bgventanamodal2">
		<div id="ventanamodal2">
			<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME>
		</div>
	</div>

	</div>
	</div>
</body>

</html>
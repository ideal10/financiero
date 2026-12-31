<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
require "funcionesSP.inc.php";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');

?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-type" content="text/html; charset=utf8" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 - Servicios publicos</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/cssSP.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>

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

		function funcionmensaje() {
			var idban = document.getElementById('codban').value;
			document.location.href = "serv-servicios.php";
		}

		function guardar() {
			var validacion01 = document.getElementById('codban').value;
			var validacion02 = document.getElementById('nomban').value;
			var validacion03 = document.getElementById('tipounidad').value;
			var validacion04 = document.getElementById('cc').value;

			if (validacion01.trim() != '' && validacion02.trim()) {
				if (validacion03 != -1) {
					if (validacion04 != -1) {
						Swal.fire({
							icon: 'question',
							title: 'Seguro que quieres guardar?',
							showDenyButton: true,
							confirmButtonText: 'Guardar',
							denyButtonText: 'Cancelar',
						}).then((result) => {
							if (result.isConfirmed) {
								document.form2.oculto.value = '2';
								document.form2.submit();
							} else if (result.isDenied) {
								Swal.fire('Guardar cancelado', '', 'info')
							}
						})
					} else {
						Swal.fire({
							icon: 'warning',
							title: 'Falta información',
							text: 'Seleccione el centro de costos'
						})
					}
				} else {
					Swal.fire({
						icon: 'warning',
						title: 'Falta información',
						text: 'Seleccione el tipo de unidad'
					})
				}
			} else {
				Swal.fire({
					icon: 'warning',
					title: 'Falta información',
					text: 'Digite el nombre del servicio'
				})
			}
		}

		function cambiocheck(tipo) {
			if (tipo == 'estado') {

				if (document.getElementById('myonoffswitch').value == 'S') {
					document.getElementById('myonoffswitch').value = 'N';
				} else {
					document.getElementById('myonoffswitch').value = 'S';
				}
			}

			if (tipo == 'medidor') {

				if (document.getElementById('tarifaMedidor').value == 'S') {
					document.getElementById('tarifaMedidor').value = 'N';
				} else {
					document.getElementById('tarifaMedidor').value = 'S';
				}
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
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='serv-servicios.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='serv-serviciosbuscar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			$_POST['onoffswitch'] = "S";
			$_POST['tarifaMedidor']  = 'S';
			$_POST['codban'] = selconsecutivo('srvservicios', 'id');
		}
		?>
		<table class="inicio ancho">
			<tr>
				<td class="titulos" colspan="7">.: Crear Servicios</td>
				<td class="cerrar" style="width:7%" onClick="location.href='serv-principal.php'">Cerrar</td>
			</tr>

			<tr>
				<td class="tamano01" style="width:3cm;">C&oacute;digo:</td>
				<td style="width:15%;">
					<input type="text" name="codban" id="codban" onKeyUp="return tabular(event,this)" value="<?php echo @$_POST['codban']; ?>" style="width:100%;height:30px;text-align:center" readonly />
				</td>

				<td class="tamano01" style="width:3cm;">Nombre:</td>
				<td>
					<input type="text" name="nomban" id="nomban" value="<?php echo @$_POST['nomban']; ?>" style="width:100%;height:30px;text-transform:uppercase" />
				</td>

				<td class="tamano01" style="width: 3cm;">Estado:</td>
				<td style="width: 15%;">
					<div class="onoffswitch">
						<input type="checkbox" name="onoffswitch" class="onoffswitch-checkbox" id="myonoffswitch" value="<?php echo @$_POST['onoffswitch']; ?>" <?php if (@$_POST['onoffswitch'] == 'S') {
																																									echo "checked";
																																								} ?> onChange="cambiocheck('estado');" />
						<label class="onoffswitch-label" for="myonoffswitch">
							<span class="onoffswitch-inner"></span>
							<span class="onoffswitch-switch"></span>
						</label>
					</div>
				</td>
			</tr>

			<tr>
				<td class="tamano01" style="width:3cm;">Unidad medida:</td>
				<td>
					<select name="tipounidad" id="tipounidad" style="width:100%" class="centrarSelect">
						<option class="aumentarTamaño" value="-1">:: Seleccione unidad de medida ::</option>
						<?php
						$sqlr = "SELECT id,nombre FROM srvtipo_unidad";
						$resp = mysqli_query($linkbd, $sqlr);

						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($_POST['tipounidad'] == $row[1]) {
								echo "<option class='aumentarTamaño' style='text-transform:uppercase;' value='$row[1]' SELECTED>$row[1]</option>";
							} else {
								echo "<option class='aumentarTamaño' style='text-transform:uppercase;'	 value='$row[1]'>$row[1]</option>no";
							}
						}
						?>
					</select>
				</td>

				<td class="tamano01" style="width:3cm;">Centro de Costos:</td>
				<td style="width: 3cm;">
					<select name="cc" id="cc" class="centrarSelect">
						<option class='aumentarTamaño' value="-1">:: Seleccione Cento de Costos ::</option>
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

				<td class="tamano01" style="width: 3cm;">Uso de medidor:</td>
				<td style="width: 15%;">
					<div class="onoffswitch">
						<input type="checkbox" name="tarifaMedidor" class="onoffswitch-checkbox" id="tarifaMedidor" value="<?php echo @$_POST['tarifaMedidor']; ?>" <?php if (@$_POST['tarifaMedidor'] == 'S') {
																																										echo "checked";
																																									} ?> onChange="cambiocheck('medidor');" />
						<label class="onoffswitch-label" for="tarifaMedidor">
							<span class="onoffswitch-inner"></span>
							<span class="onoffswitch-switch"></span>
						</label>
					</div>
				</td>
			</tr>
		</table>
		<br>
		<table class="inicio ancho">
			<tr style="text-align: center;">
				<td class="titulos" colspan="2">.: Conceptos Contables Urbano</td>
				<td class="titulos" colspan="2">.: Conceptos Contables Rural</td>
			</tr>

			<tr>
				<td class="tamano01" style="width:5cm;">Cargo Fijo:</td>
				<td>
					<select name="cargoFijoU" id="cargoFijoU" style="width:100%;" class="centrarSelect">
						<option class="aumentarTamaño" value="-1">:: Seleccione Concepto ::</option>
						<?php
						$sqlr = "SELECT * FROM conceptoscontables WHERE modulo='10' AND tipo='SS' ORDER BY codigo";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if (@$_POST['cargoFijoU'] == $row[0]) {
								echo "<option class='aumentarTamaño' value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option class='aumentarTamaño' value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>

				<td class="tamano01" style="width:5cm;">Cargo Fijo:</td>
				<td>
					<select name="cargoFijoR" id="cargoFijoR" style="width:100%;" class="centrarSelect">
						<option class="aumentarTamaño" value="-1">:: Seleccione Concepto ::</option>
						<?php
						$sqlr = "SELECT * FROM conceptoscontables WHERE modulo='10' AND tipo='SS' ORDER BY codigo";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if (@$_POST['cargoFijoR'] == $row[0]) {
								echo "<option class='aumentarTamaño' value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option class='aumentarTamaño' value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>
			</tr>

			<tr>
				<td class="tamano01" style="width:5cm;">Consumo:</td>
				<td>
					<select name="consumoU" id="consumoU" style="width:100%;" class="centrarSelect">
						<option class="aumentarTamaño" value="-1">:: Seleccione Concepto ::</option>
						<?php
						$sqlr = "SELECT * FROM conceptoscontables WHERE modulo='10' AND tipo='CL' ORDER BY codigo";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if (@$_POST['consumoU'] == $row[0]) {
								echo "<option class='aumentarTamaño' value='$row[0]' SELECTED>$row[3] - $row[0] - $row[1]</option>";
							} else {
								echo "<option class='aumentarTamaño' value='$row[0]'>$row[3] - $row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>

				<td class="tamano01" style="width:5cm;">Consumo:</td>
				<td>
					<select name="consumoR" id="consumoR" style="width:100%;" class="centrarSelect">
						<option class="aumentarTamaño" value="-1">:: Seleccione Concepto ::</option>
						<?php
						$sqlr = "SELECT * FROM conceptoscontables WHERE modulo='10' AND tipo='CL' ORDER BY codigo";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if (@$_POST['consumoR'] == $row[0]) {
								echo "<option class='aumentarTamaño' value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option class='aumentarTamaño' value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>
			</tr>

			<tr>
				<td class="tamano01" style="width:5cm;">Subsidio Cargo Fijo:</td>
				<td>
					<select name="subsidioCFU" id="subsidioCFU" style="width:100%;" class="centrarSelect">
						<option class="aumentarTamaño" value="-1">:: Seleccione Concepto ::</option>
						<?php
						$sqlr = "SELECT * FROM conceptoscontables WHERE modulo='10' AND tipo='SB' ORDER BY codigo";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if (@$_POST['subsidioCFU'] == $row[0]) {
								echo "<option class='aumentarTamaño' value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option class='aumentarTamaño' value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>

				<td class="tamano01" style="width:5cm;">Subsidio Cargo Fijo:</td>
				<td>
					<select name="subsidioCFR" id="subsidioCFR" style="width:100%;" class="centrarSelect">
						<option class="aumentarTamaño" value="-1">:: Seleccione Concepto ::</option>
						<?php
						$sqlr = "SELECT * FROM conceptoscontables WHERE modulo='10' AND tipo='SB' ORDER BY codigo";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if (@$_POST['subsidioCFR'] == $row[0]) {
								echo "<option class='aumentarTamaño' value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option class='aumentarTamaño' value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>
			</tr>

			<tr>
				<td class="tamano01" style="width:5cm;">Subsidio Consumo:</td>
				<td>
					<select name="subsidioCSU" id="subsidioCSU" style="width:100%;" class="centrarSelect">
						<option class="aumentarTamaño" value="-1">:: Seleccione Concepto ::</option>
						<?php
						$sqlr = "SELECT * FROM conceptoscontables WHERE modulo='10' AND tipo='SB' ORDER BY codigo";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if (@$_POST['subsidioCSU'] == $row[0]) {
								echo "<option class='aumentarTamaño' value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option class='aumentarTamaño' value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>

				<td class="tamano01" style="width:5cm;">Subsidio Consumo:</td>
				<td>
					<select name="subsidioCSR" id="subsidioCSR" style="width:100%;" class="centrarSelect">
						<option class="aumentarTamaño" value="-1">:: Seleccione Concepto ::</option>
						<?php
						$sqlr = "SELECT * FROM conceptoscontables WHERE modulo='10' AND tipo='SB' ORDER BY codigo";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if (@$_POST['subsidioCSR'] == $row[0]) {
								echo "<option class='aumentarTamaño' value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option class='aumentarTamaño' value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>
			</tr>

			<tr>
				<td class="tamano01" style="width:5cm;">Contribución:</td>
				<td>
					<select name="contribucionU" id="contribucionU" style="width:100%;" class="centrarSelect">
						<option class="aumentarTamaño" value="-1">:: Seleccione Concepto ::</option>
						<?php
						$sqlr = "SELECT * FROM conceptoscontables WHERE modulo='10' AND tipo='SC' ORDER BY codigo";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if (@$_POST['contribucionU'] == $row[0]) {
								echo "<option class='aumentarTamaño' value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option class='aumentarTamaño' value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>

				<td class="tamano01" style="width:5cm;">Contribución:</td>
				<td>
					<select name="contribucionR" id="contribucionR" style="width:100%;" class="centrarSelect">
						<option class="aumentarTamaño" value="-1">:: Seleccione Concepto ::</option>
						<?php
						$sqlr = "SELECT * FROM conceptoscontables WHERE modulo='10' AND tipo='SC' ORDER BY codigo";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if (@$_POST['contribucionR'] == $row[0]) {
								echo "<option class='aumentarTamaño' value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option class='aumentarTamaño' value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>
			</tr>
		</table>

		<input type="hidden" name="oculto" id="oculto" value="1" />
		<?php
		if (@$_POST['oculto'] == "2") {
			if (@$_POST['onoffswitch'] != 'S') {
				$valest = 'N';
			} else {
				$valest = 'S';
			}

			if (@$_POST['tarifaMedidor'] != 'S') {

				$tarifaMedidor = 'N';
			} else {

				$tarifaMedidor = 'S';
			}

			$_POST['codban'] = selconsecutivo('srvservicios', 'id');

			$sqlr = "INSERT INTO srvservicios (nombre, unidad_medida, cc, cargo_fijo_u, cargo_fijo_r, consumo_u, consumo_r, subsidio_cf_u, subsidio_cf_r, subsidio_cs_u, subsidio_cs_r, contribucion_u, contribucion_r, estado, tarifa_medidor) VALUES ('$_POST[nomban]', '$_POST[tipounidad]', '$_POST[cc]', '$_POST[cargoFijoU]', '$_POST[cargoFijoR]', '$_POST[consumoU]', '$_POST[consumoR]', '$_POST[subsidioCFU]', '$_POST[subsidioCFR]', '$_POST[subsidioCSU]', '$_POST[subsidioCSR]', '$_POST[contribucionU]', '$_POST[contribucionR]', '$valest', '$tarifaMedidor')";
			if (mysqli_query($linkbd, $sqlr)) {
				echo "
							<script>
								Swal.fire({
									icon: 'success',
									title: 'Guardado exitoso!',
									}).then((result) => {
									if (result.value) {
										document.location.href = 'serv-servicios.php';
									} 
								})
							</script>";
			} else {
				echo "
							<script>
								Swal.fire('Error en el guardar', '', 'error');
							</script>";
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
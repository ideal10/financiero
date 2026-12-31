<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 - Gestion humana</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function guardar() {
			Swal.fire({
				icon: 'question',
				title: '¿Esta Seguro de guardar?',
				showDenyButton: true,
				confirmButtonText: 'Guardar',
				confirmButtonColor: '#01CC42',
				denyButtonText: 'Cancelar',
				denyButtonColor: '#FF121A',
			}).then(
				(result) => {
					if (result.isConfirmed) {
						document.getElementById('oculto').value = "2";
						document.form2.submit();
					} else if (result.isDenied) {
						Swal.fire({
							icon: 'info',
							title: 'No se guardo',
							confirmButtonText: 'Continuar',
							confirmButtonColor: '#FF121A',
							timer: 2500
						});
					}
				}
			)
		}

		function despliegamodal2(_valor, _nven) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				document.getElementById('ventana2').src = "tercerosgral-ventana01.php?objeto=aprueba&nobjeto=naprueba&nfoco=sueldo";
			}
		}

		function busquedas() {
			if (document.getElementById('aprueba').value != "") {
				document.getElementById('banbus').value = "1";
				document.form2.submit();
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
			<button type="button" onClick="location.href='hum-parametrosliquida.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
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
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<form name="form2" method="post" action="hum-parametrosliquida.php">
		<input type="hidden" name="valfocus" id="valfocus" value="0" />
		<?php
		if ($_POST['oculto'] == "") {
			$sqlr = "SELECT * FROM humparametrosliquida";
			$resp = mysqli_query($linkbd, $sqlr);
			while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
				$_POST['aprueba'] = $row[1];
				$_POST['naprueba'] = buscatercero($row[1]);
				$_POST['sueldo'] = $row[2];
				$_POST['primnav'] = $row[3];
				$_POST['primvac'] = $row[4];
				$_POST['indevac'] = $row[5];
				$_POST['bondir'] = $row[6];
				$_POST['intcesa'] = $row[7];
				$_POST['subalim'] = $row[8];
				$_POST['auxtrans'] = $row[9];
				$_POST['auxcesa'] = $row[10];
				$_POST['recnoct'] = $row[11];
				$_POST['horextdiu'] = $row[12];
				$_POST['horextnoct'] = $row[13];
				$_POST['hororddom'] = $row[14];
				$_POST['horextdiudom'] = $row[15];
				$_POST['horextnoctdom'] = $row[16];
				$_POST['cajacomp'] = $row[17];
				$_POST['icbf'] = $row[18];
				$_POST['sena'] = $row[19];
				$_POST['iti'] = $row[20];
				$_POST['esap'] = $row[21];
				$_POST['arp'] = $row[22];
				$_POST['saludemr'] = $row[23];
				$_POST['saludemp'] = $row[24];
				$_POST['pensionemr'] = $row[25];
				$_POST['pensionemp'] = $row[26];
				$_POST['provcesa'] = $row[27];
				$_POST['intcesapara'] = $row[28];
				$_POST['incapacidades'] = $row[29];
			}
		}
		?>
		<table class="inicio ancho">
			<tr>
				<td class="titulos" colspan="4">:: Parametros de Nomina</td>
				<td class="cerrar" style="width:7%" onClick="location.href='hum-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td class="saludo1" style="width:25%;">.: Aprueba Nomina:</td>
				<td colspan="3"><input id="aprueba" name="aprueba" type="text" value="<?php echo $_POST['aprueba'] ?>" onKeyUp="return tabular(event,this)" onBlur="busquedas()" style="width:15%;">&nbsp;<a href="#" onClick="despliegamodal2('visible')"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a>&nbsp;<input id="naprueba" name="naprueba" type="text" value="<?php echo $_POST['naprueba'] ?>" onKeyUp="return tabular(event,this)" readonly style="width:40%;"> </td>
			</tr>
			<tr>
				<td colspan="5" class="titulos2">Parametros Pago</td>
			</tr>
			<tr>
				<td class="saludo1">Sueldo Personal de Nomina: </td>
				<td style="width:25%;">
					<select name="sueldo" id="sueldo" style="width:100%">
						<option value="-1">Seleccione ....</option>
						<?php
						$sqlr = "SELECT codigo,nombre FROM ccpethumvariables WHERE estado='S' ORDER BY codigo";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[0] == $_POST['sueldo']) {
								echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>
				<td class="saludo1" style="width:25%">Prima Navidad:</td>
				<td colspan="2">
					<select name="primnav" id="primnav" style="width:100%;">
						<option value="-1">Seleccione ....</option>
						<?php
						$sqlr = "SELECT codigo,nombre FROM ccpethumvariables WHERE estado='S' ORDER BY codigo";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[0] == $_POST['primnav']) {
								echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>
			</tr>
			<tr>
				<td class="saludo1">Prima Vacaciones: </td>
				<td style="width:25%;">
					<select name="primvac" id="primvac" style="width:100%">
						<option value="-1">Seleccione ....</option>
						<?php
						$sqlr = "SELECT codigo,nombre FROM ccpethumvariables WHERE estado='S' ORDER BY codigo";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[0] == $_POST['primvac']) {
								echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>
				<td class="saludo1">Indemnizacion Vacaciones:</td>
				<td colspan="2">
					<select name="indevac" id="indevac" style="width:100%">
						<option value="-1">Seleccione ....</option>
						<?php
						$sqlr = "SELECT codigo,nombre FROM ccpethumvariables WHERE estado='S' ORDER BY codigo";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[0] == $_POST['indevac']) {
								echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>
			</tr>
			<tr>
				<td class="saludo1">Bonificacion Direccion: </td>
				<td style="width:25%;">
					<select name="bondir" id="bondir" style="width:100%">
						<option value="-1">Seleccione ....</option>
						<?php
						$sqlr = "SELECT codigo,nombre FROM ccpethumvariables WHERE estado='S' ORDER BY codigo";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[0] == $_POST['bondir']) {
								echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>
				<td class="saludo1">Intereses Cesantias:</td>
				<td colspan="2">
					<select name="intcesa" id="intcesa" style="width:100%">
						<option value="-1">Seleccione ....</option>
						<?php
						$sqlr = "SELECT codigo,nombre FROM ccpethumvariables WHERE estado='S' ORDER BY codigo";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[0] == $_POST['intcesa']) {
								echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>
			</tr>
			<tr>
				<td class="saludo1">Subsidio Alimentacion: </td>
				<td style="width:25%;">
					<select name="subalim" id="subalim" style="width:100%">
						<option value="-1">Seleccione ....</option>
						<?php
						$sqlr = "SELECT codigo,nombre FROM ccpethumvariables WHERE estado='S' ORDER BY codigo";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[0] == $_POST['subalim']) {
								echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>
				<td class="saludo1">Auxilio Transporte:</td>
				<td colspan="2">
					<select name="auxtrans" id="auxtrans" style="width:100%">
						<option value="-1">Seleccione ....</option>
						<?php
						$sqlr = "SELECT codigo,nombre FROM ccpethumvariables WHERE estado='S' ORDER BY codigo";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[0] == $_POST['auxtrans']) {
								echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>
			</tr>
			<tr>
				<td class="saludo1">Auxilio Cesantias: </td>
				<td style="width:25%;">
					<select name="auxcesa" id="auxcesa" style="width:100%">
						<option value="-1">Seleccione ....</option>
						<?php
						$sqlr = "SELECT codigo,nombre FROM ccpethumvariables WHERE estado='S' ORDER BY codigo";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[0] == $_POST['auxcesa']) {
								echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>
				<td class="saludo1">Recargo Nocturno:</td>
				<td colspan="2">
					<select name="recnoct" id="recnoct" style="width:100%">
						<option value="-1">Seleccione ....</option>
						<?php
						$sqlr = "SELECT codigo,nombre FROM ccpethumvariables WHERE estado='S' ORDER BY codigo";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[0] == $_POST['recnoct']) {
								echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>
			</tr>
			<tr>
				<td class="saludo1">Hora Extra Diurna: </td>
				<td style="width:25%;">
					<select name="horextdiu" id="horextdiu" style="width:100%">
						<option value="-1">Seleccione ....</option>
						<?php
						$sqlr = "SELECT codigo,nombre FROM ccpethumvariables WHERE estado='S' ORDER BY codigo";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[0] == $_POST['horextdiu']) {
								echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>
				<td class="saludo1">Hora Extra Nocturna:</td>
				<td colspan="2">
					<select name="horextnoct" id="horextnoct" style="width:100%">
						<option value="-1">Seleccione ....</option>
						<?php
						$sqlr = "SELECT codigo,nombre FROM ccpethumvariables WHERE estado='S' ORDER BY codigo";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[0] == $_POST['horextnoct']) {
								echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>
			</tr>
			<tr>
				<td class="saludo1">Hora Ordinaria Dominical/Festivo</td>
				<td style="width:25%;">
					<select name="hororddom" id="hororddom" style="width:100%">
						<option value="-1">Seleccione ....</option>
						<?php
						$sqlr = "SELECT codigo,nombre FROM ccpethumvariables WHERE estado='S' ORDER BY codigo";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[0] == $_POST['hororddom']) {
								echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>
				<td class="saludo1">Hora Extra Diurna Dominical/Festivo:</td>
				<td colspan="2">
					<select name="horextdiudom" id="horextdiudom" style="width:100%">
						<option value="-1">Seleccione ....</option>
						<?php
						$sqlr = "SELECT codigo,nombre FROM ccpethumvariables WHERE estado='S' ORDER BY codigo";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[0] == $_POST['horextdiudom']) {
								echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>
			</tr>
			<tr>
				<td class="saludo1">Hora Extra Nocturna Dominical/Festivo: </td>
				<td colspan="1" style="width:25%;">
					<select name="horextnoctdom" id="horextnoctdom" style="width:100%">
						<option value="-1">Seleccione ....</option>
						<?php
						$sqlr = "SELECT codigo,nombre FROM ccpethumvariables WHERE estado='S' ORDER BY codigo";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[0] == $_POST['horextnoctdom']) {
								echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>
				<td class="saludo1">Incapacidades: </td>
				<td colspan="2" style="width:25%;">
					<select name="incapacidades" id="incapacidades" style="width:100%">
						<option value="-1">Seleccione ....</option>
						<?php
						$sqlr = "SELECT codigo,nombre FROM ccpethumvariables WHERE estado='S' ORDER BY codigo";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[0] == $_POST['incapacidades']) {
								echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>
			</tr>
			<tr>
				<td colspan="5" class="titulos2">Parametros Parafiscales y otros</td>
			</tr>
			<tr>
				<td class="saludo1">Caja de Compensacion Familiar: </td>
				<td style="width:25%;">
					<select name="cajacomp" id="cajacomp" style="width:100%">
						<option value="-1">Seleccione ....</option>
						<?php
						$sqlr = "SELECT codigo,nombre FROM humparafiscalesccpet WHERE estado='S' ORDER BY codigo";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[0] == $_POST['cajacomp']) {
								echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>
				<td class="saludo1">ICBF:</td>
				<td colspan="2">
					<select name="icbf" id="icbf" style="width:100%">
						<option value="-1">Seleccione ....</option>
						<?php
						$sqlr = "SELECT codigo,nombre FROM humparafiscalesccpet WHERE estado='S' ORDER BY codigo";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[0] == $_POST['icbf']) {
								echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>
			</tr>
			<tr>
				<td class="saludo1">SENA: </td>
				<td style="width:25%;">
					<select name="sena" id="sena" style="width:100%">
						<option value="-1">Seleccione ....</option>
						<?php
						$sqlr = "SELECT codigo,nombre FROM humparafiscalesccpet WHERE estado='S' ORDER BY codigo";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[0] == $_POST['sena']) {
								echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>
				<td class="saludo1">Institutos Tecnicos:</td>
				<td colspan="2">
					<select name="iti" id="iti" style="width:100%">
						<option value="-1">Seleccione ....</option>
						<?php
						$sqlr = "SELECT codigo,nombre FROM humparafiscalesccpet WHERE estado='S' ORDER BY codigo";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[0] == $_POST['iti']) {
								echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>

				</td>
			</tr>
			<tr>
				<td class="saludo1">ESAP: </td>
				<td style="width:25%;">
					<select name="esap" id="esap" style="width:100%">
						<option value="-1">Seleccione ....</option>
						<?php
						$sqlr = "SELECT codigo,nombre FROM humparafiscalesccpet WHERE estado='S' ORDER BY codigo";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[0] == $_POST['esap']) {
								echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>
				<td class="saludo1">ARL:</td>
				<td colspan="2">
					<select name="arp" id="arp" style="width:100%">
						<option value="-1">Seleccione ....</option>
						<?php
						$sqlr = "SELECT codigo,nombre FROM humparafiscalesccpet WHERE estado='S' ORDER BY codigo";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[0] == $_POST['arp']) {
								echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>
			</tr>
			<tr>
				<td class="saludo1">Salud Empleador: </td>
				<td style="width:25%;">
					<select name="saludemr" id="saludemr" style="width:100%">
						<option value="-1">Seleccione ....</option>
						<?php
						$sqlr = "SELECT codigo,nombre FROM humparafiscalesccpet WHERE estado='S' ORDER BY codigo";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[0] == $_POST['saludemr']) {
								echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>
				<td class="saludo1">Salud Empleado:</td>
				<td colspan="2">
					<select name="saludemp" id="saludemp" style="width:100%">
						<option value="-1">Seleccione ....</option>
						<?php
						$sqlr = "SELECT codigo,nombre FROM humparafiscalesccpet WHERE estado='S' ORDER BY codigo";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[0] == $_POST['saludemp']) {
								echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>
			</tr>
			<tr>
				<td class="saludo1">Pension Empleador: </td>
				<td style="width:25%;">
					<select name="pensionemr" id="pensionemr" style="width:100%">
						<option value="-1">Seleccione ....</option>
						<?php
						$sqlr = "SELECT codigo,nombre FROM humparafiscalesccpet WHERE estado='S' ORDER BY codigo";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[0] == $_POST['pensionemr']) {
								echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>
				<td class="saludo1">Pension Empleado:</td>
				<td colspan="2">
					<select name="pensionemp" id="pensionemp" style="width:100%">
						<option value="-1">Seleccione ....</option>
						<?php
						$sqlr = "SELECT codigo,nombre FROM humparafiscalesccpet WHERE estado='S' ORDER BY codigo";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[0] == $_POST['pensionemp']) {
								echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>
			</tr>
			<tr>
				<td class="saludo1">Provision Cesantias: </td>
				<td style="width:25%;">
					<select name="provcesa" id="provcesa" style="width:100%">
						<option value="-1">Seleccione ....</option>
						<?php
						$sqlr = "SELECT codigo,nombre FROM humparafiscalesccpet WHERE estado='S' ORDER BY codigo";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[0] == $_POST['provcesa']) {
								echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>
				<td class="saludo1">Intereses Cesantias:</td>
				<td colspan="2">
					<select name="intcesapara" id="intcesapara" style="width:100%">
						<option value="-1">Seleccione ....</option>
						<?php
						$sqlr = "SELECT codigo,nombre FROM humparafiscalesccpet WHERE estado='S' ORDER BY codigo";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[0] == $_POST['intcesapara']) {
								echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>
			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="1">
		<input type="hidden" name="banbus" id="banbus" value="" />
		<?php
		if ($_POST['banbus'] != '') {
			$nresul = buscatercero($_POST['aprueba']);
			if ($nresul != '') {
				echo "
						<script>
							document.getElementById('naprueba').value='$nresul';
							document.getElementById('sueldo').focus();
						</script>";
			} else {
				echo "
						<script>
							document.getElementById('valfocus').value='1';
							Swal.fire({
								icon: 'error',
								title: 'Error!',
								text: 'Documento Incorrecto',
								confirmButtonText: 'Continuar',
								confirmButtonColor: '#FF121A',
								timer: 2500
							});
						</script>";
			}
		}
		if ($_POST['oculto'] == "2") {
			$sqlr = "DELETE FROM humparametrosliquida";
			mysqli_query($linkbd, $sqlr);
			$sqlr = "INSERT INTO humparametrosliquida (`aprueba`, `sueldo`, `prima_navidad`, `prima_vacaciones`, `indemni_vacaciones`, `bonifica_direccion`, `int_cesantias`, `sub_alimentacion`, `aux_transporte`, `aux_cesantias`, `recar_nocturno`, `horaext_diurno`, `horaext_nocturno`, `horaord_dominical`, `horaext_diurnadom`, `horaext_noctdom`, `cajacompensacion`, `icbf`, `sena`, `iti`, `esap`, `arp`, `salud_empleador`, `salud_empleado`, `pension_empleador`, `pension_empleado`, `provi_cesantias`, `int_cesantiaspara`,`incapacidades`) VALUES ('$_POST[aprueba]','$_POST[sueldo]','$_POST[primnav]','$_POST[primvac]','$_POST[indevac]','$_POST[bondir]','$_POST[intcesa]','$_POST[subalim]','$_POST[auxtrans]','$_POST[auxcesa]','$_POST[recnoct]','$_POST[horextdiu]','$_POST[horextnoct]','$_POST[hororddom]','$_POST[horextdiudom]','$_POST[horextnoctdom]','$_POST[cajacomp]','$_POST[icbf]','$_POST[sena]','$_POST[iti]','$_POST[esap]','$_POST[arp]','$_POST[saludemr]','$_POST[saludemp]','$_POST[pensionemr]','$_POST[pensionemp]','$_POST[provcesa]','$_POST[intcesapara]','$_POST[incapacidades]') ";
			if (!mysqli_query($linkbd, $sqlr)) {
				echo "
						<script>
							Swal.fire({
								icon: 'error',
								title: 'Error!',
								text: 'Manejador de errores de la clase BD humparametrosliquida',
								confirmButtonText: 'Continuar',
								confirmButtonColor: '#FF121A',
								timer: 2500
							});
						</script>";
			} else {
				echo "
						<script>
							Swal.fire({
								icon: 'success',
								title: 'Se ha agregado la información a la parametrización de la nomina',
								showConfirmButton: true,
								confirmButtonText: 'Continuar',
								confirmButtonColor: '#01CC42',
								timer: 3500
							});
						</script>";
			}
		}
		?>
	</form>
	<div id="bgventanamodal2">
		<div id="ventanamodal2">
			<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;">
			</IFRAME>
		</div>
	</div>
	</div>
	</div>
</body>

</html>
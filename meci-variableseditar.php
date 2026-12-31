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
if (!checkPermisoLegacy("r", "meci-variables.php")) {
	header("location: index2");
	die();
}
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 - Herramientas MIPG</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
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
			document.location.href = "meci-variableslbusca.php";
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.form2.oculto.value = "1";
					document.form2.submit();
					break;
			}
		}

		function guardar() {
			var pesact = document.form2.tabgroup1.value;
			var varver = 'N';
			var nomgua = '';
			switch (pesact) {
				case "1":
					if (document.getElementById('nombre1').value != "" && document.getElementById('descripcion1').value != "") {
						nomgua = 'Esta Seguro de Modificar la Normativa del Marco Legal';
						varver = 'S';
					}
					break;
				case "2":
					if (document.getElementById('nombre2').value != "" && document.getElementById('descripcion2').value != "") {
						nomgua = 'Esta Seguro de Modificar el Cargo para El Comit\xe9 Coordibador CI';
						varver = 'S';
					}
					break;
				case "3":
					if (document.getElementById('nombre3').value != "" && document.getElementById('descripcion3').value != "") {
						nomgua = 'Esta Seguro de Modificar el Cargo para la Alta Direcci\xf3n';
						varver = 'S';
					}
					break;
				case "4":
					if (document.getElementById('nombre4').value != "" && document.getElementById('descripcion4').value != "") {
						nomgua = 'Esta Seguro de Modificar el Cargo para el Equipo Meci';
						varver = 'S';
					}
					break;
				case "5":
					if (document.getElementById('nombre5').value != "" && document.getElementById('descripcion5').value != "") {
						nomgua = 'Esta Seguro de Modificar la Clase de Protocolos Eticos';
						varver = 'S';
					}
					break;
				case "6":
					if (document.getElementById('nombre6').value != "" && document.getElementById('descripcion6').value != "") {
						nomgua = 'Esta Seguro de Modificar la Categoría de Marco Legal';
						varver = 'S';
					}
					break;
			}
			if (varver == 'S') {
				despliegamodalm('visible', '4', nomgua, '1');
			} else {
				despliegamodalm('visible', '1', 'Falta informaci\xf3n para poder Modificar');
			}
		}

		function iratras() {
			location.href = "meci-variableslbusca.php?id=<?php echo $_GET['id'] ?>&clase=<?php echo $_GET['clase'] ?>";
		}
	</script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'meci']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'meci']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='meci-variables.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='meci-variableslbusca.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('meci-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="iratras()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<form name="form2" method="post" enctype="multipart/form-data">
		<?php
		//*****************************************************************
		if ($_POST['oculto'] == "") {
			$_POST['oculid'] = $_GET['id'];
			$_POST['oculcl'] = $_GET['clase'];
			$_POST['oculto'] = "0";
			switch ($_POST['oculcl']) {
				case 'NML':
					$_POST['tabgroup1'] = 1;
					$_POST['bloqueo1'] = "";
					$_POST['bloqueo2'] = "disabled";
					$_POST['bloqueo3'] = "disabled";
					$_POST['bloqueo4'] = "disabled";
					$_POST['bloqueo5'] = "disabled";
					$_POST['bloqueo6'] = "disabled";
					$sql1 = "SELECT * FROM mecivariables WHERE id='" . $_POST['oculid'] . "'";
					$row1 = ($legacyQueryResult = mysqli_query($linkbd, $sql1)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
					$_POST['nombre1'] = $row1[1];
					$_POST['descripcion1'] = $row1[2];
					break;
				case 'CML':
					$_POST['tabgroup1'] = 6;
					$_POST['bloqueo1'] = "disabled";
					$_POST['bloqueo2'] = "disabled";
					$_POST['bloqueo3'] = "disabled";
					$_POST['bloqueo4'] = "disabled";
					$_POST['bloqueo5'] = "disabled";
					$_POST['bloqueo6'] = "";
					$sql1 = "SELECT * FROM mecivariables WHERE id='" . $_POST['oculid'] . "'";
					$row1 = ($legacyQueryResult = mysqli_query($linkbd, $sql1)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
					$_POST['nombre6'] = $row1[1];
					$_POST['descripcion6'] = $row1[2];
					break;
				case 'CCC':
					$_POST['tabgroup1'] = 2;
					$_POST['bloqueo1'] = "disabled";
					$_POST['bloqueo2'] = "";
					$_POST['bloqueo3'] = "disabled";
					$_POST['bloqueo4'] = "disabled";
					$_POST['bloqueo5'] = "disabled";
					$_POST['bloqueo6'] = "disabled";
					$sql1 = "SELECT * FROM mecivariables WHERE id='" . $_POST['oculid'] . "'";
					$row1 = ($legacyQueryResult = mysqli_query($linkbd, $sql1)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
					$_POST['nombre2'] = $row1[1];
					$_POST['descripcion2'] = $row1[2];
					break;
				case 'CAD':
					$_POST['tabgroup1'] = 3;
					$_POST['bloqueo1'] = "disabled";
					$_POST['bloqueo2'] = "disabled";
					$_POST['bloqueo3'] = "";
					$_POST['bloqueo4'] = "disabled";
					$_POST['bloqueo5'] = "disabled";
					$_POST['bloqueo6'] = "disabled";
					$sql1 = "SELECT * FROM mecivariables WHERE id='" . $_POST['oculid'] . "'";
					$row1 = ($legacyQueryResult = mysqli_query($linkbd, $sql1)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
					$_POST['nombre3'] = $row1[1];
					$_POST['descripcion3'] = $row1[2];
					break;
				case 'CEM':
					$_POST['tabgroup1'] = 4;
					$_POST['bloqueo1'] = "disabled";
					$_POST['bloqueo2'] = "disabled";
					$_POST['bloqueo3'] = "disabled";
					$_POST['bloqueo4'] = "";
					$_POST['bloqueo5'] = "disabled";
					$_POST['bloqueo6'] = "disabled";
					$sql1 = "SELECT * FROM mecivariables WHERE id='" . $_POST['oculid'] . "'";
					$row1 = ($legacyQueryResult = mysqli_query($linkbd, $sql1)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
					$_POST['nombre4'] = $row1[1];
					$_POST['descripcion4'] = $row1[2];
					break;
				case 'CPE':
					$_POST['tabgroup1'] = 5;
					$_POST['bloqueo1'] = "disabled";
					$_POST['bloqueo2'] = "disabled";
					$_POST['bloqueo3'] = "disabled";
					$_POST['bloqueo4'] = "disabled";
					$_POST['bloqueo5'] = "";
					$_POST['bloqueo6'] = "disabled";
					$sql1 = "SELECT * FROM mecivariables WHERE id='" . $_POST['oculid'] . "'";
					$row1 = ($legacyQueryResult = mysqli_query($linkbd, $sql1)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
					$_POST['nombre5'] = $row1[1];
					$_POST['descripcion5'] = $row1[2];
					break;
			}
		}
		//*****************************************************************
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
			case 4:
				$check4 = 'checked';
				break;
			case 5:
				$check5 = 'checked';
				break;
			case 6:
				$check6 = 'checked';
				break;
		}
		//*****************************************************************
		?>
		<div class="tabsmeci" style="height:76.5%; width:99.6%">
			<div class="tab">
				<input type="radio" id="tab-1" name="tabgroup1" value="1" <?php echo $check1; ?> <?php echo $_POST['bloqueo1']; ?>>
				<label for="tab-1">Normativas Marco Legal</label>
				<div class="content" style="overflow:hidden;">
					<table class="inicio ancho">
						<tr>
							<td class="titulos" colspan="8" style="width:100%">Normativas Marco Legal</td>
							<td class="boton02" onclick="location.href='meci-principal.php'">Cerrar</td>
						</tr>
						<tr>
							<td class="saludo1" style="width:8%">Nombre:</td>
							<td style="width:20%">
								<input type="text" name="nombre1" id="nombre1" value="<?php echo $_POST['nombre1']; ?>" style="width:100%">
							</td>
							<td class="saludo1" style="width:8%">Descripci&oacute;n:</td>
							<td>
								<input type="text" name="descripcion1" id="descripcion1" value="<?php echo $_POST['descripcion1']; ?>" style="width:100%">
							</td>
						</tr>
					</table>
				</div>
			</div>
			<div class="tab">
				<input type="radio" id="tab-6" name="tabgroup1" value="6" <?php echo $check6; ?> <?php echo $_POST['bloqueo6']; ?>>
				<label for="tab-6">Categor&iacute;as de Marco Legal</label>
				<div class="content" style="overflow:hidden;">
					<table class="inicio ancho">
						<tr>
							<td class="titulos" colspan="8" style="width:100%">Categor&iacute;as de Marco Legal</td>
							<td class="boton02" onclick="location.href='meci-principal.php'">Cerrar</td>
						</tr>
						<tr>
							<td class="saludo1" style="width:8%">Nombre:</td>
							<td style="width:20%">
								<input type="text" name="nombre6" id="nombre6" value="<?php echo $_POST['nombre6']; ?>" style="width:100%">
							</td>
							<td class="saludo1" style="width:8%">Descripci&oacute;n:</td>
							<td>
								<input type="text" name="descripcion6" id="descripcion6" value="<?php echo $_POST['descripcion6']; ?>" style="width:100%">
							</td>
						</tr>
					</table>
				</div>
			</div>
			<div class="tab">
				<input type="radio" id="tab-2" name="tabgroup1" value="2" <?php echo $check2; ?> <?php echo $_POST['bloqueo2']; ?>>
				<label for="tab-2">Cargos Comit&eacute; Coordinador CI</label>
				<div class="content" style="overflow:hidden;">
					<table class="inicio ancho">
						<tr>
							<td class="titulos" colspan="8" style="width:100%">Cargos Comit&eacute; Coordinador CI</td>
							<td class="boton02" onclick="location.href='meci-principal.php'">Cerrar</td>
						</tr>
						<tr>
							<td class="saludo1" style="width:8%">Nombre:</td>
							<td style="width:20%">
								<input type="text" name="nombre2" id="nombre2" value="<?php echo $_POST['nombre2']; ?>" style="width:100%">
							</td>
							<td class="saludo1" style="width:8%">Descripci&oacute;n:</td>
							<td>
								<input type="text" name="descripcion2" id="descripcion2" value="<?php echo $_POST['descripcion2']; ?>" style="width:100%">
							</td>
						</tr>
					</table>
				</div>
			</div>
			<div class="tab">
				<input type="radio" id="tab-3" name="tabgroup1" value="3" <?php echo $check3; ?> <?php echo $_POST['bloqueo3']; ?>>
				<label for="tab-3">Cargos Alta Direcci&oacute;n</label>
				<div class="content" style="overflow:hidden;">
					<table class="inicio ancho">
						<tr>
							<td class="titulos" colspan="8" style="width:100%">Cargos Alta Direcci&oacute;n</td>
							<td class="boton02" onclick="location.href='meci-principal.php'">Cerrar</td>
						</tr>
						<tr>
							<td class="saludo1" style="width:8%">Nombre:</td>
							<td style="width:20%">
								<input type="text" name="nombre3" id="nombre3" value="<?php echo $_POST['nombre3']; ?>" style="width:100%">
							</td>
							<td class="saludo1" style="width:8%">Descripci&oacute;n:</td>
							<td>
								<input type="text" name="descripcion3" id="descripcion3" value="<?php echo $_POST['descripcion3']; ?>" style="width:100%">
							</td>
						</tr>
					</table>
				</div>
			</div>
			<div class="tab">
				<input type="radio" id="tab-4" name="tabgroup1" value="4" <?php echo $check4; ?> <?php echo $_POST['bloqueo4']; ?>>
				<label for="tab-4">Cargos Equipo Meci</label>
				<div class="content" style="overflow:hidden;">
					<table class="inicio ancho">
						<tr>
							<td class="titulos" colspan="8" style="width:100%">Cargos Equipo Meci/td>
							<td class="boton02" onclick="location.href='meci-principal.php'">Cerrar</td>
						</tr>
						<tr>
							<td class="saludo1" style="width:8%">Nombre:</td>
							<td style="width:20%">
								<input type="text" name="nombre4" id="nombre4" value="<?php echo $_POST['nombre4']; ?>" style="width:100%">
							</td>
							<td class="saludo1" style="width:8%">Descripci&oacute;n:</td>
							<td>
								<input type="text" name="descripcion4" id="descripcion4" value="<?php echo $_POST['descripcion4']; ?>" style="width:100%">
							</td>
						</tr>
					</table>
				</div>
			</div>
			<div class="tab">
				<input type="radio" id="tab-5" name="tabgroup1" value="5" <?php echo $check5; ?> <?php echo $_POST['bloqueo5']; ?>>
				<label for="tab-5">Clases Protocolos Eticos</label>
				<div class="content" style="overflow:hidden;">
					<table class="inicio ancho">
						<tr>
							<td class="titulos" colspan="8" style="width:100%">Clases Protocolos Eticos</td>
							<td class="boton02" onclick="location.href='meci-principal.php'">Cerrar</td>
						</tr>
						<tr>
							<td class="saludo1" style="width:8%">Nombre:</td>
							<td style="width:20%">
								<input type="text" name="nombre5" id="nombre5" value="<?php echo $_POST['nombre5']; ?>" style="width:100%">
							</td>
							<td class="saludo1" style="width:8%">Descripci&oacute;n:</td>
							<td>
								<input type="text" name="descripcion5" id="descripcion5" value="<?php echo $_POST['descripcion5']; ?>" style="width:100%">
							</td>
						</tr>
					</table>
				</div>
			</div>
		</div>
		<?php
		//********guardar
		if ($_POST['oculto'] == "1") {
			switch ($_POST['tabgroup1']) {
				case 1: //************************************************
					$sqln = "UPDATE mecivariables SET nombre='" . $_POST['nombre1'] . "',descripcion='" . $_POST['descripcion1'] . "' WHERE id='" . $_POST['oculid'] . "'";
					$conmensaje = "Se modifico con exito la Normativa del Marco Legal";
					mysqli_query($linkbd, $sqln);
					break;
				case 2: //************************************************
					$sqln = "UPDATE mecivariables SET nombre='" . $_POST['nombre2'] . "',descripcion='" . $_POST['descripcion2'] . "' WHERE id='" . $_POST['oculid'] . "'";
					$conmensaje = "Se modifico con exito el Cargo para El Comit� Coordinador CI";
					mysqli_query($linkbd, $sqln);
					break;
				case 3: //************************************************
					$sqln = "UPDATE mecivariables SET nombre='" . $_POST['nombre3'] . "',descripcion='" . $_POST['descripcion3'] . "' WHERE id='" . $_POST['oculid'] . "'";
					$conmensaje = "Se modifico con exito el Cargo para la Alta Direcci�n";
					mysqli_query($linkbd, $sqln);
					break;
				case 4: //************************************************
					$sqln = "UPDATE mecivariables SET nombre='" . $_POST['nombre4'] . "',descripcion='" . $_POST['descripcion4'] . "' WHERE id='" . $_POST['oculid'] . "'";
					$conmensaje = "Se modifico con exito el Cargos para el Equipo Meci";
					mysqli_query($linkbd, $sqln);
					break;
				case 5: //************************************************
					$sqln = "UPDATE mecivariables SET nombre='" . $_POST['nombre5'] . "',descripcion='" . $_POST['descripcion5'] . "' WHERE id='" . $_POST['oculid'] . "'";
					$conmensaje = "Se modifico con exito La Clase de Protocolos Eticos";
					mysqli_query($linkbd, $sqln);
					break;
				case 6: //************************************************
					$sqln = "UPDATE mecivariables SET nombre='" . $_POST['nombre6'] . "',descripcion='" . $_POST['descripcion6'] . "' WHERE id='" . $_POST['oculid'] . "'";
					$conmensaje = "Se modifico con exito la Categoría del Marco Legal";
					mysqli_query($linkbd, $sqln);
					break;
			}
		?><script>
				despliegamodalm('visible', '1', '<?php echo $conmensaje; ?>');
			</script><?php
						$_POST['oculto'] = "0";
					}
						?>
		<input type="hidden" name="oculto" id="oculto" value="<?php echo $_POST['oculto']; ?>">
		<input type="hidden" name="bloqueo1" id="bloqueo1" value="<?php echo $_POST['bloqueo1']; ?>">
		<input type="hidden" name="bloqueo2" id="bloqueo2" value="<?php echo $_POST['bloqueo2']; ?>">
		<input type="hidden" name="bloqueo3" id="bloqueo3" value="<?php echo $_POST['bloqueo3']; ?>">
		<input type="hidden" name="bloqueo4" id="bloqueo4" value="<?php echo $_POST['bloqueo4']; ?>">
		<input type="hidden" name="bloqueo5" id="bloqueo5" value="<?php echo $_POST['bloqueo5']; ?>">
		<input type="hidden" name="bloqueo6" id="bloqueo6" value="<?php echo $_POST['bloqueo6']; ?>">
		<input type="hidden" name="oculcl" id="oculcl" value="<?php echo $_POST['oculcl']; ?>">
		<input type="hidden" name="oculid" id="oculid" value="<?php echo $_POST['oculid']; ?>">
	</form>

	</div>
	</div>
</body>

</html>
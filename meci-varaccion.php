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
if (!checkPermisoLegacy("w", "meci-buscavaraccion.php")) {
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
	<title>IDEAL 10 - Parametrización</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function guardar() {
			var validacion01 = document.getElementById('codigo').value;
			var validacion02 = document.getElementById('nombre').value;
			if (validacion01.trim() != '' && validacion02.trim() != '') {
				despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
			} else {
				despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
				document.form2.nombre.focus();
				document.form2.nombre.select();
			}
		}

		function agregardetalle() {
			validacion01 = document.getElementById('nombredet').value
			validacion02 = document.getElementById('iddet').value
			if (validacion01.trim() != '' && validacion02.trim() != '') {
				document.form2.agregadet.value = "1";
				document.form2.submit();
			} else {
				despliegamodalm('visible', '2', 'Falta informaci�n para poder Agregar Detalle de Modalidad');
			}
		}

		function eliminar(variable) {
			document.getElementById('elimina').value = variable;
			despliegamodalm('visible', '4', 'Esta Seguro de Eliminar el Detalle de Modalidad', '2');
		}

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
			document.location.href = "meci-editavaraccion.php?idproceso=" + document.getElementById('codigo').value;
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.form2.oculto.value = "2";
					document.form2.submit();
					break;
				case "2":
					document.form2.oculto.value = "3";
					document.form2.submit();
					break;
			}
		}
	</script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'para']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'para']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='meci-varaccion.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='meci-buscavaraccion.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('para-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
	<form name="form2" method="post">
		<?php if ($_POST['oculto'] == "") {
			$_POST['codigo'] = selconsecutivo('calvaraccion', 'id');
		} ?>
		<table class="inicio ancho">
			<tr>
				<td class="titulos" colspan="6" width='100%'>Crear Variable Plan Acción</td>
				<td class="boton02" onclick="location.href='meci-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td class="saludo1" style="width:1.5cm">Código:</td>
				<td style="width:7%;"><input type="text" name="codigo" id="codigo" value="<?php echo $_POST['codigo'] ?>" style="width:60%" /></td>
				<td class="saludo1" style="width:1.5cm">Nombre:</td>
				<td style="width:35%;"><input type="text" name="nombre" id="nombre" value="<?php echo $_POST['nombre'] ?>" style="width:90%;" /></td>
				<td class="saludo1" style="width:1.5cm">Estado:</td>
				<td>
					<select name="estado" id="estado" onKeyUp="return tabular(event,this)">
						<option value="S" <?php if ($_POST['estado'] == 'S') echo "SELECTED"; ?>>Activo</option>
						<option value="N" <?php if ($_POST['estado'] == 'N') echo "SELECTED"; ?>>Inactivo</option>
					</select>
				</td>
			</tr>
		</table>
		<table class="inicio ancho">
			<tr>
				<td class="titulos" colspan="6">Agregar Detalles Variable Plan Acción</td>
			</tr>
			<tr>
				<td class="saludo1" style="width:1.5cm">Id:</td>
				<td style="width:7%;"><input type="text" name="iddet" id="iddet" value="<?php echo $_POST['iddet']; ?>" style="width:60%"></td>
				<td class="saludo1" style="width:1.5cm">Nombre:</td>
				<td style="width:35%;"><input type="text" name="nombredet" id="nombredet" value="<?php echo $_POST['nombredet']; ?>" style="width:90%;"></td>
				<td class="saludo1" style="width:4.6cm">Archivo Adjunto Obligatorio:</td>
				<td>
					<select name="adjuntodet" id="adjuntodet" onKeyUp="return tabular(event,this)">
						<option value="N" <?php if ($_POST['adjuntodet'] == 'N') echo "SELECTED"; ?>>NO</option>
						<option value="S" <?php if ($_POST['adjuntodet'] == 'S') echo "SELECTED"; ?>>SI</option>
					</select>&nbsp;
					<em class="botonflecha" name="agregar" id="agregar" onClick="agregardetalle()">Agregar</em>
				</td>
			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="1" />
		<input type="hidden" name="agregadet" id="agregadet" value="0" />
		<input type="hidden" name="contdet" id="contdet" value="<?php echo $_POST['contdet']; ?>">
		<input type='hidden' name='elimina' id='elimina' value="<?php echo $_POST['elimina']; ?>">
		<div class="subpantalla" style="height:59.5%; width:99.6%; overflow-x:hidden;">
			<table class="inicio">
				<tr>
					<td class="titulos" colspan="4">Detalle Variables Plan de Acción</td>
				</tr>
				<tr class="centrartext">
					<td class="titulos2">No</td>
					<td class="titulos2">Nombre Variable</td>
					<td class="titulos2">Archivo Adjunto Obligatorio</td>
					<td class="titulos2">Eliminar</td>
				</tr>
				<?php
				if ($_POST['oculto'] == '3') {
					$posi = $_POST['elimina'];
					unset($_POST['dids'][$posi]);
					unset($_POST['dnvars'][$posi]);
					unset($_POST['dadjs'][$posi]);
					$_POST['dids'] = is_array($_POST['dids']) ? array_values($_POST['dids']) : null;
					$_POST['dnvars'] = is_array($_POST['dnvars']) ? array_values($_POST['dnvars']) : null;
					$_POST['dadjs'] = is_array($_POST['dadjs']) ? array_values($_POST['dadjs']) : null;
					$_POST['elimina'] = '';
				}
				if ($_POST['agregadet'] == '1') {
					$_POST['dids'][] = $_POST['iddet'];
					$_POST['dnvars'][] = $_POST['nombredet'];
					$_POST['dadjs'][] = $_POST['adjuntodet'];
					echo "
							<script>
								document.getElementById('agregadet').value='0';
								document.form2.iddet.value='';
								document.form2.nombredet.value='';
								document.form2.iddet.focus';
							</script>";
				}
				$iter = 'saludo1a';
				$iter2 = 'saludo2';
				for ($x = 0; $x < count((array) $_POST['dnvars']); $x++) {
					echo "
							<tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor; this.style.backgroundColor='#a4f4cf';\" onMouseOut=\"this.style.backgroundColor=anterior\">
								<td style='width:5%;'><input class='inpnovisibles centrartext' name='dids[]' value='" . $_POST['dids'][$x] . "' type='text' style='width:100%;text-transform:uppercase' readonly></td>
								<td><input class='inpnovisibles' name='dnvars[]' value='" . $_POST['dnvars'][$x] . "' type='text' style='width:100%;text-transform:uppercase' readonly></td>
								<td style='width:14%;'><input class='inpnovisibles centrartext' name='dadjs[]' value='" . $_POST['dadjs'][$x] . "' type='text' style='width:100%;text-transform:uppercase' readonly></td>
								<td class='centrartext' style='width:5%;'><a href='#' onclick='eliminar($x)'><img src='imagenes/del.png'></a></td>
							</tr>";
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
				}
				?>
			</table>
		</div>
		<?php
		if ($_POST['oculto'] == "2") {
			$mxa = selconsecutivo('calvaraccion', 'id');
			$sqlr = "insert into calvaraccion (id,nombre,estado) values ('$mxa','$_POST[nombre]','$_POST[estado]')";
			if (!mysqli_query($linkbd, $sqlr)) {
				echo "<script>despliegamodalm('visible','2','ERROR EN LA CREACION DE LA VARIABLE DEL PLAN DE ACCION');document.form2.nombre.focus();</script>";
			} else {
				for ($x = 0; $x < count((array) $_POST['dnvars']); $x++) {
					$sqlr = "insert into calvaraccion_det (id_varaccion, nombre,id_det, adjunto,estado) values ($mxa, '" . $_POST['dnvars'][$x] . "','" . $_POST['dids'][$x] . "','" . $_POST['dadjs'][$x] . "','S') ";
					mysqli_query($linkbd, $sqlr);
				}
				echo "
						<script>
							document.getElementById('codigo').value=$mxa;
							despliegamodalm('visible','1','Se han almacenado la Variable del Plan de Acción con Exito');
						</script>";
			}
		}
		?>
	</form>
	</div>
	</div>
</body>

</html>
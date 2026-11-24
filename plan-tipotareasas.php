<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=iso-8859-1");
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
if (!checkPermisoLegacy("w", "plan-tipotareabuscar.php")) {
	header("location: index2");
	die();
}
//error_reporting(E_ALL);
//ini_set('display_errors', '1');
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-type" content="text/html; charset=iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 SAS - Parametrización</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type='text/javascript' src="JQuery/jquery-2.1.4.min.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
	<script type="text/javascript" src="node_modules/jquery.alphanum/jquery.alphanum.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
	<script>
		function guardar() {
			var validacion01 = document.getElementById('granombre').value;
			var validacion02 = document.getElementById('gradescr').value;
			var validacion03 = document.getElementById('gratiempo').value;
			if (validacion01.trim() != '' && validacion02.trim() != '' && validacion03.trim() != '') {
				despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
			} else {
				despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
				document.form2.nombre.focus();
				document.form2.nombre.select();
			}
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
			document.location.href = "plan-tipotareasas.php";
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.form2.oculto.value = "2";
					document.form2.submit();
					break;
			}
		}

		function valrrespuesta() {
			if (document.getElementById('rrespuesta').value != 'S') {
				document.getElementById('gratiempo').value = 0;
				document.getElementById('vrespuesta').value = "readonly";
			} else {
				document.getElementById('vrespuesta').value = "";
			}
			document.form2.submit();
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
		<div class="d-flex"><button type="button" onclick="location.href='plan-tipotareasas.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
			<span>Nuevo</span>
			<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
				<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
			</svg>
		</button><button type="button" onclick="guardar();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
			<span>Guardar</span>
			<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
				<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
			</svg>
		</button><button type="button" onclick="location.href='plan-tipotareabuscar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
			<span>Buscar</span>
			<svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
				<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
			</svg>
		</button><button type="button" onclick="window.open('para-principal');" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
			<span>Nueva ventana</span>
			<svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
				<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
			</svg>
		</button></div>
		<?php getTemplateLegacy('legacyMenuSearch'); ?>
	</div>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;"></IFRAME>
		</div>
	</div>
	<form name="form2" method="post" action="">
		<?php if (@$_POST['oculto'] == "") {
			$_POST['tipopqr'] = 'N';
		} ?>
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="9">:: Ingresar Tipo de Tareas</td>
				<td class="cerrar" style="width:7%" onClick="location.href='plan-principal.php'">&nbsp;Cerrar</td>
			</tr>
			<tr>
				<td class="saludo1" style="width:2.5cm">:&middot; Nombre:</td>
				<td style="width:40%"><input type="text" name="granombre" id="granombre" style="width:100%" value="<?php echo @$_POST['granombre']; ?>"></td>
				<td class="saludo1" style="width:4cm">:&middot; Requiere Respuesta:</td>
				<td style="width:7%">
					<select name="rrespuesta" id="rrespuesta" style="width:100%" onChange="valrrespuesta()">
						<option value="S" <?php if (@$_POST['rrespuesta'] == "S") {
												echo "SELECTED ";
											} ?>>SI</option>
						<option value="N" <?php if (@$_POST['rrespuesta'] == "N") {
												echo "SELECTED ";
											} ?>>NO</option>
					</select>
					<input type="hidden" id="vrespuesta" name="vrespuesta" value="<?php echo $_POST['vrespuesta']; ?>" />
				</td>
				<td class="saludo1" style="width:4cm">:&middot; Tiempo de Respuesta:</td>
				<td><input type="text" name="gratiempo" id="gratiempo" style="width:100%" value="<?php echo @$_POST['gratiempo']; ?>" title="D�as" <?php echo @$_POST['vrespuesta']; ?> /></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:2.5cm">:&middot; Descripci&oacute;n:</td>
				<td style="width:40%"><input type="text" name="gradescr" id="gradescr" style="width:100%" value="<?php echo @$_POST['gradescr']; ?>"></td>
				<td class="saludo1">:&middot; Tipo de D&iacute;as:</td>
				<td>
					<select name="tipcal" id="tipcal" style="width:100%">
						<option value="N" <?php if (@$_POST['tipcal'] == "N") {
												echo "SELECTED ";
											} ?>>....</option>
						<?php
						if (@$_POST['vrespuesta'] == "") {
							echo "<option value='H' ";
							if (@$_POST['tipcal'] == "H") {
								echo "SELECTED ";
							}
							echo ">Habiles</option>";
							echo "<option value='C' ";
							if (@$_POST['tipcal'] == "C") {
								echo "SELECTED ";
							}
							echo ">Calendario</option>";
						}
						?>
					</select>
				</td>
				<td class="saludo1" style="width:4cm">:&middot; Requiere Adjunto:</td>
				<td>
					<select name="readjunto" id="readjunto" style="width:100%">
						<option value="S" <?php if (@$_POST['readjunto'] == "S") {
												echo "SELECTED ";
											} ?>>SI</option>
						<option value="N" <?php if (@$_POST['readjunto'] == "N") {
												echo "SELECTED ";
											} ?>>NO</option>
					</select>
				</td>
			</tr>
			<tr>
				<td class="saludo1">:&middot; Tipo PQR:</td>
				<td>
					<select name="tipopqr" id="tipopqr">
						<option value="N" <?php if (@$_POST['tipopqr'] == "N") {
												echo "SELECTED ";
											} ?>>N - Ninguno</option>
						<option value="P" <?php if (@$_POST['tipopqr'] == "P") {
												echo "SELECTED ";
											} ?>>P - Petici&oacute;n</option>
						<option value="Q" <?php if (@$_POST['tipopqr'] == "Q") {
												echo "SELECTED ";
											} ?>>Q - Queja</option>
						<option value="R" <?php if (@$_POST['tipopqr'] == "R") {
												echo "SELECTED ";
											} ?>>R - Reclamo</option>
						<option value="S" <?php if (@$_POST['tipopqr'] == "S") {
												echo "SELECTED ";
											} ?>>S - Sugerencia</option>
						<option value="D" <?php if (@$_POST['tipopqr'] == "D") {
												echo "SELECTED ";
											} ?>>D - Denuncia</option>
						<option value="F" <?php if (@$_POST['tipopqr'] == "F") {
												echo "SELECTED ";
											} ?>>F - Felicitaci&oacute;n</option>
					</select>
				</td>
			</tr>
		</table>
		<input type="hidden" id="oculto" name="oculto" value="1">
		<?php
		if (@$_POST['oculto'] == "2") {
			$mxa = selconsecutivo('plantiporadicacion', 'codigo');
			$sqlr = "INSERT INTO plantiporadicacion (codigo,nombre,descripcion,dias,tdias,slectura,adjunto,estado,radotar,clasificacion) VALUES ('$mxa','" . $_POST['granombre'] . "','" . $_POST['gradescr'] . "','" . $_POST['gratiempo'] . "','" . $_POST['tipcal'] . "', '" . $_POST['rrespuesta'] . "','" . $_POST['readjunto'] . "','S','TA', '" . $_POST['tipopqr'] . "')";
			if (!mysqli_query($linkbd, $sqlr)) {
				echo "<script>despliegamodalm('visible','2','Error no se almaceno El Tipo de Tarea');</script>";
			} else {
				echo "<script>despliegamodalm('visible','1','Se ha almacenado con Exito El Tipo de Tarea');</script>";
			}
		}
		?>
		<script type="text/javascript">
			$('#granombre, #gradescr').alphanum({
				allow: ''
			});
		</script>
		<script type="text/javascript">
			$('#gratiempo').numeric({
				allowThouSep: false,
				allowDecSep: false,
				allowMinus: false
			});
		</script>
	</form>
	</div>
	</div>
</body>

</html>
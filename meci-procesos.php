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
if (!checkPermisoLegacy("w", "meci-buscaprocesos.php")) {
	header("location: index2");
	die();
}
// AMS owns the processes once they are handed over: nothing is written here.
if ((new \Modules\Mipg\Procesos\ProcesoRepository($linkbd))->isHandedOver()) {
	header("location: ams-mipg/processes");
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
			var validacion01 = document.getElementById('nombre').value;
			var validacion02 = document.getElementById('prefijo').value;
			if (document.getElementById('codigo').value != '' && validacion01.trim() != '' && validacion02.trim() != '' && document.getElementById('clasificacion').value != "") {
				despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
			} else {
				despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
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
			document.location.href = "meci-buscaprocesos.php";
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.getElementById('oculto').value = "2";
					document.form2.submit();
					break;
			}
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'para']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'para']); ?>

	<span id="todastablas2"></span>
	<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
		<div class="d-flex"><button type="button" onclick="location.href='meci-procesos'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
			<span>Nuevo</span>
			<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
				<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
			</svg>
		</button><button type="button" onclick="guardar();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
			<span>Guardar</span>
			<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
				<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
			</svg>
		</button><button type="button" onclick="location.href='meci-buscaprocesos.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
			<span>Buscar</span>
			<svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
				<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
			</svg>
		</button><button type="button" onclick="mypop=window.open('para-principal','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
			<span>Nueva ventana</span>
			<svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
				<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
			</svg>
		</button><button type="button" onclick="mypop=window.open('/financiero/meci-procesos.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
			<span class="group-hover:text-white">Duplicar pantalla</span>
			<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
				<path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path>
			</svg>
		</button></div>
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
			$_POST['codigo'] = selconsecutivo('calprocesos', 'id');
		} ?>
		<table class="inicio ancho">
			<tr>
				<td class="titulos" colspan="6" width="100%">Crear Procesos</td>
				<td class="boton02" onclick="location.href='meci-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td class="saludo1" style="width:2cm;">Código:</td>
				<td style="width:10%;"><input type="text" name="codigo" id="codigo" value="<?php echo $_POST['codigo'] ?>" style="width:100%;" readonly /></td>
				<td class="saludo1" style="width:2cm;">Nombre:</td>
				<td colspan="3"><input type="text" name="nombre" id="nombre" value="<?php echo $_POST['nombre'] ?>" style="width:100%;" /></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:2cm;">Prefijo:</td>
				<td><input type="text" name="prefijo" id="prefijo" value="<?php echo $_POST['prefijo'] ?>" maxlength="3" style="width:100%;" /></td>
				<td class="saludo1" style="width:2cm;">Clasificación:</td>
				<td style="width:20%;">
					<select name="clasificacion" id="clasificacion" style="width:100%;">
						<option value="">Seleccione...</option>
						<?php
						$sqlr = "SELECT * FROM dominios WHERE nombre_dominio='PROCESOS_CALIDAD' ";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($_POST['clasificacion'] == $row[1]) {
								echo "<option value='$row[1]' SELECTED>$row[0] ($row[4]) - $row[2] </option>";
							} else {
								echo "<option value='$row[1]'>$row[0] ($row[4]) - $row[2] </option>";
							}
						}
						?>
					</select>
				</td>

				<td class="saludo1" style="width:2cm;">Estado:</td>
				<td>
					<select name="estado" id="estado" onKeyUp="return tabular(event,this)">
						<option value="S" <?php if ($_POST['estado'] == 'S') echo "SELECTED"; ?>>Activo</option>
						<option value="N" <?php if ($_POST['estado'] == 'N') echo "SELECTED"; ?>>Inactivo</option>
					</select>
				</td>
			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="1" />
		<?php
		if ($_POST['oculto'] == "2") {
			$mxa = selconsecutivo('calprocesos', 'id');
			$sqlr = "INSERT INTO calprocesos (id,nombre,clasificacion,prefijo,estado) VALUES ('$mxa','$_POST[nombre]','$_POST[clasificacion]', '$_POST[prefijo]','$_POST[estado]') ";
			if (!mysqli_query($linkbd, $sqlr)) {
				echo "<script>despliegamodalm('visible','2',''Error no se almaceno');</script>";
			} else {
				echo "<script>despliegamodalm('visible','1','El Proceso se guardo con exito');</script>";
			}
		}
		?>
	</form>
	</div>
	</div>
</body>

</html>
<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
titlepag();
if (!checkPermisoLegacy("w", "inve-buscaunidadmedida.php")) {
	header("location: index2");
	die();
}
//**niveles menu: Administracion (0) - Consultas (1) - Herramientas (2) - Reportes (3)
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 - Almacen</title>
	<script>
		//**************FUNCIONES*********
		function despliegamodalm(_valor, _tip, mensa, pregunta) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
				if (document.getElementById('valfocus').value == "2") {
					document.getElementById('valfocus').value = '1';
					document.getElementById('documento').focus();
					document.getElementById('documento').select();
				}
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
					document.form2.oculto.value = "2";
					document.form2.submit();
					break;
			}
		}
		//************* guardar ************
		function guardar() {
			var validacion00 = document.getElementById('sigla').value;
			var validacion01 = document.getElementById('nombre').value;
			if ((validacion00.trim() != '') && (validacion01.trim() != '')) {
				despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
			} else {
				document.form2.nombre.focus();
				despliegamodalm('visible', '2', 'Faltan Datos para Completar el Registro');
			}
		}
	</script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />

</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'inve']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'inve']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='inve-unidadmedida.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='inve-buscaunidadmedida.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('inve-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	</td>
	</tr>
	<tr>
		<td colspan="3" class="tablaprin" align="center">

			<div id="bgventanamodalm" class="bgventanamodalm">
				<div id="ventanamodalm" class="ventanamodalm">
					<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
					</IFRAME>
				</div>
			</div>
			<form name="form2" method="post" action="inve-unidadmedida.php">
				<?php
				$sqlr = "select MAX(RIGHT(valor_inicial,2)) from dominios where nombre_dominio='unidad_medida' order by valor_inicial Desc";
				$res = mysqli_query($linkbd, $sqlr);
				if (($res instanceof \mysqli_result ? mysqli_num_rows($res) : null) != 0) {
					$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
					$_POST['codigo'] = $row[0] + 1;
					if (strlen($_POST['codigo']) == 1) {
						$_POST['codigo'] = '0' . $_POST['codigo'];
					}
				} else {
					$_POST['codigo'] = '01';
				}
				?>
				<table class="inicio" align="center">
					<tr>
						<td class="titulos" colspan="8">.: Agregar Unidades de Medida</td>
						<td class="cerrar"><a href="inve-principal.php">Cerrar</a></td>
					</tr>
					<tr>
						<td class="saludo1">.: Codigo:</td>
						<td>
							<input id="codigo" name="codigo" type="text" value="<?php echo $_POST['codigo'] ?>" maxlength="2" size="2" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)">
						</td>
						<td class="saludo1">.: Unidad de Medida:</td>
						<td>
							<input id="nombre" name="nombre" type="text" value="<?php echo $_POST['nombre'] ?>" size="80" onKeyUp="return tabular(event,this)">
						</td>
						<td class="saludo1">.: Sigla:</td>
						<td>
							<input id="sigla" name="sigla" type="text" value="<?php echo $_POST['sigla'] ?>" size="10" onKeyUp="return tabular(event,this)" style="text-transform:uppercase;">
						</td>
						<td class="saludo1">.: Activo:</td>
						<td>
							<select name="estado" id="estado">
								<option value="S" selected>SI</option>
								<option value="N">NO</option>
							</select>
							<input name="oculto" type="hidden" value="1">
						</td>
					</tr>
					<tr>
						<td></td>
					</tr>
				</table>
				<?php
				$oculto = $_POST['oculto'];
				if (\App\LegacyNumber::of($_POST['oculto']) == 2) {

					if ($_POST['nombre'] != "") {
						$nr = "1";
						$sqlb = "SELECT * FROM dominios WHERE (descripcion_valor='" . ($_POST['nombre']) . "' OR valor_final='" . ($_POST['sigla']) . "') AND nombre_dominio='unidad_medida'";
						$resb = mysqli_query($linkbd, $sqlb);
						if (($resb instanceof \mysqli_result ? mysqli_num_rows($resb) : null) != 0) {
							echo "<script>despliegamodalm('visible','2','El Nombre de la Unidad de Medida y/o Sigla YA Existen');</script>";
						} else {
							$sqlr = "INSERT INTO dominios (valor_inicial, descripcion_valor, valor_final, tipo, nombre_dominio) VALUES ('" . $_POST['codigo'] . "','" . ($_POST['nombre']) . "','" . ($_POST['sigla']) . "','" . ($_POST['estado']) . "', 'unidad_medida')";
							if (!mysqli_query($linkbd, $sqlr)) {
								echo "<script>despliegamodalm('visible','2','Error no se almaceno');</script>";
							} else {
								echo "<script>despliegamodalm('visible','1','Se ha almacenado la Unidad de Medida con Exito');</script>";
							}
						}
					}
				}
				?>
		</td>
	</tr>
	<tr>
		<td></td>
	</tr>
	</table>
	</form>
	</div>
	</div>
</body>

</html>
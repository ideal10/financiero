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
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
error_reporting(E_ALL);
ini_set('display_errors', '1');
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
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<style>
		.onoffswitch {
			position: relative;
			width: 71px;
			-webkit-user-select: none;
			-moz-user-select: none;
			-ms-user-select: none;
		}

		.onoffswitch-checkbox {
			display: none;
		}

		.onoffswitch-label {
			display: block;
			overflow: hidden;
			cursor: pointer;
			border: 2px solid #DDE6E2;
			border-radius: 20px;
		}

		.onoffswitch-inner {
			display: block;
			width: 200%;
			margin-left: -100%;
			transition: margin 0.3s ease-in 0s;
		}

		.onoffswitch-inner:before,
		.onoffswitch-inner:after {
			display: block;
			float: left;
			width: 50%;
			height: 23px;
			padding: 0;
			line-height: 23px;
			font-size: 14px;
			color: white;
			font-family: Trebuchet, Arial, sans-serif;
			font-weight: bold;
			box-sizing: border-box;
		}

		.onoffswitch-inner:before {
			content: "SI";
			padding-left: 10px;
			background-color: #6EC89B;
			color: #FFFFFF;
		}

		.onoffswitch-inner:after {
			content: "NO";
			padding-right: 10px;
			background-color: #EEEEEE;
			color: #999999;
			text-align: right;
		}

		.onoffswitch-switch {
			display: block;
			width: 17px;
			margin: 3px;
			background: #FFFFFF;
			position: absolute;
			top: 0;
			bottom: 0;
			right: 44px;
			border: 2px solid #DDE6E2;
			border-radius: 20px;
			transition: all 0.3s ease-in 0s;
		}

		.onoffswitch-checkbox:checked+.onoffswitch-label .onoffswitch-inner {
			margin-left: 0;
		}

		.onoffswitch-checkbox:checked+.onoffswitch-label .onoffswitch-switch {
			right: 0px;
		}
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

		function funcionmensaje() {
			var idban = document.getElementById('codban').value;
			document.location.href = "serv-medidoreseditar.php?idban=" + idban;
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.form2.oculto.value = '2';
					document.form2.submit();
					break;
			}
		}

		function guardar() {
			var validacion01 = document.getElementById('codban').value;
			var validacion02 = document.getElementById('nomban').value;
			if (validacion01.trim() != '' && validacion02.trim()) {
				despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
			} else {
				despliegamodalm('visible', '2', 'Falta informaci�n para crear el Medidor');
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
			<button type="button" onClick="location.href='serv-medidores.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="location.href='serv-medidoresbuscar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="<?php echo paginasnuevas("serv"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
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
			$_POST['codid'] = selconsecutivo('srvclientes', 'id');
			$_POST['codban'] = str_pad($_POST['codid'], 10, "0", STR_PAD_LEFT);
			$sqlr = "SELECT depto,mnpio FROM configbasica";
			$resp = mysqli_query($linkbd, $sqlr);
			while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
				$_POST['dpto'] = $row[0];
				$_POST['mnpio'] = $row[1];
			}
		}
		?>
		<table class="inicio ancho">
			<tr>
				<td class="titulos" colspan="9">.: Ingresar Cliente</td>
				<td class="cerrar" style="width:7%" onClick="location.href='serv-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td class="tamano01" style="width:2cm;">id:</td>
				<td style="width:10%;"><input type="text" name="codid" id="codid" onKeyUp="return tabular(event,this)" value="<?php echo @$_POST['codid']; ?>" style="width:100%;height:30px;" readonly /></td>
				<td class="tamano01" style="width:3cm;">C&oacute;digo:</td>
				<td style="width:15%;"><input type="text" name="codban" id="codban" onKeyUp="return tabular(event,this)" value="<?php echo @$_POST['codban']; ?>" style="width:100%;height:30px;" /></td>
				<td class="tamano01" style="width:3cm;">Fecha:</td>
				<td style="width:15%;"><input type="text" name="fecha" value="<?php echo @$_POST['fecha'] ?>" maxlength="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="width:80%;">&nbsp;<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971545');" title="Calendario" class="icobut" /></td>
				<td style="width:3cm;"></td>
				<td></td>
			</tr>
			<tr>
				<td class="saludo1">.: Tercero:</td>
				<td style="width:15%;"><input type="text" name="tercero" id="tercero" onKeyUp="return tabular(event,this)" onBlur="buscar('1')" value="<?php echo @$_POST['tercero'] ?>" style="width:80%">&nbsp;<img class="icobut" src="imagenes/find02.png" title="Listado Terceros" onClick="despliegamodal2('visible','1');" /></td>
				<td style="width:50%;" colspan="4"><input type="text" name="ntercero" id="ntercero" value="<?php echo @$_POST['ntercero'] ?>" style="width:100%" readonly></td>
			</tr>
			<tr>
				<td class="tamano01" style="width:2cm;">Dpto: </td>
				<td>
					<select name="dpto" id="dpto" onChange="document.form2.submit();" style="width:100%;">
						<option value="-1">:::: Seleccione Departamento :::</option>
						<?php
						$sqlr = "SELECT * FROM danedpto ORDER BY nombredpto";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($_POST['dpto'] == $row[1]) {
								echo "<option value='$row[1]' SELECTED>$row[2]</option>";
							} else {
								echo "<option value='$row[1]'>$row[2]</option>";
							}
						}
						?>
					</select>
				</td>
				<td class="tamano01" style="width:3cm;">Municipio:</td>
				<td>
					<select name="mnpio" id="mnpio" onChange="document.form2.submit();" style="width:100%">
						<option value="-1">:::: Seleccione Municipio ::::</option>
						<?php
						$sqlr = "SELECT * FROM danemnpio WHERE  danedpto='" . $_POST['dpto'] . "' ORDER BY nom_mnpio";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($_POST['mnpio'] == $row[2]) {
								echo "<option value='$row[2]' SELECTED>$row[3]</option>";
							} else {
								echo "<option value='$row[2]'>$row[3]</option>";
							}
						}
						?>
					</select>
				</td>
				<td class="tamano01">Prefijo:</td>
				<td><input type="text" name="codprefijo" id="codprefijo" value="<?php echo @$_POST['dpto'] . $_POST['mnpio']; ?>" style="width:100%;" readonly /></td>

			</tr>
			<tr>
				<td class="tamano01">Barrio:</td>
				<td>
					<select name="idbarrio" id="idbarrio" style="width:100%">
						<option value="-1">:: Seleccione Barrio ::</option>
						<?php
						$sqlr = "SELECT id,nombre FROM srvbarrios WHERE estado = 'S' ORDER BY nombre";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($_POST['idbarrio'] == $row[0]) {
								echo "<option value='$row[0]' SELECTED>$row[1]</option>";
							} else {
								echo "<option value='$row[0]'>$row[1]</option>no";
							}
						}
						?>
					</select>
				</td>
				<td class="tamano01">Lado:</td>
				<td>
					<select name="idlado" id="idlado" style="width:100%">
						<option value="-1">:: Seleccione Lado ::</option>
						<?php
						$sqlr = "SELECT id,nombre FROM srvlados WHERE estado = 'S' ORDER BY nombre";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($_POST['idlado'] == $row[0]) {
								echo "<option value='$row[0]' SELECTED>$row[1]</option>";
							} else {
								echo "<option value='$row[0]'>$row[1]</option>no";
							}
						}
						?>
					</select>
				</td>
				<td class="tamano01">Zona:</td>
				<td>
					<select name="idzona" id="idzona" style="width:100%">
						<option value="-1">:: Seleccione Zona ::</option>
						<?php
						$sqlr = "SELECT id,nombre FROM srvzonas WHERE estado = 'S' ORDER BY nombre";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($_POST['idzona'] == $row[0]) {
								echo "<option value='$row[0]' SELECTED>$row[1]</option>";
							} else {
								echo "<option value='$row[0]'>$row[1]</option>no";
							}
						}
						?>
					</select>
				</td>
			</tr>
			<tr>
				<td class="tamano01">Estrato:</td>
				<td>
					<select name="idestrato" id="idestrato" style="width:100%">
						<option value="-1">:: Seleccione Estrato ::</option>
						<?php
						$sqlr = "SELECT id,descripcion FROM srvestratos WHERE estado = 'S' ORDER BY id";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($_POST['idestrato'] == $row[0]) {
								echo "<option value='$row[0]' SELECTED>$row[1]</option>";
							} else {
								echo "<option value='$row[0]'>$row[1]</option>no";
							}
						}
						?>
					</select>
				</td>
				<td class="tamano01">C&oacute;digo Catastral:</td>
				<td><input type="text" name="codcatas" id="codcatas" onKeyUp="return tabular(event,this)" value="<?php echo @$_POST['codcatas']; ?>" style="width:100%;height:30px;" /></td>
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
			preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
			$fechaf = "$fecha[3]-$fecha[2]-$fecha[1]";
			$_POST['codban'] = selconsecutivo('srvmedidores', 'id');
			$sqlr = "INSERT INTO srvmedidores (id,descripcion,fabricante,marca,serial,referencia,diametro,fecha_activacion, estado) VALUES ('" . $_POST['codban'] . "','" . $_POST['nomban'] . "','" . $_POST['vfabri'] . "','" . $_POST['vmarca'] . "', '" . $_POST['vserial'] . "','" . $_POST['vrefe'] . "','" . $_POST['vdiam'] . "','$fechaf','$valest')";
			if (!mysqli_query($linkbd, $sqlr)) {
				$e = mysqli_error(mysqli_query($linkbd, $sqlr));
				echo "<script>despliegamodalm('visible','2','No se pudo ejecutar la petici�n: $e');</script>";
			} else {
				echo "<script>despliegamodalm('visible','1','Se ha almacenado con Exito');</script>";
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
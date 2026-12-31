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
if (!checkPermisoLegacy("w", "inve-buscatipomov.php")) {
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
	<title>IDEAL 10 - Parametrización</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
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

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.getElementById('oculto').value = "2";
					document.form2.submit();
					break;
			}
		}

		function funcionmensaje() {
			document.location.href = "inve-tipomov.php";
		}

		function guardar() {
			var validacion00 = document.getElementById('numero').value;
			var validacion01 = document.getElementById('nombre').value;
			if ((validacion00.trim() != '') && (validacion01.trim() != '')) {
				despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
			} else {
				document.form2.numero.focus();
				document.form2.numero.select();
				despliegamodalm('visible', '2', 'Faltan Datos para Completar el Registro');
			}
		}

		function validar() {
			//   alert("Balance Descuadrado");
			document.form2.submit();
		}

		function validar2() {
			//   alert("Balance Descuadrado");
			document.form2.oculto.value = 2;
			document.form2.action = "inve-tipomov.php";
			document.form2.submit();
		}

		function rever() {
			document.getElementById('nomrev').value = document.getElementById('nombre').value;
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
			<button type="button" onclick="location.href='inve-tipomov.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='inve-buscatipomov.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<form name="form2" method="post" action="">
		<?php
		$vigencia = date('Y');
		$sqlr = "select MAX(RIGHT(codigo,2)) from almtipomov where tipom='$_POST[tipom]' order by codigo Desc";
		$res = mysqli_query($linkbd, $sqlr);
		$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
		$_POST['numero'] = $row[0] + 1;
		$_POST['numrev'] = $row[0] + 1;

		if (strlen($_POST['numero']) == 1) {
			$_POST['numero'] = '0' . $_POST['numero'];
			$_POST['numrev'] = '0' . $_POST['numrev'];
		}

		//echo "oc".$_POST[oculto];
		if ($_POST['oculto'] == "") {
			$fec = date("d/m/Y");
			$_POST['fecha'] = $fec;
			$_POST['vigencia'] = $vigencia;
			$_POST['valoradicion'] = 0;
			$_POST['valorreduccion'] = 0;
			$_POST['valortraslados'] = 0;
			$_POST['valor'] = 0;
			$sqlr = "select MAX(RIGHT(codigo,2)) from almtipomov where tipom='1' order by codigo Desc";
			//echo $sqlr;
			$res = mysqli_query($linkbd, $sqlr);
			$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
			$_POST['numero'] = $row[0] + 1;
			$_POST['numrev'] = $row[0] + 1;
			if (strlen($_POST['numero']) == 1) {
				$_POST['numero'] = '0' . $_POST['numero'];
				$_POST['numrev'] = '0' . $_POST['numrev'];
			}
		}
		?>

		<?php //**** busca cuenta
		if ($_POST['bc'] == '1') {
			$nresul = buscacuenta($_POST['cuenta']);
			if ($nresul != '') {
				$_POST['ncuenta'] = $nresul;
			} else {
				$_POST['ncuenta'] = "";
			}
		}
		//**** busca centro costo
		if ($_POST['bcc'] == '1') {
			$nresul = buscacentro($_POST['cc']);
			if ($nresul != '') {
				$_POST['ncc'] = $nresul;
			} else {
				$_POST['ncc'] = "";
			}
		}
		?>
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="8">.: Tipo Movimiento</td>
				<td class="cerrar" style="width:7%;"><a href="para-principal.php">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1">Tipo Mov.:</td>
				<td><select name="tipom" onChange="validar()">
						<option value="1" <?php if ($_POST['tipom'] == '1') echo "SELECTED"; ?>>1 - Entrada</option>
						<option value="2" <?php if ($_POST['tipom'] == '2') echo "SELECTED"; ?>>2 - Salida</option>
					</select> </td>
				<td class="saludo1">Codigo Tipo Mov.:</td>
				<td valign="middle"><input type="text" id="codtipomov" name="codtipomov" size="10" value="<?php if ($_POST['tipom'] == "") echo 1;
																											else echo $_POST['tipom']; ?>" readonly=readonly></td>

				<td class="saludo1">Codigo:</td>
				<td valign="middle"><input type="text" id="numero" name="numero" size="10" onKeyPress="javascript:return solonumeros(event)"
						onKeyUp="return tabular(event,this)" value="<?php echo $_POST['numero'] ?>" onClick="document.getElementById('numero').focus();document.getElementById('numero').select();" readonly=readonly></td>
				<td width="119" class="saludo1">Nombre:</td>
				<td valign="middle"><input type="text" id="nombre" name="nombre" size="80"
						onKeyUp="return tabular(event,this)" value="<?php echo $_POST['nombre'] ?>" onClick="document.getElementById('acuerdo').focus();document.getElementById('acuerdo').select();" onkeydown="rever()" onChange="rever()"> </td>
			</tr>
			<tr>
				<td></td>
				<td></td>
				<td class="saludo1">Codigo Tipo Mov.:</td>
				<td valign="middle"><input type="text" id="codtipomov" name="codtipomov" size="10" value="<?php if ($_POST['tipom'] == "") echo 3;
																											else echo \App\LegacyNumber::of($_POST['tipom']) + 2; ?>" readonly=readonly></td>

				<td width="119" class="saludo1">Codigo Reversi&oacute;n:</td>
				<td valign="middle"><input type="text" id="numrev" name="numrev" size="10" value="<?php echo $_POST['numrev'] ?>" readonly=readonly></td>

				<td width="119" class="saludo1">Nombre Reversi&oacute;n:</td>
				<td valign="middle"><input type="text" id="nomrev" name="nomrev" size="80"
						value="<?php echo $_POST['nomrev'] ?>" readonly=readonly> </td>

			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="1">
	</form>
	<?php
	//********** GUARDAR EL COMPROBANTE ***********
	if ($_POST['oculto'] == '2') {
		//rutina de guardado cabecera
		$linkbd = conectar_v7();
		preg_match("#([0-9]{1,2})\\/([0-9]{1,2})\\/([0-9]{2,4})#m", $_POST['fecha'] ?? '', $fecha);
		$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
		$sqlr = "insert into almtipomov (codigo,tipom,nombre,estado) values ('$_POST[numero]','$_POST[tipom]','$_POST[nombre]','S')";
		if (!mysqli_query($linkbd, $sqlr)) {
			echo "<script>despliegamodalm('visible','2',''Error no se almaceno');</script>";
		} else {
			$sqlr = "insert into almtipomov (codigo,tipom,nombre,estado) values ('$_POST[numero]','" . (\App\LegacyNumber::of($_POST['tipom']) + 2) . "','$_POST[nombre]','S')";
			if (!mysqli_query($linkbd, $sqlr)) {
				echo "<script>despliegamodalm('visible','2',''Error no se almaceno');</script>";
			} else {
				echo "<script>despliegamodalm('visible','1','Se ha Almacenado con Exito el Tipo de Movimiento');</script>";
			}
		}
	}
	?>
	</td>
	</tr>
	</table>
	</div>
	</div>
</body>

</html>
<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
//V 1000 12/12/16 
?>
<!--V 1.0 24/02/2015-->
<?php
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_bd();
$linkbdV7 = conectar_v7();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6 
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<?php require "head.php"; ?>
	<title>IDEAL 10 - Herramientas MIPG</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s'); ?>"> </script>
	<script>
		function guardar() {
			var validacion01 = document.getElementById('granombre').value;
			if (validacion01.trim() != '' && document.getElementById('nomdependencia').value != '') {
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
			document.location.href = "meci-cargoscorrespondencia.php";
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.form2.oculto.value = '2';
					document.form2.submit();
					break;
				case "2":
					document.getElementById('oculto').value = "6";
					document.form2.submit();
					break;
			}
		}

		function agregardetalle() {
			var validacion01 = document.getElementById('nresponsable').value;
			if (validacion01.trim() != '') {
				document.form2.agregadet.value = 1;
				document.form2.submit();
			} else {
				despliegamodalm('visible', '2', 'Falta informaci�n para poder Agregar Responsable');
			}
		}

		function eliminar(variable) {
			document.form2.elimina.value = variable;
			despliegamodalm('visible', '4', 'Esta Seguro de Eliminar Responsable', '2');
		}

		function despliegamodal2(_valor) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				document.getElementById('ventana2').src = "plan-acresponsables.php";
			}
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
			<button type="button" onclick="location.href='meci-cargoscorrespondencia.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='meci-cargoscorrespondenciabuscar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
		<table class="inicio ancho">
			<tr>
				<td class="titulos" colspan="4" width='100%'>:: Ingresar Cargo Administrativo para correspondecia</td>
				<td class="boton02" onClick="meci-principal.php">Cerrar</a>
			<tr>
				<td class="saludo1" style="width:10%">:&middot; Nombre Cargo:</td>
				<td style="width:30%"><input type="text" name="granombre" id="granombre" style="width:100%" value="<?php echo $_POST['granombre']; ?>" /></td>
				<td class="saludo1" style="width:10%">:&middot; Dependencia:</td>
				<td>
					<select id="nomdependencia" name="nomdependencia" class="Listahorasmen" style="width:100%">
						<option value="">Seleccione....</option>
						<option value=0>&#8226; Ninguno</option>
						<?php
						$sqlr = "SELECT * FROM planacareas WHERE estado='S'";
						$res = mysqli_query($linkbdV7, $sqlr);
						while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
							if ($row[0] == $_POST['nomdependencia']) {
								echo "<option value='$row[0]' SELECTED> &#8226; $row[1]</option>";
							} else {
								echo "<option value='$row[0]'> &#8226; $row[1]</option>";
							}
						}
						?>
					</select>
				</td>
			</tr>
		</table>
		<table class="inicio ancho">
			<tr>
				<td colspan="6" class="titulos">Agregar Responsable</td>
			</tr>
			<tr>
				<td class="tamano01" style="width:10%;">Tercero: </td>
				<td colspan="1" valign="middle" style="width:25%;"><input type="text" id="responsable" name="responsable" class="tamano02" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['responsable'] ?>" style="width:80%;height: 30px;" />&nbsp;<img class="icobut" src="imagenes/find02.png" title="Listado Terceros" onClick="despliegamodal2('visible','2');" /></td>
				<td><input type="text" name="nresponsable" id="nresponsable" value="<?php echo $_POST['nresponsable'] ?>" style="width:100%;" class="tamano02" readonly /></td>
				<td style="width:10%;height: 30px;"><em class="botonflecha" onClick="agregardetalle()">Agregar</em></td>
			</tr>
		</table>
		<input type="hidden" name="cargotercero" id="cargotercero" value="0">
		<input type="hidden" name="agregadet" value="0">
		<input type="hidden" id="oculto" name="oculto" value="1" />
		<div class="subpantalla" style="height:55.5%; width:99.5%;overflow-x:hidden;">
			<table class="inicio">
				<tr>
					<td class="titulos" colspan="7">Responsables Agregados</td>
				</tr>
				<tr>
					<td class="titulos2" style="width:10%;">Documento</td>
					<td class="titulos2">Nombre</td>
					<td class="titulos2" style="width:5%;text-align:center;"><img src="imagenes/del.png" /></td>
				</tr>
				<input type='hidden' name='elimina' id='elimina'>
				<?php
				if ($_POST['oculto'] == '6') {
					$posi = $_POST['elimina'];
					unset($_POST['dtercero'][$posi]);
					unset($_POST['dntercero'][$posi]);
					$_POST['dtercero'] = is_array($_POST['dtercero']) ? array_values($_POST['dtercero']) : null;
					$_POST['dntercero'] = is_array($_POST['dntercero']) ? array_values($_POST['dntercero']) : null;
					$_POST['elimina'] = '';
				}
				if ($_POST['agregadet'] == '1') {
					$_POST['dtercero'][] = $_POST['responsable'];
					$_POST['dntercero'][] = $_POST['nresponsable'];
					$_POST['agregadet'] = 0;
					echo "
								<script>
									document.form2.responsable.value='';
									document.form2.nresponsable.value='';
							</script>";
				}
				$iter = 'saludo1a';
				$iter2 = 'saludo2';
				$_POST['condeta'] = $cdtll = count((array) $_POST['dtercero']);
				for ($x = 0; $x < $cdtll; $x++) {
					echo "
							<input type='hidden' name='dtercero[]' value='" . $_POST['dtercero'][$x] . "'/>
							<input type='hidden' name='dntercero[]' value='" . $_POST['dntercero'][$x] . "'/>
							<tr class='$iter'>
								<td>" . $_POST['dtercero'][$x] . "</td>
								<td>" . $_POST['dntercero'][$x] . "</td>
								<td style='text-align:center;'><img src='imagenes/del.png' onclick='eliminar($x)' class='icomen1'/></td>
							</tr>";
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
				}
				?>
				<tr></tr>
			</table>
		</div>
		<input type="hidden" name="condeta" id="condeta" value="<?php echo $_POST['condeta']; ?>" />
		<?php echo $_POST['oculto'];
		if ($_POST['oculto'] == "2") {
			$mxa = selconsecutivo('meci_cargoscorrespondencia', 'codcargo');
			$sqlr = "INSERT INTO meci_cargoscorrespondencia (codcargo,nombrecargo,dependencia,estado) VALUES ('$mxa','" . $_POST['granombre'] . "','" . $_POST['nomdependencia'] . "','S')";
			if (!mysqli_query($linkbdV7, $sqlr)) {
				echo "<script>despliegamodalm('visible','2',''Error no se almaceno el ');</script>";
			} else {
				for ($x = 0; $x < $_POST['condeta']; $x++) {
					$sqlr1 = "INSERT INTO meci_cargoscorrespondencia_responsables (codcargo,dependencia,tercero,estado) VALUES ('$mxa','" . $_POST['nomdependencia'] . "','" . $_POST['dtercero'][$x] . "','S')";
					mysqli_query($linkbdV7, $sqlr1);
				}
				echo "<script>despliegamodalm('visible','1','El Cargo se Guardo con exito');</script>";
			}
		}
		?>
		<div id="bgventanamodal2">
			<div id="ventanamodal2">
				<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;">
				</IFRAME>
			</div>
		</div>
	</form>
	</div>
	</div>
</body>

</html>
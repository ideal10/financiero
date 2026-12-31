<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_bd();
$linkbd_V7 = conectar_v7();

cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
$scroll = $_GET['scrtop'];
$totreg = $_GET['totreg'];
$idcta = $_GET['idcta'];
$altura = $_GET['altura'];
$filtro = "'" . $_GET['filtro'] . "'";
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<?php require "head.php"; ?>
	<script>
		function guardar() {
			var validacion01 = document.getElementById('granombre').value;
			if (validacion01.trim() != '' && document.getElementById('nomdependencia').value != '') {
				despliegamodalm('visible', '4', 'Esta Seguro de Modificar El Cargo', '1');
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

		function funcionmensaje() {}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.getElementById('oculto').value = '2';
					document.form2.submit();
					break;
				case "2":
					document.getElementById('oculto').value = "6";
					document.form2.submit();
					break;
			}
		}

		function adelante(scrtop, numpag, limreg, filtro) {
			var maximo = document.getElementById('maximo').value;
			var actual = document.getElementById('oculid').value;
			actual = parseFloat(actual) + 1;
			if (actual <= parseFloat(maximo)) {
				location.href = "meci-cargoscorrespondenciaeditar.php?idcargo=" + actual + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
			}
		}

		function atrasc(scrtop, numpag, limreg, filtro) {
			var minimo = document.getElementById('minimo').value;
			var actual = document.getElementById('oculid').value;
			actual = parseFloat(actual) - 1;
			if (actual >= parseFloat(minimo)) {
				location.href = "meci-cargoscorrespondenciaeditar.php?idcargo=" + actual + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
			}
		}

		function iratras(scrtop, numpag, limreg, filtro) {
			var idcta = document.getElementById('oculid').value;
			location.href = "meci-cargoscorrespondenciabuscar.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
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
<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.js'); ?>"></script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'meci']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'meci']); ?>

	<span id="todastablas2"></span>
	<?php
	$numpag = $_GET['numpag'];
	$limreg = $_GET['limreg'];
	$scrtop = 26 * (int) $totreg;
	?>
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
			<button type="button" onClick="<?php echo paginasnuevas("meci"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="iratras(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro; ?>)" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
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
		<?php
		if ($_GET['idcargo'] != "") {
			echo "<script>document.getElementById('codrec').value=" . $_GET['idcargo'] . ";</script>";
		}
		$sqlr = "SELECT MIN(codcargo), MAX(codcargo) FROM meci_cargoscorrespondencia ORDER BY codcargo";
		$res = mysqli_query($linkbd_V7, $sqlr);
		$r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
		$_POST['minimo'] = $r[0];
		$_POST['maximo'] = $r[1];
		if ($_POST['oculto'] == "") {
			if ($_POST['codrec'] != "" || $_GET['idcargo'] != "") {
				if ($_POST['codrec'] != "") {
					$sqlr = "SELECT * FROM meci_cargoscorrespondencia WHERE codcargo='" . $_POST['codrec'] . "'";
				} else {
					$sqlr = "SELECT * FROM meci_cargoscorrespondencia WHERE codcargo ='" . $_GET['idcargo'] . "'";
				}
			} else {
				$sqlr = "SELECT * FROM meci_cargoscorrespondencia ORDER BY codcargo DESC";
			}
			$res = mysqli_query($linkbd_V7, $sqlr);
			$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
			$_POST['oculid'] = $row[0];
			$sqlr = "SELECT * FROM meci_cargoscorrespondencia WHERE codcargo = '" . $_POST['oculid'] . "'";
			$resp = mysqli_query($linkbd_V7, $sqlr);
			$rowEmp = $resp instanceof \mysqli_result ? mysqli_fetch_assoc($resp) : null;
			$_POST['granombre'] = $rowEmp['nombrecargo'];
			$_POST['nomdependencia'] = $rowEmp['dependencia'];
			$sqlr = "SELECT tercero,estado FROM meci_cargoscorrespondencia_responsables WHERE codcargo = '" . $_POST['oculid'] . "'";
			$resp = mysqli_query($linkbd_V7, $sqlr);
			while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
				$_POST['dtercero'][] = $row[0];
				$_POST['dntercero'][] = buscatercero($row[0]);
				$_POST['destado'][] = $row[0];
			}
			$sqlr = "SELECT MIN(codcargo), MAX(codcargo) FROM meci_cargoscorrespondencia";
			$res = mysqli_query($linkbd_V7, $sqlr);
			$r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
			$_POST['minimo'] = $r[0];
			$_POST['maximo'] = $r[1];
		}
		?>
		<table class="inicio ancho">
			<tr>
				<td class="titulos" colspan="4" width='100%'>:: Ingresar Cargo Administrativo de Correspondencia</td>
				<td class="boton02" onClick="meci-principal.php">Cerrar</td>
			</tr>
			<tr>
				<td class="saludo1" style="width:10%">:&middot; Nombre Cargo:</td>
				<td style="width:30%">
					<img src="imagenes/back.png" onClick="atrasc(<?php echo "$scrtop, $numpag, $limreg, $filtro"; ?>)" class="icobut" title="Anterior" />&nbsp;<input type="text" name="granombre" id="granombre" style="width:80%" value="<?php echo $_POST['granombre'] ?>" readonly />&nbsp;<img src="imagenes/next.png" onClick="adelante(<?php echo "$scrtop, $numpag, $limreg, $filtro" ?>);" class="icobut" title="Sigiente" />
					<script>
						document.addEventListener("keydown", function(event) {
							//console.log(event);
							if (event.keyCode == 37) {
								atrasc(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro; ?>);
							} else if (event.keyCode == 39) {
								adelante(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro; ?>);
							}
						});
					</script>
					<input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo" id="maximo">
					<input type="hidden" value="<?php echo $_POST['minimo'] ?>" name="minimo" id="minimo">
					<input type="hidden" value="<?php echo $_POST['codrec'] ?>" name="codrec" id="codrec">
				</td>
				<td class="saludo1" style="width:10%">:&middot; Dependencia:</td>
				<td>
					<select id="nomdependencia" name="nomdependencia" class="Listahorasmen" style="width:100%">
						<option value="">Seleccione....</option>
						<option value=0>&#8226; Ninguno</option>
						<?php
						$sqlr = "SELECT * FROM planacareas";
						$res = mysqli_query($linkbd_V7, $sqlr);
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
				<td colspan="1" valign="middle" style="width:25%;"><input type="text" id="responsable" name="responsable" class="tamano02" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['responsable'] ?>" style="width:80%;height: 30px;" /><input type="hidden" value="" name="bcp" id="bcp" />&nbsp;<img class="icobut" src="imagenes/find02.png" title="Listado Terceros" onClick="despliegamodal2('visible','2');" /></td>
				<td><input type="text" name="nresponsable" id="nresponsable" value="<?php echo $_POST['nresponsable'] ?>" style="width:100%;" class="tamano02" readonly /></td>
				<td style="width:10%;height: 30px;"><em class="botonflecha" onClick="agregardetalle()">Agregar</em></td>
			</tr>
		</table>
		<input type="hidden" name="cargotercero" id="cargotercero" value="0" />
		<input type="hidden" name="agregadet" value="0">
		<input type="hidden" id="oculto" name="oculto" value="1">
		<input type="hidden" id="oculid" name="oculid" value="<?php echo $_POST['oculid'] ?>">
		<div class="subpantalla" style="height:40.5%; width:99.5%;overflow-x:hidden;">
			<table class="inicio">
				<tr>
					<td class="titulos" colspan="7">Responsables Agregados</td>
				</tr>
				<tr>
					<td class="titulos2" style="width:5%;">Documento</td>
					<td class="titulos2">Nombre</td>
					<td class="titulos2" style="width:5%;text-align:center;"><img src="imagenes/del.png" /></td>
				</tr>
				<input type='hidden' name='elimina' id='elimina'>
				<?php
				if ($_POST['oculto'] == '6') {
					$posi = $_POST['elimina'];
					unset($_POST['dtercero'][$posi]);
					unset($_POST['dntercero'][$posi]);
					unset($_POST['destado'][$posi]);
					$_POST['dtercero'] = is_array($_POST['dtercero']) ? array_values($_POST['dtercero']) : null;
					$_POST['dntercero'] = is_array($_POST['dntercero']) ? array_values($_POST['dntercero']) : null;
					$_POST['destado'] = is_array($_POST['destado']) ? array_values($_POST['destado']) : null;
					$_POST['elimina'] = '';
				}
				if ($_POST['agregadet'] == '1') {
					$_POST['dtercero'][] = $_POST['responsable'];
					$_POST['dntercero'][] = $_POST['nresponsable'];
					$_POST['destado'][] = 'S';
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
							<input type='hidden' name='destado[]' value='" . $_POST['destado'][$x] . "'/>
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
		<?php
		if ($_POST['oculto'] == "2") {
			$sqlr1 = "DELETE FROM meci_cargoscorrespondencia_responsables WHERE codcargo = '" . $_POST['oculid'] . "'";
			mysqli_query($linkbd_V7, $sqlr1);
			for ($x = 0; $x < $_POST['condeta']; $x++) {
				$sqlr1 = "INSERT INTO meci_cargoscorrespondencia_responsables (codcargo,dependencia,tercero,estado) VALUES ('" . $_POST['oculid'] . "','" . $_POST['nomdependencia'] . "','" . $_POST['dtercero'][$x] . "','S')";
				mysqli_query($linkbd_V7, $sqlr1);
			}
			echo "<script>despliegamodalm('visible','1','El Cargo se Modifico con exito');</script>";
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
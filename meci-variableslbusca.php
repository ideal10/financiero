<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
session_start();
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
	<title>:: IDEAL 10 - Parametrización</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function verUltimaPos(id, clase) {
			location.href = "meci-variableseditar.php?id=" + id + "&clase=" + clase;
		}

		function cambioswitch(id, valor) {
			if (valor == 1) {
				despliegamodalm('visible', '4', 'Desea activar esta Normativa', '1');
				document.form2.nocambioestado.value = "1";
			} else {
				despliegamodalm('visible', '4', 'Desea Desactivar esta Normativa', '2');
				document.form2.nocambioestado.value = "0";
			}
			document.getElementById('idestado').value = id;
		}

		function despliegamodalm(_valor, _tip, mensa, pregunta) {
			var recarga = "parent.document.form2.submit();";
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
						document.getElementById('ventanam').src = "ventana-consulta1.php?titulos=" + mensa + "&idresp=" + pregunta + "&recarga=" + recarga;
						break;
				}
			}
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.form2.cambioestado.value = "1";
					document.form2.submit();
					break;
				case "2":
					document.form2.cambioestado.value = "0";
					document.form2.submit();
					break;
			}
		}
	</script>
	<?php

	$gidcta = $_GET['id'];
	if ($_GET['clase'] != '') {
		$_POST['proceso'] = $_GET['clase'];
	}
	?>
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("para");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("para"); ?></tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" onclick="location.href='meci-variables.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<form name="form2" method="post" action="meci-variableslbusca.php" enctype="multipart/form-data">
		<?php
		if ($_POST['oculto'] == "") {
			$_POST['oculto'] = "0";
			$_POST['cambioestado'] = "";
			$_POST['nocambioestado'] = "";
		}
		//*****************************************************************
		if ($_POST['cambioestado'] != "") {
			if ($_POST['cambioestado'] == "1") {
				$sqlr = "UPDATE mecivariables SET estado='S' WHERE id='" . $_POST['idestado'] . "'";
				mysqli_fetch_row(mysqli_query($linkbd, $sqlr));
			} else {
				$sqlr = "UPDATE mecivariables SET estado='N' WHERE id='" . $_POST['idestado'] . "'";
				mysqli_fetch_row(mysqli_query($linkbd, $sqlr));
			}
		}
		//*****************************************************************
		if ($_POST['nocambioestado'] != "") {
			if ($_POST['nocambioestado'] == "1") {
				$_POST['lswitch1'][$_POST['idestado']] = 1;
			} else {
				$_POST['lswitch1'][$_POST['idestado']] = 0;
			}
			$_POST['nocambioestado'] = "";
		}
		?>
		<table class="inicio ancho">
			<tr>
				<td class="titulos" colspan="4" style="width:100%">:: Buscar Estructura Organizacional </td>
				<td class="boton02" onclick="location.href='meci-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td class="saludo1">Clase Proceso:</td>
				<td>
					<select name="proceso" id="proceso" onKeyUp="return tabular(event,this)" onChange="document.form2.submit();">
						<option value="" <?php if ($_POST['proceso'] == '') {
												echo "SELECTED";
											} ?>>....</option>
						<option value="NML" <?php if ($_POST['proceso'] == 'NML') {
												echo "SELECTED";
											} ?>>Normativas Marco Legal</option>
						<option value="CML" <?php if ($_POST['proceso'] == 'CML') {
												echo "SELECTED";
											} ?>>Categor&iacute;as Marco Legal</option>
						<option value="CCC" <?php if ($_POST['proceso'] == 'CCC') {
												echo "SELECTED";
											} ?>>Cargos Comit&eacute; Coordinador CI</option>
						<option value="CAD" <?php if ($_POST['proceso'] == 'CAD') {
												echo "SELECTED";
											} ?>>Cargos Alta Direcci&oacute;n</option>
						<option value="CEM" <?php if ($_POST['proceso'] == 'CEM') {
												echo "SELECTED";
											} ?>>Cargos Equipo Meci</option>
						<option value="CPE" <?php if ($_POST['proceso'] == 'CPE') {
												echo "SELECTED";
											} ?>>Clases Protocolos Eticos</option>
					</select>
				</td>
			</tr>
		</table>
		<input name="idclase" id="idclase" type="hidden" value="<?php echo $_POST['idclase'] ?>">
		<input name="contador" id="contador" type="hidden" value="<?php echo $_POST['contador'] ?>">
		<input name="archdel" id="archdel" type="hidden" value="<?php echo $_POST['archdel'] ?>">
		<input name="ocudelplan" id="ocudelplan" type="hidden" value="<?php echo $_POST['ocudelplan'] ?>">
		<div class="subpantallac5" style="height:68%; width:99.5%; overflow-x:hidden">
			<?php
			$linkbd = conectar_v7();
			if ($_POST['proceso'] != "") {
				switch ($_POST['proceso']) {
					case 'NML':
						$clase = "Normativa Marco Legal";
						break;
					case 'CML':
						$clase = "Categor&iacute;a Marco Legal";
						break;
					case 'CCC':
						$clase = "Cargo Comit&eacute; Coordinador CI";
						break;
					case 'CAD':
						$clase = "Cargo Alta Direcci&oacute;n";
						break;
					case 'CEM':
						$clase = "Cargo Equipo Meci";
						break;
					case 'CPE':
						$clase = "Clase Protocolo Etico";
						break;
				}
				$sqlr = "SELECT * FROM mecivariables WHERE clase='" . $_POST['proceso'] . "'  ORDER BY id ASC";
				$resp = mysqli_query($linkbd, $sqlr);
				$ntr = mysqli_num_rows($resp);
				$con = 1;
				echo "
							<table class='inicio' align='center' width='80%'>
								<tr>
									<td colspan='5' class='titulos'>.: Resultados Busqueda:</td>
								</tr>
								<tr class='saludo3'>
									<td colspan='5'>Encontrados: $ntr</td>
								</tr>
								<tr class='centrartext'>
									<td class='titulos' style='width:4%;'>N&deg;</td>
									<td class='titulos' style='width:15%;'>Clase</td>
									<td class='titulos' style='width:20%;'>Nombre</td>
									<td class='titulos' style='width:40%;'>Descripci&oacute;n</td>
									<td class='titulos' style='width:5%;'>Estado</td>
								</tr>";
				while ($row = mysqli_fetch_row($resp)) {
					if ($row[3] == 'S') {
						$coloracti = "#0F0";
						$_POST['lswitch1'][$row[0]] = 0;
					} else {
						$coloracti = "#C00";
						$_POST['lswitch1'][$row[0]] = 1;
					}
					if ($gidcta != "") {
						if ($gidcta == $row[0]) {
							$estilo = 'background-color:#FF9';
						} else {
							$estilo = "";
						}
					} else {
						$estilo = "";
					}
					echo "
								<tr class='saludo2' onDblClick=\"verUltimaPos($row[0],'$_POST[proceso]')\" style='$estilo'>
									<td class='centrartext icoop'>$con</td>
									<td class='icoop'>$clase</td>
									<td class='icoop'>$row[1]</td>
									<td class='icoop'>" . substr(ucwords(strtolower(str_replace("&lt;br/&gt;", "\n", $row[2]))), 0, 80) . "</td>
									<td class='centrartext'><input type='range' name='lswitch1[]' value='" . $_POST['lswitch1'][$row[0]] . "' min ='0' max='1' step ='1' style='background:$coloracti; width:60%' onChange='cambioswitch(\"" . $row[0] . "\",\"" . $_POST['lswitch1'][$row[0]] . "\")' /></td>
								</tr>";
					$con += 1;
				}
				echo "</table>";
			}
			?>

		</div>
		<input type="hidden" name="cambioestado" id="cambioestado" value="<?php echo $_POST['cambioestado']; ?>">
		<input type="hidden" name="nocambioestado" id="nocambioestado" value="<?php echo $_POST['nocambioestado']; ?>">
		<input type="hidden" name="idestado" id="idestado" value="<?php echo $_POST['idestado']; ?>">
		<input type="hidden" name="oculto" id="oculto" value="<?php echo $_POST['oculto']; ?>">
	</form>
</body>

</html>
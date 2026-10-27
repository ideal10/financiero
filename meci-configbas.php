<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
sesion();
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
	<meta name="viewport" content="user-scalable=no">
	<title>:: :: Spid - Meci Calidad</title>
	<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css">
	<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css">
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css">
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function guardar() {
			var validacion01 = document.getElementById('razon').value;
			var validacion02 = document.getElementById('nit').value;
			var validacion03 = document.getElementById('direccion').value;
			if (validacion01.trim() != '' && validacion02.trim() != '' && validacion03.trim() != '' && document.getElementById('dpto').value != '' && document.getElementById('dpto').value != '' && document.getElementById('ntercero').value != '') {
				despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1')
			} else {
				despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
			}
		}

		function despliegamodal2(_valor) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				document.getElementById('ventana2').src = "tercerosgral-ventana01.php?objeto=tercero&nobjeto=ntercero&nfoco=";
			}
		}

		function despliegamodalm(_valor, _tip, mensa, pregunta) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
				if (document.getElementById('valfocus').value == "1") {
					document.getElementById('valfocus').value = '0';
					document.getElementById('ntercero').value = '';
					document.getElementById('tercero').focus();
					document.getElementById('tercero').select();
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
					document.getElementById('oculto').value = "2";
					document.form2.submit();
					break;
			}
		}

		function buscater(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bt.value = '1';
				document.form2.submit();
			}
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("meci");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("meci"); ?></tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<form name="form2" method="post">
		<input type="hidden" name="valfocus" id="valfocus" value="0" />
		<?php
		if ($_POST['oculto'] == "") {
			$sqlr = "SELECT * FROM configbasica";
			$resp = mysqli_query($linkbd, $sqlr);
			while ($row = mysqli_fetch_row($resp)) {
				$_POST['nit'] = $row[0];
				$_POST['razon'] = $row[1];
				$_POST['direccion'] = $row[2];
				$_POST['telefono'] = $row[3];
				$_POST['web'] = $row[4];
				$_POST['email'] = $row[5];
				$_POST['ntercero'] = $row[6];
				$_POST['estado'] = $row[7];
				$_POST['contaduria'] = $row[8];
				$_POST['igac'] = $row[9];
				$_POST['sigla'] = $row[10];
				$_POST['liquidacion'] = $row[11];
				$_POST['orden'] = $row[12];
				$_POST['tercero'] = $row[13];
				$_POST['dpto'] = $row[14];
				$_POST['mnpio'] = $row[15];
				$_POST['tipon'] = $row[16];
			}
		}
		?>
		<table class="inicio ancho">
			<tr>
				<td class="titulos" colspan="6">.: Configuracion Entidad</td>
				<td class="cerrar" style="width:7%" onClick="location.href='hum-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td class="tamano01" style="width:2cm;">Razon Social: </td>
				<td style="width:20%"><input type="text" name="razon" id="razon" value="<?php echo $_POST['razon']; ?>" style="width:100%" /></td>
				<td class="tamano01" style="width:3cm;">Nit:</td>
				<td style="width:20%"><input type="text" name="nit" id="nit" value="<?php echo $_POST['nit']; ?>" style="width:100%" /></td>
				<td class="tamano01" style="width:1.7cm;">Sigla:</td>
				<td><input type="text" name="sigla" id="sigla" value="<?php echo $_POST['sigla']; ?>" style="width:100%" /></td>

			</tr>
			<tr>
				<td class="tamano01" style="width:2cm;">Direccion:</td>
				<td colspan="5"><input type="text" name="direccion" id="direccion" value="<?php echo $_POST['direccion']; ?>" style="width:100%" /></td>
			</tr>
			<tr>
				<td class="tamano01" style="width:2cm;">Dpto: </td>
				<td style="width:15%">
					<select name="dpto" id="dpto" onChange="document.form2.submit();" style="width:100%;">
						<option value="-1">:::: Seleccione Departamento :::</option>
						<?php
						$sqlr = "SELECT * FROM danedpto ORDER BY nombredpto";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = mysqli_fetch_row($resp)) {
							if ($row[1] == $_POST['dpto']) {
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
					<select name="mnpio" id="mnpio" style="width:100%">
						<option value="-1">:::: Seleccione Municipio ::::</option>
						<?php
						$sqlr = "SELECT * FROM danemnpio WHERE  danedpto='" . $_POST['dpto'] . "' ORDER BY nom_mnpio";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = mysqli_fetch_row($resp)) {
							if ($row[2] == $_POST['mnpio']) {
								echo "<option value='$row[2]' SELECTED>$row[3]</option>";
							} else {
								echo "<option value='$row[2]'>$row[3]</option>";
							}
						}
						?>
					</select>
				</td>
				<td class="tamano01" style="width:1.7cm;">Telefonos:</td>
				<td><input type="text" name="telefono" id="telefono" value="<?php echo $_POST['telefono']; ?>" style="width:100%" /></td>
			</tr>
			<tr>
				<td class="tamano01" style="width:2cm;">Email:</td>
				<td colspan="5"><input type="text" name="email" id="email" value="<?php echo $_POST['email']; ?>" style="width:100%" /></td>
			</tr>
			<tr>
				<td class="tamano01" style="width:2cm;">Web: </td>
				<td colspan="5"><input type="text" name="web" id="web" value="<?php echo $_POST['web']; ?>" style="width:100%" /></td>
			</tr>
			<tr>
				<td class="tamano01" style="width:2cm;">IGAC:</td>
				<td><input type="text" name="igac" id="igac" value="<?php echo $_POST['igac']; ?>" style="width:100%" /></td>
				<td class="tamano01" style="width:1.7cm;">Cod CGR:</td>
				<td><input type="text" name="contaduria" id="contaduria" value="<?php echo $_POST['contaduria']; ?>" style="width:100%" /></td>
				<td class="tamano01" style="width:2cm;">Orden:</td>
				<td>
					<select name="orden" onKeyUp="return tabular(event,this)" style="width:100%">
						<option value="">Seleccione ...</option>
						<option value="Nacional" <?php if ($_POST['orden'] == 'Nacional') echo "SELECTED" ?>>NACIONAL</option>
						<option value="Dptal" <?php if ($_POST['orden'] == 'Dptal') echo "SELECTED" ?>>DEPARTAMENTAL</option>
						<option value="Mnpal" <?php if ($_POST['orden'] == 'Mnpal') echo "SELECTED" ?>>MUNICIPAL</option>
					</select>
				</td>
			</tr>
			<tr>
				<td class="tamano01" style="width:2cm;">Liquidacion: </td>
				<td>
					<select name="liquidacion" onKeyUp="return tabular(event,this)" style="width:100%">
						<option value="">Seleccione ...</option>
						<option value="S" <?php if ($_POST['liquidacion'] == 'S') echo "SELECTED" ?>>SI</option>
						<option value="N" <?php if ($_POST['liquidacion'] == 'N') echo "SELECTED" ?>>NO</option>
					</select>
				</td>
				<td class="tamano01" style="width:3cm;">Cedula Rep Legal:</td>
				<td><input type="text" name="tercero" id="tercero" onKeyUp="return tabular(event,this)" onChange="buscater(event)" value="<?php echo $_POST['tercero']; ?>" style="width:100%" class="colordobleclik" autocomplete="off" onDblClick="despliegamodal2('visible');"></td>
				<td class="tamano01" style="width:1.7cm;">Rep Legal:</td>
				<td><input type="text" name="ntercero" id="ntercero" value="<?php echo $_POST['ntercero']; ?>" style="width:100%" readonly /></td>
			</tr>
			<tr>
				<td class="tamano01" style="width:3cm;">Tipo de Entidad:</td>
				<td>
					<select name="tipon" onKeyUp="return tabular(event,this)" style="width:100%">
						<option value="">Seleccione ...</option>
						<option value="EG" <?php if ($_POST['tipon'] == 'EG') echo "SELECTED" ?>>ENTIDAD DE GOBIERNO</option>
						<option value="EO" <?php if ($_POST['tipon'] == 'EO') echo "SELECTED" ?>>EMPRESAS Y OTROS</option>
						<option value="RG" <?php if ($_POST['tipon'] == 'RG') echo "SELECTED" ?>>REGALIAS</option>
						<option value="RS" <?php if ($_POST['tipon'] == 'RS') echo "SELECTED" ?>>RESGUARDOS</option>
					</select>
				</td>
				<td></td>
			</tr>
		</table>
		<input type="hidden" name="bt" id="bt" value="0">
		<input type="hidden" name="oculto" id="oculto" value="1">
		<?php
		if ($_POST['bt'] == '1') {
			$nresul = buscatercero($_POST['tercero']);
			if ($nresul != '') {
				echo "<script>document.getElementById('ntercero').value='$nresul';document.getElementById('nombrecargo').focus();</script>";
			} else {
				echo "<script>document.getElementById('valfocus').value='1';despliegamodalm('visible','2','Documento Incorrecto');</script>";
			}
		}
		if ($_POST['oculto'] == "2") {
			$sqlr = "DELETE FROM configbasica";
			if (!mysqli_query($linkbd, $sqlr)) {
				echo "<script>despliegamodalm('visible','2',''Error al conectar la base');</script>";
			} else {
				$sqlr = "INSERT INTO configbasica (nit, razonsocial, direccion, telefono, web, email, representante, estado, codcontaduria, igac, sigla, liquidacion, orden, cedulareplegal, depto, mnpio, tipo_entidad) VALUES ('" . $_POST['nit'] . "', '" . $_POST['razon'] . "','" . $_POST['direccion'] . "', '" . $_POST['telefono'] . "', '" . $_POST['web'] . "', '" . $_POST['email'] . "', '" . $_POST['ntercero'] . "', 'S', '" . $_POST['contaduria'] . "', '" . $_POST['igac'] . "', '" . $_POST['sigla'] . "', '" . $_POST['liquidacion'] . "', '" . $_POST['orden'] . "', '" . $_POST['tercero'] . "','" . $_POST['dpto'] . "','" . $_POST['mnpio'] . "', '" . $_POST['tipon'] . "')";
				if (!mysqli_query($linkbd, $sqlr)) {
					echo "<script>despliegamodalm('visible','2',''Error no se almaceno');</script>";
				} else {
					echo "<script>despliegamodalm('visible','3','Se almaceno la información con exito');</script>";
				}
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
</body>

</html>
<?php
/**
 * RETIRED: creating a legacy publication (infor_interes). New ones are
 * written at mipg/procesos/publicaciones/crear (App\Home\Publications);
 * this page only forwards old links there. The code below is kept only as a
 * record.
 */
header('Location: mipg/procesos/publicaciones/crear');
exit;
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require 'comun.inc';
require 'funciones.inc';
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
	<meta http-equiv="X-UA-Compatible" content="IE=9">
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 - Herramientas MIPG</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type='text/javascript' src='JQuery/jquery-2.1.4.min.js'></script>
	<script type='text/javascript' src='funcioneshf.js?<?php echo date('d_m_Y_h_i_s'); ?>'></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script>
		function despliegaimagen(_estado) {
			document.getElementById("imagencm").style.visibility = _estado;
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

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.getElementById('oculto').value = "1";
					document.form2.submit();
					break;
			}
		}

		function funcionmensaje() {
			document.location.href = "plan-informacionguardar.php";
		}

		function guardar() {
			var validacion01 = document.getElementById('gratitulo').value;
			if (validacion01.trim() != '' && document.getElementById('fc_1198971545').value != "" && document.getElementById('fc_1198971546').value != "" && document.form2.gradescr.value != "Escribe aquí la Información de interés") {
				if (document.getElementById('fc_1198971545').value > document.getElementById('fc_1198971546').value) {
					despliegamodalm('visible', '2', 'La fecha inicial no puede ser mayor que la fecha final');
				} else {
					despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
				}
			} else {
				despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
			}
		}

		function borrarinicio() {
			if (document.getElementById('gradescr').value == "Escribe aquí la Información de interés") {
				document.getElementById('gradescr').value = "";
			}
		}

		function openLink() {
			const input = document.getElementById('link_nom').value;
			if (input) {
				window.open(input, '_blank');
			}
		}
	</script>
	<?php
	titlepag();
	?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'meci']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'meci']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="location.href='plan-informacionguardar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="location.href='plan-informacionbuscar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<form name="form2" method="post" enctype="multipart/form-data" action="#">
		<input type="hidden" name="dirimag" id="dirimag" value="<?php echo  $_POST['dirimag']; ?>" onChange="document.form2.submit();" />
		<img id="imagencm" src="imagenes/nofoto.jpg" style="height:260px; width:260px;  position: fixed; top: 160px; left: 820px; visibility: hidden;" />
		<?php
		if ($_POST['oculto'] == "") {
			$usersave = basename((string) $_SESSION['cedulausu']);
			$_POST['gradescr'] = "Escribe aquí la Información de interés";
			App\Storage::attempt(fn () => App\Storage::uploads()->deleteDirectory("informacion/temp/us$usersave"));
			echo "<script>document.getElementById('dirimag').value='imagenes/nofoto.jpg';</script>";
			$_POST['ttle02'] = 15;
			$_POST['ttle01'] = 15;
			$_POST['colorl1'] = '#2563EB';
			$_POST['colorf1'] = $_POST['colorf2'] = '#ffffff';
			$_POST['fechaini'] = $_POST['fechafin'] = date("d/m/Y");
			$result = mysqli_query($linkbd, "SHOW TABLES LIKE 'infogeneral'");
			$_POST['tableExists'] = $result instanceof \mysqli_result ? mysqli_num_rows($result) : null;
			if (\App\LegacyNumber::of($_POST['tableExists']) > 0) {
				$_POST['conexion'] = 'L';
			}
		}
		?>
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="6" style="width:90%">:: Ingresar Informaci&oacute de Inter&eacute;s</td>
				<td class="cerrar" onClick="location.href='meci-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td class="tamano01" style="width:2.5cm">:&middot; Fecha inicio:</td>
				<td style="width:12%"><input type="search" name="fechaini" id="fc_1198971545" class="tamano02" value="<?php echo  $_POST['fechaini']; ?>" title="DD/MM/YYYY" style="width:75%;height:30px;" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)" />&nbsp;<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971545');" title="Calendario" class="icobut" /></td>
				<td class="tamano01" style="width:2.5cm">:&middot; Fecha Final:</td>
				<td style="width:25%"><input type="search" name="fechafin" id="fc_1198971546" class="tamano02" value="<?php echo  $_POST['fechafin']; ?>" title="DD/MM/YYYY" style="width:25%;height:30px;" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)" />&nbsp;<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971546');" title="Calendario" class="icobut" /></td>
				<td>
					<?php
					if (\App\LegacyNumber::of($_POST['tableExists']) > 0) {
						echo "
								<select name='conexion' id='conexion' class='tamano02' style='width:100%;float:left;text-transform:uppercase;'>
									<option value='L' ";
						if ($_POST['conexion'] == "L") {
							echo "SELECTED";
						}
						echo ">Local</option>
									<option value='G' ";
						if ($_POST['conexion'] == "G") {
							echo "SELECTED";
						}
						echo ">Global</option>
								</select>";
					}
					?>
				</td>
				<td rowspan="7" colspan="2" style="text-align:center">
					<img id="imagencm" src="imagenes/cartelera03.png" style="height:260px; ">
				</td>
			</tr>
			<tr>
				<td class="tamano01" style="width:2.5cm">:&middot; Titulo:</td>
				<td style="width:55%" colspan="4"><input type="text" name="gratitulo" id="gratitulo" style="width:100%; text-transform:uppercase;" class="tamano02" value="<?php echo  $_POST['gratitulo']; ?>" /></td>
			</tr>
			<tr>
				<td class="tamano01">:&middot; Formato: </td>
				<td colspan="4">
					<select name="tple01" id="tple01" class="tamano02" style="width:30%;float:left;text-transform:uppercase;">
						<?php
						$sqlr = "SELECT * FROM dominios WHERE nombre_dominio='TIPOS_DE_LETRA' ORDER BY length(valor_inicial),valor_inicial ASC";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($_POST['tple01'] == $row[0]) {
								echo "<option style='font-family:$row[2];' value='$row[0]' SELECTED>$row[1]</option>";
								$_POST['tletra1'] = $row[2];
							} else {
								echo "<option style='font-family:$row[2];' value='$row[0]'>$row[1]</option>";
							}
						}
						?>
					</select>
					<select name="flle01" id="flle01" class="tamano02" style="width:18%;float:left;margin-left:2px;text-transform:uppercase;">
						<option value="normal" style="font-style:normal;" <?php if ($_POST['flle01'] == "normal") {
																				echo "SELECTED";
																			} ?>>Normal</option>
						<option value="italic" style="font-style:italic;" <?php if ($_POST['flle01'] == "italic") {
																				echo "SELECTED";
																			} ?>>Italica</option>
						<option value="oblique" style="font-style:oblique;" <?php if ($_POST['flle01'] == "oblique") {
																				echo "SELECTED";
																			} ?>>Cursiva</option>
					</select>
					<input type="number" name="ttle01" id="ttle01" value="<?php echo  $_POST['ttle01']; ?>" class="tamano02" min="20" max="50" step="5" style=" width:10%;float:left; margin-left:2px" />

				</td>
			</tr>
			<tr>
				<td class="tamano01">:&middot; Color Letra: </td>
				<td><input type="color" name="colorl1" id="colorl1" style=" width:100%;float:left; margin-left:2px" value="<?php echo  $_POST['colorl1']; ?>" class="tamano02" title="Color Letra" /></td>
				<td class="tamano01">:&middot; Color Fondo: </td>
				<td><input type="color" name="colorf1" id="colorf1" style=" width:30%;float:left; margin-left:2px" value="<?php echo  $_POST['colorf1']; ?>" class="tamano02" title="Color Fondo" /></td>
				<td></td>
			</tr>
			<tr>
				<td class="tamano01" style="width:2cm;">:&middot; Adjunto:</td>
				<td colspan="4">
					<input type="text" name="nomarch" id="nomarch" style="width:95%" value="<?php echo  $_POST['nomarch'] ?>" class="tamano02" readonly />
					<div class='upload' style="height:24px;float:right !important;">
						<input type="file" name="adjuntom" onChange="document.form2.submit();" title="Cargar Archivo" />
						<img src='imagenes/upload01.png' style="width:23px" />
					</div>
				</td>
			</tr>
			<tr>
				<td class="tamano01" style="width:2cm;">:&middot; Imagen:</td>
				<td colspan="4">
					<input type="text" name="nimagen" id="nimagen" style="width:95%" value="<?php echo  $_POST['nimagen'] ?>" class="tamano02" readonly />
					<div class='upload' style="height:24px;float:right !important;">
						<input type="file" name="adnimagen" id="adnimagen" onChange="document.form2.submit();" title="Cargar Imagen" onMouseMove="despliegaimagen('visible');" onMouseOut="despliegaimagen('hidden');" />
						<img src='imagenes/upload01.png' style="width:23px" />
					</div>
				</td>
			</tr>
			<tr>
				<td class="tamano01" style="width:9%">:&middot; Descripci&oacute;n:</td>
				<td id="areadetexto" colspan="4"><textarea id="gradescr" name="gradescr" onClick="borrarinicio();" style="width:100%; height:150px;resize:none;"><?php echo  $_POST['gradescr']; ?></textarea></td>
			</tr>
			<tr>
				<td class="tamano01" style="width:3.5cm">:&middot; Formato Des.: </td>
				<td colspan="4">
					<select name="tple02" id="tple02" class="tamano02" style="width:30%;float:left;text-transform:uppercase;">
						<?php
						$sqlr = "SELECT * from dominios WHERE nombre_dominio='TIPOS_DE_LETRA' ORDER BY length(valor_inicial),valor_inicial ASC";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($_POST['tple02'] == $row[0]) {
								echo "<option style='font-family:$row[2];' value='$row[0]' SELECTED>$row[1]</option>";
								$_POST['tletra2'] = $row[2];
							} else {
								echo "<option style='font-family:$row[2];' value='$row[0]'>$row[1]</option>";
							}
						}
						?>
					</select>
					<select name="flle02" id="flle02" class="tamano02" style="width:18%;float:left;margin-left:2px;text-transform:uppercase;">
						<option value="normal" style="font-style:normal;" <?php if ($_POST['flle02'] == "normal") {
																				echo "SELECTED";
																			} ?>>Normal</option>
						<option value="italic" style="font-style:italic;" <?php if ($_POST['flle02'] == "italic") {
																				echo "SELECTED";
																			} ?>>Italica</option>
						<option value="oblique" style="font-style:oblique;" <?php if ($_POST['flle02'] == "oblique") {
																				echo "SELECTED";
																			} ?>>Cursiva</option>
					</select>
					<input type="number" name="ttle02" id="ttle02" value="<?php echo  $_POST['ttle02']; ?>" class="tamano02" min="12" max="40" step="1" style="width:10%;float:left; margin-left:2px" />
				</td>
			</tr>
			<tr>
				<td class="tamano01">:&middot; Color Letra: </td>
				<td><input type="color" name="colorl2" id="colorl2" style=" width:100%;float:left; margin-left:2px" value="<?php echo  $_POST['colorl2']; ?>" class="tamano02" title="Color letra" /></td>
				<td class="tamano01">:&middot; Color Fondo: </td>
				<td><input type="color" name="colorf2" id="colorf2" style=" width:30%;float:left; margin-left:2px" value="<?php echo  $_POST['colorf2']; ?>" class="tamano02" title="Color Fondo" /></td>
				<td></td>
			</tr>
			<tr>
				<td class="tamano01" style="width:2.5cm">:&middot; link:</td>
				<td style="width:55%" colspan="4"><input type="text" name="link_nom" id="link_nom" style="width:100%; text-transform:uppercase;" class="tamano02" value="<?php echo  $_POST['link_nom']; ?>" placeholder="Introduce un enlace" onclick="openLink()" /></td>
			</tr>
		</table>
		<input type="hidden" name="tableExists" id="tableExists" value="<?php echo $_POST['tableExists']; ?>" />
		<input type="hidden" name="oculto" id="oculto" value="0" />
		<script>
			//function cargar_imagen
			function preloader() {
				if (document.getElementById) {
					document.getElementById('imagencm').src = document.getElementById('dirimag').value;

					//document.getElementById('vista_previa').innerHTML= "<img id='imagencm' src='"+document.getElementById('dirimag').value+"' style='height:220px; width:200px' >";
				}
			}

			function addLoadEvent(func) {
				var oldonload = window.onload;
				if (typeof window.onload != 'function') {
					window.onload = func;
				} else {
					window.onload = function() {
						if (oldonload) {
							oldonload();
						}
						func();
					}
				}
			}
			addLoadEvent(preloader);
		</script>
		<?php
		if (is_uploaded_file($_FILES['adjuntom']['tmp_name'])) {
			$tipo = $_FILES['adjuntom']['type'];
			$usersave = $_SESSION['cedulausu'];
			try {
				$archivo = basename(App\Storage::uploads()->storeUpload($_FILES['adjuntom'], "informacion/temp/us$usersave/", overwrite: true));
				echo "
						<script>
							document.getElementById('nomarch').value='$archivo';
							despliegamodalm('visible','3','Archivo Adjunto Cargado Con �xito');
						</script>";
			} catch (App\Storage\StorageException) {
				echo "<script>document.getElementById('nomarch').value='';
						despliegamodalm('visible','2','Error Al Cargar el Archivo');</script>";
			}
		}
		if (is_uploaded_file($_FILES['adnimagen']['tmp_name'])) {
			$tipo = $_FILES['adnimagen']['type'];
			$usersave = $_SESSION['cedulausu'];
			try {
				$destino = App\Storage::uploads()->storeUpload($_FILES['adnimagen'], "informacion/temp/us$usersave/", overwrite: true);
				$archivo = basename($destino);
				$destino = App\Storage::uploads()->url($destino);
				echo "
						<script>
							document.getElementById('nimagen').value='$archivo';
							document.getElementById('dirimag').value='$destino';
							document.getElementById('dirimag').scr='$destino';
							despliegamodalm('visible','3','Imagen Cargada Con Exito');
						</script>";
			} catch (App\Storage\StorageException) {
				echo "<script>document.getElementById('nimagen').value='';
						despliegamodalm('visible','2','Error Al Cargar el Archivo');</script>";
			}
		}
		if ($_POST['oculto'] == "1") {
			$codigo = selconsecutivo('infor_interes', 'indices');
			$usersave = $_SESSION['cedulausu'];
			//almacenar en el servidor archivo
			if ($_POST['nomarch'] != "") {
				$adnombre = basename($_POST['nomarch']);
				App\Storage::attempt(fn () => App\Storage::uploads()->copy("informacion/temp/us$usersave/$adnombre", "informacion/adjuntos/$adnombre"));
			}
			//almacenar en el servidor imagen
			if ($_POST['nimagen'] != "") {
				$adnombre = basename($_POST['nimagen']);
				App\Storage::attempt(fn () => App\Storage::uploads()->copy("informacion/temp/us$usersave/$adnombre", "informacion/imagenes/$adnombre"));
			}
			//archivar
			$texnombre = "archivo$codigo.txt";
			App\Storage::attempt(fn () => App\Storage::uploads()->put("informacion/archivos/$texnombre", $_REQUEST['gradescr'] . "\n")) or die("Problemas en la creacion");

			preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechaini'], $fecha);
			$fechai = "$fecha[3]-$fecha[2]-$fecha[1]";
			preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechafin'], $fecha);
			$fechaf = "$fecha[3]-$fecha[2]-$fecha[1]";
			$titulo = $_POST['gratitulo'];
			$creadoPor = $_SESSION['cedulausu'];
			$nombreImagen = $_POST['nimagen'];
			$nombreArchivo = $_POST['nomarch'];
			$estiloLetratitulo = $_POST['tple01'];
			$tipoLetratitulo = $_POST['flle01'];
			$tamanoLetratitulo = $_POST['ttle01'];
			$colorLetratitulo = $_POST['colorl1'];
			$colorFondotitulo = $_POST['colorf1'];
			$estiloLetratexto = $_POST['tple02'];
			$tipoLetratexto = $_POST['flle02'];
			$tamannoLetratexto = $_POST['ttle02'];
			$colorLetratexto = $_POST['colorl2'];
			$colorFondotexto = $_POST['colorf2'];
			$link_con = $_POST['link_nom'];
			$tipo_con = $_POST['conexion'];
			if ($_POST['conexion'] == 'G') {
				$sqlr = "SELECT id, base, usuario FROM infogeneral ORDER BY id ASC";
				$resp = mysqli_query($linkbd, $sqlr);
				while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
					$linkmulti = conectar_Multi($row[1], $row[2]);
					$linkmulti->set_charset("utf8");
					if ($row[0] > 1) {
						$sqlmax = "SELECT MAX(indices) FROM infor_interes ORDER BY id ASC";
						$resmax = mysqli_query($linkmulti, $sqlmax);
						$rowmax = $resmax instanceof \mysqli_result ? mysqli_fetch_row($resmax) : null;
						$codigo = $rowmax + 1;
					}
					$sqlglobal = "INSERT INTO infor_interes VALUES ('$codigo', '$creadoPor', '$titulo', '$nombreImagen', NULL, '$texnombre', NULL, '$fechai', '$fechaf', '$nombreArchivo', 'S', '$estiloLetratitulo', '$tipoLetratitulo', '$tamanoLetratitulo', '$colorLetratitulo ', '$colorFondotitulo', '$estiloLetratexto', '$tipoLetratexto', '$tamannoLetratexto', '$colorLetratexto', '$colorFondotexto', '$link_con', 'G')";
					mysqli_query($linkmulti, $sqlglobal);
				}
				echo "<script>despliegamodalm('visible','1','La información se Guardo con exito');</script>";
			} else {
				$sqlr = "INSERT INTO infor_interes VALUES ('$codigo', '$creadoPor', '$titulo', '$nombreImagen', NULL, '$texnombre', NULL, '$fechai', '$fechaf', '$nombreArchivo', 'S', '$estiloLetratitulo', '$tipoLetratitulo', '$tamanoLetratitulo', '$colorLetratitulo ', '$colorFondotitulo', '$estiloLetratexto', '$tipoLetratexto', '$tamannoLetratexto', '$colorLetratexto', '$colorFondotexto', '$link_con', 'L')";
				if (!mysqli_query($linkbd, $sqlr)) {
					echo "<script>despliegamodalm('visible','2','Error no se almaceno');</script>";
				} else {
					echo "<script>despliegamodalm('visible','1','La información se Guardo con exito');</script>";
				}
			}
		}
		?>
	</form>
	</div>
	</div>
</body>

</html>
<?php
require "comun.inc";
require "funciones.inc";
session_start();
$linkbd = conectar_v7();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>:: IDEAL 10 - Control de activos</title>
	<link href="css/css2.css" rel="stylesheet" type="text/css" />
	<link href="css/css3.css" rel="stylesheet" type="text/css" />
	<script type='text/javascript' src='JQuery/jquery-2.1.4.min.js'></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function despliegamodalm(_valor, _tip, mensa, pregunta, variable) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
				if (document.getElementById('valfocus').value == "2") {
					document.getElementById('valfocus').value = '1';
					document.getElementById('codigo').focus();
					document.getElementById('codigo').select();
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
					case "5":
						document.getElementById('ventanam').src = "ventana-elimina1.php?titulos=" + mensa + "&idresp=" + pregunta + "&variable=" + variable;
						break;
				}
			}
		}

		function funcionmensaje() {
			document.location.href = "acti-depreciaractivos.php";
		}

		function respuestaconsulta(pregunta, variable) {
			switch (pregunta) {
				case "1":
					document.form2.oculto.value = 2;
					document.form2.listar.value = 2;
					document.form2.submit();
					break;
			}
		}

		function validar() {
			document.form2.submit();
		}

		function iratras() {
			document.location.href = "acti-gestiondelosactivos.php";
		}

		function atrasc() {
			var idcodigo = parseFloat(document.form2.codigo.value);
			var nmin = idcodigo - 1;
			if (nmin >= parseFloat(document.form2.valmin.value)) {
				document.location.href = "acti-depreciaractivosvisualizar.php?iddepre=" + nmin;
			} else {
				despliegamodalm('visible', '2', 'No hay listados de activos de depreciaci�n con c�digo menor a ' + idcodigo);
			}
		}

		function adelante() {
			var idcodigo = parseFloat(document.form2.codigo.value);
			var nmax = idcodigo + 1;
			if (nmax <= parseFloat(document.form2.valmax.value)) {
				document.location.href = "acti-depreciaractivosvisualizar.php?iddepre=" + nmax;
			} else {
				despliegamodalm('visible', '2', 'No hay listados de activos de depreciaci�n con c�digo mayor a ' + idcodigo);
			}
		}

		function cambiocodigo() {
			var idcodigo = parseFloat(document.form2.codigo.value);
			var nmax = parseFloat(document.form2.valmax.value);
			if (idcodigo <= nmax) {
				document.location.href = "acti-depreciaractivosvisualizar.php?iddepre=" + idcodigo;
			} else {
				despliegamodalm('visible', '2', 'No existe un listados de activos de depreciaci�n con c�digo ' + idcodigo);
				document.form2.codigo.value = document.form2.codaux.value;
			}
		}

		function excell() {
			document.form2.action = "acti-depreciaractivosexcel.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("acti");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("acti"); ?></tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" onclick="location.href='acti-depreciaractivos.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Agenda</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('acti-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="pdf()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
			<button type="button" onClick='excell()' class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='acti-depreciaractivos.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
	<?php

	if (!$_POST['oculto']) {
		$sqlr = "SELECT MAX(id_dep),MIN(id_dep) FROM actidepactivo_cab";
		$res = mysqli_query($linkbd, $sqlr);
		$row = mysqli_fetch_row($res);
		$_POST['valmax'] = $row[0];
		$_POST['valmin'] = $row[1];
		if ($_GET['iddepre'] != "") {
			$_POST['codigo'] = $_POST['codaux'] = $_GET['iddepre'];
		} else {
			$_POST['codigo'] = $_POST['codaux'] = $_POST['valmax'];
		}
		$sqlr = "SELECT mes,vigencia,fecha,tipo_mov FROM actidepactivo_cab WHERE id_dep='$_POST[codigo]'";
		$res = mysqli_query($linkbd, $sqlr);
		$row = mysqli_fetch_row($res);
		$_POST['fecha'] = date('d-m-Y', strtotime($row[2]));
		$_POST['periodo'] = $row[0];
		$_POST['vigencia'] = $row[1];
	}
	?>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<form name="form2" method="post" action="">
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="10">.: Gestion de Activos - Depreciar</td>
				<td class="cerrar" style="width:7%" onClick="location.href='acti-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td class="saludo1" style="width:2.5cm">Documento:</td>
				<td style="width:12%"><img src="imagenes/back.png" title="Anterior" onClick="atrasc()" class="icobut" />&nbsp;<input type="text" name="codigo" size="5" id="codigo" value="<?php echo $_POST['codigo']; ?>" onKeyUp="return tabular(event,this)" onChange="cambiocodigo();" />&nbsp;<img src="imagenes/next.png" title="Siguiente" onClick="adelante()" class="icobut" /></td>
				<td class="saludo1" style="width:2.5cm">Fecha:</td>
				<td style="width:8%"><input type="text" name="fecha" id="fecha" style="width:80%" value="<?php echo $_POST['fecha']; ?>" readonly /></td>
				<td class="saludo1" style="width:2.5cm">Vigencia:</td>
				<td style="width:8%"><input type="text" name="vigencia" id="vigencia" style="width:80%" value="<?php echo $_POST['vigencia']; ?>" readonly /></td>
				<td class="saludo1" style="width:2.5cm">Mes:</td>
				<td>
					<select name="periodo" id="periodo">
						<?php
						$sqlr = "SELECT * FROM meses WHERE estado='S' ";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = mysqli_fetch_row($resp)) {
							if ($row[0] == $_POST['periodo']) {
								echo "<option value='$row[0]' SELECTED>$row[1]</option>";
							}
						}
						?>
					</select>
				</td>
			</tr>
			<input type="hidden" name="oculto" id="oculto" value="1" />
			<input type="hidden" name="valmin" id="valmin" value="<?php echo $_POST['valmin']; ?>" />
			<input type="hidden" name="valmax" id="valmax" value="<?php echo $_POST['valmax']; ?>" />
			<input type="hidden" name="codaux" id="codaux" value="<?php echo $_POST['codaux']; ?>" />
		</table>
		<div class="subpantalla" style="height:66.5%; width:99.6%; overflow-x:hidden;">
			<?php
			$sqlr = "SELECT placa,fechact,nombre,clase,grupo,tipo,valor,valord,valorad,valdep FROM actidepactivo_det WHERE id_dep='$_POST[codigo]' ORDER BY placa";
			$resp = mysqli_query($linkbd, $sqlr);
			$row = mysqli_fetch_row($resp);
			echo "
					<table class='inicio' id='tabact'>
						<tr><td class='titulos' colspan='11'>Listado de Activos - Depreciar</td></tr>
						<tr>
							<th class='titulos2' style='width:3%'>No</th>
							<th class='titulos2' style='width:10%'>Placa</th>
							<th class='titulos2' style='width:7%'>Fecha Activacion</th>
							<th class='titulos2'>Nombre</th>
							<th class='titulos2' style='width:10%'>Clase</th>
							<th class='titulos2' style='width:10%'>Grupo</th>
							<th class='titulos2' style='width:10%'>Tipo</th>
							<th class='titulos2' style='width:10%'>Valor</th>
							<th class='titulos2' style='width:10%'>Valor Depreciado</th>
							<th class='titulos2' style='width:10%'>Valor por Depreciar</th>
							<th class='titulos2' style='width:10%'>Valor Depreciacion Mensual</th>
						</tr> ";
			$iter = 'zebra1';
			$iter2 = 'zebra2';
			$cont = 1;
			$sumatotdep = $sumvalxdep = $sumvalordep = $sumvaloract = 0;
			while ($row = mysqli_fetch_row($resp)) {
				echo "
						<tr class='$iter'>
							<td>$cont</td>
							<td>$row[0]</td>
							<td>$row[1]</td>
							<td>$row[2]</td>
							<td>$row[3]</td>
							<td>$row[4]</td>
							<td>$row[5]</td>
							<td style='text-align:right;'>" . number_format($row[6], 2, ',', '.') . "</td>
							<td style='text-align:right;'>" . number_format($row[7], 2, ',', '.') . "</td>
							<td style='text-align:right;'>" . number_format($row[8], 2, ',', '.') . "</td>
							<td style='text-align:right;'>" . number_format($row[9], 2, ',', '.') . "</td>
						</tr>";
				$sumvaloract += $row[6];
				$sumvalordep += $row[7];
				$sumvalxdep += $row[8];
				$sumatotdep += $row[9];
				$cont += 1;
				$aux = $iter;
				$iter = $iter2;
				$iter2 = $aux;
			}
			echo "
						<tr class='$iter'>
							<td colspan='7' style='text-align:right;'>Totales:</td>
							<td style='text-align:right;'>" . number_format($sumvaloract, 2, ',', '.') . "</td>
							<td style='text-align:right;'>" . number_format($sumvalordep, 2, ',', '.') . "</td>
							<td style='text-align:right;'>" . number_format($sumvalxdep, 2, ',', '.') . "</td>
							<td style='text-align:right;'>" . number_format($sumatotdep, 2, ',', '.') . "</td>
						</tr>
					</table>";
			?>
		</div>
	</form>
</body>

</html>
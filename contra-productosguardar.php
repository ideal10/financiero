<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
require "comun.inc";
require "funciones.inc";
require "conversor.php";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
if (!checkPermisoLegacy("w", "contra-productosbuscar.php")) {
	header("location: index2");
	die();
}
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="UTF-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>IDEAL 10 - Parametrización</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function validar(codigo) {
			tipo = codigo.split('-');;
			switch (tipo[1]) {
				case "1":
					document.getElementById('codgrupo').value = tipo[0];
					break;
				case "2":
					document.getElementById('codsegmento').value = tipo[0].substring(0, 2);
					break;
				case "3":
					document.getElementById('codfamilia').value = tipo[0].substring(2, 4);
					break;
				case "4":
					document.getElementById('codclases').value = tipo[0].substring(4, 6);
					break;
			}
			document.form1.submit();
		}

		function validarcre(tipo) {
			document.getElementById('letrerog').value = "";
			switch (tipo) {
				case "1":
					document.getElementById('bloqueo1').value = "style='display:none'";
					document.getElementById('bloqueo2').value = "style='width:100%; background-color:#A9A9A9;' disabled";
					document.getElementById('bloqueo3').value = "style='width:100%; background-color:#A9A9A9;' disabled";
					document.getElementById('bloqueo4').value = "style='width:100%; background-color:#A9A9A9;' disabled";
					document.getElementById('bloqueo5').value = "style='width:100%; background-color:#A9A9A9;' disabled";
					document.getElementById('ocultar1').value = "style='width:100%; display:block;'";
					document.getElementById('ocultar2').value = "style='display:none;'";
					document.getElementById('ocultar3').value = "style='display:none;'";
					document.getElementById('ocultar4').value = "style='display:none;'";
					document.getElementById('ocultar5').value = "style='display:none;'";
					document.getElementById('grupo').value = "";
					document.getElementById('segmento').value = "";
					document.getElementById('familia').value = "";
					document.getElementById('clases').value = "";
					document.getElementById('blocodi1').value = "";
					document.getElementById('blocodi2').value = " readonly";
					document.getElementById('blocodi3').value = " readonly";
					document.getElementById('blocodi4').value = " readonly";
					document.getElementById('blocodi5').value = " readonly";
					document.getElementById('codgrupo').value = "00";
					document.getElementById('codsegmento').value = "00";
					document.getElementById('codfamilia').value = "00";
					document.getElementById('codclases').value = "00";
					document.getElementById('codproductos').value = "00";
					break;
				case "2":
					document.getElementById('bloqueo1').value = "style='width:100%;' ";
					document.getElementById('bloqueo2').value = "style='display:none'";
					document.getElementById('bloqueo3').value = "style='width:100%; background-color:#A9A9A9;' disabled";
					document.getElementById('bloqueo4').value = "style='width:100%; background-color:#A9A9A9;' disabled";
					document.getElementById('bloqueo5').value = "style='width:100%; background-color:#A9A9A9;' disabled";
					document.getElementById('ocultar1').value = "style='display:none;'";
					document.getElementById('ocultar2').value = "style='width:100%; display:block;'";
					document.getElementById('ocultar3').value = "style='display:none;'";
					document.getElementById('ocultar4').value = "style='display:none;'";
					document.getElementById('ocultar5').value = "style='display:none;'";
					document.getElementById('segmento').value = "";
					document.getElementById('familia').value = "";
					document.getElementById('clases').value = "";
					document.getElementById('blocodi1').value = " readonly";
					document.getElementById('blocodi2').value = "";
					document.getElementById('blocodi3').value = " readonly";
					document.getElementById('blocodi4').value = " readonly";
					document.getElementById('blocodi5').value = " readonly";
					document.getElementById('codsegmento').value = "00";
					document.getElementById('codfamilia').value = "00";
					document.getElementById('codclases').value = "00";
					document.getElementById('codproductos').value = "00";
					break;
				case "3":
					document.getElementById('bloqueo1').value = "style='width:100%;' ";
					document.getElementById('bloqueo2').value = "style='width:100%;' ";
					document.getElementById('bloqueo3').value = "style='display:none'";
					document.getElementById('bloqueo4').value = "style='width:100%; background-color:#A9A9A9;' disabled";
					document.getElementById('bloqueo5').value = "style='width:100%; background-color:#A9A9A9;' disabled";
					document.getElementById('ocultar1').value = "style='display:none;'";
					document.getElementById('ocultar2').value = "style='display:none;'";
					document.getElementById('ocultar3').value = "style='width:100%; display:block;'";
					document.getElementById('ocultar4').value = "style='display:none;'";
					document.getElementById('ocultar5').value = "style='display:none;'";
					document.getElementById('familia').value = "";
					document.getElementById('clases').value = "";
					document.getElementById('blocodi1').value = " readonly";
					document.getElementById('blocodi2').value = " readonly";
					document.getElementById('blocodi3').value = "";
					document.getElementById('blocodi4').value = " readonly";
					document.getElementById('blocodi5').value = " readonly";
					document.getElementById('codfamilia').value = "00";
					document.getElementById('codclases').value = "00";
					document.getElementById('codproductos').value = "00";
					break;
				case "4":
					document.getElementById('bloqueo1').value = "style='width:100%;' ";
					document.getElementById('bloqueo2').value = "style='width:100%;' ";
					document.getElementById('bloqueo3').value = "style='width:100%;'";
					document.getElementById('bloqueo4').value = "style='display:none'";
					document.getElementById('bloqueo5').value = "style='width:100%; background-color:#A9A9A9;' disabled";
					document.getElementById('ocultar1').value = "style='display:none;'";
					document.getElementById('ocultar2').value = "style='display:none;'";
					document.getElementById('ocultar3').value = "style='display:none;'";
					document.getElementById('ocultar4').value = "style='width:100%; display:block;'";
					document.getElementById('ocultar5').value = "style='display:none;'";
					document.getElementById('clases').value = "";
					document.getElementById('blocodi1').value = " readonly";
					document.getElementById('blocodi2').value = " readonly";
					document.getElementById('blocodi3').value = " readonly";
					document.getElementById('blocodi4').value = "";
					document.getElementById('blocodi5').value = " readonly";
					document.getElementById('codclases').value = "00";
					document.getElementById('codproductos').value = "00";
					break;
				case "5":
					document.getElementById('bloqueo1').value = "style='width:100%;' ";
					document.getElementById('bloqueo2').value = "style='width:100%;' ";
					document.getElementById('bloqueo3').value = "style='width:100%;' ";
					document.getElementById('bloqueo4').value = "style='width:100%;' ";
					document.getElementById('bloqueo5').value = "style='display:none'";
					document.getElementById('ocultar1').value = "style='display:none;'";
					document.getElementById('ocultar2').value = "style='display:none;'";
					document.getElementById('ocultar3').value = "style='display:none;'";
					document.getElementById('ocultar4').value = "style='display:none;'";
					document.getElementById('ocultar5').value = "style='width:100%; display:block;'";
					document.getElementById('blocodi1').value = " readonly";
					document.getElementById('blocodi2').value = " readonly";
					document.getElementById('blocodi3').value = " readonly";
					document.getElementById('blocodi4').value = " readonly";
					document.getElementById('blocodi5').value = "";
					break;
			}
			document.form1.submit();
		}

		function guardar() {
			if (document.getElementById('secrea').value != "") {
				banderin = 0;
				switch (document.getElementById('secrea').value) {
					case "1":
						if ((document.getElementById('ingrupo').value != "") && (document.getElementById('codgrupo').value != "") && (document.getElementById('codgrupo').value != "00")) {
							banderin = 1;
						}
						break;
					case "2":
						if ((document.getElementById('grupo').value != "") && (document.getElementById('codgrupo').value != "") && (document.getElementById('codgrupo').value != "00") && (document.getElementById('insegmento').value != "") && (document.getElementById('codsegmento').value != "") && (document.getElementById('codsegmento').value != "00")) {
							banderin = 1;
						}
						break;
					case "3":
						if ((document.getElementById('grupo').value != "") && (document.getElementById('codgrupo').value != "") && (document.getElementById('codgrupo').value != "00") && (document.getElementById('segmento').value != "") && (document.getElementById('codsegmento').value != "") && (document.getElementById('codsegmento').value != "00") && (document.getElementById('infamilia').value != "") && (document.getElementById('codfamilia').value != "") && (document.getElementById('codfamilia').value != "00")) {
							banderin = 1;
						}
						break;
					case "4":
						if ((document.getElementById('grupo').value != "") && (document.getElementById('codgrupo').value != "") && (document.getElementById('codgrupo').value != "00") && (document.getElementById('segmento').value != "") && (document.getElementById('codsegmento').value != "") && (document.getElementById('codsegmento').value != "00") && (document.getElementById('familia').value != "") && (document.getElementById('codfamilia').value != "") && (document.getElementById('codfamilia').value != "00") && (document.getElementById('inclases').value != "") && (document.getElementById('codclases').value != "") && (document.getElementById('codclases').value != "00")) {
							banderin = 1;
						}
						break;
					case "5":
						if ((document.getElementById('grupo').value != "") && (document.getElementById('codgrupo').value != "") && (document.getElementById('codgrupo').value != "00") && (document.getElementById('segmento').value != "") && (document.getElementById('codsegmento').value != "") && (document.getElementById('codsegmento').value != "00") && (document.getElementById('familia').value != "") && (document.getElementById('codfamilia').value != "") && (document.getElementById('codfamilia').value != "00") && (document.getElementById('inproductos').value != "") && (document.getElementById('codproductos').value != "") && (document.getElementById('codproductos').value != "00")) {
							banderin = 1;
						}
						break;
				}
				if (banderin == 1) {
					despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
				} else {
					despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
				}
			} else {
				despliegamodalm('visible', '2', 'Seleccione el Tipo de Creaci�n');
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
			document.location.href = "contra-productosguardar.php";
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.form1.oculgen.value = 2;
					document.form1.submit();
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
			<div class="d-flex">
			<button type="button" onclick="location.href='contra-productosguardar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='contra-productos.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
	<form name="form1" method="post">
		<?php
		if ($_POST['oculgen'] == "") {
			$_POST['bloqueo1'] = "style='width:100%; background-color:#A9A9A9;' disabled ";
			$_POST['bloqueo2'] = "style='width:100%; background-color:#A9A9A9;' disabled ";
			$_POST['bloqueo3'] = "style='width:100%; background-color:#A9A9A9;' disabled ";
			$_POST['bloqueo4'] = "style='width:100%; background-color:#A9A9A9;' disabled ";
			$_POST['bloqueo5'] = "style='width:100%; background-color:#A9A9A9' disabled ";
			$_POST['ocultar1'] = "style='display:none'";
			$_POST['ocultar2'] = "style='display:none'";
			$_POST['ocultar3'] = "style='display:none'";
			$_POST['ocultar4'] = "style='display:none'";
			$_POST['ocultar5'] = "style='display:none'";
			$_POST['blocodi1'] = " readonly";
			$_POST['blocodi2'] = " readonly";
			$_POST['blocodi3'] = " readonly";
			$_POST['blocodi4'] = " readonly";
			$_POST['blocodi5'] = " readonly";
			$_POST['codgrupo'] = "00";
			$_POST['codsegmento'] = "00";
			$_POST['codfamilia'] = "00";
			$_POST['codclases'] = "00";
			$_POST['codproductos'] = "00";
			$_POST['oculgen'] = 1;
		}
		?>
		<table class="inicio">
			<tr>
				<td colspan="4" class="titulos">Productos Plan de Compras</td>
				<td class="cerrar" style="width:7%;"><a href="para-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1">Tipo de Creaci&oacute;n</td>
				<td>
					<select id="secrea" name="secrea" onChange="validarcre(this.value);">
						<option value=''>Seleccione ...</option>
						<?php
						$sqlr = "SELECT tipo,valor_final FROM dominios WHERE  nombre_dominio='UNSPSC'";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[0] == $_POST['secrea']) {
								echo "<option value=$row[0] SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option value=$row[0]>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>
				<td class="saludo1" style="width:4%;">Codigo</td>
				<td></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:12%;"><?php $dominio = 'UNSPSC';
														$clasificacion = buscadominiov2($dominio, '1');
														echo strtoupper($clasificacion); ?></td>
				<td style="width:40%;">
					<select id="grupo" name="grupo" onChange="validar(this.value)" <?php echo $_POST['bloqueo1']; ?>>
						<option value=''>Seleccione ...</option>
						<?php
						$sqlr = "Select * from productospaa  where tipo='1'  and estado='S' order by tipo,codigo asc";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							$i = "$row[0]-$row[2]";
							if ($i == $_POST['grupo']) {
								echo "<option value=$i SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option value=$i>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
					<input type="text" id="ingrupo" name="ingrupo" value="<?php echo $_POST['ingrupo']; ?>" <?php echo $_POST['ocultar1']; ?>>
				</td>
				<td>
					<input type="text" id="codgrupo" name="codgrupo" value="<?php echo $_POST['codgrupo']; ?>" maxlength="2" size="3px" <?php echo $_POST['blocodi1']; ?>>
				</td>
			</tr>
			<tr>
				<td class="saludo1"><?php $dominio = 'UNSPSC';
									$clasificacion = buscadominiov2($dominio, '2');
									echo strtoupper($clasificacion); ?></td>
				<td>
					<select id="segmento" name="segmento" onChange="validar(this.value)" <?php echo $_POST['bloqueo2']; ?>>
						<option value=''>Seleccione ...</option>
						<?php
						$ngrupo = explode("-", $_POST['grupo']);
						$sqlr = "Select * from productospaa  where tipo='2' and padre='$ngrupo[0]' and estado='S' order by tipo,codigo asc";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							$i = "$row[0]-$row[2]";
							if ($i == $_POST['segmento']) {
								echo "<option value=$i SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option value=$i>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
					<input type="text" id="insegmento" name="insegmento" value="<?php echo $_POST['insegmento']; ?>" <?php echo $_POST['ocultar2']; ?>>
				</td>
				<td>
					<input type="text" id="codsegmento" name="codsegmento" value="<?php echo $_POST['codsegmento']; ?>" maxlength="2" size="3px" <?php echo $_POST['blocodi2']; ?>>
				</td>
			</tr>
			<tr>
				<td class="saludo1"><?php $dominio = 'UNSPSC';
									$clasificacion = buscadominiov2($dominio, '3');
									echo strtoupper($clasificacion); ?></td>
				<td>
					<select id="familia" name="familia" onChange="validar(this.value)" <?php echo $_POST['bloqueo3']; ?>>
						<option value=''>Seleccione ...</option>
						<?php
						$nsegnento = explode("-", $_POST['segmento']);
						$sqlr = "Select * from productospaa  where tipo='3' and padre='$nsegnento[0]' and estado='S' order by tipo,codigo asc";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							$i = "$row[0]-$row[2]";
							if ($i == $_POST['familia']) {
								echo "<option value=$i SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option value=$i>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
					<input type="text" id="infamilia" name="infamilia" value="<?php echo $_POST['infamilia']; ?>" <?php echo $_POST['ocultar3']; ?>>
				</td>
				<td>
					<input type="text" id="codfamilia" name="codfamilia" value="<?php echo $_POST['codfamilia']; ?>" maxlength="2" size="3px" <?php echo $_POST['blocodi3']; ?>>
				</td>
			</tr>
			<tr>
				<td class="saludo1"><?php $dominio = 'UNSPSC';
									$clasificacion = buscadominiov2($dominio, '4');
									echo strtoupper($clasificacion); ?></td>
				<td>
					<select id="clases" name="clases" onChange="validar(this.value)" <?php echo $_POST['bloqueo4']; ?>>
						<option value=''>Seleccione ...</option>
						<?php
						$nfamilia = explode("-", $_POST['familia']);
						$sqlr = "Select * from productospaa  where tipo='4' and padre='$nfamilia[0]' and estado='S' order by tipo,codigo asc";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							$i = "$row[0]-$row[2]";
							if ($i == $_POST['clases']) {
								echo "<option value=$i SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option value=$i>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
					<input type="text" id="inclases" name="inclases" value="<?php echo $_POST['inclases']; ?>" <?php echo $_POST['ocultar4']; ?>>
				</td>
				<td>
					<input type="text" id="codclases" name="codclases" value="<?php echo $_POST['codclases']; ?>" maxlength="2" size="3px" <?php echo $_POST['blocodi4']; ?>>
				</td>
			</tr>
			<tr>
				<td class="saludo1"><?php $dominio = 'UNSPSC';
									$clasificacion = buscadominiov2($dominio, '5');
									echo strtoupper($clasificacion); ?></td>
				<td>
					<select id="productos" name="productos" <?php echo $_POST['bloqueo5']; ?>>
						<option value=''>Seleccione ...</option>
						<?php
						$nclases = explode("-", $_POST['clases']);
						$sqlr = "Select * from productospaa  where tipo='5' and padre='$nclases[0]' and estado='S' order by tipo,codigo asc";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							$i = "$row[0]-$row[2]";
							if ($i == $_POST['productos']) {
								echo "<option value=$i SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option value=$i>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
					<input type="text" id="inproductos" name="inproductos" value="<?php echo $_POST['inproductos']; ?>" <?php echo $_POST['ocultar5']; ?>>
				</td>
				<td>
					<input type="text" id="codproductos" name="codproductos" value="<?php echo $_POST['codproductos']; ?>" maxlength="2" size="3px" <?php echo $_POST['blocodi5']; ?>>
				</td>
			</tr>
		</table>
		<input type="hidden" id="bloqueo1" name="bloqueo1" value="<?php echo $_POST['bloqueo1']; ?>">
		<input type="hidden" id="bloqueo2" name="bloqueo2" value="<?php echo $_POST['bloqueo2']; ?>">
		<input type="hidden" id="bloqueo3" name="bloqueo3" value="<?php echo $_POST['bloqueo3']; ?>">
		<input type="hidden" id="bloqueo4" name="bloqueo4" value="<?php echo $_POST['bloqueo4']; ?>">
		<input type="hidden" id="bloqueo5" name="bloqueo5" value="<?php echo $_POST['bloqueo5']; ?>">
		<input type="hidden" id="ocultar1" name="ocultar1" value="<?php echo $_POST['ocultar1']; ?>">
		<input type="hidden" id="ocultar2" name="ocultar2" value="<?php echo $_POST['ocultar2']; ?>">
		<input type="hidden" id="ocultar3" name="ocultar3" value="<?php echo $_POST['ocultar3']; ?>">
		<input type="hidden" id="ocultar4" name="ocultar4" value="<?php echo $_POST['ocultar4']; ?>">
		<input type="hidden" id="ocultar5" name="ocultar5" value="<?php echo $_POST['ocultar5']; ?>">
		<input type="hidden" id="blocodi1" name="blocodi1" value="<?php echo $_POST['blocodi1']; ?>">
		<input type="hidden" id="blocodi2" name="blocodi2" value="<?php echo $_POST['blocodi2']; ?>">
		<input type="hidden" id="blocodi3" name="blocodi3" value="<?php echo $_POST['blocodi3']; ?>">
		<input type="hidden" id="blocodi4" name="blocodi4" value="<?php echo $_POST['blocodi4']; ?>">
		<input type="hidden" id="blocodi5" name="blocodi5" value="<?php echo $_POST['blocodi5']; ?>">
		<input type="hidden" id="letrerog" name="letrerog" value="<?php echo $_POST['letrerog']; ?>">
		<input type="hidden" id="oculgen" name="oculgen" value="<?php echo $_POST['oculgen']; ?>">
		<?php
		if ($_POST['oculgen'] == "2") {
			$ntr = "";
			if ($_POST['secrea'] == "1") {
				$numcodigo = $_POST['codgrupo'];
				$sqlr = "SELECT nombre FROM productospaa WHERE codigo='$_POST[codgrupo]'";
				$resp = mysqli_query($linkbd, $sqlr);
				$ntr = $resp instanceof \mysqli_result ? mysqli_num_rows($resp) : null;
			} else {
				$numcodigo = $_POST['codsegmento'] . $_POST['codfamilia'] . $_POST['codclases'] . $_POST['codproductos'];
				$sqlr = "SELECT nombre FROM productospaa WHERE codigo='$numcodigo'";
				$resp = mysqli_query($linkbd, $sqlr);
				$ntr = $resp instanceof \mysqli_result ? mysqli_num_rows($resp) : null;
			}
			if ($ntr == 0) {
				switch ($_POST['secrea']) {
					case "1":
						$codpadre = "0";
						$descripcion = $_POST['ingrupo'];
						break;
					case "2":
						$codpadre = $_POST['codgrupo'];
						$descripcion = $_POST['insegmento'];
						break;
					case "3":
						$codpadre = $_POST['codsegmento'] . "000000";
						$descripcion = $_POST['infamilia'];
						break;
					case "4":
						$codpadre = $_POST['codsegmento'] . $_POST['codfamilia'] . "0000";
						$descripcion = $_POST['inclases'];
						break;
					case "5":
						$codpadre = $_POST['codsegmento'] . $_POST['codfamilia'] . $_POST['codclases'] . "00";
						$descripcion = $_POST['inproductos'];
						break;
				}
				$sqlr = "INSERT INTO productospaa (codigo,nombre,tipo,padre,estado) VALUES ('$numcodigo','$descripcion','$_POST[secrea]','$codpadre','S')";
				mysqli_query($linkbd, $sqlr);
				echo "<script>despliegamodalm('visible','1','Proceso de almacenado con Exito');</script>";
			} else {
				echo "Codigo $numcodigo Repetido";
			}
			echo "<script>document.getElementById('oculgen').value=1; </script>";
		}
		?>
	</form>
	</div>
	</div>
</body>

</html>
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
		function validar(tipo) {
			document.getElementById('letrerog').value = "";
			switch (tipo) {
				case "1":
					if (document.getElementById('grupo').value != "") {
						document.getElementById('img1a').value = "style='display:block'";
						document.getElementById('img1b').value = "style='display:none'";
					} else {
						document.getElementById('img1a').value = "style='display:none'";
						document.getElementById('img1b').value = "style='display:block'";
					}
					break;
				case "2":
					if (document.getElementById('segmento').value != "") {
						document.getElementById('img2a').value = "style='display:block'";
						document.getElementById('img2b').value = "style='display:none'";
					} else {
						document.getElementById('img2a').value = "style='display:none'";
						document.getElementById('img2b').value = "style='display:block'";
					}
					break;
				case "3":
					if (document.getElementById('familia').value != "") {
						document.getElementById('img3a').value = "style='display:block'";
						document.getElementById('img3b').value = "style='display:none'";
					} else {
						document.getElementById('img3a').value = "style='display:none'";
						document.getElementById('img3b').value = "style='display:block'";
					}
					break;
				case "4":
					if (document.getElementById('clases').value != "") {
						document.getElementById('img4a').value = "style='display:block'";
						document.getElementById('img4b').value = "style='display:none'";
					} else {
						document.getElementById('img4a').value = "style='display:none'";
						document.getElementById('img4b').value = "style='display:block'";
					}
					break;
				case "5":
					if (document.getElementById('productos').value != "") {
						document.getElementById('img5a').value = "style='display:block'";
						document.getElementById('img5b').value = "style='display:none'";
					} else {
						document.getElementById('img5a').value = "style='display:none'";
						document.getElementById('img5b').value = "style='display:block'";
					}
					break;
			}
			document.form1.submit();
		}

		function modificar(tipo) {
			switch (tipo) {
				case '1':
					document.getElementById('ocultar1').value = "style='width:100%;'";
					document.getElementById('bloqueo1').value = "style='width:100%; display:none;'";
					document.getElementById('modgrupo').value = document.getElementById('modcambio1').value;
					document.getElementById('bloqueo2').value = "style='width:100%;' disabled";
					document.getElementById('bloqueo3').value = "style='width:100%;' disabled";
					document.getElementById('bloqueo4').value = "style='width:100%;' disabled";
					document.getElementById('bloqueo5').value = "style='width:100%;' disabled";
					document.getElementById('img2a').value = "style='display:none'";
					document.getElementById('img2b').value = "style='display:none'";
					document.getElementById('img3a').value = "style='display:none'";
					document.getElementById('img3b').value = "style='display:none'";
					document.getElementById('img4a').value = "style='display:none'";
					document.getElementById('img4b').value = "style='display:none'";
					document.getElementById('img5a').value = "style='display:none'";
					document.getElementById('img5b').value = "style='display:none'";
					document.getElementById('codmod').value = "1";
					break;
				case '2':
					document.getElementById('ocultar2').value = "style='width:100%;'";
					document.getElementById('bloqueo2').value = "style='width:100%; display:none;'";
					document.getElementById('modsegmento').value = document.getElementById('modcambio2').value;
					document.getElementById('bloqueo2').value = "style='width:100%;' disabled";
					document.getElementById('bloqueo3').value = "style='width:100%;' disabled";
					document.getElementById('bloqueo4').value = "style='width:100%;' disabled";
					document.getElementById('bloqueo5').value = "style='width:100%;' disabled";
					document.getElementById('img1a').value = "style='display:none'";
					document.getElementById('img1b').value = "style='display:none'";
					document.getElementById('img3a').value = "style='display:none'";
					document.getElementById('img3b').value = "style='display:none'";
					document.getElementById('img4a').value = "style='display:none'";
					document.getElementById('img4b').value = "style='display:none'";
					document.getElementById('img5a').value = "style='display:none'";
					document.getElementById('img5b').value = "style='display:none'";
					document.getElementById('codmod').value = "2";
					break;
				case '3':
					document.getElementById('ocultar3').value = "style='width:100%;'";
					document.getElementById('bloqueo3').value = "style='width:100%; display:none;'";
					document.getElementById('modfamilia').value = document.getElementById('modcambio3').value;
					document.getElementById('bloqueo1').value = "style='width:100%;' disabled";
					document.getElementById('bloqueo2').value = "style='width:100%;' disabled";
					document.getElementById('bloqueo4').value = "style='width:100%;' disabled";
					document.getElementById('bloqueo5').value = "style='width:100%;' disabled";
					document.getElementById('img1a').value = "style='display:none'";
					document.getElementById('img1b').value = "style='display:none'";
					document.getElementById('img2a').value = "style='display:none'";
					document.getElementById('img2b').value = "style='display:none'";
					document.getElementById('img4a').value = "style='display:none'";
					document.getElementById('img4b').value = "style='display:none'";
					document.getElementById('img5a').value = "style='display:none'";
					document.getElementById('img5b').value = "style='display:none'";
					document.getElementById('codmod').value = "3";
					break;
				case '4':
					document.getElementById('ocultar4').value = "style='width:100%;'";
					document.getElementById('bloqueo4').value = "style='width:100%; display:none;'";
					document.getElementById('modclases').value = document.getElementById('modcambio4').value;
					document.getElementById('bloqueo1').value = "style='width:100%;' disabled";
					document.getElementById('bloqueo2').value = "style='width:100%;' disabled";
					document.getElementById('bloqueo3').value = "style='width:100%;' disabled";
					document.getElementById('bloqueo5').value = "style='width:100%;' disabled";
					document.getElementById('img1a').value = "style='display:none'";
					document.getElementById('img1b').value = "style='display:none'";
					document.getElementById('img2a').value = "style='display:none'";
					document.getElementById('img2b').value = "style='display:none'";
					document.getElementById('img3a').value = "style='display:none'";
					document.getElementById('img3b').value = "style='display:none'";
					document.getElementById('img5a').value = "style='display:none'";
					document.getElementById('img5b').value = "style='display:none'";
					document.getElementById('codmod').value = "4";
					break;
				case '5':
					document.getElementById('ocultar5').value = "style='width:100%;'";
					document.getElementById('bloqueo5').value = "style='width:100%; display:none;'";
					document.getElementById('modproductos').value = document.getElementById('modcambio5').value;
					document.getElementById('bloqueo1').value = "style='width:100%;' disabled";
					document.getElementById('bloqueo2').value = "style='width:100%;' disabled";
					document.getElementById('bloqueo3').value = "style='width:100%;' disabled";
					document.getElementById('bloqueo4').value = "style='width:100%;' disabled";
					document.getElementById('img1a').value = "style='display:none'";
					document.getElementById('img1b').value = "style='display:none'";
					document.getElementById('img2a').value = "style='display:none'";
					document.getElementById('img2b').value = "style='display:none'";
					document.getElementById('img3a').value = "style='display:none'";
					document.getElementById('img3b').value = "style='display:none'";
					document.getElementById('img4a').value = "style='display:none'";
					document.getElementById('img4b').value = "style='display:none'";
					document.getElementById('codmod').value = "5";
					break;
			}
			document.form1.submit();
		}

		function guardar() {
			tipo = document.getElementById('codmod').value;;
			switch (tipo) {
				case '1':
					document.getElementById('oculgen').value = "1";
					break;
				case '2':
					document.getElementById('oculgen').value = "2";
					break;
				case '3':
					document.getElementById('oculgen').value = "3";
					break;
				case '4':
					document.getElementById('oculgen').value = "4";
					break;
				case '5':
					document.getElementById('oculgen').value = "5";
					break;
			}
			document.form1.submit();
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
			document.location.href = "contra-productos.php";
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "":
					break;
				default:
					modificar(pregunta);
			}
		}

		function preguntasmod(tipopreguntas, nombrestipo) {
			var nombrepregunta = "Esta seguro de Modificar " + nombrestipo;
			despliegamodalm('visible', '4', nombrepregunta, tipopreguntas);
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
	<form name="form1" method="post">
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
				<button type="button" onclick="location.href='contra-productosbuscar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
		<?php
		if ($_POST['oculgen'] == "") {
			$_POST['bloqueo1'] = "style='width:100%;' ";
			$_POST['bloqueo2'] = "style='width:100%;' ";
			$_POST['bloqueo3'] = "style='width:100%;' ";
			$_POST['bloqueo4'] = "style='width:100%;' ";
			$_POST['bloqueo5'] = "style='width:100%;' ";
			$_POST['img1a'] = "style='display:none'";
			$_POST['img2a'] = "style='display:none'";
			$_POST['img3a'] = "style='display:none'";
			$_POST['img4a'] = "style='display:none'";
			$_POST['img5a'] = "style='display:none'";
			$_POST['img1b'] = "style='display:block'";
			$_POST['img2b'] = "style='display:block'";
			$_POST['img3b'] = "style='display:block'";
			$_POST['img4b'] = "style='display:block'";
			$_POST['img5b'] = "style='display:block'";
			$_POST['ocultar1'] = "style='display:none'";
			$_POST['ocultar2'] = "style='display:none'";
			$_POST['ocultar3'] = "style='display:none'";
			$_POST['ocultar4'] = "style='display:none'";
			$_POST['ocultar5'] = "style='display:none'";
			$_POST['oculgen'] = "0";
		}
		?>

		<table class="inicio">
			<tr>
				<td colspan="5" class="titulos">Productos Plan de Compras</td>
				<td class="cerrar" style="width:7%;"><a href="para-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:10%;"><?php $dominio = 'UNSPSC';
														$clasificacion = buscadominiov2($dominio, '1');
														echo strtoupper($clasificacion); ?></td>
				<td style="width:40%;">
					<select id="grupo" name="grupo" onChange="validar('1')" <?php echo $_POST['bloqueo1']; ?>>
						<option value=''>Seleccione ...</option>
						<?php
						$sqlr = "Select * from productospaa  where tipo='1'  and estado='S' order by tipo,codigo asc";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[0] == $_POST['grupo']) {
								echo "<option value=$row[0] SELECTED>$row[0] - $row[1]</option>";
								$_POST['modcambio1'] = $row[1];
							} else {
								echo "<option value=$row[0]>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
					<input type="text" id="modgrupo" name="modgrupo" value="<?php echo $_POST['modgrupo']; ?>" <?php echo $_POST['ocultar1']; ?>>
				</td>
				<td style="width:5%;"><a href='#'><img src='imagenes/b_edit.png' onClick="preguntasmod('1','El Grupo: <?php echo $_POST['modcambio1']; ?>')" <?php echo $_POST['img1a']; ?> /><img src='imagenes/b_editd.png' <?php echo $_POST['img1b']; ?> /> </a></td>
				<td></td>
			</tr>
			<tr>
				<td class="saludo1"><?php $dominio = 'UNSPSC';
									$clasificacion = buscadominiov2($dominio, '2');
									echo strtoupper($clasificacion); ?></td>
				<td>
					<select id="segmento" name="segmento" onChange="validar('2')" <?php echo $_POST['bloqueo2']; ?>>
						<option value=''>Seleccione ...</option>
						<?php
						$sqlr = "Select * from productospaa  where tipo='2' and padre='$_POST[grupo]' and estado='S' order by tipo,codigo asc";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[0] == $_POST['segmento']) {
								echo "<option value=$row[0] SELECTED>$row[0] - $row[1]</option>";
								$_POST['modcambio2'] = $row[1];
							} else {
								echo "<option value=$row[0]>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
					<input type="text" id="modsegmento" name="modsegmento" value="<?php echo $_POST['modsegmento']; ?>" <?php echo $_POST['ocultar2']; ?>>
				</td>
				<td style="width:5%;"><a href='#'><img src='imagenes/b_edit.png' onClick="preguntasmod('2','El Segmento: <?php echo $_POST['modcambio2']; ?>')" <?php echo $_POST['img2a']; ?> /><img src='imagenes/b_editd.png' <?php echo $_POST['img2b']; ?> /> </a></td>
				<td></td>
			</tr>
			<tr>
				<td class="saludo1"><?php $dominio = 'UNSPSC';
									$clasificacion = buscadominiov2($dominio, '3');
									echo strtoupper($clasificacion); ?></td>
				<td>
					<select id="familia" name="familia" onChange="validar('3')" <?php echo $_POST['bloqueo3']; ?>>
						<option value=''>Seleccione ...</option>
						<?php
						$sqlr = "Select * from productospaa  where tipo='3' and padre='$_POST[segmento]' and estado='S' order by tipo,codigo asc";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[0] == $_POST['familia']) {
								echo "<option value=$row[0] SELECTED>$row[0] - $row[1]</option>";
								$_POST['modcambio3'] = $row[1];
							} else {
								echo "<option value=$row[0]>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
					<input type="text" id="modfamilia" name="modfamilia" value="<?php echo $_POST['modfamilia']; ?>" <?php echo $_POST['ocultar3']; ?>>
				</td>
				<td style="width:5%;"><a href='#'><img src='imagenes/b_edit.png' onClick="preguntasmod('3','La Familia: <?php echo $_POST['modcambio3']; ?>')" <?php echo $_POST['img3a']; ?> /><img src='imagenes/b_editd.png' onClick="" <?php echo $_POST['img3b']; ?> /> </a></td>
				<td></td>
			</tr>
			<tr>
				<td class="saludo1"><?php $dominio = 'UNSPSC';
									$clasificacion = buscadominiov2($dominio, '4');
									echo strtoupper($clasificacion); ?></td>
				<td>
					<select id="clases" name="clases" onChange="validar('4')" <?php echo $_POST['bloqueo4']; ?>>
						<option value=''>Seleccione ...</option>
						<?php
						$sqlr = "Select * from productospaa where tipo='4' and padre='$_POST[familia]' and estado='S' order by tipo,codigo asc";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[0] == $_POST['clases']) {
								echo "<option value=$row[0] SELECTED>$row[0] - $row[1]</option>";
								$_POST['modcambio4'] = $row[1];
							} else {
								echo "<option value=$row[0]>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
					<input type="text" id="modclases" name="modclases" value="<?php echo $_POST['modclases']; ?>" <?php echo $_POST['ocultar4']; ?>>
				</td>
				<td style="width:5%;"><a href='#'><img src='imagenes/b_edit.png' onClick="preguntasmod('4','La Clase: <?php echo $_POST['modcambio4']; ?>')" <?php echo $_POST['img4a']; ?> /><img src='imagenes/b_editd.png' onClick="" <?php echo $_POST['img4b']; ?> /> </a></td>
				<td></td>
			</tr>
			<tr>
				<td class="saludo1"><?php $dominio = 'UNSPSC';
									$clasificacion = buscadominiov2($dominio, '5');
									echo strtoupper($clasificacion); ?></td>
				<td>
					<select id="productos" name="productos" onChange="validar('5')" <?php echo $_POST['bloqueo5']; ?>>
						<option value=''>Seleccione ...</option>
						<?php
						$sqlr = "Select * from productospaa  where tipo='5' and padre='$_POST[clases]' and estado='S' order by tipo,codigo asc";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[0] == $_POST['productos']) {
								echo "<option value=$row[0] SELECTED>$row[0] - $row[1]</option>";
								$_POST['modcambio5'] = $row[1];
							} else {
								echo "<option value=$row[0]>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
					<input type="text" id="modproductos" name="modproductos" value="<?php echo $_POST['modproductos']; ?>" <?php echo $_POST['ocultar5']; ?>>
				</td>
				<td style="width:5%;"><a href='#'><img src='imagenes/b_edit.png' onClick="preguntasmod('5','El Producto: <?php echo $_POST['modcambio5']; ?>')" <?php echo $_POST['img5a']; ?> /><img src='imagenes/b_editd.png' onClick="" <?php echo $_POST['img5b']; ?> /> </a></td>
				<td></td>
			</tr>
		</table>
		<input type="hidden" id="oculgen" name="oculgen" value="<?php echo $_POST['oculgen']; ?>">
		<input type="hidden" id="codmod" name="codmod" value="<?php echo $_POST['codmod']; ?>">
		<input type="hidden" id="letrerog" name="letrerog" value="<?php echo $_POST['letrerog']; ?>">
		<input type="hidden" id="modcambio1" name="modcambio1" value="<?php echo $_POST['modcambio1']; ?>">
		<input type="hidden" id="modcambio2" name="modcambio2" value="<?php echo $_POST['modcambio2']; ?>">
		<input type="hidden" id="modcambio3" name="modcambio3" value="<?php echo $_POST['modcambio3']; ?>">
		<input type="hidden" id="modcambio4" name="modcambio4" value="<?php echo $_POST['modcambio4']; ?>">
		<input type="hidden" id="modcambio5" name="modcambio5" value="<?php echo $_POST['modcambio5']; ?>">
		<input type="hidden" id="img1a" name="img1a" value="<?php echo $_POST['img1a']; ?>">
		<input type="hidden" id="img2a" name="img2a" value="<?php echo $_POST['img2a']; ?>">
		<input type="hidden" id="img3a" name="img3a" value="<?php echo $_POST['img3a']; ?>">
		<input type="hidden" id="img4a" name="img4a" value="<?php echo $_POST['img4a']; ?>">
		<input type="hidden" id="img5a" name="img5a" value="<?php echo $_POST['img5a']; ?>">
		<input type="hidden" id="img1b" name="img1b" value="<?php echo $_POST['img1b']; ?>">
		<input type="hidden" id="img2b" name="img2b" value="<?php echo $_POST['img2b']; ?>">
		<input type="hidden" id="img3b" name="img3b" value="<?php echo $_POST['img3b']; ?>">
		<input type="hidden" id="img4b" name="img4b" value="<?php echo $_POST['img4b']; ?>">
		<input type="hidden" id="img5b" name="img5b" value="<?php echo $_POST['img5b']; ?>">
		<input type="hidden" id="ocultar1" name="ocultar1" value="<?php echo $_POST['ocultar1']; ?>">
		<input type="hidden" id="ocultar2" name="ocultar2" value="<?php echo $_POST['ocultar2']; ?>">
		<input type="hidden" id="ocultar3" name="ocultar3" value="<?php echo $_POST['ocultar3']; ?>">
		<input type="hidden" id="ocultar4" name="ocultar4" value="<?php echo $_POST['ocultar4']; ?>">
		<input type="hidden" id="ocultar5" name="ocultar5" value="<?php echo $_POST['ocultar5']; ?>">
		<input type="hidden" id="bloqueo1" name="bloqueo1" value="<?php echo $_POST['bloqueo1']; ?>">
		<input type="hidden" id="bloqueo2" name="bloqueo2" value="<?php echo $_POST['bloqueo2']; ?>">
		<input type="hidden" id="bloqueo3" name="bloqueo3" value="<?php echo $_POST['bloqueo3']; ?>">
		<input type="hidden" id="bloqueo4" name="bloqueo4" value="<?php echo $_POST['bloqueo4']; ?>">
		<input type="hidden" id="bloqueo5" name="bloqueo5" value="<?php echo $_POST['bloqueo5']; ?>">
		<?php
		if ($_POST['oculgen'] != "" && $_POST['oculgen'] != "0") {
			switch ($_POST['oculgen']) {

				case '1':
					$sqlr = "UPDATE productospaa SET nombre='$_POST[modgrupo]' WHERE codigo='$_POST[grupo]'";
					mysqli_query($linkbd, $sqlr);
					$nommod = "El GRUPO";
					break;
				case '2':
					$sqlr = "UPDATE productospaa SET nombre='$_POST[modsegmento]' WHERE codigo='$_POST[segmento]'";
					mysqli_query($linkbd, $sqlr);
					$nommod = "El SEGMENTO";
					break;
				case '3':
					echo $_POST['familia'] . "-" . $_POST['modfamilia'];
					$sqlr = "UPDATE productospaa SET nombre='$_POST[modfamilia]' WHERE codigo='$_POST[familia]'";
					mysqli_query($linkbd, $sqlr);
					$nommod = "La FAMILIA";
					break;
				case '4':
					$sqlr = "UPDATE productospaa SET nombre='$_POST[modclases]' WHERE codigo='$_POST[clases]'";
					mysqli_query($linkbd, $sqlr);
					$nommod = "La CLASE";
					break;
				case '5':
					$sqlr = "UPDATE productospaa SET nombre='$_POST[modproductos]' WHERE codigo='$_POST[productos]'";
					mysqli_query($linkbd, $sqlr);
					$nommod = "El PRODUCTO";
					break;
			}
			$mensajemod = "Se Modifico con Exito " . $nommod;
			echo "<script>despliegamodalm('visible','1','$mensajemod');</script>";
		}
		?>
	</form>
	</div>
	</div>
</body>

</html>
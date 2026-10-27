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
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
	<meta name="viewport" content="user-scalable=no">
	<title>:: IDEAL 10 - Meci Calidad</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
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
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onClick="document.form2.submit();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
		</div>
	<form name="form2" method="post" action="meci-insparticipacionreporte.php" enctype="multipart/form-data">
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="4" style="width:95%">:: Buscar Estrucctura Organizacional </td>
				<td class="cerrar" style="width:5%"><a href="meci-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td style="width:9%" class="saludo1">Clase Proceso:</td>
				<td style="width:11%">
					<select name="proceso" id="proceso" onKeyUp="return tabular(event,this)" style="width:95%;" onChange="document.form2.submit();">
						<option value="" <?php if ($_POST['proceso'] == '') {
												echo "SELECTED";
											} ?>>....</option>
						<option value="CCI" <?php if ($_POST['proceso'] == 'CCI') {
												echo "SELECTED";
											} ?>>Comit&eacute; Coordinador CI</option>
						<option value="RAD" <?php if ($_POST['proceso'] == 'RAD') {
												echo "SELECTED";
											} ?>>Alta Direcci&oacute;n</option>
						<option value="REM" <?php if ($_POST['proceso'] == 'REM') {
												echo "SELECTED";
											} ?>>Equipo Meci</option>
						<option value="CPE" <?php if ($_POST['proceso'] == 'CPE') {
												echo "SELECTED";
											} ?>>Protocolos Eticos</option>
					</select>
				</td>
				<td style="width:10%;"></td>
				<td style="width:43%;"></td>
			</tr>
		</table>
		<input name="idclase" id="idclase" type="hidden" value="<?php echo $_POST['idclase'] ?>">
		<input name="contador" id="contador" type="hidden" value="<?php echo $_POST['contador'] ?>">
		<input name="archdel" id="archdel" type="hidden" value="<?php echo $_POST['archdel'] ?>">
		<input name="ocudelplan" id="ocudelplan" type="hidden" value="<?php echo $_POST['ocudelplan'] ?>">
		<div class="subpantallac5" style="height:68%; width:99.5%; overflow-x:hidden">
			<?php
			if ($_POST['proceso'] != "") {
				switch ($_POST['proceso']) {
					case 'CCI':
						$clase = "Comit&eacute; Coordinador CI";
						break;
					case 'RAD':
						$clase = "Alta Direcci&oacute;n";
						break;
					case 'REM':
						$clase = "Equipo Meci";
						break;
				}
				if ($_POST['proceso'] != "CPE") {
					$sqlr = "SELECT * FROM mecinsparticipacion WHERE clase='" . $_POST['proceso'] . "'  ORDER BY id ASC";
					$resp = mysqli_query($linkbd, $sqlr);
					$ntr = mysqli_num_rows($resp);
					$con = 1;
					$iter = 'saludo1';
					$iter2 = 'saludo2';
					echo "
								<table class='inicio' align='center' width='80%'>
									<tr>
										<td colspan='8' class='titulos'>.: Resultados Busqueda:</td>
									</tr>
									<tr class='saludo3'>
										<td colspan='8'>Encontrados: $ntr</td>
									</tr>
									<tr>
										<td class='titulos' style='width:4%;'>N&deg;</td>
										<td class='titulos' style='width:15%;'>Clase</td>
										<td class='titulos' style='width:10%;'>Documento</td>
										<td class='titulos' style='width:30%;'>Nombre</td>
										<td class='titulos' style='width:15%;'>Cargo</td>
										<td class='titulos' style='width:8%;'>Fecha Inicio</td>
										<td class='titulos' style='width:8%;'>Fecha Retiro</td>
										<td class='titulos' style='width:6%;'>Estado</td>

									</tr>";
					while ($row = mysqli_fetch_row($resp)) {
						if ($row[6] == 'S') {
							$imgsem = "src='imagenes/sema_verdeON.jpg' title='Activo'";
						} else {
							$imgsem = "src='imagenes/sema_rojoON.jpg' title='Inactivo'";
						}
						$nombre = buscaresponsable($row[2]);
						$fechai = date("d-m-Y", strtotime($row[4]));
						$fechar = date("d-m-Y", strtotime($row[5]));
						$sqlrcg = "SELECT nombre FROM mecivariables WHERE id='" . $row[3] . "'";
						$rowcg = mysqli_fetch_row(mysqli_query($linkbd, $sqlrcg));
						echo "
									<tr class='$iter'>	
										<td>$con</td>
										<td>$clase</td>
										<td>$row[2]</td>
										<td>" . substr(ucwords(strtolower(str_replace("&lt;br/&gt;", "\n", $nombre))), 0, 80) . "</td>
										<td>$rowcg[0]</td>
										<td>$fechai</td>
										<td>$fechar</td>
										<td style='text-align:center;'><img $imgsem style='width:20px'/></td>
									</tr>";
						$con += 1;
						$aux = $iter;
						$iter = $iter2;
						$iter2 = $aux;
					}
					echo "</table>";
				} else {
					$sqlr = "SELECT * FROM meciprotocoloseticos ORDER BY id ASC";
					$resp = mysqli_query($linkbd, $sqlr);
					$ntr = mysqli_num_rows($resp);
					$contad = 0;
					$con = 1;
					$iter = 'saludo1';
					$iter2 = 'saludo2';
					echo "
								<table class='inicio' align='center' width='80%'>
									<tr>
										<td colspan='8' class='titulos'>.: Resultados Busqueda:</td>
									</tr>
									<tr class='saludo3'>
										<td colspan='8'>Encontrados: $ntr</td>
									</tr>
									<tr>
										<td class='titulos2' style='width:4%'>Item</td>
										<td class='titulos2' style='width:10%'>Clase</td>
										<td class='titulos2' style='width:39%'>Descripci&oacute;n</td>
										<td class='titulos2' style='width:8%'>Fecha</td>
										<td class='titulos2' style='width:8%' colspan='2'>Documentos</td>
										<td class='titulos2' style='width:6%'>Estado</td>

									</tr>";
					while ($row = mysqli_fetch_row($resp)) {
						if ($row[5] == 'S') {
							$imgsem = "src='imagenes/sema_verdeON.jpg' title='Activo'";
						} else {
							$imgsem = "src='imagenes/sema_rojoON.jpg' title='Inactivo'";
						}
						$nombre = buscaresponsable($row[2]);
						$fecha = date("d-m-Y", strtotime($row[2]));
						if ($row[4] != "") {
							$bdescargar = '<a href="informacion/protocolos_eticos/' . $row[4] . '" target="_blank" ><img src="imagenes/descargar.png" title="Descargar: ' . $row[4] . '" ></a>';
						} else {
							$bdescargar = '<img src="imagenes/del4.png" title="Sin Archivo" >';
						}
						$contad++;
						echo "
									<tr class='$iter'>	
										<td>$con</td>
										<td>Protocolo Etico</td>
										<td>" . substr(ucfirst(strtolower(str_replace("&lt;br/&gt;", "\n", $row[3]))), 0, 80) . "</td>
										<td>$fecha</td>
										<td style='text-align:center;'>" . $bdescargar . "</td>
										<td style='text-align:center;'>" . traeico($row[4]) . "</td>
										<td style='text-align:center;'><img $imgsem style='width:20px'/></td>
									</tr>";
						$con += 1;
						$aux = $iter;
						$iter = $iter2;
						$iter2 = $aux;
					}
					echo "</table>";
				}
			}
			?>
		</div>
		<input type="hidden" name="cambioestado" id="cambioestado" value="<?php echo $_POST['cambioestado']; ?>">
		<input type="hidden" name="nocambioestado" id="nocambioestado" value="<?php echo $_POST['nocambioestado']; ?>">
		<input type="hidden" name="idestado" id="idestado" value="<?php echo $_POST['idestado']; ?>">
	</form>
</body>

</html>
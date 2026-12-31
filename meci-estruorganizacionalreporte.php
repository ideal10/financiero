<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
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
	<title>IDEAL 10 - Herramientas MIPG</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'meci']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'meci']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='meci-estruorganizacional.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<form name="form2" method="post" action="meci-estruorganizacionalreporte.php" enctype="multipart/form-data">
		<?php if ($_POST['oculto'] == "") {
			$_POST['ocublo'] = "visibility:hidden;";
			$_POST['oculto'] = "0";
		} ?>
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
												$_POST['ocublo'] = "visibility:hidden;";
											} ?>>....</option>
						<option value="VIS" <?php if ($_POST['proceso'] == 'VIS') {
												echo "SELECTED";
												$_POST['ocublo'] = "visibility:hidden;";
											} ?>>Visi&oacute;n</option>
						<option value="MIS" <?php if ($_POST['proceso'] == 'MIS') {
												echo "SELECTED";
												$_POST['ocublo'] = "visibility:hidden;";
											} ?>>Misi&oacute;n</option>
						<option value="OBJ" <?php if ($_POST['proceso'] == 'OBJ') {
												echo "SELECTED";
												$_POST['ocublo'] = "visibility:hidden;";
											} ?>>Objetivos</option>
						<option value="MCL" <?php if ($_POST['proceso'] == 'MCL') {
												echo "SELECTED";
												$_POST['ocublo'] = "visibility:visible;";
											} ?>>Marco Legal</option>
					</select>
				</td>
				<td class="saludo1" style="width:10%; <?php echo $_POST['ocublo']; ?>">Clase Normativa:</td>
				<td style="width:43%; <?php echo $_POST['ocublo']; ?>">
					<select name="normativa" id="normativa" style="width:30%;" onChange="document.form2.submit();">
						<option value="" <?php if ($_POST['normativa'] == '') {
												echo "SELECTED";
											} ?>>...</option>
						<?php
						$sqlr = "SELECT * FROM mecivariables WHERE clase='NML' ORDER BY id ASC";
						$res = mysqli_query($linkbd, $sqlr);
						while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
							echo "<option value=$row[0] ";
							$i = $row[0];
							if ($i == $_POST['normativa']) {
								echo "SELECTED";
								$_POST['normativa'] = $row[0];
							}
							echo ">" . $row[0] . " - " . $row[1] . " </option>";
						}
						?>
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
			$crit1 = " ";
			$crit2 = " ";
			if ($_POST['proceso'] != "") {
				if ($_POST['proceso'] != "MCL") {
					if ($_POST['proceso'] != "") {
						$crit1 = " AND clase='$_POST[proceso]' ";
					}
					$sqlr = "SELECT * FROM meciestructuraorg WHERE estado<>'' " . $crit1 . $crit2 . " ORDER BY id DESC";
					$resp = mysqli_query($linkbd, $sqlr);
					$ntr = $resp instanceof \mysqli_result ? mysqli_num_rows($resp) : null;
					$con = 1;
					$iter = 'saludo1';
					$iter2 = 'saludo2';
					echo "
								<table class='inicio' align='center' width='80%'>
									<tr>
										<td colspan='6' class='titulos'>.: Resultados Busqueda:</td>
									</tr>
									<tr class='saludo3'>
										<td colspan='6'>Encontrados: $ntr</td>
									</tr>
									<tr>
										<td class='titulos2' style='width:4%'>Item</td>
										<td class='titulos2' style='width:10%'>Clase</td>
										<td class='titulos2' style='width:41%'>Descripci&oacute;n</td>
										<td class='titulos2' style='width:8%'>Versi&oacute;n</td>
										<td class='titulos2' style='width:8%'>Fecha</td>
										<td class='titulos2' style='width:8%'>Estado</td>
									</tr>";
					while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
						switch ($row[1]) {
							case "VIS":
								$clase = "Visi&oacute;n";
								break;
							case "MIS":
								$clase = "Misi&oacute;n";
								break;
							case "OBJ":
								$clase = "Objetivos";
								break;
							case "MCL":
								$clase = "Marco Legal";
								break;
						}
						if ($row[5] == 'S') {
							$imgsem = "src='imagenes/sema_verdeON.jpg' title='Activo'";
						} else {
							$imgsem = "src='imagenes/sema_rojoON.jpg' title='Inactivo'";
						}

						echo "
									<tr class='$iter'>	
										<td>$con</td>
										<td>$clase</td>
										<td>" . substr(ucwords(strtolower(str_replace("&lt;br/&gt;", "\n", $row[4]))), 0, 80) . "</td>
										<td>$row[2]</td>
										<td>" . date("d-m-Y", strtotime($row[3])) . "</td>
										<td style='text-align:center;'><img $imgsem style='width:20px'/></td>
									</tr>";
						$con += 1;
						$aux = $iter;
						$iter = $iter2;
						$iter2 = $aux;
					}
					echo "</table>";
				} else {
					$contad = 0;
					if ($_POST['normativa'] != "") {
						$crit1 = " AND idnormativa='$_POST[normativa]' ";
					}
					$sqlr = "SELECT * FROM meciestructuraorg_marcolegal WHERE estado<>'' " . $crit1 . " ORDER BY id DESC";
					$resp = mysqli_query($linkbd, $sqlr);
					$ntr = $resp instanceof \mysqli_result ? mysqli_num_rows($resp) : null;
					$con = 1;
					$iter = 'saludo1';
					$iter2 = 'saludo2';
					echo "
								<table class='inicio' align='center' width='80%'>
									<tr>
										<td colspan='7' class='titulos'>.: Resultados Busqueda:</td>
									</tr>
									<tr class='saludo3'>
										<td colspan='7'>Encontrados: $ntr</td>
									</tr>
									<tr>
										<td class='titulos2' style='width:4%'>Item</td>
										<td class='titulos2' style='width:10%'>Clase</td>
										<td class='titulos2' style='width:41%'>Descripci&oacute;n</td>
										<td class='titulos2' style='width:8%'>Fecha</td>
										<td class='titulos2' style='width:8%' colspan='2'>Documentos</td>
										<td class='titulos2' style='width:4%'>Estado</td>
									</tr>";
					while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
						$sqlrdoc = "SELECT descripcion FROM mecinormativa WHERE id='$row[2]'";
						$rowdoc = ($legacyQueryResult = mysqli_query($linkbd, $sqlrdoc)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
						if ($row[5] != "") {
							$bdescargar = '<a href="' . htmlspecialchars(App\Storage::uploads()->url("informacion/marco_legal/" . basename($row[5]))) . '" target="_blank" ><img src="imagenes/descargar.png" title="Descargar: ' . $row[5] . '" ></a>';
						} else {
							$bdescargar = '<img src="imagenes/del4.png" title="Sin Archivo">';
						}
						switch ($row[6]) {
							case "S":
								$imgsem = "src='imagenes/sema_verdeON.jpg' title='Vigente'";
								break;
							case "N":
								$imgsem = "src='imagenes/sema_rojoON.jpg' title='No Vigente'";
								break;
							case "M":
								$clase = "Objetivos";
								break;
							case "F":
								$clase = "Marco Legal";
								break;
						}
						$contad++;
						echo "
									<tr class='$iter'>	
										<td>$con</td>
										<td>$rowdoc[0]</td>
										<td>$row[4]</td>
										<td>" . date("d-m-Y", strtotime($row[3])) . "</td>
										<td style='text-align:center;'>" . $bdescargar . "</td>
										<td style='text-align:center;'>" . traeico($row[5]) . "</td>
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
		<input type="hidden" name="oculto" id="oculto" value="<?php echo $_POST['oculto']; ?>">
		<input type="hidden" name="ocublo" id="ocublo" value="<?php echo $_POST['ocublo']; ?>">
	</form>
	</div>
	</div>
</body>

</html>
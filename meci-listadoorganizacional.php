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
	<script>
		function excell() {
			var tinfo = document.form2.proceso.value;
			if (tinfo == 0) {

			} else {
				document.form2.action = "meci-listadoorganizacionalexcel.php";
				document.form2.target = "_BLANK";
				document.form2.submit();
				document.form2.action = "";
				document.form2.target = "";
			}
		}

		function pdf() {
			var tinfo = document.form2.proceso.value;
			if (tinfo == 0) {

			} else {
				document.form2.action = "pdfmeci-listadoorganizacional.php";
				document.form2.target = "_BLANK";
				document.form2.submit();
				document.form2.action = "";
				document.form2.target = "";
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
			<button type="button" onClick="mypop=window.open('meci-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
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
		</div>
	<form name="form2" method="post" action="meci-listadoorganizacional.php" enctype="multipart/form-data">
		<?php
		if ($_POST['oculto'] == "") {
			$_POST['proceso'] = 'TODO';
			$_POST['ocublo'] = "visibility:hidden;";
			$_POST['oculto'] = "0";
		}
		?>
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="4" style="width:95%">:: Buscar Estrucctura Organizacional </td>
				<td class="cerrar" style="width:5%" onclick="location.href='meci-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td style="width:9%" class="saludo1">Clase Proceso:</td>
				<td style="width:11%">
					<select name="proceso" id="proceso" onKeyUp="return tabular(event,this)" style="width:95%;" onChange="document.form2.submit();">
						<option value="TODO" <?php if ($_POST['proceso'] == 'TODO') {
													echo "SELECTED";
													$_POST['ocublo'] = "visibility:hidden;";
												} ?>>Todos</option>
						<option value="VIS" <?php if ($_POST['proceso'] == 'VIS') {
												echo "SELECTED";
												$_POST['ocublo'] = "visibility:hidden;";
											} ?>>Visi&oacute;n</option>
						<option value="MIS" <?php if ($_POST['proceso'] == 'MIS') {
												echo "SELECTED";
												$_POST['ocublo'] = "visibility:hidden;";
											} ?>>Misi&oacute;n</option>
						<option value="PCL" <?php if ($_POST['proceso'] == 'PCL') {
												echo "SELECTED";
												$_POST['ocublo'] = "visibility:hidden;";
											} ?>>Politicas de Calidad</option>
						<option value="OBJ" <?php if ($_POST['proceso'] == 'OBJ') {
												echo "SELECTED";
												$_POST['ocublo'] = "visibility:hidden;";
											} ?>>Objetivos</option>
					</select>
				</td>
				<td class="saludo1" style="width:10%; <?php echo $_POST['ocublo']; ?>">Clase Normativa:</td>
				<td style="width:43%; <?php echo $_POST['ocublo']; ?>"></td>
			</tr>
		</table>
		<input name="idclase" id="idclase" type="hidden" value="<?php echo $_POST['idclase'] ?>">
		<input name="contador" id="contador" type="hidden" value="<?php echo $_POST['contador'] ?>">
		<input name="archdel" id="archdel" type="hidden" value="<?php echo $_POST['archdel'] ?>">
		<input name="ocudelplan" id="ocudelplan" type="hidden" value="<?php echo $_POST['ocudelplan'] ?>">
		<div class="subpantallac5" style="height:68%; width:99.5%; overflow-x:hidden">
			<?php
			$crit1 = " ";
			if ($_POST['proceso'] != "TODO") {
				if ($_POST['proceso'] != "TODO") {
					$crit1 = " AND clase='$_POST[proceso]' ";
				}
				$sqlr = "SELECT * FROM meciestructuraorg WHERE estado<>'' " . $crit1 . " ORDER BY id DESC";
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
										<td class='titulos2' style='width:4%'>Item</td>
										<td class='titulos2' style='width:10%'>Clase</td>
										<td class='titulos2' style='width:41%'>Descripci&oacute;n</td>
										<td class='titulos2' style='width:8%'>Versi&oacute;n</td>
										<td class='titulos2' style='width:8%'>Fecha</td>
										<td class='titulos2' style='width:8%'>Estado</td>
									</tr>";
				while ($row = mysqli_fetch_row($resp)) {
					switch ($row[1]) {
						case "VIS":
							$clase = "Visi&oacute;n";
							break;
						case "MIS":
							$clase = "Misi&oacute;n";
							break;
						case "PCL":
							$clase = "Politica de Calidad";
							break;
						case "OBJ":
							$clase = "Objetivos";
							break;
					}
					if ($row[5] == 'S') {
						$imgsem = "src='imagenes/sema_verdeON.jpg' title='Activo'";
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
					}
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
				}
				echo "</table>";
			} else {

				$sqlr = "SELECT * FROM meciestructuraorg WHERE estado<>'' ORDER BY clase DESC";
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
									<td class='titulos2' style='width:4%'>Item</td>
									<td class='titulos2' style='width:10%'>Clase</td>
									<td class='titulos2' style='width:41%'>Descripci&oacute;n</td>
									<td class='titulos2' style='width:8%'>Versi&oacute;n</td>
									<td class='titulos2' style='width:8%'>Fecha</td>
									<td class='titulos2' style='width:8%'>Estado</td>
								</tr>";
				while ($row = mysqli_fetch_row($resp)) {
					switch ($row[1]) {
						case "VIS":
							$clase = "Visi&oacute;n";
							break;
						case "MIS":
							$clase = "Misi&oacute;n";
							break;
						case "PCL":
							$clase = "Politica de Calidad";
							break;
						case "OBJ":
							$clase = "Objetivos";
							break;
					}
					if ($row[5] == 'S') {
						$imgsem = "src='imagenes/sema_verdeON.jpg' title='Activo'";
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
					}
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
				}
				echo "</table>";
			}
			?>
		</div>
		<input type="hidden" name="oculto" id="oculto" value="<?php echo $_POST['oculto']; ?>">
		<input type="hidden" name="ocublo" id="ocublo" value="<?php echo $_POST['ocublo']; ?>">
	</form>
</body>

</html>
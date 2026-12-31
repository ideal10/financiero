<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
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
	<title>IDEAL 10 - Tesoreria</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo filemtime('JQuery/jquery-2.1.4.min.js'); ?>"></script>
	<script>
		function pdf() {
			document.form2.action = "pdfbalance.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function guardar() {
			let version = document.getElementById('versionini').value;
			let lininicial = document.getElementById('lineaini').value;
			let nomarch = document.getElementById('nomarch').value;
			if (version.trim() != '' && lininicial.trim() != '' && nomarch.trim() != '') {
				Swal.fire({
					icon: 'question',
					title: '¿Esta seguro de cargar este archivo de codigos CIIU?',
					showDenyButton: true,
					confirmButtonText: 'Guardar',
					confirmButtonColor: '#01CC42',
					denyButtonText: 'Cancelar',
					denyButtonColor: '#FF121A',
				}).then(
					(result) => {
						if (result.isConfirmed) {
							document.getElementById('oculto').value = '2';
							document.form2.submit();
						} else if (result.isDenied) {
							Swal.fire({
								icon: 'info',
								title: 'No se cargo el archivo',
								confirmButtonText: 'Continuar',
								confirmButtonColor: '#FF121A',
								timer: 2500
							});
						}
					}
				)
			} else {
				Swal.fire({
					icon: 'error',
					title: 'Error!',
					text: 'Faltan información para cargar el archivo',
					confirmButtonText: 'Continuar',
					confirmButtonColor: '#FF121A',
					timer: 2500
				});
			}
		}

		function cargararchivo() {
			document.getElementById('oculto').value = '3'
			document.form2.submit();
		}
	</script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="location.href='teso-importaciiu.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="location.href='teso-buscaactividades.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<form action="teso-importaciiu.php" method="post" enctype="multipart/form-data" name="form2">
		<?php
		if (!$_POST['oculto']) {
			$_POST['lineaini'] = 0;
			$sql = "SELECT MAX(version) FROM codigosciiu";
			$res = mysqli_query($linkbd, $sql);
			$row = ($res ? mysqli_fetch_row($res) : null);
			$_POST['versionini'] = $row[0] + 1;
		}
		?>
		<table class="inicio ancho">
			<tr>
				<td class="titulos" colspan="7">.: Importar Códigos CIIU</td>
				<td class="cerrar" style="width:7%" onClick="location.href='teso-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td class="tamano01" style="width:2cm;">Version: </td>
				<td style="width:5%"><input type="text" name="versionini" id="versionini" style="width:100%" value="<?php echo $_POST['versionini']; ?>" /></td>
				<td class="tamano01" style="width:2cm;">Linea Inicial: </td>
				<td style="width:5%"><input type="text" name="lineaini" id="lineaini" style="width:100%" value="<?php echo $_POST['lineaini']; ?>" /></td>
				<td class="tamano01" style="width:3.5cm;">Seleccione Archivo: </td>
				<td style="width:35%"><input type="text" name="nomarch" id="nomarch" style="width:100%" value="<?php echo $_POST['nomarch']; ?>" readonly /></td>
				<td>
					<div class='upload' style="height: 23px">
						<input type="file" name="archivotexto" id="archivotexto" onChange="cargararchivo()" style='cursor:pointer;' title='Cargar Documento' accept=".csv">
						<img src='imagenes/upload01.png' style="width:22px">
					</div>
				</td>
			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="1">
		<div class="subpantalla">
			<?php
			$oculto = $_POST['oculto'];
			if ($_POST['oculto'] == '3') {
				if (is_uploaded_file($_FILES['archivotexto']['tmp_name'])) {
					try {
						$rutaArchivo = App\Storage::uploads()->storeUpload($_FILES['archivotexto'], 'archivos', overwrite: true);
						$archivo = basename($rutaArchivo);
						echo "<script>document.getElementById('nomarch').value=" . json_encode($archivo, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ";</script>";
						$archivoF = App\Storage::uploads()->localPath($rutaArchivo);
					} catch (App\Storage\StorageException) {
						$archivoF = '';
					}
				}
				$fich = $archivoF;
				$contenido = fopen($fich, "r+");
				$lineas = 0;
				$iter = 'saludo1a';
				$iter2 = 'saludo2';
				echo "
						<table class='tablamv'>
							<thead>
								<tr>
									<th class='titulosnew02'>.: Resultados Busqueda:</th>
								</tr>
								<tr>
									<th class='titulosnew00' style='width:5%;'>Linea</th>
									<th class='titulosnew00' style='width:5%;'>División</th>
									<th class='titulosnew00' style='width:5%;'>Grupo</th>
									<th class='titulosnew00' style='width:5%;'>Código</th>
									<th class='titulosnew00' >Nombre</th>
								</tr>
							</thead>
							<tbody>";
				while ($lineas < $_POST['lineaini'] && !feof($contenido)) {

					fgets($contenido);
					$lineas++;
				}
				while (!feof($contenido)) {
					$buffer = fgets($contenido, 4096);
					$datos = explode(";", $buffer);
					echo "
								<tr class='$iter'>
									<td  style='text-align:center; width:5%;'>$lineas</td>
									<td  style='text-align:center; width:5%;'>" . trim($datos[0]) . "</td>
									<td  style='text-align:center; width:5%;'>" . trim($datos[1]) . "</td>
									<td  style='text-align:center; width:5%;'>" . trim($datos[2]) . "</td>
									<td>" . trim($datos[3]) . "</td>
								</tr>
							";
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
					$lineas++;
				}
				echo "
							<tbody>
						</table>";
			}
			if ($_POST['oculto'] == '2') {
				$contenido = App\Storage::uploads()->readStream('archivos/' . basename((string) $_POST['nomarch']));
				$lineas = 0;
				$exito = 0;
				$errores = 0;
				$seccion = $division = $grupo = $clase = '';
				$bandera = "S";
				$iter = 'saludo1a';
				$iter2 = 'saludo2';
				echo "
						<table class='tablamv'>
							<thead>
								<tr>
									<th class='titulosnew02'>.: Resultados Busqueda:</th>
								</tr>
								<tr>
									<th class='titulosnew00' style='width:5%;'>Linea</th>
									<th class='titulosnew00' style='width:5%;'>División</th>
									<th class='titulosnew00' style='width:5%;'>Grupo</th>
									<th class='titulosnew00' style='width:5%;'>Código</th>
									<th class='titulosnew00' >Nombre</th>
								</tr>
							</thead>
							<tbody>";
				while ($lineas < $_POST['lineaini'] && !feof($contenido)) {

					fgets($contenido);
					$lineas++;
				}
				while (!feof($contenido)) {
					$buffer = fgets($contenido, 4096);
					$datos = explode(";", $buffer);
					echo "
								<tr class='$iter'>
									<td style='text-align:center; width:5%;'>$lineas</td>
									<td style='text-align:center; width:5%;'>" . trim($datos[0]) . "</td>
									<td style='text-align:center; width:5%;'>" . trim($datos[1]) . "</td>
									<td style='text-align:center; width:5%;'>" . trim($datos[2]) . "</td>
									<td>" . trim($datos[3]) . "</td>
								</tr>
							";
					if (trim($datos[0]) != '' && trim($datos[1]) == '' && trim($datos[2]) == '') {
						if (strlen($datos[0]) > 2) {
							$seccion = trim($datos[0]);
							$division = $grupo = $clase = '';
						} else {
							$division = trim($datos[0]);
							$grupo = $clase = '';
						}
						$bandera = "S";
					} elseif (trim($datos[1]) != '' && trim($datos[2]) == '') {
						$grupo = trim($datos[1]);
						$division = $clase = '';
						$bandera = "S";
					} elseif (trim($datos[2]) != '' && trim($datos[1]) == '') {
						$clase = trim($datos[2]);
						$division = $grupo = '';
						$bandera = "S";
					} elseif (trim($datos[2]) != '') {
						$grupo = trim($datos[1]);
						$clase = trim($datos[2]);
						$division = '';
						$bandera = "S";
					} else {
						$bandera = "N";
					}
					$descrip = trim($datos[3]);
					if ($bandera == "S") {
						$consulta = "INSERT INTO codigosciiu (codigo, nombre, porcentaje, division, grupo, version, seccion) VALUES ('$clase', '$descrip', '0', '$division', '$grupo', '" . $_POST['versionini'] . "', '$seccion')";
						if (!mysqli_query($linkbd, $consulta)) {
							$errores += 1;
						} else {
							$exito += 1;
						}
					}
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
					$lineas++;
				}
				echo "
							<tbody>
						</table>
						<script>
							Swal.fire({
								icon: 'success',
								title: 'Se cargaron $exito lineas con exito y $errores con errores ',
								confirmButtonText: 'Continuar',
								confirmButtonColor: '#FF121A',
								timer: 3000
							});
						</script>";
			}
			?>
		</div>
	</form>
	</div>
	</div>
</body>

</html>
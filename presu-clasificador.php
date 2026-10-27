<?php
require "comun.inc";
require "funciones.inc";
session_start();
$linkbd = conectar_bd();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>:: Spid - Presupuesto</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function pdf() {
			document.form2.action = "pdfbalance.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function protocolofmt() {
			document.form2.action = "formatos/FMT_CODIGOS_FUT.csv";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function validar() {
			document.form2.oculto.value = 2;
			document.form2.submit();
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("presu");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("presu"); ?></tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" onclick="location.href='cont-importacuentas.php'" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='cont-vercuentascgr.php'" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="<?php echo paginasnuevas("presu"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='presu-codigoscgr.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
	<form action="presu-clasificador.php" method="post" enctype="multipart/form-data" name="form2">
		<?php
		$_POST['tabgroup1'] = 1;
		switch ($_POST['tabgroup1']) {
			case 1:
				$check1 = 'checked';
				break;
			case 2:
				$check2 = 'checked';
				break;
			case 3:
				$check3 = 'checked';
		}
		?>
		<div class="tabsic" style="height:68%; width:99.6%;">
			<div class="tab">
				<input type="radio" id="tab-1" name="tabgroup1" value="1" <?php echo $check1; ?>>
				<label for="tab-1">Cuentas CGR</label>
				<div class="content" width="100%" style="overflow-x:hidden;">
					<table align="center" class="inicio">
						<tr>
							<td class="titulos" colspan="5">.: Importar Cuentas CGR</td>
							<td width="72" class="cerrar"><a href="presu-principal.php">X Cerrar</a></td>
						</tr>
						<tr>
							<td width="142" class="saludo1">Seleccione Archivo: </td>
							<td width="273">
								<input type="file" name="archivotexto" id="archivotexto">
							</td>
							<td width="300">
								<input type="button" name="generar" value="Cargar Archivo" onClick="validar()">
								<input name="oculto" type="hidden" value="1">
								<input type="button" name="protocolo" value="Descargar Protocolo Importacion" onClick="protocolofmt()">
							</td>

							<td></td>

						</tr>
					</table>

					<?php
					$oculto = $_POST['oculto'];
					echo "<table class='inicio'>
						<tr>
							<td class='titulos2' style='width:5%;'>RESULTADO</td>
							<td class='titulos2' style='width:15%;'>Codigo</td>
							<td class='titulos2' style='width:15%;'>Nombre</td>
							<td class='titulos2' style='width:15%;'>Nivel</td>
							<td class='titulos2' style='width:15%;'>Nuevos Conceptos</td>
						</tr>";
					$iter = 'saludo1a';
					$iter2 = 'saludo2';
					function multiexplode($delimiters, $string)
					{
						$ready = str_replace($delimiters, $delimiters[0], $string);
						$launch = explode($delimiters[0], $ready);
						return  $launch;
					}

					if ($_POST['oculto'] == 2) {
						$subio = '';
						if (is_uploaded_file($_FILES['archivotexto']['tmp_name'])) {
							$archivo = $_FILES['archivotexto']['name'];
							$archivoF = "./archivos/$archivo";
							if (move_uploaded_file($_FILES['archivotexto']['tmp_name'], $archivoF)) {
								$subio = 1;
							}
						}
						$linkbd = conectar_bd();
						if ($archivo) {
							$fich = $archivoF;
							$contenido = fopen($fich, "r+");
							$exito = 0;
							$errores = 0;
							$co = 'saludo1';
							$co2 = 'saludo2';

							$sqlr1 = "delete from pptosidefclas";
							mysql_query($sqlr1, $linkbd);

							while (!feof($contenido)) {
								$buffer = fgets($contenido, 4096);
								$datos = multiexplode([";", ","], $buffer);
								$tama = count($datos);

								if ($datos[0] != '' && $datos[0] != 'Codigo') {
									$dato = str_replace("'", "", "$datos[1]");
									$consulta = "INSERT INTO pptosidefclas (codigo, nombre, nivel, estado) VALUES ('" . trim($datos[0]) . "','" . $dato . "','" . trim($datos[2]) . "','" . trim($datos[3]) . "')";
									if (!mysql_query($consulta, $linkbd)) {
										$errores += 1;
										echo "<tr class='$co'><td><img src='imagenes\alert.png'></td>
											<td>" . trim($datos[0]) . "</td>
											<td>" . $dato . "</td>
											<td>" . trim($datos[2]) . "</td>
											<td>" . trim($datos[3]) . "</td>
											</tr>";
									} else {
										echo "<tr class='$co'><td><img src='imagenes\confirm.png'></td>
												<td>" . trim($datos[0]) . "</td>
												<td>" . $dato . "</td>
												<td>" . trim($datos[2]) . "</td>
												<td>" . trim($datos[3]) . "</td>
											</tr>";
										$exito += 1;
									}
									$aux = $co;
									$co = $co2;
									$co2 = $aux;
								}
							}
							echo "<tr>
									<td class='saludo1'><center>Se han Insertado con Exito: $exito <img src='imagenes/confirm.png' ></center></td>
								</tr>";
							echo "<tr>
									<td class='saludo1'><center>Los registros ya existen, no se insertaron: $errores <img src='imagenes/alert.png' ></center></td>
								</tr>";
						} else {
							echo "<div class='inicio'>NO SE PUDO CARGAR EL ARCHIVO <img src='imagenes\alert.png'></div>";
						}
					} else {

						$sql = "select * from pptosidefclas order by codigo";
						$res = mysql_query($sql, $linkbd);
						while ($row = mysql_fetch_array($res)) {
							echo "<tr  class='$iter'>
									<td style='width:5%;'></td>
									<td style='width:10%;'>" . $row[0] . "</td>
									<td style='width:15%;'>" . $row[1] . "</td>
									<td style='width:15%;'>" . $row[2] . "</td>
									<td style='width:15%;'>" . $row[3] . "</td>
								</tr>";
							$aux = $iter;
							$iter = $iter2;
							$iter2 = $aux;
						}
					}
					echo "</table>";
					?>
				</div>
			</div>

		</div>
	</form>
</body>

</html>
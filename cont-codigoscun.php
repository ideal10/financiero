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
	<meta http-equiv="X-UA-Compatible" content="ie=edge" />
	<title>:: IDEAL 10 - Informes</title>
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
			document.form2.action = "formatos/FMT_CODIGO_UNICO_INST_CUIN.csv";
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
				barra_imagenes("info");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("info"); ?></tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" onclick="location.href='cont-codigoscun.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="<?php echo paginasnuevas("info"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="window.open('<?php echo "formatos/FMT_PLAN_DE_CUENTAS_CGR.csv"; ?>','_blank')" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar CSV</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M230-360h120v-60H250v-120h100v-60H230q-17 0-28.5 11.5T190-560v160q0 17 11.5 28.5T230-360Zm156 0h120q17 0 28.5-11.5T546-400v-60q0-17-11.5-31.5T506-506h-60v-34h100v-60H426q-17 0-28.5 11.5T386-560v60q0 17 11.5 30.5T426-456h60v36H386v60Zm264 0h60l70-240h-60l-40 138-40-138h-60l70 240ZM160-160q-33 0-56.5-23.5T80-240v-480q0-33 23.5-56.5T160-800h640q33 0 56.5 23.5T880-720v480q0 33-23.5 56.5T800-160H160Zm0-80h640v-480H160v480Zm0 0v-480 480Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='cont-gestioninformecgr.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atras</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
	<form action="cont-codigoscun.php" method="post" enctype="multipart/form-data" name="form2">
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
		<div class="tabsic" style="height:76%; width:99.6%;">
			<div class="tab">
				<input type="radio" id="tab-1" name="tabgroup1" value="1" <?php echo $check1; ?>>
				<label for="tab-1">Entidades</label>
				<div class="content" width="100%" style="overflow-x:hidden;">
					<table align="center" class="inicio">
						<tr>
							<td class="titulos" colspan="5">.: Importar Cuentas CGN</td>
							<td class="cerrar" style="width:7%" onClick="location.href='info-principal.php'">Cerrar</td>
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


						</tr>
					</table>
					<?php
					//**** para sacar la consulta del balance se necesitan estos datos ********
					//**** nivel, mes inicial, mes final, cuenta inicial, cuenta final, cc inicial, cc final
					$oculto = $_POST['oculto'];
					echo "
						<table class='inicio'>
							<tr>
								<td class='titulos2' style='width:5%;'>RESULTADO</td>
								<td class='titulos2' style='width:15%;'>Id_Entidad</td>
								<td class='titulos2' style='width:15%;'>NIT</td>
								<td class='titulos2' style='width:5%;'>CV</td>
								<td class='titulos2' style='width:15%;'>Nombre</td>
								<td class='titulos2' style='width:15%;'>Depto</td>
								<td class='titulos2' style='width:15%;'>Municipio</td>
								<td class='titulos2' style='width:15%;'>Consecutivo</td>
							</tr>";
					$iter = 'saludo1a';
					$iter2 = 'saludo2';

					if ($_POST['oculto'] == 2) {
						$subio = '';
						if (is_uploaded_file($_FILES['archivotexto']['tmp_name'])) {
							$archivo = $_FILES['archivotexto']['name'];
							$archivoF = "./archivos/$archivo";
							if (move_uploaded_file($_FILES['archivotexto']['tmp_name'], $archivoF)) {
								//echo "El archivo se subio correctamente";
								$subio = 1;
							}
						}
						//$contenido = fopen($fich,"r+");
						//Borrar el balance de prueba anterior
						if ($archivo) {
							$sqlr = "Delete from codigoscun";
							mysqli_query($linkbd, $sqlr);
							$fich = $archivoF;
							$contenido = fopen($fich, "r+");
							$exito = 0;
							$errores = 0;
							$co = 'saludo1';
							$co2 = 'saludo2';
							while (!feof($contenido)) {
								$buffer = fgets($contenido, 4096);
								$datos = explode(";", $buffer);
								$tama = count($datos);
								if ($datos[0] != '' && true == is_numeric($datos[0])) {
									$cv = $datos[1];
									// nit cv2
									$cv2 = substr($datos[1], -1);
									// numero solo
									$cv3 = substr($datos[1], 0, -2);
									$consulta = "INSERT INTO codigoscun (id_entidad,nit,cv,nombre,depto,municipio,consecutivo) VALUES ('" . trim($datos[0]) . "','" . trim($cv3) . "','" . trim($cv2) . "','" . trim(ucfirst(strtolower($datos[2]))) . "','" . trim($datos[3]) . "','" . trim($datos[4]) . "','" . trim($datos[5]) . "')";

									//echo $consulta;
									if (!mysqli_query($linkbd, $consulta)) {
										$errores += 1;
										echo "<tr class='$co'><td><img src='imagenes\alert.png'></td>
											<td>" . trim($datos[0]) . "</td>
											<td>" . trim($cv3) . "</td>
											<td>" . trim($cv2) . "</td>
											<td>" . trim(ucfirst(strtolower($datos[2]))) . "</td>
											<td>" . trim($datos[3]) . "</td>
											<td>" . trim($datos[4]) . "</td>
											<td>" . trim($datos[5]) . "</td>
											</tr>";
									} else {
										echo "<tr class='$co'><td><img src='imagenes\confirm.png'></td>
											<td>" . trim($datos[0]) . "</td>
											<td>" . trim($cv3) . "</td>
											<td>" . trim($cv2) . "</td>
											<td>" . trim(ucfirst(strtolower($datos[2]))) . "</td>
											<td>" . trim($datos[3]) . "</td>
											<td>" . trim($datos[4]) . "</td>
											<td>" . trim($datos[5]) . "</td>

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
									<td class='saludo1'><center>Errores: $errores <img src='imagenes/alert.png' ></center></td>
								</tr>";
						} else {
							echo "<div class='inicio'>NO SE PUDO CARGAR EL ARCHIVO <img src='imagenes\alert.png'></div>";
						}
					} else {

						$sql = "select * from codigoscun order by id_entidad";
						$res = mysqli_query($linkbd, $sql);
						while ($row = mysqli_fetch_array($res)) {
							echo "<tr  class='$iter'>

									<td style='width:5%;'></td>
									<td style='width:10%;'>" . $row[0] . "</td>
									<td style='width:15%;'>" . $row[1] . "</td>
									<td style='width:15%;'>" . $row[2] . "</td>
									<td style='width:15%;'>" . $row[3] . "</td>
									<td style='width:15%;'>" . $row[4] . "</td>
									<td style='width:15%;'>" . $row[5] . "</td>
									<td style='width:15%;'>" . $row[6] . "</td>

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
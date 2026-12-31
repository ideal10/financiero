<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
/**
 * RETIRED - predial retirement (gen-1 -> AMS).
 * Superseded by AMS Predial > Actualizacion IGAC (ams-treasury/property_mutations).
 * Kept in place because menu options are not moved; writes are blocked by
 * Modules\Tesoreria\ImpuestoPredial\RetiredScreen. Do not extend or reuse.
 */
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";
require "conversor.php";
require "validaciones.inc";

$linkbd_v7 = conectar_v7();
$linkbd_v7->set_charset("utf8");

if (session_status() === PHP_SESSION_NONE) { session_start(); }
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 - Tesoreria</title>
	<link href="favicon.ico" rel="shortcut icon" />

	<script>
		//************* ver reporte ************
		//***************************************
		function verep(idfac) {
			document.form1.oculto.value = idfac;
			document.form1.submit();
		}

		//************* genera reporte ************
		//***************************************
		function genrep(idfac) {
			document.form2.oculto.value = idfac;
			document.form2.submit();
		}

		function pdf() {
			document.form2.action = "pdfbalance.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		//************* genera reporte ************
		//***************************************
		function guardar() {

			if (confirm("Esta Seguro de Guardar")) {
				document.form2.oculto.value = 2;
				document.form2.submit();
			}
		}
	</script>

	<script src="css/calendario.js"></script>
	<script src="css/programas.js"></script>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />

</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='teso-importapredial.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Agenda</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='teso-gestionpredial.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<script type="text/javascript">
		var documentoCargado = false;
		var guardarBD = false;

		function cargarDocumento() {
			confirm("Los registros se guardaran en la base de datos.");
			document.form2.o1.value = 1;
			document.form2.submit();
			documentoCargado = true;
		}

		function guardarCambios() {
			document.form2.o1.value = 1;
			document.form2.o2.value = 1;
			document.form2.submit();
			guardarBD = true;
			confirm("Los registros se han guardado en la base de datos.");
		}
	</script>

	<tr>
		<td colspan="3" class="tablaprin">
			<form action="teso-importapredial.php" method="post" enctype="multipart/form-data" name="form2">
				<?php
				$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
				?>
				<table align="center" class="inicio">
					<tr>
						<td class="titulos" colspan="5">.: Importar Predial</td>
						<td width="72" class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
					</tr>
					<tr>
						<td width="142" class="saludo1">Seleccione Archivo: </td>
						<td width="273">
							<input type="file" name="archivotexto" id="archivotexto">
						</td>
						<td width="555">
							<input type="button" name="generar" value="Cargar" onClick="cargarDocumento()">
							<!-- <input type="button" name="guardar" value="Guardar" onClick="guardarCambios()"> -->
							<input name="o1" type="hidden" value="0">
							<input name="o2" type="hidden" value="0">
							<!--o1 y o2 son indicadores usados para a través de banderas pasar información de javascript a PHP.  -->
						</td>
					</tr>
				</table>

				<div class="subpantalla" id="subpantallaPredial" style="background-color:white">
					<?php
					$vigusu = vigencia_usuarios($_SESSION['cedulausu']);


					//Estas dos variables las utilizo para saber en PHP si el usuario ya hizo clic en cargar o guardar.
					$cargar = $_POST['o1'];
					$guardar = $_POST['o2'];

					if (is_uploaded_file($_FILES['archivotexto']['tmp_name'])) {
						require_once __DIR__ . '/vendor/autoload.php';
						\Modules\Tesoreria\ImpuestoPredial\RetiredScreen::blockPage('AMS Predial > Actualizacion IGAC (ams-treasury/property_mutations)');
						$location_file = $_FILES['archivotexto']['tmp_name'];
						$name_file = $_FILES['archivotexto']['name'];
						$type_file = $_FILES['archivotexto']['type'];
						$size_file = $_FILES['archivotexto']['size'];
						$content = file_get_contents($_FILES['archivotexto']['tmp_name']);
						$handle = fopen($_FILES['archivotexto']['tmp_name'], "r");
						if ($location_file == "") {
							header("location:teso-importapredial.php?msg=Please Choose the File");
						} else if ($type_file == '.txt') {
							header("location:teso-importapredial.php?msg=Upload file with .txt extension only");
						} else {
							$datosTipo1 = [];
							$datosTipo2 = [];
							$datosTipo3 = [];
							while (false !== ($line = fgets($handle))) {
								$tipo = trim(substr($line, 31, 1));
								switch ($tipo) {
									case '1':

										$departamento = trim(substr($line, 0, 2));
										$municipio = trim(substr($line, 2, 3));
										$resolucion = trim(substr($line, 5, 4));
										$radicacion = trim(substr($line, 9, 5));
										$mutacion = trim(substr($line, 14, 1));
										$predio = trim(substr($line, 15, 15));
										$cancelainscribe = trim(substr($line, 30, 1));
										$numeroorden = trim(substr($line, 32, 3));
										$totalregistros = trim(substr($line, 35, 3));
										$nombre = trim(substr($line, 38, 33));
										$estadocivil = trim(substr($line, 71, 1));
										$tipodoc = trim(substr($line, 72, 1));
										$numerodoc = (int)trim(substr($line, 73, 12));
										$direccion = trim(substr($line, 85, 34));
										$comuna = trim(substr($line, 119, 1));
										$desteconomico = trim(substr($line, 120, 1));
										$areaterreno = trim(substr($line, 121, 12));
										$ha = (int)trim(substr($line, 121, 8));
										$met2 = (int)trim(substr($line, 129, 4));
										$areaconst = (int)trim(substr($line, 133, 6));
										$avaluo = (int)(trim(substr($line, 139, 12)));
										$vigencia = (int)substr(trim(substr($line, 151, 8)), -4);

										$datosTipo1[] = [
											"departamento" => $departamento,
											"municipio" => $municipio,
											"resolucion" => $resolucion,
											"radicacion" => $radicacion,
											"mutacion" => $mutacion,
											"predio" => $predio,
											"cancelainscribe" => $cancelainscribe,
											"numeroorden" => $numeroorden,
											"totalregistros" => $totalregistros,
											"nombre" => $nombre,
											"estadocivil" => $estadocivil,
											"tipodoc" => $tipodoc,
											"numerodoc" => $numerodoc,
											"direccion" => $direccion,
											"comuna" => $comuna,
											"desteconomico" => $desteconomico,
											"areaterreno" => $areaterreno,
											"areaconst" => $areaconst,
											"avaluo" => $avaluo,
											"vigencia" => $vigencia
										];

										if ($cancelainscribe == "C") {
											$sql = "SELECT 1 from tesopredios WHERE documento='$numerodoc' AND estado='S' AND cedulacatastral='$predio' ";
											$res = mysqli_query($linkbd, $sql);
											$numPropietarios = ($res ? mysqli_num_rows($res) : 0);
											if ($numPropietarios > 0) {
												$sql = "UPDATE tesopredios SET estado='N' WHERE documento='$numerodoc' AND cedulacatastral='$predio' AND estado='S' ";
												if (mysqli_query($linkbd, $sql)) {

													echo "SE HA CANCELADO EL PREDIO CON CODIGO $predio PARA EL SEÑOR(A) $nombre </br>";
												}
											}
										} else {
											$sql = "SELECT documento from tesopredios WHERE estado='N' AND cedulacatastral='$predio' ";
											$res = mysqli_query($linkbd, $sql);
											$numPropietarios = ($res ? mysqli_num_rows($res) : 0);
											$row = ($res ? mysqli_fetch_row($res) : null);

											if ($numPropietarios > 0) {
												$sql = "UPDATE tesopredios SET documento='$numerodoc',nombrepropietario='$nombre',estado='S' WHERE documento='" . $row[0] . "' AND cedulacatastral='$predio' ";
												if (mysqli_query($linkbd, $sql)) {
													echo "SE HA INSCRITO EL PREDIO CON CODIGO $predio A NOMBRE DEL SEÑOR(A) $nombre </br>";
												}
											}
										}

										$sql = "SELECT 1 FROM tesopredios WHERE cedulacatastral='$predio' AND documento='$numerodoc' AND estado='S' ";
										$res = mysqli_query($linkbd, $sql);
										$numPredios = ($res ? mysqli_num_rows($res) : 0);
										if ($numPredios == 0) {
											$sql = "INSERT INTO tesopredios (cedulacatastral,ord,tot,e,d,documento,nombrepropietario,direccion,ha,met2,areacon,avaluo,vigencia,estado) VALUES ('$predio','$numeroorden','$totalregistros','','C','$numerodoc','$nombre','$direccion','$ha','$met2','$areaconst','$avaluo','$vigencia','S')";
											if (mysqli_query($linkbd, $sql)) {
												echo "SE HA REGISTRADO EL NUEVO PREDIO CON CODIGO $predio A NOMBRE DEL SEÑOR(A) $nombre </br>";

												$sql = "UPDATE tesoprediosavaluos SET ha='$ha',met2='$met2',areacon='$areaconst' WHERE cedulacatastral='$predio' AND pago='N'";
												mysqli_query($linkbd, $sql);
											}
										} else {
											$sql = "UPDATE tesopredios SET ord='$numeroorden',tot='$totalregistros',direccion='$direccion',ha='$ha',met2='$met2',areacon='$areaconst',avaluo='$avaluo',vigencia='$vigencia' WHERE cedulacatastral='$predio' AND documento='$numerodoc' AND estado='S' ";
											if (mysqli_query($linkbd, $sql)) {

												echo "SE HA ACTUALIZADO EL PREDIO CON CODIGO $predio A NOMBRE DEL SEÑOR(A) $nombre </br>";

												$sql = "UPDATE tesoprediosavaluos SET ha='$ha',met2='$met2',areacon='$areaconst' WHERE cedulacatastral='$predio' AND pago='N'";
												mysqli_query($linkbd, $sql);
											}
										}

										break;
									case '2':
										$datosTipo2[] = [
											"departamento" => trim(substr($line, 0, 2)),
											"municipio" => trim(substr($line, 2, 3)),
											"resolucion" => trim(substr($line, 5, 4)),
											"radicacion" => trim(substr($line, 9, 5)),
											"mutacion" => trim(substr($line, 14, 1)),
											"predio" => trim(substr($line, 15, 15)),
											"cancelainscribe" => trim(substr($line, 30, 1)),
											"numeroorden" => trim(substr($line, 32, 3)),
											"totalregistros" => trim(substr($line, 35, 3)),
											"espacios" => trim(substr($line, 38, 4)),
											"matriculainm" => trim(substr($line, 42, 18)),
											"zonafisica1" => trim(substr($line, 60, 2)),
											"zonaecono1" => trim(substr($line, 62, 2)),
											"areaterreno1" => trim(substr($line, 64, 10)),
											"zonafisica2" => trim(substr($line, 74, 2)),
											"zonaecono2" => trim(substr($line, 76, 2)),
											"areaterreno2" => trim(substr($line, 78, 10))
										];
										break;
									case '3':
										$departamento = trim(substr($line, 0, 2));
										$municipio = trim(substr($line, 2, 3));
										$resolucion = trim(substr($line, 5, 4));
										$radicacion = trim(substr($line, 9, 5));
										$mutacion = trim(substr($line, 14, 1));
										$predio = trim(substr($line, 15, 15));
										$cancelainscribe = trim(substr($line, 30, 1));
										$numeroorden = trim(substr($line, 32, 3));
										$totalregistros = trim(substr($line, 35, 3));
										$decreto = trim(substr($line, 38, 70));
										$espacios = trim(substr($line, 108, 51));

										$datosTipo3[] = [
											"departamento" => $departamento,
											"municipio" => $municipio,
											"resolucion" => $resolucion,
											"radicacion" => $radicacion,
											"mutacion" => $mutacion,
											"predio" => $predio,
											"cancelainscribe" => $cancelainscribe,
											"numeroorden" => $numeroorden,
											"totalregistros" => $totalregistros,
											"decretos" => $decreto,
											"espacios" => $espacios
										];
										//Verifica decreto
										if (str_starts_with($decreto, "DECRETO")) {
											$posAno = strpos($decreto, "ANO:");
											$arregloDecretoAno = explode(" ", substr($decreto, $posAno));
											$ano = substr($arregloDecretoAno[1], -4);
											$posVal = strpos($decreto, "$") + 1;
											$arregloDecretoVal = explode(" ", substr($decreto, $posVal));
											$val = (int)(str_replace(".", "", $arregloDecretoVal[0]));
											$sql = "SELECT 1 FROM tesoprediosavaluos WHERE codigocatastral='$predio' AND vigencia='$ano' AND pago='N' ";
											$res = mysqli_query($linkbd, $sql);
											$numPredios = ($res ? mysqli_num_rows($res) : 0);
											if ($numPredios > 0) {
												$sql = "UPDATE tesoprediosavaluos SET avaluo='$val' WHERE codigocatastral='$predio' AND vigencia='$ano' AND pago='N' ";
												if (mysqli_query($linkbd, $sql)) {
													echo "SE HA ACTUALIZADO EL PREDIO POR DECRETO CON CODIGO $predio A NOMBRE DEL SEÑOR(A) $nombre CON VIGENCIA $ano </br>";
												}
											} else {
												$sql = "SELECT MAX(vigencia) FROM tesopredios WHERE cedulacatastral='$predio'";
												$resvig = mysqli_query($linkbd, $sql);
												$rowvig = ($resvig ? mysqli_fetch_row($resvig) : null);

												$sql = "SELECT ha,met2,areacon FROM tesopredios WHERE cedulacatastral='$predio' AND vigencia='" . $rowvig[0] . "' LIMIT 1 ";
												$resh = mysqli_query($linkbd, $sql);
												$rowh = ($resh ? mysqli_fetch_row($resh) : null);
												$sql = "INSERT INTO tesoprediosavaluos(vigencia,codigocatastral,avaluo,pago,estado,tot,ord,ha,met2,areacon,tasa) VALUES ('$ano','$predio','$val','N','S','$totalregistros','$numeroorden','" . $rowh[0] . "','" . $rowh[1] . "','" . $rowh[2] . "','-1')";
												if (mysqli_query($linkbd, $sql)) {
													echo "SE HA INSERTADO EL PREDIO POR DECRETO CON CODIGO $predio A NOMBRE DEL SEÑOR(A) $nombre CON VIGENCIA $ano </br>";
												}
											}
										}

										//Verifica inscripcion
										if (str_starts_with($decreto, "INSCRIPCION")) {
											$arregloDecreto = explode(" ", $decreto);
											$ano = substr($arregloDecreto[2], -4);
											$posVal = strpos($decreto, "$") + 1;
											$arregloDecretoVal = explode(" ", substr($decreto, $posVal));
											$val = (int)(str_replace(".", "", $arregloDecretoVal[0]));
											$sql = "SELECT 1 FROM tesoprediosavaluos WHERE codigocatastral='$predio' AND vigencia='$ano' AND pago='N' ";
											$res = mysqli_query($linkbd, $sql);
											$numPredios = ($res ? mysqli_num_rows($res) : 0);
											if ($numPredios > 0) {
												$sql = "UPDATE tesoprediosavaluos SET avaluo='$val' WHERE codigocatastral='$predio' AND vigencia='$ano' ";
												if (mysqli_query($linkbd, $sql)) {
													echo "SE HA ACTUALIZADO EL PREDIO POR INSCRIPCION CON CODIGO $predio A NOMBRE DEL SEÑOR(A) $nombre CON VIGENCIA $ano </br>";
												}
											} else {
												$sql = "SELECT MAX(vigencia) FROM tesopredios WHERE cedulacatastral='$predio'";
												$resvig = mysqli_query($linkbd, $sql);
												$rowvig = ($resvig ? mysqli_fetch_row($resvig) : null);

												$sql = "SELECT ha,met2,areacon FROM tesopredios WHERE cedulacatastral='$predio' AND vigencia='" . $rowvig[0] . "' LIMIT 1 ";
												$resh = mysqli_query($linkbd, $sql);
												$rowh = ($resh ? mysqli_fetch_row($resh) : null);

												$sql = "INSERT INTO tesoprediosavaluos(vigencia,codigocatastral,avaluo,pago,estado,tot,ord,ha,met2,areacon,tasa) VALUES ('$ano','$predio','$val','N','S','$totalregistros','$numeroorden','" . $rowh[0] . "','" . $rowh[1] . "','" . $rowh[2] . "','-1')";
												if (mysqli_query($linkbd, $sql)) {
													echo "SE HA INSERTADO EL PREDIO POR INSCRIPCION CON CODIGO $predio A NOMBRE DEL SEÑOR(A) $nombre CON VIGENCIA $ano </br>";
												}
											}
										}

										break;
								}
							}


							fclose($handle);
						}
					}

					?>
					</table>
	</div>
	</div>
</body>

</html>
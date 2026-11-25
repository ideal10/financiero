<?php //V 1000 12/12/16 
?>
<!--V 1.0 24/02/2015-->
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
	<meta http-equiv="Content-Type" content="text/html" charset="UTF-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 SAS - Presupuesto</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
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
			document.form2.action = "formatos/FMT_PLAN_DE_CUENTAS_CHIP.csv";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function protocoloimport() {
			document.form2.action = "conceptos-contables-import.php";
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
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'presu']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'presu']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='presu-importar-conceptos.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="document.form2.submit()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="<?php echo paginasnuevas("presu"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<form action="presu-importar-conceptos.php" method="post" enctype="multipart/form-data" name="form2">
		<table align="center" class="inicio">
			<tr>
				<td class="titulos" colspan="7">.: Importar Conceptos contables</td>
				<td width="7%" class="cerrar"><a href="presu-principal.php">X Cerrar</a></td>
			</tr>
			<tr>
				<td width="10%" class="saludo1">Vigencia: </td>
				<td width="10%">
					<select name="vigencia" onchange="document.form2.submit()">
						<option value="">Sel...</option>
						<?php
						for ($i = date('Y'); $i >= (date('Y') - 3); $i--) {
							if ($_POST['vigencia'] == $i)
								$selected = 'selected="selected"';
							else
								$selected = '';
							echo '<option value="' . $i . '" ' . $selected . '>' . $i . '</option>';
						}
						?>
					</select>
				</td>
				<td width="15%" class="saludo1">Seleccione Archivo: </td>
				<td width="15%">
					<input type="file" name="archivotexto" id="archivotexto">
				</td>
				<td colspan="7">
					<input type="button" name="generar" value="Cargar Archivo" onClick="validar()">
					<input name="oculto" type="hidden" value="1">
					<input type="button" name="protocolo" value="Descargar Formato de Importacion" onClick="protocoloimport()">
				</td>
			</tr>
			<tr>

			</tr>
		</table>
		<div class="subpantalla" style="height:60.5%; width:99.6%; overflow-x:hidden;">
			<?php
			//**** para sacar la consulta del balance se necesitan estos datos ********
			//**** nivel, mes inicial, mes final, cuenta inicial, cuenta final, cc inicial, cc final  
			if ((isset($_POST['vigencia'])) && (isset($_POST['trimestre']))) {
				echo "<table class='inicio'>";
				echo "<tr>
							<td class='titulos'>CODIGO</td>
							<td class='titulos'>NOMBRE CUENTA</td>
							<td class='titulos'>SALDO FINAL</td>
						</tr>";
				if ($_POST['oculto'] == 2) {
					if (is_uploaded_file($_FILES['archivotexto']['tmp_name'])) {
						$archivo = App\Storage::temporaryCopy(fopen($_FILES['archivotexto']['tmp_name'], 'rb'), $_FILES['archivotexto']['name']);
						$archivoF = $archivo;
						if (is_file($archivoF)) {
							//echo "El archivo se subio correctamente ";
							$subio = 1;
						}
					}
					//echo $archivo;
					$inputFileType = PHPExcel_IOFactory::identify($archivo);
					$objReader = PHPExcel_IOFactory::createReader($inputFileType);
					$objPHPExcel = $objReader->load($archivo);
					$sheet = $objPHPExcel->getSheet(0);
					$highestRow = $sheet->getHighestRow();
					$highestColumn = $sheet->getHighestColumn();
					$cod = 1;
					$co = 'saludo1';
					$co2 = 'saludo2';
					$sqlr = "DELETE FROM cuentasaldos WHERE vigencia='" . $_POST['vigencia'] . "' AND trimestre='" . $_POST['trimestre'] . "'";
					mysql_query($sqlr, $linkbd);
					for ($row = 2; $row <= $highestRow; $row++) {
						if ($cod == '1')
							$codigo = $sheet->getCell("A" . $row)->getValue();
						if ($codigo == 'CODIGO') {
							$row = $row + 1;
							echo "<tr class='$co'>";
							$val1 = $sheet->getCell("A" . $row)->getValue();
							$val1 = str_replace(".", "", $val1);
							$val2 = mb_convert_encoding($sheet->getCell("B" . $row)->getValue(), 'ISO-8859-1');
							$val3 = $sheet->getCell("F" . $row)->getValue();
							$val3 = str_replace(",", ".", $val3);
							echo "
                                            <td>" . $val1 . "</td>
                                            <td>" . $val2 . "</td>
                                            <td>" . $val3 . "</td>
                                            </tr>
                                        ";
							$maxid = selconsecutivo('cuentasaldos', 'id');
							$sqlr = "INSERT INTO cuentasaldos (cuenta, nommbre, saldofinal, vigencia, trimestre, id) VALUES ('" . $val1 . "','" . $val2 . "','" . $val3 . "','" . $_POST['vigencia'] . "','" . $_POST['trimestre'] . "','" . $maxid . "')";
							if (!mysql_query($sqlr, $linkbd)) {
								echo '<tr>
                                                <td>' . mysql_error() . '</td>
                                            </tr>';
							}

							$aux = $co;
							$co = $co2;
							$co2 = $aux;
							$row = $row - 1;
							$cod = 0;
						}
					}
				} else {
					$sql = "select * from cuentasaldos where vigencia='" . $_POST['vigencia'] . "' and trimestre='" . $_POST['trimestre'] . "' order by cuenta";
					$res = mysql_query($sql, $linkbd);
					while ($row = mysql_fetch_array($res)) {
						echo '<tr>
								<td>' . $row[0] . '</td>
								<td>' . mb_convert_encoding($row[1], 'UTF-8', 'ISO-8859-1') . '</td>
								<td align="right">' . number_format((float) ($row[2] ?? 0), 2, ',', '.') . '</td>
							</tr>';
					}
				}
				echo "</table>";
			} else {
				echo "<table class='inicio'>";
				echo "<tr>
						<td class='titulos'>SELECCIONES LA VIGENCIA Y EL TRIMESTRE</td>
					</tr>
				<table>";
			}
			?>
		</div>
	</form>
	</div>
	</div>
</body>

</html>
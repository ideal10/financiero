<?php //V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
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
	<title>:: SPID - Tesoreria</title>
	<link href="css/css2.css" rel="stylesheet" type="text/css" />
	<link href="css/css3.css" rel="stylesheet" type="text/css" />
	<script src="css/programas.js"></script>
	<!-- <script type="text/javascript">
					function ready(fn) {
						if (document.readyState != 'loading'){
							fn();
						} else if (document.addEventListener) {
							document.addEventListener('DOMContentLoaded', fn);
						} else {
							document.attachEvent('onreadystatechange', function() {
								if (document.readyState != 'loading')
									fn();
							});
						}
					}
					var first = true; //Si es la primera vez que se abre la pagina...
					if (first) {
						ready(function() {
							document.getElementById("btnBusqueda").click();
							confirm(first);
						});
					}
					first = false;
				</script> -->
	<script>
		function pdf() {
			document.form2.action = "teso-estratificacionpdf.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function excell() {
			document.form2.action = "teso-estratificacionexcel.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("teso");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("teso"); ?></tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" onclick="location.href='teso-estratificacion.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="excell()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='teso-gestionpredial.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
	<form name="form2" method="post" action="teso-reporteestratificacion.php">
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="6" style='width:93%'>:. Reporte de estratificaci&oacute;n de Predios</td>
				<td class="cerrar" style='width:7%'><a href="teso-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style='width:10%'>Tipo:</td>
				<td>
					<select name="tipop" id="tipop" value="<?php echo $_POST['tipop']; ?>">
						<option value="">Seleccione ...</option>
						<option value="si">Estratificado</option>
						<option value="no">No estratificado</option>
						<option value="todos">Todos</option>
					</select>
					<input type="hidden" name='codigo' id="codigo" value="<?php echo $_POST['codigo']; ?>" />
				</td>
				<td class="saludo1" style='width:10%'>Codigo Catastral:</td>
				<td style='width:20%'>
					<input type="text" name="codigoc" value="" style="width:95%">
				</td>
				<td class="saludo1" style='width:10%'>Propietario:</td>
				<td style='width:20%'>
					<input type="text" name="propietc" value="" style="width:95%">
				</td>
				<td style='width:20%'>
					<a href="#" onClick="document.form2.submit();" class="mgbt" id="btnBusqueda"><img src="imagenes/busca.png" title="Buscar" /></a>
				</td>
				<input name="oculto" type="hidden" value="1">
			</tr>
		</table>
		<div class="subpantallap" style="height:68.5%; width:99.6%; overflow-x:hidden;">
			<?php
			function obtenerNombre($codigo, $tipo)
			{
				global $linkbd;
				$sql = "SELECT nombre,nom_rango FROM teso_clasificapredios WHERE codigo=$codigo LIMIT 0,1";
				$res = mysql_query($sql, $linkbd);
				$row = mysql_fetch_row($res);
				if ($tipo == 0) {
					return $row[0];
				} else {
					return $row[1];
				}
			}

			if ($_POST['oculto']) {

				$fTipo = "";
				$fProp = "";
				$sqlr = "";
				//Si no se envian parametros, traiga todos los registros.
				if ($_POST['codigoc'] === "" && $_POST['propietc'] === "" && $_POST['tipop'] === "") {
					$sqlr = "SELECT * FROM tesopredios ORDER BY cedulacatastral, vigencia DESC";
				}
				if ($_POST['codigoc'] != "") {
					if ($_POST['propietc'] != "") {
						$fProp = "AND nombrepropietario like '%" . $_POST['propietc'] . "%' ";
					}
					$sqlr = "SELECT * FROM tesopredios WHERE cedulacatastral like '%" . $_POST['codigoc'] . "%' $fProp ORDER BY cedulacatastral, vigencia DESC ";
				} else {
					if ($_POST['tipop'] != "") {
						if ($_POST['tipop'] === "si") {
							$fTipo = "WHERE ((tipopredio <> '' AND tipopredio IS NOT NULL) AND (clasifica <> '' AND clasifica IS NOT NULL) AND
								 (estratos <> '' AND estratos IS NOT NULL))";
						}
						if ($_POST['tipop'] === "no") {
							$fTipo = "WHERE ((tipopredio = '' OR tipopredio IS NULL) OR (clasifica = '' OR clasifica IS NULL) OR
								(estratos = '' OR estratos IS NULL))";
						}
						if ($_POST['propietc'] != "") {
							$fProp = "AND nombrepropietario like '%" . $_POST['propietc'] . "%' ";
						}

						$sqlr = "SELECT * FROM tesopredios $fTipo $fProp ORDER BY cedulacatastral, vigencia DESC";

						if ($_POST['tipop'] === "todos") {
							if ($_POST['propietc'] != "") {
								$sqlr = "SELECT * FROM tesopredios WHERE nombrepropietario like '%" . $_POST['propietc'] . "%' ORDER BY cedulacatastral, vigencia DESC";
							}
						}
					} else {
						if ($_POST['propietc'] != "") {
							$sqlr = "SELECT * FROM tesopredios WHERE nombrepropietario like '%" . $_POST['propietc'] . "%' ORDER BY cedulacatastral, vigencia DESC";
						}
					}
				}
				$resp = mysql_query($sqlr, $linkbd);
				$ntr = mysql_num_rows($resp);
				$iter = 'saludo1a';
				$iter2 = 'saludo2';
				echo "
					<table class='inicio'>
						<tr><td colspan='12' class='titulos'>.: Resultados Busqueda:</td></tr>
						<tr><td colspan='12'>Informaci&oacute;n de Predios Encontrados: $ntr</td></tr>
						<tr>
							<td class='titulos2'>Codigo Catastral</td>
							<td class='titulos2'>Vigencia</td>
							<td class='titulos2'>Avaluo</td>
							<td class='titulos2'>Propietario</td>
							<td class='titulos2'>Direcci&oacute;n</td>
							<td class='titulos2'>Ha</td>
							<td class='titulos2'>Mt&sup2;</td>
							<td class='titulos2'>Area Cons</td>
							<td class='titulos2'>Tipo</td>
							<td class='titulos2'>Estratos o Rangos Avaluo</td>
							<td class='titulos2'>Clasificacion</td>
							<td class='titulos2'>Clasificacion</td>
						</tr>";
				while ($row = mysql_fetch_row($resp)) {
					if ($row[15] == "rural") {
						$sqlm = "select inicial,final from rangoavaluos where id='$row[16]'";
						$rowm = mysql_fetch_row(mysql_query($sqlm, $linkbd));
						$estrato = "Entre $rowm[0] - $rowm[1] SMMLV";
					} else {
						$estrato = $row[16];
					}
					echo "
						<tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#40b3ff';\"
onMouseOut=\"this.style.backgroundColor=anterior\">
							<td>$row[0]</td>
							<td>$row[12]</td>
							<td>$row[11]</td>
							<td>$row[6]</td>
							<td>$row[7]</td>
							<td>$row[8]</td>
							<td>$row[9]</td>
							<td>$row[10]</td>
							<td>" . obtenerNombre($row[15], 0) . "</td>
							<td>" . obtenerNombre($estrato, 1) . "</td>
							<td>$row[14]</td>
							<td>$row[15]</td>
						</tr>
						<input type='hidden' name='codcath[]' value='$row[0]'>
						<input type='hidden' name='avaluoh[]' value='$row[12]'>
						<input type='hidden' name='avaluoh[]' value='$row[11]'>
						<input type='hidden' name='documeh[]' value='$row[5]'>
						<input type='hidden' name='propieh[]' value='$row[6]'>
						<input type='hidden' name='direcch[]' value='$row[7]'>
						<input type='hidden' name='hah[]' value='$row[8]'>
						<input type='hidden' name='mt2h[]' value='$row[9]'>
						<input type='hidden' name='areconh[]' value='$row[10]'>
						<input type='hidden' name='tipoh[]' value='$row[15]'>
						<input type='hidden' name='estrath[]' value='$estrato'>
						<input type='hidden' name='estrath[]' value='$row[15]'>
						";
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
				}
			}
			?>
		</div>
	</form>
</body>

</html>
<?php //V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
require "conversor.php";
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
	<link href="css/css2.css" rel="stylesheet" type="text/css" />
	<link href="css/css3.css" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/funciones.js"></script>
	<script>
		//************* genera reporte ************
		//***************************************
		function despliegamodalm(_valor, _tip, mensa, pregunta, variable) {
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

		function respuestaconsulta(pregunta, variable) {
			switch (pregunta) {
				case "1":
					document.getElementById('oculto').value = "2";
					document.form2.submit();
					break;
			}
		}

		function funcionmensaje() {}

		function despliegamodal2(_valor, _pag) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else if (_pag == "1") {
				document.getElementById('ventana2').src = "inve-kardex-articulos.php";
			}
		}
		//************* genera reporte ************
		function pdf() {
			var validacion01 = document.getElementById('fechaini').value;
			var validacion02 = document.getElementById('fechafin').value;
			if (validacion01 != '' && validacion02 != '') {
				document.form2.action = "pdfrptdisponibilidad.php";
				document.form2.target = "_BLANK";
				document.form2.submit();
				document.form2.action = "";
				document.form2.target = "";
			} else {
				document.form2.fechaini.focus();
				document.form2.fechaini.select();
				despliegamodalm('visible', '2', 'Faltan Datos para Generar el Reporte');
			}
		}
		//************* genera reporte ************
		function excell() {
			var validacion01 = document.getElementById('fechaini').value;
			var validacion02 = document.getElementById('fechafin').value;
			if (validacion01 != '' && validacion02 != '') {
				document.form2.action = "presu-auxiliardisponibilidadexcel.php";
				document.form2.target = "_BLANK";
				document.form2.submit();
				document.form2.action = "";
				document.form2.target = "";
			} else {
				document.form2.fechaini.focus();
				document.form2.fechaini.select();
				despliegamodalm('visible', '2', 'Faltan Datos para Generar el Reporte');
			}
		}
		//***************************************
		function validar(formulario) {
			document.form2.action = "presu-rptdisponibilidad.php";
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
			<button type="button" onclick="location.href='presu-rp.php'" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="document.form2.submit();" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('presu-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='presu-librosppto.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atras</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>

	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<form name="form2" method="post" action="presu-rptdisponibilidad.php">
		<table width="100%" align="center" class="inicio">
			<tr>
				<td class="titulos" style="width:93%" colspan="7">:: Buscar .: Auxiliar de Registos</td>
				<td class="cerrar" style="width:7%"><a href="presu-principal.php"> Cerrar</a></td>
				<input name="oculto" type="hidden" value="1">
			</tr>
			<tr>
				<td class="saludo1" style="width:10%">Fecha Inicial: </td>
				<td style="width:15%">
					<input name="fechaini" type="date" id="fechaini" value="<?php echo $_POST['fechaini']; ?>" onKeyUp="return tabular(event,this)" style="width:70%">
				</td>
				<td class="saludo1" style="width:10%">Fecha Final: </td>
				<td style="width:15%">
					<input name="fechafin" type="date" id="fechafin" value="<?php echo $_POST['fechafin']; ?>" onKeyUp="return tabular(event,this)" style="width:70%">
				</td>

				<td style="width:13%">
					<input type="button" name="buscar" value="Buscar" onClick="validar()">
				</td>
			</tr>
			<tr>
				<td><input type="hidden" value="1" name="oculto2"></td>
			</tr>
		</table>

		<div class="subpantallac5" style="height:67%; width:99.6%; overflow-x:hidden;">
			<?php
			$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
			$oculto = $_POST['oculto'];
			if ($_POST['oculto']) {
				if (($_POST['fechaini'] != "") && ($_POST['fechafin'] != "")) {
					$crit1 = "";
					if ($_POST['estado'] != "-1")
						$crit1 = " AND estado='$_POST[estado]'";
					//$sqlr="SELECT pptocomprobante_cab.tipo_comp, pptocomprobante_cab.numerotipo, pptocomprobante_cab.fecha, pptocomprobante_cab.concepto, pptocomprobante_cab.vigencia, pptotipo_comprobante.nombre FROM pptocomprobante_cab INNER JOIN pptotipo_comprobante ON pptocomprobante_cab.tipo_comp=pptotipo_comprobante.id_tipo WHERE pptotipo_comprobante.id_tipo='6'".$crit1." AND pptocomprobante_cab.fecha BETWEEN '$_POST[fechaini]' AND '$_POST[fechafin]' ORDER BY pptocomprobante_cab.fecha, pptocomprobante_cab.numerotipo";
					$sqlr = "SELECT pptocdp.consvigencia, pptocdp.fecha, pptocdp.objeto, pptocdp.vigencia, pptocdp.estado, pptocdp.tipo_mov FROM pptocdp WHERE pptocdp.fecha BETWEEN '$_POST[fechaini]' AND '$_POST[fechafin]' ORDER BY pptocdp.fecha, pptocdp.consvigencia";
					$resp = mysql_query($sqlr, $linkbd);
					$ntr = mysql_num_rows($resp);
					echo "<table class='inicio' align='center' width='80%'>
					<tr>
						<td colspan='11' class='titulos'>.: Resultados Busqueda:</td>
					</tr>
					<tr>
						<td colspan='5'>Registro de Egresos Encontrados: $ntr</td>
					</tr>
					<tr>
						<td class='titulos2'><img src='imagenes/plus.gif'></td>
						<td class='titulos2' style='width:10%'>Tipo Comprobante</td>
						<td class='titulos2'>No.</td>
						<td class='titulos2' style='width:8%'>Fecha</td>
						<td class='titulos2'>Concepto</td>
						<td class='titulos2'>Vigencia</td>
						<td class='titulos2'>Valor</td>
						<td class='titulos2'>Estado</td>
					</tr>";
					$iter = 'saludo1a';
					$iter2 = 'saludo2';
					$con = 1;
					while ($row = mysql_fetch_row($resp)) {
						$sqld = "SELECT SUM(valor) FROM pptocdp_detalle WHERE vigencia='$row[3]' AND consvigencia='$row[0]' AND tipo_mov='$row[5]'";
						$resd = mysql_query($sqld, $linkbd);
						$rowd = mysql_fetch_row($resd);
						$estado = '';
						if ($row[4] == 'N') {
							$estado = 'ANULADO';
						} else if ($row[4] == 'R') {
							$estado = 'REVERSADO';
						} else {
							$estado = 'ACTIVO';
						}
						echo "<tr>
							<td class='titulos2'>
								<a onClick='verDetalle($con, $row[0], $row[3], $row[5])' style='cursor:pointer;'>
									<img id='img" . $con . "' src='imagenes/plus.gif'>
								</a>
							</td>
							<td class='$iter'>Disponibilidad</td>
							<td class='$iter'>$row[0]</td>
							<td class='$iter'>$row[1]</td>
							<td class='$iter'>$row[2]</td>
							<td class='$iter'>$row[3]</td>
							<td class='$iter' align='right'>" . number_format($rowd[0], 2) . "</td>
							<td class='$iter'>$estado</td>
						</tr>
						<tr>
							<td align='center'></td>
							<td colspan='6' align='right'>
								<div id='detalle" . $con . "' style='display:none'></div>
							</td>
						</tr>";
						$con += 1;
						$aux = $iter;
						$iter = $iter2;
						$iter2 = $aux;
					}
					echo "</table>";
				} else {
					echo "<script>
					despliegamodalm('visible','2','Ingrese el Rango de Fechas para Su Busqueda');
				</script>";
				}
			}
			?>
		</div>
		<div id="bgventanamodal2">
			<div id="ventanamodal2">
				<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;">
				</IFRAME>
			</div>
		</div>
	</form>

</body>

</html>
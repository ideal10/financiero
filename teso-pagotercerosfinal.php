<?php //V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
require "conversor.php";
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

	<script>
		//************* ver reporte *************
		//***************************************
		function verep(idfac) {
			document.form1.oculto.value = idfac;
			document.form1.submit();
		}
	</script>
	<script>
		//************* genera reporte ************
		//***************************************
		function genrep(idfac) {
			document.form2.oculto.value = idfac;
			document.form2.submit();
		}
	</script>
	<script>
		function generar() {
			document.form2.oculto.value = '1';
			document.form2.submit();
		}
	</script>
	<script language="JavaScript1.2">
		function validar() {

			document.form2.submit();
		}
	</script>
	<script>
		function buscarp(e) {
			if (document.form2.rp.value != "") {
				document.form2.brp.value = '1';
				document.form2.submit();
			}
		}
	</script>
	<script>
		function agregardetalle() {
			if (document.form2.numero.value != "" && document.form2.valor.value > 0 && document.form2.banco.value != "") {
				document.form2.agregadet.value = 1;
				//			document.form2.chacuerdo.value=2;
				document.form2.submit();
			} else {
				alert("Falta informacion para poder Agregar");
			}
		}
	</script>
	<script>
		function agregardetalled() {
			if (document.form2.retencion.value != "" && document.form2.vporcentaje.value != "") {
				document.form2.agregadetdes.value = 1;
				//			document.form2.chacuerdo.value=2;
				document.form2.submit();
			} else {
				alert("Falta informacion para poder Agregar");
			}
		}
	</script>
	<script>
		function eliminar(variable) {
			document.form2.elimina.value = variable;
			//eli=document.getElementById(elimina);
			vvend = document.getElementById('elimina');
			//eli.value=elimina;
			vvend.value = variable;
			document.form2.submit();
		}
	</script>
	<script>
		function eliminard(variable) {
			document.form2.eliminad.value = variable;
			//eli=document.getElementById(elimina);
			vvend = document.getElementById('eliminad');
			//eli.value=elimina;
			vvend.value = variable;
			document.form2.submit();
		}
	</script>
	<script>
		//************* genera reporte ************
		//***************************************
		function guardar() {

			if (document.form2.fecha.value != '') {
				if (confirm("Esta Seguro de Guardar")) {
					document.form2.oculto.value = 2;
					document.form2.submit();
				}
			} else {
				alert('Faltan datos para completar el registro');
				document.form2.fecha.focus();
				document.form2.fecha.select();
			}
		}
	</script>
	<script>
		function calcularpago() {
			//alert("dddadadad");
			valorp = document.form2.valor.value;
			descuentos = document.form2.totaldes.value;
			valorc = valorp - descuentos;
			document.form2.valorcheque.value = valorc;
			document.form2.valoregreso.value = valorp;
			document.form2.valorretencion.value = descuentos;

		}
	</script>
	<script>
		function agregardetalled() {
			if (document.form2.retencion.value != "") {
				document.form2.agregadetdes.value = 1;
				//			document.form2.chacuerdo.value=2;
				document.form2.submit();
			} else {
				alert("Seleccione una retencion");
			}
		}
	</script>
	<script>
		function eliminard(variable) {
			if (confirm("Esta Seguro de Eliminar")) {
				document.form2.eliminad.value = variable;
				//eli=document.getElementById(elimina);
				vvend = document.getElementById('eliminad');
				//eli.value=elimina;
				vvend.value = variable;
				document.form2.submit();
			}
		}
	</script>
	<script>
		function pdf() {
			document.form2.action = "pdfpagotercerosreporte.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
	</script>
	<script>
		function buscater(e) {
			//  alert('rrrr');
			if (document.form2.tercero.value != "") {
				//	 alert('ffff');
				document.form2.bt.value = '1';
				// alert('rrrr');
				document.form2.submit();
			}
		}
	</script>
	<script>
		function excell() {
			document.form2.action = "teso-pagotercerosdetalleexcel.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
	</script>
	<script src="css/calendario.js"></script>
	<script src="css/programas.js"></script>
	<link href="css/css2.css" rel="stylesheet" type="text/css" />
	<link href="css/css3.css" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css" rel="stylesheet" type="text/css" />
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
			<button type="button" onclick="location.href='teso-pagotercerosdetalle.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='teso-declaracionretenciones.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atr&aacute;s</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>


</body>

</html>
<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";
require "conversor.php";
require "validaciones.inc";

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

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
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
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
		//************* genera reporte ************
		//***************************************
		function agregarchivo() {
			if (document.form2.rutarchivo.value != "") {
				document.form2.agregadet3.value = 1;
				document.form2.submit();
			} else {
				despliegamodalm4('visible', '2', 'Debe especificar la ruta del archivo');
			}
		}

		function eliminar3(variable) {
			if (confirm("Esta Seguro de Eliminar")) {
				var eliminar = document.getElementById('eliminarc');
				eliminar.value = variable;
				document.form2.submit();
			}
		}

		function guardar() {
			if (confirm("Esta Seguro de Guardar")) {
				document.form2.oculto.value = 2;
				document.form2.submit();
			}
		}

		function validar() {
			document.form2.oculto.value = 1;
			document.form2.submit();
		}

		function validar2(formulario) {
			document.form2.chacuerdo.value = 2;
			document.form2.action = "presu-adicioningver.php";
			document.form2.submit();
		}

		function buscacta(e) {
			if (document.form2.cuenta.value != "") {
				document.form2.bc.value = document.form2.tipocta.value;
				document.form2.submit();
			}
		}

		function agregardetalle() {
			vc = document.form2.valorac2.value;
			if (document.form2.cuenta.value != "" && document.form2.tipomov.value != "" && document.form2.tipocta.value != "" && document.form2.valor.value >= 0) {
				tipoc = document.form2.tipocta.value;
				switch (tipoc) {
					case '1':
						suma = parseFloat(document.form2.valor.value) + parseFloat(document.form2.cuentaing2.value);
						if (suma <= vc) {
							document.form2.agregadet.value = 1;
							//document.form2.chacuerdo.value=2;
							document.form2.submit();
						} else {
							alert("El Valor supera el Acto Administrativo: " + suma);
						}
						break;
					case '2':
						suma = parseFloat(document.form2.valor.value) + parseFloat(document.form2.cuentagas2.value);
						if (suma <= vc) {
							document.form2.agregadet.value = 1;
							//document.form2.chacuerdo.value=2;
							document.form2.submit();
						} else {
							alert("El Valor supera el Acto Administrativo: " + suma);
						}
						break;
				}
			} else {
				alert("Falta informacion para poder Agregar");
			}
		}

		function eliminar(variable) {
			if (confirm("Esta Seguro de Eliminar")) {
				document.form2.chacuerdo.value = 2;
				document.form2.elimina.value = variable;
				//eli=document.getElementById(elimina);
				vvend = document.getElementById('elimina');
				//eli.value=elimina;
				vvend.value = variable;
				document.form2.submit();
			}
		}

		function finaliza() {
			if (document.form2.valorac2.value == document.form2.cuentagas2.value && document.form2.valorac2.value == document.form2.cuentaing2.value) {
				if (confirm("Confirme Guardando el Documento, al completar el Proceso")) {
					document.form2.fin.checked = true;
				} else
					document.form2.fin.checked = false;
			} else {
				alert("El Total del Acto Administrativo no es igual al de Ingresos y/o Gastos");
				document.form2.fin.checked = false;
			}
		}

		function pdf() {
			document.form2.action = "pdfcobropredial_masivo.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function pdf2() {
			document.form2.action = "pdfcobropredial_masivo2.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function pdf3() {
			document.form2.action = "pdfcobropredial_masivo3.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function pdf4() {
			document.form2.action = "pdfcobropredial_masivo4.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function pdf5() {
			document.form2.action = "pdfcobropredial_masivo5.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function pdf6() {
			document.form2.action = "pdfcobropredial_masivo6.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function generapdf() {
			document.form2.action = "pdfpersuasivo.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function capturaTecla(e) {
			var tcl = (document.all) ? e.keyCode : e.which;
			if (tcl == 115) {
				alert(tcl);
				return tabular(e, elemento);
			}
		}

		function atrasc() {
			if (document.form2.numresolucion.value > 1) {
				document.form2.numresolucion.value = document.form2.numresolucion.value - 1;
				document.form2.action = "teso-reportecobropredialver.php";
				document.form2.submit();
			}
		}

		function adelante() {
			if (parseFloat(document.form2.numresolucion.value) < parseFloat(document.form2.maximo.value)) {
				document.form2.numresolucion.value = parseFloat(document.form2.numresolucion.value) + 1;
				document.form2.action = "teso-reportecobropredialver.php";
				document.form2.submit();
			}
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
			<button type="button" onclick="location.href='teso-reportecobropredial_masivo.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='teso-buscareportecobropredial.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="pdf2()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
			<button type="button" onClick="pdf3()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
			<button type="button" onClick="pdf4()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
			<button type="button" onClick="pdf5()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
			<button type="button" onClick="pdf6()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
			<button type="button" onClick="location.href='teso-buscareportecobropredial.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<form name="form2" method="post" enctype="multipart/form-data">
		<?php
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
		$vigencia = $vigusu;
		$proce = 'resolucion';
		if ($_POST['oculto'] == "") {
			$_POST['tabgroup1'] = 1;
		}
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

		$contacu = 0;
		if (isset($_GET['resolucion'])) {
			$_POST['numresolucion'] = $_GET['resolucion'];
		}
		$sq = "SELECT expediente FROM tesocobroreporte WHERE numresolucion='$_POST[numresolucion]' ";
		$re = mysqli_query($linkbd, $sq);
		$row = ($re ? mysqli_fetch_row($re) : null);
		$_POST['expediente'] = $row[0];
		if ($_POST['oculto'] != '2') {
			unset($_POST['nomarchivos']);
			unset($_POST['rutarchivos']);
			unset($_POST['tamarchivos']);
			unset($_POST['patharchivos']);
			$_POST['nomarchivos'] = is_array($_POST['nomarchivos']) ? array_values($_POST['nomarchivos']) : null;
			$_POST['rutarchivos'] = is_array($_POST['rutarchivos']) ? array_values($_POST['rutarchivos']) : null;
			$_POST['tamarchivos'] = is_array($_POST['tamarchivos']) ? array_values($_POST['tamarchivos']) : null;
			$_POST['patharchivos'] = is_array($_POST['patharchivos']) ? array_values($_POST['patharchivos']) : null;
		}
		unset($_POST['vigencia']);
		$_POST['vigencia'] = is_array($_POST['vigencia']) ? array_values($_POST['vigencia']) : null;
		$sqlr1 = "select vigencia,predial,intereses1,sobretasabombe,intereses2,sobretasamb,intereses3,descuentos,valortotal,diasmora,codcatastral,fecha,(SELECT sum(valortotal) FROM tesocobroreporte WHERE numresolucion='$_POST[numresolucion]') from tesocobroreporte where numresolucion='$_POST[numresolucion]' ORDER BY vigencia ASC";
		$res1 = mysqli_query($linkbd, $sqlr1);
		$con = 0;
		while ($row1 = ($res1 ? mysqli_fetch_row($res1) : null)) {
			$_POST['vigencia'][$con] = $row1[0];
			$_POST['predial'][$con] = $row1[1];
			$_POST['interesespredial'][$con] = $row1[2];
			$_POST['sobretasabombe'][$con] = $row1[3];
			$_POST['intsobretasabombe'][$con] = $row1[4];
			$_POST['sobretasamb'][$con] = $row1[5];
			$_POST['intsobretasamb'][$con] = $row1[6];
			$_POST['descuento'][$con] = $row1[7];
			$_POST['valortotal'][$con] = $row1[8];
			$_POST['diasmora'][$con] = $row1[9];
			$_POST['codigocatastral2'] = $row1[10];
			$_POST['fecha'] = $row1[11];
			$_POST['total'] = $row1[12];
			$con++;
		}

		$sql = "SELECT * FROM tesocobroreporte_adj WHERE numresolucion='$_POST[numresolucion]' AND vigencia=$vigusu";
		$result = mysqli_query($linkbd, $sql);
		while ($row = ($result ? mysqli_fetch_row($result) : null)) {
			$_POST['nomarchivos'][] = $row[2];
			$_POST['rutarchivos'][] = basename($row[4]);
			try {
				$_POST['tamarchivos'][] = App\Storage::uploads()->size($row[4]);
			} catch (App\Storage\StorageException) {
				$_POST['tamarchivos'][] = 0;
			}
			$_POST['patharchivos'][] = basename($row[4]);
		}

		$sqlr = "select max(numresolucion) from  tesocobroreporte ";
		$res = mysqli_query($linkbd, $sqlr);
		//echo $sqlr;
		$r = ($res ? mysqli_fetch_row($res) : null);
		$_POST['maximo'] = $r[0];
		?>
		<div class="tabsic" style="height:80%; width:99.6%;">
			<div class="tab">
				<input type="radio" id="tab-1" name="tabgroup1" value="1" <?php echo $check1; ?>>
				<label for="tab-1">Resolucion</label>
				<div class="content" width="100%" style="overflow-x:hidden;">
					<table class="inicio" align="center" width="99%">
						<tr>
							<td class="titulos" style="width:95%;" colspan="2">.: Resolucion </td>
							<td class="cerrar" style="width:5%;"><a href="presu-principal.php">Cerrar</a></td>
						</tr>
						<tr>
							<table class="inicio">
								<div>
									<tr>
										<td style="width:10%;" class="saludo1">No de Resolucion</td>
										<td style="width:0.1%;">
										<td style="width:10%;"><img src="imagenes/back.png" title="Anterior" onClick="atrasc()" class="icobut">
											<input type="text" id="numresolucion" name="numresolucion" onKeyPress="javascript:return solonumeros(event)" style="width:50%;" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['numresolucion'] ?>" onClick="document.getElementById('tipocta').focus(); document.getElementById('tipocta').select();" readonly>
											<img src="imagenes/next.png" title="Siguiente" onClick="adelante()" class="icobut" />
											<input type="hidden" value="a" name="atras"><input type="hidden" value="s" name="siguiente">
											<input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo">
											<input type="hidden" value="<?php echo $_POST['codrec'] ?>" name="codrec" id="codrec">
										</td>
										<td style="width:4%;" class="saludo1">Fecha: </td>
										<td style="width:7%;">
											<input name="fecha" type="text" id="fc_1198971545" title="DD/MM/YYYY" style="width:100%;" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" readonly>

										</td>
										<td style="width:8%;" class="saludo1">Codigo Catastral:</td>
										<td style="width:10%;">
											<input type="text" id="codigocatastral2" name="codigocatastral2" onKeyPress="javascript:return solonumeros(event)" style="width:100%;" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['codigocatastral2'] ?>" onClick="document.getElementById('tipocta').focus(); document.getElementById('tipocta').select();" readonly>
										</td>
										<td style="width:8%;" class="saludo1">Total a pagar ($)</td>
										<td style="width:7%;">
											<input type="text" id="total" name="total" onKeyPress="javascript:return solonumeros(event)" style="width:100%;" onKeyUp="return tabular(event,this)" value="<?php echo number_format((float) ($_POST['total'] ?? 0), 2) ?>" onClick="document.getElementById('tipocta').focus(); document.getElementById('tipocta').select();" readonly>
										</td style="width:5%;">
										<td style="width:6%;" class="saludo1">No de Expediente</td>
										<td style="width:6%;">
											<input type="text" id="expediente" name="expediente" style="width:80%;" value="<?php echo $_POST['expediente'] ?>">
										</td>
										<td>
											<input type="button" id="generar" value="Generar Cobro Persuasivo" onclick="generapdf()" style="width:60%">
										</td>
									</tr>
								</div>
							</table>
						</tr>
					</table>
					<table class="inicio">
						<tr>
							<td class="titulos" colspan="14">Detalle Resolucion</td>
						</tr>
						<tr>
							<td class="titulos2">Vigencia</td>
							<td class="titulos2">Codigo Catastral</td>
							<td class="titulos2">Predial</td>
							<td class="titulos2">Intereses Predial</td>
							<td class="titulos2">Sobretasa Bomberil</td>
							<td class="titulos2">Intereses Bomberil</td>
							<td class="titulos2">Sobretasa Ambiental</td>
							<td class="titulos2">Intereses Ambiental</td>
							<td class="titulos2">Descuento</td>
							<td class="titulos2">Valor Total</td>
							<td class="titulos2">Dias Mora</td>
						</tr>
						<?php
						$iter = 'zebra1';
						$iter2 = 'zebra2';
						for ($x = 0; $x < count((array) $_POST['vigencia']); $x++) {

							echo "<tr class='$iter'>
								<td><input name='vigencia[]' value='" . $_POST['vigencia'][$x] . "' type='text' style='width:100%;' readonly></td>
								<td><input name='codigocatastral[]' value='" . $_POST['codigocatastral2'] . "'  style='width:100%;' readonly></td>
								<td><input name='predial[]' value='" . number_format((float) ($_POST['predial'][$x] ?? 0), 2) . "' type='text' style='width:100%;' readonly></td>
								<td><input name='interesespredial[]' value='" . number_format((float) ($_POST['interesespredial'][$x] ?? 0), 2) . "' type='text' style='width:100%;' readonly></td>
								<td><input name='sobretasabombe[]' value='" . number_format((float) ($_POST['sobretasabombe'][$x] ?? 0), 2) . "' type='text' style='width:100%;' readonly></td>
								<td><input name='intsobretasabombe[]' value='" . number_format((float) ($_POST['intsobretasabombe'][$x] ?? 0), 2) . "' type='text' style='width:100%;' readonly></td>
								<td><input name='sobretasamb[]' value='" . number_format((float) ($_POST['sobretasamb'][$x] ?? 0), 2) . "' type='text' style='width:100%;' readonly></td>
								<td><input name='intsobretasamb[]' value='" . number_format((float) ($_POST['intsobretasamb'][$x] ?? 0), 2) . "' type='text' style='width:100%;' readonly></td>
								<td><input name='descuento[]' value='" . number_format((float) ($_POST['descuento'][$x] ?? 0), 2) . "' type='text' style='width:100%;' readonly></td>
								<td><input name='valortotal[]' value='" . number_format((float) ($_POST['valortotal'][$x] ?? 0), 2) . "' type='text' style='width:100%;' readonly></td>
								<td><input name='diasmora[]' value='" . $_POST['diasmora'][$x] . "' type='text' style='width:100%;' readonly></td>
								</tr>";
							$aux = $iter;
							$iter = $iter2;
							$iter2 = $aux;
						}
						?>
						</tr>
					</table>
				</div>
			</div>
			<div class="tab">
				<input type="radio" id="tab-2" name="tabgroup1" value="2" <?php echo $check2; ?>>
				<label for="tab-2">Anexos</label>
				<div class="content">
					<table class="inicio">
						<tr>
							<td class="titulos" colspan="6">Subir Anexos</td>
							<td class="cerrar" style="width:7%;"><a onClick="location.href='plan-principal.php'">&nbsp;Cerrar</a></td>
						</tr>
						<tr>
							<td class="saludo1" style="width:8%">Anexo:</td>
							<td style="width:25%"><input type="text" name="rutarchivo" id="rutarchivo" style="width:100%;" value="<?php echo $_POST['rutarchivo'] ?>" readonly> <input type="hidden" name="tamarchivo" id="tamarchivo" value="<?php echo $_POST['tamarchivo'] ?>" /><input type="hidden" name="patharchivo" id="patharchivo" value="<?php echo $_POST['patharchivo'] ?>" />
							</td>
							<td style="width:3%">
								<div class='upload'>
									<input type="file" name="plantillaad1" onChange="validar();" />
									<img src="imagenes/upload01.png" style="width:18px" title="Cargar" />
								</div>
							</td>
							<td class="saludo1" style="width:8%">Nombre:</td>
							<td width="25%"><input type="text" style="width: 100% !important; " name="nomarchivo" id="nomarchivo" /></td>
							<td><input type='button' name='agregar2' id='agregar2' value='   Agregar   ' onClick='agregarchivo()' /></td>
							<td></td>
						</tr>
					</table>
					<input type="hidden" name="elimina" id="elimina" value="<?php echo $_POST['elimina']; ?>">
					<input type="hidden" name="eliminarc" id="eliminarc" value="<?php echo $_POST['eliminarc']; ?>">
					<?php
					echo "
                                <div class='subpantalla' style='height:46.5%; width:99.5%; margin-top:0px; overflow-x:hidden'>
                                        <table class='inicio' width='99%'>
                                            <tr>
                                                <td class='titulos' colspan='5'>Detalle Adjuntos</td>
                                            </tr>
                                            <tr>
                                                <td class='titulos2'>Nombre</td>
                                                <td class='titulos2'>Ruta</td>
                                                <td class='titulos2'>" . mb_convert_encoding("Tamaño", 'ISO-8859-1') . "</td>
                                                <td class='titulos2'></td>
                                                <td class='titulos2'><img src='imagenes/del.png'></td>
                                            </tr>";
					if ($_POST['eliminarc'] != '') {
						$posi = $_POST['eliminarc'];
						unset($_POST['nomarchivos'][$posi]);
						unset($_POST['rutarchivos'][$posi]);
						unset($_POST['tamarchivos'][$posi]);
						unset($_POST['patharchivos'][$posi]);
						$_POST['nomarchivos'] = is_array($_POST['nomarchivos']) ? array_values($_POST['nomarchivos']) : null;
						$_POST['rutarchivos'] = is_array($_POST['rutarchivos']) ? array_values($_POST['rutarchivos']) : null;
						$_POST['tamarchivos'] = is_array($_POST['tamarchivos']) ? array_values($_POST['tamarchivos']) : null;
						$_POST['patharchivos'] = is_array($_POST['patharchivos']) ? array_values($_POST['patharchivos']) : null;
						$_POST['eliminarc'] = '';
					}
					if ($_POST['agregadet3'] == '1') {
						$ch = esta_en_array($_POST['nomarchivos'], $_POST['nomarchivo']);
						if ($ch != '1') {
							$_POST['nomarchivos'][] = $_POST['nomarchivo'];
							$_POST['rutarchivos'][] = $_POST['rutarchivo'];
							$_POST['tamarchivos'][] = $_POST['tamarchivo'];
							$_POST['patharchivos'][] = $_POST['patharchivo'];
							$_POST['agregadet3'] = 0;
							echo "
                                        <script>	
                                            document.form2.nomarchivo.value='';
                                            document.form2.rutarchivo.value='';
                                            document.form2.tamarchivo.value='';
                                        </script>";
						} else {
							echo "<script>parent.despliegamodalm('visible','2','Ya se Ingreso el Archivo  $_POST[nomarchivo]');</script>";
						}
					}
					$itern = 'saludo1a';
					$iter2n = 'saludo2';
					for ($x = 0; $x < count((array) $_POST['nomarchivos']); $x++) {
						$rutaarchivo = htmlspecialchars(App\Storage::uploads()->url("informacion/proyectos/temp/" . basename($_POST['patharchivos'][$x])));
						echo "
                                    <input type='hidden' name='nomarchivos[]' value='" . $_POST['nomarchivos'][$x] . "'/>
                                    <input type='hidden' name='rutarchivos[]' value='" . $_POST['rutarchivos'][$x] . "'/>
                                    <input type='hidden' name='tamarchivos[]' value='" . $_POST['tamarchivos'][$x] . "'/>
                                    <input type='hidden' name='patharchivos[]' value='" . $_POST['patharchivos'][$x] . "'/>
                                        <tr class='$itern'>
                                            <td>" . $_POST['nomarchivos'][$x] . "</td>
                                            <td>" . $_POST['rutarchivos'][$x] . "</td>
                                            <td>" . $_POST['tamarchivos'][$x] . " Bytes</td>
                                            <td style='text-align:center;width: 30px'><a href='$rutaarchivo' target='_blank' ><img src='imagenes/descargar.png'  title='(Descargar)' ></a></td>
                                        
                                            <td><a href='#' onclick='eliminar3($x)'><img src='imagenes/del.png'></a></td>
                                        </tr>";
						$auxn = $itern;
						$itern = $itern2;
						$itern2 = $auxn;
					}
					echo "
                                    </table></div>";

					if (is_uploaded_file($_FILES['plantillaad']['tmp_name'])) {
						$rutaad = "informacion/proyectos/temp/"; // @storage-path
						$nomarchivo = $_FILES['plantillaad']['name'];
						$sqlr = "SELECT * FROM planproyectos WHERE archivo='" . $nomarchivo . "'";
						$resp = mysqli_query($linkbd, $sqlr);
						$ntr = ($resp ? mysqli_num_rows($resp) : 0);
						if ($ntr == 0) {
							try {
								$archivoSubido = basename(App\Storage::uploads()->storeUpload($_FILES['plantillaad'], $rutaad, overwrite: true));
							} catch (App\Storage\StorageException) {
								$archivoSubido = '';
							}
					?><script>
								document.getElementById('nomarch').value = '<?php echo $archivoSubido; ?>';
								document.getElementById('nomarchadj').value = '<?php echo $archivoSubido; ?>';
							</script><?php
									} else { ?><script>
								despliegamodalm('visible', 3, 'Ya se ingres\xf3 un Archivo con el nombre ' + '<?php echo $nomarchivo; ?>');
							</script><?php }
								}
								if (is_uploaded_file($_FILES['plantillaad1']['tmp_name'])) {
									$rutaad = "informacion/proyectos/temp/"; // @storage-path
									try {
										$nomarchivo = basename(App\Storage::uploads()->storeUpload($_FILES['plantillaad1'], $rutaad, overwrite: true));
									} catch (App\Storage\StorageException) {
										$nomarchivo = '';
									}
										?><script>
							document.getElementById('rutarchivo').value = '<?php echo $nomarchivo; ?>';
							document.getElementById('tamarchivo').value = '<?php echo $_FILES['plantillaad1']['size']; ?>';
							document.getElementById('patharchivo').value = '<?php echo $nomarchivo; ?>';
						</script><?php
								}
									?>
				</div>
			</div>
		</div>
		<input type="hidden" name="oculto" id="oculto" value="1">
		<input type="hidden" name="oculgen" id="oculgen" value="<?php echo $_POST['oculgen']; ?>">
		<input type="hidden" name="indindex" id="indindex" value="<?php echo $_POST['indindex']; ?>">
		<input type="hidden" name="codid" id="codid" value="<?php echo $_POST['codid']; ?>">
		<input type="hidden" name="pesactiva" id="pesactiva" value="<?php echo $_POST['pesactiva']; ?>">
		<input type="hidden" name="busadq" id="busadq" value="0">
		<input type="hidden" name="bctercero" id="bctercero" value="0">
		<input type="hidden" name="agregadets" id="agregadets" value="0">
		<input type='hidden' name="eliminars" id="eliminars">
		<input type="hidden" name="bc" value="0">
		<input type="hidden" name="bcproyectos" value="0">
		<input type="hidden" name="agregadet7" value="0">
		<input type="hidden" name="agregadet2" value="0">
		<input type="hidden" name="agregadet8" value="0">
		<input type="hidden" name="agregadet3" value="0">
		<input type="hidden" name="agregadet" value="0">
		<input type="hidden" name="agregadetadq" value="0">
		<input type='hidden' name='eliminar' id='eliminar'>

		<?php
		if ($_POST['oculto'] == "2") {
			$sql = "DELETE FROM tesocobroreporte_adj WHERE numresolucion='$_POST[numresolucion]' and vigencia='$vigusu' and ruta='$ruta' and proceso='$proce'";
			mysqli_query($linkbd, $sql);
			for ($i = 0; $i < count((array) $_POST['nomarchivos']); $i++) {
				$nombre = $_POST['nomarchivos'][$i];
				$ruta = "informacion/proyectos/temp/" . $_POST['rutarchivos'][$i]; // @storage-path
				$sqlr = "INSERT INTO tesocobroreporte_adj(numresolucion,codcatastral,nombre,vigencia,ruta,proceso) VALUES ('$_POST[numresolucion]','" . $_POST['codigcatas'] . "','$nombre','$vigusu','$ruta','$proce') ";
				mysqli_query($linkbd, $sqlr);
			}
		}
		?>
	</form>
	</div>
	</div>
</body>

</html>
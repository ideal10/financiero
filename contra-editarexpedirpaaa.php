<?php
require "comun.inc";
require "funciones.inc";
$linkbd = conectar_v7();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");

if (!checkPermisoLegacy("u", "contra-expedirpaa.php")) {
	header("location: index2");
	die();
}
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 SAS - Almacen</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo filemtime('JQuery/jquery-2.1.4.min.js'); ?>"></script>
	<script type="text/javascript" src="node_modules/autonumeric/autonumeric.js"></script>
	<script>
		jQuery(function($) {
			$('#vlrestimadovl').autoNumeric('init');
		});
		jQuery(function($) {
			$('#vlrestimadoactvl').autoNumeric('init');
		});

		function comprueba(codigo, verifica) {
			var codigosol = document.getElementsByName("dcodigosol[]");
			if (verifica.checked) {
				for (var i = 0; i < codigosol.length; i++) {
					if (codigosol.item(i).value == codigo) {
						document.getElementById(i).style.backgroundColor = "yellow";
					}
				}
			} else {
				for (var i = 0; i < codigosol.length; i++) {
					if (codigosol.item(i).value == codigo) {
						document.getElementById(i).style.backgroundColor = "white";
					}
				}
			}

		}

		function versolicitud() {
			var solicitud = document.getElementById("solproyecod").value;
			if (solicitud != '') {
				window.open('informacion/proyectos/temp/solicitudpaa' + solicitud + '.pdf', '_blank');
			} else {
				despliegamodalm('visible', '2', 'No se ha seleccionado solicitud');
			}
		}

		function cargarproyecto() {
			document.form2.submit();
		}

		function validafinalizar(e) {
			var id = e.id;
			var check = e.checked;
			var opciones = document.getElementById("contador").value;
			var contcer = document.getElementById("contadorcert").value
			if (id == 'finaliza') {
				if (contcer == 0) {
					despliegamodalm('visible', '2', 'Debe certificar algun producto');
					document.form2.finaliza.checked = false;
				} else {
					document.form2.finaliza2.checked = false;
				}

			} else {
				document.form2.finaliza.checked = false;
				document.form2.todos.checked = false;
				for (var i = 0; i < opciones; i++) {
					document.getElementById("acepta[" + i + "]").checked = false;
				}


			}


			//document.form2.submit();
		}

		function validarimport(formulario) {
			document.form2.import.value = 1;
			document.form2.action = "contra-plancompras.php";
			document.form2.submit();
		}

		function protocoloimport() {
			document.form2.action = "plan-compras-import.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function agregardetalle() {
			if (document.form2.cuenta.value != "" && document.form2.ncuenta.value != "") {
				document.form2.agregadet.value = "1";
				document.getElementById('banderin2').value = parseInt(document.getElementById('banderin2').value) + 1;
				document.form2.submit();
			} else {
				despliegamodalm('visible', '2', 'Falta informacion del Producto para poder Agregar');
			}
		}

		function agregaradqui() {
			var validacion01 = document.getElementById('descripcion').value;
			var validacion02 = document.getElementById('duracion1').value;
			var validacion03 = document.getElementById('vlrestimado').value;
			var validacion04 = document.getElementById('vlrestimadoact').value;
			var validacion05 = document.getElementById('duracion2').value;
			if ((document.form2.fecha.value != "") && (document.form2.fecha2.value != "") && ((validacion02.trim() != '' || validacion02 != 0) || (validacion05.trim() != '' || validacion05 != 0)) && (document.form2.modalidad.value != "") && (validacion01.trim() != '') && (document.form2.fuente.value != "") && (validacion03.trim() != '') && (validacion04.trim() != '') && (document.form2.requierev.value != "") && (document.form2.estadorequierev.value != "") && (document.getElementById('banderin2').value != 0)) {
				document.form2.agregadetadq.value = 1;
				document.getElementById('banderin1').value = parseInt(document.getElementById('banderin1').value) + 1;
				document.getElementById('banderin2').value = 0;
				document.getElementById('limpiar').value = "1";
				document.form2.submit();
			} else {
				despliegamodalm('visible', '2', 'Falta informacion de la Adquisición para poder Agregar');
			}
		}

		function eliminarlist(variable) {
			document.form2.eliminarlista.value = variable;
			despliegamodalm('visible', '4', 'Esta Seguro de Eliminar esta Adquisición', '2');
		}

		function eliminard(variable) {
			document.form2.eliminar.value = variable;
			despliegamodalm('visible', '4', 'Esta seguro de eliminar el Producto de la lista', '3');
		}

		function buscacta(e) {
			if (document.form2.cuenta.value != "") {
				document.form2.bc.value = '1';
				document.form2.submit();
			}
		}

		function despliegamodal2(_valor, _tip) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				switch (_tip) {
					case "1":
						document.getElementById('ventana2').src = "contra-soladquisicionesventana.php";
						break;
					case "2":
						document.getElementById('ventana2').src = "contra-soladquisicionesterceros.php";
						break;
					case "3":
						document.getElementById('ventana2').src = "contra-productos-ventana.php";
						break;
					case "4":
						var tipo = document.getElementById('tipocuenta').value;
						document.getElementById('ventana2').src = "contra-soladquisicionescuentasppto.php?ti=2&ti2=" + tipo;
						break;
					case "5":
						document.getElementById('ventana2').src = "contra-soladquisicionesproyectos.php";
						break;
				}
			}
		}

		function buscadquisicion() {
			document.form2.submit();
		}

		function guardar() {
			var libre = document.getElementById("esliberado").value;
			if (libre == '1') {
				despliegamodalm('visible', '2', 'El certificado ya ha sido utilizado');
			} else {
				var fecha = document.form2.fecha.value;
				var sol = document.form2.solproyec.value;
				var descrip = document.form2.observacion.value;
				var corregir = document.form2.finaliza2;
				var aceptar = document.form2.finaliza;
				var opciones = document.getElementById("contador").value;
				var pasa = false;
				if (corregir.checked) {
					if (fecha != '' && sol != '' && descrip != '') {
						despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
					} else {
						despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
					}
				} else if (aceptar.checked) {
					for (var i = 0; i < opciones; i++) {
						if (document.getElementById("acepta[" + i + "]").checked) {
							pasa = true;
							break;
						}
					}
					if (pasa) {
						if (fecha != '' && sol != '') {
							despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
						} else {
							despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
						}
					} else {
						despliegamodalm('visible', '2', 'Debe por lo menos certificar un producto');
					}

				} else {
					despliegamodalm('visible', '2', 'Debe aceptar o corregir esta solicitud');
				}
			}


		}

		function pdf() {
			document.form2.action = "pdfcertificadopaa.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function pdf2() {
			document.form2.action = "pdfcertificadopaa2.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function despliegamodalm(_valor, _tip, mensa, pregunta) {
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

		function funcionmensaje() {
			var codigo = "<?php echo $_GET['id']; ?>";
			document.location.href = "contra-editarexpedirpaaa.php?id=" + codigo;

		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.form2.oculgen.value = "2";
					document.form2.submit();
					break;
				case "2":
					document.getElementById('banderin1').value = parseInt(document.getElementById('banderin1').value) - 1;
					document.form2.oculto.value = '2';
					document.form2.submit();
					break;
				case "3":
					document.getElementById('banderin2').value = parseInt(document.getElementById('banderin2').value) - 1;
					document.form2.oculto.value = '3';
					document.form2.submit();
					break;
			}
		}

		function aprobartodo(vari) {
			var opciones = document.getElementById("contador").value;
			if (vari.checked) {
				document.getElementById("contadorcert").value = opciones;
				for (var i = 0; i < opciones; i++) {
					document.getElementById("acepta[" + i + "]").checked = true;
				}
			} else {
				document.getElementById("contadorcert").value = 0;
				for (var i = 0; i < opciones; i++) {
					document.getElementById("acepta[" + i + "]").checked = false;
				}
			}
			document.form2.submit();
		}
	</script>
	<style>
		.c1 input[type="checkbox"]:not(:checked),
		.c1 input[type="checkbox"]:checked {
			position: absolute !important;
			left: -9999px !important;
		}

		.c1 input[type="checkbox"]:not(:checked)+#t1,
		.c1 input[type="checkbox"]:checked+#t1 {
			position: relative !important;
			padding-left: 1.95em !important;
			cursor: pointer !important;
		}

		/* checkbox aspect */
		.c1 input[type="checkbox"]:not(:checked)+#t1:before,
		.c1 input[type="checkbox"]:checked+#t1:before {
			content: '' !important;
			position: absolute !important;
			left: 0 !important;
			top: -3 !important;
			width: 1.55em !important;
			height: 1.55em !important;
			border: 2px solid #ccc !important;
			background: #fff !important;
			border-radius: 4px !important;
			box-shadow: inset 0 1px 3px rgba(0, 0, 0, .1) !important;
		}

		/* checked mark aspect */
		.c1 input[type="checkbox"]:not(:checked)+#t1:after,
		.c1 input[type="checkbox"]:checked+#t1:after {
			content: url(imagenes/tilde.png) !important;
			position: absolute !important;
			top: .1em;
			left: .3em !important;
			font-size: 1.3em !important;
			line-height: 0.8 !important;
			color: #09ad7e !important;
			transition: all .2s !important;
		}

		/* checked mark aspect changes */
		.c1 input[type="checkbox"]:not(:checked)+#t1:after {
			opacity: 0 !important;
			transform: scale(0) !important;
		}

		.c1 input[type="checkbox"]:checked+#t1:after {
			opacity: 1 !important;
			transform: scale(1) !important;
		}

		/* disabled checkbox */
		.c1 input[type="checkbox"]:disabled:not(:checked)+#t1:before,
		.c1 input[type="checkbox"]:disabled:checked+#t1:before {
			box-shadow: none !important;
			border-color: #bbb !important;
			background-color: #ddd !important;
		}

		.c1 input[type="checkbox"]:disabled:checked+#t1:after {
			color: #999 !important;
		}

		.c1 input[type="checkbox"]:disabled+#t1 {
			color: #aaa !important;
		}

		/* accessibility */
		.c1 input[type="checkbox"]:checked:focus+#t1:before,
		.c1 input[type="checkbox"]:not(:checked):focus+#t1:before {
			border: 2px dotted blue !important;
		}

		/* hover style just for information */
		.c1 #t1:hover:before {
			border: 2px solid #029461 !important;
		}

		#t1 {
			background-color: white !important;
		}




		.c2 input[type="checkbox"]:not(:checked),
		.c2 input[type="checkbox"]:checked {
			position: absolute !important;
			left: -9999px !important;
		}

		.c2 input[type="checkbox"]:not(:checked)+#t2,
		.c2 input[type="checkbox"]:checked+#t2 {
			position: relative !important;
			padding-left: 1.95em !important;
			cursor: pointer !important;
		}

		/* checkbox aspect */
		.c2 input[type="checkbox"]:not(:checked)+#t2:before,
		.c2 input[type="checkbox"]:checked+#t2:before {
			content: '' !important;
			position: absolute !important;
			left: 0 !important;
			top: -3 !important;
			width: 1.55em !important;
			height: 1.55em !important;
			border: 2px solid #ccc !important;
			background: #fff !important;
			border-radius: 4px !important;
			box-shadow: inset 0 1px 3px rgba(0, 0, 0, .1) !important;
		}

		/* checked mark aspect */
		.c2 input[type="checkbox"]:not(:checked)+#t2:after,
		.c2 input[type="checkbox"]:checked+#t2:after {
			content: url(imagenes/tilde.png) !important;
			position: absolute !important;
			top: .1em;
			left: .3em !important;
			font-size: 1.3em !important;
			line-height: 0.8 !important;
			color: #09ad7e !important;
			transition: all .2s !important;
		}

		/* checked mark aspect changes */
		.c2 input[type="checkbox"]:not(:checked)+#t2:after {
			opacity: 0 !important;
			transform: scale(0) !important;
		}

		.c2 input[type="checkbox"]:checked+#t2:after {
			opacity: 1 !important;
			transform: scale(1) !important;
		}

		/* disabled checkbox */
		.c2 input[type="checkbox"]:disabled:not(:checked)+#t2:before,
		.c2 input[type="checkbox"]:disabled:checked+#t2:before {
			box-shadow: none !important;
			border-color: #bbb !important;
			background-color: #ddd !important;
		}

		.c2 input[type="checkbox"]:disabled:checked+#t2:after {
			color: #999 !important;
		}

		.c2 input[type="checkbox"]:disabled+#t2 {
			color: #aaa !important;
		}

		/* accessibility */
		.c2 input[type="checkbox"]:checked:focus+#t2:before,
		.c2 input[type="checkbox"]:not(:checked):focus+#t2:before {
			border: 2px dotted blue !important;
		}

		/* hover style just for information */
		.c2 #t1:hover:before {
			border: 2px solid #029461 !important;
		}

		#t2 {
			background-color: white !important;
		}
	</style>
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'inve']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'inve']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='contra-expedirpaa.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='contra-expedirpaabuscar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('inve-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='contra-expedirpaabuscar.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<form name="form2" method="post" enctype="multipart/form-data">
		<input type="hidden" name="oculgen" id="oculgen" value="<?php echo $_POST['oculgen'] ?> ">
		<input type="hidden" name="banderin1" id="banderin1" value="<?php echo $_POST['banderin1']; ?>">
		<input type="hidden" name="banderin2" id="banderin2" value="<?php echo $_POST['banderin2']; ?>">
		<input type="hidden" name="limpiar" id="limpiar" value="<?php echo $_POST['limpiar']; ?>">
		<input type="hidden" name="clear" id="clear" value="<?php echo $_POST['clear']; ?>">
		<input type="hidden" name="codigosol" id="codigosol" value="<?php echo $_POST['codigosol']; ?>">
		<input type="hidden" name="posiciones" id="posiciones" value="<?php echo $_POST['posiciones']; ?>">
		<?php
		if (isset($_GET['id'])) {
			$_POST['codigosol'] = $_GET['id'];
		}
		function obtenerValorProducto($columna, $solicitud, $producto)
		{
			global $linkbd;
			$sql = "SELECT codigossol,$columna FROM contrasolicitudpaa WHERE codsolicitud='$solicitud' ";
			$res = mysqli_query($linkbd, $sql);
			$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
			$arreglo = explode("-", $row[0]);
			$arreglores = explode("-", $row[1]);
			$posicion = array_search($producto, $arreglo);
			return $arreglores[$posicion];
		}
		function existeProducto($codpro)
		{
			global $linkbd;
			$registros = explode(" ", $codpro);
			$retorno = false;
			for ($i = 0; $i < count($registros); $i++) {
				$sql = "SELECT * FROM productospaa WHERE codigo='$registros[$i]' AND estado='S' ";
				$result = mysqli_query($linkbd, $sql);
				$num = $result instanceof \mysqli_result ? mysqli_num_rows($result) : null;
				if ($num == 0) {
					$retorno = false;
					break;
				} else {
					$retorno = true;
				}
			}
			return $retorno;
		}
		$_POST['clear'] = 0;
		echo "<script>
				document.form2.clear.value=0;
					</script>";

		if ($_POST['oculgen'] == "") {
			$_POST['contadorcert'] = 0;
			$_POST['vigencia'] = vigencia_usuarios($_SESSION['cedulausu']);
			$sql = "SELECT codsolicitud,fecha,estado,observaciones,vigencia,descripcion,codigosaprob,codplan,fecha_certi,codigossol FROM contrasolicitudpaa WHERE codigo='$_POST[codigosol]' ";
			//echo $sql;
			$res = mysqli_query($linkbd, $sql);
			$registro = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
			if (!empty($registro[8])) {
				$_POST['fecha'] = $registro[8];
			} else {
				$_POST['fecha'] = date("d/m/Y");
			}
			$_POST['codadquisicion'] = $registro[0];
			$_POST['solproyec'] = $registro[0];
			$_POST['tipo'] = 1;
			$_POST['estado'] = $registro[2];
			if (\App\LegacyNumber::of($_POST['solproyec']) == 0) {
				$_POST['tipo'] = 2;
				$div = explode("-", $registro[7]);
				$_POST['codadquisicion'] = $registro[0];
				$_POST['codigos'] = $registro[9];
				$_POST['nadquisicion'] = $registro[5];
			}
			//$_POST[codadquisicion]=$registro[7];
			$_POST['observacion'] = $registro[3];
			if ($registro[2] == 'CE') {
				$_POST['finaliza'] = "1";
			} else if ($registro[2] == 'CO') {
				$_POST['finaliza2'] = "1";
			}



			echo "
						<script>
							document.getElementById('banderin1').value=0;
							document.getElementById('banderin2').value=0;
							document.getElementById('oculgen').value='1';
						</script>";
		}
		/*
					$sql="SELECT descripcion FROM contraplancompras WHERE codplan='$_POST[codadquisicion]' ";
					$res=mysql_query($sql,$linkbd);
					$row= mysql_fetch_row($res);
					$_POST[nadquisicion]=$row[0];
					*/
		//****
		if (\App\LegacyNumber::of($_POST['tipo']) == 1) {
			$_POST['nadquisicion'] = 'SOLICITUD DE PRODUCTOS A ALMACEN';
			$sql = "SELECT activo FROM contrasoladquisiciones WHERE codsolicitud='$_POST[solproyec]' ";
			$res = mysqli_query($linkbd, $sql);
			$fila = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
			$_POST['esliberado'] = $fila[0];
		}


		?>
		<table class="inicio">
			<tr>
				<td class="titulos" style="width:100%;">.: Tipo
					<input type="hidden" name="codigosol" id="codigosol" value="<?php echo $_POST['codigosol']; ?>">
					<select name="tipo" id="tipo" onKeyUp="return tabular(event,this)" onChange="cargarproyecto()" style="width:20%;">
						<option value='1' <?php if (\App\LegacyNumber::of($_POST['tipo']) == 1) {
												echo 'SELECTED';
											} ?>>Orden de Compra</option>
						<option value='2' <?php if (\App\LegacyNumber::of($_POST['tipo']) == 2) {
												echo 'SELECTED';
											} ?>>Manual</option>
					</select>
				</td>
				<td style="width:80%;">
				</td>
			</tr>
		</table>
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="8">Certificar PAA</td>

			</tr>
			<tr>
				<td class="saludo1" style="width:13%">Fecha:</td>
				<td width="13%"><input name="fecha" type="text" id="fecha" title="DD/MM/YYYY" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" style="width: 80%">&nbsp;<img src="imagenes/calendario04.png" style="width:20px; cursor:pointer;" title="Calendario" onClick="displayCalendarFor('fecha');" class="icobut" /></td>
				<td class="saludo1" style="width:13%"><?php if (\App\LegacyNumber::of($_POST['tipo']) == 1) {
															echo "Solicitud:";
														} else {
															echo "Codigo UNSPSC";
														} ?></td>
				<td style="width:30%">
					<?php if (\App\LegacyNumber::of($_POST['tipo']) == 1) { ?>
						<select name="solproyec" id="solproyec" onChange="cargarproyecto()" style="width: 90%">
							<option value=''>Seleccione...</option>
							<?php
							$sql = "SELECT csp.codigo,csp.codsolicitud,csp.descripcion,csa.vigencia FROM contrasolicitudpaa AS csp,contrasoladquisiciones AS csa WHERE csp.codsolicitud=csa.codsolicitud AND csp.codsolicitud='$_POST[solproyec]' ";
							$res = mysqli_query($linkbd, $sql);
							while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
								if ($_POST['solproyec'] == $row[1]) {
									echo "<option value='$row[1]' SELECTED>$row[1] - " . substr($row[2], 0, 88) . "...</option>";
									$_POST['codigo'] = $row[0];
									$_POST['vigencia'] = $row[3];
									$_POST['solproyecod'] = $row[1];
									$_POST['codigot'] = $row[1];
									$_POST['nomobjeto'] = $row[2];
								} else {
									echo "<option value='$row[1]'>$row[1] - " . substr($row[2], 0, 88) . "...</option>";
								}
							}
							echo "<input type='hidden' name='codigo' id='codigo' value='$_POST[codigo]' />";
							echo "<input type='hidden' name='vigencia' id='vigencia' value='$_POST[vigencia]' />";
							echo "<input type='hidden' name='solproyecod' id='solproyecod' value='$_POST[solproyecod]' />";
							echo "<input type='hidden' name='codigot' id='codigot' value='$_POST[codigot]' />";
							echo "<input type='hidden' name='nomobjeto' id='nomobjeto' value='$_POST[nomobjeto]' />";
							?>
						</select>
						<span style="text-decoration: underline;cursor:pointer"><b><a href="#" onClick="versolicitud()">VER</a></b></span>
					<?php } else { ?>
						<input type="text" name="codigos" id="codigos" value="<?php echo $_POST['codigos']; ?>" style="width:100%;" readonly />
						<input type='hidden' name='solproyec' id='solproyec' value='<?php echo $_POST['solproyec']; ?>' />
					<?php } ?>
				</td>
				<td rowspan="6" colspan="2" style="background:url(imagenes/FONDO-1.png); background-repeat:no-repeat; background-position:right; background-size: 100% 100%;"></td>
				<td style="width:5%"></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:5%;">C&oacute;digo Plan(es) de Compras:</td>
				<td valign="middle" width="10%">
					<input type="hidden" name="codadqant" id="codadqant" value="<?php echo $_POST['codadqant']; ?>" />
					<input type="text" id="codadquisicion" name="codadquisicion" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="buscadquisicion(event)" value="<?php echo $_POST['codadquisicion'] ?>" readonly onClick="document.getElementById('codadquisicion').focus();document.getElementById('codadquisicion').select();" style="width:90%" <?php if ($_POST['actiblo'] == "readonly") {
																																																																																																		echo "disabled";
																																																																																																	} ?>>
				</td>
				<td class="saludo1" style="width:6%;">Objeto:</td>
				<td colspan="1">
					<input name="nadquisicion" type="text" value="<?php echo $_POST['nadquisicion'] ?>" style="width:100%" <?php echo $_POST['actiblo']; ?> readonly>
					<input type="hidden" name="estado" value="<?php echo $_POST['estado'] ?>" <?php echo $_POST['estado']; ?>>
				</td>
			</tr>
			<tr>
				<td class="saludo1" style="width:5%">Observaciones:</td>
				<td colspan="3">
					<input name="observacion" type="text" id="observacion" value="<?php echo $_POST['observacion']; ?>" style="width: 74%;text-align:left;height: 60px">
					<div style="border: 1px dashed gray;padding-left: 2%;float: right;margin-top: -1px;margin-left: -1px;padding-bottom: 11px;padding-top: 5px;padding-right: 20px;">
						<div style="display:inline-block;"><label style="background-color: white !important; color:#555;font-size:10px">Aprobar certificado:</label></div>
						<div class="c1" style="display:inline-block"><input type="checkbox" id="finaliza" name="finaliza" onChange="validafinalizar(this)" <?php if (isset($_POST['finaliza'])) {
																																								echo "checked";
																																							} ?> value="<?php echo $_POST['finaliza'] ?>" /><label for="finaliza" id="t1"></label></div>
						<br><br>
						<div style="display:inline-block;"><label style="background-color: white !important; color:#555;font-size:10px">Corregir solicitud: <?php echo str_repeat('&nbsp;', 2); ?></label></div>
						<div class="c2" style="display:inline-block"><input type="checkbox" id="finaliza2" name="finaliza2" onChange="validafinalizar(this)" <?php if (isset($_POST['finaliza2'])) {
																																									echo "checked";
																																								} ?> value="<?php echo $_POST['finaliza2'] ?>" /><label for="finaliza2" id="t2"></label></div>
					</div>
				</td>

			</tr>
		</table>
		<input type="hidden" name="vigencia" id="vigencia" value="<?php echo $_POST['vigencia']; ?>">
		<div class="subpantallac" style="height:43.5%; width:99.5%; overflow:hidden">
			<table>
				<tr>
					<td valign="top" style="width: 70%">
						<div class="container1" style="overflow-y:scroll; overflow-x:hidden; max-height: 350px; height: 350px">
							<table class="inicio">
								<tr>
									<td class="titulos" colspan="10">PRODUCTOS A CERTIFICAR</td>
								</tr>
								<tr>
									<td class="titulos2" style="width:7%"><input type="checkbox" name="todos" id="todos" <?php if (isset($_POST['todos'])) {
																																echo "CHECKED";
																															} ?> style="height:10px !important" onChange="aprobartodo(this)" /> Aprobar</td>
									<td class="titulos2" style="width:10%">Codigo UNSPSC</td>
									<td class="titulos2" style="width:15%">Detalle</td>
									<td class="titulos2" style="width:10%" align="middle">Codigo Plan</td>
									<td class="titulos2" style="width:20%">Modalidad Adq.</td>
									<td class="titulos2" style="width:10%">Duracion</td>
									<td class="titulos2" style="width:25%">Responsable</td>

								</tr>
								<?php

								if ($_POST['oculgen'] != "2") {
									$sql = "SELECT codigosaprob,codplan,valoresunit FROM contrasolicitudpaa WHERE codigo='$_POST[codigosol]' ";
									$res = mysqli_query($linkbd, $sql);
									$fila = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
									$codigosres = "";
									$planes = "";
									if (!empty($fila[0])) {
										$codigosres = $fila[0];
										$planes = $fila[1];
										$valores = $fila[2];
									} else {
										$sql = "SELECT codigossol,codplan,valoresunit FROM contrasolicitudpaa WHERE codigo='$_POST[codigosol]' ";
										$res = mysqli_query($linkbd, $sql);
										$fila1 = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
										$codigosres = $fila1[0];
										$planes = $fila1[1];
										$valores = $fila1[2];
									}

									$resultante = explode("-", $codigosres);
									$resplanes = explode("-", $planes);
									$resvalores = explode("-", $valores);
									$co = 'saludo1a';
									$co2 = 'saludo2';
									for ($i = 0; $resultante != null && $i < count($resultante); $i++) {
										$sql = "SELECT cp.* FROM contraplancompras cp WHERE cp.codplan='" . $resplanes[$i] . "' AND cp.estado='S' ";
										$res = mysqli_query($linkbd, $sql);
										$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
										$modalidad = $row[8];
										$contacto = $row[15];
										$duracion = explode("/", $row[7]);
										$vtotal = $row[10];

										$sqlr = "Select descripcion_valor from dominios  where nombre_dominio='MODALIDAD_SELECCION' and (valor_final IS NULL or valor_final ='') AND (tipo='S' OR tipo='1') AND valor_inicial='$modalidad' LIMIT 0,1";
										$re = mysqli_query($linkbd, $sqlr);
										$rmod = $re instanceof \mysqli_result ? mysqli_fetch_row($re) : null;
										$sql = "SELECT nombre FROM productospaa WHERE codigo='$resultante[$i]' AND estado='S' ";
										$r = mysqli_query($linkbd, $sql);
										$ro = $r instanceof \mysqli_result ? mysqli_fetch_row($r) : null;
										$dura = (float)$duracion[0] + ((float)$duracion[1] * 30);
										echo "<tr class='$co' >";
										echo "<td><input type='checkbox' name='acepta[$i]' id='acepta[$i]' onChange='comprueba($arreglouns[$i],this)' CHECKED/></td>";
										echo "<td><input type='hidden' name='dcodigos[]' value='$resultante[$i]'/> $resultante[$i] </td>";
										echo "<td><input type='hidden' name='dnomsol[]' value='$ro[0]'/>$ro[0]</td>";
										echo "<td align='middle'><input type='hidden' name='dpaa[]' value='$resplanes[$i]'/> $resplanes[$i]</td>";
										echo "<td><input type='hidden' name='modadqui[]' value='$rmod[0]'/>$rmod[0]</td>";
										echo "<td><input type='hidden' name='dur[]' value='$dura'/>$duracion[0] DIAS / $duracion[1] MESES</td>";
										echo "<td><input type='hidden' name='val[]' value='$resvalores[$i]'/>$contacto</td>";
										echo "</tr>";
										$aux = $co;
										$co = $co2;
										$co2 = $aux;
									}
									$_POST['contadorcert'] = count($resultante);
								}

								?>
							</table>
						</div>
					</td>
					<td valign="top" style="width: 30%">
						<div class="container2" style="overflow-y:scroll; overflow-x:hidden; max-height: 350px; height: 350px">
							<table class="inicio">
								<tr>
									<td class="titulos" colspan="3">PRODUCTOS SOLICITADOS</td>
								</tr>
								<tr>
									<td class="titulos2" style="width:30%">Codigo UNSPSC</td>
									<td class="titulos2" style="width:40%">Detalle</td>
									<td class="titulos2" style="width:30%">Tipo.</td>

								</tr>
								<?php
								if (\App\LegacyNumber::of($_POST['tipo']) == 1) {
									$sql = "SELECT codigossol FROM contrasolicitudpaa WHERE codsolicitud='$_POST[solproyec]' ";
									$res = mysqli_query($linkbd, $sql);
									$fila = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
								} else {
									$fila[0] = $_POST['codigos'];
								}
								if (!empty($fila[0])) {
									$resultado = explode("-", $fila[0]);
									for ($i = 0; $i < count($resultado); $i++) {
										$sql = "SELECT nombre FROM productospaa WHERE codigo='$resultado[$i]' AND estado='S' ";
										$r = mysqli_query($linkbd, $sql);
										$ro = $r instanceof \mysqli_result ? mysqli_fetch_row($r) : null;
										echo "<tr class='$co' id='$i'>";
										echo "<td>$resultado[$i] </td>";
										echo "<td>$ro[0]</td>";
										echo "<td>PRODUCTO</td>";
										echo "</tr>";
										$aux = $co;
										$co = $co2;
										$co2 = $aux;
									}
									$_POST['contador'] = count($resultado);
								}

								?>
							</table>
						</div>

					</td>
				</tr>
			</table>


		</div>
		<input type="hidden" name="oculto" id="oculto" value="1">
		<input type="hidden" name="esliberado" id="esliberado" value="<?php echo $_POST['esliberado']; ?>">
		<input type="hidden" name="contador" id="contador" value="<?php echo $_POST['contador']; ?>">
		<input type="hidden" name="contadorcert" id="contadorcert" value="<?php echo $_POST['contadorcert']; ?>">
		<?php
		if ($_POST['oculgen'] == "2") {
			$aceptar = $_POST['finaliza'];
			$rechazar = $_POST['finaliza2'];
			$solicitud = $_POST['solproyec'];
			$codigos = "";
			if (!empty($_POST['fecha'])) {
				$pos = strpos($_POST['fecha'], "-");
				if ($pos === false) {
					$fechaf = cambiar_fecha($_POST['fecha']);
				} else {
					$fechaf = $_POST['fecha'];
				}
			} else {
				$fechaf = "";
			}
			$totalcert = 0;
			for ($i = 0; $i < $_POST['contador']; $i++) {
				if (isset($_POST['acepta'][$i])) {
					$codigos .= ($_POST['dcodigos'][$i] . "-");
					if (\App\LegacyNumber::of($_POST['tipo']) == 1) {
						$cantidad .= (obtenerValorProducto("cantidadunit", $solicitud, $_POST['dcodigos'][$i]) . "-");
						$valores .= (obtenerValorProducto("valoresunit", $solicitud, $_POST['dcodigos'][$i]) . "-");
						$totalcert += $valores;
					} else {
						$cantidad .= '1-';
						$valores .= round($vtotal / count(explode("-", $_POST['codigos'])), 2) . '-';
						$totalcerti += $valores;
					}
					$planes .= ($_POST['dpaa'][$i] . "-");
				}
			}
			$codigos = substr($codigos, 0, -1);
			$cantidad = substr($cantidad, 0, -1);
			$valores = substr($valores, 0, -1);
			$planes = substr($planes, 0, -1);
			if (isset($aceptar)) {
				if (\App\LegacyNumber::of($_POST['tipo']) == 1) {
					$sql = "SELECT codproductos,numproductos,valunitariop FROM contrasoladquisiciones WHERE codsolicitud='$solicitud' ";
					$res = mysqli_query($linkbd, $sql);
					$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
					$totprod = "";
					$totval = "";
					$totnum = "";
					$totplan = $planes;
					if (empty($row[0])) {
						$totprod = $codigos;
						$totval = $valores;
						$totnum = $cantidad;
					} else {
						$codigosprods = explode("-", $row[0]);
						$numprods = explode("-", $row[1]);
						$valprods = explode("-", $row[2]);
						for ($i = 0; $i < count($codigosprods); $i++) {
							if (in_array($codigosprods[$i], explode("-", $codigos))) {
								$totprod .= ($codigosprods[$i] . "-");
								$totval .= ($valprods[$i] . "-");
								$totnum .= ($numprods[$i] . "-");
							}
						}
						$totprod = substr($totprod, 0, -1);
						$totval = substr($totval, 0, -1);
						$totnum = substr($totnum, 0, -1);
					}


					$sql = "UPDATE contrasolicitudpaa SET estado='CE',observaciones='$_POST[observacion]',codigosaprob='$codigos',codplan='$totplan',fecha_certi='$fechaf',valtotalcerti='$totalcert' WHERE codsolicitud=$solicitud";
					mysqli_query($linkbd, $sql);
					$sql = "UPDATE contrasoladquisiciones SET codplan='$totplan',objeto='$_POST[nomobjeto]',codproductos='$totprod',numproductos='$totnum',valunitariop='$totval'  WHERE codsolicitud=$solicitud";
					mysqli_query($linkbd, $sql);
				} else {
					$codigosprods = explode("-", $_POST['codigos']);
					$numprods = '1-';
					$valprods = round($vtotal / count(explode("-", $_POST['codigos'])), 2) . '-';
					for ($i = 0; $i < count($codigosprods); $i++) {
						if (in_array($codigosprods[$i], explode("-", $codigos))) {
							$totprod .= ($codigosprods[$i] . "-");
							$totval .= $numprods;
							$totnum .= $valprods;
						}
					}
					$totprod = substr($totprod, 0, -1);
					$totval = substr($totval, 0, -1);
					$totnum = substr($totnum, 0, -1);
					$sql = "UPDATE contrasolicitudpaa SET estado='CE',observaciones='$_POST[observacion]',codigosaprob='$totprod',codplan='$planes',fecha_certi='$fechaf',valtotalcerti='$totalcert' WHERE codigo=$solicitud";
					view($sql);
				}
			} else if (isset($rechazar)) {
				if (\App\LegacyNumber::of($_POST['tipo']) == 1) {
					$sql = "UPDATE contrasolicitudpaa SET estado='CO',observaciones='$_POST[observacion]',codigosaprob='',codplan='',valtotalcerti='0' WHERE codsolicitud=$solicitud";
					mysqli_query($linkbd, $sql);
					$sql = "UPDATE contrasoladquisiciones SET codplan='',objeto='',codproductos='',numproductos='',valunitariop='' WHERE codsolicitud=$solicitud";
					mysqli_query($linkbd, $sql);
				} else {
					$sql = "UPDATE contrasolicitudpaa SET estado='CO',observaciones='$_POST[observacion]',codigosaprob='$codigos',codplan='$planes',fecha_certi='$fechaf',valtotalcerti='0' WHERE codigo=$solicitud";
					view($sql);
				}
			}
			echo "<script>despliegamodalm('visible','1','Certificado Generado con Exito');</script>";
			$_POST['oculgen'] = "";
		}
		?>
	</form>
	<div id="bgventanamodal2">
		<div id="ventanamodal2">
			<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;">
			</IFRAME>
		</div>
	</div>
	</div>
	</div>
</body>

</html>
<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
require "validaciones.inc";
require "conversor.php";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
?>
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html" />
	<title>IDEAL 10 - Planeacion estrategica</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script src="JQuery/jquery-2.1.4.min.js"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script src="node_modules/autonumeric/autonumeric.js"></script>
	<style>
		.onoffswitch {
			position: relative !important;
			width: 69px !important;
			/* -webkit-user-select:none !important; 
				-moz-user-select:none !important; 
				-ms-user-select: none !important; */
		}

		.onoffswitch-checkbox {
			display: none !important;
		}

		.onoffswitch-label {
			display: block !important;
			overflow: hidden !important;
			cursor: pointer !important;
			border: 2px solid #999999 !important;
			border-radius: 20px !important;
			padding: 0 !important;
		}

		.onoffswitch-inner {
			display: block !important;
			width: 200% !important;
			margin-left: -100% !important;
			transition: margin 0.3s ease-in 0s !important;
		}

		.onoffswitch-inner:before,
		.onoffswitch-inner:after {
			display: block !important;
			float: left !important;
			width: 50% !important;
			height: 20px !important;
			padding: 0 !important;
			line-height: 20px !important;
			font-size: 14px !important;
			color: white !important;
			font-family: Trebuchet, Arial, sans-serif !important;
			font-weight: bold !important;
			box-sizing: border-box !important;


		}

		.onoffswitch-inner:before {
			content: "SI" !important;
			padding-left: 10px !important;
			background-color: #55AB81 !important;
			color: #FFFFFF !important;
		}

		.onoffswitch-inner:after {
			content: "NO" !important;
			padding-right: 10px !important;
			background-color: #EEEEEE !important;
			color: #999999 !important;
			text-align: right !important;

		}

		.onoffswitch-switch {
			display: block !important;
			width: 15px !important;
			height: 15px !important;
			margin: 1.5px !important;
			background: #FFFFFF !important;
			position: absolute !important;
			top: 0 !important;
			bottom: 0 !important;
			right: 45px !important;
			border: 2px solid #999999 !important;
			border-radius: 20px !important;
			transition: all 0.3s ease-in 0s !important;
		}

		.onoffswitch-checkbox:checked+.onoffswitch-label .onoffswitch-inner {
			margin-left: 0 !important;
		}

		.onoffswitch-checkbox:checked+.onoffswitch-label .onoffswitch-switch {
			right: 0px !important;
		}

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
			top: 2 !important;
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
			top: 2 !important;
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
		.c2 #t2:hover:before {
			border: 2px solid #029461 !important;
		}

		#t2 {
			background-color: white !important;
		}
	</style>
	<script>
		jQuery(function($) {
			$('#valacti').autoNumeric('init');
		});
		jQuery(function($) {
			$('#aporconv').autoNumeric('init');
		});
		jQuery(function($) {
			$('#apormuni').autoNumeric('init');
		});

		function compruebabanco(verifica) {
			var bloqueo = document.form2.bloqueartodo.value;

			if (bloqueo != "1") {
				if (verifica.checked) {
					document.getElementById("contadorcert").value = parseInt(document.getElementById("contadorcert").value) + 1;
				} else {
					document.getElementById("contadorcert").value = parseInt(document.getElementById("contadorcert").value) - 1;
				}

			}
			document.form2.submit();
		}

		function aprobartodobanco(vari) {
			var opciones = document.getElementById("contadorsol").value;
			if (vari.checked) {
				document.getElementById("contadorcert").value = opciones;
				for (var i = 0; i < opciones; i++) {
					document.getElementById("aceptab[" + i + "]").checked = true;
				}
			} else {
				document.getElementById("contadorcert").value = 0;
				for (var i = 0; i < opciones; i++) {
					document.getElementById("aceptab[" + i + "]").checked = false;
				}

			}
			document.form2.submit();
		}

		function validafinalizar(e) {
			var id = e.id;
			var check = e.checked;
			var cantidad = document.getElementById("contadorcert").value;
			var aporteMunicipio = document.form2.aporconvu.value;
			var aporteConvenio = document.form2.apormuniu.value;
			var valorTotalProyecto = document.form2.valorproyectosinformato.value;
			var totalAporte = aporteMunicipio + aporteConvenio;

			if (id == 'finaliza') {
				if (cantidad == 0) {
					despliegamodalm4('visible', '6', 'Debe certificar por lo menos una meta');
					document.form2.finaliza.checked = false;
				} else if (totalAporte > valorTotalProyecto) {
					despliegamodalm4('visible', '6', 'El total de aportes debe ser menor que el valor del proyecto');
					document.form2.finaliza.checked = false;
				} else {

					if (check) {
						document.getElementById("bloqueartodo").value = "1";
					} else {
						document.getElementById("bloqueartodo").value = "0";
					}
					document.form2.submit();
				}

			} else {
				document.form2.finaliza.checked = false;
				document.form2.submit();
			}

			//

		}

		function pdfsolicitudbanco() {
			document.form2.action = "pdfbancoproyecto.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
		}

		function buscarubro(e) {
			if (document.form2.codrubro.value != "") {
				document.form2.bcrubro.value = '1';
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
						var tipo = "inversion";
						document.getElementById('ventana2').src = "contra-soladquisicionescuentasppto2.php?ti=2&ti2=" + tipo;
						break;
					case "5":
						document.getElementById('ventana2').src = "contra-soladquisicionesproyectos.php";
						break;
					case "6":
						document.getElementById('ventana2').src = "contra-productos-ventana.php";
						break;
					case "7":
						document.getElementById('ventana2').src = "contra-planproyectos.php";
						break;
				}
			}
		}

		function validar() {
			document.form2.oculto.value = 3;
			document.form2.submit();
		}

		function guardar() {

			var aporteMunicipio = document.form2.aporconvu.value;
			var aporteConvenio = document.form2.apormuniu.value;
			var valorTotalProyecto = document.form2.valorproyectosinformato.value;

			if (document.form2.fecha.value != '' && document.form2.codproyecto.value != '') {
				despliegamodalm4('visible', '4', 'Esta seguro de aprobar este proyecto?');
			} else {
				despliegamodalm4('visible', '2', 'Falta informacion para poder guardar');

			}
		}

		function despliegamodalm(_valor, _tip, mensa) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
			} else {
				var coding = document.getElementById('codigo').value;
				var vigen = document.getElementById('vigencia').value;
				switch (_tip) {

					case "1":
						document.getElementById('ventanam').src = "ventana-mensaje1.php?titulos=Se Guardo El Proyecto \"" + coding + "\" con Exito";
						break;
					case "2":
						document.getElementById('ventanam').src = "ventana-mensaje2.php?titulos=" + mensa;
						break;
					case "3":
						document.getElementById('ventanam').src = "ventana-mensaje2.php?titulos=" + mensa;
						break;
					case "4":
						document.getElementById('ventanam').src = "ventana-consulta1.php?titulos=" + mensa + "&idresp=1";
						break;
					case "5":
						document.getElementById('ventanam').src = "ventana-mensaje1.php?titulos=" + mensa;
						break;
				}
			}
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.form2.oculto.value = "2";
					document.form2.submit();
					break;

			}
		}

		function despliegamodalm3(_valor, _tipo, _nomb) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
			} else {
				var coding = document.getElementById('codigo').value;
				var vigen = document.getElementById('vigencia').value;
				switch (_tipo) {
					case 1:
						document.getElementById('ventanam').src = "ventana-mensaje1.php?titulos=Se Guardo El Proyecto \"" + coding + "\" con Exito";
						break;
					case 2:
						document.getElementById('ventanam').src = "ventana-mensaje2.php?titulos=Ya se ingreso el codigo \"" + coding + "\" de la vigencia " + vigen;
						break;
					case 3:
						document.getElementById('ventanam').src = "ventana-mensaje2.php?titulos=Ya se ingreso un Archivo con el nombre \"" + _nomb + "\"";
						break;
				}

			}
		}

		function funcionmensaje() {
			document.location.href = "plan-editarexpedirbppim.php?id=" + document.getElementById('solproyecod').value;
		}

		function agregarubro() {
			if (document.getElementById('myonoffswitch').value == 1) {
				if (document.form2.codrubro.value != "" && document.form2.fuente.value != "" && parseFloat(document.form2.valor.value) > 0 && document.form2.valor.value != "") {
					if (parseFloat(document.getElementById('saldo').value) >= parseFloat(document.getElementById('valor').value)) {
						document.form2.agregadet2.value = 1;
						document.form2.submit();
					} else {
						despliegamodalm4('visible', '2', 'La Cuenta "' + document.getElementById('codrubro').value + '" no tiene saldo suficiente');
					}
				} else {
					despliegamodalm4('visible', '2', 'Falta informacion para poder Agregar');
				}
			}
		}

		function agregafuente() {
			if (document.getElementById('myonoffswitch').value != 1) {
				if (document.form2.ffinciacion.value != "" && parseFloat(document.form2.valor.value) > 0 && document.form2.valor.value != "") {

					document.form2.agregadet8.value = 1;
					document.form2.submit();


				} else {
					despliegamodalm4('visible', '2', 'Falta informacion para poder Agregar');
				}
			}
		}

		function agregarchivo() {
			if (document.form2.rutarchivo.value != "") {
				document.form2.agregadet3.value = 1;
				document.form2.submit();
			} else {
				despliegamodalm4('visible', '2', 'Debe especificar la ruta del archivo');
			}
		}

		function agregameta() {
			document.getElementById('contador').value = parseInt(document.getElementById('contador').value) + 1;
			document.form2.agregadet7.value = 1;
			document.form2.submit();
		}

		function despliegamodalm4(_valor, _tip, mensa) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
			} else {
				switch (_tip) {
					case "1":
						document.getElementById('ventanam').src = "ventana-mensaje1.php?titulos=Se Guardo con Exito";
						break;
					case "2":
						document.getElementById('ventanam').src = "ventana-mensaje3.php?titulos=" + mensa;
						break;
					case "3":
						document.getElementById('ventanam').src = "ventana-mensaje2.php?titulos=" + mensa;
						break;
					case "4":
						document.getElementById('ventanam').src = "ventana-consulta1.php?titulos=" + mensa + "&idresp=1";
						break;
					case "5":
						document.getElementById('ventanam').src = "ventana-mensaje1.php?titulos=" + mensa;
						break;
					case "6":
						document.getElementById('ventanam').src = "ventana-mensaje7.php?titulos=" + mensa;
						break;
				}
			}
		}

		function recargarPagina() {

			document.form2.submit();

		}

		function eliminar2(variable) {
			if (confirm("Esta Seguro de Eliminar")) {
				var eliminar = document.getElementById('elimina');
				eliminar.value = variable;
				document.getElementById('banderin1').value = parseInt(document.getElementById('banderin1').value) - 1;
				document.form2.submit();
			}
		}

		function eliminar3(variable) {
			if (confirm("Esta Seguro de Eliminar")) {
				var eliminar = document.getElementById('eliminarc');
				eliminar.value = variable;
				document.form2.submit();
			}
		}

		function cambiocheck() {
			if (document.getElementById('myonoffswitch').value == 1) {
				document.getElementById('myonoffswitch').value = 0;
			} else {
				document.getElementById('myonoffswitch').value = 1;
			}

			document.form2.submit();
		}

		function descarga($arreglo) {
			var nombre = "<?php echo sizeof(is_countable($arreglo) ? $arreglo : (array) $arreglo); ?>";
			alert(nombre);
		}

		function cargarproyecto(variable) {
			document.form2.oculto.value = "";
			document.form2.submit();
		}

		function generabppim() {
			document.form2.action = "pdfcertificabanco.php";
			document.form2.target = "_blank";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function buscaproyectos() {
			document.form2.bcproyectos.value = "1";
			document.form2.submit();
		}

		function cambiaValor() {
			document.form2.calculaValor.value = "1";
			document.form2.submit();
		}
	</script>
	<?php
	function calcularTamano($ruta)
	{
		return filesize($ruta);
	}
	function limpiarnum($numero)
	{
		$acum = "";
		if (!str_contains($numero, "$")) {
			return $numero;
		} else {
			for ($i = 0; $i < strlen($numero); $i++) {
				if (!($numero[$i] == '$' || $numero[$i] == '.')) {
					$acum .= $numero[$i];
				}
			}
			$pos = strpos($acum, ",");
			return substr($acum, 0, $pos);
		}
	}
	titlepag();
	?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'plan']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'plan']); ?>

	<span id="todastablas2"></span>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='plan-expedirbppim.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='plan-buscarexpedirbppim.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('plan-principal.php','',''); mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<form name="form2" method="post" enctype="multipart/form-data">
		<?php

		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
		$linkbd = conectar_v7();

		if ($_POST['oculto'] == "" || $_POST['bcproyectos'] == "1") {
			$_POST['onoffswitch'] = 1;
			$_POST['tabgroup1'] = 1;
			$_POST['vigencia'] = $vigusu;
			$_POST['fecha'] = date("d/m/Y");
			unset($_POST['nomarchivos']);
			unset($_POST['rutarchivos']);
			unset($_POST['tamarchivos']);
			unset($_POST['patharchivos']);
			// $_POST['valactiu'] = $_POST['aporconvu'] = $_POST['apormuniu'] = $_POST['valorproyecto'] = 0;

			if (\App\LegacyNumber::of($_POST['tipo']) == 1) {
				$sql = "SELECT codproyecto FROM contrasolicitudproyecto WHERE codigo='$_POST[solproyecod]' ";
				$res = mysqli_query($linkbd, $sql);
				$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
				$_POST['codproyecto'] = $row[0];
				$codigo = $_POST['codproyecto'];
			} else {
				$codigo = $_POST['codproyecto'];
			}

			$sqlProyectoCab = "SELECT id FROM ccpproyectospresupuesto WHERE codigo = '$codigo' AND vigencia = '$vigusu'";
			$rowProyectoCab = ($legacyQueryResult = mysqli_query($linkbd, $sqlProyectoCab)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

			$sqlProyectoProductos = "SELECT sector, programa, subprograma, producto, indicador FROM ccpproyectospresupuesto_productos WHERE codproyecto = $rowProyectoCab[0]";
			$resProyectoProductos = mysqli_query($linkbd, $sqlProyectoProductos);
			while ($rowProyectosProductos = $resProyectoProductos instanceof \mysqli_result ? mysqli_fetch_row($resProyectoProductos) : null) {

				$_POST['fuentes'][] = $rowProyectosProductos[0];
				$_POST['ccs'][] = $rowProyectosProductos[1];

				$sqlSector = "SELECT nombre FROM ccpetsectores WHERE codigo = '$rowProyectosProductos[0]' AND version = (SELECT MAX(version) FROM ccpetsectores)";
				$rowSector = ($legacyQueryResult = mysqli_query($linkbd, $sqlSector)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

				$_POST['sectores'][] = $rowProyectosProductos[0] . " - " . $rowSector[0];

				$sqlPrograma = "SELECT nombre FROM ccpetprogramas WHERE codigo = '$rowProyectosProductos[1]' AND version = (SELECT MAX(version) FROM ccpetprogramas)";
				$rowPrograma = ($legacyQueryResult = mysqli_query($linkbd, $sqlPrograma)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

				$_POST['programas'][] = $rowProyectosProductos[1] . " - " . $rowPrograma[0];

				$sqlSubPrograma = "SELECT nombre_subprograma FROM ccpetprogramas WHERE codigo_subprograma = '$rowProyectosProductos[2]' AND version = (SELECT MAX(version) FROM ccpetprogramas)";
				$rowSubPrograma = ($legacyQueryResult = mysqli_query($linkbd, $sqlSubPrograma)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

				$_POST['subProgramas'][] = $rowProyectosProductos[2] . " - " . $rowSubPrograma[0];

				$sqlProducto = "SELECT producto FROM ccpetproductos WHERE cod_producto = '$rowProyectosProductos[3]' AND version = (SELECT MAX(version) FROM ccpetproductos)";
				$rowProducto = ($legacyQueryResult = mysqli_query($linkbd, $sqlProducto)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

				$_POST['productos'][] = $rowProyectosProductos[3] . " - " . $rowProducto[0];

				$sqlIndicadorProducto = "SELECT indicador_producto FROM ccpetproductos WHERE codigo_indicador = '$rowProyectosProductos[4]' AND version = (SELECT MAX(version) FROM ccpetproductos)";
				$rowIndicadorProducto = ($legacyQueryResult = mysqli_query($linkbd, $sqlIndicadorProducto)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

				$_POST['indicadorProductos'][] = $rowProyectosProductos[4] . " - " . $rowIndicadorProducto[0];
			}
		}

		if ($_POST['calculaValor'] == "1") {
			$total = $valorMunicipio = $valorConvenio = 0;
			$valorMunicipio = $_POST['apormuniu'];
			$valorConvenio = $_POST['aporconvu'];
			$total = \App\LegacyNumber::of($valorMunicipio) + \App\LegacyNumber::of($valorConvenio);
			$_POST['valactiu'] = $total;
			$_POST['valacti'] = $total;
			$_POST['valorproyecto'] = number_format((float) ($total ?? 0), 2);
			$_POST['valorproyectosinformato'] = $total;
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
				break;
			case 4:
				$check4 = 'checked';
				break;
		}
		?>
		<?php
		function existeSolicitudMeta($proyecto, $meta)
		{
			global $linkbd;
			$sql = "SELECT 1 FROM contrasolicitudproyecto,contrasolicitudproyecto_det where contrasolicitudproyecto.codigo='$proyecto' AND  contrasolicitudproyecto_det.valor='$meta' AND contrasolicitudproyecto.codsolicitud=contrasolicitudproyecto_det.codigosol";
			$res = mysqli_query($linkbd, $sql);
			$num = $res instanceof \mysqli_result ? mysqli_num_rows($res) : null;
			return $num;
		}
		?>
		<div class="tabsmeci" style="height:78.5%; width:99.6%">
			<div class="tab">
				<input type="radio" id="tab-1" name="tabgroup1" value="1" <?php echo $check1; ?>>
				<label for="tab-1">Proyecto</label>
				<div class="content" style="overflow:hidden;">
					<table class="inicio">
						<tr>
							<td class="titulos" style="width:100%;">.: Tipo
								<select name="tipo" id="tipo" onKeyUp="return tabular(event,this)" onChange="cargarproyecto()" style="width:20%;">
									<option value='1' <?php if (\App\LegacyNumber::of($_POST['tipo']) == 1) {
															echo 'SELECTED';
														} ?>>Solicitud de Compra</option>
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
							<td class="titulos" colspan="8">Certificar BPPIM</td>

						</tr>
						<tr>

							<td class="saludo1" style="width:5%">Fecha:</td>
							<td width="6%"><input name="fecha" onChange="" type="text" id="fc_1198971545" title="DD/MM/YYYY" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" style="width: 80%">&nbsp;<img src="imagenes/calendario04.png" style="width:20px; cursor:pointer;" title="Calendario" onClick="displayCalendarFor('fc_1198971545');" class="icobut" /></td>
							<td class="saludo1" style="width:5%">Solicitud:</td>
							<td colspan="4" width="50%">
								<select name="solproyecod" id="solproyecod" onChange="cargarproyecto(this)" style="width: 90%" <?php if (\App\LegacyNumber::of($_POST['tipo']) == 2) { ?> disabled <?php } else {
																																										} ?>>
									<option value=''>Seleccione...</option>
									<?php
									$sql = "SELECT csp.codigo,csp.codsolicitud,csp.codproyecto,csp.descripcion from contrasolicitudproyecto csp,contrasoladquisiciones cs WHERE csp.estado='A' AND csp.vigencia='$vigusu' AND csp.codsolicitud=cs.codsolicitud";
									$res = mysqli_query($linkbd, $sql);
									while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {

										if ($_POST['solproyecod'] == $row[0]) {
											echo "<option value='$row[0]' SELECTED>$row[1] - " . substr($row[3], 0, 90) . "...</option>";
											$_POST['codigo'] = $row[2];
											$_POST['codsol'] = $row[1];
										} else {
											echo "<option value='$row[0]' >$row[1] - " . substr($row[3], 0, 90) . "...</option>";
										}
									}
									echo "<input type='hidden' name='codsol' id='codsol' value='$_POST[codsol]' />";
									?>
								</select>

								<span style="text-decoration: underline; cursor:pointer"><b><a <?php if (!empty($_POST['codsol'])) {
																									echo "href='" . htmlspecialchars(App\Storage::uploads()->url("informacion/proyectos/temp/solicitudbanco" . basename($_POST['codsol']) . ".pdf")) . "' target='_blank' ";
																								}  ?>>VER</a></b></span>
							</td>
							<td rowspan="2" width="10%" style="border: 1px dashed gray">
								<div style="display:inline-block;"><label style="background-color: white !important">Liberar:</label></div>
								<div class="c1" style="display:inline-block"><input type="checkbox" id="finaliza" name="finaliza" onChange="validafinalizar(this)" <?php if (isset($_POST['finaliza'])) {
																																										echo "checked";
																																									} ?> value="<?php echo $_POST['finaliza'] ?>" /><label for="finaliza" id="t1"></label></div>
							</td>

						</tr>
						<tr>
							<td class="saludo1" style="width:5%">Valor Solicitado:</td>
							<td style="width:6%">
								<input type="hidden" name="valactiu" id="valactiu" value="<?php echo $_POST['valactiu']; ?>" />
								<input type="text" name="valacti" id="valacti" value="<?php echo $_POST['valacti']; ?>" style="width:100%;text-align:right;" data-a-sign="$" data-a-dec="," data-a-sep="." data-v-min="0" onKeyUp="sinpuntitos('valactiu','valacti');" readonly />

							</td>
							<td class="saludo1" style="width:5%">Aporte Convenio:</td>
							<td style="width:10%">
								<input type="hidden" name="aporconvu" id="aporconvu" value="<?php $_POST['aporconvu'] ??= 0;
																							echo $_POST['aporconvu']; ?>" />
								<input type="text" name="aporconv" id="aporconv" value="<?php echo $_POST['aporconv']; ?>" onchange="cambiaValor();" style="width:100%;text-align:right;" data-a-sign="$" data-a-dec="," data-a-sep="." data-v-min="0" onKeyUp="sinpuntitos('aporconvu','aporconv');" />
							</td>
							<td class="saludo1" style="width:5%">Aporte Municipio:</td>
							<td style="width:10%">
								<input type="hidden" name="apormuniu" id="apormuniu" value="<?php $_POST['apormuniu'] ??= 0;
																							echo $_POST['apormuniu']; ?>" />
								<input type="text" name="apormuni" id="apormuni" value="<?php echo $_POST['apormuni']; ?>" onchange="cambiaValor();" style="width:100%;text-align:right;" data-a-sign="$" data-a-dec="," data-a-sep="." data-v-min="0" onKeyUp="sinpuntitos('apormuniu','apormuni');" />
							</td>

						</tr>
						<tr>
							<td class="saludo1" style="width:5%">Observaciones:</td>
							<td colspan="6"><input name="observa" type="text" id="observa" value="<?php echo $_POST['observa']; ?>" style="width: 100%;text-align:left;height: 40px" <?php if ($_POST['bloqueartodo'] == "1" && isset($_POST['bloqueartodo'])) echo "readonly";
																																														else echo ""; ?>></td>
						</tr>
					</table>
					<table class="inicio">
						<tr>
							<td class="titulos" colspan="10">Asignacion de Proyecto</td>
						</tr>
						<?php if (\App\LegacyNumber::of($_POST['tipo']) == 2) { ?>
							<tr>
								<td class="saludo1" style="width:7%">Codigo: </td>
								<input type="hidden" name="conproyec" id="conproyec" value="<?php echo $_POST['conproyec']; ?>" />
								<td style="width:20%">
									<input type="text" name="codproyecto" id="codproyecto" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="document.form2.submit()" value="<?php echo $_POST['codproyecto'] ?>" onClick="document.getElementById('codproyecto').focus();document.getElementById('codproyecto').select();" style="width:85%">
									<a href="#" onClick="despliegamodal2('visible','7');"><img src='imagenes/find02.png' style='width:20px;cursor:pointer;' /></a>
								</td>
								<td class="saludo1" style="width:7%">Vigencia:</td>
								<td style="width:7%"><input type="text" name="vigencia" id="vigencia" value="<?php echo $_POST['vigencia'] ?>" style="width:98%"></td>
								<td class="saludo1" style="width:8%">Archivo Adjunto:</td>
								<td style="width:42.5%" colspan="4"><input type="text" name="nomarchadj" id="nomarchadj" style="width:95%;text-align: right;" value="<?php echo $_POST['nomarchadj'] ?>" readonly><img <?php if (!empty($_POST['nomarchadj'])) {
																																																							echo "src='imagenes/descargar.png' onClick='redireccion()' ";
																																																						} else {
																																																							echo "src='imagenes/descargard.png' ";
																																																						}; ?> title="Descargar" style="cursor:pointer !important" /></td>
								<td rowspan="3" width="10%" style="background-image: url('imagenes/proyecto.png'); background-repeat: no-repeat; background-position:center center;background-size: 75px 75px">
								</td>
							</tr>
						<?php } else { ?>
							<tr>
								<td class="saludo1" style="width:7%">Codigo: </td>
								<input type="hidden" name="conproyec" id="conproyec" value="<?php echo $_POST['conproyec']; ?>" />
								<td style="width:20%"><input type="text" name="codproyecto" id="codproyecto" readonly value="<?php echo $_POST['codproyecto'] ?>" style="width:92%" onKeyUp="return tabular(event,this)" onBlur="buscaproyectos()" onClick="document.getElementById('codproyecto').focus(); document.getElementById('codproyecto').select();"><a href='#'></a></td>
								<td class="saludo1" style="width:7%">Vigencia:</td>
								<td style="width:7%"><input type="text" name="vigencia" id="vigencia" value="<?php echo $_POST['vigencia'] ?>" style="width:98%" readonly></td>
								<td class="saludo1" style="width:8%">Archivo Adjunto:</td>
								<td style="width:42.5%" colspan="4"><input type="text" name="nomarchadj" id="nomarchadj" style="width:95%;text-align: right;" value="<?php echo $_POST['nomarchadj'] ?>" readonly><img <?php if (!empty($_POST['nomarchadj'])) {
																																																							echo "src='imagenes/descargar.png' onClick='redireccion()' ";
																																																						} else {
																																																							echo "src='imagenes/descargard.png' ";
																																																						}; ?> title="Descargar" style="cursor:pointer !important" /></td>
								<td rowspan="3" width="10%" style="background-image: url('imagenes/proyecto.png'); background-repeat: no-repeat; background-position:center center;background-size: 75px 75px">
								</td>
							</tr>
						<?php } ?>
						<tr>
							<td class="saludo1">Nombre:</td>
							<td colspan="3">
								<input type="text" name="nproyecto" id="nproyecto" value="<?php echo $_POST['nproyecto'] ?>" style="width:100%;text-transform: uppercase;" readonly>
							</td>
							<td class="saludo1">Valor del proyecto:</td>
							<td>
								<input type="hidden" name="valorp" id="valorp" value="<?php echo $_POST['valorp'] ?>" />
								<input type="hidden" name="valorproyectosinformato" id="valorproyectosinformato" value="<?php echo $_POST['valorproyectosinformato'] ?>" />
								<input type="text" id="valorproyecto" name="valorproyecto" value="<?php echo $_POST['valorproyecto'] ?>" style="width:100%; text-align:right;" readonly>
								<input type="hidden" name="saldo" id="saldo" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['saldo'] ?>">
							</td>
						</tr>
						<tr>
							<td class="saludo1">Descripci&oacute;n:</td>
							<td colspan="5">
								<input type="text" name="descripcion" id="descripcion" value="<?php echo $_POST['descripcion'] ?>" style="width:100%;text-transform: uppercase;" readonly>
							</td>
						</tr>
						<tr>
							<td colspan="4"></td>
							<td colspan="4" rowspan="2" valign="middle"></td>
						</tr>
					</table>
					<?php

					echo "
							 
								<div class='subpantalla' style='height:50%; width:99.5%; margin-top:0px; overflow-x:hidden'>
										<table class='inicio' width='99%'>
											<tr>
												<td class='titulos' colspan='6'>Detalle Metas</td>
											</tr>";

					$n = 0;
					$j = 0;
					echo "
									<td class='titulos2' style='width: 18% !important'>Sector</td>
									<td class='titulos2' style='width: 18% !important'>Programa</td>
									<td class='titulos2' style='width: 18% !important'>SubPrograma</td>
									<td class='titulos2' style='width: 18% !important'>Producto</td>
									<td class='titulos2' style='width: 18% !important'>Indicador producto</td>
								</tr>";


					$itern = 'saludo1a';
					$iter2n = 'saludo2';

					for ($x = 0; $x < count((array) $_POST['sectores']); $x++) {

						$sector = $_POST['sectores'][$x];
						$programa = $_POST['programas'][$x];
						$subPrograma = $_POST['subProgramas'][$x];
						$producto = $_POST['productos'][$x];
						$indicadorProducto = $_POST['indicadorProductos'][$x];

						echo "
										<tr class='$itern'>
											<td>
												$sector
												<input type='hidden' name='sectores[]' value='{$_POST['sectores'][$x]}' readonly>
											</td>
											<td>
												$programa
												<input type='hidden' name='programas[]' value='{$_POST['programas'][$x]}' readonly>
											</td>
											<td>
												$subPrograma
												<input type='hidden' name='subProgramas[]' value='{$_POST['subProgramas'][$x]}' readonly>
											</td>
											<td>
												$producto
												<input type='hidden' name='productos[]' value='{$_POST['productos'][$x]}' readonly>
											</td>
											<td>
												$indicadorProducto
												<input type='hidden' name='indicadorProductos[]' value='{$_POST['indicadorProductos'][$x]}' readonly>
											</td>
										<tr>
									";

						$auxn = $itern;
						$itern = $itern2;
						$itern2 = $auxn;
					}

					echo "
									</table></div>";
					?>
				</div>
			</div>
			<div class="tab">
				<input type="radio" id="tab-3" name="tabgroup1" value="3" <?php echo $check3; ?>>
				<label for="tab-3">Anexos</label>
				<div class="content" style="overflow:hidden;">
					<table class="inicio">
						<tr>
							<td class="titulos" colspan="6">Subir Anexos</td>
							<td class="cerrar" style="width:7%;"><a onClick="location.href='plan-principal.php'">&nbsp;Cerrar</a></td>
						</tr>
						<tr>
							<td class="saludo1" style="width:8%">Archivo Principal:</td>
							<td style="width:25%"><input type="text" name="nomarch" id="nomarch" style="width:100%;" value="<?php echo $_POST['nomarch'] ?>" readonly> </td>
							<td style="width:3%">

							</td>
							<td></td>
							<td></td>
							<td></td>
							<td></td>
						</tr>

					</table>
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
					for ($x = 0; $_POST['nomarchivos'] != null && $x < count((array) $_POST['nomarchivos']); $x++) {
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
										
										   
										</tr>";
						$auxn = $itern;
						$itern = $itern2;
						$itern2 = $auxn;
					}
					echo "
									</table></div>";
					?>
				</div>
			</div>
		</div>

		<input type="hidden" name="oculto" id="oculto" value="1">
		<input type="hidden" name="vigencia" id="vigencia" value="<?php echo $_POST['vigencia']; ?>">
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
		<input type="hidden" name="calculaValor" value="0">
		<input type="hidden" name="agregadet7" value="0">
		<input type="hidden" name="agregadet2" value="0">
		<input type="hidden" name="agregadet8" value="0">
		<input type="hidden" name="agregadet3" value="0">
		<input type="hidden" name="agregadet" value="0">
		<input type="hidden" name="agregadetadq" value="0">
		<input type='hidden' name='eliminar' id='eliminar'>
		<input type="hidden" name="banderin1" id="banderin1" value="<?php echo $_POST['banderin1']; ?>">
		<input type="hidden" name="contador" id="contador" value="<?php echo $_POST['contador']; ?>">
		<input type="hidden" name="contadorsol" id="contadorsol" value="<?php echo $_POST['contadorsol']; ?>">
		<input type="hidden" name="contadorcert" id="contadorcert" value="<?php echo $_POST['contadorcert']; ?>">
		<input type="hidden" name="niveles" id="niveles" value="<?php echo $_POST['niveles']; ?>">
		<input type="hidden" name="buscameta" id="buscameta" value="<?php echo $_POST['buscameta']; ?>">
		<input type="hidden" name="bloqueartodo" id="bloqueartodo" value="<?php echo $_POST['bloqueartodo']; ?>">

		<?php
		//********guardar
		if ($_POST['oculto'] == "2") {
			preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $f);
			$fecha = "$f[3]-$f[2]-$f[1]";

			$sqlUpdate = "UPDATE ccpproyectospresupuesto SET aprobado = 'S', aporte_convenio = $_POST[aporconvu], aporte_municipio = $_POST[apormuniu], valor_solicitado = $_POST[valacti], observaciones = '$_POST[observa]' WHERE codigo = '$_POST[codproyecto]' AND vigencia = '$vigusu'";
			mysqli_query($linkbd, $sqlUpdate);

			$codigo = selconsecutivo('contrasolicitudproyecto', 'codigo');

			$sqlInsert = "INSERT INTO contrasolicitudproyecto (codigo, codsolicitud, codproyecto, vigencia, estado, fecha, val_actividad, apor_convenio, apor_municipio, observaciones, descripcion) VALUES ($codigo, '$_POST[codproyecto]', '$_POST[codproyecto]', '$vigusu', 'CE', '$fecha', '$_POST[valorproyectosinformato]', '$_POST[aporconvu]', '$_POST[apormuniu]', '$_POST[observa]', '$_POST[descripcion]')";

			mysqli_query($linkbd, $sqlInsert);

			echo "<script>despliegamodalm4('visible','5','Certificado Generado con Exito');</script>";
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
	</div>
	</div>
</body>

</html>
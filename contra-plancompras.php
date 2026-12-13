<?php //V 1000 12/12/16 
?>
<?php
require __DIR__ . '/vendor/autoload.php';

//error_reporting(0);
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 SAS - Planeacion estrategica</title>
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
			if ((document.form2.fecha.value != "") && (document.form2.fecha2.value != "") && ((validacion02.trim() != '' || validacion02 != 0) || (validacion05.trim() != '' || validacion05 != 0)) && (document.form2.modalidad.value != "") && (validacion01.trim() != '') && (validacion03.trim() != '') && (validacion04.trim() != '') && (document.form2.requierev.value != "") && (document.form2.estadorequierev.value != "") && (document.getElementById('banderin2').value != 0)) {
				document.form2.agregadetadq.value = 1;
				document.getElementById('banderin1').value = parseInt(document.getElementById('banderin1').value) + 1;
				document.getElementById('banderin2').value = 0;
				document.getElementById('limpiar').value = "1";
				document.form2.submit();
			} else {
				despliegamodalm('visible', '2', 'Falta informacion de la Adquisici�n para poder Agregar');
			}
		}

		function eliminarlist(variable) {
			document.form2.eliminarlista.value = variable;
			despliegamodalm('visible', '4', 'Esta Seguro de Eliminar esta Adquisici�n', '2');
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

		function despliegamodal2(_valor) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				document.getElementById('ventana2').src = "contra-productos-ventana.php";
			}
		}

		function guardar() {
			var pasa = document.form2.clear.value;
			if (document.getElementById('banderin1').value != 0) {
				if (pasa == 0) {
					despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
				} else {
					despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
				}


			} else {
				despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
			}
		}

		function pdf() {
			document.form2.action = "contra-plancompraspdf.php";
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
			document.location.href = "contra-plancompras.php";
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

		function despliegaModalClasificadores(_valor, opc) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;

			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				if (opc == "bienes") {

					document.getElementById('ventana2').src = "bienesTransportables-ventana3.php";
				} else if (opc == "servicios") {
					document.getElementById('ventana2').src = "servicios-ventana3.php";
				}
			}
		}

		function revisaFuente() {
			var fuente = document.getElementById("fuente").value;

			if (fuente != "") {
				document.getElementById('bcFuente').value = "1";
				document.form2.submit();
			}
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'plan']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'plan']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='contra-plancompras.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='contra-plancomprasbuscar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('plan-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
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
		<input type="hidden" name="bcFuente" id="bcFuente" value="<?php echo $_POST['bcFuente']; ?>">
		<input type="hidden" name="clear" id="clear" value="<?php echo $_POST['clear']; ?>">
		<?php
		$_POST['clear'] = 0;
		echo "<script>
				document.form2.clear.value=0;
					</script>";

		if ($_POST['oculto'] == '') {
			$_POST['dproductos'] = [];
			$_POST['dproductos'] = [];
			$_POST['adqproductos'][] = [];
			$_POST['adqindice'] = [];
			$_POST['adqdescripcion'] = [];
			$_POST['adqfecha2'] = [];
			$_POST['adqprodtodos'] = [];
			$_POST['adqcontacto'] = [];
			$_POST['dtipos'] = [];
			$_POST['duracion1'] = 0;
			$_POST['duracion2'] = 0;
		}
		if ($_POST['oculgen'] == "") {
			$_POST['vigenciactual'] = vigencia_usuarios($_SESSION['cedulausu']);
			echo "
						<script>
							document.getElementById('banderin1').value=0;
							document.getElementById('banderin2').value=0;
							document.getElementById('oculgen').value='1';
						</script>";
		}
		if ($_POST['oculto'] == '2') {
			$posi = $_POST['eliminarlista'];
			unset($_POST['adqprodtodos'][$posi]);
			unset($_POST['adqindice'][$posi]);
			unset($_POST['adqdescripcion'][$posi]);
			unset($_POST['adqcontacto'][$posi]);
			unset($_POST['adqfecha2'][$posi]);
			unset($_POST['adqduracion1'][$posi]);
			unset($_POST['adqduracion2'][$posi]);
			unset($_POST['adqmodalidad'][$posi]);
			unset($_POST['adqfuente'][$posi]);
			unset($_POST['adqvlrestimado'][$posi]);
			unset($_POST['adqvlrvig'][$posi]);
			unset($_POST['adqmodalidad'][$posi]);
			unset($_POST['adqrequierevig'][$posi]);
			unset($_POST['adqestadovigfut'][$posi]);
			unset($_POST['adqfecha'][$posi]);
			unset($_POST['adqprodtodosg'][$posi]);
			unset($_POST['codigoadqisicion'][$posi]);
			unset($_POST['adqmodalidad2'][$posi]);
			unset($_POST['adqfuente2'][$posi]);
			$_POST['adqprodtodos'] = is_array($_POST['adqprodtodos']) ? array_values($_POST['adqprodtodos']) : null;
			$_POST['adqindice'] = is_array($_POST['adqindice']) ? array_values($_POST['adqindice']) : null;
			$_POST['adqdescripcion'] = is_array($_POST['adqdescripcion']) ? array_values($_POST['adqdescripcion']) : null;
			$_POST['adqcontacto'] = is_array($_POST['adqcontacto']) ? array_values($_POST['adqcontacto']) : null;
			$_POST['adqfecha2'] = is_array($_POST['adqfecha2']) ? array_values($_POST['adqfecha2']) : null;
			$_POST['adqduracion1'] = is_array($_POST['adqduracion1']) ? array_values($_POST['adqduracion1']) : null;
			$_POST['adqduracion2'] = is_array($_POST['adqduracion2']) ? array_values($_POST['adqduracion2']) : null;
			$_POST['adqmodalidad'] = is_array($_POST['adqmodalidad']) ? array_values($_POST['adqmodalidad']) : null;
			$_POST['adqfuente'] = is_array($_POST['adqfuente']) ? array_values($_POST['adqfuente']) : null;
			$_POST['adqvlrestimado'] = is_array($_POST['adqvlrestimado']) ? array_values($_POST['adqvlrestimado']) : null;
			$_POST['adqvlrvig'] = is_array($_POST['adqvlrvig']) ? array_values($_POST['adqvlrvig']) : null;
			$_POST['adqrequierevig'] = is_array($_POST['adqrequierevig']) ? array_values($_POST['adqrequierevig']) : null;
			$_POST['adqestadovigfut'] = is_array($_POST['adqestadovigfut']) ? array_values($_POST['adqestadovigfut']) : null;
			$_POST['adqfecha'] = is_array($_POST['adqfecha']) ? array_values($_POST['adqfecha']) : null;
			$_POST['adqprodtodosg'] = is_array($_POST['adqprodtodosg']) ? array_values($_POST['adqprodtodosg']) : null;
			$_POST['codigoadqisicion'] = is_array($_POST['codigoadqisicion']) ? array_values($_POST['codigoadqisicion']) : null;
			$_POST['adqmodalidad2'] = is_array($_POST['adqmodalidad2']) ? array_values($_POST['adqmodalidad2']) : null;
			$_POST['adqfuente2'] = is_array($_POST['adqfuente2']) ? array_values($_POST['adqfuente2']) : null;
			echo "<script>document.form2.oculto.value='1';</script>";
		}

		if ($_POST['bcFuente'] == "1") {

			$sqlFuente = "SELECT codigo_fuente, nombre FROM ccpet_fuentes_cuipo WHERE codigo_fuente = '$_POST[fuente]' AND version=(SELECT MAX(version) FROM ccpet_fuentes_cuipo )";
			$resFuente = mysqli_query($linkbd, $sqlFuente);
			$cantidad = $resFuente instanceof \mysqli_result ? mysqli_num_rows($resFuente) : null;

			if ($cantidad > 0) {
			} else {
				$_POST['fuente'] = "";
				echo "
							<script>
								despliegamodalm('visible','2','Fuente no existe');
			 				</script>";
			}
		}

		if ($_POST['agregadet'] == '1') {
			$_POST['dproductos'][] = $_POST['cuenta'];
			$_POST['dnproductos'][] = $_POST['ncuenta'];
			$nt = buscaproductotipo($_POST['cuenta']);
			$_POST['dtipos'][] = buscadominiov2("UNSPSC", $nt);

			if ($_POST['bienesCod'] != "" && $_POST['serviciosCod'] == "") {

				$_POST['dclasificador'][] = $_POST['bienesCod'];
			} else if ($_POST['bienesCod'] == "" && $_POST['serviciosCod'] != "") {
				$_POST['dclasificador'][] = $_POST['serviciosCod'];
			}

			$_POST['agregadet'] = 0;
			$_POST['cuenta'] = "";
			$_POST['ncuenta'] = "";
			$_POST['bienesCod'] = "";
			$_POST['bienesName'] = "";
			$_POST['serviciosCod'] = "";
			$_POST['serviciosName'] = "";
		}
		//**** busca cuenta
		if ($_POST['agregadetadq'] == '1') {
			$indice = 0;
			if ($_POST['adqindice'] != null) {
				$indice = count((array) $_POST['adqindice']);
			}
			$_POST['adqindice'][] = $indice;
			$_POST['adqdescripcion'][] = $_POST['descripcion'];
			$_POST['adqfecha'][] = $_POST['fecha'];
			$_POST['adqfecha2'][] = $_POST['fecha2'];
			$_POST['adqduracion1'][] = $_POST['duracion1'];
			$_POST['adqduracion2'][] = $_POST['duracion2'];
			$_POST['adqmodalidad'][] = $_POST['modalidad'];
			$_POST['adqfuente'][] = $_POST['fuente'];
			$_POST['adqvlrestimado'][] = $_POST['vlrestimado'];
			$_POST['adqvlrvig'][] = $_POST['vlrestimadoact'];
			$_POST['adqrequierevig'][] = $_POST['requierev'];
			$_POST['adqestadovigfut'][] = $_POST['estadorequierev'];
			$_POST['adqcontacto'][] = $_POST['contactol'];
			for ($x = 0; $_POST['dproductos'] != null && $x < count((array) $_POST['dproductos']); $x++) {
				$_POST['adqproductos'][$indice][$x] = $_POST['dproductos'][$x];
				$_POST['adqclasificador'][$indice][$x] = $_POST['dclasificador'][$x];
			}
			$codigos = is_array($_POST['adqproductos'][$indice]) ? implode("<br>", $_POST['adqproductos'][$indice]) : null;
			$_POST['adqprodtodosg'][] = is_array($_POST['adqproductos'][$indice]) ? implode("-", $_POST['adqproductos'][$indice]) : null;
			$_POST['adqprodtodos'][] = $codigos;
			$clasificadores = is_array($_POST['adqclasificador'][$indice]) ? implode("<br>", $_POST['adqclasificador'][$indice]) : null;
			$_POST['adqclasitodos'][] = $clasificadores;
			$_POST['adqclasitodosg'][] = is_array($_POST['adqclasificador'][$indice]) ? implode("-", $_POST['adqclasificador'][$indice]) : null;
			$_POST['agregadetadq'] = 0;
			$_POST['codigoadqisicion'][] = "";
			$sqlr = "SELECT valor_inicial FROM dominios  WHERE nombre_dominio='MODALIDAD_SELECCION' AND (valor_final IS NULL or valor_final ='') AND valor_inicial='" . $_POST['modalidad'] . "'";
			$row = ($legacyQueryResult = mysqli_query($linkbd, $sqlr)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
			$_POST['adqmodalidad2'][] = $row[0];
			$sqlr2 = "SELECT nombre FROM pptosidefrecursos WHERE codigo='" . $_POST['fuente'] . "'";
			$row2 = ($legacyQueryResult = mysqli_query($linkbd, $sqlr2)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
			$_POST['adqfuente2'][] = $row2[0];

			for ($i = 0; $i < count((array) $_POST['dproductos']); $i++) {
				unset($_POST['dproductos'][$i]);
				unset($_POST['dnproductos'][$i]);
				unset($_POST['dtipos'][$i]);
				unset($_POST['dclasificador'][$i]);
			}

			$_POST['dproductos'] = [];
			$_POST['dnproductos'] = [];
			$_POST['dtipos'] = [];
			$_POST['dclasificador'] = [];
		}
		?>
		<table align="center" class="inicio">
			<!-- <tr >
					<td class="titulos" colspan="7">.: Importar Plan Anual de Adquisiciones</td>
				</tr>   
				<tr> 
					<td width="15%"  class="saludo1">Seleccione Archivo: </td>
					<td width="15%" >
						<input type="file" name="archivotexto" id="archivotexto">
					</td>
					<td colspan="7" >
						<input type="button" name="generar" value="Cargar Archivo" onClick="validarimport()">
						<input type="hidden" name="import" id="import" value="<?php echo $_POST['import'] ?>" >
						<input type="button" name="protocolo" value="Descargar Formato de Importacion" onClick="protocoloimport()">
					</td>
				</tr>                   -->
		</table>
		<table class="inicio">
			<tr>
				<td colspan="10" class="titulos">Plan Anual de Adquisiciones</td>
				<td class="cerrar" style="width:7%"><a href="contra-principal.php">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:8%">Fecha Registro:</td>
				<td style="width:10%">
					<input type="text" style="width:80%" onChange="" name="fecha" id="fecha" title="DD/MM/YYYY" value="<?php echo $_POST['fecha']; ?>" readonly>
					<a onClick="displayCalendarFor('fecha') ;  " maxlength="5" style="width:40%;"><img src="imagenes/calendario04.png" style="width:20px; cursor:pointer;" title="Calendario" /></a>
				</td>
				<td class="saludo1" style="width:10%">Fecha Estimada Inicio Selecci&oacute;n:</td>
				<td style="width:15%">
					<input type="text" style="width:60%" onChange="" name="fecha2" id="fecha2" title="DD/MM/YYYY" value="<?php echo $_POST['fecha2']; ?>" readonly>
					<a onClick="displayCalendarFor('fecha2') ;  " maxlength="5" style="width:40%;"><img src="imagenes/calendario04.png" style="width:20px; cursor:pointer;" title="Calendario" /></a>
				</td>
				<td class="saludo1" style="width:10%">Duraci&oacute;n Contrato (D&iacute;as / Meses):</td>
				<td style="width:3%">
					<input type="text" name="duracion1" id="duracion1" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['duracion1']; ?>" style="width:48%">
					<input type="text" name="duracion2" id="duracion2" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['duracion2']; ?>" style="width:48%">
				</td>
				<td class="saludo1" style="width:10%">Modalidad Selecci&oacute;n:</td>
				<td colspan="2" style="width:21%">
					<select name="modalidad" id="modalidad" style="width:100%;text-transform:uppercase;">
						<option value=''>Seleccione ...</option>
						<?php
						$sqlr = "SELECT id, modalidad FROM contramodalidad WHERE estado = 'S'";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[0] == $_POST['modalidad']) {
								echo "<option value=$row[0] SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option value=$row[0]>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>
			</tr>
			<tr>
				<td class="saludo1">Descripci&oacute;n:</td>
				<td colspan="5">
					<input type="text" name="descripcion" id="descripcion" value="<?php echo $_POST['descripcion']; ?>" style="width:100%" autocomplete="off" />
				</td>
				<td class="saludo1">Fuente Recurso:</td>
				<td colspan="2">
					<input type="text" name="fuente" id="fuente" value="<?php echo $_POST['fuente'] ?>" onblur="revisaFuente()">
				</td>
			</tr>
			<tr>
				<td class="saludo1">Valor Estimado</td>
				<td>
					<input type="hidden" name="vlrestimado" id="vlrestimado" value="<?php echo $_POST['vlrestimado']; ?>" />
					<input type="text" name="vlrestimadovl" id="vlrestimadovl" data-a-sign="$" data-a-dec="," data-a-sep="." data-v-min='0' onKeyUp="sinpuntitos('vlrestimado','vlrestimadovl');return tabular(event,this);" value="<?php echo $_POST['vlrestimadovl']; ?>" style='text-align:right;' autocomplete="off" />
				</td>
				<td class="saludo1">Vlr Estimado Vig. Actual</td>
				<td>
					<input type="hidden" name="vlrestimadoact" id="vlrestimadoact" value="<?php echo $_POST['vlrestimadoact']; ?>">
					<input type="text" name="vlrestimadoactvl" id="vlrestimadoactvl" data-a-sign="$" data-a-dec="," data-a-sep="." data-v-min='0' onKeyUp="sinpuntitos('vlrestimadoact','vlrestimadoactvl');return tabular(event,this);" value="<?php echo $_POST['vlrestimadoactvl']; ?>" style='text-align:right;' autocomplete="off" />
				</td>
				<td class="saludo1">Futuras:</td>
				<td>
					<select name="requierev" id="requierev">
						<option value=''>SELECCIONE ...</option>
						<?php
						$sqlr = "Select * from dominios  where nombre_dominio='VIGENCIASF' order by valor_inicial asc";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[0] == $_POST['requierev']) {
								echo "<option value=$row[0] SELECTED>$row[2]</option>";
							} else {
								echo "<option value=$row[0]>$row[2]</option>";
							}
						}
						?>
					</select>
				</td>
				<td class="saludo1">Estado de Solicitud Vigencias Futuras:</td>
				<td colspan="2">
					<select name="estadorequierev" id="estadorequierev" style="width:100%;text-transform:uppercase;">
						<option value=''>Seleccione ...</option>
						<?php
						$sqlr = "Select * from dominios  where nombre_dominio='ESTADO_VIGENCIASF'   order by valor_inicial asc";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[0] == $_POST['estadorequierev']) {
								echo "<option value=$row[0] SELECTED>$row[2]</option>";
							} else {
								echo "<option value=$row[0]>$row[2]</option>";
							}
						}
						?>
					</select>
				</td>
			</tr>
			<tr>
				<td class="saludo1"> Contacto responsable: </td>
				<td colspan="3">
					<input type="hidden" name="contacto" id="contacto" value="<?php echo $_POST['contacto']; ?>" />
					<input type="text" name="contacto1" id="contacto1" value="<?php echo $_POST['contacto1']; ?>" style="width:100%" />
				</td>
				<td class="saludo1"> Cargo: </td>
				<td colspan="3">

					<input type="text" name="cargo" id="cargo" value="<?php echo $_POST['cargo']; ?>" style="width:75%" autocomplete="off" />
				</td>
			</tr>
			<tr>
				<td colspan="10" class="titulos2">Productos Adquisici&oacute;n</td>
			</tr>
			<tr>
				<td class="saludo1">C&oacute;digo Producto:</td>
				<td valign="middle">
					<input type="text" name="cuenta" id="cuenta" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="buscacta(event)" value="<?php echo $_POST['cuenta'] ?>" onClick="document.getElementById('cuenta').focus();document.getElementById('cuenta').select();" style="width:70%">
					<input type="hidden" value="0" name="bc">
					<a href="#" onClick="despliegamodal2('visible');"><img src="imagenes/find02.png" style="width:20px;" align="absmiddle" class="icobut"></a>
				</td>

				<td>
					<input type="text" name="ncuenta" id="ncuenta" value="<?php echo $_POST['ncuenta'] ?>" style="width:100%" readonly>
				</td>

				<td class="saludo1">Clasificador bienes transportables:</td>
				<td>
					<input type="text" id="bienesCod" name="bienesCod" value="<?php echo $_POST['bienesCod'] ?>" ondblclick="despliegaModalClasificadores('visible', 'bienes')" style="width:100%" class="colordobleclik" readonly>
				</td>
				<td>
					<input type="text" name="bienesName" id="bienesName" value="<?php echo $_POST['bienesName'] ?>" readonly>
				</td>

				<td class="saludo1">Clasificador servicios:</td>
				<td>
					<input type="text" id="serviciosCod" name="serviciosCod" value="<?php echo $_POST['serviciosCod'] ?>" ondblclick="despliegaModalClasificadores('visible', 'servicios')" style="width:100%" class="colordobleclik" readonly>
				</td>
				<td>
					<input type="text" name="serviciosName" id="serviciosName" value="<?php echo $_POST['serviciosName'] ?>" readonly>
				</td>

				<td style="width:20%" colspan='2'>
					<input type="button" name="agrega" value="  Agregar  " onClick="agregardetalle()">
					<input type="hidden" value="0" name="agregadet">
					<input type="button" name="agregaadq" value="Agregar Adquisicion" onClick="agregaradqui()">
					<input type="hidden" value="0" name="agregadetadq">
				</td>
			</tr>
		</table>
		<input type="hidden" name="vigenciactual" id="vigenciactual" value="<?php echo $_POST['vigenciactual']; ?>">
		<div class="subpantalla" style="height:19.2%; width:99.5%; overflow-x:hidden">
			<table class="inicio" style="width:100%">
				<tr>
					<td class="titulos2" style="width:10%">Codigo</td>
					<td class="titulos2" style="width:60%">Nombre</td>
					<td class="titulos2" style="width:15%">Tipo</td>
					<td class="titulos2" style="width:10%">Clasificador</td>
					<td class="titulos2" style="width:5%" align="middle">Eliminar<input type='hidden' name='eliminar' id='eliminar'></td>
				</tr>
				<?php

				if ($_POST['bc'] == '1') {
					echo "<script>document.form2.bc.value='0';</script>";
					$dosdigitos = substr($_POST['cuenta'], 6);
					if ($dosdigitos != "00" && $dosdigitos != "") {
						$nresul = buscaproducto($_POST['cuenta']);
						if ($nresul != '') {
							echo "<script>
									document.form2.ncuenta.value='$nresul'; 
									document.getElementById('agrega').focus();
									document.getElementById('agrega').select();</script>";
						} else {
							echo "<script>
									despliegamodalm('visible','2','Codigo Incorrecto');
									document.form2.ncuenta.value='';
									document.form2.cuenta.value='';
								</script>";
						}
					} else {
						echo "<script>
								despliegamodalm('visible','2','Codigo Incorrecto');
								document.form2.ncuenta.value='';
								document.form2.cuenta.value='';
							</script>";
					}
				}
				if ($_POST['oculto'] == '3') {
					$posi = $_POST['eliminar'];
					unset($_POST['dproductos'][$posi]);
					unset($_POST['dnproductos'][$posi]);
					unset($_POST['dtipos'][$posi]);
					unset($_POST['dclasificador'][$posi]);
					$_POST['dproductos'] = is_array($_POST['dproductos']) ? array_values($_POST['dproductos']) : null;
					$_POST['dnproductos'] = is_array($_POST['dnproductos']) ? array_values($_POST['dnproductos']) : null;
					$_POST['dtipos'] = is_array($_POST['dtipos']) ? array_values($_POST['dtipos']) : null;
					$_POST['dclasificador'] = is_array($_POST['dclasificador']) ? array_values($_POST['dclasificador']) : null;
					echo "<script>document.form2.oculto.value='1';</script>";
				}
				$iter = 'saludo1';
				$iter2 = 'saludo2';
				for ($x = 0; $_POST['dproductos'] != null && $x < count((array) $_POST['dproductos']); $x++) {
					echo "
                            <tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\"onMouseOut=\"this.style.backgroundColor=anterior\" >
                                <td><input class='inpnovisibles' name='dproductos[]' value='" . $_POST['dproductos'][$x] . "' type='text' readonly></td>
                                <td><input class='inpnovisibles' name='dnproductos[]'  value='" . $_POST['dnproductos'][$x] . "' type='text' style=\"width:100%\" readonly></td>
                                <td><input class='inpnovisibles' name='dtipos[]' value='" . $_POST['dtipos'][$x] . "' type='text'  readonly></td>
								<td><input class='inpnovisibles' name='dclasificador[]' value='" . $_POST['dclasificador'][$x] . "' type='text'  readonly></td>";
					echo "<td align=\"middle\"><a href='#' onclick='eliminard($x)'><img src='imagenes/del.png'></a></td></tr>";
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
				}
				?>
			</table>
		</div>
		<div class="subpantallac" style="height:20%; width:99.5%; overflow-x:hidden">
			<table class="inicio">
				<tr>
					<td class="titulos" colspan="10">ADQUISICIONES</td>
				</tr>
				<tr>
					<td class="titulos2" style="width:13%">Codigo UNSPSC</td>
					<td class="titulos2">Clasificador</td>
					<td class="titulos2">Descripcion</td>
					<td class="titulos2">Fecha Estimada</td>
					<td class="titulos2">Duracion Estimada</td>
					<td class="titulos2">Modalidad Seleccion</td>
					<td class="titulos2">Fuente</td>
					<td class="titulos2">Vlr Estimado</td>
					<td class="titulos2">Vlr Estimado Vig Actual</td>
					<td class="titulos2">Eliminar<input type='hidden' name='eliminarlista' id='eliminarlista'></td>
				</tr>
				<?php


				if ($_POST['limpiar'] == "1") {
					echo "<script>
						document.getElementById('limpiar').value='0';
						document.form2.fecha.value='';
						document.form2.fecha2.value='';
						document.form2.duracion.value='';
						document.form2.modalidad.value='';
						document.form2.descripcion.value='';
						document.form2.fuente.value='';
						document.form2.vlrestimado.value='';
						document.form2.vlrestimadovl.value='';
						document.form2.vlrestimadoact.value='';
						document.form2.vlrestimadoactvl.value='';
						document.form2.requierev.value='';
						document.form2.estadorequierev.value='';
						document.form2.cuenta.value='';
						document.form2.ncuenta.value='';
						document.form2.contactol.value='';
						</script>";
				}
				$co = 'saludo1a';
				$co2 = 'saludo2';
				for ($k = 0; $_POST['adqdescripcion'] != null && $k < count((array) $_POST['adqdescripcion']); $k++) {
					$codigos = $_POST['adqprodtodos'][$k];
					$codigos2 = str_replace("</br>", ", ", $codigos);

					$clasificadores = $_POST["adqclasitodos"][$k];
					$clasificadores2 = str_replace("</br>", ", ", $clasificadores);
					echo "
                        <tr class='$co' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\"onMouseOut=\"this.style.backgroundColor=anterior\">
                            <td>$codigos2 <input name='adqprodtodos[]' value='" . $_POST['adqprodtodos'][$k] . "' type='hidden' ></td>
							<td>$clasificadores2<input name='adqclasitodos[]' value='" . $_POST['adqclasitodos'][$k] . "' type='hidden'></td>
                            <td>
                                <input name='adqindice[]' value='" . $_POST['adqindice'][$k] . "' type='hidden'>
                                <input name='adqdescripcion[]' value='" . $_POST['adqdescripcion'][$k] . "' type='hidden' >" . $_POST['adqdescripcion'][$k] . "</td>
                            <td><input name='adqfecha2[]' value='" . $_POST['adqfecha2'][$k] . "' type='hidden' >" . $_POST['adqfecha2'][$k] . "</td>
                            <td>
								<input name='adqduracion1[]' value='" . $_POST['adqduracion1'][$k] . "' type='hidden' >
								<input name='adqduracion2[]' value='" . $_POST['adqduracion2'][$k] . "' type='hidden' >
									";
					if (\App\LegacyNumber::of($_POST['adqduracion1'][$k]) > 1) {
						echo $_POST['adqduracion1'][$k] . " Dias ";
					} elseif (\App\LegacyNumber::of($_POST['adqduracion1'][$k]) == 1) {
						echo $_POST['adqduracion1'][$k] . " Dia ";
					}
					if (\App\LegacyNumber::of($_POST['adqduracion1'][$k]) > 1 && \App\LegacyNumber::of($_POST['adqduracion2'][$k]) > 1) {
						echo " y ";
					}
					if (\App\LegacyNumber::of($_POST['adqduracion2'][$k]) > 1) {
						echo $_POST['adqduracion2'][$k] . " Meses";
					} elseif (\App\LegacyNumber::of($_POST['adqduracion2'][$k]) == 1) {
						echo $_POST['adqduracion2'][$k] . " Mes";
					}
					echo "
							</td>
                            <td><input name='adqmodalidad[]' value='" . $_POST['adqmodalidad'][$k] . "' type='hidden' >" . $_POST['adqmodalidad'][$k] . "</td>
                            <td><input name='adqfuente[]' value='" . $_POST['adqfuente'][$k] . "' type='hidden' >" . $_POST['adqfuente'][$k] . "</td>
                            <td style='text-align:right'><input name='adqvlrestimado[]' value='" . $_POST['adqvlrestimado'][$k] . "' type='hidden' >\$" . number_format((float) ($_POST['adqvlrestimado'][$k] ?? 0), 2) . "</td>
                            <td style='text-align:right'><input name='adqvlrvig[]' value='" . $_POST['adqvlrvig'][$k] . "' type='hidden' >\$" . number_format((float) ($_POST['adqvlrvig'][$k] ?? 0), 2) . "</td>
                            <td align=\"middle\"><a href='#' onclick='eliminarlist($k)'><img src='imagenes/del.png'></a></td>
                            <input name='adqfecha[]' value='" . $_POST['adqfecha'][$k] . "' type='hidden' >
                            <input name='adqprodtodosg[]' value='" . $_POST['adqprodtodosg'][$k] . "' type='hidden' >
							<input name='adqclasitodosg[]' value='" . $_POST['adqclasitodosg'][$k] . "' type='hidden' >
                            <input name='adqrequierevig[]' value='" . $_POST['adqrequierevig'][$k] . "' type='hidden' >
                            <input name='adqestadovigfut[]' value='" . $_POST['adqestadovigfut'][$k] . "' type='hidden' >
                            <input name='codigoadqisicion[]' value='" . $_POST['codigoadqisicion'][$k] . "' type='hidden' >
                            <input name='adqmodalidad2[]' value='" . $_POST['adqmodalidad2'][$k] . "' type='hidden' >
                            <input name='adqfuente2[]' value='" . $_POST['adqfuente2'][$k] . "' type='hidden' >
                        </tr>";
					$aux = $co;
					$co = $co2;
					$co2 = $aux;
				}

				?>
			</table>
		</div>
		<input type="hidden" name="oculto" id="oculto" value="1">
		<?php
		if ($_POST['oculgen'] == "2") {
			$sqlr = "SELECT MAX(CONVERT(codplan, SIGNED INTEGER)) FROM contraplancompras WHERE vigencia='$_POST[vigenciactual]'";
			$row = ($legacyQueryResult = mysqli_query($linkbd, $sqlr)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
			$codplan = $row[0] + 1;

			for ($k = 0; $k < count((array) $_POST['adqdescripcion']); $k++) {
				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['adqfecha'][$k], $fecha);
				$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];

				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['adqfecha2'][$k], $fecha1);
				$fechaf1 = $fecha1[3] . "-" . $fecha1[2] . "-" . $fecha1[1];

				if ($_POST['codigoadqisicion'][$k] == "") {
					$codadqisicion = $codplan;
					$codplan = $codplan + 1;
				} else {
					$codadqisicion = $_POST['codigoadqisicion'][$k];
				}

				$duraciontotal = $_POST['adqduracion1'][$k] . "/" . $_POST['adqduracion2'][$k];
				$sqlr = "INSERT INTO contraplancompras (codplan,vigencia,fecharegistro,codelaboradopor,codigosunspsc,descripcion, fechaestinicio,duracionest,modalidad,fuente,valortotalest,valorestvigactual,requierevigfut,estadovigfut,estado,contacto_respon,clasificador) VALUES ('$codadqisicion', '$_POST[vigenciactual]','$fechaf','$_SESSION[cedulausu]','" . $_POST['adqprodtodosg'][$k] . "','" . $_POST['adqdescripcion'][$k] . "','$fechaf1','$duraciontotal','" . $_POST['adqmodalidad'][$k] . "','" . $_POST['adqfuente'][$k] . "','" . $_POST['adqvlrestimado'][$k] . "', '" . $_POST['adqvlrvig'][$k] . "','" . $_POST['adqrequierevig'][$k] . "','" . $_POST['adqestadovigfut'][$k] . "','S','" . $_POST['contacto1'] . "-" . $_POST['cargo'] . "','" . $_POST['adqclasitodosg'][$k] . "')";
				mysqli_query($linkbd, $sqlr);
			}
			echo "<script>despliegamodalm('visible','1','Se ha almacenaron las Adquisiciones al Plan Anual con Exito');</script>";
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
<?php
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
$scroll = $_GET['scrtop'];
$totreg = $_GET['totreg'];
$idcta = $_GET['idcta'];
$altura = $_GET['altura'];
$filtro = "'" . $_GET['filtro'] . "'";
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 - Planeacion estrategica</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo filemtime('JQuery/jquery-2.1.4.min.js'); ?>"></script>
	<script type="text/javascript" src="node_modules/autonumeric/autonumeric.js"></script>
	<script>
		jQuery(function($) {
			$('#vlrestimadovl').autoNumeric('init');
		});
		jQuery(function($) {
			$('#vlrestimadoactvl').autoNumeric('init');
		});

		function agregardetalle() {
			if (document.form2.cuenta.value != "") {
				document.form2.agregadet.value = 1;
				document.getElementById('banderin2').value = parseInt(document.getElementById('banderin2').value) + 1;
				document.form2.submit();
			} else {
				despliegamodalm('visible', '2', 'Falta informacion del Producto para poder Agregar');
			}
		}

		function eliminard(variable) {
			document.form2.eliminar.value = variable;
			despliegamodalm('visible', '4', 'Esta seguro de eliminar el Producto de la lista', '2');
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

			var validacion01 = document.getElementById('descripcion').value;
			var validacion02 = document.getElementById('duracion1').value;
			var validacion03 = document.getElementById('vlrestimado').value;
			var validacion04 = document.getElementById('vlrestimadoact').value;
			if ((document.form2.fecha.value != "") && (document.form2.fecha2.value != "") && (validacion02.trim() != '') && (document.form2.modalidad.value != "") && (validacion01.trim() != '') && (document.form2.fuente.value != "") && (validacion03.trim() != '') && (validacion02.trim() != '') && (document.form2.requierev.value != "") && (document.form2.estadorequierev.value != "") && (document.getElementById('banderin2').value != 0)) {
				despliegamodalm('visible', '4', 'Esta Seguro de Modificar la Adquisici�n', '1');
			} else {
				despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
			}
		}

		function validar() {
			if (document.getElementById('banderin1').value == "1") {
				document.getElementById('banderin1').value = "0";
				document.form2.submit();
			}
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
					document.getElementById('banderin2').value = parseInt(document.getElementById('banderin2').value) - 1;
					document.form2.oculto.value = '3';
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

		function iratras(scrtop, numpag) {
			alert(numpag);
			var idcta = document.getElementById('codigo').value;
			location.href = "contra-plancomprasbuscar.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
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
	<?php
	$numpag = $_GET['numpag'];
	$limreg = $_GET['limreg'];
	$scrtop = 26 * (int) $totreg;
	?>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='almacen/movimientos/plan-adquisiciones/crear'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='contra-plancomprasbuscar.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
	<form name="form2" method="post">
		<input id="oculgen" name="oculgen" type="hidden" value="<?php echo $_POST['oculgen'] ?> ">
		<?php
		if ($_POST['oculgen'] == "") {
			$_POST['codadq'] = str_replace("#", "", $_GET['codid']);
			$_POST['vigencia01'] = str_replace("#", "", $_GET['vigen']);
			$sqlr = "SELECT * FROM contraplancompras WHERE codplan='$_POST[codadq]' AND vigencia='$_POST[vigencia01]'";
			$row = ($legacyQueryResult = mysqli_query($linkbd, $sqlr)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
			$fechaComoEntero = strtotime($row[2]);
			$_POST['fecha'] = date("d/m/Y", $fechaComoEntero);
			$fechaComoEntero2 = strtotime($row[6]);
			$_POST['fecha2'] = date("d/m/Y", $fechaComoEntero2);
			$duraciones = explode('/', $row[7]);
			if ($duraciones[0] == "") {
				$_POST['duracion1'] = 0;
			} else {
				$_POST['duracion1'] = $duraciones[0];
			}
			if ($duraciones[1] == "") {
				$_POST['duracion2'] = 0;
			} else {
				$_POST['duracion2'] = $duraciones[1];
			}
			$_POST['modalidad'] = $row[8];
			$_POST['descripcion'] = $row[5];
			$_POST['fuente'] = $row[9];
			$_POST['vlrestimado'] = $row[10];
			$_POST['vlrestimadovl'] = $row[10];
			$_POST['vlrestimadoact'] = $row[11];
			$_POST['vlrestimadoactvl'] = $row[11];
			$_POST['requierev'] = $row[12];
			$_POST['estadorequierev'] = $row[13];
			$contacto1 = explode('-', $row[15]);
			$_POST['contacto'] = $contacto1[0];
			$_POST['cargo'] = $contacto1[1];
			$codunspsc = explode("-", $row[4]);
			foreach ($codunspsc as &$valor) {
				$sqlr2 = "SELECT nombre FROM productospaa WHERE codigo='" . $valor . "'";
				$row2 = ($legacyQueryResult = mysqli_query($linkbd, $sqlr2)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
				$_POST['dproductos'][] = $valor;
				$_POST['dnproductos'][] = $row2[0];
				$nt = buscaproductotipo($valor);
				$_POST['dtipos'][] = buscadominiov2("UNSPSC", $nt);
			}
			unset($valor);

			$clasificadores = explode("-", $row[16]);
			foreach ($clasificadores as &$valor) {
				$_POST['dclasificador'][] = $valor;
			}
			unset($valor);

			$_POST['banderin2'] = count((array) $_POST['dnproductos']);
			$_POST['banderin1'] = "0";
			echo "<script>document.getElementById('oculgen').value='1';</script>";
		}
		if ($_POST['bc'] == '1') {
			$nresul = buscaproducto($_POST['cuenta']);
			if ($nresul != '') {
				$_POST['ncuenta'] = $nresul;
				echo "<script>document.getElementById('agrega').focus();document.getElementById('agrega').select();</script>";
			} else {
				$_POST['ncuenta'] = "";
				echo "<script>despliegamodalm('visible','2','Codigo Incorrecto');</script>";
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
		if ($_POST['agregadet'] == '1') {
			$_POST['dproductos'][] = $_POST['cuenta'];
			$_POST['dnproductos'][] = $_POST['ncuenta'];
			if ($_POST['bienesCod'] != "" && $_POST['serviciosCod'] == "") {

				$_POST['dclasificador'][] = $_POST['bienesCod'];
			} else if ($_POST['bienesCod'] == "" && $_POST['serviciosCod'] != "") {
				$_POST['dclasificador'][] = $_POST['serviciosCod'];
			}
			$nt = buscaproductotipo($_POST['cuenta']);
			$_POST['dtipos'][] = buscadominiov2("UNSPSC", $nt);
			$_POST['agregadet'] = 0;

			$_POST['agregadet'] = 0;
			$_POST['cuenta'] = "";
			$_POST['ncuenta'] = "";
			$_POST['bienesCod'] = "";
			$_POST['bienesName'] = "";
			$_POST['serviciosCod'] = "";
			$_POST['serviciosName'] = "";
		}
		if ($_POST['oculto'] == '11') {
			$_POST['dproductos'] = [];
			$_POST['dproductos'] = [];
			$_POST['dclasificador'] = [];
			$_POST['adqproductos'][] = [];
			$_POST['adqindice'] = [];
			$_POST['adqdescripcion'] = [];
			$_POST['adqfecha2'] = [];
			$_POST['adqprodtodos'] = [];
			$_POST['dtipos'] = [];
		}
		//**** busca cuenta
		if ($_POST['bc'] == '1') {
			$nresul = buscaproducto($_POST['cuenta']);
			if ($nresul != '') {
				$_POST['ncuenta'] = $nresul;
			} else {
				$_POST['ncuenta'] = "";
			}
		}
		?>
		<input type="hidden" name="banderi1" id="banderin1" value="<?php echo $_POST['banderin1']; ?>">
		<input type="hidden" name="banderin2" id="banderin2" value="<?php echo $_POST['banderin2']; ?>">
		<input type="hidden" name="codadq" id="codadq" value="<?php echo $_POST['codadq']; ?>">
		<input type="hidden" name="vigencia01" id="vigencia01" value="<?php echo $_POST['vigencia01']; ?>">
		<table class="inicio">
			<tr>
				<td colspan="10" class="titulos" style="width:90%">Adquisiciones Plan de Compras</td>
				<td class="cerrar" style="width:8%"><a href="contra-principal.php"> Cerrar</a></td>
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
					<input type="text" name="duracion1" id="duracion1" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['duracion1']; ?>" style="width:40%">
					<input type="text" name="duracion2" id="duracion2" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['duracion2']; ?>" style="width:40%">
				</td>
				<td class="saludo1" style="width:10%">Modalidad Selecci&oacute;n:</td>
				<td colspan="2" style="width:21%">
					<select name="modalidad" style="width:100%" onChange="validar()">
						<option value=''>Seleccione ...</option>
						<?php
						$linkbd = conectar_v7();
						$sqlr = "SELECT * FROM dominios  WHERE nombre_dominio='MODALIDAD_SELECCION' AND (valor_final IS NULL or valor_final ='') ORDER BY valor_inicial ASC";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							$i = $row[0];
							echo "<option value=$row[0] ";
							if ($i == $_POST['modalidad']) {
								echo "SELECTED";
							}
							echo " >" . $row[0] . " - " . $row[2] . "</option>";
						}
						?>
					</select>
				</td>
			</tr>
			<tr>
				<td class="saludo1">Descripci&oacute;n:</td>
				<td colspan="5"><input type="text" name="descripcion" id="descripcion" value="<?php echo $_POST['descripcion']; ?>" style="width:100%" onBlur="validar()"></td>
				<td class="saludo1">Fuente Recurso:</td>
				<td colspan="2">
					<select name="fuente" style="width:100%" onChange="validar()">
						<option value=''>Seleccione ...</option>
						<?php
						$linkbd = conectar_v7();
						$sqlr = "SELECT codigo_fuente, nombre FROM ccpet_fuentes_cuipo WHERE version=(SELECT MAX(version) FROM ccpet_fuentes_cuipo )";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							$i = $row[0];
							echo "<option value=$row[0] ";
							if ($i == $_POST['fuente']) {
								echo "SELECTED";
							}
							echo " >" . $row[0] . " - " . $row[1] . "</option>";
						}
						?>
					</select>
				</td>
			</tr>
			<tr>
				<td class="saludo1">Valor Estimado</td>
				<td>
					<input type="hidden" name="vlrestimado" id="vlrestimado" value="<?php echo $_POST['vlrestimado']; ?>" />
					<input type="text" name="vlrestimadovl" id="vlrestimadovl" data-a-sign="$" data-a-dec="," data-a-sep="." data-v-min='0' onKeyUp="sinpuntitos('vlrestimado','vlrestimadovl');return tabular(event,this);" value="<?php echo $_POST['vlrestimadovl']; ?>" style='text-align:right;' />
				</td>
				<td class="saludo1">Vlr Estimado Vig. Actual</td>
				<td>
					<input type="hidden" name="vlrestimadoact" id="vlrestimadoact" value="<?php echo $_POST['vlrestimadoact']; ?>">
					<input type="text" name="vlrestimadoactvl" id="vlrestimadoactvl" data-a-sign="$" data-a-dec="," data-a-sep="." data-v-min='0' onKeyUp="sinpuntitos('vlrestimadoact','vlrestimadoactvl');return tabular(event,this);" value="<?php echo $_POST['vlrestimadoactvl']; ?>" style='text-align:right;' />
				</td>
				<td class="saludo1">Requiere Vigencias Futuras:</td>
				<td>
					<select name="requierev" onChange="validar()">
						<option value=''>Seleccione ...</option>
						<?php
						$linkbd = conectar_v7();
						$sqlr = "SELECT * FROM dominios WHERE nombre_dominio='VIGENCIASF' ORDER BY valor_inicial ASC";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							$i = $row[0];
							echo "<option value=$row[0] ";
							if ($i == $_POST['requierev']) {
								echo "SELECTED";
							}
							echo " >" . $row[2] . "</option>";
						}
						?>
					</select>
				</td>
				<td class="saludo1">Estado de Solicitud Vigencias Futuras:</td>
				<td colspan="2">
					<select name="estadorequierev" style="width:100%" onBlur="validar()">
						<option value=''>Seleccione ...</option>
						<?php
						$linkbd = conectar_v7();
						$sqlr = "SELECT * FROM dominios  WHERE nombre_dominio='ESTADO_VIGENCIASF' ORDER BY valor_inicial ASC";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							$i = $row[0];
							echo "<option value=$row[0] ";
							if ($i == $_POST['estadorequierev']) {
								echo "SELECTED";
							}
							echo " >" . $row[2] . "</option>";
						}
						?>
					</select>
				</td>
			</tr>
			<tr>
				<td class="saludo1"> Contacto responsable: </td>
				<td colspan="3">

					<input type="text" name="contacto" id="contacto" value="<?php echo $_POST['contacto']; ?>" style="width:100%" onBlur="validar()" />
				</td>
				<td class="saludo1"> Cargo: </td>
				<td colspan="3">

					<input type="text" name="cargo" id="cargo" value="<?php echo $_POST['cargo']; ?>" style="width:75%" />
				</td>
			</tr>
			<tr>
				<td colspan="10" class="titulos2">Productos Adquisici&oacute;n</td>
			</tr>
			<tr>
				<td class="saludo1">C&oacute;digo Producto:</td>
				<td valign="middle">
					<input type="text" name="cuenta" id="cuenta" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="buscacta(event)" value="<?php echo $_POST['cuenta'] ?>" onClick="document.getElementById('cuenta').focus();document.getElementById('cuenta').select();" style="width:80%">
					<input type="hidden" value="0" name="bc">
					<a href="#" onClick="despliegamodal2('visible');"><img src="imagenes/find02.png" style="width:20px;cursor:pointer;" border="0"></a>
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
					<input type="button" name="agrega" value="Agregar" onclick="agregardetalle()">
					<input type="hidden" value="0" name="agregadet">
				</td>
			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="1">
		<div class="subpantalla" style="height:47.5%; width:99.5%; overflow-x:hidden">
			<table class="inicio" style="width:100%">
				<tr>
					<td class="titulos2" style="width:10%">Codigo</td>
					<td class="titulos2" style="width:60%">Nombre</td>
					<td class="titulos2" style="width:15%">Tipo</td>
					<td class="titulos2" style="width:10%">Clasificador</td>
					<td class="titulos2" style="width:5%" align=\"middle\">Eliminar<input type='hidden' name='eliminar' id='eliminar'></td>
				</tr>
				<?php
				$iter = 'saludo1';
				$iter2 = 'saludo2';
				for ($x = 0; $_POST['dproductos'] != null && $x < count((array) $_POST['dproductos']); $x++) {
					echo "
                                <tr class='$iter'>
                                    <td><input class='inpnovisibles' name='dproductos[]' value='" . $_POST['dproductos'][$x] . "' type='text' readonly></td>
                                    <td><input class='inpnovisibles' name='dnproductos[]'  value='" . $_POST['dnproductos'][$x] . "' type='text' style=\"width:100%\" readonly></td>
                                    <td><input class='inpnovisibles' name='dtipos[]' value='" . $_POST['dtipos'][$x] . "' type='text'  readonly></td>
									<td><input class='inpnovisibles' name='dclasificador[]' value='" . $_POST['dclasificador'][$x] . "' type='text'  readonly></td>	";
					echo "<td align=\"middle\"><a href='#' onclick='eliminard($x)'><img src='imagenes/del.png'></a></td></tr>";
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
				}
				if ($_POST['oculgen'] == "2") {
					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
					$fechaf = "$fecha[3]-$fecha[2]-$fecha[1]";

					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha2'], $fecha);
					$fechaf1 = "$fecha[3]-$fecha[2]-$fecha[1]";

					$linkbd = conectar_v7();

					$codigosunsps = is_array($_POST['dproductos']) ? implode("-", $_POST['dproductos']) : null;
					$clasificadores = is_array($_POST['dclasificador']) ? implode("-", $_POST['dclasificador']) : null;
					$duraciontotal = $_POST['duracion1'] . "/" . $_POST['duracion2'];

					$sqlr = "UPDATE contraplancompras SET fecharegistro='$fechaf',codigosunspsc='$codigosunsps', descripcion='$_POST[descripcion]',fechaestinicio='$fechaf1', duracionest='$duraciontotal',modalidad='$_POST[modalidad]', fuente='$_POST[fuente]',valortotalest='$_POST[vlrestimado]',valorestvigactual='$_POST[vlrestimadoact]',requierevigfut='$_POST[requierev]' ,estadovigfut='$_POST[estadorequierev]',contacto_respon='" . $_POST['contacto'] . "-" . $_POST['cargo'] . "', clasificador='$clasificadores' WHERE codplan='$_POST[codadq]' AND vigencia='$_POST[vigencia01]'";
					mysqli_query($linkbd, $sqlr);
					echo "
							<script>
								document.getElementById('oculgen').value='1';document.getElementById('banderin1').value='1';
								despliegamodalm('visible','3','Se ha Actualizado el Plan Anual de Adquisiciones con Exito');
							</script>";
				}
				?>
			</table>
		</div>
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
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
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 SAS - Tesoreria</title>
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

		function eliminars(variable) {
			if (confirm("Esta Seguro de Eliminar " + variable)) {
				document.form2.eliminars.value = variable;
				vvend = document.getElementById('eliminars');
				vvend.value = variable;
				document.form2.submit();
			}
		}

		function eliminarc(variable) {
			if (confirm("Esta Seguro de Eliminar " + variable)) {
				document.form2.eliminarc.value = variable;
				vvend = document.getElementById('eliminarc');
				vvend.value = variable;
				document.form2.submit();
			}
		}

		function guardar() {
			if (confirm("Esta Seguro de Guardar")) {
				document.form2.oculto.value = 2;
				document.form2.submit();
			}
		}

		function agregardetallesol() {
			if (document.form2.descripcion.value != "") {
				document.form2.agregadets.value = 1;
				document.form2.submit()
			} else {
				despliegamodalm('visible', '2', 'Falta informaci\xf3n para poder Agregar');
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
							//				document.form2.chacuerdo.value=2;
							document.form2.submit();

						} else {
							alert("El Valor supera el Acto Administrativo: " + suma);
						}
						break;
					case '2':
						suma = parseFloat(document.form2.valor.value) + parseFloat(document.form2.cuentagas2.value);
						if (suma <= vc) {
							document.form2.agregadet.value = 1;
							//			document.form2.chacuerdo.value=2;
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
			document.form2.action = "pdfcitacion.php";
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

		function adelante() {
			if (document.form2.siguiente.value != '') {
				location.href = "teso-reportecobropredialver.php?idac=" + document.form2.siguiente.value;
			}
		}

		function atrasc() {
			if (document.form2.anterior.value != '') {
				location.href = "reso-reportecobropredialver.php?idac=" + document.form2.anterior.value;
			}
		}

		function despliegamodal2(_valor, ventana) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			var numreso = document.getElementById('numresolucion').value;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				if (ventana == 1) {
					document.getElementById('ventana2').src = "cobropredial-ventana.php?resolucion=" + numreso;
				} else if (ventana == 2) {
					document.getElementById('ventana2').src = "#";
				} else if (ventana == 3) {
					document.getElementById('ventana2').src = "#";
				}

			}
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='teso-reportecitacion.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='teso-buscareportecitacion.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="location.href='teso-buscareportecitacion.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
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
	<form name="form2" method="post" enctype="multipart/form-data">
		<?php
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
		$vigencia = $vigusu;
		$proce = 'citacion';
		$_POST['codigcatas'] = $_GET['codcatas'];
		if ($_POST['oculto'] == "") {
			$_POST['tabgroup1'] = 1;
		}
		function calcularTamano($ruta)
		{
			return filesize($ruta);
		}
		titlepag();
		function eliminarDir()
		{
			$carpeta = "informacion/proyectos/temp";
			foreach (glob($carpeta . "/*") as $archivos_carpeta) {
				if (is_dir($archivos_carpeta)) {
					eliminarDir($archivos_carpeta);
				} else {
					unlink($archivos_carpeta);
				}
			}
			rmdir($carpeta);
		}
		if ($_POST['agregadets'] == '1') {
			$_POST['descripcion1'][] = $_POST['descripcion'];
			$_POST['cpdigo1'][] = $_POST['codigo'];
			$_POST['numresolucion1'][] = $_POST['numresolucion'];
			$_POST['codcatastral1'][] = $_POST['codcatastral'];
			$_POST['agregadets'] = 0;
			$_POST['descripcion'] = "";
			echo "<script> document.form2.descripcion.value=''</script>";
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
		if (!$_POST['oculto']) {

			$linkbd = conectar_bd();
			$contacu = 0;
			$_POST['numresolucion'] = $_GET['resolucion'];
			$_POST['codigo'] = $_GET['cod'];
			$_POST['codcatastral'] = $_GET['codcatas'];
			$_POST['vigencia1'] = $vigusu;
			$_POST['codigocatastral'] = $_POST['codcatastral'];
			$sqlr1 = "select *from tesocobroreporte where tesocobroreporte.numresolucion='$_POST[numresolucion]' and tesocobroreporte.codcatastral='$_POST[codcatastral]'";
			$res1 = mysql_query($sqlr1, $linkbd);
			$con = 0;
			while ($row1 = mysql_fetch_row($res1)) {
				$_POST['vigencia'][$con] = $row1[2];
				$_POST['predial'][$con] = $row1[4];
				$_POST['interesespredial'][$con] = $row1[5];
				$_POST['sobretasabombe'][$con] = $row1[6];
				$_POST['intsobretasabombe'][$con] = $row1[7];
				$_POST['sobretasamb'][$con] = $row1[8];
				$_POST['intsobretasamb'][$con] = $row1[9];
				$_POST['descuento'][$con] = $row1[10];
				$_POST['valortotal'][$con] = $row1[12];
				$_POST['diasmora'][$con] = $row1[13];
				$_POST['fecha'] = $row1[17];
				$_POST['total'] += $row1[12];
				$con++;
			}
			$sql = "SELECT * FROM tesoreportecitacion WHERE codproceso='$_POST[codigo]' AND vigencia='$_POST[vigencia1]'";
			//echo $sql;
			$result = mysql_query($sql, $linkbd);
			while ($row = mysql_fetch_row($result)) {

				$_POST['fechaini'] = $row[7];
				$_POST['fechafin'] = $row[8];
				$_POST['nomarch'] = $row[3];
				$_POST['descripcion1'][] = $row[5];
			}

			$sql = "SELECT * FROM tesoreportecitacion_adj WHERE numresolucion='$_POST[numresolucion]' AND vigencia='$_POST[vigencia1]'";
			$result = mysql_query($sql, $linkbd);
			while ($row = mysql_fetch_row($result)) {
				$_POST['nomarchivos'][] = $row[5];
				$_POST['rutarchivos'][] = basename($row[4]);
				$_POST['tamarchivos'][] = filesize($row[4]);
				$_POST['patharchivos'][] = basename($row[4]);
			}
			$sql = "SELECT * FROM tesoreportecitacion_notas WHERE numresolucion='$_POST[numresolucion]' AND codproceso='$_POST[codigo]' AND vigencia='$_POST[vigencia1]'";
			$result = mysql_query($sql, $linkbd);
			while ($row = mysql_fetch_row($result)) {
				$_POST['cpdigo1'][] = $row[1];
				$_POST['numresolucion1'][] = $row[0];
				$_POST['descripcion1'][] = $row[2];
				$_POST['codcatastral1'][] = $_POST['codcatastral'];
			}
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
		if ($_POST['eliminarc'] != '') {
			$posi = $_POST['eliminarc'];
			unset($_POST['cpdigo1'][$posi]);
			unset($_POST['descripcion1'][$posi]);
			unset($_POST['numresolucion1'][$posi]);
			unset($_POST['codcatastral1'][$posi]);
			$_POST['cpdigo1'] = is_array($_POST['cpdigo1']) ? array_values($_POST['cpdigo1']) : null;
			$_POST['descripcion1'] = is_array($_POST['descripcion1']) ? array_values($_POST['descripcion1']) : null;
			$_POST['numresolucion1'] = is_array($_POST['numresolucion1']) ? array_values($_POST['numresolucion1']) : null;
			$_POST['codcatastral1'] = is_array($_POST['codcatastral1']) ? array_values($_POST['codcatastral1']) : null;
		}
		$fec = date("Y-m-d");
		$dias = dias_transcurridos($fec, $_POST['fechafin']);
		?>
		<div class="tabsmeci" style="height:76.5%; width:99.6%">
			<div class="tab">
				<input type="radio" id="tab-1" name="tabgroup1" value="1" <?php echo $check1; ?>>
				<label for="tab-1">Proceso</label>
				<div class="content" style="overflow:hidden;">
					<table class="inicio">
						<tr>
							<td class="titulos" colspan="9">Iniciar Proceso</td>
							<td class="cerrar" style="width:7%;"><a onClick="location.href='plan-principal.php'">&nbsp;Cerrar</a></td>
						</tr>
						<tr>
							<td class="saludo1" style="width:7%">Codigo Proceso:</td>
							<td style="width:7%"><input type="text" name="codigo" id="codigo" value="<?php echo $_POST['codigo'] ?>" style="width:98%" readonly></td>
							<td class="saludo1" style="width:7%">No Resolucion Persuasivo:</td>
							<td style="width:10%"><input type="text" id="numresolucion" name="numresolucion" onKeyUp="return tabular(event,this)" onBlur="buscacta(event)" value="<?php echo $_POST['numresolucion'] ?>" onClick="document.getElementById('numresolucion').focus();document.getElementById('numresolucion').select();" style="width:80%;" readonly><input type="hidden" name="bc" id="bc" value="<?php echo $_POST['numresolucion'] ?>">&nbsp;<img src="imagenes/ojo.png" height="20px" width="20px" onClick="despliegamodal2('visible',1);" title="Listado de Cuentas"></td>
							<td class="saludo1" style="width:7%">Vigencia:</td>
							<td style="width:7%"><input type="text" name="vigencia1" id="vigencia1" value="<?php echo $_POST['vigencia1'] ?>" style="width:98%" readonly></td>
							<td class="saludo1" style="width:7%">Codigo Catastral:</td>
							<td style="width:10%"><input type="text" id="codcatastral" name="codcatastral" onKeyUp="return tabular(event,this)" onBlur="buscacta(event)" value="<?php echo $_POST['codcatastral'] ?>" onClick="document.getElementById('codcatastral').focus();document.getElementById('codcatastral').select();" style="width:80%;" readonly>

						</tr>
						<tr>
							<td style="width:5%;" class="saludo1">Fecha de Resolucion Persuasivo: </td>
							<td style="width:7%;">
								<input name="fecha" id="fecha" type="text" id="fc_1198971545" title="DD/MM/YYYY" style="width:100%;" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" readonly>
							</td>
							<td style="width:10%;" class="saludo1">Total a pagar ($)</td>
							<td style="width:10%;">
								<input type="text" id="total" name="total" onKeyPress="javascript:return solonumeros(event)" style="width:100%;" onKeyUp="return tabular(event,this)" value="<?php echo number_format((float) ($_POST['total'] ?? 0), 2) ?>" onClick="document.getElementById('tipocta').focus(); document.getElementById('tipocta').select();" readonly>
							</td>
							<td class="saludo1" style="width:5%;">Fecha inicio:</td>
							<td colspan="1">
								<input name="fechaini" type="text" id="fechaini" title="DD/MM/YYYY" value="<?php echo $_POST['fechaini']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="5">&nbsp;<img src="imagenes/calendario04.png" style="width:20px; cursor:pointer;" title="Calendario" onClick="displayCalendarFor('fechaini');" class="icobut" />
							</td>
							<td style="width:5%;" class="saludo1">Fecha fin: </td>
							<td colspan="1">
								<input name="fechafin" type="text" id="fechafin" title="DD/MM/YYYY" value="<?php echo $_POST['fechafin']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="5">&nbsp;<img src="imagenes/calendario04.png" style="width:20px; cursor:pointer;" title="Calendario" onClick="displayCalendarFor('fechafin');" class="icobut" />
							</td>

						</tr>
						<tr>
							<td class="saludo1">Descripci&oacute;n:</td>
							<td colspan="4">
								<input type="text" name="descripcion" id="descripcion" value="<?php echo $_POST['descripcion'] ?>" style="width:100%;text-transform: uppercase;">
							</td>
							<td>
								<center><input type="button" name="agregas" value="  Agregar  " onClick="agregardetallesol()"></center>
							</td>
							<td style="width:5%;" class="saludo1">Dias Restantes:</td>
							<td style="width:5%;">
								<input type="text" id="dias" name="dias" onKeyPress="javascript:return solonumeros(event)" style="width:90%;" onKeyUp="return tabular(event,this)" value="<?php echo $dias ?>" onClick="document.getElementById('tipocta').focus(); document.getElementById('tipocta').select();" readonly>
							</td>
						</tr>
					</table>
					<table class="inicio" width="99%">
						<tr>
							<td class="titulos" colspan="14">Detalle Observaciones </td>
						</tr>
						<tr>
							<td class="titulos2" width="5%">Codigo Proceso</td>
							<td class="titulos2">Descripcion</td>
							<td class="titulos2" width="5%">No Resolucion</td>
							<td class="titulos2" width="15%">Cod Catastral</td>
							<td class="titulos2" width="5%">Eliminar</td>
						</tr>
						<?php
						$iter = 'zebra1';
						$iter2 = 'zebra2';
						for ($x = 0; $x < count((array) $_POST['cpdigo1']); $x++) {
							echo "
									<tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\"
	onMouseOut=\"this.style.backgroundColor=anterior\">
									<td><input class='inpnovisibles' name='cpdigo1[]' value='" . $_POST['cpdigo1'][$x] . "' type='text' readonly style='width:100%'></td>
									<td><input class='inpnovisibles' name='descripcion1[]'  value='" . $_POST['descripcion1'][$x] . "' type='text' style=\"width:100%\" readonly style='width:100%'></td>
									<td><input class='inpnovisibles' name='numresolucion1[]' value='" . $_POST['numresolucion1'][$x] . "' type='text' readonly style='width:100%'></td>
									<td><input class='inpnovisibles' name='codcatastral[]' value='" . $_POST['codcatastral1'][$x] . "' type='text' readonly style='width:100%'></td>
									<td align=\"middle\"><a href='#' onclick='eliminarc($x)'><img src='imagenes/del.png'></a></td>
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
				<label for="tab-2">Detalle Deuda</label>
				<div class="content" style="overflow:hidden;">
					<table class="inicio">
						<tr>
							<td class="titulos" colspan="14">Detalle Resolucion </td>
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
								<td><input name='codigocatastral[]' value='" . $_POST['codigocatastral'] . "'  style='width:100%;' readonly></td>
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
				<input type="radio" id="tab-3" name="tabgroup1" value="3" <?php echo $check3; ?>>
				<label for="tab-3">Anexos</label>
				<div class="content" style="overflow:hidden;">
					<table class="inicio">


						<tr>
							<td class="titulos" colspan="7">Otros Anexos</td>

						</tr>
						<tr>
							<td class="saludo1" style="width:8%">Anexo:</td>
							<td style="width:25%"><input type="text" name="rutarchivo" id="rutarchivo" style="width:100%;" value="<?php echo $_POST['rutarchivo'] ?>" readonly> <input type="hidden" name="tamarchivo" id="tamarchivo" value="<?php echo $_POST['tamarchivo'] ?>" /><input type="hidden" name="patharchivo" id="patharchivo" value="<?php echo $_POST['patharchivo'] ?>" />

							</td>
							<td style="width:3%">
								<div class='upload'>
									<input type="file" name="plantillaad1" onChange="document.form2.submit();" />
									<img src="imagenes/upload01.png" style="width:18px" title="Cargar" />
								</div>
							</td>
							<td class="saludo1" style="width:8%">Nombre:</td>
							<td width="25%"><input type="text" style="width: 100% !important; " name="nomarchivo" id="nomarchivo" /></td>
							<td><input type='button' name='agregar2' id='agregar2' value='   Agregar   ' onClick='agregarchivo()' /></td>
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
                                                <td class='titulos2'><img src='imagenes/del.png'></td>
                                            </tr>";

					if ($_POST['eliminars'] != '') {
						$posi = $_POST['eliminars'];
						unset($_POST['sdocumento'][$posi]);
						unset($_POST['snombre'][$posi]);
						unset($_POST['sidependencia'][$posi]);
						unset($_POST['sndependencia'][$posi]);
						$_POST['sdocumento'] = is_array($_POST['sdocumento']) ? array_values($_POST['sdocumento']) : null;
						$_POST['snombre'] = is_array($_POST['snombre']) ? array_values($_POST['snombre']) : null;
						$_POST['sidependencia'] = is_array($_POST['sidependencia']) ? array_values($_POST['sidependencia']) : null;
						$_POST['sndependencia'] = is_array($_POST['sndependencia']) ? array_values($_POST['sndependencia']) : null;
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
						$rutaarchivo = "informacion/proyectos/temp/" . $_POST['patharchivos'][$x];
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
		<input type='hidden' name="eliminarc" id="eliminarc">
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
		//********Validar codigo y vigencia
		if ($_POST['oculto'] == "3") {
			$linkbd = conectar_bd();
			$sqlr = "SELECT * FROM planproyectos WHERE codigo='" . $_POST['codigo'] . "' AND vigencia='" . $_POST['vigencia'] . "'";
			$resp = mysql_query($sqlr, $linkbd);
			$ntr = mysql_num_rows($resp);
			if ($ntr == 0) {
				echo "<script>guardar();</script>";
			} else { ?><script>
					document.getElementById('oculto').value = "0";
					despliegamodalm('visible', 2, 'Ya se ingreso el codigo');
				</script><?php }
					}
					//********guardar
					if ($_POST['oculto'] == "2") {
						preg_match("#([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})#", $_POST['fechaini'], $fechain);
						$fechin = $fechain[3] . "-" . $fechain[2] . "-" . $fechain[1];
						preg_match("#([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})#", $_POST['fechafin'], $fechafina);
						$fechfin = $fechafina[3] . "-" . $fechafina[2] . "-" . $fechafina[1];
						$linkbd = conectar_bd();
						$rutaprincipal = "informacion/proyectos/temp/" . $_POST['nomarchadj'];
						$sqlr = "INSERT INTO tesoreportecitacion (codproceso,numresolucion,codcatastral,ruta,vigencia,descripcion,fechainicio,fechafin) VALUES ('$_POST[codigo]','$_POST[numresolucion]','$_POST[codcatastral]','$rutaprincipal','$vigusu','" . $_POST['descripcion1'][0] . "','" . $_POST['fechaini'] . "','" . $_POST['fechafin'] . "') ";
						if (!mysql_query($sqlr, $linkbd)) {
							echo "<script>alert('ERROR EN LA CREACION DEL PROCESO');document.form2.nombre.focus();</script>";
							echo $sqlr;
						} else {
							$tamdescripcion = count((array) $_POST['descripcion1']);
							if ($tamdescripcion == 0) {
								echo "<script>despliegamodalm4('visible','2','Debe digitar alguna descripcion'); </script>";
							} else {

								for ($i = 0; $i < count((array) $_POST['nomarchivos']); $i++) {
									$nombre = $_POST['nomarchivos'][$i];
									$ruta = "informacion/proyectos/temp/" . $_POST['rutarchivos'][$i];
									$sqlr = "INSERT INTO tesoreportecitacion_adj(numresolucion,codcatastral,nombre,vigencia,ruta) VALUES ('$_POST[resolucion]','" . $_POST['codigocatastral'] . "','$nombre','$vigusu','$ruta') ";
									mysql_query($sqlr, $linkbd);
								}
								for ($y = 0; $y < count((array) $_POST['descripcion1']); $y++) {
									$sql = "INSERT INTO tesoreportecitacion_notas(numresolucion,codproceso,notas,vigencia) VALUES ('$_POST[numresolucion]','$_POST[codigo]','" . $_POST['descripcion1'][$y] . "','$vigusu')";
									mysql_query($sql, $linkbd);
								}

								if ($_POST['nomarch'] != "") {
									$dircarga = "informacion/proyectos/temp/";
									copy($dircarga . $_POST['nomarch'], ("informacion/proyectos/" . $_POST['nomarch']));
								}
								echo "<script>despliegamodalm4('visible','1','Se almaceno el proceso con exito');</script>";
							}
						}
					}
					//cargararchivos 
					if (is_uploaded_file($_FILES['plantillaad']['tmp_name'])) {
						$rutaad = "informacion/proyectos/temp/";
						if (!file_exists($rutaad)) {
							mkdir($rutaad);
						} else {
							eliminarDir();
							mkdir($rutaad);
						}
						$nomarchivo = $_FILES['plantillaad']['name'];
						$linkbd = conectar_bd();
						$sqlr = "SELECT * FROM planproyectos WHERE archivo='" . $nomarchivo . "'";
						$resp = mysql_query($sqlr, $linkbd);
						$ntr = mysql_num_rows($resp);
						if ($ntr == 0) {
							?><script>
					document.getElementById('nomarch').value = '<?php echo $_FILES['plantillaad']['name']; ?>';
					document.getElementById('nomarchadj').value = '<?php echo $_FILES['plantillaad']['name']; ?>';
				</script><?php
							copy($_FILES['plantillaad']['tmp_name'], $rutaad . $_FILES['plantillaad']['name']);
						} else { ?><script>
					despliegamodalm('visible', 3, 'Ya se ingres\xf3 un Archivo con el nombre ' + '<?php echo $nomarchivo; ?>');
				</script><?php }
					}
					if (is_uploaded_file($_FILES['plantillaad1']['tmp_name'])) {
						$rutaad = "informacion/proyectos/temp/";
						$nomarchivo = $_FILES['plantillaad1']['name'];
							?><script>
				document.getElementById('rutarchivo').value = '<?php echo $_FILES['plantillaad1']['name']; ?>';
				document.getElementById('tamarchivo').value = '<?php echo $_FILES['plantillaad1']['size']; ?>';
				document.getElementById('patharchivo').value = '<?php echo $_FILES['plantillaad1']['name']; ?>';
			</script><?php
						copy($_FILES['plantillaad1']['tmp_name'], $rutaad . $_FILES['plantillaad1']['name']);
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
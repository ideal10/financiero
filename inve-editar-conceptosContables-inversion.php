<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
require "funcionesSP.inc.php";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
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
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 - Contabilidad</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/cssSP.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
	<link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">

	<script>
		function despliegamodalm(_valor, _tip, mensa, pregunta) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
				if (document.getElementById('valfocus').value == "1") {
					document.getElementById('cuenta').focus();
					document.getElementById('cuenta').select();
					document.getElementById('valfocus').value = '0';
				}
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

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.getElementById('oculto').value = "2";
					document.form2.submit();
					break;
				case "2":
					document.getElementById('oculto').value = "3";
					document.form2.submit();
					break;
			}
		}

		function funcionmensaje() {
			document.location.href = "inve-editar-conceptosContables-inversion.php";
		}

		function guardar() {
			valg01 = document.getElementById('codigo').value;
			valg02 = document.getElementById('nombre').value;
			valg03 = document.getElementById('conarticulos').value;
			if (valg01 != '' && valg02 != '' && valg03 != 0) {
				despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
			} else {
				despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
			}
		}

		function agregardetalle() {
			if (document.getElementById('fecha1').value != '') {
				val01 = document.getElementById('ncuenta').value;
				if (val01 != "") {
					document.form2.agregadet.value = "1";
					document.form2.submit();
				} else {
					despliegamodalm('visible', '2', 'Falta informaci�n para poder Agregar Detalle de Modalidad');
				}
			} else {
				alert('Falta digitar la Fecha');
			}
		}

		function eliminar(variable) {
			document.form2.elimina.value = variable;
			despliegamodalm('visible', '4', 'Esta Seguro de Eliminar', '2');
		}

		function buscacta(e) {
			if (document.form2.cuenta.value != "") {
				document.form2.bc.value = '1';
				document.getElementById('oculto').value = "3";
				document.form2.submit();
			}
		}

		function adelante(scrtop, numpag, limreg, filtro, next) {
			var maximo = document.getElementById('maximo').value;
			var actual = document.getElementById('codigo').value;
			if (parseFloat(maximo) > parseFloat(actual)) {
				document.getElementById('oculto').value = '1';
				document.getElementById('codigo').value = next;
				var idcta = document.getElementById('codigo').value;
				document.form2.action = "inve-editar-conceptosContables-inversion.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
				document.form2.submit();
			}
		}

		function atrasc(scrtop, numpag, limreg, filtro, prev) {
			var minimo = document.getElementById('minimo').value;
			var actual = document.getElementById('codigo').value;
			if (parseFloat(minimo) < parseFloat(actual)) {
				document.getElementById('oculto').value = '1';
				document.getElementById('codigo').value = prev;
				var idcta = document.getElementById('codigo').value;
				document.form2.action = "inve-editar-conceptosContables-inversion.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
				document.form2.submit();
			}
		}

		function iratras(scrtop, numpag, limreg, filtro) {
			var idcta = document.getElementById('codigo').value;
			location.href = "inve-buscar-conceptosContables-inversion.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
		}

		function validar3(formulario) {
			document.form2.action = "teso-editaconcecontransito.php";
			document.form2.submit();
		}

		function despliegamodal2(_valor, cod) {
			if (document.form2.fecha1.value != '') {
				document.getElementById("bgventanamodal2").style.visibility = _valor;
				if (_valor == "hidden") {
					document.getElementById('ventana2').src = "";
					document.form2.submit();
				} else {

					document.getElementById('ventana2').src = "inve-modalCuentasNISCP.php?fecha=" + document.form2.fecha1.value + "&cod=" + cod;
				}
			} else {
				alert("Falta digitar la fecha");
			}
		}
	</script>
	<?php titlepag();
	$vtipo = 'AI'; ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'cont']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'cont']); ?>

	<span id="todastablas2"></span>
	<?php
	$numpag = $_GET['numpag'];
	$limreg = $_GET['limreg'];
	$scrtop = 26 * (int) $totreg;
	?>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="location.href='inve-crear-conceptosContables-inversion.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="location.href='inve-buscar-conceptosContables-inversion.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('cont-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="iratras(<?php echo "$scrtop,$numpag,$limreg,$filtro"; ?>)" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
	<form name="form2" method="post" action="">
		<input type="hidden" name="valfocus" id="valfocus" value="0" />
		<?php

		if ($_GET['is'] != "") {
			echo "<script>document.getElementById('codrec').value=$_GET[is];</script>";
		}
		$sqlr = "select MIN(CONVERT(codigo, SIGNED INTEGER)), MAX(CONVERT(codigo, SIGNED INTEGER)) from conceptoscontables where conceptoscontables.tipo='$vtipo'  AND conceptoscontables.modulo=5 ORDER BY CONVERT(codigo, SIGNED INTEGER)";
		$res = mysqli_query($linkbd, $sqlr);
		$r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
		$_POST['minimo'] = $r[0];
		$_POST['maximo'] = $r[1];
		if ($_POST['oculto'] == "") {
			if ($_POST['codrec'] != "" || $_GET['is'] != "") {
				if ($_POST['codrec'] != "") {
					$sqlr = "select *from conceptoscontables where codigo='$_POST[codrec]' AND conceptoscontables.tipo='$vtipo'  AND conceptoscontables.modulo=5";
				} else {
					$sqlr = "select *from conceptoscontables where codigo ='$_GET[is]' AND conceptoscontables.tipo='$vtipo'  AND conceptoscontables.modulo=5";
				}
			} else {
				$sqlr = "select * from  conceptoscontables where conceptoscontables.tipo='$vtipo'  AND conceptoscontables.modulo=5 ORDER BY CONVERT(codigo, SIGNED INTEGER) DESC";
			}
			$res = mysqli_query($linkbd, $sqlr);
			$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
			$_POST['codigo'] = $row[0];
		}

		if (($_POST['oculto'] != "2") && ($_POST['oculto'] != "9")) {
			$sqlr = "SELECT * FROM conceptoscontables WHERE conceptoscontables.codigo='$_POST[codigo]' AND conceptoscontables.tipo='$vtipo'  AND conceptoscontables.modulo=5 ";
			$res = mysqli_query($linkbd, $sqlr);
			while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
				$_POST['nombre'] = $row[1];
				$_POST['codigo'] = $row[0];
			}
		}
		if (($_POST['oculto'] == "") || ($_POST['oculto'] == "1")) {
			unset($_POST['dcuentas']);
			unset($_POST['dncuentas']);
			unset($_POST['dccs']);
			unset($_POST['dcreditos']);
			unset($_POST['ddebitos']);
			unset($_POST['fecha1']);
			unset($_POST['cuenta']);
			unset($_POST['ncuenta']);
			$sqlr = "SELECT * FROM conceptoscontables_det  WHERE conceptoscontables_det.codigo='$_POST[codigo]' AND conceptoscontables_det.tipo='$vtipo' AND conceptoscontables_det.modulo=5 and conceptoscontables_det.cuenta!='' order by conceptoscontables_det.fechainicial desc";
			$res = mysqli_query($linkbd, $sqlr);
			$cont = 0;
			while ($row = $res instanceof \mysqli_result ? mysqli_fetch_assoc($res) : null) {
				$_POST['dcuentas'][$cont] = $row["cuenta"];
				$_POST['dccs'][$cont] = $row["cc"];
				$_POST['dncuentas'][$cont] = buscacuenta($row["cuenta"]);
				$_POST['ddebitos'][$cont] = $row["debito"];
				$_POST['dcreditos'][$cont] = $row["credito"];
				$_POST['fecha'][$cont] = $row["fechainicial"];
				$cont = $cont + 1;
			}
		}

		//NEXT
		$sqln = "select *from conceptoscontables WHERE codigo > '$_POST[codigo]' AND conceptoscontables.tipo='$vtipo'  AND conceptoscontables.modulo=5 ORDER BY codigo ASC LIMIT 1";
		$resn = mysqli_query($linkbd, $sqln);
		$row = $resn instanceof \mysqli_result ? mysqli_fetch_row($resn) : null;
		$next = "'" . $row[0] . "'";
		//PREV
		$sqlp = "select *from conceptoscontables WHERE codigo < '$_POST[codigo]' AND conceptoscontables.tipo='$vtipo'  AND conceptoscontables.modulo=5 ORDER BY codigo DESC LIMIT 1";
		$resp = mysqli_query($linkbd, $sqlp);
		$row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null;
		$prev = "'" . $row[0] . "'";
		?>
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="8">.: Editar Concepto Contable Inversión </td>
				<td class="cerrar" style="width:7%;"><a href="inve-principal.php">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:2cm;">C&oacute;digo:</td>
				<td style="width:10%;"><img src="imagenes/back.png" title="anterior" class="icobut" onClick="atrasc(<?php echo "$scrtop,$numpag,$limreg,$filtro,$prev"; ?>)">&nbsp;<input type="text" name="codigo" id="codigo" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['codigo'] ?>" readonly style="width:50%;" />&nbsp;<img src="imagenes/next.png" title="siguiente" class="icobut" onClick="adelante(<?php echo "$scrtop,$numpag,$limreg,$filtro,$next"; ?>)"></td>
				<input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo" id="maximo">
				<input type="hidden" value="<?php echo $_POST['minimo'] ?>" name="minimo" id="minimo">
				<input type="hidden" value="<?php echo $_POST['codrec'] ?>" name="codrec" id="codrec">
				<td class="saludo1" style="width:2cm;">Nombre:</td>
				<td><input type="text" id="nombre" name="nombre" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['nombre'] ?>" onClick="document.getElementById('acuerdo').focus();document.getElementById('acuerdo').select();" style="width:100%;" /></td>
			</tr>
		</table>
		<table class="inicio">
			<tr>
				<td colspan="5" class="titulos2">Crear Detalle Concepto</td>
			</tr>

			<tr>
				<td class="saludo1" style="width:10%">Fecha Inicial:</td>
				<td style="width:10%;">
					<input name="fecha1" id="fecha1" type="text" title="DD/MM/YYYY" style="width:75%;" value="<?php echo $_POST['fecha1']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" onchange="" maxlength="10" tabindex="2" />&nbsp;<a href="#" onClick="displayCalendarFor('fecha1');" tabindex="3" title="Calendario"><img src="imagenes/calendario04.png" align="absmiddle" style="width:20px;"></a>
				</td>

				<td class="saludo1" style="width:2cm;">Cuenta: </td>
				<td style="width:12%;">
					<input name="cuenta" id="cuenta" type="text" value="<?php echo $_POST['cuenta'] ?>" onKeyUp="return tabular(event,this) " style="width:75%;" onBlur="buscacta(event)" class="colordobleclik" ondblclick="despliegamodal2('visible','03');">
					<input type="hidden" value="" name="bc" id="bc">
					<input name="cuenta_" type="hidden" value="<?php echo $_POST['cuenta_'] ?>">
				</td>

				<td>
					<input type="text" name="ncuenta" id="ncuenta" value="<?php echo $_POST['ncuenta'] ?>" style="width:70%;" readonly>
					<input type="hidden" name="defecto" id="defecto" value="<?php echo $_POST['defecto'] ?>">
				</td>
			</tr>
			<tr>
				<td class="saludo1" style="width:2cm;">Tipo:</td>
				<td>
					<select name="debcred" style='width:75%;text-transform:uppercase'>
						<option value="1" <?php if ($_POST['debcred'] == '1') echo "SELECTED"; ?>>Debito</option>
					</select>
				</td>
				<td class="saludo1" style="width:2cm;">CC:</td>
				<td style="width:20%;">
					<select name="cc" id="cc" onKeyUp="return tabular(event,this)" style='width:75%;text-transform:uppercase'>
						<?php
						$sqlr = "SELECT * FROM centrocosto WHERE estado='S'";
						$res = mysqli_query($linkbd, $sqlr);
						while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
							if ($row[0] == $_POST['cc']) {
								echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>
				<td>
					<input type="button" name="agrega" value="  Agregar  " onClick="agregardetalle()">
				<td>
			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="0" />
		<input type="hidden" name="defecto" id="defecto" value="0" />
		<input type="hidden" name="agregadet" id="agregadet" value="0" />
		<?php
		if ($_POST['bc'] == '1') {
			$nresul = buscacuenta($_POST['cuenta']);
			if ($nresul != '') {
				$_POST['ncuenta'] = $nresul;
				echo "<script>document.getElementById('ncuenta').value='$nresul';</script>";
			} else {
				$_POST['ncuenta'] = "";
				echo "<script>document.getElementById('valfocus').value='1';despliegamodalm('visible','2','Cuenta Incorrecta');</script>";
			}
		}
		?>
		<div class="subpantallac2" style="height:57.2%; width:99.6%; overflow-x:hidden;">
			<table class="inicio">
				<tr>
					<td class="titulos" colspan="7">Detalle Concepto</td>
				</tr>
				<tr class="titulos2">
					<td style='width:10%'>Fecha</td>
					<td style='width:5%'>CC</td>
					<td style='width:10%'>Cuenta</td>
					<td>Nombre Cuenta</td>
					<td style='width:5%'>Debito</td>
					<td style='width:5%'>Credito</td>
					<td style='width:5%'>Eliminar</td>
				</tr>
				<input type='hidden' name='elimina' id='elimina'>
				<?php
				if ($_POST['oculto'] == '3') {
					$posi = $_POST['elimina'];
					unset($_POST['dcuentas'][$posi]);
					unset($_POST['dncuentas'][$posi]);
					unset($_POST['dccs'][$posi]);
					unset($_POST['fecha'][$posi]);
					unset($_POST['dcreditos'][$posi]);
					unset($_POST['ddebitos'][$posi]);
					$_POST['dcuentas'] = is_array($_POST['dcuentas']) ? array_values($_POST['dcuentas']) : null;
					$_POST['dncuentas'] = is_array($_POST['dncuentas']) ? array_values($_POST['dncuentas']) : null;
					$_POST['dccs'] = is_array($_POST['dccs']) ? array_values($_POST['dccs']) : null;
					$_POST['fecha'] = is_array($_POST['fecha']) ? array_values($_POST['fecha']) : null;
					$_POST['dcreditos'] = is_array($_POST['dcreditos']) ? array_values($_POST['dcreditos']) : null;
					$_POST['ddebitos'] = is_array($_POST['ddebitos']) ? array_values($_POST['ddebitos']) : null;
				}
				if ($_POST['agregadet'] == '1') {
					$_POST['dccs'][] = $_POST['cc'];
					$_POST['fecha'][] = $_POST['fecha1'];
					$_POST['dcuentas'][] = $_POST['cuenta'];
					$_POST['dncuentas'][] = $_POST['ncuenta'];
					$_POST['dcreditos'][] = 'N';
					$_POST['ddebitos'][] = "S";
					$_POST['agregadet'] = 0;
					echo "<script>document.getElementById('ncuenta').value='';document.getElementById('cuenta').value='';</script>";
				}
				$_POST['conarticulos'] = count((array) $_POST['dcuentas']);
				$iter = 'saludo1a';
				$iter2 = 'saludo2';
				for ($x = 0; $x < count((array) $_POST['dcuentas']); $x++) {
					echo "
							<input type='hidden' name='fecha[]' value='" . $_POST['fecha'][$x] . "'/>
							<input type='hidden' name='dccs[]' value='" . $_POST['dccs'][$x] . "'/>
							<input type='hidden' name='dcuentas[]' value='" . $_POST['dcuentas'][$x] . "'/>
							<input type='hidden' name='dncuentas[]' value='" . $_POST['dncuentas'][$x] . "'/>
							<input type='hidden' name='ddebitos[]' value='" . $_POST['ddebitos'][$x] . "'/>
							<input type='hidden' name='dcreditos[]' value='" . $_POST['dcreditos'][$x] . "'/>
							<tr class='$iter'>
								<td>" . $_POST['fecha'][$x] . "</td>
								<td>" . $_POST['dccs'][$x] . "</td>
								<td>" . $_POST['dcuentas'][$x] . "</td>
								<td>" . $_POST['dncuentas'][$x] . "</td>
								<td>" . $_POST['ddebitos'][$x] . "</td>
								<td>" . $_POST['dcreditos'][$x] . "</td>
								<td class='icobut' style='text-align:center;'><img src='imagenes/del.png' onclick='eliminar($x)'></td>
							</tr>";
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
				}
				?>
			</table>
			<?php
			if ($_POST['oculto'] == '2')	//********** GUARDAR EL COMPROBANTE ***********
			{
				//rutina de guardado cabecera		

				$sqlr = "UPDATE conceptoscontables SET nombre='$_POST[nombre]' WHERE codigo='$_POST[codigo]' and tipo='$vtipo' and modulo ='5'";
				if (!mysqli_query($linkbd, $sqlr)) {
					echo "<script>despliegamodalm('visible','2','No Se ha Modificado El Concepto Contable');</script>";
				} else {
					$sqlr = "delete from conceptoscontables_det where codigo='$_POST[codigo]' and tipo='$vtipo' and modulo ='5'";
					mysqli_query($linkbd, $sqlr);
					for ($x = 0; $x < count((array) $_POST['dcuentas']); $x++)  //**** crear el detalle del concepto
					{
						$pos = strpos($_POST['fecha'][$x], "-");
						if ($pos === false) {
							preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'][$x], $fecha);
							$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
						} else {
							$fechaf = $_POST['fecha'][$x];
						}
						$sqlr = "insert into conceptoscontables_det (codigo,tipo,tipocuenta,cuenta,cc,debito,credito,estado,modulo,fechainicial) values ('$_POST[codigo]','$vtipo','N','" . $_POST['dcuentas'][$x] . "','" . $_POST['dccs'][$x] . "','" . $_POST['ddebitos'][$x] . "','" . $_POST['dcreditos'][$x] . "','S','5','$fechaf')";
						if (!mysqli_query($linkbd, $sqlr))
							echo "<script>despliegamodalm('visible','2','No Se han Modificado los Detalles  del Concepto Contable');</script>";
						else {
							echo "<script>despliegamodalm('visible','3','Se han Modificado con Exito El Concepto Contable');</script>";
						}
					}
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
		<input type="hidden" name="conarticulos" id="conarticulos" value="<?php echo $_POST['conarticulos']; ?>">
		</table>
	</div>
	</div>
</body>

</html>
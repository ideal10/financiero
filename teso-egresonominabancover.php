<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
require "conversor.php";
require "validaciones.inc";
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
<html lang="es">

<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="ie=edge" />
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 SAS - Tesoreria</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2z.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s'); ?>"> </script>
	<script type="text/javascript" src="css/calendario.js?<?php echo date('d_m_Y_h_i_s'); ?>"> </script>
	<script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo filemtime('JQuery/jquery-2.1.4.min.js'); ?>"></script>
	<script>
		function guardar() {
			var concepto = document.form2.concepto.value;
			if (concepto == '') {
				despliegamodalm('visible', '2', 'Falta la Causa');
			} else {
				despliegamodalm('visible', '4', 'Esta Seguro de Actualizar la Informacion', '1');
			}
		}

		function funcionmensaje() {}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.form2.oculto.value = '2';
					document.form2.submit();
					break;
			}
		}

		function buscacta(e) {
			if (document.form2.cuenta.value != "") {
				document.form2.bc.value = '1';
				document.form2.submit();
			}
		}

		function validar() {
			document.form2.action = "teso-egresonominabancover.php";
			document.form2.submit();
		}

		function validar(id) {
			document.form2.formapa.value = "1";
			document.form2.ncomp.value = id;
			document.form2.submit();
		}

		function buscaop(e) {
			if (document.form2.orden.value != "") {
				document.form2.bop.value = '1';
				document.form2.submit();
			}
		}

		function calcularpago() {
			valorp = document.form2.valor.value;
			descuentos = document.form2.totaldes.value;
			valorc = valorp - descuentos;
			document.form2.valorcheque.value = valorc;
			document.form2.valoregreso.value = valorp;
			document.form2.valorretencion.value = descuentos;
		}

		function pdf() {
			document.form2.action = "pdfegresonominacambio.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function adelante() {
			if (parseFloat(document.form2.ncomp.value) < arseFloat(document.form2.maximo.value)) {
				document.form2.oculto.value = 1;
				document.form2.ncomp.value = parseFloat(document.form2.ncomp.value) + 1;
				document.form2.egreso.value = parseFloat(document.form2.egreso.value) + 1;
				document.form2.action = "teso-egresonominabancover.php";
				document.form2.submit();
			} else {
				// alert("Balance Descuadrado"+parseFloat(document.form2.maximo.value));
			}
		}

		function atrasc() {
			if (document.form2.ncomp.value > 1) {
				document.form2.oculto.value = 1;
				document.form2.ncomp.value = document.form2.ncomp.value - 1;
				document.form2.egreso.value = document.form2.egreso.value - 1;
				document.form2.action = "teso-egresonominabancover.php";
				document.form2.submit();
			}
		}

		function iratras() {
			var idcta = document.getElementById('ncomp').value;
			location.href = "teso-buscaegresonominabanco.php?idcta=" + idcta;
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
			document.location.href = "teso-buscaegresonominabanco.php";
		}
	</script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

	<span id="todastablas2"></span>
	<?php
	$numpag = $_GET['numpag'];
	$limreg = $_GET['limreg'];
	$scrtop = 22 * (int) $totreg;
	?>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onClick="location.href='teso-buscaegresonominabanco.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="<?php echo paginasnuevas("teso"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="iratras()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<form name="form2" method="post" action="">
		<?php
		$vigencia = date('Y');
		$sqlr = "SELECT * FROM cuentapagar WHERE estado = 'S' ";
		$res = mysqli_query($linkbd, $sqlr);
		while ($row = ($res ? mysqli_fetch_row($res) : null)) {
			$_POST['cuentapagar'] = $row[1];
		}
		//*********** cuenta origen va al credito y la destino al debito
		if (!$_POST['oculto']) {
			$sqlr = "SELECT * FROM cuentapagar WHERE estado = 'S' ";
			$res = mysqli_query($linkbd, $sqlr);
			while ($row = ($res ? mysqli_fetch_row($res) : null)) {
				$_POST['cuentapagar'] = $row[1];
			}
			$sqlr = "SELECT * FROM tesoegresosnomina ORDER BY id_EGRESO DESC";
			$res = mysqli_query($linkbd, $sqlr);
			$r = ($res ? mysqli_fetch_row($res) : null);
			$_POST['maximo'] = $r[0];
			$_POST['ncomp'] = $_GET['idegre'];
			$check1 = "checked";
		}
		$_POST['vigencia'] = $_SESSION['vigencia'];
		if ($_POST['oculto'] == '1' || !$_POST['oculto']) {
			$sqlr = "SELECT * FROM tesoegresosnomina_banco WHERE id_egreso = " . $_POST['ncomp'];
			$res = mysqli_query($linkbd, $sqlr);
			$numerofilas = ($res ? mysqli_num_rows($res) : 0);
			$camposnu = ($res ? mysqli_fetch_row($res) : null);
			$_POST['bancoant'] = $camposnu[2];
			$_POST['concepto'] = $camposnu[6];
			$_POST['usuario'] = $camposnu[5];

			$sqlr = "SELECT * FROM tesoegresosnomina WHERE id_egreso = " . $_POST['ncomp'];
			$res = mysqli_query($linkbd, $sqlr);
			$consec = 0;
			while ($r = ($res ? mysqli_fetch_row($res) : null)) {
				$consec = $r[0];
				$_POST['orden'] = $r[2];
				$_POST['estado'] = $r[13];
				if ($_POST['formapa'] == "" || !isset($_POST['formapa'])) {
					$_POST['tipop'] = $r[14];
					$_POST['banco'] = $r[9];
				}
				if ($_POST['tipop'] == 'transferencia') {
					$_POST['ntransfe'] = $r[10];
				} else {
					$_POST['ncheque'] = $r[10];
				}
				$_POST['cb'] = $r[12];
				$_POST['transferencia'] = $r[12];
				$_POST['fecha'] = $r[3];
			}
			preg_match("/([0-9]{4})\-([0-9]{2})\-([0-9]{2})/", $_POST['fecha'], $fecha);
			$_POST['fecha'] = $fechaf = "$fecha[3]/$fecha[2]/$fecha[1]";
			$_POST['egreso'] = $consec;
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
		?>
		<div id="bgventanamodalm" class="bgventanamodalm">
			<div id="ventanamodalm" class="ventanamodalm">
				<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
				</IFRAME>
			</div>
		</div>
		<?php
		if ($_POST['orden'] != '') { //*** busca detalle cdp
			$sqlr = "SELECT * FROM tesoegresosnomina WHERE id_egreso = " . $_POST['ncomp'];
			$resp = mysqli_query($linkbd, $sqlr);
			$row = ($resp ? mysqli_fetch_row($resp) : null);
			$_POST['tercero'] = $row[11];
			$_POST['ntercero'] = buscatercero($_POST['tercero']);
			$_POST['valororden'] = $row[7];
			$_POST['retenciones'] = 0;
			$_POST['totaldes'] = number_format((float) ($_POST['retenciones'] ?? 0), 2);
			$_POST['valorpagar'] = $_POST['valororden'] - $_POST['retenciones'];
			$_POST['bop'] = "";
		} else {
			$_POST['cdp'] = "";
			$_POST['detallecdp'] = "";
			$_POST['tercero'] = "";
			$_POST['ntercero'] = "";
			$_POST['bop'] = "";
		}
		?>
		<table class="inicio ancho">
			<tr>
				<td class="titulos">Comprobante de Egreso Nomina</td>
				<td width="74" class="cerrar"><a href="teso-principal.php">Cerrar</a>
				<td class="cerrar" style="width:7%" onClick="location.href='teso-principal.php'">Cerrar</td>
				</td>
			</tr>
		</table>
		<table class="inicio ancho">
			<tr>
				<td class="saludo1" style="width: 7%">No Egreso:</td>
				<td style="width:10%;">
					<a href="#" onClick="atrasc()"><img src="imagenes/back.png" title="anterior"></a>
					<input name="cuentapagar" type="hidden" value="<?php echo $_POST['cuentapagar'] ?>">
					<input name="egreso" type="text" value="<?php echo $_POST['egreso'] ?>" onKeyUp="return tabular(event,this)" onBlur="buscarp(event)" onChange="validar(document.form2.egreso.value)">
					<input name="ncomp" id="ncomp" type="hidden" value="<?php echo $_POST['ncomp'] ?>">
					<a href="#" onClick="adelante()"><img src="imagenes/next.png" title="siguiente"></a>
					<input type="hidden" value="a" name="atras">
					<input type="hidden" value="s" name="siguiente">
					<input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo">
				</td>
				<td class="saludo1" style="width:7%;">Fecha: </td>
				<td style="width:10%"><input type="text" id="fc_1198971545" name="fecha" value="<?php echo $_POST['fecha'] ?>" title="DD/MM/YYYY" maxlength="10" onKeyDown="mascara(this,'/',patron,true)" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" style="width:80%">&nbsp;<a href="#" onClick="displayCalendarFor('fc_1198971545');" title="Calendario"><img src="imagenes/calendario04.png" style="width:20px;"></a></td>
				<td class="saludo1" style="width: 7% !important">Forma de Pago:</td>
				<td>
					<select name="tipop" onChange="validar(document.form2.egreso.value)" style="width: 100% ">
						<option value="">Seleccione ...</option>
						<option value="cheque" <?php if ($_POST['tipop'] == 'cheque') echo "SELECTED" ?>>Cheque</option>
						<option value="transferencia" <?php if ($_POST['tipop'] == 'transferencia') echo "SELECTED" ?>>Transferencia</option>
					</select>
				</td>
				<input name="formapa" id="formapa" type="hidden" value="<?php echo $_POST['formapa']; ?>" />
				<td width="20%" rowspan="5" style="background-image:url('imagenes/cheque04.png');background-repeat: no-repeat;background-position:center; background-size:200px "></td>
			</tr>
			<tr>
				<td class="saludo1">No Orden Pago:</td>
				<td style="width:10%;">
					<input name="orden" type="text" value="<?php echo $_POST['orden'] ?>" style="width:100%;" onKeyUp="return tabular(event,this)" onBlur="buscaop(event)" readonly>
					<input type="hidden" value="0" name="bop">
				</td>
				<td style="width:8%;" class="saludo1">Tercero:</td>
				<td style="width:10%;">
					<input id="tercero" type="text" name="tercero" style="width:100%;" onKeyUp="return tabular(event,this)" onBlur="buscater(event)" value="<?php echo $_POST['tercero'] ?>" readonly>
				</td>
				<td colspan="2">
					<input name="ntercero" type="text" value="<?php echo $_POST['ntercero'] ?>" style="width:100%;" readonly>
				</td>
			</tr>

			<?php
			if ($_POST['tipop'] == 'cheque') { //**** if del cheques
				echo "
						<tr>
							<td class='saludo1'>Cuenta Bancaria:</td>
							<td style='width:10%;'>
								<select id='banco' name='banco' onChange=\"validar(documento.form2.egreso.value)\" onKeyUp=\"return tabular(event,this)\">";
				$sqlr = "SELECT T1.estado, T1.cuenta, T1.ncuentaban, T1.tipo, T2.razonsocial, T1.tercero FROM tesobancosctas AS T1 INNER JOIN terceros AS T2 ON T1.tercero = T2.cedulanit WHERE T1.estado = 'S' AND T1.tipo = 'Corriente' ";
				$res = mysqli_query($linkbd, $sqlr);
				while ($row = ($res ? mysqli_fetch_row($res) : null)) {
					if ($row[1] == $_POST['banco']) {
						echo "<option value='$row[1]' SELECTED>$row[2] - Cuenta $row[3]</option>";
						$_POST['nbanco'] = $row[4];
						$_POST['ter'] = $row[5];
						$_POST['cb'] = $row[2];
						$_POST['tcta'] = $row[3];
					} else {
						echo "<option value='$row[1]'>$row[2] - Cuenta $row[3]</option>";
					}
				}
				echo "
								</select>
								<input type='hidden' name='tcta' value='" . $_POST['tcta'] . "'>
								<input type='hidden' name='cb' value='" . $_POST['cb'] . "'>
								<input type='hidden' id='ter' name='ter' value='" . $_POST['ter'] . "'>
							</td>
							<td colspan='2'>
								<input type='text' id='nbanco' name='nbanco' value='" . $_POST['nbanco'] . "' readonly>
							</td>
							<td style='width:10%;' class='saludo1'>Cheque:</td>
							<td style='width:10%;'>
								<input type='text' id='ncheque' name='ncheque' value='123" . $_POST['ncheque'] . "' readonly>
							</td>
						</tr>";
			} //cierre del if de cheques
			if ($_POST['tipop'] == 'transferencia') { //**** if del transferencias
				echo "
						<tr>
							<td class='saludo1'>Cuenta Bancaria:</td>
							<td>
								<select id='banco' name='banco' onChange=\"validar(document.form2.egreso.value)\" onKeyUp=\"return tabular(event,this)\" style='width: 100%'>";
				$sqlr = "SELECT T1.estado, T1.cuenta, T1.ncuentaban, T1.tipo, T2.razonsocial, T1.tercero FROM tesobancosctas AS T1 INNER JOIN terceros AS T2 ON T1.tercero = T2.cedulanit WHERE T1.estado = 'S' ";
				$res = mysqli_query($linkbd, $sqlr);
				while ($row = ($res ? mysqli_fetch_row($res) : null)) {
					if ($row[1] == $_POST['banco']) {
						echo "<option value='$row[1]' SELECTED>$row[2] - Cuenta $row[3]</option>";
						$_POST['nbanco'] = $row[4];
						$_POST['ter'] = $row[5];
						$_POST['cb'] = $row[2];
						$_POST['tcta'] = $row[3];
					} else {
						echo "<option value='$row[1]'>$row[2] - Cuenta $row[3]</option>";
					}
				}
				echo "
								</select>
								<input type='hidden' name='tcta' value='" . $_POST['tcta'] . "'>
								<input type='hidden' name='cb' value='" . $_POST['cb'] . "' >
								<input type='hidden' name='ter' id='ter' value='" . $_POST['ter'] . "'>
							</td>
							<td colspan='2'>
								<input type='text' id='nbanco' name='nbanco' value='" . $_POST['nbanco'] . "' style='width:100%;' readonly>
							</td>
							<td class='saludo1'>No Transferencia:</td>
							<td>
								<input type='text' id='ntransfe' name='ntransfe' value=" . $_POST['ntransfe'] . " >
							</td>
						</tr>";
			} //cierre del if de cheques
			if ($numerofilas > 0) {
				echo "
						<tr>
							<td class='saludo1'>Cuenta Bancaria Ant.:</td>
							<td>
								<select id='bancoant' name='bancoant' disabled>";
				$sqlr = "SELECT T1.estado, T1.cuenta, T1.ncuentaban, T1.tipo, T2.razonsocial, T1.tercero from tesobancosctas AS T1 INNER JOIN terceros AS T2 ON T1.tercero = T2.cedulanit WHERE T1.estado='S'";
				$res = mysqli_query($linkbd, $sqlr);
				while ($row = ($res ? mysqli_fetch_row($res) : null)) {
					if ($row[1] == $_POST['bancoant']) {
						echo "<option value='$row[1]' SELECTED>$row[2] - Cuenta $row[3]</option>";
						$_POST['nbancoant'] = $row[4];
						$_POST['tctant'] = $row[3];
						$_POST['cbant'] = $row[2];
					} else {
						echo "<option value='$row[1]'>$row[2] - Cuenta $row[3]</option>";
					}
				}
				echo "
								</select>
							</td>
							<td colspan=\"2\"><input type=\"text\" id=\"nbancoant\" name=\"nbancoant\" value='$_POST[nbancoant]' style=\"width:100%\" readonly></td>";
				if ($_POST['tipop'] == 'transferencia') //**** if del transferencias
				{
					echo "
								<td class=\"saludo1\">No Transferencia Ant.:</td>
								<td ><input type=\"text\" id=\"ntransfeant\" name=\"ntransfeant\" value='$_POST[ntransfeant]' style=\"width:100%\"></td>
							</tr>";
				} else {
					echo "
								<td class=\"saludo1\">Cheque Ant.:</td>
								<td ><input type=\"text\" id=\"nchequeant\" name=\"nchequeant\" value='$_POST[nchequeant]' style=\"width:100%\"></td>
							</tr>";
				}
			}
			?>
			<input type="hidden" name="tctant" value="<?php echo $_POST['tctant'] ?>">
			<input type="hidden" name="cbant" value="<?php echo $_POST['cbant'] ?>">
			<tr>
				<td class="saludo1">Causa de Cambio:</td>
				<td colspan="5" style="width:38%;">
					<textarea id="concepto" name="concepto" style="width:100%; height:40px;resize:none;background-color:#FFF;color:#333;border-color:#ccc;" <?php if (!empty($_POST['concepto'])) {
																																								echo "readonly";
																																							} ?>><?php echo $_POST['concepto']; ?></textarea>
				</td>
			</tr>
			<tr>
				<td class="saludo1">Valor Orden:</td>
				<td style="width:10%;">
					<input name="valororden" type="text" id="valororden" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['valororden'] ?>" readonly>
				</td>
				<td style="width:8%;" class="saludo1">Retenciones:</td>
				<td style="width:10%;">
					<input name="retenciones" type="text" id="retenciones" style="width:100%;" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['retenciones'] ?>" readonly>
				</td>
				<td style="width:10%;" class="saludo1">Valor a Pagar:</td>
				<td style="width:10%;">
					<input name="valorpagar" type="text" id="valorpagar" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['valorpagar'] ?>" readonly>
					<input type="hidden" value="1" name="oculto">
				</td>
			</tr>
		</table>
		<div class="subpantallac4">
			<table class="inicio">
				<tr>
					<td colspan="8" class="titulos">Detalle Egreso Nomina</td>
				</tr>
				<tr>
					<td class="titulos2">No</td>
					<td class="titulos2">Nit</td>
					<td class="titulos2">Tercero</td>
					<td class="titulos2">CC</td>
					<td class="titulos2">Cta Presupuestal</td>
					<td class="titulos2">Valor</td>
				</tr>
				<?php
				if ($_POST['elimina'] != '') {
					$posi = $_POST['elimina'];
					unset($_POST['dccs'][$posi]);
					unset($_POST['dvalores'][$posi]);
					$_POST['dccs'] = is_array($_POST['dccs']) ? array_values($_POST['dccs']) : null;
				}
				if ($_POST['agregadet'] == '1') {
					$_POST['dccs'][] = $_POST['cc'];
					$_POST['agregadet'] = '0';
					echo "
							<script>
								document.form2.banco.value='';
								document.form2.nbanco.value='';
								document.form2.banco2.value='';
								document.form2.nbanco2.value='';
								document.form2.cb.value='';
								document.form2.cb2.value='';
								document.form2.valor.value='';
								document.form2.numero.value='';
								document.form2.agregadet.value='0';
								document.form2.numero.select();
								document.form2.numero.focus();
							</script>";
				}
				$_POST['totalc'] = 0;
				$sqlr = "SELECT * FROM tesoegresosnomina_DET WHERE id_egreso=$_POST[egreso] AND estado='S'";
				$iter = 'zebra1';
				$iter2 = 'zebra2';
				$dcuentas[] = [];
				$dncuentas[] = [];
				$resp2 = mysqli_query($linkbd, $sqlr);
				while ($row2 = ($resp2 ? mysqli_fetch_row($resp2) : null)) {
					$nid = $row2[3];
					$nombre = buscacuentapres($row2[6], 2);
					$tercero = buscatercero($row2[4]);
					echo "<tr  class='$iter'><td ><input type='text' name='tedet[]' value='" . $row2[3] . "' readonly></td><td ><input name='decuentas[]' value='" . $row2[4] . "' type='text'  readonly><input name='ddescuentos[]' value='" . $_POST['ddescuentos'][$jp] . "' type='hidden'></td>";
					echo "<td ><input name='dencuentas[]' value='" . $tercero . "' type='text'  readonly></td>";
					echo "<td><input name='deccs[]' value='" . $row2[7] . "' type='text'  readonly></td>";
					echo "<td ><input name='derecursos[]' value='" . $row2[6] . "' type='text' readonly></td>";
					echo "<td ><input name='devalores[]' value='" . $row2[8] . "' type='text'  readonly></td></tr>";
					$_POST['totalc'] = $_POST['totalc'] + $row2[8];
					$_POST['totalcf'] = number_format((float) ($_POST['totalc'] ?? 0), 2, ".", ",");
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
				}
				$resultado = convertir($_POST['valorpagar']);
				$_POST['letras'] = $resultado . " PESOS M/CTE";
				echo "
						<tr>
							<td colspan='4'></td>
							<td class='saludo2'>Total</td>
							<td class='saludo2'><input name='totalcf' type='text' value='$_POST[totalcf]' readonly><input name='totalc' type='hidden' value='$_POST[totalc]'></td>
						</tr
						><tr>
							<td  class='saludo1'>Son:</td>
							<td colspan='5' class='saludo1'><input name='letras' type='text' value='$_POST[letras]' ></td>
						</tr>";
				?>
				<script>
					document.form2.valor.value = <?php echo $_POST['totalc']; ?>;
					//calcularpago();
				</script>
			</table>
		</div>
		<?php
		if ($_POST['oculto'] == '2') {
			preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
			$fechaf = "$fecha[3]-$fecha[2]-$fecha[1]";
			if ($_POST['tipop'] == 'cheque') {
				$vartipos = $_POST['ncheque'];
			}
			if ($_POST['tipop'] == 'transferencia') {
				$vartipos = $_POST['ntransfe'];
			}
			$sqlr = "select * from tesoegresosnomina_banco where id_egreso=$_POST[ncomp]";
			$res = mysqli_query($linkbd, $sqlr);
			$numerofilas = ($res ? mysqli_num_rows($res) : 0);
			if ($numerofilas > 0) {
				echo "<script>despliegamodalm('visible','1','Ya existe un comprobante de cambio para este egreso');</script>";
			} else {
				$sqlr = "select banco,cheque,cuentabanco,pago from tesoegresosnomina where id_egreso=$_POST[ncomp]";
				$res = mysqli_query($linkbd, $sqlr);
				while ($row = ($res ? mysqli_fetch_row($res) : null)) {
					$bancoant = $row[0];
					$chequeant = $row[1];
					$cuentabanant = $row[2];
					$tipoant = $row[3];
				}
				$sql = "UPDATE tesoegresosnomina SET banco='$_POST[banco]',cheque='$vartipos',cuentabanco='$_POST[cb]',pago='$_POST[tipop]' WHERE id_egreso= $_POST[egreso] ";
				if (mysqli_query($linkbd, $sql)) {
					$sqlr = "UPDATE comprobante_det SET cheque = '$vartipos', cuenta = '" . $_POST['banco'] . "' WHERE tipo_comp = '17' AND numerotipo = '" . $_POST['egreso'] . "' AND (detalle LIKE '%banco%' OR  detalle LIKE '%Banco%')";
					mysqli_query($linkbd, $sqlr);
					if ($bancoant != $_POST['banco'] || $chequeant != $vartipos || $tipoant != $_POST['tipop']) {
						$sqlr = "INSERT INTO tesoegresosnomina_banco(id_egreso,banco_ant,banco_nu,fecha_mod,usuario,objeto,cheque_ant,cheque_nu,tipo_ant,tipo_nu,cuentabanco_ant,cuentanbanco_nu) VALUES ('$_POST[egreso]','$bancoant','$_POST[banco]','$fechaf','$_SESSION[nickusu]','$_POST[concepto]','$chequeant','$vartipos','$tipoant','$_POST[tipop]','$cuentabanant','$_POST[cb]')";
						mysqli_query($linkbd, $sqlr);
						echo "<script>despliegamodalm('visible','1','Se ha actualizado el Egreso con Exito');</script>";
					} else {
						echo "<script>despliegamodalm('visible','1','No hay algun cambio en el comprobante');</script>";
					}
				} else {
					echo "<script>despliegamodalm('visible','2','Error al actualizar el comprobante');</script>";
				}
			}
		}
		?>
	</form>
	</div>
	</div>
</body>

</html>
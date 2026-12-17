<?php
/**
 * RETIRED: Tesorería > Recaudo por clasificar (crear) now lives at
 * tesoreria/recaudos/por-clasificar/crear
 * (app/Http/Controllers/Tesoreria/Recaudos/RecaudoPorClasificarController.php,
 * Modules\Tesoreria\RecaudoPorClasificar\Collection*), which does the same
 * for movement 201. The reversal branch (movement 401), which no screen
 * reached, was not ported. This page
 * only forwards the menu option, old links and bookmarks there; the code
 * below is kept only as a record.
 */
header('Location: tesoreria/recaudos/por-clasificar/crear');
exit;
?>
<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
require "conversor.php";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
if (!checkPermisoLegacy("w", "teso-sinidentificar")) {
	header("location: index2");
	die();
}
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="ie=edge" />
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 - Tesoreria</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo filemtime('JQuery/jquery-2.1.4.min.js'); ?>"></script>
	<style>
		input[type='text'] {
			height: 30px;
		}

		input[type='search'] {
			height: 30px;
		}

		select {
			height: 30px;
		}
	</style>
	<script>
		function buscacta(e) {
			if (document.form2.cuenta.value != "") {
				document.form2.bc.value = '1';
				document.form2.submit();
			}
		}

		function validar() {
			document.form2.oculto.value = '3';
			document.form2.submit();
		}

		function buscater(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bt.value = '1';
				document.form2.submit();
			}
		}

		function agregardetalle() {
			if (document.form2.codingreso.value != "" && document.form2.valor.value > 0) {
				document.form2.agregadet.value = 1;
				document.form2.submit();
			} else {
				alert("Falta informacion para poder Agregar");
			}
		}

		function eliminar(variable) {
			if (confirm("Esta Seguro de Eliminar")) {
				document.form2.elimina.value = variable;
				vvend = document.getElementById('elimina');
				vvend.value = variable;
				document.form2.submit();
			}
		}

		function guardar() {
			var fechabloqueo = document.form2.fechabloq.value;
			var fechadocumento = document.form2.fecha.value;
			var nuevaFecha = fechadocumento.split("/");
			var fechaCompara = nuevaFecha[2] + "-" + nuevaFecha[1] + "-" + nuevaFecha[0];

			if ((Date.parse(fechabloqueo)) > (Date.parse(fechaCompara))) {
				despliegamodalm('visible', '2', 'Fecha de documento menor que fecha de bloqueo');
			} else {
				if (document.form2.tipomovimiento.value == '201') {
					var validacion01 = document.form2.idcomp.value;
					if (validacion01.trim() != '' && document.form2.fecha.value != '') {
						if (document.getElementById('nbanco').value != '') {
							despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
						} else {
							despliegamodalm('visible', '2', 'Falta informacion para Crear la Cuenta');
						}
					} else {
						despliegamodalm('visible', '2', 'Falta informacion para Crear la Cuenta');
					}
				} else {
					despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
				}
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

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.getElementById('oculto').value = "2";
					document.form2.submit();
					break;
				case "2":
					document.getElementById('tipoelimina').value = "1";
					document.form2.submit();
					break;
				case "3":
					document.getElementById('tipoelimina').value = "2";
					document.form2.submit();
					break;
			}
		}

		function funcionmensaje() {
			if (document.form2.tipomovimiento.value == '201') {
				var codig = document.form2.idcomp.value;
				document.location.href = "teso-editasinidentificar.php?idrecaudo=" + codig;
			} else {
				var codig = document.form2.numIngreso.value;
				document.location.href = "teso-editasinidentificar.php?idrecaudo=" + codig;
			}

		}

		function pdf() {
			document.form2.action = "teso-pdfsinidentificar.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function buscater(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bt.value = '1';
				document.form2.submit();
			}
		}

		function buscaing(e) {
			if (document.form2.codingreso.value != "") {
				document.form2.bin.value = '1';
				document.form2.submit();
			}
		}

		function despliegamodal2(_valor, _num) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				switch (_num) {
					case '1':
						document.getElementById('ventana2').src = "cuentasbancarias-ventana02.php?tipoc=D&obj01=banco&obj02=nbanco&obj03=&obj04=cb&obj05=ter";
						break;
					case '2':
						document.getElementById('ventana2').src = "reversar-ingreso.php";
						break;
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
			<button type="button" onclick="location.href='teso-sinidentificar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='teso-buscasinidentificar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Duplicar pantalla</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path>
				</svg>
			</button>
			<button type="button" <?php if (@$_POST['oculto'] == 2) {
						echo "onClick='pdf()'";
					} ?> class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<?php
	$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
	$vigencia = $vigusu;
	$sesion = $_SESSION['cedulausu'];
	$_POST['vigencia'] = $vigencia;
	$sqlr = "SELECT valor_inicial,descripcion_valor FROM dominios WHERE nombre_dominio='INGRESOS_IDENTIFICAR'";
	$res = mysqli_query($linkbd, $sqlr);
	while ($row = ($res ? mysqli_fetch_row($res) : null)) {
		$_POST['codingreso'] = $row[0];
		$_POST['ningreso'] = $row[1];
	}
	if (@$_POST['oculto'] == '3') {
		unset($_POST['dcoding']);
		unset($_POST['dncoding']);
		unset($_POST['dvalores']);
		unset($_POST['concepto']);
		unset($_POST['totalc']);
		$_POST['idcomp'] = $consec = selconsecutivo('tesosinidentificar', 'id_recaudo');
		$fec = date("d/m/Y");
		$_POST['fecha'] = $fec;
		$_POST['valor'] = 0;
	}
	if (! @$_POST['oculto']) {
		$check1 = "checked";
		$_POST['tipomovimiento'] = '201';
		$fec = date("d/m/Y");
		$_POST['vigencia'] = $vigencia;
		$_POST['idcomp'] = $consec = selconsecutivo('tesosinidentificar', 'id_recaudo');
		$fec = date("d/m/Y");
		$_POST['fecha'] = $fec;
		$_POST['valor'] = 0;
	}
	switch (@$_POST['tabgroup1']) {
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
	<form name="form2" method="post" action="">
		<?php
		$sqlr = "SELECT T2.valor_final FROM usuarios AS T1,dominios AS T2 WHERE T1.cc_usu='$sesion' AND T2.nombre_dominio='PERMISO_MODIFICA_DOC' AND T2.valor_inicial=T1.cc_usu ";
		$resp = mysqli_query($linkbd, $sqlr);
		$fechaBloqueo = ($resp ? mysqli_fetch_row($resp) : null);
		echo "<input type='hidden' name='fechabloq' id='fechabloq' value='$fechaBloqueo[0]' />";
		if (@$_POST['bt'] == '1') //***** busca tercero
		{
			$nresul = buscatercero($_POST['tercero']);
			if ($nresul != '') {
				$_POST['ntercero'] = $nresul;
			} else {
				$_POST['bt'] = "";
				echo "
						<script>
							despliegamodalm('visible','2','Tercero Incorrecto o no Existe');
							document.form2.tercero.focus();
							document.getElementById('tercero').focus()
						</script>";
			}
		}
		if (@$_POST['bin'] == '1') //***** busca tercero
		{
			$nresul = buscaingresoPorIdentificar($_POST['codingreso']);
			if ($nresul != '') {
				$_POST['ningreso'] = $nresul;
			} else {
				$_POST['ningreso'] = "";
			}
		}
		?>
		<input type="hidden" name="tipomovimiento" id="tipomovimiento" value="<?php echo $_POST['tipomovimiento'] ?>">
		<input type="hidden" name="oculto" id="oculto" value="1">
		<?php
		if (@$_POST['tipomovimiento'] == '201') {
			$altudeta = '33%';
			echo "
				<table class='inicio' align='center'>
					<tr>
						<input type='hidden' name='vguardar' id='vguardar' value=''>
						<td  class='titulos' colspan='2'>Ingresos Sin Identificar</td>
						<td class='cerrar' style='width:7%' onClick=\"location.href='teso-principal.php'\">Cerrar</td>
					</tr>
					<tr>
						<td style='width:80%;'>
							<table>
								<tr>
									<td style='width:2.5cm;' class='tamano01'>N&uacute;mero Ingreso:</td>
									<td style='width:18%;'><input type='text' name='idcomp' id='idcomp' value='" . @$_POST['idcomp'] . "' onKeyUp=\"return tabular(event,this)\" style='width:100%;' readonly/></td>
									<td class='tamano01' style='width:2cm;'>Fecha:</td>
									<td style='width:10%;'><input type='text' name='fecha' id='fc_1198971545' title='DD/MM/YYYY' style='width:75%;' value='" . @$_POST['fecha'] . "' onKeyUp=\"return tabular(event,this)\" maxlength='10' onChange='' onKeyDown=\"mascara(this,'/',patron,true)\"/>&nbsp;<img src='imagenes/calendario04.png' class='icobut' onClick=\"displayCalendarFor('fc_1198971545');\" title='Calendario'/></td>
									<td class='tamano01'>Vigencia:</td>
									<td style='width:5%;'><input type='text' id='vigencia' name='vigencia' onKeyPress=\"javascript:return solonumeros(event)\" onKeyUp=\"return tabular(event,this)\" style='width:100%;' value='" . @$_POST['vigencia'] . "' onClick=\"document.getElementById('tipocta').focus(); document.getElementById('tipocta').select();\" readonly/></td>
									<td></td>
								</tr>
								<tr>
									<td class='tamano01'>Cuenta :</td>
									<td><input type='text' name='cb' id='cb' value='" . @$_POST['cb'] . "' class='colordobleclik' style='width:100%;' onDblClick=\"despliegamodal2('visible','1');\" title='Doble Click: Listado Cuentas Bancarias' readonly/></td>
									<td colspan='5'><input type='text' id='nbanco' name='nbanco' style='width:100%;' value='" . @$_POST['nbanco'] . "' readonly></td>
								</tr>
								<input type='hidden' name='banco' id='banco' value='" . @$_POST['banco'] . "'/>
								<input type='hidden' id='ter' name='ter' value='" . @$_POST['ter'] . "'/>
								<tr>
									<td  class='tamano01'>Concepto Recaudo:</td>
									<td colspan='6'><input type='text' name='concepto' value='" . @$_POST['concepto'] . "' style='width:100%;' onKeyUp=\"return tabular(event,this)\"/></td>
								</tr>
								<tr>
									<td class='tamano01'>NIT:</td>
									<td><input type='text' name='tercero' class='colordobleclik' value='" . @$_POST['tercero'] . "' onKeyUp=\"return tabular(event,this)\" onBlur=\"buscater(event)\" onDblClick=\"mypop=window.open('terceros-ventana.php?ti=1','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=700px,height=500px');mypop.focus();\" title='Doble Click: Listado Terceros' style='width:100%;'/></td>
									<td class='tamano01'>Contribuyente:</td>
									<td><input type='text' id='ntercero' name='ntercero' value='" . @$_POST['ntercero'] . "' style='width:100%;' onKeyUp=\"return tabular(event,this)\" readonly></td>
									<input type='hidden' value='0' name='bt'>
									<input type='hidden' name='ct' id='ct' value='" . @$_POST['ct'] . "'/>
									<td class='tamano01'>Ingreso:</td>
									<td><input type='text' name='codingreso' id='codingreso' value='" . @$_POST['codingreso'] . "' style='width:100%;' onKeyUp=\"return tabular(event,this)\" readonly/></td>
									<input type='hidden' value='0' name='bin'/>
									<td><input type='text' name='ningreso' id='ningreso' value=" . @$_POST['ningreso'] . " style='width:100%;' readonly></td> 
								</tr>
								<tr>
									<td class='tamano01' style='height:33px;'>Centro Costo:</td>
									<td>
										<select name='cc' onKeyUp=\"return tabular(event,this)\" style='width:100%;'>";
			$sqlr = "SELECT * FROM centrocosto WHERE estado='S'";
			$res = mysqli_query($linkbd, $sqlr);
			while ($row = ($res ? mysqli_fetch_row($res) : null)) {
				if ($row[0] == $_POST['cc']) {
					echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
				} else {
					echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
				}
			}
			echo "
										</select>
									</td>
									<td class='tamano01'>Valor:</td>
									<td><input type='text' id='valor' name='valor' value='" . @$_POST['valor'] . "' onKeyUp=\"return tabular(event,this)\"/></td>
									<td colspan='3' style='padding-top:3px'><em class='botonflecha' onClick=\"agregardetalle();\">Agregar</em></td>
									<input type='hidden' value='0' name='agregadet'/>
								</tr>
							</table>
						</td>
						<td colspan='2' style='width:20%; background:url(imagenes/siglasideal.png); background-repeat:no-repeat; background-position:left; background-size: 70% 100%;'></td>
						</td>
					</tr>
				</table>";
			if (@$_POST['bin'] == '1') //*** ingreso
			{
				$nresul = buscaingresoPorIdentificar($_POST['codingreso']);
				if ($nresul != '') {
					$_POST['ningreso'] = $nresul;
					echo "
						<script>
							document.getElementById('valor').focus();
							document.getElementById('valor').select();
						</script>";
				} else {
					$_POST['codingreso'] = "";
					echo
					"<script>
							alert('Codigo Ingresos Incorrecto)';
							document.form2.codingreso.focus();
						</script>";
				}
			}
		} else {
			$altudeta = '50%';
			echo "
				<table class='inicio' aling='center'>
					<tr>
						<td class='titulos'>Reversion de ingresos por identificar</td>
						<td class='cerrar' style='width:7%' onClick=\"location.href='teso-principal.php'\">Cerrar</td>
					</tr>
				</table>
				<table class='inicio' aling='center'>
					<tr>
						<td class='tamano01' style='width:10%'>N&uacute;mero Ingreso:<td>
						<td style='width:10%'><input type='text' name='numIngreso' id='numIngreso' value='" . @$_POST['numIngreso'] . "' style='width:100%' onDblClick=\"despliegamodal2('visible','2');\" title='Doble Click: Buscar Ingreso' readonly></td>
						<input type='hidden' name='banco' id='banco' value='" . @$_POST['banco'] . "'/>
						<input type='hidden' name='tercero' id='tercero' value='" . @$_POST['tercero'] . "'/>
						<td class='tamano01' style='width:10%;'>Fecha:</td>
						<td style='width:10%;'>
							<input type='text' name='fecha' value='" . @$_POST['fecha'] . "' maxlength='10' onKeyPress=\"javascript:return solonumeros(event)\" onKeyUp=\"return tabular(event,this)\" id='fc_1198971545' onChange='' onKeyDown=\"mascara(this,'/',patron,true)\" style='width:80%;' title='DD/MM/YYYY'/>&nbsp;<a onClick=\"displayCalendarFor('fc_1198971545');\" title='Calendario'><img src='imagenes/calendario04.png' style='width:20px;'/></a>
						</td>
						<td class='tamano01' style='width:10%;'>Descripcion: </td>
						<td style='width:60%;'><input type='text' name='descripcion' id='descripcion' style='width:80%;' value='" . @$_POST['descripcion'] . "'/></td>
					</tr>
					<tr>
						<td class='tamano01'>Concepto:<td>
						<td colspan='3'><input type='text' name='concepto' id='concepto' value='" . @$_POST['concepto'] . "' style='width:100%;' readonly/></td>
						<td class='tamano01'>Valor: </td>
						<td><input type='text' name='valorIngreso' id='valorIngreso' value='" . @$_POST['valorIngreso'] . "' readonly/></td>
					</tr>
				</table>";
			unset($_POST['dcoding']);
			unset($_POST['dncoding']);
			unset($_POST['dvalores']);
			$sqlr = "SELECT ingreso, valor FROM tesosinidentificar_det WHERE id_recaudo='" . @$_POST['numIngreso'] . "'";
			$res = mysqli_query($linkbd, $sqlr);
			while ($row = ($res ? mysqli_fetch_row($res) : null)) {
				$_POST['dcoding'][] = $row[0];
				$_POST['dncoding'][] = buscaingresoPorIdentificar($row[0]);
				$_POST['dvalores'][] = $row[1];
			}
		}
		?>
		<div class="subpantalla" style="height:<?php echo $altudeta; ?>">
			<table class="inicio">
				<tr>
					<td colspan="4" class="titulos">Detalle Ingresos Sin Identificar</td>
				</tr>
				<tr>
					<td class="titulos2">C&oacute;digo</td>
					<td class="titulos2">Ingreso</td>
					<td class="titulos2">Valor</td>
					<td class="titulos2">
						<img src="imagenes/del.png">
						<input type='hidden' name='elimina' id='elimina'>
					</td>
				</tr>
				<?php
				if (@$_POST['elimina'] != '') {
					$posi = $_POST['elimina'];
					unset($_POST['dcoding'][$posi]);
					unset($_POST['dncoding'][$posi]);
					unset($_POST['dvalores'][$posi]);
					$_POST['dcoding'] = is_array($_POST['dcoding']) ? array_values($_POST['dcoding']) : null;
					$_POST['dncoding'] = is_array($_POST['dncoding']) ? array_values($_POST['dncoding']) : null;
					$_POST['dvalores'] = is_array($_POST['dvalores']) ? array_values($_POST['dvalores']) : null;
				}
				if (@$_POST['agregadet'] == '1') {
					$_POST['dcoding'][] = $_POST['codingreso'];
					$_POST['dncoding'][] = $_POST['ningreso'];
					$_POST['dvalores'][] = $_POST['valor'];
					$_POST['agregadet'] = 0;
					echo "
								<script>
									document.form2.valor.value='';
									document.form2.valor.select();
									document.form2.valor.focus();
								</script>";
				}
				$_POST['totalc'] = 0;
				$iter = 'saludo1c';
				$iter2 = 'saludo2c';
				for ($x = 0; $x < count((array) @$_POST['dcoding']); $x++) {
					echo "
							<input type='hidden' name='dcoding[]' value='" . @$_POST['dcoding'][$x] . "'/>
							<input type='hidden' name='dncoding[]' value='" . @$_POST['dncoding'][$x] . "'/>
							<input type='hidden' name='dvalores[]' value='" . @$_POST['dvalores'][$x] . "'/>
							<tr class='$iter'>
								<td style='width:5%;'>" . @$_POST['dcoding'][$x] . "</td>
								<td style='width:70%;'>" . @$_POST['dncoding'][$x] . "</td>
								<td style='width:20%;'>" . @$_POST['dvalores'][$x] . "</td>
								<td style='width:2%;'><img src='imagenes/del.png' onclick='eliminar($x)' class='icoop'></td>
							</tr>";
					$_POST['totalc'] = \App\LegacyNumber::of($_POST['totalc']) + \App\LegacyNumber::of($_POST['dvalores'][$x]);
					$_POST['totalcf'] = number_format((float) ($_POST['totalc'] ?? 0), 2);
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
				}
				$resultado = convertir($_POST['totalc']);
				$_POST['letras'] = $resultado . " Pesos";
				echo "
							<tr class='$iter'>
								<td style='width:5%;'></td>
								<td class='saludo2' style='width:70%;'>Total</td>
								<td class='tamano01' style='width:20%;'>
									<input name='totalcf' type='text' style='width:100%;' value='" . @$_POST['totalcf'] . "' readonly>
									<input name='totalc' type='hidden' value='" . @$_POST['totalc'] . "' readonly>
								</td>
							</tr>
							<tr>
								<td class='tamano01' style='width:5%;'>Son:</td>
								<td style='width:70%;'>
									<input name='letras' type='text' value='" . @$_POST['letras'] . "' style='width:100%;' readonly>
								</td>
							</tr>";
				?>
			</table>
		</div>
		<?php
		if (@$_POST['oculto'] == '2') {
			if ($_POST['tipomovimiento'] == '201') {
				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
				$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
				$bloq = bloqueos($_SESSION['cedulausu'], $fechaf);
				if ($bloq >= 1) {
					$sqlr = "SELECT count(*) FROM tesosinidentificar WHERE id_recaudo='" . $_POST['idcomp'] . "'";
					$res = mysqli_query($linkbd, $sqlr);
					while ($r = ($res ? mysqli_fetch_row($res) : null)) {
						$numerorecaudos = $r[0];
					}
					if ($numerorecaudos == 0) {
						preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
						$fechaf = "$fecha[3]-$fecha[2]-$fecha[1]";
						//*********************CREACION DEL COMPROBANTE CONTABLE ***************************
						//***cabecera comprobante
						$idcomp = $consec = $_POST['idcomp'];
						echo "<input type='hidden' name='ncomp' value='$idcomp'>";
						/* The voucher (type 27) is written through VoucherStore, in one transaction with the collection: closed period, balance, unique number. */
						$voucherKey = new \Modules\Contabilidad\Comprobante\ComprobanteKey(27, (int) $consec);
						\Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::open($voucherKey, $fechaf, strtoupper((string) $_POST['concepto']));
						$draft = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::get($voucherKey);
						//******************* DETALLE DEL COMPROBANTE CONTABLE *********************
						for ($x = 0; $x < count((array) $_POST['dcoding']); $x++) {
							//***** BUSQUEDA INGRESO ********
							$sqlri = "SELECT * FROM tesoingresos_det WHERE codigo='" . $_POST['dcoding'][$x] . "' AND vigencia=(SELECT MAX(vigencia) FROM tesoingresos_det WHERE codigo = '" . $_POST['dcoding'][$x] . "')";
							$resi = mysqli_query($linkbd, $sqlri);
							while ($rowi = ($resi ? mysqli_fetch_row($resi) : null)) {
								//**** busqueda concepto contable*****
								$sqlrc = "SELECT * FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='$rowi[2]' AND tipo='C' AND fechainicial=(SELECT MAX(fechainicial) FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='$rowi[2]' AND tipo='C' AND fechainicial<='$fechaf')";
								$resc = mysqli_query($linkbd, $sqlrc);
								while ($rowc = ($resc ? mysqli_fetch_row($resc) : null)) {
									$porce = $rowi[5];
									if ($_POST['cc'] == $rowc[5]) {
										if ($rowc[6] == 'N') {
											$valorcred = \App\LegacyNumber::of($_POST['dvalores'][$x]) * ($porce / 100);
											$valordeb = 0;
											$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $rowc[4], (string) $_POST['tercero'], (string) $_POST['cc'], "Ingreso por Identificar " . strtoupper($_POST['dncoding'][$x]), (float) $valordeb, (float) $valorcred));
											$valordeb = \App\LegacyNumber::of($_POST['dvalores'][$x]) * ($porce / 100);
											$valorcred = 0;
											$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $_POST['banco'], (string) $_POST['tercero'], (string) $_POST['cc'], "Ingreso por Identificar " . strtoupper($_POST['dncoding'][$x]), (float) $valordeb, (float) $valorcred));
											$vi = \App\LegacyNumber::of($_POST['dvalores'][$x]) * ($porce / 100);
										}
									}
								}
							}
						}
						$voucherError = null;
						$linkbd->begin_transaction();
						$resultado = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::saveForUser($voucherKey, $linkbd, (string) $_SESSION['cedulausu']);
						if (!$resultado['status']) {
							$linkbd->rollback();
							$voucherError = $resultado['msg'];
						} else {
						//************ insercion de cabecera recaudos ************
						$sqlr = "INSERT INTO tesosinidentificar (id_recaudo,idcomp,fecha,vigencia,banco,ncuentaban, concepto,tercero,cc,valortotal,estado,tipo_mov,usuario) VALUES ($idcomp,'','$fechaf', '" . $_POST["vigencia"] . "','" . $_POST['ter'] . "','" . $_POST['cb'] . "','" . strtoupper($_POST['concepto']) . "','" . $_POST['tercero'] . "','" . $_POST['cc'] . "','" . $_POST['totalc'] . "','S','" . $_POST['tipomovimiento'] . "','" . $_SESSION['usuario'] . "')";
						mysqli_query($linkbd, $sqlr);
						//************** insercion de consignaciones **************
						for ($x = 0; $x < count((array) $_POST['dcoding']); $x++) {
							$sqlr = "INSERT INTO tesosinidentificar_det (id_recaudo,ingreso,valor,estado,tipo_mov) VALUES ($idcomp,'" . $_POST['dcoding'][$x] . "'," . $_POST['dvalores'][$x] . ",'S', '" . $_POST['tipomovimiento'] . "')";
							if (!mysqli_query($linkbd, $sqlr)) {
								echo "<table >
												<tr>
													<td class='tamano01'><center><font color=blue><img src='imagenes/alert.png'> Manejador de Errores de la Clase BD<br><	font size=1></font></font><br><p align=center>No se pudo ejecutar la petición: <br><font color=red><b>$sqlr</b></font></p>";
								echo "Ocurrió el siguiente problema:<br>";
								echo "<pre>";
								echo "</pre></center></td></tr></table>";
							} else {
								$sqlri = "SELECT * FROM tesoingresos_det WHERE codigo='" . $_POST['dcoding'][$x] . "' AND vigencia=(SELECT MAX(vigencia) FROM tesoingresos_det WHERE codigo = '" . $_POST['dcoding'][$x] . "')";
								$resi = mysqli_query($linkbd, $sqlri);
								while ($rowi = ($resi ? mysqli_fetch_row($resi) : null)) {
									$porce = $rowi[5];
									$vi = \App\LegacyNumber::of($_POST['dvalores'][$x]) * ($porce / 100);
								}
								echo "<table  class='inicio'><tr><td class='tamano01'><center>Se ha almacenado el Ingreso por Identificar con Exito <img src='imagenes/confirm.png'></center></td></tr></table>
										<script>
											document.form2.numero.value='';
											document.form2.valor.value=0;
										</script>";
							}
						}
						$linkbd->commit();
						}
					} else {
						echo "<table class='inicio'><tr><td class='tamano01'><center>Ya Existe un Recibo con este numero <img src='imagenes/alert.png'></center></td></tr></table>";
					}
					if (isset($voucherError)) {
						echo "<script>despliegamodalm('visible','2'," . json_encode($voucherError, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . ");</script>";
					} else {
					echo "<script>despliegamodalm('visible','1','Se ha almacenado el Ingreso por identificar con Exito');</script>";
					}
				} else {
					echo "<script>despliegamodalm('visible','2','No Tiene los Permisos para Modificar este Documento');</script>";
				}
			} else {
				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
				$fechaf = "$fecha[3]-$fecha[2]-$fecha[1]";
				$vigenciaReversion = $fecha[3];
				$consec = $_POST['numIngreso'];
				$sqlr = "UPDATE comrpobante_cab SET estado=0 WHERE numerotipo='$consec' AND tipo_comp='27'";
				mysqli_query($linkbd, $sqlr);
				/* The reversal is written through VoucherStore as its own voucher, type 27 + 2000 with the collection's number (it was a type 27 header with estado '2'). */
				$voucherKey = (new \Modules\Contabilidad\Comprobante\ComprobanteKey(27, (int) $consec))->reversal();
				\Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::open($voucherKey, $fechaf, strtoupper((string) $_POST['descripcion']));
				$draft = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::get($voucherKey);
				for ($x = 0; $x < count((array) $_POST['dcoding']); $x++) {
					//***** BUSQUEDA INGRESO ********
					$sqlri = "SELECT * FROM tesoingresos_det WHERE codigo='" . $_POST['dcoding'][$x] . "' AND vigencia=(SELECT MAX(vigencia) FROM tesoingresos_det WHERE codigo = '" . $_POST['dcoding'][$x] . "')";
					$resi = mysqli_query($linkbd, $sqlri);
					while ($rowi = ($resi ? mysqli_fetch_row($resi) : null)) {
						//**** busqueda concepto contable*****
						$sqlrc = "SELECT * FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='$rowi[2]' AND tipo='C' AND fechainicial=(SELECT MAX(fechainicial) FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='$rowi[2]' AND tipo='C' AND fechainicial<='$fechaf')";
						$resc = mysqli_query($linkbd, $sqlrc);
						while ($rowc = ($resc ? mysqli_fetch_row($resc) : null)) {
							$porce = $rowi[5];
							if ($rowc[6] == 'N') {
								$valorcred = \App\LegacyNumber::of($_POST['dvalores'][$x]) * ($porce / 100);
								$valordeb = 0;
								$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $rowc[4], (string) $_POST['tercero'], (string) $_POST['cc'], "Reversion de Ingreso por Identificar " . strtoupper($_POST['dncoding'][$x]), (float) $valorcred, (float) $valordeb));
								$valordeb = \App\LegacyNumber::of($_POST['dvalores'][$x]) * ($porce / 100);
								$valorcred = 0;
								$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $_POST['banco'], (string) $_POST['tercero'], (string) $_POST['cc'], "Reversion de Ingreso por Identificar " . strtoupper($_POST['dncoding'][$x]), (float) $valorcred, (float) $valordeb));
								$vi = \App\LegacyNumber::of($_POST['dvalores'][$x]) * ($porce / 100);
							}
						}
					}
				}
				$linkbd->begin_transaction();
				$resultado = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::saveForUser($voucherKey, $linkbd, (string) $_SESSION['cedulausu']);
				if (!$resultado['status']) {
					$linkbd->rollback();
					echo "<script>despliegamodalm('visible','2'," . json_encode($resultado['msg'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . ");</script>";
				} else {
				$sqlr = "UPDATE tesosinidentificar SET estado='R' WHERE id_recaudo='$consec'";
				mysqli_query($linkbd, $sqlr);
				$sqlr = "insert into tesosinidentificar (id_recaudo,idcomp,fecha,vigencia,banco,ncuentaban,concepto,tercero,cc,valortotal,estado,tipo_mov,usuario) values($consec,'','$fechaf','" . $_POST["vigencia"] . "','$_POST[ter]','$_POST[cb]','" . strtoupper($_POST['descripcion']) . "','" . $_POST['tercero'] . "','" . $_POST['cc'] . "','" . $_POST['totalc'] . "','R','" . $_POST['tipomovimiento'] . "','" . $_SESSION['usuario'] . "')";
				mysqli_query($linkbd, $sqlr);
				//************** insercion de consignaciones **************
				for ($x = 0; $x < count((array) $_POST['dcoding']); $x++) {
					$sqlr = "UPDATE tesosinidentificar_det SET estado='R' WHERE id_recaudo='$consec'";
					mysqli_query($linkbd, $sqlr);
					$sqlr = "insert into tesosinidentificar_det (id_recaudo,ingreso,valor,estado,tipo_mov) values($consec,'" . $_POST['dcoding'][$x] . "'," . $_POST['dvalores'][$x] . ",'R','$_POST[tipomovimiento]')";
					if (!mysqli_query($linkbd, $sqlr)) {
						echo "<table >
										<tr>
											<td class='tamano01'><center><font color=blue><img src='imagenes/alert.png'> Manejador de Errores de la Clase BD<br><	font size=1></font></font><br><p align=center>No se pudo ejecutar la petición: <br><font color=red><b>$sqlr</b></font></p>";
						echo "Ocurrió el siguiente problema:<br>";
						echo "<pre>";
						echo "</pre></center></td></tr></table>";
					} else {
						$sqlri = "Select * from tesoingresos_det where codigo='" . $_POST['dcoding'][$x] . "' and vigencia=(SELECT MAX(vigencia) FROM tesoingresos_det WHERE codigo = '" . $_POST['dcoding'][$x] . "')";
						$resi = mysqli_query($linkbd, $sqlri);
						while ($rowi = ($resi ? mysqli_fetch_row($resi) : null)) {
							$porce = $rowi[5];
							$vi = \App\LegacyNumber::of($_POST['dvalores'][$x]) * ($porce / 100);
						}
						echo "<table  class='inicio'><tr><td class='tamano01'><center>Se ha almacenado el Ingreso por Identificar con Exito <img src='imagenes/confirm.png'></center></td></tr></table>
								<script>
									document.form2.numero.value='';
									document.form2.valor.value=0;
								</script>";
					}
				}
				$linkbd->commit();
				echo "<script>despliegamodalm('visible','1','Se ha reversado el Ingreso por identificar con Exito');</script>";
				}
			}
		}
		?>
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
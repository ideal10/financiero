<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
require "funcionesnomima.inc";
sesion();
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-type" content="text/html; charset=utf8" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 - Gestion humana</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function buscater(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bt.value = '1';
				document.form2.submit();
			}
		}

		function guardar() {
			if (document.getElementById('idliq').value != '-1' && document.getElementById('rp').value != '-1' && document.getElementById('ntercero').value != '') {
				despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1')
			} else {
				despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
			}
		}

		function validar(formulario) {
			document.form2.cperiodo.value = '2';
			document.form2.action = "hum-liquidarnominaaprobar.php";
			document.form2.submit();
		}

		function marcar(indice, posicion) {
			vvigencias = document.getElementsByName('empleados[]');
			vtabla = document.getElementById('fila' + indice);
			clase = vtabla.className;
			if (vvigencias.item(posicion).checked) {
				vtabla.style.backgroundColor = '#4b9f77';
			} else {
				e = vvigencias.item(posicion).value;
				document.getElementById('fila' + e).style.backgroundColor = '#ffffff';
			}
			sumarconc();
		}

		function excell() {
			document.form2.action = "hum-liquidarnominaexcel.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function pdf() {
			document.form2.action = "pdfpeticionrp2.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function despliegamodal2(_valor) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				document.getElementById('ventana2').src = "tercerosgral-ventana01.php?objeto=tercero&nobjeto=ntercero&nfoco=";
			}
		}

		function despliegamodalm(_valor, _tip, mensa, pregunta) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
				if (document.getElementById('valfocus').value == "1") {
					document.getElementById('valfocus').value = '0';
					document.getElementById('ntercero').value = '';
					document.getElementById('bt').value = '0';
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

		function funcionmensaje() {
			document.location.href = "";
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.form2.oculto.value = "2";
					document.form2.submit();
					break;
				case "2":
					despliegamodalm("hidden");
					mypop = window.open('cont-terceros.php', '', '');
					break;
			}
		}

		function cambiovigencia($fecha) {
			var fechat = document.getElementById("fc_1198971545").value.split('/');
			document.getElementById("vigencia").value = fechat[2];
			document.form2.submit();
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'hum']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'hum']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='hum-liquidarnominaaprobar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='hum-buscanominasaprobadas.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('hum-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="pdf()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
			<button type="button" onClick='excell()' class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='hum-menunomina.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
		if ($_POST['oculto'] == "") {
			$_POST['vigencia'] = date('Y');
			$_POST['tabgroup1'] = 1;
			$_POST['idcomp'] = selconsecutivo('humnomina_aprobado', 'id_aprob');
			$_POST['fecha'] = date("d/m/Y");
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
				break;
		}
		$pf[] = [];
		$pfcp = [];
		?>
		<div class="tabscontra" style="height:74.5%; width:99.6%">
			<div class="tab">
				<input type="radio" id="tab-1" name="tabgroup1" value="1" <?php echo @$check1; ?>>
				<label for="tab-1">Liquidaciones</label>
				<div class="content" style="overflow-y:hidden">
					<input type="hidden" name="vigencia" id="vigencia" value="<?php echo @$_POST['vigencia'] ?>" style="width:100%" readonly>
					<table class="inicio">
						<tr>
							<td class="titulos" colspan="10">:: Buscar liquidaciones</td>
							<td class="cerrar" style="width:7%" onClick="location.href='hum-principal.php'">Cerrar</td>
						</tr>
						<tr>
							<td class="saludo1" style="width:3cm">No Aprobaci&oacute;n:</td>
							<td style="width:12%;"><input type="text" name="idcomp" value="<?php echo @$_POST['idcomp'] ?>" style="width:100%" readonly></td>
							<td class="saludo1" style="width:3cm">No Liquidaci&oacute;n:</td>
							<td style="width:10%;">
								<select name="idliq" id="idliq" onChange="document.form2.submit();" style="width:100%;">
									<option value="-1">Sel ...</option>
									<?php
									$sqlr = "SELECT TB1.*,TB2.cdp,TB2.rp FROM humnomina TB1, hum_nom_cdp_rp TB2 WHERE TB1.estado='S' AND TB1.id_nom=TB2.nomina AND TB2.vigencia='" . $_POST['vigencia'] . "'";
									$resp = mysqli_query($linkbd, $sqlr);
									while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
										if ($_POST['idliq'] == $row[0]) {
											echo "<option value='$row[0]' SELECTED>$row[0]</option>";
											$_POST['tperiodo'] = $row[2];
											$_POST['periodo'] = $row[3];
											$_POST['cc'] = $row[6];
											$_POST['diasperiodo'] = $row[4];
											if ($row[10] != '0') {
												$_POST['rp'] = $row[10];
											} else {
												$_POST['rp'] = '';
												$_POST['descrp'] = "RP Sin Asignar";
											}
											if ($row[9] == '0') {
												$_POST['cdp'] = "CDP Sin Asignar";
											}
										} else {
											echo "<option value='$row[0]'>$row[0]</option>";
										}
									}
									?>
								</select>
							</td>
							<td class="saludo1" style="width:3cm;">Fecha: </td>
							<td style="width:10%;"><input id="fc_1198971545" name="fecha" type="text" value="<?php echo @$_POST['fecha'] ?>" maxlength="10" title="DD/MM/YYYY" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" style="width:100%;" onChange="cambiovigencia();" class="colordobleclik" onDblClick="displayCalendarFor('fc_1198971545');" autocomplete="off"></td>
							<td colspan="3"></td>
						</tr>
						<tr>
							<td class="saludo1">RP:</td>
							<td>
								<select name="rp" id="rp" onChange="validar()" style="width:100%">
									<option value="-1">Sel ...</option>
									<?php
									$sqlr = "SELECT DISTINCT TB1.rp,TB2.valor,TB2.idcdp,TB1.vigencia,TB3.objeto FROM hum_nom_cdp_rp TB1 INNER JOIN ccpetrp TB2 ON TB1.rp=TB2.consvigencia AND TB1.estado='S' AND TB1.vigencia='" . $_POST['vigencia'] . "' AND TB2.vigencia='" . $_POST['vigencia'] . "' INNER JOIN ccpetcdp TB3 ON TB3.consvigencia=TB2.idcdp AND TB3.vigencia='" . $_POST['vigencia'] . "'";
									$resp = mysqli_query($linkbd, $sqlr);
									while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
										if ($_POST['rp'] == $row[0]) {
											echo "<option value='$row[0]' SELECTED>$row[0]</option>";
											$_POST['rp'] = $row[0];
											$_POST['valorp'] = $row[1];
											$_POST['hvalorp'] = $row[1];
											$_POST['cdp'] = $row[2];
											$desglo = explode(" - ", $row[4]);
											$_POST['descrp'] = $row[4];
										}
									}
									?>
								</select>
							</td>
							<td colspan="3"><input type="text" name="descrp" id="descrp" value="<?php echo @$_POST['descrp']; ?>" style="width:100%" readonly /></td>
							<td>
								<input type="hidden" name="hvalorp" id="hvalorp" value="<?php echo @$_POST['hvalorp'] ?>" />
								<input type="text" name="valorp" id="valorp" style="width:100%;" value="<?php echo @number_format((float) ($_POST['valorp'] ?? 0), 2) ?>" readonly />
							</td>
							<td class="saludo1" style="width:3cm">CDP:</td>
							<td style="width:10%">
								<input type="text" id="cdp" name="cdp" value="<?php echo @$_POST['cdp'] ?>" style="width:100%;" readonly>
							</td>
							<td></td>
						</tr>
						<tr>
							<td class="saludo1">Tercero:</td>
							<td>
								<input type="text" id="tercero" name="tercero" onKeyUp="return tabular(event,this)" onBlur="buscater(event)" value="<?php echo @$_POST['tercero'] ?>" style="width:80%" />
								<input type="hidden" value="0" name="bt" id="bt">&nbsp;<img class="icobut" src="imagenes/find02.png" title="Listado Terceros" onClick="despliegamodal2('visible');" />
							</td>
							<td colspan="6"><input type="text" id="ntercero" name="ntercero" style="width:100%;" value="<?php echo @$_POST['ntercero'] ?>" readonly></td>
							<td></td>
						</tr>
					</table>
					<input type="hidden" id="periodo" name="periodo" value="<?php echo @$_POST['periodo'] ?>" />
					<input type="hidden" name="cperiodo" id="cperiodo" value="">
				</div>
			</div>
			<div class="tab">
				<input type="radio" id="tab-2" name="tabgroup1" value="2" <?php echo @$check2; ?>>
				<label for="tab-2">Empleados</label>
				<div class="content">
					<?php
					$crit1 = " ";
					$crit2 = " ";
					echo "
							<table class='inicio' align='center' width='99%'>
								<tr><td colspan='19' class='titulos'>.: Resultados b&uacute;squeda: " . @$ntr . " Empleados</td></tr>
								<tr class='titulos2'>
									<th></th>
									<th width='1%'>Vac<input type='checkbox' name='todos' value=''  onClick='' " . @$chk . "></th>
									<th>TIPO</th>
									<th>EMPLEADO</th>
									<th width='2%'>DOCUMENTO</th>
									<th>SAL BAS</th>
									<th>DIAS LIQ</th>
									<th>DEVENGADO</th>
									<th>AUX ALIM</th>
									<th>AUX TRAN</th>
									<th>HORAS EXTRAS</th>
									<th>TOT DEV</th>
									<th>SALUD</th>
									<th>PENSION</th>
									<th>F SOLIDA</th>
									<th>RETE FTE</th>
									<th>OTRAS DEDUC</th>
									<th>TOT DEDUC</th>
									<th>NETO PAG</th>
								</tr>";
					$iter = "zebra1";
					$iter2 = "zebra2";
					$con = 0;
					$sqlr = "SELECT * FROM humnomina_det WHERE id_nom='" . @$_POST['idliq'] . "'";
					$resp = mysqli_query($linkbd, $sqlr);
					while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
						$_POST['ccemp'][$con] = $row[1];
						$_POST['nomemp'][$con] = buscatercero($row[1]);
						$salario = $row[2];
						$_POST['diast'][$con] = $row[3];
						$deven = $row[4];
						$auxalimtot = $row[6];
						$auxtratot = $row[7];
						$primanavi = $row[33];
						$ibc = $row[5];
						$horaextra = $row[8];
						$totdev = $row[9];
						$arpemp = $row[9];
						$rsalud = $row[10];
						$rsaludemp = $row[11];
						$valsaludtot = $row[10] + $row[11];
						$rpension = $row[12];
						$rpensionemp = $row[13];
						$fondosol = $row[14];
						$valpensiontot = $row[12] + $row[13] + $row[14];
						$otrasrete = $row[16];
						$totalretenciones = $row[17];
						$totalneto = $row[18];
						$tipopago = $row[36];
						$chk = '';
						if ($row[20] == 'S') {
							$chk = 'checked';
						}
						echo "
								<input type='hidden' name='tippago[]' value='" . @$tipopago . "'/>
								<input type='hidden' name='nomemp[]' value='" . @$_POST['nomemp'][$con] . "'/>
								<input type='hidden' name='ccemp[]' value='" . @$_POST['ccemp'][$con] . "'/>
								<input type='hidden' name='centrocosto[]' value='" . @$row[31] . "'/>
								<input type='hidden' name='salbas[]' value='" . @$salario . "'/>
								<input type='hidden' name='diast[]' value='" . @$_POST['diast'][$con] . "'/>
								<input type='hidden' name='devengado[]' value='" . @$deven . "'/>
								<input type='hidden' name='ealim[]' value='" . @$auxalimtot . "'/>
								<input type='hidden' name='etrans[]' value='" . @$auxtratot . "'>
								<input type='hidden' name='horaextra[]' value='" . @$horaextra . "'/>
								<input type='hidden' name='totaldev[]' value='" . @$totdev . "'/>
								<input type='hidden' name='ibc[]' value='" . @$ibc . "'/>
								<input type='hidden' name='arpemp[]' value='" . @$varp . "'/>
								<input type='hidden' name='saludrete[]' value='" . @$rsalud . "'/>
								<input type='hidden' name='saludemprete[]' value='" . @$rsaludemp . "'/>
								<input type='hidden' name='totsaludrete[]' value='" . @$valsaludtot . "'/>
								<input type='hidden' name='pensionrete[]' value='" . @$rpension . "'/>
								<input type='hidden' name='pensionemprete[]' value='" . @$rpensionemp . "'/>
								<input type='hidden' name='totpensionrete[]' value='" . @$valpensiontot . "'/>
								<input type='hidden' name='fondosols[]' value='" . @$fondosol . "'/>
								<input type='hidden' name='otrasretenciones[]' value='" . @$otrasrete . "'/>
								<input type='hidden' name='totalrete[]' value='" . @$totalretenciones . "'/>
								<input type='hidden' name='netopagof[]' value='" . number_format((float) @$totalneto, 0) . "'/>
								<input type='hidden' name='netopago[]' value='" . @$totalneto . "'>
								<tr id='fila$row[1]' class='$iter' " . @$style . ">
									<td>$con</td>
									<td><input type='checkbox' name='empleados[]' value='" . $_POST['ccemp'][$con] . "' onClick='marcar(" . @$_POST['empleados'][$con] . ",$con);' $chk disabled><input name='vacacion' type='hidden' value='$row[20]'></td>
									<td>$tipopago</td>
									<td>" . $_POST['nomemp'][$con] . "&nbsp;</td>
									<td>&nbsp;" . $_POST['ccemp'][$con] . "&nbsp;</td>
									<td style='text-align:right;'>$" . number_format((float) @$salario) . "</td>
									<td style='text-align:right;'>" . @$_POST['diast'][$con] . "</td>
									<td style='text-align:right;'>$" . number_format((float) @$deven) . "</td>
									<td style='text-align:right;'>$" . number_format((float) @$auxalimtot) . "</td>
									<td style='text-align:right;'>$" . number_format((float) @$auxtratot) . "</td>
									<td style='text-align:right;'>$" . number_format((float) @$horaextra) . "</td>
									<td style='text-align:right;'>$" . number_format((float) @$totdev) . "</td>
									<td style='text-align:right;'>$" . number_format((float) @$rsalud) . "</td>
									<td style='text-align:right;'>$" . number_format((float) @$rpension) . "</td>
									<td style='text-align:right;'>$" . number_format((float) @$fondosol) . "</td>
									<td style='text-align:right;'>$" . number_format((float) @$row2[2]) . "</td>
									<td style='text-align:right;'>$" . number_format((float) @$otrasrete) . "</td>
									<td style='text-align:right;'>$" . number_format((float) @$totalretenciones) . "</td>
									<td style='text-align:right;'>$" . number_format((float) @$totalneto, 0) . "</td>
								</tr>";
						@$_POST['totsaludtot'] += $valsaludtot;
						@$_POST['totpenstot'] += $valpensiontot;
						@$_POST['totaldevini'] += $deven;
						@$_POST['totalauxalim'] += $auxalimtot;
						@$_POST['totalauxtra'] += $auxtratot;
						@$_POST['totaldevtot'] += $totdev;
						@$_POST['totalsalud'] += $rsalud;
						@$_POST['totalpension'] += $rpension;
						@$_POST['totalfondosolida'] += $fondosol;
						@$_POST['totalotrasreducciones'] += $otrasrete;
						@$_POST['totaldeductot'] += $totalretenciones;
						@$_POST['totalnetopago'] += $totalneto;
						$con += 1;
						$aux = $iter;
						$iter = $iter2;
						$iter2 = $aux;
					}
					echo "
								<input type='hidden' name='totaldevini' value='" . @$_POST['totaldevini'] . "'>
								<input type='hidden' name='totalauxalim' value='" . @$_POST['totalauxalim'] . "'>
								<input type='hidden' name='totalauxtra' value='" . @$_POST['totalauxtra'] . "'>
								<input type='hidden' name='totalhorex' value='" . @$_POST['totalhorex'] . "'>
								<input type='hidden' name='totaldevtot' value='" . @$_POST['totaldevtot'] . "'>
								<input type='hidden' name='totalsalud' value='" . @$_POST['totalsalud'] . "'>
								<input type='hidden' name='totalpension' value='" . @$_POST['totalpension'] . "'>
								<input type='hidden' name='totalfondosolida' value='" . @$_POST['totalfondosolida'] . "'>
								<input type='hidden' name='totalotrasreducciones' value='" . @$_POST['totalotrasreducciones'] . "'>
								<input type='hidden' name='totalotrasreducciones' value='" . @$_POST['totalotrasreducciones'] . "'>
								<input type='hidden' name='totaldeductot' value='" . @$_POST['totaldeductot'] . "'>
								<input type='hidden' name='totalnetopago' value='" . @$_POST['totalnetopago'] . "'>
								<tr class='$iter'>
									<td colspan='5'></td>
									<td>" . @number_format((float) ($_POST['totaldevini'] ?? 0), 2) . "</td>
									<td>" . @number_format((float) ($_POST['totalauxalim'] ?? 0), 2) . "</td>
									<td>" . @number_format((float) ($_POST['totalauxtra'] ?? 0), 2) . "</td>
									<td> " . @number_format((float) ($_POST['totalhorex'] ?? 0), 2) . "</td>
									<td></td>
									<td>" . @number_format((float) ($_POST['totaldevtot'] ?? 0), 2) . "</td>
									<td> " . @number_format((float) ($_POST['totalsalud'] ?? 0), 2) . "</td>
									<td> " . @number_format((float) ($_POST['totalpension'] ?? 0), 2) . "</td>
									<td> " . @number_format((float) ($_POST['totalfondosolida'] ?? 0), 2) . "</td>
									<td></td>
									<td>" . @number_format((float) ($_POST['totalotrasreducciones'] ?? 0), 2) . "</td>
									<td>" . @number_format((float) ($_POST['totaldeductot'] ?? 0), 2) . "</td>
									<td>" . @number_format((float) ($_POST['totalnetopago'] ?? 0), 2) . "</td>
								</tr>";
					echo "</table>";
					?>
				</div>
			</div>
			<div class="tab">
				<input type="radio" id="tab-3" name="tabgroup1" value="3" <?php echo @$check3; ?>>
				<label for="tab-3">Aportes</label>
				<div class="content" style="overflow-x:hidden">
					<table class="inicio">
						<tr>
							<td class="titulos" style="width:8%">C&oacute;digo</td>
							<td class="titulos" style="width:20%">Aportes parafiscales</td>
							<td class="titulos" style="width:8%">Porcentaje</td>
							<td class="titulos" style="width:10%">Valor</td>
							<td class="titulos">Descripci&oacute;n</td>
						</tr>
						<?php
						$sqlr = "SELECT id_parafiscal, porcentaje, SUM(valor) FROM humnomina_parafiscales WHERE id_nom='" . $_POST['idcomp'] . "' GROUP BY id_parafiscal";
						$resp2 = mysqli_query($linkbd, $sqlr);
						$iter = "zebra1";
						$iter2 = "zebra2";
						while ($row2 = $resp2 instanceof \mysqli_result ? mysqli_fetch_row($resp2) : null) {
							$sqlrtipo = "SELECT tipo, nombre FROM humparafiscales WHERE codigo='$row2[0]'";
							$resptipo = mysqli_query($linkbd, $sqlrtipo);
							$rowtipo = $resptipo instanceof \mysqli_result ? mysqli_fetch_row($resptipo) : null;
							echo "
									<tr class='$iter'>
										<input type='hidden' name='codpara[]' value='$row2[0]'/>
										<input type='hidden' name='codnpara[]' value='$rowtipo[1]'/>
										<input type='hidden' name='porpara[]' value='$row2[1]'/>
										<input type='hidden' name='valpara[]' value='$row2[2]'/>
										<input type='hidden' name='tipopara[]' value='$rowtipo[0]'/>
										<td>$row2[0]</td>
										<td>$rowtipo[1]</td>
										<td style='text-align:right;'>$row2[1] %</td>
										<td style='text-align:right;'>$ $row2[2]&nbsp;</td>";
							if ($rowtipo[0] == "A") {
								echo "<td>&nbsp;APORTES EMPRESA</td>";
							} else {
								echo "<td>&nbsp;APORTE EMPLEADOS</td>";
							}
							echo "</tr>";
							$aux = $iter;
							$iter = $iter2;
							$iter2 = $aux;
						}
						echo "
								<tr>
									<td></td>
									<td colspan='2' style='text-align:right;'>TOTAL SALUD: </td>
									<td class='saludo3' style='text-align:right;'>$ " . number_format((float) @array_sum($listasaludtotal), 2) . "</td>
									<td></td>
								</tr>
								<tr '>
									<td></td>
									<td colspan='2' style='text-align:right;'>TOTAL PENSION: </td>
									<td class='saludo3' style='text-align:right;'>" . number_format((float) @array_sum($listapensiontotal), 2) . "</td>
								</tr>";
						?>
					</table>
					<table class="inicio">
						<tr>
							<td class="titulos">Cuenta presupuestal</td>
							<td class="titulos">Nombre cuenta presupuestal</td>
							<td class="titulos">Valor</td>
						</tr>
						<?php
						$totalrubro = 0;
						$sqlr = "SELECT * FROM humnom_presupuestal WHERE id_nom='" . @$_POST['idliq'] . "'";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($rp = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							$k = $rp[1];
							$ncta = existecuentain($k);
							$valrubros = $rp[2];
							$ncta = existecuentain($k);
							echo "
									<tr class='$iter'>
										<td ><input type='hidden' name='rubrosp[]' value='$k'>$k</td>
										<td><input type='hidden' name='nrubrosp[]' value='" . strtoupper($ncta) . "'>" . strtoupper($ncta) . "</td>
										<td align='right'><input type='hidden' name='vrubrosp[]' value='$valrubros'>" . number_format((float) ($valrubros ?? 0), 2) . "</td>
									</tr>";
							$totalrubro += $valrubros;
							$aux = $iter;
							$iter = $iter2;
							$iter2 = $aux;
						}
						?>
						<tr class='saludo3'>
							<td></td>
							<td>Total:</td>
							<td align='right'><?php echo number_format((float) ($totalrubro ?? 0), 2) ?></td>
						</tr>
					</table>
				</div>
			</div>
		</div>
		<input type="hidden" name="oculto" id="oculto" value="1" />
		<?php
		if (@$_POST['bt'] == '1') {
			$nresul = buscatercero($_POST['tercero']);
			if ($nresul != '') {
				echo "
						<script>
							document.getElementById('ntercero').value='$nresul';
							document.getElementById('cuenta').focus();
							document.getElementById('cuenta').select();
						</script>";
			} else {
				echo "
						<script>
							document.getElementById('valfocus').value='1';
							despliegamodalm('visible','4','Tercero incorrecto o no existe, ¿Desea agregar un tercero?','2');
						</script>";
			}
		}
		if (@$_POST['oculto'] == "2") {
			preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
			$fechaf = "$fecha[3]-$fecha[2]-$fecha[1]";
			$fechamax = "$fecha[3]$fecha[2]$fecha[1]";
			$vigencia = $fecha[3];
			$bloq = bloqueos($_SESSION['cedulausu'], $fechaf);
			if ($bloq >= 1) {
				$sqlblfecha = "SELECT fecha FROM humnomina_aprobado WHERE tipo_mov = '201' AND estado = 'S' ORDER BY id_aprob DESC LIMIT 1";
				$resblfecha = mysqli_query($linkbd, $sqlblfecha);
				$rowblfecha = $resblfecha instanceof \mysqli_result ? mysqli_fetch_row($resblfecha) : null;
				$fechamin = date('Ymd', strtotime($rowblfecha[0]));
				if ((int)$fechamax >= (int)$fechamin) {
					$vigenomina = $_POST['vigencia'];
					$mesnnomina = $_POST['periodo'];
					$meslnomina = mesletras($_POST['periodo']);
					$id = $_POST['idliq'];
					$idcomp = selconsecutivo('humnomina_aprobado', 'id_aprob');
					/* The approval and its voucher (type 4, through VoucherStore) are written in one transaction. */
					$linkbd->begin_transaction();
					$sqlr = "INSERT INTO humnomina_aprobado (id_aprob,id_nom,fecha,id_rp,persoaprobo,estado) VALUES ('$idcomp','$id','$fechaf','" . $_POST['rp'] . "','" . $_SESSION['usuario'] . "','S')";
					if (!mysqli_query($linkbd, $sqlr)) {
						$linkbd->rollback();
						echo "<script>despliegamodalm('visible','2','No se pudo aprobrar la nomina');</script>";
					} else {
						$sqlr = "UPDATE humnomina SET estado='P' WHERE id_nom='$id'";
						mysqli_query($linkbd, $sqlr);
						$sqlr = "UPDATE humnom_presupuestal SET estado='P' WHERE id_nom='$id'";
						mysqli_query($linkbd, $sqlr);
						$sqlr = "UPDATE humnominaretenemp SET estado = 'A' WHERE id_nom='$id'";
						mysqli_query($linkbd, $sqlr);
						$sqlr = "SELECT cajas,icbf,sena,esap,iti FROM admfiscales WHERE vigencia = '$vigenomina'";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							$cajacomp = $row[0];
							$icbf = $row[1];
							$sena = $row[2];
							$esap = $row[3];
							$iti = $row[4];
						}
						$sqlr = "SELECT cajacompensacion,icbf,sena,iti,esap,arp,salud_empleador,salud_empleado,pension_empleador, pension_empleado FROM humparametrosliquida";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							$pcajacomp = $row[0];
							$picbf = $row[1];
							$psena = $row[2];
							$piti = $row[3];
							$pesap = $row[4];
							$parp = $row[5];
							$psalud_empleador = $row[6];
							$psalud_empleado = $row[7];
							$ppension_empleador = $row[8];
							$ppension_empleado = $pbfsol = $row[9];
						}
						$listacuentas = [];
						$listanombrecuentas = [];
						$listaterceros = [];
						$listaterceros = [];
						$listaterceros = [];
						$listanombreterceros = [];
						$listaccs = [];
						$listadetalles = [];
						$listadebitos = [];
						$listacreditos = [];
						$listacajacf[] = [];
						$listasena[] = [];
						$listaicbf[] = [];
						$listainstecnicos[] = [];
						$listaesap[] = [];
						$listatipo[] = [];
						$sqlr = "SELECT cedulanit,SUM(devendias),SUM(auxalim),SUM(auxtran),SUM(salud),SUM(saludemp),SUM(pension), SUM(pensionemp),SUM(fondosolid),SUM(otrasdeduc),SUM(arp),SUM(cajacf),SUM(sena),SUM(icbf),SUM(instecnicos),SUM(esap), tipofondopension,prima_navi,cc,tipopago,SUM(retefte),idfuncionario FROM humnomina_det WHERE id_nom = '$id' GROUP BY idfuncionario, tipopago ORDER BY tipopago, cc";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							$ccosto = $row[18];
							$empleado = buscatercero($row[0]);
							if ($row[1] != 0) //tipo de pago (Salarios, Subsidios, primas .....)
							{
								$ctaconcepto = $ctacont = '';
								//Cuenta debito salario empleado
								$ctacont = cuentascontablesccpet::cuentadebito_tipomovccpet($row[19], $row[21], $row[18], $fechaf, 0, '', $id, $row[19]);
								$nresul = buscacuenta($ctacont);
								$nomceunta = nombrevariblespagonomina($row[19]);
								$listacuentas[] = $ctacont;
								$listanombrecuentas[] = $nresul;
								$listaterceros[] = $row[0];
								$listanombreterceros[] = $empleado;
								$listaccs[] = $row[18];
								$listadetalles[] = "$nomceunta Mes $meslnomina";
								$listadebitos[] = $row[1];
								$listacreditos[] = 0;
								$listatipo[] = "$row[19]<->DB";
								//Cuenta credito salario empleado
								$ctaconcepto = cuentascontablesccpet::cuentacredito_tipomovccpet($row[19], $row[21], $row[18], $fechaf, 0, '', $id, $row[19]);
								$nresul = buscacuenta($ctaconcepto);
								$listacuentas[] = $ctaconcepto;
								$listanombrecuentas[] = $nresul;
								$listaterceros[] = $row[0];
								$listanombreterceros[] = $empleado;
								$listaccs[] = $row[18];
								$listadetalles[] = "$nomceunta Mes $meslnomina";
								$listadebitos[] = 0;
								$listacreditos[] = $row[1];
								$listatipo[] = "$row[19]<->CR";
							}
							if ($row[4] != 0) //Salud Empleado
							{
								$ctaconcepto = $ctacont = '';
								//Cuenta debito salud empleado
								$ctacont = cuentascontablesccpet::cuentacredito_tipomovccpet($row[19], $row[21], $row[18], $fechaf, 0, '', $id, $row[19]);
								$nresul = buscacuenta($ctacont);
								$listacuentas[] = $ctacont;
								$listanombrecuentas[] = $nresul;
								$listaterceros[] = $row[0];
								$listanombreterceros[] = $empleado;
								$listaccs[] = $row[18];
								$listadetalles[] = "Aporte Salud Empleado Mes $meslnomina Debito";
								$listadebitos[] = $row[4];
								$listacreditos[] = 0;
								$listatipo[] = "SE<->DB";
								//Cuenta credito salud empleado
								$ctaconcepto = cuentascontablesccpet::cuentacredito_tipomovccpet($psalud_empleado, $row[21], $row[18], $fechaf, 1, 'N/A', $id, $row[19]);
								$nresul = buscacuenta($ctaconcepto);
								$epsnit = itemfuncionarios($row[21], '14');
								$epsnom = itemfuncionarios($row[21], '15');
								$listacuentas[] = $ctaconcepto;
								$listanombrecuentas[] = $nresul;
								$listaterceros[] = $epsnit;
								$listanombreterceros[] = $epsnom;
								$listaccs[] = $row[18];
								$listadetalles[] = "Aporte Salud Empleado Mes $meslnomina Credito";
								$listadebitos[] = 0;
								$listacreditos[] = $row[4];
								$listatipo[] = "SE<->CR";
							}
							if ($row[6] != 0) //Pension Empleado
							{
								$ctaconcepto = $ctacont = '';
								//Cuenta debito pension empleado
								$ctacont = cuentascontablesccpet::cuentacredito_tipomovccpet($row[19], $row[21], $row[18], $fechaf, 0, '', $id, $row[19]);
								$nresul = buscacuenta($ctacont);
								$listacuentas[] = $ctacont;
								$listanombrecuentas[] = $nresul;
								$listaterceros[] = $row[0];
								$listanombreterceros[] = $empleado;
								$listaccs[] = $row[18];
								$listadetalles[] = "Aporte pensión empleado mes $meslnomina";
								$listadebitos[] = $row[6];
								$listacreditos[] = 0;
								$listatipo[] = "PE<->DB";
								//Cuenta credito pension empleado
								$ctaconcepto = cuentascontablesccpet::cuentacredito_tipomovccpet($ppension_empleado, $row[21], $row[18], $fechaf, 1, 'N/A', $id, $row[19]);
								$nresul = buscacuenta($ctaconcepto);
								$epsnit = itemfuncionarios($row[21], '18');
								$epsnom = itemfuncionarios($row[21], '19');
								$listacuentas[] = $ctaconcepto;
								$listanombrecuentas[] = $nresul;
								$listaterceros[] = $epsnit;
								$listanombreterceros[] = $epsnom;
								$listaccs[] = $row[18];
								$listadetalles[] = "Aporte pension empleado mes $meslnomina";
								$listadebitos[] = 0;
								$listacreditos[] = $row[6];
								$listatipo[] = "PE<->CR";
							}
							if ($row[8] != 0) //Fondo Solidaridad
							{
								$ctaconcepto = $ctacont = '';
								//Cuenta debito fondo solidaridad
								$ctacont = cuentascontablesccpet::cuentacredito_tipomovccpet($row[19], $row[21], $row[18], $fechaf, 0, '', $id, $row[19]);
								$nresul = buscacuenta($ctacont);
								$listacuentas[] = $ctacont;
								$listanombrecuentas[] = $nresul;
								$listaterceros[] = $row[0];
								$listanombreterceros[] = $empleado;
								$listaccs[] = $row[18];
								$listadetalles[] = "Aporte fondo solidaridad empleado mes $meslnomina";
								$listadebitos[] = $row[8];
								$listacreditos[] = 0;
								$listatipo[] = "FS<->DB";
								//Cuenta credito fondo solidaridad
								$ctaconcepto = cuentascontablesccpet::cuentacredito_tipomovccpet($pbfsol, $row[21], $row[18], $fechaf, 1, 'N/A', $id, $row[19]);
								$nresul = buscacuenta($ctaconcepto);
								$epsnit = itemfuncionarios($row[21], '18');
								$epsnom = itemfuncionarios($row[21], '19');
								$listacuentas[] = $ctaconcepto;
								$listanombrecuentas[] = $nresul;
								$listaterceros[] = $epsnit;
								$listanombreterceros[] = $epsnom;
								$listaccs[] = $row[18];
								$listadetalles[] = "Aporte fondo solidaridado mes $meslnomina";
								$listadebitos[] = 0;
								$listacreditos[] = $row[8];
								$listatipo[] = "FS<->CR";
							}
							if ($row[9] != 0) //Otras Deducciones
							{
								$ctaconcepto = $ctacont = '';
								$sqlrd1 = "SELECT T1.valor,T2.id_retencion,T2.tipopago FROM humnominaretenemp AS T1 INNER JOIN humretenempleados AS T2 ON T1.id=T2.id WHERE T1.id_nom='$id' AND T1.cedulanit='$row[0]' AND T1.tipo_des='DS' AND T2.tipopago='$row[19]' AND T2.idfuncionario='$row[21]'";
								$respd1 = mysqli_query($linkbd, $sqlrd1);
								while ($rowd1 = $respd1 instanceof \mysqli_result ? mysqli_fetch_row($respd1) : null) {
									//debito
									$ctaconcepto = $ctacont = '';
									$ctacont = cuentascontablesccpet::cuentacredito_tipomovccpet($row[19], $row[21], $row[18], $fechaf, 0, '', $id, $row[19]);
									$nresul = buscacuenta($ctacont);
									$sqlrdes = "SELECT nombre FROM humvariables WHERE estado='S' AND codigo='$row[19]'";
									$resdes = mysqli_query($linkbd, $sqlrdes);
									$rowdes = $resdes instanceof \mysqli_result ? mysqli_fetch_row($resdes) : null;
									$nomceunta = ucwords(strtolower($rowdes[0]));
									$listacuentas[] = $ctacont;
									$listanombrecuentas[] = $nresul;
									$listaterceros[] = $row[0];
									$listanombreterceros[] = $empleado;
									$listaccs[] = $row[18];
									$listadetalles[] = "Decuento $nomdescu Mes $meslnomina";
									$listadebitos[] = $rowd1[0];
									$listacreditos[] = 0;
									$listatipo[] = "DS<->DB";
									//credito
									$sqlrcu = "
											SELECT DISTINCT T1.nombre,T1.beneficiario,T2.cuenta 
									SELECT DISTINCT T1.nombre,T1.beneficiario,T2.cuenta 
											SELECT DISTINCT T1.nombre,T1.beneficiario,T2.cuenta 
											FROM humvariablesretenciones AS T1
											INNER JOIN humvariablesretenciones_det AS T2
											ON T1.codigo = T2.codigo
											WHERE T1.codigo = '$rowd1[1]' AND T2.credito = 'S' AND fechainicial = (SELECT MAX(T3.fechainicial) FROM humvariablesretenciones_det T3 WHERE T3.codigo=T2.codigo AND T3.credito = 'S' AND T3.fechainicial<='$fechaf')";
									$respcu = mysqli_query($linkbd, $sqlrcu);
									while ($rowcu = $respcu instanceof \mysqli_result ? mysqli_fetch_row($respcu) : null) {
										$ctaconcepto = $rowcu[2];
										$docbenefi = $rowcu[1];
										$nomdescu = ucwords(strtolower($rowcu[0]));
									}
									//Cuenta credito otras deducciones
									$nresul = buscacuenta($ctaconcepto);
									$nombenefi = buscatercero($docbenefi);
									$listacuentas[] = $ctaconcepto;
									$listanombrecuentas[] = $nresul;
									$listaterceros[] = $docbenefi;
									$listanombreterceros[] = $nombenefi;
									$listaccs[] = $row[18];
									$listadetalles[] = "Decuento $nomdescu Mes $meslnomina";
									$listadebitos[] = 0;
									$listacreditos[] = $rowd1[0];
									$listatipo[] = "DS<->CR";
								}
							}
							if ($row[5] != 0) //Salud Empleador
							{
								$ctaconcepto = $ctacont = '';
								$epsnit = itemfuncionarios($row[21], '14');
								$epsnom = itemfuncionarios($row[21], '15');
								//Cuenta debito salud empleador
								$ctacont = cuentascontablesccpet::cuentadebito_tipomovccpet($psalud_empleador, $row[21], $row[18], $fechaf, 1, 'N/A', $id, $row[19]);

								$nresul = buscacuenta($ctacont);
								$listacuentas[] = $ctacont;
								$listanombrecuentas[] = $nresul;
								$listaterceros[] = $epsnit;
								$listanombreterceros[] = $epsnom;
								$listaccs[] = $row[18];
								$listadetalles[] = "Aporte salud empleador mes $meslnomina";
								$listadebitos[] = $row[5];
								$listacreditos[] = 0;
								$listatipo[] = "SR<->DB";
								$aux = $iter;
								$iter = $iter2;
								$iter2 = $aux;
								$con += 1;
								//Cuenta credito salud empleador
								$ctaconcepto = cuentascontablesccpet::cuentacredito_tipomovccpet($psalud_empleador, $row[21], $row[18], $fechaf, 1, 'N/A', $id, $row[19]);
								$nresul = buscacuenta($ctaconcepto);
								$listacuentas[] = $ctaconcepto;
								$listanombrecuentas[] = $nresul;
								$listaterceros[] = $epsnit;
								$listanombreterceros[] = $epsnom;
								$listaccs[] = $row[18];
								$listadetalles[] = "Aporte salud empleador mes $meslnomina";
								$listadebitos[] = 0;
								$listacreditos[] = $row[5];
								$listatipo[] = "SR<->CR";
								$aux = $iter;
							}
							if ($row[7] != 0) //Pension Empleador
							{
								$ctaconcepto = $ctacont = '';
								$epsnit = itemfuncionarios($row[21], '18');
								$epsnom = itemfuncionarios($row[21], '19');
								//Cuenta debito pension empleador
								$ctacont = cuentascontablesccpet::cuentadebito_tipomovccpet($ppension_empleador, $row[21], $row[18], $fechaf, 1, $row[16], $id, $row[19]);
								$nresul = buscacuenta($ctacont);
								$listacuentas[] = $ctacont;
								$listanombrecuentas[] = $nresul;
								$listaterceros[] = $epsnit;
								$listanombreterceros[] = $epsnom;
								$listaccs[] = $row[18];
								$listadetalles[] = "Aporte pensión empleador mes $meslnomina";
								$listadebitos[] = $row[7];
								$listacreditos[] = 0;
								$listatipo[] = "PR<->DB";
								//Cuenta credito pension empleador
								$ctaconcepto = cuentascontablesccpet::cuentacredito_tipomovccpet($ppension_empleador, $row[21], $row[18], $fechaf, 1, $row[16], $id, $row[19]);
								$nresul = buscacuenta($ctaconcepto);
								$listacuentas[] = $ctaconcepto;
								$listanombrecuentas[] = $nresul;
								$listaterceros[] = $epsnit;
								$listanombreterceros[] = $epsnom;
								$listaccs[] = $row[18];
								$listadetalles[] = "Aporte Pensión empleador mes $meslnomina";
								$listadebitos[] = 0;
								$listacreditos[] = $row[7];
								$listatipo[] = "PR<->CR";
							}
							if ($row[10] != 0) //ARL
							{
								$ctaconcepto = $ctacont = '';
								$epsnit = itemfuncionarios($row[21], '16');
								$epsnom = itemfuncionarios($row[21], '17');
								//Cuenta debito ARL empleador
								$ctacont = cuentascontablesccpet::cuentadebito_tipomovccpet($parp, $row[21], $row[18], $fechaf, 1, 'N/A', $id, $row[19]);
								$nresul = buscacuenta($ctacont);
								$listacuentas[] = $ctacont;
								$listanombrecuentas[] = $nresul;
								$listaterceros[] = $epsnit;
								$listanombreterceros[] = $epsnom;
								$listaccs[] = $row[18];
								$listadetalles[] = "Aportes ARL mes $meslnomina";
								$listadebitos[] = $row[10];
								$listacreditos[] = 0;
								$listatipo[] = "P6<->DB";
								//Cuenta credito ARL empleado
								$ctaconcepto = cuentascontablesccpet::cuentacredito_tipomovccpet($parp, $row[21], $row[18], $fechaf, 1, 'N/A', $id, $row[19]);
								$nresul = buscacuenta($ctaconcepto);
								$listacuentas[] = $ctaconcepto;
								$listanombrecuentas[] = $nresul;
								$listaterceros[] = $epsnit;
								$listanombreterceros[] = $epsnom;
								$listaccs[] = $row[18];
								$listadetalles[] = "Aportes ARL mes $meslnomina";
								$listadebitos[] = 0;
								$listacreditos[] = $row[10];
								$listatipo[] = "P6<->CR";
							}
							if ($row[11] != 0) //COFREM
							{
								$ctaconcepto = $ctacont = '';
								$parafiscal = $pcajacomp;
								$nomparafiscal = buscatercero($cajacomp);
								$nitparafiscal = $cajacomp;
								$valparafiscal = $row[11];
								//Cuenta debito Caja de compensaci�n familiar
								$ctacont = cuentascontablesccpet::cuentadebito_tipomovccpet($parafiscal, $row[21], $row[18], $fechaf, 1, 'N/A', $id, $row[19]);
								$nresul = buscacuenta($ctacont);
								$listacuentas[] = $ctacont;
								$listanombrecuentas[] = $nresul;
								$listaterceros[] = $nitparafiscal;
								$listanombreterceros[] = $nomparafiscal;
								$listaccs[] = $row[18];
								$listadetalles[] = "Aportes caja compensación mes $meslnomina";
								$listadebitos[] = $row[11];
								$listacreditos[] = 0;
								$listatipo[] = "P1<->DB";
								//Cuenta credito Caja de compensaci�n familiar
								$ctaconcepto = cuentascontablesccpet::cuentacredito_tipomovccpet($parafiscal, $row[21], $row[18], $fechaf, 1, 'N/A', $id, $row[19]);
								$nresul = buscacuenta($ctaconcepto);
								$listacuentas[] = $ctaconcepto;
								$listanombrecuentas[] = $nresul;
								$listaterceros[] = $nitparafiscal;
								$listanombreterceros[] = $nomparafiscal;
								$listaccs[] = $row[18];
								$listadetalles[] = "Aportes caja compensación mes $meslnomina";
								$listadebitos[] = 0;
								$listacreditos[] = $row[11];
								$listatipo[] = "P1<->CR";
							}
							if ($row[12] != 0) //SENA
							{
								$ctaconcepto = $ctacont = '';
								$parafiscal = $psena;
								$nitparafiscal = $sena;
								$nomparafiscal = buscatercero($sena);
								//Cuenta debito SENA
								$ctacont = cuentascontablesccpet::cuentadebito_tipomovccpet($parafiscal, $row[21], $row[18], $fechaf, 1, 'N/A', $id, $row[19]);
								$nresul = buscacuenta($ctacont);
								$listacuentas[] = $ctacont;
								$listanombrecuentas[] = $nresul;
								$listaterceros[] = $nitparafiscal;
								$listanombreterceros[] = $nomparafiscal;
								$listaccs[] = $row[18];
								$listadetalles[] = "Aportes SENA mes $meslnomina";
								$listadebitos[] = $row[12];
								$listacreditos[] = 0;
								$listatipo[] = "P3<->DB";
								//Cuenta credito ICBF
								$ctaconcepto = cuentascontablesccpet::cuentacredito_tipomovccpet($parafiscal, $row[21], $row[18], $fechaf, 1, 'N/A', $id, $row[19]);
								$nresul = buscacuenta($ctaconcepto);
								$listacuentas[] = $ctaconcepto;
								$listanombrecuentas[] = $nresul;
								$listaterceros[] = $nitparafiscal;
								$listanombreterceros[] = $nomparafiscal;
								$listaccs[] = $row[18];
								$listadetalles[] = "Aportes SENA mes $meslnomina";
								$listadebitos[] = 0;
								$listacreditos[] = $row[12];
								$listatipo[] = "P3<->CR";
							}
							if ($row[13] != 0) //ICBF
							{
								$ctaconcepto = $ctacont = '';
								$parafiscal = $picbf;
								$nomparafiscal = buscatercero($icbf);
								$nitparafiscal = $icbf;
								//Cuenta debito ICBF
								$ctacont = cuentascontablesccpet::cuentadebito_tipomovccpet($parafiscal, $row[21], $row[18], $fechaf, 1, 'N/A', $id, $row[19]);
								$nresul = buscacuenta($ctacont);
								$listacuentas[] = $ctacont;
								$listanombrecuentas[] = $nresul;
								$listaterceros[] = $nitparafiscal;
								$listanombreterceros[] = $nomparafiscal;
								$listaccs[] = $row[18];
								$listadetalles[] = "Aportes ICBF mes $meslnomina";
								$listadebitos[] = $row[13];
								$listacreditos[] = 0;
								$listatipo[] = "P2<->DB";
								//Cuenta credito ICBF
								$ctaconcepto = cuentascontablesccpet::cuentacredito_tipomovccpet($parafiscal, $row[21], $row[18], $fechaf, 1, 'N/A', $id, $row[19]);
								$nresul = buscacuenta($ctaconcepto);
								$listacuentas[] = $ctaconcepto;
								$listanombrecuentas[] = $nresul;
								$listaterceros[] = $nitparafiscal;
								$listanombreterceros[] = $nomparafiscal;
								$listaccs[] = $row[18];
								$listadetalles[] = "Aportes ICBF mes $meslnomina";
								$listadebitos[] = 0;
								$listacreditos[] = $row[13];
								$listatipo[] = "P2<->CR";
							}
							if ($row[14] != 0) //INSTITUTOS TEC
							{
								$ctaconcepto = $ctacont = '';
								$parafiscal = $piti;
								$nitparafiscal = $iti;
								$nomparafiscal = buscatercero($iti);
								//Cuenta debito Inst tecnicos 
								//Cuenta debito Inst tecnicos 
								//Cuenta debito Inst tecnicos 
								$ctacont = cuentascontablesccpet::cuentadebito_tipomovccpet($parafiscal, $row[21], $row[18], $fechaf, 1, 'N/A', $id, $row[19]);
								$nresul = buscacuenta($ctacont);
								$listacuentas[] = $ctacont;
								$listanombrecuentas[] = $nresul;
								$listaterceros[] = $nitparafiscal;
								$listanombreterceros[] = $nomparafiscal;
								$listaccs[] = $row[18];
								$listadetalles[] = "Aportes Inst técnicos Mes $meslnomina";
								$listadebitos[] = $row[14];
								$listacreditos[] = 0;
								$listatipo[] = "P4<->DB";
								//Cuenta credito Inst tecnicos 
								//Cuenta credito Inst tecnicos 
								//Cuenta credito Inst tecnicos 
								$ctaconcepto = cuentascontablesccpet::cuentacredito_tipomovccpet($parafiscal, $row[21], $row[18], $fechaf, 1, 'N/A', $id, $row[19]);
								$nresul = buscacuenta($ctaconcepto);
								$listacuentas[] = $ctaconcepto;
								$listanombrecuentas[] = $nresul;
								$listaterceros[] = $nitparafiscal;
								$listanombreterceros[] = $nomparafiscal;
								$listaccs[] = $row[18];
								$listadetalles[] = "Aportes Inst técnicos Mes $meslnomina";
								$listadebitos[] = 0;
								$listacreditos[] = $row[14];
								$listatipo[] = "P4<->CR";
							}
							if ($row[15] != 0) //ESAP
							{
								$ctaconcepto = $ctacont = '';
								$parafiscal = $pesap;
								$nitparafiscal = $esap;
								$nomparafiscal = buscatercero($esap);
								//Cuenta debito ESAP
								$ctacont = cuentascontablesccpet::cuentadebito_tipomovccpet($parafiscal, $row[21], $row[18], $fechaf, 1, 'N/A', $id, $row[19]);
								$nresul = buscacuenta($ctacont);
								$listacuentas[] = $ctacont;
								$listanombrecuentas[] = $nresul;
								$listaterceros[] = $nitparafiscal;
								$listanombreterceros[] = $nomparafiscal;
								$listaccs[] = $row[18];
								$listadetalles[] = "Aportes ESAP mes $meslnomina";
								$listadebitos[] = $row[15];
								$listacreditos[] = 0;
								$listatipo[] = "P5<->DB";
								//Cuenta credito Inst tecnicos 
								//Cuenta credito Inst tecnicos 
								//Cuenta credito Inst tecnicos 
								$ctaconcepto = cuentascontablesccpet::cuentacredito_tipomovccpet($parafiscal, $row[21], $row[18], $fechaf, 1, 'N/A', $id, $row[19]);
								$nresul = buscacuenta($ctaconcepto);
								$listacuentas[] = $ctaconcepto;
								$listanombrecuentas[] = $nresul;
								$listaterceros[] = $nitparafiscal;
								$listanombreterceros[] = $nomparafiscal;
								$listaccs[] = $row[18];
								$listadetalles[] = "Aportes ESAP mes $meslnomina";
								$listadebitos[] = 0;
								$listacreditos[] = $row[15];
								$listatipo[] = "P5<->CR";
								$aux = $iter;
								$iter = $iter2;
								$iter2 = $aux;
								$con += 1;
							}
							if ($row[20] != 0) //Retenciones
							{
								$ctaconcepto = $ctacont = '';
								$sqlrd1 = "SELECT T1.valor,T2.tiporetencion FROM humnominaretenemp T1, hum_retencionesfun T2 WHERE T1.id_nom='$id' AND T1.cedulanit='$row[0]' AND T1.id=T2.id AND T1.tipo_des='RE'";
								$respd1 = mysqli_query($linkbd, $sqlrd1);
								while ($rowd1 = $respd1 instanceof \mysqli_result ? mysqli_fetch_row($respd1) : null) {
									$sqlcodi = "SELECT T2.conceptoingreso,T1.nombre FROM tesoretenciones T1,tesoretenciones_det T2 WHERE T1.id=T2.codigo AND T1.id='$rowd1[1]'";
									$rescodi = mysqli_query($linkbd, $sqlcodi);
									$rowcodi = $rescodi instanceof \mysqli_result ? mysqli_fetch_row($rescodi) : null;
									$sqlrcu = "SELECT DISTINCT cuenta, debito, credito FROM conceptoscontables_det WHERE modulo='4' AND tipo='RI' AND cc='$row[18]' AND tipocuenta='N' AND codigo='$rowcodi[0]' AND fechainicial=(SELECT MAX(fechainicial) FROM conceptoscontables_det WHERE fechainicial <= '$fechaf' AND modulo='4' AND tipo='RI' AND cc='$row[18]' AND tipocuenta='N' AND codigo='$rowcodi[0]')  ORDER BY credito";
									$respcu = mysqli_query($linkbd, $sqlrcu);
									while ($rowcu = $respcu instanceof \mysqli_result ? mysqli_fetch_row($respcu) : null) {
										$ctaconcepto = $rowcu[0];
										$docbenefi = $rowcu[1];
										$nomdescu = ucwords(strtolower($rowcu[0]));
										$nomdescu = ucwords(strtolower($rowcu[0]));
										$nomdescu = ucwords(strtolower($rowcu[0]));
									}
									//Cuenta debito otras deducciones
									$ctacont = cuentascontablesccpet::cuentacredito_tipomovccpet($rowd1[2], $row[21], $row[18], $fechaf, 0, '', $id, $row[19]);
									$nresul = buscacuenta($ctacont);
									$listacuentas[] = $ctacont;
									$listanombrecuentas[] = $nresul;
									$listaterceros[] = $row[0];
									$listanombreterceros[] = $empleado;
									$listaccs[] = $row[18];
									$listadetalles[] = "Retención $rowcodi[1] mes $meslnomina";
									$listadebitos[] = $rowd1[0];
									$listacreditos[] = 0;
									$listatipo[] = "RE<->DB";
									//Cuenta credito otras deducciones
									$nresul = buscacuenta($ctaconcepto);
									$listacuentas[] = $ctaconcepto;
									$listanombrecuentas[] = $nresul;
									$listaterceros[] = $row[0];
									$listanombreterceros[] = $empleado;
									$listaccs[] = $row[18];
									$listadetalles[] = "Retención $rowcodi[1] mes $meslnomina";
									$listadebitos[] = 0;
									$listacreditos[] = $rowd1[0];
									$listatipo[] = "RE<->CR";
								}
							}
						}
						$descripgen = "CAUSACION $id MES $meslnomina";
						$voucherKey = new \Modules\Contabilidad\Comprobante\ComprobanteKey(4, (int) $id);
						$draft = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::open($voucherKey, $fechaf, $descripgen);
						for ($x = 0; $x < count($listacuentas); $x++) {
							$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $listacuentas[$x], (string) $listaterceros[$x], (string) $listaccs[$x], (string) $listadetalles[$x], (float) $listadebitos[$x], (float) $listacreditos[$x]));
						}
						$resultadoComprobante = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::saveForUser($voucherKey, $linkbd, (string) $_SESSION['cedulausu']);
						if ($resultadoComprobante['status']) {
							$linkbd->commit();
							echo "<script>despliegamodalm('visible','3','Registros exitosos:$cex   -   Registros erroneos: $cerr');</script>";
						} else {
							$linkbd->rollback();
							echo "<script>despliegamodalm('visible', '2', " . json_encode($resultadoComprobante['msg'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . ");</script>";
						}
					}
				} else {
					echo "
							<script>
								Swal.fire({
									icon: 'error',
									title: 'Error!',
									text: 'La fecha actual es menor a la fecha de la aprobación de nomina anteriror',
									confirmButtonText: 'Continuar',
									confirmButtonColor: '#FF121A',
									timer: 3000
								});
							</script>";
				}
			} else {
				echo "
						<script>
							Swal.fire({
								icon: 'error',
								title: 'Error!',
								text: 'No Tiene los Permisos para Modificar este Documento',
								confirmButtonText: 'Continuar',
								confirmButtonColor: '#FF121A',
								timer: 3000
							});
						</script>";
			}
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
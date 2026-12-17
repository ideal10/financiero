<?php
	require "comun.inc";
	require "funciones.inc";
	require "conversor.php";
	require "funcionesSP.inc.php";
	if (session_status() === PHP_SESSION_NONE) { session_start(); }
	$linkbd = conectar_v7();
	$linkbd->set_charset("utf8");
	titlepag();
	cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
	if (!checkPermisoLegacy("w", "teso-pagoterceros-vigant")) {
		header("location: index2");
		die();
	}
?>
<html lang="es">

<head>
	<meta charset="UTF-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>IDEAL 10 - Tesoreria</title>

	<script>
		function generar() {
			document.form2.oculto.value = '1';
			document.form2.submit();
		}

		function validar() {
			document.form2.submit();
		}

		function buscarp(e) {
			if (document.form2.rp.value != "") {
				document.form2.brp.value = '1';
				document.form2.submit();
			}
		}

		function agregardetalle() {
			if (document.form2.numero.value != "" && document.form2.valor.value > 0 && document.form2.banco.value != "") {
				document.form2.agregadet.value = 1;
				document.form2.submit();
			} else {
				alert("Falta informacion para poder Agregar");
			}
		}

		function agregardetalled() {
			if (document.form2.retencion.value != "" && document.form2.valor.value != "" && document.form2.cc.value != "") {
				document.form2.agregadetdes.value = 1;
				document.form2.submit();
			} else {
				despliegamodalm('visible', '2', 'Falta informacion para poder Agregar');
				//alert("Falta informacion para poder Agregar");
			}
		}

		function agregardetalleRetencion() {
			if (document.form2.retencionDesc.value != "" && document.form2.vporcentaje.value != "") {
				document.form2.agregadetdesRet.value = 1;
				document.form2.calculaRetencion.value = 1;
				document.form2.submit();
			} else {
				alert("Falta informacion para poder Agregar");
			}
		}

		function eliminar(variable) {
			document.form2.elimina.value = variable;
			//eli=document.getElementById(elimina);
			vvend = document.getElementById('elimina');
			//eli.value=elimina;
			vvend.value = variable;
			document.form2.submit();
		}

		function eliminarRetencion(variable) {
			document.form2.eliminaRetencion.value = variable;
			//eli=document.getElementById(elimina);
			vvend = document.getElementById('eliminaRetencion');
			//eli.value=elimina;
			vvend.value = variable;
			document.form2.submit();
		}

		function guardar() {
			var tipo_pago = document.form2.tipop.value;
			if (tipo_pago == 'transferencia') {
				if (document.form2.fecha.value != '' && document.form2.cc.value != '' && document.form2.tipop.value != '' && document.form2.tercero.value != '' && document.form2.nbanco.value != '' && document.form2.ntransfe.value != '') {

					despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '2');
				} else {

					despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
				}
			} else {
				if (document.form2.fecha.value != '' && document.form2.cc.value != '' && document.form2.tipop.value != '' && document.form2.tercero.value != '' && document.form2.nbanco.value != '') {

					despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '2');
				} else {

					despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
				}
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

		function eliminard(variable) {
			if (confirm("Esta Seguro de Eliminar")) {
				document.form2.eliminad.value = variable;
				vvend = document.getElementById('eliminad');
				vvend.value = variable;
				document.form2.submit();
			}
		}

		function pdf() {
			document.form2.action = "pdfpagotercerosvigant.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function despliegamodal2(_valor, scr) {
			if (scr == "1") {
				var url = "cuentasbancarias-ventana02.php?tipoc=D&obj01=banco&obj02=nbanco&obj03=&obj04=cb&obj05=ter";
			}
			if (scr == "2") {
				var url = "cuentasbancarias-ventana02.php?tipoc=C&obj01=banco&obj02=nbanco&obj03=&obj04=cb&obj05=ter";
			}
			if (scr == "3") {
				var url = "tercerosgral-ventana01.php?objeto=tercero&nobjeto=ntercero&nfoco=cc";
			}
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				document.getElementById('ventana2').src = url;
			}
		}

		function despliegamodalm(_valor, _tip, mensa, pregunta) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
				switch (document.getElementById('valfocus').value) {
					case "1":
						document.getElementById('valfocus').value = '';
						document.getElementById('tercero').focus();
						document.getElementById('tercero').select();
						break;
					case "2":
						document.getElementById('valfocus').value = '';
						document.getElementById('banco').value = '';
						document.getElementById('banco').focus();
						document.getElementById('banco').select();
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
			var numdocar = document.getElementById('idcomp').value;
			document.location.href = "teso-pagoterceros-editar.php?idpago=" + numdocar;
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.form2.oculto.value = '3';
					document.form2.submit();
					break;
				case "2":
					document.form2.oculto.value = '2';
					document.form2.submit();
					break;
			}
		}

		function adelante() {
			if (parseFloat(document.form2.idcomp.value) < parseFloat(document.form2.maximo.value)) {
				document.form2.oculto.value = 1;
				document.form2.idcomp.value = parseFloat(document.form2.idcomp.value) + 1;
				var idcta = document.getElementById('idcomp').value;
				location.href = "teso-pagoterceros-editar.php?idpago=" + idcta;
			}
		}

		function atrasc() {
			if (document.form2.idcomp.value > 1) {
				document.form2.oculto.value = 1;
				document.form2.idcomp.value = document.form2.idcomp.value - 1;
				var idcta = document.getElementById('idcomp').value;
				location.href = "teso-pagoterceros-editar.php?idpago=" + idcta;
			}
		}

		function iratras() {
			var idpago = document.getElementById('idcomp').value;
			location.href = "teso-pago-tercero-vigant-buscar.php";
		}

		function pdfMunicipal() {
			document.form2.action = "teso-pagoterceros-vigantpdf";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function pdfDepartamental() {
			document.form2.action = "teso-otrosEgresosDptalPdf.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
	</script>
	<script src="css/calendario.js"></script>
	<script src="css/programas.js"></script>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css" rel="stylesheet" type="text/css" />
	<link rel="stylesheet" href="bootstrap/fontawesome.5.11.2/css/all.css">
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='teso-pagoterceros-vigant.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='teso-pago-tercero-vigant-buscar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<?php
					$sqlr = "SELECT version FROM configbasica";
					$resr = mysqli_query($linkbd, $sqlr);
					$rowr = ($resr ? mysqli_fetch_array($resr) : null);
					$orden = $rowr['version'];
					if ($orden == 2) {
				?>
			<button type="button" onClick="pdfDepartamental()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
			<?php
					} else {
				?>
			<button type="button" onClick="pdfMunicipal()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
			<?php
					}
				?>
			<button type="button" onClick="iratras()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<tr>
		<td colspan="3" class="tablaprin" align="center">
			<?php

				if ($_POST['oculto'] == "") {

					$check1 = "checked";
					$vigencia = date('Y');
					$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
					$vigencia = $vigusu;
					$id_pago = $_POST['idcomp'] = $_GET['idpago'];

					$sqlr = "SELECT MAX(id_pago) FROM tesopagotercerosvigant";
					$resp = mysqli_query($linkbd, $sqlr);
					while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
						$_POST['maximo'] = $row[0];
					}

					$sqlr = "SELECT * FROM cuentamiles WHERE  estado='S' ";
					$res = mysqli_query($linkbd, $sqlr);
					while ($row = ($res ? mysqli_fetch_row($res) : null)) {
						$_POST['cuentamiles'] = $row[1];
					}

					$sqlr = "SELECT * FROM tesopagotercerosvigant WHERE id_pago = $id_pago";
					$res = mysqli_query($linkbd, $sqlr);
					$consec = 0;
					while ($r = ($res ? mysqli_fetch_row($res) : null)) {
						$consec = $r[0];
						$_POST['fecha'] = date('d-m-Y', strtotime($r[10]));
						if ($r[3] != '') {
							$_POST['tipop'] = "cheque";
							$_POST['ncheque'] = $r[3];
						}
                        $_POST['vigencia'] = explode("-", $_POST['fecha'])[2];
						if ($r[4] != '') {
							$_POST['tipop'] = "transferencia";
							$_POST['ntransfe'] = $r[4];
						}
						$_POST['mes'] = $r[6];
						$_POST['banco'] = $r[2];
						$_POST['cb'] = buscaCuentaBancaria($r[2]);
						$terceroBanco = buscabanco($r[2]);
						$_POST['nbanco'] = buscatercero($terceroBanco);
						if (strlen($_POST['banco']) < 9) {
							$_POST['banco'] = substr($_POST['banco'], 0, -2) . '0' . substr($_POST['banco'], -2);
						}
						$_POST['tercero'] = $r[1];
						$_POST['ntercero'] = buscatercero($r[1]);
						$_POST['cc'] = $r[8];
						$_POST['concepto'] = $r[7];
						$_POST['valorpagar'] = $r[5];
						$_POST['estado'] = $r[9];
						$_POST['modoPago'] = $r[11];
						$_POST['codingreso'] = $r[12];
						$_POST['numeroResolucion'] = $r[13];
						$_POST['fechaR'] = $r[14];
						$_POST['nomarch'] = $r[15];
						if($_POST['modoPago'] == "SSF"){
							$sqlcuenta = "SELECT nombre FROM tesomediodepago WHERE id ='{$_POST['codingreso']}'";
							$rescuenta = mysqli_query($linkbd, $sqlcuenta);
							$rowcuenta = ($rescuenta ? mysqli_fetch_row($rescuenta) : null);
							$_POST['ningreso'] = $rowcuenta[0];
						}
					}

					$sqlr = "SELECT * FROM tesopagotercerosvigant_det WHERE id_pago = '$id_pago'";
					$res = mysqli_query($linkbd, $sqlr);
					$_POST['mddescuentos'] = [];
					$_POST['mtdescuentos'] = [];
					$_POST['mddesvalores'] = [];
					$_POST['mddesvalores2'] = [];
					$_POST['mdndescuentos'] = [];
					$_POST['ddescuentos'] = [];
					$_POST['dcc'] = [];
					$_POST['mdctas'] = [];
					while ($r = ($res ? mysqli_fetch_row($res) : null)) {
						$_POST['dtdescuentos'][] = $r[2];
						$_POST['dfvalores'][] = number_format((float) ($r[3] ?? 0), 2);
						$_POST['dvalores'][] = $r[3];
						$_POST['dcontable'][] = $r[4];
						$_POST['dcc'][] = $_POST['cc'];
						//mddescuentos		 
						if ($r[2] == 'I') {
							$_POST['dndescuentos'][] = $r[2] . '-' . $r[1] . '-' . buscaingreso($r[1]);
						}
						if ($r[2] == 'R') {
							$_POST['dndescuentos'][] = $r[2] . '-' . buscaretencioncod($r[1]) . '-' . buscaretencionNew($r[1]);
							$resi = buscaretencionNew($r[1]);
						}
						$_POST['ddescuentos'][] = $r[2] . '-' . $r[1];
					}
					$_POST['ddescuentosRet'] = [];// guarda codigo
					$_POST['dndescuentosRet'] = [];
					$_POST['dporcentajes'] = [];// guarda el porcentaje
					$_POST['ddesvaloresRet'] = [];// guarda el valor

					$sqlr = "SELECT id_retencion, valor FROM tesopagotercerosvigant_retenciones WHERE id_egreso = '$id_pago'";
					$res = mysqli_query($linkbd, $sqlr);
					while ($r = ($res ? mysqli_fetch_row($res) : null)) {
						$sql_tt = "SELECT nombre, retencion FROM tesoretenciones WHERE codigo = '$r[0]'";
						$res_tt = mysqli_query($linkbd, $sql_tt);
						$r_tt = ($res_tt ? mysqli_fetch_row($res_tt) : null);
						$_POST['ddescuentosRet'][] = $r[0];
						$_POST['dndescuentosRet'][] = "$r[0] - $r_tt[0]";
						$_POST['dporcentajes'][] = $r_tt[1];
						$_POST['ddesvaloresRet'][] = $r[1];
					}

				}

			//*********** cuenta origen va al credito y la destino al debito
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
			<form name="form2" method="post" action="" enctype="multipart/form-data">
				<?php
				$meses = ['', 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
				?>

				<div class="container">
					<div class="tabsic" style="height:20%; width:99.6%;">
						<div class="tab">
							<input type="radio" id="tab-1" name="tabgroup1" value="1" <?php echo $check1; ?>>
							<label for="tab-1">Otro Egreso</label>
							<div class="content" style="overflow-x:hidden;">
								<table class="inicio" align="center">
									<tr>
										<td style="width:95%;" colspan="2" class="titulos">Otros Egresos</td>
										<td style="width:5%;" class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
									</tr>
									<tr>
										<td>
											<table>
												<tr>
													<td class="saludo1" style="width:15%;">Numero Pago:</td>
													<td style="width:12%;">
														<a href="#" onClick="atrasc()"><img src="imagenes/back.png" alt="anterior" align="absmiddle"></a>
														<input name="idcomp" id="idcomp" type="text" value="<?php echo $_POST['idcomp'] ?>" style="width:65%;" readonly>
														<a href="#" onClick="adelante()"><img src="imagenes/next.png" alt="siguiente" align="absmiddle"></a>
														<input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo">
													</td>
													<td class="saludo1" style="width:6%;">Fecha:</td>
													<td style="width:10%;">
														<input name="fecha" type="text" style="width:70%;" onchange="" value="<?php echo $_POST['fecha'] ?>" maxlength="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY">
														<a onClick="displayCalendarFor('fc_1198971545');"><img src="imagenes/calendario04.png" style="width:20px; cursor:pointer" /></a>
													</td>
													<td style="width:5%;" class="saludo1">Vigencia: </td>
													<td style="width:10%;">
														<input name="vigencia" type="text" value="<?php echo $_POST['vigencia'] ?>" maxlength="2" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" style="width:35%;"  readonly>
														<input name="estado" type="hidden" value="<?php echo $_POST['estado'] ?>">
														<?php
															if ($_POST['estado'] == "S") {
																$valuees = "ACTIVO";
																$stylest = "width:60%; background-color:#0CD02A; color:white; text-align:center;";
															} else if ($_POST['estado'] == "N") {
																$valuees = "ANULADO";
																$stylest = "width:60%; background-color:#FF0000; color:white; text-align:center;";
															} else if ($_POST['estado'] == "P") {
																$valuees = "PAGO";
																$stylest = "width:60%; background-color:#00472D; color:white; text-align:center;";
															}
															echo "<input type='text' name='estadoC' id='estadoC' value='$valuees' style='$stylest' readonly />";
														?>
													</td>
													<td style="width:12%;" class="saludo1">Modo de pago: </td>
													<td style="width:10%;">
														<select name="modoPago" onChange="validar();" style="width:100%;" disabled>
															<option value="CSF" <?php if ($_POST['modoPago'] == 'CSF') echo "SELECTED" ?>>CSF</option>
															<option value="SSF" <?php if ($_POST['modoPago'] == 'SSF') echo "SELECTED" ?>>SSF</option>
														</select>
													</td>
													<td class="saludo1" style="width:15%;">Forma de Pago:</td>
													<td style="width:15%;">
														<select name="tipop" onChange="validar();" style="width:100%;">
															<option value="">Seleccione ...</option>
															<option value="cheque" <?php if ($_POST['tipop'] == 'cheque') echo "SELECTED" ?>>Cheque</option>
															<option value="transferencia" <?php if ($_POST['tipop'] == 'transferencia') echo "SELECTED" ?>>Transferencia</option>
															<option value="caja" <?php if ($_POST['tipop'] == 'caja') echo "SELECTED" ?>>Efectivo</option>
														</select>
													</td>
												</tr>
												<?php
													if ($_POST['modoPago'] == 'SSF') {
														echo"<tr>
																<td class='saludo1'>Medio de pago:</td>
																<td>
																	<input type='text' id='codingreso' name='codingreso' value='{$_POST['codingreso']}' style='width:96%;' readonly>
																	<input type='hidden' value='0' name='bin'>
																	<input type='hidden' name='entidadAdministradora' id='entidadAdministradora' value='{$_POST['entidadAdministradora']}'>
																</td>
																<td colspan='6'>
																	<input type='text' name='ningreso' id='ningreso' value='{$_POST['ningreso']}'style='width:100%;' readonly></td>
															</tr>";
													}
													//**** if del cheques
													if ($_POST['tipop'] == 'cheque') {
														echo "<tr>
																<td class='saludo1'>Cuenta :</td>
																<td style='width:20%;'>
																	<input type='text' name='cb' id='cb' value='$_POST[cb]' style='width:80%;'/>&nbsp;
																	<a onClick=\"despliegamodal2('visible','2');\"  style='cursor:pointer;' title='Listado Cuentas Bancarias'>
																		<img src='imagenes/find02.png' style='width:20px;'/>
																	</a>
																</td>
																<td colspan='4'>
																		<input type='text' id='nbanco' name='nbanco' style='width:100%;' value='$_POST[nbanco]'  readonly>
																</td>
																<td class='saludo1'>Cheque:</td>
																<td>
																	<input type='text' id='ncheque' name='ncheque' value='$_POST[ncheque]' style='width:100%;'>
																</td>
																	<input type='hidden' name='banco' id='banco' value='$_POST[banco]'/>
																	<input type='hidden' id='ter' name='ter' value='$_POST[ter]'/>
																</tr>";


														if ($_POST['cb'] != '') {
														}
													} //cierre del if de cheques

													//**** if del transferencias
													if ($_POST['tipop'] == 'transferencia') {
														echo "<tr>
																	<td class='saludo1'>Cuenta :</td>
																	<td style='width:20%;'>
																		<input type='text' name='cb' id='cb' value='$_POST[cb]' style='width:80%;'/>&nbsp;
																		<a onClick=\"despliegamodal2('visible','1');\"  style='cursor:pointer;' title='Listado Cuentas Bancarias'>
																			<img src='imagenes/find02.png' style='width:20px;'/>
																		</a>
																	</td>
																	<td colspan='4'>
																			<input type='text' id='nbanco' name='nbanco' style='width:100%;' value='$_POST[nbanco]'  readonly>
																	<td class='saludo1'>No Transferencia:</td>
																	<td >
																		<input type='text' id='ntransfe' name='ntransfe' value='$_POST[ntransfe]' style='width:100%;'>
																	</td>
																		<input type='hidden' name='banco' id='banco' value='$_POST[banco]'/>
																		<input type='hidden' id='ter' name='ter' value='$_POST[ter]'/>
																	</tr>";
													} //cierre del if de cheques
													if ($_POST['tipop'] == 'caja') {
														if ($_POST['escuentas'] == '' || $_POST['escuentas'] == 'che') {
															$_POST['escuentas'] = 'tran';
															$_POST['cb'] = '';
															$_POST['nbanco'] = '';
															$_POST['banco'] = '';
															$_POST['tcta'] = '';
															$_POST['ter'] = '';
															$_POST['ntransfe'] = '';
														}

														$sqlr = "SELECT cuentacaja FROM tesoparametros";
														$res = mysqli_query($linkbd, $sqlr);
														while ($row = ($res ? mysqli_fetch_row($res) : null)) {
															$_POST['banco'] = $row[0];
															$_POST['nbanco'] = buscacuenta($row[0]);
														}
														echo "
																<tr>
																	<td class='saludo1'>Cuenta Caja:</td>
																	<td>
																		<input type='text' name='banco' id='banco' value='$_POST[banco]' style='width:80%' readonly/>
																	&nbsp;
																	</td>
																	<td colspan='6'><input type='text' id='nbanco' name='nbanco' value='$_POST[nbanco]' style='width:100%' readonly></td>

																</tr>
																<input type='hidden' name='banco' id='banco' value='$_POST[banco]'/>";
													}
												?>
												<tr>
													<td class="saludo1">Tercero:</td>
													<td>
														<input id="tercero" type="text" name="tercero" style="width:80%;" onKeyUp="return tabular(event,this)" onBlur="buscater(event)" value="<?php echo $_POST['tercero'] ?>">
														<a onClick="despliegamodal2('visible','3');"><img src="imagenes/find02.png" style="width:20px;cursor:pointer;"></a>

														</a>
													</td>
													<td colspan="4">
														<input name="ntercero" type="text" id="ntercero" style="width:100%;" value="<?php echo $_POST['ntercero'] ?>" readonly>
														<input type="hidden" value="0" name="bt">
													</td>
													<td class="saludo1" style="width:8%;">Centro Costo:</td>
													<td colspan="2">
														<select name="cc" style="width:100%;" onChange="validar()" onKeyUp="return tabular(event,this)">
															<option value="">Seleccione ...</option>
															<?php
															$sqlr = "SELECT id_cc, nombre FROM centrocosto WHERE estado = 'S' AND entidad = 'S'";
															$res = mysqli_query($linkbd, $sqlr);
															while ($row = ($res ? mysqli_fetch_row($res) : null)) {
																echo "<option value=$row[0] ";
																$i = $row[0];

																if ($i == $_POST['cc']) {
																	echo "SELECTED";
																}
																echo ">" . $row[0] . " - " . $row[1] . "</option>";
															}
															?>
														</select>
													</td>
												</tr>
												<tr>
													<td class="saludo1">Concepto:</td>
													<td colspan="5">
														<input type="hidden" value="<?php echo "1" ?>" name="oculto">
														<input type="text" name="concepto" value="<?php echo $_POST['concepto'] ?>" style="width:100%;">
													</td>
													<td class="saludo1" style="width:8%;">Valor a Pagar:</td>
													<td>
														<input name="valorpagar" style="width:100%;" type="text" id="valorpagar" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['valorpagar'] ?>" size="20" readonly>
													</td>
												</tr>
												<tr>
													<td class="saludo1">Retenciones e Ingresos:</td>
													<td colspan="4">
														<select name="retencion" style="width:100%;" onChange="validar()" onKeyUp="return tabular(event,this)">
															<option value="">Seleccione ...</option>
															<?php
															//PARA LA PARTE CONTABLE SE TOMA DEL DETALLE DE LA PARAMETRIZACION LAS CUENTAS QUE INICIAN EN 2**********************

															$sqlr = "SELECT id, codigo, nombre FROM tesoretenciones WHERE estado = 'S' AND terceros = '1' ";
															$res = mysqli_query($linkbd, $sqlr);
															while ($row = ($res ? mysqli_fetch_row($res) : null)) {
																echo "<option value='R-$row[1]' ";
																$i = $row[1];

																if ('R-' . $i == $_POST['retencion']) {
																	echo "SELECTED";
																	$_POST['nretencion'] = 'R - ' . $row[1] . " - " . $row[2];
																}
																echo ">R - " . $row[1] . " - " . $row[2] . "</option>";
															}

															$sqlr = "SELECT codigo, nombre FROM tesoingresos WHERE estado = 'S' AND (terceros != '' OR is_tercero = 1)";
															$res = mysqli_query($linkbd, $sqlr);
															while ($row = ($res ? mysqli_fetch_row($res) : null)) {
																echo "<option value='I-$row[0]' ";
																$i = $row[0];

																if ('I-' . $i == $_POST['retencion']) {
																	echo "SELECTED";
																	$_POST['nretencion'] = 'I - ' . $row[0] . " - " . $row[1];
																}
																echo ">I - " . $row[0] . " - " . $row[1] . "</option>";
															}
															?>
														</select>
													</td>
													<td class="saludo1" style="width:8%;">Valor:</td>
													<td style="width:8%;">
														<input name="valor" style="width:100%;" type="text" id="valor" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['valor'] ?>">
													</td>
													<td style="width:10%;">
														<input type="hidden" value="<?php echo $_POST['nretencion'] ?>" name="nretencion">
														<input type="button" name="agregard" id="agregard" value="   Agregar   " onClick="agregardetalled()" style="width:100%;">
														<input type="hidden" value="0" name="agregadetdes">
													</td>
												</tr>
											</table>
										</td>
										
									</tr>
								</table>
							</div>
						</div>
						<div class="tab">
							<input type="radio" id="tab-2" name="tabgroup1" value="2" <?php echo $check2; ?>>
							<label for="tab-2">Retenciones</label>
							<div class="content" style="overflow-x:hidden;">

								<table class="inicio" align="center">
									<tr>
										<td class="titulos" colspan="10">Retenciones</td>
										<td class="cerrar" style="width:7%;"><a href="teso-principal.php">&nbsp;Cerrar</a></td>
									</tr>
									<tr>
										<td class="saludo1" style="width:12%;">Retencion y Descuento:</td>
										<td style="width:15%;">
											<select name="retencionDesc" onChange="validar()" onKeyUp="return tabular(event,this)">
												<option value="">Seleccione ...</option>
												<?php
												$sqlr = "SELECT * FROM tesoretenciones WHERE estado='S'";
												$res = mysqli_query($linkbd, $sqlr);
												while ($row = ($res ? mysqli_fetch_row($res) : null)) {
													if ("$row[0]" == $_POST['retencionDesc']) {
														echo "<option value='$row[0]' SELECTED>$row[1] - $row[2]</option>";
														$_POST['porcentaje'] = $row[5];
														$_POST['nretencionDesc'] = $row[1] . " - " . $row[2];
													} else {
														echo "<option value='$row[0]'>$row[1] - $row[2]</option>";
													}
												}
												?>
											</select>
											<input type="hidden" value="<?php echo $_POST['nretencionDesc'] ?>" name="nretencionDesc">
										</td>

										<td style="width:6%;"><input id="porcentaje" name="porcentaje" type="text" size="5" value="<?php echo $_POST['porcentaje'] ?>" readonly>%</td>

										<td class="saludo1" style="width:4%;">Valor:</td>
										<td>
											<input class='inputnum' id="vporcentaje" name="vporcentaje" type="text" size="10" value="<?php echo $_POST['vporcentaje'] ?>">
											<input type="hidden" name="calculaRetencion" id="calculaRetencion" value="<?php echo $_POST['calculaRetencion'] ?>">
										</td>
										<td style="width:10%;">
											<input type='hidden' class='inputnum' id="totaldes" name="totaldes" size="10" value="<?php echo $_POST['totaldes'] ?>" readonly>
											<input type="button" name="agregard" id="agregard" value="   Agregar   " onClick="agregardetalleRetencion()"><input type="hidden" value="0" name="agregadetdesRet">
										</td>
									</tr>
									<?php
									if ($_POST['eliminaRetencion'] != '') {
										$posi = $_POST['eliminaRetencion'];
										unset($_POST['ddescuentosRet'][$posi]);
										unset($_POST['dndescuentosRet'][$posi]);
										unset($_POST['dporcentajes'][$posi]);
										unset($_POST['ddesvaloresRet'][$posi]);
										unset($_POST['dmanual'][$posi]);
										$_POST['ddescuentosRet'] = is_array($_POST['ddescuentosRet']) ? array_values($_POST['ddescuentosRet']) : null;
										$_POST['dndescuentosRet'] = is_array($_POST['dndescuentosRet']) ? array_values($_POST['dndescuentosRet']) : null;
										$_POST['dporcentajes'] = is_array($_POST['dporcentajes']) ? array_values($_POST['dporcentajes']) : null;
										$_POST['ddesvaloresRet'] = is_array($_POST['ddesvaloresRet']) ? array_values($_POST['ddesvaloresRet']) : null;
									}

									if ($_POST['agregadetdesRet'] == '1') {
										$_POST['ddescuentosRet'][] = $_POST['retencionDesc'];
										$_POST['dndescuentosRet'][] = $_POST['nretencionDesc'];
										$_POST['dporcentajesRet'][] = $_POST['porcentaje'];
										$_POST['ddesvaloresRet'][] = $_POST['vporcentaje'];
										$_POST['agregadetdes'] = '0';
										echo "
											<script>
												document.form2.porcentaje.value=0;
												document.form2.vporcentaje.value=0;
												document.form2.retencionDesc.value='';
											</script>";
									}
									?>
								</table>
								<table class="inicio" style="overflow:scroll">
									<tr>
										<td class="titulos">Descuento</td>
										<td class="titulos">%</td>
										<td class="titulos">Valor</td>
										<td class="titulos2"><img src="imagenes/del.png"><input type='hidden' name='eliminaRetencion' id='eliminaRetencion'></td>
									</tr>
									<?php
									$totaldes = 0;
									if (isset($_POST['ddescuentosRet'])) {
										for ($x = 0; $x < count((array) $_POST['ddescuentosRet']); $x++) {
											echo "
														<input type='hidden' name='dndescuentosRet[]' value='" . $_POST['dndescuentosRet'][$x] . "'>
														<input type='hidden' name='ddescuentosRet[]' value='" . $_POST['ddescuentosRet'][$x] . "' >
														<input type='hidden' name='dporcentajesRet[]' value='" . $_POST['dporcentajesRet'][$x] . "'>
														<input type='hidden' name='ddesvaloresRet[]' value='" . ($_POST['ddesvaloresRet'][$x]) . "'>
														<tr>
															<td class='saludo2'>" . $_POST['dndescuentosRet'][$x] . "</td>
															<td class='saludo2'>" . $_POST['dporcentajesRet'][$x] . "</td>
															<td class='saludo2'>" . ($_POST['ddesvaloresRet'][$x]) . "</td>
															<td class='saludo2'><a href='#' onclick='eliminarRetencion($x)'><img src='imagenes/del.png'></a></td>
														</tr>";

											$totaldes += \App\LegacyNumber::of($_POST['ddesvaloresRet'][$x]);
										}
									}
									if (isset($totaldes)) {
										$_POST['valorretencion'] = $totaldes;
										echo "
													<script>
														document.form2.totaldes.value='$totaldes';
														document.form2.valorretencion.value='$totaldes';
													</script>";
										echo "<tr>
														<td colspan = '2' style='font-size:18px; text-align: center; color:gray !important; ' class='saludo1'>TOTAL:</td>
														<td class='saludo1'>
															$totaldes
														</td>
														<td></td>
													</tr>";
									}
									?>
									<input type='hidden' name='totalDescuentos' value="<?php echo $totaldes; ?>">
								</table>
							</div>
						</div>
						<div class="tab">
							<input type="radio" id="tab-3" name="tabgroup1" value="3" <?php echo $check3; ?>>
							<label for="tab-3">Anexos</label>
							<div class="content" style="overflow-x:hidden;">
								<table class="inicio" align="center">
									<tr>
										<td class="titulos" colspan="10">Resolución</td>
										<td class="cerrar" style="width:7%;"><a href="teso-principal.php">&nbsp;Cerrar</a></td>
									</tr>
									<tr>
										<td class="saludo1" style="width:10%;">Número Resolución:</td>
										<td style="width:10%;"><input name="numeroResolucion" id="numeroResolucion" type="text" style="width:96%; text-align:center;" value="<?php echo $_POST['numeroResolucion'] ?>" readonly>
										<td class="saludo1" style="width:10%;">Fecha Resolución:</td>
										<td style="width:10%;">
											<input type="text" name="fechaR"  value="<?php echo $_POST['fechaR']; ?>" style="width:100%;" readonly>
										</td>
										<td></td>
									</tr>
									<tr>
										<td class="saludo1">Archivos Adjuntos:</td>
										<td colspan="3"><input type="text" name="nomarch" id="nomarch" style="width:100%" value="<?php echo $_POST['nomarch']; ?>" readonly class="tamano02" /></td>
										<td>
											<div class='upload' style="height: 23px">
												<?php 
													$direcachivo = htmlspecialchars(App\Storage::uploads()->url("informacion/resolucion_no_presupuestal/" . (($_SESSION['codigo_dominio'] ?? null) ? $_SESSION['codigo_dominio'] . "/" : "") . basename($_POST['nomarch']), download: true));
													echo "<a href='$direcachivo' download><img src='imagenes/descargar.png' title='Descargar Archivo' ></a>";
												?>
											</div>
										</td>
									</tr>
								</table>
							</div>
						</div>
					</div>
					<div class="subpantallac6" style="width:99.6%; height:40%; overflow-x:hidden;">
						<table class="inicio" style="overflow:scroll">
							<?php
							if ($_POST['eliminad'] != '') {
								//echo "<TR><TD>ENTROS :".$_POST[elimina]."</TD></TR>";
								$posi = $_POST['eliminad'];
								unset($_POST['dcontable'][$posi]);
								unset($_POST['ddescuentos'][$posi]);
								unset($_POST['dtdescuentos'][$posi]);
								unset($_POST['dndescuentos'][$posi]);
								unset($_POST['dfvalores'][$posi]);
								unset($_POST['dvalores'][$posi]);
								$_POST['dcontable'] = is_array($_POST['dcontable']) ? array_values($_POST['dcontable']) : null;
								$_POST['dtdescuentos'] = is_array($_POST['dtdescuentos']) ? array_values($_POST['dtdescuentos']) : null;
								$_POST['ddescuentos'] = is_array($_POST['ddescuentos']) ? array_values($_POST['ddescuentos']) : null;
								$_POST['dndescuentos'] = is_array($_POST['dndescuentos']) ? array_values($_POST['dndescuentos']) : null;
								$_POST['dfvalores'] = is_array($_POST['dfvalores']) ? array_values($_POST['dfvalores']) : null;
								$_POST['dvalores'] = is_array($_POST['dvalores']) ? array_values($_POST['dvalores']) : null;
							}

							if ($_POST['agregadetdes'] == '1') {
								preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
								$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];

								$vcont = '';
								$tm = strlen($_POST['retencion']);

								if (str_starts_with($_POST['retencion'], 'R')) {
									$sqlr = "SELECT conceptoingreso, modulo, tipoconce FROM tesoretenciones_det WHERE codigo = '" . substr($_POST['retencion'], 2, $tm - 2) . "'";

									$res2 = mysqli_query($linkbd, $sqlr);
									while ($row2 = ($res2 ? mysqli_fetch_row($res2) : null)) {
										$rest = substr($row2[2], -2);
										if ($_POST['cc'] == '') {
											$_POST['cc'] = '01';
										}
										$cuentasContables = concepto_cuentasn2($row2[0], $rest, $row2[1], $_POST['cc'], "$fechaf");

										foreach ($cuentasContables as $cuentaCont) {
											if (substr($cuentaCont[0], 0, 1) == 2 || substr($cuentaCont[0], 0, 1) == 4 || substr($cuentaCont[0], 0, 1) == 3 || substr($cuentaCont[0], 0, 1) == 5 || substr($cuentaCont[0], 0, 1) == 1 || substr($cuentaCont[0], 0, 2) == 19) {
												$vcont = $cuentaCont[0];
											}
										}
									}
								}
								//************
								if (str_starts_with($_POST['retencion'], 'I')) {
									$sqlr = "SELECT concepto, porcentaje FROM tesoingresos_det WHERE codigo = '" . substr($_POST['retencion'], 2, $tm - 2) . "' AND vigencia = (SELECT MAX(vigencia) FROM tesoingresos_det WHERE codigo = '" . substr($_POST['retencion'], 2, $tm - 2) . "')";

									$res2 = mysqli_query($linkbd, $sqlr);
									while ($row2 = ($res2 ? mysqli_fetch_row($res2) : null)) {
										if ($_POST['cc'] == '') {
											$_POST['cc'] = '01';
										}
										$cuentasContables = concepto_cuentasn2($row2[0], 'C', 4, $_POST['cc'], "$fechaf");

										foreach ($cuentasContables as $cuentaCont) {
											if (substr($cuentaCont[0], 0, 1) == 2 || substr($cuentaCont[0], 0, 1) == 4 || substr($cuentaCont[0], 0, 1) == 3 || substr($cuentaCont[0], 0, 1) == 1) {
												$vpor = $row2[1];
												$vcont = $cuentaCont[0];
											}
										}
									}
								}

								if ($vcont != '') {

									$_POST['dtdescuentos'][] = substr($_POST['retencion'], 0, 1);
									$_POST['ddescuentos'][] = $_POST['retencion'];
									$_POST['dndescuentos'][] = $_POST['nretencion'];
									$_POST['dcontable'][] = $vcont;
									$_POST['dvalores'][] = $_POST['valor'];
									$_POST['dcc'][] = $_POST['cc'];
									$_POST['dfvalores'][] = number_format((float) ($_POST['valor'] ?? 0), 2);
									$_POST['agregadetdes'] = '0';
							?>
									<script>
										document.form2.retencion.value = '';
										document.form2.valor.value = '';
									</script>
							<?php

								} else {

									echo "<script>despliegamodalm('visible','2','No hay parametrizacion contable para este codigo de ingreso/retencion o centro de costo');</script>";
									//echodespliegamodalm('visible','2', "");

								}
							}
							?>
							<tr>
								<td class="titulos">Retenciones e Ingresos</td>
								<td class="titulos">Contable</td>
								<td class="titulos">Centro costo</td>
								<td class="titulos">Valor</td>
								<td class="titulos2"><img src="imagenes/del.png"><input type='hidden' name='eliminad' id='eliminad'></td>
							</tr>
							<?php

							$totalpagar = 0;

							for ($x = 0; $x < count((array) $_POST['ddescuentos']); $x++) {

								//**********
								echo "<tr>
												<td class='saludo2'>
													<input name='dtdescuentos[]' value='" . $_POST['dtdescuentos'][$x] . "' type='hidden'>
													<input name='dndescuentos[]' value='" . $_POST['dndescuentos'][$x] . "' class='inpnovisibles' type='text' size='100' readonly>
													<input name='ddescuentos[]' value='" . $_POST['ddescuentos'][$x] . "' type='hidden'>
												</td>
												<td class='saludo2'>
													<input name='dcontable[]' value='" . $_POST['dcontable'][$x] . "' class='inpnovisibles' type='text' size='20' readonly>
												</td>
												<td class='saludo2'>
													<input name='dcc[]' value='" . $_POST['dcc'][$x] . "' class='inpnovisibles' type='text' size='20' readonly>
												</td>
												<td class='saludo2'>
													<input name='dfvalores[]' value='" . $_POST['dfvalores'][$x] . "' class='inpnovisibles' type='text' size='20' readonly>
													<input name='dvalores[]' value='" . $_POST['dvalores'][$x] . "' type='hidden'>
												</td>";
								echo "<td class='saludo2'><a href='#' onclick='eliminard($x)'><img src='imagenes/del.png'></a></td></tr>";
								$totalpagar += \App\LegacyNumber::of($_POST['dvalores'][$x]);
							}
							$_POST['valorretencion'] = $totaldes;

							$resultado = convertir($totalpagar);
							$_POST['letras'] = $resultado . " PESOS M/CTE";
							echo "<tr>
											<td></td>
											<td></td>
											<td>Total:</td>
											<td class='saludo2'>
												<input type='hidden' name='totalpago2' value='$totalpagar' >
												<input type='text' name='totalpago' class='inpnovisibles' value='" . number_format((float) ($totalpagar ?? 0), 2) . "' size='20' readonly>
											</td>
										</tr>";
							echo "<tr>
										<td colspan='3' class='salud2'>
											<input name='letras' class='inpnovisibles' type='text' value='$_POST[letras]' readonly style='width:100%' >
										</td>";
							?>
							<script>
								document.form2.valorpagar.value = <?php echo $totalpagar; ?>;
							</script>
						</table>
					</div>

					<?php
						if ($_POST['oculto'] == '2') {
							preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
							$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];

							$bloq = bloqueos($_SESSION['cedulausu'], $fechaf);

							if ($bloq >= 1) {

								/* The payment and its voucher (type 15, written through VoucherStore) are saved together or not at all. */
								$voucherKey = new \Modules\Contabilidad\Comprobante\ComprobanteKey(15, (int) $_POST['idcomp']);
								$draft = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::open($voucherKey, $fechaf, (string) $_POST['concepto'], replaces: true);
								$chequeTransferencia = $_POST['ncheque'] . $_POST['ntransfe'];
								$linkbd->begin_transaction();
								try {
									$id_pago = $_POST['idcomp'];
									$sqlr = "DELETE FROM tesopagotercerosvigant WHERE id_pago = $id_pago";
									mysqli_query($linkbd, $sqlr);
									$sqlr = "DELETE FROM tesopagotercerosvigant_det WHERE id_pago = $id_pago";
									mysqli_query($linkbd, $sqlr);
									$sqlr = "DELETE FROM tesopagotercerosvigant_retenciones WHERE id_egreso = $id_pago";
									mysqli_query($linkbd, $sqlr);

									//************CREACION DEL COMPROBANTE CONTABLE ************************
									$sqlr = "INSERT INTO tesopagotercerosvigant (`id_pago`, `tercero`, `banco`, `cheque`, `transferencia`, `valor`, `mes`, `concepto`, `cc`, `estado`, `fecha`) VALUES ($_POST[idcomp], '$_POST[tercero]', '$_POST[banco]', '$_POST[ncheque]', '$_POST[ntransfe]', $totalpagar, '$_POST[mes]', '" . $_POST['concepto'] . "', '$_POST[cc]', 'S', '$fechaf')";
									mysqli_query($linkbd, $sqlr);

									$cuentaDebRete = '';
									for ($x = 0; $x < count((array) $_POST['ddescuentos']); $x++) {

										$valorEgreso = (\App\LegacyNumber::of($_POST['totalDescuentos']) > 0) ? round(\App\LegacyNumber::of($_POST['dvalores'][$x]) - ((\App\LegacyNumber::divide($_POST['dvalores'][$x], $_POST['totalpago2'])) * \App\LegacyNumber::of($_POST['totalDescuentos'])), 2) : round(\App\LegacyNumber::of($_POST['dvalores'][$x]), 2);

										$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $_POST['dcontable'][$x], (string) $_POST['tercero'], (string) $_POST['dcc'][$x], $_POST['concepto'] . " - " . $_POST['dndescuentos'][$x], (float) $valorEgreso, 0.0, ['cheque' => $chequeTransferencia]));

										//*** Cuenta BANCO **
										$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $_POST['banco'], (string) $_POST['tercero'], (string) $_POST['dcc'][$x], $_POST['concepto'] . " - " . $_POST['dndescuentos'][$x], 0.0, (float) $valorEgreso, ['cheque' => $chequeTransferencia]));

										$tm = strlen($_POST['ddescuentos'][$x]);
										$sqlr = "INSERT INTO tesopagotercerosvigant_det (`id_pago`, `movimiento`, `tipo`, `valor`, `cuenta`, `estado`) VALUES ($_POST[idcomp], '" . substr($_POST['ddescuentos'][$x], 2, $tm - 2) . "', '" . $_POST['dtdescuentos'][$x] . "', " . $_POST['dvalores'][$x] . ", '" . $_POST['dcontable'][$x] . "','S')";
										mysqli_query($linkbd, $sqlr);

										$cuentaDebRete = $_POST['dcontable'][$x];
									}
									// Retenciones
									$cc = $_POST['cc'];
									$cantDescuentos = count((array) $_POST['ddescuentosRet']);
									for ($x = 0; $x < $cantDescuentos; $x++) {
										$dd = $_POST['ddescuentosRet'][$x];
										$sqlr = "select * from tesoretenciones, tesoretenciones_det where tesoretenciones_det.codigo=tesoretenciones.codigo and tesoretenciones.id='" . $dd . "' ORDER BY porcentaje DESC";

										$resdes = mysqli_query($linkbd, $sqlr);
										$valordes = 0;
										$valorProcentaje = 0;
										$idRetencion = '';

										while ($rowdes = ($resdes ? mysqli_fetch_assoc($resdes) : null)) {
											$valordes = 0;
											if ($idRetencion == $rowdes['codigo']) {
												$valorProcentaje = $val2 + $rowdes['porcentaje'];
											} else {
												$valorProcentaje = $rowdes['porcentaje'];
												$idRetencion = $rowdes['codigo'];
											}
											$nomDescuento = $_POST['dndescuentosRet'][$x];

											$codigoIngreso = $rowdes['conceptoingreso'];
											if ($codigoIngreso != "-1") {
												$codigoRetencion = $rowdes['conceptoingreso'];
												$rest = substr($rowdes['tipoconce'], -2);
												$val2 = $rowdes['porcentaje'];
											}

											$val2 = 0;
											$val2 = $rowdes['porcentaje'];

											$val3 = $_POST['ddesvaloresRet'][$x];
											$valordes = round((doubleVal($val2) / 100) * doubleVal($val3), 0);


											$sq = "select fechainicial from conceptoscontables_det where codigo='$codigoRetencion' and modulo='" . $rowdes['modulo'] . "' and tipo='$rest' and fechainicial<'$fechaf' and cuenta!='' order by fechainicial asc";
											$re = mysqli_query($linkbd, $sq);
											while ($ro = ($re ? mysqli_fetch_assoc($re) : null)) {
												$_POST['fechacausa'] = $ro["fechainicial"];
											}

											$sqlr = "select * from conceptoscontables_det where codigo='$codigoRetencion' and modulo='" . $rowdes['modulo'] . "' and cc='" . $cc . "' and tipo='$rest' and fechainicial='" . $_POST['fechacausa'] . "'";
											//echo $sqlr."<br>";
											$rst = mysqli_query($linkbd, $sqlr);
											$row1 = ($rst ? mysqli_fetch_assoc($rst) : null);

											if ($row1['cuenta'] != '' && doubleVal($valordes) > 0) {
												if ($valorProcentaje <= 100) {
													$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $row1['cuenta'], (string) $_POST['tercero'], (string) $cc, 'Descuento ' . $nomDescuento, 0.0, (float) $valordes));
													$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $cuentaDebRete, (string) $_POST['tercero'], (string) $cc, 'Descuento ' . $nomDescuento, (float) $valordes, 0.0));
												}
											}
										}
										$sqlrRet = "INSERT INTO tesopagotercerosvigant_retenciones(id_retencion, id_egreso, valor, estado) VALUES($dd, " . $_POST['idcomp'] . ", '" . $_POST['ddesvaloresRet'][$x] . "', 'S')";
										mysqli_query($linkbd, $sqlrRet);
									}
									\Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::save($voucherKey, $linkbd, \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($linkbd), (string) $_SESSION['cedulausu']));
									$linkbd->commit();
									$sql_funcion_auditoria = "SELECT id FROM teso_funciones WHERE nombre = 'Otros Egresos'";
									$row_funcion_auditoria = (($__q = mysqli_query($linkbd, $sql_funcion_auditoria)) ? mysqli_fetch_assoc($__q) : null);
									$conse = $_POST["idcomp"];
									$intFuncion = $row_funcion_auditoria["id"];
									insertAuditoria('teso_auditoria', "teso_funciones_id", $intFuncion, "Crear", $conse);
									echo "<script>despliegamodalm('visible','1','Se ha almacenado el Egreso con Exito');</script>";					
								} catch (\Modules\Contabilidad\Comprobante\InvalidComprobanteWrite $e) {
									$linkbd->rollback();
									\Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::forget($voucherKey);
									echo "<script>despliegamodalm('visible','2'," . json_encode('No se guardó el egreso: ' . $e->getMessage(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . ");</script>";
								} catch (\Throwable $e) {
									$linkbd->rollback();
									\Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::forget($voucherKey);
									throw $e;
								}
							} else {
								echo "<table class='inicio'><tr><td class='saludo1'><center><img src='imagenes/alert.png'>El mes se encuentra bloqueado</center></td></tr></table>";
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
			</form>
		</td>
	</tr>
	</div>
	</div>
</body>

</html>
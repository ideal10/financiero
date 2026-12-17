<?php
/**
 * RETIRED: a goods and services settlement now opens at
 * tesoreria/liquidaciones/bienes-servicios/ver/{number}
 * (app/Http/Controllers/Tesoreria/Recaudos/LiquidacionBienesServiciosController.php,
 * Modules\Tesoreria\BienesServicios), which does the same. This page only
 * forwards the menu option, old links and bookmarks there; the code below is
 * kept only as a record. See docs/es/liquidacion-bienes-servicios.md.
 */
$number = (int) ($_GET['idrecaudo'] ?? 0);
// Without a number the old route sent the browser home; ver/0 would now reach the screen.
header('Location: '.($number > 0 ? 'tesoreria/liquidaciones/bienes-servicios/ver/'.$number : 'principal/inicio'));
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
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 - Tesoreria</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet" />
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script>
		function validar() {
			document.form2.submit();
		}

		function buscater(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bt.value = '1';
				document.form2.submit();
			}
		}

		function agregardetalled() {
			if (document.form2.retencion.value != "" && document.form2.vporcentaje.value != "") {
				document.form2.agregadetdes.value = 1;
				document.form2.calculaRetencion.value = 1;
				document.form2.submit();
			} else {
				Swal.fire({
					icon: 'error',
					title: 'Error!',
					text: 'Falta informacion para poder Agregar',
					confirmButtonText: 'Continuar',
					confirmButtonColor: '#FF121A',
					timer: 2500
				});
			}
		}

		function eliminard(variable) {
			Swal.fire({
				icon: 'question',
				title: '¿Esta Seguro de Eliminar?',
				showDenyButton: true,
				confirmButtonText: 'Guardar',
				confirmButtonColor: '#01CC42',
				denyButtonText: 'Cancelar',
				denyButtonColor: '#FF121A',
			}).then(
				(result) => {
					if (result.isConfirmed) {
						document.form2.eliminad.value = variable;
						document.form2.calculaRetencion.value = 1;
						vvend = document.getElementById('eliminad');
						vvend.value = variable;
						document.form2.submit();
					} else if (result.isDenied) {
						Swal.fire({
							icon: 'info',
							title: 'No se elimino',
							confirmButtonText: 'Continuar',
							confirmButtonColor: '#FF121A',
							timer: 2500
						});
					}
				}
			)
		}

		function guardar() {
			ingresos2 = document.getElementsByName('dcoding[]');
			if (document.form2.fecha.value != '' && ingresos2.length > 0) {
				Swal.fire({
					icon: 'question',
					title: '¿Esta seguro guardar?',
					showDenyButton: true,
					confirmButtonText: 'Guardar',
					confirmButtonColor: '#01CC42',
					denyButtonText: 'Cancelar',
					denyButtonColor: '#FF121A',
				}).then(
					(result) => {
						if (result.isConfirmed) {
							document.form2.oculto.value = 2;
							document.form2.submit();
						} else if (result.isDenied) {
							Swal.fire({
								icon: 'info',
								title: 'No se guardo',
								confirmButtonText: 'Continuar',
								confirmButtonColor: '#FF121A',
								timer: 2500
							});
						}
					}
				)
			} else {
				Swal.fire({
					icon: 'error',
					title: 'Error!',
					text: 'Faltan datos para completar el registro',
					confirmButtonText: 'Continuar',
					confirmButtonColor: '#FF121A',
					timer: 2500
				});
				document.form2.fecha.focus();
				document.form2.fecha.select();
			}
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

		function despliegamodal2(_valor, _tip) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				if (_tip == '1') {
					document.getElementById('ventana2').src = "tercerosgral-ventana01.php?objeto=tercero&nobjeto=ntercero&nfoco=codingreso";
				} else {
					document.getElementById('ventana2').src = "bienesservicios-ventana01.php?ti=I&modulo=4";
				}
			}
		}

		function despliegaModalFuentes(_valor) {
			var codigo = document.getElementById('codingreso').value;
			if (codigo != "") {
				document.getElementById("bgventanamodal2").style.visibility = _valor;
				if (_valor == "hidden") {
					document.getElementById('ventana2').src = "";
				} else {
					if (codigo != "") {
						document.getElementById('ventana2').src = "bienesserviciosfuentes-ventana.php?codigo=" + codigo;
					} else {
						Swal.fire({
							icon: 'error',
							title: 'Error!',
							text: 'Seleccione primero el código de ingreso',
							confirmButtonText: 'Continuar',
							confirmButtonColor: '#FF121A',
							timer: 2500
						});
					}
				}
			} else {
				Swal.fire({
					icon: 'error',
					title: 'Error!',
					text: 'Seleccione primero el código de ingreso',
					confirmButtonText: 'Continuar',
					confirmButtonColor: '#FF121A',
					timer: 2500
				});
			}
		}

		function cambiovigencia() {
			let anno = document.getElementById('fc_1198971545').value.split("/");
			document.getElementById('vigencia').value = anno[2];
		}

		function printPDF() {
			console.log();
			document.form2.action = "teso-liquidabienesserviciosverPdf.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
			//teso-liquidabienesserviciosverPdf.php?idrecaudo=
		}
	</script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="location.href='teso-liquidabienesservicios.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="location.href='teso-liquidabienesserviciosbuscar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="printPDF()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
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
	<?php
	if ($_POST['oculto'] == "") {
		$_POST['vigencia'] = date('Y');
		$_POST['dcoding'] = [];
		$_POST['dncoding'] = [];
		$_POST['dfuente'] = [];
		$_POST['dvalores'] = [];
		$check1 = "checked";
		$fec = date("d/m/Y");

		$sqlr = "SELECT cuentacaja FROM tesoparametros";
		$res = mysqli_query($linkbd, $sqlr);
		while ($row = ($res ? mysqli_fetch_row($res) : null)) {
			$_POST['cuentacaja'] = $row[0];
		}
		$consec = selconsecutivo('tesobienesservicios', 'id_recaudo');
		$_POST['idcomp'] = $consec;
		$_POST['fecha'] = date("d/m/Y");
		$_POST['valor'] = 0;

		$sqlrt = "SELECT id_retencion, porcentaje, valor FROM tesobienesservicios_retenciones WHERE id_orden = '" . $_GET['idrecaudo'] . "'";
		$resrt = mysqli_query($linkbd, $sqlrt);
		while ($rowrt = ($resrt ? mysqli_fetch_row($resrt) : null)) {
			$codrete = '';
			if (strlen($rowrt[0]) > 1) {
				$codrete = $rowrt[0];
			} else {
				$codrete = '0' . $rowrt[0];
			}
			$_POST['ddescuentos'][] = $codrete;
			$_POST['dporcentajes'][] = $rowrt[1];
			$_POST['ddesvalores'][] = $rowrt[2];
			$_POST['ddestipo'][] = 'L';
			$sqlnr = "SELECT nombre FROM tesoretenciones WHERE codigo = '$codrete'";
			$resnr = mysqli_query($linkbd, $sqlnr);
			$rownr = ($resnr ? mysqli_fetch_row($resnr) : null);
			$_POST['dndescuentos'][] = $rownr[0];
		}
	}

	if ($_POST['tabgroup1']) {
		switch ($_POST['tabgroup1']) {
			case 1:
				$check1 = 'checked';
				break;
			case 2:
				$check2 = 'checked';
				break;
		}
	} else {
		$check1 = "checked";
	}
	?>
	<form name="form2" method="post" action="">
		<?php

		$idrecaudo = $_GET['idrecaudo'];
		$sqlrg = "SELECT * FROM tesobienesservicios WHERE id_recaudo = '$idrecaudo'";
		$resg = mysqli_query($linkbd, $sqlrg);
		$rowg = ($resg ? mysqli_fetch_row($resg) : null);


		$sqlrdet = "SELECT * FROM tesobienesservicios_det WHERE id_recaudo = '$idrecaudo'";
		$resdet = mysqli_query($linkbd, $sqlrdet);
		$rowdet = ($resdet ? mysqli_fetch_row($resdet) : null);


		$sql = "SELECT * FROM tesoingresos_ventas WHERE codigo = '$rowdet[2]' AND estado='S' ORDER BY codigo";
		$row = (($__q = mysqli_query($linkbd, $sql)) ? mysqli_fetch_row($__q) : null);

		if ($row[0] != '') {
			$ningreso = $row[1];
			if ($row[6] == 'N') {
				$causacion = 2;
			} else {
				$causacion = 1;
			}
		}

		$nresul = buscatercero($rowg[4]);
		if ($nresul != '') {
			$_POST['ntercero'] = $nresul;
		} else {
			$_POST['ntercero'] = "";
		}

		$sqlrncod = "SELECT * FROM ccpet_fuentes_cuipo WHERE codigo_fuente = '$rowdet[6]'";
		$resncod = mysqli_query($linkbd, $sqlrncod);
		$rowncod = ($resncod ? mysqli_fetch_row($resncod) : null);


		?>
		<div class="tabs" style="height:75%; width:99.7%">
			<div class="tab">
				<input type="radio" id="tab-1" name="tabgroup1" value="1" <?php echo $check1; ?>>
				<label id="clabel" for="tab-1">Orden de pago</label>
				<div class="content" style="overflow:hidden;">
					<table class="inicio ancho">
						<tr>
							<td class="titulos" colspan="2">Liquidar Bienes y Servicios</td>
							<td class="cerrar" style="width:7%" onClick="location.href='teso-principal.php'">Cerrar</td>
						</tr>
						<tr>
							<td>
								<table>
									<tr>
										<td style="width:12%;" class="saludo1">Numero Liquidación:</td>
										<td style="width:7%;">
											<input type="text" name="idcomp" value="<?php echo $_GET['idrecaudo'] ?>" onKeyUp="return tabular(event,this) " readonly>
										</td>
										<td style="width:5%;" class="saludo1">Fecha:</td>
										<td style="width:10%;">
											<input type="text" name="fecha" id="fc_1198971545" title="DD/MM/YYYY" value="<?php echo $rowg[2]; ?>" style="width:100%;" onKeyUp="return tabular(event,this) " maxlength="10" class="colordobleclik" autocomplete="off" " readonly> 
											</td>
											<td style=" width:5%;" class="saludo1">Vigencia:
										</td>
										<td style="width:10%;">
											<input type="text" id="vigencia" name="vigencia" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" style="width:100%;" value="<?php echo $rowg[3] ?>" onClick="document.getElementById('tipocta').focus();document.getElementById('tipocta').select();" readonly>
										</td>
										<td style="width:10%;" class="saludo1">Causacion Contable:</td>
										<td style="width:0%;">
											<?php
											if ($causacion == '1') {
												$causacionn = "Si";
											} else {
												$causacionn = "No";
											}
											?>
											<input type="text" name="causacion" value="<?php echo $causacionn ?>" onKeyUp="return tabular(event,this) " readonly>
										</td>
									<tr>
									<tr>
										<td class="saludo1">Concepto Liquidacion:</td>
										<td colspan="9">
											<input type="text" name="concepto" value="<?php echo $rowg[6] ?>" style="width:100%;" onKeyUp="return tabular(event,this)" readonly>
										</td>
									</tr>
									<tr>
										<td class="saludo1">Contribuyente: </td>
										<td>
											<input type="text" name="tercero" value="<?php echo $rowg[4] ?>" style="width:100%;" onKeyUp="return tabular(event,this)" class="colordobleclik" autocomplete="off" readonly>
										</td>
										<td colspan="8">
											<input type="text" id="ntercero" name="ntercero" value="<?php echo $_POST['ntercero'] ?>" style="width:100%;" onKeyUp="return tabular(event,this)" readonly>
										</td>
									</tr>

								</table>
							</td>
						</tr>
					</table>
					<?php
					//***** busca tercero
					if ($_POST['bt'] == '1') {
						$nresul = buscatercero($_POST['tercero']);
						if ($nresul != '') {
							$_POST['ntercero'] = $nresul;
							echo "
									<script>
										document.getElementById('codingreso').focus();
										document.getElementById('codingreso').select();
									</script>";
						} else {
							$_POST['ntercero'] = "";
							echo "
									<script>
										Swal.fire({
											icon: 'error',
											title: 'Error!',
											text: 'Tercero Incorrecto o no Existe',
											confirmButtonText: 'Continuar',
											confirmButtonColor: '#FF121A',
											timer: 2500
										});
										document.form2.tercero.focus();	
									</script>";
						}
					}
					//*** ingreso
					?>
					<div class="subpantallac7" style="height:45%; width:99.5%; overflow-x:hidden;">
						<table class="inicio">
							<tr>
								<td colspan="7" class="titulos">Detalle Liquidacion Recaudos</td>
							</tr>
							<tr class="titulos2">
								<td style="width: 5%;">C&oacute;digo</td>
								<td>Ingreso</td>
								<td style="width: 10%;">Centro Costo</td>
								<td style="width: 15%;">Fuente</td>
								<td style="width: 15%;">Valor</td>
								<td style="width: 15%;">Iva</td>
								<td style="width: 15%;">Total</td>
							</tr>
							<?php
							$_POST['totalc'] = 0;
							$_POST['detalle'] = [];
							$iter = 'saludo1a';
							$iter2 = 'saludo2';

							$sqlrdet = "SELECT * FROM tesobienesservicios_det WHERE id_recaudo = '$idrecaudo'";
							$resdet = mysqli_query($linkbd, $sqlrdet);
							$x = 0;
							while ($rowdet = ($resdet ? mysqli_fetch_array($resdet) : null)) {
								$idrec = $rowdet[2];
								$ni = $ningreso;
								$cc = $rowdet[5] . ' - ' . $row[1];
								$fuente = $rowdet[6];
								$valor = $rowdet[3];
								$valiva = $rowdet[7];
								$totalgr = $valor + $valiva;
								$total = $total + $totalgr;
								$sqlr = "SELECT * FROM centrocosto WHERE estado='S' and id_cc = '$rowdet[5]'";
								$res = mysqli_query($linkbd, $sqlr);
								$row = ($res ? mysqli_fetch_row($res) : null);

								echo '
										<input type="hidden" name="detalle[' . $x . '][codigo]" value="' . $idrec . '">
										<input type="hidden" name="detalle[' . $x . '][ingreso]" value="' . $ni . '">
										<input type="hidden" name="detalle[' . $x . '][centro_costo]" value="' . $cc . '">
										<input type="hidden" name="detalle[' . $x . '][fuente]" value="' . $fuente . '">
										<input type="hidden" name="detalle[' . $x . '][valor]" value="' . $valor . '">
										<input type="hidden" name="detalle[' . $x . '][valiva]" value="' . $valiva . '">
										<input type="hidden" name="detalle[' . $x . '][totalgr]" value="' . $totalgr . '">
										<tr class=' . $iter . '>
											<td>' . $idrec . '</td>
											<td>' . $ni . '</td>
											<td>' . $cc . '</td>
											<td>' . $fuente . '</td>
											<td style="text-align:right;">$' . number_format((float) ($valor ?? 0), 2, ".", ",") . '</td>
											<td style="text-align:right;">$' . number_format((float) ($valiva ?? 0), 2, ".", ",") . '</td>
											<td style="text-align:right;">$' . number_format((float) ($totalgr ?? 0), 2, ".", ",") . '</td>
										</tr>';

								$aux = $iter;
								$iter = $iter2;
								$iter2 = $aux;
								$_POST['totalc'] = \App\LegacyNumber::of($_POST['totalc']) + $totalgr;
								$x++;
							}
							$resultado = convertir($_POST['totalc']);
							$totalf = number_format((float) ($total ?? 0), 2, ".", ",");
							$letras = $resultado . " Pesos";
							echo "
										<input type='hidden' name='totalcf' value='$total' readonly >
										<input type='hidden' name='totalc' value='$_POST[totalc]'>
										
										<tr>
											<td class='saludo2' colspan='6'  style='text-align:right;'>Total</td>
											
											<td class='saludo1' style='text-align:right;'>$$totalf</td>
										</tr>
										<tr>
											<td class='saludo1'>Son:</td>
											<td colspan='5'>
												<input name='letras' type='text' value='$letras' readonly>
											</td>
										</tr>";
							?>
						</table>
					</div>
				</div>
			</div>
			<div class="tab">
				<input type="radio" id="tab-2" name="tabgroup1" value="2" <?php echo $check2; ?>>
				<label id="clabel" for="tab-2">Retenciones</label>
				<div class="content" style="overflow-x:hidden;">
					<?php
					if (!$_POST['calculaRetencion']) {
						$_POST['calculaRetencion'] = 0;
					}
					?>
					<table class="inicio ancho">
						<tr>
							<td class="titulos" colspan="10">Retenciones</td>
							<td class="cerrar" style="width:7%" onClick="location.href='teso-principal.php'">Cerrar</td>
						</tr>
						<tr>
							<td class="saludo1" style="width:12%;">Retencion y Descuento:</td>
							<td style="width:15%;">
								<select name="retencion" onChange="validar()" onKeyUp="return tabular(event,this)">
									<option value="">Seleccione ...</option>
									<?php
									$sqlr = "SELECT * FROM tesoretenciones WHERE estado='S'";
									$res = mysqli_query($linkbd, $sqlr);
									while ($row = ($res ? mysqli_fetch_row($res) : null)) {
										if ("$row[0]" == $_POST['retencion']) {
											echo "<option value='$row[0]' SELECTED>$row[1] - $row[2]</option>";
											$_POST['nretencion'] = $row[1] . " - " . $row[2];
											if ($_POST['porcentaje'] == '') {
												$_POST['porcentaje'] = $row[5];
											}
										} else {
											echo "<option value='$row[0]'>$row[1] - $row[2]</option>";
										}
									}
									?>
								</select>
								<input type="hidden" value="<?php echo $_POST['nretencion'] ?>" name="nretencion">
							</td>
							<input type="hidden" id="contador" name="contador" value="<?php echo $_POST['contador']; ?>">
							<input type="hidden" id="oculto12" name="oculto12" value="<?php echo $_POST['oculto12']; ?>">
							<input type="hidden" name="estado" value="<?php echo $_POST['estado']; ?>">
							<td style="width:8%;" class="saludo1">Porcentaje:</td>
							<td style="width:6%;"><input type="text" d="porcentaje" name="porcentaje" value="<?php echo $_POST['porcentaje'] ?>"></td>
							<td class="saludo1" style="width:4%;">Valor:</td>
							<td style="width:10%;">
								<input type="text" id="vporcentaje" name="vporcentaje" value="<?php echo $_POST['vporcentaje'] ?>">
								<input type="hidden" name="calculaRetencion" id="calculaRetencion" value="<?php echo $_POST['calculaRetencion'] ?>">
							</td>
							<td><input type='hidden' id="totaldes" name="totaldes" value="<?php echo $_POST['totaldes'] ?>" readonly></td>
							<td colspan="2" style="padding-bottom:0px"><em class="botonflechaverde" onClick="agregardetalled();">Agregar</em></td>
						</tr>
						<input type="hidden" name="agregadetdes" value="0">
						<?php
						if (\App\LegacyNumber::of($_POST['calculaRetencion']) == 0) {
							//$_POST['ddescuentos'] = [];
							//$_POST['dndescuentos'] = [];
							//$_POST['dporcentajes'] = [];
							//$_POST['ddesvalores'] = [];

							$valorRetencion = 0;
							$sqlrRetencion = "SELECT idretencion, porcentaje FROM ccpetdc_retenciones WHERE iddestino = '$_POST[idDestinoCompra]'";
							$resRetencion = mysqli_query($linkbd, $sqlrRetencion);
							while ($rowRetencion = ($resRetencion ? mysqli_fetch_row($resRetencion) : null)) {
								$sqlr = "SELECT iva FROM tesoretenciones WHERE id = '$rowRetencion[0]' AND estado = 'S'";
								$res = mysqli_query($linkbd, $sqlr);
								$row = ($res ? mysqli_fetch_row($res) : null);
								if ($row[0] == 1) {
									$valorRetencion = round((doubleVal($_POST['iva']) * doubleVal($rowRetencion[1])) / 100);
								} else {
									$valorRetencion = round((doubleVal($_POST['base']) * doubleVal($rowRetencion[1])) / 100);
								}


								$_POST['ddescuentos'][] = $rowRetencion[0];
								$_POST['dndescuentos'][] = buscaRetencionConCodigo($rowRetencion[0]);
								$_POST['dporcentajes'][] = $rowRetencion[1];
								$_POST['ddesvalores'][] = $valorRetencion;
							}
						}
						$_POST['valoregreso'] = $total;
						$_POST['valorretencion'] = $_POST['totaldes'];
						$_POST['valorcheque'] = doubleVal($_POST['valoregreso']) - doubleVal($_POST['valorretencion']);
						if ($_POST['eliminad'] != '') {
							$posi = $_POST['eliminad'];
							unset($_POST['ddescuentos'][$posi]);
							unset($_POST['dndescuentos'][$posi]);
							unset($_POST['dporcentajes'][$posi]);
							unset($_POST['ddesvalores'][$posi]);
							$_POST['ddescuentos'] = is_array($_POST['ddescuentos']) ? array_values($_POST['ddescuentos']) : null;
							$_POST['dndescuentos'] = is_array($_POST['dndescuentos']) ? array_values($_POST['dndescuentos']) : null;
							$_POST['dporcentajes'] = is_array($_POST['dporcentajes']) ? array_values($_POST['dporcentajes']) : null;
							$_POST['ddesvalores'] = is_array($_POST['ddesvalores']) ? array_values($_POST['ddesvalores']) : null;
						}
						if ($_POST['agregadetdes'] == '1') {
							$_POST['ddescuentos'][] = $_POST['retencion'];
							$_POST['dndescuentos'][] = $_POST['nretencion'];
							$_POST['dporcentajes'][] = $_POST['porcentaje'];
							$_POST['ddesvalores'][] = $_POST['vporcentaje'];
							$_POST['agregadetdes'] = '0';
							echo "
									<script>
										document.form2.porcentaje.value = '';
										document.form2.vporcentaje.value = 0;	
										document.form2.retencion.value = '';	
									</script>";
						}
						?>
					</table>
					<table class="inicio" style="overflow:scroll">
						<tr>
							<td class="titulos">Descuento</td>
							<td class="titulos">%</td>
							<td class="titulos">Valor</td>
							<td class="titulos2"><img src="imagenes/del.png"><input type='hidden' name='eliminad' id='eliminad'></td>
						</tr>
						<?php
						$totaldes = 0;
						$iter = 'saludo1a';
						$iter2 = 'saludo2';
						$sqlrd = "SELECT * FROM tesobienesservicios_retenciones WHERE id_orden = '$_GET[idrecaudo]'";
						$result = mysqli_query($linkbd, $sqlrd);
						$row = ($result ? mysqli_fetch_row($result) : null);

						if (isset($_POST['ddescuentos'])) {
							for ($x = 0; $x < count((array) $_POST['ddescuentos']); $x++) {
								echo "
										<input type='hidden' name='dndescuentos[]' value='" . $_POST['dndescuentos'][$x] . "'>
										<input type='hidden' name='ddescuentos[]' value='" . $_POST['ddescuentos'][$x] . "' >
										<input type='hidden' name='dporcentajes[]' value='" . $_POST['dporcentajes'][$x] . "'>
										<input type='hidden' name='ddesvalores[]' value='" . $_POST['ddesvalores'][$x] . "'>
										<tr class='$iter'>
											<td>" . $_POST['dndescuentos'][$x] . "</td>
											<td>" . $_POST['dporcentajes'][$x] . "</td>
											<td>" . $_POST['ddesvalores'][$x] . "</td>
											<td><a href='#' onclick='eliminard($x)'><img src='imagenes/del.png'></a></td>
										</tr>";
								$totaldes = $totaldes + (\App\LegacyNumber::of($_POST['ddesvalores'][$x]));
								$aux = $iter;
								$iter = $iter2;
								$iter2 = $aux;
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
						$_POST['valorcheque'] = doubleVal($_POST['valoregreso']) - doubleVal($_POST['valorretencion']);
						?>
						<input type="hidden" name="valorcheque" value="<?php echo $_POST['valorcheque'] ?>">
					</table>
				</div>
			</div>
		</div>
		<?php
		if ($_POST['oculto'] == '2') {
			preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
			$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
			$bloq = bloqueos($_SESSION['cedulausu'], $fechaf);
			if ($bloq >= 1) {
				$consec = selconsecutivo('tesobienesservicios', 'id_recaudo');
				if ($_POST['causacion'] == '2') {
					$_POST['concepto'] = "ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE - " . $_POST['concepto'];
				}
				$sqlr = "INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES ($consec, 41, '$fechaf', '" . strtoupper($_POST['concepto']) . "', 0, $_POST[totalc], $_POST[totalc], 0, '1')";
				mysqli_query($linkbd, $sqlr);

				//******************* DETALLE DEL COMPROBANTE CONTABLE *********************
				if ($_POST['causacion'] != '2') {
					for ($x = 0; $x < count((array) $_POST['dcoding']); $x++) {
						$cuentaiva = '';
						$sql1 = "SELECT * FROM conceptoscontables_det WHERE modulo = '4' AND tipo = 'C' AND fechainicial < '$fechaf' AND cc='" . $_POST['dncc'][$x] . "' AND codigo = '" . $_POST['dvconcepto'][$x] . "'AND cuenta != '' ORDER BY fechainicial asc";
						$res1 = mysqli_query($linkbd, $sql1);
						while ($row1 = ($res1 ? mysqli_fetch_row($res1) : null)) {
							if ($row1[6] == 'S') {
								$valordeb = $_POST['dvalores'][$x];
								$valorcred = 0;
								$cuentaiva = $row1[4];
							} else {
								$valorcred = $_POST['dvalores'][$x];
								$valordeb = 0;
							}
							$sqlv = "INSERT INTO comprobante_det (id_comp,cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia) VALUES ('41 $consec', '" . $row1[4] . "', '" . $_POST['tercero'] . "', '" . $row1[5] . "', 'Causacion " . strtoupper($_POST['dncoding'][$x]) . "', '', " . $valordeb . ", " . $valorcred . ", '1', '" . $_POST['vigencia'] . "')";
							mysqli_query($linkbd, $sqlv);
						}
						//IVA
						$sqliva = "SELECT porcentaje FROM conceptoscontables WHERE modulo = '4' AND tipo = 'IV' AND codigo = '" . $_POST['dconciva'][$x] . "'";
						$resiva = mysqli_query($linkbd, $sqliva);
						$rowiva = ($resiva ? mysqli_fetch_row($resiva) : null);
						$valporiva = $rowiva[0];
						$valtotaliva = floatval($_POST['dvalores'][$x]) * (floatval($valporiva) / 100);
						if ($valtotaliva > 0) {
							$sql2 = "SELECT  * FROM conceptoscontables_det WHERE credito = 'S' AND modulo = '4' AND tipo = 'IV' AND fechainicial < '$fechaf' AND cc = '" . $_POST['dncc'][$x] . "' AND codigo = '" . $_POST['dconciva'][$x] . "'AND cuenta != '' ORDER BY fechainicial asc";
							$res2 = mysqli_query($linkbd, $sql2);
							$row2 = ($res2 ? mysqli_fetch_row($res2) : null);

							$sqlv = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia) VALUES ('41 $consec', '" . $row2[4] . "', '" . $_POST['tercero'] . "', '" . $row2[5] . "', 'IVA " . $_POST['dconciva'][$x] . " " . strtoupper($_POST['dncoding'][$x]) . "', '', 0, $valtotaliva, '1', '" . $_POST['vigencia'] . "')";
							mysqli_query($linkbd, $sqlv);

							$sqlv = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia) VALUES ('41 $consec', '$cuentaiva', '" . $_POST['tercero'] . "', '" . $row2[5] . "', 'IVA " . $_POST['dconciva'][$x] . " " . strtoupper($_POST['dncoding'][$x]) . "', '', $valtotaliva, 0, '1', '" . $_POST['vigencia'] . "')";
							mysqli_query($linkbd, $sqlv);
						}
						//Retenciones
						for ($xy = 0; $xy < count((array) $_POST['ddescuentos']); $xy++) {
							$codrete = substr($_POST['dndescuentos'][$xy], 0, 2);
							$sql3 = "SELECT * FROM conceptoscontables_det WHERE debito = 'S' AND modulo = '4' AND tipo = 'RI' AND fechainicial < '$fechaf' AND cc = '" . $_POST['dncc'][$x] . "' AND codigo = '$codrete' AND cuenta != ''";
							$res3 = mysqli_query($linkbd, $sql3);
							$row3 = ($res3 ? mysqli_fetch_row($res3) : null);

							$sqlr = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia) VALUES ('41 $consec', '" . $row3[4] . "', '" . $_POST['tercero'] . "', '" . $row3[5] . "', 'Retención $codrete " . strtoupper($_POST['dncoding'][$x]) . "', '', " . $_POST['ddesvalores'][$xy] . ", 0, '1', '" . $_POST['vigencia'] . "')";
							mysqli_query($linkbd, $sqlr);

							$sqlr = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia) VALUES ('41 $consec', '$cuentaiva', '" . $_POST['tercero'] . "', '" . $row3[5] . "', 'Retención $codrete " . strtoupper($_POST['dncoding'][$x]) . "', '', 0, " . $_POST['ddesvalores'][$xy] . ", '1', '" . $_POST['vigencia'] . "')";
							mysqli_query($linkbd, $sqlr);
						}
					}
				}
				//************ insercion de cabecera recaudos ************
				$sqlr = "INSERT INTO tesobienesservicios (id_recaudo, id_comp, fecha, vigencia, tercero, valortotal, concepto, estado, cc, tipo_causacion) VALUES ($consec, $consec, '$fechaf', " . $_POST['vigencia'] . ", '$_POST[tercero]', '$_POST[totalc]', '" . strtoupper($_POST['concepto']) . "', 'S', '" . $_POST['cc'] . "','" . $_POST['causacion'] . "')";
				mysqli_query($linkbd, $sqlr);
				//$idrec=mysqli_insert_id($linkbd); 
				//************** insercion de consignaciones **************
				for ($x = 0; $x < count((array) $_POST['dcoding']); $x++) {
					$sqlr = "INSERT INTO tesobienesservicios_det (id_recaudo, ingreso, valor, estado, cc, fuente) VALUES ($consec, '" . $_POST['dcoding'][$x] . "', " . $_POST['dvalores'][$x] . ", 'S', '" . $_POST['dncc'][$x] . "', '" . $_POST['dfuente'][$x] . "')";
					if (!mysqli_query($linkbd, $sqlr)) {
						echo "<table class='inicio'><tr><td class='saludo1'><center><font color=blue><img src='imagenes/alert.png'> Manejador de Errores de la Clase BD<br><font ></font></font><br><p align=center>No se pudo ejecutar la petición: <br><font color=red><b>$sqlr</b></font></p>";
						echo "Ocurrió el siguiente problema:<br>";
						echo "<pre>";
						echo "</pre></center></td></tr></table>";
					} else {
						echo "
								<script>
									Swal.fire({
										icon: 'success',
										title: 'Se ha almacenado el Recaudo con Exito',
										confirmButtonText: 'Continuar',
										confirmButtonColor: '#FF121A',
										timer: 3000
									})
								</script>";
					}
				}
				for ($x = 0; $x < count((array) $_POST['ddescuentos']); $x++) {
					$sqlr = "INSERT INTO tesobienesservicios_retenciones (id_retencion, id_orden, porcentaje, valor, estado, causacion, pasa_ppto) VALUES ('" . $_POST['ddescuentos'][$x] . "', $consec, '" . $_POST['dporcentajes'][$x] . "', " . $_POST['ddesvalores'][$x] . ", 'S', '$causacion', '$estado')";
					mysqli_query($linkbd, $sqlr);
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
								timer: 2500
							});
						</script>";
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
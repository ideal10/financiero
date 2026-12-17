<?php
/**
 * RETIRED: Tesorería > Liquidación bienes y servicios (crear) now lives at
 * tesoreria/liquidaciones/bienes-servicios/crear
 * (app/Http/Controllers/Tesoreria/Recaudos/LiquidacionBienesServiciosController.php,
 * Modules\Tesoreria\BienesServicios), which does the same. This page only
 * forwards the menu option, old links and bookmarks there; the code below is
 * kept only as a record. See docs/es/liquidacion-bienes-servicios.md.
 */
header('Location: tesoreria/liquidaciones/bienes-servicios/crear');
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

		function agregardetalle() {
			if (document.form2.codingreso.value != "" && parseFloat(document.form2.valor.value) > 0 && document.form2.cc.value != "") {
				document.form2.agregadet.value = 1;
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

		function eliminar(variable) {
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
						document.form2.elimina.value = variable;
						vvend = document.getElementById('elimina');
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
		<button type="button" onclick="location.href='teso-liquidabienesservicios.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
			<span>Nuevo</span>
			<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
				<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
			</svg>
		</button>
		<button type="button" onclick="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
			<span>Guardar</span>
			<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
				<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
			</svg>
		</button>
		<button type="button" onclick="location.href='teso-liquidabienesserviciosbuscar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
			<span>Buscar</span>
			<svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
				<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
			</svg>
		</button>
		<button type="button" onclick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
			<span class="group-hover:text-white">Agenda</span>
			<svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
				<path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z"></path>
			</svg>
		</button>
		<button type="button" onclick="window.open('teso-principal');" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
			<span>Nueva ventana</span>
			<svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
				<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z">
				</path>
			</svg>
		</button>
		<button type="button" onclick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
			<span class="group-hover:text-white">Duplicar pantalla</span>
			<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
				<path
					d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z">
				</path>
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
		//***** busca tercero
		if ($_POST['bt'] == '1') {
			$nresul = buscatercero($_POST['tercero']);
			if ($nresul != '') {
				$_POST['ntercero'] = $nresul;
			} else {
				$_POST['ntercero'] = "";
			}
		}
		//******** busca ingreso *****
		if ($_POST['bin'] == '1') {
			$sql = "SELECT * FROM tesoingresos_ventas WHERE codigo = '" . $_POST['codingreso'] . "' AND estado='S' ORDER BY codigo";
			$row = (($__q = mysqli_query($linkbd, $sql)) ? mysqli_fetch_row($__q) : null);
			if ($row[0] != '') {
				$_POST['ningreso'] = $row[1];
				$_POST['iva19'] = $row[6];
				if ($row[6] == 'N') {
					$_POST['causacion'] = 2;
				} else {
					$_POST['causacion'] = 1;
				}
			} else {
				$_POST['ningreso'] = "";
				$_POST['codingreso'] = "";
				$_POST['iva19'] = '';
				echo "
						<script>
							document.getElementById('valfocus').value='2';
							Swal.fire({
								icon: 'error',
								title: 'Error!',
								text: 'Codigo Ingresos Incorrecto',
								confirmButtonText: 'Continuar',
								confirmButtonColor: '#FF121A',
								timer: 2500
							});
						</script>";
			}
		}
		?>
		<input type="hidden" id="iva19" name="iva19" value="<?php echo $_POST['iva19'] ?>">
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
											<input type="text" name="idcomp" value="<?php echo $_POST['idcomp'] ?>" onKeyUp="return tabular(event,this) " readonly>
										</td>
										<td style="width:5%;" class="saludo1">Fecha:</td>
										<td style="width:10%;">
											<input type="text" name="fecha" id="fc_1198971545" title="DD/MM/YYYY" value="<?php echo $_POST['fecha']; ?>" style="width:100%;" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" onDblClick="displayCalendarFor('fc_1198971545');" class="colordobleclik" autocomplete="off" onchange="cambiovigencia()">
										</td>
										<td style="width:5%;" class="saludo1">Vigencia:</td>
										<td style="width:10%;">
											<input type="text" id="vigencia" name="vigencia" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" style="width:100%;" value="<?php echo $_POST['vigencia'] ?>" onClick="document.getElementById('tipocta').focus();document.getElementById('tipocta').select();" readonly>
										</td>
										<td style="width:10%;" class="saludo1">Causacion Contable:</td>
										<td style="width:10%;">
											<select name="causacion" id="causacion" onKeyUp="return tabular(event,this)" style="width:100%;">
												<option value="1" <?php if ($_POST['causacion'] == '1') echo "SELECTED"; ?>>Si</option>
												<option value="2" <?php if ($_POST['causacion'] == '2') echo "SELECTED"; ?>>No</option>
											</select>
										</td>
										<td class="saludo1">Centro Costo:</td>
										<td>
											<select name="cc" onChange="validar()" onKeyUp="return tabular(event,this)" style="width:100%;">
												<option value="">Seleccione ...</option>
												<?php
												$sqlr = "SELECT * FROM centrocosto WHERE estado='S' ORDER BY id_cc";
												$res = mysqli_query($linkbd, $sqlr);
												while ($row = ($res ? mysqli_fetch_row($res) : null)) {
													if ("$row[0]" == $_POST['cc']) {
														echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
													} else {
														echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
													}
												}
												?>
											</select>
										</td>
									</tr>
									<tr>
										<td class="saludo1">Concepto Liquidacion:</td>
										<td colspan="9">
											<input type="text" name="concepto" value="<?php echo $_POST['concepto'] ?>" style="width:100%;" onKeyUp="return tabular(event,this)">
										</td>
									</tr>
									<tr>
										<td class="saludo1">Contribuyente: </td>
										<td>
											<input type="text" name="tercero" value="<?php echo $_POST['tercero'] ?>" style="width:100%;" onchange="buscater(event)" onKeyUp="return tabular(event,this)" onDblClick="mypop=window.open('terceros-ventana.php?ti=1','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=700px,height=500px');mypop.focus();" class="colordobleclik" autocomplete="off">
										</td>
										<td colspan="8">
											<input type="text" id="ntercero" name="ntercero" value="<?php echo $_POST['ntercero'] ?>" style="width:100%;" onKeyUp="return tabular(event,this)" readonly>
											<input type="hidden" value="0" name="bt">
											<input type="hidden" id="cb" name="cb" value="<?php echo $_POST['cb'] ?>">
											<input type="hidden" id="ct" name="ct" value="<?php echo $_POST['ct'] ?>">
											<input type="hidden" value="1" name="oculto" id="oculto">
											<input type="hidden" name="cobrorecibo" value="<?php echo $_POST['cobrorecibo'] ?>">
											<input type="hidden" name="vcobrorecibo" value="<?php echo $_POST['vcobrorecibo'] ?>">
											<input type="hidden" name="tcobrorecibo" value="<?php echo $_POST['tcobrorecibo'] ?>">
										</td>
									</tr>
									<tr>
										<td class="saludo1">Cod Ingreso:</td>
										<td>
											<input type="text" id="codingreso" name="codingreso" value="<?php echo $_POST['codingreso'] ?>" style="width:100%;" onKeyUp="return tabular(event,this)" onchange="buscaing(event)" onDblClick="despliegamodal2('visible','2');" class="colordobleclik" autocomplete="off">
										</td>
										<td colspan="8">
											<input type="hidden" name="bin" value="0">
											<input type="text" name="ningreso" id="ningreso" value="<?php echo $_POST['ningreso'] ?>" style="width:100%;" readonly>
											<input type="hidden" name="conciva" value="<?php echo $_POST['conciva'] ?>">
											<input type="hidden" name="vconcepto" value="<?php echo $_POST['vconcepto'] ?>">
										</td>
									</tr>
									<tr>
										<td class="saludo1">Fuente:</td>
										<td>
											<input type="text" id="fuente" name="fuente" value="<?php echo $_POST['fuente'] ?>" style="width:100%;" onDblClick="despliegaModalFuentes('visible')" title="Listado de fuentes" class="colordobleclik" autocomplete="off">
										</td>
										<td colspan="8">
											<input type="text" name="nfuente" id="nfuente" value="<?php echo $_POST['nfuente'] ?>" style="width:100%;" readonly>
										</td>
									</tr>
									<tr>
										<td class="saludo1">Valor:</td>
										<td>
											<input type="text" id="valor" name="valor" value="<?php echo $_POST['valor'] ?>" style="width:100%;" onKeyDown="return tabular(event,this)">
										</td>
										<td colspan="2" style="padding-bottom:0px"><em class="botonflechaverde" onClick="agregardetalle();">Agregar</em></td>
										<input type="hidden" value="0" name="agregadet">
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
								<td colspan="8" class="titulos">Detalle Liquidacion Recaudos</td>
							</tr>
							<tr class="titulos2">
								<td style="width: 5%;">C&oacute;digo</td>
								<td>Ingreso</td>
								<td style="width: 10%;">Centro Costo</td>
								<td style="width: 15%;">Fuente</td>
								<td style="width: 15%;">Valor</td>
								<td style="width: 15%;">Iva</td>
								<td style="width: 15%;">Total</td>
								<td style="width: 5%;">
									<img src="imagenes/del.png">
									<input type='hidden' name='elimina' id='elimina'>
								</td>
							</tr>
							<?php
							if ($_POST['elimina'] != '') {
								$posi = $_POST['elimina'];
								unset($_POST['dcoding'][$posi]);
								unset($_POST['dncoding'][$posi]);
								unset($_POST['dncc'][$posi]);
								unset($_POST['dfuente'][$posi]);
								unset($_POST['dvalores'][$posi]);
								unset($_POST['dconciva'][$posi]);
								unset($_POST['dvconcepto'][$posi]);
								unset($_POST['dvcausacion'][$posi]);
								unset($_POST['dporceniva'][$posi]);
								unset($_POST['dnombreiva'][$posi]);
								unset($_POST['dvaloriva'][$posi]);
								unset($_POST['dvalorestotal'][$posi]);
								$_POST['dcoding'] = is_array($_POST['dcoding']) ? array_values($_POST['dcoding']) : null;
								$_POST['dncoding'] = is_array($_POST['dncoding']) ? array_values($_POST['dncoding']) : null;
								$_POST['dncc'] = is_array($_POST['dncc']) ? array_values($_POST['dncc']) : null;
								$_POST['dfuente'] = is_array($_POST['dfuente']) ? array_values($_POST['dfuente']) : null;
								$_POST['dvalores'] = is_array($_POST['dvalores']) ? array_values($_POST['dvalores']) : null;
								$_POST['dconciva'] = is_array($_POST['dconciva']) ? array_values($_POST['dconciva']) : null;
								$_POST['dvconcepto'] = is_array($_POST['dvconcepto']) ? array_values($_POST['dvconcepto']) : null;
								$_POST['dvcausacion'] = is_array($_POST['dvcausacion']) ? array_values($_POST['dvcausacion']) : null;
								$_POST['dporceniva'] = is_array($_POST['dporceniva']) ? array_values($_POST['dporceniva']) : null;
								$_POST['dnombreiva'] = is_array($_POST['dnombreiva']) ? array_values($_POST['dnombreiva']) : null;
								$_POST['dvaloriva'] = is_array($_POST['dvaloriva']) ? array_values($_POST['dvaloriva']) : null;
								$_POST['dvalorestotal'] = is_array($_POST['dvalorestotal']) ? array_values($_POST['dvalorestotal']) : null;
							}
							if ($_POST['agregadet'] == '1') {
								$_POST['dcoding'][] = $_POST['codingreso'];
								$_POST['dncoding'][] = $_POST['ningreso'];
								$_POST['dncc'][] = $_POST['cc'];
								$_POST['dfuente'][] = $_POST['fuente'];
								$_POST['valor'] = str_replace(",", "", $_POST['valor']);
								$_POST['dconciva'][] = $_POST['conciva'];
								$_POST['dvconcepto'][] = $_POST['vconcepto'];
								$_POST['dvcausacion'][] = $_POST['causacion'];
								$_POST['dvalorestotal'][] = $_POST['valor'];
								//IVA
								if ($_POST['iva19'] == 'S') {
									$sqliva = "SELECT porcentaje, nombre FROM conceptoscontables WHERE modulo = '4' AND tipo = 'IG' AND codigo = '" . $_POST['conciva'] . "'";
									$resiva = mysqli_query($linkbd, $sqliva);
									$rowiva = ($resiva ? mysqli_fetch_row($resiva) : null);
									if ($rowiva[0] != '') {
										$valporiva = $rowiva[0];
									} else {
										$valporiva = 0;
									}
									$valivacal = ($valporiva + 100) / 100;
									$_POST['dporceniva'][] = $valporiva;
									$_POST['dnombreiva'][] = $rowiva[1];
									$_POST['dvaloriva'][] = $valoriva = round(floatval(\App\LegacyNumber::divide($_POST['valor'], $valivacal)) * (floatval($valporiva) / 100), 2);
								} else {
									$_POST['dporceniva'][] = 0;
									$_POST['dnombreiva'][] = '';
									$_POST['dvaloriva'][] = $valoriva = 0;
								}
								$_POST['dvalores'][] = \App\LegacyNumber::of($_POST['valor']) - $valoriva;

								$_POST['agregadet'] = 0;
								echo "
										<script>
											document.form2.codingreso.value = '';
											document.form2.valor.value = '0';	
											document.form2.fuente.value = '';	
											document.form2.ningreso.value = '';
											document.form2.cc.value = '';
											document.form2.conciva.value = '';
											document.form2.vconcepto.value = '';
											document.form2.codingreso.select();
											document.form2.codingreso.focus();	
										</script>";
							}
							$iter = 'saludo1a';
							$iter2 = 'saludo2';
							for ($x = 0; $x < count((array) $_POST['dcoding']); $x++) {
								echo "
										<input type='hidden' name='dcoding[]' value='" . $_POST['dcoding'][$x] . "'>
										<input type='hidden' name='dncoding[]' value='" . $_POST['dncoding'][$x] . "'>
										<input type='hidden' name='dncc[]' value='" . $_POST['dncc'][$x] . "'>
										<input type='hidden' name='dfuente[]' value='" . $_POST['dfuente'][$x] . "'>
										<input type='hidden' name='dvalores[]' value='" . $_POST['dvalores'][$x] . "'>
										<input type='hidden' name='dconciva[]' value='" . $_POST['dconciva'][$x] . "'>
										<input type='hidden' name='dporceniva[]' value='" . $_POST['dporceniva'][$x] . "'>
										<input type='hidden' name='dnombreiva[]' value='" . $_POST['dnombreiva'][$x] . "'>
										<input type='hidden' name='dvaloriva[]' value='" . $_POST['dvaloriva'][$x] . "'>
										<input type='hidden' name='dvconcepto[]' value='" . $_POST['dvconcepto'][$x] . "'>
										<input type='hidden' name='dvcausacion[]' value='" . $_POST['dvcausacion'][$x] . "'>
										<input type='hidden' name='dvalorestotal[]' value='" . $_POST['dvalorestotal'][$x] . "'>
										<tr class='$iter'>
											<td>" . $_POST['dcoding'][$x] . "</td>
											<td>" . $_POST['dncoding'][$x] . "</td>
											<td>" . $_POST['dncc'][$x] . "</td>
											<td>" . $_POST['dfuente'][$x] . "</td>
											<td style='text-align:right;'>" . number_format((float) ($_POST['dvalores'][$x] ?? 0), 2, ".", ",") . "</td>
											<td style='text-align:right;'>" . number_format((float) ($_POST['dvaloriva'][$x] ?? 0), 2, ".", ",") . "</td>
											<td style='text-align:right;'>" . number_format((float) ($_POST['dvalorestotal'][$x] ?? 0), 2, ".", ",") . "</td>
											
										
											<td>
												<a href='#' onclick='eliminar($x)'><img src='imagenes/del.png'></a>
											</td>
										</tr>";
								$aux = $iter;
								$iter = $iter2;
								$iter2 = $aux;
							}
							$total1 = is_array($_POST['dvalores']) ? array_sum($_POST['dvalores']) : null;
							$total2 = is_array($_POST['dvaloriva']) ? array_sum($_POST['dvaloriva']) : null;
							$total3 = is_array($_POST['dvalorestotal']) ? array_sum($_POST['dvalorestotal']) : null;
							$resultado = convertir($total3);
							$_POST['totalcf'] = number_format((float) ($total1 ?? 0), 2, ".", ",");
							$ftotaliva = number_format((float) ($total2 ?? 0), 2, ".", ",");
							$ftotalgl = number_format((float) ($total3 ?? 0), 2, ".", ",");
							$_POST['letras'] = $resultado . " Pesos";
							echo "
										<input type='hidden' name='totalc' value='$total1'>
										<input type='hidden' name='totaliva' value='$total2'>
										<input type='hidden' name='totalgl' value='$total3'>
										<input type='hidden' name='totalcf' value='$_POST[totalcf]'>
										
										<tr>
											<td class='saludo2' style='text-align:right;' colspan='4'>Total : </td>
											<td class='saludo1' style='text-align:right;'>$_POST[totalcf]</td>
											<td class='saludo1' style='text-align:right;'>$ftotaliva</td>
											<td class='saludo1' style='text-align:right;'>$ftotalgl</td>
										</tr>
										<tr>
											<td class='saludo1'>Son:</td>
											<td colspan='5'>
												<input name='letras' type='text' value='$_POST[letras]' >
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
							$_POST['ddescuentos'] = [];
							$_POST['dndescuentos'] = [];
							$_POST['dporcentajes'] = [];
							$_POST['ddesvalores'] = [];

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
						$_POST['valoregreso'] = $_POST['valor'];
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
						if ($_POST['iva19'] == 'S') {
							$sqliva = "SELECT porcentaje FROM conceptoscontables WHERE modulo = '4' AND tipo = 'IG' AND codigo = '" . $_POST['dconciva'][$x] . "'";
							$resiva = mysqli_query($linkbd, $sqliva);
							$rowiva = ($resiva ? mysqli_fetch_row($resiva) : null);
							$valporiva = $rowiva[0];
							$valtotaliva = round(floatval($_POST['dvalores'][$x]) * (floatval($valporiva) / 100), 2);
							if ($valtotaliva > 0) {
								$sql2 = "SELECT  * FROM conceptoscontables_det WHERE credito = 'S' AND modulo = '4' AND tipo = 'IG' AND fechainicial < '$fechaf' AND cc = '" . $_POST['dncc'][$x] . "' AND codigo = '" . $_POST['dconciva'][$x] . "'AND cuenta != '' ORDER BY fechainicial asc";
								$res2 = mysqli_query($linkbd, $sql2);
								$row2 = ($res2 ? mysqli_fetch_row($res2) : null);

								$sqlv = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia) VALUES ('41 $consec', '" . $row2[4] . "', '" . $_POST['tercero'] . "', '" . $row2[5] . "', 'IVA " . $_POST['dconciva'][$x] . " " . strtoupper($_POST['dncoding'][$x]) . "', '', 0, $valtotaliva, '1', '" . $_POST['vigencia'] . "')";
								mysqli_query($linkbd, $sqlv);

								$sqlv = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia) VALUES ('41 $consec', '$cuentaiva', '" . $_POST['tercero'] . "', '" . $row2[5] . "', 'IVA " . $_POST['dconciva'][$x] . " " . strtoupper($_POST['dncoding'][$x]) . "', '', $valtotaliva, 0, '1', '" . $_POST['vigencia'] . "')";
								mysqli_query($linkbd, $sqlv);
							}
						}
						//Retenciones
						for ($xy = 0; $xy < count((array) $_POST['ddescuentos']); $xy++) {
							$codrete = substr($_POST['dndescuentos'][$xy], 0, 2);

							$sql_codR = "SELECT conceptoingreso FROM tesoretenciones_det WHERE codigo = '$codrete' AND tipoconce = 'RE-RI'";
							$res_codR = mysqli_query($linkbd, $sql_codR);
							$row_codR = ($res_codR ? mysqli_fetch_row($res_codR) : null);

							$sql3 = "SELECT * FROM conceptoscontables_det WHERE debito = 'S' AND modulo = '4' AND tipo = 'RI' AND fechainicial < '$fechaf' AND cc = '" . $_POST['dncc'][$x] . "' AND codigo = '$row_codR[0]' AND cuenta != ''";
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
				$sqlr = "INSERT INTO tesobienesservicios (id_recaudo, id_comp, fecha, vigencia, tercero, valortotal, concepto, estado, cc, tipo_causacion) VALUES ($consec, $consec, '$fechaf', " . $_POST['vigencia'] . ", '$_POST[tercero]', '$_POST[totalc]', '" . strtoupper($_POST['concepto']) . "', 'S', '" . $_POST['cc'] . "', '" . $_POST['causacion'] . "')";
				mysqli_query($linkbd, $sqlr);
				//$idrec=mysqli_insert_id($linkbd); 
				//************** insercion de consignaciones **************
				for ($x = 0; $x < count((array) $_POST['dcoding']); $x++) {
					$sqlr = "INSERT INTO tesobienesservicios_det (id_recaudo, ingreso, valor, estado, cc, fuente, iva, cod_iva) VALUES ($consec, '" . $_POST['dcoding'][$x] . "', " . $_POST['dvalores'][$x] . ", 'S', '" . $_POST['dncc'][$x] . "', '" . $_POST['dfuente'][$x] . "', '" . $_POST['dvaloriva'][$x] . "','" . $_POST['dconciva'][$x] . "')";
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
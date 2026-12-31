<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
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
	<title>IDEAL 10 - Contabilidad</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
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
			if (document.form2.fecha.value != '') {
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
			window.open("tesoreria/liquidaciones/bienes-servicios/ver/" + document.form2.idcomp.value, "_blank");
			document.form2.action = "";
			document.form2.target = "";
			//teso-liquidabienesserviciosverPdf.php?idrecaudo=
		}

		function next() {
			let codig = parseFloat(document.form2.idrecaudo.value);
			let maxim = parseFloat(document.form2.maximo.value)
			codig = parseFloat(codig) + 1;
			if (codig <= maxim) {
				location.href = "teso-liquidabienesserviciosreflejar.php?idNew=" + codig;
			}
		}

		function prev() {
			let codig = parseFloat(document.form2.idrecaudo.value);
			let minim = parseFloat(document.form2.minimo.value);
			codig = parseFloat(codig) - 1;
			if (codig => minim) {
				location.href = "teso-liquidabienesserviciosreflejar.php?idNew=" + codig;
			}
		}

		function nuevoid() {
			let codig = parseFloat(document.form2.idrecaudo.value);
			location.href = "teso-liquidabienesserviciosreflejar.php?idNew=" + codig;
		}
	</script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'cont']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'cont']); ?>

	<span id="todastablas2"></span>
	<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
		<div class="d-flex">
		<button type="button" onclick="mypop=window.open('cont-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
			<span><?= (!empty($data['botones']['ventana']['nombre']) ? $data['botones']['ventana']['nombre'] : "Nueva ventana") ?></span>
			<svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
				<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
			</svg>
		</button>
		<button type="button" onclick="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
			<span>Reflejar</span>
			<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
				<path d="M400-280h160v-80H400v80Zm0-160h280v-80H400v80ZM280-600h400v-80H280v80Zm200 120ZM265-80q-79 0-134.5-55.5T75-270q0-57 29.5-102t77.5-68H80v-80h240v240h-80v-97q-37 8-61 38t-24 69q0 46 32.5 78t77.5 32v80Zm135-40v-80h360v-560H200v160h-80v-160q0-33 23.5-56.5T200-840h560q33 0 56.5 23.5T840-760v560q0 33-23.5 56.5T760-120H400Z"></path>
			</svg>
		</button>
		<button type="button" onclick="location.href='cont-reflejardocsccpet.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
			<span><?= (!empty($data['botones']['atras']['nombre']) ? $data['botones']['atras']['nombre'] : "Atrás") ?></span>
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
		$sql = "SELECT MIN(id_recaudo), MAX(id_recaudo) FROM tesobienesservicios";
		$res = mysqli_query($linkbd, $sql);
		$row = ($res ? mysqli_fetch_row($res) : null);
		$_POST['minimo'] = $row[0];
		$_POST['maximo'] = $row[1];

		if ($_GET['idNew'] != '') {
			$_POST['idrecaudo'] = $_GET['idNew'];
		} else {
			$_POST['idrecaudo'] = $_POST['maximo'];
		}

		$sqlrt = "SELECT id_retencion, porcentaje, valor FROM tesobienesservicios_retenciones WHERE id_orden = '" . $_POS['idrecaudo'] . "'";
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

		$idrecaudo = $_POST['idrecaudo'];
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
											<button type="button" class="btn btn-primary" onClick="prev()"><</button>
											<input type="text" name="idrecaudo" value="<?php echo $_POST['idrecaudo'] ?>" onKeyUp="return tabular(event,this)" style="width:35%;" onBlur="nuevoid()">
											<button type="button" class="btn btn-primary" onClick="next()">></button>
										</td>
										<input type="hidden" name="minimo" value="<?php echo $_POST['minimo'] ?>">
										<input type="hidden" name="maximo" value="<?php echo $_POST['maximo'] ?>">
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
					<input type="hidden" name="estado_g" value="<?php echo $rowg[7] ?>">
					<input type="hidden" value="1" name="oculto" id="oculto">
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
							$x = 0;
							$detalle_array = [];
							$sqlrdet = "SELECT * FROM tesobienesservicios_det WHERE id_recaudo = '$idrecaudo'";
							$resdet = mysqli_query($linkbd, $sqlrdet);
							while ($rowdet = ($resdet ? mysqli_fetch_array($resdet) : null)) {
								$idrec = $rowdet[2];
								$ni = $ningreso;
								$cc = $rowdet[5];
								$fuente = $rowdet[6];
								$valor = $rowdet[3];
								$valiva = $rowdet[7];
								$totalgr = $valor + $valiva;
								$total = $total + $totalgr;
								$codIva = $rowdet[8];
								$sqlr = "SELECT * FROM centrocosto WHERE estado='S' and id_cc = '$rowdet[5]'";
								$res = mysqli_query($linkbd, $sqlr);
								$row = ($res ? mysqli_fetch_row($res) : null);
								$nom_cc = $rowdet[5] . ' - ' . $row[1];

								$detalle_array[$x] = [
									'codigo' => $idrec,
									'ingreso' => $ni,
									'centro_costo' => $cc,
									'codigo_iva' => $codIva,
									'fuente' => $fuente,
									'valor' => $valor,
									'valiva' => $valiva,
									'totalgr' => $totalgr,
								];

								echo '
										<input type="hidden" name="detalle[' . $x . '][codigo]" value="' . $idrec . '">
										<input type="hidden" name="detalle[' . $x . '][ingreso]" value="' . $ni . '">
										<input type="hidden" name="detalle[' . $x . '][centro_costo]" value="' . $cc . '">
										<input type="hidden" name="detalle[' . $x . '][codigo_iva]" value="' . $codIva . '">
										<input type="hidden" name="detalle[' . $x . '][fuente]" value="' . $fuente . '">
										<input type="hidden" name="detalle[' . $x . '][valor]" value="' . $valor . '">
										<input type="hidden" name="detalle[' . $x . '][valiva]" value="' . $valiva . '">
										<input type="hidden" name="detalle[' . $x . '][totalgr]" value="' . $totalgr . '">
										<tr class=' . $iter . '>
											<td>' . $idrec . '</td>
											<td>' . $ni . '</td>
											<td>' . $nom_cc . '</td>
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
							<td class="cerrar" style="width:7%" onClick="location.href='cont-principal.php'">Cerrar</td>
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
						$sqlrd = "SELECT id_retencion, porcentaje, valor FROM tesobienesservicios_retenciones WHERE id_orden = '" . $_POST['idrecaudo'] . "'";
						$result = mysqli_query($linkbd, $sqlrd);
						while ($row = ($result ? mysqli_fetch_row($result) : null)) {
							$nombredescuento = buscaRetencionConCodigo($row[0]);
							echo "
									<input type='hidden' name='dndescuentos[]' value='$nombredescuento'>
									<input type='hidden' name='ddescuentos[]' value='$row[0]'>
									<input type='hidden' name='dporcentajes[]' value='$row[1]'>
									<input type='hidden' name='ddesvalores[]' value='$row[2]'>
									<tr class='$iter'>
										<td>$nombredescuento</td>
										<td>$row[1]</td>
										<td>$row[2]</td>
										<td><a href='#' onclick='eliminard($x)'><img src='imagenes/del.png'></a></td>
									</tr>";
							$totaldes = $totaldes + $row[2];
							$aux = $iter;
							$iter = $iter2;
							$iter2 = $aux;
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
			$fechaf = $_POST['fecha'];
			$bloq = bloqueos($_SESSION['cedulausu'], $fechaf);
			if ($bloq >= 1) {

				$consec = $_POST['idrecaudo'];

				if ($_POST['causacion'] == '2') {
					$_POST['concepto'] = "ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE - " . $_POST['concepto'];
				}
				if($_POST['estado_g'] == 'S'){
					$estadog = 1;
				} else{
					$estadog = 0;
				}
				/* The voucher (type 41) is written through VoucherStore: closed period, balance, closed bank reconciliation. */
				$voucherKey = new \Modules\Contabilidad\Comprobante\ComprobanteKey(41, (int) $consec);
				$draft = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::open($voucherKey, $fechaf, strtoupper($_POST['concepto']), replaces: true);

				//******************* DETALLE DEL COMPROBANTE CONTABLE *********************
				if ($_POST['causacion'] != '2') {
					foreach ($detalle_array as $x => $detalle) {
						$cuentaiva = '';
						$sql1 = "SELECT * FROM conceptoscontables_det WHERE modulo = '4' AND tipo = 'C' AND fechainicial < '$fechaf' AND cc='" . $detalle['centro_costo'] . "' AND codigo = '" . $detalle['codigo'] . "'AND cuenta != '' ORDER BY fechainicial asc";
						$res1 = mysqli_query($linkbd, $sql1);
						while ($row1 = ($res1 ? mysqli_fetch_row($res1) : null)) {
							if ($row1[6] == 'S') {
								$valordeb = $detalle['valor'];
								$valorcred = 0;
								$cuentaiva = $row1[4];
							} else {
								$valorcred = $detalle['valor'];
								$valordeb = 0;
							}
							$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $row1[4], (string) $_POST['tercero'], (string) $row1[5], 'Causacion ' . strtoupper($detalle['ingreso']), (float) $valordeb, (float) $valorcred));
						}
						//IVA
						$sqliva = "SELECT porcentaje FROM conceptoscontables WHERE modulo = '4' AND tipo = 'IG' AND codigo = '" . $detalle['codigo_iva'] . "'";
						$resiva = mysqli_query($linkbd, $sqliva);
						$rowiva = ($resiva ? mysqli_fetch_row($resiva) : null);
						$valporiva = $rowiva[0];
						$valtotaliva = floatval($detalle['valor']) * (floatval($valporiva) / 100);
						if ($valtotaliva > 0) {
							$sql2 = "SELECT  * FROM conceptoscontables_det WHERE credito = 'S' AND modulo = '4' AND tipo = 'IG' AND fechainicial < '$fechaf' AND cc = '" . $detalle['centro_costo'] . "' AND codigo = '" . $detalle['codigo_iva'] . "'AND cuenta != '' ORDER BY fechainicial asc";
							$res2 = mysqli_query($linkbd, $sql2);
							$row2 = ($res2 ? mysqli_fetch_row($res2) : null);

							$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) ($row2[4] ?? ''), (string) $_POST['tercero'], (string) ($row2[5] ?? ''), 'IVA ' . $detalle['codigo_iva'] . ' ' . strtoupper($detalle['ingreso']), 0.0, (float) $valtotaliva));

							$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $cuentaiva, (string) $_POST['tercero'], (string) ($row2[5] ?? ''), 'IVA ' . $detalle['codigo_iva'] . ' ' . strtoupper($detalle['ingreso']), (float) $valtotaliva, 0.0));
						}
						//Retenciones
						for ($xy = 0; $xy < count((array) $_POST['ddescuentos']); $xy++) {
							$codrete = substr($_POST['dndescuentos'][$xy], 0, 2);

							$sql_codR = "SELECT conceptoingreso FROM tesoretenciones_det WHERE codigo = '$codrete' AND tipoconce = 'RE-RI'";
							$res_codR = mysqli_query($linkbd, $sql_codR);
							$row_codR = ($res_codR ? mysqli_fetch_row($res_codR) : null);

							$sql3 = "SELECT * FROM conceptoscontables_det WHERE debito = 'S' AND modulo = '4' AND tipo = 'RI' AND fechainicial < '$fechaf' AND cc = '" . $detalle['centro_costo'] . "' AND codigo = '$row_codR[0]' AND cuenta != ''";
							$res3 = mysqli_query($linkbd, $sql3);
							$row3 = ($res3 ? mysqli_fetch_row($res3) : null);

							$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) ($row3[4] ?? ''), (string) $_POST['tercero'], (string) ($row3[5] ?? ''), "Retención $codrete " . strtoupper($detalle['ingreso']), (float) $_POST['ddesvalores'][$xy], 0.0));

							$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $cuentaiva, (string) $_POST['tercero'], (string) ($row3[5] ?? ''), "Retención $codrete " . strtoupper($detalle['ingreso']), 0.0, (float) $_POST['ddesvalores'][$xy]));
						}
					}
				}
				if ($draft->lines() === []) {
					/* Without causation lines there is no voucher to keep (the store writes no empty voucher): the stored one is removed. */
					\Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::forget($voucherKey);
					$resultado = ['status' => true, 'msg' => ''];
					try {
						if ((new \Modules\Contabilidad\Comprobante\ComprobanteReader($linkbd))->headerDates($voucherKey) !== []) {
							(new \Modules\Contabilidad\Comprobante\ComprobanteStore($linkbd))->delete($voucherKey, \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($linkbd), (string) $_SESSION['cedulausu']));
						}
					} catch (\Modules\Contabilidad\Comprobante\InvalidComprobanteWrite $e) {
						$resultado = ['status' => false, 'msg' => $e->getMessage()];
					}
				} else {
					$resultado = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::reflectForUser($voucherKey, $linkbd, (string) $_SESSION['cedulausu'], $estadog == 1);
				}
				if (!$resultado['status']) {
					echo "
						<script>
							Swal.fire({
								icon: 'error',
								title: 'Error!',
								text: " . json_encode($resultado['msg'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . ",
								confirmButtonText: 'Continuar',
								confirmButtonColor: '#FF121A'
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
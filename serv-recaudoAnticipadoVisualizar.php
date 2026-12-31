<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=iso-8859-1");
require "comun.inc";
require "funciones.inc";
require "funcionesSP.inc.php";
require "conversor.php";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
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
	<meta http-equiv="Content-type" content="text/html; charset=iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 - Servicios publicos</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/cssSP.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<style>
	</style>

	<script>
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
			var idban = document.getElementById('codban').value;

			document.location.href = "serv-recaudoAnticipadoBuscar.php";
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.form2.oculto.value = '2';
					document.form2.submit();
					break;
			}
		}

		function guardar() {
			var codigo = document.getElementById('codban').value;
			var cliente = document.getElementById('cliente').value;
			var mesesAbonados = document.getElementById('meses_abonados').value;
			var recaudo = document.getElementById('modoRecaudo').value;
			var fecha = document.getElementById('fecha_pago').value;

			if (codigo != '' && cliente != '' && mesesAbonados != '' && recaudo != '-1' && fecha != '') {
				document.form2.calcularValorMeses.value = '1';
				document.form2.buscaValorFactura.value = '1';
				despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
			} else {

				despliegamodalm('visible', '2', 'Falta información para crear el acuerdo.');
			}
		}

		function actualizar() {
			document.form2.calcularValorMeses.value = '1';
			document.form2.buscaValorFactura.value = '1';
			document.form2.submit();
		}

		function iratras(scrtop, numpag, limreg, filtro) {
			var idcta = document.getElementById('codban').value;

			location.href = "serv-recaudoAnticipadoBuscar.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
		}

		function adelante(scrtop, numpag, limreg, filtro) {
			var maximo = document.getElementById('maximo').value;
			var actual = document.getElementById('codban').value;
			actual = parseFloat(actual) + 1;
			if (actual <= parseFloat(maximo)) {
				if (actual < 10) {
					actual = "0" + actual;
				}
				location.href = "serv-recaudoAnticipadoVisualizar.php?idban=" + actual + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
			}
		}

		function atrasc(scrtop, numpag, limreg, filtro, prev) {
			var minimo = document.getElementById('minimo').value;
			var actual = document.getElementById('codban').value;
			actual = parseFloat(actual) - 1;
			if (actual >= parseFloat(minimo)) {
				if (actual < 10) {
					actual = "0" + actual;
				}
				location.href = "serv-recaudoAnticipadoVisualizar.php?idban=" + actual + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
			}
		}

		function pdf() {
			document.form2.action = "serv-recaudoAnticipoDoce.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function anular() {
			Swal.fire({
				title: "Estas segur@ de anular?",
				text: "",
				icon: 'warning',
				showCancelButton: true,
				confirmButtonColor: '#3085d6',
				cancelButtonColor: '#d33',
				confirmButtonText: "Si, anular",
				cancelButtonText: "No, cancelar"
			}).then(async function(result) {
				if (result.isConfirmed) {
					document.form2.oculto.value = '101';
					document.form2.submit();
				}
			});
		}
	</script>

	<?php titlepag(); ?>

</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'serv']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'serv']); ?>

	<span id="todastablas2"></span>

	<?php
	$numpag = @$_GET['numpag'];
	$limreg = @$_GET['limreg'];
	$scrtop = 26 * (int) $totreg;
	?>

		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='serv-recaudoAnticipado.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='serv-recaudoAnticipadoBuscar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="mypop=window.open('serv-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="anular();" class="btn btn-white btn-danger-hover d-flex justify-between align-items-center">
				<span>Anular</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M480-80q-83 0-156-31.5T197-197q-54-54-85.5-127T80-480q0-83 31.5-156T197-763q54-54 127-85.5T480-880q83 0 156 31.5T763-763q54 54 85.5 127T880-480q0 83-31.5 156T763-197q-54 54-127 85.5T480-80Zm0-80q54 0 104-17.5t92-50.5L228-676q-33 42-50.5 92T160-480q0 134 93 227t227 93Zm252-124q33-42 50.5-92T800-480q0-134-93-227t-227-93q-54 0-104 17.5T284-732l448 448Z"></path>
				</svg>
			</button>
			<button type="button" onClick="pdf()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
			<button type="button" onClick="iratras(<?php echo "$scrtop, $numpag, $limreg, $filtro"; ?>)" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;"></IFRAME>
		</div>
	</div>

	<form name="form2" method="post" action="">
		<?php
		/* Anular recaudo */
		if (($_POST['oculto'] ?? '') == '101') {
			$consecutivoAnticipo = $_POST['codban'];

			$sqlDataAnticipo = "SELECT fecha, anticipo_facturado, estado FROM srvrecaudo_anticipo WHERE id = $consecutivoAnticipo";
			$rowDataAnticipo = ($legacyQueryResult = mysqli_query($linkbd, $sqlDataAnticipo)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

			$fechaAnticipo = $rowDataAnticipo['fecha'];
			$anticipoFacturado = $rowDataAnticipo['anticipo_facturado'];
			$estadoAnticipo = $rowDataAnticipo['estado'];

			/* Valida estado del pago S - activo || N - anulado */
			if ($estadoAnticipo == 'S') {
				/* Valida la fecha de bloqueo */
				$sqlFechaBloqueo = "SELECT valor_final AS fecha_bloqueo FROM dominios WHERE nombre_dominio = 'PERMISO_MODIFICA_DOC' AND valor_inicial = '$_SESSION[cedulausu]'";
				$rowFechaBloqueo = ($legacyQueryResult = mysqli_query($linkbd, $sqlFechaBloqueo)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
				$fechaBloqueo = $rowFechaBloqueo['fecha_bloqueo'];

				if ($fechaAnticipo >= $fechaBloqueo) {

					//Valida que el valor no haya sido facturado
					if ($anticipoFacturado == 0) {
						/* The payment and its type 40 voucher (header and lines, through VoucherStore) are annulled together. */
						mysqli_begin_transaction($linkbd);
						$sqlAnulaAnticipo = "UPDATE srvrecaudo_anticipo SET estado = 'N' WHERE id = $consecutivoAnticipo";
						mysqli_query($linkbd, $sqlAnulaAnticipo);
						$resultadoAnulacion = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::annulForUser(new \Modules\Contabilidad\Comprobante\ComprobanteKey(40, (int) $consecutivoAnticipo), $linkbd, (string) ($_SESSION['cedulausu'] ?? ''));
						if ($resultadoAnulacion['status']) {
							mysqli_commit($linkbd);

		?><script>
							Swal.fire("Anulado exitoso!", "", "success");
						</script><?php
						} else {
							mysqli_rollback($linkbd);
							echo "<script>Swal.fire(\"No se anuló el anticipo\", " . json_encode($resultadoAnulacion['msg'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . ", \"error\");</script>";
						}
								} else {
									?><script>
							Swal.fire("Anticipo ya ha tenido facturaciones, no se puede anular!", "", "warning");
						</script><?php
								}
							} else {
									?><script>
						Swal.fire("Fecha bloqueada, no puede anular el anticipo!", "", "warning");
					</script><?php
							}
						} else {
								?><script>
					Swal.fire("Anticipo no se encuentra activo!", "", "warning");
				</script><?php
						}
					}

					if (@$_POST['oculto'] == "") {
						$_POST['codban'] = $_GET['idban'];

						//consulta de datos cabecera
						$sqlRecaudoAnticipo = "SELECT R.id_cliente, R.valor_mensual, R.meses_abonados, R.valor_total, R.recaudo_en, R.cuenta_banco, R.fecha, R.estado, R.anticipo_facturado, C.cod_usuario FROM srvrecaudo_anticipo AS R INNER JOIN srvclientes AS C ON R.id_cliente = C.id WHERE R.id = '$_POST[codban]'";
						$resRecaudoAnticipo = mysqli_query($linkbd, $sqlRecaudoAnticipo);
						$rowRecaudoAnticipo = $resRecaudoAnticipo instanceof \mysqli_result ? mysqli_fetch_assoc($resRecaudoAnticipo) : null;

						$_POST['cliente'] = $rowRecaudoAnticipo['cod_usuario'];
						$_POST['nCliente'] = encuentraNombreTerceroConIdCliente($rowRecaudoAnticipo['id_cliente']);
						$_POST['valorUnitario'] = $rowRecaudoAnticipo['valor_mensual'];
						$_POST['meses_abonados'] = $rowRecaudoAnticipo['meses_abonados'];
						$_POST['valorTotal'] = $rowRecaudoAnticipo['valor_total'];
						$_POST['modoRecaudo'] = $rowRecaudoAnticipo['recaudo_en'];
						$_POST['banco'] = $rowRecaudoAnticipo['cuenta_banco'];
						$_POST['nbanco'] = buscaCuentaEnCuentasnicsp($_POST['banco']);
						$_POST['fecha_pago'] = $rowRecaudoAnticipo['fecha'];
						$_POST['estado'] = $rowRecaudoAnticipo['estado'];
						$_POST['anticipo_facturado'] = $rowRecaudoAnticipo['anticipo_facturado'];
						$_POST['documento'] = encuentraDocumentoTerceroConIdCliente($_POST['cliente']);
						$totalg = number_format((float) ($_POST['valorTotal'] ?? 0), 2, '.', '');
						$_POST['letras'] = convertirdecimal($totalg, '.');

						//uso del dinero 
						$sqlAnticipoDet = "SELECT * FROM srvrecaudo_anticipo_det WHERE id_anticipo = '$_POST[codban]'";
						$resAnticipoDet = mysqli_query($linkbd, $sqlAnticipoDet);
						while ($rowAnticipoDet = $resAnticipoDet instanceof \mysqli_result ? mysqli_fetch_assoc($resAnticipoDet) : null) {
							$_POST['codigo'][] = $rowAnticipoDet['id'];
							$_POST['fecha'][] = $rowAnticipoDet['fecha'];
							$nombreMovimiento = buscaNombreTipoMovimiento($rowAnticipoDet['tipo_movimiento']);
							$_POST['movimiento'][] = $rowAnticipoDet['tipo_movimiento'] . ' - ' . $nombreMovimiento;
							$_POST['valorAnticipo'][] = $rowAnticipoDet['valor_anticipo'];
						}
					}
							?>
		<div>
			<table class="inicio ancho">
				<tr>
					<td class="titulos" colspan="6">.: Recaudo por Anticipo</td>

					<td class="cerrar" style="width:7%" onClick="location.href='serv-principal.php'">Cerrar</td>
				</tr>

				<tr>
					<td class="tamano01" style="width:3cm;">C&oacute;digo:</td>

					<td style="width:15%;">
						<input type="text" name="codban" id="codban" onKeyUp="return tabular(event,this)" value="<?php echo @$_POST['codban']; ?>" style="width:100%;height:30px;text-align:center;" readonly />
					</td>

					<td class="saludo1">Cliente:</td>

					<td style="width: 250px;">
						<input type="text" name='cliente' id='cliente' value="<?php echo @$_POST['cliente'] ?>" style="text-align:center; width:100%;" readonly>
					</td>

					<td colspan="2">
						<input type="text" name="nCliente" id="nCliente" value="<?php echo @$_POST['nCliente'] ?>" style="width:100%;height:30px;" readonly>
					</td>
				</tr>

				<tr>
					<td class="tamano01">Valor Mensual</td>

					<td>
						<input type="text" name="valorUnitario" id="valorUnitario" value="<?php echo $_POST['valorUnitario'] ?>" style="height: 30px; text-align:center; width:100%;" readonly>
					</td>

					<td class="tamano01" style="width: 150px;">Meses a abonar</td>

					<td>
						<input type="text" name="meses_abonados" id="meses_abonados" value="<?php echo $_POST['meses_abonados'] ?>" style="height: 30px; text-align:center; width:100%;" readonly>
					</td>

					<td class="tamano01" style="width: 150px;">Valor Total:</td>

					<td>
						<input type="text" name="valorTotal" id="valorTotal" value="<?php echo $_POST['valorTotal'] ?>" style="height: 30px; text-align:center; width:30%;" readonly>
					</td>
				</tr>

				<tr>
					<td class="tamano01">Recaudo en: </td>

					<td>
						<input type="text" name="modoRecaudo" id="modoRecaudo" value="<?php echo $_POST['modoRecaudo'] ?>" style="width:100%; height:30px; text-align:center;" readonly>
					</td>

					<td class="saludo1">Cuenta Banco: </td>

					<td>
						<input type="text" id="banco" name="banco" style="width:100%; text-align:center;" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="" value="<?php echo $_POST['banco'] ?>" readonly>

						<input type="hidden" name="cuentaBancaria" id="cuentaBancaria" value="">
					</td>

					<td colspan="2">
						<input type="text" name="nbanco" id="nbanco" style="width:100%;" value="<?php echo $_POST['nbanco'] ?>" readonly>
					</td>

				</tr>

				<tr>
					<td class="tamano01" style="width:10%;">Fecha de Pago</td>

					<td style="width:15%;">
						<input type="text" name="fecha_pago" id="fecha_pago" value="<?php echo @$_POST['fecha_pago'] ?>" maxlength="10" onKeyUp="return tabular(event,this)" id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="height:30px;text-align:center;width:100%;" readonly />
					</td>

					<td class="tamano01" style="width: 3cm;">Descripci&oacute;n:</td>

					<td colspan="3">
						<input type="text" name="descripcion" id="descripcion" value="<?php echo $_POST['descripcion'] ?>" style="width: 100%; height: 30px;">
					</td>
				</tr>
			</table>
		</div>

		<div class="subpantalla" style="height:45.5%; width:99.6%; overflow-x:hidden;">
			<table class="inicio">
				<tr>
					<td class="titulos" colspan="12">.: Historial de uso de Anticipo</td>
				</tr>

				<tr class="titulos2">
					<td style="text-align:center;">C&oacute;digo</td>
					<td style="text-align:center;">Fecha</td>
					<td style="text-align:center;">Tipo Movimiento</td>
					<td style="text-align:center;">Valor</td>
				</tr>

				<?php
				for ($x = 0; $x < count((array) $_POST['codigo']); $x++) {
					echo "
								<tr class='saludo1a'>
									<td style='text-align:center; width:7%;'>" . $_POST['codigo'][$x] . "</td>

									<td style='text-align:center;'>" . $_POST['fecha'][$x] . "</td>

									<td style='text-align:center;'>" . $_POST['movimiento'][$x] . "</td>
								
									<td style='text-align:center;'>" . number_format((float) ($_POST['valorAnticipo'][$x] ?? 0), 2, ',', '.') . "</td>
								</tr>";
				}
				?>
			</table>
		</div>

		<input type="hidden" name="oculto" id="oculto" value="1" />
		<input type="hidden" name="buscaValorFactura" id="buscaValorFactura" value="" />
		<input type="hidden" name="calcularValorMeses" id="calcularValorMeses" value="" />
		<input type="hidden" name="estado" id="estado" value="<?php echo $_POST['estado'] ?>" />
		<input type="hidden" name="anticipo_facturado" id="anticipo_facturado" value="<?php echo $_POST['anticipo_facturado'] ?>" />
		<input type="hidden" name="documento" id="documento" value="<?php echo $_POST['documento'] ?>" />
		<input type="hidden" name="letras" id="letras" value="<?php echo $_POST['letras'] ?>" />

		<?php
		if (@$_POST['oculto'] == "2") {
			$codigo_tipo_comprobante = '40';
			$codigo_reversado_tipo_comprobante = '2040';
			$fecha = date("Y/m/d");
			$año = date("Y");
			/*
			 * The reversal (type 2040, next number of its type) is written through VoucherStore with the
			 * payment voucher's lines swapped, in one transaction with the reversal link and the payment's
			 * status; a refused voucher rolls them back.
			 */
			mysqli_begin_transaction($linkbd);
			try {
				$voucherStore = new \Modules\Contabilidad\Comprobante\ComprobanteStore($linkbd);
				$detalleReversion = "REVERSION PAGO POR ADELANTO CLIENTE $_POST[tercero]";
				$lineasReversion = array_map(
					fn (\Modules\Contabilidad\Comprobante\ComprobanteLine $linea): \Modules\Contabilidad\Comprobante\ComprobanteLine => new \Modules\Contabilidad\Comprobante\ComprobanteLine($linea->account, $linea->thirdParty, $linea->costCenter, $detalleReversion, $linea->credit, $linea->debit),
					$voucherStore->reader()->lines(new \Modules\Contabilidad\Comprobante\ComprobanteKey((int) $codigo_tipo_comprobante, (int) $_POST['codban']))
				);
				$consecutivoReversar = null;
				if ($lineasReversion !== []) {
				$reversion = $voucherStore->create((int) $codigo_reversado_tipo_comprobante, null, date('Y-m-d'), "Reversion de pago anticipado del consecutivo $_POST[codban]", $lineasReversion, \Modules\Contabilidad\Comprobante\CabeceraTotals::DebitCredit, \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($linkbd), (string) ($_SESSION['cedulausu'] ?? '')));
				$consecutivoReversar = $reversion->key->number;
				}
				$errorReversion = '';
			} catch (\Modules\Contabilidad\Comprobante\InvalidComprobanteWrite $e) {
				$errorReversion = $e->getMessage();
			}

			if ($errorReversion === '') {
			//tabla comprobantes reversar (no reversal voucher when the payment had no lines)
			if ($consecutivoReversar !== null) {
			$sqlComprobanteReversar = "INSERT INTO comprobante_rev (tipo_comprobante_origen, num_comprobante_origen, tipo_comprobante_rev, num_comprobante_rev) VALUES ('$codigo_tipo_comprobante', '$_POST[codban]', '$codigo_reversado_tipo_comprobante', '$consecutivoReversar')";
			mysqli_query($linkbd, $sqlComprobanteReversar);
			}

			$sqlRecaudoAnticipo = "UPDATE srvrecaudo_anticipo SET estado = 'N' WHERE id = $_POST[codban]";

			if (mysqli_query($linkbd, $sqlRecaudoAnticipo)) {
				mysqli_commit($linkbd);
				echo "<script>despliegamodalm('visible','1','Se ha realizado la reversion con exito');</script>";
			} else {
				mysqli_rollback($linkbd);
				echo "<script>despliegamodalm('visible','2','No se pudo realizar la reversion');</script>";
			}
			} else {
				mysqli_rollback($linkbd);
				echo "<script>despliegamodalm('visible','2',encodeURIComponent(" . json_encode('No se pudo realizar la reversion: ' . $errorReversion, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . "));</script>";
			}
		}
		?>
	</form>
	<div id="bgventanamodal2">
		<div id="ventanamodal2">
			<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME>
		</div>
	</div>
	</div>
	</div>
</body>

</html>
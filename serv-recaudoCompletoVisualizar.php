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
//error_reporting(E_ALL);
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
			document.location.href = "serv-recaudoCompleto.php";
		}

		function actualizar() {
			document.form2.submit();
		}

		function guardar() {
			var validacionRecaudo = document.getElementById('modoRecaudo').value;
			var numeroFactura = document.getElementById('numeroFactura').value;
			var valor = document.getElementById('valor').value;
			var tipoMovimiento = document.getElementById('tipoMovimiento').value;

			if (validacionRecaudo != '-1' && numeroFactura != '' && valor != '' && tipoMovimiento != '-1') {
				despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
			} else {
				despliegamodalm('visible', '2', 'Falta información para crear el recibo de caja');
			}
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.form2.oculto.value = '2';
					document.form2.submit();
					break;
			}
		}

		function buscarFactura() {
			if (document.form2.numeroFactura.value != "") {
				document.form2.bc.value = '1';
				document.form2.submit();
			}
		}

		function validar() {
			document.form2.submit();
		}

		function pdf() {
			document.form2.action = "serv-recaudoVentanillaDoce.php";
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
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='serv-recaudoCompleto.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='serv-recaudoCompletoBuscar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='serv-recaudoCompletoBuscar.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
		if (isset($_POST['oculto']) == '101') {
			$consecutivoRecaudo = $_POST['consecutivo'];
			$sqlDataRecaudo = "SELECT numero_factura, fecha, estado FROM srvrecibo_caja WHERE consecutivo = $consecutivoRecaudo";
			$rowDataRecaudo = ($legacyQueryResult = mysqli_query($linkbd, $sqlDataRecaudo)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

			$fechaRecaudo = $rowDataRecaudo['fecha'];
			$estadoRecaudo = $rowDataRecaudo['estado'];
			$numeroFactura = $rowDataRecaudo['numero_factura'];

			/* Valida estado del pago S - activo || N - anulado */
			if ($estadoRecaudo == 'S') {
				/* Valida la fecha de bloqueo */
				$sqlFechaBloqueo = "SELECT valor_final AS fecha_bloqueo FROM dominios WHERE nombre_dominio = 'PERMISO_MODIFICA_DOC' AND valor_inicial = '$_SESSION[cedulausu]'";
				$rowFechaBloqueo = ($legacyQueryResult = mysqli_query($linkbd, $sqlFechaBloqueo)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
				$fechaBloqueo = $rowFechaBloqueo['fecha_bloqueo'];

				if ($fechaRecaudo >= $fechaBloqueo) {
					/* The receipt and its voucher (type 30) are annulled together; VoucherStore annuls header and lines. */
					$linkbd->begin_transaction();
					$sqlAnulaRecaudo = "UPDATE srvrecibo_caja SET estado = 'N' WHERE consecutivo = $consecutivoRecaudo";
					mysqli_query($linkbd, $sqlAnulaRecaudo);

					$voucherAnnul = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::annulForUser(new \Modules\Contabilidad\Comprobante\ComprobanteKey(30, (int) $consecutivoRecaudo), $linkbd, (string) $_SESSION['cedulausu']);

					if ($voucherAnnul['status']) {
						$sqlEstadoFactura = "UPDATE srvcortes_detalle SET estado_pago = 'S' WHERE numero_facturacion = $numeroFactura";
						mysqli_query($linkbd, $sqlEstadoFactura);
						$linkbd->commit();

						$_POST['estadoPago'] = 'PAGO ANULADO';
						$color = 'width: 100%; text-align:center; background: #f51414ff;';

		?><script>
						Swal.fire("Anulado exitoso!", "", "success");
					</script><?php
					} else {
						$linkbd->rollback();
						echo "<script>Swal.fire('No se pudo anular el recaudo', " . json_encode($voucherAnnul['msg'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . ", 'error');</script>";
					}
							} else {
								?><script>
						Swal.fire("Fecha bloqueada, no puede anular el recaudo!", "", "warning");
					</script><?php
							}
						} else {
								?><script>
					Swal.fire("Recaudo no se encuentra activo!", "", "warning");
				</script><?php
						}
					}

					if (@$_POST['oculto'] == "") {
						$_POST['consecutivo'] = $_GET['idban'];

						//declaracion variables
						$cargoFijo = [];
						$consumoBasico = [];
						$consumoConMedidor = [];
						$interesMoratorio = [];
						$subsidio = [];
						$exoneracion = [];
						$contribucion = [];
						$saldoFacturaVencida = [];
						$acuerdoPago = [];
						$codigoServicio = [];
						$nombreServicio = [];
						$valorReal = [];
						$c = 0;

						//base srvrecibo_caja
						$sqlReciboCaja = "SELECT * FROM srvrecibo_caja WHERE consecutivo = '$_POST[consecutivo]'";
						$resReciboCaja = mysqli_query($linkbd, $sqlReciboCaja);
						$rowReciboCaja = $resReciboCaja instanceof \mysqli_result ? mysqli_fetch_assoc($resReciboCaja) : null;

						$_POST['fecha_pago'] = $rowReciboCaja['fecha'];
						$_POST['modoRecaudo'] = $rowReciboCaja['tipo_pago'];
						$_POST['tipoMovimiento'] = $rowReciboCaja['tipo_movimiento'];
						$_POST['numeroFactura'] = $rowReciboCaja['numero_factura'];
						$_POST['concepto'] = $rowReciboCaja['concepto'];
						$_POST['valor'] = $rowReciboCaja['valor_pago'];
						$_POST['documento'] = encuentraDocumentoTerceroConIdCliente($rowReciboCaja['id_cliente']);
						$_POST['nombreCliente'] = encuentraNombreTerceroConIdCliente($rowReciboCaja['id_cliente']);
						$_POST['banco'] = $rowReciboCaja['numero_cuenta'];
						$_POST['nbanco'] = buscaCuentaEnCuentasnicsp($rowReciboCaja['numero_cuenta']);
						$totalg = number_format((float) ($_POST['valor'] ?? 0), 2, '.', '');
						$_POST['letras'] = convertirdecimal($totalg, '.');

						switch ($rowReciboCaja['estado']) {
							case 'S':
								$_POST['estadoPago'] = 'PAGO REALIZADO';
								$color = 'width: 100%; text-align:center; background: #8FFF4B;';
								break;

							case 'N':
								$_POST['estadoPago'] = 'PAGO ANULADO';
								$color = 'width: 100%; text-align:center; background: #f51414ff;';
								break;
						}


						//base srvcortes_detalles
						$sqlCorteDetalles = "SELECT * FROM srvcortes_detalle WHERE numero_facturacion = '$_POST[numeroFactura]'";
						$resCorteDetalles = mysqli_query($linkbd, $sqlCorteDetalles);
						$rowCorteDetalles = $resCorteDetalles instanceof \mysqli_result ? mysqli_fetch_assoc($resCorteDetalles) : null;

						$_POST['corte'] = $rowCorteDetalles['id_corte'];


						//Nombre de servicio
						$sqlDetallesFacturacion = "SELECT id_servicio FROM srvdetalles_facturacion WHERE numero_facturacion = '$rowReciboCaja[numero_factura]' AND tipo_movimiento = '101' GROUP BY (id_servicio)";
						$resDetallesFacturacion = mysqli_query($linkbd, $sqlDetallesFacturacion);
						while ($rowDetallesFacturacion = $resDetallesFacturacion instanceof \mysqli_result ? mysqli_fetch_assoc($resDetallesFacturacion) : null) {
							$codigoServicio[] = $rowDetallesFacturacion['id_servicio'];

							$sqlServicio = "SELECT nombre FROM srvservicios WHERE id = '$rowDetallesFacturacion[id_servicio]'";
							$resServicio = mysqli_query($linkbd, $sqlServicio);
							while ($rowServicio = $resServicio instanceof \mysqli_result ? mysqli_fetch_assoc($resServicio) : null) {
								$nombreServicio[] = $rowServicio['nombre'];
							}
						}

						//base srvdetalles_facturacion
						$sqlDetallesFacturacion = "SELECT id_servicio, id_tipo_cobro, credito, debito FROM srvdetalles_facturacion WHERE numero_facturacion = '$rowReciboCaja[numero_factura]' AND tipo_movimiento = '101'";
						$resDetallesFacturacion = mysqli_query($linkbd, $sqlDetallesFacturacion);
						while ($rowDetallesFacturacion = $resDetallesFacturacion instanceof \mysqli_result ? mysqli_fetch_assoc($resDetallesFacturacion) : null) {
							switch ($rowDetallesFacturacion['id_tipo_cobro']) {
								case 1:
									$cargoFijo[] = $rowDetallesFacturacion['credito'];
									break;

								case 2:
									$consumoBasico[] = $rowDetallesFacturacion['credito'];
									break;

								case 3:
									$consumoConMedidor[] = $rowDetallesFacturacion['credito'];
									break;

								case 5:
									$subsidio[] = $rowDetallesFacturacion['debito'];
									break;

								case 6:
									$exoneracion[] = $rowDetallesFacturacion['debito'];
									break;

								case 7:
									$contribucion[] = $rowDetallesFacturacion['credito'];
									break;

								case 8:
									$saldoFacturaVencida[] = $rowDetallesFacturacion['credito'];
									break;

								case 9:
									$acuerdoPago[] = $rowDetallesFacturacion['credito'];
									break;
								case 10:
									$saldoFacturaVencida[] = $rowDetallesFacturacion['credito'];
									break;

								case 11:
									$interesMoratorio[] = $rowDetallesFacturacion['credito'];
									break;
							}
							$c++;
						}

						for ($i = 0; $i < count($cargoFijo); $i++) {
							//valor total
							$valorReal[] = $cargoFijo[$i] + $consumoBasico[$i] + $consumoConMedidor[$i] + $contribucion[$i] + $saldoFacturaVencida[$i] + $acuerdoPago[$i] - $subsidio[$i] - $exoneracion[$i];

							$_POST['codigoServicio'][]   = $codigoServicio[$i];
							$_POST['nombreServicio'][]   = $nombreServicio[$i];
							$_POST['cargoFijo'][]	     = $cargoFijo[$i];
							$_POST['conMedidor'][]	     = $consumoConMedidor[$i];
							$_POST['sinMedidor'][]	     = $consumoBasico[$i];
							$_POST['interesMoratorio'][] = $interesMoratorio[$i];
							$_POST['contribuciones'][]   = $contribucion[$i];
							$_POST['subsidios'][] 	     = $subsidio[$i];
							$_POST['exoneraciones'][]    = $exoneracion[$i];
							$_POST['saldo'][]		     = $saldoFacturaVencida[$i];
							$_POST['acuerdo'][]		     = $acuerdoPago[$i];
							$_POST['valorReal'][]	     = $valorReal[$i];
						}
					}
							?>

		<table class="inicio ancho">
			<tr>
				<td class="titulos" colspan="8">.: Recibo de Caja</td>

				<td class="cerrar" style="width:7%" onClick="location.href='serv-principal.php'">Cerrar</td>
			</tr>

			<tr>
				<td class="tamano01" style="width:10%;">Consecutivo:</td>

				<td style="width:15%;">
					<input type="text" name="consecutivo" id="consecutivo" value="<?php echo @$_POST['consecutivo']; ?>" style="width:100%;height:30px;text-align:center;" readonly />
				</td>

				<td class="tamano01" style="width:10%;">Corte:</td>

				<td style="width:15%;">
					<input type="text" name="corte" id="corte" value="<?php echo @$_POST['corte']; ?>" style="width:100%;height:30px;text-align:center;" readonly />
				</td>

				<td class="tamano01" style="width:10%;">Fecha de Pago</td>

				<td style="width:15%;">
					<input type="text" name="fecha_pago" id="fecha_pago" value="<?php echo @$_POST['fecha_pago'] ?>" maxlength="10" onKeyUp="return tabular(event,this)" id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="height:30px;text-align:center;width:85%;" readonly />
				</td>

				<td class="tamano01" style="width: 8%;">Estado de Pago:</td>

				<td>
					<input type="text" name="estadoPago" id="estadoPago" style="<?php echo $color; ?>" value="<?php echo @$_POST['estadoPago']; ?>" readonly>
				</td>

			</tr>

			<tr>
				<td class="tamano01">Recaudo en: </td>

				<td>
					<input type="text" name="modoRecaudo" id="modoRecaudo" value="<?php echo $_POST['modoRecaudo'] ?>" style="width:100%; height:30px; text-align:center;" readonly>
				</td>

				<td class="tamano01">Tipo de Movimiento:</td>

				<td>
					<input type="text" name="tipoMovimiento" id="tipoMovimiento" style="width: 100%; height: 30px; text-align:center;" value="<?php echo $_POST['tipoMovimiento'] ?>" readonly>
				</td>

				<td class="tamano01" style="width:2cm;">N&deg; de Factura:</td>

				<td style="width:15%;">
					<input type="text" name="numeroFactura" id="numeroFactura" value="<?php echo @$_POST['numeroFactura']; ?>" style="width:100%; height:30px; text-align:center" onChange='buscarFactura()' readonly />

					<input type="hidden" value="" name="bc" id="bc">
				</td>
			</tr>

			<tr>
				<td class="saludo1">Cuenta Recaudo: </td>

				<td>
					<input type="text" id="banco" name="banco" style="width:100%; text-align:center;" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="" value="<?php echo $_POST['banco'] ?>" onClick="document.getElementById('banco').focus();document.getElementById('banco').select();" readonly>

					<input type="hidden" name="cuentaBancaria" id="cuentaBancaria" value="">
				</td>

				<td colspan="2">
					<input type="text" name="nbanco" id="nbanco" style="width:100%;" value="<?php echo $_POST['nbanco'] ?>" readonly>
				</td>
			</tr>

			<tr>
				<td class="tamano01" style="width:2cm;">Concepto:</td>

				<td style="width:15%;" colspan="3">
					<input type="text" name="concepto" id="concepto" value="<?php echo @$_POST['concepto']; ?>" style="width:100%;height:30px;" readonly />
				</td>

				<td class="tamano01" style="width:2cm;">Valor:</td>

				<td style="width:15%;">
					<input type="text" name="valor" id="valor" value="<?php echo @$_POST['valor']; ?>" style="width:100%; height:30px; text-align:center;" readonly />
				</td>
			</tr>

			<tr>
				<td class="tamano01" style="width:2cm;">Documento:</td>

				<td style="width:15%;">
					<input type="text" name="documento" id="documento" value="<?php echo @$_POST['documento']; ?>" style="width:100%; height:30px; text-align:center;" readonly />
				</td>

				<td class="tamano01" style="width:2cm;">Contribuyente:</td>

				<td style="width:15%;" colspan="3">
					<input type="text" name="nombreCliente" id="nombreCliente" value="<?php echo @$_POST['nombreCliente']; ?>" style="width:100%;height:30px;" />
				</td>
			</tr>

			<tr>
				<td class="tamano01" style="width: 3cm;">Descripci&oacute;n:</td>

				<td colspan="7">
					<input type="text" name="descripcion" id="descripcion" value="<?php echo $_POST['descripcion'] ?>" style="width:100%;height:30px;">
				</td>
			</tr>
		</table>

		<table class="inicio">

			<?php
			if (@$_POST['oculto']) {
			}
			?>

			<tr>
				<td class="titulos" colspan="12">.: Detalles de la Factura Pagada</td>
			</tr>

			<tr class="titulos2">
				<td style="text-align:center;">C&oacute;digo</td>
				<td style="text-align:center;">Servicio</td>
				<td style="text-align:center;">Cargo Fijo</td>
				<td style="text-align:center;">Cobro con medidor</td>
				<td style="text-align:center;">Cobro sin medidor</td>
				<td style="text-align:center;">Contribuciones</td>
				<td style="text-align:center;">Subsidios</td>
				<td style="text-align:center;">Exoneraciones</td>
				<td style="text-align:center;">Saldos</td>
				<td style="text-align: center;">Interes Moratorio</td>
				<td style="text-align:center;">Acuerdos de Pago</td>
				<td style="text-align:center;">Valor real</td>
			</tr>

			<?php
			echo "
						
					";


			for ($x = 0; $x < count((array) $_POST['codigoServicio']); $x++) {
				echo "
							<input type='hidden' name='codigoServicio[]' value='" . $_POST['codigoServicio'][$x] . "'/>
							<input type='hidden' name='nombreServicio[]' value='" . $_POST['nombreServicio'][$x] . "'/>
							<input type='hidden' name='valorReal[]' value='" . $_POST['valorReal'][$x] . "'/>

							<tr class='saludo1a'>
								<td class='' style='text-align:center;width:5%;'>" . $_POST['codigoServicio'][$x] . "</td>

								<td class='' style='text-align:center;width:10%;'>" . $_POST['nombreServicio'][$x] . "</td>

								<td class='' style='text-align:center;width:9%;'>" . number_format((float) ($_POST['cargoFijo'][$x] ?? 0), 2, ',', '.') . "</td>
								
								<td class='' style='text-align:center;width:9%;'>" . number_format((float) ($_POST['conMedidor'][$x] ?? 0), 2, ',', '.') . "</td>
							
								<td class='' style='text-align:center;width:9%;'>" . number_format((float) ($_POST['sinMedidor'][$x] ?? 0), 2, ',', '.') . "</td>

								<td class='' style='text-align:center;width:9%;'>" . number_format((float) ($_POST['contribuciones'][$x] ?? 0), 2, ',', '.') . "</td>
									
								<td class='' style='text-align:center;width:9%;'>" . number_format((float) ($_POST['subsidios'][$x] ?? 0), 2, ',', '.') . "</td>
					
								<td class='' style='text-align:center;width:9%;'>" . number_format((float) ($_POST['exoneraciones'][$x] ?? 0), 2, ',', '.') . "</td>
							
								<td class='' style='text-align:center;width:9%;'>" . number_format((float) ($_POST['saldo'][$x] ?? 0), 2, ',', '.') . "</td>

								<td class='' style='text-align:center;width:9%;'>" . number_format((float) ($_POST['interesMoratorio'][$x] ?? 0), 2, ',', '.') . "</td>
								
								<td class='' style='text-align:center;width:9%;'>" . number_format((float) ($_POST['acuerdo'][$x] ?? 0), 2, ',', '.') . "</td>
							
								<td class='' style='text-align:center;width:9%;'>" . number_format((float) ($_POST['valorReal'][$x] ?? 0), 2, ',', '.') . "</td>
							</tr>";
			}

			echo "
					<tr class='titulos2'>
						<td style='text-align:center;' colspan='2'>Total:</td>

						<td style='text-align:center;'>" . number_format((float) ($_POST['totalCargoFijo'] ?? 0), 2, ',', '.') . "</td>
						
						<td style='text-align:center;'>" . number_format((float) ($_POST['totalCobroConMedidor'] ?? 0), 2, ',', '.') . "</td>
						
						<td style='text-align:center;'>" . number_format((float) ($_POST['totalCobroSinMedidor'] ?? 0), 2, ',', '.') . "</td>

						<td style='text-align:center;'>" . number_format((float) ($_POST['totalContribuciones'] ?? 0), 2, ',', '.') . "</td>
							
						<td style='text-align:center;'>" . number_format((float) ($_POST['totalSubsidios'] ?? 0), 2, ',', '.') . "</td>
							
						<td style='text-align:center;'>" . number_format((float) ($_POST['totalExoneraciones'] ?? 0), 2, ',', '.') . "</td>

						<td style='text-align:center;'>" . number_format((float) ($_POST['totalSaldo'] ?? 0), 2, ',', '.') . "</td>

						<td style='text-align:center;'>" . number_format((float) ($_POST['totalInteresMoratorio'] ?? 0), 2, ',', '.') . "</td>

						<td style='text-align:center;'>" . number_format((float) ($_POST['totalAcuerdo'] ?? 0), 2, ',', '.') . "</td>

						<td style='text-align:center;'>" . number_format((float) ($_POST['totalValorReal'] ?? 0), 2, ',', '.') . "</td>
					</tr>";
			?>
		</table>

		<input type="hidden" name="oculto" id="oculto" value="1" />
		<input type="hidden" name="id_cliente" id="id_cliente" value="<?php echo $_POST['id_cliente'] ?>" />
		<input type="hidden" name="letras" id="letras" value="<?php echo @$_POST['letras'] ?>" />

		<?php
		if (@$_POST['oculto'] == "2") {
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
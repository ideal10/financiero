<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=uf8");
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
titlepag();
if (!checkPermisoLegacy("r", "serv-comparacion-cont-factura-doce.php")) {
    header("location: index2");
    die();
}
?>
<!DOCTYPE>
<html lang="en">

<head>
	<meta charset="UTF-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge" />
	<title>IDEAL 10 - Contabilidad</title>
	<link href="css/css2n.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3n.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/cssSP.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function generarInforme() {

			var fechaInicial = document.getElementById('fechaini').value;
			var fechaFinal = document.getElementById('fechafin').value;

			if (fechaInicial != '' && fechaFinal != '') {

				if (fechaInicial <= fechaFinal) {

					document.form2.oculto.value = '2';
					document.form2.submit();
				} else {
					Swal.fire({
						icon: 'warning',
						title: 'Fecha inicial debe ser menor a la fecha final'
					})
				}
			} else {
				Swal.fire({
					icon: 'warning',
					title: 'Ingrese ambas fechas'
				})
			}
		}

		function direccionaComprobante(idCat, tipo_compro, num_compro) {

			window.open("cont-buscacomprobantes.php?idCat=" + idCat + "&tipo_compro=" + tipo_compro + "&num_compro=" + num_compro);
		}

		function reflejar(diferencia, codigoComprobante) {

			// if (diferencia != 0) {

			// 	Swal.fire({
			// 		icon: 'question',
			// 		title: 'Seguro que quieres reflejar?',
			// 		showDenyButton: true,
			// 		confirmButtonText: 'Reflejar',
			// 		denyButtonText: 'Cancelar',
			// 		}).then((result) => {
			// 		if (result.isConfirmed) {
			// 			document.form2.oculto.value = '3';
			// 			document.form2.diferencia.value = diferencia;
			// 			document.form2.codigoComprobante.value = codigoComprobante;
			// 			document.form2.submit();
			// 		} else if (result.isDenied) {
			// 			Swal.fire('reflejar cancelado', '', 'info')
			// 		}
			// 	})
			// } 
		}

		function reflejarMasivo() {
			var fechaInicial = document.getElementById('fechaini').value;
			var fechaFinal = document.getElementById('fechafin').value;

			if (fechaInicial != '' && fechaFinal != '') {

				// Swal.fire({
				// 	icon: 'question',
				// 	title: 'Seguro que quieres hacer reflejo masivo?',
				// 	showDenyButton: true,
				// 	confirmButtonText: 'Reflejar todos',
				// 	denyButtonText: 'Cancelar',
				// 	}).then((result) => {
				// 	if (result.isConfirmed) {
				// 		document.form2.oculto.value = '4';
				// 		document.form2.submit();
				// 	} else if (result.isDenied) {
				// 		Swal.fire('reflejo masivo cancelado', '', 'info')
				// 	}
				// })
			} else {

				Swal.fire({
					icon: 'warning',
					title: 'Ingrese ambas fechas'
				})
			}
		}

		$(window).load(function() {
			$('#cargando').hide();
		});

		function excel() {
			document.form2.action = "serv-excel-facturacion-cont-doce.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
	</script>

	<?php

	$scrtop = @$_GET['scrtop'];
	if ($scrtop == "") $scrtop = 0;
	echo "<script>
					window.onload=function()
					{
						$('#divdet').scrollTop(" . $scrtop . ")
					}
				</script>";
	?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'cont']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'cont']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Agenda</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z"></path>
				</svg>
			</button>
			<button type="button" onclick="mypop=window.open('cont-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Duplicar pantalla</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path>
				</svg>
			</button>
			<button type="button" onclick="excel()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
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
		<table class="inicio ancho">
			<tr>
				<td class="titulos" colspan="7">Comparación facturcion servicios públicos - contabilidad</td>
				<td class="cerrar" style="width:7%" onClick="location.href='serv-principal.php'">Cerrar</td>
			</tr>

			<tr>
				<td class="tamano01">Fecha Inicial: </td>
				<td>
					<input type="search" name="fechaini" id="fechaini" title="DD/MM/YYYY" value="<?php echo $_POST['fechaini']; ?>" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)" maxlength="10" class="colordobleclik" placeholder="DD/MM/YYYY" onDblClick="displayCalendarFor('fechaini');" autocomplete="off" onChange="" style="text-align: center;" />
				</td>

				<td class="tamano01">Fecha Final: </td>
				<td>
					<input type="search" name="fechafin" id="fechafin" title="DD/MM/YYYY" value="<?php echo $_POST['fechafin']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" class="colordobleclik" placeholder="DD/MM/YYYY" onDblClick="displayCalendarFor('fechafin');" autocomplete="off" onChange="" style="text-align: center;" />
				</td>

				<td style="padding-bottom:0px">
					<em class="botonflechaverde" id="filtro" onclick="generarInforme();">Generar Informe</em>
				</td>
			</tr>

			<tr>
				<?php
				echo "
							<td>
								<div id='titulog1' style='display:none; float:left'></div>
								<div id='progreso' class='ProgressBar' style='display:none; float:left'>
									<div class='ProgressBarText'><span id='getprogress'></span>&nbsp;% </div>
									<div id='getProgressBarFill'></div>
								</div>
							</td>";
				?>
			</tr>
		</table>

		<div class="subpantalla" style="height:69%; width:99.6%; margin-top:0px; overflow-x:hidden">
			<table class='inicio'>
				<tr>
					<td colspan='90' class='titulos'>Resultados Busqueda:</td>
				</tr>
				<tr class='titulos ' style='text-align:center;'>
					<td colspan="4">Servicios Públicos</td>
					<td colspan="2">Contabilidad</td>
					<td colspan="2">Herramientas</td>
				</tr>
				<tr class="titulos2" style='text-align:center;'>
					<td>Numero de factura</td>
					<td>Fecha</td>
					<td>Cod usuario</td>
					<td>Valor Facturado</td>
					<td>Valor contabilidad</td>
					<td>Diferencia</td>
					<td>Visualizar</td>
					<td>Reflejar <img src='imagenes/reflejar1.png' class='icoop' title='Reflejar' onclick="reflejarMasivo();" /></td>
				</tr>

				<?php
				$co = "zebra1";
				$co2 = "zebra2";
				$valorTotal = 0;

				$codigoComprobante = 29;
				$sqlIdCat = "SELECT id_cat FROM tipo_comprobante WHERE codigo = '$codigoComprobante'";
				$rowIdCat = ($legacyQueryResult = mysqli_query($linkbd, $sqlIdCat)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;


				if ($_POST['fechaini'] != '') {

					$fec = explode("/", $_POST['fechaini']);
					$fechaInicial = $fec[2] . '-' . $fec[1] . '-' . $fec[0];
				} else {
					$fechaInicial = "";
				}

				if ($_POST['fechafin'] != '') {

					$fec = explode("/", $_POST['fechafin']);
					$fechaFinal = $fec[2] . '-' . $fec[1] . '-' . $fec[0];
				} else {
					$fechaFinal = "";
				}


				if ($fechaInicial != '' && $fechaFinal != '') {

					$sqlReciboCaja = "SELECT numero_facturacion, SUM(credito), id_cliente, fecha_movimiento FROM srvdetalles_facturacion WHERE estado = 'S' AND fecha_movimiento BETWEEN '$fechaInicial' AND '$fechaFinal' AND tipo_movimiento = '101' AND (id_tipo_cobro = '1' OR id_tipo_cobro = '2') GROUP BY (numero_facturacion) ORDER BY numero_facturacion ASC";
				} else {
					$sqlReciboCaja = "";
				}

				$resReciboCaja = mysqli_query($linkbd, $sqlReciboCaja);
				while ($rowReciboCaja = $resReciboCaja instanceof \mysqli_result ? mysqli_fetch_assoc($resReciboCaja) : null) {

					$valorTotal += $rowReciboCaja['SUM(credito)'];
					$valorTotal2 = $rowReciboCaja['SUM(credito)'];

					$sqlComprobanteCab = "SELECT fecha FROM comprobante_cab WHERE tipo_comp = $codigoComprobante AND numerotipo = $rowReciboCaja[numero_facturacion]";
					$rowComprobanteCab = ($legacyQueryResult = mysqli_query($linkbd, $sqlComprobanteCab)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

					$sqlComprobanteDet = "SELECT SUM(valdebito), SUM(valcredito) FROM comprobante_det WHERE tipo_comp = $codigoComprobante AND numerotipo = $rowReciboCaja[numero_facturacion] AND LEFT(cuenta,2)='13'";
					$rowComprobanteDet = ($legacyQueryResult = mysqli_query($linkbd, $sqlComprobanteDet)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

					$valorBanco = $rowComprobanteDet['SUM(valdebito)'];

					$sqlUsuario = "SELECT cod_usuario FROM srvclientes WHERE id = $rowReciboCaja[id_cliente]";
					$rowUsuario = ($legacyQueryResult = mysqli_query($linkbd, $sqlUsuario)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

					$diferencia = $rowReciboCaja['SUM(credito)'] - $valorBanco;

					$estilo = "";

					if ($diferencia <= -100 || $diferencia >= 100) {
						$estilo = "background-color: #FE5050;";
					}

					echo "
									<input type='hidden' name='numeroFactura[]' value='$rowReciboCaja[numero_facturacion]'>
									<input type='hidden' name='fecha[]' value='$rowReciboCaja[fecha_movimiento]'>
									<input type='hidden' name='codUsuario[]' value='$rowUsuario[cod_usuario]'>
									<input type='hidden' name='valorFactura[]' value='$valorTotal2'>
								";

				?>
					<tr class='<?php echo $co ?>' style="text-transform:uppercase; text-align:center;">
						<td> <?php echo $rowReciboCaja['numero_facturacion'] ?> </td>
						<td> <?php echo date('d-m-Y', strtotime($rowReciboCaja['fecha_movimiento'])) ?> </td>
						<td> <?php echo $rowUsuario['cod_usuario'] ?> </td>
						<td> $ <?php echo number_format(round($valorTotal2), 2, ',', '.') ?> </td>
						<td> $ <?php echo number_format((float) ($valorBanco ?? 0), 2, ',', '.') ?> </td>
						<td style="<?php echo $estilo; ?>"> $ <?php echo number_format(round($diferencia), 2, ',', '.') ?> </td>
						<td style='text-align:center;'>
							<img src='imagenes/find02.png' class='icoop' title='Visualizar' onclick="direccionaComprobante(<?php echo $rowIdCat['id_cat'] ?>, <?php echo $codigoComprobante ?>, <?php echo $rowReciboCaja['numero_facturacion'] ?>);" />
						</td>
						<td style='text-align:center;'>
							<img src='imagenes/reflejar1.png' class='icoop' title='Reflejar' onclick="reflejar(<?php echo $diferencia ?>, <?php echo $rowReciboCaja['numero_facturacion'] ?>)" />
						</td>
					</tr>

				<?php
					$aux = $co;
					$co = $co2;
					$co2 = $aux;
				}
				?>
				<tr>
					<td colspan='2'></td>
					<td>Totales:</td>
					<td class='saludo3' style='text-align:right;'><?php echo "$" . number_format(round($valorTotal), 2, ',', '.') ?><input type='hidden' name='valorTotal' value="<?php echo $valorTotal ?>"></td>

				</tr>
			</table>
		</div>

		<input type="hidden" name="oculto" id="oculto" value="1" />
		<input type="hidden" name="diferencia" id="diferencia" value="0" />
		<input type="hidden" name="codigoComprobante" id="codigoComprobante" value="0">

		<?php
		/*
		 * The repair adds the adjustment lines to the voucher through VoucherStore:
		 * the active voucher is rewritten with its lines plus the adjustment, or
		 * created with the adjustment when the payment has none. Answers ['status', 'msg'].
		 */
		$repararComprobante = function (\Modules\Contabilidad\Comprobante\ComprobanteKey $voucherKey, string $fecha, string $concepto, array $lineas) use ($linkbd): array {
			$store = new \Modules\Contabilidad\Comprobante\ComprobanteStore($linkbd);
			$guard = \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($linkbd), (string) ($_SESSION['cedulausu'] ?? ''));
			try {
				$cabecera = $store->reader()->activeHeader($voucherKey);
				if ($cabecera !== null) {
					$store->update($voucherKey, $cabecera->date, $cabecera->concept, [...$store->reader()->lines($voucherKey), ...$lineas], $guard);
				} elseif ($store->reader()->headerDates($voucherKey) === []) {
					$store->create($voucherKey->type, $voucherKey->number, $fecha, $concepto, $lineas, \Modules\Contabilidad\Comprobante\CabeceraTotals::DebitCredit, $guard);
				} else {
					return ['status' => false, 'msg' => \Modules\Contabilidad\Comprobante\ComprobanteStore::ALREADY_ANNULLED];
				}

				return ['status' => true, 'msg' => ''];
			} catch (\Modules\Contabilidad\Comprobante\InvalidComprobanteWrite $e) {
				return ['status' => false, 'msg' => $e->getMessage()];
			}
		};
		if ($_POST['oculto'] == '3') {

			if ($_POST['codigoComprobante'] != "0") {

				$sqlsp = "SELECT fecha_recaudo, concepto, documento, YEAR(fecha_recaudo) FROM srv_recaudo_factura WHERE codigo_recaudo = '$_POST[codigoComprobante]'";
				$rowsp = ($legacyQueryResult = mysqli_query($linkbd, $sqlsp)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

				$sqlServicio = "SELECT cargo_fijo_u, cc, nombre FROM srvservicios WHERE id = 1";
				$resServicio = mysqli_query($linkbd, $sqlServicio);
				$rowServicio = $resServicio instanceof \mysqli_result ? mysqli_fetch_row($resServicio) : null;

				$concepto = concepto_cuentasn2($rowServicio[0], 'SS', 10, $rowServicio[1], $rowsp['fecha_recaudo']);

				for ($i = 0; $i < count(is_countable($concepto) ? $concepto : (array) $concepto); $i++) {
					if ($concepto[$i][2] == 'S') {
						$cuentaDebito = $concepto[$i][0];
					}
				}

				$cuentaBancaria = "111005001";

				$terceroAjuste = (string) ($rowsp['documento'] ?? '');
				$ccAjuste = (string) ($rowServicio[1] ?? '');
				$detalleAjuste = (string) ($rowsp['concepto'] ?? '');
				if ($_POST['diferencia'] > 0) {
					$valorAjuste = (float) $_POST['diferencia'];
					$lineasAjuste = [
						\Modules\Contabilidad\Comprobante\ComprobanteLine::of($cuentaBancaria, $terceroAjuste, $ccAjuste, $detalleAjuste, $valorAjuste, 0.0),
						\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $cuentaDebito, $terceroAjuste, $ccAjuste, $detalleAjuste, 0.0, $valorAjuste),
					];
				} else {

					$_POST['diferencia'] = $_POST['diferencia'] * -1;
					$valorAjuste = (float) $_POST['diferencia'];
					$lineasAjuste = [
						\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $cuentaDebito, $terceroAjuste, $ccAjuste, $detalleAjuste, $valorAjuste, 0.0),
						\Modules\Contabilidad\Comprobante\ComprobanteLine::of($cuentaBancaria, $terceroAjuste, $ccAjuste, $detalleAjuste, 0.0, $valorAjuste),
					];
				}
				$resultado = $repararComprobante(new \Modules\Contabilidad\Comprobante\ComprobanteKey((int) $codigoComprobante, (int) $_POST['codigoComprobante']), (string) ($rowsp['fecha_recaudo'] ?? ''), $detalleAjuste, $lineasAjuste);

				if ($resultado['status']) {
					echo "
							<script>
								document.form2.submit();
							</script>";
				} else {
					echo "
							<script>
								Swal.fire({
									icon: 'error',
									title: 'Error en reflejar',
									text: " . json_encode($resultado['msg'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . "
								})
							</script>";
				}
			} else {

				echo "
								<script>
									Swal.fire({
										icon: 'error',
										title: 'Error en reflejar, codigo comprobante'
									})
								</script>
							";
			}
		}

		if ($_POST['oculto'] == '4') {

			$sqlsp = "SELECT codigo_recaudo, valor_pago, id_cliente, fecha_recaudo, YEAR(fecha_recaudo), documento, concepto FROM srv_recaudo_factura WHERE fecha_recaudo BETWEEN '$fechaInicial' AND '$fechaFinal' ORDER BY codigo_recaudo ASC";
			$ressp = mysqli_query($linkbd, $sqlsp);
			$erroresReflejo = [];
			while ($rowsp = $ressp instanceof \mysqli_result ? mysqli_fetch_assoc($ressp) : null) {

				$diferencia = 0;
				$validacion01 = 0;

				$sqlComprobanteCab = "SELECT * FROM comprobante_cab WHERE tipo_comp = $codigoComprobante AND numerotipo = $rowsp[codigo_recaudo]";
				$validacion01 = ($legacyQueryResult = mysqli_query($linkbd, $sqlComprobanteCab)) instanceof \mysqli_result ? mysqli_num_rows($legacyQueryResult) : null;

				$sqlComprobanteDet = "SELECT SUM(valdebito), SUM(valcredito) FROM comprobante_det WHERE tipo_comp = $codigoComprobante AND numerotipo = $rowsp[codigo_recaudo] AND LEFT(cuenta,2)='11'";
				$rowComprobanteDet = ($legacyQueryResult = mysqli_query($linkbd, $sqlComprobanteDet)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

				$valorBanco = $rowComprobanteDet['SUM(valdebito)'] - $rowComprobanteDet['SUM(valcredito)'];

				$diferencia = $rowsp['valor_pago'] - $valorBanco;

				/* A payment without a voucher and without a difference gets no voucher: the store refuses one with no lines. */

				if ($diferencia != 0) {

					//arregla diferencia

					$sqlServicio = "SELECT cargo_fijo_u, cc, nombre FROM srvservicios WHERE id = 1";
					$resServicio = mysqli_query($linkbd, $sqlServicio);
					$rowServicio = $resServicio instanceof \mysqli_result ? mysqli_fetch_row($resServicio) : null;

					$concepto = concepto_cuentasn2($rowServicio[0], 'SS', 10, $rowServicio[1], $rowsp['fecha_recaudo']);

					for ($i = 0; $i < count(is_countable($concepto) ? $concepto : (array) $concepto); $i++) {
						if ($concepto[$i][2] == 'S') {
							$cuentaDebito = $concepto[$i][0];
						}
					}

					$cuentaBancaria = "111005001";

					$terceroAjuste = (string) ($rowsp['documento'] ?? '');
					$ccAjuste = (string) ($rowServicio[1] ?? '');
					$detalleAjuste = (string) ($rowsp['concepto'] ?? '');
					if ($diferencia > 0) {

						$diferencia = round($diferencia, 2);
						$lineasAjuste = [
							\Modules\Contabilidad\Comprobante\ComprobanteLine::of($cuentaBancaria, $terceroAjuste, $ccAjuste, $detalleAjuste, (float) $diferencia, 0.0),
							\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $cuentaDebito, $terceroAjuste, $ccAjuste, $detalleAjuste, 0.0, (float) $diferencia),
						];
					} else {

						$diferencia = $diferencia * -1;
						$diferencia = round($diferencia, 2);
						$lineasAjuste = [
							\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $cuentaDebito, $terceroAjuste, $ccAjuste, $detalleAjuste, (float) $diferencia, 0.0),
							\Modules\Contabilidad\Comprobante\ComprobanteLine::of($cuentaBancaria, $terceroAjuste, $ccAjuste, $detalleAjuste, 0.0, (float) $diferencia),
						];
					}
					$resultado = $repararComprobante(new \Modules\Contabilidad\Comprobante\ComprobanteKey((int) $codigoComprobante, (int) $rowsp['codigo_recaudo']), (string) $rowsp['fecha_recaudo'], $detalleAjuste, $lineasAjuste);
					if (!$resultado['status']) {
						$erroresReflejo[] = $rowsp['codigo_recaudo'] . ': ' . $resultado['msg'];
					}
				}
			}

			if ($erroresReflejo === []) {
				echo "
						<script>
							document.form2.submit();
						</script>";
			} else {
				echo "
						<script>
							Swal.fire({
								icon: 'error',
								title: 'No se reflejaron algunos comprobantes',
								text: " . json_encode(implode(' | ', $erroresReflejo), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . "
							}).then(() => document.form2.submit());
						</script>";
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
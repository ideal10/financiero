<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=uft8");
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
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="utf8" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 - Servicios publicos</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/cssSP.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>

	<script>
		$(window).load(function() {
			$('#cargando').hide();
		});

		function generarfacturas() {
			var corte = parseInt(document.getElementById('corte').value);

			if ((corte != '-1')) {
				document.form2.oculto.value = '2';
				document.form2.submit();
			}
		}

		function actualizar() {
			document.form2.submit();
		}

		function excell() {
			document.form2.action = "serv-reporteSubsidiosExcel.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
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
			<button type="button" onclick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Agenda</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z"></path>
				</svg>
			</button>
			<button type="button" onclick="mypop=window.open('serv-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="excell()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>

	<form name="form2" method="post">
		<table class="inicio ancho" style="width:99.5%">
			<tr>
				<td class="titulos" colspan="3">Reporte Subsidio Servicios Públicos</td>
				<td class="cerrar" style="width:7%" onClick="location.href='serv-principal.php'">Cerrar</td>
			</tr>

			<tr>
				<td class="tamano01" style="width: 3cm;">Corte Liquidado:</td>
				<td style="width: 20%;">
					<select name="corte" id="corte" class="centrarSelect" style="width: 100%;" onchange="actualizar();">
						<option value="-1" class="">SELECCIONE CORTE</option>
						<?php
						$sql = "SET lc_time_names = 'es_ES'";
						mysqli_query($linkbd, $sql);

						$sqlr = "SELECT numero_corte, UPPER(MONTHNAME(fecha_inicial)), UPPER(MONTHNAME(fecha_final)), YEAR(fecha_inicial), YEAR(fecha_final) FROM srvcortes WHERE numero_corte > 0";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if (@$_POST['corte'] == $row[0]) {
								echo "<option class='' value='$row[0]' SELECTED>$row[0]: $row[1] $row[3] - $row[2] $row[4]</option>";
							} else {
								echo "<option class='' value='$row[0]'>$row[0]: $row[1] $row[3] - $row[2] $row[4]</option>";
							}
						}
						?>
					</select>
				</td>

				<td style="padding-bottom:0px;height:35px;"><em class="botonflecha" onclick="generarfacturas()">Generar Reporte</em></td>

			</tr>
		</table>

		<div id="cargando" style=" position:absolute;left: 46%; bottom: 45%">
			<img src="imagenes/loading.gif" style=" width: 80px; height: 80px" />
		</div>

		<div class="subpantalla" style="height:60%; width:99.2%;">
			<table class='inicio' align='center' width='99%'>


				<?php
				if (@$_POST['oculto'] == "2") {
					$corte = $_POST['corte'];
					$cuentaDeb = '240790001';
					$cuentaCred = '131802001';
					$tipoComp = '29';

					$sqlDetalle = "SELECT numero_facturacion, COALESCE(SUM(debito),0), id_cliente, YEAR(fecha_movimiento) FROM srvdetalles_facturacion WHERE corte = 5 AND tipo_movimiento = '204' AND (id_tipo_cobro = '1' OR id_tipo_cobro = '2') GROUP BY numero_facturacion ORDER BY numero_facturacion ASC";
					$resDetalle = mysqli_query($linkbd, $sqlDetalle);
					$erroresReflejo = [];
					while ($rowDetalle = $resDetalle instanceof \mysqli_result ? mysqli_fetch_assoc($resDetalle) : null) {

						$valor = $rowDetalle['COALESCE(SUM(debito),0)'];

						if ($valor > 0) {

							$documento = encuentraDocumentoTerceroConIdCliente($rowDetalle['id_cliente']);
							$factura = $rowDetalle['numero_facturacion'];
							$vigencia = $rowDetalle['YEAR(fecha_movimiento)'];

							/*
							 * The advance payment lines are added to the invoice's type 29 voucher through
							 * VoucherStore: its lines are written again with these two added. An invoice
							 * without an active voucher is reported instead of getting lines with no header.
							 */
							$voucherKey = new \Modules\Contabilidad\Comprobante\ComprobanteKey((int) $tipoComp, (int) $factura);
							$voucherStore = new \Modules\Contabilidad\Comprobante\ComprobanteStore($linkbd);
							$cabecera = $voucherStore->reader()->activeHeader($voucherKey);
							if ($cabecera === null) {
								$erroresReflejo[] = "$factura: La factura no tiene un comprobante activo";
							} else {
								try {
									$voucherStore->update($voucherKey, $cabecera->date, $cabecera->concept, [
										...$voucherStore->reader()->lines($voucherKey),
										\Modules\Contabilidad\Comprobante\ComprobanteLine::of($cuentaDeb, (string) $documento, '02', 'Pago por anticipo', (float) $valor, 0.0),
										\Modules\Contabilidad\Comprobante\ComprobanteLine::of($cuentaCred, (string) $documento, '02', 'Pago por anticipo', 0.0, (float) $valor),
									], \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($linkbd), (string) ($_SESSION['cedulausu'] ?? '')));
								} catch (\Modules\Contabilidad\Comprobante\InvalidComprobanteWrite $e) {
									$erroresReflejo[] = "$factura: " . $e->getMessage();
								}
							}
						}
					}
					if ($erroresReflejo !== []) {
						echo "<script>alert(" . json_encode('No se reflejaron algunas facturas: ' . implode(' | ', $erroresReflejo), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . ");</script>";
					}
				}
				?>
			</table>
		</div>

		<input type="hidden" name="oculto" id="oculto" value="1" />
	</form>
	</div>
	</div>
</body>

</html>
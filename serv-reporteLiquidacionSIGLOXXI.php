<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=uft8");
require "comun.inc";
require "funciones.inc";
require "funcionesSP.inc.php";
ini_set('max_execution_time', 99999999);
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
			document.form2.action = "serv-reporteLiquidacionSIGLOXXIExcel.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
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
				<td class="titulos" colspan="3">Reporte Liquidación Servicios Públicos</td>
				<td class="cerrar" style="width:7%" onClick="location.href='serv-principal.php'">Cerrar</td>
			</tr>

			<tr>
				<td class="tamano01" style="width: 3cm;">Corte Liquidado:</td>
				<td style="width: 20%;">
					<select name="corte" id="corte" class="centrarSelect" style="width: 100%;" onchange="actualizar();">
						<option value="-1" class="aumentarTamaño">SELECCIONE CORTE</option>
						<?php
						$sql = "SET lc_time_names = 'es_ES'";
						mysqli_query($linkbd, $sql);

						$sqlr = "SELECT numero_corte, UPPER(MONTHNAME(fecha_inicial)), UPPER(MONTHNAME(fecha_final)), YEAR(fecha_inicial), YEAR(fecha_final) FROM srvcortes WHERE numero_corte > 0";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if (@$_POST['corte'] == $row[0]) {
								echo "<option class='aumentarTamaño' value='$row[0]' SELECTED>$row[1] $row[3] - $row[2] $row[4]</option>";
							} else {
								echo "<option class='aumentarTamaño' value='$row[0]'>$row[1] $row[3] - $row[2] $row[4]</option>";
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

		<div class="subpantalla" style="height:71%; width:99.2%;">
			<table class='inicio' align='center' width='99%'>
				<tr>
					<td colspan='90' class='titulos'>Resultados Busqueda: </td>
				</tr>

				<tr class='titulos2' style='text-align:center;'>
					<td style="width: 5%;">Numero Factura</td>
					<td style="width: 5%;">Código Usuario</td>
					<td>Nombre Suscriptor</td>
					<td style="width: 5%;">Barrio</td>
					<td style="width: 9%;">Dirección</td>
					<td style="width: 2%;">Ruta</td>
					<td style="width: 9%;">Código Ruta</td>

					<!-- servicio 1 -->
					<td style="width: 5%;">Servicio</td>
					<td style="width: 5%;">Estrato</td>
					<td style="width: 2%;">Cargo Fijo</td>
					<td style="width: 2%;">Consumo</td>
					<td style="width: 5%;">Medidor</td>
					<td style="width: 4%;">Lectura Anterior</td>
					<td style="width: 4%;">Lectura Actual</td>
					<td style="width: 4%;">Consumo</td>
					<td style="width: 5%;">Consumo Basico</td>
					<td style="width: 5%;">Consumo Complementario</td>
					<td style="width: 5%;">Consumo Suntuario</td>
					<td style="width: 5%;">Alumbrado</td>
					<td style="width: 5%;">Subsidio CB</td>
					<td style="width: 5%;">Subsidio CC</td>
					<td style="width: 5%;">Deuda Anterior</td>
					<td style="width: 5%;">Abonos</td>
					<td style="width: 5%;">Acuerdo Pago</td>
					<td style="width: 5%;">Venta Medidores</td>
					<td style="width: 5%;">Interes Mora</td>

					<!-- servicio 2 -->
					<td style="width: 5%;">Servicio</td>
					<td style="width: 5%;">Estrato</td>
					<td style="width: 2%;">Cargo Fijo</td>
					<td style="width: 2%;">Consumo</td>
					<td style="width: 5%;">Medidor</td>
					<td style="width: 4%;">Lectura Anterior</td>
					<td style="width: 4%;">Lectura Actual</td>
					<td style="width: 4%;">Consumo</td>
					<td style="width: 5%;">Cargo Fijo</td>
					<td style="width: 5%;">Consumo Basico</td>
					<td style="width: 5%;">Consumo Complementario</td>
					<td style="width: 5%;">Consumo Suntuario</td>
					<td style="width: 5%;">Subsidio CF</td>
					<td style="width: 5%;">Subsidio CB</td>
					<td style="width: 5%;">Contribución CF</td>
					<td style="width: 5%;">Contribución CB</td>
					<td style="width: 5%;">Deuda Anterior</td>
					<td style="width: 5%;">Abonos</td>
					<td style="width: 5%;">Acuerdo Pago</td>
					<td style="width: 5%;">Venta Medidores</td>
					<td style="width: 5%;">Interes Mora</td>

					<!-- servicio 3 -->
					<td style="width: 5%;">Servicio</td>
					<td style="width: 5%;">Estrato</td>
					<td style="width: 2%;">Cargo Fijo</td>
					<td style="width: 2%;">Consumo</td>
					<td style="width: 5%;">TBL</td>
					<td style="width: 5%;">TRT</td>
					<td style="width: 5%;">TDT</td>
					<td style="width: 5%;">TFR</td>
					<td style="width: 5%;">Subsidio</td>
					<td style="width: 5%;">Contribución</td>
					<td style="width: 5%;">Deuda Anterior</td>
					<td style="width: 5%;">Abonos</td>
					<td style="width: 5%;">Acuerdo Pago</td>
					<td style="width: 5%;">Interes Mora</td>


					<td style="width: 5%;">Total Factura</td>
				</tr>

				<?php
				if (@$_POST['oculto'] == "2") {
					$iter  = 'saludo1a';
					$iter2 = 'saludo2';
					$corteAnt = $_POST['corte'] - 1;
					$cont = 0;

					$sqlUsuariosCorte = "SELECT DISTINCT id_cliente FROM srvcortes_detalle WHERE id_corte = '$_POST[corte]' ORDER BY numero_facturacion ASC";
					$resUsuariosCorte = mysqli_query($linkbd, $sqlUsuariosCorte);
					$encontrados = $resUsuariosCorte instanceof \mysqli_result ? mysqli_num_rows($resUsuariosCorte) : null;
					while ($rowUsuariosCorte = $resUsuariosCorte instanceof \mysqli_result ? mysqli_fetch_row($resUsuariosCorte) : null) {
						$sqlInformacionUsuario = "SELECT cod_usuario, id_barrio, id_estrato, id_ruta, codigo_ruta FROM srvclientes WHERE id = '$rowUsuariosCorte[0]'";
						$resInformacionUsuario = mysqli_query($linkbd, $sqlInformacionUsuario);
						$rowInformacionUsuario = $resInformacionUsuario instanceof \mysqli_result ? mysqli_fetch_row($resInformacionUsuario) : null;

						$sqlVisualizarFactura = "SELECT num_factura, nombre_suscriptor FROM srvfacturas WHERE cliente = '$rowUsuariosCorte[0]' AND corte = '$_POST[corte]'";
						$resVisualizarFactura = mysqli_query($linkbd, $sqlVisualizarFactura);
						$rowVisualizarFactura = $resVisualizarFactura instanceof \mysqli_result ? mysqli_fetch_row($resVisualizarFactura) : null;

						$numeroFactura = $rowVisualizarFactura[0];
						$codigoUsuario = $rowInformacionUsuario[0];
						$nombreSuscriptor = $rowVisualizarFactura[1];

						$nombreBarrio = 'Barrio no encontrado';

						$sqlBarrio = "SELECT nombre FROM srvbarrios WHERE id = $rowInformacionUsuario[1]";
						$rowBarrio = ($legacyQueryResult = mysqli_query($linkbd, $sqlBarrio)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

						if ($rowBarrio[0] != '') {
							$nombreBarrio = $rowBarrio[0];
						}

						$barrio = $nombreBarrio;
						$ruta = $rowInformacionUsuario[3];

						$codigoRuta = 0;

						if ($rowInformacionUsuario[4] != '') {
							$codigoRuta = $rowInformacionUsuario[4];
						}

						$sqlDireccion = "SELECT direccion FROM srvdireccion_cliente WHERE id_cliente = '$rowUsuariosCorte[0]'";
						$resDireccion = mysqli_query($linkbd, $sqlDireccion);
						$rowDireccion = $resDireccion instanceof \mysqli_result ? mysqli_fetch_assoc($resDireccion) : null;

						$direccion = $rowDireccion['direccion'];

						echo "
									<input type='hidden' name='numFactura[]' value='$numeroFactura'>
									<input type='hidden' name='codUsuario[]' value='$codigoUsuario'>
									<input type='hidden' name='nombreSus[]' value='$nombreSuscriptor'>
									<input type='hidden' name='barrio[]' value='$barrio'>
									<input type='hidden' name='direccion[]' value='$direccion'>
									<input type='hidden' name='ruta[]' value='$ruta'>
									<input type='hidden' name='codigoRuta[]' value='$codigoRuta'>
								";
				?>
						<tr class='<?php echo $iter ?>' style='text-align:center; text-transform:uppercase;'>
							<td><?php echo $numeroFactura ?></td>
							<td><?php echo $codigoUsuario ?></td>
							<td><?php echo $nombreSuscriptor ?></td>
							<td><?php echo $barrio ?></td>
							<td><?php echo $direccion ?></td>
							<td><?php echo $ruta ?></td>
							<td><?php echo $codigoRuta ?></td>

							<?php

							$sqlServicios = "SELECT id, nombre FROM srvservicios ORDER BY id ASC";
							$resServicios = mysqli_query($linkbd, $sqlServicios);
							while ($rowServicios = $resServicios instanceof \mysqli_result ? mysqli_fetch_row($resServicios) : null) {
								$sqlAsignacionServicio = "SELECT id_estrato FROM srvasignacion_servicio WHERE id_clientes = $rowUsuariosCorte[0] AND id_servicio = $rowServicios[0]";
								$rowAsignacionServicio = ($legacyQueryResult = mysqli_query($linkbd, $sqlAsignacionServicio)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

								$query = "SELECT descripcion FROM srvestratos WHERE id = $rowAsignacionServicio[0]";
								$resp = mysqli_query($linkbd, $query);
								$row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null;

								if ($row[0] != '' && isset($row[0])) {
									$resultado = $row[0];
								} else {
									$resultado = "NO APLICA";
								}

								$estrato = $resultado;

								$sqlVisualizarFactura = "SELECT num_factura, nombre_suscriptor FROM srvfacturas WHERE cliente = '$rowUsuariosCorte[0]' AND corte = '$_POST[corte]' AND id_servicio = '$rowServicios[0]'";
								$resVisualizarFactura = mysqli_query($linkbd, $sqlVisualizarFactura);
								$rowVisualizarFactura = $resVisualizarFactura instanceof \mysqli_result ? mysqli_fetch_row($resVisualizarFactura) : null;

								$servicio = $rowServicios[1];

								$estado = 'No';

								$sqlAsignacionServicio = "SELECT cargo_fijo FROM srvasignacion_servicio WHERE id_clientes = $rowUsuariosCorte[0] AND id_servicio = $rowServicios[0]";
								$rowAsignacionServicio = ($legacyQueryResult = mysqli_query($linkbd, $sqlAsignacionServicio)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

								if ($rowAsignacionServicio[0] == 'S') {
									$estado = 'Si';
								}

								$estadoCF = $estado;


								$estado = 'No';

								$sqlAsignacionServicio = "SELECT consumo FROM srvasignacion_servicio WHERE id_clientes = $rowUsuariosCorte[0] AND id_servicio = $rowServicios[0]";
								$rowAsignacionServicio = ($legacyQueryResult = mysqli_query($linkbd, $sqlAsignacionServicio)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

								if ($rowAsignacionServicio[0] == 'S') {
									$estado = 'Si';
								}

								$estadoCS = $estado;

								$medidor = 0;

								$sql = "SELECT id_medidor FROM srvasignacion_servicio WHERE id_clientes = $rowUsuariosCorte[0] AND id_servicio = $rowServicios[0]";
								$res = mysqli_query($linkbd, $sql);
								$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;

								if ($row[0] != '') {
									$medidor = $row[0];
								}


								$lecturaAnt = 0;

								$sqlLecturaAnt = "SELECT lectura_medidor FROM srvlectura WHERE corte = $corteAnt AND id_cliente = $rowUsuariosCorte[0] AND id_servicio = '$rowServicios[0]'";
								$resLecturaAnt = mysqli_query($linkbd, $sqlLecturaAnt);
								$rowLecturaAnt = $resLecturaAnt instanceof \mysqli_result ? mysqli_fetch_row($resLecturaAnt) : null;

								if ($rowLecturaAnt[0] != '') {
									$lecturaAnt = $rowLecturaAnt[0];
								}

								$lecturaAct = 0;

								$sqlLecturaAct = "SELECT lectura_medidor FROM srvlectura WHERE corte = $_POST[corte] AND id_cliente = $rowUsuariosCorte[0] AND id_servicio = '$rowServicios[0]'";
								$resLecturaAct = mysqli_query($linkbd, $sqlLecturaAct);
								$rowLecturaAct = $resLecturaAct instanceof \mysqli_result ? mysqli_fetch_row($resLecturaAct) : null;

								if ($rowLecturaAct[0] != '') {
									$lecturaAct = $rowLecturaAct[0];
								}

								$consumo = 0;

								$sqlConsumo = "SELECT consumo FROM srvlectura WHERE corte = $_POST[corte] AND id_cliente = $rowUsuariosCorte[0] AND id_servicio = '$rowServicios[0]'";
								$resConsumo = mysqli_query($linkbd, $sqlConsumo);
								$rowConsumo = $resConsumo instanceof \mysqli_result ? mysqli_fetch_row($resConsumo) : null;

								if ($rowConsumo[0] != '') {
									$consumo = $rowConsumo[0];
								}

								$sqlFacturas = "SELECT cargo_f, consumo_b, consumo_c, consumo_s, subsidio_cf, subsidio_cb, subsidio_cc, subsidio_cs, contribucion_cf, contribucion_cb, contribucion_cc, contribucion_cs, deuda_anterior, abonos, acuerdo_pago, venta_medidor, interes_mora, alumbrado, estado FROM srvfacturas WHERE cliente = $rowUsuariosCorte[0] AND corte = $_POST[corte] AND id_servicio = $rowServicios[0]";
								$resFacturas = mysqli_query($linkbd, $sqlFacturas);
								$rowFacturas = $resFacturas instanceof \mysqli_result ? mysqli_fetch_row($resFacturas) : null;

								$cf = 0;
								$cb = 0;
								$cc = 0;
								$cs = 0;
								$sb_cf = 0;
								$sb_cb = 0;
								$sb_cc = 0;
								$sb_cs = 0;
								$cb_cf = 0;
								$cb_cb = 0;
								$cb_cc = 0;
								$cb_cs = 0;
								$deuda_anterior = 0;
								$abonos = 0;
								$acuero_p = 0;
								$venta_m = 0;
								$interes_m = 0;
								$alumbrado = 0;

								if ($rowServicios[0] == 1) {
									$cf = 0;
									$cb = number_format((float) ($rowFacturas[1] ?? 0), 2, '.', '');
									$cc = number_format((float) ($rowFacturas[2] ?? 0), 2, '.', '');
									$cs = number_format((float) ($rowFacturas[3] ?? 0), 2, '.', '');
									$sb_cf = 0;
									$sb_cb = number_format((float) ($rowFacturas[5] ?? 0), 2, '.', '');
									$sb_cc = number_format((float) ($rowFacturas[6] ?? 0), 2, '.', '');
									$sb_cs = 0;
									$cb_cf = 0;
									$cb_cb = 0;
									$cb_cc = 0;
									$cb_cs = 0;
									$deuda_anterior = number_format((float) ($rowFacturas[12] ?? 0), 2, '.', '');
									$abonos = number_format((float) ($rowFacturas[13] ?? 0), 2, '.', '');
									$acuero_p = number_format((float) ($rowFacturas[14] ?? 0), 2, '.', '');
									$venta_m = number_format((float) ($rowFacturas[15] ?? 0), 2, '.', '');
									$interes_m = number_format((float) ($rowFacturas[16] ?? 0), 2, '.', '');
									$alumbrado = number_format((float) ($rowFacturas[17] ?? 0), 2, '.', '');
								}

								if ($rowServicios[0] == 2) {
									$cf = number_format((float) ($rowFacturas[0] ?? 0), 2, '.', '');
									$cb = number_format((float) ($rowFacturas[1] ?? 0), 2, '.', '');
									$cc = number_format((float) ($rowFacturas[2] ?? 0), 2, '.', '');
									$cs = number_format((float) ($rowFacturas[3] ?? 0), 2, '.', '');
									$sb_cf = number_format((float) ($rowFacturas[4] ?? 0), 2, '.', '');
									$sb_cb = number_format((float) ($rowFacturas[5] ?? 0), 2, '.', '');
									$sb_cc = 0;
									$sb_cs = 0;
									$cb_cf = number_format((float) ($rowFacturas[8] ?? 0), 2, '.', '');
									$cb_cb = $rowFacturas[9] + $rowFacturas[10] + $rowFacturas[11];
									$cb_cb = number_format((float) ($cb_cb ?? 0), 2, '.', '');
									$cb_cc = 0;
									$cb_cs = 0;
									$deuda_anterior = number_format((float) ($rowFacturas[12] ?? 0), 2, '.', '');
									$abonos = number_format((float) ($rowFacturas[13] ?? 0), 2, '.', '');
									$acuero_p = number_format((float) ($rowFacturas[14] ?? 0), 2, '.', '');
									$venta_m = number_format((float) ($rowFacturas[15] ?? 0), 2, '.', '');
									$interes_m = number_format((float) ($rowFacturas[16] ?? 0), 2, '.', '');
									$alumbrado = 0;
								}

								if ($rowServicios[0] == 3) {
									$valor = 0;

									$sqlcomponentesTarifarios = "SELECT TBL, TRT, TDT, TFR FROM srvcomponentes_tarifarios_aseo";
									$rescomponentesTarifarios = mysqli_query($linkbd, $sqlcomponentesTarifarios);
									$rowcomponentesTarifarios = $rescomponentesTarifarios instanceof \mysqli_result ? mysqli_fetch_row($rescomponentesTarifarios) : null;

									$TBL = $rowcomponentesTarifarios[0] / 100;
									$TRT = $rowcomponentesTarifarios[1] / 100;
									$TDT = $rowcomponentesTarifarios[2] / 100;
									$TFR = $rowcomponentesTarifarios[3] / 100;

									$valor = $rowFacturas[0];
									$cf = $valor * $TBL;
									$cb = $valor * $TRT;
									$cc = $valor * $TDT;
									$cs = $valor * $TFR;

									$cf = number_format((float) ($cf ?? 0), 2, '.', '');
									$cb = number_format((float) ($cb ?? 0), 2, '.', '');
									$cc = number_format((float) ($cc ?? 0), 2, '.', '');
									$cs = number_format((float) ($cs ?? 0), 2, '.', '');

									$sb_cf = number_format((float) ($rowFacturas[4] ?? 0), 2, '.', '');
									$sb_cb = 0;
									$sb_cc = 0;
									$sb_cs = 0;
									$cb_cf = number_format((float) ($rowFacturas[8] ?? 0), 2, '.', '');
									$cb_cb = 0;
									$cb_cc = 0;
									$cb_cs = 0;
									$deuda_anterior = number_format((float) ($rowFacturas[12] ?? 0), 2, '.', '');
									$abonos = number_format((float) ($rowFacturas[13] ?? 0), 2, '.', '');
									$acuero_p = number_format((float) ($rowFacturas[14] ?? 0), 2, '.', '');
									$venta_m = 0;
									$interes_m = number_format((float) ($rowFacturas[16] ?? 0), 2, '.', '');
									$alumbrado = 0;
								}

								$total = $cf + $cb + $cc + $cs + $cb_cf + $cb_cb + $cb_cc + $cb_cs + $deuda_anterior + $acuero_p + $venta_m + $interes_m + $alumbrado - $sb_cf - $sb_cb - $sb_cc - $sb_cs - $abonos;

								$conta = 0;

								echo "
										<input type='hidden' name='estadoCF[$cont][]' value='$estadoCF'>
										<input type='hidden' name='estadoCS[$cont][]' value='$estadoCS'>
										<input type='hidden' name='medidor[$cont][]' value='$medidor'>
										<input type='hidden' name='lecturaAnt[$cont][]' value='$lecturaAnt'>
										<input type='hidden' name='lecturaAct[$cont][]' value='$lecturaAct'>
										<input type='hidden' name='consumo[$cont][]' value='$consumo'>
										<input type='hidden' name='cf[$cont][]' value='$cf'>
										<input type='hidden' name='cb[$cont][]' value='$cb'>
										<input type='hidden' name='cc[$cont][]' value='$cc'>
										<input type='hidden' name='cs[$cont][]' value='$cs'>
										<input type='hidden' name='alumbrado[$cont][]' value='$alumbrado'>
										<input type='hidden' name='sb_cf[$cont][]' value='$sb_cf'>
										<input type='hidden' name='sb_cb[$cont][]' value='$sb_cb'>
										<input type='hidden' name='sb_cc[$cont][]' value='$sb_cc'>
										<input type='hidden' name='sb_cs[$cont][]' value='$sb_cs'>
										<input type='hidden' name='cb_cf[$cont][]' value='$cb_cf'>
										<input type='hidden' name='cb_cb[$cont][]' value='$cb_cb'>
										<input type='hidden' name='cb_cc[$cont][]' value='$cb_cc'>
										<input type='hidden' name='cb_cs[$cont][]' value='$cb_cs'>
										<input type='hidden' name='deuda_anterior[$cont][]' value='$deuda_anterior'>
										<input type='hidden' name='abonos[$cont][]' value='$abonos'>
										<input type='hidden' name='acuero_p[$cont][]' value='$acuero_p'>
										<input type='hidden' name='venta_m[$cont][]' value='$venta_m'>
										<input type='hidden' name='interes_m[$cont][]' value='$interes_m'>
										<input type='hidden' name='servicio[$cont][]' value='$servicio'>
										<input type='hidden' name='estrato[$cont][]' value='$estrato'>
									";

								if ($rowServicios[0] == 1) {
							?>
									<td><?php echo $servicio ?></td>
									<td><?php echo $estrato ?></td>
									<td><?php echo $estadoCF ?></td>
									<td><?php echo $estadoCS ?></td>
									<td><?php echo $medidor ?></td>
									<td><?php echo $lecturaAnt ?></td>
									<td><?php echo $lecturaAct ?></td>
									<td><?php echo $consumo ?></td>
									<td><?php echo $cb ?></td>
									<td><?php echo $cc ?></td>
									<td><?php echo $cs ?></td>
									<td><?php echo $alumbrado ?></td>
									<td><?php echo $sb_cb ?></td>
									<td><?php echo $sb_cc ?></td>
									<td><?php echo $deuda_anterior ?></td>
									<td><?php echo $abonos ?></td>
									<td><?php echo $acuero_p ?></td>
									<td><?php echo $venta_m ?></td>
									<td><?php echo $interes_m ?></td>
								<?php
								}

								if ($rowServicios[0] == 2) {
								?>
									<td><?php echo $servicio ?></td>
									<td><?php echo $estrato ?></td>
									<td><?php echo $estadoCF ?></td>
									<td><?php echo $estadoCS ?></td>
									<td><?php echo $medidor ?></td>
									<td><?php echo $lecturaAnt ?></td>
									<td><?php echo $lecturaAct ?></td>
									<td><?php echo $consumo ?></td>
									<td><?php echo $cf ?></td>
									<td><?php echo $cb ?></td>
									<td><?php echo $cc ?></td>
									<td><?php echo $cs ?></td>
									<td><?php echo $sb_cf ?></td>
									<td><?php echo $sb_cb ?></td>
									<td><?php echo $cb_cf ?></td>
									<td><?php echo $cb_cb ?></td>
									<td><?php echo $deuda_anterior ?></td>
									<td><?php echo $abonos ?></td>
									<td><?php echo $acuero_p ?></td>
									<td><?php echo $venta_m ?></td>
									<td><?php echo $interes_m ?></td>
								<?php
								}

								if ($rowServicios[0] == 3) {
								?>
									<td><?php echo $servicio ?></td>
									<td><?php echo $estrato ?></td>
									<td><?php echo $estadoCF ?></td>
									<td><?php echo $estadoCS ?></td>
									<td><?php echo $cf ?></td>
									<td><?php echo $cb ?></td>
									<td><?php echo $cc ?></td>
									<td><?php echo $cs ?></td>
									<td><?php echo $sb_cf ?></td>
									<td><?php echo $cb_cf ?></td>
									<td><?php echo $deuda_anterior ?></td>
									<td><?php echo $abonos ?></td>
									<td><?php echo $acuero_p ?></td>
									<td><?php echo $interes_m ?></td>
							<?php
								}
							}

							$total = consultaValorTotalSRVFACTURAS($numeroFactura);
							$total = ($total / 100);
							$total = ceil($total);
							$total = $total * 100;
							$total = number_format((float) ($total ?? 0), 2, '.', '');

							echo "
									<input type='hidden' name='total[]' value='$total'>
								";
							?>
							<td><?php echo $total ?></td>
						</tr>
					<?php
						$aux = $iter;
						$iter = $iter2;
						$iter2 = $aux;
						$conta++;
						$cont++;
					}

					if ($encontrados == 0) {
					?>
						<table class='inicio'>
							<tr>
								<td class='saludo1' style='text-align:center;'>
									<img src='imagenes\alert.png' style='width:25px; height: 30px;'> No se han encontrado registros <img src='imagenes\alert.png' style='width:25px; height: 30px;'>
								</td>
							</tr>
						</table>
				<?php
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
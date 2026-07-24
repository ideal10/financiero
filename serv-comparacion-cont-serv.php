	<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");

	require "comun.inc";
	require "funciones.inc";
	require_once 'Helpers/HelperVarios.php';
	require_once 'Librerias/core/Helpers.php';
	require_once "funcionesSP.inc.php";

	$linkbd = conectar_v7();
	$linkbd->set_charset("utf8");

	session_start();
	date_default_timezone_set("America/Bogota");
	// $_POST['fechaini'] = isset($_POST['fechaini']) && $_POST['fechaini'] != "" ? $_POST['fechafin'] : date("d/m/Y");
	// $_POST['fechafin'] = isset($_POST['fechafin']) && $_POST['fechafin'] != "" ? $_POST['fechafin'] : date("d/m/Y");
	?>
	<!DOCTYPE>
	<html lang="en">

	<head>
		<meta charset="utf-8" />
		<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
		<meta name="viewport" content="user-scalable=no">
		<title>:: IDEAL 10 - Contabilidad</title>
		<link href="favicon.ico" rel="shortcut icon" />
		<link href="css/css2n.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
		<link href="css/css3n.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
		<link href="css/cssSP.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
		<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
		<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
		<script type="text/javascript" src="jquery-1.11.0.min.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
		<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
		<link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">
		<script>
			$(window).load(function() {
				$('#cargando').hide();
			});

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

				window.open("contabilidad/procesos/comprobantes/buscar/" + idCat + "/" + tipo_compro + "/" + num_compro);
			}

			function reflejar(diferencia, codigoComprobante) { 

				if (diferencia != 1) {

					Swal.fire({
						icon: 'question',
						title: 'Seguro que quieres reflejar?',
						showDenyButton: true,
						confirmButtonText: 'Reflejar',
						denyButtonText: 'Cancelar',
					}).then((result) => {
						if (result.isConfirmed) {
							document.form2.oculto.value = '3';
							document.form2.diferencia.value = diferencia;
							document.form2.codigoComprobante.value = codigoComprobante;
							document.form2.submit();
						} else if (result.isDenied) {
							Swal.fire('reflejar cancelado', '', 'info')
						}
					})
				}
			}

			function reflejarMasivo() {
				var fechaInicial = document.getElementById('fechaini').value;
				var fechaFinal = document.getElementById('fechafin').value;

				if (fechaInicial != '' && fechaFinal != '') {

					Swal.fire({
						icon: 'question',
						title: 'Seguro que quieres hacer reflejo masivo?',
						showDenyButton: true,
						confirmButtonText: 'Reflejar todos',
						denyButtonText: 'Cancelar',
					}).then((result) => {
						if (result.isConfirmed) {
							document.form2.oculto.value = '4';
							document.form2.submit();
						} else if (result.isDenied) {
							Swal.fire('reflejo masivo cancelado', '', 'info')
						}
					})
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

		<span id="todastablas2"></span>
		<div id="cargando" style=" position:absolute;left: 46%; bottom: 45%">
			<img src="imagenes/loading.gif" style=" width: 80px; height: 80px" />
		</div>
		<table>
			<tr>
				<script>
					barra_imagenes("cont");
				</script><?php cuadro_titulos(); ?>
			</tr>
			<tr><?php menu_desplegable("cont"); ?></tr>
			<tr>
				<td colspan="3" class="cinta">
					<a href="#" class="mgbt"><img src="imagenes/add.png" /></a>
					<a class="mgbt"><img src="imagenes/guardad.png" title="Guardar" /></a>
					<a href="#" class="mgbt"><img src="imagenes/busca.png" title="Buscar" /></a>
					<a onclick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda" /></a>
					<a onclick="mypop=window.open('cont-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/nv.png" title="Nueva ventana"></a>
					<a onclick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a"></a>
					<img src="imagenes/iratras.png" title="Atr&aacute;s" onclick="window.location.href='<?=URL?>/contabilidad/herramientas/reflejar/menu'" class="mgbt">
				</td>
				</td>
			</tr>
		</table>

		<div id="bgventanamodalm" class="bgventanamodalm">
			<div id="ventanamodalm" class="ventanamodalm">
				<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;"></IFRAME>
			</div>
		</div>

		<form name="form2" method="post" action="">
			<table class="inicio ancho">
				<tr>
					<td class="titulos" colspan="7">Comparación recaudo factura servicios públicos - contabilidad</td>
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

			<div class="subpantalla" style="height:65%; width:99.6%; margin-top:0px; overflow-x:hidden">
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
						<td>Código recaudo</td>
						<td>Fecha</td>
						<td>Cod usuario</td>
						<td>Valor Ingreso</td>
						<td>Valor contabilidad</td>
						<td>Diferencia</td>
						<td>Visualizar</td>
						<td>Reflejar <img src='imagenes/reflejar1.png' class='icoop' title='Reflejar' onclick="reflejarMasivo();" /></td>
					</tr>

					<?php
						$infoDetalle = [];

						$co = "zebra1";
						$co2 = "zebra2";
						$valorTotal = 0;

						$codigoComprobante = 30;
						$sqlIdCat = "SELECT id_cat FROM tipo_comprobante WHERE codigo = '$codigoComprobante'";
						$rowIdCat = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlIdCat));


						$fec = explode("/", $_POST['fechaini']);
						$fechaInicial = $fec[2] . '-' . $fec[1] . '-' . $fec[0];

						$fec = explode("/", $_POST['fechafin']);
						$fechaFinal = $fec[2] . '-' . $fec[1] . '-' . $fec[0];

						$sqlReciboCaja = "SELECT codigo_recaudo, valor_pago, id_cliente, fecha_recaudo FROM srv_recaudo_factura WHERE estado = 'ACTIVO' AND fecha_recaudo BETWEEN '$fechaInicial' AND '$fechaFinal' ORDER BY codigo_recaudo ASC";
						$resReciboCaja = mysqli_query($linkbd, $sqlReciboCaja);
						while ($rowReciboCaja = mysqli_fetch_assoc($resReciboCaja)) {

							$valorTotal += $rowReciboCaja['valor_pago'];

							$sqlComprobanteCab = "SELECT fecha FROM comprobante_cab WHERE tipo_comp = $codigoComprobante AND numerotipo = $rowReciboCaja[codigo_recaudo]";
							$rowComprobanteCab = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlComprobanteCab));

							$sqlComprobanteDet = "SELECT SUM(valdebito), SUM(valcredito) FROM comprobante_det WHERE tipo_comp = $codigoComprobante AND numerotipo = $rowReciboCaja[codigo_recaudo] AND LEFT(cuenta,2)='11'";
							$rowComprobanteDet = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlComprobanteDet));

							$valorBanco = $rowComprobanteDet['SUM(valdebito)'] - $rowComprobanteDet['SUM(valcredito)'];

							$sqlUsuario = "SELECT cod_usuario FROM srvclientes WHERE id = $rowReciboCaja[id_cliente]";
							$rowUsuario = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlUsuario));

							$diferencia = $rowReciboCaja['valor_pago'] - $valorBanco;

							$estilo = "";

							if ($diferencia <= -100 || $diferencia >= 100) {
								$estilo = "background-color: #FE5050;";
							}
							$codigoRecaudo = $rowReciboCaja['codigo_recaudo'];
							$fechaRecaudo = date('d-m-Y', strtotime($rowReciboCaja['fecha_recaudo']));
							$codUsuario = $rowUsuario['cod_usuario'];
							$valorPago = number_format(round($rowReciboCaja['valor_pago']), 2, ',', '.');
							$valorBanco = number_format($valorBanco, 2, ',', '.');
							$diferenciaRecaudo = number_format(round($diferencia), 2, ',', '.');

							echo"
							<tr class='$co' style='text-transform:uppercase; text-align:center;'>
								<td>$codigoRecaudo</td>
								<td>$fechaRecaudo</td>
								<td>$codUsuario</td>
								<td> $ $valorPago</td>
								<td> $ $valorBanco</td>
								<td style='$estilo;'> $ $diferenciaRecaudo</td>
								<td style='text-align:center;'>
									<img src='imagenes/find02.png' class='icoop' title='Visualizar' onclick=\"direccionaComprobante({$rowIdCat['id_cat']},  $codigoComprobante, {$rowReciboCaja['codigo_recaudo']});\" />
								</td>
								<td style='text-align:center;'>
									<img src='imagenes/reflejar1.png' class='icoop' title='Reflejar' onclick=\"reflejar($diferencia, $codigoRecaudo)\" />
								</td>
							</tr>";

							$aux = $co;
							$co = $co2;
							$co2 = $aux;

							$infoDetalle[] = "$codigoRecaudo|$fechaRecaudo|$codUsuario|$valorPago|$valorBanco|$diferenciaRecaudo";
						}
						echo"
						<tr>
							<td colspan='2'></td>
							<td>Totales:</td>
							<td class='saludo3' style='text-align:right;'>$". number_format(round($valorTotal), 2, ',', '.')."<input type='hidden' name='valorTotal' value='$valorTotal'></td>

						</tr>";
					?>
				</table>
			</div>

			<input type="hidden" name="oculto" id="oculto" value="1" />
			<input type="hidden" name="diferencia" id="diferencia" value="0" />
			<input type="hidden" name="codigoComprobante" id="codigoComprobante" value="0">

			<?php
			if ($_POST['oculto'] == '3') {

				if ($_POST['codigoComprobante'] != "0") {

					$validacion01 = 1;

					$sqlsp = "SELECT fecha_recaudo, concepto, documento, YEAR(fecha_recaudo), numero_cuenta FROM srv_recaudo_factura WHERE codigo_recaudo = '$_POST[codigoComprobante]'";
					$rowsp = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlsp));

					$vigencia = $rowsp['YEAR(fecha_recaudo)'];

					$sqlcont = "SELECT * FROM comprobante_cab WHERE numerotipo = '$_POST[codigoComprobante]' AND tipo_comp = '$codigoComprobante'";
					$rowcont = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlcont));
					$validacion01 = mysqli_num_rows(mysqli_query($linkbd, $sqlcont));

					if ($validacion01 == 0) {

						$sqlComprobanteCab = "INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, estado) VALUES ('$_POST[codigoComprobante]', $codigoComprobante, '$rowsp[fecha_recaudo]', '$rowsp[concepto]', '1')";
						mysqli_query($linkbd, $sqlComprobanteCab);
					}

					$sqlServicio = "SELECT cargo_fijo_u, cc, nombre FROM srvservicios WHERE id = 1";
					$resServicio = mysqli_query($linkbd, $sqlServicio);
					$rowServicio = mysqli_fetch_row($resServicio);

					$concepto = concepto_cuentasn2($rowServicio[0], 'SS', 10, $rowServicio[1], $rowsp['fecha_recaudo']);

					for ($i = 0; $i < count($concepto); $i++) {
						if ($concepto[$i][2] == 'S') {
							$cuentaDebito = $concepto[$i][0];
						}
					}

					$cuentaBancaria = $rowsp["numero_cuenta"];

					if ($_POST['diferencia'] > 0) {

						$sqlComprobanteDet = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia) VALUES ('$codigoComprobante $_POST[codigoComprobante]', '$cuentaBancaria', '$rowsp[documento]', '$rowServicio[1]', '$rowsp[concepto]', '$_POST[diferencia]', 0, '1', '$vigencia')";
						mysqli_query($linkbd, $sqlComprobanteDet);

						$sqlComprobanteDet = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia) VALUES ('$codigoComprobante $_POST[codigoComprobante]', '$cuentaDebito', '$rowsp[documento]', '$rowServicio[1]', '$rowsp[concepto]', 0, '$_POST[diferencia]', '1', '$vigencia')";
						mysqli_query($linkbd, $sqlComprobanteDet);
					} else {

						$_POST['diferencia'] = $_POST['diferencia'] * -1;

						$sqlComprobanteDet = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia) VALUES ('$codigoComprobante $_POST[codigoComprobante]', '$cuentaDebito', '$rowsp[documento]', '$rowServicio[1]', '$rowsp[concepto]', '$_POST[diferencia]', 0, '1', '$vigencia')";
						mysqli_query($linkbd, $sqlComprobanteDet);

						$sqlComprobanteDet = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, estado, vigencia) VALUES ('$codigoComprobante $_POST[codigoComprobante]', '$cuentaBancaria', '$rowsp[documento]', '$rowServicio[1]', '$rowsp[concepto]', 0, '$_POST[diferencia]', '1', '$vigencia')";
						mysqli_query($linkbd, $sqlComprobanteDet);
					}

					$infoDetalleFiltrado = array_values(array_filter($infoDetalle, function($fila) {
						$partes = explode("|", $fila);
						return isset($partes[0]) && $partes[0] == $_POST['codigoComprobante'];
					}));

					$info = [
						"cabecera" => [
							"Fecha inicial|$fechaInicial",
							"Fecha final|$fechaFinal",
						],
						"detalle" => [
							"columnas"  => ["Código recaudo","Fecha","Cod usuario","Valor ingreso","Valor contabilidad","diferencia"],
							"contenido" => $infoDetalleFiltrado,
						]
					];

					HelperVarios::auditoria($_POST['codigoComprobante'], 'reflejar',"Reflejar recaudo servicios públicos",$info);

					echo "<script>document.form2.submit();</script>";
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
				
				//$infoDetalle = [];

				$sqlRecaudoFactura = "SELECT codigo_recaudo, id_cliente, cod_usuario, suscriptor, documento, numero_factura, numero_cuenta, valor_pago, fecha_recaudo FROM srv_recaudo_factura WHERE estado = 'ACTIVO' AND fecha_recaudo BETWEEN '$fechaInicial' AND '$fechaFinal' ORDER BY codigo_recaudo ASC";
				$resRecaudoFactura = mysqli_query($linkbd, $sqlRecaudoFactura);
				while ($rowRecaudoFactura = mysqli_fetch_assoc($resRecaudoFactura)) {

					$vigencia = "";
					$fecha = strtotime($rowRecaudoFactura['fecha_recaudo']);
					$vigencia = date("Y", $fecha);

					$sqlServicios = "SELECT * FROM srvasignacion_servicio WHERE id_clientes = '$rowRecaudoFactura[id_cliente]' AND estado = 'S' ORDER BY id_servicio ASC";
					$resServicios = mysqli_query($linkbd, $sqlServicios);
					$cantidadServicios = mysqli_num_rows($resServicios);

					if ($cantidadServicios > 0) {

						$valorUndServicio = 0;
						$valortotal = 0;
						$valorAjuste = 0;

						$valorUndServicio = $rowRecaudoFactura['valor_pago'] / $cantidadServicios;
						$valorUndServicio = round($valorUndServicio, 2);

						$valortotal = $valorUndServicio * $cantidadServicios;

						$valorUndServicio = $valorUndServicio / 2;

						$sqlBorraCab = "DELETE FROM comprobante_cab WHERE tipo_comp = '30' AND numerotipo = '$rowRecaudoFactura[codigo_recaudo]'";
						mysqli_query($linkbd, $sqlBorraCab);

						$sqlBorraDet = "DELETE FROM comprobante_det WHERE tipo_comp = '30' AND numerotipo = '$rowRecaudoFactura[codigo_recaudo]'";
						mysqli_query($linkbd, $sqlBorraDet);

						$sqlComprobanteCabecera = "INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total_debito, total_credito, estado) VALUES ('$rowRecaudoFactura[codigo_recaudo]', '30', '$rowRecaudoFactura[fecha_recaudo]', 'Pago completo de la factura $rowRecaudoFactura[numero_factura]', 0, 0, '1') ";
						mysqli_query($linkbd, $sqlComprobanteCabecera);

						while ($rowServicios = mysqli_fetch_row($resServicios)) {

							$sql = "SELECT cargo_fijo_u, cc, nombre FROM srvservicios WHERE id = $rowServicios[2] ";
							$res = mysqli_query($linkbd, $sql);
							$row = mysqli_fetch_row($res);

							$concepto = concepto_cuentasn2($row[0], 'SS', 10, $row[1], $rowRecaudoFactura['fecha_recaudo']);

							for ($i = 0; $i < count($concepto); $i++) {
								if ($concepto[$i][2] == 'S') {
									$cuentaDebito = $concepto[$i][0];
								}
							}

							$sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('30 $rowRecaudoFactura[codigo_recaudo]', '$rowRecaudoFactura[numero_cuenta]', '$rowRecaudoFactura[documento]', '$row[1]', 'Pago cargo fijo de $row[2] de la factura $rowRecaudoFactura[numero_factura]', '', $valorUndServicio, 0, '1', '$vigencia')";
							mysqli_query($linkbd, $sqlr);

							$sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('30 $rowRecaudoFactura[codigo_recaudo]', '$cuentaDebito', '$rowRecaudoFactura[documento]', '$row[1]', 'Pago cargo fijo de $row[2] de la factura $rowRecaudoFactura[numero_factura]', '', 0, $valorUndServicio, '1', '$vigencia')";
							mysqli_query($linkbd, $sqlr);


							$sql = "SELECT consumo_u, cc, nombre FROM srvservicios WHERE id = $rowServicios[2] ";
							$res = mysqli_query($linkbd, $sql);
							$row = mysqli_fetch_row($res);

							$concepto = concepto_cuentasn2($row[0], 'CL', 10, $row[1], $rowRecaudoFactura['fecha_recaudo']);

							for ($i = 0; $i < count($concepto); $i++) {
								if ($concepto[$i][2] == 'S') {
									$cuentaDebito = $concepto[$i][0];
								}
							}

							$sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('30 $rowRecaudoFactura[codigo_recaudo]', '$rowRecaudoFactura[numero_cuenta]', '$rowRecaudoFactura[documento]', '$row[1]', 'Pago consumo de $row[2] de la factura $rowRecaudoFactura[numero_factura]', '', $valorUndServicio, 0, '1', '$vigencia')";
							mysqli_query($linkbd, $sqlr);

							$sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('30 $rowRecaudoFactura[codigo_recaudo]', '$cuentaDebito', '$rowRecaudoFactura[documento]', '$row[1]', 'Pago consumo de $row[2] de la factura $rowRecaudoFactura[numero_factura]', '', 0, $valorUndServicio, '1', '$vigencia')";
							mysqli_query($linkbd, $sqlr);
						}

						if ($valortotal != $rowRecaudoFactura['valor_pago']) {

							$valorAjuste = $rowRecaudoFactura['valor_pago'] - $valortotal;

							if ($valorAjuste > 0) {

								$sql = "SELECT cargo_fijo_u, cc, nombre FROM srvservicios WHERE id = 1 ";
								$res = mysqli_query($linkbd, $sql);
								$row = mysqli_fetch_row($res);

								$concepto = concepto_cuentasn2('01', 'SS', 10, '01', $rowRecaudoFactura['fecha_recaudo']);

								for ($i = 0; $i < count($concepto); $i++) {
									if ($concepto[$i][2] == 'S') {
										$cuentaDebito = $concepto[$i][0];
									}
								}

								$sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('30 $rowRecaudoFactura[codigo_recaudo]', '$rowRecaudoFactura[numero_cuenta]', '$rowRecaudoFactura[documento]', '$row[1]', 'Pago ajuste de la factura $rowRecaudoFactura[numero_factura]', '', $valorAjuste, 0, '1', '$vigencia')";
								mysqli_query($linkbd, $sqlr);

								$sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('30 $rowRecaudoFactura[codigo_recaudo]', '$cuentaDebito', '$rowRecaudoFactura[documento]', '$row[1]', 'Pago ajuste de la factura $rowRecaudoFactura[numero_factura]', '', 0, $valorAjuste, '1', '$vigencia')";
								mysqli_query($linkbd, $sqlr);
							} else {

								$sql = "SELECT cargo_fijo_u, cc, nombre FROM srvservicios WHERE id = 1 ";
								$res = mysqli_query($linkbd, $sql);
								$row = mysqli_fetch_row($res);

								$concepto = concepto_cuentasn2('01', 'SS', 10, '01', $rowRecaudoFactura['fecha_recaudo']);

								for ($i = 0; $i < count($concepto); $i++) {
									if ($concepto[$i][2] == 'S') {
										$cuentaDebito = $concepto[$i][0];
									}
								}

								$valorAjuste = $valorAjuste * -1;

								$sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('30 $rowRecaudoFactura[codigo_recaudo]', '$cuentaDebito', '$rowRecaudoFactura[documento]', '$row[1]', 'Pago ajuste de la factura $rowRecaudoFactura[numero_factura]', '', $valorAjuste, 0, '1', '$vigencia')";
								mysqli_query($linkbd, $sqlr);

								$sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('30 $rowRecaudoFactura[codigo_recaudo]', '$rowRecaudoFactura[numero_cuenta]', '$rowRecaudoFactura[documento]', '$row[1]', 'Pago ajuste de la factura $rowRecaudoFactura[numero_factura]', '', 0, $valorAjuste, '1', '$vigencia')";
								mysqli_query($linkbd, $sqlr);
							}
						}
						
						/* $codigoRecaudo = $rowRecaudoFactura['codigo_recaudo'];
						$fechaRecaudo = date('d-m-Y', strtotime($rowRecaudoFactura['fecha_recaudo']));
						
						$sqlUsuario = "SELECT cod_usuario FROM srvclientes WHERE id ={$rowRecaudoFactura['id_cliente']}";
						$rowUsuario = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlUsuario));
						$codUsuario = $rowUsuario['cod_usuario'];

						$valorPago = number_format(round($rowRecaudoFactura['valor_pago']), 2, ',', '.');

						$sqlComprobanteDet = "SELECT SUM(valdebito), SUM(valcredito) FROM comprobante_det WHERE tipo_comp = $codigoComprobante AND numerotipo = {$rowRecaudoFactura['codigo_recaudo']} AND LEFT(cuenta,2)='11'";
						$rowComprobanteDet = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlComprobanteDet));

						$valorBanco = $rowComprobanteDet['SUM(valdebito)'] - $rowComprobanteDet['SUM(valcredito)'];
						$diferencia = $rowRecaudoFactura['valor_pago'] - $valorBanco;
						$valorBanco = number_format($valorBanco, 2, ',', '.');
						$diferenciaRecaudo = number_format(round($diferencia), 2, ',', '.');
						
						$infoDetalle[] = "$codigoRecaudo|$fechaRecaudo|$codUsuario|$valorPago|$valorBanco|$diferenciaRecaudo"; */
					}

					echo "
						<script>
							document.form2.submit();
						</script>";
				}
				$info = [
					"cabecera" => [
						"Fecha inicial|$fechaInicial",
						"Fecha final|$fechaFinal",
					],
					"detalle" => [
						"columnas"  => ["Código recaudo","Fecha","Cod usuario","Valor ingreso","Valor contabilidad","diferencia"],
						"contenido" => $infoDetalle,
					]
				];
				HelperVarios::auditoria('Reflejar masivo', 'reflejar',"Reflejar recaudo servicios públicos",$info);
			}
			?>

		</form>

		<div id="bgventanamodal2">
			<div id="ventanamodal2">
				<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME>
			</div>
		</div>

	</body>

	</html>
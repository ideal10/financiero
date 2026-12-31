<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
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
if (!checkPermisoLegacy("u", "serv-acuerdosDePagoBuscar.php")) {
    header("location: index2");
    die();
}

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
			location.href = "serv-acuerdosDePagoBuscar.php";
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.form2.oculto.value = '2';
					document.form2.submit();
					break;
			}
		}

		function actualizar() {
			document.form2.submit();
		}

		function iratras(scrtop, numpag, limreg, filtro) {
			var idcta = document.getElementById('codban').value;

			location.href = "serv-acuerdosDePagoBuscar.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
		}

		function adelante(scrtop, numpag, limreg, filtro) {
			var maximo = document.getElementById('maximo').value;
			var actual = document.getElementById('codban').value;
			actual = parseFloat(actual) + 1;

			if (actual <= parseFloat(maximo)) {
				if (actual < 10) {
					actual = "0" + actual;
				}
				location.href = "serv-acuerdosDePagoVisualizar.php?idban=" + actual + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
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
				location.href = "serv-acuerdosDePagoVisualizar.php?idban=" + actual + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
			}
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

		function pdf() {
			document.form2.action = "serv-acuerdoPagoDoce.php";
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
	<?php
	$numpag = @$_GET['numpag'];
	$limreg = @$_GET['limreg'];
	$scrtop = 26 * (int) $totreg;
	?>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='serv-acuerdosDePago.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='serv-acuerdosDePagoBuscar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="anular();" class="btn btn-white btn-danger-hover d-flex justify-between align-items-center">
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
		if (@$_POST['oculto'] == "") {
			$sqlr = "SELECT MIN(id), MAX(id) FROM srvacuerdos_pago";
			$res = mysqli_query($linkbd, $sqlr);
			$r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;

			$_POST['minimo'] = $r[0];
			$_POST['maximo'] = $r[1];

			$_POST['codban'] = $_GET['idban'];

			$sqlr = "SELECT id_cliente, numero_factura, fecha, cuotas_inicial, valor_inicial, cuotas_pagadas, valor_pagado, estado, tipo_movimiento, valor_abono, valor_acuerdo FROM srvacuerdos_pago WHERE id = '$_POST[codban]'";
			$resp = mysqli_query($linkbd, $sqlr);
			$row  = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null;

			$_POST['cliente'] = $row[0];
			$_POST['nCliente'] = encuentraNombreTerceroConIdCliente($row[0]);
			$_POST['numeroFactura'] = $row[1];
			$_POST['fecha'] = $row[2];
			$_POST['valor'] = $row[4];
			$_POST['cuotas'] = $row[3];
			$valorCuota = $row[10] / $row[3];
			$valorCuota = ($valorCuota / 100);
			$valorCuota = ceil($valorCuota);
			$valorCuota = $valorCuota * 100;
			$_POST['valorCuota'] = $valorCuota;
			$_POST['tipoMovimiento'] = $row[8] . " - Acuerdo de pago Factura";
			$valorActual = $row[6];
			$valorActual = ($valorActual / 100);
			$valorActual = ceil($valorActual);
			$valorActual = $valorActual * 100;
			$_POST['valorActual'] = $valorActual;
			$_POST['cuotaActual'] = $row[5];
			$_POST['cedulanit'] = encuentraDocumentoTerceroConIdCliente($row[0]);
			$_POST['abono'] = $row[9];
			$_POST['valorAcuerdo'] = $row[10];
			$totalg = number_format((float) ($_POST['valorAcuerdo'] ?? 0), 2, '.', '');
			$_POST['letras'] = convertirdecimal($totalg, '.');

			switch ($row[7]) {
				case 'S':
					$_POST['estado'] = "Acuerdo en Curso";
					$color = "background: yellow;";
					break;

				case 'F':
					$_POST['estado'] = "Acuerdo Finalizado";
					$color = "background: green;";
					break;

				case 'N':
					$_POST['estado'] = "Acuerdo Anulado";
					$color = "background: red;";
					break;
			}
		}
		?>

		<table class="inicio ancho">
			<tr>
				<td class="titulos" colspan="6">.: Visualizar Acuerdo de Pago para Factura</td>

				<td class="cerrar" style="width:7%" onClick="location.href='serv-principal.php'">Cerrar</td>
			</tr>

			<tr>
				<td class="tamano01" style="width:3cm;">C&oacute;digo:</td>

				<td style="width:15%;">
					<a onClick="atrasc(<?php echo "$scrtop, $numpag, $limreg, $filtro"; ?>)" class="icobut" title="Anterior"><img src="imagenes/back.png" /></a>

					<input type="text" name="codban" id="codban" onKeyUp="return tabular(event,this)" value="<?php echo @$_POST['codban']; ?>" style="width:75%;height:30px;text-align:center;" readonly />

					<a onClick="adelante(<?php echo "$scrtop, $numpag, $limreg, $filtro" ?>);" class="icobut" title="Sigiente"><img src="imagenes/next.png" /></a>
				</td>

				<td class="tamano01">Cliente:</td>

				<td>
					<input type="text" name='cliente' id='cliente' value="<?php echo @$_POST['cliente'] ?>" style="text-align:center; width:100%;" readonly>
				</td>

				<td colspan="2">
					<input type="text" name="nCliente" id="nCliente" value="<?php echo @$_POST['nCliente'] ?>" style="width:50%;height:30px;" readonly>
				</td>
			</tr>

			<tr>
				<td class="tamano01">N&deg; Factura:</td>

				<td>
					<input type="text" name='numeroFactura' id='numeroFactura' value="<?php echo @$_POST['numeroFactura'] ?>" style="width: 95%; height: 30px; text-align:center;" readonly>
				</td>

				<td class="tamano01" style="width:3cm;">Fecha:</td>

				<td style="width:15%;">
					<input type="text" name="fecha" value="<?php echo @$_POST['fecha'] ?>" maxlength="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="width:80%; text-align:center;" readonly>
					<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971545');" title="Calendario" class="icobut" />
				</td>

				<td class="tamano01" style="width: 150px;">Estado de Acuerdo</td>

				<td>
					<input type="text" name="estado" id="estado" value="<?php echo $_POST['estado'] ?>" style="height: 30px; <?php echo $color ?>" readonly>
				</td>
			</tr>

			<tr>
				<td class="tamano01">Valor de la factura:</td>
				<td>
					<input type="text" name="valor" id="valor" value="<?php echo @$_POST['valor'] ?>" style="height:30px; width: 197px; text-align:center;" readonly>
				</td>

				<td class="tamano01">Valor Abonado:</td>
				<td>
					<input type="text" name="abono" id="abono" value="<?php echo $_POST['abono'] ?>" style="height:30px; width: 197px; text-align:center;" readonly>
				</td>

				<td class="tamano01">Valor Acuerdo:</td>
				<td>
					<input type="text" name="valorAcuerdo" id="valorAcuerdo" value="<?php echo $_POST['valorAcuerdo'] ?>" style="height:30px; width: 197px; text-align:center;" readonly>
				</td>
			</tr>

			<tr>
				<td class="tamano01" style="width: 68px; height: 30px">Numero de Cuotas</td>
				<td>
					<input type="text" name="cuotas" id="cuotas" value="<?php echo $_POST['cuotas'] ?>" maxlength="2" style="text-align:center; height: 30px;" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="valorcuotas(event);" readonly>
				</td>

				<td class="tamano01">Valor de la cuota:</td>

				<td>
					<input type="text" name="valorCuota" id="valorCuota" value="<?php echo @$_POST['valorCuota'] ?>" style="height:30px; width: 197px; text-align:center;" readonly>
				</td>

				<td class="tamano01">Tipo de Movimiento:</td>

				<td>
					<input type="text" name="tipoMovimiento" id="tipoMovimiento" value="<?php echo $_POST['tipoMovimiento'] ?>" style="width: 225px; text-align:center;" readonly>
				</td>
			</tr>

			<tr>
				<td class="tamano01">Valor Facturado:</td>

				<td>
					<input type="text" name="valorActual" id="valorActual" value="<?php echo $_POST['valorActual'] ?>" style="text-align: center; width: 197px;" readonly>
				</td>

				<td class="tamano01">Cuotas Facturadas:</td>

				<td>
					<input type="text" name="cuotaActual" id="cuotaActual" value="<?php echo $_POST['cuotaActual'] ?>" style="text-align: center;" readonly>
				</td>
			</tr>

			<tr>
				<td class="tamano01">Descripción</td>

				<td colspan="4">
					<input type="text" name="descripcion" id="descripcion" style="width: 100%;">
				</td>
			</tr>
		</table>

		<input type="hidden" name="oculto" id="oculto" value="1" />
		<input type="hidden" name="maximo" id="maximo" value="<?php echo @$_POST['maximo'] ?>" />
		<input type="hidden" name="minimo" id="minimo" value="<?php echo @$_POST['minimo'] ?>" />
		<input type="hidden" name="cedulanit" id="cedulanit" value="<?php echo @$_POST['cedulanit'] ?>" />
		<input type="hidden" name="letras" id="letras" value="<?php echo @$_POST['letras'] ?>" />

		<?php
		if (@$_POST['oculto'] == "101") {
			$consecutivoAcuerdo = $_POST['codban'];

			$sqlDataAcuerdo = "SELECT numero_factura, fecha, cuotas_pagadas, estado FROM srvacuerdos_pago WHERE id = $consecutivoAcuerdo";
			$rowDataAcuerdo = ($legacyQueryResult = mysqli_query($linkbd, $sqlDataAcuerdo)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

			$numeroFactura = $rowDataAcuerdo['numero_factura'];
			$fechaAcuerdo = $rowDataAcuerdo['numero_factura'];
			$cuotasFacturadas = $rowDataAcuerdo['cuotas_pagadas'];
			$estadoAcuerdo = $rowDataAcuerdo['estado'];

			/* Valida estado del pago S - activo || N - anulado */
			if ($estadoAcuerdo == 'S') {
				/* Valida la fecha de bloqueo */
				$sqlFechaBloqueo = "SELECT valor_final AS fecha_bloqueo FROM dominios WHERE nombre_dominio = 'PERMISO_MODIFICA_DOC' AND valor_inicial = '$_SESSION[cedulausu]'";
				$rowFechaBloqueo = ($legacyQueryResult = mysqli_query($linkbd, $sqlFechaBloqueo)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
				$fechaBloqueo = $rowFechaBloqueo['fecha_bloqueo'];

				if ($fechaAcuerdo >= $fechaBloqueo) {
					//Valida que no se hayan facturado cuotas del acuerdo
					if ($cuotasFacturadas == 0) {
						/* The agreement and its voucher (type 39) are annulled together; VoucherStore annuls header and lines. */
						$linkbd->begin_transaction();
						$sqlAnulaAcuerdo = "UPDATE srvacuerdos_pago SET estado = 'N' WHERE id = $consecutivoAcuerdo";
						mysqli_query($linkbd, $sqlAnulaAcuerdo);

						$voucherAnnul = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::annulForUser(new \Modules\Contabilidad\Comprobante\ComprobanteKey(39, (int) $consecutivoAcuerdo), $linkbd, (string) $_SESSION['cedulausu']);

						if ($voucherAnnul['status']) {
							$sqlEstadoFactura = "UPDATE srvcortes_detalle SET estado_pago = 'S' WHERE numero_facturacion = $numeroFactura";
							mysqli_query($linkbd, $sqlEstadoFactura);
							$linkbd->commit();

							$_POST['estado'] = "Acuerdo Anulado";
							$color = "background: red;";

		?><script>
							Swal.fire("Anulado exitoso!", "", "success");
						</script><?php
						} else {
							$linkbd->rollback();
							echo "<script>Swal.fire('No se pudo anular el acuerdo de pago', " . json_encode($voucherAnnul['msg'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . ", 'error');</script>";
						}
								} else {
									?><script>
							Swal.fire("Acuerdo de pago ya se han facturador cuotas, no se puede anular!", "", "warning");
						</script><?php
								}
							} else {
									?><script>
						Swal.fire("Fecha bloqueada, no puede anular el acuerdo de pago!", "", "warning");
					</script><?php
							}
						} else {
								?><script>
					Swal.fire("Acuerdo de pago no se encuentra activo!", "", "warning");
				</script><?php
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
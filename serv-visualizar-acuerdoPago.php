<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
require "conversor.php";
require "funcionesSP.inc.php";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
titlepag();

?>

<!DOCTYPE>

<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-type" content="text/html; charset=utf8" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 - Servicios publicos</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/cssSP.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
	<script type="text/javascript" src="node_modules/autonumeric/autonumeric.js"></script>
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">

	<script>
		function pdf() {
			document.form2.action = "serv-pdf-acuerdoPago.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function funcionmensaje() {
			var x = window.location.search;
			location.href = "serv-visualizar-acuerdoPago.php" + x;
		}

		function pagarAcuerdo() {
			var estadoFacturaActual = document.getElementById('estadoFacturaActual').value;

			if (estadoFacturaActual != 'S') {

				Swal.fire({
					icon: 'question',
					title: 'Seguro que quieres pagar todo el acuerdo?',
					showDenyButton: true,
					confirmButtonText: 'Pagar',
					denyButtonText: 'Cancelar',
				}).then((result) => {
					if (result.isConfirmed) {
						document.form2.oculto.value = '2';
						document.form2.submit();
					} else if (result.isDenied) {
						Swal.fire('pago cancelado', '', 'info')
					}
				})
			} else {
				Swal.fire("Error", "Debe tener la factura vigente con pago", "error");
			}
		}
	</script>

</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'serv']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'serv']); ?>

	<span id="todastablas2"></span>
	<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
		<div class="d-flex">
		<button type="button" onClick="location.href='serv-crear-acuerdos-pago.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
			<span>Nuevo</span>
			<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
				<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
			</svg>
		</button>
		<button type="button" onClick="location.href='serv-buscar-acuerdosPago.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
		<button type="button" onClick="mypop=window.open('serv-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
		<button type="button" onClick="pagarAcuerdo();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
			<span>Pagar acuerdo</span>
			<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
				<path d="M560-440q-50 0-85-35t-35-85q0-50 35-85t85-35q50 0 85 35t35 85q0 50-35 85t-85 35ZM280-320q-33 0-56.5-23.5T200-400v-320q0-33 23.5-56.5T280-800h560q33 0 56.5 23.5T920-720v320q0 33-23.5 56.5T840-320H280Zm80-80h400q0-33 23.5-56.5T840-480v-160q-33 0-56.5-23.5T760-720H360q0 33-23.5 56.5T280-640v160q33 0 56.5 23.5T360-400Zm440 160H120q-33 0-56.5-23.5T40-320v-440h80v440h680v80ZM280-400v-320 320Z"></path>
			</svg>
		</button>
		<button type="button" onClick="pdf()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
			<span>Exportar PDF</span>
			<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
				<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
			</svg>
		</button>
		<button type="button" onClick="location.href='serv-buscar-acuerdosPago.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
		if (@$_POST['oculto'] == '') {
			$codigoAcuerdo = $_GET['codAcu'];

			$sqlAcuerdo = "SELECT AC.codigo_acuerdo, AC.id_cliente, AC.cod_usuario, AC.documento, AC.nombre_suscriptor, AC.fecha_acuerdo, AC.codigo_factura, AC.valor_factura, AC.valor_abonado, AC.valor_acuerdo, AC.valor_cuota, AC.numero_cuotas, AC.cuotas_liquidadas, AC.estado_acuerdo, AC.numero_cuenta, AC.medio_pago, AC.valor_liquidado FROM srv_acuerdo_cab AS AC WHERE AC.codigo_acuerdo = $codigoAcuerdo";
			$rowAcuerdo = ($legacyQueryResult = mysqli_query($linkbd, $sqlAcuerdo)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

			$_POST['numeroAcuerdo'] = $rowAcuerdo['codigo_acuerdo'];
			$_POST['codUsuario'] = $rowAcuerdo['cod_usuario'];
			$_POST['nombreSuscriptor'] = $rowAcuerdo['nombre_suscriptor'];
			$_POST['documento'] = $rowAcuerdo['documento'];
			$_POST['fecha'] = date('d-m-Y', strtotime($rowAcuerdo['fecha_acuerdo']));
			$_POST['modoRecaudo'] = $rowAcuerdo['medio_pago'];
			$_POST['cuentaRecaudo'] = $rowAcuerdo['numero_cuenta'];
			$_POST['numeroFactura'] = $rowAcuerdo['codigo_factura'];
			$_POST['valorFacturaVisible'] = "$" . number_format((float) ($rowAcuerdo['valor_factura'] ?? 0), 2);
			$_POST['valorFactura'] = $rowAcuerdo['valor_factura'];
			$_POST['valorAbono'] = "$" . number_format((float) ($rowAcuerdo['valor_abonado'] ?? 0), 2);
			$_POST['valorAcuerdoVisible'] = "$" . number_format((float) ($rowAcuerdo['valor_acuerdo'] ?? 0), 2);
			$_POST['valorAcuerdo'] = $rowAcuerdo['valor_acuerdo'];
			$_POST['numeroCuotas'] = $rowAcuerdo['numero_cuotas'];
			$_POST['valorCuota'] = "$" . number_format((float) ($rowAcuerdo['valor_cuota'] ?? 0), 2);
			$_POST['cuotasFacturadas'] = $rowAcuerdo['cuotas_liquidadas'];
			$_POST['valorFacturado'] = "$" . number_format((float) ($rowAcuerdo['valor_liquidado'] ?? 0), 2);
			$_POST['estadoAcuerdo'] = $rowAcuerdo['estado_acuerdo'];
			$_POST['concepto'] = "Acuerdo de pago de la factura numero " . $_POST['numeroFactura'] . " del codigo de usuario " . $_POST['codUsuario'];
			$_POST['letras'] = convertirdecimal($_POST['valorFactura'], '.');

			$sqlCorte = "SELECT id_corte FROM srvcortes_detalle WHERE numero_facturacion = $_POST[numeroFactura]";
			$rowCorte = ($legacyQueryResult = mysqli_query($linkbd, $sqlCorte)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

			$sql = "SET lc_time_names = 'es_ES'";
			mysqli_query($linkbd, $sql);

			$sqlr = "SELECT numero_corte, UPPER(MONTHNAME(fecha_inicial)), UPPER(MONTHNAME(fecha_final)), YEAR(fecha_inicial), YEAR(fecha_final) FROM srvcortes WHERE numero_corte = $rowCorte[0]";
			$resp = mysqli_query($linkbd, $sqlr);
			$row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null;

			$corte = $row[0] . " - " . $row[1] . " " . $row[3] . " - " . $row[2] . " " . $row[4];

			$_POST['descripcion'] = "Valor de la factura numero $_POST[numeroFactura] del corte liquidado $corte";

			$corteUltimo = selconsecutivo('srvcortes', 'numero_corte');
			$corteUltimo = $corteUltimo - 1;

			$sqlEstadoFactura = "SELECT estado_pago FROM srvcortes_detalle WHERE id_cliente = $rowAcuerdo[id_cliente] AND id_corte = $corteUltimo";
			$rowEstadoFactura = ($legacyQueryResult = mysqli_query($linkbd, $sqlEstadoFactura)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

			$_POST['estadoFacturaActual'] = $rowEstadoFactura[0];
		}
		?>

		<div>
			<table class="inicio">
				<tr>
					<td class="titulos" colspan="7">Acuerdo de Pago</td>
					<td class="cerrar" style="width:7%" onClick="location.href='serv-principal.php'">Cerrar</td>
				</tr>
			</table>

			<div class="subpantalla" style="height:40%; width:99.5%; float:left; overflow: hidden;">
				<table class="inicio grande">
					<tr>
						<td class="titulos" colspan="9">Datos Acuerdo: </td>
					</tr>
					<tr>
						<td class="tamano01" style="width: 10%;">Código de Acuerdo: </td>
						<td style="width: 15%">
							<input type="text" name="numeroAcuerdo" id="numeroAcuerdo" value="<?php echo $_POST['numeroAcuerdo'] ?>" style="text-align:center; width: 100%;" readonly />
							<input type="hidden" name="porcentaje_abono" id="porcentaje_abono" value="<?php echo $_POST['porcentaje_abono'] ?>">
						</td>

						<td class="tamano01" style="width: 10%;">Código Usuario:</td>
						<td style="width: 15%">
							<input type="text" name='codUsuario' id='codUsuario' value="<?php echo @$_POST['codUsuario']; ?>" style="text-align:center; width: 100%;" readonly />

							<input type="hidden" name="id_cliente" id="id_cliente" value="<?php echo $_POST['id_cliente'] ?>">
						</td>

						<td class="tamano01" style="width: 10%;">Nombre del Suscriptor: </td>
						<td style="width: 19%">
							<input type="text" name="nombreSuscriptor" id="nombreSuscriptor" value="<?php echo @$_POST['nombreSuscriptor']; ?>" style="text-align: center; width: 100%;" readonly />
						</td>

						<td class="tamano01" style="width: 10%;">Documento Suscriptor: </td>
						<td>
							<input type="text" name="documento" id="documento" value="<?php echo @$_POST['documento']; ?>" style="text-align: center;" readonly />
						</td>
					</tr>

					<tr>
						<td class="tamano01" style="width:10%;">Fecha:</td>
						<td style="width:15%;">
							<input type="text" name="fecha" id="fecha" value="<?php echo @$_POST['fecha'] ?>" style="height:30px;text-align:center;width:100%;" readonly />
						</td>

						<td class="tamano01">Recaudo En:</td>
						<td>
							<input type="text" name="modoRecaudo" id="modoRecaudo" value="<?php echo @$_POST['modoRecaudo'] ?>" style="text-align:center;width:100%;" readonly>
						</td>

						<td class="tamano01">Número de cuenta:</td>
						<td>
							<input type="text" name="cuentaRecaudo" id="cuentaRecaudo" value="<?php echo @$_POST['cuentaRecaudo']; ?>" style="width:100%;height:30px;text-align:center;" readonly />
						</td>

						<td class="tamano01">Estado de acuerdo:</td>
						<td>
							<input type="text" name="estadoAcuerdo" id="estadoAcuerdo" value="<?php echo @$_POST['estadoAcuerdo']; ?>" style="width:100%;height:30px;text-align:center;" readonly />
						</td>
					</tr>

					<tr>
						<td class="tamano01">Numero Factura: </td>
						<td>
							<input type="text" name="numeroFactura" id="numeroFactura" value="<?php echo $_POST['numeroFactura'] ?>" style="text-align:center; width: 100%;" readonly>
						</td>

						<td class="tamano01">Valor Factura: </td>
						<td>
							<input type="text" name="valorFacturaVisible" id="valorFacturaVisible" value="<?php echo $_POST['valorFacturaVisible'] ?>" style="text-align:center; width: 100%;" readonly>
							<input type="hidden" name="valorFactura" id="valorFactura" value="<?php echo $_POST['valorFactura'] ?>">
						</td>
					</tr>

					<tr>
						<td class="tamano01">Valor Abono: </td>
						<td>
							<input type="text" id="valorAbono" name="valorAbono" value="<?php echo $_POST['valorAbono'] ?>" style="text-align:center;width:100%;" readonly>
						</td>

						<td class="tamano01">Valor Acuerdo: </td>
						<td>
							<input type="text" name="valorAcuerdoVisible" id="valorAcuerdoVisible" value="<?php echo $_POST['valorAcuerdoVisible'] ?>" style="text-align:center; width: 100%;" readonly>
							<input type="hidden" name="valorAcuerdo" id="valorAcuerdo" value="<?php echo $_POST['valorAcuerdo'] ?>">
						</td>
					</tr>

					<tr>
						<td class="tamano01">Numero de cuotas: </td>
						<td>
							<input type="text" name="numeroCuotas" id="numeroCuotas" value="<?php echo $_POST['numeroCuotas'] ?>" style="text-align:center; width: 100%;" readonly>
						</td>

						<td class="tamano01">Valor de cuota: </td>
						<td>
							<input type="text" name="valorCuota" id="valorCuota" value="<?php echo $_POST['valorCuota'] ?>" style="text-align:center;width:100%;" readonly>
						</td>

						<td class="tamano01">Cuotas facturadas: </td>
						<td>
							<input type="text" name="cuotasFacturadas" id="cuotasFacturadas" value="<?php echo $_POST['cuotasFacturadas'] ?>" style="text-align:center;width:100%;" readonly>
						</td>

						<td class="tamano01">Valor facturado: </td>
						<td>
							<input type="text" name="valorFacturado" id="valorFacturado" value="<?php echo $_POST['valorFacturado'] ?>" style="text-align:center;width:100%;" readonly>
						</td>
					</tr>
				</table>
			</div>
		</div>
		<?php

		if ($_POST['oculto'] == '2') {
			$sqlAcuerdo = "UPDATE srv_acuerdo_cab SET valor_liquidado = $_POST[valorAcuerdo], estado_acuerdo = 'Finalizado' WHERE codigo_acuerdo = $_POST[numeroAcuerdo]";
			if (mysqli_query($linkbd, $sqlAcuerdo)); {
				echo "
							<script>
								Swal.fire({
									icon: 'success',
									title: 'Guardado exitoso!',
									}).then((result) => {
									if (result.value) {
										funcionmensaje();
									} 
								})
							</script>";
			}
		}
		?>

		<input type="hidden" name="cambio" id="cambio" value="1" />
		<input type="hidden" name="oculto" id="oculto" value="1" />
		<input type="hidden" name="concepto" id="concepto" value="<?php echo $_POST['concepto'] ?>" />
		<input type="hidden" name="letras" id="letras" value="<?php echo $_POST['letras'] ?>" />
		<input type="hidden" name="descripcion" id="descripcion" value="<?php echo $_POST['descripcion'] ?>" />
		<input type="hidden" name="estadoFacturaActual" id="estadoFacturaActual" value="<?php echo $_POST['estadoFacturaActual'] ?>" />

		<div id="bgventanamodal2">
			<div id="ventanamodal2">
				<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME>
			</div>
		</div>


	</form>
	</div>
	</div>
</body>

</html>
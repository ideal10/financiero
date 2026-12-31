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
if (!checkPermisoLegacy("r", "serv-informe-recaudos-doce.php")) {
    header("location: index2");
    die();
}
?>
<!DOCTYPE>
<html lang="en">

<head>
	<meta charset="UTF-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge" />
	<title>IDEAL 10 - Servicios publicos</title>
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

		$(window).load(function() {
			$('#cargando').hide();
		});

		function excel() {
			document.form2.action = "serv-informe-recaudos-excel-doce.php";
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
				<td class="titulos" colspan="7">Informe de movimientos de servicios públicos</td>
				<td class="cerrar" style="width:7%" onClick="location.href='serv-principal.php'">Cerrar</td>
			</tr>

			<tr>
				<td class="tamano01">Fecha Inicial: </td>
				<td>
					<input type="search" name="fechaini" id="fechaini" title="DD/MM/YYYY" value="<?php echo $_POST['fechaini']; ?>" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)" maxlength="10" class="colordobleclik" placeholder="DD/MM/YYYY" onDblClick="displayCalendarFor('fechaini');" autocomplete="off" onChange="" style="text-align: center;" readonly />
				</td>

				<td class="tamano01">Fecha Final: </td>
				<td>
					<input type="search" name="fechafin" id="fechafin" title="DD/MM/YYYY" value="<?php echo $_POST['fechafin']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" class="colordobleclik" placeholder="DD/MM/YYYY" onDblClick="displayCalendarFor('fechafin');" autocomplete="off" onChange="" style="text-align: center;" readonly />
				</td>

				<td class="tamano01">Medio pago: </td>
				<td>
					<select name="medioPago" id="medioPago">
						<option value="" <?php if ($_POST['medioPago'] == "") echo "selected"; ?>>Seleccione</option>
						<option value="caja" <?php if ($_POST['medioPago'] == "caja") echo "selected"; ?>>CAJA</option>
						<option value="banco" <?php if ($_POST['medioPago'] == "banco") echo "selected"; ?>>BANCO</option>
					</select>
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
				<tr class='titulos ' style='text-align:center;'>
					<td colspan="9">Servicios Públicos</td>
				</tr>
				<tr class="titulos2" style='text-align:center;'>
					<td>Tipo movimiento</td>
					<td>Número de recaudo</td>
					<td>Número factura</td>
					<td>Código usuario</td>
					<td>Fecha</td>
					<td>Medio de pago</td>
					<td>Valor de recaudo</td>
					<td>Valor contabilidad</td>
					<td>Diferencia</td>
				</tr>

				<?php
				$co = "zebra1";
				$co2 = "zebra2";
				$valorTotal = 0;
				$medioPago = $_POST['medioPago'];

				if ($_POST['fechaini'] != "" && $_POST['fechafin'] != "") {
					$fec = explode("/", $_POST['fechaini']);
					$fechaInicial = $fec[2] . '-' . $fec[1] . '-' . $fec[0];

					$fec = explode("/", $_POST['fechafin']);
					$fechaFinal = $fec[2] . '-' . $fec[1] . '-' . $fec[0];

					$searchCaja = $medioPago != "" ? " AND caja.tipo_pago = '$medioPago'" : "";
					$searchAcuerdo = $medioPago != "" ? " AND acuerdo.medio_pago = '$medioPago'" : "";
					$searchAnticipo = $medioPago != "" ? " AND anticipo.recaudo_en = '$medioPago'" : "";

					$sql_recaudos = "SELECT caja.consecutivo, caja.fecha, caja.tipo_pago, caja.valor_pago, cliente.cod_usuario, caja.numero_factura
							FROM srvrecibo_caja caja 
							INNER JOIN srvclientes cliente ON caja.id_cliente = cliente.id
							WHERE caja.estado = 'S' AND caja.fecha BETWEEN '$fechaInicial' AND '$fechaFinal' $searchCaja ORDER BY caja.consecutivo ASC";
					$row_recaudos = ($legacyQueryResult = mysqli_query($linkbd, $sql_recaudos)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];

					$sql_acuerdos = "SELECT acuerdo.id, acuerdo.fecha, acuerdo.medio_pago, acuerdo.valor_abono, cliente.cod_usuario, acuerdo.numero_factura
							FROM srvacuerdos_pago acuerdo
							INNER JOIN srvclientes cliente ON acuerdo.id_cliente = cliente.id 
							WHERE (acuerdo.estado = 'S' OR acuerdo.estado = 'F') AND acuerdo.fecha BETWEEN '$fechaInicial' AND '$fechaFinal' $searchAcuerdo 
							ORDER BY acuerdo.id ASC";

					$row_acuerdos = ($legacyQueryResult = mysqli_query($linkbd, $sql_acuerdos)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];

					$sql_anticipos = "SELECT anticipo.id, anticipo.fecha, anticipo.recaudo_en, anticipo.valor_total, cliente.cod_usuario
							FROM srvrecaudo_anticipo anticipo
							INNER JOIN srvclientes cliente ON anticipo.id_cliente = cliente.id 
							WHERE (anticipo.estado = 'S' OR anticipo.estado = 'F') AND anticipo.fecha BETWEEN '$fechaInicial' AND '$fechaFinal' $searchAnticipo ORDER BY anticipo.id ASC";
					$row_anticipos = ($legacyQueryResult = mysqli_query($linkbd, $sql_anticipos)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];
				}

				foreach ($row_recaudos as $recaudo) {
					$sqlComprobante = "SELECT SUM(valdebito) AS valor_total FROM comprobante_det WHERE numerotipo = $recaudo[consecutivo] AND tipo_comp = 30 AND cuenta LIKE '11%'";
					$rowComprobante = ($legacyQueryResult = mysqli_query($linkbd, $sqlComprobante)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
					$diferencia = $recaudo["valor_pago"] - $rowComprobante["valor_total"];
				?>
					<tr class='<?php echo $co ?>' style="text-transform:uppercase; text-align:center;">
						<td>Recaudo factura</td>
						<td> <?php echo $recaudo['consecutivo'] ?> </td>
						<td> <?php echo $recaudo['numero_factura'] ?> </td>
						<td> <?php echo $recaudo['cod_usuario'] ?> </td>
						<td> <?php echo date('d-m-Y', strtotime($recaudo['fecha'])) ?> </td>
						<td> <?php echo $recaudo['tipo_pago'] ?> </td>
						<td> $ <?php echo number_format((float) ($recaudo['valor_pago'] ?? 0), 2, ',', '.') ?> </td>
						<td> $ <?php echo number_format((float) ($rowComprobante['valor_total'] ?? 0), 2, ',', '.') ?> </td>
						<td> $ <?php echo number_format((float) ($diferencia ?? 0), 2, ',', '.') ?> </td>
					</tr>
				<?php
					$valorTotal += $recaudo["valor_pago"];
					$aux = $co;
					$co = $co2;
					$co2 = $aux;
				}

				foreach ($row_acuerdos as $acuerdo) {
					$sqlComprobante = "SELECT SUM(valdebito) AS valor_total FROM comprobante_det WHERE numerotipo = $acuerdo[id] AND tipo_comp = 39 AND cuenta LIKE '11%'";
					$rowComprobante = ($legacyQueryResult = mysqli_query($linkbd, $sqlComprobante)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
					$diferencia = $acuerdo["valor_abono"] - $rowComprobante["valor_total"];
				?>
					<tr class='<?php echo $co ?>' style="text-transform:uppercase; text-align:center;">
						<td>Acuerdo de pago</td>
						<td> <?php echo $acuerdo['id'] ?> </td>
						<td> <?php echo $acuerdo['numero_factura'] ?> </td>
						<td> <?php echo $acuerdo['cod_usuario'] ?> </td>
						<td> <?php echo date('d-m-Y', strtotime($acuerdo['fecha'])) ?> </td>
						<td> <?php echo $acuerdo['medio_pago'] ?> </td>
						<td> $ <?php echo number_format((float) ($acuerdo['valor_abono'] ?? 0), 2, ',', '.') ?> </td>
						<td> $ <?php echo number_format((float) ($rowComprobante['valor_total'] ?? 0), 2, ',', '.') ?> </td>
						<td> $ <?php echo number_format((float) ($diferencia ?? 0), 2, ',', '.') ?> </td>
					</tr>
				<?php
					$valorTotal += $acuerdo["valor_abono"];
					$aux = $co;
					$co = $co2;
					$co2 = $aux;
				}

				foreach ($row_anticipos as $anticipo) {
					$sqlComprobante = "SELECT SUM(valdebito) AS valor_total FROM comprobante_det WHERE numerotipo = $anticipo[id] AND tipo_comp = 40 AND cuenta LIKE '11%'";
					$rowComprobante = ($legacyQueryResult = mysqli_query($linkbd, $sqlComprobante)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;
					$diferencia = $anticipo["valor_total"] - $rowComprobante["valor_total"];
				?>
					<tr class='<?php echo $co ?>' style="text-transform:uppercase; text-align:center;">
						<td>Recaudo por anticipo</td>
						<td> <?php echo $anticipo['id'] ?> </td>
						<td>N/A</td>
						<td> <?php echo $anticipo['cod_usuario'] ?> </td>
						<td> <?php echo date('d-m-Y', strtotime($anticipo['fecha'])) ?> </td>
						<td> <?php echo $anticipo['recaudo_en'] ?> </td>
						<td> $ <?php echo number_format((float) ($anticipo['valor_total'] ?? 0), 2, ',', '.') ?> </td>
						<td> $ <?php echo number_format((float) ($rowComprobante['valor_total'] ?? 0), 2, ',', '.') ?> </td>
						<td> $ <?php echo number_format((float) ($diferencia ?? 0), 2, ',', '.') ?> </td>
					</tr>
				<?php
					$valorTotal += $anticipo["valor_total"];
					$aux = $co;
					$co = $co2;
					$co2 = $aux;
				}
				?>
				<tr>
					<td colspan='5'></td>
					<td>Totales:</td>
					<td class='saludo2' style='text-align:center;'><?php echo "$" . number_format(round($valorTotal), 2, ',', '.') ?><input type='hidden' name='valorTotal' value="<?php echo $valorTotal ?>"></td>

				</tr>
			</table>
		</div>

		<input type="hidden" name="oculto" id="oculto" value="1" />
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
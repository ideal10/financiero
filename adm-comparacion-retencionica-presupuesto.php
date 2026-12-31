<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");

	require "comun.inc";
	require "funciones.inc";
	require "funcionesSP.inc.php";

	$linkbd = conectar_v7();
	$linkbd->set_charset("utf8");

	if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
	date_default_timezone_set("America/Bogota");
	$_POST['fechaini'] = isset($_POST['fechaini']) && $_POST['fechaini'] != "" ? $_POST['fechaini'] : "01/01/" . date("Y");
	$_POST['fechafin'] = isset($_POST['fechafin']) && $_POST['fechafin'] != "" ? $_POST['fechafin'] : date("d/m/Y");
?>
<!DOCTYPE>
<html lang="en">

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 - Administración</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2n.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3n.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/cssSP.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="jquery-1.11.0.min.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">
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

		function direccionaComprobante(num_compro) {

			window.open("tesoreria/ica/retenciones/ver/" + num_compro);
		}

		function reflejar(id,fecha,valor,vigencia) {
			Swal.fire({
				icon: 'question',
				title: 'Seguro que quieres reflejar?',
				showDenyButton: true,
				confirmButtonText: 'Reflejar',
				denyButtonText: 'Cancelar',
			}).then(
				(result) => {
					if (result.isConfirmed) {
						document.getElementById('oculto').value = 2;
						document.form2.var1.value = id; 
						document.form2.fechaReflejar.value = fecha;
						document.form2.vigenciaReflejar.value = vigencia;
						document.form2.valorReflejar.value = valor;
						document.form2.submit();
					} else if (result.isDenied) {
						Swal.fire('No se reflejo', '', 'info');
					}
				}
			)
		}

		$(window).load(function() {
			$('#cargando').hide();
		});
	</script>

	<?php
		$scrtop = @$_GET['scrtop'];
		if ($scrtop == "") $scrtop = 0;
		echo "
		<script>
			window.onload=function()
			{
				$('#divdet').scrollTop(" . $scrtop . ")
			}
		</script>";
	?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'adm']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'adm']); ?>

	<span id="todastablas2"></span>
	<div id="cargando" style=" position:absolute;left: 46%; bottom: 45%">
		<img src="imagenes/loading.gif" style=" width: 80px; height: 80px" />
	</div>

	<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
		<div class="d-flex">
		<button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" onclick="window.location.href='adm-comparacion-retencionica-presupuesto.php'">
			<span>Nuevo</span>
			<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
				<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z" />
			</svg>
		</button>
		<button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" onclick="mypop=window.open('adm-principal.php','',''); mypop.focus();">
			<span>Nueva ventana</span>
			<svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
				<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z" />
			</svg>
		</button>
		<button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" onclick="mypop=window.open('adm-comparacion-retencionica-presupuesto.php','','');mypop.focus();">
			<span class="group-hover:text-white">Duplicar pantalla</span>
			<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
				<path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path>
			</svg>
		</button>
		<button type="button" class="btn btn-success d-flex justify-between align-items-center" onclick="window.location.href='adm-comparacomprobantes-presu'">
			<span>Atrás</span>
			<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
				<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z" />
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
				<td class="titulos" colspan="7">Comparación retenciones ica tesoreria - Presupuesto</td>
				<td class="cerrar" style="width:7%" onClick="location.href='adm-principal.php'">Cerrar</td>
			</tr>

			<tr>
				<td class="tamano01" style="width:10%;">Fecha Inicial: </td>
				<td style="width:10%;">
					<input type="search" name="fechaini" id="fechaini" title="DD/MM/YYYY" value="<?php echo $_POST['fechaini']; ?>" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)" maxlength="10" class="colordobleclik" placeholder="DD/MM/YYYY" onDblClick="displayCalendarFor('fechaini');" autocomplete="off" onChange="" style="text-align: center;" />
				</td>

				<td class="tamano01" style="width:10%;">Fecha Final: </td>
				<td style="width:10%;">
					<input type="search" name="fechafin" id="fechafin" title="DD/MM/YYYY" value="<?php echo $_POST['fechafin']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" class="colordobleclik" placeholder="DD/MM/YYYY" onDblClick="displayCalendarFor('fechafin');" autocomplete="off" onChange="" style="text-align: center;" />
				</td>

				<td style="padding-bottom:0px">
					<em class="botonflechaverde" id="filtro" onclick="generarInforme();">Comparar</em>
				</td>

				<td class="saludo1" style="width:10%;">Convenciones: </td>
				<td>
					<span style="background-color: #f96831; margin: 5px; padding: 5px;">Reversado</span>
					<span style="background-color: #e6b33d; margin: 5px; padding: 5px;">Diferencias</span>
					<span style="background-color: #50c8c6; margin: 5px; padding: 5px;">SSF</span>
					<span style="background-color: #df2a33; margin: 5px; padding: 5px;">Anulado</span>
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

		<table class='tablamv3'>
			<thead>
				<tr class='titulos ' style='text-align:center;'>
					<th colspan="5">Tesoreria</th>
					<th colspan="1">Presupuesto</th>
					<th colspan="1">Herramientas</th>
				</tr>
				<tr class="titulos2" style='text-align:center;'>
					<th style="width: 10%;">Id recaudo</th>
					<th style="width: 10%;">Fecha</th>
					<th>Concepto</th>
					<th style="width: 10%;">Valor Retenedor</th>
					<th style="width: 10%;">Valor Contribuyente</th>
					<th style="width: 10%;">Valor Presupuesto</th>
					<th style="width: 10%;">Diferencia</th>
					<th style='width:5%'>Reflejar</th>
				</tr>
			</thead>
			<tbody style='height:55vh;'>
			<?php
				if (\App\LegacyNumber::of($_POST['oculto']) == 2) {
					$fechaf = $_POST['fechaReflejar'];
					$idRefleja = $_POST['var1'];
					$intValorTotal = $_POST['valorReflejar'];
					$strVigencia = $_POST['vigenciaReflejar'];
					$bloq = bloqueos($_SESSION['cedulausu'], $fechaf);
					if ($bloq >= 1) {

						$sqldel = "DELETE FROM tesoindustriaretencione_ppto WHERE idrecibo = '$idRefleja'";
						mysqli_query($linkbd, $sqldel);

						$sqlCuenta = "SELECT cuentapres, fuente FROM tesoingresos_ica_det WHERE codigo = '04' AND concepto = 'P11' AND vigencia = (SELECT MAX(vigencia) FROM tesoingresos_ica_det WHERE codigo = '04' AND concepto = 'P11') ORDER BY concepto";
						$resCuenta = mysqli_query($linkbd, $sqlCuenta);
						$rowCuenta = $resCuenta instanceof \mysqli_result ? mysqli_fetch_row($resCuenta) : null;
						$strCuentaPresu = $rowCuenta[0];
						$strFuentePresu = $rowCuenta[1];

						$sqlreflejar = "INSERT INTO tesoindustriaretencione_ppto(cuenta, idrecibo, valor, vigencia, tipo, ingreso, fuente, productoservicio, seccion_presupuestal, medio_pago, vigencia_gasto) VALUES(
							'$strCuentaPresu',
							'$idRefleja',
							'$intValorTotal',
							'$strVigencia',
							'N',
							'P11',
							'$strFuentePresu',
							'',
							'16',
							'CSF',
							'1'
						)";
						mysqli_query($linkbd, $sqlreflejar);
					}
				}

				$co = "zebra1";
				$co2 = "zebra2";

				$fec = explode("/", $_POST['fechaini']);
				$fechaInicial = $fec[2] . '-' . $fec[1] . '-' . $fec[0];

				$fec = explode("/", $_POST['fechafin']);
				$fechaFinal = $fec[2] . '-' . $fec[1] . '-' . $fec[0];

				$sqlReciboCaja = "SELECT id, fecha, valor, concepto FROM tesoindustriaretenciones_cab WHERE estado = 'S' AND fecha BETWEEN '$fechaInicial' AND '$fechaFinal' ORDER BY id ASC";
				$resReciboCaja = mysqli_query($linkbd, $sqlReciboCaja);
				while ($rowReciboCaja = $resReciboCaja instanceof \mysqli_result ? mysqli_fetch_assoc($resReciboCaja) : null) {

					$valorTotalCabecera = $rowReciboCaja['valor'];
					$descripcionCabecera = $rowReciboCaja['concepto'];
					$valorTotalRecibo = 0;

					$anio = date("Y", strtotime($rowReciboCaja['fecha']));
				
					$sqlReciboCajaDetalles = "SELECT SUM(valor) FROM tesoindustriaretenciones_det WHERE id_cab = '{$rowReciboCaja['id']}' AND estado  = 'S'";
					$rowReciboCajaDetalles = ($legacyQueryResult = mysqli_query($linkbd, $sqlReciboCajaDetalles)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

					$valorTotalRecibo = $rowReciboCajaDetalles[0];

					$sqlComprobanteDet = "SELECT valor FROM tesoindustriaretencione_ppto WHERE idrecibo = '{$rowReciboCaja['id']}' ";
					$rowComprobanteDet = ($legacyQueryResult = mysqli_query($linkbd, $sqlComprobanteDet)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

					$valorBanco = $rowComprobanteDet['valor'];

					$diferencia = $valorTotalCabecera - $valorBanco;

					$estilo = "";

					if (round($diferencia, 2) != 0) {
						$estilo = "background-color: #e6b33d;";
					}

					?>
					<tr class='<?php echo $co ?>' style="text-transform:uppercase; text-align:center; <?php echo $estilo; ?>" ondblclick="direccionaComprobante(<?php echo $rowReciboCaja['id'] ?>);">
						<td style="width: 10%;"> <?php echo $rowReciboCaja['id'] ?> </td>
						<td style="width: 10%;"> <?php echo date('d-m-Y', strtotime($rowReciboCaja['fecha'])) ?> </td>
						<td style="text-align: left;"> <?php echo $descripcionCabecera ?> </td>
						<td style="width: 10%;"> $ <?php echo number_format(round($valorTotalCabecera , 2), 2, ',', '.') ?> </td>
						<td style="width: 10%;"> $ <?php echo number_format(round($valorTotalRecibo , 2), 2, ',', '.') ?> </td>
						<td style="width: 10%;"> $ <?php echo number_format((float) ($valorBanco ?? 0), 2, ',', '.') ?> </td>
						<td style="width: 10%;"> $ <?php echo number_format(round($diferencia, 2), 2, ',', '.') ?> </td>
						<?php
							$id = $rowReciboCaja['id'];
							$fechaR = $rowReciboCaja['fecha'];
							echo <<<HTML
							<td style='text-align:center;' onClick="reflejar('$id', '$fechaR', '$valorTotalCabecera', '$anio')">
								<img src='imagenes/reflejar1.png' style='width:18px' title='Ver'>
							</td>
							HTML;
						?>
					</tr>
					<?php
					$aux = $co;
					$co = $co2;
					$co2 = $aux;
				}
				?>
			</tbody>
		</table>
		<input name="valorReflejar" id="valorReflejar" type="hidden" value="<?php echo $_POST['valorReflejar']; ?>">
		<input name="vigenciaReflejar" id="vigenciaReflejar" type="hidden" value="<?php echo $_POST['vigenciaReflejar']; ?>">
		<input name="fechaReflejar" id="fechaReflejar" type="hidden" value="<?php echo $_POST['fechaReflejar']; ?>">
		<input name="var1" id="var1" type="hidden" value="<?php echo $_POST['var1']; ?>">
		<input type="hidden" name="oculto" id="oculto" value="1" />
		<input type="hidden" name="diferencia" id="diferencia" value="0" />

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
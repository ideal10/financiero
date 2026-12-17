<?php
/**
 * RETIRED: Estado comprobantes > Comparación >
 * Comparar valor CxP contabilidad - CxP tesorería (retenciones) and Comparar
 * valor egreso contabilidad - egreso tesorería (retenciones) now live at
 * contabilidad/herramientas/estado-comprobantes/comparar-retenciones, one
 * screen that takes the CxP or the egreso mode from the treasury parameters
 * (app/Http/Controllers/Contabilidad/Herramientas/EstadoComprobantes/CompararRetencionesContabilidadController.php,
 * Modules\Contabilidad\ComparacionRetenciones), which lists the same rows and
 * exports them to Excel. Only this page, its sibling and the legacy comparison
 * menu (which forwards to the new one) link here, so this page only forwards.
 * The code below is kept only as a record.
 * See docs/es/comparar-retenciones-contabilidad.md.
 */
header('Location: contabilidad/herramientas/estado-comprobantes/comparar-retenciones');
exit;
?>
<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set("America/Bogota");
$_POST['fechaini'] = isset($_POST['fechaini']) && $_POST['fechaini'] != "" ? $_POST['fechaini'] : date("Y") . "/01/01";
$_POST['fechafin'] = isset($_POST['fechafin']) && $_POST['fechafin'] != "" ? $_POST['fechafin'] : date("Y/m/d");
$_POST['oculto2'] = $_GET['oculto2'];
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 - Contabilidad</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="jquery-1.11.0.min.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
	<script>
		$(window).load(function() {
			$('#cargando').hide();
		});

		function crearexcel() {

		}

		function validar() {
			document.getElementById('oculto').value = '3';
			document.form2.submit();
		}

		function direccionaComprobante(idCat, tipo_compro, num_compro) {
			window.open("cont-buscacomprobantes.php?idCat=" + idCat + "&tipo_compro=" + tipo_compro + "&num_compro=" + num_compro);
		}
	</script>

</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'cont']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'cont']); ?>

	<span id="todastablas2"></span>
	<div id="cargando" style=" position:absolute;left: 46%; bottom: 45%">
		<img src="imagenes/loading.gif" style=" width: 80px; height: 80px" />
	</div>
	<table>
		<!-- <tr>
				<td colspan="3" class="cinta">
				<a class="mgbt"><img src="imagenes/add2.png"/></a>
				<a class="mgbt"><img src="imagenes/guardad.png"/></a>
				<a class="mgbt"><img src="imagenes/buscad.png"/></a>
				<a href="#" class="mgbt" onClick="mypop=window.open('cont-principal.php','',''); mypop.focus();"><img src="imagenes/nv.png" title="Nueva ventana"></a>
				<a onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="tooltip bottom mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a">
				<a href="cont-estadoComprobantesComparacion.php" class="mgbt"><img src="imagenes/iratras.png" title="Atr&aacute;s"></a></td>
			</tr> -->
	</table>
	<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
		<div class="d-flex">
		<button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" onclick="window.location.href='cont-comparaegresocxp.php'">
			<span>Nuevo</span>
			<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
				<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z" />
			</svg>
		</button>
		<!-- <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" v-on:Click="guardarCdp">
                <span>Guardar</span>
                <svg xmlns="http://www.w3.org/2000/svg"  viewBox="0 -960 960 960" ><path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"/></svg>
            </button> -->
		<!-- <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="window.location.href='ccp-informeCDP.php'">
                <span>Buscar</span>
                <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg"  viewBox="0 -960 960 960" ><path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"/></svg>
            </button> -->
		<button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" onclick="mypop=window.open('cont-principal.php','',''); mypop.focus();">
			<span>Nueva ventana</span>
			<svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
				<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z" />
			</svg>
		</button>
		<button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" onclick="mypop=window.open('cont-comparaegresocxp.php','','');mypop.focus();">
			<span class="group-hover:text-white">Duplicar pantalla</span>
			<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
				<path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path>
			</svg>
		</button>
		<!-- <button type="button" @click="excel()"
                class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                <span>Exportar Excel</span>
                <svg class="fill-black group-hover:fill-white w-4 h-4" xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 0 384 512">
                    <path
                        d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z">
                    </path>
                </svg>
            </button> -->
		<button type="button" class="btn btn-success d-flex justify-between align-items-center" onclick="window.location.href='cont-estadoComprobantesComparacion.php'">
			<span>Atrás</span>
			<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
				<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z" />
			</svg>
		</button>
	</div>
		<?php getTemplateLegacy('legacyMenuSearch'); ?>
	</div>
	<form name="form2" method="post" action="<?php echo $_SERVER['PHP_SELF']; ?>">
		<input type="hidden" name="nn[]" id="nn[]" value="<?php echo $_POST['nn'] ?>">
		<table width="100%" align="center" class="inicio">
			<tr>
				<td class="titulos" colspan="9">:: Buscar .: Egresos Contabilidad - Egresos Tesoreria - (RETENCIONES)</td>
				<td class="cerrar" style='width:7%' onClick="location.href='presu-principal.php'">Cerrar</td>
				<input type="hidden" name="oculto" id="oculto" value="1">
				<input type="hidden" name="iddeshff" id="iddeshff" value="<?php echo $_POST['iddeshff']; ?>">
			</tr>
			<tr>
				<td class="saludo1" style="width:10%;">Fecha Inicial: </td>
				<td style="width:10%;">
					<input type="text" name="fechaini" value="<?php echo $_POST['fechaini'] ?>" onchange="" maxlength="10" onKeyUp="return tabular(event,this)" id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="YYYY/MM/DD" style="height:30px;text-align:center;width:100%;" onDblClick="displayCalendarFor('fc_1198971545');" class="colordobleclik" readonly />
				</td>
				<td class="saludo1" style="width:10%;">Fecha Final: </td>
				<td style="width:10%;">
					<input type="text" name="fechafin" value="<?php echo $_POST['fechafin'] ?>" onchange="" maxlength="10" onKeyUp="return tabular(event,this)" id="fc_1198971546" onKeyDown="mascara(this,'/',patron,true)" title="YYYY/MM/DD" style="height:30px;text-align:center;width:100%;" onDblClick="displayCalendarFor('fc_1198971546');" class="colordobleclik" readonly />
				</td>
				<td>
					<em class='botonflechaverde' onClick="validar()" style='float:rigth;'>Buscar</em>
				</td>

				<td class="saludo1" style="width:10%;">Convenciones: </td>
				<td>
					<span style="background-color: #f96831; margin: 5px; padding: 5px;">Reversado</span>
					<span style="background-color: #e6b33d; margin: 5px; padding: 5px;">Diferencias</span>
					<span style="background-color: #50c8c6; margin: 5px; padding: 5px;">SSF</span>
					<span style="background-color: #df2a33; margin: 5px; padding: 5px;">Anulado</span>
				</td>

			</tr>
		</table>
		<?php
		$iter = 'saludo1b';
		$iter2 = 'saludo2b';
		$filas = 1;
		if (\App\LegacyNumber::of($_POST['oculto']) == 3) {
			echo "
					<div class='subpanta' style='width:100%; margin-top:0px; overflow-x:hidden;overflow-y:scroll' id='divdet'>
						<table class='inicio' align='center'>
							<tr>
							<td colspan='9' class='titulos'>.: Resultados Busqueda:</td>
									</tr>
							<tr class='titulos ' style='text-align:center;'>
								<td></td>
								<td></td>
								<td></td>
								<td></td>
								<td>Tesoreria</td>
								<td>Contabilidad</td>
								<td>Tesoreria</td>
								<td>Contabilidad</td>
							</tr>
							<tr class='titulos' style='text-align:center;'>
								<td id='col1' style='width:7%;'>Num. Egreso</td>
								<td id='col1' style='width:10%;'>Fecha</td>
								<td id='col1' style='width:10%;'>Medio de pago</td>
								<td id='col2'>Concepto</td>
								<td id='col3' style='width:10%;'>Valor Total</td>
								<td id='col6' style='width:10%;'>Valor Total</td>
								<td id='col3' style='width:10%;'>Retenciones</td>
								<td id='col6' style='width:10%;'>Retenciones</td>
							</tr>
						</table>
					</div>";
			echo "
					<div class='subpantallac5' style='height:52%; width:99.6%; margin-top:0px; overflow-x:hidden' id='divdet'>
						<table class='inicio' align='center' id='valores' >
							<tbody>";
			$queryDate = "";
			if (isset($_POST['fechafin']) and isset($_POST['fechaini'])) {
				if (!empty($_POST['fechaini']) and !empty($_POST['fechafin'])) {
					$fechaInicial = date('Y-m-d', strtotime($_POST['fechaini']));
					$fechaFinal = date('Y-m-d', strtotime($_POST['fechafin']));
					$queryDate = "AND TE.fecha>='" . $fechaInicial . "' AND TE.fecha<='" . $fechaFinal . "'";
				}
			}
			$sqlr = "SELECT TE.id_egreso, TEO.id_orden, TEO.estado, TE.concepto, TE.fecha, TEO.vigencia, TEO.valorretenciones, TE.valortotal, TEO.medio_pago FROM tesoordenpago AS TEO, tesoegresos AS TE WHERE TEO.tipo_mov = '201' AND TEO.id_orden = TE.id_orden $queryDate ";
			$resp = mysqli_query($linkbd, $sqlr);
			$arreglo = [];
			$co = "zebra1";
			$co2 = "zebra2";
			while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
				$estilo = "";
				$stado = "";
				$totdet = 0;
				$sqldet = "SELECT SUM(valor) FROM tesoordenpago_det WHERE id_orden = '$row[1]' AND tipo_mov = '201' and valor > '0'";
				$respdet = mysqli_query($linkbd, $sqldet);
				$rowdet = $respdet instanceof \mysqli_result ? mysqli_fetch_row($respdet) : null;
				$totdet = $rowdet[0];
				$totdec = 0;
				$totcontabilidad = 0;
				$sqlcuenta = "SELECT DISTINCT cuenta_cred FROM tesoordenpago_cuenta WHERE id_orden = '$row[1]'";
				$rescuenta = mysqli_query($linkbd, $sqlcuenta);
				while ($rowcuenta = $rescuenta instanceof \mysqli_result ? mysqli_fetch_row($rescuenta) : null) {
					$sqlcomp1 = "SELECT SUM(valdebito) FROM comprobante_det WHERE tipo_comp = '6' AND numerotipo = '$row[0]' AND cuenta = '$rowcuenta[0]'";
					$rescomp1 = mysqli_query($linkbd, $sqlcomp1);
					$rowcomp1 = $rescomp1 instanceof \mysqli_result ? mysqli_fetch_row($rescomp1) : null;
					$totdec = $totdec + $rowcomp1[0];
				}
				/* $sqlcuenta = "SELECT DISTINCT cuenta_cred FROM tesoordenpago_cuenta WHERE id_orden = '$row[1]'";
							$rescuenta = mysqli_query($linkbd, $sqlcuenta);
							while ($rowcuenta = mysqli_fetch_row($rescuenta)){ */
				$sqlcomp2 = "SELECT SUM(valcredito) FROM comprobante_det WHERE tipo_comp = '6' AND numerotipo = '$row[0]' AND SUBSTRING(cuenta,1,4) = '1110'";
				$rescomp2 = mysqli_query($linkbd, $sqlcomp2);
				$rowcomp2 = $rescomp2 instanceof \mysqli_result ? mysqli_fetch_row($rescomp2) : null;
				$totcontabilidad = round($row[7] - $rowcomp2[0], 2);
				/* } */

				if ($row[1] == 'R') {
					$estilo = 'background-color:#d96831';
					$stado = "color:black";
				} else {
					if ((round($totdet, 2) != round($totdec, 2)) || (round($row[6], 2) != round($totcontabilidad, 2))) {
						if ($row[8] != 1) {
							$estilo = 'background-color:#50c8c6';
						} else {
							$estilo = 'background-color:#e6b33d';
						}
					} else {
						$estilo = "";
					}
				}
				$medio_pago = $row[8] == 1 ? 'CSF' : 'SSF';
				$sqlr1 = "SELECT * FROM tipo_comprobante WHERE codigo=6";
				$res2 = mysqli_query($linkbd, $sqlr1);
				$row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null;
				echo "<tr class='$co' ondblclick='direccionaComprobante($row2[5],$row2[3],$row[0])' style='text-transform:uppercase;cursor: hand; $estilo;' >
									<td style='width:7%;' id='1'>$row[0]</td>
									<td style='width:10%;' id='2'>$row[4]</td>
									<td style='width:10%; text-align:center;' id='2'>$medio_pago</td>
									<td id='2'>$row[3]</td>
									<td style='text-align:right;width:10%;' id='3'>$" . number_format(round($totdet), 2, ',', '.') . "</td>
									<td style='text-align:right;width:10%;' id='3'>$" . number_format(round($totdec), 2, ',', '.') . "</td>
									<td  style='text-align:right;width:10%;' id='6'>$" . number_format(round($row[6]), 2, ',', '.') . "</td>
									<td  style='text-align:right;width:10%;' id='6'>$" . number_format(round($totcontabilidad), 2, ',', '.') . "</td>
								</tr>";
				$aux = $co;
				$co = $co2;
				$co2 = $aux;
			}
			echo "
							</table>
						</tbody>
					</div>";
		}
		?>
	</form>
	<script type="text/javascript">
		jQuery(function($) {
			if (jQuery) {
				$('#valores tbody tr:first-child td').each(function(index, el) {
					if ($(this).attr('id') == '1') {

						$('#col1').css('width', $(this).css('width'));
					}
					if ($(this).attr('id') == '2') {

						$('#col2').css('width', $(this).css('width'));
					}
					if ($(this).attr('id') == '3') {

						$('#col3').css('width', $(this).css('width'));
					}

					if ($(this).attr('id') == '6') {

						$('#col6').css('width', $(this).css('width'));
					}
					if ($(this).attr('id') == '7') {

						$('#col7').css('width', $(this).css('width'));
					}


				});
				$(window).resize(function() {
					location.reload();
				});
			}

		});
	</script>
	</div>
	</div>
</body>

</html>
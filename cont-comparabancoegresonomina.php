<?php
/**
 * RETIRED: Estado comprobantes > Comparación > Comparar valor banco - egreso
 * nómina neto now lives at
 * contabilidad/herramientas/estado-comprobantes/comparar-banco-egreso-nomina
 * (app/Http/Controllers/Contabilidad/Herramientas/EstadoComprobantes/CompararBancoEgresoNominaController.php,
 * Modules\Contabilidad\ComparacionBancoEgresoNomina), which lists the same rows
 * and exports them to Excel. Only this page and the legacy comparison menu
 * (which forwards to the new one) link here, so this page only forwards.
 * The code below is kept only as a record.
 * See docs/es/comparar-banco-egreso-nomina.md.
 */
header('Location: contabilidad/herramientas/estado-comprobantes/comparar-banco-egreso-nomina');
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

		function crearexcel() {}

		function validar() {
			document.getElementById('oculto').value = '3';
			document.form2.submit();
		}

		function direccionaComprobante(idCat, tipo_compro, num_compro) {
			window.open("contabilidad/procesos/comprobantes/buscar/" + idCat + "/" + tipo_compro + "/" + num_compro);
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
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="mypop=window.open('cont-principal.php','',''); mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Duplicar pantalla</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='cont-estadoComprobantesComparacion.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<form name="form2" method="post" action="<?php echo $_SERVER['PHP_SELF']; ?>">
		<input type="hidden" name="nn[]" id="nn[]" value="<?php echo $_POST['nn'] ?>">
		<?php
		$iter = 'saludo1b';
		$iter2 = 'saludo2b';
		$filas = 1;
		?>
		<table width="100%" class="inicio">
			<tr>
				<td class="titulos" colspan="9">:: Buscar .: Compara bancos - neto a pagar </td>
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
			</tr>
		</table>
		<?php
		if (\App\LegacyNumber::of($_POST['oculto']) == 3) {
			echo "
					<div class='subpanta' style='width:100%; margin-top:0px; overflow-x:hidden;overflow-y:scroll' id='divdet'>
						<table class='inicio' align='center'>
							<tr>
								<td colspan='8' class='titulos'>.: Resultados Busqueda:</td>
							</tr>
							<tr class='titulos ' style='text-align:center;'>
								<td ></td>
								<td ></td>
								<td ></td>
								<td ></td>
								<td >Tesoreria</td>
								<td colspan='2' >Contabilidad</td>
							</tr>
							<tr class='titulos' style='text-align:center;'>
								<td id='col1' style='width: 7%'>Id Recaudo</td>
								<td id='col1' style='width: 10%'>Fecha</td>
								<td id='col1' style='width: 10%'>Medio pago</td>
								<td id='col2'>Concepto</td>
								<td id='col3' style='width: 10%'>Valor Total</td>
								<td id='col6' style='width: 10%'>Valor Total</td>
								<td id='col7' style='width: 10%'>Diferencia</td>
							</tr>
						</table>
					</div>";
			echo "
						<div class='subpantallac5' style='height:52%; width:99.6%; margin-top:0px; overflow-x:hidden' id='divdet'>
							<table class='inicio' align='center' id='valores' >
								<tbody>";
			//$sqlr="select T.id_egreso, T.concepto, T.valortotal, C.valorpagar, T.estado, C.id_orden from tesoegresos T, tesoordenpago C where T.id_orden=C.id_orden  order by T.id_egreso";
			$queryDate = "";
			if (isset($_POST['fechafin']) and isset($_POST['fechaini'])) {

				if (!empty($_POST['fechaini']) and !empty($_POST['fechafin'])) {
					$fechaInicial = date('Y-m-d', strtotime($_POST['fechaini']));
					$fechaFinal = date('Y-m-d', strtotime($_POST['fechafin']));
					$queryDate = "T.fecha >= '" . $fechaInicial . "' and T.fecha<='" . $fechaFinal . "'";
				}
			}
			//$sqlr="select T.id_egreso, T.valorpago, T.estado,T.concepto,T.fecha from tesoegresosnomina T where $queryDate ";
			$sqlr = "SELECT T.id_egreso, SUM(TD.valor), T.estado, T.concepto, T.fecha, T.medio_pago FROM tesoegresosnomina AS T INNER JOIN tesoegresosnomina_det AS TD ON TD.id_egreso = T.id_egreso WHERE $queryDate GROUP BY TD.id_egreso ORDER BY T.id_egreso";
			$resp = mysqli_query($linkbd, $sqlr);
			$arreglo = [];
			$co = "zebra1";
			$co2 = "zebra2";
			while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
				$estilo = "";
				$stado = "";
				$sql = "SELECT C.numerotipo, sum(C.valcredito), C.cuenta, C.tipo_comp, CB.estado FROM comprobante_det C, comprobante_cab CB WHERE C.numerotipo='$row[0]' AND C.tipo_comp='17' AND C.numerotipo = CB.numerotipo AND C.tipo_comp = CB.tipo_comp AND LEFT(cuenta,2) = '11'";
				$rs = mysqli_query($linkbd, $sql);
				$rw = $rs instanceof \mysqli_result ? mysqli_fetch_row($rs) : null;
				$dif = round($row[1]) - round($rw[1]);
				if ($row[2] == 'R') {
					$stado = "color:red";
				}
				if ($dif != 0 && $row[2] != 'R') {
					$estilo = 'background-color:yellow';
				}
				if ($rw[4] == 1 && $row[2] == 'R') {
					$estilo = 'background-color:red';
					$stado = "color:black";
				}
				if ($rw[4] == '1') {
					$estadoCont = 'S';
				} else {
					$estadoCont = 'N';
				}
				if ($row[2] != $estadoCont) {
					$estilo = 'background-color:#9F33FF';
				}

				if ($row[5] == "SSF") {
					$estilo = 'background-color:#7DE8B3';
				}
				$sqlr1 = "SELECT * FROM tipo_comprobante WHERE codigo = $rw[3]";
				$res2 = mysqli_query($linkbd, $sqlr1);
				$row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null;
				echo "
							<tr class='$co' ondblclick='direccionaComprobante($row2[5],$row2[3],$rw[0])' style='text-transform:uppercase;cursor: hand; $estilo; $stado' >
								<td style='width:7%;' id='1'>$row[0]</td>
								<td style='width:10%;' id='2'>$row[4]</td>
								<td style='width:10%;' id='2'>$row[5]</td>
								<td id='2'>$row[3]</td>
								<td style='text-align:right;width:10%;' id='3'>$" . number_format(round($row[1]), 2, ',', '.') . "</td>
								<td  style='text-align:right;width:10%;' id='6'>$" . number_format(round($rw[1]), 2, ',', '.') . "</td>
								<td  style='text-align:right;width:10%;' id='7'>$" . number_format((float) ($dif ?? 0), 2, ',', '.') . "</td>
							</tr>";
				$aux = $co;
				$co = $co2;
				$co2 = $aux;
				$filas++;
				$resultadoSuma = 0.0;
			}
			echo "
							</table></tbody>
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
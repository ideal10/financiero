<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";
require "funcionesSP.inc.php";

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

session_start();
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
	<title>:: IDEAL 10 - Contabilidad</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2n.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3n.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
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

		function direccionaComprobante(idCat, tipo_compro, num_compro) {

			window.open("contabilidad/procesos/comprobantes/buscar/" + idCat + "/" + tipo_compro + "/" + num_compro);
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
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="mypop=window.open('cont-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='cont-estadoComprobantesComparacion.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atr&aacute;s</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>

	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;"></IFRAME>
		</div>
	</div>

	<form name="form2" method="post" action="">
		<table class="inicio ancho">
			<tr>
				<td class="titulos" colspan="7">Comparación Liquidación de nomina - contabilidad</td>
				<td class="cerrar" style="width:7%" onClick="location.href='cont-principal.php'">Cerrar</td>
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
				<td class="saludo1" style="width:10%;">Convenciones: </td>
				<td>
					<span style="background-color: #e6b33d; margin: 5px; padding: 5px;">Diferencias</span>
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

		<div class="subpantalla" style="height:69%; width:99.6%; margin-top:0px; overflow-x:hidden">
			<table class='inicio'>
				<tr>
					<td colspan='90' class='titulos'>Resultados Busqueda:</td>
				</tr>
				<tr class='titulos ' style='text-align:center;'>
					<td colspan="4">Tesoreria</td>
					<td colspan="1">Contabilidad</td>
					<td colspan="1">Herramientas</td>
				</tr>
				<tr class="titulos2" style='text-align:center;'>
					<td style="width: 10%;">Id recaudo</td>
					<td style="width: 10%;">Fecha</td>
					<td>Concepto</td>
					<td style="width: 10%;">Valor Ingreso</td>
					<td style="width: 10%;">Valor contabilidad</td>
					<td style="width: 10%;">Diferencia</td>
				</tr>

				<?php
				$co = "zebra1";
				$co2 = "zebra2";
				if (isset($_POST['oculto']) && $_POST['oculto'] == '2') {
					$codigoComprobante = 4; // tipo de comprobante - liquidacion Noomina en contabilidad
					$sqlIdCat = "SELECT id_cat FROM tipo_comprobante WHERE codigo = '$codigoComprobante'";
					$rowIdCat = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlIdCat));

					$fec = explode("/", $_POST['fechaini']);
					$fechaInicial = $fec[2] . '-' . $fec[1] . '-' . $fec[0];

					$fec = explode("/", $_POST['fechafin']);
					$fechaFinal = $fec[2] . '-' . $fec[1] . '-' . $fec[0];

					$sqlReciboCaja = "SELECT nom.id_nom, nom.tipo, nom.cc, apr.fecha, apr.id_aprob, apr.id_solicitud
							FROM humnomina AS nom
							INNER JOIN humnomina_aprobado as apr
							ON nom.id_nom = apr.id_nom
							WHERE apr.estado = 'S' AND apr.fecha BETWEEN '$fechaInicial' AND '$fechaFinal' 
							ORDER BY nom.id_nom ASC";
					$resReciboCaja = mysqli_query($linkbd, $sqlReciboCaja);
					while ($rowReciboCaja = mysqli_fetch_assoc($resReciboCaja)) {

						$valorTotalRecibo = 0;

						$sqlComprobanteCab = "SELECT concepto FROM comprobante_cab WHERE tipo_comp = $codigoComprobante AND numerotipo = $rowReciboCaja[id_nom]";
						$rowComprobanteCab = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlComprobanteCab));

						if ($rowReciboCaja['id_solicitud'] == 0) {
							$sqlReciboCajaDetalles = "SELECT SUM(
										CASE WHEN netopagar != 0 THEN totaldev ELSE 0 END + cajacf + sena + icbf + instecnicos + esap + arp + salud + saludemp + pension + pensionemp + fondosolid + retefte + otrasdeduc
									) AS total_general 
									FROM humnomina_det 
									WHERE id_nom = $rowReciboCaja[id_nom] AND estado != 'N'";
						} else {
							if ($rowReciboCaja['tipo'] == 1) {
								if ($rowReciboCaja['cc'] == "-1") {
									$sqlReciboCajaDetalles = "SELECT SUM(
												CASE WHEN netopagar != 0 THEN totaldev ELSE 0 END + cajacf + sena + icbf + instecnicos + esap + arp + salud + saludemp + pension + pensionemp + fondosolid + retefte + otrasdeduc
											) AS total_general 
											FROM humnomina_det 
											WHERE id_nom = $rowReciboCaja[id_nom] AND estado != 'N'";
								} else {
									$sqlReciboCajaDetalles = "SELECT SUM(
												CASE WHEN netopagar != 0 THEN totaldev ELSE 0 END + salud + pension + fondosolid + retefte + otrasdeduc 
											) AS total_general 
											FROM humnomina_det 
											WHERE id_nom = $rowReciboCaja[id_nom] AND estado != 'N'";
								}
							} else {
								$sqlReciboCajaDetalles = "SELECT SUM(
											CASE WHEN netopagar != 0 THEN totaldev ELSE 0 END + cajacf + sena + icbf + instecnicos + esap + arp + saludemp + pensionemp
										) AS total_general 
										FROM humnomina_det 
										WHERE id_nom = $rowReciboCaja[id_nom] AND estado != 'N'";
							}
						}
						$rowReciboCajaDetalles = mysqli_fetch_row(mysqli_query($linkbd, $sqlReciboCajaDetalles));

						$valorTotalRecibo = $rowReciboCajaDetalles[0];

						$sqlComprobanteDet = "SELECT SUM(valdebito), SUM(valcredito) FROM comprobante_det WHERE tipo_comp = $codigoComprobante AND numerotipo = $rowReciboCaja[id_nom] AND valdebito > 0";
						$rowComprobanteDet = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlComprobanteDet));

						$valorBanco = $rowComprobanteDet['SUM(valdebito)'] - $rowComprobanteDet['SUM(valcredito)'];

						$diferencia = $valorTotalRecibo - $valorBanco;

						$estilo = "";

						/* if ($diferencia <= -100 || $diferencia >= 100) {
									$estilo = "background-color: #FE5050;";
								} */
						if (round($diferencia, 2) != 0) {
							if (str_starts_with($rowComprobanteCab['concepto'], 'ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE')) {
								$estilo = "background-color: #51E5FA;";
							} else {
								$estilo = "background-color: #e6b33d;";
							}
						}
						echo "
								<tr class='$co' style='text-transform:uppercase; text-align:center; $estilo;' ondblclick=\"direccionaComprobante(" . $rowIdCat['id_cat'] . ", $codigoComprobante, " . $rowReciboCaja['id_nom'] . ");\">
									<td> " . $rowReciboCaja['id_nom'] . " (" . $rowReciboCaja['id_aprob'] . ") </td>
									<td> " . date('d-m-Y', strtotime($rowReciboCaja['fecha'])) . " </td>
									<td style='text-align: left;'> " . $rowComprobanteCab['concepto'] . "</td>
									<td> $ " . number_format(round($valorTotalRecibo, 2), 2, ',', '.') . " </td>
									<td> $ " . number_format($valorBanco, 2, ',', '.') . " </td>
									<td> $ " . number_format(round($diferencia, 2), 2, ',', '.') . " </td>
								</tr>";
						$aux = $co;
						$co = $co2;
						$co2 = $aux;
					}
				}
				?>

			</table>
		</div>

		<input type="hidden" name="oculto" id="oculto" value="1" />
		<input type="hidden" name="diferencia" id="diferencia" value="0" />
		<input type="hidden" name="codigoComprobante" id="codigoComprobante" value="0">

	</form>

	<div id="bgventanamodal2">
		<div id="ventanamodal2">
			<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME>
		</div>
	</div>

</body>

</html>
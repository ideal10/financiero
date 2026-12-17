<?php
/**
 * RETIRED: Estado comprobantes > Comparación >
 * Comparar liquidación de nómina - contabilidad 2026 now lives at
 * contabilidad/herramientas/estado-comprobantes/comparar-liquidacion-nomina-2026
 * (app/Http/Controllers/Contabilidad/Herramientas/EstadoComprobantes/CompararNominaContabilidadController.php,
 * App\Accounting\PayrollVoucherComparison), which lists the same rows and
 * exports them to Excel. Only this page and the legacy comparison menus
 * (which forward to the new one) link here, so this page only forwards.
 * The code below is kept only as a record.
 * See docs/es/comparar-nomina-contabilidad.md.
 */
header('Location: contabilidad/herramientas/estado-comprobantes/comparar-liquidacion-nomina-2026');
exit;
?>
<?php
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
	<title>IDEAL 10 - Contabilidad</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2n.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3n.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" />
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

		$scrtop = $_GET['scrtop'];
		if ($scrtop == "") $scrtop = 0;
			echo "
			<script>
				window.onload=function()
				{
					$('#divdet').scrollTop(" . $scrtop . ")
				}
			</script>";
		if (!($_POST['oculto'])) {	
			$_POST['estadot'] = '1';
		}
	?>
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
		<button type="button" onclick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
			<span class="group-hover:text-white">Agenda</span>
			<svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
				<path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z"></path>
			</svg>
		</button>
		<button type="button" onclick="mypop=window.open('cont-principal.php','',''); mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
			<span><?= (!empty($data['botones']['ventana']['nombre']) ? $data['botones']['ventana']['nombre'] : "Nueva ventana") ?></span>
			<svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
				<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
			</svg>
		</button>
		<button type="button" onclick="location.href='cont-estadoComprobantesComparacion.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
			<span><?= (!empty($data['botones']['atras']['nombre']) ? $data['botones']['atras']['nombre'] : "Atrás") ?></span>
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
		<table class="inicio ancho">
			<tr>
				<td class="titulos" colspan="9">Comparación Liquidación de nomina - contabilidad</td>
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

				<td class="tamano01">Estado: </td>
				<td>
					<select name="estadot" onKeyUp="return tabular(event,this)" style="width:90%;">
						<?php
							echo "<option value='1'";
							if ($_POST['estadot'] == '1') {
								echo "SELECTED";
								$grupoSeleccionado = 'grupo4';
							}
							echo ">1 - Todos</option>";

							echo "<option value='2'";
							if ($_POST['estadot'] == '2') {
								echo "SELECTED";
								$grupoSeleccionado = 'grupo3';
							}
							echo ">2 - Con diferencias</option>";
						?>
					</select>	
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

		<table class='tablamv3'>
			<thead>
				<tr class='titulos' style='text-align:center;'>
					<th colspan="4">Tesoreria</th>
					<th colspan="1">Contabilidad</th>
					<th colspan="1">Herramientas</th>
				</tr>
				<tr class="titulos2" style='text-align:center;'>
					<th style="width: 10%;">Id recaudo</th>
					<th style="width: 10%;">Fecha</th>
					<th>Concepto</th>
					<th style="width: 10%;">Valor Ingreso</th>
					<th style="width: 10%;">Valor contabilidad</th>
					<th style="width: 10%;">Diferencia</th>
				</tr>
			</thead>
			<tbody style='height:55vh;'>
				<?php
					$co = "zebra1";
					$co2 = "zebra2";
					if (isset($_POST['oculto']) && $_POST['oculto'] == '2') {
						$codigoComprobante = 4; // tipo de comprobante - liquidacion Noomina en contabilidad
						$sqlIdCat = "SELECT id_cat FROM tipo_comprobante WHERE codigo = '$codigoComprobante'";
						$rowIdCat = ($legacyQueryResult = mysqli_query($linkbd, $sqlIdCat)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

						$fec = explode("/", $_POST['fechaini']);
						$fechaInicial = $fec[2] . '-' . $fec[1] . '-' . $fec[0];

						$fec = explode("/", $_POST['fechafin']);
						$fechaFinal = $fec[2] . '-' . $fec[1] . '-' . $fec[0];

						/* $sqlReciboCaja = "SELECT nom.id_nom, nom.tipo, nom.cc, apr.fecha, apr.id_aprob, apr.id_solicitud, apr.tercero
								FROM humnomina AS nom
								INNER JOIN humnomina_aprobado as apr
								ON nom.id_nom = apr.id_nom
								WHERE apr.estado = 'S' AND apr.fecha BETWEEN '$fechaInicial' AND '$fechaFinal' 
								ORDER BY apr.id_aprob ASC"; */
						$sqlReciboCaja = "SELECT apr.fecha, apr.id_aprob, apr.id_solicitud, apr.tercero, apr.id_nom, hum.tipo, hum.cc
								FROM humnomina_aprobado AS apr
								INNER JOIN humnomina AS hum
								ON hum.id_nom = apr.id_nom
								WHERE apr.estado = 'S' AND apr.fecha BETWEEN '$fechaInicial' AND '$fechaFinal' 
								ORDER BY apr.id_aprob DESC";
						$resReciboCaja = mysqli_query($linkbd, $sqlReciboCaja);
						while ($rowReciboCaja = $resReciboCaja instanceof \mysqli_result ? mysqli_fetch_assoc($resReciboCaja) : null) {

							$valorTotalRecibo = 0;
							if($rowReciboCaja['cc'] == "-2"){
								$v_id = $rowReciboCaja['id_nom'];
							}else{
								$v_id = $rowReciboCaja['id_aprob'];
							}
								

							$sqlComprobanteCab = "SELECT concepto FROM comprobante_cab WHERE tipo_comp = $codigoComprobante AND numerotipo = $v_id";
							$rowComprobanteCab = ($legacyQueryResult = mysqli_query($linkbd, $sqlComprobanteCab)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

							if ($rowReciboCaja['tipo'] == 1) {
								if ($rowReciboCaja['cc'] == "-1" || $rowReciboCaja['cc'] == "-2") {
									$sqlReciboCajaDetalles = "SELECT SUM(
												CASE WHEN netopagar != 0 THEN totaldev ELSE 0 END + salud + pension + fondosolid + retefte + otrasdeduc 
											) AS total_general 
											FROM humnomina_det 
											WHERE id_nom = $rowReciboCaja[id_nom] AND estado != 'N'";
								} else {
									$sqlReciboCajaDetalles = "SELECT SUM(
												CASE WHEN netopagar != 0 THEN totaldev ELSE 0 END + salud + pension + fondosolid + retefte + otrasdeduc 
											) AS total_general 
											FROM humnomina_det 
											WHERE id_nom = $rowReciboCaja[id_nom] AND cedulanit = '$rowReciboCaja[tercero]' AND estado != 'N'";
								}
							} else {
								$sqlReciboCajaDetalles = "SELECT SUM(
											CASE WHEN netopagar != 0 THEN totaldev ELSE 0 END + cajacf + sena + icbf + instecnicos + esap + arp + saludemp + pensionemp
										) AS total_general 
										FROM humnomina_det 
										WHERE id_nom = $rowReciboCaja[id_nom] AND estado != 'N'";
							}

							$rowReciboCajaDetalles = ($legacyQueryResult = mysqli_query($linkbd, $sqlReciboCajaDetalles)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

							$valorTotalRecibo = $rowReciboCajaDetalles[0];

							$sqlComprobanteDet = "SELECT SUM(valdebito), SUM(valcredito) FROM comprobante_det WHERE tipo_comp = $codigoComprobante AND numerotipo = $v_id AND valdebito > 0";
							$rowComprobanteDet = ($legacyQueryResult = mysqli_query($linkbd, $sqlComprobanteDet)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

							$valorBanco = $rowComprobanteDet['SUM(valdebito)'] - $rowComprobanteDet['SUM(valcredito)'];

							$diferencia = $valorTotalRecibo - $valorBanco;

							$estilo = "";

							/* if ($diferencia <= -100 || $diferencia >= 100) {
										$estilo = "background-color: #FE5050;";
									} */
							if (round($diferencia, 2) != 0) {
								if (str_starts_with($rowComprobanteCab['concepto'], 'ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE')) {
									$estilo = "background-color: #7DE8B3;";
								} else {
									$estilo = "background-color: #e6b33d;";
								}
							}
							$nombreTercero = buscatercero($rowReciboCaja['tercero']);
							$mostrarFila = ($_POST['estadot'] == '1') || ($diferencia != 0);
								
							if ($mostrarFila):
								// Preparar datos fuera del heredoc para mayor claridad
								$idNom = "{$rowReciboCaja['id_aprob']} ({$rowReciboCaja['id_nom']})";
								$fecha = date('d-m-Y', strtotime($rowReciboCaja['fecha']));
								$concepto = "{$rowComprobanteCab['concepto']} - $nombreTercero";
								$totalRecibo = "$ " . number_format(round($valorTotalRecibo, 2), 2, ',', '.');
								$banco = "$ " . number_format((float) ($valorBanco ?? 0), 2, ',', '.');
								$diferenciaFormateada = "$ " . number_format(round($diferencia, 2), 2, ',', '.');
								
								echo <<<HTML
								<tr class='$co' style='text-transform:uppercase; text-align:center; $estilo;' ondblclick="direccionaComprobante({$rowIdCat['id_cat']}, $codigoComprobante, {$rowReciboCaja['id_aprob']});">
									<td style='width: 10%;'>$idNom </td>
									<td style='width: 10%;'>$fecha </td>
									<td style='text-align: left;'>$concepto </td>
									<td style='width: 10%;'>$totalRecibo </td>
									<td style='width: 10%;'>$banco </td>
									<td style='width: 10%;'>$diferenciaFormateada </td>
							</tr>
							HTML;
							endif;
							$aux = $co;
							$co = $co2;
							$co2 = $aux;
						}
					}
				?>
			</tbody>
		</table>

		<input type="hidden" name="oculto" id="oculto" value="1" />
		<input type="hidden" name="diferencia" id="diferencia" value="0" />
		<input type="hidden" name="codigoComprobante" id="codigoComprobante" value="0">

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
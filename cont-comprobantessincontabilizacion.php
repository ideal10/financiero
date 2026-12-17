<?php
/**
 * RETIRED: Contabilidad > Herramientas > Estado comprobantes > Estructura >
 * Comprobantes sin contabilización now lives at
 * contabilidad/herramientas/estado-comprobantes/comprobantes-sin-contabilizacion
 * (app/Http/Controllers/Contabilidad/Herramientas/EstadoComprobantes/ComprobantesSinContabilizacionController.php,
 * Modules\Contabilidad\ComprobantesSinContabilizacion), which lists the same rows. Only this page
 * and presu-compsincontabilizacion.php (which fails on PHP 8) post here, so
 * this page only forwards. The code below is kept only as a record. See
 * docs/es/comprobantes-sin-contabilizacion.md.
 */
header('Location: contabilidad/herramientas/estado-comprobantes/comprobantes-sin-contabilizacion');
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
$_POST['fecha'] = isset($_POST['fecha']) && $_POST['fecha'] != "" ? $_POST['fecha'] : "01/01/" . date("Y");
$_POST['fecha2'] = isset($_POST['fecha2']) && $_POST['fecha2'] != "" ? $_POST['fecha2'] : date("d/m/Y");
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

		function reflejar(linkref, consecutivo) {
			if (linkref != '#') {
				window.open("" + linkref + "?consecutivo=" + consecutivo);
			}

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
			<button type="button" onClick="document.form2.submit()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="<?php echo paginasnuevas("cont"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='cont-estadoComprobantesEstructura.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<form name="form2" method="post" action="cont-comprobantessincontabilizacion.php">
		<?php
		if ($_POST['compcero'] == 'S') {
			$chkant = ' checked ';
		}
		?>
		<table align="center" class="inicio">
			<tr>
				<td class="titulos" colspan="9">.: Comprobantes Sin contabilizaci&oacute;n</td>
				<td class="cerrar" style="width:7%;"><a href="cont-principal.php">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:10%;">Mes Inicial:</td>
				<td style="width:10%;">
					<input type="text" name="fecha" value="<?php echo $_POST['fecha'] ?>" onchange="" maxlength="10" onKeyUp="return tabular(event,this)" id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="height:30px;text-align:center;width:100%;" onDblClick="displayCalendarFor('fc_1198971545');" class="colordobleclik" readonly />

				</td>
				<td class="saludo1" style="width:10%;">Mes Final: </td>
				<td style="width:10%;">
					<input type="text" name="fecha2" value="<?php echo $_POST['fecha2'] ?>" onchange="" maxlength="10" onKeyUp="return tabular(event,this)" id="fc_1198971546" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="height:30px;text-align:center;width:100%;" onDblClick="displayCalendarFor('fc_1198971546');" class="colordobleclik" readonly />
				</td>
				<td class="saludo1" style="width:3cm;">Tipo Comprobante:</td>
				<td style="width:15%;">
					<select name="tipocomprobante" onKeyUp='return tabular(event,this)' onChange="validar()" style="width:100%;">
						<option value="">Seleccion Tipo Comprobante</option>
						<?php
						$sqlr = "SELECT * FROM tipo_comprobante WHERE estado='S' ORDER BY nombre";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[3] == $_POST['tipocomprobante']) {
								$_POST['ntipocomp'] = $row[1];
								echo "<option value='$row[3]' SELECTED> $row[1]</option>";
							} else {
								echo "<option value='$row[3]'>$row[3]) $row[1]</option>";
							}
						}
						?>
					</select>
				</td>

				<td>
					<em class='botonflechaverde' onClick="document.form2.submit()" style='float:rigth;'>Buscar</em>
				</td>
				<td class="saludo1" style="width:10%">Comprobantes en cero</td>
				<td>
					<input type="checkbox" name="compcero" id="compcero" value='S' <?php echo $chkant; ?>>
				</td>
			</tr>
		</table>

		<input type="hidden" name="oculto" id="oculto" value="1" />
		<div class="subpantalla" style="height:68%; width:99.6%; overflow-x:hidden;">
			<?php
			$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
			if ($_POST['oculto']) {
				$crit1 = "";

				if ($_POST['tipocomprobante'] != "") {
					$crit1 = "AND cab.tipo_comp='$_POST[tipocomprobante]'";
				}
				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
				$fechaf1 = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha2'], $fecha);
				$fechaf2 = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
				//**** para sacar la consulta del balance se necesitan estos datos ********
				//**** nivel, mes inicial, mes final, cuenta inicial, cuenta final, cc inicial, cc final
				$oculto = $_POST['oculto'];
				$sumad = 0;
				$sumac = 0;
				/*
						$sqlr="
						SELECT
						comprobante_cab.tipo_comp,
						comprobante_cab.numerotipo,
						comprobante_cab.fecha,
						comprobante_cab.concepto,
						comprobante_cab.total_debito,
						comprobante_cab.total_credito
						FROM
						comprobante_cab
						WHERE
						comprobante_cab.fecha BETWEEN '$fechaf1' AND '$fechaf2'
						AND comprobante_cab.estado='1'
						$crit1
						GROUP BY
						comprobante_cab.tipo_comp,
						comprobante_cab.numerotipo
						ORDER BY
						comprobante_cab.tipo_comp,
						comprobante_cab.numerotipo";
						*/

				$crit3 = '';
				if (\App\TenantNetwork::members(['database' => 'u657666394_alcaldiarosa']) !== []) {
					$crit3 = " AND cab.tipo_comp != 5 AND cab.numerotipo != 916";
				}
				if ($_POST['compcero'] == 'S') {
					$sqlr = "SELECT cab.tipo_comp,
							cab.numerotipo,
							cab.fecha,
							cab.concepto,
							cab.total_debito,
							cab.total_credito,
							SUM(det.valcredito),
							SUM(det.valdebito)
							FROM comprobante_cab cab,comprobante_det det WHERE cab.fecha BETWEEN '$fechaf1' AND '$fechaf2' $crit1 AND cab.estado='1' AND det.numerotipo=cab.numerotipo AND det.tipo_comp=cab.tipo_comp  AND (det.valdebito=0 OR det.valdebito='N/A') AND (det.valcredito=0 OR det.valcredito='N/A') AND cab.concepto NOT LIKE 'ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE%' $crit3 ORDER BY cab.tipo_comp,cab.numerotipo";
				} else {
					$sqlr = "SELECT cab.tipo_comp,
							cab.numerotipo,
							cab.fecha,
							cab.concepto,
							cab.total_debito,
							cab.total_credito
							FROM comprobante_cab cab WHERE cab.fecha BETWEEN '$fechaf1' AND '$fechaf2' $crit1 AND cab.estado='1' AND ( NOT EXISTS (SELECT * FROM comprobante_det det WHERE cab.numerotipo=det.numerotipo AND cab.tipo_comp=det.tipo_comp) ) AND cab.concepto NOT LIKE 'ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE%' $crit3 ORDER BY cab.tipo_comp,cab.numerotipo";
				}
				$fechaf = $_POST['fecha'];
				$fechaf2 = $_POST['fecha2'];
				echo "
						<table class='inicio' >
							<tr><td colspan='9' class='titulos'>.: Comprobantes Sin contabilizaci&oacute;n</td></tr>";
				$nc = buscacuenta($_POST['cuenta']);
				echo "
							<tr>
								<td class='titulos2' style='width: 15%;'>TIPO COMPROBANTE</td>
								<td class='titulos2' style='width: 5%;' align='center'>Nom. Tipo</td>
								<td class='titulos2' style='width: 7%;' align='center'>FECHA</td>
								<td class='titulos2'>CONCEPTO</td>
								<td class='titulos2'>DEBITO</td>
								<td class='titulos2'>CREDITO</td>
								<td class='titulos2' style='width: 5%;'>REFLEJAR</td>
							</tr>";
				$co = "zebra1";
				$co2 = "zebra2";
				$res = mysqli_query($linkbd, $sqlr);
				while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
					if ($_POST['compcero'] == 'S') {
						if ($row[6] == '0') {
							$sqlr2 = "SELECT numerotipo,tipo_comp FROM comprobante_det WHERE numerotipo='$row[1]' AND tipo_comp='$row[0]' AND estado='1'";
							//echo "$sqlr2 <br>";
							$r = mysqli_query($linkbd, $sqlr2);
							$rr = $r instanceof \mysqli_result ? mysqli_fetch_row($r) : null;
							//echo $rr[0];
							//if($rr[0]==''){
							// echo "hola";
							$sqlr1 = "SELECT * FROM tipo_comprobante WHERE codigo=$row[0]";
							$res2 = mysqli_query($linkbd, $sqlr1);
							$row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null;
							switch ($row[0]) {
								case '5':
									$linkreflejar = "cont-recibocaja-reflejar.php";
									break;
								case '17':
									$linkreflejar = "cont-pagonominaver-reflejar.php";
									break;
								case '6':
									$linkreflejar = "cont-girarcheques-reflejar.php";
									break;
								case '2':
									$linkreflejar = "cont-recaudos-reflejar.php";
									break;
								case '11':
									$linkreflejar = "cont-egreso-reflejar.php";
									break;
								case '31':
									$linkreflejar = "cont-exentos-reflejar.php";
									break;
								case '26':
									$linkreflejar = "cont-sinrecaudos-reflejar.php";
									break;
								case '4':
									$linkreflejar = "cont-liquidarnomina-regrabar.php";
									break;
								case '20':
									$linkreflejar = "cont-sinsituacion-reflejar.php";
									break;
								case '21':
									$linkreflejar = "cont-buscasinsituacionegreso.php";
									break;
								case '3':
									$linkreflejar = "cont-industriaver-reflejar.php";
									break;
								case '12':
									$linkreflejar = "cont-pagoterceros-reflejar.php";
									break;
								case '14':
									$linkreflejar = "cont-recaudotransferencia-reflejar.php";
									break;
								case '28':
									$linkreflejar = "cont-recaudotransferencialiquidar-reflejar.php";
									break;
								default:
									$linkreflejar = "#";
							}
							echo "
										<tr class='$co' ondblclick='direccionaComprobante($row2[5],$row2[3],$row[1])' style=\"cursor: hand\" onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\"
										onMouseOut=\"this.style.backgroundColor=anterior\" style='text-transform:uppercase'>
											<td style='width: 15%;'>$row2[1]</td>
											<td style='width: 3%;' align='center'>$row[1]</td>
											<td style='width: 6%;' align='center'>$row[2]</td>
											<td >$row[3]</td>
											<td style='width: 10%;' align='right'>$" . number_format(0, 2) . "</td>
											<td style='width: 10%;' align='right'>$" . number_format(0, 2) . "</td>
											<td style='text-align:center;'><img src='imagenes/reflejar1.png' class='icoop' title='Ver' onClick=\"reflejar('$linkreflejar','$row[1]');\"/></td>
										</tr>";
							$aux = $co;
							$co = $co2;
							$co2 = $aux;
						}
					} else {
						$sqlr2 = "SELECT numerotipo,tipo_comp FROM comprobante_det WHERE numerotipo='$row[1]' AND tipo_comp='$row[0]' AND estado='1'";
						//echo "$sqlr2 <br>";
						$r = mysqli_query($linkbd, $sqlr2);
						$rr = $r instanceof \mysqli_result ? mysqli_fetch_row($r) : null;
						//echo $rr[0];
						//if($rr[0]==''){
						// echo "hola";
						$sqlr1 = "SELECT * FROM tipo_comprobante WHERE codigo=$row[0]";
						$res2 = mysqli_query($linkbd, $sqlr1);
						$row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null;
						switch ($row[0]) {
							case '5':
								$linkreflejar = "cont-recibocaja-reflejar.php";
								break;
							case '17':
								$linkreflejar = "cont-pagonominaver-reflejar.php";
								break;
							case '6':
								$linkreflejar = "cont-girarcheques-reflejar.php";
								break;
							case '2':
								$linkreflejar = "cont-recaudos-reflejar.php";
								break;
							case '11':
								$linkreflejar = "cont-egreso-reflejar.php";
								break;
							case '31':
								$linkreflejar = "cont-exentos-reflejar.php";
								break;
							case '26':
								$linkreflejar = "cont-sinrecaudos-reflejar.php";
								break;
							case '4':
								$linkreflejar = "cont-liquidarnomina-regrabar.php";
								break;
							case '20':
								$linkreflejar = "cont-sinsituacion-reflejar.php";
								break;
							case '21':
								$linkreflejar = "cont-buscasinsituacionegreso.php";
								break;
							case '3':
								$linkreflejar = "cont-industriaver-reflejar.php";
								break;
							case '12':
								$linkreflejar = "cont-pagoterceros-reflejar.php";
								break;
							case '14':
								$linkreflejar = "cont-recaudotransferencia-reflejar.php";
								break;
							case '28':
								$linkreflejar = "cont-recaudotransferencialiquidar-reflejar.php";
								break;
							default:
								$linkreflejar = "#";
						}
						echo "
									<tr class='$co' ondblclick='direccionaComprobante($row2[5],$row2[3],$row[1])' style=\"cursor: hand\" onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\"
									onMouseOut=\"this.style.backgroundColor=anterior\" style='text-transform:uppercase'>
										<td style='width: 15%;'>$row2[1]</td>
										<td style='width: 3%;' align='center'>$row[1]</td>
										<td style='width: 6%;' align='center'>$row[2]</td>
										<td >$row[3]</td>
										<td style='width: 10%;' align='right'>$" . number_format(0, 2) . "</td>
										<td style='width: 10%;' align='right'>$" . number_format(0, 2) . "</td>
										<td style='text-align:center;'><img src='imagenes/reflejar1.png' class='icoop' title='Ver' onClick=\"reflejar('$linkreflejar','$row[1]');\"/></td>
									</tr>";
						$aux = $co;
						$co = $co2;
						$co2 = $aux;
					}
					//}
				}
				echo "
							<tr>
								<td class='titulos2' colspan='4' align='center'>TOTAL</td>
								<td class='titulos2' align='right'>$" . number_format(0, 2) . "</td>
								<td class='titulos2' align='right'>$" . number_format(0, 2) . "</td>
							</tr>";
				echo "
						</table>";
			}
			?>
		</div>
	</form>
	</div>
	</div>
</body>

</html>
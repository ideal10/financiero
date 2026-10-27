<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

session_start();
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
	<title>:: IDEAL 10 - Contabilidad</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="jquery-1.11.0.min.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
	<script>
		$(window).load(function() {
			$('#cargando').hide();
		});

		function buscar() {
			document.form2.oculto.value = 2;
			document.form2.action = "cont-companulados.php";
			document.form2.submit();
		}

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
			<button type="button" onClick="<?php echo paginasnuevas("cont"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='cont-estadoComprobantesEstructura.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atras</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>

	<form name="form2" method="post" action="cont-companulados.php">
		<table align="center" class="inicio">
			<tr>
				<td class="titulos" colspan="8">.: Comprobantes Anulados</td>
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
				<td style="width:25%;">
					<select name="tipocomprobante" onKeyUp='return tabular(event,this)' onChange="validar()" style="width:100%;">
						<option value="">Seleccion Tipo Comprobante</option>
						<?php
						$sqlr = "SELECT * FROM tipo_comprobante WHERE estado='S' ORDER BY nombre";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = mysqli_fetch_row($resp)) {
							if ($row[3] == $_POST['tipocomprobante']) {
								$_POST['ntipocomp'] = $row[1];
								echo "<option value='$row[3]' SELECTED>$row[1]</option>";
							} else {
								echo "<option value='$row[3]'>$row[1]</option>";
							}
						}
						?>
					</select>
				</td>
				<input type="hidden" value="0" name="oculto">
				<td>
					<em class='botonflechaverde' onClick="buscar()" style='float:rigth;'>Buscar</em>
				</td>
			</tr>
		</table>
		<?php
		if ($_POST['oculto'] == '2') {
		?>
			<div class="subpantalla" style="height:64%; width:99.6%; overflow-x:hidden;">
				<table class='inicio'>
					<tr>
						<td colspan='9' class='titulos'>.: Comprobantes Anulados</td>
					</tr>
					<tr>
						<td class='titulos2'>TIPO COMPROBANTE</td>
						<td class='titulos2'>COMPROBANTE</td>
						<td class='titulos2' style='width: 7%;'>FECHA</td>
						<td class='titulos2'>CUENTA</td>
						<td class='titulos2'>TERCERO</td>
						<td class='titulos2'>CONCEPTO</td>
						<td class='titulos2'>DEBITO</td>
						<td class='titulos2'>CREDITO</td>
						<td class='titulos2' style='width: 5%;'>REFLEJAR</td>
					</tr>
					<?php
					$script1 = '';
					if ($_POST['tipocomprobante'] != '') {
						$script1 = "AND comprobante_det.tipo_comp='$_POST[tipocomprobante]'";
					}

					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
					$fechaf1 = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha2'], $fecha);
					$fechaf2 = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];

					$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
					$sqlr = "SELECT * FROM comprobante_det, comprobante_cab
							WHERE (comprobante_cab.estado='0' OR comprobante_det.estado='0')
							AND comprobante_det.numerotipo=comprobante_cab.numerotipo
							AND comprobante_det.tipo_comp=comprobante_cab.tipo_comp
							AND comprobante_cab.fecha BETWEEN '$fechaf1' AND '$fechaf2' $script1 group by comprobante_cab.numerotipo,comprobante_cab.tipo_comp";
					//echo $sqlr;
					$res = mysqli_query($linkbd, $sqlr);
					$co = "zebra1";
					$co2 = "zebra2";
					$sumad = 0;
					$sumac = 0;
					while ($row = mysqli_fetch_row($res)) {
						$sqlr2 = "SELECT * FROM tipo_comprobante WHERE estado='S' AND codigo='$row[11]'";
						//echo $sqlr2.'<br>';
						$resp2 = mysqli_query($linkbd, $sqlr2);
						$row2 = mysqli_fetch_row($resp2);
						switch ($row[11]) {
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
							case '15':
								$linkreflejar = "cont-pagotercerosvigant-reflejar.php";
								break;
							default:
								$linkreflejar = "#";
						}
						echo "<tr class='$co' ondblclick='direccionaComprobante($row2[5],$row2[3],$row[12])' style=\"cursor: hand\" onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#40b3ff';\"
									onMouseOut=\"this.style.backgroundColor=anterior\" style='text-transform:uppercase'>
									<td>$row2[1]</td>
									<td align='center'>$row[12]</td>
									<td align='center'>$row[16]</td>
									<td>$row[2]</td>
									<td>" . buscatercero($row[3]) . "</td>
									<td>$row[5]</td>
									<td align='right'>$" . number_format($row[7], 2) . "</td>
									<td align='right'>$" . number_format($row[8], 2) . "</td>
									<td style='text-align:center;'><img src='imagenes/reflejar1.png' class='icoop' title='Ver' onClick=\"reflejar('$linkreflejar','$row[12]');\"/></td>
								</tr>";
						$aux = $co;
						$co = $co2;
						$co2 = $aux;
						$sumad += $row[7];
						$sumac += $row[8];
					}

					echo "<tr>
						<td class='titulos2' align='center' colspan='6' >TOTAL</td>
						<td class='titulos2' align='right'>$" . number_format($sumad, 2) . "</td>
						<td class='titulos2' align='right'>$" . number_format($sumac, 2) . "</td>
						</tr>";
					?>

				</table>
			</div>
		<?php
		}
		?>
	</form>
</body>

</html>
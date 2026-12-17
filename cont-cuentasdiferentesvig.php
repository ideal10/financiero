<?php
/**
 * RETIRED: Contabilidad > Herramientas > Estado comprobantes > Estructura >
 * Cuentas no auxiliares now lives at
 * contabilidad/herramientas/estado-comprobantes/cuentas-no-auxiliares
 * (app/Http/Controllers/Contabilidad/Herramientas/EstadoComprobantes/CuentasNoAuxiliaresController.php,
 * Modules\Contabilidad\IntegridadComprobantes), which lists the same rows. No
 * screen links here with parameters, so this page only forwards. The code
 * below is kept only as a record. See docs/es/chequeos-comprobantes.md.
 */
header('Location: contabilidad/herramientas/estado-comprobantes/cuentas-no-auxiliares');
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
	<form name="form2" method="post" action="cont-cuentasdiferentesvig.php">
		<table align="center" class="inicio">
			<tr>
				<td class="titulos" colspan="8">.: Comprobantes con cuentas no auxiliares</td>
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
				<!-- <td  class="saludo1" style="width:3cm;">Buscar Cuentas:</td>
          			<td style="width:25%;">
                    	<input class="defaultcheckbox" type="radio" name="numdigitos" value="8"> 8 Digitos
						<input class="defaultcheckbox" type="radio" name="numdigitos" value="9"> 9 Digitos
                 	</td> -->
				<td>
					<em class='botonflechaverde' onClick="document.form2.submit()" style='float:rigth;'>Buscar</em>
				</td>
			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="1" />
		<div class="subpantalla" style="height:62%; width:99.6%; overflow-x:hidden;">
			<?php
			$sqlrDigitos = "SELECT SUM(digitos) FROM nivelesctas ";
			$resDigitos = mysqli_query($linkbd, $sqlrDigitos);
			$rowDigitos = $resDigitos instanceof \mysqli_result ? mysqli_fetch_row($resDigitos) : null;
			$numdigitos = $rowDigitos[0];
			$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
			if ($_POST['oculto']) {
				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
				$fechaf1 = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha2'], $fecha);
				$fechaf2 = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
				//**** para sacar la consulta del balance se necesitan estos datos ********
				//**** nivel, mes inicial, mes final, cuenta inicial, cuenta final, cc inicial, cc final
				$oculto = $_POST['oculto'];
				$sumad = 0;
				$sumac = 0;
				$sqlr = "SELECT DISTINCT comprobante_det.id_comp,comprobante_cab.tipo_comp, comprobante_cab.numerotipo, comprobante_cab.fecha, comprobante_det.cuenta, sum(comprobante_det.valdebito), sum(comprobante_det.valcredito) FROM comprobante_cab,comprobante_det WHERE comprobante_cab.fecha BETWEEN '$fechaf1' AND '$fechaf2' AND comprobante_det.tipo_comp=comprobante_cab.tipo_comp AND comprobante_det.numerotipo=comprobante_cab.numerotipo AND length(comprobante_det.cuenta) != $numdigitos AND comprobante_cab.estado='1' and comprobante_det.tipo_comp!='101' GROUP BY comprobante_det.id_comp,comprobante_cab.tipo_comp, comprobante_cab.numerotipo ORDER BY comprobante_cab.tipo_comp, comprobante_cab.numerotipo";
				$fechaf = $_POST['fecha'];
				$fechaf2 = $_POST['fecha2'];
				echo "<table class='inicio' >
							<tr><td colspan='9' class='titulos'>COMPROBANTES DE OTRA VIGENCIA</td></tr>";
				$nc = buscacuenta($_POST['cuenta']);
				echo "<tr>
								<td class='titulos2'>TIPO COMPROBANTE</td>
								<td class='titulos2' style='width: 10%;'>COMPROBANTE</td>
								<td class='titulos2' style='width: 10%;'>FECHA</td>
								<td class='titulos2' style='width: 10%;'>CUENTA</td>
								<td class='titulos2' style='width: 10%;'>DEBITO</td>
								<td class='titulos2' style='width: 10%;'>CREDITO</td>
								<td class='titulos2' style='width: 10%;'>REFLEJAR</td>
							</tr>";
				$res = mysqli_query($linkbd, $sqlr);
				$co = "zebra1";
				$co2 = "zebra2";
				while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
					$sqlr = "SELECT * FROM tipo_comprobante WHERE codigo=$row[1]";
					$res2 = mysqli_query($linkbd, $sqlr);
					$row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null;
					switch ($row[1]) {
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
					echo "
								<tr class='$co' ondblclick='direccionaComprobante($row2[5],$row2[3],$row[2])' style=\"cursor: hand\" onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\"
onMouseOut=\"this.style.backgroundColor=anterior\" style='text-transform:uppercase;'>
									<td>$row2[1]</td>
									<td align='center'>$row[2]</td>
									<td>$row[3]</td>
									<td>$row[4]</td>
									<td  align='right'>$" . number_format((float) ($row[5] ?? 0), 2) . "</td>
									<td  align='right'>$" . number_format((float) ($row[6] ?? 0), 2) . "</td>
									<td style='text-align:center;'><img src='imagenes/reflejar1.png' class='icoop' title='Ver' onClick=\"reflejar('$linkreflejar','$row[2]');\"/></td>
								</tr>";
					$sumad += $row[5];
					$sumac += $row[6];
					$aux = $co;
					$co = $co2;
					$co2 = $aux;
				}
				echo "<tr>
						<td class='titulos2' align='center' colspan='4' >TOTAL</td>
						<td class='titulos2' align='right'>$" . number_format((float) ($sumad ?? 0), 2) . "</td>
						<td class='titulos2' align='right'>$" . number_format((float) ($sumac ?? 0), 2) . "</td>
						</tr>";
			}
			?>
		</div>
	</form>
	</div>
	</div>
</body>

</html>
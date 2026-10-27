<?php //V 1001 20/12/16 Modificado implementacion de Reversion
?>
<?php //V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
session_start();
$linkbd = conectar_bd();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>:: Spid - Presupuesto</title>
	<link href="css/css2.css" rel="stylesheet" type="text/css" />
	<link href="css/css3.css" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>

	<?php titlepag(); ?>

</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("presu");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("presu"); ?></tr>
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
			<button type="button" onClick="document.form2.submit();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('presu-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='presu-estadocomprobantes.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atr&aacute;s</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>

	<form name="form2" method="post" action="presu-cdprplibres.php">
		<table align="center" class="inicio">
			<tr>
				<td class="titulos" colspan="8">.: Comprobantes Libres</td>
				<td class="cerrar" style="width:7%;"><a href="presu-principal.php">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:3cm;">Tipo Comprobante:</td>
				<td style="width:25%;">
					<select name="tipocomprobante" onKeyUp='return tabular(event,this)' onChange="validar()" style="width:100%;">
						<option value="" <?php if ($_POST['tipocomprobante'] == '') {
												echo "selected";
											} ?>> Seleccion Tipo Comprobante</option>
						<option value="6" <?php if ($_POST['tipocomprobante'] == '6') {
												echo "selected";
											} ?>> Disponibilidad</option>
						<option value="7" <?php if ($_POST['tipocomprobante'] == '7') {
												echo "selected";
											} ?>> Registro</option>
					</select>
				</td>
				<td>&nbsp;<input type="button" name="generar" value="Generar" onClick="document.form2.submit()"></td>
			</tr>
		</table>

		<input type="hidden" name="oculto" id="oculto" value="1" />
		<div class="subpantalla" style="height:68%; width:99.6%; overflow-x:hidden;">
			<?php
			$co = "zebra1";
			$co2 = "zebra2";
			$sqlr = "select d.numerotipo, sum(d.valdebito), sum(d.valcredito) from pptocomprobante_det d, pptocomprobante_cab c where d.tipo_comp=c.tipo_comp and d.tipo_comp=$_POST[tipocomprobante] and d.numerotipo=c.numerotipo and d.tipomovimiento='201' and d.estado=c.estado and d.estado=1 group by numerotipo";
			$res = mysql_query($sqlr, $linkbd);
			// echo $sqlr;
			echo "<table class='inicio'>
							<tr >
								<td class='titulos2'>Consecutivo</td>
								<td class='titulos2'>Debito</td>
								<td class='titulos2'>Credito</td>
								<td class='titulos2'>Tipo de Reversion</td>
							</tr>";
			while ($row = mysql_fetch_row($res)) {
				if (($row[1] - $row[2]) > 0) {
					if ($row[2] == 0) {
						$reversion = "REVERSION TOTAL";
					} else {
						$reversion = "REVERSION PARCIAL";
					}
					echo "
								<tr class='$co'>
									<td>$row[0]</td>
									<td>$row[1]</td>
									<td>$row[2]</td>
									<td>$reversion</td>
								</tr>";
					$aux = $co;
					$co = $co2;
					$co2 = $aux;
				}
			}
			echo "</table>";
			?>
		</div>
	</form>
</body>

</html>
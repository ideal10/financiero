<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=iso-8859-1");
require "comun.inc";
require "funciones.inc";
require "conversor.php";
require "validaciones.inc";
session_start();
$linkbd = conectar_v7();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
error_reporting(E_ALL);
ini_set('display_errors', '1');
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-type" content="text/html; charset=iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>:: SPID - Servicios P&uacute;blicos</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function fbuscar() {
			document.getElementById('oculto').value = '3';
			document.form2.submit();
		}

		function fimprimir() {
			document.form2.action = "serv-reporteindirecciclopdf.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function retornomenu() {
			location.href = "serv-menureportes.php";
		}

		function validar() {
			document.form2.submit();
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("serv");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("serv"); ?></tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" onClick="location.href='serv-reporteindirecaudociclo.php'" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('serv-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="fimprimir()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
			<button type="button" onClick="retornomenu()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atras</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<form name="form2" method="post" action="">
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="11">Reporte General Recaudados</td>
				<td class="cerrar" style='width:7%'><a onClick="location.href='serv-principal.php'">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:3.5cm;">Ciclo:</td>
				<td style="width:7%">
					<select name="numciclo" id="numciclo" onChange="validar()">
						<option value="">Sel..</option>
						<?php
						$sqlr = "SELECT * FROM servliquidaciones_gen ORDER BY id_cab DESC";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = mysqli_fetch_row($resp)) {
							if ($row[0] == $_POST['numciclo']) {
								echo "<option value='$row[0]' SELECTED>$row[0]</option>";
								$_POST['vigencia'] = $row[1];
								$_POST['mesini'] = mesletras($row[2]);
								$_POST['mesfin'] = mesletras($row[3]);
								$_POST['fecha'] = date('d-m-Y', strtotime($row[4]));
								$_POST['numeini'] = $row[8];
								$_POST['numefin'] = $row[9];
							} else {
								echo "<option value='$row[0]'>$row[0]</option>";
							}
						}
						?>
					</select>
				</td>
				<td class="saludo1" style="width:2cm;">fecha:</td>
				<td style="width:8%"><input type="text" name="fecha" id="fecha" value="<?php echo @$_POST['fecha']; ?>" style="width:100%" readonly /></td>
				<td class="saludo1" style="width:2cm;">vigencia:</td>
				<td style="width:8%"><input type="text" name="vigencia" id="vigencia" value="<?php echo @$_POST['vigencia']; ?>" style="width:100%" readonly /></td>
				<td class="saludo1" style="width:2.5cm;">Mes Inicial:</td>
				<td style="width:12%"><input type="text" name="mesini" id="mesini" value="<?php echo @$_POST['mesini']; ?>" style="width:100%" readonly /></td>
				<td class="saludo1" style="width:2.5cm;">Mes final:</td>
				<td style="width:12%"><input type="text" name="mesfin" id="mesfin" value="<?php echo @$_POST['mesfin']; ?>" style="width:100%" readonly /></td>
				<td></td>
			</tr>
			<tr>
				<td class="saludo1">Centro de Costos:</td>
				<td colspan="3">
					<select name="cdc" id="cdc" style="width:100%">
						<option value="">Todos</option>
						<?php
						$sqlr = "SELECT * FROM servservicios";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = mysqli_fetch_row($resp)) {
							if ($row[0] == $_POST['cdc']) {
								echo "<option value='$row[0]' SELECTED>$row[1]</option>";
							} else {
								echo "<option value='$row[0]'>$row[1]</option>";
							}
						}
						?>
					</select>
				</td>
				<td>&nbsp;<input type="button" name="buscar" id="bbuscar" value="  BUSCAR  " onClick="fbuscar();" /> </td>
			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="1" />
		<input type="hidden" name="tirespuesta" id="tirespuesta" value="<?php echo @$_POST['tirespuesta'] ?>" />
		<input type="hidden" name="numeini" id="numeini" value="<?php echo @$_POST['numeini'] ?>" />
		<input type="hidden" name="numefin" id="numefin" value="<?php echo @$_POST['numefin'] ?>" />
		<div class="subpantalla" style="height:68.5%; width:99.6%; overflow-x:hidden;">
			<?php
			if (@$_POST['oculto'] == "3") {
				$crips01 = "";
				if (@$_POST['cdc'] != "") {
					$crips01 = "AND T2.ingreso='" . $_POST['cdc'] . "'";
				}
				$sqlr = "SELECT MONTH(T1.fecha),T2.ingreso, T2.valor,YEAR(T1.fecha),T1.id_recaudo,T1.id_recibos FROM servreciboscaja T1, servreciboscaja_det T2 WHERE T1.id_recibos=T2.id_recibos AND T1.estado='S' AND (T1.tipo='4' OR T1.tipo='5') AND T1.id_recaudo BETWEEN $_POST[numeini] AND $_POST[numefin] $crips01 ORDER BY T1.id_recaudo,T1.id_recibos,T2.ingreso, CAST(MONTH(T1.fecha) as UNSIGNED)";
				$resp = mysqli_query($linkbd, $sqlr);
				$row = mysqli_num_rows($resp);
				echo "
						<table class='inicio' align='center' width='99%'>
							<tr><td colspan='8' class='titulos'>.: Resultados Busqueda:</td></tr>
							<tr><td colspan='8'>Facturaci&oacute;n Encontrados: </td></tr>
							<tr>
								<td class='titulos2' width='8%'>VIGENCIA</td>
								<td class='titulos2' width='10%'>MES</td>
								<td class='titulos2' width='8%'>FACTURA</td>
								<td class='titulos2' width='8%'>RECAUDO</td>
								<td class='titulos2' width='25%'>SERVICIO</td>
								<td class='titulos2' width='14%'>VALOR FACTURA</td>
								<td class='titulos2' width='14%'>VALOR RECAUDADO</td>
								<td class='titulos2'></td>
							</tr>";
				$iter = 'saludo1a';
				$iter2 = 'saludo2';
				$totalrec = 0;
				$totalfac = 0;
				$auxam = 0;
				$ti01 = 0;
				$ti02 = "";
				$ti03 = "";
				while ($row = mysqli_fetch_row($resp)) {
					$sqlrsv = "SELECT nombre FROM servservicios WHERE codigo='$row[1]'";
					$rowsv = mysqli_fetch_row(mysqli_query($linkbd, $sqlrsv));
					$sqlrvf = "SELECT valorliquidacion FROM servliquidaciones_det WHERE id_liquidacion='$row[4]' AND servicio='$row[1]'";
					$rowvf = mysqli_fetch_row(mysqli_query($linkbd, $sqlrvf));
					if ($ti01 == 0) {
						$ti01 = 1;
						$ti02 = $row[4];
						$ti03 = $row[5];
						$totalfac += $rowvf[0];
					} else if ($ti02 == $row[4]) {
						if ($ti03 == $row[5]) {
							$auxam = 0;
							$totalfac += $rowvf[0];
						} else {
							$auxam = 1;
						}
					} else {
						$totalfac += $rowvf[0];
						$ti02 = $row[4];
						$ti03 = $row[5];
						$auxam = 0;
						$aux = $iter;
						$iter = $iter2;
						$iter2 = $aux;
					}
					$totalrec += $row[2];
					echo "
							<input type='hidden' name='nmvigencia[]' value='$row[3]'/>
							<input type='hidden' name='nmes[]' value='" . mesletras($row[0]) . "'/>
							<input type='hidden' name='nfactuta[]' value='" . $row[4] . "'/>
							<input type='hidden' name='nfrecaudo[]' value='" . $row[5] . "'/>
							<input type='hidden' name='nservicio[]' value='" . $rowsv[0] . "'/>
							<input type='hidden' name='nvalorfa[]' value='" . number_format($rowvf[0], 0, ',', '.') . "'/>
							<input type='hidden' name='nvalorre[]' value='" . number_format($row[2], 0, ',', '.') . "'/>";
					if ($auxam == 0) {
						echo "<tr class='$iter' style='text-transform:uppercase;'>";
					} else {
						echo "<tr class='$iter' style='text-transform:uppercase;background-color:yellow;'>";
					}
					echo "
								<td>" . $row[3] . "</td>
								<td>" . mesletras($row[0]) . "</td>
								<td>" . $row[4] . "</td>
								<td>" . $row[5] . "</td>
								<td>$rowsv[0]</td>
								<td style='text-align:right;'>$ " . number_format($rowvf[0], 0, ',', '.') . "</td>
								<td style='text-align:right;'>$ " . number_format($row[2], 0, ',', '.') . "</td>
								<td></td>
							</tr>";
				}
				echo "
							<tr class='titulos2'>
								<td style='text-align:right;' colspan='6'>Total:</td>
								<td style='text-align:right;'>$ " . number_format($totalrec, 0, ',', '.') . "</td>
								<td></td>
							</tr>
							</table>";
				$_POST['valtotal'] = $totalrec;
			}
			?>
			<input type="hidden" name="valtotal" id="valtotal" value="<?php echo @$_POST['valtotal'] ?>" />
		</div>
	</form>
</body>

</html>
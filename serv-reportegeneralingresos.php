<?php
require "comun.inc";
require "funciones.inc";
require "conversor.php";
require "validaciones.inc";
session_start();
$linkbd = conectar_bd();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
header("Content-Type: text/html;charset=iso-8859-1");
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-type" content="text/html; charset=iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>:: SPID - Servicios P&uacute;blicos</title>
	<link href="css/css2.css" rel="stylesheet" type="text/css" />
	<link href="css/css3.css" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function fbuscar() {
			document.getElementById('oculto').value = '3';
			document.form2.submit();
		}

		function fimprimir() {
			document.form2.action = "serv-reportegeneralingrpdf.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function retornomenu() {
			location.href = "serv-menureportes.php";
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
			<button type="button" onClick="location.href='serv-reportegeneralfacrec.php'" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
				<span>Atrás</span>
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
				<td class="titulos" colspan="9">Reporte General Ingresos</td>
				<td class="cerrar" style='width:7%'><a onClick="location.href='cont-principal.php'">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:2cm;">vigencia:</td>
				<td style="width:8%">
					<select name="vigencia" id="vigencia" onChange="document.form2.submit();" style="width:100%">
						<option value="">....</option>
						<?php
						$sqlr = "SELECT DISTINCT vigencia FROM servfacturas ORDER BY vigencia DESC";
						$resp = mysql_query($sqlr, $linkbd);
						while ($row = mysql_fetch_row($resp)) {
							if ("$row[0]" == $_POST['vigencia']) {
								echo "<option value='$row[0]' SELECTED>$row[0]</option>";
							} else {
								echo "<option value='$row[0]'>$row[0]</option>";
							}
						}
						?>
					</select>
				</td>
				<td class="saludo1" style="width:2.5cm;">Mes Inicial:</td>
				<td style="width:12%">
					<select name="mesini" id="mesini" onChange="document.form2.submit();" style="width:100%">
						<option value="">....</option>
						<?php
						for ($i = 1; $i <= 12; $i++) {
							if ("$i" == $_POST['mesini']) {
								echo "<option value='$i' SELECTED>" . mesletras($i) . "</option>";
							} else {
								echo "<option value='$i'>" . mesletras($i) . "</option>";
							}
						}
						?>
					</select>
				</td>
				<td class="saludo1" style="width:2.5cm;">Mes final:</td>
				<td style="width:12%">
					<select name="mesfin" id="mesfin" style="width:100%">
						<option value="">....</option>
						<?php
						$sy = $_POST['mesini'];
						if ($sy == "") {
							$sy = 1;
						}
						for ($i = $sy; $i <= 12; $i++) {
							if ("$i" == $_POST['mesfin']) {
								echo "<option value='$i' SELECTED>" . mesletras($i) . "</option>";
							} else {
								echo "<option value='$i'>" . mesletras($i) . "</option>";
							}
						}
						?>
					</select>
				</td>
				<td class="saludo1" style="width:3.5cm;">Centro de Costos:</td>
				<td style="width:12%">
					<select name="cdc" id="cdc" style="width:100%">
						<option value="">Todos</option>
						<?php
						$sqlr = "SELECT * FROM servservicios";
						$resp = mysql_query($sqlr, $linkbd);
						while ($row = mysql_fetch_row($resp)) {
							if ("$row[0]" == $_POST['cdc']) {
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
		<input type="hidden" name="tirespuesta" id="tirespuesta" value="<?php echo $_POST['tirespuesta'] ?>">
		<div class="subpantalla" style="height:68.5%; width:99.6%; overflow-x:hidden;">
			<?php
			if ($_POST['oculto'] == "3") {
				$crips01 = "";
				if ($_POST['cdc'] != "") {
					$crips01 = "AND T2.servicio='$_POST[cdc]'";
				}
				$sqlr = "SELECT T1.mes,T2.servicio,T1.fecha,T1.mesfin,SUM(T2.subsidio) FROM servliquidaciones T1, servliquidaciones_det T2 WHERE  T1.id_liquidacion=T2.id_liquidacion AND T1.vigencia='$_POST[vigencia]' AND (CAST(T1.mes as UNSIGNED) BETWEEN $_POST[mesini] AND $_POST[mesfin]) $crips01 GROUP BY T1.mes,T2.servicio ORDER BY CAST(T1.mes as UNSIGNED)";
				$resp = mysql_query($sqlr, $linkbd);
				$row = mysql_num_rows($resp);
				$totalfac1 = 0;
				while ($row = mysql_fetch_row($resp)) {
					$totalfac1 += round($row[4], 0, \RoundingMode::HalfAwayFromZero);
					$vsubsi[(int)$row[1]][(int)$row[0]] = round($row[4], 0, \RoundingMode::HalfAwayFromZero);
				}
				$crips01 = "";
				if ($_POST['cdc'] != "") {
					$crips01 = "AND T2.ingreso='$_POST[cdc]'";
				}
				$sqlr = "SELECT MONTH(T1.fecha),T2.ingreso, SUM(T2.valor) FROM servreciboscaja T1, servreciboscaja_det T2 WHERE T1.id_recibos=T2.id_recibos AND T1.estado != 'N' AND (T1.tipo='4' OR T1.tipo='5') AND YEAR(T1.fecha)='$_POST[vigencia]' AND (CAST(MONTH(T1.fecha) as UNSIGNED) BETWEEN $_POST[mesini] AND $_POST[mesfin]) $crips01 GROUP BY MONTH(T1.fecha),T2.ingreso ORDER BY CAST(MONTH(T1.fecha) as UNSIGNED)";
				$resp = mysql_query($sqlr, $linkbd);
				$row = mysql_num_rows($resp);
				$totalrec = 0;
				while ($row = mysql_fetch_row($resp)) {
					$totalrec += $row[2];
					$vrecau[(int)$row[1]][(int)$row[0]] = $row[2];
				}
				$totalingreso = $totalfac1 + $totalrec;
				echo "
						<table class='inicio' align='center' width='99%'>
							<tr><td colspan='8' class='titulos'>.: Resultados Busqueda:</td></tr>
							<tr><td colspan='8'>Terceros Encontrados: </td></tr>
							<tr>
								<td class='titulos2' width='8%'>VIGENCIA</td>
								<td class='titulos2' width='10%'>MES</td>
								<td class='titulos2' width='25%'>SERVICIO</td>
								<td class='titulos2' width='14%'>VALOR SUBSIDIO</td>
								<td class='titulos2' width='14%'>VALOR RECAUDO</td>
								<td class='titulos2' width='14%'>VALOR INGRESO</td>
								<td class='titulos2'></td>
							</tr>";
				$iter = 'saludo1a';
				$iter2 = 'saludo2';
				if ($_POST['cdc'] == '') {
					$sqlr = "SELECT MAX(CONVERT(codigo, SIGNED INTEGER)) FROM servservicios";
					$resp = mysql_query($sqlr, $linkbd);
					while ($row = mysql_fetch_row($resp)) {
						$maximus = $row[0];
					}
					$sqlr = "SELECT MIN(CONVERT(codigo, SIGNED INTEGER)) FROM servservicios";
					$resp = mysql_query($sqlr, $linkbd);
					while ($row = mysql_fetch_row($resp)) {
						$minimus = $row[0];
					}
				} else {
					$minimus = $maximus = (int)$_POST['cdc'];
				}
				for ($xm = (int)$_POST['mesini']; $xm <= (int)$_POST['mesfin']; $xm++) {
					for ($xs = $minimus; $xs <= $maximus; $xs++) {
						$totalmes = $vsubsi[1][$xm] + $vrecau[1][$xm];
						$sqlrsv = "SELECT nombre FROM servservicios WHERE codigo='0$xs'";
						$rowsv = mysql_fetch_row(mysql_query($sqlrsv, $linkbd));
						echo "
								<tr class='$iter' style='text-transform:uppercase; $estilo' >
									<td>$_POST[vigencia]</td>
									<td>" . mesletras($xm) . "</td>
									<td>$rowsv[0]</td>
									<td style='text-align:right;'>$ " . number_format(($vsubsi[$xs][$xm]), 0, ',', '.') . "</td>
									<td style='text-align:right;'>$ " . number_format(($vrecau[$xs][$xm]), 0, ',', '.') . "</td>
									<td style='text-align:right;'>$ " . number_format($totalmes, 0, ',', '.') . "</td>
									
									<td></td>
								</tr>";
						$aux = $iter;
						$iter = $iter2;
						$iter2 = $aux;
					}
				}
				echo "
							<tr class='titulos2'>
								<td style='text-align:right;' colspan='3'>Totales :</td>
								<td style='text-align:right;'>$ " . number_format($totalfac1, 0, ',', '.') . "</td>
								<td style='text-align:right;'>$ " . number_format($totalrec, 0, ',', '.') . "</td>
								<td style='text-align:right;'>$ " . number_format($totalingreso, 0, ',', '.') . "</td>
								<td></td>
							</tr>
							</table>";
			}
			?>
		</div>
	</form>
</body>

</html>
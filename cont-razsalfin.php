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
	<title>:: Spid - Contabilidad</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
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
			<button type="button" onClick="document.form2.submit();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('cont-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='cont-estadocomprobantes.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>

	<form name="form2" method="post" action="cont-compcompleto.php">
		<table align="center" class="inicio">
			<tr>
				<td class="titulos" colspan="8">.: Comprobantes Completos</td>
				<td class="cerrar" style="width:7%;"><a href="cont-principal.php">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:10%;"> Mes Inicial:</td>
				<td style="width:11%;">
					<input name="fecha" type="text" id="fecha" title="DD/MM/YYYY" style="width:80%;" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" tabindex="2" />&nbsp;<a href="#" onClick="displayCalendarFor('fecha');" tabindex="3" title="Calendario"><img src="imagenes/calendario04.png" align="absmiddle" style="width:20px;"></a>
				</td>
				<td class="saludo1" style="width:10%;"> Mes Final:</td>
				<td style="width:11%;">
					<input type="text" name="fecha2" id="fecha2" title="DD/MM/YYYY" style="width:80%;" value="<?php echo $_POST['fecha2']; ?>" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)" maxlength="10" tabindex="4" />&nbsp;<a href="#" onClick="displayCalendarFor('fecha2');" tabindex="5" title="Calendario"><img src="imagenes/calendario04.png" align="absmiddle" style="width:20px;"></a>
				</td>
				<td class="saludo1" style="width:3cm;">Tipo Comprobante:</td>
				<td style="width:25%;">
					<select name="tipocomprobante" onKeyUp='return tabular(event,this)' onChange="validar()" style="width:90%;">
						<option value="">Seleccion Tipo Comprobante</option>
						<?php
						$sqlr = "SELECT * FROM tipo_comprobante WHERE estado='S' ORDER BY codigo";
						$resp = mysql_query($sqlr, $linkbd);
						while ($row = mysql_fetch_row($resp)) {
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

				<!--
					<td>&nbsp;<input type="button" name="generar" value="Generar" onClick="document.form2.submit()"></td> -->

			</tr>
			<tr>
				<td class="saludo1">Cuenta Inicial:</td>
				<td><input name="cuenta1" type="text" id="cuenta1" style="width:80%;" value="<?php echo $_POST['cuenta1']; ?>" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this) " tabindex="6" />&nbsp;<a href="#" tabindex="7" onClick="despliegamodal2('visible','cuenta1')"><img src="imagenes/find02.png" style="width:20px;" align="absmiddle" border="0"></a></td>
				<td class="saludo1">Cuenta Final:</td>
				<td><input name="cuenta2" type="text" id="cuenta2" style="width:80%;" value="<?php echo $_POST['cuenta2']; ?>" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this) " tabindex="8">&nbsp;<a href="#" tabindex="9" onClick="despliegamodal2('visible','cuenta2')"><img src="imagenes/find02.png" style="width:20px;" align="absmiddle" border="0"></a></td>
				<td class="saludo1">Centro Costo:</td>
				<td colspan="2" style="width:25%;">
					<select id='cc' name="cc" onKeyUp="return tabular(event,this)" style="width:90%;" tabindex="10">
						<option value="">Seleccione...</option>
						<?php
						$sqlr = "select *from centrocosto where estado='S'";
						$res = mysql_query($sqlr, $linkbd);
						while ($row = mysql_fetch_row($res)) {
							if ($row[0] == $_POST['cc']) {
								echo "<option value=$row[0] SELECTED>$row[0] - $row[1]</option>";
								$_POST['tipocc'] = $row[3];
							} else {
								echo "<option value=$row[0]>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
					<!--
						<input type="button" name="generar" value="Generar" onClick="document.form2.submit()" tabindex="13"> -->

				</td>

				<td>&nbsp;<input type="button" name="generar" value="Generar" onClick="document.form2.submit()"></td>

			</tr>
		</table>

		<input type="hidden" name="oculto" id="oculto" value="1" />
		<div class="subpantalla" style="height:68%; width:99.6%; overflow-x:hidden;">
			<?php
			$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
			if ($_POST['oculto']) {
				$crit1 = " AND cab.tipo_comp!='1'  AND cab.tipo_comp!='2'  AND cab.tipo_comp!='3' AND cab.tipo_comp!='4'  AND cab.tipo_comp!='5'  AND cab.tipo_comp!='10' AND cab.tipo_comp!='11x' ";

				if ($_POST['tipocomprobante'] != "") {
					$crit1 += "AND cab.tipo_comp='$_POST[tipocomprobante]'";
				}

				preg_match("#([0-9]{1,2})\\/([0-9]{1,2})\\/([0-9]{2,4})#m", $_POST['fecha'], $fecha);
				$fechaf1 = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
				preg_match("#([0-9]{1,2})\\/([0-9]{1,2})\\/([0-9]{2,4})#m", $_POST['fecha2'], $fecha);
				$fechaf2 = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];

				$oculto = $_POST['oculto'];
				$sqlr = "SELECT cab.tipo_comp, 
							cab.numerotipo, 
							cab.fecha, 
							cab.concepto,
							cab.total_debito,
							cab.total_credito
							FROM comprobante_cab cab
							WHERE cab.fecha BETWEEN '$fechaf1' AND '$fechaf2' 
							 $crit1 							 
							AND cab.estado='1'
							ORDER BY cab.tipo_comp";
				//echo $sqlr;
				$fechaf = $_POST['fecha'];
				$fechaf2 = $_POST['fecha2'];
				echo "
						<table class='inicio' >
							<tr><td colspan='9' class='titulos'>.: Comprobantes Completos</td></tr>";
				$nc = buscacuenta($_POST['cuenta']);
				echo "
							<tr>
								<td class='titulos2' style='width: 15%;'>TIPO COMPROBANTE</td>
								<td class='titulos2' style='width: 5%;' align='center'>Nom. Tipo</td>
								<td class='titulos2' style='width: 7%;' align='center'>FECHA</td>
								<td class='titulos2'>CONCEPTO</td>
								<td class='titulos2'>DEBITO</td>
								<td class='titulos2'>CREDITO</td>
							</tr>";
				$co = "zebra1";
				$co2 = "zebra2";
				$res = mysql_query($sqlr, $linkbd);
				$total_debito_det = 0;
				$total_credito_det = 0;
				$total_debito_cab = 0;
				$total_credito_cab = 0;
				while ($row = mysql_fetch_row($res)) {
					$sqlr1 = "SELECT * FROM tipo_comprobante WHERE codigo=$row[0] ORDER BY codigo ";

					$res2 = mysql_query($sqlr1);
					$row2 = mysql_fetch_row($res2);
					$sqlr3 = "SELECT SUM(det.valdebito), SUM(det.valcredito)
								FROM comprobante_det det
								WHERE det.tipo_comp='$row[0]'
								AND det.numerotipo='$row[1]'
								AND det.estado='1'";
					//echo $sqlr3.' ---<br>';
					$res3 = mysql_query($sqlr3, $linkbd);
					$row3 = mysql_fetch_row($res3);

					if ($row3[0] == $row3[1]) {

						echo "
								<tr class='$co' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#40b3ff';\"
								onMouseOut=\"this.style.backgroundColor=anterior\" style='text-transform:uppercase;'>
									<td style='width: 15%;'>$row2[1]</td>
									<td style='width: 3%;' align='center'>$row[1]</td>
									<td style='width: 6%;' align='center'>$row[2]</td>
									<td >$row[3]</td>
									<td style='width: 10%;' align='right'>$" . number_format($row3[0], 2) . "</td>
									<td style='width: 10%;' align='right'>$" . number_format($row3[1], 2) . "</td>
								</tr>";
						$aux = $co;
						$co = $co2;
						$co2 = $aux;
						$total_debito_det += $row3[0];
						$total_credito_det += $row3[1];
					}
				}
				echo "
							<tr>
								<td class='titulos2' colspan='4' align='center'>TOTAL</td>
								<td class='titulos2' align='right'>$" . number_format($total_debito_det, 2) . "</td>
								<td class='titulos2' align='right'>$" . number_format($total_credito_det, 2) . "</td>
							</tr>";
				echo "
						</table>";
			}
			?>
		</div>
	</form>
</body>

</html>
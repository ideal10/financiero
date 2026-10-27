<?php //V 1001 21/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
setlocale(LC_ALL, "es_ES");
if (session_status() === PHP_SESSION_NONE) { session_start(); }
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

	<title>:: IDEAL 10 - Contabilidad</title>

	<link href="css/css2.css" rel="stylesheet" type="text/css" />
	<link href="css/css3.css" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script>
		function verUltimaPos(idpres, filas, filtro) {
			var scrtop = $('#divdet').scrollTop();
			var altura = $('#divdet').height();
			var numpag = $('#nummul').val();
			var limreg = $('#numres').val();
			if ((numpag <= 0) || (numpag == ""))
				numpag = 0;
			if ((limreg == 0) || (limreg == ""))
				limreg = 10;
			numpag++;
			location.href = "teso-exoneracionver.php?idpres=" + idpres;
		}

		function verUltimaPos1(idpres, filas, filtro) {
			var scrtop = $('#divdet').scrollTop();
			var altura = $('#divdet').height();
			var numpag = $('#nummul').val();
			var limreg = $('#numres').val();
			if ((numpag <= 0) || (numpag == ""))
				numpag = 0;
			if ((limreg == 0) || (limreg == ""))
				limreg = 10;
			numpag++;
			location.href = "cont-exentos-reflejar.php?idpres=" + idpres;
		}

		function eliminar(idr) {
			if (confirm("Esta Seguro de Reversar el comprobante ")) {
				document.form2.oculto.value = 2;
				document.form2.var1.value = idr;
				document.form2.submit();
			}
		}


		function crearexcel() {
			document.form2.action = "teso-buscapredialexcel.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
			//refrescar();
		}

		function selpdf() {

			tipoex = document.form2.tabgroup1.value;
			switch (tipoex) {
				case "1":
					document.form2.action = "teso-pdfexoneraciones.php";
					break;

			}
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
	</script>

	<?php titlepag(); ?>
	<?php
	$scrtop = $_GET['scrtop'];
	if ($scrtop == "") $scrtop = 0;
	echo "<script>
				window.onload=function(){
					$('#divdet').scrollTop(" . $scrtop . ")
				}
			</script>";
	$gidcta = $_GET['idcta'];
	if (isset($_GET['filtro']))
		$_POST['nombre'] = $_GET['filtro'];
	?>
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
			<button type="button" onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Duplicar pantalla</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='cont-exentos-reflejar.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
	<tr>
		<td colspan="3" class="tablaprin">
			<?php
			if ($_GET['numpag'] != "") {
				$oculto = $_POST['oculto'];
				if ($oculto != 2) {
					$_POST['numres'] = $_GET['limreg'];
					$_POST['numpos'] = $_GET['limreg'] * ($_GET['numpag'] - 1);
					$_POST['nummul'] = $_GET['numpag'] - 1;
				}
			} else {
				if ($_POST['nummul'] == "") {
					$_POST['numres'] = 10;
					$_POST['numpos'] = 0;
					$_POST['nummul'] = 0;
				}
			}
			?>
			<form name="form2" method="post" action="" action="teso-buscaexoneraciones.php">
				<?php
				if ($_POST['oculto'] == "") {
					$_POST['tabgroup1'] = 1;
				}
				switch ($_POST['tabgroup1']) {
					case 1:
						$check1 = 'checked';
						break;
					case 2:
						$check2 = 'checked';
						break;
					case 3:
						$check3 = 'checked';
						break;
				}
				?>
				<input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres']; ?>" />
				<input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos']; ?>" />
				<input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul']; ?>" />

				<table class="inicio" align="center">
					<tr>
						<td class="titulos" colspan="2">:. Buscar Predial Exonerado/Exento</td>
						<td style="width:7%" class="cerrar"><a href="teso-principal.php">Cerrar</a></td>

					</tr>
					<tr>
						<td style="width:3.5cm" class="saludo1">C&oacute;digo Catastral:</td>
						<td style="width:70%">
							<input name="nombre" id="nombre" type="search" style="width:60%" value="<?php echo $_POST['nombre'] ?>">
							<input type="button" name="bboton" onClick="limbusquedas();" value="&nbsp;&nbsp;Buscar&nbsp;&nbsp;" />
							<input name="oculto" id="oculto" type="hidden" value="<?php echo $_POST['oculto'] ?>">
							<input type="hidden" name="var1" id="var1" value="<?php echo $_POST['var1'] ?>" />
						</td>
					</tr>
				</table>
				<form name="form2" method="post" action="cont-buscapagonomina-reflejar.php">
					<?php if ($_POST['oculto'] == "") {
						$_POST['numres'] = 10;
						$_POST['numpos'] = 0;
						$_POST['nummul'] = 0;
					} ?>
					<input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres']; ?>" />
					<input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos']; ?>" />
					<input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul']; ?>" />
					<div class="subpantallap" style="height:68.5%; width:99.6%; overflow-x:hidden;">
						<?php
						$oculto = $_POST['oculto'];
						$sqlr = "select * from tesopredios tp, tesoexentos te where te.cedulacatastral=tp.cedulacatastral and tp.estado='S' order by id desc";
						$resp = mysql_query($sqlr, $linkbd);
						$ntr = mysql_num_rows($resp);
						$con = 1;
						if ($_POST['iddeshff'] == 1) {
							$tff01 = 10;
							$tff02 = 11;
						} else {
							$tff01 = 9;
							$tff02 = 10;
						}
						echo "
		<table class='inicio' align='center'>
			<tr><td colspan='$tff01' class='titulos'>.: Resultados Busqueda:</td></tr>
			<tr><td colspan='$tff02'>Prediales Exentos Encontrados: $ntr</td></tr>
			<tr>
				<td class='titulos2' style='width:6%'>Id Exento</td>
				<td class='titulos2' style='width:8%'>Fecha</td>
				<td class='titulos2' style='width:8%'>Resolucion</td>
				<td class='titulos2' style='width:15%'>Codigo Catastral</td>
				<td class='titulos2'>Propietario</td>
				<td class='titulos2'>Documento</td>
				<td class='titulos2' style='width:14%'>Tipo Predio</td>
				<td class='titulos2' style='width:4%'>Estado</td>
				<td class='titulos2' style='width:4%'>Anular</td>
				<td class='titulos2' style='width:4%'>Ver</td>
			</tr>";
						// echo"<td class='titulos2' style='width:4%'>Ver</td></tr>";	
						$iter = 'zebra1';
						$iter2 = 'zebra2';
						while ($row = mysql_fetch_row($resp)) {
							if ($row[13] == 'S') {
								$imgsem = "src='imagenes/sema_verdeON.jpg' title='Exonerado'";
								$coloracti = "#0F0";
							} else {
								$imgsem = "src='imagenes/sema_rojoON.jpg' title='Reversado'";
								$coloracti = "#C00";
							}
							$sqlr1 = "SELECT sum(saldo) from pptocdp_det_r where consvigencia=$row[2] and vigencia=$row[1]";
							$resp1 = mysql_query($sqlr1, $linkbd);
							$row1 = mysql_fetch_row($resp1);
							$idcta = "'$row[0]'";
							$idpres = "'$row[17]'";
							$numfil = "'$filas'";
							$filtro = "'$_POST[nombre]'";
							echo " <tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#40b3ff';\" onMouseOut=\"this.style.backgroundColor=anterior\" onDblClick=\"verUltimaPos1($idpres, $numfil, $filtro)\" style='text-transform:uppercase; $estilo' >
					<td>$row[17]</td>
					<td>$row[18]</td>
					<td style='text-align:right;'>$row[19]</td>
					<td style='text-align:right;'>$row[0]</td>
					<td>&nbsp;$row[6]</td>
					<td>$row[5]</td>
					<td style='text-align:center;'>$row[14]</td>
					<td style='text-align:center;'><img $imgsem style='width:20px'/></td>";
							if ($row[13] == 'S') {
								echo "<td style='text-align:center;'><a href='#' onClick=eliminar($row[17])><img src='imagenes/anular.png' style='width:20px'></a></td>";
							}
							if ($row[13] != 'S') {
								echo "<td></td>";
							}
							echo "<td style='text-align:center;'>
					<a onClick=\"verUltimaPos1($idpres, $numfil, $filtro)\" style='cursor:pointer;'>
						<img src='imagenes/lupa02.png' style='width:20px' title='Ver'>
					</a>
					</td>
				</tr>";

							$con += 1;
							$aux = $iter;
							$iter = $iter2;
							$iter2 = $aux;
						}
						if ($_POST['oculto'] == 2) {

							$linkbd = conectar_bd();
							$sqlr = "select * from tesoexentos where id=$_POST[var1]";
							$resp = mysql_query($sqlr, $linkbd);
							$row = mysql_fetch_row($resp);
							//********Comprobante contable en 000000000000
							$sqlr = "update comprobante_cab set estado='0' where tipo_comp='33' and numerotipo=$row[0]";
							mysql_query($sqlr, $linkbd);
							//echo $sqlr;
							$sqlr = "update comprobante_det set estado='0' where tipo_comp='33' and numerotipo=$row[0]";
							mysql_query($sqlr, $linkbd);

							$sqlr = "update tesoexentos set estado='N' where id=$row[0]";
							mysql_query($sqlr, $linkbd);

							$sqlr = "update tesoexentos_det set estado='N' where cedulacatastral=$row[3]";
							mysql_query($sqlr, $linkbd);

							$sqlr = "update tesoprediosavaluos set pago='N' where codigocatastral=$row[3]";
							mysql_query($sqlr, $linkbd);
						}
						echo "</table>";
						?>
					</div>
				</form>
				<br><br>
		</td>
	</tr>
	</table>
</body>

</html>
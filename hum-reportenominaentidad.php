<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
session_start();
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
ini_set('max_execution_time', 1800);
?>
<!doctype>
<html lang="es">

<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
	<meta name="viewport" content="user-scalable=no">
	<title>:: IDEAL 10 - Gesti&oacute;n humana</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
	<script>
		function pdf(varnom) {
			document.form2.numnomp.value = varnom;
			document.form2.action = "hum-reportenominaentidadpdf.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
	</script>
</head>

<body>
	<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none;"></IFRAME>
	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("hum");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("hum"); ?></tr>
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
			<button type="button" onClick="mypop=window.open('cont-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
		</div>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<form name="form2" id="form2" method="post" action="hum-reportenominaentidad.php">
		<?php if ($_POST['oculto'] == "") {
			$_POST['numpos'] = 0;
			$_POST['numres'] = 10;
			$_POST['nummul'] = 0;
		} ?>
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="6">:. Buscar Nomina Liquidada</td>
				<td class="cerrar" style="width:7%" onClick="location.href='hum-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td class="saludo1" style="width:2.5cm">N&deg; Nomina:</td>
				<td><input type="text" name="numero" id="numero" value="<?php echo $_POST['numero']; ?>"></td>
			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="1" />
		<input type="hidden" name="numnomp" id="numnomp" value="<?php echo $_POST['numnomp']; ?>" />
		<input type="hidden" name="desdel" id="desdel" value="<?php echo $_POST['desdel']; ?>" />
		<input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres']; ?>" />
		<input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos']; ?>" />
		<input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul']; ?>" />
		<div class="subpantalla" style="height:68.5%; width:99.6%; overflow-x:hidden;">
			<?php
			$crit1 = " ";
			$crit2 = " ";
			if ($_POST['numero'] != "")
				$crit1 = "AND id_nom like '%$_POST[numero]%'";
			$sqlr = "SELECT * FROM humnomina WHERE estado!='' $crit1";
			$resp = mysqli_query($linkbd, $sqlr);
			$_POST['numtop'] = mysqli_num_rows($resp);
			$nuncilumnas = ceil($_POST['numtop'] / $_POST['numres']);
			if ($_POST['numres'] != "-1") {
				$cond2 = "LIMIT $_POST[numpos], $_POST[numres]";
			} else {
				$cond2 = "";
			}
			$sqlr = "SELECT * FROM humnomina WHERE estado!='' $crit1 ORDER BY id_nom DESC $cond2";
			$resp = mysqli_query($linkbd, $sqlr);
			$ntr = mysqli_num_rows($resp);
			$con = 1;
			$numcontrol = $_POST['nummul'] + 1;
			if ($nuncilumnas == $numcontrol || ($_POST['numres'] == "-1")) {
				$imagenforward = "<img src='imagenes/forward02.png' style='width:17px'>";
				$imagensforward = "<img src='imagenes/skip_forward02.png' style='width:16px' >";
			} else {
				$imagenforward = "<img src='imagenes/forward01.png' style='width:17px' title='Siguiente' onClick='numsiguiente()'>";
				$imagensforward = "<img src='imagenes/skip_forward01.png' style='width:16px' title='Fin' onClick='saltocol(\"$nuncilumnas\")'>";
			}
			if ($_POST['numpos'] == 0 || ($_POST['numres'] == "-1")) {
				$imagenback = "<img src='imagenes/back02.png' style='width:17px'>";
				$imagensback = "<img src='imagenes/skip_back02.png' style='width:16px'>";
			} else {
				$imagenback = "<img src='imagenes/back01.png' style='width:17px' title='Anterior' onClick='numanterior();'>";
				$imagensback = "<img src='imagenes/skip_back01.png' style='width:16px' title='Inicio' onClick='saltocol(\"1\")'>";
			}
			echo "
				<table class='inicio' align='center' >
					<tr>
						<td colspan='7' class='titulos'>.: Reporte de nomina por entidades</td>
						<td class='submenu'>
							<select name='renumres' id='renumres' onChange='cambionum();' style='width:100%'>
								<option value='10'";
			if ($_POST['renumres'] == '10') {
				echo 'selected';
			}
			echo ">10</option>
								<option value='20'";
			if ($_POST['renumres'] == '20') {
				echo 'selected';
			}
			echo ">20</option>
								<option value='30'";
			if ($_POST['renumres'] == '30') {
				echo 'selected';
			}
			echo ">30</option>
								<option value='50'";
			if ($_POST['renumres'] == '50') {
				echo 'selected';
			}
			echo ">50</option>
								<option value='100'";
			if ($_POST['renumres'] == '100') {
				echo 'selected';
			}
			echo ">100</option>
								<option value='-1'";
			if ($_POST['renumres'] == '-1') {
				echo 'selected';
			}
			echo ">Todos</option>
							</select>
						</td>
					</tr>
					<tr><td colspan='8'>Liquidaciones encontradas: $_POST[numtop]</td></tr>
					<tr>
						<td class='titulos2' style='width:5%'>N&deg; Nomina</td>
						<td class='titulos2' style='width:8%'>Fecha</td>
						<td class='titulos2' style='width:15%'>Periodo</td>
						<td class='titulos2' style='width:10%'>Mes</td>
						<td class='titulos2'>Centro de costo</td>
						<td class='titulos2' style='width:8%'>Vigencia</td>
						<td class='titulos2' style='width:4%'>Estado</td>
						<td class='titulos2' style='width:4%'>Ver</td>
					</tr>";
			$iter = 'saludo1a';
			$iter2 = 'saludo2';
			while ($row = mysqli_fetch_row($resp)) {
				$vcc = "";
				$con2 = $con + $_POST['numpos'];
				$sqlr2 = "select count(*) from humnomina_aprobado where estado='S' and id_nom='$row[0]' ";
				$resp2 = mysqli_query($linkbd, $sqlr2);
				$row2 = mysqli_fetch_row($resp2);
				$conc = $row2[0];
				$sqlrp = "SELECT nombre FROM humperiodos WHERE id_periodo='$row[2]'";
				$rowp = mysqli_fetch_row(mysqli_query($linkbd, $sqlrp));
				$vmes = strtoupper(mesletras($row[3]));
				$sqlcc1 = "SELECT DISTINCT cc FROM humnomina_det WHERE estado='S' AND id_nom='$row[0]' ";
				$rescc1 = mysqli_query($linkbd, $sqlcc1);
				while ($rowcc1 = mysqli_fetch_row($rescc1)) {
					$sqlcc2 = "SELECT nombre from centrocosto where id_cc='$rowcc1[0]' ORDER BY id_cc";
					$rowcc2 = mysqli_fetch_row(mysqli_query($linkbd, $sqlcc2));
					if ($vcc == '') {
						$vcc = "$rowcc1[0] - $rowcc2[0]";
					} else {
						$vcc = $vcc . " <-> $rowcc1[0] - $rowcc2[0]";
					}
				}
				switch ($row[8]) {
					case "P":
						$imgsem = "src='imagenes/sema_verdeON.jpg' title='Aprobada'";
						break;
					case "S":
						$imgsem = "src='imagenes/sema_amarilloON.jpg' title='Activa'";
						break;
					case "N":
						$imgsem = "src='imagenes/sema_rojoON.jpg' title='Anulada'";
				}
				$fechaul = new DateTime("$row[7]-$row[3]-01");
				$fechaul->modify('last day of this month');
				$ultfecha = $fechaul->format('d-m-Y');
				$varfecha = "$row[7]-$row[3]-01";
				$pirfecha = date('d-m-Y', strtotime($varfecha));
				echo "
					<tr class='$iter'>
						<td>$row[0]</td>
						<td>" . date('d-m-Y', strtotime($row[1])) . "</td>
						<td> $pirfecha al $ultfecha</td>
						<td>$vmes</td>
						<td>$vcc</td>
						<td>$row[7]</td>
						<td style='text-align:center;'><img $imgsem style='width:18px'/></td>
						<td style='text-align:center;cursor:pointer;'><img src='imagenes/print.png' title='Imprimir' onClick=\"pdf('$row[0]')\" class='icoop'/> </td>
						</tr>";
				$con += 1;
				$aux = $iter;
				$iter = $iter2;
				$iter2 = $aux;
			}
			echo "
					</table>
					<table class='inicio'>
						<tr>
							<td style='text-align:center;'>
								<a href='#'>$imagensback</a>&nbsp;
								<a href='#'>$imagenback</a>&nbsp;&nbsp;";
			if ($nuncilumnas <= 9) {
				$numfin = $nuncilumnas;
			} else {
				$numfin = 9;
			}
			for ($xx = 1; $xx <= $numfin; $xx++) {
				if ($numcontrol <= 9) {
					$numx = $xx;
				} else {
					$numx = $xx + ($numcontrol - 9);
				}
				if ($numcontrol == $numx) {
					echo "<a href='#' onClick='saltocol(\"$numx\")'; style='color:#24D915'> $numx </a>";
				} else {
					echo "<a href='#' onClick='saltocol(\"$numx\")'; style='color:#000000'> $numx </a>";
				}
			}
			echo "			&nbsp;&nbsp;<a href='#'>$imagenforward</a>
								&nbsp;<a href='#'>$imagensforward</a>
							</td>
						</tr>
					</table>";
			?>
		</div>
		<input type="hidden" name="numtop" id="numtop" value="<?php echo $_POST['numtop']; ?>" />
	</form>
</body>

</html>
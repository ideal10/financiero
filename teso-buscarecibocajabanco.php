<?php
/**
 * RETIRED - predial retirement (gen-1 -> AMS). Dead code, kept for reference only.
 * Reason: old receipt search, not linked; annuls without AMS.
 * Superseded by teso-recibocaja.php / teso-anularecibocaja.php (registran el pago en AMS).
 * Do not extend, reuse or link to this file.
 */
//V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
	<meta name="viewport" content="user-scalable=no">
	<title>:: IDEAL 10 - Tesorer&iacute;a</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css" rel="stylesheet" type="text/css" />
	<link href="css/css3.css" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css" rel="stylesheet" type="text/css" />
	<script type='text/javascript' src='JQuery/jquery-2.1.4.min.js'></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function verUltimaPos(idcta, filas, filtro) {
			var scrtop = $('#divdet').scrollTop();
			var altura = $('#divdet').height();
			var numpag = $('#nummul').val();
			var limreg = $('#numres').val();
			if ((numpag <= 0) || (numpag == "")) {
				numpag = 0;
			}
			if ((limreg == 0) || (limreg == "")) {
				limreg = 10;
			}
			numpag++;
			location.href = "teso-recibocajabancover.php?idrecibo=" + idcta + "&scrtop=" + scrtop + "&totreg=" + filas + "&altura=" + altura + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
		}

		function eliminar(idr) {
			if (confirm("Esta Seguro de Eliminar el Recibo de Caja")) {
				document.form2.oculto.value = 2;
				document.form2.var1.value = idr;
				document.form2.submit();
			}
		}

		function archivocsv() {
			document.form2.action = "archivos/<?php echo $_SESSION['usuario']; ?>-reporterecibos.csv";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function iratras() {
			window.location = 'teso-modificabancos.php';
		}
	</script>
	<?php
	titlepag();
	$scrtop = $_GET['scrtop'];
	if ($scrtop == "") {
		$scrtop = 0;
	}
	echo "<script>window.onload=function(){ $('#divdet').scrollTop(" . $scrtop . ")}</script>";
	$gidcta = $_GET['idcta'];
	if (isset($_GET['filtro'])) {
		$_POST['nombre'] = $_GET['filtro'];
	}
	?>
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("teso");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("teso"); ?></tr>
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
			<button type="button" onClick="<?php echo paginasnuevas("teso"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="archivocsv();" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar CSV</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M230-360h120v-60H250v-120h100v-60H230q-17 0-28.5 11.5T190-560v160q0 17 11.5 28.5T230-360Zm156 0h120q17 0 28.5-11.5T546-400v-60q0-17-11.5-31.5T506-506h-60v-34h100v-60H426q-17 0-28.5 11.5T386-560v60q0 17 11.5 30.5T426-456h60v36H386v60Zm264 0h60l70-240h-60l-40 138-40-138h-60l70 240ZM160-160q-33 0-56.5-23.5T80-240v-480q0-33 23.5-56.5T160-800h640q33 0 56.5 23.5T880-720v480q0 33-23.5 56.5T800-160H160Zm0-80h640v-480H160v480Zm0 0v-480 480Z"></path>
				</svg>
			</button>
			<button type="button" onClick="iratras()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
	</table>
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
	<form name="form2" method="post" action="teso-buscarecibocajabanco.php">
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
				<td class="titulos" colspan="2">:. Buscar Recibos de Caja</td>
				<td class="cerrar" style="width:7%;"><a onClick="location.href='teso-principal.php'">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td style="width:3.5cm" class="saludo1"> N&uacute;mero Recibo: </td>
				<td>
					<input type="search" name="nombre" id="nombre" value="<?php echo $_POST['nombre']; ?>" style="width:40%">
					<input type="button" name="bboton" onClick="limbusquedas();" value="&nbsp;&nbsp;Buscar&nbsp;&nbsp;" />
				</td>
			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="1">
		<input type="hidden" name="var1" value=<?php echo $_POST['var1']; ?>>
		<div class="tabsmeci" style="height:68.5%; width:99.6%; overflow-x:hidden;" id="divdet">
			<div class="tab">
				<input type="radio" id="tab-1" name="tabgroup1" value="1" <?php echo $check1; ?>>
				<label for="tab-1">Recibos General</label>
				<div class="content" style="overflow-x:hidden;" id="divdet">
					<?php
					$oculto = $_POST['oculto'];
					if ($_POST['oculto'] == 2) {
						$sqlr = "select * from tesoreciboscaja where id_recibos=$_POST[var1]";
						$resp = mysqli_query($linkbd, $sqlr);
						$row = ($resp ? mysqli_fetch_row($resp) : null);
						//********Comprobante contable en 000000000000
						$sqlr = "update comprobante_cab set total_debito=0,total_credito=0,estado='0' where tipo_comp='5' and numerotipo=$row[0]";
						mysqli_query($linkbd, $sqlr);
						$sqlr = "update comprobante_det set valdebito=0,valcredito=0 where id_comp='5 $row[0]'";
						mysqli_query($linkbd, $sqlr);
						$sqlr = "update pptocomprobante_cab set estado='0' where tipo_comp='16' and numerotipo=$row[0]";
						mysqli_query($linkbd, $sqlr);
						//********PREDIAL O RECAUDO SE ACTIVA COLOCAR 'S'
						if ($row[10] == '1') {
							$sqlr = "update tesoliquidapredial set estado='N' where id_predial=$row[4]";
							mysqli_query($linkbd, $sqlr);
							$sqlr = "select *from tesoliquidapredial where id_predial=$row[4] ";
							$respr = mysqli_query($linkbd, $sqlr);
							$rowr = ($respr ? mysqli_fetch_row($respr) : null);
							$sqlr = "select *from tesoliquidapredial_det where id_predial=$row[4] ";
							$resprd = mysqli_query($linkbd, $sqlr);
							while ($rowrd = ($resprd ? mysqli_fetch_row($resprd) : null)) {
								$sqlr = "update tesoprediosavaluos set estado='S' where codigocatastral='$rowr[1]' and ord='$rowr[19]' and tot='$rowr[20]' and vigencia=$rowrd[1] ";
								mysqli_query($linkbd, $sqlr);
							}
						}
						if ($row[10] == '2') {
							$sqlr = "update tesoindustria set estado='S' where id_industria=$row[4]";
							mysqli_query($linkbd, $sqlr);
						}
						if ($row[10] == '3') {
							$sqlr = "update tesorecaudos set estado='S' where id_recaudo=$row[4]";
							mysqli_query($linkbd, $sqlr);
						}
						//******** RECIBO DE CAJA ANULAR 'N'	 
						$sqlr = "update tesoreciboscaja set estado='N' where id_recibos=$row[0]";
						mysqli_query($linkbd, $sqlr);
						$sqlr = "select * from pptorecibocajappto where idrecibo=$row[0]";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($r = ($resp ? mysqli_fetch_row($resp) : null)) {
							$sqlr = "update pptocuentaspptoinicial set ingresos=ingresos-$r[3] where cuenta='$r[1]'";
							mysqli_query($linkbd, $sqlr);
						}
						$sqlr = "delete from pptorecibocajappto where idrecibo=$row[0]";
						$resp = mysqli_query($linkbd, $sqlr);
					}
					$oculto = $_POST['oculto'];
					$crit1 = "";
					if ($_POST['nombre'] != "") {
						$crit1 = " and TB1.id_recibos like '%$_POST[nombre]%' ";
					}
					$sqlr = "select * from tesoreciboscaja TB1 where TB1.estado<>'' $crit1 order by TB1.id_recibos DESC";
					$resp = mysqli_query($linkbd, $sqlr);
					$ntr = ($resp ? mysqli_num_rows($resp) : 0);
					$_POST['numtop'] = $ntr;
					$nuncilumnas = ceil($_POST['numtop'] / $_POST['numres']);
					$cond2 = "";
					if ($_POST['numres'] != "-1") {
						$cond2 = "LIMIT $_POST[numpos], $_POST[numres]";
					}

					$sqlr = "select * from tesoreciboscaja TB1 where TB1.estado<>'' $crit1 order by TB1.id_recibos DESC $cond2";
					$resp = mysqli_query($linkbd, $sqlr);
					$numcontrol = $_POST['nummul'] + 1;
					if (($nuncilumnas == $numcontrol) || ($_POST['numres'] == "-1")) {
						$imagenforward = "<img src='imagenes/forward02.png' style='width:17px'>";
						$imagensforward = "<img src='imagenes/skip_forward02.png' style='width:16px' >";
					} else {
						$imagenforward = "<img src='imagenes/forward01.png' style='width:17px' title='Siguiente' onClick='numsiguiente()'>";
						$imagensforward = "<img src='imagenes/skip_forward01.png' style='width:16px' title='Fin' onClick='saltocol(\"$nuncilumnas\")'>";
					}
					if (($_POST['numpos'] == 0) || ($_POST['numres'] == "-1")) {
						$imagenback = "<img src='imagenes/back02.png' style='width:17px'>";
						$imagensback = "<img src='imagenes/skip_back02.png' style='width:16px'>";
					} else {
						$imagenback = "<img src='imagenes/back01.png' style='width:17px' title='Anterior' onClick='numanterior();'>";
						$imagensback = "<img src='imagenes/skip_back01.png' style='width:16px' title='Inicio' onClick='saltocol(\"1\")'>";
					}
					$con = 1;
					echo "
					<table class='inicio' align='center' >
						<tr>
							<td colspan='9' class='titulos'>.: Resultados Busqueda:</td>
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
						<tr>
							<td colspan='10'>Recibos de Caja Encontrados: $ntr</td>
						</tr>
						<tr style='text-align:center;'>
							<td class='titulos2' style='width:5%'>No Recibo</td>
							<td class='titulos2'>Concepto</td>
							<td class='titulos2' style='width:7%'>Fecha</td>
							<td class='titulos2'>Doc. Contribuyente</td>
							<td class='titulos2'>Contribuyente</td>
							<td class='titulos2' style='width:10%'>Valor</td>
							<td class='titulos2'>No Liquid.</td>
							<td class='titulos2' style='width:10%'>Tipo</td>
							<td class='titulos2'>Estado</td>
							<td class='titulos2' width='4%'><center>Ver</td>
						</tr>";
					$iter = 'saludo1a';
					$iter2 = 'saludo2';
					$filas = 1;
					$tipos = ['Predial', 'Industria y Comercio', 'Otros Recaudos'];
					$namearch = "archivos/" . $_SESSION['usuario'] . "-reporterecibos.csv";
					$Descriptor1 = fopen($namearch, "w+");
					fputs($Descriptor1, "RECIBO;CONCEPTO;FECHA;Doc Tercero;TERCERO;VALOR;NO LIQUIDACION;TIPO;ESTADO\r\n");
					while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
						if ($row[10] == 1) {
							$sqlrt = "select tercero from tesoliquidapredial where tesoliquidapredial.idpredial=$row[4]";
						}
						if ($row[10] == 2) {
							$sqlrt = "select tercero from tesoindustria where $row[4]=tesoindustria.id_industria";
						}
						if ($row[10] == 3) {
							$sqlrt = "select tercero from tesorecaudos where tesorecaudos.id_recaudo=$row[4]";
						}
						$rest = mysqli_query($linkbd, $sqlrt);
						$rowt = ($rest ? mysqli_fetch_row($rest) : null);
						$ntercero = buscatercero($rowt[0]);
						fputs($Descriptor1, "$row[0];;$row[2];$rowt[0];$ntercero;$row[8];$row[4];" . $tipos[$row[10] - 1] . ";$row[9]\r\n");
						if ($gidcta != "") {
							if ($gidcta == $row[0]) {
								$estilo = 'background-color:yellow';
							} else {
								$estilo = "";
							}
						} else {
							$estilo = "";
						}
						$idcta = "'$row[0]'";
						$numfil = "'$filas'";
						$filtro = "'$_POST[nombre]'";
						echo "
						<tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#40b3ff';\"
					onMouseOut=\"this.style.backgroundColor=anterior\" onDblClick=\"verUltimaPos($idcta, $numfil, $filtro)\" style='text-transform:uppercase; $estilo' >
							<td style='text-align:center;'	>$row[0]</td>
							<td>$row[11]</td>
							<td>$row[2]</td>
							<td>$rowt[0]</td>
							<td>$ntercero</td>
							<td style='text-align:right'>$ " . number_format($row[8], 2) . "</td>
							<td style='text-align:center'>$row[4]</td>
							<td>&nbsp;" . $tipos[$row[10] - 1] . "</td>";
						if ($row[9] == 'S') {
							echo "<td ><center><img src='imagenes/sema_verdeON.jpg' style='width:18px;'></center></td>";
						}
						if ($row[9] == 'N') {
							echo "<td ><center><img src='imagenes/sema_rojoON.jpg' style='width:18px;'></center></td>";
						}
						echo "
							<td style='text-align:center;'>
								<a onClick=\"verUltimaPos($idcta, $numfil, $filtro)\" style='cursor:pointer;'>
									<img src='imagenes/lupa02.png' style='width:18px' title='Ver'>
								</a>
							</td>
						</tr>";
						$con += 1;
						$aux = $iter;
						$iter = $iter2;
						$iter2 = $aux;
						$filas++;
					}
					echo "</table>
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
					echo "&nbsp;&nbsp;<a href='#'>$imagenforward</a>
									&nbsp;<a href='#'>$imagensforward</a>
							</td>
						</tr>
					</table>";
					?>
				</div>
			</div>
			<div class="tab">
				<input type="radio" id="tab-2" name="tabgroup1" value="2" <?php echo $check2; ?>>
				<label for="tab-2">Recibos Modificados</label>
				<div class="content" style="overflow-x:hidden;" id="divdet">
					<?php
					$oculto = $_POST['oculto'];
					if ($_POST['oculto'] == 2) {
						$sqlr = "select * from tesoreciboscaja,tesoreciboscaja_banco where tesoreciboscaja.id_recibos=$_POST[var1] AND tesoreciboscaja.id_recibos=tesoreciboscaja_banco.id_recibos";
						$resp = mysqli_query($linkbd, $sqlr);
						$row = ($resp ? mysqli_fetch_row($resp) : null);
						//********Comprobante contable en 000000000000
						if ($row[10] == '1') {

							$sqlr = "select *from tesoliquidapredial where id_predial=$row[4] ";
							$respr = mysqli_query($linkbd, $sqlr);
							$rowr = ($respr ? mysqli_fetch_row($respr) : null);
						}
						if ($row[10] == '2') {
							$sqlr = "update tesoindustria set estado='S' where id_industria=$row[4]";
							mysqli_query($linkbd, $sqlr);
						}
						if ($row[10] == '3') {
							$sqlr = "update tesorecaudos set estado='S' where id_recaudo=$row[4]";
							mysqli_query($linkbd, $sqlr);
						}
						//******** RECIBO DE CAJA ANULAR 'N'	 
						$sqlr = "update tesoreciboscaja set estado='N' where id_recibos=$row[0]";
						mysqli_query($linkbd, $sqlr);
						$sqlr = "select * from pptorecibocajappto where idrecibo=$row[0]";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($r = ($resp ? mysqli_fetch_row($resp) : null)) {
							$sqlr = "update pptocuentaspptoinicial set ingresos=ingresos-$r[3] where cuenta='$r[1]'";
							mysqli_query($linkbd, $sqlr);
						}
						$sqlr = "delete from pptorecibocajappto where idrecibo=$row[0]";
						$resp = mysqli_query($linkbd, $sqlr);
					}
					$oculto = $_POST['oculto'];
					$crit1 = "";
					if ($_POST['nombre'] != "") {
						$crit1 = " and TB1.id_recibos like '%$_POST[nombre]%' ";
					}
					$sqlr = "select * from tesoreciboscaja TB1,tesoreciboscaja_banco TB2 where TB1.estado<>'' AND TB1.id_recibos=TB2.id_recibos $crit1 order by TB1.id_recibos DESC";
					$resp = mysqli_query($linkbd, $sqlr);
					$ntr = ($resp ? mysqli_num_rows($resp) : 0);
					$_POST['numtop'] = $ntr;
					$nuncilumnas = ceil($_POST['numtop'] / $_POST['numres']);
					$cond2 = "";
					if ($_POST['numres'] != "-1") {
						$cond2 = "LIMIT $_POST[numpos], $_POST[numres]";
					}

					$sqlr = "select * from tesoreciboscaja TB1,tesoreciboscaja_banco TB2 where TB1.estado<>'' AND TB1.id_recibos=TB2.id_recibos $crit1 order by TB1.id_recibos DESC $cond2";
					$resp = mysqli_query($linkbd, $sqlr);
					$numcontrol = $_POST['nummul'] + 1;
					if (($nuncilumnas == $numcontrol) || ($_POST['numres'] == "-1")) {
						$imagenforward = "<img src='imagenes/forward02.png' style='width:17px'>";
						$imagensforward = "<img src='imagenes/skip_forward02.png' style='width:16px' >";
					} else {
						$imagenforward = "<img src='imagenes/forward01.png' style='width:17px' title='Siguiente' onClick='numsiguiente()'>";
						$imagensforward = "<img src='imagenes/skip_forward01.png' style='width:16px' title='Fin' onClick='saltocol(\"$nuncilumnas\")'>";
					}
					if (($_POST['numpos'] == 0) || ($_POST['numres'] == "-1")) {
						$imagenback = "<img src='imagenes/back02.png' style='width:17px'>";
						$imagensback = "<img src='imagenes/skip_back02.png' style='width:16px'>";
					} else {
						$imagenback = "<img src='imagenes/back01.png' style='width:17px' title='Anterior' onClick='numanterior();'>";
						$imagensback = "<img src='imagenes/skip_back01.png' style='width:16px' title='Inicio' onClick='saltocol(\"1\")'>";
					}
					$con = 1;
					echo "
					<table class='inicio' align='center' >
						<tr>
							<td colspan='9' class='titulos'>.: Resultados Busqueda:</td>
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
						<tr>
							<td colspan='10'>Recibos de Caja Encontrados: $ntr</td>
						</tr>
						<tr style='text-align:center;'>
							<td class='titulos2' style='width:5%'>No Recibo</td>
							<td class='titulos2'>Concepto</td>
							<td class='titulos2' style='width:7%'>Fecha</td>
							<td class='titulos2'>Banco Ant. </td>
							<td class='titulos2'>Banco Act. </td>
							<td class='titulos2' style='width:10%'>Valor</td>
							<td class='titulos2'>No Liquid.</td>
							<td class='titulos2' style='width:10%'>Tipo</td>
							<td class='titulos2'>Estado</td>
							<td class='titulos2' width='4%'><center>Ver</td>
						</tr>";
					$iter = 'saludo1a';
					$iter2 = 'saludo2';
					$filas = 1;
					$tipos = ['Predial', 'Industria y Comercio', 'Otros Recaudos'];
					$namearch = "archivos/" . $_SESSION['usuario'] . "-reporterecibos.csv";
					$Descriptor1 = fopen($namearch, "w+");
					fputs($Descriptor1, "RECIBO;CONCEPTO;FECHA;Doc Tercero;TERCERO;VALOR;NO LIQUIDACION;TIPO;ESTADO\r\n");
					while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
						if ($row[10] == 1) {
							$sqlrt = "select tercero from tesoliquidapredial where tesoliquidapredial.idpredial=$row[4]";
						}
						if ($row[10] == 2) {
							$sqlrt = "select tercero from tesoindustria where $row[4]=tesoindustria.id_industria";
						}
						if ($row[10] == 3) {
							$sqlrt = "select tercero from tesorecaudos where tesorecaudos.id_recaudo=$row[4]";
						}
						$rest = mysqli_query($linkbd, $sqlrt);
						$rowt = ($rest ? mysqli_fetch_row($rest) : null);
						$ntercero = buscatercero($rowt[0]);
						fputs($Descriptor1, "$row[0];;$row[2];$rowt[0];$ntercero;$row[8];$row[4];" . $tipos[$row[10] - 1] . ";$row[9]\r\n");
						if ($gidcta != "") {
							if ($gidcta == $row[0]) {
								$estilo = 'background-color:yellow';
							} else {
								$estilo = "";
							}
						} else {
							$estilo = "";
						}
						$idcta = "'$row[0]'";
						$numfil = "'$filas'";
						$filtro = "'$_POST[nombre]'";
						echo "
						<tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#40b3ff';\"
					onMouseOut=\"this.style.backgroundColor=anterior\" onDblClick=\"verUltimaPos($idcta, $numfil, $filtro)\" style='text-transform:uppercase; $estilo' >
							<td style='text-align:center;'	>$row[0]</td>
							<td>$row[11]</td>
							<td>$row[2]</td>
							<td>$row[16]</td>
							<td>$row[17]</td>
							<td style='text-align:right'>$ " . number_format($row[8], 2) . "</td>
							<td style='text-align:center'>$row[4]</td>
							<td>&nbsp;" . $tipos[$row[10] - 1] . "</td>";
						if ($row[9] == 'S') {
							echo "<td ><center><img src='imagenes/sema_verdeON.jpg' style='width:18px;'></center></td>";
						}
						if ($row[9] == 'N') {
							echo "<td ><center><img src='imagenes/sema_rojoON.jpg' style='width:18px;'></center></td>";
						}
						echo "
							<td style='text-align:center;'>
								<a onClick=\"verUltimaPos($idcta, $numfil, $filtro)\" style='cursor:pointer;'>
									<img src='imagenes/lupa02.png' style='width:18px' title='Ver'>
								</a>
							</td>
						</tr>";
						$con += 1;
						$aux = $iter;
						$iter = $iter2;
						$iter2 = $aux;
						$filas++;
					}
					echo "</table>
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
					echo "&nbsp;&nbsp;<a href='#'>$imagenforward</a>
									&nbsp;<a href='#'>$imagensforward</a>
							</td>
						</tr>
					</table>";
					?>
				</div>
			</div>
		</div>
	</form>
</body>

</html>
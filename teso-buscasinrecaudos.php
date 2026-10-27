<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

if (session_status() === PHP_SESSION_NONE) { session_start(); }
date_default_timezone_set("America/Bogota");
ini_set('max_execution_time', 3600);
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>:: IDEAL 10 - Tesorer&iacute;a</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
	<style>
		input[type='text'] {
			height: 30px;
		}

		input[type='search'] {
			height: 30px;
		}

		select {
			height: 30px;
		}
	</style>
	<script>
		function verUltimaPos(idcta, filas, filtro) {
			var scrtop = $('#divdet').scrollTop();
			var altura = $('#divdet').height();
			var numpag = $('#nummul').val();
			var limreg = $('#numres').val();
			if ((numpag <= 0) || (numpag == ""))
				numpag = 0;
			if ((limreg == 0) || (limreg == ""))
				limreg = 10;
			numpag++;
			location.href = "teso-editasinrecaudos.php?idrecaudo=" + idcta + "&scrtop=" + scrtop + "&totreg=" + filas + "&altura=" + altura + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
		}

		function crearexcel() {
			document.form2.action = "teso-buscasinrecaudosexcel.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function eliminar(idr) {
			if (confirm("Esta Seguro de Eliminar el Recibo de Caja")) {
				document.form2.oculto.value = 2;
				document.form2.var1.value = idr;
				document.form2.submit();
			}
		}

		function buscarbotonfiltro() {
			if ((document.form2.fechaini.value != "" && document.form2.fechafin.value == "") || (document.form2.fechaini.value == "" && document.form2.fechafin.value != "")) {
				alert("Falta digitar fecha");
			} else {
				document.getElementById('numpos').value = 0;
				document.getElementById('nummul').value = 0;
				document.form2.submit();
			}
		}
	</script>
	<?php

	$scrtop = @$_GET['scrtop'];
	if ($scrtop == "") $scrtop = 0;
	echo "<script>
				window.onload=function(){
					$('#divdet').scrollTop(" . $scrtop . ")
				}
			</script>";
	$gidcta = @$_GET['idcta'];
	if (isset($_GET['filtro']))
		$_POST['nombre'] = $_GET['filtro'];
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
			<button type="button" onClick="location.href='teso-sinrecaudos.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Agenda</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="crearexcel()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
				</svg>
			</button>
		</div>
	<form name="form2" method="post" action="teso-buscasinrecaudos.php">
		<div class="loading" id="divcarga"><span>Cargando...</span></div>
		<?php
		if (@$_GET['numpag'] != "") {
			if (@$_POST['oculto'] != 2) {
				$_POST['numres'] = $_GET['limreg'];
				$_POST['numpos'] = $_GET['limreg'] * ($_GET['numpag'] - 1);
				$_POST['nummul'] = $_GET['numpag'] - 1;
			}
		} else {
			if (@$_POST['nummul'] == "") {
				$_POST['numres'] = 10;
				$_POST['numpos'] = 0;
				$_POST['nummul'] = 0;
			}
		}
		if (@$_POST['oculto'] != '') {
			echo "<script>document.getElementById('divcarga').style.display='none';</script>";
		}
		?>
		<input type="hidden" name="numres" id="numres" value="<?php echo @$_POST['numres']; ?>" />
		<input type="hidden" name="numpos" id="numpos" value="<?php echo @$_POST['numpos']; ?>" />
		<input type="hidden" name="nummul" id="nummul" value="<?php echo @$_POST['nummul']; ?>" />
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="16">:. Buscar Recaudos </td>
				<td style="width:7%"><label class="boton02" onClick="location.href='teso-principal.php'">Cerrar</label></td>
			</tr>
			<tr>
				<td style="width:3.5cm" class="tamano01">Numero Liquidaci&oacute;n: </td>
				<td colspan="4"><input type="text" name="numero" id="numero" value="<?php echo @$_POST['numero']; ?>" style="width:100%" /></td>
				<td style="width:3.5cm" class="tamano01">Concepto Liquidaci&oacute;n: </td>
				<td colspan="4"><input type="text" name="concepto" id="concepto" value="<?php echo @$_POST['concepto']; ?>" style="width:100%" /></td>
				<td class="tamano01">Fecha inicial: </td>
				<td style="width:10%"><input type="search" name="fechaini" id="fc_1198971545" title="DD/MM/YYYY" placeholder="DD/MM/YYYY" value="<?php echo @$_POST['fechaini']; ?>" onchange="" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)" maxlength="10" style="width:75%">&nbsp;<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971545');" class="icobut" title="Calendario"></td>
				<td class="tamano01" style="width:3.5cm">Fecha final: </td>
				<td style="width:10%;"><input type="search" name="fechafin" id="fc_1198971546" title="DD/MM/YYYY" placeholder="DD/MM/YYYY" value="<?php echo @$_POST['fechafin']; ?>" onchange="" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)" maxlength="10" style="width:75%" />&nbsp;<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971546');" class="icobut" title="Calendario"></td>
				<td style="padding-bottom:1px"><em class="botonflecha" onClick="buscarbotonfiltro();">Buscar</em></td>
			</tr>
		</table>

		<input type="hidden" name="oculto" id="oculto" value="1" />
		<input type="hidden" name="var1" value="<?php echo @$_POST['var1']; ?>" />

		<div class="subpantallap" style="height:60%; width:99.6%; overflow-x:hidden;">
			<?php
			if (@$_POST['oculto'] == 2) {
				$sqlr = "SELECT * FROM tesosinrecaudos WHERE id_recaudo='" . $_POST['var1'] . "'";
				$resp = mysqli_query($linkbd, $sqlr);
				$row = ($resp ? mysqli_fetch_row($resp) : null);
				//********Comprobante contable en 000000000000
				$sqlr = "UPDATE comprobante_cab SET total_debito=0,total_credito=0,estado='0' WHERE tipo_comp='26' AND numerotipo='$row[0]'";
				mysqli_query($linkbd, $sqlr);
				$sqlr = "UPDATE comprobante_det SET valdebito=0,valcredito=0 WHERE id_comp='26 $row[0]'";
				mysqli_query($linkbd, $sqlr);
				$sqlr = "UPDATE tesosinrecaudos SET estado='N' WHERE id_recaudo=$row[0]";
				mysqli_query($linkbd, $sqlr);
			}

			$oculto = @$_POST['oculto'];

			$crit1 = "";
			$crit2 = "";
			$crit3 = "";

			if (@$_POST['numero'] != '') {
				$crit3 = "AND id_recaudo LIKE '" . $_POST['numero'] . "' ";
			}

			if (@$_POST['concepto'] != '') {
				$crit1 = "AND concepto LIKE '" . $_POST['concepto'] . "' ";
			}

			if (@$_POST['fechaini'] != '') {
				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechaini'], $fecha);
				$fechai = "$fecha[3]-$fecha[2]-$fecha[1]";
				if (@$_POST['fechafin'] != '') {
					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechafin'], $fecha);
					$fechaf = "$fecha[3]-$fecha[2]-$fecha[1]";
					$crit2 = "AND fecha BETWEEN '$fechai' AND '$fechaf'";
				} else {
					$fechaf = date("Y-m-d");
					$crit2 = "AND fecha BETWEEN '$fechai' AND '$fechaf'";
				}
			}

			//sacar el consecutivo 
			$sqlr = "SELECT * FROM tesosinrecaudos WHERE id_recaudo >-1 $crit1 $crit3 $crit2";
			$resp = mysqli_query($linkbd, $sqlr);
			$ntr = ($resp ? mysqli_num_rows($resp) : 0);

			$_POST['numtop'] = $ntr;

			$nuncilumnas = ceil($_POST['numtop'] / $_POST['numres']);

			$cond2 = "";

			if (@$_POST['numres'] != "-1") {
				$cond2 = "LIMIT " . $_POST['numpos'] . ", " . $_POST['numres'];
			}

			$sqlr = "SELECT * FROM tesosinrecaudos WHERE id_recaudo >-1 $crit1 $crit3 $crit2 ORDER BY id_recaudo DESC " . $cond2;

			$resp = mysqli_query($linkbd, $sqlr);

			$numcontrol = $_POST['nummul'] + 1;

			if ((@$nuncilumnas == @$numcontrol) || (@$_POST['numres'] == "-1")) {
				$imagenforward = "<img src='imagenes/forward02.png' style='width:17px'>";
				$imagensforward = "<img src='imagenes/skip_forward02.png' style='width:16px' >";
			} else {
				$imagenforward = "<img src='imagenes/forward01.png' style='width:17px' title='Siguiente' onClick='numsiguiente()'>";
				$imagensforward = "<img src='imagenes/skip_forward01.png' style='width:16px' title='Fin' onClick='saltocol(\"$nuncilumnas\")'>";
			}
			if ((@$_POST['numpos'] == 0) || (@$_POST['numres'] == "-1")) {
				$imagenback = "<img src='imagenes/back02.png' style='width:17px'>";
				$imagensback = "<img src='imagenes/skip_back02.png' style='width:16px'>";
			} else {
				$imagenback = "<img src='imagenes/back01.png' style='width:17px' title='Anterior' onClick='numanterior();'>";
				$imagensback = "<img src='imagenes/skip_back01.png' style='width:16px' title='Inicio' onClick='saltocol(\"1\")'>";
			}
			$con = 1;
			echo "
					<table class='inicio' align='center'>
						<tr>
							<td colspan='6' class='titulos'>.: Resultados Busqueda:</td>
							<td class='submenu'>
								<select name='renumres' id='renumres' onChange='cambionum();' style='width:100%'>
									<option value='10'";
			if (@$_POST['renumres'] == '10') {
				echo 'selected';
			}
			echo ">10</option>
									<option value='20'";
			if (@$_POST['renumres'] == '20') {
				echo 'selected';
			}
			echo ">20</option>
									<option value='30'";
			if (@$_POST['renumres'] == '30') {
				echo 'selected';
			}
			echo ">30</option>
									<option value='50'";
			if (@$_POST['renumres'] == '50') {
				echo 'selected';
			}
			echo ">50</option>
									<option value='100'";
			if (@$_POST['renumres'] == '100') {
				echo 'selected';
			}
			echo ">100</option>
									<option value='-1'";
			if (@$_POST['renumres'] == '-1') {
				echo 'selected';
			}
			echo ">Todos</option>
								</select>
							</td>
						</tr>
						<tr>
							<td colspan='7' id='RecEnc'>Recaudos encontrados: $ntr2</td>
						</tr>
						<tr>
							<td width='150' class='titulos2'>Codigo</td>
							<td class='titulos2'>Nombre</td>
							<td class='titulos2'>Fecha</td>
							<td class='titulos2'>Contribuyente</td>
							<td class='titulos2'>Estado</td>
							<td class='titulos2' width='5%'><center>Anular</td>
							<td class='titulos2' width='5%'><center>Ver</td>
						</tr>";
			$iter = 'saludo1a';
			$iter2 = 'saludo2';
			$filas = 1;

			if ($_POST['fechaini'] == '' && $_POST['fechafin'] == '' && $_POST['numero'] == '' && $_POST['concepto'] == '') {
				echo "
						<table class='inicio'>
							<tr>
								<td class='saludo1' style='text-align:center;width:100%;font-size:25px'>Utilice el filtro de busqueda</td>
							</tr>
						</table>";
				$nuncilumnas = 0;
			} elseif (($resp ? mysqli_num_rows($resp) : 0) == 0 || ($resp ? mysqli_num_rows($resp) : 0) == '0') {
				echo "
						<table class='inicio'>
							<tr>
								<td class='saludo1' style='text-align:center;width:100%;font-size:25px'>No hay resultados de su busqueda.</td>
							</tr>
						</table>";
			} else {
				while (@$row = mysqli_fetch_row(@$resp)) {
					$ntr2 = $ntr;

					echo "<script>document.getElementById('RecEnc').innerHTML = 'Recaudos encontrados: $ntr2'</script>";

					if ($gidcta != "") {
						if ($gidcta == $row[0]) {
							$estilo = 'background-color:#FF9';
						} else {
							$estilo = "";
						}
					} else {
						$estilo = "";
					}
					$idcta = "'" . $row[0] . "'";
					$numfil = "'" . $filas . "'";
					$filtro = "'" . @$_POST['nombre'] . "'";
					$nombreTercero = buscatercero($row[4]);

					echo "
							<tr class='$iter' onDblClick=\"verUltimaPos($idcta, $numfil, $filtro)\" style='text-transform:uppercase; $estilo'>
								<td>$row[0]</td>
								<td>$row[6]</td>
								<td>$row[2]</td>
								<td>$row[4]</td>";
					if ($row[7] == 'S') {
						echo "<td><center><img src='imagenes/confirm.png'></center></td>";
					}
					if ($row[7] == 'N') {
						echo "<td><center><img src='imagenes/cross.png'></center></td>";
					}
					if ($row[7] == 'P') {
						echo "<td ><center><img src='imagenes/dinero3.png'></center></td>";
					}
					if ($row[7] == 'S') {
						echo "<td style='text-align:center;'><a href='#' onClick=eliminar($row[0])><img src='imagenes/anular.png'></a></td>";
					}
					if ($row[7] == 'N' || $row[7] == 'P') {
						echo "<td ></td>";
					}
					if ($row[7] == "P") {

						$estado = 'Pago';
					} else {

						$estado = 'Anulado';
					}
					echo "<td style='text-align:center;'>
									<a onClick=\"verUltimaPos($idcta, $numfil, $filtro)\" style='cursor:pointer;'>
										<img src='imagenes/lupa02.png' style='width:18px' title='Ver'>
									</a>
								</td>
								<input type='hidden' name='codigo[]' value='$row[0]'>
								<input type='hidden' name='nom[]' value='$row[6]'>
								<input type='hidden' name='fecha[]' value='$row[2]'>
								<input type='hidden' name='nombreterce[]' value='$nombreTercero'>
								<input type='hidden' name='contri[]' value='$row[4]'>
								<input type='hidden' name='est[]' value='$estado'>
							</tr>";
					$con += 1;
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
					$filas++;
				}
			}

			echo "<script>document.getElementById('divcarga').style.display='none';</script>";
			echo "</table>
					<table class='inicio'>
						<tr>
							<td style='text-align:center;'>
								<a href='#'>$imagensback</a>&nbsp;
								<a href='#'>$imagenback</a>&nbsp;&nbsp;";
			if (@$nuncilumnas <= 9) {
				@$numfin = @$nuncilumnas;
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
			echo "		&nbsp;&nbsp;<a href='#'>$imagenforward</a>
											&nbsp;<a href='#'>$imagensforward</a>
							</td>
							
						</tr>
					</table>";
			?>
		</div>
	</form>
</body>

</html>
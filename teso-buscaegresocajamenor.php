<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$linkbd = conectar_v7();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 - Tesoreria</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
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
			location.href = "teso-egresocajamenorver.php?idegre=" + idcta + "&scrtop=" + scrtop + "&totreg=" + filas + "&altura=" + altura + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
		}

		function eliminar(idr) {
			if (confirm("Esta Seguro de Anular El Egreso No " + idr)) {
				document.form2.oculto.value = 2;
				document.form2.var1.value = idr;
				document.form2.submit();
			}
		}

		function pdf() {
			document.form2.action = "teso-pdfconsignaciones.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
	</script>
	<?php
	$scrtop = $_GET['scrtop'];
	if ($scrtop == "") {
		$scrtop = 0;
	}
	echo "<script> window.onload=function(){ $('#divdet').scrollTop(" . $scrtop . ") }</script>";
	$gidcta = $_GET['idcta'];
	if (isset($_GET['filtro']))
		$_POST['nombre'] = $_GET['filtro'];
	?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="location.href='teso-egresocajamenor.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="document.form2.submit();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="<?php echo paginasnuevas("teso"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="location.href='teso-gestioncajamenor.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<?php
	if ($_GET['numpag'] != "") {
		$oculto = $_POST['oculto'];
		if (\App\LegacyNumber::of($oculto) != 2) {
			$_POST['numres'] = $_GET['limreg'];
			$_POST['numpos'] = \App\LegacyNumber::of($_GET['limreg']) * (\App\LegacyNumber::of($_GET['numpag']) - 1);
			$_POST['nummul'] = \App\LegacyNumber::of($_GET['numpag']) - 1;
		}
	} else {
		if ($_POST['nummul'] == "") {
			$_POST['numres'] = 10;
			$_POST['numpos'] = 0;
			$_POST['nummul'] = 0;
		}
	}
	?>
	<form name="form2" method="post" action="teso-buscaegresocajamenor.php">
		<input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres']; ?>" />
		<input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos']; ?>" />
		<input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul']; ?>" />
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="3">:. Buscar Egresos Caja Menor</td>
				<td style="width:7%"><label class="boton02" onClick="location.href='teso-principal.php';">Cerrar</label></td>
			</tr>
			<tr style="height: 30px;">
				<td class="tamano01" style="width:4cm;">N&uacute;mero:</td>
				<td style="width:15%;"><input type="search" name="nombre" id="nombre" value="<?php echo $_POST['nombre']; ?>" style="width:98%;" class="tamano02" /></td>
				<td style="padding-bottom:4px"><em class="botonflecha" onClick="limbusquedas();">Buscar</em></td>
			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="1">
		<input type="hidden" name="var1" value=<?php echo $_POST['var1']; ?>>
		<div class="subpantallap" style="height:64.5%; width:99.6%; overflow-x:hidden;" id="divdet">
			<?php
			$crit1 = "";
			if ($_POST['nombre'] != "")
				$crit1 = "and concat_ws(' ', tesoegresosnomina.id_egreso, tesoegresosnomina.concepto) LIKE '%$_POST[nombre]%'";
			$sqlr = "SELECT id FROM tesoegresocajamenor ORDER BY id DESC";
			$resp = mysqli_query($linkbd, $sqlr);
			$ntr = ($resp ? mysqli_num_rows($resp) : 0);
			$_POST['numtop'] = $ntr;
			$nuncilumnas = ceil(\App\LegacyNumber::divide($_POST['numtop'], $_POST['numres']));
			$cond2 = "";
			if ($_POST['numres'] != "-1") {
				$cond2 = "LIMIT $_POST[numpos], $_POST[numres]";
			}
			$sqlr = "SELECT id,fecha,id_rp,tipo_egreso,tercero,detalle,valorpagar,estado FROM tesoegresocajamenor ORDER BY id DESC $cond2";
			$resp = mysqli_query($linkbd, $sqlr);
			$con = 1;
			$numcontrol = \App\LegacyNumber::of($_POST['nummul']) + 1;
			if (($nuncilumnas == $numcontrol) || ($_POST['numres'] == "-1")) {
				$imagenforward = "<img src='imagenes/forward02.png' class='icomen2n'/>";
				$imagensforward = "<img src='imagenes/skip_forward02.png' class='icomen1n'/>";
			} else {
				$imagenforward = "<img src='imagenes/forward01.png' class='icomen2' title='Siguiente' onClick='numsiguiente()'>";
				$imagensforward = "<img src='imagenes/skip_forward01.png' class='icomen1' title='Fin' onClick='saltocol(\"$nuncilumnas\")'/>";
			}
			if ((\App\LegacyNumber::of($_POST['numpos']) == 0) || ($_POST['numres'] == "-1")) {
				$imagenback = "<img src='imagenes/back02.png' class='icomen2n'>";
				$imagensback = "<img src='imagenes/skip_back02.png' class='icomen1n'/>";
			} else {
				$imagenback = "<img src='imagenes/back01.png' class='icomen2' title='Anterior' onClick='numanterior();'>";
				$imagensback = "<img src='imagenes/skip_back01.png' class='icomen1' title='Inicio' onClick='saltocol(\"1\")'/>";
			}
			$con = 1;
			echo "
				<table class='inicio' align='center' >
					<tr>
						<td colspan='8' class='titulos'>.: Resultados Busqueda:</td>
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
						<td colspan='9'>Pagos Encontrados: $ntr</td>
					</tr>
					<tr>
						<td  class='titulos2'>Egreso</td>
						<td class='titulos2'>Fecha</td>
						<td class='titulos2'>RP</td>
						<td class='titulos2'>Tipo</td>
						<td class='titulos2'>Nombre</td>
						<td class='titulos2'>Descipci&oacute;n</td>
						<td class='titulos2'>Valor</td>
						<td class='titulos2' width='5%'><center>Estado</td>
						<td class='titulos2' width='5%'><center>Anular</td>
					</tr>";
			$iter = 'zebra1';
			$iter2 = 'zebra2';
			$filas = 1;
			while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
				$ntr = buscatercero($row[11]);
				$banco = buscatercero(buscabanco($row[9]));
				if ($gidcta != "") {
					if ($gidcta == $row[0]) {
						$estilo = 'background-color:#FF9';
					} else {
						$estilo = "";
					}
				} else {
					$estilo = "";
				}
				$idcta = "$row[0]";
				$numfil = "$filas";
				$filtro = "$_POST[nombre]";
				if ($row[7] == 'S') {
					$imgsem = "src='imagenes/sema_verdeON.jpg' title='Activo'";
					$coloracti = "#0F0";
					$_POST['lswitch1'][$row[0]] = 0;
					$iconanu = "<img src='imagenes/anular.png' onClick=\"eliminar($row[0])\" class='icoop' title='Anular'/>";
				} else {
					$imgsem = "src='imagenes/sema_rojoON.jpg' title='Inactivo'";
					$coloracti = "#C00";
					$_POST['lswitch1'][$row[0]] = 1;
				}
				echo "
					<tr class='$iter' onDblClick=\"verUltimaPos('$idcta','$numfil','$filtro')\" style='text-transform:uppercase; $estilo' >
						<td>$row[0]</td>
						<td>$row[1]</td>
						<td>$row[2]</td>
						<td>$row[3]</td>
						<td>$$row[4]</td>
						<td>$row[5]</td>
						<td>$" . number_format((float) ($row[6] ?? 0), 2) . "</td>
						<td style='text-align:center;'><img $imgsem style='width:20px'/></td>
						<td style='text-align:center;'>$iconanu</td>
					</tr>";
				$con += 1;
				$filas++;
				$aux = $iter;
				$iter = $iter2;
				$iter2 = $aux;
			}
			echo "
				</table>
				<table class='inicio'>
					<tr style='height:20px'>
						<td style='text-align:center;'>
							$imagensback&nbsp;$imagenback&nbsp;&nbsp;";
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
					echo "<label onClick='saltocol(\"$numx\")'; style='color:#24D915' class='icomen3'> $numx </label>";
				} else {
					echo "<label onClick='saltocol(\"$numx\")'; style='color:#000000' class='icomen3'> $numx </label>";
				}
			}
			echo "		&nbsp;&nbsp;$imagenforward&nbsp;$imagensforward
							</td>
						</tr>
					</table>";

			?>
		</div>
	</form>
	</div>
	</div>
</body>

</html>
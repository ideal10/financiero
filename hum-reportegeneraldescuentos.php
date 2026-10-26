<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
require "validaciones.inc";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
	<meta name="viewport" content="user-scalable=no">
	<title>:: IDEAL 10 - Gesti&oacute;n humana</title>
	<title>:: Spid - Calidad</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function funordenar(var01) {
			if (document.getElementById('' + var01).value == 0) {
				document.getElementById('' + var01).value = 1;
			} else if (document.getElementById('' + var01).value == 1) {
				document.getElementById('' + var01).value = 2;
			} else {
				document.getElementById('' + var01).value = 0;
			}
			switch (var01) {
				case 'cel01':
					document.getElementById('cel02').value = 0;
					document.getElementById('cel03').value = 0
					document.getElementById('cel04').value = 0;
					document.getElementById('cel05').value = 0;
					break;
				case 'cel02':
					document.getElementById('cel01').value = 0;
					document.getElementById('cel03').value = 0;
					document.getElementById('cel04').value = 0;
					document.getElementById('cel05').value = 0;
					break;
				case 'cel03':
					document.getElementById('cel01').value = 0;
					document.getElementById('cel02').value = 0;
					document.getElementById('cel04').value = 0;
					document.getElementById('cel05').value = 0;
					break;
				case 'cel04':
					document.getElementById('cel01').value = 0;
					document.getElementById('cel02').value = 0;
					document.getElementById('cel03').value = 0;
					document.getElementById('cel05').value = 0;
					break;
				case 'cel05':
					document.getElementById('cel01').value = 0;
					document.getElementById('cel02').value = 0;
					document.getElementById('cel03').value = 0;
					document.getElementById('cel04').value = 0;
					break;
			}
			document.form2.submit();
		}

		function excell() {
			document.form2.action = "hum-reportegdesexcel.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("hum");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("hum"); ?></tr>
		<tr>
			<td colspan="3" class="cinta">
				<a class="mgbt"><img src="imagenes/add2.png" /></a>
				<a class="mgbt"><img src="imagenes/guardad.png" /></a>
				<a class="mgbt"><img src="imagenes/buscad.png" /></a>
				<a onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda" /></a>
				<a onClick="mypop=window.open('hum-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/nv.png" title="Nueva ventana"></a>
				<a onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="tooltip bottom mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a"></a>
				<a onClick='excell()' class="mgbt"><img src="imagenes/excel.png" title="Excel" /></a>
				<a href='hum-menunomina.php' class='mgbt'><img src='imagenes/iratras.png' title="Atr&aacute;s" /></a>
			</td>
		</tr>
	</table>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<form name="form2" method="post" action="">
		<?php
		if ($_POST['oculto'] == '') {
			$_POST['numres'] = 10;
			$_POST['numpos'] = $_POST['nummul'] = 0;
			$_POST['cel01'] = $_POST['cel02'] = $_POST['cel03'] = $_POST['cel04'] = $_POST['cel05'] = $_POST['cel06'] = $_POST['cel07'] = $_POST['cel08'] = 0;
		}
		?>
		<table class="inicio ancho">
			<tr>
				<td class="titulos" colspan="9">:: Descuentos a funcionarios </td>
				<td class="cerrar" style="width:7%" onClick="location.href='hum-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td class="saludo1" style="width:2cm;">N&deg; Nomina:</td>
				<td style="width:5%;"><input type="search" name="nomifill" id="nomifill" value="<?php echo $_POST['nomifill'] ?>" style="width:100%;height:30px;" /></td>
				<td class="saludo1" style="width:2cm;">N&deg; fecha:</td>
				<td style="width:10%;"><input type="text" name="fechai" id="fc_1198971545" title="DD/MM/YYYY" value="<?php echo $_POST['fechai']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" class="colordobleclik" autocomplete="off" onChange="ultimodiaMes();" onDblClick="displayCalendarFor('fc_1198971545');"></td>
				<td class="saludo1" style="width:2cm;">Descripci&oacute;n:</td>
				<td style="width:20%;"><input type="search" name="descfill" id="descfill" value="<?php echo $_POST['descfill'] ?>" style="width:100%;height:30px;" /></td>
				<td class="saludo1" style="width:2cm;">Funcionario:</td>
				<td style="width:20%;"><input type="search" name="funcfill" id="funcfill" value="<?php echo $_POST['funcfill'] ?>" style="width:100%;height:30px;" /></td>
				<td><em class="botonflechaverde" onClick="document.form2.submit();">Buscar</em></td>
			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="1" />
		<input type="hidden" name="cel01" id="cel01" value="<?php echo $_POST['cel01']; ?>" />
		<input type="hidden" name="cel02" id="cel02" value="<?php echo $_POST['cel02']; ?>" />
		<input type="hidden" name="cel03" id="cel03" value="<?php echo $_POST['cel03']; ?>" />
		<input type="hidden" name="cel04" id="cel04" value="<?php echo $_POST['cel04']; ?>" />
		<input type="hidden" name="cel05" id="cel05" value="<?php echo $_POST['cel05']; ?>" />
		<input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres']; ?>" />
		<input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos']; ?>" />
		<input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul']; ?>" />
		<div class="subpantalla" style="height:64.5%; width:99.6%; overflow-x:hidden;">
			<?php
			if ($_POST['oculto'] == "") {
			}
			if ($_POST['oculto']) {
				if ($_POST['nomifill'] != "") {
					$crit1 = "AND id_nom='" . $_POST['nomifill'] . "'";
				} else {
					$crit1 = "";
				}
				if ($_POST['descfill'] != "") {
					$crit2 = "AND descripcion LIKE '%" . $_POST['descfill'] . "%'";
				} else {
					$crit2 = "";
				}
				if ($_POST['funcfill'] != "") {
					$crit3 = "AND nombrefun LIKE '%" . $_POST['funcfill'] . "%'";
				} else {
					$crit3 = "";
				}
				if ($_POST['fechai'] != "") {
					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechai'], $fechatt);
					$fechaini = $fechatt[3] . "-" . $fechatt[2] . "-" . $fechatt[1];
					$crit4 = "AND fecha >= '$fechaini'";
				} else {
					$crit4 = "";
				}

				if ($_POST['cel01'] == 0) {
					$cl01 = 'titulos3';
					$ord01 = $ico01 = "";
				} else {
					$cl01 = 'celactiva';
					if ($_POST['cel01'] == 1) {
						$ord01 = "ORDER BY id_nom ASC";
						$ico01 = "<img src='imagenes/bullet_arrow_up.png' style='width:24px;'/>";
					} else {
						$ord01 = "ORDER BY id_nom DESC";
						$ico01 = "<img src='imagenes/bullet_arrow_down.png' style='width:24px;'/>";
					}
				}
				if ($_POST['cel02'] == 0) {
					$cl02 = 'titulos3';
					$ord02 = $ico02 = "";
				} else {
					$cl02 = 'celactiva';
					if ($_POST['cel02'] == 1) {
						$ord02 = "ORDER BY fecha ASC";
						$ico02 = "<img src='imagenes/bullet_arrow_up.png' style='width:24px;'/>";
					} else {
						$ord02 = "ORDER BY fecha DESC";
						$ico02 = "<img src='imagenes/bullet_arrow_down.png' style='width:24px;'/>";
					}
				}
				if ($_POST['cel03'] == 0) {
					$cl03 = 'titulos3';
					$ord03 = $ico03 = "";
				} else {
					$cl03 = 'celactiva';
					if ($_POST['cel03'] == 1) {
						$ord03 = "ORDER BY descripcion ASC";
						$ico03 = "<img src='imagenes/bullet_arrow_up.png' style='width:24px;'/>";
					} else {
						$ord03 = "ORDER BY descripcion DESC";
						$ico03 = "<img src='imagenes/bullet_arrow_down.png' style='width:24px;'/>";
					}
				}
				if ($_POST['cel04'] == 0) {
					$cl04 = 'titulos3';
					$ord04 = $ico04 = "";
				} else {
					$cl04 = 'celactiva';
					if ($_POST['cel04'] == 1) {
						$ord04 = "ORDER BY id ASC";
						$ico04 = "<img src='imagenes/bullet_arrow_up.png' style='width:24px;'/>";
					} else {
						$ord04 = "ORDER BY id DESC";
						$ico04 = "<img src='imagenes/bullet_arrow_down.png' style='width:24px;'/>";
					}
				}
				if ($_POST['cel05'] == 0) {
					$cl05 = 'titulos3';
					$ord05 = $ico05 = "";
				} else {
					$cl05 = 'celactiva';
					if ($_POST['cel05'] == 1) {
						$ord05 = " ORDER BY nombrefun ASC";
						$ico05 = "<img src='imagenes/bullet_arrow_up.png' style='width:24px;'/>";
					} else {
						$ord05 = " ORDER BY nombrefun DESC";
						$ico05 = "<img src='imagenes/bullet_arrow_down.png' style='width:24px;'/>";
					}
				}
				$sqlr = "SELECT * FROM vistadescuentosempleados WHERE tipo_des='DS' $crit1 $crit2 $crit3 $crit4 $ord01 $ord02 $ord03 $ord04 $ord05";
				$resp = mysqli_query($linkbd, $sqlr);
				$_POST['numtop'] = ($resp ? mysqli_num_rows($resp) : 0);
				$nuncilumnas = ceil($_POST['numtop'] / $_POST['numres']);
				if ($_POST['numres'] != "-1") {
					$cond2 = "LIMIT " . $_POST['numpos'] . ", " . $_POST['numres'];
				} else {
					$cond2 = "";
				}
				$sqlr = "SELECT * FROM vistadescuentosempleados WHERE tipo_des='DS' $crit1 $crit2 $crit3 $crit4 $ord01 $ord02 $ord03 $ord04 $ord05 $cond2";
				$resp = mysqli_query($linkbd, $sqlr);
				$numcontrol = $_POST['nummul'] + 1;
				if (($nuncilumnas == $numcontrol) || ($_POST['numres'] == "-1")) {
					$imagenforward = "<img src='imagenes/forward02.png' style='width:17px;cursor:default;'>";
					$imagensforward = "<img src='imagenes/skip_forward02.png' style='width:16px;cursor:default;' >";
				} else {
					$imagenforward = "<img src='imagenes/forward01.png' style='width:17px;cursor:pointer;' title='Siguiente' onClick='numsiguiente()'>";
					$imagensforward = "<img src='imagenes/skip_forward01.png' style='width:16px;cursor:pointer;' title='Fin' onClick='saltocol(\"$nuncilumnas\")'>";
				}
				if (($_POST['numpos'] == 0) || ($_POST['numres'] == "-1")) {
					$imagenback = "<img src='imagenes/back02.png' style='width:17px;cursor:default;'>";
					$imagensback = "<img src='imagenes/skip_back02.png' style='width:16px;cursor:default;'>";
				} else {
					$imagenback = "<img src='imagenes/back01.png' style='width:17px;cursor:pointer;' title='Anterior' onClick='numanterior();'>";
					$imagensback = "<img src='imagenes/skip_back01.png' style='width:16px;cursor:pointer;' title='Inicio' onClick='saltocol(\"1\")'>";
				}
				echo "
						<table class='inicio' align='center' >
							<tr>
								<td colspan='7' class='titulos'>.: Resultados b&uacute;squeda</td>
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
							<tr><td colspan='8'>Clientes Encontrados: $_POST[numtop]</td></tr>
							<tr>
								<th class='titulos3' style='width:5%;'>N&deg;</th>
								<th class='$cl01' style='width:8%;' onClick=\"funordenar('cel01');\">N&deg; Nomi $ico01</th>
								<th class='$cl02' style='width:10%;'onClick=\"funordenar('cel02');\">Fecha $ico02</th>
								<th class='$cl03' onClick=\"funordenar('cel03');\">Descripci&oacute;n $ico03</th>
								<th class='$cl04' style='width:8%;' onClick=\"funordenar('cel04');\">C&oacute;digo $ico04</th>
								<th class='$cl05' style='width:30%;' onClick=\"funordenar('cel05');\">Funcionario $ico05</th>
								<th class='titulos3' style='width:8%;'>Valor</th>
								<th class='titulos3' style='width:5%;'>N&deg; Cuota</th>
							</tr>";
				$iter = 'saludo1a';
				$iter2 = 'saludo2';
				$conta = 1;
				while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
					$nomdescr = $row[4];
					$nomfunci = $row[23];
					echo "
							<tr class='$iter'>
								<td>$conta</td>
								<td>$row[0]</td>
								<td>$row[3]</td>
								<td>$nomdescr</td>
								<td style='text-align:right;'>$row[1]&nbsp;&nbsp;</td>
								<td>$nomfunci</td>
								<td style='text-align:right;'>$" . number_format($row[5], 0, ',', '.') . "&nbsp;</td>
								<td style='text-align:right;'>$row[6]&nbsp;</td>
							</tr>";
					$conta += 1;
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
				}
				if ($_POST['numtop'] == 0) {
					echo "
							<table class='inicio'>
								<tr>
									<td class='saludo1' style='text-align:center;width:100%'><img src='imagenes\alert.png' style='width:25px'>No hay coincidencias en la b&uacute;squeda $tibusqueda<img src='imagenes\alert.png' style='width:25px'></td>
								</tr>
							</table>";
				}
				echo "
							</table>
							<table class='inicio'>
								<tr>
									<td style='text-align:center;'>
										<a>$imagensback</a>&nbsp;
										<a>$imagenback</a>&nbsp;&nbsp;";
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
						echo "<a onClick='saltocol(\"$numx\")'; style='color:#24D915;cursor:pointer;'> $numx </a>";
					} else {
						echo "<a onClick='saltocol(\"$numx\")'; style='color:#000000;cursor:pointer;'> $numx </a>";
					}
				}
				echo "			&nbsp;&nbsp;<a>$imagenforward</a>
										&nbsp;<a>$imagensforward</a>
									</td>
								</tr>
							</table>";
			}

			?>
		</div>
		<input type="hidden" name="numtop" id="numtop" value="<?php echo $_POST['numtop']; ?>" />
	</form>
</body>

</html>
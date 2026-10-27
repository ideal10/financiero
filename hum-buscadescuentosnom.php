<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require 'comun.inc';
require 'funciones.inc';
session_start();
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="ie=edge" />
	<title>:: IDEAL 10 - Gesti&oacute;n humana</title>
	<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css">
	<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css">
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css">
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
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
					var cotar = document.getElementById('cel01').value
					document.getElementById('celall').value = cotar + '0000';
					break;
				case 'cel02':
					document.getElementById('cel01').value = 0;
					document.getElementById('cel03').value = 0;
					document.getElementById('cel04').value = 0;
					document.getElementById('cel05').value = 0;
					var cotar = document.getElementById('cel02').value
					document.getElementById('celall').value = '0' + cotar + '000';
					break;
				case 'cel03':
					document.getElementById('cel01').value = 0;
					document.getElementById('cel02').value = 0;
					document.getElementById('cel04').value = 0;
					document.getElementById('cel05').value = 0;
					var cotar = document.getElementById('cel03').value
					document.getElementById('celall').value = '00' + cotar + '00';
					break;
				case 'cel04':
					document.getElementById('cel01').value = 0;
					document.getElementById('cel02').value = 0;
					document.getElementById('cel03').value = 0;
					document.getElementById('cel05').value = 0;
					var cotar = document.getElementById('cel04').value
					document.getElementById('celall').value = '000' + cotar + '0';
					break;
				case 'cel05':
					document.getElementById('cel01').value = 0;
					document.getElementById('cel02').value = 0;
					document.getElementById('cel03').value = 0;
					document.getElementById('cel04').value = 0;
					var cotar = document.getElementById('cel05').value
					document.getElementById('celall').value = '0000' + cotar;
					break;
			}
			document.form2.submit();
		}

		function excell() {
			document.form2.action = "hum-buscadescuentosnomexcel.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function verUltimaPos(idcta, filas, filtro) {
			var scrtop = $('#divdet').scrollTop();
			var altura = $('#divdet').height();
			var numpag = $('#nummul').val();
			var limreg = $('#numres').val();
			var numcelt = document.getElementById('celall').value;
			var fechaini = document.getElementById('fc_1198971545').value.replace(/\//gi, '');
			var fechafin = document.getElementById('fc_1198971546').value.replace(/\//gi, '');
			var filnum = document.getElementById('numero').value;
			if ((numpag <= 0) || (numpag == "")) {
				numpag = 0;
			}
			if ((limreg == 0) || (limreg == "")) {
				limreg = 10;
			}
			numpag++;
			location.href = "hum-editadescuentosnom.php?idr=" + idcta + "&scrtop=" + scrtop + "&totreg=" + filas + "&altura=" + altura + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro + "&numcelt=" + numcelt + "&feini=" + fechaini + "&fefin=" + fechafin + "&filnum=" + filnum;
		}
	</script>
	<?php
	titlepag();
	$scrtop = $_GET['scrtop'];
	if ($scrtop == "") {
		$scrtop = 0;
	}
	echo "<script> window.onload=function(){ $('#divdet').scrollTop(" . $scrtop . ")}</script>";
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
				barra_imagenes("hum");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("hum"); ?></tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" onClick="location.href='hum-descuentosnom.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('hum-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick='excell()' class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
				</svg>
			</button>
			<button type="button" onClick="location.href='hum-menunomina.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
	<form name="form2" method="post" action="hum-buscadescuentosnom.php">
		<?php
		if ($_GET['numpag'] != "") {
			if ($_POST['oculto'] == '') {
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
		if ($_POST['oculto'] == "") {
			if ($_POST['celall'] == "") {
				if ($_GET['numcelt'] == "") {
					$_POST['cel01'] = 2;
					$_POST['cel02'] = $_POST['cel03'] = $_POST['cel04'] = $_POST['cel05'] = 0;
					$_POST['celall'] = '20000';
				} else {
					$_POST['celall'] = $_GET['numcelt'];
					$_POST['cel01'] = substr($_POST['celall'], 0, 1);
					$_POST['cel02'] = substr($_POST['celall'], 1, 1);
					$_POST['cel03'] = substr($_POST['celall'], 2, 1);
					$_POST['cel04'] = substr($_POST['celall'], 3, 1);
					$_POST['cel05'] = substr($_POST['celall'], 4, 1);
				}
			}
			if ($_GET['feini'] != "") {
				$_POST['fecha'] = substr($_GET['feini'], 0, 2) . '/' . substr($_GET['feini'], 2, 2)  . '/' . substr($_GET['feini'], 4, 4);
				$_POST['fecha2'] = substr($_GET['fefin'], 0, 2) . '/' . substr($_GET['fefin'], 2, 2)  . '/' . substr($_GET['fefin'], 4, 4);
			}
			if ($_GET['filnum'] != "") {
				$_POST['numero'] = $_GET['filnum'];
			}
		}
		?>
		<table class="inicio ancho">
			<tr>
				<td class="titulos" colspan="8">.: Buscar descuentos de nomina</td>
				<td class="cerrar" style="width:7%" onClick="location.href='hum-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td class="tamano01" style="width:2.5cm;">Fecha Inicial:</td>
				<td style="width:10%;"><input type="text" name="fecha" value="<?php echo $_POST['fecha'] ?>" maxlength="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" style="width:100%;" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fc_1198971545');" class="colordobleclik" autocomplete="off" onChange=""></td>
				<td class="tamano01" style="width:2.5cm;">Fecha Final:</td>
				<td style="width:10%;"><input type="text" name="fecha2" value="<?php echo $_POST['fecha2'] ?>" maxlength="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971546" onKeyDown="mascara(this,'/',patron,true)" style="width:100%;" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fc_1198971546');" class="colordobleclik" autocomplete="off" onChange=""></td>
				<td class="tamano01" style="width:1.8cm;">CC/NIT:</td>
				<td style="width:8%;"><input type="search" name="numero" id="numero" value="<?php echo $_POST['numero']; ?>" style="width:100%;"></td>
				<td class="tamano01" style="width:2.5cm;">Funcionario: </td>
				<td style="width:25%;"><input type="search" name="nombre" id="nombre" value="<?php echo $_POST['nombre']; ?>" style="width:100%;"></td>
			</tr>
			<tr>
				<td class="tamano01" style="width:2.5cm;">Descripci&oacute;n: </td>
				<td colspan="4"><input type="search" name="descrip" id="descrip" value="<?php echo $_POST['descrip']; ?>" style="width:100%;"></td>
				<td colspan="2" style="padding-bottom:0px"><em class="botonflechaverde" onClick="document.form2.submit();">Buscar</em></td>
			</tr>
		</table>
		<input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres']; ?>" />
		<input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos']; ?>" />
		<input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul']; ?>" />
		<input type="hidden" name="cel01" id="cel01" value="<?php echo $_POST['cel01']; ?>" />
		<input type="hidden" name="cel02" id="cel02" value="<?php echo $_POST['cel02']; ?>" />
		<input type="hidden" name="cel03" id="cel03" value="<?php echo $_POST['cel03']; ?>" />
		<input type="hidden" name="cel04" id="cel04" value="<?php echo $_POST['cel04']; ?>" />
		<input type="hidden" name="cel05" id="cel05" value="<?php echo $_POST['cel05']; ?>" />
		<input type="hidden" name="celall" id="celall" value="<?php echo $_POST['celall']; ?>" />
		<input type="hidden" name="oculto" id="oculto" value="1">
		<div class="subpantallac5" style="height:59%; width:99.5%; overflow-x:hidden;" id="divdet">
			<?php
			$sqlr = "CREATE OR REPLACE VIEW humvistadescuentos AS SELECT T1.*, CONCAT(T2.apellido1,' ',T2.apellido2,' ',T2.nombre1,' ',T2.nombre2) AS nombrefun FROM humretenempleados T1 INNER JOIN terceros T2 ON T1.empleado = T2.cedulanit";
			mysqli_query($linkbd, $sqlr);
			if ($_POST['numero'] != "") {
				$crit1 = "AND empleado LIKE '%" . $_POST['numero'] . "%'";
			} else {
				$crit1 = "";
			}
			if ($_POST['nombre'] != "") {
				$crit2 = "AND nombrefun LIKE '%" . $_POST['nombre'] . "%'";
			} else {
				$crit2 = "";
			}
			if ($_POST['descrip'] != "") {
				$crit3 = "AND descripcion LIKE '%" . $_POST['descrip'] . "%'";
			} else {
				$crit3 = "";
			}
			if ($_POST['fecha'] != '') {
				$fech1 = explode("/", $_POST['fecha']);
				$fech2 = explode("/", $_POST['fecha2']);
				$f1 = $fech1[2] . "-" . $fech1[1] . "-" . $fech1[0];
				$f2 = $fech2[2] . "-" . $fech2[1] . "-" . $fech2[0];
				$crit4 = "AND fecha between '$f1' AND '$f2'";
			} else {
				$crit4 = "";
			}
			if ($_POST['cel01'] == 0) {
				$cl01 = 'titulos3';
				$ord01 = $ico01 = "";
			} else {
				$cl01 = 'celactiva';
				if ($_POST['cel01'] == 1) {
					$ord01 = "ORDER BY id ASC";
					$ico01 = "<img src='imagenes/bullet_arrow_up.png' style='width:24px;'/>";
				} else {
					$ord01 = "ORDER BY id DESC";
					$ico01 = "<img src='imagenes/bullet_arrow_down.png' style='width:24px;'/>";
				}
			}
			if ($_POST['cel02'] == 0) {
				$cl02 = 'titulos3';
				$ord02 = $ico02 = "";
			} else {
				$cl02 = 'celactiva';
				if ($_POST['cel02'] == 1) {
					$ord02 = "ORDER BY descripcion ASC";
					$ico02 = "<img src='imagenes/bullet_arrow_up.png' style='width:24px;'/>";
				} else {
					$ord02 = "ORDER BY descripcion DESC";
					$ico02 = "<img src='imagenes/bullet_arrow_down.png' style='width:24px;'/>";
				}
			}
			if ($_POST['cel03'] == 0) {
				$cl03 = 'titulos3';
				$ord03 = $ico03 = "";
			} else {
				$cl03 = 'celactiva';
				if ($_POST['cel03'] == 1) {
					$ord03 = "ORDER BY empleado ASC";
					$ico03 = "<img src='imagenes/bullet_arrow_up.png' style='width:24px;'/>";
				} else {
					$ord03 = "ORDER BY empleado DESC";
					$ico03 = "<img src='imagenes/bullet_arrow_down.png' style='width:24px;'/>";
				}
			}
			if ($_POST['cel04'] == 0) {
				$cl04 = 'titulos3';
				$ord04 = $ico04 = "";
			} else {
				$cl04 = 'celactiva';
				if ($_POST['cel04'] == 1) {
					$ord04 = "ORDER BY nombrefun ASC";
					$ico04 = "<img src='imagenes/bullet_arrow_up.png' style='width:24px;'/>";
				} else {
					$ord04 = "ORDER BY nombrefun DESC";
					$ico04 = "<img src='imagenes/bullet_arrow_down.png' style='width:24px;'/>";
				}
			}
			if ($_POST['cel05'] == 0) {
				$cl05 = 'titulos3';
				$ord05 = $ico05 = "";
			} else {
				$cl05 = 'celactiva';
				if ($_POST['cel05'] == 1) {
					$ord05 = " ORDER BY fecha ASC";
					$ico05 = "<img src='imagenes/bullet_arrow_up.png' style='width:24px;'/>";
				} else {
					$ord05 = " ORDER BY fecha DESC";
					$ico05 = "<img src='imagenes/bullet_arrow_down.png' style='width:24px;'/>";
				}
			}
			$sqlr = "SELECT * FROM humvistadescuentos WHERE estado <> '' $crit1 $crit2 $crit3 $crit4";
			$resp = mysqli_query($linkbd, $sqlr);
			$_POST['numtop'] = mysqli_num_rows($resp);
			$nuncilumnas = ceil($_POST['numtop'] / $_POST['numres']);
			if ($_POST['numres'] != "-1") {
				$cond2 = "LIMIT " . $_POST['numpos'] . ", " . $_POST['numres'];
			} else {
				$cond2 = "";
			}
			$sqlr = "SELECT * FROM humvistadescuentos WHERE estado <> '' $crit1 $crit2 $crit3 $crit4 $ord01 $ord02 $ord03 $ord04 $ord05 $cond2";
			$resp = mysqli_query($linkbd, $sqlr);
			$ntr = mysqli_num_rows($resp);
			$con = 1;
			$numcontrol = $_POST['nummul'] + 1;
			if ($nuncilumnas == $numcontrol) {
				$imagenforward = "<img src='imagenes/forward02.png' style='width:17px'>";
				$imagensforward = "<img src='imagenes/skip_forward02.png' style='width:16px'>";
			} else {
				$imagenforward = "<img src='imagenes/forward01.png' style='width:17px' title='Siguiente' onClick='numsiguiente()'>";
				$imagensforward = "<img src='imagenes/skip_forward01.png' style='width:16px' title='Fin' onClick='saltocol(\"$nuncilumnas\")'>";
			}
			if ($_POST['numpos'] == 0) {
				$imagenback = "<img src='imagenes/back02.png' style='width:17px'>";
				$imagensback = "<img src='imagenes/skip_back02.png' style='width:16px'>";
			} else {
				$imagenback = "<img src='imagenes/back01.png' style='width:17px' title='Anterior' onClick='numanterior();'>";
				$imagensback = "<img src='imagenes/skip_back01.png' style='width:16px' title='Inicio' onClick='saltocol(\"1\")'>";
			}
			echo "
					<table class='inicio' align='center' id='columns'>
						<tr>
							<td colspan='9' class='titulos'>.: Resultados b&uacute;squeda:</td>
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
						<tr><td colspan='10'>Variables Encontradas: " . $_POST['numtop'] . "</td></tr>
						<tr>
							<th class='$cl01' style='width:5%;' onClick=\"funordenar('cel01');\">C&oacute;digo $ico01</th>
							<th class='$cl02' onClick=\"funordenar('cel02');\">Descripci&oacute;n $ico02</th>
							<th class='$cl03' style='width:8%;' onClick=\"funordenar('cel03');\">CC/Nit $ico03</th>
							<th class='$cl04' onClick=\"funordenar('cel04');\">Empleado $ico04</th>
							<th class='$cl05' style='width:8%;' onClick=\"funordenar('cel05');\">Fecha $ico05</th>
							<th class='titulos3' style='width:8%;'>Valor</th>
							<th class='titulos3' style='width:8%;'>Valor Cuota</th>
							<th class='titulos3' style='width:5%;'>Cuotas Faltantes</th>
							<th class='titulos3' style='width:5%;'>Total Cuotas</th>
							<th class='titulos3' style='width:5%;'>Estado</th>
						</tr>";
			$iter = 'saludo1a';
			$iter2 = 'saludo2';
			while ($row = mysqli_fetch_row($resp)) {
				$con2 = $con + $_POST['numpos'];
				$sqlrct = "SELECT COUNT(1) FROM humnominaretenemp WHERE id = '$row[0]' AND estado = 'P' AND tipo_des = 'DS'";
				$resct = mysqli_query($linkbd, $sqlrct);
				$rowct = mysqli_fetch_row($resct);
				$cuotaf = $row[6] - $rowct[0];
				$estadopg = "";
				if ($cuotaf == 0 && $row[10] == 'H') {
					$sqlrct = "UPDATE humretenempleados SET estado = 'P', habilitado = 'D' WHERE id = '$row[0]'";
					mysqli_query($linkbd, $sqlrct);
					$estadopg = "S";
				}
				if ($row[9] == 'P' || $estadopg == "S") {
					$imgsem = "src='imagenes/sema_azul1ON.jpg' title='Paga'";
				} elseif ($row[10] == 'H') {
					$imgsem = "src='imagenes/sema_verdeON.jpg' title='Activo'";
				} else {
					$imgsem = "src='imagenes/sema_rojoON.jpg' title='Inactiva'";
				}
				$nomdesc = $row[1];
				$nemp = $row[11];
				$fechar = date('d-m-Y', strtotime($row[3]));
				if ($gidcta != "") {
					if ($gidcta == $row[0]) {
						$estilo = 'background-color:yellow';
					} else {
						$estilo = "";
					}
				} else {
					$estilo = "";
				}
				$idcta = $row[0];
				$numfil = $filas;
				$filtro = $_POST['nombre'];
				echo "
						<tr class='$iter' onDblClick=\"verUltimaPos('$idcta','$numfil','$filtro')\" style='text-transform:uppercase; $estilo' id='$row[0]'>
							<td>$row[0]</td>
							<td>$nomdesc</td>
							<td>$row[4]</td>
							<td>$nemp</td>
							<td>$fechar</td>
							<td style='text-align:right;'>$" . number_format($row[5]) . "</td>
							<td style='text-align:right;'>$" . number_format($row[8]) . "</td>
							<td style='text-align:center;'>$cuotaf</td>
							<td style='text-align:center;'>$row[6]</td>
							<td style='text-align:center;'><img $imgsem style='width:20px'/></td>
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
			echo "		&nbsp;&nbsp;<a href='#'>$imagenforward</a>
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
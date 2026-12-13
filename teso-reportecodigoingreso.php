<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";
require "conversor.php";
require "validaciones.inc";

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

if (session_status() === PHP_SESSION_NONE) { session_start(); }
date_default_timezone_set("America/Bogota");
$_POST['oculto2'] = $_GET['oculto2'];
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 SAS - Tesoreria</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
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
			location.href = "teso-reportecodigoingreso.php?idr=" + idcta + "&numpag=" + numpag + "&h=1";
		}

		function cambioswitch(id, valor) {
			if (valor == 0) {
				if (confirm("Desea activar Estado")) {
					document.form2.cambioestado.value = "1";
				} else {
					document.form2.nocambioestado.value = "1"
				}
			} else {
				if (confirm("Desea Desactivar Estado")) {
					document.form2.cambioestado.value = "0";
				} else {
					document.form2.nocambioestado.value = "0";
				}
			}
			document.form2.idestado.value = id;
			document.form2.submit();
		}
	</script>
	<script src="css/calendario.js"></script>
	<script>
		function anular(actdes, descri) {
			if (confirm("Esta Seguro desea Desactivar: " + descri)) {
				document.getElementById("ocules").value = "2";
				document.getElementById("actdes").value = actdes;
				document.form2.submit();
			}
		}

		function activar(actdes, descri) {
			if (confirm("Esta Seguro desea Activar: " + descri)) {
				document.getElementById("ocules").value = "3";
				document.getElementById("actdes").value = actdes;
				document.form2.submit();
			}
		}

		function crearexcel() {
			document.form2.action = "teso-reportecodigoingresoxls.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function iratras() {
			<?php if (!isset($_GET['h']) ||  \App\LegacyNumber::of($_GET['h']) == 0) { ?>
				location.href = "teso-informestesoreria.php";
			<?php } else { ?>
				var id = '<?php echo $_GET['idr']; ?>';
				location.href = "teso-reportecodigoingreso.php?idcta=" + id;
			<?php } ?>
		}
	</script>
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
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='teso-ingresos.php'" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="crearexcel()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
				</svg>
			</button>
			<button type="button" onclick="iratras()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
	if (!isset($_GET['h']) ||  \App\LegacyNumber::of($_GET['h']) == 0) {
	?>
		<form name="form2" method="post" action="teso-reportecodigoingreso.php?oculto2=1">
			<input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres']; ?>" />
			<input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos']; ?>" />
			<input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul']; ?>" />
			<input type="hidden" name="oculto2" id="oculto2" value="<?php echo $_POST['oculto2']; ?>">
			<input type="hidden" name="cambioestado" id="cambioestado" value="<?php echo $_POST['cambioestado']; ?>">
			<input type="hidden" name="nocambioestado" id="nocambioestado" value="<?php echo $_POST['nocambioestado']; ?>">
			<input type="hidden" name="idestado" id="idestado" value="<?php echo $_POST['idestado']; ?>">
			<?php
			if ($_POST['oculto2'] == "") {
				$_POST['oculto2'] = "0";
				$_POST['cambioestado'] = "";
				$_POST['nocambioestado'] = "";
			}
			//*****************************************************************
			if ($_POST['cambioestado'] != "") {
				if ($_POST['cambioestado'] == "1") {
					$sqlr = "UPDATE tesoingresos SET estado='S' WHERE codigo='" . $_POST['idestado'] . "'";
					mysqli_query($linkbd, $sqlr);
				} else {
					$sqlr = "UPDATE tesoingresos SET estado='N' WHERE codigo='" . $_POST['idestado'] . "'";
					mysqli_query($linkbd, $sqlr);
				}
			}
			//*****************************************************************
			if ($_POST['nocambioestado'] != "") {
				if ($_POST['nocambioestado'] == "1") {
					$_POST['lswitch1'][$_POST['idestado']] = 1;
				} else {
					$_POST['lswitch1'][$_POST['idestado']] = 0;
				}
				$_POST['nocambioestado'] = "";
			}

			?>
			<table class="inicio" align="center">
				<tr>
					<td class="titulos" colspan="2">:. Buscar Ingresos </td>
					<td style="width:7%" class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
				</tr>
				<tr>
					<td style="width:3.5cm" class="saludo1">:. C&oacutedigo o Nombre:</td>
					<td style="width:80%">
						<input name="nombre" type="text" style="width:50%" value="<?php echo $_POST['nombre']; ?>">
						<input name="oculto" id="oculto" type="hidden" value="1">
					</td>
					<td style="width:7%"></td>
				</tr>
			</table>
			<div class="subpantallac5" style="height:69%; width:99.6%; margin-top:0px; overflow-x:hidden" id="divdet">
				<?php
				$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
				$oculto = $_POST['oculto'];
				if ($_POST['ocules'] == "2") {
					$sqla = "UPDATE tesoingresos SET estado='N' WHERE codigo='$_POST[actdes]'";
					mysqli_query($linkbd, $sqla);
					$_POST['ocules'] = "1";
				}
				if ($_POST['ocules'] == "3") {
					$sqla = "UPDATE tesoingresos SET estado='S' WHERE codigo='$_POST[actdes]'";
					mysqli_query($linkbd, $sqla);
					$_POST['ocules'] = "1";
				}

				$crit1 = "";
				if ($_POST['nombre'] != "")
					$crit1 = "and concat_ws(' ', codigo, nombre) LIKE '%$_POST[nombre]%'";
				//sacar el consecutivo 
				$sqlr = "select * from tesoingresos where tesoingresos.estado<>'' " . $crit1 . " order by tesoingresos.codigo ";
				$resp = mysqli_query($linkbd, $sqlr);
				$ntr = ($resp ? mysqli_num_rows($resp) : 0);
				$_POST['numtop'] = $ntr;
				$nuncilumnas = ceil(\App\LegacyNumber::divide($_POST['numtop'], $_POST['numres']));

				$cond2 = "";
				if ($_POST['numres'] != "-1") {
					$cond2 = "LIMIT $_POST[numpos], $_POST[numres]";
				}
				$sqlr = "SELECT * FROM tesoingresos where tesoingresos.estado<>'' " . $crit1 . " order by tesoingresos.codigo $cond2";
				$resp = mysqli_query($linkbd, $sqlr);
				$con = 1;
				$numcontrol = \App\LegacyNumber::of($_POST['nummul']) + 1;
				if (($nuncilumnas == $numcontrol) || ($_POST['numres'] == "-1")) {
					$imagenforward = "<img src='imagenes/forward02.png' style='width:17px'>";
					$imagensforward = "<img src='imagenes/skip_forward02.png' style='width:16px' >";
				} else {
					$imagenforward = "<img src='imagenes/forward01.png' style='width:17px' title='Siguiente' onClick='numsiguiente()'>";
					$imagensforward = "<img src='imagenes/skip_forward01.png' style='width:16px' title='Fin' onClick='saltocol(\"$nuncilumnas\")'>";
				}
				if ((\App\LegacyNumber::of($_POST['numpos']) == 0) || ($_POST['numres'] == "-1")) {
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
	                                    <td colspan='4' class='titulos'>.: Resultados Busqueda:</td>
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
	                                    <td colspan='7'>Ingresos Encontrados: $ntr</td>
	                                </tr>
	                                <tr>
	                                    <td width='150' class='titulos2'>Codigo</td>
	                                    <td class='titulos2'>Nombre</td>
	                                    <td class='titulos2'>Presupuesto</td>
	                                    <td class='titulos2'>Concepto</td>
	                                    <td class='titulos2' style=\"width:5%; text-align:center;\">Estado</td>
	                                </tr>";
				$iter = 'saludo1a';
				$iter2 = 'saludo2';
				$filas = 1;
				while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
					$sqlr2 = "select *from tesoingresos_det where tesoingresos_det.estado='S' and tesoingresos_det.codigo='$row[0]' and tesoingresos_det.modulo=4 and tesoingresos_det.vigencia='$vigusu'";
					$resp2 = mysqli_query($linkbd, $sqlr2);
					$row2 = ($resp2 ? mysqli_fetch_row($resp2) : null);
					$concep = $row2[2];
					$cp = $row2[6];
					if ($row[3] == "S") {
						$imgsem = "src='imagenes/sema_verdeON.jpg' title='Activo'";
						$coloracti = "#0F0";
						$_POST['lswitch1'] = 1;
					} else {
						$imgsem = "src='imagenes/sema_rojoON.jpg' title='Inactivo'";
						$coloracti = "#C00";
						$_POST['lswitch1'] = 0;
					}
					if ($gidcta != "") {
						if ($gidcta == $row[0]) {
							$estilo = 'background-color:yellow';
						} else {
							$estilo = "";
						}
					} else {
						$estilo = "";
					}
					$idcta = "'" . $row[0] . "'";
					$numfil = "'" . $filas . "'";
					$filtro = "'" . $_POST['nombre'] . "'";
					$change = "<img src='imagenes/candado.png' style='width: 20px; 20px' />";
					$fondo = "";
					echo "<tr class='$iter' onDblClick=\"verUltimaPos($idcta, $numfil, $filtro)\" style='text-transform:uppercase; $estilo' >
		                                <td>$row[0]</td>
		                                <td>$row[1]</td>
		                                <td>$cp</td>
		                                <td>$concep</td>
		                                <td style='text-align:center;'><img $imgsem style='width:18px' ></td>";
					$idcta = "'" . $row[0] . "'";
					$numfil = "'" . $filas . "'";
					echo "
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
				echo "		&nbsp;&nbsp;<a href='#'>$imagenforward</a>
										&nbsp;<a href='#'>$imagensforward</a>
									</td>
								</tr>
							</table>";
				?>
			</div>
			<input type="hidden" name="ocules" id="ocules" value="<?php echo $_POST['ocules']; ?>">
			<input type="hidden" name="actdes" id="actdes" value="<?php echo $_POST['actdes']; ?>">
		</form>
	<?php
	} else {
	?>
		<tr>
			<td colspan="3" class="tablaprin">
				<form name="form2" method="post" action="<?php echo $_SERVER["REQUEST_URI"]; ?>">
					<table class="inicio" align="center">
						<tr>
							<td class="titulos" colspan="8">:. Buscar Recibos de Caja</td>
							<td width="139" class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
						</tr>
						<tr>
							<td class="saludo1">Tipo de Recaudo:</td>
							<td style="width:25%;">
								<select name="tiporec" style="width:100%;" onKeyUp='return tabular(event,this)' onchange="validar()">
									<option value=""> Seleccione ...</option>
									<option value="1" <?php if ($_POST['tiporec'] == '1') {
															echo 'selected';
														} ?>>Predial</option>
									<option value="2" <?php if ($_POST['tiporec'] == '2') {
															echo 'selected';
														} ?>>Industria y Comercio</option>
									<option value="3" <?php if ($_POST['tiporec'] == '3') {
															echo 'selected';
														} ?>>Otros Recaudos</option>
								</select>
								<input name="clasecomp" type="hidden" value="<?php echo $_POST['clasecomp'] ?>">
							</td>
							<td class="saludo1">Fecha Inicial:</td>
							<td><input type="hidden" value="<?php echo ${$vigusu} ?>" name="vigencias">
								<input name="fecha1" type="text" id="fc_1198971545" title="DD/MM/YYYY" size="10" value="<?php echo $_POST['fecha1']; ?>" onchange="" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10"> <a href="#" onClick="displayCalendarFor('fc_1198971545');"><img src="imagenes/calendario04.png" style="width:20px" align="absmiddle" border="0"></a>
							</td>
							<td class="saludo1">Fecha Final: </td>
							<td><input name="fecha2" type="text" id="fc_1198971546" title="DD/MM/YYYY" size="10" value="<?php echo $_POST['fecha2']; ?>" onchange="" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10"> <a href="#" onClick="displayCalendarFor('fc_1198971546');"><img src="imagenes/calendario04.png" style="width:20px" align="absmiddle" border="0"></a> <input type="button" name="generar" value="Generar" onClick="document.form2.submit()"> <input type="hidden" value="1" name="oculto"></td>
						</tr>
					</table>
					<div class="subpantallap">
						<?php
						$oculto = $_POST['oculto'];
						$fechaf = cambiar_fecha($_POST['fecha1']);
						$fechaf2 = cambiar_fecha($_POST['fecha2']);
						$crit1 = " ";
						$crit2 = " ";
						$crit20 = "";
						$crit21 = "";
						if ($_POST['tiporec'] != "") {
							$crit1 = " AND T2.tipo='$_POST[tiporec]' ";
						}
						if ($_POST['fecha1'] != "" && $_POST['fecha2'] != "") {
							$crit2 = " AND T2.fecha between '$fechaf' AND '$fechaf2' ";
						}
						//sacar el consecutivo 
						$sqlr = "SELECT DISTINCT T2.fecha,T2.id_recibos,T2.id_recaudo as liquidacion,T2.descripcion,T1.valor,T2.estado, T3.tercero FROM tesoreciboscaja_det T1 INNER JOIN tesoreciboscaja T2 ON T1.id_recibos=T2.id_recibos INNER JOIN tesorecaudos T3 ON T3.id_recaudo = T2.id_recaudo WHERE T1.ingreso='$_GET[idr]' AND T2.estado='S'" . $crit1 . $crit2;
						$resp = view($sqlr);
						$ntr = count(is_array($resp ?? null) ? $resp : []);
						$con = 1;
						echo "
						<table class='inicio' align='center' >
							<tr>
								<td colspan='11' class='titulos'>.: Resultados Busqueda:</td>
							</tr>
							<tr>
								<td colspan='11' class='saludo3'>Recibos de caja Encontrados: " . ($ntr + $ntr2 + $ntr3 + $ntr4) . "</td>
							</tr>
							<tr>
								<td class='titulos2'>Item</td>
								<td class='titulos2'>No Recibo</td>
								<td class='titulos2'>Fecha</td>
								<td class='titulos2'>Tercero</td>
								<td class='titulos2'>Nombre Tercero</td>
								<td class='titulos2'>Descripcion</td>
								<td class='titulos2'>No Liquidacion</td>
								<td class='titulos2'>Valor</td>
								<td class='titulos2' width='3%'><center>Estado</td>
							</tr>";
						//echo "nr:".$nr;
						$iter = 'saludo1';
						$iter2 = 'saludo2';
						$valortotal = 0;
						foreach ($resp as $key => $row) {
							$nombreTercero = buscatercero($row['tercero']);
							if ($row['estado'] == 'S') {
								$imgsem = "src='imagenes/sema_verdeON.jpg' title='Activo'";
								if ($row['estado'] == 'N') {
									$imgsem = "src='imagenes/sema_rojoON.jpg' title='Inactivo'";
								}
							}
							echo "
									<input type='hidden' name='item[]' value='$con'/>
									<input type='hidden' name='id_recibos[]' value='$row[id_recibos]'/>
									<input type='hidden' name='fecha[]' value='$row[fecha]'/>
									<input type='hidden' name='tercero[]' value='$row[tercero]'/>
									<input type='hidden' name='nombreTercero[]' value='$nombreTercero'/>
									<input type='hidden' name='descripcion[]' value='$row[descripcion]'/>
									<input type='hidden' name='liquidacion[]' value='$row[liquidacion]'/>
									<input type='hidden' name='valor[]' value='$row[valor]'/>
									<input type='hidden' name='estado[]' value='$row[estado]'/>
									<tr class='$iter'>
										<td>$con</td>
										<td>$row[id_recibos]</td>
										<td>$row[fecha]</td>
										<td>$row[tercero]</td>
                                        <td>$nombreTercero</td>
										<td>$row[descripcion]</td>
										<td>$row[liquidacion]</td>
										<td>" . number_format((float) ($row['valor'] ?? 0), 0) . "</td>
										<td style='text-align:center;'><img $imgsem style='width:18px' ></td>
									</tr>";
							$valortotal += $row['valor'];
							$con += 1;
							$aux = $iter;
							$iter = $iter2;
							$iter2 = $aux;
						}
						echo "<tr class='$iter'>
									<td colspan='6'>
									</td>
									<td >
										Total:
									</td>
									<td >
										<input type='hidden' name='valtotal' value='$valortotal'>" . number_format((float) ($valortotal ?? 0), 0) . "
									</td>
									<td >
									</td>
								</tr>
							</table>";

						?>
					</div>
				</form>
			</td>
		</tr>
	<?php
	}
	?>
	</div>
	</div>
</body>

</html>
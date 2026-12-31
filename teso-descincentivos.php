<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
/**
 * RETIRED - predial retirement (gen-1 -> AMS).
 * Superseded by AMS Predial > Estatutos prediales (ams-treasury/property_tax/settings/statutes).
 * Kept in place because menu options are not moved; writes are blocked by
 * Modules\Tesoreria\ImpuestoPredial\RetiredScreen. Do not extend or reuse.
 */
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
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
	<title>IDEAL 10 - Tesoreria</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo filemtime('JQuery/jquery-2.1.4.min.js'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script>
		function despliegamodal2(_valor) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				document.getElementById('ventana2').src = "cuentas-ventana01.php";
			}
		}

		function despliegamodalm(_valor, _tip, mensa, pregunta) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
			} else {
				switch (_tip) {
					case "1":
						document.getElementById('ventanam').src = "ventana-mensaje1.php?titulos=" + mensa;
						break;
					case "2":
						document.getElementById('ventanam').src = "ventana-mensaje3.php?titulos=" + mensa;
						break;
					case "3":
						document.getElementById('ventanam').src = "ventana-mensaje2.php?titulos=" + mensa;
						break;
					case "4":
						document.getElementById('ventanam').src = "ventana-consulta1.php?titulos=" + mensa + "&idresp=" + pregunta;
						break;
				}
			}
		}

		function funcionmensaje() {
			document.location.href = "";
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.form2.oculto.value = 2;
					document.form2.submit();
					break;
			}
		}

		function buscacta(e) {
			if (document.form2.cuenta.value != "") {
				document.form2.bc.value = '1';
				document.form2.submit();
			}
		}

		function validar() {
			document.form2.submit();
		}

		function guardar() {
			var validacion01 = document.form2.nombre.value;
			var validacion02 = document.form2.ingreso.value;
			var validacion03 = document.form2.cuenta.value;
			var validacion04 = document.form2.codigo.value;
			if (validacion01.trim() != '' && validacion02.trim() != '' && validacion03.trim() != '' && validacion04.trim() != '') {
				despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
			} else {
				despliegamodalm('visible', '2', 'Falta informaci�n para guardar');
			}
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="location.href='teso-descincentivos.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onClick="location.href='teso-buscadescincentivos.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<form name="form2" method="post" action="">
		<?php
		$vigencia = date('Y');
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
		$vigencia = $vigusu;
		if (!$_POST['oculto']) {
			$_POST['porcentaje1'] = 0;
			$_POST['porcentaje2'] = 0;
			$_POST['porcentaje3'] = 0;
			$_POST['porcentaje4'] = 0;
			$_POST['porcentaje5'] = 0;
			$_POST['porcentaje6'] = 0;
			$_POST['valor'] = 0;
		}
		?>
		<div id="bgventanamodalm" class="bgventanamodalm">
			<div id="ventanamodalm" class="ventanamodalm">
				<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
				</IFRAME>
			</div>
		</div>
		<?php
		//**** busca cuenta
		if ($_POST['bc'] != '') {
			$nresul = buscacuenta($_POST['cuenta']);
			if ($nresul != '') {
				$_POST['ncuenta'] = $nresul;
			} else {
				$_POST['ncuenta'] = "";
			}
		}
		?>
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="8"> Parametrizar Descuento Incentivo</td>
				<td class="cerrar" style="width:7%" onClick="location.href='teso-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td class="saludo1">Codigo:</td>
				<td style="width:5%;"><input type="text" name="codigo" value="<?php echo $_POST['codigo'] ?>" maxlength="2" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)"></td>
				<td class="saludo1">Nombre:</td>
				<td style="width:30%;"><input name="nombre" type="text" value="<?php echo $_POST['nombre'] ?>" onKeyUp="return tabular(event,this)" style="width:100%;"></td>
				<td class="saludo1">Ingreso:</td>
				<td>
				<td>
					<select name="ingreso" style="width:65%;" onKeyUp="return tabular(event,this)">
						<option value="">Seleccione....</option>
						<?php
						$sqlr = "select * from tesoingresos where estado='S'";
						$res = mysqli_query($linkbd, $sqlr);
						while ($row = ($res ? mysqli_fetch_row($res) : null)) {
							if ($row[0] == $_POST['ingreso']) {
								echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>
			</tr>
		</table>
		<table class="inicio">
			<tr>
				<td colspan="5" class="titulos">Cuenta Contable </td>
			</tr>
			<tr>
				<td class="saludo1">Cuenta Contable: </td>
				<td colspan="2" valign="middle" style="width:15%;"><input type="text" id="cuenta" name="cuenta" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="buscacta(event)" value="<?php echo $_POST['cuenta'] ?>" onClick="document.getElementById('cuenta').focus();document.getElementById('cuenta').select();">&nbsp;<img class="icobut" src="imagenes/find02.png" title="Listado de Cuentas" onClick="despliegamodal2('visible');"></td>
				<input type="hidden" value="0" name="bc">
				<td width="76%"><input name="ncuenta" type="text" value="<?php echo $_POST['ncuenta'] ?>" readonly></td>
			</tr>
		</table>
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="4">Fechas y Valores</td>
			</tr>
			<tr>
				<td style="width:9%;" class="saludo1">Fecha Limite 1:</td>
				<td style="width:14%;"><input name="fecha1" type="text" id="fc_1198971545" title="DD/MM/YYYY" value="<?php echo $_POST['fecha1']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" style="width:80%;" />&nbsp;<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971545');" class="icobut" title="Calendario" /></td>
				<td style="width:6%;" class="saludo1">Porcentaje:</td>
				<td><input id="porcentaje1" name="porcentaje1" type="text" value="<?php echo $_POST['porcentaje1'] ?>" onKeyUp="return tabular(event,this)" style="width:5%;" onKeyPress="javascript:return solonumeros(event)" />%</td>
			</tr>
			<tr>
				<td style="width:9%;" class="saludo1">Fecha Limite 2:</td>
				<td style="width:14%;"><input name="fecha2" type="text" id="fc_1198971546" title="DD/MM/YYYY" value="<?php echo $_POST['fecha2']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" style="width:80%;" />&nbsp;<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971546');" class="icobut" title="Calendario" /></td>
				<td style="width:6%;" class="saludo1">Porcentaje:</td>
				<td><input id="porcentaje2" name="porcentaje2" type="text" value="<?php echo $_POST['porcentaje2'] ?>" onKeyUp="return tabular(event,this)" style="width:5%;" onKeyPress="javascript:return solonumeros(event)" />%</td>
			</tr>
			<tr>
				<td style="width:9%;" class="saludo1">Fecha Limite 3:</td>
				<td style="width:14%;"><input name="fecha3" type="text" id="fc_1198971547" title="DD/MM/YYYY" value="<?php echo $_POST['fecha3']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" style="width:80%;" />&nbsp;<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971547');" class="icobut" title="Calendario" /></td>
				<td style="width:6%;" class="saludo1">Porcentaje:</td>
				<td><input id="porcentaje3" name="porcentaje3" type="text" value="<?php echo $_POST['porcentaje3'] ?>" onKeyUp="return tabular(event,this)" style="width:5%;" onKeyPress="javascript:return solonumeros(event)" />%</td>
			</tr>
			<tr>
				<td style="width:9%;" class="saludo1">Fecha Limite 4:</td>
				<td style="width:14%;"><input type="text" name="fecha4" id="fc_1198971548" title="DD/MM/YYYY" value="<?php echo $_POST['fecha4']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" style="width:80%;" />&nbsp;<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971548');" class="icobut" title="Calendario" /></td>
				<td style="width:6%;" class="saludo1">Porcentaje:</td>
				<td><input type="text" id="porcentaje4" name="porcentaje4" value="<?php echo $_POST['porcentaje4'] ?>" onKeyUp="return tabular(event,this)" style="width:5%;" onKeyPress="javascript:return solonumeros(event)" />%</td>
			</tr>
			<tr>
				<td style="width:9%;" class="saludo1">Fecha Limite 5:</td>
				<td style="width:14%;"><input type="text" name="fecha5" id="fc_1198971549" title="DD/MM/YYYY" value="<?php echo $_POST['fecha5']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" style="width:80%;" />&nbsp;<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971549');" class="icobut" title="Calendario" /></td>
				<td style="width:6%;" class="saludo1">Porcentaje:</td>
				<td><input type="text" id="porcentaje5" name="porcentaje5" value="<?php echo $_POST['porcentaje5'] ?>" onKeyUp="return tabular(event,this)" style="width:5%;" onKeyPress="javascript:return solonumeros(event)" />%</td>
			</tr>
			<tr>
				<td style="width:9%;" class="saludo1">Fecha Limite 6:</td>
				<td style="width:14%;"><input type="text" name="fecha6" id="fc_1198971550" title="DD/MM/YYYY" value="<?php echo $_POST['fecha6']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" style="width:80%;" />&nbsp;<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971550');" class="icobut" title="Calendario" /></td>
				<td style="width:6%;" class="saludo1">Porcentaje:</td>
				<td><input type="text" id="porcentaje6" name="porcentaje6" value="<?php echo $_POST['porcentaje6'] ?>" onKeyUp="return tabular(event,this)" style="width:5%;" onKeyPress="javascript:return solonumeros(event)" />%</td>
			</tr>
			<input name="oculto" type="hidden" value="1">
		</table>
		<?php
		if ($_POST['oculto'] == '2') {
			require_once __DIR__ . '/vendor/autoload.php';
			\Modules\Tesoreria\ImpuestoPredial\RetiredScreen::blockPage('AMS Predial > Estatutos prediales (ams-treasury/property_tax/settings/statutes)');
			$sqlr = "select *from tesodescuentoincentivo where tesodescuentoincentivo.vigencia=$vigusu";
			$resp = (mysqli_query($linkbd, $sqlr));
			$ntr = ($resp ? mysqli_num_rows($resp) : 0);
			if ($ntr > 0) {
				echo "<script>despliegamodalm('visible','2','Ya existe descuento incentivo para esta vigencia');</script>";
			} else {
				if ($_POST['nombre'] != "" and $_POST['codigo'] != "" and $_POST['ingreso']) {
					$a = date('Y');
					$fecini = $a . "-01-01";
					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha1'], $fecha);
					$fechaf1 = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
					if ($_POST['fecha2'] != '') {
						preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha2'], $fecha);
						$fechaf2 = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
						$fechai2 = $fechaf1;
					} else {
						$fechaf2 = '0000-00-00';
						$fechai2 = '0000-00-00';
					}
					if ($_POST['fecha3'] != '') {
						preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha3'], $fecha);
						$fechaf3 = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
						$fechai3 = $fechaf2;
					} else {
						$fechaf3 = '0000-00-00';
						$fechai3 = '0000-00-00';
					}
					if ($_POST['fecha4'] != '') {
						preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha4'], $fecha);
						$fechaf4 = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
						$fechai4 = $fechaf3;
					} else {
						$fechaf4 = '0000-00-00';
						$fechai4 = '0000-00-00';
					}
					if ($_POST['fecha5'] != '') {
						preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha5'], $fecha);
						$fechaf5 = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
						$fechai5 = $fechaf4;
					} else {
						$fechaf5 = '0000-00-00';
						$fechai5 = '0000-00-00';
					}
					if ($_POST['fecha6'] != '') {
						preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha6'], $fecha);
						$fechaf6 = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
						$fechai6 = $fechaf5;
					} else {
						$fechaf6 = '0000-00-00';
						$fechai6 = '0000-00-00';
					}
					$nr = "1";
					$sqlr = "INSERT INTO tesodescuentoincentivo (ingreso,valordesc1,valordesc2,valordesc3,estado,vigencia,fechaini1,fechaini2, fechaini3,fechafin1,fechafin2,fechafin3,cuenta,codigo,nombre,valordesc4,valordesc5,valordesc6,fechaini4,fechafin4,fechaini5,fechafin5,fechaini6, fechafin6)VALUES ('$_POST[ingreso]','$_POST[porcentaje1]','$_POST[porcentaje2]','$_POST[porcentaje3]','S','$vigusu','$fecini','$fechaf1','$fechai2', '$fechaf2','$fechai3','$fechaf3','$_POST[cuenta]','$_POST[codigo]','$_POST[nombre]','$_POST[porcentaje4]','$_POST[porcentaje5]', '$_POST[porcentaje6]','$fechai4','$fechaf4','$fechai5','$fechaf5','$fechai6','$fechaf6')";
					if (!mysqli_query($linkbd, $sqlr)) {
						echo "<table class='inicio'><tr><td class='saludo1'><center><font color=blue>Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petición: <br><font color=red><b>$sqlr</b></font></p>";
						echo "Ocurrió el siguiente problema:<br>";
						echo "<pre>";
						echo "</pre></center></td></tr></table>";
					} else {
						echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha almacenado con Exito</center></td></tr></table>";
					}
				} else {
					echo "<script>despliegamodalm('visible','2','Error Información Incompleta');</script>";
				}
			}
		}
		?>
	</form>
	<div id="bgventanamodal2">
		<div id="ventanamodal2">
			<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME>
		</div>
	</div>
	</div>
	</div>
</body>

</html>
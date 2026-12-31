<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
//V 1001 17/12/2016 
?>
<?php
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
if (!checkPermisoLegacy("w", "acti-gestiondelosactivos.php")) {
	header("location: index2");
	die();
}
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 - Activos fijos</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type='text/javascript' src='JQuery/jquery-2.1.4.min.js'></script>
	<script type="text/javascript" src="node_modules/jquery.alphanum/jquery.alphanum.js"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<?php titlepag(); ?>
	<script>
		function guardar() {
			var validacion01 = document.getElementById('codigo').value;
			var validacion02 = document.getElementById('descrip').value;
			var validacion03 = document.getElementById('fc_1198971545').value;
			var validacion04 = document.getElementById('tipo').value;
			if ((validacion01.trim() != '') && (validacion02.trim() != '') && (validacion03.trim() != '') && (validacion04.trim() != '')) {
				despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
			} else {
				despliegamodalm('visible', '2', 'Falta informacion para Crear la Orden');
			}
		}

		function despliegamodalm(_valor, _tip, mensa, pregunta, variable) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
				if (document.getElementById('valfocus').value == "2") {
					document.getElementById('valfocus').value = '1';
					document.getElementById('codigo').focus();
					document.getElementById('codigo').select();
				}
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
					case "5":
						document.getElementById('ventanam').src = "ventana-elimina1.php?titulos=" + mensa + "&idresp=" + pregunta + "&variable=" + variable;
						break;
				}
			}
		}

		function funcionmensaje() {
			document.location.href = "acti-montajes.php";
		}

		function respuestaconsulta(pregunta, variable) {
			switch (pregunta) {
				case "1":
					document.form2.oculto.value = "2";
					document.form2.submit();
					break;
			}
		}

		function validar() {
			document.form2.submit();
		}

		function validar2(formulario) {
			document.form2.action = "acti-montajes.php";
			document.form2.submit();
		}
	</script>

	<script type="text/javascript">
		function adelante(scrtop, numpag, limreg, filtro, next) {
			var maximo = document.getElementById('maximo').value;
			var actual = document.getElementById('codigo').value;
			if (parseFloat(maximo) > parseFloat(actual)) {
				document.getElementById('oculto').value = '1';
				document.getElementById('codigo').value = next;
				var idcta = document.getElementById('codigo').value;
				document.form2.action = "teso-editaingresos.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
				document.form2.submit();
			}
		}


		function atrasc(scrtop, numpag, limreg, filtro, prev) {
			var minimo = document.getElementById('minimo').value;
			var actual = document.getElementById('codigo').value;
			if (parseFloat(minimo) < parseFloat(actual)) {
				document.getElementById('oculto').value = '1';
				document.getElementById('codigo').value = prev;
				var idcta = document.getElementById('codigo').value;
				document.form2.action = "teso-editaingresos.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
				document.form2.submit();
			}
		}

		function iratras() {
			location.href = "acti-gestiondelosactivos.php";
		}

		function despliegamodal2(_valor, v) {
			var fecha = document.getElementById('fc_1198971545').value;

			if (fecha != '') {
				if (v != '') {
					document.getElementById("bgventanamodal2").style.visibility = _valor;
					if (_valor == "hidden") {
						document.getElementById('ventana2').src = "";
						document.form2.submit();
					} else {
						if (v == 'CEC') {
							document.getElementById('ventana2').src = "acti-cuentasMontajes.php?fecha=" + fecha;
						}
					}
				} else {
					despliegamodalm('visible', '2', 'Seleccione el Origen del Activo');
				}
			} else {
				alert("Debe ingresar primero una fecha");
			}

		}
	</script>

</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'acti']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'acti']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='acti-montajes.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="guardar();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='acti-buscamontajes.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('acti-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="iratras()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<form name="form2" method="post" action="acti-montajes.php">
		<table class="inicio" align="center" style='margin-top: 5px;'>
			<tr>
				<td class="titulos" colspan="6">.: Agregar Orden</td>
				<td class="cerrar" style="width:7%;"><a onClick="location.href='acti-principal.php'">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:8%;">.: Orden:</td>
				<td style="width:13%;">
					<?php
					$sqlr = "SELECT * FROM acti_montajes ORDER BY orden DESC";
					$res = mysqli_query($linkbd, $sqlr);
					if (($res instanceof \mysqli_result ? mysqli_num_rows($res) : null) != 0) {
						$wid = $res instanceof \mysqli_result ? mysqli_fetch_array($res) : null;
						$numId = $wid[0] + 1;
					} else {
						$numId = 1;
					}
					?>
					<a href="#" onClick="atrasc(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro; ?>, <?php echo $prev; ?>)">
						<img src="imagenes/back.png" alt="anterior" align="absmiddle">
					</a>
					<input type="text" name="codigo" id="codigo" value="<?php echo $numId ?>" style="width:70%;" readonly />
					<a href="#" onClick="adelante(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro; ?>, <?php echo $next; ?>)">
						<img src="imagenes/next.png" alt="siguiente" align="absmiddle">
					</a>
				</td>
				<td class="saludo1" style="width:8%;">Fecha:</td>
				<td style="width:13%;">
					<input name="fecha" type="text" id="fc_1198971545" title="DD/MM/YYYY" size="10" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10"> <a href="#" onClick="displayCalendarFor('fc_1198971545');"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a>
					<input type="hidden" name="chacuerdo" value="1">
				</td>

				<td class="saludo1" style="width: 8%;">Cuenta: </td>
				<td>
					<input type="text" name="nombreCuenta" id="nombreCuenta" value="<?php echo $_POST['nombreCuenta'] ?>" ondblclick="despliegamodal2('visible', 'CEC')" style="width: 50%;" class="colordobleclik" readonly>
					<input type="hidden" name="cuenta" id="cuenta" value="<?php echo $_POST['cuenta'] ?>">
				</td>
			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="1" />
		<input type="hidden" name="valfocus" id="valfocus" value="<?php echo $_POST['valfocus']; ?>" />

		<table class="inicio" style='margin-top: 5px;'>
			<tr>
				<td colspan="4" class="titulos2">Crear Detalle Orden</td>
			</tr>
			<tr>
				<td class="saludo1" style="width:10%">Descripci&oacute;n:</td>
				<td style="width:90%;" colspan="5">
					<textarea name="descrip" id="descrip" style="width:95%;" rows="5"><?php echo $_POST['descrip']; ?></textarea>
				</td>
			</tr>
			<tr>
				<td class="saludo1" style="width:10%">Clase:</td>
				<td style="width:40%">
					<select id="clasificacion" name="clasificacion" onChange="document.form2.submit()" style="width:90%">
						<option value="">...</option>
						<?php
						$sqlr = "SELECT * from actipo where niveluno='0' and estado='S'";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							echo "<option value=$row[0] ";
							$i = $row[0];
							if ($i == $_POST['clasificacion']) {
								echo "SELECTED";
							}
							echo ">" . $row[0] . ' - ' . strtoupper($row[1]) . "</option>";
						}
						?>
					</select>
				</td>
				<td class="saludo1">Grupo:</td>
				<td>
					<select id="grupo" name="grupo" onChange="document.form2.submit()" style="width:90%">
						<option value="">...</option>
						<?php
						$sqlr = "SELECT * from actipo where niveluno='$_POST[clasificacion]' and estado='S'";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							echo "<option value=$row[0] ";
							$i = $row[0];
							if ($i == $_POST['grupo']) {
								echo "SELECTED";
							}
							echo ">" . $row[0] . ' - ' . strtoupper($row[1]) . "</option>";
						}
						?>
					</select>

				</td>
			</tr>
			<tr>
				<td class="saludo1" style="width:10%">Tipo:</td>
				<td style="width:40%">
					<select id="tipo" name="tipo" onChange="document.form2.submit()" style="width:90%">
						<option value="">...</option>
						<?php
						$sqlr = "SELECT * from actipo where niveluno='$_POST[grupo]' and niveldos='$_POST[clasificacion]' and estado='S'";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							echo "<option value=$row[0] ";
							$i = $row[0];
							if ($i == $_POST['tipo']) {
								echo "SELECTED";
							}
							echo ">" . $row[0] . ' - ' . strtoupper($row[1]) . "</option>";
						}
						?>
					</select>
				</td>
				<td class="saludo1" style="width:10%">Disposici&oacute;n de los Activos:</td>
				<td style="width:40%">
					<select id="dispactivos" name="dispactivos" onKeyUp="return tabular(event,this)" style="width: 90%;">
						<?php
						$sqlr = "SELECT * from acti_disposicionactivos where estado='S' AND id='4'";
						$res = mysqli_query($linkbd, $sqlr);
						while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
							echo "<option value=$row[0] ";
							$i = $row[0];
							if ($i == $_POST['dispactivos']) {
								echo "SELECTED";
							}
							echo ">" . $row[0] . " - " . $row[1] . "</option>";
						}
						?>
					</select>
				</td>
			</tr>
			<tr>
				<td class="saludo1" style='width:10%'>Secretar&iacute;a Responsable:</td>
				<td style='width:40%'>
					<select name="ubicacion" onChange="validar()" style="width:90%">
						<option value="">...</option>
						<?php
						$sqlr = "Select * from actiubicacion where estado='S'";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							echo "<option value=$row[0] ";
							$i = $row[0];
							if ($i == $_POST['ubicacion']) {
								echo "SELECTED";
							}
							echo ">" . $row[0] . ' - ' . $row[1] . "</option>";
						}
						?>
					</select>
				</td>
				<td class="saludo1" style='width:10%'>Supervisor:</td>
				<td style='width:40%'>
					<input name="supervisor" id="supervisor" type="text" value="<?php echo $_POST['supervisor'] ?>" onKeyUp="return tabular(event,this) " style="width:90%;" onBlur="validar2()">
				</td>
			</tr>
		</table>

		<div class="subpantallac" style="height:49.5%; width:99.6%;">
			<table class="inicio" id="tabla-activo-det" name="tabla-activo-det">
				<tr>
					<td class="titulos" colspan="15">Detalle Costos</td>
				</tr>
				<tr>
					<td class="titulos2">Documento</td>
					<td class="titulos2">Fecha</td>
					<td class="titulos2">Concepto</td>
					<td class="titulos2">Valor</td>
				</tr>
			</table>
		</div>
		<?php
		if ($_POST['oculto'] == "2") {
			$fec = $_POST['fecha'];
			preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $fec, $fech);
			$fecha = "$fech[3]-$fech[2]-$fech[1]";

			$sqlr = "INSERT INTO acti_montajes (orden, fecha, descripcion, supervisor, secretaria, clase, grupo, tipo, disposicion, estado, cuenta) VALUES ('$_POST[codigo]', '$fecha', '$_POST[descrip]', '$_POST[supervisor]', '$_POST[ubicacion]', '$_POST[clasificacion]', '$_POST[grupo]', '$_POST[tipo]', '4', 'S', '$_POST[cuenta]')";
			if (!mysqli_query($linkbd, $sqlr)) {
				echo "<script>despliegamodalm('visible','2','No se pudo ejecutar la petición');</script>";
			} else {
				echo "<script>despliegamodalm('visible','1','Se ha almacenado con Exito');</script>";
			}
		}
		?>
		<div id="bgventanamodal2">
			<div id="ventanamodal2">
				<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;">
				</IFRAME>
			</div>
		</div>
	</form>
	</div>
	</div>
</body>

</html>
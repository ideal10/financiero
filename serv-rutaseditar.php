<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
require "funcionesSP.inc.php";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
$scroll = $_GET['scrtop'];
$totreg = $_GET['totreg'];
$idcta = $_GET['idcta'];
$altura = $_GET['altura'];
$filtro = "'" . $_GET['filtro'] . "'";
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-type" content="text/html; charset=iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 - Servicios publicos</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/cssSP.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/sweetalert.css" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/sweetalert.js"></script>
	<script type="text/javascript" src="css/sweetalert.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>

	<style>
	</style>

	<script>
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

		function funcionmensaje() {}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.form2.oculto.value = '2';
					document.form2.submit();
					break;
				case "2":
					document.form2.oculto.value = "3";
					document.form2.submit();
					break;
			}
		}

		function guardar() {
			var codigo = document.getElementById('codban').value;
			var nombre = document.getElementById('nomban').value;

			if (codigo.trim() != '' && nombre.trim()) {
				despliegamodalm('visible', '4', 'Esta Seguro de Modificar', '1');
			} else {
				despliegamodalm('visible', '2', 'Falta informacion para Modificar la Ruta');
			}
		}

		function cambiocheck() {
			if (document.getElementById('myonoffswitch').value == 'S') {
				document.getElementById('myonoffswitch').value = 'N';
			} else {
				document.getElementById('myonoffswitch').value = 'S';
			}
		}

		function iratras(scrtop, numpag, limreg, filtro) {
			var idcta = document.getElementById('codban').value;
			location.href = "serv-rutasbuscar.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
		}

		function adelante(scrtop, numpag, limreg, filtro, next) {
			var maximo = document.getElementById('maximo').value;
			var actual = document.getElementById('codban').value;

			if (parseFloat(maximo) > parseFloat(actual)) {
				if (actual < 10) {
					actual = "0" + actual;
				}

				document.getElementById('oculto').value = '1';
				document.getElementById('codban').value = next;
				var actual = document.getElementById('codban').value;
				location.href = "serv-rutaseditar.php?idban=" + actual + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
			}
		}

		function atrasc(scrtop, numpag, limreg, filtro, prev) {
			var minimo = document.getElementById('minimo').value;
			var actual = document.getElementById('codban').value;

			if (parseFloat(minimo) < parseFloat(actual)) {
				if (actual < 10) {
					actual = "0" + actual;
				}

				document.getElementById('oculto').value = '1';
				document.getElementById('codban').value = prev;
				var actual = document.getElementById('codban').value;
				location.href = "serv-rutaseditar.php?idban=" + actual + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
			}
		}

		function fagregar() {
			if (document.form2.idbarrio.value != "-1") {
				document.form2.oculto.value = "4";
				document.form2.submit();
			} else {
				despliegamodalm('visible', '2', 'Falta seleccionar un barrio para agregar');
			}
		}

		function eliminar(variable) {
			document.getElementById('elimina').value = variable;
			despliegamodalm('visible', '4', 'Esta Seguro de Eliminar', '2');
		}

		function validateCode() {
			var validacion01 = document.getElementById('codban').value;

			if (validacion01.trim() != '') {
				document.form2.oculto.value = '3';
				document.form2.submit();
			} else {
				swal("Error", "Código vacio, digite un código para continuar.", "error");
			}
		}

		function errorCodeRepeated(resultadoBusqueda) {
			swal("Error", "Código en uso, digite otro código que no este en uso.", "error");
		}
	</script>

	<?php titlepag(); ?>

</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'serv']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'serv']); ?>

	<span id="todastablas2"></span>

	<?php
	$numpag = @$_GET['numpag'];
	$limreg = @$_GET['limreg'];
	$scrtop = 26 * (int) $totreg;
	?>

		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='serv-rutas.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onclick="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='serv-rutasbuscar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Agenda</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z"></path>
				</svg>
			</button>
			<button type="button" onclick="mypop=window.open('serv-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Duplicar pantalla</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path>
				</svg>
			</button>
			<button type="button" onClick="iratras(<?php echo "$scrtop, $numpag, $limreg, $filtro"; ?>)" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;"></IFRAME>
		</div>
	</div>

	<form name="form2" method="post" action="">

		<?php
		if (@$_POST['oculto'] == "") {
			$sqlr = " SELECT MIN(id), MAX(id) FROM srvrutas";
			$res = mysqli_query($linkbd, $sqlr);
			$r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;

			$_POST['minimo'] = $r[0];
			$_POST['maximo'] = $r[1];

			//Siguiente 	
			$sqln = "SELECT id FROM srvrutas WHERE id > '$_GET[idban]' ORDER BY id ASC LIMIT 1";
			$resn = mysqli_query($linkbd, $sqln);
			$row = $resn instanceof \mysqli_result ? mysqli_fetch_row($resn) : null;
			$next = $row[0];

			//Anterior
			$sqlp = "SELECT id FROM srvrutas WHERE id < '$_GET[idban]' ORDER BY id DESC LIMIT 1";
			$resp = mysqli_query($linkbd, $sqlp);
			$row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null;
			$prev = $row[0];

			$sqlr = " SELECT * FROM srvrutas WHERE id='" . $_GET['idban'] . "' ";
			$resp = mysqli_query($linkbd, $sqlr);
			$row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null;

			$_POST['codban'] = $row[0];
			$_POST['nomban'] = $row[1];
			$_POST['onoffswitch'] = $row[2];

			$sqlr = "SELECT id,id_barrio FROM srvrutas_barrios WHERE id_ruta='" . $_POST['codban'] . "' AND estado ='S' ";

			$resp = mysqli_query($linkbd, $sqlr);

			while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
				$_POST['idrutbar'][] = $row[0];
				$_POST['idbar'][] = $row[1];

				$sqlbr = " SELECT nombre FROM srvbarrios WHERE id='$row[1]' ";

				$resbr = mysqli_query($linkbd, $sqlbr);

				$rowbr = $resbr instanceof \mysqli_result ? mysqli_fetch_row($resbr) : null;

				$_POST['nbarrio'][] = $rowbr[0];
			}
		}

		if (@$_POST['oculto'] == '3') {
			$codigo = $_POST['codban'];
			$resultado = validaExistenciaId('srvzonas', $codigo);

			if ($resultado == 0) {
				echo "<script>errorCodeRepeated();</script>";
				$_POST['codban'] = '';
			}
		}
		?>

		<table class="inicio ancho">
			<tr>
				<td class="titulos" colspan="5">.: Editar Ruta</td>

				<td class="cerrar" style="width:7%" onClick="location.href='serv-principal.php'">Cerrar</td>
			</tr>

			<tr>
				<td class="tamano01" style="width:3cm;">C&oacute;digo:</td>

				<td style="width:15%;">
					<a href="#" onClick="atrasc(<?php echo "$scrtop, $numpag, $limreg, $filtro, $prev"; ?>)"><img src="imagenes/back.png" alt="anterior" align="absmiddle"></a>

					<input type="text" name="codban" id="codban" onKeyUp="return tabular(event,this)" value="<?php echo @$_POST['codban']; ?>" style="width:60%;height:30px;text-align:center;" onblur="validateCode();" />

					<a href="#" onClick="adelante(<?php echo "$scrtop, $numpag, $limreg, $filtro, $next" ?>);"><img src="imagenes/next.png" alt="siguiente" align="absmiddle"></a>
				</td>

				<td class="tamano01" style="width:3cm;">Nombre:</td>

				<td colspan="2">
					<input type="text" name="nomban" id="nomban" value="<?php echo $_POST['nomban']; ?>" style="width:100%; height:30px;text-transform:uppercase" />
				</td>
			</tr>

			<tr>
				<td class="tamano01">Estado:</td>

				<td>
					<div class="onoffswitch">
						<input type="checkbox" name="onoffswitch" class="onoffswitch-checkbox" id="myonoffswitch" value="<?php echo @$_POST['onoffswitch']; ?>" <?php if (@$_POST['onoffswitch'] == 'S') {
																																									echo "checked";
																																								} ?> onChange="cambiocheck();" />

						<label class="onoffswitch-label" for="myonoffswitch">
							<span class="onoffswitch-inner"></span>
							<span class="onoffswitch-switch"></span>
						</label>
					</div>
				</td>

				<td class="tamano01">Barrio:</td>

				<td style="width:15%;">
					<select name="idbarrio" id="idbarrio" style="width:100%">
						<option value="-1">:: Seleccione Barrio ::</option>

						<?php
						$sqlr = " SELECT T1.id,T1.nombre FROM srvbarrios AS T1 LEFT JOIN srvrutas_barrios AS T2 ON T1.id=T2.id_barrio AND T2.estado = 'S' WHERE T2.id_barrio IS null AND T1.estado = 'S' ORDER BY T1.nombre; ";

						$resp = mysqli_query($linkbd, $sqlr);

						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($_POST['idbarrio'] == $row[0]) {
								echo "
										<option value='$row[0]' SELECTED>$row[1]</option>";

								$_POST['nombarrio'] = $row[1];
							} else {
								echo "
										<option value='$row[0]'>$row[1]</option>no";
							}
						}
						?>

					</select>

					<input type="hidden" name="nombarrio" id="nombarrio" value="<?php echo @$_POST['nombarrio']; ?>" />
				</td>

				<td style="padding-bottom:0px"><em class="botonflecha" onClick="fagregar();">Agregar</em></td>
			</tr>
		</table>

		<div class="subpantalla" style="height:60.5%; width:99.6%; overflow-x:hidden;">

			<table class="inicio" width="99%">
				<tr>
					<td class="titulos" colspan="9">Detalles Ruta</td>
				</tr>

				<tr class="titulos2">
					<td style="width:6%">id</td>
					<td>Barrio</td>
					<td style="width:8%">Eliminar</td>
				</tr>

				<?php
				if (@$_POST['oculto'] == '3') {
					$posi = $_POST['elimina'];

					if (@$_POST['delbarrio'] == '') {
						$_POST['delbarrio'] = $_POST['idrutbar'][$posi];
					} else {
						$_POST['delbarrio'] = $_POST['delbarrio'] . '<->' . $_POST['idrutbar'][$posi];
					}

					unset($_POST['idrutbar'][$posi]);
					unset($_POST['idbar'][$posi]);
					unset($_POST['nbarrio'][$posi]);

					$_POST['idrutbar'] = is_array($_POST['idrutbar']) ? array_values($_POST['idrutbar']) : null;
					$_POST['idbar'] = is_array($_POST['idbar']) ? array_values($_POST['idbar']) : null;
					$_POST['nbarrio'] = is_array($_POST['nbarrio']) ? array_values($_POST['nbarrio']) : null;
					$_POST['elimina'] = '';
				}

				if (@$_POST['oculto'] == '4') //agregar un barrio
				{
					$_POST['idrutbar'][] = 'N';
					$_POST['idbar'][] = $_POST['idbarrio'];
					$_POST['nbarrio'][] = $_POST['nombarrio'];

					echo "
							<script>
								document.getElementById('idbarrio').value='-1';
								document.getElementById('nombarrio').value='';
							</script>";
				}
				?>

				<input type='hidden' name='elimina' id='elimina' />

				<?php
				$co = "saludo1a";
				$co2 = "saludo2";

				for ($x = 0; $x < count((array) $_POST['idbar']); $x++) {
					echo "
							<input type='hidden' name='idrutbar[]' value='" . $_POST['idrutbar'][$x] . "'/>
							<input type='hidden' name='idbar[]' value='" . $_POST['idbar'][$x] . "'/>
							<input type='hidden' name='nbarrio[]' value='" . $_POST['nbarrio'][$x] . "'/>

							<tr class='$co'>
								<td style='text-align:right;'>" . $_POST['idbar'][$x] . "&nbsp;</td>
								<td>&nbsp;" . $_POST['nbarrio'][$x] . "</td>
								<td style='text-align:center;'><img src='imagenes/del.png' onclick='eliminar($x)' class='icoop'>
							</tr>";

					$aux = $co;
					$co = $co2;
					$co2 = $aux;
				}
				?>
			</table>
		</div>

		<input type="hidden" name="delbarrio" id="delbarrio" value="<?php echo @$_POST['delbarrio'] ?>" />
		<input type="hidden" name="maximo" id="maximo" value="<?php echo @$_POST['maximo'] ?>" />
		<input type="hidden" name="minimo" id="minimo" value="<?php echo @$_POST['minimo'] ?>" />
		<input type="hidden" name="oculto" id="oculto" value="1" />

		<?php

		if (@$_POST['oculto'] == "2") {
			if (@$_POST['onoffswitch'] != 'S') {
				$valest = 'N';
			} else {
				$valest = 'S';
			}
			$sqlr = "UPDATE srvrutas SET id = '$_POST[codban]', nombre='" . $_POST['nomban'] . "',estado='$valest' WHERE id='" . $_GET['idban'] . "' ";

			if (!mysqli_query($linkbd, $sqlr)) {
				echo "
						<script>
							despliegamodalm('visible','2','No se pudo ejecutar la peticion');
						</script>";
			} else {
				$anulabar = explode('<->', $_POST['delbarrio']);

				for ($x = 0; $x < count($anulabar); $x++) {
					$sqln = " UPDATE srvrutas_barrios SET estado='N' WHERE id='$anulabar[$x]' ";

					mysqli_query($linkbd, $sqln);
				}
				for ($x = 0; $x < count((array) $_POST['idbar']); $x++) {
					if ($_POST['idrutbar'][$x] == 'N') {
						$idunion = selconsecutivo('srvrutas_barrios', 'id');

						$sqlt = " INSERT INTO srvrutas_barrios (id,id_ruta,id_barrio,estado) VALUES ('$idunion', '" . $_POST['codban'] . "','" . $_POST['idbar'][$x] . "','S') ";

						mysqli_query($linkbd, $sqlt);
					}
				}
				echo "
						<script>
							despliegamodalm('visible','3','Se ha Edito con Exito');
						</script>";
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
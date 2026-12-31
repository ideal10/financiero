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
require "conversor.php";
require "validaciones.inc";

$linkbd_v7 = conectar_v7();
$linkbd_v7->set_charset("utf8");

if (session_status() === PHP_SESSION_NONE) { session_start(); }
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 - Tesoreria</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script src="css/programas.js"></script>
	<script>
		function despliegamodal2(_valor) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				document.getElementById('ventana2').src = "catastral-ventana01.php";
			}
		}

		function validar() {
			var x = document.getElementById("tipop").value;
			document.form2.codigo.value = x;
			document.form2.submit();
		}

		function guardar() {
			if (document.form2.tipop.value != '') {
				if (confirm("Esta Seguro de Guardar")) {
					document.form2.oculto.value = 2;
					document.form2.submit();
				}
			} else {
				alert('Faltan datos para completar el registro');
				document.form2.tercero.focus();
				document.form2.tercero.select();
			}
		}

		function buscater(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bt.value = '1';
				document.form2.submit();
			}
		}

		function buscar() {
			document.form2.buscav.value = '1';
			document.form2.submit();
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
			document.location.href = "teso-estratificacion.php";
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.form2.oculto.value = "2";
					document.form2.submit();
					break;
			}
		}
	</script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='teso-estratificacion.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='teso-estratificacionbuscar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='teso-gestionpredial.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
	<form name="form2" method="post" action="">
		<?php

		function obtenerTipoPredio($catastral)
		{
			$tipo = "";
			$digitos = substr($catastral, 0, 2);
			if ($digitos == "01") {
				$tipo = "urbano";
			} else {
				$tipo = "rural";
			}
			return $tipo;
		}

		$vigencia = date('Y');
		if (!$_POST['oculto']) {
			$fec = date("d/m/Y");
			$_POST['fecha'] = $fec;
			$_POST['valoradicion'] = 0;
			$_POST['valorreduccion'] = 0;
			$_POST['valortraslados'] = 0;
			$_POST['valor'] = 0;
		}
		if ($_POST['chacuerdo'] == '2') {
			$_POST['dcuentas'] = [];
			$_POST['dncuetas'] = [];
			$_POST['dingresos'] = [];
			$_POST['dgastos'] = [];
			$_POST['diferencia'] = 0;
			$_POST['cuentagas'] = 0;
			$_POST['cuentaing'] = 0;
		}
		if ($_POST['bt'] == '1') {
			$nresul = buscatercero($_POST['tercero']);
			if ($nresul != '') {
				$_POST['ntercero'] = $nresul;
			} else {
				$_POST['ntercero'] = "";
			}
		}
		if ($_POST['buscav'] == '1') {
			$_POST['dcuentas'] = [];
			$_POST['dncuentas'] = [];
			$_POST['dtcuentas'] = [];
			$_POST['dvalores'] = [];
			$sqlr = "select *from tesopredios where cedulacatastral=" . $_POST['codcat'] . " ";
			//echo $sqlr;
			$res = isset($linkbd) ? mysqli_query($linkbd, $sqlr) : null;
			while ($row = ($res ? mysqli_fetch_row($res) : null)) {
				$_POST['catastral'] = $row[0];
				$_POST['propietario'] = $row[6];
				$_POST['documento'] = $row[5];
				$_POST['direccion'] = $row[7];
				$_POST['ha'] = $row[8];
				$_POST['mt2'] = $row[9];
				$_POST['areac'] = $row[10];
				$_POST['avaluo'] = number_format((float) ($row[11] ?? 0), 2);
				$_POST['codigo'] = $row[15];
				$_POST['tipop'] = $row[15];
				$_POST['nestrato'] = $row[16];
				if ($_POST['tipop'] == 'urbano') {
					$_POST['estrato'] = $row[16];
				} else {
					$_POST['rangos'] = $row[16];
				}
				$_POST['dtcuentas'][] = $row[1];
				$_POST['dvalores'][] = $row[5];
				$_POST['buscav'] = "";
				$_POST['vigencia'] = $row[12];
			}
		}
		?>
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="3" style='width:93%'>.: Estratificar Predios</td>
				<td width="72" class="cerrar" style='width:7%'><a href="teso-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td width="8%" class="saludo1">C&oacute;digo Catastral:</td>
				<td width="50%"><input id="codcat" type="text" name="codcat" onKeyUp="return tabular(event,this)" onBlur="buscar(event)" value="<?php echo $_POST['codcat'] ?>" onClick="document.getElementById('tercero').focus();document.getElementById('tercero').select();"><input type="hidden" value="0" name="bt"> <input type="hidden" name="chacuerdo" value="1"><input type="hidden" value="1" name="oculto"> <input type="hidden" value="<?php echo $_POST['buscav'] ?>" name="buscav">&nbsp;<a title="Listado de Predios" onClick="despliegamodal2('visible');" style="cursor:pointer;"><img src="imagenes/find02.png" style="width:20px;" /></a>&nbsp;</td>



			</tr>
		</table>
		<input type="hidden" name="ord" value="<?php echo $_POST['ord'] ?>"><input type="hidden" name="tot" value="<?php echo $_POST['tot'] ?>">
		<table class="inicio">
			<tr>
				<td class="titulos" colspan=11">Informaci&oacute;n Predio</td>
			</tr>
			<tr>
				<td class="saludo1" style="width: 10%">C&oacute;digo Catastral:</td>
				<td style="width:10%;"><input type="hidden" value="<?php echo $_POST['nbanco'] ?>" name="nbanco"> <input name="catastral" type="text" id="catastral" onBlur="buscater(event)" onClick="document.getElementById('tercero').focus();document.getElementById('tercero').select();" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['catastral'] ?>" readonly></td>
				<td class="saludo1" style="width:10%;">Avaluo:</td>
				<td style="width:10%;"><input name="avaluo" type="text" id="avaluo" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['avaluo'] ?>" style="width:100%;" readonly></td>
				<td class="saludo1">Tipo:</td>
				<td><select name="tipop" onChange="validar();" id="tipop" value="<?php echo $_POST['tipop']; ?>">
						<option value="">Seleccione ...</option>
						<?php
						$sql = "SELECT codigo,nombre FROM teso_clasificapredios WHERE vigencia='$_POST[vigencia]' GROUP BY codigo,nombre";

						$result = isset($linkbd) ? mysqli_query($linkbd, $sql) : null;
						$check = "";
						if (isset($_POST['codigo'])) {
							if (!empty($_POST['codigo'])) {
								$check = "SELECTED";
							}
						}
						while ($row = ($result ? mysqli_fetch_array($result) : null)) {
							if (!empty($check)) {
								if ($row[0] == $_POST['codigo']) {
									echo "<option value='$row[0]' $check >$row[1]</option>";
								} else {
									echo "<option value='$row[0]'>$row[1]</option>";
								}
							} else {
								echo "<option value='$row[0]'>$row[1]</option>";
							}
						}

						?>
					</select>
					<input type="hidden" name='codigo' id="codigo" value="<?php echo $_POST['codigo']; ?>" />
				</td>

				<?php
				if ($_POST['tipop'] != '') {
					$sql = "SELECT COUNT(IF(avaluo_fijo = 'A',1,NULL)) CONT1,COUNT(IF(avaluo_fijo = 'F',1,NULL)) CONT2 FROM teso_clasificapredios WHERE codigo='$_POST[tipop]' AND avaluo_fijo<>'' ";
					//echo $sql;
					$result = isset($linkbd) ? mysqli_query($linkbd, $sql) : null;
					$num = ($result ? mysqli_num_rows($result) : 0);
					if ($num > 0) {
						$row = ($result ? mysqli_fetch_row($result) : null);
						if ($row[0] == 0 && $row[1] > 0) {
							echo "<td class='saludo1' width='10%'>Rango Avaluo:</td>";
							echo "<td width='20%'>";
							echo "<select name='rangos' style='width: 100%'>";
							echo "<option value='' > Seleccione...</option>";
							$sqlr = "SELECT id_rango,nom_rango FROM teso_clasificapredios WHERE codigo=$_POST[tipop] AND estado='S' AND vigencia='$_POST[vigencia]'";
							$res = isset($linkbd) ? mysqli_query($linkbd, $sqlr) : null;
							while ($row = ($res ? mysqli_fetch_row($res) : null)) {
								echo "<option value='$row[0]' >$row[1]</option>";
							}
							echo "</select>";
							echo "</td>";
						} else if ($row[0] > 0 && $row[1] == 0) {
							echo "<td width='10%' ></td><td width='20%'></td>";
						} else if ($row[0] > 0 && $row[1] > 0) {
							echo "<td class='saludo1' width='10%'>Rango Avaluo:</td>";
							echo "<td width='20%'>";
							echo "<select name='rangos' style='width: 100%'>";
							echo "<option value='' > Seleccione...</option>";
							echo "<option value='A' >POR AVALUO</option>";
							$sqlr = "SELECT id_rango,nom_rango FROM teso_clasificapredios WHERE codigo=$_POST[tipop] AND estado='S' AND avaluo_fijo='F' AND vigencia='$_POST[vigencia]'";
							$res = isset($linkbd) ? mysqli_query($linkbd, $sqlr) : null;
							while ($row = ($res ? mysqli_fetch_row($res) : null)) {
								echo "<option value='$row[0]' >$row[1]</option>";
							}
							echo "</select>";
							echo "</td>";
						}
					}
					echo "<td class='saludo1' width='10%'>Zona: </td>";
					echo "<td>";
					$sqlz = "SELECT id,nombre from zonas WHERE estado='S' ";
					$resz = isset($linkbd) ? mysqli_query($linkbd, $sqlz) : null;
					echo "<select name='zona' id='zona'> ";
					echo "<option value='' >Seleccione...</option>";
					while ($rowz = ($resz ? mysqli_fetch_row($resz) : null)) {
						if ($_POST['zona'] == $rowz[0])
							echo "<option value='$rowz[0]' SELECTED>$rowz[1]</option>";
						else
							echo "<option value='$rowz[0]'>$rowz[1]</option>";
					}
					echo "</select> ";
					echo "</td>";
				} else {
					echo "<td width='10%' ></td><td width='20%'></td>";
				}
				?>
			</tr>
			<tr>
				<td class="saludo1">Documento:</td>
				<td><input name="documento" type="text" id="documento" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['documento'] ?>" readonly></td>
				<td class="saludo1">Propietario:</td>
				<td colspan="5"><input type="hidden" value="<?php echo $_POST['nbanco'] ?>" name="nbanco"> <input name="propietario" type="text" id="propietario" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['propietario'] ?>" style="width:100%;" readonly></td>
			</tr>
			<tr>
				<td class="saludo1">Direcci&oacute;n:</td>
				<td><input type="hidden" value="<?php echo $_POST['nbanco'] ?>" name="nbanco"> <input name="direccion" type="text" id="direccion" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['direccion'] ?>" readonly></td>

				<td class="saludo1">Ha:</td>
				<td><input name="ha" type="text" id="ha" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['ha'] ?>" style="width:100%;" readonly></td>
				<td class="saludo1">Mt2:</td>
				<td><input name="mt2" type="text" id="mt2" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['mt2'] ?>" style="width:100%;" readonly></td>
				<td class="saludo1">Area Cons:</td>
				<td><input name="areac" type="text" id="areac" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['areac'] ?>" style="width:56.5%;" readonly>
					<input name="vigencia" type="hidden" id="vigencia" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['vigencia'] ?>" style="width:100%;" readonly>
				</td>
				<td style="width:17%;"> </td>
			</tr>

		</table>

		<?php

		if ($_POST['oculto'] == '2') {
			require_once __DIR__ . '/vendor/autoload.php';
			\Modules\Tesoreria\ImpuestoPredial\RetiredScreen::blockPage('AMS Predial > Estatutos prediales (ams-treasury/property_tax/settings/statutes)');
			preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
			$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
			$sql = "SELECT COUNT(IF(avaluo_fijo = 'A',1,NULL)) CONT1,COUNT(IF(avaluo_fijo = 'F',1,NULL)) CONT2 FROM teso_clasificapredios WHERE codigo=$_POST[tipop] AND avaluo_fijo<>''";
			$result = isset($linkbd) ? mysqli_query($linkbd, $sql) : null;
			$row = ($result ? mysqli_fetch_array($result) : null);
			//************** modificacion del presupuesto **************
			$estrato = "";

			if (($row[0] == 0 && $row[1] != 0) || ($row[0] != 0 && $row[1] != 0)) {
				if ($_POST['rangos'] != 'A') {
					$estrato = $_POST['rangos'];
				}
			}
			$sqlr = "update tesopredios set tipopredio='" . obtenerTipoPredio($_POST['catastral']) . "',clasifica='" . $_POST['tipop'] . "', estratos='" . $estrato . "', documento='$_POST[documento]' where cedulacatastral=" . $_POST['catastral'];
			if (!(isset($linkbd) ? mysqli_query($linkbd, $sqlr) : null)) {
				echo "<table class='inicio'><tr><td class='saludo1'><center><font color=blue><img src='imagenes\alert.png'> Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petici�n: <br><font color=red><b>$sqlr</b></font></p>";
				//	 $e =mysql_error($respquery);
				echo "Ocurri� el siguiente problema:<br>";
				//echo htmlentities($e['message']);
				echo "<pre>";
				///echo htmlentities($e['sqltext']);
				// printf("\n%".($e['offset']+1)."s", "^");
				echo "</pre></center></td></tr></table>";
			} else {
				$vigencia = date('Y');
				$sqlr = "update tesoprediosavaluos set tipopredio='" . $_POST['tipop'] . "',estratos='" . $estrato . "' WHERE codigocatastral=$_POST[catastral] ";
				isset($linkbd) ? mysqli_query($linkbd, $sqlr) : null;
				echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha Actualizado el Estrato del Predio con Exito <img src='imagenes\confirm.png'></center></td></tr></table>";
		?>
				<script>
					document.form2.tercero.value = "";
					document.form2.ntercero.value = "";
				</script>
		<?php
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
	</table>
	</div>
	</div>
</body>

</html>
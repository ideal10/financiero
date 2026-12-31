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
$scroll = $_GET['scrtop'];
$totreg = $_GET['totreg'];
$idcta = $_GET['idcta'];
$altura = $_GET['altura'];
$filtro = "'" . $_GET['filtro'] . "'";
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
	<script>
		function guardar() {
			var validacion01 = document.getElementById('codigo').value
			var validacion02 = document.getElementById('nombre').value
			if (validacion01.trim() != '' && validacion02.trim() != '' && document.form2.contdet.value != 0) {
				despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
			} else {
				despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
				document.form2.nombre.focus();
				document.form2.nombre.select();
			}
		}

		function agregardetalle() {
			validacion01 = document.getElementById('nombredet').value
			validacion02 = document.getElementById('iddet').value
			if (validacion01.trim() != '' && validacion02.trim() != '') {
				document.getElementById('oculto').value = '7';
				document.form2.agregadet.value = 1;
				document.form2.submit();
			} else {
				despliegamodalm('visible', '2', 'Falta información para poder Agregar Detalle de Modalidad');
			}
		}

		function eliminar(variable) {
			document.getElementById('elimina').value = variable;
			despliegamodalm('visible', '4', 'Esta Seguro de Eliminar el Detalle de Modalidad', '2');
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
						document.getElementById('ventanam').src = "ventana-consulta2.php?titulos=" + mensa + "&idresp=" + pregunta;
						break;
				}
			}
		}

		function funcionmensaje() {
			document.location.href = "teso-clasificaprediosedita.php?idproceso=" + document.getElementById('codigo').value;
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.form2.oculto.value = 2;
					document.form2.submit();
					break;
				case "2":
					document.form2.contdet.value = parseInt(document.form2.contdet.value) - 1;
					document.getElementById('oculto').value = '7';
					document.form2.submit();
					break;
			}
		}

		function respuestaconsulta(estado, pregunta) {
			if (estado == "S") {
				switch (pregunta) {
					case "1":
						document.form2.oculto.value = "2";
						document.form2.submit();
						break;
					case "2":
						document.form2.contdet.value = parseInt(document.form2.contdet.value) - 1;
						document.getElementById('oculto').value = '7';
						document.form2.submit();
						break;
					case "3":
						document.form2.cambioestado.value = "1";
						break;
					case "4":
						document.form2.cambioestado.value = "0";
						break;
				}
			} else {
				switch (pregunta) {
					case "3":
						document.form2.nocambioestado.value = "1";
						break;
					case "4":
						document.form2.nocambioestado.value = "0";
						break;
				}
			}
			document.form2.submit();
		}

		function cambioswitch(id, valor) {
			document.getElementById('idestado').value = id;
			if (valor == 1) {
				despliegamodalm('visible', '4', 'Desea activar esta Clasificación Predial', '3');
			} else {
				despliegamodalm('visible', '4', 'Desea Desactivar esta Clasificación Predial', '4');
			}
		}
	</script>
	<script>
		function adelante(scrtop, numpag, limreg, filtro, next) {
			document.getElementById('oculto').value = '1';
			document.getElementById('codigo').value = next;
			var idcta = document.getElementById('codigo').value;
			document.form2.action = "teso-clasificaprediosedita.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
			document.form2.submit();
		}

		function atrasc(scrtop, numpag, limreg, filtro, prev) {
			document.getElementById('oculto').value = '1';
			document.getElementById('codigo').value = prev;
			var idcta = document.getElementById('codigo').value;
			document.form2.action = "teso-clasificaprediosedita.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
			document.form2.submit();
		}

		function iratras(scrtop, numpag, limreg, filtro) {
			var idcta = document.getElementById('codigo').value;
			location.href = "teso-clasificapredios.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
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
	<?php
	$numpag = $_GET['numpag'];
	$limreg = $_GET['limreg'];
	$scrtop = 26 * (int) $totreg;
	?>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='teso-clasificaprediosguarda.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='teso-clasificapredios.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="iratras(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro; ?>)" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
		<input type="hidden" name="cambioestado" id="cambioestado" value="<?php echo $_POST['cambioestado']; ?>">
		<input type="hidden" name="nocambioestado" id="nocambioestado" value="<?php echo $_POST['nocambioestado']; ?>">
		<?php
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
		if ($_GET['idproceso'] != "") {
			echo "<script>document.getElementById('codrec').value=$_GET[idproceso];</script>";
		}
		$sqlr = "SELECT * FROM teso_clasificapredios ORDER BY nombre DESC";
		$res = mysqli_query($linkbd, $sqlr);
		$r = ($res ? mysqli_fetch_row($res) : null);
		$_POST['maximo'] = $r[0];
		if ($_POST['oculto'] == "") {
			if ($_POST['codrec'] != "" || $_GET['idproceso'] != "") {
				if ($_POST['codrec'] != "") {
					$sqlr = "SELECT * FROM teso_clasificapredios WHERE codigo=$_POST[codrec]";
				} else {
					$sqlr = "SELECT * FROM teso_clasificapredios WHERE codigo=$_GET[idproceso]";
				}
			} else {
				$sqlr = "SELECT * FROM teso_clasificapredios WHERE nombre DESC";
			}
			$res = mysqli_query($linkbd, $sqlr);
			$row = ($res ? mysqli_fetch_row($res) : null);
			$_POST['codigo'] = $row[0];
		}
		$_POST['cambioestado'] = "";
		$_POST['nocambioestado'] = "";
		$_POST['contdet'] = 0;

		if (($_POST['oculto'] != "2") && ($_POST['oculto'] != "7")) {
			$sqlr = "SELECT * FROM teso_clasificapredios WHERE codigo=$_POST[codigo] ORDER BY nombre";
			$resp = mysqli_query($linkbd, $sqlr);
			while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
				$_POST['codigo'] = $row[0];
				$_POST['nombre'] = strtoupper($row[1]);
				$_POST['estado'] = $row[2];
			}
		}
		unset($_POST['estadosub']);
		unset($_POST['dids']);
		unset($_POST['dnvars']);
		unset($_POST['dadjs']);
		$sqlr2 = "SELECT * FROM teso_clasificapredios WHERE codigo=$_POST[codigo] ORDER BY nombre";
		$resp2 = mysqli_query($linkbd, $sqlr2);
		while ($row2 = ($resp2 ? mysqli_fetch_row($resp2) : null)) {
			$_POST['dids'][] = $row2[3];
			$_POST['dnvars'][] = $row2[4];
			$_POST['dadjs'][] = $row2[1];
			$_POST['estadosub'][] = $row2[2];
			$_POST['contdet'] = $_POST['contdet'] + 1;
		}
		//*****************************************************************
		if ($_POST['cambioestado'] != "") {
			require_once __DIR__ . '/vendor/autoload.php';
			\Modules\Tesoreria\ImpuestoPredial\RetiredScreen::blockPage('AMS Predial > Estatutos prediales (ams-treasury/property_tax/settings/statutes)');
			if ($_POST['cambioestado'] == "1") {
				$sqlr = "UPDATE teso_clasificapredios SET estado='S' WHERE  codigo='$_POST[codigo]'";
				(($__q = mysqli_query($linkbd, $sqlr)) ? mysqli_fetch_row($__q) : null);
			} else {
				$sqlr = "UPDATE teso_clasificapredios SET estado='N' WHERE  codigo='$_POST[codigo]'";
				(($__q = mysqli_query($linkbd, $sqlr)) ? mysqli_fetch_row($__q) : null);
			}
			echo "<script>document.form2.cambioestado.value='';document.form2.submit();</script>";
		}
		//*****************************************************************
		if ($_POST['nocambioestado'] != "") {
			if ($_POST['nocambioestado'] == "1") {
				$_POST['lswitch1'][$_POST['idestado']] = 1;
			} else {
				$_POST['lswitch1'][$_POST['idestado']] = 0;
			}
			echo "<script>document.form2.nocambioestado.value=''</script>";
		}
		//NEXT
		$sqln = "SELECT * FROM teso_clasificapredios WHERE codigo > $_POST[codigo] ORDER BY nombre ASC LIMIT 1";
		$resn = mysqli_query($linkbd, $sqln);
		$row = ($resn ? mysqli_fetch_row($resn) : null);
		$next = $row[0];
		//PREV
		$sqlp = "SELECT * FROM teso_clasificapredios WHERE codigo < $_POST[codigo]  ORDER BY nombre DESC LIMIT 1";
		$resp = mysqli_query($linkbd, $sqlp);
		$row = ($resp ? mysqli_fetch_row($resp) : null);
		$prev = $row[0];
		?>
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="4">Editar Clasificaci&oacute;n de Predios</td>
				<td class="cerrar" style="width:7%"><a href="contra-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:8%">Codigo:</td>
				<td style="width:10%;">
					<a href="#" onClick="atrasc(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro; ?>, <?php echo $prev; ?>)"><img src="imagenes/back.png" alt="anterior" align="absmiddle"></a>
					<input type="text" name="codigo" id="codigo" value="<?php echo $_POST['codigo'] ?>" style="width:50%;" readonly>
					<a href="#" onClick="adelante(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro; ?>, <?php echo $next; ?>)"><img src="imagenes/next.png" alt="siguiente" align="absmiddle"></a>
					<input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo">
					<input type="hidden" value="<?php echo $_POST['codrec'] ?>" name="codrec" id="codrec">
				</td>
				<td class="saludo1" style="width:8%">Nombre</td>
				<td><input type="text" name="nombre" id="nombre" value="<?php echo $_POST['nombre'] ?>" style="width:80%;" readonly></td>
			</tr>
			<tr>
				<td class="saludo1">Estado</td>
				<td>
					<select name="estado" id="estado" onKeyUp="return tabular(event,this)" style="width:80%;">
						<option value="S" <?php if ($_POST['estado'] == 'S') echo "SELECTED"; ?>>Activo</option>
						<option value="N" <?php if ($_POST['estado'] == 'N') echo "SELECTED"; ?>>Inactivo</option>
					</select>
				</td>
			</tr>
		</table>
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="4">Agregar Rango Avaluo</td>
			</tr>
			<tr>
				<td class="saludo1" style="width:8%">Id:</td>
				<td style="width:10%;"><input name="iddet" id="iddet" type="text" value="<?php echo $_POST['iddet']; ?>" style="width:60%;"></td>
				<td class="saludo1" style="width:8%">Nombre:</td>
				<td>
					<input name="nombredet" id="nombredet" type="text" value="<?php echo $_POST['nombredet']; ?>" style="width:54.5%;">
					<input type="button" name="agregar" id="agregar" value="   Agregar   " onClick="agregardetalle()">
				</td>
			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="1">
		<input type="hidden" value="0" name="agregadet">

		<input type="hidden" name="idestado" id="idestado" value="<?php echo $_POST['idestado']; ?>">
		<input type="hidden" name="contdet" id="contdet" value="<?php echo $_POST['contdet'] ?>">
		<input type='hidden' name='elimina' id='elimina' value="<?php echo $_POST['elimina']; ?>">
		<div class="subpantalla" style="height:56%; width:99.6%; overflow-x:hidden;">
			<table class="inicio">
				<tr>
					<td class="titulos" colspan="4">Detalles Clasificaci&oacute;n</td>
				</tr>
				<tr>
					<td class="titulos2" style="width:5%;">No</td>
					<td class="titulos2">Rango avaluo</td>
					<td class='titulos2' colspan='2' style="width:5%;">ESTADO</td>
				</tr>
				<?php
				if ($_POST['elimina'] != '') {
					$posi = $_POST['elimina'];
					unset($_POST['estadosub'][$posi]);
					unset($_POST['dids'][$posi]);
					unset($_POST['dnvars'][$posi]);
					unset($_POST['dadjs'][$posi]);
					$_POST['estadosub'] = is_array($_POST['estadosub']) ? array_values($_POST['estadosub']) : null;
					$_POST['dids'] = is_array($_POST['dids']) ? array_values($_POST['dids']) : null;
					$_POST['dnvars'] = is_array($_POST['dnvars']) ? array_values($_POST['dnvars']) : null;
					$_POST['dadjs'] = is_array($_POST['dadjs']) ? array_values($_POST['dadjs']) : null;
					echo "<script>document.form2.elimina.value='';</script>";
				}
				if ($_POST['agregadet'] == '1') {


					if (is_array($_POST['dids']) ? in_array($_POST['iddet'], $_POST['dids']) : null) {
						echo "<script>despliegamodalm('visible','2','ID del Detalle duplicado favor corregir');</script>";
					} else {

						$_POST['estadosub'][] = "T";
						$_POST['dids'][] = $_POST['iddet'];
						$_POST['dnvars'][] = $_POST['nombredet'];
						$_POST['dadjs'][] = $_POST['adjuntodet'];
						$_POST['agregadet'] = 0;
						echo "
                                    <script>
                                        document.form2.contdet.value=parseInt(document.form2.contdet.value)+1;
                                        document.form2.iddet.value='';
                                        document.form2.nombredet.value=''; 
                                        document.form2.iddet.focus();	
                                    </script>
                                    ";
					}
				}
				$iter = 'saludo1a';
				$iter2 = 'saludo2';
				for ($x = 0; $x < count((array) $_POST['dnvars']); $x++) {
					echo "
                            <input type='hidden' class='inpnovisibles' name='estadosub[]' value='" . $_POST['estadosub'][$x] . "'>
                            <tr class='$iter' style='text-transform:uppercase'>
                                <td><input type='text' class='inpnovisibles' name='dids[]' value='" . $_POST['dids'][$x] . "' readonly ></td>
                                <td ><input type='text' class='inpnovisibles' name='dnvars[]' value='" . $_POST['dnvars'][$x] . "' style='text-transform:uppercase' readonly></td>";
					if ($_POST['estadosub'][$x] != "T") {
						if ($_POST['estadosub'][$x] == 'S') {
							$imgsem = "src='imagenes/sema_verdeON.jpg' title='Activo'";
							$coloracti = "#0F0";
							$_POST['lswitch1'][$_POST['dids'][$x]] = 0;
						} else {
							$imgsem = "src='imagenes/sema_rojoON.jpg' title='Inactivo'";
							$coloracti = "#C00";
							$_POST['lswitch1'][$_POST['dids'][$x]] = 1;
						}
						echo "<td style='text-align:center;'><img $imgsem style='width:20px'/></td><td><input type='range' name='lswitch1[]' value='" . $_POST['lswitch1'][$_POST['dids'][$x]] . "' min ='0' max='1' step ='1' style='background:$coloracti; width:60%' onChange='cambioswitch(\"" . $_POST['dids'][$x] . "\",\"" . $_POST['lswitch1'][$_POST['dids'][$x]] . "\")' $abilitado /></td></tr>";
					} else {
						echo "<td colspan='2' style='text-align:center;'><a href='#' onclick='eliminar($x);'><img src='imagenes/del.png'></a></td></tr>";
					}
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
				}
				?>
			</table>
		</div>
		<?php
		//********guardar
		if ($_POST['oculto'] == "2") {
			$sqlr = "UPDATE teso_clasificapredios SET nombre='$_POST[nombre]',estado='$_POST[estado]' WHERE codigo=$_POST[codigo]";
			if (!mysqli_query($linkbd, $sqlr)) {
				echo "<script>alert('ERROR EN LA CREACION DEL ANEXO');</script>";
			} else {
				for ($x = 0; $x < count((array) $_POST['dnvars']); $x++) {
					//ECHO $_POST[dnvars][$x];
					if ($_POST['estadosub'][$x] == "T") {
						$sqlr = "insert into teso_clasificapredios(codigo,nombre,estado,id_rango,nom_rango) values ('" . $_POST['codigo'] . "','" . $_POST['nombre'] . "','S','" . $_POST['dids'][$x] . "','" . $_POST['dnvars'][$x] . "') ";
						$result = mysqli_query($linkbd, $sqlr);
					}
				}
				echo "<script>despliegamodalm('visible','3','Se Modifico la Clasificación de Predios con Exito');</script>";
			}
		}
		?>
	</form>
	</div>
	</div>
</body>

</html>
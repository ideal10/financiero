<?php
require "comun.inc";
require "funciones.inc";
require "conversor.php";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
if (!checkPermisoLegacy("u", "contra-modalidadanexobusca.php")) {
	header("location: index2");
	die();
}
$scroll = $_GET['scrtop'];
$totreg = $_GET['totreg'];
$idcta = $_GET['idcta'];
$altura = $_GET['altura'];
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="UTF-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>IDEAL 10 SAS - Parametrización</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function guardar() {
			if (document.form2.modalidad.value != '' && document.form2.submodalidad.value != '' && document.form2.contdet.value != 0) {
				despliegamodalm('visible', '4', 'Esta Seguro de Modificar los Datos B�sicos del Contrato', '1');
			} else {
				despliegamodalm('visible', '2', 'Faltan datos para Modificar los Datos B�sicos del Contrato');
				document.form2.modalidad.focus();
				document.form2.modalidad.select();
			}
		}

		function agregardetalle() {
			if (document.form2.estado.value != "" && document.form2.anexos.value != "") {
				document.form2.agregadet.value = 1;
				document.getElementById('oculto').value = '7';
				document.form2.contdet.value = parseInt(document.form2.contdet.value) + 1;
				document.form2.submit();
			} else {
				despliegamodalm('visible', '2', 'Faltan datos para Agregar el Anexo');
			}
		}

		function eliminar(variable) {
			document.getElementById('elimina').value = variable;
			despliegamodalm('visible', '4', 'Esta Seguro de Eliminar el Anexo', '2');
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

		function funcionmensaje() {}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.getElementById('oculto').value = '2';
					document.form2.submit();
					break;
				case "2":
					document.getElementById('oculto').value = '6';
					document.form2.contdet.value = parseInt(document.form2.contdet.value) - 1;
					document.form2.submit();
					break;
			}
		}
	</script>
	<script>
		function adelante(scrtop, numpag, limreg, filtro, next) {
			if (parseFloat(document.form2.idcomp.value) < parseFloat(document.form2.maximo.value)) {
				document.getElementById('oculto').value = '1';
				document.getElementById('modalidadcod').value = next;
				var idcta = document.getElementById('modalidadcod').value;
				document.form2.action = "contra-modalidadanexoedita.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
				document.form2.submit();
			}
		}

		function atrasc(scrtop, numpag, limreg, filtro, prev) {
			if (document.form2.cuenta.value > 1) {
				document.getElementById('oculto').value = '1';
				document.getElementById('modalidadcod').value = prev;
				var idcta = document.getElementById('modalidadcod').value;
				document.form2.action = "contra-modalidadanexoedita.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
				document.form2.submit();
			}
		}

		function iratras(scrtop, numpag, limreg) {
			var idcta = document.getElementById('modalidadcod').value;
			location.href = "contra-modalidadanexobusca.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg;
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'para']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'para']); ?>

	<span id="todastablas2"></span>
	<?php
	$numpag = $_GET['numpag'];
	$limreg = $_GET['limreg'];
	$scrtop = 26 * (int) $totreg;
	?>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='contra-modalidadanexo.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='contra-modalidadanexobusca.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('para-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="iratras(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>)" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
	<form name="form2" method="post">
		<?php
		if ($_GET['idproceso'] != "") {
			echo "<script>document.getElementById('codrec').value=$_GET[idproceso];</script>";
		}
		if ($_GET['idproceso2'] != "") {
			echo "<script>document.getElementById('codrec2').value=$_GET[idproceso2];</script>";
		}
		$sqlr = "SELECT * FROM contramodalidadanexos ORDER BY idanexo DESC";
		$res = mysqli_query($linkbd, $sqlr);
		$r = $res ? mysqli_fetch_row($res) : null;
		$_POST['maximo'] = $r[0];
		if ($_POST['oculto'] == "") {
			if ($_POST['codrec'] != "" || $_GET['idproceso'] != "") {
				if ($_POST['codrec'] != "") {
					$sqlr = "SELECT * FROM contramodalidadanexos WHERE idmodalidad=" . $_POST['codrec'] . " AND idpadremod=" . $_POST['codrec2'];
				} else {
					$sqlr = "SELECT * FROM contramodalidadanexos WHERE idmodalidad=" . $_GET['idproceso'] . " AND idpadremod=" . $_GET['idproceso2'];
				}
			} else {
				$sqlr = "SELECT * FROM contramodalidadanexos ORDER BY idanexo DESC";
			}
			$res = mysqli_query($linkbd, $sqlr);
			$row = $res ? mysqli_fetch_row($res) : null;
			$_POST['modalidadcod'] = $row[0];
			$_POST['submodalidadcod'] = $row[1];
		}
		if (($_POST['oculto'] != "2") && ($_POST['oculto'] != "6") && ($_POST['oculto'] != "7")) {
			$_POST['contdet'] = 0;
			$sqlr = "SELECT * FROM contramodalidadanexos WHERE idmodalidad=" . $_POST['modalidadcod'] . " AND idpadremod=" . $_POST['submodalidadcod'] . " ORDER BY idanexo";
			$resp = mysqli_query($linkbd, $sqlr);
			while ($resp && ($row = mysqli_fetch_row($resp))) {
				$sqlf = "SELECT Fijo FROM contraanexos WHERE id='$row[2]'";
				$resf = mysqli_query($linkbd, $sqlf);
				$rowf = $resf ? mysqli_fetch_row($resf) : null;
				$_POST['estado'] = $row[5];
				$_POST['obligatorio'] = $row[4];
				$_POST['manex'][] = $row[2];
				$_POST['mestad'][] = $row[5];
				$_POST['mobliga'][] = $row[4];;
				$_POST['contdet'] = \App\LegacyNumber::of($_POST['contdet']) + 1;
				$_POST['mbloqueo'][] = $rowf[0];
			}
		}
		$sqlr = "SELECT descripcion_valor FROM dominios WHERE nombre_dominio='MODALIDAD_SELECCION' AND (valor_final IS NULL OR valor_final='' ) AND valor_inicial=" . $_POST['modalidadcod'];
		$resp = mysqli_query($linkbd, $sqlr);
		$row = $resp ? mysqli_fetch_row($resp) : null;
		$_POST['modalidad'] = strtoupper($row[0]);
		$sqlr = "SELECT descripcion_valor FROM dominios WHERE nombre_dominio='MODALIDAD_SELECCION' AND valor_final=" . $_POST['modalidadcod'] . " AND valor_inicial=" . $_POST['submodalidadcod'];
		$resp = mysqli_query($linkbd, $sqlr);
		$row = $resp ? mysqli_fetch_row($resp) : null;
		$_POST['submodalidad'] = strtoupper($row[0]);
		if ($_POST['agregadet'] == '1') {
			if (\App\LegacyNumber::of($_POST['contdet']) == 1) {
				$contb = 0;
				unset($_POST['manex']);
				unset($_POST['mestad']);
				unset($_POST['mobliga']);
				unset($_POST['esfijo']);
				unset($_POST['mbloqueo']);
				$sqlr = "SELECT id FROM contraanexos WHERE Fijo='S' ORDER BY id";
				$resp = mysqli_query($linkbd, $sqlr);
				while ($resp && ($row = mysqli_fetch_row($resp))) {
					$_POST['manex'][] = 1;
					$_POST['mestad'][] = "S";
					$_POST['mobliga'][] = "S";
					$_POST['mbloqueo'][] = "S";
					$_POST['esfijo'][] = "N";
					$contb++;
				}
				$_POST['contdet'] = \App\LegacyNumber::of($_POST['contdet']) + $contb;
			}
			$_POST['manex'][] = $_POST['anexos'];
			$_POST['mestad'][] = $_POST['estado'];
			$_POST['mobliga'][] = "S";
			$_POST['mbloqueo'][] = "N";
			if ($_POST['obligatorio'] == "") {
				$_POST['mobliga'][] = "S";
			} else {
				$_POST['mobliga'][] = $_POST['obligatorio'];
			}
			$_POST['anexos'] = "";
			$_POST['agregadet'] = 0;
			echo "<script>document.form2.nombredet.value='';document.form2.nombredet.focus();</script>";
		}
		//NEXT
		$sqln = "SELECT * FROM contramodalidadanexos WHERE idmodalidad > " . $_POST['modalidadcod'] . " ORDER BY idanexo ASC LIMIT 1";
		$resn = mysqli_query($linkbd, $sqln);
		$row = $resn ? mysqli_fetch_row($resn) : null;
		$next = $row[0];
		//PREV
		$sqlp = "SELECT * FROM contramodalidadanexos WHERE idmodalidad < " . $_POST['modalidadcod'] . " ORDER BY idanexo DESC LIMIT 1";
		$resp = mysqli_query($linkbd, $sqlp);
		$row = $resp ? mysqli_fetch_row($resp) : null;
		$prev = $row[0];
		?>
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="4" style="width:90%">Editar Datos B&aacute;sicos Contratos</td>
				<td class="cerrar" style="width:6%"><a href="para-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:5%">Modalidad:</td>
				<td style="width:20%">
					<a href="#" onClick="atrasc(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro; ?>, <?php echo $prev; ?>)"><img src="imagenes/back.png" alt="anterior" align="absmiddle"></a>
					<input id="modalidad" name="modalidad" style="width:50%" type="text" value="<?php echo $_POST['modalidad'] ?>" readonly>
					<a href="#" onClick="adelante(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro; ?>, <?php echo $next; ?>)"><img src="imagenes/next.png" alt="siguiente" align="absmiddle"></a>
					<input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo">
					<input type="hidden" value="<?php echo $_POST['codrec'] ?>" name="codrec" id="codrec">
					<input type="hidden" value="<?php echo $_POST['codrec2'] ?>" name="codrec2" id="codrec2">
					<input id="modalidadcod" name="modalidadcod" type="hidden" value="<?php echo $_POST['modalidadcod'] ?>">
				</td>
				<td class="saludo1" style="width:8%">Proceso:</td>
				<td style="width:28%">
					<input id="submodalidad" name="submodalidad" style="width:60%" type="text" value="<?php echo $_POST['submodalidad'] ?>" readonly>
					<input id="submodalidadcod" name="submodalidadcod" type="hidden" value="<?php echo $_POST['submodalidadcod'] ?>">
				</td>
			</tr>
		</table>
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="7">Agregar Anexos</td>
			</tr>
			<tr>
				<td class="saludo1" style="width:8%">Anexo:</td>
				<td style="width:30%">
					<select id="anexos" name="anexos" class="elementosmensaje" style="width:80%" onKeyUp="return tabular(event,this)">
						<option onChange="" value="">Seleccione....</option>
						<?php
						$sqlr = "SELECT * FROM contraanexos WHERE Fijo='N' AND estado='S' ORDER BY id ASC  ";
						$res = mysqli_query($linkbd, $sqlr);
						while ($res && ($rowEmp = mysqli_fetch_assoc($res))) {
							if (!(is_array($_POST['manex']) ? in_array($rowEmp['id'], $_POST['manex']) : null)) {
								$sqlr2 = "SELECT * FROM contramodalidadanexos WHERE idmodalidad=" . $_POST['modalidad'] . " AND idpadremod=" . $_POST['submodalidad'] . " AND idanexo=" . $rowEmp['id'];
								$res2 = mysqli_query($linkbd, $sqlr2);
								if (($res2 ? mysqli_num_rows($res2) : null) == 0) {
									echo "<option value= " . $rowEmp['id'];
									$i = $rowEmp['id'];
									if ($i == $_POST['anexos']) {
										echo "  SELECTED";
										$_POST['octradicacion'] = $rowEmp['nombre'];
									}
									if ($rowEmp['fase'] == 1) {
										$fase = "Precontractual";
									} else if ($rowEmp['fase'] == 2) {
										$fase = "Contractual";
									} else if ($rowEmp['fase'] == 3) {
										$fase = "Postcontractual";
									}
									echo ">" . $rowEmp['id'] . " - " . $rowEmp['nombre'] . " (" . $fase . ")" . "</option>";
								}
							}
						}
						?>
					</select>
				</td>
				<td class="saludo1" style="width:10%">Soporte para Pago:</td>
				<td style="width:10%">
					<select name="estado" id="estado" onKeyUp="return tabular(event,this)" onChange="document.form2.ocuestado.value=1;document.form2.oculto.value=6; document.form2.submit();">
						<option value="S" <?php if ($_POST['estado'] == 'S') echo "SELECTED"; ?>>SI</option>
						<option value="N" <?php if ($_POST['estado'] == 'N') echo "SELECTED"; ?>>NO</option>
					</select>
				</td>
				<td class="saludo1" style="width:6%">Obligatorio:</td>
				<td style="width:10%">
					<select name="obligatorio" id="obligatorio" onKeyUp="return tabular(event,this)" disabled>
						<option value="S" <?php if ($_POST['obligatorio'] == 'S') echo "SELECTED"; ?>>SI</option>
						<option value="N" <?php if ($_POST['obligatorio'] == 'N') echo "SELECTED"; ?>>NO</option>
					</select>
				</td>
				<td><input type="button" name="agregar" id="agregar" value="   Agregar   " onClick="agregardetalle();"></td>
			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="1">
		<input type="hidden" name="ocuestado" id="ocuestado" value="<?php echo $_POST['ocuestado'] ?>">
		<input type="hidden" name="agregadet" value="0">
		<input type="hidden" name="contdet" id="contdet" value="<?php echo $_POST['contdet'] ?>">
		<input type="hidden" name="elimina" id="elimina" value="<?php echo $_POST['elimina'] ?>">
		<div class="subpantallac5" style="height:59.7%; width:99.6%; overflow-x:hidden;">
			<table class="inicio">
				<tr>
					<td class="titulos" colspan="5">Detalles Anexos</td>
				</tr>
				<tr>
					<td class="titulos2">ID Anexos</td>
					<td class="titulos2"> Anexos</td>
					<td class="titulos2">Soporte para Pagos</td>
					<td class="titulos2">Obligatorio</td>
					<td class="titulos2">Eliminar</td>
				</tr>
				<?php
				if (\App\LegacyNumber::of($_POST['ocuestado']) == 1) {
					if ($_POST['estado'] == 'S') {
						echo "<script>document.form2.obligatorio.value='S';document.form2.obligatorio.disabled=true;</script>";
					} else {
						echo "<script>document.form2.obligatorio.disabled=false;</script>";
					}
					$_POST['ocuestado'] = 0;
				}
				if ($_POST['oculto'] == '6') {
					$posi = $_POST['elimina'];
					unset($_POST['manex'][$posi]);
					unset($_POST['mestad'][$posi]);
					unset($_POST['mobliga'][$posi]);
					unset($_POST['esfijo'][$posi]);
					unset($_POST['mbloqueo'][$posi]);
					$_POST['manex'] = is_array($_POST['manex']) ? array_values($_POST['manex']) : null;
					$_POST['mestad'] = is_array($_POST['mestad']) ? array_values($_POST['mestad']) : null;
					$_POST['mobliga'] = is_array($_POST['mobliga']) ? array_values($_POST['mobliga']) : null;
					$_POST['esfijo'] = is_array($_POST['esfijo']) ? array_values($_POST['esfijo']) : null;
					$_POST['mbloqueo'] = is_array($_POST['mbloqueo']) ? array_values($_POST['mbloqueo']) : null;
					$_POST['elimina'] = '';
					$_POST['oculto'] = '1';
				}
				$iter = 'saludo1';
				$iter2 = 'saludo2';
				for ($x = 0; $x < count((array) $_POST['mestad']); $x++) {
					$sqlr = "SELECT nombre,fase FROM contraanexos WHERE id=" . $_POST['manex'][$x];
					$resp = mysqli_query($linkbd, $sqlr);
					$row = $resp ? mysqli_fetch_row($resp) : null;
					$nomanex = $row[0];
					if ($row[1] == 1) {
						$fase = "Precontractual";
					} else if ($row[1] == 2) {
						$fase = "Contractual";
					} else {
						$fase = "Postcontractual";
					}
					if ($_POST['mbloqueo'][$x] == 'S') {
						$beliminar = "<a href='#'><img src='imagenes/candado.png' style='width:18px' title='Bloqueado'></a>";
					} else {
						$beliminar = "<a href='#' onclick='eliminar($x)'><img src='imagenes/del.png' style='width:16px' title='Eliminar'></a>";
					}
					echo "
							<tr class='$iter' >
								<td  style='width:6%'><input class='inpnovisibles'  name='manex[]' value='" . $_POST['manex'][$x] . "' type='text' readonly ></td>
								<td style='width:60%'><input class='inpnovisibles' name='manex2[]' value='" . $nomanex . " (" . $fase . ")' type='text' style='width:100%;' readonly></td>
								<td style='width:6%'><input class='inpnovisibles' name='mestad[]' value='" . $_POST['mestad'][$x] . "' type='text'  readonly></td>
								<td style='width:6%'><input class='inpnovisibles' name='mobliga[]' value='" . $_POST['mobliga'][$x] . "' type='text' readonly></td>
								<td  align=\"middle\" >$beliminar</td>
								<input name='mbloqueo[]' value='" . $_POST['mbloqueo'][$x] . "' type='hidden'>

							</tr>";
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
				}
				?>
			</table>
		</div>
		<?php
		if ($_POST['oculto'] == "2") //********guardar
		{
			$sqlr = "DELETE * FROM contramodalidadanexos WHERE idmodalidad=" . $_POST['modalidadcod'] . " AND idpadremod=" . $_POST['submodalidadcod'];
			$resp = mysqli_query($linkbd, $sqlr);
			$row = $resp ? mysqli_fetch_row($resp) : null;
			for ($x = 0; $x < count((array) $_POST['mestad']); $x++) {
				$sqlr2 = "SELECT fase FROM contraanexos WHERE id=" . $_POST['manex'][$x];
				$res2 = mysqli_query($linkbd, $sqlr2);
				$row2 = $res2 ? mysqli_fetch_row($res2) : null;
				$sqlr = "insert into contramodalidadanexos (idmodalidad,idpadremod,idanexo,obligatorio,estado,fase) values ('$_POST[modalidadcod]','$_POST[submodalidadcod]','" . $_POST['manex'][$x] . "','" . $_POST['mobliga'][$x] . "','" . $_POST['mestad'][$x] . "','" . $row2[0] . "') ";
				mysqli_query($linkbd, $sqlr);
			}
			echo "<script>despliegamodalm('visible','3','Se Modificaron los Datos B�sicos de Contrato con Exito');</script>";
		}
		?>
	</form>
	</div>
	</div>
</body>

</html>
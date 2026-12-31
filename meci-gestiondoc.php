<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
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
	<title>IDEAL 10 - Herramientas MIPG</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo filemtime('JQuery/jquery-2.1.4.min.js'); ?>"></script>
	<script>
		function mostrarg(_valor) {
			document.getElementById("ventanamensaje1").style.visibility = _valor;
		}

		function guardar() {
			var validacion01 = document.getElementById('titulofmt').value;
			if (document.form2.procesos.value != '' && document.form2.tdocumento.value != '' && validacion01.trim() != '' && document.form2.fechapro.value != '' && document.form2.responsable.value != '' && document.form2.nomarch.value != '' && document.form2.versiona.value != '' && document.form2.versionb.value != '') {
				if (document.form2.versionanta.value != '') {
					if (document.form2.versiona.value == document.form2.versionanta.value) {
						if (document.form2.versionb.value > document.form2.versionantb.value) {
							despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
						} else {
							despliegamodalm('visible', '2', 'La Versión debe ser mayor a la Versión Anterior');
							document.form2.versionb.focus();
							document.form2.versionb.select();
						}
					} else if (document.form2.versiona.value > document.form2.versionanta.value) {
						despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
					} else {
						despliegamodalm('visible', '2', 'La Versión debe ser mayor a la Versión Anterior');
						document.form2.versiona.focus();
						document.form2.versiona.select();
					}

				} else {
					despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
				}
			} else {
				despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
			}
		}

		function codspid(cod, pre) {
			var codigo = document.form2.codigospid.value;
			if (cod == "pro") {
				if (pre == "") {
					pre = "000";
				}
				document.form2.codigospid.value = pre + codigo.substring(3, 16);
			} else {
				if (pre == "") {
					pre = "00";
				}
				document.form2.codigospid.value = codigo.substring(0, 10) + pre + codigo.substring(12, 16);
			}
		}

		function buscares(e) {
			if (document.form2.responsable.value != "") {
				document.form2.bres.value = '1';
				document.form2.submit();
			}
		}

		function activapoli(pre) {
			if (pre == "PO") {
				document.form2.politicas.style.visibility = "visible";
				document.form2.estadopo.value = "visible";
			} else {
				document.form2.politicas.style.visibility = "hidden";
				document.form2.politicas.value = "";
				document.form2.estadopo.value = "hidden";
			}
		}

		function cargadatos(pre) {

			if (pre == "pro") {
				var infor = document.form2.procesos.value;
				var infodiv = infor.split('-');
				document.form2.preprocesoid.value = (infodiv[0]);
				document.form2.preproceso.value = (infodiv[1]);
			} else {
				var infor = document.form2.tdocumento.value;
				var infodiv = infor.split('-');
				activapoli(infodiv[1]);
				document.form2.predocumentoid.value = infodiv[0];
				document.form2.predocumento.value = infodiv[1];
			}
			document.form2.ocul2.value = '';
			document.form2.submit();
		}

		function despliegamodal2(_valor) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				document.getElementById('ventana2').src = "meci-gestiondocresponsables.php";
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
			document.location.href = "meci-gestiondoc.php";
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.getElementById('oculto').value = "2";
					document.form2.submit();
					break;
			}
		}
	</script>
	<?php
	titlepag();
	?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'meci']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'meci']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='meci-gestiondoc.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='meci-gestiondocbusca.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('meci-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<form name="form2" method="post" enctype="multipart/form-data">
		<script>
			activapoli("<?php echo $_POST['estadopo']; ?>")
		</script>
		<?php
		if ($_POST['oculto'] == "") {
			$_POST['idarchivo'] = selconsecutivo('callistadoc', 'id');
			$sqlr = "SELECT depto,mnpio FROM configbasica";
			$row = ($legacyQueryResult = mysqli_query($linkbd, $sqlr)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
			$_POST['coddane'] = $row[0] . $row[1];
		}
		if ($_POST['ocul2'] == "") {
			$mx = 0;
			$sqlr = "SELECT MAX(id) FROM calgestiondoc where proceso='$_POST[preprocesoid]' AND documento='$_POST[predocumentoid]'";
			$resp = mysqli_query($linkbd, $sqlr);
			while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
				$mx = $row[0];
			}
			$mx++;
			if ($_POST['preproceso'] == "") {
				$_POST['preproceso'] = "000";
			}
			if ($_POST['predocumento'] == "") {
				$_POST['predocumento'] = "00";
			}
			$conc = "";
			if ($mx < 100) {
				$conc = "0";
			}
			if ($mx < 10) {
				$conc = $conc . "0";
			}
			$_POST['codigo'] = $conc . $mx;
			$bandera = false;
			if ($_POST['predocumento'] != "00") {
				if ($_POST['predocumento'] == "PO") {
					if ($_POST['politicas'] != "") {
						$bandera = true;
					}
				} else {
					$bandera = true;
				}
			}
			$_POST['codigospid'] = "$_POST[preproceso]-$_POST[coddane]-$_POST[predocumento]-$_POST[codigo]";
			if ($_POST['preproceso'] != "000" && $bandera) {
				if ($_POST['politicas'] == "") {
					$sqlr = "SELECT * FROM calgestiondoc where estado='S' AND proceso='$_POST[preprocesoid]' AND documento='$_POST[predocumentoid]'";
				} else {
					$sqlr = "SELECT * FROM calgestiondoc where estado='S' AND proceso='$_POST[preprocesoid]' AND documento='$_POST[predocumentoid]' AND politicas='$_POST[politicas]'";
				}
				$resp = mysqli_query($linkbd, $sqlr);
				$ntr = $resp instanceof \mysqli_result ? mysqli_num_rows($resp) : null;
				if ($ntr >= 1) {
					$row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null;
					$nresul = buscaresponsable($_POST['responsable']);
					if ($nresul != '') {
						$_POST['nresponsable'] = $nresul;
					} else {
						$_POST['nresponsable'] = "";
					}
					try {
						$contenido = App\Storage::uploads()->get("informacion/calidad_documental/cambios/" . basename((string) $row2[9]));
					} catch (App\Storage\StorageException) {
						$contenido = "";
					}
					$_POST['tcambios'] = $contenido;
				} else {
					if ($_POST['predocumento'] != "PO") {
						$sqlr = "SELECT MAX(idarchivo) FROM calgestiondoc where proceso='$_POST[preprocesoid]' AND documento='$_POST[predocumentoid]'";
					} else {
						$sqlr = "SELECT MAX(idarchivo) FROM calgestiondoc where proceso='$_POST[preprocesoid]' AND documento='$_POST[predocumentoid]' AND politicas='$_POST[politicas]'";
					}
					$resp = mysqli_query($linkbd, $sqlr);
					while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
						if ($row[0] == "") {
							$mxa = 0;
						} else {
							$mxa = $row[0];
						}
					}
					if ($mxa != 0) {
						$sqlr2 = "SELECT * FROM callistadoc where id='$mxa'";
						$resp2 = mysqli_query($linkbd, $sqlr2);
						$row2 = $resp2 instanceof \mysqli_result ? mysqli_fetch_row($resp2) : null;
						$versat = explode(".", $row2[2]);
						$nresul = buscaresponsable($row2[5]);
						if ($nresul != '') {
							$_POST['nresponsable'] = $nresul;
						} else {
							$_POST['nresponsable'] = "";
						}
						try {
							$contenido = App\Storage::uploads()->get("informacion/calidad_documental/cambios/" . basename((string) $row2[9]));
						} catch (App\Storage\StorageException) {
							$contenido = "";
						}
						$_POST['tcambios'] = $contenido;
					}
				}
			}
		}
		if ($_POST['bres'] == '1') {
			$nresul = buscaresponsable($_POST['responsable']);
			if ($nresul != '') {
				$_POST['nresponsable'] = $nresul;
			} else {
				"<script>alert('No existe o est\xe1 vinculado un funcionario con este documento')</script>";
				$_POST['nresponsable'] = "";
			}
			$_POST['bres'] = "";
		}
		?>
		<table class="inicio ancho">
			<tr>
				<td class="titulos" colspan="7" width="100%">Crear Documento de Calidad</td>
				<td class="boton02" onclick="location.href='meci-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td class="saludo1" style="width:2cm;">Proceso:</td>
				<td style="width:30%">
					<select id="procesos" name="procesos" class="elementosmensaje" style="width:95%;text-transform:uppercase;" onKeyUp="return tabular(event,this)" onChange="cargadatos('pro');">
						<option value="-">Seleccione....</option>
						<?php
						$sqlr = "SELECT * FROM calprocesos ORDER BY id ASC  ";
						$res = mysqli_query($linkbd, $sqlr);
						while ($rowEmp = $res instanceof \mysqli_result ? mysqli_fetch_assoc($res) : null) {
							if ($_POST['procesos'] == "$rowEmp[id]-$rowEmp[prefijo]") {
								echo "<option style='text-transform:uppercase;' value='$rowEmp[id]-$rowEmp[prefijo]' SELECTED>$rowEmp[id] - $rowEmp[nombre]</option>";
								$_POST['octradicacion'] = $rowEmp['nombre'];
							} else {
								echo "<option style='text-transform:uppercase;' value='$rowEmp[id]-$rowEmp[prefijo]'>$rowEmp[id] - $rowEmp[nombre]</option>";
							}
						}
						?>
					</select>
				</td>
				<td class="saludo1" style="width:2.5cm;">Documento:</td>
				<td style="width:25%">
					<select id="tdocumento" name="tdocumento" class="elementosmensaje" style="width:95%;text-transform:uppercase;" onKeyUp="return tabular(event,this)" onChange="cargadatos('doc');">
						<option value="-">Seleccione....</option>
						<?php
						$sqlr = "SELECT * FROM caldocumentos ORDER BY id ASC  ";
						$res = mysqli_query($linkbd, $sqlr);
						while ($rowEmp = $res instanceof \mysqli_result ? mysqli_fetch_assoc($res) : null) {
							if ($_POST['tdocumento'] == "$rowEmp[id]-$rowEmp[prefijo]") {
								echo "<option style='text-transform:uppercase;' value='$rowEmp[id]-$rowEmp[prefijo]' SELECTED>$rowEmp[id] - $rowEmp[nombre]</option>";
								$_POST['octradicacion'] = $rowEmp['nombre'];
							} else {
								echo "<option style='text-transform:uppercase;' value='$rowEmp[id]-$rowEmp[prefijo]'>$rowEmp[id] - $rowEmp[nombre]</option>";
							}
						}
						?>
					</select>
				</td>
				<td colspan="2">
					<select id="politicas" name="politicas" class="elementosmensaje" style="width:100%;text-transform:uppercase; <?php if ($_POST['estadopo'] != '') {
																																		echo (" visibility:$_POST[estadopo];");
																																	} else {
																																		echo ("visibility:hidden;");
																																	} ?>" onKeyUp="return tabular(event,this)" onChange="document.form2.ocul2.value='';document.form2.submit();">
						<option value="">Seleccione....</option>
						<?php
						$sqlr = "SELECT * FROM dominios WHERE nombre_dominio='TIPOS_DE_POLITICAS' ORDER BY length(valor_inicial),valor_inicial ASC  ";
						$res = mysqli_query($linkbd, $sqlr);
						while ($rowEmp = $res instanceof \mysqli_result ? mysqli_fetch_assoc($res) : null) {
							if ($rowEmp['valor_inicial'] == $_POST['politicas']) {
								echo "<option style='text-transform:uppercase;' value='$rowEmp[valor_inicial]' SELECTED>$rowEmp[valor_inicial] - $rowEmp[descripcion_valor]</option>";
								$_POST['octradicacion'] = $rowEmp['descripcion_valor'];
							} else {
								echo "<option style='text-transform:uppercase;' value='$rowEmp[valor_inicial]'>$rowEmp[valor_inicial] - $rowEmp[descripcion_valor]</option>";
							}
						}
						?>
					</select>
				</td>
			</tr>
			<tr>
				<td class="saludo1" style="width:2cm;">T&iacute;tulo:</td>
				<td><input type="text" id="titulofmt" name="titulofmt" style="width:95%" value="<?php echo $_POST['titulofmt'] ?>"></td>
				<td class="saludo1" style="width:2.5cm;">C&oacute;digo SPID:</td>
				<td><input type="text" id="codigospid" name="codigospid" value="<?php echo $_POST['codigospid'] ?>" style="width:95%" readonly></td>
				<td class="saludo1" style="width:2cm;">C&oacute;digo Alt:</td>
				<td><input type="text" id="codigoet" name="codigoet" style="width:100%" value="<?php echo $_POST['codigoet'] ?>"></td>
			</tr>
		</table>
		<table class="inicio ancho">
			<tr>
				<td class="titulos" colspan="9">Informaci&oacute;n Documento</td>
			</tr>
			<tr>
				<td class="saludo1">Fecha Aprobaci&oacute;n:</td>
				<td style="width:10%">
					<input type="text" style="width:75%" name="fechapro" value="<?php echo $_POST['fechapro'] ?>" maxlength="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971541" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="width: 25%;height: 30px;">&nbsp;<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971541');" title="Calendario" class="icobut" />
				</td>
				<td class="saludo1">Responsable:</td>
				<td style="width:10%"><input type="text" id="responsable" name="responsable" style="width:100%" onKeyPress="return solonumeros(event);" onKeyUp="return tabular(event,this)" onBlur="buscares(event)" value="<?php echo $_POST['responsable'] ?>" onClick="document.getElementById('responsable').focus(); document.getElementById('responsable').select();"></td>
				<td colspan="2" style="width:25%">
					<a href="#" onClick="despliegamodal2('visible');" style="width:25%"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a>
					<input type="text" name="nresponsable" id="nresponsable" value="<?php echo $_POST['nresponsable'] ?>" style=" width:88.5% " readonly>
				</td>
				<td class="saludo1">Plantilla</td>
				<td><input type="text" name="nomarch" id="nomarch" style="width:100%" value="<?php echo $_POST['nomarch'] ?>" readonly></td>
				<td>
					<div class='upload'>
						<a href="#" title="Cargar Documento"><input type="file" name="plantillaad" onChange="document.form2.submit();" />
							<img src='imagenes/upload01.png' style="width:18px" /></a>
					</div>
				</td>
			</tr>
			<tr>
				<td class="saludo1">Versi&oacute;n:</td>
				<td>
					<input type="text" name="versiona" style="width:25; text-align:right;" value="<?php echo $_POST['versiona'] ?>" onKeyPress="return solonumeros(event);">.<input type="text" name="versionb" style="width:25%;" value="<?php echo $_POST['versionb'] ?>" onKeyPress="return solonumeros(event);">
				</td>
				<td class="saludo1">Versi&oacute;n Anterior:</td>
				<td>
					<input type="text" id="versionanta" name="versionanta" style="width:25%; text-align:right;" onkeypress="return solonumeros(event);" value="<?php echo $_POST['versionanta'] ?>" readonly>.<input type="text" id="versionantb" name="versionantb" style="width:25%" onkeypress="return solonumeros(event);" value="<?php echo $_POST['versionantb'] ?>" readonly>
				</td>
				<td class="saludo1" style="width:10%">Mejora o Cambio:</td>
				<td><input type="checkbox" name="mejcam" id="mejcam" <?php if (isset($_REQUEST['mejcam'])) {
																			echo "checked";
																		} ?> value="<?php echo $_POST['mejcam'] ?>" /></td>
			</tr>
		</table>
		<table class="inicio">
			<tr>
				<td class="titulos">Descripci&oacute;n, mejoras y cambios realizados</td>
			</tr>
			<tr>
				<td style="height:150px;"><textarea id="tcambios" name="tcambios" style="width:100%; height:100%; resize:none;"><?php echo $_POST['tcambios'] ?></textarea></td>
			</tr>
		</table>
		<input type="hidden" name="preproceso" id="preproceso" value="<?php echo $_POST['preproceso'] ?>">
		<input type="hidden" name="preprocesoid" id="preprocesoid" value="<?php echo $_POST['preprocesoid'] ?>">
		<input type="hidden" name="predocumento" id="predocumento" value="<?php echo $_POST['predocumento'] ?>">
		<input type="hidden" name="predocumentoid" id="predocumentoid" value="<?php echo $_POST['predocumentoid'] ?>">
		<input type="hidden" name="coddane" id="coddane" value="<?php echo $_POST['coddane'] ?>">
		<input type="hidden" name="codigo" id="codigo" value="<?php echo $_POST['codigo'] ?>">
		<input type="hidden" name="idarchivo" id="idarchivo" value="<?php echo $_POST['idarchivo'] ?>">
		<input type="hidden" name="idanterior" id="idanterior" value="<?php echo $_POST['idanterior'] ?>">
		<input type="hidden" name="idarchivoant" id="idarchivoant" value="<?php echo $_POST['idarchivoant'] ?>">
		<input type="hidden" name="estadopo" id="estadopo" value="<?php echo $_POST['estadopo'] ?>">
		<input type="hidden" name="bres" id="bres" value="<?php echo $_POST['bres'] ?>">
		<input type="hidden" name="cargat" id="cargat" value="<?php echo $_POST['cargat'] ?>">
		<input type="hidden" name="arcori" id="arcori" value="<?php echo $_POST['arcori'] ?>">
		<input type="hidden" name="oculto" id="oculto" value="1">
		<input type="hidden" name="ocul2" id="ocul2" value="1">
		<?php
		if ($_POST['oculto'] == "2") //********guardar
		{
			if ($_POST['idanterior'] != "") {
				$sqlr = "UPDATE calgestiondoc SET estado='N' WHERE id='$_POST[idanterior]' AND proceso='$_POST[preprocesoid]' AND documento='$_POST[predocumentoid]' AND politicas='$_POST[politicas]'";
				mysqli_query($linkbd, $sqlr);
			}
			$sqlr = "INSERT INTO calgestiondoc (id,proceso,documento,politicas,codigospid,codigoalt,titulo,idarchivo,estado) VALUES ('$_POST[codigo]', '$_POST[preprocesoid]','$_POST[predocumentoid]','$_POST[politicas]','$_POST[codigospid]','$_POST[codigoet]','$_POST[titulofmt]','$_POST[idarchivo]', 'S') ";
			if (!mysqli_query($linkbd, $sqlr)) {
				echo "<script>alert('ERROR EN LA CREACION DEL ANEXO');document.form2.nombre.focus();</script>";
			} else {
				if (isset($_REQUEST['mejcam'])) {
					$checkmejora = 1;
				} else {
					$checkmejora = 0;
				}
				if ($_POST['versiona'] != "" && $_POST['versionb'] != "") {
					$vers1 = "$_POST[versiona].$_POST[versionb]";
				} else {
					$vers1 = "";
				}
				if ($_POST['versionanta'] != "" && $_POST['versionantb'] != "") {
					$vers2 = "$_POST[versionanta].$_POST[versionantb]";
				} else {
					$vers2 = "";
				}
				$trozos = explode(".", $_POST['nomarch']);
				$extension = end($trozos);
				$nomar = "$_POST[codigospid].$extension";
				if ($_POST['arcori'] == $_POST['nomarch']) {
					$dircarga = "informacion/calidad_documental/documentos/"; // @storage-path
				} else {
					$dircarga = "informacion/calidad_documental/temp/"; // @storage-path
				}
				App\Storage::attempt(fn () => App\Storage::uploads()->copy($dircarga . basename($_POST['nomarch']), "informacion/calidad_documental/documentos/" . basename($nomar)));
				$sqlr2 = "INSERT INTO callistadoc(id,codigospid,version,versionant,fechaprov,idresponsable,nomarchivo,estado,fechamejora,cambios,mejocam) VALUES ('$_POST[idarchivo]', '$_POST[codigospid]','$vers1','$vers2','$_POST[fechapro]','$_POST[responsable]','$nomar','S','', '$_POST[codigospid].txt','$checkmejora')";
				mysqli_query($linkbd, $sqlr2);
				//combertir en .txt	el textarea	
				App\Storage::attempt(fn () => App\Storage::uploads()->put("informacion/calidad_documental/cambios/" . basename($_POST['codigospid']) . ".txt", $_REQUEST['tcambios'] . "\n")) or die("Problemas en la creacion");
				echo "<script>despliegamodalm('visible','1','Se ha almacenado el Documento de Calidad con Exito');</script>";
			}
		}
		if (is_uploaded_file($_FILES['plantillaad']['tmp_name'])) //archivos
		{
			$rutaad = "informacion/calidad_documental/temp/"; // @storage-path
			App\Storage::attempt(fn () => App\Storage::uploads()->deleteDirectory($rutaad));
			try {
				$archivoSubido = basename(App\Storage::uploads()->storeUpload($_FILES['plantillaad'], $rutaad, overwrite: true));
			} catch (App\Storage\StorageException) {
				$archivoSubido = '';
			}
		?><script>
				document.getElementById('nomarch').value = '<?php echo $archivoSubido; ?>';
			</script><?php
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
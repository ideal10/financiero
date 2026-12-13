<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require 'comun.inc';
require 'funciones.inc';
require 'conversor.php';
sesion();
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang=es>

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 SAS - Gestion humana</title>
	<link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="favicon.ico" rel="shortcut icon" />
	<link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script>
		function guardar() {
			valord = document.getElementsByName('tfecha[]');
			if (valord.length > 0) {
				Swal.fire({
					icon: 'question',
					title: '¿Seguro que quieres guardar la retención?',
					showDenyButton: true,
					confirmButtonText: 'Guardar',
					confirmButtonColor: '#01CC42',
					denyButtonText: 'Cancelar',
					denyButtonColor: '#FF121A',
				}).then(
					(result) => {
						if (result.isConfirmed) {
							document.form2.oculto.value = "2";
							document.form2.submit();
						} else if (result.isDenied) {
							Swal.fire({
								icon: 'info',
								title: 'No se guardo la retención',
								confirmButtonText: 'Continuar',
								confirmButtonColor: '#FF121A',
								timer: 2500
							});
						}
					}
				)
			} else {
				Swal.fire({
					icon: 'error',
					title: 'Error!',
					text: 'Falta asignar retenciones a un funcionario',
					confirmButtonText: 'Continuar',
					confirmButtonColor: '#FF121A',
					timer: 3500
				});
			}
		}

		function validar(formulario) {
			document.form2.submit();
		}

		function buscater(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bt.value = '1';
				document.form2.submit();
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
			document.location.href = "hum-retencionesbuscar.php";
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.form2.oculto.value = "2";
					document.form2.submit();
					break;
				case "2":
					document.form2.oculto.value = "3";
					document.form2.submit();
					break;
			}
		}

		function despliegamodal2(_valor, _num) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				document.getElementById('ventana2').src = "ventanacargafuncionariosretenciones.php?objeto=tercero";
			}
		}

		function fagregar() {
			var vvigencia = document.form2.vigencia.value;
			if (document.form2.tiporete.value != "-1") {
				if (document.form2.ntercero.value != "") {
					if (document.form2.valrete.value != "") {
						if (vvigencia.length >= "4") {
							if (document.form2.variablepago.value != "-1") {
								document.form2.oculto.value = "4";
								document.form2.submit();
							} else {
								Swal.fire({
									icon: 'error',
									title: 'Error!',
									text: 'Falta aignar el tipo de pago',
									confirmButtonText: 'Continuar',
									confirmButtonColor: '#FF121A',
									timer: 3500
								});
							}
						} else {
							Swal.fire({
								icon: 'error',
								title: 'Error!',
								text: 'Falta asignar la vigencia',
								confirmButtonText: 'Continuar',
								confirmButtonColor: '#FF121A',
								timer: 3500
							});
						}
					} else {
						Swal.fire({
							icon: 'error',
							title: 'Error!',
							text: 'Falta asignar el valor de la retención',
							confirmButtonText: 'Continuar',
							confirmButtonColor: '#FF121A',
							timer: 3500
						});
					}
				} else {
					Swal.fire({
						icon: 'error',
						title: 'Error!',
						text: 'Falta asignar un funcionario',
						confirmButtonText: 'Continuar',
						confirmButtonColor: '#FF121A',
						timer: 3500
					});
				}
			} else {
				Swal.fire({
					icon: 'error',
					title: 'Error!',
					text: 'Falta seleccionar el tipo de retención',
					confirmButtonText: 'Continuar',
					confirmButtonColor: '#FF121A',
					timer: 3500
				});
			}
		}

		function eliminar(variable) {
			Swal.fire({
				icon: 'question',
				title: '¿Esta seguro de eliminar la retención?',
				showDenyButton: true,
				confirmButtonText: 'Eliminar',
				confirmButtonColor: '#01CC42',
				denyButtonText: 'Cancelar',
				denyButtonColor: '#FF121A',
			}).then(
				(result) => {
					if (result.isConfirmed) {
						document.getElementById('elimina').value = variable;
						document.form2.oculto.value = "3";
						document.form2.submit();
					}
				}
			)
		}
	</script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'hum']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'hum']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="location.href='hum-retencionesagregar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="location.href='hum-retencionesbuscar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="location.href='hum-menunomina.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
		if ($_POST['oculto'] == '') {
			$_POST['fecha'] = date("d/m/Y");
			$_POST['periodo'] = date("m");
		}
		preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
		$_POST['vigencia'] = $fecha[3];
		if ($_POST['bt'] == '1') {
			$nresul = buscatercero($_POST['tercero']);
			if ($nresul != '') {
				$_POST['ntercero'] = $nresul;
				$sqlr = "
						SELECT codfun, GROUP_CONCAT(descripcion ORDER BY CONVERT(valor, SIGNED INTEGER) SEPARATOR '<->')
						FROM hum_funcionarios
						WHERE (item = 'VALESCALA') AND codfun=(SELECT codfun FROM hum_funcionarios WHERE descripcion='" . $_POST['tercero'] . "' AND estado='S') AND estado='S'
						GROUP BY codfun";
				$resp2 = mysqli_query($linkbd, $sqlr);
				$row2 = $resp2 instanceof \mysqli_result ? mysqli_fetch_row($resp2) : null;
				$_POST['salbas'] = $row2[1];
			} else {
				$_POST['ntercero'] = "";
			}
		}
		?>
		<table class="inicio ancho" style="width:99.7%;">
			<tr>
				<td class="titulos" colspan="10">:: Retenciones funcionarios</td>
				<td class="cerrar" style="width:7%" onClick="location.href='hum-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td class="tamano01" style="width:4cm;">Fecha registro:</td>
				<td style="width:12%"><input type="text" name="fecha" id="fc_1198971545" title="DD/MM/YYYY" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)" maxlength="10" style="width:100%;" class="colordobleclik" onDblClick="displayCalendarFor('fc_1198971545');" autocomplete="off" onChange=""></td>
				<td class="tamano01" style="width:3.5cm;">Tipo Retenci&oacute;n:</td>
				<td colspan="4">
					<select name="tiporete" id="tiporete" style="width:100%;">
						<option value="-1">Seleccione ....</option>
						<?php
						$sqlr = "SELECT id, codigo, nombre FROM tesoretenciones WHERE estado = 'S' AND nomina = '1' ORDER BY codigo";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($_POST['tiporete'] == $row[0]) {
								echo "<option value='$row[0]' SELECTED>$row[1] - $row[2]</option>";
								$_POST['ntiporete'] = $row[1];
							} else {
								echo "<option value='$row[0]'>$row[1] - $row[2]</option>";
							}
						}
						?>
					</select>
					<input type="hidden" name="ntiporete" id="ntiporete" value="<?php echo $_POST['ntiporete'] ?>" />
				</td>
			</tr>
			<tr>
				<td class="tamano01">Vigencia:</td>
				<td><input type="text" name="vigencia" id="vigencia" value="<?php echo $_POST['vigencia'] ?>" onKeyUp="return tabular(event,this)" readonly></td>
				<td class="tamano01">Tipo de Pago:</td>
				<td colspan="4">
					<select name="variablepago" id="variablepago" class="tamano02" style="width:100%;">
						<option value="-1">Seleccione ....</option>
						<?php
						$sqlr = "SELECT codigo,nombre FROM ccpethumvariables WHERE estado='S'";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if (is_array($vtiponum ?? null) && in_array($row[0], $vtiponum)) {
								$vartip = "S";
							} else {
								$vartip = "N";
							}
							if ($_POST['variablepago'] == $row[0]) {
								if ($vartip == "N") {
									echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
								}
							} else {
								if ($vartip == "N") {
									echo "<option value='$row[0]' >$row[0] - $row[1]</option>";
								}
							}
						}
						?>
					</select>
				</td>
			</tr>
			<tr>
				<td class="tamano01">Funcionario:</td>
				<td><input type="text" id="tercero" name="tercero" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onChange="buscater(event)" value="<?php echo $_POST['tercero']; ?>" style="width:100%;" class="colordobleclik" autocomplete="off" onDblClick="despliegamodal2('visible');"></td>
				<td colspan="5"><input type="text" name="ntercero" id="ntercero" value="<?php echo $_POST['ntercero']; ?>" style="width: 100%;" readonly /></td>
			</tr>
			<tr>
				<td class="tamano01">Salario B&aacute;sico:</td>
				<td><input type="text" name="salbas" id="salbas" value="<?php echo $_POST['salbas']; ?>" style="width:100%;" readonly /></td>
				<td class="tamano01">Valor Retenci&oacute;n:</td>
				<td style="width:12%;"><input type="text" name="valrete" id="valrete" value="<?php echo $_POST['valrete'] ?>" style="width:100%;" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" /></td>
				<td class="tamano01" style="width:2.5cm;">Mes:</td>
				<td style="width:12%;">
					<select name="periodo" id="periodo" style="width:100%">
						<option value="-1">Seleccione ....</option>
						<?php
						$sqlr = "SELECT id, nombre FROM meses ORDER BY id";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($_POST['periodo'] == $row[0]) {
								echo "<option value='$row[0]' SELECTED>$row[1]</option>";
								$_POST['nmes'] = $row[1];
							} else {
								echo "<option value='$row[0]'>$row[1]</option>";
							}
						}
						?>
					</select>
					<input type="hidden" name="nmes" id="nmes" value="<?php echo $_POST['nmes'] ?>">
				</td>
				<td colspan="2">&nbsp;&nbsp;<em class="botonflechaverde" onClick="fagregar();">Agregar</em></td>
			</tr>
		</table>
		<div class="subpantalla" style="height:47%; width:99.5%;overflow-x:hidden;">
			<table class="inicio">
				<tr>
					<td class="titulos" colspan="10">Retenciones Asignadas a Funcionarios</td>
				</tr>
				<tr>
					<td class="titulos2" style="width:5%;">Item</td>
					<td class="titulos2" style="width:5%;">T.R.</td>
					<td class="titulos2" style="width:5%;">T.P.</td>
					<td class="titulos2" style="width:10%;">Documento</td>
					<td class="titulos2">Nombre funcionario</td>
					<td class="titulos2" style="width:10%;">Salario b&aacute;sico</td>
					<td class="titulos2" style="width:10%;">Valor retenci&oacute;n</td>
					<td class="titulos2" style="width:10%;">Mes</td>
					<td class="titulos2" style="width:5%;">Vigencia</td>
					<td class="titulos2" style="width:3%;text-align:center;"><img src="imagenes/del.png" /></td>
				</tr>
				<?php
				if ($_POST['oculto'] == '3') {
					$posi = $_POST['elimina'];
					unset($_POST['tfecha'][$posi]);
					unset($_POST['ttreste'][$posi]);
					unset($_POST['tntreste'][$posi]);
					unset($_POST['ttercero'][$posi]);
					unset($_POST['tntercero'][$posi]);
					unset($_POST['tsalbas'][$posi]);
					unset($_POST['tvalrete'][$posi]);
					unset($_POST['tperiodo'][$posi]);
					unset($_POST['tnmes'][$posi]);
					unset($_POST['tvigencia'][$posi]);
					unset($_POST['tvpago'][$posi]);
					$_POST['tfecha'] = is_array($_POST['tfecha']) ? array_values($_POST['tfecha']) : null;
					$_POST['ttreste'] = is_array($_POST['ttreste']) ? array_values($_POST['ttreste']) : null;
					$_POST['tntreste'] = is_array($_POST['tntreste']) ? array_values($_POST['tntreste']) : null;
					$_POST['ttercero'] = is_array($_POST['ttercero']) ? array_values($_POST['ttercero']) : null;
					$_POST['tntercero'] = is_array($_POST['tntercero']) ? array_values($_POST['tntercero']) : null;
					$_POST['tsalbas'] = is_array($_POST['tsalbas']) ? array_values($_POST['tsalbas']) : null;
					$_POST['tvalrete'] = is_array($_POST['tvalrete']) ? array_values($_POST['tvalrete']) : null;
					$_POST['tperiodo'] = is_array($_POST['tperiodo']) ? array_values($_POST['tperiodo']) : null;
					$_POST['tnmes'] = is_array($_POST['tnmes']) ? array_values($_POST['tnmes']) : null;
					$_POST['tvigencia'] = is_array($_POST['tvigencia']) ? array_values($_POST['tvigencia']) : null;
					$_POST['tvpago'] = is_array($_POST['tvpago']) ? array_values($_POST['tvpago']) : null;
					$_POST['elimina'] = '';
				}
				if ($_POST['oculto'] == '4') {
					$_POST['tfecha'][] = $_POST['fecha'];
					$_POST['ttreste'][] = $_POST['tiporete'];
					$_POST['tntreste'][] = $_POST['ntiporete'];
					$_POST['ttercero'][] = $_POST['tercero'];
					$_POST['tntercero'][] = $_POST['ntercero'];
					$_POST['tsalbas'][] = $_POST['salbas'];
					$_POST['tvalrete'][] = $_POST['valrete'];
					$_POST['tperiodo'][] = $_POST['periodo'];
					$_POST['tnmes'][] = $_POST['nmes'];
					$_POST['tvigencia'][] = $_POST['vigencia'];
					$_POST['tvpago'][] = $_POST['variablepago'];
					echo "
						<script>
							document.form2.tercero.value='';
							document.form2.ntercero.value='';
							document.form2.salbas.value='';
							document.form2.valrete.value='';
							document.form2.tercero.select();
						</script>";
				}
				$co = "saludo1a";
				$co2 = "saludo2";
				for ($x = 0; $x < count((array) $_POST['tfecha']); $x++) {
					echo "
						<input type='hidden' name='tfecha[]' value='" . $_POST['tfecha'][$x] . "'/>
						<input type='hidden' name='tvpago[]' value='" . $_POST['tvpago'][$x] . "'/>
						<input type='hidden' name='ttreste[]' value='" . $_POST['ttreste'][$x] . "'/>
						<input type='hidden' name='tntreste[]' value='" . $_POST['tntreste'][$x] . "'/>
						<input type='hidden' name='ttercero[]' value='" . $_POST['ttercero'][$x] . "'/>
						<input type='hidden' name='tntercero[]' value='" . $_POST['tntercero'][$x] . "'/>
						<input type='hidden' name='tsalbas[]' value='" . $_POST['tsalbas'][$x] . "'/>
						<input type='hidden' name='tvalrete[]' value='" . $_POST['tvalrete'][$x] . "'/>
						<input type='hidden' name='tperiodo[]' value='" . $_POST['tperiodo'][$x] . "'/>
						<input type='hidden' name='tnmes[]' value='" . $_POST['tnmes'][$x] . "'/>
						<input type='hidden' name='tvigencia[]' value='" . $_POST['tvigencia'][$x] . "'/>
						<tr class='$co'>
							<td class='icoop' style='text-align:right;' >" . ($x + 1) . "&nbsp;</td>
							<td class='icoop' style='text-align:right;'>" . $_POST['tntreste'][$x] . "&nbsp;</td>
							<td class='icoop' style='text-align:right;'>" . $_POST['tvpago'][$x] . "&nbsp;</td>
							<td class='icoop' style='text-align:right;'>" . number_format((float) ($_POST['ttercero'][$x] ?? 0), 0) . "&nbsp;</td>
							<td class='icoop' >" . $_POST['tntercero'][$x] . "&nbsp;</td>
							<td class='icoop' style='text-align:right;'>$ " . number_format((float) ($_POST['tsalbas'][$x] ?? 0), 0) . "&nbsp;</td>
							<td class='icoop' style='text-align:right;'>$ " . number_format((float) ($_POST['tvalrete'][$x] ?? 0), 0) . "&nbsp;</td>
							<td class='icoop' >" . $_POST['tnmes'][$x] . "&nbsp;</td>
							<td class='icoop' style='text-align:right;'>" . $_POST['tvigencia'][$x] . "&nbsp;</td>
							<td class='icoop' style='text-align:center;'><img src='imagenes/del.png' onclick='eliminar($x)'></td>
						</tr>";
					$aux = $co;
					$co = $co2;
					$co2 = $aux;
				}
				?>
			</table>
		</div>
		<?php
		if ($_POST['oculto'] == "2") {
			$conval = 0;
			for ($x = 0; $x < count((array) $_POST['tfecha']); $x++) {
				$sqlr = "SELECT MAX(id) FROM hum_retencionesfun";
				$res = mysqli_query($linkbd, $sqlr);
				$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
				$numid = $row[0] + 1;
				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['tfecha'][$x], $fecha);
				$fechaf = "$fecha[3]-$fecha[2]-$fecha[1]";
				$sqlr = "INSERT INTO hum_retencionesfun(id, fecha, tiporetencion, docfuncionario, nomfuncionario, salbasico, valorretencion, mes, vigencia, estadopago, estado, tipopago) VALUES ('$numid ', '$fechaf', '" . $_POST['ttreste'][$x] . "', '" . $_POST['ttercero'][$x] . "', '" . $_POST['tntercero'][$x] . "', '" . $_POST['tsalbas'][$x] . "', '" . $_POST['tvalrete'][$x] . "', '" . $_POST['tperiodo'][$x] . "', '" . $_POST['tvigencia'][$x] . "', 'N', 'S', '" . $_POST['tvpago'][$x] . "')";
				if (!mysqli_query($linkbd, $sqlr)) {
					$conval++;
				}
			}
			if ($conval > 0) {
				echo "
						<script>
							Swal.fire({
								icon: 'error',
								title: 'Error!',
								text: 'Error al Almacenar Retenciones', 
								confirmButtonText: 'Continuar',
								confirmButtonColor: '#FF121A',
								timer: 3500
							});
						</script>";
			} else {
				echo "
						<script>
							Swal.fire({
								icon: 'success',
								title: 'Se Almacenaron todas las Retenciones Exitosamente',
								showConfirmButton: true,
								confirmButtonText: 'Continuar',
								confirmButtonColor: '#01CC42',
								timer: 3500
							}).then((response) => {
								document.location.href = 'hum-retencionesbuscar.php';
							});
						</script>";
			}
		}
		?>
		<input type="hidden" name="bt" id="bt" value="0" />
		<input type='hidden' name='elimina' id='elimina' />
		<input type="hidden" name="oculto" id="oculto" value="1" />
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
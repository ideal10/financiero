<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
require "conversor.php";
sesion();
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
$scrtop = $_GET['scrtop'];
$totreg = $_GET['totreg'];
$idcta = $_GET['idcta'];
$altura = $_GET['altura'];
$filtro = $_GET['filtro'];
$numpag = $_GET['numpag'];
$limreg = $_GET['limreg'];
$scrtop = 20 * (int) $totreg;
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="ie=edge" />
	<title>IDEAL 10 SAS - Gestion humana</title>
	<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css">
	<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css">
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css">
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function guardar() {
			if (document.form2.totalinca.value > 0) {
				if (document.form2.tercero.value != '' && document.form2.periodo.value != '') {
					despliegamodalm('visible', '4', 'Esta seguro de guardar', '1');
				} else {
					despliegamodalm('visible', '2', 'Faltan datos para completar las vacaciones');
				}
			} else {
				despliegamodalm('visible', '2', 'Falta asignar detalles a las vacaciones');
			}

		}

		function validar(formulario) {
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

		function funcionmensaje() {}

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
				document.getElementById('ventana2').src = "cargafuncionarios-ventana02.php?objeto=tercero";
			}
		}

		function fagregar() {
			if (document.form2.vigenciat.value != "") {
				if (document.form2.periodo.value != "-1") {
					if (document.form2.diasperiodo.value != "") {
						if (document.form2.salbas.value != "") {
							document.form2.oculto.value = "4";
							document.form2.submit();
						} else {
							despliegamodalm('visible', '2', 'Falta un funcionario con cargo asignado');
						}
					} else {
						despliegamodalm('visible', '2', 'Falta asignar dÃ­as de vacaciones');
					}
				} else {
					despliegamodalm('visible', '2', 'Falta asignar el mes');
				}
			} else {
				despliegamodalm('visible', '2', 'Falta activar la vigencia actual');
			}
		}

		function eliminar(variable) {
			document.getElementById('elimina').value = variable;
			despliegamodalm('visible', '4', 'Esta seguro de eliminar', '2');
		}

		function cambiocheck(id) {
			switch (id) {
				case '1':
					if (document.getElementById('idswibc').value == 'S') {
						document.getElementById('idswibc').value = 'N';
					} else {
						document.getElementById('idswibc').value = 'S';
					}
					break;
				case '2':
					if (document.getElementById('idswarl').value == 'S') {
						document.getElementById('idswarl').value = 'N';
					} else {
						document.getElementById('idswarl').value = 'S';
					}
					break;
				case '3':
					if (document.getElementById('idswparafiscal').value == 'S') {
						document.getElementById('idswparafiscal').value = 'N';
					} else {
						document.getElementById('idswparafiscal').value = 'S';
					}
			}
			document.form2.submit();
		}

		function iratras(scrtop, numpag, limreg, filtro, totreg, altura) {
			var codig = document.getElementById('idcomp').value;
			location.href = "hum-vacacionesagregarbuscar.php?idban=" + codig + "&scrtop=" + scrtop + "&totreg=" + totreg + "&altura=" + altura + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
		}

		function atrasc(scrtop, numpag, limreg, filtro, totreg, altura) {
			var codig = document.form2.idcomp.value;
			var minim = document.form2.minimo.value;
			codig = parseFloat(codig) - 1;
			if (codig => minim) {
				location.href = "hum-vacacioneseditar.php?idvaca=" + codig + "&scrtop=" + scrtop + "&totreg=" + totreg + "&altura=" + altura + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
			}
		}

		function adelante(scrtop, numpag, limreg, filtro, totreg, altura) {
			var codig = document.form2.idcomp.value;
			var maxim = document.form2.maximo.value;
			codig = parseFloat(codig) + 1;
			if (codig <= maxim) {
				location.href = "hum-vacacioneseditar.php?idvaca=" + codig + "&scrtop=" + scrtop + "&totreg=" + totreg + "&altura=" + altura + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
			}
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'hum']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'hum']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="location.href='hum-vacacionesagregar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="location.href='hum-vacacionesagregarbuscar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="iratras(<?php echo "'$scrtop','$numpag','$limreg','$filtro','$totreg','$altura'"; ?>)" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
		if (!$_POST['oculto']) {
			$_POST['idcomp'] = $_GET['idvaca'];
			$sqlr = "SELECT * FROM hum_vacaciones WHERE num_vaca = '" . $_POST['idcomp'] . "'";
			$resp = mysqli_query($linkbd, $sqlr);
			$row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null;
			$_POST['fecha'] = $row[1];
			$_POST['vigenciat'] = $row[2];
			$_POST['tercero'] = $row[3];
			$_POST['ntercero'] = $row[4];
			$_POST['incaeps'] = $row[5];
			$_POST['salbas'] = $row[6];
			$_POST['fechai'] = date('d/m/Y', strtotime($row[7]));
			$_POST['fechaf'] = date('d/m/Y', strtotime($row[8]));
			$_POST['swibc'] = $row[10];
			$_POST['swarl'] = $row[11];
			$_POST['swparafiscal'] = $row[12];
			$sqlr = "SELECT * FROM hum_vacaciones_det WHERE num_vaca = '" . $_POST['idcomp'] . "' AND estado != 'D'";
			$resp = mysqli_query($linkbd, $sqlr);
			while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
				$_POST['idinca'][] = $row[0];
				$_POST['viginca'][] = $row[3];
				$_POST['mesinca'][] = $row[4];
				$_POST['diasinca'][] = $row[5];
				$_POST['valordiainca'][] = $row[6];
				$_POST['valorinca'][] = $row[7];
			}
			$sqlr = "SELECT salario FROM admfiscales WHERE vigencia = '" . $_POST['vigenciat'] . "'";
			$resp = mysqli_query($linkbd, $sqlr);
			while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
				$_POST['salmin'] = $row[0];
			}
			$_POST['ideliminar'] = "";
		}
		$pf[] = [];
		$pfcp = [];
		if (\App\LegacyNumber::of($_POST['vactodos']) == 1) {
			$checkt = " checked";
		} else {
			$checkt = " ";
		}
		$sqlb = "SELECT MIN(num_vaca),MAX(num_vaca) FROM hum_vacaciones";
		$resb = mysqli_query($linkbd, $sqlb);
		$rowb = $resb instanceof \mysqli_result ? mysqli_fetch_array($resb) : null;
		$_POST['maximo'] = $rowb[1];
		$_POST['minimo'] = $rowb[0];
		?>
		<table class="inicio ancho">
			<tr>
				<td class="titulos" colspan="7">:: Asignar Vacaciones</td>
				<td class="cerrar" style="width:7%" onClick="location.href='hum-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td class="saludo1" style="width:3.5cm;">No Vacaciones:</td>
				<td style="width:12%"><img src="imagenes/back.png" onClick="atrasc(<?php echo "'$scrtop', '$numpag', '$limreg', '$filtro', '$totreg', '$altura'"; ?>)" class="icobut" title="Anterior">&nbsp;<input name="idcomp" id='idcomp' type="text" value="<?php echo $_POST['idcomp'] ?>" style="width:60%;" readonly>&nbsp;<img src="imagenes/next.png" onClick="adelante(<?php echo "'$scrtop', '$numpag', '$limreg', '$filtro', '$totreg', '$altura'"; ?>)" class="icobut" title="Sigiente"></td>
				<td class="saludo1" style="width:4cm;">Fecha Registro:</td>
				<td style="width:12%"><input type="date" name="fecha" value="<?php echo $_POST['fecha'] ?>" style="width:98%;" readonly /></td>
				<td class="saludo1" style="width:3.5cm;">Vigencia:</td>
				<td style="width:14%"><input type="text" name="vigenciat" id="vigenciat" value="<?php echo $_POST['vigenciat']; ?>" style="width:100%;" readonly /></td>
				<td rowspan="6" colspan="2" style="background:url(imagenes/vacaciones2.png); background-repeat:no-repeat; background-position:center; background-size: 60% 100%;"></td>
			</tr>
			<tr>
				<td class="saludo1">Funcionario:</td>
				<td><input type="text" id="tercero" name="tercero" value="<?php echo $_POST['tercero'] ?>" style="width:98%;" readonly /></td>
				<td colspan="4"><input type="text" name="ntercero" id="ntercero" value="<?php echo $_POST['ntercero'] ?>" style="width: 100%;" readonly /></td>
			</tr>
			<tr>
				<td class="saludo1">No. Resoluci&oacute;n:</td>
				<td><input type="text" name="incaeps" id="incaeps" value="<?php echo $_POST['incaeps'] ?>" style="width:98%;" /></td>
				<td class="saludo1">Fecha Inicial:</td>
				<td><input type="text" name="fechai" value="<?php echo $_POST['fechai'] ?>" maxlength="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="width:100%;" class="colordobleclik" onDblClick="displayCalendarFor('fc_1198971545');" autocomplete="off" onChange=""></td>
				<td class="saludo1">Fecha Final:</td>
				<td><input type="text" name="fechaf" value="<?php echo $_POST['fechaf'] ?>" maxlength="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971546" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="width:100%;" class="colordobleclik" onDblClick="displayCalendarFor('fc_1198971546');" autocomplete="off" onChange=""></td>
			</tr>
			<tr>
				<td class="saludo1">Salario Basico:</td>
				<td><input type="text" name="salbas" value="<?php echo $_POST['salbas'] ?>" style="width:100%;" /></td>
				<td class="saludo1">Mes:</td>
				<td>
					<select name="periodo" id="periodo" style="width:98%;">
						<option value="-1">Seleccione ....</option>
						<?php
						$sqlr = "SELECT * FROM meses WHERE estado = 'S'";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[0] == $_POST['periodo']) {
								echo "<option value='$row[0]' SELECTED>$row[1]</option>";
								$_POST['periodonom'] = $row[1];
								$_POST['periodonom'] = $row[2];
							} else {
								echo "<option value='$row[0]'>$row[1]</option>";
							}
						}
						?>
					</select>
				</td>
				<td class="saludo1">Dias Vacaciones:</td>
				<td><input type="text" name="diasperiodo" id="diasperiodo" value="<?php echo $_POST['diasperiodo'] ?>" style="width:98%;" /></td>
			</tr>
			<tr>
				<td class="saludo1">Pagar EPS y AFP:</td>
				<td style="width:7%">
					<div class="swsino">
						<input type="checkbox" name="swibc" class="swsino-checkbox" id="idswibc" value="<?php echo $_POST['swibc']; ?>" <?php if ($_POST['swibc'] == 'S') {
																																			echo "checked";
																																		} ?> onChange="cambiocheck('1');" />
						<label class="swsino-label" for="idswibc">
							<span class="swsino-inner"></span>
							<span class="swsino-switch"></span>
						</label>
					</div>
				</td>
				<td class="saludo1">Pagar ARL:</td>
				<td style="width:7%">
					<div class="swsino">
						<input type="checkbox" name="swarl" class="swsino-checkbox" id="idswarl" value="<?php echo $_POST['swarl']; ?>" <?php if ($_POST['swarl'] == 'S') {
																																			echo "checked";
																																		} ?> onChange="cambiocheck('2');" />
						<label class="swsino-label" for="idswarl">
							<span class="swsino-inner"></span>
							<span class="swsino-switch"></span>
						</label>
					</div>
				</td>
				<td class="saludo1">Pagar Parafiscales:</td>
				<td style="width:7%">
					<div class="swsino">
						<input type="checkbox" name="swparafiscal" class="swsino-checkbox" id="idswparafiscal" value="<?php echo $_POST['swparafiscal']; ?>" <?php if ($_POST['swparafiscal'] == 'S') {
																																									echo "checked";
																																								} ?> onChange="cambiocheck('3');" />
						<label class="swsino-label" for="idswparafiscal">
							<span class="swsino-inner"></span>
							<span class="swsino-switch"></span>
						</label>
					</div>
				</td>
			</tr>
			<tr>
				<td style="height:35px;"><em class="botonflechaverde" onClick="fagregar();">Agragar</em></td>
			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="1" />
		<input type="hidden" name="salmin" id="salmin" value="<?php echo $_POST['salmin'] ?>" />
		<div class="subpantalla" style="height:38%; width:99.5%;overflow-x:hidden">
			<table class="inicio" width="99%">
				<tr>
					<td class="titulos" colspan="9">Detalles Vacaciones</td>
				</tr>
				<tr>
					<td class="titulos2" style="width:6%">Item</td>
					<td class="titulos2" style="width:6%">Vigencia</td>
					<td class="titulos2">Mes</td>
					<td class="titulos2">Dias</td>
					<td class="titulos2">Valor Dia</td>
					<td class="titulos2">Valor Total</td>
					<td class="titulos2" style="width:8%">Eliminar</td>
				</tr>
				<?php
				if ($_POST['oculto'] == '3') {
					$posi = $_POST['elimina'];
					if ($_POST['idinca'][$posi] != "") {
						if ($_POST['ideliminar'] == "") {
							$_POST['ideliminar'] = $_POST['idinca'][$posi];
						} else {
							$_POST['ideliminar'] = $_POST['ideliminar'] . "<->" . $_POST['idinca'][$posi];
						}
					}
					unset($_POST['idinca'][$posi]);
					unset($_POST['viginca'][$posi]);
					unset($_POST['mesinca'][$posi]);
					unset($_POST['diasinca'][$posi]);
					unset($_POST['valordiainca'][$posi]);
					unset($_POST['valorinca'][$posi]);
					$_POST['idinca'] = is_array($_POST['idinca']) ? array_values($_POST['idinca']) : null;
					$_POST['viginca'] = is_array($_POST['viginca']) ? array_values($_POST['viginca']) : null;
					$_POST['mesinca'] = is_array($_POST['mesinca']) ? array_values($_POST['mesinca']) : null;
					$_POST['diasinca'] = is_array($_POST['diasinca']) ? array_values($_POST['diasinca']) : null;
					$_POST['valordiainca'] = is_array($_POST['valordiainca']) ? array_values($_POST['valordiainca']) : null;
					$_POST['valorinca'] = is_array($_POST['valorinca']) ? array_values($_POST['valorinca']) : null;
					$_POST['elimina'] = '';
				}
				if ($_POST['oculto'] == '4') {
					$totaldias = $_POST['diasperiodo'];
					$saldia = \App\LegacyNumber::divide($_POST['salbas'], 30);
					$saldo1 = $saldia * \App\LegacyNumber::of($totaldias);
					$_POST['idinca'][] = "";
					$_POST['viginca'][] = $_POST['vigenciat'];
					$_POST['mesinca'][] = $_POST['periodo'];
					$_POST['diasinca'][] = $totaldias;
					$_POST['valordiainca'][] = $saldia;
					$_POST['valorinca'][] = $saldo1;
				}
				?>
				<input type='hidden' name='elimina' id='elimina' />
				<?php
				$co = "saludo1a";
				$co2 = "saludo2";
				$sumtotal = 0;
				$_POST['totalinca'] = count((array) $_POST['valorinca']);
				$_POST['mestemp'] = "";
				$_POST['mesletras'] = "";
				$_POST['totaldiasinca'] = 0;
				for ($x = 0; $x < $_POST['totalinca']; $x++) {
					echo "
							<input type='hidden' name='idinca[]' value='" . $_POST['idinca'][$x] . "'/>
							<input type='hidden' name='mesinca[]' value='" . $_POST['mesinca'][$x] . "'/>
							<input type='hidden' name='diasinca[]' value='" . $_POST['diasinca'][$x] . "'/>
							<input type='hidden' name='valordiainca[]' value='" . $_POST['valordiainca'][$x] . "'/>
							<input type='hidden' name='valorinca[]' value='" . $_POST['valorinca'][$x] . "'/>
							<tr class='$co' draggable='true'>
								<td style='text-align:right;'>" . ($x + 1) . "&nbsp;</td>
								<td style='text-align:right;'><input type='text' name='viginca[]' value='" . $_POST['viginca'][$x] . "' style='text-align:right; width:100%' class='inpnovisibles'/></td>
								<td style='text-align:right;'>" . $_POST['mesinca'][$x] . "&nbsp;</td>
								<td style='text-align:right;'>" . $_POST['diasinca'][$x] . "&nbsp;</td>
								<td style='text-align:right;'>$ " . number_format((float) ($_POST['valordiainca'][$x] ?? 0), 0) . "&nbsp;</td>
								<td style='text-align:right;'>$ " . number_format((float) ($_POST['valorinca'][$x] ?? 0), 0) . "&nbsp;</td>
								<td style='text-align:center;'><img src='imagenes/del.png' onclick='eliminar($x)' class='icoop'></td>
							</tr>";
					$_POST['totaldiasinca'] = \App\LegacyNumber::of($_POST['totaldiasinca']) + (\App\LegacyNumber::of($_POST['diasinca'][$x]));
					$sumtotal += \App\LegacyNumber::of($_POST['valorinca'][$x]);
					$aux = $co;
					$co = $co2;
					$co2 = $aux;
					if ($_POST['mestemp'] == "") {
						$_POST['mesletras'] = mesletras($_POST['mesinca'][$x]);
						$_POST['mestemp'] = $_POST['mesinca'][$x];
					} elseif ($_POST['mestemp'] != $_POST['mesinca'][$x]) {
						$_POST['mesletras'] = $_POST['mesletras'] . " - " . mesletras($_POST['mesinca'][$x]);
						$_POST['mestemp'] = $_POST['mesinca'][$x];
					}
				}
				$totalred = round($sumtotal, 0, \RoundingMode::HalfAwayFromZero);
				$_POST['valinca'] = $totalred;
				$resultado = convertir($totalred);

				echo "
							<tr class='$iter' style='text-align:right;'>
								<td colspan='5'>Total:</td>
								<td>$ " . number_format((float) ($sumtotal ?? 0), 0) . "</td>
							 </tr>
							<tr class='titulos2'>
								<td>Son:</td>
								<td colspan='6'>$resultado PESOS</td>
							</tr>";
				?>
				<input type="hidden" name="valinca" value="<?php echo $_POST['valinca'] ?>">
				<input type="hidden" name="totalinca" id="totalinca" value="<?php echo $_POST['totalinca'] ?>">
				<input type="hidden" name="mesletras" value="<?php echo $_POST['mesletras'] ?>">
				<input type="hidden" name="mestemp" value="<?php echo $_POST['mestemp'] ?>">
				<input type="hidden" name="totaldiasinca" value="<?php echo $_POST['totaldiasinca'] ?>">
				<input type="hidden" name="ideliminar" value="<?php echo $_POST['ideliminar'] ?>">
				<input type="hidden" name="maximo" id="maximo" value="<?php echo $_POST['maximo'] ?>">
				<input type="hidden" name="minimo" id="minimo" value="<?php echo $_POST['minimo'] ?>">
			</table>
		</div>
		<?php
		if (\App\LegacyNumber::of($_POST['oculto']) == 2) {
			preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechai'], $fecha);
			$fechai = "$fecha[3]-$fecha[2]-$fecha[1]";
			preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechaf'], $fecha);
			$fechaf = "$fecha[3]-$fecha[2]-$fecha[1]";
			if ($_POST['swibc'] == 'S') {
				$pagoibc = 'S';
			} else {
				$pagoibc = 'N';
			}
			if ($_POST['swarl'] == 'S') {
				$pagoarl = 'S';
			} else {
				$pagoarl = 'N';
			}
			if ($_POST['swparafiscal'] == 'S') {
				$pagopara = 'S';
			} else {
				$pagopara = 'N';
			}
			$sqlr = "UPDATE hum_vacaciones SET num_resolucion = '" . $_POST['incaeps'] . "', fecha_ini = '$fechai', fecha_fin = '$fechaf', valor_total = '" . $_POST['valinca'] . "', paga_ibc = '$pagoibc', paga_arl = '$pagoarl', paga_para = '$pagopara', meses = '" . $_POST['mesletras'] . "', dias_total = '" . $_POST['totaldiasinca'] . "' WHERE num_vaca = '" . $_POST['idcomp'] . "'";
			if (mysqli_query($linkbd, $sqlr)) {
				echo "<script>despliegamodalm('visible','1','Incapacidad Almacenada Exitosamente');</script>";
				for ($y = 0; $y < $_POST['totalinca']; $y++) {
					if ($_POST['idinca'][$y] == "") {
						$consdet = selconsecutivo('hum_vacaciones_det', 'id_det');
						$sqlr = "INSERT INTO hum_vacaciones_det (id_det, doc_funcionario, num_vaca, vigencia, mes, dias_vaca, valor_dia, valor_total, pagar_ibc,pagar_arl, pagar_para, estado) VALUES ('$consdet', '" . $_POST['tercero'] . "', '" . $_POST['idcomp'] . "', '" . $_POST['viginca'][$y] . "', '" . $_POST['mesinca'][$y] . "', '" . $_POST['diasinca'][$y] . "', '" . $_POST['valordiainca'][$y] . "', '" . $_POST['valorinca'][$y] . "', '$pagoibc', '$pagoarl', '$pagopara','S')";
						mysqli_query($linkbd, $sqlr);
					} else {
						$sqlr1 = "UPDATE hum_vacaciones_det SET vigencia = '" . $_POST['viginca'][$y] . "', pagar_ibc = '$pagoibc', pagar_arl = '$pagoarl', pagar_para = '$pagopara' WHERE id_det = '" . $_POST['idinca'][$y] . "'";
						mysqli_query($linkbd, $sqlr1);
					}
				}
				$ideli = explode('<->', $_POST['ideliminar']);
				$totaleli = count($ideli);
				for ($y = 0; $y < $totaleli; $y++) {
					$sqlr1 = "UPDATE hum_vacaciones_det SET estado = 'D' WHERE id_det = '$ideli[$y]'";
					mysqli_query($linkbd, $sqlr1);
				}
			} else {
				echo "<script>despliegamodalm('visible','2','Error al Almacenar Incapacidad');</script>";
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
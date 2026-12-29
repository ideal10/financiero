<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
require 'funcionesnomima.inc';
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
	<title>IDEAL 10 - Parametrización</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
	<style>
		input[type='text'] {
			height: 30px;
		}

		input[type='search'] {
			height: 30px;
		}

		select {
			height: 30px;
		}
	</style>
	<script>
		function validanumeros(evt) {
			var code = (evt.which) ? evt.which : evt.keyCode;
			if (code == 8) {
				return true;
			} else if (code >= 48 && code <= 57) {
				return true;
			} else {
				return false;
			}
		}

		function despliegamodal2(_valor, _num) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				switch (_num) {
					case '0':
						document.getElementById('ventana2').src = "cargosadministrativos-ventana01.php";
						break;
					case '1':
						document.getElementById('ventana2').src = "tercerosgral-ventana04.php?objeto=tercero&nobjeto=ntercero&nfoco=tercero&valsub=SI";
						break;
					case '2':
						document.getElementById('ventana2').src = "tercerosgral-ventana01.php?objeto=eps&nobjeto=neps&nfoco=arp";
						break;
					case "3":
						document.getElementById('ventana2').src = "tercerosgral-ventana01.php?objeto=arp&nobjeto=narp&nfoco=afp";
						break;
					case "4":
						document.getElementById('ventana2').src = "tercerosgral-ventana01.php?objeto=afp&nobjeto=nafp&nfoco=fondocesa";
						break;
					case "5":
						document.getElementById('ventana2').src = "tercerosgral-ventana01.php?objeto=fondocesa&nobjeto=nfondocesa&nfoco=cargo";
						break;
					case "6":
						document.getElementById('ventana2').src = "nivelsalarial-ventana01.php";
						break;
					case "7":
						document.getElementById('ventana2').src = "proyinversion-ventana01.php";
						break;
					case "8":
						var idproy = document.getElementById('idproyecto').value;
						document.getElementById('ventana2').src = "proprogramatico-ventana01.php?idproy=" + idproy;
						break;
					case "9":
						var idproy = document.getElementById('idproyecto').value;
						var idprogr = document.getElementById('idprogramatico').value;
						document.getElementById('ventana2').src = "profuentes-ventana01.php?idproy=" + idproy + "&idprogr=" + idprogr;
						break;
				}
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
			var _cons = document.getElementById('idfunc').value;
			document.location.href = "hum-funcionarioseditar.php?idfun=" + _cons + "&scrtop=0&numpag=1&limreg=10&filtro1=&filtro2=";
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.form2.oculto.value = '2';
					document.form2.submit();
					break;
			}
		}

		function validar() {
			document.form2.submit();
		}

		function buscar(_num) {
			switch (_num) {
				case "1":
					var validacion01 = document.getElementById('tercero').value;
					if (validacion01.trim() != '') {
						document.getElementById('vbuscar').value = "1";
						document.form2.submit();
						break;
					} else {
						document.getElementById('ntercero').value = ""
						document.getElementById('direccion').value = "";
						document.getElementById('telefono').value = "";
						document.getElementById('celular').value = "";
						document.getElementById('email').value = "";
						break;
					}
			}
		}

		function guardar() {
			if ((document.form2.fechain.value != '' && existeFecha(document.form2.fechain.value)) && (document.form2.fechaeps.value != '' && existeFecha(document.form2.fechaeps.value)) && (document.form2.fechaarl.value != '' && existeFecha(document.form2.fechaarl.value)) && document.form2.nomcargoad.value != '' && document.form2.ntercero.value != '' && document.form2.neps.value != '' && document.form2.narp.value != '' && document.form2.nivsal.value != '' && document.form2.numcc.value != '') {
				despliegamodalm('visible', '4', 'Esta seguro de guardar', '1');
			} else {
				despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
			}
		}

		function validaproyecto() {
			if (document.getElementById('idproyecto').value != '') {
				despliegamodal2('visible', '8');
			} else {
				despliegamodalm('visible', '2', 'Debe seleccionar primero un proyecto');
			}
		}

		function validaprogramatico() {
			if (document.getElementById('idprogramatico').value != '') {
				despliegamodal2('visible', '9');
			} else {
				despliegamodalm('visible', '2', 'Debe seleccionar primero un prográmatico');
			}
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
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="location.href='hum-funcionarios.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="location.href='hum-funcionariosbuscar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
	<form name="form2" method="post" action="" autocomplete='off'>
		<?php
		if ($_POST['oculto'] == "") {
			$_POST['tabgroup1'] = 1;
			$_POST['porsf'] = buscaporcentajeparafiscalglobal('34');
			$_POST['porse'] = buscaporcentajeparafiscalglobal('26');
			$_POST['porpf'] = buscaporcentajeparafiscalglobal('35');
			$_POST['porpe'] = buscaporcentajeparafiscalglobal('25');
			$_POST['porccf'] = buscaporcentajeparafiscalglobal('28');
			$_POST['poricbf'] = buscaporcentajeparafiscalglobal('30');
			$_POST['porsena'] = buscaporcentajeparafiscalglobal('31');
			$_POST['porinte'] = buscaporcentajeparafiscalglobal('33');
			$_POST['poresap'] = buscaporcentajeparafiscalglobal('32');
		}
		switch ($_POST['tabgroup1']) {
			case 1:
				$check1 = 'checked';
				$check2 = $check3 = '';
				break;
			case 2:
				$check2 = 'checked';
				$check1 = $check3 = '';
				break;
			case 2:
				$check3 = 'checked';
				$check1 = $check2 = '';
				break;
		}
		?>
		<div class="tabs" style="height:74.5%; width:99.6%">
			<div class="tab">
				<input type="radio" id="tab-1" name="tabgroup1" value="1" <?php echo $check1; ?>>
				<label for="tab-1">Informaci&oacute;n general</label>
				<div class="content" style="overflow:hidden;">
					<?php
					if ($_POST['vbuscar'] == "1") {
						$sqlr = "SELECT nombre1, nombre2, apellido1, apellido2, direccion, telefono, celular, email, id_tercero FROM terceros WHERE cedulanit = '" . $_POST['tercero'] . "' AND estado = 'S'";
						$res = mysqli_query($linkbd, $sqlr);
						while ($r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
							if ($r[3] != "" && $r[1] != "") {
								$_POST['ntercero'] = "$r[2] $r[3] $r[0] $r[1]";
							} elseif ($r[3] != "") {
								$_POST['ntercero'] = "$r[2] $r[3] $r[0]";
							} elseif ($r[1] != "") {
								$_POST['ntercero'] = "$r[2] $r[0] $r[1]";
							} else {
								$_POST['ntercero'] = "$r[2] $r[0]";
							}
							if ($r[4] != "") {
								$_POST['direccion'] = $r[4];
							} else {
								$_POST['direccion'] = "SIN DIRECCION DIGITADA";
							}
							if ($r[5] != "") {
								$_POST['telefono'] = $r[5];
							} else {
								$_POST['telefono'] = "SIN NUMERO TELEFONICO";
							}
							if ($r[6] != "") {
								$_POST['celular'] = $r[6];
							} else {
								$_POST['celular'] = "SIN NUMERO CELULAR";
							}
							if ($r[7] != "") {
								$_POST['email'] = $r[7];
							} else {
								$_POST['email'] = "SIN CORREO ELECTRONICO";
							}
							$_POST['idterc'] = $r[8];
						}
						if ($_POST['nomcargoad'] == '') {
							$sqlr00 = "SELECT T1.codcargo, T1.nombrecargo, T1.clasificacion FROM planaccargos T1 INNER JOIN planestructura_terceros T2 ON T1.codcargo = T2.codcargo WHERE T1.estado = 'S' AND T2.cedulanit = '" . $_POST['tercero'] . "' AND T1.estado = 'S' AND T2.estado = 'S'";
							$resp00 = mysqli_query($linkbd, $sqlr00);
							$row00 = $resp00 instanceof \mysqli_result ? mysqli_fetch_row($resp00) : null;
							$sqlr01 = 'SELECT s.nombre,'.\Modules\GestionHumana\NivelSalarial\NivelSalarialRepository::valorSql((int) date('Y'))." FROM humnivelsalarial s WHERE s.id_nivel = '$row00[2]'";
							$resp01 = mysqli_query($linkbd, $sqlr01);
							$row01 = $resp01 instanceof \mysqli_result ? mysqli_fetch_row($resp01) : null;
							$_POST['idcargoad'] = $row00[0];
							$_POST['nomcargoad'] = $row00[1];
							$_POST['cargo'] = $row00[2];
							$_POST['nivsal'] = $row01[0];
							$_POST['asigbas'] = $row01[1];
							$_POST['asigbas2'] = "$ " . number_format((float) ($row01[1] ?? 0), 0, ',', '.');
						}
					}
					?>
					<table class="inicio ancho">
						<tr>
							<td class="titulos" colspan="7">.: Ingresar funcionario nuevo</td>
							<td class="cerrar" style="width:7%" onClick="location.href='hum-principal.php'">Cerrar</td>
						</tr>
						<tr>
							<td class='tamano01' style="width:3cm;">.: Fecha ingreso:</td>
							<td><input type="text" name="fechain" id="fc_1198971547" value="<?php echo $_POST['fechain'] ?>" maxlength="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="width:100%;" onDblClick="displayCalendarFor('fc_1198971547');" title="Fecha Ingreso" class="colordobleclik" autocomplete="off" onChange=""></td>
							<td class='tamano01'>.: Cargo:</td>
							<td colspan="2"><input type="text" name="nomcargoad" id="nomcargoad" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['nomcargoad'] ?>" style="width:100%" title="Lista de Cargos" onDblClick="despliegamodal2('visible','0');" class="colordobleclik" autocomplete="off" readonly></td>
							<td><img class="icobut" src="imagenes/ladd.png" title="Agregar Cargo" onClick="mypop=window.open('adm-cargosadmguardar.php','','');mypop.focus();"></td>
							<td rowspan="11" style="border:double;"></td>
						</tr>
						<input type="hidden" name="idcargoad" id="idcargoad" value="<?php echo $_POST['idcargoad'] ?>" />
						<tr>
							<td class="tamano01">.: Escala:</td>
							<td><input type="text" name="cargo" id="cargo" value="<?php echo $_POST['cargo'] ?>" style="width:100%;" readonly /></td>
							<td colspan="2"><input type="text" name="nivsal" id="nivsal" value="<?php echo $_POST['nivsal'] ?>" style="width:100%;" readonly></td>
							<td style="width:10%;"><input type="text" name="asigbas2" id="asigbas2" value="<?php echo $_POST['asigbas2'] ?>" style="width:100%;" readonly /></td>
							<input type="hidden" name="asigbas" id="asigbas" value="<?php echo $_POST['asigbas'] ?>" />
						</tr>
						<tr>
							<td class="tamano01">.: Tercero:</td>
							<td style="width:15%;"><input type="text" name="tercero" id="tercero" onKeyUp="return tabular(event,this)" onChange="buscar('1')" value="<?php echo $_POST['tercero'] ?>" style="width:100%" onkeypress="return validanumeros(event);" title="Listado Terceros" class="colordobleclik" onDblClick="despliegamodal2('visible','1');" autocomplete="off"></td>
							<td style="width:50%;" colspan="3"><input type="text" name="ntercero" id="ntercero" value="<?php echo $_POST['ntercero'] ?>" style="width:100%" readonly></td>
							<?php
							if ($_POST['ntercero'] == "") {
								$editer = " class='icobut1' src='imagenes/usereditd.png'";
							} else {
								$editer = " class='icobut' src='imagenes/useredit.png' onClick=\"mypop=window.open('hum-terceroseditar01.php?idter=" . $_POST['idterc'] . "','','');mypop.focus();\"";
							}
							?>
							<td style="width:1.5cm;">&nbsp;<img class="icobut" src="imagenes/usuarion.png" title="Crear Tercero" onClick="mypop=window.open('hum-terceros01.php','','');mypop.focus();" />&nbsp;<img <?php echo $editer; ?> title="Editar Tercero" /></td>
						</tr>
						<tr>
							<td class="tamano01">.: Direcci&oacute;n:</td>
							<td colspan="5"><input type="text" name="direccion" id="direccion" value="<?php echo $_POST['direccion'] ?>" style="width:100%;" readonly /></td>
						</tr>
						<tr>
							<td class="tamano01">.: Telefono:</td>
							<td><input type="text" name="telefono" id="telefono" value="<?php echo $_POST['telefono'] ?>" style="width:100%;" readonly /></td>
							<td class="tamano01" style="width:10%;">.: Celular:</td>
							<td colspan="3"><input type="text" name="celular" id="celular" value="<?php echo $_POST['celular'] ?>" style="width:100%;" readonly /></td>
						</tr>
						<tr>
							<td class="tamano01">.: E-mail:</td>
							<td colspan="5"><input type="text" name="email" id="email" value="<?php echo $_POST['email'] ?>" style="width:100%;" readonly /></td>
						</tr>
						<tr>
							<td class="tamano01">.: Cuenta:</td>
							<td><input type="text" name="tercerocta" id="tercerocta" value="<?php echo $_POST['tercerocta'] ?>" style="width:100%" /></td>
							<td class="tamano01">.: Banco:</td>
							<td colspan="3">
								<select name="bancocta" id="bancocta" style='text-transform:uppercase; width:70%; height:22px;'>
									<option value="">....</option>
									<?php
									$sqlr = "SELECT codigo, nombre FROM hum_bancosfun WHERE estado='S' ORDER BY CONVERT(codigo, SIGNED INTEGER)";
									$resp = mysqli_query($linkbd, $sqlr);
									while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
										if ($row[0] == $_POST['bancocta']) {
											echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
										} else {
											echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
										}
									}
									?>
								</select>
								&nbsp;<img class="icobut" src="imagenes/ladd.png" title="Crear Banco" onClick="mypop=window.open('hum-bancos.php','','');mypop.focus();" />&nbsp;<img class="icorot" src="imagenes/reload.png" title="Actualizar Lista Bancos" onClick="document.form2.submit();" />
							</td>
						</tr>
						<tr>
							<td class="tamano01">.: Periodo:</td>
							<td>
								<select name="tperiodo" id="tperiodo" style="width:100%;">
									<option value="-1">Seleccione ....</option>
									<option value="30" <?php if (\App\LegacyNumber::of($_POST['tperiodo']) == 30) {
															echo "SELECTED";
														} ?>>MENSUAL</option>
									<option value="15" <?php if (\App\LegacyNumber::of($_POST['tperiodo']) == 15) {
															echo "SELECTED";
														} ?>>QUINCENAL</option>
								</select>
							</td>
							<td class="tamano01">.: Unidad ejecutora</td>
							<td colspan="3">
								<select name="uniejecutora" id="uniejecutora" style='text-transform:uppercase; width:70%; height:22px;' onChange="document.form2.submit();">
									<option value="">....</option>
									<?php
									$sql = "SELECT id_cc, nombre FROM pptouniejecu WHERE estado = 'S' ORDER BY id_cc ASC";
									$res = mysqli_query($linkbd, $sql);
									while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
										if ($row[0] == $_POST['uniejecutora']) {
											echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
										} else {
											echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
										}
									}
									?>
								</select>
							</td>
						</tr>
						<tr>
							<td class="tamano01">.: Vinculaci&oacute;n:</td>
							<td>
								<select name="pvinculacion" id="pvinculacion" style="width:100%;">
									<option value="">Seleccione ....</option>
									<option value="T" <?php if ($_POST['pvinculacion'] == 'T') {
															echo " SELECTED";
														} ?>>TEMPORAL</option>
									<option value="P" <?php if ($_POST['pvinculacion'] == 'P') {
															echo " SELECTED";
														} ?>>PERMANENTE</option>
								</select>
							</td>
							<td class="tamano01">.: Secci&oacute;n Presupuestal</td>
							<td colspan="3">
								<select name="secpresupuestal" id="secpresupuestal" style='text-transform:uppercase; width:70%; height:22px;' onChange="document.form2.submit();">
									<option value=''>....</option>
									<?php
									$sql = "SELECT id_seccion_presupuestal, nombre FROM ".\Modules\Presupuesto\Dependencias\CatalogoDependencias::UNA_POR_CODIGO." dep WHERE id_unidad_ejecutora = '" . $_POST['uniejecutora'] . "' ORDER BY id_seccion_presupuestal ASC";
									$res = mysqli_query($linkbd, $sql);
									$totalsp = mysqli_affected_rows($linkbd);
									while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
										if ($row[0] == $_POST['secpresupuestal']) {
											echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
										} else {
											echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
										}
									}
									?>
								</select>
							</td>
						</tr>
						<tr>
							<td class="tamano01">.: Tipo presupuesto Salarios:</td>
							<td>
								<select name="tpresupuesto" id="tpresupuesto" style="width:100%;" onChange="document.form2.submit();">
									<?php
									switch ($_POST['tpresupuesto']) {
										case '':
											echo "
													<option value='' SELECTED>Seleccione ....</option>
													<option value='F'>FUNCIONAMIENTO</option>
													<option value='I'>INVERSION</option>
													<option value='G'>GASTOS COMERCIALIZACIÓN</option>
													";
											$_POST['tpresupuestop'] = '';
											break;
										case 'F':
											echo "
													<option value=''>Seleccione ....</option>
													<option value='F' SELECTED>FUNCIONAMIENTO</option>
													<option value='I'>INVERSION</option>
													<option value='G'>GASTOS COMERCIALIZACIÓN</option>
													";
											$_POST['tpresupuestop'] = 'F';
											break;
										case 'I':
											echo "
													<option value=''>Seleccione ....</option>
													<option value='F'>FUNCIONAMIENTO</option>
													<option value='I' SELECTED>INVERSION</option>
													<option value='G'>GASTOS COMERCIALIZACIÓN</option>
													";
											$_POST['tpresupuestop'] = 'I';
											break;
										case 'G':
											echo "
													<option value=''>Seleccione ....</option>
													<option value='F'>FUNCIONAMIENTO</option>
													<option value='I'>INVERSION</option>
													<option value='G' SELECTED>GASTOS COMERCIALIZACIÓN</option>
													";
											$_POST['tpresupuestop'] = 'G';
											break;
									}
									?>
								</select>
							</td>
							<td class="tamano01">.: Centro de costo:</td>
							<td colspan="3">
								<select name="numcc" id="numcc" style='text-transform:uppercase; width:70%; height:22px;'>
									<option value="">....</option>
									<?php
									$sqlr = "
											SELECT T1.id_cc, T1.nombre FROM centrocosto AS T1 
											INNER JOIN centrocostos_seccionpresupuestal AS T2 ON T1.id_cc = T2.id_cc
											INNER JOIN ".\Modules\Presupuesto\Dependencias\CatalogoDependencias::UNA_POR_CODIGO." AS T3 ON T3.id_seccion_presupuestal = T2.id_sp
											WHERE T1.estado = 'S' AND T3.id_seccion_presupuestal = '" . $_POST['secpresupuestal'] . "' ORDER BY CONVERT(T1.id_cc, SIGNED INTEGER)";
									$resp = mysqli_query($linkbd, $sqlr);
									while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
										if ($row[0] == $_POST['numcc']) {
											echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
											$_POST['nomcc'] = $row[1];
										} else {
											echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
										}
									}
									?>
								</select>
								&nbsp;<img class="icobut" src="imagenes/ladd.png" title="Crear Centro de Costo" onClick="mypop=window.open('cont-buscacentrocosto.php','','');mypop.focus();" />&nbsp;<img class="icorot" src="imagenes/reload.png" title="Actualizar Lista Centro de Costo" onClick="document.form2.submit();" />
								<input type="hidden" name="nomcc" id="nomcc" value="<?php echo $_POST['nomcc']; ?>" />
							</td>
						</tr>
						<tr>
							<td class="tamano01">.: Tipo presupuesto Otros Pagos:</td>
							<td>
								<select name="tpresupuestoOP" id="tpresupuestoOP" style="width:100%;" onChange="document.form2.submit();">
									<option value="">Seleccione ....</option>
									<option value="F" <?php if ($_POST['tpresupuestoOP'] == 'F') {
															echo " SELECTED";
														} ?>>FUNCIONAMIENTO</option>
									<option value="I" <?php if ($_POST['tpresupuestoOP'] == 'I') {
															echo " SELECTED";
														} ?>>INVERSION</option>
									<option value="G" <?php if ($_POST['tpresupuestoOP'] == 'G') {
															echo " SELECTED";
														} ?>>GASTOS COMERCIALIZACI&Oacute;N</option>
								</select>
							</td>
						</tr>
					</table>
					<input type="hidden" name="oculto" id="oculto" value="1" />
					<input type="hidden" name="vbuscar" id="vbuscar" value="0" />
					<input type="hidden" name="idterc" id="idterc" value="<?php echo $_POST['idterc']; ?>" />
					<input type="hidden" name="idfunc" id="idfunc" value="<?php echo $_POST['idfunc']; ?>" />
				</div>
			</div>
			<div class="tab">
				<input type="radio" id="tab-2" name="tabgroup1" value="2" <?php echo $check2; ?>>
				<label for="tab-2">Parafiscales</label>
				<div class="content" style="overflow:hidden;">
					<table class="inicio ancho">
						<tr>
							<td class="titulos" colspan="6">.: Seguridad social</td>
							<td class="cerrar" style="width:7%" onClick="location.href='hum-principal.php'">Cerrar</td>
						</tr>
						<tr>
							<td class="tamano01" style="width:3cm;">.: EPS:</td>
							<td style="width:20%;"><input type="text" name="eps" id="eps" value="<?php echo $_POST['eps'] ?>" onKeyUp="return tabular(event,this)" style="width:100%;" onChange="buscar('2')" onkeypress="return validanumeros(event);" class="colordobleclik" autocomplete="off" onDblClick="despliegamodal2('visible','2');" title="Lista"></td>
							<td colspan="2"><input type="text" id="neps" name="neps" value="<?php echo $_POST['neps'] ?>" onKeyUp="return tabular(event,this)" style="width:100%;" readonly /></td>
							<td style="width:10%;"><input type="text" name="fechaeps" id="fc_1198971548" value="<?php echo $_POST['fechaeps'] ?>" maxlength="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="width:100%;" /></td>
							<td><img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971548');" class="icobut" title="Fecha Ingreso EPS" /></td>
						</tr>
						<tr>
							<td class="tamano01">.: ARL: </td>
							<td><input type="text" name="arp" id="arp" value="<?php echo $_POST['arp'] ?>" onKeyUp="return tabular(event,this)" style="width:80%;" onBlur="buscar('3')" onkeypress="return validanumeros(event);" />&nbsp;<img class="icobut" src="imagenes/find02.png" onClick="despliegamodal2('visible','3');" title="Lista" /></td>
							<td colspan="2"><input type="text" id="narp" name="narp" value="<?php echo $_POST['narp'] ?>" onKeyUp="return tabular(event,this)" style="width:100%;" readonly></td>
							<td><input type="text" name="fechaarl" id="fc_1198971549" value="<?php echo $_POST['fechaarl'] ?>" maxlength="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="width:100%;" /></td>
							<td><img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971549');" class="icobut" title="Fecha Ingreso ARL" /></td>
						</tr>
						<tr>
							<td class="tamano01">.: AFP:</td>
							<td><input type="text" id="afp" name="afp" value="<?php echo $_POST['afp'] ?>" onKeyUp="return tabular(event,this)" style="width:80%;" onBlur="buscar('4')" onkeypress="return validanumeros(event);" />&nbsp;<img class="icobut" src="imagenes/find02.png" onClick="despliegamodal2('visible','4');" /></td>
							<td colspan="2"><input type="text" name="nafp" id="nafp" value="<?php echo $_POST['nafp'] ?>" onKeyUp="return tabular(event,this)" style="width:100%;" readonly></td>
							<td><input type="text" name="fechaafp" id="fc_1198971550" value="<?php echo $_POST['fechaafp'] ?>" maxlength="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="width:100%;" /></td>
							<td><img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971550');" class="icobut" title="Fecha Ingreso AFP" /></td>
						</tr>
						<tr>
							<td class="tamano01">.: Fondo cesant&iacute;as:</td>
							<td><input type="text" id="fondocesa" name="fondocesa" value="<?php echo $_POST['fondocesa'] ?>" onKeyUp="return tabular(event,this)" style="width:80%;" onBlur="buscar('5')" onkeypress="return validanumeros(event);" />&nbsp;<img class="icobut" src="imagenes/find02.png" title="Lista" onClick="despliegamodal2('visible','5');"></td>
							<td colspan="2"><input id="nfondocesa" name="nfondocesa" type="text" value="<?php echo $_POST['nfondocesa'] ?>" onKeyUp="return tabular(event,this)" style="width:100%;" readonly></td>
							<td><input type="text" name="fechafdc" id="fc_1198971551" value="<?php echo $_POST['fechafdc'] ?>" maxlength="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="width:100%;" /></td>
							<td><img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971551');" class="icobut" title="Fecha Ingreso Fondo Cesantias" /></td>
						</tr>
						<tr>
							<td class="tamano01">.: Pago cesant&iacute;as:</td>
							<td>
								<select name="pagces" id="pagces" style="width:80%;">
									<option value="" <?php if ($_POST['pagces'] == "") {
															echo "SELECTED";
														} ?>> ...</option>
									<option value="A" <?php if ($_POST['pagces'] == "A") {
															echo "SELECTED";
														} ?>> Anual</option>
									<option value="M" <?php if ($_POST['pagces'] == "M") {
															echo "SELECTED";
														} ?>> Mensual</option>
								</select>
							</td>
							<td class="tamano01" style="width:3cm;">.: Nivel ARL:</td>
							<td>
								<select name="nivelarl" id="nivelarl" style="width:100%;">
									<?php
									$sqlr = "SELECT id, codigo, tarifa, detalle FROM hum_nivelesarl WHERE estado = 'S' ORDER BY id";
									$resp = mysqli_query($linkbd, $sqlr);
									while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
										if ($row[0] == $_POST['nivelarl']) {
											echo "<option value='$row[0]' SELECTED>Nivel $row[1] ($row[2]) - $row[3]</option>";
										} else {
											echo "<option value='$row[0]'>Nivel $row[1] ($row[2]) - $row[3]</option>";
										}
									}
									?>
								</select>
							</td>
						</tr>
						<tr>
							<td class="tamano01">.: Tipo presupuesto:</td>
							<td>
								<select name="tpresupuestop" id="tpresupuestop" style="width:80%;" onChange="document.form2.submit();">
									<option value="">Seleccione ....</option>
									<?php
									switch ($_POST['tpresupuesto']) {
										case '':
											echo "";
											break;
										case 'F':
											if ($_POST['tpresupuestop'] == 'F') {
												echo "<option value='F' SELECTED>FUNCIONAMIENTO</option>";
											}
											break;
										case 'I':
											if ($_POST['tpresupuestop'] == 'F') {
												echo "<option value='F' SELECTED>FUNCIONAMIENTO</option>";
											} else {
												echo "<option value='F'>FUNCIONAMIENTO</option>";
											}
											if ($_POST['tpresupuestop'] == 'I') {
												echo "<option value='I' SELECTED>INVERSION</option>";
											} else {
												echo "<option value='I'>INVERSION</option>";
											}
											break;
										case 'G':
											if ($_POST['tpresupuestop'] == 'G') {
												echo "<option value='G' SELECTED>GASTOS COMERCIALIZACIÓN</option>";
											}
											break;
									}
									?>
								</select>
							</td>
						</tr>
					</table>
					<table class="inicio ancho">
						<tr>
							<td class="titulos" colspan="19">.: Porcentajes</td>
						</tr>
						<tr>
							<td class="tamano01" style="width:1.5cm;" title="Salud Funcionario">.: SF:</td>
							<td><input type="number" id="porsf" name="porsf" value="<?php echo $_POST['porsf'] ?>" onKeyUp="return tabular(event,this)" style="width:100%;text-align:center;" /></td>
							<td class="tamano01" style="width:1.5cm;" title="Salud Empresa">.: SE:</td>
							<td><input type="number" id="porse" name="porse" value="<?php echo $_POST['porse'] ?>" onKeyUp="return tabular(event,this)" style="width:100%;text-align:center;" /></td>
							<td class="tamano01" style="width:1.5cm;" title="Pension Funcionario">.: PF:</td>
							<td><input type="number" id="porpf" name="porpf" value="<?php echo $_POST['porpf'] ?>" onKeyUp="return tabular(event,this)" style="width:100%;text-align:center;" /></td>
							<td class="tamano01" style="width:1.5cm;" title="Pension Empresa">.: PE:</td>
							<td><input type="number" id="porpe" name="porpe" value="<?php echo $_POST['porpe'] ?>" onKeyUp="return tabular(event,this)" style="width:100%;text-align:center;" /></td>
							<td class="tamano01" style="width:1.5cm;" title="Caja de compensaci&oacute;n familiar">.: CCF:</td>
							<td><input type="number" id="porccf" name="porccf" value="<?php echo $_POST['porccf'] ?>" onKeyUp="return tabular(event,this)" style="width:100%;text-align:center;" /></td>
							<td class="tamano01" style="width:1.5cm;" title="ICBF">.: ICBF:</td>
							<td><input type="number" id="poricbf" name="poricbf" value="<?php echo $_POST['poricbf'] ?>" onKeyUp="return tabular(event,this)" style="width:100%;text-align:center;" /></td>
							<td class="tamano01" style="width:1.5cm;" title="SENA">.: SENA:</td>
							<td><input type="number" id="porsena" name="porsena" value="<?php echo $_POST['porsena'] ?>" onKeyUp="return tabular(event,this)" style="width:100%;text-align:center;" /></td>
							<td class="tamano01" style="width:1.5cm;" title="Institutos Tecnicos">.: INTE:</td>
							<td><input type="number" id="porinte" name="porinte" value="<?php echo $_POST['porinte'] ?>" onKeyUp="return tabular(event,this)" style="width:100%;text-align:center;" /></td>
							<td class="tamano01" style="width:1.5cm;" title="Institutos Tecnicos">.: ESAP:</td>
							<td><input type="number" id="poresap" name="poresap" value="<?php echo $_POST['poresap'] ?>" onKeyUp="return tabular(event,this)" style="width:100%;text-align:center;" /></td>
							<td></td>
						</tr>
					</table>
				</div>
			</div>
			<?php
			if ($_POST['tpresupuesto'] == 'I') {
				echo "
						<div class='tab'>
							<input type='radio' id='tab-3' name='tabgroup1' value='3' $check3 >
							<label id='clabel' for='tab-3'>Proyecto</label>
							<div class='content' style='overflow:hidden;'>
								<table class='inicio ancho'>
									<tr>
										<td class='titulos' colspan='7'>.: Ingresar Información Proyecto</td>
										<td class='cerrar' style='width:7%' onClick=\"location.href='hum-principal.php'\">Cerrar</td>
									</tr>
									<tr>
										<td class='tamano01' style='width:3.5cm;'>.: Proyecto:</td>
										<td><input type='text' name='nomproyecto' id='nomproyecto' value='" . $_POST['nomproyecto'] . "' style='width:100%;text-transform:uppercase' class='colordobleclik' onDblClick=\"despliegamodal2('visible','7');\" readonly /></td>
										<input type='hidden' name='idproyecto' id='idproyecto' value='" . $_POST['idproyecto'] . "'/>
									</tr>
									<tr>
										<td class='tamano01' style='width:3.5cm;'>.: Prográmatico:</td>
										<td><input type='text' name='nomprogramatico' id='nomprogramatico' value='" . $_POST['nomprogramatico'] . "' style='width:100%;text-transform:uppercase' class='colordobleclik' onDblClick='validaproyecto();' readonly /></td>
										<input type='hidden' name='idprogramatico' id='idprogramatico' value='" . $_POST['idprogramatico'] . "'/>
									</tr>
									<tr>
										<td class='tamano01' style='width:3.5cm;'>.: Fuente:</td>
										<td><input type='text' name='nomfuente' id='nomfuente' value='" . $_POST['nomfuente'] . "' style='width:100%;text-transform:uppercase' class='colordobleclik' onDblClick='validaprogramatico()' readonly /></td>
										<input type='hidden' name='idfuente' id='idfuente' value='" . $_POST['idfuente'] . "'/>
									</tr>
								</table>
							</div>
						</div>
						";
			}
			?>
		</div>
		<?php
		if (@$_POST['oculto'] == 2) {
			preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechain'], $fecha);
			$fechaini = "$fecha[3]-$fecha[2]-$fecha[1]";
			preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechaeps'], $fecha);
			$fechainieps = "$fecha[3]-$fecha[2]-$fecha[1]";
			preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechaarl'], $fecha);
			$fechainiarl = "$fecha[3]-$fecha[2]-$fecha[1]";
			preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechafdc'], $fecha);
			$fechainifdc = "$fecha[3]-$fecha[2]-$fecha[1]";
			if ($_POST['fechaafp'] != "") {
				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechaafp'], $fecha);
				$fechainiafp = "$fecha[3]-$fecha[2]-$fecha[1]";
			} else {
				$fechainiafp = "0000-00-00";
			}
			$idfuncionario = selconsecutivo('hum_funcionarios', 'codfun');
			echo "<script>document.getElementById('idfunc').value='$idfuncionario'</script>;";
			$sqlr = "INSERT INTO hum_funcionarios (codfun,item,descripcion,valor,fechain,fechasal,estado) VALUES 
					('$idfuncionario','IDCARGO','" . $_POST['idcargoad'] . "','1','$fechaini','0000-00-00','S'),
					('$idfuncionario','NOMCARGO','" . $_POST['nomcargoad'] . "','2','$fechaini','0000-00-00','S'),
					('$idfuncionario','IDESCALA','" . $_POST['cargo'] . "','3','$fechaini','0000-00-00','S'),
					('$idfuncionario','INOMESCALA','" . $_POST['nivsal'] . "','4','$fechaini','0000-00-00','S'),
					('$idfuncionario','VALESCALA','" . $_POST['asigbas'] . "','5','$fechaini','0000-00-00','S'),
					('$idfuncionario','DOCTERCERO','" . $_POST['tercero'] . "','6','$fechaini','0000-00-00','S'),
					('$idfuncionario','NOMTERCERO','" . $_POST['ntercero'] . "','7','$fechaini','0000-00-00','S'),
					('$idfuncionario','DIRTERCERO','" . $_POST['direccion'] . "','8','$fechaini','0000-00-00','S'),
					('$idfuncionario','TELTERCERO','" . $_POST['telefono'] . "','9','$fechaini','0000-00-00','S'),
					('$idfuncionario','CELTERCERO','" . $_POST['celular'] . "','10','$fechaini','0000-00-00','S'),
					('$idfuncionario','EMATERCERO','" . $_POST['email'] . "','11','$fechaini','0000-00-00','S'),
					('$idfuncionario','NUMCUENTA','" . $_POST['tercerocta'] . "','12','$fechaini','0000-00-00','S'),
					('$idfuncionario','NOMCUENTA','" . $_POST['bancocta'] . "','13','$fechaini','0000-00-00','S'),
					('$idfuncionario','NUMEPS','" . $_POST['eps'] . "','14','$fechainieps','0000-00-00','S'),
					('$idfuncionario','NOMEPS','" . $_POST['neps'] . "','15','$fechainieps','0000-00-00','S'),
					('$idfuncionario','NUMARL','" . $_POST['arp'] . "','16','$fechainiarl','0000-00-00','S'),
					('$idfuncionario','NOMARL','" . $_POST['narp'] . "','17','$fechainiarl','0000-00-00','S'),
					('$idfuncionario','NUMAFP','" . $_POST['afp'] . "','18','$fechainiafp','0000-00-00','S'),
					('$idfuncionario','NOMAFP','" . $_POST['nafp'] . "','19','$fechainiafp','0000-00-00','S'),
					('$idfuncionario','NUMFDC','" . $_POST['fondocesa'] . "','20','$fechainiafp','0000-00-00','S'),
					('$idfuncionario','NOMFDC','" . $_POST['nfondocesa'] . "','21','$fechainiafp','0000-00-00','S'),
					('$idfuncionario','NUMCC','" . $_POST['numcc'] . "','22','$fechaini','0000-00-00','S'),
					('$idfuncionario','NOMCC','" . $_POST['nomcc'] . "','23','$fechaini','0000-00-00','S'),
					('$idfuncionario','PERLIQ','" . $_POST['tperiodo'] . "','24','$fechaini','0000-00-00','S'),
					('$idfuncionario','TPCESANTIAS','" . $_POST['pagces'] . "','25','$fechaini','0000-00-00','S'),
					('$idfuncionario','ESTGEN','S','26','$fechaini','0000-00-00','S'),
					('$idfuncionario','NIVELARL','" . $_POST['nivelarl'] . "','27','$fechaini','0000-00-00','S'),
					('$idfuncionario','TVINCULACION','" . $_POST['pvinculacion'] . "','28','$fechaini','0000-00-00','S'),
					('$idfuncionario','UNIEJECUTORA','" . $_POST['uniejecutora'] . "','29','$fechaini','0000-00-00','S'),
					('$idfuncionario','TPRESUPUESTO','" . $_POST['tpresupuesto'] . "','30','$fechaini','0000-00-00','S'),
					('$idfuncionario','PROYECTOINV','" . $_POST['idproyecto'] . "','31','$fechaini','0000-00-00','S'),
					('$idfuncionario','PORSF','" . $_POST['porsf'] . "','32','$fechaini','0000-00-00','S'),
					('$idfuncionario','PORSE','" . $_POST['porse'] . "','33','$fechaini','0000-00-00','S'),
					('$idfuncionario','PORPF','" . $_POST['porpf'] . "','34','$fechaini','0000-00-00','S'),
					('$idfuncionario','PORPE','" . $_POST['porpe'] . "','35','$fechaini','0000-00-00','S'),
					('$idfuncionario','PORCCF','" . $_POST['porccf'] . "','36','$fechaini','0000-00-00','S'),
					('$idfuncionario','PORICBF','" . $_POST['poricbf'] . "','37','$fechaini','0000-00-00','S'),
					('$idfuncionario','PORSENA','" . $_POST['porsena'] . "','38','$fechaini','0000-00-00','S'),
					('$idfuncionario','PORINTE','" . $_POST['porinte'] . "','39','$fechaini','0000-00-00','S'),
					('$idfuncionario','PORESAP','" . $_POST['poresap'] . "','40','$fechaini','0000-00-00','S'),
					('$idfuncionario','TPRESUPUESTOPARA','" . $_POST['tpresupuestop'] . "','41','$fechaini','0000-00-00','S'),
					('$idfuncionario','SECCIONPRESUP','" . $_POST['secpresupuestal'] . "','42','$fechaini','0000-00-00','S'),
					('$idfuncionario','PROGRAMATICO','" . $_POST['idprogramatico'] . "','43','$fechaini','0000-00-00','S'),
					('$idfuncionario','FUENTEINV','" . $_POST['idfuente'] . "','44','$fechaini','0000-00-00','S'),
					('$idfuncionario','TPRESUPUESTOOTROS','" . $_POST['tpresupuestoOP'] . "','45','$fechaini','0000-00-00','S')";
			if (!mysqli_query($linkbd, $sqlr)) {
				$e = mysqli_error($linkbd);
				echo "<script>despliegamodalm('visible','2','No se pudo ejecutar la petición: $e');</script>";
			} else {
				echo "<script>despliegamodalm('visible','1','Se ha almacenado el funcionario con éxito');</script>";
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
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
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" />
	<link href="node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function busquedajs(tipo) {
			switch (tipo) {
				case "1":
					if (document.form2.responsablet1.value != "") {
						document.form2.busquedas.value = tipo;
						document.form2.submit();
					}
					break;
				case "2":
					if (document.form2.responsablet2.value != "") {
						document.form2.busquedas.value = tipo;
						document.form2.submit();
					}
					break;
				case "3":
					if (document.form2.responsablet3.value != "") {
						document.form2.busquedas.value = tipo;
						document.form2.submit();
					}
					break;
			}
		}

		function despliegamodal2(_valor, tipo) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				document.getElementById('ventana2').src = "meci-insparticipacionresponsables.php?tipo=" + tipo;
			}
		}

		function despliegamodalm(_valor, _tip, mensa) {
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
				}
			}
		}

		function guardar() {
			var pesact = document.form2.tabgroup1.value;
			var varver = 'N';
			var nomgua = '';
			switch (pesact) {
				case "1":
					if (document.getElementById('responsablet1').value != "" && document.getElementById('nresponsablet1').value != "" && document.getElementById('cargo1').value != "" && document.getElementById('fechai1').value != "" && document.getElementById('fechar1').value != "") {
						varver = 'S';
						nomgua = 'Esta Seguro de Modificar la Informaci\xf3n del Representante del Comit\xe9 Coordinador CI';
					}
					break;
				case "2":
					if (document.getElementById('responsablet2').value != "" && document.getElementById('nresponsablet2').value != "" && document.getElementById('cargo2').value != "" && document.getElementById('fechai2').value != "" && document.getElementById('fechar2').value != "") {
						varver = 'S';
						nomgua = 'Esta Seguro de Modificar la Informaci\xf3n del Representante de la Alta Direcci\xf3n';
					}
					break;
				case "3":
					if (document.getElementById('responsablet3').value != "" && document.getElementById('nresponsablet3').value != "" && document.getElementById('cargo3').value != "" && document.getElementById('fechai3').value != "" && document.getElementById('fechar3').value != "") {
						varver = 'S';
						nomgua = 'Esta Seguro de Modificar la Informaci\xf3n del Representante del Equipo Meci'
					}
					break;
				case "4":
					if (document.getElementById('protocolo').value != "" && document.getElementById('nomarch').value != "" && document.getElementById('desmar').value != "" && document.getElementById('fecmls').value != "") {
						varver = 'S';
						nomgua = 'Esta Seguro de Modificar la Informaci\xf3n del Protocolo Etico'
					}
					break;
			}
			if (varver == 'S') {
				if (confirm(nomgua)) {
					document.form2.oculto.value = "1";
					document.form2.submit();
				}
			} else {
				despliegamodalm('visible', '2', 'Falta informaci\xf3n para poder Guardar');
			}
		}

		function iratras() {

			location.href = "meci-insparticipacionbusca.php";
		}
	</script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'meci']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'meci']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='meci-insparticipacion.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='meci-insparticipacionbusca.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="iratras()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
	<form name="form2" method="post" enctype="multipart/form-data">
		<?php
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
		//*****************************************************************
		if ($_POST['oculto'] == "") {
			$_POST['oculid'] = $_GET['id'];
			$_POST['oculcl'] = $_GET['clase'];
			$_POST['busquedas'] = "";
			$_POST['oculto'] = "0";
			switch ($_POST['oculcl']) {
				case 'CCI':
					$_POST['tabgroup1'] = 1;
					$_POST['bloqueo1'] = "";
					$_POST['bloqueo2'] = "disabled";
					$_POST['bloqueo3'] = "disabled";
					$_POST['bloqueo4'] = "disabled";
					$sql1 = "SELECT * FROM mecinsparticipacion WHERE id='" . $_POST['oculid'] . "'";
					$row1 = ($legacyQueryResult = mysqli_query($linkbd, $sql1)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
					$_POST['responsablet1'] = $row1[2];
					$_POST['nresponsablet1'] = buscaresponsable($row1[2]);
					$_POST['cargo1'] = $row1[3];
					$_POST['fechai1'] = $row1[4];
					$_POST['fechar1'] = $row1[5];
					break;
				case 'RAD':
					$_POST['tabgroup1'] = 2;
					$_POST['bloqueo1'] = "disabled";
					$_POST['bloqueo2'] = "";
					$_POST['bloqueo3'] = "disabled";
					$_POST['bloqueo4'] = "disabled";
					$sql2 = "SELECT * FROM mecinsparticipacion WHERE id='" . $_POST['oculid'] . "'";
					$row2 = ($legacyQueryResult = mysqli_query($linkbd, $sql2)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
					$_POST['responsablet2'] = $row2[2];
					$_POST['nresponsablet2'] = buscaresponsable($row2[2]);
					$_POST['cargo2'] = $row2[3];
					$_POST['fechai2'] = $row2[4];
					$_POST['fechar2'] = $row2[5];
					break;
				case 'REM':
					$_POST['tabgroup1'] = 3;
					$_POST['bloqueo1'] = "disabled";
					$_POST['bloqueo2'] = "disabled";
					$_POST['bloqueo3'] = "";
					$_POST['bloqueo4'] = "disabled";
					$sql3 = "SELECT * FROM mecinsparticipacion WHERE id='" . $_POST['oculid'] . "'";
					$row3 = ($legacyQueryResult = mysqli_query($linkbd, $sql3)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
					$_POST['responsablet3'] = $row3[2];
					$_POST['nresponsablet3'] = buscaresponsable($row3[2]);
					$_POST['cargo3'] = $row3[3];
					$_POST['fechai3'] = $row3[4];
					$_POST['fechar3'] = $row3[5];
					break;
				case 'CPE':
					$_POST['tabgroup1'] = 4;
					$_POST['bloqueo1'] = "disabled";
					$_POST['bloqueo2'] = "disabled";
					$_POST['bloqueo3'] = "disabled";
					$_POST['bloqueo4'] = "";
					App\Storage::attempt(fn () => App\Storage::uploads()->deleteDirectory("informacion/protocolos_eticos/temp"));
					$sql4 = "SELECT * FROM meciprotocoloseticos WHERE id='" . $_POST['oculid'] . "'";
					$row4 = ($legacyQueryResult = mysqli_query($linkbd, $sql4)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
					$_POST['protocolo'] = $row4[1];
					$_POST['nomarch'] = $row4[4];
					$_POST['desmar'] = $row4[3];
					$_POST['fecmls'] = $row4[2];
					$_POST['banarc'] = "0";
			}
		}
		//*****************************************************************
		switch ($_POST['tabgroup1']) {
			case 1:
				$check1 = 'checked';
				break;
			case 2:
				$check2 = 'checked';
				break;
			case 3:
				$check3 = 'checked';
				break;
			case 4:
				$check4 = 'checked';
				break;
		}
		//*****************************************************************
		if ($_POST['busquedas'] != "") {
			switch ($_POST['busquedas']) {
				case 1:
					$nresul = buscaresponsable($_POST['responsablet1']);
					if ($nresul != '') {
						$_POST['nresponsablet1'] = $nresul;
					} else {
						$_POST['nresponsablet1'] = "";
		?><script>
							despliegamodalm('visible', '2', 'No existe o est\xe1 vinculado un funcionario con este documento');
						</script><?php
								}
								break;
							case 2:
								$nresul = buscaresponsable($_POST['responsablet2']);
								if ($nresul != '') {
									$_POST['nresponsablet2'] = $nresul;
								} else {
									$_POST['nresponsablet2'] = "";
									?><script>
							despliegamodalm('visible', '2', 'No existe o est\xe1 vinculado un funcionario con este documento');
						</script><?php
								}
								break;
							case 3:
								$nresul = buscaresponsable($_POST['responsablet3']);
								if ($nresul != '') {
									$_POST['nresponsablet3'] = $nresul;
								} else {
									$_POST['nresponsablet3'] = "";
									?><script>
							despliegamodalm('visible', '2', 'No existe o est\xe1 vinculado un funcionario con este documento');
						</script><?php
								}
								break;
						}
						$_POST['busquedas'] = "";
					}
									?>
		<input type="hidden" name="banmlg" id="banmlg" value="<?php echo $_POST['banmlg']; ?>">
		<div class="tabsmeci" style="height:76.5%; width:99.6%">
			<div class="tab">
				<input type="radio" id="tab-1" name="tabgroup1" value="1" <?php echo $check1; ?> <?php echo $_POST['bloqueo1']; ?>>
				<label for="tab-1">Comit&eacute; Coordinador CI</label>
				<div class="content" style="overflow:hidden;">
					<table class="inicio">
						<tr>
							<td class="titulos" colspan="7" style="width:93%">Comit&eacute; Coordinador CI</td>
							<td class="cerrar" style="width:7%"><a href="meci-principal.php">Cerrar</a></td>
						</tr>
						<tr>
							<td class="saludo1" style="width:10%">Responsable:</td>
							<td style="width:10%">
								<input type="text" name="responsablet1" id="responsablet1" style="width:100%" onKeyPress="return solonumeros(event);" onBlur="busquedajs('1');" value="<?php echo $_POST['responsablet1'] ?>">
							</td>
							<td style="width:30%" colspan="3">
								<input type="text" name="nresponsablet1" id="nresponsablet1" value="<?php echo $_POST['nresponsablet1'] ?>" style=" width:88.5% " readonly>
								<a href="#" onClick="despliegamodal2('visible','1');" style="width:25%"><img src="imagenes/buscarep.png"></a>
							</td>
							<td class="saludo1" style="width:6%;">Cargo:</td>
							<td>
								<select name="cargo1" id="cargo1" style="width:30%;" onChange="document.form2.submit();">
									<option value="" <?php if ($_POST['cargo1'] == '') {
															echo "SELECTED";
														} ?>>...</option>
									<?php
									$sqlr = "SELECT * FROM mecivariables WHERE clase='CCC' AND estado='S' ORDER BY id ASC";
									$res = mysqli_query($linkbd, $sqlr);
									while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
										echo "<option value=$row[0] ";
										$i = $row[0];
										if ($i == $_POST['cargo1']) {
											echo "SELECTED";
											$_POST['cargo1'] = $row[0];
										}
										echo ">" . $row[1] . " </option>";
									}
									?>
								</select>
							</td>
						</tr>
						<tr>
							<td class="saludo1" style="width:10%">Fecha Inicial:</td>
							<td><input type="date" name="fechai1" id="fechai1" value="<?php echo $_POST['fechai1'] ?>"></td>
							<td class="saludo1" style="width:10%">Fecha Retiro:</td>
							<td><input type="date" name="fechar1" id="fechar1" value="<?php echo $_POST['fechar1'] ?>"></td>
						</tr>
					</table>
				</div>
			</div>
			<div class="tab">
				<input type="radio" id="tab-2" name="tabgroup1" value="2" <?php echo $check2; ?> <?php echo $_POST['bloqueo2']; ?>>
				<label for="tab-2">Representante Alta Direcci&oacute;n</label>
				<div class="content" style="overflow:hidden;">
					<table class="inicio">
						<tr>
							<td class="titulos" colspan="7" style="width:93%">Representante Alta Direcci&oacute;n</td>
							<td class="cerrar" style="width:7%"><a href="meci-principal.php">Cerrar</a></td>
						</tr>
						<tr>
							<td class="saludo1" style="width:10%">Responsable:</td>
							<td style="width:10%">
								<input type="text" name="responsablet2" id="responsablet12" style="width:100%" onKeyPress="return solonumeros(event);" onBlur="busquedajs('2');" value="<?php echo $_POST['responsablet2'] ?>">
							</td>
							<td style="width:30%" colspan="3">
								<input type="text" name="nresponsablet2" id="nresponsablet2" value="<?php echo $_POST['nresponsablet2'] ?>" style=" width:88.5% " readonly>
								<a href="#" onClick="despliegamodal2('visible','2');" style="width:25%"><img src="imagenes/buscarep.png"></a>
							</td>
							<td class="saludo1" style="width:6%;">Cargo:</td>
							<td>
								<select name="cargo2" id="cargo2" style="width:30%;" onChange="document.form2.submit();">
									<option value="" <?php if ($_POST['cargo2'] == '') {
															echo "SELECTED";
														} ?>>...</option>
									<?php
									$sqlr = "SELECT * FROM mecivariables WHERE clase='CAD' AND estado='S' ORDER BY id ASC";
									$res = mysqli_query($linkbd, $sqlr);
									while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
										echo "<option value=$row[0] ";
										$i = $row[0];
										if ($i == $_POST['cargo2']) {
											echo "SELECTED";
											$_POST['cargo2'] = $row[0];
										}
										echo ">" . $row[1] . " </option>";
									}
									?>
								</select>
							</td>
						</tr>
						<tr>
							<td class="saludo1" style="width:10%">Fecha Inicial:</td>
							<td><input type="date" name="fechai2" id="fechai2" value="<?php echo $_POST['fechai2'] ?>"></td>
							<td class="saludo1" style="width:10%">Fecha Retiro:</td>
							<td><input type="date" name="fechar2" id="fechar2" value="<?php echo $_POST['fechar2'] ?>"></td>
						</tr>
					</table>
				</div>
			</div>
			<div class="tab">
				<input type="radio" id="tab-3" name="tabgroup1" value="3" <?php echo $check3; ?> <?php echo $_POST['bloqueo3']; ?>>
				<label for="tab-3">Equipo MECI</label>
				<div class="content" style="overflow:hidden;">
					<table class="inicio">
						<tr>
							<td class="titulos" colspan="8" style="width:93%">Equipo MECI</td>
							<td class="cerrar" style="width:7%"><a href="meci-principal.php">Cerrar</a></td>
						</tr>
						<tr>
							<td class="saludo1" style="width:10%">Responsable:</td>
							<td style="width:10%">
								<input type="text" name="responsablet3" id="responsablet13" style="width:100%" onKeyPress="return solonumeros(event);" onBlur="busquedajs('3');" value="<?php echo $_POST['responsablet3'] ?>">
							</td>
							<td style="width:30%" colspan="3">
								<input type="text" name="nresponsablet3" id="nresponsablet3" value="<?php echo $_POST['nresponsablet3'] ?>" style=" width:88.5% " readonly>
								<a href="#" onClick="despliegamodal2('visible','3');" style="width:25%"><img src="imagenes/buscarep.png"></a>
							</td>
							<td class="saludo1" style="width:6%;">Cargo:</td>
							<td>
								<select name="cargo3" id="cargo3" style="width:30%;" onChange="document.form2.submit();">
									<option value="" <?php if ($_POST['cargo3'] == '') {
															echo "SELECTED";
														} ?>>...</option>
									<?php
									$sqlr = "SELECT * FROM mecivariables WHERE clase='CEM' AND estado='S' ORDER BY id ASC";
									$res = mysqli_query($linkbd, $sqlr);
									while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
										echo "<option value=$row[0] ";
										$i = $row[0];
										if ($i == $_POST['cargo3']) {
											echo "SELECTED";
											$_POST['cargo3'] = $row[0];
										}
										echo ">" . $row[1] . " </option>";
									}
									?>
								</select>
							</td>
						</tr>
						<tr>
							<td class="saludo1" style="width:10%">Fecha Inicial:</td>
							<td><input type="date" name="fechai3" id="fechai3" value="<?php echo $_POST['fechai3'] ?>"></td>
							<td class="saludo1" style="width:10%">Fecha Retiro:</td>
							<td><input type="date" name="fechar3" id="fechar3" value="<?php echo $_POST['fechar3'] ?>"></td>
						</tr>
					</table>
				</div>
			</div>
			<div class="tab">
				<input type="radio" id="tab-4" name="tabgroup1" value="4" <?php echo $check4; ?> <?php echo $_POST['bloqueo4']; ?>>
				<label for="tab-4">Protocolos Eticos</label>
				<div class="content" style="overflow:hidden;">
					<table class="inicio">
						<tr>
							<td class="titulos" colspan="6">Protocolos Eticos</td>
							<td class="cerrar"><a href="meci-principal.php">Cerrar</a></td>
						</tr>
						<tr>
							<td class="saludo1" style="width:10%;">Clase Protocolo:</td>
							<td style="width:15%;">
								<select name="protocolo" id="protocolo" style="width:100%;">
									<option value="" <?php if ($_POST['protocolo'] == '') {
															echo "SELECTED";
														} ?>>....</option>
									<?php
									$sqlr = "SELECT * FROM mecivariables WHERE clase='CPE' ORDER BY id ASC";
									$res = mysqli_query($linkbd, $sqlr);
									while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
										echo "<option value=$row[0] ";
										$i = $row[0];
										if ($i == $_POST['protocolo']) {
											echo "SELECTED";
											$_POST['protocolo'] = $row[0];
										}
										echo ">" . $row[1] . " </option>";
									}
									?>
								</select>
							</td>
							<td class="saludo1" style="width:12%;">Documento Adjunto:</td>
							<td><input type="text" name="nomarch" id="nomarch" style="width:100%" value="<?php echo $_POST['nomarch'] ?>" readonly></td>
							<td>
								<div class='upload'>
									<input type="file" name="plantillaad" onChange="document.form2.submit();" />
									<img src='imagenes/attach.png' title='Cargar Documento' />
								</div>
							</td>
						</tr>
						<tr>
							<td class="saludo1">Descripci&oacute;:</td>
							<td colspan="3" style="width:72%">
								<input type="text" name="desmar" id="desmar" value="<?php echo $_POST['desmar']; ?>" style="width:100%">
							</td>
						</tr>
						<tr>
							<td class="saludo1" style="width:5%;">Fecha:</td>
							<td><input type="date" name="fecmls" id="fecmls" value="<?php echo $_POST['fecmls'] ?>"></td>
						</tr>
					</table>
				</div>
			</div>
		</div>

		<?php
		//archivos
		if (is_uploaded_file($_FILES['plantillaad']['tmp_name'])) {
			$rutaad = "informacion/protocolos_eticos/temp/"; // @storage-path
			try {
				$archivoSubido = basename(App\Storage::uploads()->storeUpload($_FILES['plantillaad'], $rutaad, overwrite: true));
			} catch (App\Storage\StorageException) {
				$archivoSubido = '';
			}
		?><script>
				document.getElementById('nomarch').value = '<?php echo $archivoSubido; ?>';
			</script><?php
						$_POST['banarc'] = "1";
					}
					//********guardar
					if ($_POST['oculto'] == "1") {
						switch ($_POST['tabgroup1']) {
							case 1: //*************************************************
								$sqln = "UPDATE mecinsparticipacion SET documento='" . $_POST['responsablet1'] . "',cargo='" . $_POST['cargo1'] . "', fechaini='" . $_POST['fechai1'] . "',fechafin='" . $_POST['fechar1'] . "' WHERE id='" . $_POST['oculid'] . "'";
								mysqli_query($linkbd, $sqln);
								$clamensaje = "Se Modifico con Exito la informaci\xf3n del Representante del Comit\xe9 Coordinador CI";
								break;
							case 2: //*************************************************
								$sqln = "UPDATE mecinsparticipacion SET documento='" . $_POST['responsablet2'] . "',cargo='" . $_POST['cargo2'] . "', fechaini='" . $_POST['fechai2'] . "',fechafin='" . $_POST['fechar2'] . "' WHERE id='" . $_POST['oculid'] . "'";
								mysqli_query($linkbd, $sqln);
								$clamensaje = "Se Modifico con Exitola informaci\xf3n del Representante de la Alta Direcci\xf3n";
								break;
							case 3: //*************************************************
								$sqln = "UPDATE mecinsparticipacion SET documento='" . $_POST['responsablet3'] . "',cargo='" . $_POST['cargo3'] . "', fechaini='" . $_POST['fechai3'] . "',fechafin='" . $_POST['fechar3'] . "' WHERE id='" . $_POST['oculid'] . "'";
								mysqli_query($linkbd, $sqln);
								$clamensaje = "Se Modifico con Exito la informaci\xf3n del Representante del Equipo Meci";
								break;
							case 4: //*************************************************

								$sqln = "UPDATE meciprotocoloseticos SET idclase='" . $_POST['protocolo'] . "',fechaprotocolo='" . $_POST['fecmls'] . "',descripcion='" . $_POST['desmar'] . "',adjunto='" . $_POST['nomarch'] . "'  WHERE id='" . $_POST['oculid'] . "'";
								mysqli_query($linkbd, $sqln, $linkbd);
								if ($_POST['banarc'] == "1") {
									App\Storage::attempt(fn () => App\Storage::uploads()->copy("informacion/protocolos_eticos/temp/" . basename($_POST['maradj'][$x]), "informacion/protocolos_eticos/" . basename($_POST['maradj'][$x])));
								}
								$clamensaje = "Se Modifico con Exito el Documento de Protocolo Etico";
								break;
						}
						?><script>
				despliegamodalm('visible', '3', '<?php echo $clamensaje; ?>');
			</script><?php
						$_POST['oculto'] = "0";
					}
						?>
		<input type="hidden" name="agregamlg" value="0">
		<input type='hidden' name='eliminaml' id='eliminaml'>
		<input type="hidden" name="banarc" id="banarc" value="<?php echo $_POST['banarc']; ?>">
		<input type="hidden" name="bloqueo1" id="bloqueo1" value="<?php echo $_POST['bloqueo1']; ?>">
		<input type="hidden" name="bloqueo2" id="bloqueo2" value="<?php echo $_POST['bloqueo2']; ?>">
		<input type="hidden" name="bloqueo3" id="bloqueo3" value="<?php echo $_POST['bloqueo3']; ?>">
		<input type="hidden" name="bloqueo4" id="bloqueo4" value="<?php echo $_POST['bloqueo4']; ?>">
		<input type="hidden" name="oculto" id="oculto" value="<?php echo $_POST['oculto']; ?>">
		<input type="hidden" name="oculcl" id="oculcl" value="<?php echo $_POST['oculcl']; ?>">
		<input type="hidden" name="oculid" id="oculid" value="<?php echo $_POST['oculid']; ?>">
		<input type="hidden" name="busquedas" id="busquedas" value="<?php echo $_POST['busquedas']; ?>">
	</form>
	<div id="bgventanamodal2">
		<div id="ventanamodal2">
			<a href="javascript:despliegamodal2('hidden')" style="position: absolute; left: 810px; top: 5px; z-index: 100;"><img src="imagenes/exit.png" title="cerrar" width=22 height=22>Cerrar</a>
			<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;">
			</IFRAME>
		</div>
	</div>
	</div>
	</div>
</body>

</html>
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
	<title>IDEAL 10 SAS - Gestion humana</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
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
						document.getElementById('ventanam').src = "ventana-consulta2.php?titulos=" + mensa + "&idresp=" + pregunta;
						break;
				}
			}
		}

		function despliegamodal2(_valor, _num, _funci) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				switch (_num) {
					case '1':
						document.getElementById('ventana2').src = "cargafuncionarios-ventana01.php?objeto=funcionarios01";
						break;
					case '2':
						document.getElementById('ventana2').src = "cargafuncionarios-ventana01.php?objeto=" + _funci;
						break;
				}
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
			<button type="button" onclick="location.href='hum-prepararnomina.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='hum-prepararnominabuscar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('cont-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='hum-prepararnominabuscar.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
		if ($_POST['oculto'] == "") {
			$_POST['idcomp'] = $_GET['idpre'];
			$sql = "SELECT fecha,mes,vigencia FROM hum_prenomina WHERE codigo='$_GET[idpre]'";
			$res = mysqli_query($linkbd, $sql);
			$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
			$_POST['fecha'] = date('d/m/Y', strtotime($row[0]));
			$_POST['periodo'] = $row[1];
			$_POST['vigencia'] = $row[2];
			$_POST['tiponum'] = $_POST['tiponom'] = $_POST['funcionarios01'] = "";
			$sqlr = "SELECT 1 FROM hum_prenomina_det WHERE codigo='$_POST[idcomp]' LIMIT 1";
			$res = mysqli_query($linkbd, $sqlr);
			if (($res instanceof \mysqli_result ? mysqli_num_rows($res) : null) > 0) {
				$_POST['tiponum'] = '01';
				$_POST['tiponom'] = "01 - " . nombrevariblespagonomina('01');
				$_POST['tpcheck'] = '01';
			}
			$sql = "SELECT DISTINCT codpag FROM hum_otrospagos WHERE codpre='$_GET[idpre]' ORDER BY codpag";
			$res = mysqli_query($linkbd, $sql);
			while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
				if ($_POST['tiponum'] == '') {
					$_POST['tiponum'] = (string)$row[0];
					$_POST['tiponom'] = "$row[0] - " . nombrevariblespagonomina($row[0]);
					$_POST['tpcheck'] = (string)$row[0];
				} else {
					$_POST['tiponum'] = $_POST['tiponum'] . "<->" . (string)$row[0];
					$_POST['tiponom'] = $_POST['tiponom'] . "<->" . "$row[0] - " . nombrevariblespagonomina($row[0]);
				}
			}
			$_POST['tipoacti'] = "N";
			$_POST['datodel01'] = $_POST['datodel02'] = $_POST['datodel03'] = $_POST['datodel04'] = "";
			//carga parametros admfiscales
			$sqlr = "SELECT transporte,alimentacion,balimentacion,btransporte,anauxalim,anauxtrans FROM admfiscales WHERE vigencia='$_POST[vigencia]'";
			$resp = mysqli_query($linkbd, $sqlr);
			$row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null;
			$_POST['transp'] = $row[0];
			$_POST['alim'] = $row[1];
			$_POST['balim'] = $row[2];
			$_POST['btrans'] = $row[3];
			$_POST['anauxalim'] = $row[4];
			$_POST['anauxtrans'] = $row[5];
		}
		$vtiponum = [];
		$vtiponom = [];
		$vtiponum = explode('<->', $_POST['tiponum']);
		$vtiponom = explode('<->', $_POST['tiponom']);
		if ($_POST['datodel01'] != "") {
			switch ($_POST['datodel01']) {
				case 1:
					if (\App\LegacyNumber::of($_POST['datodel03']) == 1) {
						$_POST['funcionarios01'] = "";
					} else {
						if (\App\LegacyNumber::of($_POST['datodel04']) == 0) {
							$idbusca = ":" . $_POST['datodel02'] . ':<->';
							$_POST['funcionarios01'] = str_replace($idbusca, "", $_POST['funcionarios01']);
						} else {
							$idbusca = '<->:' . $_POST['datodel02'] . ":";
							$_POST['funcionarios01'] = str_replace($idbusca, "", $_POST['funcionarios01']);
						}
					}
					break;
				case 2:
					if (\App\LegacyNumber::of($_POST['datodel03']) == 1) {
						$_POST['funcionarios02'] = "";
					} else {
						if (\App\LegacyNumber::of($_POST['datodel04']) == 0) {
							$idbusca = ":" . $_POST['datodel02'] . ':<->';
							$_POST['funcionarios02'] = str_replace($idbusca, "", $_POST['funcionarios02']);
						} else {
							$idbusca = '<->:' . $_POST['datodel02'] . ":";
							$_POST['funcionarios02'] = str_replace($idbusca, "", $_POST['funcionarios02']);
						}
					}
					break;
			}
			$_POST['datodel01'] = $_POST['datodel02'] = $_POST['datodel03'] = $_POST['datodel04'] = "";
		}
		?>
		<!-- Variables parametros admfiscales -->
		<input type="hidden" id="balim" name="balim" value="<?php echo $_POST['balim']; ?>" />
		<input type="hidden" id="alim" name="alim" value="<?php echo $_POST['alim']; ?>" />
		<input type="hidden" id="btrans" name="btrans" value="<?php echo $_POST['btrans']; ?>" />
		<input type="hidden" id="transp" name="transp" value="<?php echo $_POST['transp']; ?>" />
		<input type="hidden" id="anauxalim" name="anauxalim" value="<?php echo $_POST['anauxalim']; ?>" />
		<input type="hidden" id="anauxtrans" name="anauxtrans" value="<?php echo $_POST['anauxtrans']; ?>" />

		<table class="inicio">
			<tr>
				<td class="titulos" colspan="8">.: Preparar Preliquidaci&oacute;n</td>
				<td class="cerrar" style="width:7%" onClick="location.href='hum-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td class="saludo1" style="width:3cm;">No Preliquidaci&oacute;n:</td>
				<td style="width:10%;"><input type="text" id="idcomp" name="idcomp" value="<?php echo $_POST['idcomp'] ?>" style="width:95%;" readonly></td>
				<td class="saludo1" style="width:2.5cm;">Fecha:</td>
				<td style="width:15%;"><input name="fecha" type="text" value="<?php echo $_POST['fecha'] ?>" style="width:80%;" readonly></td>
				<td class="saludo1" style="width:2.5cm;">Vigencia:</td>
				<td style="width:10%;"><input name="vigencia" type="text" value="<?php echo $_POST['vigencia'] ?>" style="width:80%;" readonly></td>
				<td class="saludo1" style="width:2.5cm;">Mes:</td>
				<td>
					<select name="periodo" id="periodo">
						<?php
						$sqlr = "Select * from meses where estado='S' ";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[0] == $_POST['periodo']) {
								echo "<option value='$row[0]' SELECTED>$row[1]</option>";
								$_POST['periodonom'] = $row[1];
								$_POST['periodonom'] = $row[2];
							}
						}
						?>
					</select>
				</td>
			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="0" />
		<input type="hidden" name="tiponum" id="tiponum" value="<?php echo $_POST['tiponum']; ?>" />
		<input type="hidden" name="tiponom" id="tiponom" value="<?php echo $_POST['tiponom']; ?>" />
		<input type="hidden" name="tipoacti" id="tipoacti" value="<?php echo $_POST['tipoacti']; ?>" />
		<input type="hidden" name="tpcheck" id="tpcheck" value="<?php echo $_POST['tpcheck']; ?>" />
		<input type='hidden' name='datodel01' id="datodel01" value="<?php echo $_POST['datodel01']; ?>" />
		<input type='hidden' name='datodel02' id="datodel02" value="<?php echo $_POST['datodel02']; ?>" />
		<input type='hidden' name='datodel03' id="datodel03" value="<?php echo $_POST['datodel03']; ?>" />
		<input type='hidden' name='datodel04' id="datodel04" value="<?php echo $_POST['datodel04']; ?>" />

		<div class="tabscontra" style="height:60%; width:99.6%;">
			<?php
			for ($xtipos = 0; $xtipos < count($vtiponum); $xtipos++) {
				if ($vtiponum[$xtipos] == "01") {
					$_POST['tipoacti'] = 'S';
					if (($_POST['tpcheck'] == $vtiponum[$xtipos])) {
						$vcheck = 'checked';
					} else {
						$vcheck = '';
					}
					$nomtitulo = explode(' - ', $vtiponom[$xtipos]);
					$vtab = "tab-$vtiponum[$xtipos]";
					$nomv = "funcionarios" . $vtiponum[$xtipos];
					echo "
							<input type='hidden' name='$nomv' id='$nomv' value='$_POST[$nomv]'/>
							<script>document.form2.tipoacti.value='S'</script>
							<div class='tab'>
								<input type='radio' id='$vtab' name='tabgroup1' value='1' $vcheck  onClick=\"cambiopes('$vtiponum[$xtipos]');\"/>
								<label for='$vtab'>$nomtitulo[1]</label>
								<div class='content' style='overflow:hidden'>
									<table class='inicio' >
										<tr>
											<td class='titulos' colspan='2'>.: SUELDO PERSONAL DE NOMINA</td>
											
										</tr>
									</table>
									<div class='subpantalla1' style='height:90%; width:99.6%;overflow-x:hidden'>
										<table class='inicio' align='center'>
											<tr style='text-align:center;'>
												<td class='titulos2' style='width:3%'>ID</td>
												<td class='titulos2' style='width:6%'>DOCUMENTO</td>
												<td class='titulos2' >NOMBRE</td>
												<td class='titulos2'>CARGO</td>
												<td class='titulos2' style='width:18%'>CENTRO DE COSTO</td>
												<td class='titulos2' style='width:6%'>PERIDO</td>
												<td class='titulos2' style='width:7%'>SALARIO BASICO</td>
												<td class='titulos2' style='width:3%'>DIAS</td>
												<td class='titulos2' style='width:3%'>DIAS INC</td>
												<td class='titulos2' style='width:3%'>DIAS VAC</td>
												<td class='titulos2' style='width:7%'>DEVENGADO</td>
												<td class='titulos2' style='width:5%'>PAGO SALARIO</td>
												<td class='titulos2' style='width:5%'>PAGO SALUD</td>
												<td class='titulos2' style='width:5%'>PAGO PENSION</td>
												<td class='titulos2' style='width:5%'>PAGO ARL</td>
												<td class='titulos2' style='width:5%'>PAGO PARAFIS.</td>
												<td class='titulos2' style='width:5%'>RETIRO</td>
											</tr>";
					$iter = 'saludo1b';
					$iter2 = 'saludo2b';
					$sqlf = "SELECT codigofun,documefun,nombrefun,cargofun,ccfun,perliq,salarifun,diast,diasi,diasv,devengado,psal,peps, ppen,parl,ppar,retiro FROM hum_prenomina_det WHERE codigo='$_POST[idcomp]'";
					$resf = mysqli_query($linkbd, $sqlf);
					while ($rowf = $resf instanceof \mysqli_result ? mysqli_fetch_row($resf) : null) {
						$nomcargo = cargofuncionarioid($rowf[3]);
						$nombrecc = nombrecentrocosto($rowf[4]);
						$nombrefun = iconv($_SESSION["VERCARPHPINI"], $_SESSION["VERCARPHPFIN"] . "//TRANSLIT", $rowf[2]);
						if ($rowf[5] == 30) {
							$verper = "MENSUAL";
						} else {
							$verper = "QUINCENAL";
						}
						if ($rowf[11] == 'S') {
							$imgsema = "src='imagenes/sema_verdeON.jpg' title=' Si Pagar'";
						} else {
							$imgsema = "src='imagenes/sema_rojoON.jpg' title='No Pagar'";
						}
						if ($rowf[12] == 'S') {
							$imgsemb = "src='imagenes/sema_verdeON.jpg' title=' Si Pagar'";
						} else {
							$imgsemb = "src='imagenes/sema_rojoON.jpg' title='No Pagar'";
						}
						if ($rowf[13] == 'S') {
							$imgsemc = "src='imagenes/sema_verdeON.jpg' title=' Si Pagar'";
						} else {
							$imgsemc = "src='imagenes/sema_rojoON.jpg' title='No Pagar'";
						}
						if ($rowf[14] == 'S') {
							$imgsemd = "src='imagenes/sema_verdeON.jpg' title=' Si Pagar'";
						} else {
							$imgsemd = "src='imagenes/sema_rojoON.jpg' title='No Pagar'";
						}
						if ($rowf[15] == 'S') {
							$imgseme = "src='imagenes/sema_verdeON.jpg' title=' Si Pagar'";
						} else {
							$imgseme = "src='imagenes/sema_rojoON.jpg' title='No Pagar'";
						}
						if ($rowf[16] == 'S') {
							$imgsemf = "src='imagenes/sema_verdeON.jpg' title=' Paga d�as asignados'";
						} else {
							$imgsemf = "src='imagenes/sema_rojoON.jpg' title='Paga los 30 d�as'";
						}
						echo "
										<tr class='$iter' style='text-transform:uppercase'>
											<td class='icoop2' style='text-align:right;'>$rowf[0]&nbsp;</td>
											<td class='icoop2' style='text-align:right;'>" . number_format((float) ($rowf[1] ?? 0), 0) . "&nbsp;</td>
											<td class='icoop2'>$nombrefun</td>
											<td class='icoop2'>$nomcargo</td>
											<td class='icoop2'>$rowf[4] - $nombrecc</td>
											<td class='icoop2'>$verper</td>
											<td class='icoop2' style='text-align:right;'>$ " . number_format((float) ($rowf[6] ?? 0), 0) . "&nbsp;</td>
											<td class='icoop2' style='text-align:right;'>$rowf[7]</td>
											<td class='icoop2' style='text-align:right;'>$rowf[8]</td>
											<td class='icoop2' style='text-align:right;'>$rowf[9]</td>
											<td class='icoop2' style='text-align:right;'>$ " . number_format((float) ($rowf[10] ?? 0), 0) . "&nbsp;</td>
											<td style='text-align:center;'><img class='icoop' $imgsema onClick=\"cambiosema('psal01','$x');\"/></td>
											<td style='text-align:center;'><img class='icoop' $imgsemb onClick=\"cambiosema('peps01','$x');\"/></td>
											<td style='text-align:center;'><img class='icoop' $imgsemc onClick=\"cambiosema('ppen01','$x');\"/></td>
											<td style='text-align:center;'><img class='icoop' $imgsemd onClick=\"cambiosema('parl01','$x');\"/></td>
											<td style='text-align:center;'><img class='icoop' $imgseme onClick=\"cambiosema('ppar01','$x');\"/></td>
											<td style='text-align:center;'><img class='icoop' $imgsemf onClick=\"cambiosema('retiro01','$x');\"/></td>
										</tr>";
						$aux = $iter;
						$iter = $iter2;
						$iter2 = $aux;
					}
					echo "
										</table>
									</div>
								</div>
							</div>
							";
				}
				if ($vtiponum[$xtipos] != "01" && $vtiponum[$xtipos] != "") {
					$_POST['tipoacti'] = 'S';
					if ($_POST['tpcheck'] == $vtiponum[$xtipos]) {
						$vcheck = 'checked';
					} else {
						$vcheck = '';
					}
					$nomtitulo = explode(' - ', $vtiponom[$xtipos]);
					$vtab = "tab-$vtiponum[$xtipos]";
					$sqlft = "SELECT DISTINCT codpag FROM hum_otrospagos WHERE codpre='$_POST[idcomp]' ORDER BY codpag";
					$resft = mysqli_query($linkbd, $sqlft);
					//while ($rowft =mysqli_fetch_row($resft))
					{
						echo "
								<input type='hidden' name='$nomv' id='$nomv' value='$_POST[$nomv]'/>
								<script>document.form2.tipoacti.value='S'</script>
								<div class='tab'>
									<input type='radio' id='$vtab' name='tabgroup1' value='2' $vcheck  onClick=\"cambiopes('$vtiponum[$xtipos]');\"/>
									<label for='$vtab'>$nomtitulo[1]</label>
									<div class='content' style='overflow:hidden'>
										<table class='inicio'>
											<tr>
												<td class='titulos' colspan='2'>.: $nomtitulo[1]</td>
											</tr>
										</table>
										<div class='subpantalla1' style='height:90%; width:99.6%;overflow-x:hidden'>
											<table class='inicio' align='center'>
												<tr style='text-align:center;'>
													<td class='titulos2' style='width:3%'>ID</td>
													<td class='titulos2' style='width:6%'>DOCUMENTO</td>
													<td class='titulos2' >NOMBRE</td>
													<td class='titulos2'>CARGO</td>
													<td class='titulos2' style='width:18%'>CENTRO DE COSTO</td>
													<td class='titulos2' style='width:7%'>VALOR BASICO</td>
													<td class='titulos2' style='width:5%'>HORAS O DIAS</td>
													<td class='titulos2' style='width:7%'>VALOR ASIGNADO</td>
													<td class='titulos2' style='width:5%'>PAGO </td>
													<td class='titulos2' style='width:5%'>PAGO SALUD</td>
													<td class='titulos2' style='width:5%'>PAGO PENSION</td>
													<td class='titulos2' style='width:5%'>PAGO ARL</td>
													<td class='titulos2' style='width:5%'>PAGO PARAFIS.</td>
												</tr>";
						$sqlf = "SELECT codigofun,documefun,nombrefun,ccfun,salarifun,horasdias,valpago,psal,peps,ppen,parl,ppar FROM hum_otrospagos WHERE codpre='$_POST[idcomp]' AND codpag='$vtiponum[$xtipos]' ORDER BY codigofun";
						$resf = mysqli_query($linkbd, $sqlf);
						while ($rowf = $resf instanceof \mysqli_result ? mysqli_fetch_row($resf) : null) {
							$sqlcf = "SELECT cargofun FROM hum_prenomina_det WHERE codigo='$_POST[idcomp]' AND codigofun='$rowf[0]'";
							$rescf = mysqli_query($linkbd, $sqlcf);
							$rowcf = $rescf instanceof \mysqli_result ? mysqli_fetch_row($rescf) : null;
							if ($rowcf[0] != '') {
								$nomcargo = cargofuncionarioid($rowcf[0]);
							} else {
								$nomcargo = cargofuncionario($rowf[0]);
							}
							$nombrecc = nombrecentrocosto($rowf[3]);
							if ($rowf[7] == 'S') {
								$imgsema = "src='imagenes/sema_verdeON.jpg' title=' Si Pagar'";
							} else {
								$imgsema = "src='imagenes/sema_rojoON.jpg' title='No Pagar'";
							}
							if ($rowf[8] == 'S') {
								$imgsemb = "src='imagenes/sema_verdeON.jpg' title=' Si Pagar'";
							} else {
								$imgsemb = "src='imagenes/sema_rojoON.jpg' title='No Pagar'";
							}
							if ($rowf[9] == 'S') {
								$imgsemc = "src='imagenes/sema_verdeON.jpg' title=' Si Pagar'";
							} else {
								$imgsemc = "src='imagenes/sema_rojoON.jpg' title='No Pagar'";
							}
							if ($rowf[10] == 'S') {
								$imgsemd = "src='imagenes/sema_verdeON.jpg' title=' Si Pagar'";
							} else {
								$imgsemd = "src='imagenes/sema_rojoON.jpg' title='No Pagar'";
							}
							if ($rowf[11] == 'S') {
								$imgseme = "src='imagenes/sema_verdeON.jpg' title=' Si Pagar'";
							} else {
								$imgseme = "src='imagenes/sema_rojoON.jpg' title='No Pagar'";
							}
							echo "	
											<tr class='$iter' style='text-transform:uppercase'>
												<td>$rowf[0]</td>
												<td>$rowf[1]</td>
												<td>$rowf[2]</td>
												<td>$nomcargo</td>
												<td>$nombrecc</td>
												<td style='text-align:right;'>$ " . number_format((float) ($rowf[4] ?? 0), 0) . "</td>
												<td style='text-align:right;'>$rowf[5]</td>
												<td style='text-align:right;'>$ " . number_format((float) ($rowf[6] ?? 0)) . "</td>
												<td style='text-align:center;'><img class='icoop' $imgsema/></td>
												<td style='text-align:center;'><img class='icoop' $imgsemb/></td>
												<td style='text-align:center;'><img class='icoop' $imgsemc/></td>
												<td style='text-align:center;'><img class='icoop' $imgsemd/></td>
												<td style='text-align:center;'><img class='icoop' $imgseme/></td>
											</tr>";
							$aux = $iter;
							$iter = $iter2;
							$iter2 = $aux;
						}
						echo "
											</table>
										</div>
									</div>
								</div>
								";
					}
				}
			}
			?>
		</div>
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
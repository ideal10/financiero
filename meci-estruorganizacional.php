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
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css">
	<link href="node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo filemtime('JQuery/jquery-2.1.4.min.js'); ?>"></script>
	<script>
		function despliegamodalm(_valor, _tip, mensa) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
			} else {
				switch (_tip) {
					case "1":
						document.getElementById('ventanam').src = "ventana-mensaje1.php?titulos=Se Guardo la Informaci\xf3n del Marco Legal con Exito";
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

		function funcionmensaje() {
			document.form2.ocumlg.value = "";
			document.form2.submit();
		}

		function borrarinicio() {
			var pesact = document.form2.tabgroup1.value;
			switch (pesact) {
				case "1":
					if (document.getElementById('vision').value == "Escribe aquí la Descripción de la Visión") {
						document.getElementById('vision').value = "";
					}
					break;
				case "2":
					if (document.getElementById('mision').value == "Escribe aquí la Descripción de la Visión") {
						document.getElementById('mision').value = "";
					}
					break;
			}
		}

		function guardar() {
			var pesact = document.form2.tabgroup1.value;
			var varver = 'N';
			var nomgua = '';
			switch (pesact) {
				case "1":
					if ((document.getElementById('vision').value != "Escribe aquí la Descripción de la Visión") && (document.getElementById('vision').value != "") && (document.getElementById('vervia').value != "") && (document.getElementById('vervib').value != "") && (document.getElementById('fecvis').value != "")) {
						varver = 'S';
						nomgua = 'la Visi\xf3n';
					}
					break;
				case "2":
					if ((document.getElementById('mision').value != "Escribe aquí la Descripción de la Misión") && (document.getElementById('mision').value != "") && (document.getElementById('vermia').value != "") && (document.getElementById('vermib').value != "") && (document.getElementById('fecmis').value != "")) {
						varver = 'S';
						nomgua = 'la Misi\xf3n';
					}
					break;
				case "3":
					if ((document.getElementById('objgen').value != "") && (document.getElementById('veroba').value != "") && (document.getElementById('verobb').value != "") && (document.getElementById('fecobj').value != "") && (document.getElementById('banobj').value != 0)) {
						varver = 'S';
						nomgua = 'los Objetivos'
					}
					break;
				case "4":
					if (document.getElementById('banmlg').value != 0) {
						varver = 'S';
						nomgua = 'El Marco Legal'
					}
					break;
				case "5":
					if ((document.getElementById('policalidad').value != "Escribe aquí la Descripción de la Politica de Calidad") && (document.getElementById('policalidad').value != "") && (document.getElementById('verpca').value != "") && (document.getElementById('verpcb').value != "") && (document.getElementById('fecpcl').value != "")) {
						varver = 'S';
						nomgua = 'la Politica de Calidad';
					}
					break;
			}
			if (varver == 'S') {
				if (confirm("Esta Seguro de Guardar " + nomgua)) {
					document.form2.oculto.value = "1";
					document.form2.submit();
				}
			} else {
				despliegamodalm('visible', '2', 'Falta informaci\xf3n para poder Guardar');
			}
		}

		function nuevo() {
			var pesact = document.form2.tabgroup1.value;
			switch (pesact) {
				case "1":
					if (confirm("Desea crear una nueva Visi\xf3n")) {
						document.form2.ocuvis.value = "";
						document.form2.submit();
					}
					break;
				case "2":
					if (confirm("Desea crear una nueva Misi\xf3n")) {
						document.form2.ocumis.value = "";
						document.form2.submit();
					}
					break;
				case "3":
					if (confirm("Desea crear un nuevo Objetivo")) {
						document.form2.ocuobj.value = "";
						document.form2.submit();
					}
					break;
				case "4":
					break;
			}
		}

		function agregardetalle() {
			if (document.form2.objesp.value != "") {
				document.getElementById('banobj').value = parseInt(document.getElementById('banobj').value) + 1;
				document.form2.agregadet.value = 1;
				document.form2.submit();
			} else {
				despliegamodalm('visible', '2', 'Falta informaci\xf3n para poder Agregar Objetivo');
			}
		}

		function eliminar(variable) {
			if (confirm("Esta Seguro de Eliminar")) {
				document.getElementById('banobj').value = parseInt(document.getElementById('banobj').value) - 1;
				document.form2.elimina.value = variable;
				document.getElementById('elimina').value = variable;
				document.form2.submit();
			}
		}

		function agregarmarco() {
			if ((document.form2.normativa.value != "") && (document.form2.catenormativa.value != "") && (document.form2.fecmls.value != "") && (document.form2.desmar.value != "") && (document.form2.nomarch.value != "")) {
				document.getElementById('banmlg').value = parseInt(document.getElementById('banmlg').value) + 1;
				document.form2.agregamlg.value = 1;
				document.form2.submit();
			} else {
				despliegamodalm('visible', '2', 'Falta informaci\xf3n para poder Agregar Documento al Marco Legal');
			}
		}

		function eliminarml(variable) {
			if (confirm("Esta Seguro de Eliminar")) {
				document.getElementById('banmlg').value = parseInt(document.getElementById('banmlg').value) - 1;
				document.form2.eliminaml.value = variable;
				document.getElementById('eliminaml').value = variable;
				document.form2.submit();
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
			<button type="button" onClick="nuevo();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="location.href='meci-estruorganizacionalbusca.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;"></IFRAME>
		</div>
	</div>
	<form name="form2" method="post" enctype="multipart/form-data">
		<?php
		$vigusu = date("Y");
		if ($_POST['ocuvis'] == "") //version de la vision
		{
			$sqlv = "SELECT version FROM meciestructuraorg WHERE clase='VIS' AND estado='S' AND id=(SELECT MAX(id) FROM meciestructuraorg WHERE clase='VIS')";
			$rowv = ($legacyQueryResult = mysqli_query($linkbd, $sqlv)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
			if ($rowv[0] == "") {
				$convia = 1;
				$convib = 0;
			} else {
				$divpro = explode(".", $rowv[0]);
				$convia = $divpro[0];
				$convib = $divpro[1] + 1;
			}
			$_POST['vervia'] = $convia;
			$_POST['vervib'] = $convib;
			$_POST['fecvis'] = date("d-m-Y");
			$_POST['vision'] = "Escribe aqu&iacute; la Descripci&oacute;n de la Visi&oacute;n";
			$_POST['idvisi'] = "";
			$_POST['ocuvis'] = "1";
		}
		if ($_POST['ocumis'] == "") //version de la mision
		{
			$sqlm = "SELECT version FROM meciestructuraorg WHERE clase='MIS' AND estado='S' AND id=(SELECT MAX(id) FROM meciestructuraorg WHERE clase='MIS')";
			$rowm = ($legacyQueryResult = mysqli_query($linkbd, $sqlm)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
			if ($rowm[0] == "") {
				$conmia = 1;
				$conmib = 0;
			} else {
				$divpro = explode(".", $rowm[0]);
				$conmia = $divpro[0];
				$conmib = $divpro[1] + 1;
			}
			$_POST['vermia'] = $conmia;
			$_POST['vermib'] = $conmib;
			$_POST['fecmis'] = date("d-m-Y");
			$_POST['mision'] = "Escribe aqu&iacute; la Descripci&oacute;n de la Visi&oacute;n";
			$_POST['idmisi'] = "";
			$_POST['ocumis'] = "1";
		}
		if ($_POST['ocupcl'] == "") //version de lapolitica de calidad
		{
			$sqlm = "SELECT version FROM meciestructuraorg WHERE clase='PCL' AND estado='S' AND id=(SELECT MAX(id) FROM meciestructuraorg WHERE clase='PCL')";
			$rowm = ($legacyQueryResult = mysqli_query($linkbd, $sqlm)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
			if ($rowm[0] == "") {
				$conmia = 1;
				$conmib = 0;
			} else {
				$divpro = explode(".", $rowm[0]);
				$conmia = $divpro[0];
				$conmib = $divpro[1] + 1;
			}
			$_POST['verpca'] = $conmia;
			$_POST['verpcb'] = $conmib;
			$_POST['fecpcl'] = date("d-m-Y");
			$_POST['policalidad'] = "Escribe aqu&iacute; la Descripci&oacute;n de la Politica de Calidad";
			$_POST['idpcl'] = "";
			$_POST['ocupcl'] = "1";
		}
		if ($_POST['ocuobj'] == "") //version de los objetivos
		{
			$sqlo = "SELECT version FROM meciestructuraorg WHERE clase='OBJ' AND estado='S' AND id=(SELECT MAX(id) FROM meciestructuraorg WHERE clase='OBJ')";
			$rowo = ($legacyQueryResult = mysqli_query($linkbd, $sqlo)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
			if ($rowo[0] == "") {
				$conoba = 1;
				$conobb = 0;
			} else {
				$divpro = explode(".", $rowo[0]);
				$conoba = $divpro[0];
				$conobb = $divpro[1] + 1;
			}
			$_POST['veroba'] = $conoba;
			$_POST['verobb'] = $conobb;
			$_POST['fecobj'] = date("d-m-Y");
			if ($_POST['banobj'] != "" && $_POST['banobj'] != 0) {
				$xx = count((array) $_POST['dobjesp']);
				for ($posi = 0; $posi < $xx; $posi++) {
					unset($_POST['dobjesp'][0]);
					$_POST['dobjesp'] = is_array($_POST['dobjesp']) ? array_values($_POST['dobjesp']) : null;
				}
			}
			$_POST['objgen'] = "";
			$_POST['banobj'] = 0;
			$_POST['idobje'] = "";
			$_POST['ocuobj'] = "1";
		}
		if ($_POST['ocumlg'] == "") //marco legal
		{
			App\Storage::attempt(fn () => App\Storage::uploads()->deleteDirectory("informacion/marco_legal/temp"));
			if ($_POST['banmlg'] != "" && $_POST['banmlg'] != 0) {
				$xx = count((array) $_POST['marcla']);
				for ($posi = 0; $posi < $xx; $posi++) {
					unset($_POST['marcla'][0]);
					unset($_POST['marcate'][0]);
					unset($_POST['marfec'][0]);
					unset($_POST['mardes'][0]);
					unset($_POST['maradj'][0]);
					$_POST['marcla'] = is_array($_POST['marcla']) ? array_values($_POST['marcla']) : null;
					$_POST['marcate'] = is_array($_POST['marcate']) ? array_values($_POST['marcate']) : null;
					$_POST['marfec'] = is_array($_POST['marfec']) ? array_values($_POST['marfec']) : null;
					$_POST['mardes'] = is_array($_POST['mardes']) ? array_values($_POST['mardes']) : null;
					$_POST['maradj'] = is_array($_POST['maradj']) ? array_values($_POST['maradj']) : null;
				}
			}
			$_POST['banmlg'] = 0;
			$_POST['ocumlg'] = "1";
		}
		if ($_POST['oculto'] == "") {
			$_POST['tabgroup1'] = 1;
			$_POST['oculto'] = "0";
			$_POST['fecmls'] = date("d-m-Y");
		}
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
			case 5:
				$check5 = 'checked';
				break;
		}
		if ($_POST['elimina'] != '') {
			$posi = $_POST['elimina'];
			unset($_POST['dobjesp'][$posi]);
			$_POST['dobjesp'] = is_array($_POST['dobjesp']) ? array_values($_POST['dobjesp']) : null;
		}
		if ($_POST['eliminaml'] != '') {
			$posi = $_POST['eliminaml'];
			unset($_POST['marcla'][$posi]);
			unset($_POST['marcate'][$posi]);
			unset($_POST['marfec'][$posi]);
			unset($_POST['mardes'][$posi]);
			unset($_POST['maradj'][$posi]);
			$_POST['marcla'] = is_array($_POST['marcla']) ? array_values($_POST['marcla']) : null;
			$_POST['marcate'] = is_array($_POST['marcate']) ? array_values($_POST['marcate']) : null;
			$_POST['marfec'] = is_array($_POST['marfec']) ? array_values($_POST['marfec']) : null;
			$_POST['mardes'] = is_array($_POST['mardes']) ? array_values($_POST['mardes']) : null;
			$_POST['maradj'] = is_array($_POST['maradj']) ? array_values($_POST['maradj']) : null;
		}
		//*****************************************************************
		if ($_POST['agregadet'] == '1') {
			$_POST['dobjesp'][] = $_POST['objesp'];
			$_POST['objesp'] = "";
			$_POST['agregadet'] = '0';
		}
		//*****************************************************************
		if ($_POST['agregamlg'] == '1') {
			$_POST['marcla'][] = $_POST['normativa'];
			$_POST['marcate'][] = $_POST['catenormativa'];
			$_POST['marfec'][] = $_POST['fecmls'];
			$_POST['mardes'][] = $_POST['desmar'];
			$_POST['maradj'][] = $_POST['nomarch'];
			//$_POST[normativa]="";
			$_POST['fecmls'] = date("d-m-Y");
			$_POST['desmar'] = "";
			$_POST['nomarch'] = "";
			$_POST['agregamlg'] = '0';
		}
		//*****************************************************************
		?>
		<input type="hidden" name="banobj" id="banobj" value="<?php echo $_POST['banobj']; ?>">
		<input type="hidden" name="banmlg" id="banmlg" value="<?php echo $_POST['banmlg']; ?>">
		<div class="tabsmeci" style="height:76.5%; width:99.6%">
			<div class="tab">
				<input type="radio" id="tab-1" name="tabgroup1" value="1" <?php echo $check1; ?>>
				<label for="tab-1">Visi&oacute;n</label>
				<div class="content" style="overflow:hidden;">
					<table class="inicio ancho">
						<tr>
							<td class="titulos" colspan="6" style="width:100%">Visi&oacute;n</td>
							<td class="boton02" onClick="location.href='meci-principal.php'">Cerrar</td>
						</tr>
						<tr>
							<td class="saludo1" colspan="4" style="width:60%;">Descripci&oacute;n:</td>
							<td rowspan="2" style="text-align:center;"><img src="<?php echo htmlspecialchars(App\Storage\Branding::logoUrl()); ?>" style="width:74%"></td>
						</tr>
						<tr>
							<td colspan="4"><textarea name="vision" id="vision" rows="20" style="width:100%;" onClick="borrarinicio();"><?php echo $_POST['vision']; ?></textarea></td>
						</tr>
						<tr>
							<td class="saludo1" style="width:5%;">Versi&oacute;n:</td>
							<td style="width:10%;">
								<input type="text" name="vervia" id="vervia" value="<?php echo $_POST['vervia']; ?>" style="width:30%; text-align:right;" onKeyPress="javascript:return solonumeros(event)">.<input type="text" name="vervib" id="vervib" value="<?php echo $_POST['vervib']; ?>" style="width:30%; text-align:right;" onKeyPress="javascript:return solonumeros(event)">
							</td>
							<td class="saludo1" style="width:5%;">Fecha:</td>
							<td><input type="text" name="fecvis" value="<?php echo $_POST['fecvis'] ?> " maxlength="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971541" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="width: 25%;height: 30px;">&nbsp;<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971541');" title="Calendario" class="icobut" /></td>
							<td></td>
						</tr>
					</table>
				</div>
			</div>
			<div class="tab">
				<input type="radio" id="tab-2" name="tabgroup1" value="2" <?php echo $check2; ?>>
				<label for="tab-2">Misi&oacute;n</label>
				<div class="content" style="overflow:hidden;">
					<table class="inicio ancho">
						<tr>
							<td class="titulos" colspan="5" style="width:100%">Misi&oacute;n</td>
							<td class="boton02" onClick="location.href='meci-principal.php'">Cerrar</td>
						</tr>
						<tr>
							<td class="saludo1" colspan="4" style="width:60%;">Descripci&oacute;n:</td>
							<td rowspan="2" style="text-align:center;"><img src="<?php echo htmlspecialchars(App\Storage\Branding::logoUrl()); ?>" style="width:74%"></td>
						</tr>
						<tr>
							<td colspan="4"><textarea name="mision" id="mision" rows="20" style="width:100%;" onClick="borrarinicio();"><?php echo $_POST['mision']; ?></textarea></td>
						</tr>
						<tr>
							<td class="saludo1" style="width:5%;">Versi&oacute;n:</td>
							<td style="width:10%;">
								<input type="text" name="vermia" id="vermia" value="<?php echo $_POST['vermia']; ?>" style="width:30%; text-align:right;" onKeyPress="javascript:return solonumeros(event)">.<input type="text" name="vermib" id="vermib" value="<?php echo $_POST['vermib']; ?>" style="width:30%; text-align:right;" onKeyPress="javascript:return solonumeros(event)">
							</td>
							<td class="saludo1" style="width:5%;">Fecha:</td>
							<td><input type="text" name="fecmis" value="<?php echo $_POST['fecmis'] ?> " maxlength="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971542" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="width: 25%;height: 30px;">&nbsp;<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971542');" title="Calendario" class="icobut" /></td>
							<td></td>
						</tr>
					</table>
				</div>
			</div>
			<div class="tab">
				<input type="radio" id="tab-5" name="tabgroup1" value="5" <?php echo $check5; ?>>
				<label for="tab-5">Politica de Calidad</label>
				<div class="content" style="overflow:hidden;">
					<table class="inicio">
						<tr>
							<td class="titulos" colspan="5" style="width:100%">Politica de Calidad</td>
							<td class="boton02" onClick="location.href='meci-principal.php'">Cerrar</td>
						</tr>
						<tr>
							<td class="saludo1" colspan="4" style="width:60%;">Descripci&oacute;n:</td>
							<td rowspan="2" style="text-align:center;"><img src="<?php echo htmlspecialchars(App\Storage\Branding::logoUrl()); ?>" style="width:74%"></td>
						</tr>
						<tr>
							<td colspan="4"><textarea name="policalidad" id="policalidad" rows="20" style="width:100%;" onClick="borrarinicio();"><?php echo $_POST['policalidad']; ?></textarea></td>
						</tr>
						<tr>
							<td class="saludo1" style="width:5%;">Versi&oacute;n:</td>
							<td style="width:10%;">
								<input type="text" name="verpca" id="verpca" value="<?php echo $_POST['verpca']; ?>" style="width:30%; text-align:right;" onKeyPress="javascript:return solonumeros(event)">.<input type="text" name="verpcb" id="verpcb" value="<?php echo $_POST['verpcb']; ?>" style="width:30%; text-align:right;" onKeyPress="javascript:return solonumeros(event)">
							</td>
							<td class="saludo1" style="width:5%;">Fecha:</td>
							<td><input type="text" name="fecpcl" value="<?php echo $_POST['fecpcl'] ?> " maxlength="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971543" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="width:25%;height: 30px;">&nbsp;<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971543');" title="Calendario" class="icobut" /></td>
							<td></td>
						</tr>
					</table>
				</div>
			</div>
			<div class="tab">
				<input type="radio" id="tab-3" name="tabgroup1" value="3" <?php echo $check3; ?>>
				<label for="tab-3">Objetivos</label>
				<div class="content" style="overflow:hidden;">
					<table class="inicio ancho">
						<tr>
							<td class="titulos" colspan="5">Objetivos</td>
							<td class="boton02" onClick="location.href='meci-principal.php'">Cerrar</td>
						</tr>
						<tr>
							<td class="saludo1" style="width:12%;">Objetivo General:</td>
							<td colspan="4"><input type="text" name="objgen" id="objgen" value="<?php echo $_POST['objgen']; ?>" style="width:100%;"></td>
						</tr>
						<tr>
							<td class="saludo1">Versi&oacute;n:</td>
							<td style=" width:10%;">
								<input type="text" name="veroba" id="veroba" value="<?php echo $_POST['veroba']; ?>" style="width:30%; text-align:right;" onKeyPress="javascript:return solonumeros(event)">.<input type="text" name="verobb" id="verobb" value="<?php echo $_POST['verobb']; ?>" style="width:30%; text-align:right;" onKeyPress="javascript:return solonumeros(event)">
							</td>
							<td class="saludo1" style="width:5%;">Fecha:</td>
							<td><input type="text" name="fecobj" value="<?php echo $_POST['fecobj'] ?> " maxlength="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971544" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="width:15%;height: 30px;">&nbsp;<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971544');" title="Calendario" class="icobut" /></td>
							<td></td>
						</tr>
						<tr>
							<td class="saludo1">Objetivos Espec&iacute;ficos:</td>
							<td colspan="3" style="width:72%">
								<input type="text" name="objesp" id="objesp" value="<?php echo $_POST['objesp']; ?>" style="width:100%">
							</td>
							<td style="width:13%">
								<em name="agregaobj" class="botonflecha" onClick="agregardetalle()">Agregar Objetivo</em>
							</td>
						</tr>
					</table>
					<div class="subpantallac5" style="overflow:hidden-x;">
						<table class="inicio">
							<tr>
								<td class="titulos" style="width:6%;">Item</td>
								<td class="titulos" style="width:90%;">Objetivo Espec&iacute;fico</td>
								<td class="titulos" style="width:4%;"><img src='imagenes/del.png'></td>
							</tr>
							<?php
							$iter = "saludo1";
							$iter2 = "saludo2";
							$tam = count((array) $_POST['dobjesp']);
							for ($x = 0; $x < $tam; $x++) {
								echo "
											<tr class='$iter'>
												<td>" . ($x + 1) . "</td>
												<td><input class='inpnovisibles' type='text' name='dobjesp[]' value='" . $_POST['dobjesp'][$x] . "' style='width:100%;' readonly></td>
												<td><a href='#' onclick='eliminar($x)'><img src='imagenes/del.png'></a></td>
											</tr>";
								$aux = $iter;
								$iter = $iter2;
								$iter2 = $aux;
							}
							?>
						</table>
					</div>
				</div>
			</div>
			<div class="tab">
				<input type="radio" id="tab-4" name="tabgroup1" value="4" <?php echo $check4; ?>>
				<label for="tab-4">Marco Legal</label>
				<div class="content" style="overflow:hidden;">
					<table class="inicio ancho">
						<tr>
							<td class="titulos" colspan="6" width="100%">Marco Legal</td>
							<td class="boton02" onClick="location.href='meci-principal.php'">Cerrar</td>
						</tr>
						<tr>
							<td class="saludo1" style="width:10%;">Clase Normativa:</td>
							<td style="width:15%;">
								<select name="normativa" id="normativa" style="width:100%;padding: 0;">
									<?php
									$sqlr = "SELECT * FROM mecivariables WHERE clase='NML' AND estado='S' ORDER BY id ASC";
									$res = mysqli_query($linkbd, $sqlr);
									while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
										echo "<option value=$row[0] ";
										$i = $row[0];
										if ($i == $_POST['normativa']) {
											echo "SELECTED";
											$_POST['normativa'] = $row[1];
										}
										echo ">" . $row[1] . " </option>";
									}
									?>
								</select>
							</td>
							<td class="saludo1" style="width:10%;">Categor&iacute;a Normativa:</td>
							<td style="width:15%;">
								<select name="catenormativa" id="catenormativa" style="width:100%;padding: 0;">
									<?php
									$sqlr = "SELECT * FROM mecivariables WHERE clase='CML' AND estado='S' ORDER BY id ASC";
									$res = mysqli_query($linkbd, $sqlr);
									while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
										echo "<option value=$row[0] ";
										$i = $row[0];
										if ($i == $_POST['catenormativa']) {
											echo "SELECTED";
											$_POST['catenormativa'] = $row[1];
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
							<td class="saludo1">Descripci&oacute;n:</td>
							<td colspan="5">
								<input type="text" name="desmar" id="desmar" value="<?php echo $_POST['desmar']; ?>" style="width:100%">
							</td>
						</tr>
						<tr>
							<td class="saludo1" style="width:5%;">Fecha:</td>
							<td><input type="text" name="fecmls" value="<?php echo $_POST['fecmls'] ?> " maxlength="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971540" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="width:80%;height: 30px;">&nbsp;<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971540');" title="Calendario" class="icobut" /></td>
							<td style="width:14%">
								<em name="agregamar" class="botonflecha" onClick="agregarmarco()">Agregar Documento</em>
							</td>
						</tr>
					</table>
					<div class="subpantallac5" style="overflow:hidden-x;">
						<table class="inicio" style="text-align:center;">
							<tr>
								<td class="titulos" style="width:6%;text-align: center;">Item</td>
								<td class="titulos" style="width:15%;text-align: center;">Clase</td>
								<td class="titulos" style="width:15%;text-align: center;">Categor&iacute;a</td>
								<td class="titulos" style="width:30%;text-align: center;">Descripci&oacute;n</td>
								<td class="titulos" style="width:20%;text-align: center;">Adjunto</td>
								<td class="titulos" style="width:10%;text-align: center;">Fecha</td>
								<td class="titulos" style="width:4%;text-align: center;"><img src='imagenes/del.png'></td>
							</tr>
							<?php
							$iter = "saludo1";
							$iter2 = "saludo2";
							$tam = count((array) $_POST['marcla']);
							for ($x = 0; $x < $tam; $x++) {
								$sqlr = "SELECT * FROM mecivariables WHERE id=" . $_POST['marcla'][$x] . " AND estado='S' ORDER BY id ASC";
								$res = mysqli_query($linkbd, $sqlr);
								$normativa = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;


								$sqlr1 = "SELECT * FROM mecivariables WHERE id=" . $_POST['marcate'][$x] . " AND estado='S' ORDER BY id ASC";
								$res1 = mysqli_query($linkbd, $sqlr1);
								$clasenormativa = $res1 instanceof \mysqli_result ? mysqli_fetch_row($res1) : null;

								echo "
											<input type='hidden' name='marcla[]' value='" . $_POST['marcla'][$x] . "'>
											<input type='hidden' name='marcate[]' value='" . $_POST['marcate'][$x] . "'>
											
											<tr class='$iter'>
												<td>" . ($x + 1) . "</td>										
												<td>$normativa[1]</td>
												<td>$clasenormativa[1]</td>
												<td><input class='inpnovisibles' type='text' name='mardes[]' value='" . $_POST['mardes'][$x] . "' style='width:100%;' readonly></td>
												<td><input class='inpnovisibles' type='text' name='maradj[]' value='" . $_POST['maradj'][$x] . "' style='width:100%;' readonly></td>
												<td><input class='inpnovisibles' type='text' name='marfec[]' value='" . $_POST['marfec'][$x] . "' style='width:100%;' readonly></td>
												<td style='text-align:center' ><a href='#' onclick='eliminarml($x)'><img src='imagenes/del.png'></a></td>
											</tr>";
								$aux = $iter;
								$iter = $iter2;
								$iter2 = $aux;
							}
							?>
						</table>
					</div>
				</div>
			</div>
		</div>
		<?php
		//archivos
		if (is_uploaded_file($_FILES['plantillaad']['tmp_name'])) {
			$sqlr = "SELECT adjunto FROM meciestructuraorg_marcolegal";
			$res = mysqli_query($linkbd, $sqlr);
			while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
				$archad[] = $row[0];
			}
			if (in_array($_FILES['plantillaad']['name'], $archad)) { ?><script>
					despliegamodalm('visible', '2', 'Ya existe un Documento en el Marco Legal con este nombre');
				</script><?php } else {
							$rutaad = "informacion/marco_legal/temp/"; // @storage-path
							try {
								$archivoSubido = basename(App\Storage::uploads()->storeUpload($_FILES['plantillaad'], $rutaad, overwrite: true));
							} catch (App\Storage\StorageException) {
								$archivoSubido = '';
							}
							?><script>
					document.getElementById('nomarch').value = '<?php echo $archivoSubido; ?>';
				</script><?php
						}
					}
					if ($_POST['oculto'] == "1") //********guardar
					{
						$estalm = "Nuevo";
						$sqlid = "SELECT MAX(id) FROM meciestructuraorg ";
						$rowid = ($legacyQueryResult = mysqli_query($linkbd, $sqlid)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
						switch ($_POST['tabgroup1']) {
							case 1:
								if ($_POST['idvisi'] != "") {
									$estalm = "Modif";
								} else {
									$_POST['idvisi'] = $rowid[0] + 1;
								}
								$numid = $_POST['idvisi'];
								$clase = "VIS";
								$version = $_POST['vervia'] . "." . $_POST['vervib'];
								$fecha = $_POST['fecvis'];
								$contex = preg_replace("/\n/", "&lt;br/&gt;", $_POST["vision"]);
								$clamensaje = "la Visi\xf3n";
								break;
							case 2:
								if ($_POST['idmisi'] != "") {
									$estalm = "Modif";
								} else {
									$_POST['idmisi'] = $rowid[0] + 1;
								}
								$numid = $_POST['idmisi'];
								$clase = "MIS";
								$version = $_POST['vermia'] . "." . $_POST['vermib'];
								$fecha = $_POST['fecmis'];
								$contex = preg_replace("/\n/", "&lt;br/&gt;", $_POST["mision"]);
								$clamensaje = "la Misi\xf3n";
								break;
							case 3:
								if ($_POST['idobje'] != "") {
									$estalm = "Modif";
									$sqldelobj = "DELETE FROM meciestructuraorg_objespe WHERE idobjesp='" . $_POST['idobje'] . "'";
									mysqli_query($linkbd, $sqldelobj);
								} else {
									$_POST['idobje'] = $rowid[0] + 1;
								}
								$numid = $_POST['idobje'];
								$clase = "OBJ";
								$contex = $_POST['objgen'];
								$version = $_POST['veroba'] . "." . $_POST['verobb'];
								$fecha = $_POST['fecobj'];
								for ($x = 0; $x < $_POST['banobj']; $x++) {
									$sqlidobj = "SELECT MAX(id) FROM meciestructuraorg_objespe ";
									$rowidobj = ($legacyQueryResult = mysqli_query($linkbd, $sqlidobj)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
									$numidobj = $rowidobj[0] + 1;
									$sqlinsobj = "INSERT INTO meciestructuraorg_objespe (id,idobjesp,objetivo) VALUES ('$numidobj','$numid', '" . $_POST['dobjesp'][$x] . "')";
									mysqli_query($linkbd, $sqlinsobj);
								}
								$clamensaje = "los Objetivos";
								break;
							case 4:
								for ($x = 0; $x < $_POST['banmlg']; $x++) {
									$sqlidml = "SELECT MAX(id) FROM meciestructuraorg_marcolegal ";
									$rowidml = ($legacyQueryResult = mysqli_query($linkbd, $sqlidml)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
									$numidml = $rowidml[0] + 1;
									$sqlmlg = "INSERT INTO meciestructuraorg_marcolegal (id,id_det,idnormativa,fechanorma,descripcion,adjunto,estado,idcatenormativa) VALUES ('$numidml','','" . $_POST['marcla'][$x] . "','" . $_POST['marfec'][$x] . "','" . $_POST['mardes'][$x] . "','" . $_POST['maradj'][$x] . "','S','" . $_POST['marcate'][$x] . "')";
									mysqli_query($linkbd, $sqlmlg);
									App\Storage::attempt(fn () => App\Storage::uploads()->copy("informacion/marco_legal/temp/" . basename($_POST['maradj'][$x]), "informacion/marco_legal/" . basename($_POST['maradj'][$x])));
								}
								break;
							case 5:
								if ($_POST['idpcl'] != "") {
									$estalm = "Modif";
								} else {
									$_POST['idpcl'] = $rowid[0] + 1;
								}
								$numid = $_POST['idpcl'];
								$clase = "PCL";
								$version = $_POST['verpca'] . "." . $_POST['verpcb'];
								$fecha = $_POST['fecpcl'];
								$contex = preg_replace("/\n/", "&lt;br/&gt;", $_POST["policalidad"]);
								$clamensaje = "la politica de calidad";
								break;
						}
						if ($_POST['tabgroup1'] != 4) {
							if ($estalm == "Nuevo") {
								$sqldes = "UPDATE meciestructuraorg SET estado='N' WHERE estado='S' AND clase='$clase'";
								mysqli_query($linkbd, $sqldes);
								$sqln = "INSERT INTO meciestructuraorg (id,clase,version,fecha,descripcion,estado) VALUES ('$numid','$clase', '$version','$fecha','$contex','S')";
								$conmensaje = "Se Guardo con exito " . $clamensaje;
							} else {
								$conmensaje = "Se Modifico con exito " . $clamensaje;
								$sqln = "UPDATE meciestructuraorg SET version='$version',fecha='$fecha',descripcion='$contex' WHERE id='$numid'";
							}
							mysqli_query($linkbd, $sqln);
							?><script>
					despliegamodalm('visible', '3', '<?php echo $conmensaje; ?>');
				</script><?php
						} else { ?><script>
					despliegamodalm('visible', '1');
				</script><?php }
						$_POST['oculto'] = "0";
					}
							?>
		<input type="hidden" name="oculto" id="oculto" value="<?php echo $_POST['oculto']; ?>">
		<input type="hidden" name="ocumis" id="ocumis" value="<?php echo $_POST['ocumis']; ?>">
		<input type="hidden" name="ocupcl" id="ocupcl" value="<?php echo $_POST['ocupcl']; ?>">
		<input type="hidden" name="ocuvis" id="ocuvis" value="<?php echo $_POST['ocuvis']; ?>">
		<input type="hidden" name="ocuobj" id="ocuobj" value="<?php echo $_POST['ocuobj']; ?>">
		<input type="hidden" name="ocumlg" id="ocumlg" value="<?php echo $_POST['ocumlg']; ?>">
		<input type="hidden" name="idvisi" id="idvisi" value="<?php echo $_POST['idvisi']; ?>">
		<input type="hidden" name="idmisi" id="idmisi" value="<?php echo $_POST['idmisi']; ?>">
		<input type="hidden" name="idpcl" id="idpcl" value="<?php echo $_POST['idpcl']; ?>">
		<input type="hidden" name="idobje" id="idobje" value="<?php echo $_POST['idobje']; ?>">
		<input type="hidden" name="idmale" id="idmale" value="<?php echo $_POST['idobje']; ?>">
		<input type="hidden" name="agregadet" value="0">
		<input type="hidden" name="agregamlg" value="0">
		<input type='hidden' name='elimina' id='elimina'>
		<input type='hidden' name='eliminaml' id='eliminaml'>
	</form>
	</div>
	</div>
</body>

</html>
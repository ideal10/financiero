<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 - Contabilidad</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">
	<script>
		function guardar() {
			if (document.form2.codigo.value != "") {
				if (confirm("Esta Seguro de Guardar")) {
					document.form2.oculto.value = 2;
					document.form2.submit();
				}
			} else {
				alert('Faltan datos para completar el registro');
				document.form2.codigo.focus();
				document.form2.codigo.select();
			}
		}

		function buscactac(e) {
			if (document.form2.cuentacerrar.value != "") {
				document.form2.bcr.value = '1';
				document.form2.submit();
			}
		}

		function buscactacr(e) {
			if (document.form2.cuentacierre.value != "") {
				document.form2.bcre.value = '1';
				document.form2.submit();
			}
		}

		function buscactat(e) {
			if (document.form2.cuentas.value != "") {
				document.form2.bct.value = '1';
				document.form2.submit();
			}
		}

		function agregardetalle() {
			if (document.form2.cuentas.value != "") {
				document.form2.agregadet.value = 1;
				document.form2.submit();
			} else {
				alert("Falta informacion para poder Agregar");
			}
		}

		function eliminar(variable) {
			if (confirm("Esta Seguro de Eliminar")) {
				document.form2.elimina.value = variable;
				vvend = document.getElementById('elimina');
				vvend.value = variable;
				document.form2.submit();
			}
		}

		function despliegamodal2(_valor) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				document.getElementById('ventana2').src = "cuentasgral-ventana01.php?vigencia=<?php echo $_SESSION['vigencia'] ?>&objeto=cuentas&nobjeto=ncuentas";
			}
		}

		function despliegamodalm(_valor, _tip, mensa, pregunta) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
				switch (document.getElementById('valfocus').value) {
					case "2":
						document.getElementById('valfocus').value = '1';
						document.getElementById('cuentas').focus();
						document.getElementById('cuentas').select();
						break;
				}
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
			document.location.href = "cont-comprobantes.php";
		}

		function respuestaconsulta(estado, pregunta) {
			if (estado == "S") {
				switch (pregunta) {
					case "1":
						document.getElementById('bt').value = "0";
						mypop = window.open('cont-terceros.php', '', '');
						break;
					case "2":
						document.form2.oculto.value = 2;
						document.form2.action = "cont-comprobantes.php";
						document.form2.submit();
						break;
					case "3":
						document.form2.elidet.value = "1";
						document.form2.submit();
						break;
				}
			} else {
				switch (pregunta) {
					case "1":
						document.getElementById('bt').value = "0";
						document.getElementById('tercero').focus();
						document.getElementById('tercero').select();
						break;
					case "2":
						break;
					case "3":
						document.form2.elimina.value = "";
						break;
				}
			}
		}
	</script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'cont']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'cont']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='cont-conceptosexogena.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='cont-buscaconceptosexogena.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='informes/contabilidad/informacion-exogena'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
	<?php
	$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
	if ($_POST['oculto'] == "") {
		$_POST['dcuentas'] = [];
		$_POST['dncuentas'] = [];
		$_POST['dtipos'] = [];
	}
	if ($_POST['bct'] == '1') {
		$nresul = buscacuenta($_POST['cuentas']);
		if ($nresul != '') {
			$_POST['ncuentas'] = $nresul;
		} else {
			$_POST['ncuentas'] = "";
		}
	}
	?>
	<form name="form2" method="post" action="cont-conceptosexogena.php">
		<input type="hidden" name="valfocus" id="valfocus" value="1" />
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="4">:: Conceptos Exogena</td>
				<td class="cerrar" style='width:7%'><a href="cont-principal.php">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:8%;">C&oacute;digo:</td>
				<td valign="middle" style="width:12%;"><input type="text" id="codigo" name="codigo" style="width:98%;" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['codigo'] ?>" onClick="document.getElementById('numero').focus();document.getElementById('numero').select();" /></td>
				<td class="saludo1" style="width:8%;">Nombre:</td>
				<td valign="middle"><input type="text" id="nombre" name="nombre" style="width:60%;" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['nombre'] ?>" onClick="document.getElementById('acuerdo').focus();document.getElementById('acuerdo').select();" /></td>
			</tr>
		</table>
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="6">:: Parametros de Cuentas</td>
			</tr>
			<tr>
				<td class="saludo1" style="width:8%;">:: Cuenta:</td>
				<td style="width:14.5%;">
					<input type="text" name="cuentas" id="cuentas" style="width:80%;" onKeyPress="javascript:return solonumeros(event)"
						onKeyUp="return tabular(event,this)" onBlur="buscactat(event)" value="<?php echo $_POST['cuentas'] ?>" onClick="document.getElementById('cuentas').focus();document.getElementById('cuentas').select();" placeholder='cuenta contable' /><a href="#" onClick="despliegamodal2('visible');" />&nbsp;<img src="imagenes/find02.png" style="width:20px;" align="absmiddle" /></a>
					<input type="hidden" value="0" name="bct" />
				</td>
				<td style="width:40%;"><input type="text" name="ncuentas" id="ncuentas" value="<?php echo $_POST['ncuentas'] ?>" style="width:98%;" readonly /></td>
				<td class="saludo1" style="width:6%;">Tipo:</td>
				<td style="width:10%;">
					<select name="debcred" id="debcred">
						<option value="1" <?php if ($_POST['debcred'] == '1') echo "SELECTED"; ?>>Debito</option>
						<option value="2" <?php if ($_POST['debcred'] == '2') echo "SELECTED"; ?>>Credito</option>
						<option value="3" <?php if ($_POST['debcred'] == '3') echo "SELECTED"; ?>>Saldo</option>
						<option value="3" <?php if ($_POST['debcred'] == '4') echo "SELECTED"; ?>>Deb/Cred</option>
					</select>
				</td>
				<td><input type="button" name="agrega" value="  Agregar  " onClick="agregardetalle()" /><input type="hidden" value="0" name="agregadet" /><input name="oculto" type="hidden" id="oculto" value="1" /></td>
			</tr>
		</table>
		<div class="subpantalla" style="height:57.5%; width:99.6%; overflow-x:hidden;">
			<table class="inicio">
				<tr>
					<td class="titulos" colspan="4">Detalle Cuentas Concepto</td>
				</tr>
				<tr>
					<td class="titulos2">Cuenta</td>
					<td class="titulos2">Nombre Cuenta</td>
					<td class="titulos2">Tipo</td>
					<td class="titulos2">Eliminar<input type='hidden' name='elimina' id='elimina'></td>
				</tr>
				<?php
				if ($_POST['bct'] == 1) {
					$nresul = buscacuenta($_POST['cuentas']);
					if ($nresul != '') {
						echo "<script>document.getElementById('ncuentas').value='$nresul';document.getElementById('debcred').focus(); document.getElementById('debcred').select(); document.getElementById('bct').value='';</script>";
					} else {
						$_POST['ncuentas'] = "";
						echo "<script>document.getElementById('valfocus').value='2';despliegamodalm('visible','2','Cuenta Incorrecta');</script>";
					}
				}
				if ($_POST['elimina'] != '') {
					$posi = $_POST['elimina'];
					unset($_POST['dcuentas'][$posi]);
					unset($_POST['dncuentas'][$posi]);
					unset($_POST['dtipos'][$posi]);
					$_POST['dcuentas'] = is_array($_POST['dcuentas']) ? array_values($_POST['dcuentas']) : null;
					$_POST['dncuentas'] = is_array($_POST['dncuentas']) ? array_values($_POST['dncuentas']) : null;
					$_POST['dtipos'] = is_array($_POST['dtipos']) ? array_values($_POST['dtipos']) : null;
				}
				if ($_POST['agregadet'] == '1') {
					$_POST['dcuentas'][] = $_POST['cuentas'];
					$_POST['dncuentas'][] = $_POST['ncuentas'];
					$_POST['dtipos'][] = $_POST['debcred'];
					$_POST['agregadet'] = 0;
				}
				$numctas = count((array) $_POST['dcuentas']);
				$co = "saludo1a";
				$co2 = "saludo2";
				$tipos = ['', 'Debito', 'Credito', 'Saldos'];
				for ($x = 0; $x < $numctas; $x++) {
					echo "<tr class='$co' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\"
							onMouseOut=\"this.style.backgroundColor=anterior\"><td><input type='hidden' name='dcuentas[]' value='" . $_POST['dcuentas'][$x] . "'> " . $_POST['dcuentas'][$x] . "</td><td><input type='hidden' name='dncuentas[]' value='" . $_POST['dncuentas'][$x] . "'> " . $_POST['dncuentas'][$x] . "</td><td><input type='hidden' name='dtipos[]' value='" . $_POST['dtipos'][$x] . "'> " . $tipos[$_POST['dtipos'][$x]] . "</td><td><a href='#' onclick='eliminar($x)'><img src='imagenes/del.png'></a></td></tr>";
					$aux = $co;
					$co = $co2;
					$co2 = $aux;
				}
				?>
			</table>
		</div>
		<div id="bgventanamodal2">
			<div id="ventanamodal2">
				<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;">
				</IFRAME>
			</div>
		</div>
	</form>
	<?php
	$oculto = $_POST['oculto'];
	if ($_POST['oculto'] == "2") {
		$sqlr = "insert into contexogenaconce_cab (codigo, nombre, estado) values ('" . $_POST['codigo'] . "','" . $_POST['nombre'] . "','S')";
		mysqli_query($linkbd, $sqlr);

		$numctas = count((array) $_POST['dcuentas']);
		for ($x = 0; $x < $numctas; $x++) {
			$sqlr = "INSERT INTO contexogenaconce_det (codigo, cuenta, tipo,estado) values ('" . $_POST['codigo'] . "','" . $_POST['dcuentas'][$x] . "','" . $_POST['dtipos'][$x] . "','S') ";
			if (!mysqli_query($linkbd, $sqlr)) {
				echo "
								<script>
									Swal.fire({
										icon: 'error',
										title: 'Error en guardado de detalle'
									})
								</script>
							";
			} else {
				echo "
								<script>
									Swal.fire({
										icon: 'success',
										title: 'Guardado exitoso!',
										}).then((result) => {
										if (result.value) {
											document.location.href = 'cont-conceptosexogena.php';
										} 
									})
								</script>";
			}
		}
	}
	?>
	</div>
	</div>
</body>

</html>
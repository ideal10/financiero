<?php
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
	<title>IDEAL 10 SAS - Parametrización</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script src="css/calendario.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function buscacta(e) {
			if (document.form2.cuenta.value != "") {
				document.form2.bc.value = '1';
				document.form2.submit();
			}
		}

		function buscater(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bt.value = '1';
				document.form2.submit();
			}
		}

		function agregardetalle() {
			if (document.form2.ncuenta.value != "") {
				document.form2.agregadet.value = 1;
				document.form2.submit();
			} else {
				despliegamodalm('visible', '2', 'Falta informaci�n para poder Agregar Detalle');
			}
		}

		function eliminar(variable) {
			document.getElementById('elimina').value = variable;
			despliegamodalm('visible', '4', '�Esta Seguro de Eliminar?', '2')
		}

		function guardar() {
			var validacion01 = document.getElementById('nombre').value;
			if (document.form2.codigo.value != '' && validacion01.trim() != '' && document.getElementById('ntercero').value != "" && document.getElementById('condeta').value != "0") {
				despliegamodalm('visible', '4', '�Esta Seguro de Guardar?', '3')
			} else {
				despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
			}
		}

		function validar() {
			document.form2.submit();
		}

		function buscater(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bt.value = '1';
				document.form2.submit();
			}
		}

		function despliegamodal2(_valor, _nven) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				if (_nven == "1") {
					document.getElementById('ventana2').src = "tercerosgral-ventana01.php?objeto=tercero&nobjeto=ntercero&nfoco=cuenta";
				} else {
					document.getElementById('ventana2').src = "cuentasgral-ventana01.php?objeto=cuenta&nobjeto=ncuenta";
				}
			}
		}

		function despliegamodalm(_valor, _tip, mensa, pregunta) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
				switch (document.getElementById('valfocus').value) {
					case "0":
						break;
					case "1":
						document.getElementById('valfocus').value = '0';
						document.getElementById('ntercero').value = '';
						document.getElementById('bt').value = '0';
						document.getElementById('tercero').focus();
						document.getElementById('tercero').select();
						break;
					case "2":
						document.getElementById('valfocus').value = '0';
						document.getElementById('ncuenta').value = '';
						document.getElementById('bc').value = '0';
						document.getElementById('cuenta').focus();
						document.getElementById('cuenta').select();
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
						document.getElementById('ventanam').src = "ventana-consulta1.php?titulos=" + mensa + "&idresp=" + pregunta;
						break;
				}
			}
		}

		function funcionmensaje() {
			document.location.href = "hum-variablesretenciones.php";
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					despliegamodalm("hidden");
					mypop = window.open('cont-terceros.php', '', '');
					break;
				case "2":
					document.getElementById('oculto').value = "6";
					document.form2.submit();
					break;
				case "3":
					document.getElementById('oculto').value = "2";
					document.form2.submit();
					break;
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
			<button type="button" onclick="location.href='hum-variablesretenciones.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="guardar();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='hum-buscavariablesretenciones.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Duplicar pantalla</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='hum-buscavariablesretenciones.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
	$vigencia = date('Y');
	if (!$_POST['oculto']) {
		$fec = date("d/m/Y");
		$_POST['fecha'] = $fec;
		$_POST['valoradicion'] = 0;
		$_POST['valorreduccion'] = 0;
		$_POST['valortraslados'] = 0;
		$_POST['valor'] = 0;
		$sqlr = "SELECT MAX(RIGHT(codigo,2)) FROM humvariablesretenciones ORDER BY codigo Desc";
		$res = mysqli_query($linkbd, $sqlr);
		$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
		$_POST['codigo'] = $row[0] + 1;
		if (strlen($_POST['codigo']) == 1) {
			$_POST['codigo'] = '0' . $_POST['codigo'];
		}
	}
	?>
	<form name="form2" method="post" action="">
		<input type="hidden" name="valfocus" id="valfocus" value="0" />
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="6">.: Agregar Variable de Retencion</td>
				<td class="cerrar" style="width:7%;"><a href="hum-principal.php">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:8%;">Codigo:</td>
				<td style="width:12%;"><input name="codigo" type="text" value="<?php echo $_POST['codigo'] ?>" maxlength="2" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" style="width:90%;" readonly /></td>
				<td class="saludo1" style="width:13%;">Nombre Retencion:</td>
				<td style="width:45%;"><input type="text" name="nombre" id="nombre" value="<?php echo $_POST['nombre'] ?>" onKeyUp="return tabular(event,this)" style="width:100%;" autocomplete="off" /></td>
				<td></td>
			</tr>
			<tr>
				<td class="saludo1">Tercero:</td>
				<td>
					<input class="colordobleclik" id="tercero" type="text" name="tercero" onKeyUp="return tabular(event,this)" onChange="buscater(event)" value="<?php echo $_POST['tercero'] ?>" style="width:90%;" ondblClick="despliegamodal2('visible','1');" autocomplete="off" />&nbsp;
					<!-- <a href="#" onClick="despliegamodal2('visible','1');"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a> -->
				</td>
				<td colspan="2"><input id="ntercero" name="ntercero" type="text" value="<?php echo $_POST['ntercero'] ?>" style="width:100%;" readonly></td>
				<td></td>
			</tr>
		</table>
		<table class="inicio">
			<tr>
				<td colspan="6" class="titulos2">Crear Detalle Variable Retencion</td>
			</tr>
			<tr>
				<td class="saludo1" style="width:10%">Fecha Inicial:</td>
				<td style="width:10%;">
					<input name="fecha1" id="fecha1" type="text" title="YYYY-MM-DD" style="width:75%;" value="<?php echo $_POST['fecha1']; ?>" onKeyUp="return tabular(event,this) " onchange="" onKeyDown="mascara(this,'/',patron,true)" maxlength="10" tabindex="2" />&nbsp;<a href="#" onClick="displayCalendarFor('fecha1');" tabindex="3" title="Calendario"><img src="imagenes/calendario04.png" align="absmiddle" style="width:20px;"></a>
				</td>

				<td class="saludo1" style="width:8%;">Cuenta: </td>
				<td style="width:12%;">
					<input class="colordobleclik" type="text" id="cuenta" name="cuenta" onKeyPress="javascript:return solonumeros(event)"
						onKeyUp="return tabular(event,this)" onChange="buscacta(event)" value="<?php echo $_POST['cuenta'] ?>" onClick="document.getElementById('cuenta').focus();document.getElementById('cuenta').select();" style="width:90%;" ondblclick="despliegamodal2('visible','2');" autocomplete="off" />&nbsp;
					<!-- <a href="#" onClick="despliegamodal2('visible','2');"><img src="imagenes/buscarep.png" align="absmiddle"></a> -->
				</td>
				<td style="width:57.8%;"><input type="text" name="ncuenta" id="ncuenta" value="<?php echo $_POST['ncuenta'] ?>" style="width:100%;" readonly></td>
				<td></td>
			</tr>
			<tr>
				<td class="saludo1">Tipo:</td>
				<td>
					<select name="debcred" style="width:90%;">
						<option value="1" <?php if ($_POST['debcred'] == '1') echo "SELECTED"; ?>>Debito</option>
						<option value="2" <?php if ($_POST['debcred'] == '2') echo "SELECTED"; ?>>Credito</option>
					</select>
				</td>
				<td><input type="button" name="agrega" value="  Agregar  " onClick="agregardetalle()"><input type="hidden" value="0" name="agregadet"></td>
				<td></td>
			</tr>
		</table>
		<input type="hidden" name="bc" id="bc" value="0" />
		<input type="hidden" name="bt" id="bt" value="0">
		<?php
		if ($_POST['bc'] == '1') {
			$nresul = buscacuenta($_POST['cuenta']);
			if ($nresul != '') {
				echo "<script>document.getElementById('ncuenta').value='$nresul';document.getElementById('debcred').focus();</script>";
			} else {
				echo "<script>document.getElementById('valfocus').value='2';despliegamodalm('visible','2','Cuenta Incorrecta');</script>";
			}
		}
		if ($_POST['bt'] == '1') {
			$nresul = buscatercero($_POST['tercero']);
			if ($nresul != '') {
				echo "
						<script>									
							document.getElementById('ntercero').value='$nresul';
							document.getElementById('cuenta').focus();
							document.getElementById('cuenta').select();
						</script>";
			} else {
				echo "
						<script>
							document.getElementById('valfocus').value='1';
							despliegamodalm('visible','4','Tercero Incorrecto o no Existe, �Desea Agregar un Tercero?','1');
						</script>";
			}
		}
		?>
		<input type="hidden" name="oculto" id="oculto" value="0">
		<div class="subpantallac" style="height:53%; width:99.5%;overflow-x:hidden;">
			<table class="inicio">
				<tr>
					<td class="titulos" colspan="6">Detalle Variable Retencion</td>
				</tr>
				<tr>
					<td class="titulos2" style='width:10%;'>Fecha</td>
					<td class="titulos2" style='width:10%;'>Cuenta</td>
					<td class="titulos2">Nombre Cuenta</td>
					<td class="titulos2" style='width:8%;'>Debito</td>
					<td class="titulos2" style='width:8%;'>Credito</td>
					<td class="titulos2" style='width:5%;'><img src="imagenes/del.png"></td>
				</tr>
				<input type='hidden' name='elimina' id='elimina'>
				<?php
				if ($_POST['oculto'] == '6') {
					$posi = $_POST['elimina'];
					unset($_POST['dcuentas'][$posi]);
					unset($_POST['dncuentas'][$posi]);
					unset($_POST['dccs'][$posi]);
					unset($_POST['dcreditos'][$posi]);
					unset($_POST['ddebitos'][$posi]);
					unset($_POST['dfechas'][$posi]);
					$_POST['dcuentas'] = is_array($_POST['dcuentas']) ? array_values($_POST['dcuentas']) : null;
					$_POST['dncuentas'] = is_array($_POST['dncuentas']) ? array_values($_POST['dncuentas']) : null;
					$_POST['dfechas'] = is_array($_POST['dfechas']) ? array_values($_POST['dfechas']) : null;
					$_POST['dccs'] = is_array($_POST['dccs']) ? array_values($_POST['dccs']) : null;
					$_POST['dcreditos'] = is_array($_POST['dcreditos']) ? array_values($_POST['dcreditos']) : null;
					$_POST['ddebitos'] = is_array($_POST['ddebitos']) ? array_values($_POST['ddebitos']) : null;
				}
				if ($_POST['agregadet'] == '1') {
					$cuentacred = 0;
					$cuentadeb = 0;
					$diferencia = 0;
					$_POST['dfechas'][] = $_POST['fecha'];
					$_POST['dcuentas'][] = $_POST['cuenta'];
					$_POST['dncuentas'][] = $_POST['ncuenta'];
					$_POST['dccs'][] = $_POST['cc'];

					if (\App\LegacyNumber::of($_POST['debcred']) == 1) {
						$_POST['dcreditos'][] = 'N';
						$_POST['ddebitos'][] = "S";
					} else {
						$_POST['dcreditos'][] = 'S';
						$_POST['ddebitos'][] = "N";
					}
					$_POST['agregadet'] = 0;
					echo "
							<script>
								document.form2.cuenta.select();
								document.getElementById('cuenta').value='';
								document.getElementById('ncuenta').value='';
							</script>";
				}
				$iter = 'saludo1a';
				$iter2 = 'saludo2';
				$cdtll = count((array) $_POST['dcuentas']);
				$_POST['condeta'] = $cdtll;
				for ($x = 0; $x < $cdtll; $x++) {
					echo "
							<tr class='$iter'>
								<td><input name='dfechas[]' value='" . $_POST['dfechas'][$x] . "' type='text' class='inpnovisibles' style='width:100%;' readonly></td>
								<td><input name='dcuentas[]' value='" . $_POST['dcuentas'][$x] . "' type='text' class='inpnovisibles' style='width:100%;' readonly></td>
								<td><input name='dncuentas[]' value='" . $_POST['dncuentas'][$x] . "' type='text' class='inpnovisibles' style='width:100%;' readonly></td>
								<td><input name='ddebitos[]' value='" . $_POST['ddebitos'][$x] . "' type='text' onDblClick='llamarventanadeb(this,$x)' class='inpnovisibles' style='width:100%;' readonly></td>
								<td><input name='dcreditos[]' value='" . $_POST['dcreditos'][$x] . "' type='text' onDblClick='llamarventanacred(this,$x)' class='inpnovisibles' style='width:100%;' readonly></td>
								<td><a href='#' onclick='eliminar($x)'><img src='imagenes/del.png'></a></td>
							</tr>";
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
				}
				?>
			</table>
		</div>
		<input type="hidden" name="condeta" id="condeta" value="<?php echo $_POST['condeta']; ?>" />
		<?php
		if ($_POST['oculto'] == '2') {
			if ($_POST['nombre'] != "") {
				$nr = "1";
				$sqlr = "INSERT INTO humvariablesretenciones (codigo,nombre,beneficiario,estado)VALUES ('$_POST[codigo]','" . $_POST['nombre'] . "','$_POST[tercero]','S')";
				if (!mysqli_query($linkbd, $sqlr)) {
					echo "<script>despliegamodalm('visible','2','Manejador de Errores de la Clase BD, No se pudo ejecutar la petici�n: humvariablesretenciones');</script>";
				} else {

					//****COMPUESTO	
					for ($x = 0; $x < count((array) $_POST['dcuentas']); $x++) {
						$sqlr = "insert into humvariablesretenciones_det (codigo,tipo,tipocuenta,cuenta,debito,credito,estado,modulo,fechainicial) values ('$_POST[codigo]','R','N','" . $_POST['dcuentas'][$x] . "','" . $_POST['ddebitos'][$x] . "','" . $_POST['dcreditos'][$x] . "','S','2','" . $_POST['dfechas'][$x] . "')";
						if (!mysqli_query($linkbd, $sqlr)) {
							echo "<script>despliegamodalm('visible','2','Manejador de Errores de la Clase BD, No se pudo ejecutar la petici�n: humvariablesretenciones_det');</script>";
						} else {
							echo "<script>despliegamodalm('visible','1','Se ha almacenado el Detalle de la Variable con Exito');</script>";
						}
					} //***** fin del for	
				}
			} else {
				echo "<table class='inicio'><tr><td class='saludo1'><center>Falta informacion para Crear la Variable <img src='imagenes/confirm.png' ></center></td></tr></table>";
			}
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
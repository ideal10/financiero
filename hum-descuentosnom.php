<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require 'comun.inc';
require 'funciones.inc';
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
	<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css">
	<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css">
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css">
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type='text/javascript' src='JQuery/jquery-2.1.4.min.js'></script>
	<script type="text/javascript" src="node_modules/jquery.alphanum/jquery.alphanum.js"></script>
	<script type="text/javascript" src="node_modules/autonumeric/autonumeric.js"></script>
	<script>
		jQuery(function($) {
			$('#vldeuda').autoNumeric('init');
		});

		function calculacuota() {
			var caldeuda = parseFloat(document.getElementById('deuda').value);
			var calcuotas = parseFloat(document.getElementById('cuotas').value);
			if (calcuotas != 0) {
				document.getElementById('vcuotas').value = caldeuda / calcuotas;
			} else {
				document.getElementById('vcuotas').value = 0;
			}
		}

		function guardar() {
			var validacion01 = document.getElementById('nombre').value;
			if (document.getElementById('codigo').value != '' && document.getElementById('fc_1198971545').value != '' && validacion01.trim() != '' && document.getElementById('ntercero').value != '' && document.getElementById('retencion').value != "-1") {
				despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1')
			} else {
				despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
			}
		}

		function buscater(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bt.value = '1';
				document.form2.submit();
			}
		}

		function despliegamodal2(_valor) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				document.getElementById('ventana2').src = "ventana-cargafuncionarios01.php?documento=tercero&nombre=ntercero&codfun=codfun";
			}
		}

		function despliegamodalm(_valor, _tip, mensa, pregunta) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
				if (document.getElementById('valfocus').value == "1") {
					document.getElementById('valfocus').value = '0';
					document.getElementById('ntercero').value = '';
					document.getElementById('tercero').focus();
					document.getElementById('tercero').select();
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
			document.location.href = "hum-descuentosnom.php";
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
			<button type="button" onClick="location.href='hum-descuentosnom.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="location.href='hum-buscadescuentosnom.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="location.href='hum-buscadescuentosnom.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
		<input type="hidden" name="valfocus" id="valfocus" value="0" />
		<?php
		if (@$_POST['oculto'] == "") {
			$_POST['fecha'] = date("d/m/Y");
			$_POST['tipo'] = 'S';
			$_POST['deuda'] = $_POST['cuotas'] = $_POST['vcuotas'] = $_POST['valor'] = 0;
			$_POST['origencobro'] = 'E';
			$_POST['codigo'] = selconsecutivo('humretenempleados', 'id');
			if (strlen($_POST['codigo']) == 1) {
				$_POST['codigo'] = '0' . $_POST['codigo'];
			}
			$_POST['modopago'] = 'CSF';
		}
		if (@$_POST['bt'] == '1') //***** busca tercero
		{
			$nresul = buscatercero($_POST['tercero']);
			if ($nresul != '') {
				$_POST['ntercero'] = $nresul;
			} else {
				$_POST['ntercero'] = "";
			}
		}
		?>
		<table class="inicio ancho">
			<tr>
				<td class="titulos" colspan="8">.: Agregar Descuentos de Nomina</td>
				<td class="cerrar" style="width:7%" onClick="location.href='hum-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td class="tamano01" style="width:6%;">C&oacute;digo:</td>
				<td style="width:5%;"><input type="text" name="codigo" id="codigo" value="<?php echo $_POST['codigo'] ?>" style="width:90%;" readonly /></td>
				<td class="tamano01" style="width:6%;">Fecha:</td>
				<td style="width:10%;"><input type="text" name="fecha" id="fc_1198971545" title="DD/MM/YYYY" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)" maxlength="10" style="width:100%;" class="colordobleclik" onDblClick="displayCalendarFor('fc_1198971545');" autocomplete="off" onChange=""></td>
				<td class="tamano01" style="width:9%;">Descripcion:</td>
				<td><input type="text" name="nombre" id="nombre" value="<?php echo $_POST['nombre'] ?>" onKeyUp="return tabular(event,this)" style="width:100%;" /></td>
			</tr>
		</table>
		<table class="inicio ancho">
			<tr>
				<td colspan="12" class="titulos">Detalle Descuento de Nomina</td>
			</tr>
			<tr>
				<td class="tamano01" style="width:2.5cm;">Funcionario:</td>
				<td style="width:15%"><input type="text" name="tercero" id="tercero" onKeyUp="return tabular(event,this)" onChange="buscater(event)" value="<?php echo $_POST['tercero'] ?>" style="width:100%;" onDblClick="despliegamodal2('visible');" class="colordobleclik" autocomplete="off"></td>
				<td colspan="5"><input type="text" name="ntercero" id="ntercero" value="<?php echo $_POST['ntercero'] ?>" style="width:100%;" readonly></td>
				<td style="width:2.5cm;" class="tamano01">Modo de Pago:</td>
				<td style="width:8%">
					<select name="modopago" onChange="document.form2.submit();" style="width:100%">
						<?php
						if ($_POST['modopago'] == 'CSF') {
							echo '<option value="CSF" selected>Con SF</option>';
						} else {
							echo '<option value="CSF">Con SF</option>';
						}
						if ($_POST['modopago'] == 'SSF') {
							echo '<option value="SSF" selected>Sin SF</option>';
						} else {
							echo '<option value="SSF">Sin SF</option>';
						}
						?>
					</select>
				<td>
				<td style="width:6%;"></td>
			</tr>
			<tr>
				<td class="tamano01">Retencion:</td>
				<td colspan="3">
					<?php
					if ($_POST['modopago'] == 'CSF') {
						echo "
								<select name='retencion' id='retencion' class='tamano02' style='width: 100%'>
									<option value='-1'>Seleccione ....</option>
								";
						$sqlr = "SELECT codigo,nombre,estado FROM humvariablesretenciones WHERE estado = 'S' order by codigo";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($_POST['retencion'] == $row[0]) {
								echo "<option value='$row[0]' SELECTED>$row[0] - $row[2] - $row[1]</option>";
								$_POST['retencionom'] = "$row[0] - $row[2] - $row[1]";
							} else {
								echo "<option value='$row[0]'>$row[0] - $row[2] - $row[1]</option>";
							}
						}
						echo "
								</select>
								";
					} else {
						echo "
								<select name='retencion' id='retencion' class='tamano02' style='width: 100%'>
									<option value='-1'>Seleccione ....</option>
								";
						$sqlr = "SELECT id, nombre, estado FROM tesomediodepagossf WHERE estado = 'S' order by id";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($_POST['retencion'] == $row[0]) {
								echo "<option value='$row[0]' SELECTED>$row[0] - $row[2] - $row[1]</option>";
								$_POST['retencionom'] = "$row[0] - $row[2] - $row[1]";
							} else {
								echo "<option value='$row[0]'>$row[0] - $row[2] - $row[1]</option>";
							}
						}
						echo "
								</select>
								";
					}
					?>
					<input type="hidden" id="retencionom" name="retencionom" value="<?php echo $_POST['retencionom'] ?>">
				</td>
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
							if (@$_POST['variablepago'] == $row[0]) {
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
				<td class="tamano01">Deuda:</td>
				<td>
					<input type="hidden" name="deuda" id="deuda" value="<?php echo @$_POST['deuda'] ?>" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)">
					<input type="text" name="vldeuda" id="vldeuda" data-a-sign="$" data-a-dec="," data-a-sep="." data-v-min='0' onKeyUp="sinpuntitos('deuda','vldeuda');return tabular(event,this);" value="<?php echo $_POST['vldeuda']; ?>" style='text-align:right; width: 100%' onBlur="calculacuota();">
				</td>
				<td class="tamano01" style="width:9%;">Cuotas:</td>
				<td style="width:10%;"><input type="text" name="cuotas" id="cuotas" value="<?php echo $_POST['cuotas'] ?>" class="tamano02" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="calculacuota();" style="width: 100%;" /></td>
				<td class="tamano01" style="width:9%;">Valor Cuota:</td>
				<td style="width:15%;"><input type="text" name="vcuotas" id="vcuotas" value="<?php echo $_POST['vcuotas'] ?>" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" class="tamano02" style="width: 100%;" readonly></td>
				<td></td>
				<td></td>
				<td></td>
				<td></td>
			</tr>
		</table>
		<input type="hidden" name="codfun" id="codfun" value="<?php echo $_POST['codfun']; ?>" />
		<input type="hidden" name="oculto" id="oculto" value="1" />
		<input type="hidden" name="bt" id="bt" value="0" />
		<?php
		if (@$_POST['oculto'] == '2') {
			preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
			$fechaf = "$fecha[3]-$fecha[2]-$fecha[1]";
			$nr = "1";
			$_POST['codigo'] = selconsecutivo('humretenempleados', 'id');
			if (strlen($_POST['codigo']) == 1) {
				$_POST['codigo'] = '0' . $_POST['codigo'];
			}
			$sqlr = "INSERT INTO humretenempleados (id, descripcion, id_retencion, fecha, empleado, deuda, ncuotas, sncuotas, valorcuota, estado, habilitado, tipopago, idfuncionario, modo_pago) VALUES ('" . $_POST['codigo'] . "', '" . $_POST['nombre'] . "', '" . $_POST['retencion'] . "', '$fechaf','" . $_POST['tercero'] . "', '" . $_POST['deuda'] . "', '" . $_POST['cuotas'] . "', '" . $_POST['cuotas'] . "', '" . $_POST['vcuotas'] . "', 'S', 'H', '" . $_POST['variablepago'] . "', '" . $_POST['codfun'] . "', '" . $_POST['modopago'] . "')";
			if (!mysqli_query($linkbd, $sqlr)) {
				echo "<script>despliegamodalm('visible','2','Manejador de Errores de la Clase BD humretenempleados');</script>";
			} else {
				echo "<script>despliegamodalm('visible','1','Se ha almacenado con Exito');</script>";
			}
		}
		?>
	</form>
	<script type="text/javascript">
		$('#cuotas').alphanum({
			allow: '',
			allowSpace: false,
			allowLatin: false
		});
	</script>
	<script type="text/javascript">
		$('#nombre').alphanum({
			allow: ''
		});
	</script>
	<div id="bgventanamodal2">
		<div id="ventanamodal2">
			<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME>
		</div>
	</div>
	</div>
	</div>
</body>

</html>
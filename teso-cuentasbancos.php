<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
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
	<link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function buscacta(e) {
			if (document.form2.cuenta.value != "") {
				document.form2.bc.value = '1';
				document.form2.submit();
			}
		}

		function validar() {
			document.form2.submit();
		}

		function agregardetalle() {
			if (document.form2.banco.value != "" && document.form2.cb.value != "") {
				document.form2.agregadet.value = 1;
				document.form2.submit();
			} else {
				alert("Falta informacion para poder Agregar");
			}
		}

		function eliminar(variable) {
			if (confirm("Esta Seguro de Eliminar")) {
				document.form2.elimina.value = variable;
				document.form2.submit();
			}
		}

		function guardar() {
			if (document.form2.tercero.value != '' && document.form2.tipocta.value != '') {
				despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
			} else {
				despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
				document.form2.tercero.focus();
				document.form2.tercero.select();
			}
		}

		function despliegamodal2(_valor) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				document.getElementById('ventana2').src = "contra-productos-ventana.php";
			}
		}

		function despliegamodalm(_valor, _tip, mensa, pregunta, variable) {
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
					case "5":
						document.getElementById('ventanam').src = "ventana-elimina1.php?titulos=" + mensa + "&idresp=" + pregunta + "&variable=" + variable;
						break;
				}
			}
		}

		function respuestaconsulta(pregunta, variable) {
			switch (pregunta) {
				case "1":
					document.getElementById('oculto').value = "2";
					document.form2.submit();
					break;
				case "2":
					document.form2.elimina.value = variable;
					document.form2.submit();
					break;
			}
		}

		function funcionmensaje() {
			document.location.href = "teso-buscacuentasbancos.php";
		}

		function buscater(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bt.value = '1';
				document.form2.submit();
			}
		}
	</script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'para']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'para']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='teso-cuentasbancos.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='teso-buscacuentasbancos.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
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
	}
	if ($_POST['chacuerdo'] == '2') {
		$_POST['dcuentas'] = [];
		$_POST['dncuetas'] = [];
		$_POST['dingresos'] = [];
		$_POST['dgastos'] = [];
		$_POST['diferencia'] = 0;
		$_POST['cuentagas'] = 0;
		$_POST['cuentaing'] = 0;
	}
	?>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<form name="form2" method="post" action="">
		<?php
		if ($_POST['bt'] == '1') {
			$nresul = buscatercero($_POST['tercero']);
			if ($nresul != '') {
				$_POST['ntercero'] = $nresul;
			} else {
				$_POST['ntercero'] = "";
			}
		}
		?>
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="5">.: Activar Cuentas Bancarias</td>
				<td class="cerrar" style="width:7%" onClick="location.href='para-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td class="saludo1">Nit Tercero:</td>
				<td width="139">
					<input id="tercero" type="text" name="tercero" size="12" onKeyUp="return tabular(event,this)" onBlur="buscater(event)" value="<?php echo $_POST['tercero'] ?>" onClick="document.getElementById('tercero').focus();document.getElementById('tercero').select();">&nbsp;<a href="#" onClick="mypop=window.open('terceros-ventana.php','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=900,height=500px');mypop.focus();"><img src="imagenes/buscarep.png"></a>
				</td>
				<input type="hidden" value="0" name="bt">
				<input type="hidden" name="chacuerdo" value="1">
				<input type="hidden" value="1" id="oculto" name="oculto">
				<td width="298" colspan="2"><input name="ntercero" type="text" value="<?php echo $_POST['ntercero'] ?>" size="95" readonly></td>
			</tr>
		</table>
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="4">Cuentas</td>
			</tr>
			<tr>
				<td class="saludo1" style="width:3cm;">Cuenta Contable:</td>
				<td style="width:35.5%;">
					<select name="banco" id="banco" onChange="validar()" onKeyUp="return tabular(event,this)" style="width:100%;">
						<option value="">Seleccione.....</option>
						<?php
						$sqlr = "SELECT TB1.* FROM cuentasnicsp TB1 WHERE left(TB1.cuenta,4)='1110' AND TB1.estado='S' AND TB1.tipo='Auxiliar' AND NOT EXISTS (SELECT TB2.cuenta FROM tesobancosctas TB2 WHERE TB2.cuenta=TB1.cuenta) ORDER BY TB1.cuenta";
						$res = mysqli_query($linkbd, $sqlr);
						while ($row = ($res ? mysqli_fetch_row($res) : null)) {
							if ("$row[0]" == $_POST['banco']) {
								echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
								$_POST['nbanco'] = $row[1];
							} else {
								echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
					<input type="hidden" value="<?php echo $_POST['nbanco'] ?>" name="nbanco">
				</td>
				<td class="saludo1" style="width:3cm;">Cuenta Bancaria:</td>
				<td><input type="text" name="cb" value="<?php echo $_POST['cb'] ?>" onKeyUp="return tabular(event,this)"></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:3cm;">Tipo:</td>
				<td>
					<select name="tipocta" id="tipocta" onKeyUp="return tabular(event,this)" onChange="validar()">
						<option value="">...</option>
						<option value="Ahorros" <?php if ($_POST['tipocta'] == 'Ahorros') echo "SELECTED"; ?>>Ahorros</option>
						<option value="Corriente" <?php if ($_POST['tipocta'] == 'Corriente') echo "SELECTED"; ?>>Corriente</option>
					</select>&nbsp;<input type="button" name="agregar" id="agregar" value="   Agregar   " onClick="agregardetalle()"><input type="hidden" value="0" name="agregadet">
				</td>
			</tr>
		</table>
		<div class="subpantallac2" style="height:55.5%; width:99.6%; overflow-x:hidden;">
			<table class="inicio">
				<tr>
					<td class="titulos" colspan="5">Detalle Cuentas</td>
				</tr>
				<tr>
					<td class="titulos2">Cuenta</td>
					<td class="titulos2">Cuenta Bancaria</td>
					<td class="titulos2">Tipo Cuenta</td>
					<td class="titulos2" style="width:5%;">Eliminar</td>
				</tr>
				<input type='hidden' name='elimina' id='elimina'>
				<?php
				//***** busca tercero
				if ($_POST['bt'] == '1') {
					$nresul = buscatercero($_POST['tercero']);
					if ($nresul != '') {
						$_POST['ntercero'] = $nresul;
						echo "<script> document.getElementById('banco').focus();document.getElementById('banco').select();</script>";
					} else {
						$_POST['ntercero'] = "";
						echo "<script>document.form2.tercero.focus();</script>";
					}
				}
				if ($_POST['elimina'] != '') {
					$posi = $_POST['elimina'];
					unset($_POST['dcuentas'][$posi]);
					unset($_POST['dncuentas'][$posi]);
					unset($_POST['dtcuentas'][$posi]);
					unset($_POST['dcbs'][$posi]);
					$_POST['dcuentas'] = is_array($_POST['dcuentas']) ? array_values($_POST['dcuentas']) : null;
					$_POST['dncuentas'] = is_array($_POST['dncuentas']) ? array_values($_POST['dncuentas']) : null;
					$_POST['dtcuentas'] = is_array($_POST['dtcuentas']) ? array_values($_POST['dtcuentas']) : null;
					$_POST['dcbs'] = is_array($_POST['dcbs']) ? array_values($_POST['dcbs']) : null;
				}
				if ($_POST['agregadet'] == '1') {
					$_POST['dcuentas'][] = $_POST['banco'];
					$_POST['dncuentas'][] = $_POST['nbanco'];
					$_POST['dtcuentas'][] = $_POST['tipocta'];
					$_POST['dcbs'][] = $_POST['cb'];
					$_POST['agregadet'] = 0;
					echo "
							<script>
								document.form2.banco.value='';
								document.form2.nbanco.value='';
								document.form2.cb.value='';
								document.form2.cuenta.select();
								document.form2.cuenta.focus();	
							</script>";
				}
				$iter = 'saludo1a';
				$iter2 = 'saludo2';
				for ($x = 0; $x < count((array) $_POST['dcuentas']); $x++) {
					echo "
							<input type='hidden' name='dcuentas[]' value='" . $_POST['dcuentas'][$x] . "'/>
							<input type='hidden' name='dncuentas[]' value='" . $_POST['dncuentas'][$x] . "'/>
							<input type='hidden' name='dcbs[]' value='" . $_POST['dcbs'][$x] . "'/>
							<input type='hidden' name='dtcuentas[]' value='" . $_POST['dtcuentas'][$x] . "'>
							<tr class='$iter' style='text-transform:uppercase;'>
								<td>" . $_POST['dncuentas'][$x] . "</td> 
								<td>" . $_POST['dcbs'][$x] . "</td>
								<td>" . $_POST['dtcuentas'][$x] . "</td>
								<td style='text-align:center;'><img src='imagenes/del.png' style='cursor:pointer' onclick='eliminar($x)'></td>
							</tr>";
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
				}
				?>
			</table>
		</div>
		<?php
		if ($_POST['oculto'] == '2') {
			//ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST['fecha'],$fecha);
			preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
			$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
			//************** modificacion del presupuesto **************
			for ($x = 0; $x < count((array) $_POST['dcuentas']); $x++) {
				$sqlr = "insert into tesobancosctas (cuenta,tercero,ncuentaban,tipo,estado) values('" . $_POST['dcuentas'][$x] . "','$_POST[tercero]','" . $_POST['dcbs'][$x] . "','" . $_POST['dtcuentas'][$x] . "','S')";
				if (!mysqli_query($linkbd, $sqlr)) {
					echo "
							<script>
								despliegamodalm('visible','2','Manejador de Errores de la Clase BD No se pudo ejecutar la petici�n');
								document.getElementById('valfocus').value='2';
							</script>";
				} else {
					echo "
							<table class='inicio'><tr><td class='saludo1'><center>Se ha almacenado la Cuenta con Exito</center></td></tr></table>
							<script>
									document.form2.tercero.value='';
								document.form2.ntercero.value='';
							</script>";
					echo "<script>funcionmensaje();</script>";
				}
			}
		}
		?>
	</form>
	</div>
	</div>
</body>

</html>
<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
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
<html lang="es">

<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 - Tesoreria</title>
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

		function buscactac(e) {
			if (document.form2.cuentac.value != "") {
				document.form2.bcc.value = '1';
				document.form2.submit();
			}
		}

		function buscactap(e) {
			if (document.form2.cuentap.value != "") {
				document.form2.bcp.value = '1';
				document.form2.submit();
			}
		}

		function validar() {
			document.form2.submit();
		}

		function agregardetalle() {
			if (document.form2.valor.value != "" && document.form2.cuenta.value != "") {
				document.form2.agregadet.value = 1;
				//			document.form2.chacuerdo.vavlue=2;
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

		function guardar() {
			if (document.form2.nombre.value != '' && document.form2.tipo.value != '' && document.form2.codigo.value != '') {
				despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
			} else {
				despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
				document.form2.codigo.focus();
				document.form2.codigo.select();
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
					vvend = document.getElementById('elimina');
					vvend.value = variable;
					document.form2.submit();
					break;
			}
		}

		function funcionmensaje() {
			document.location.href = "teso-editaretenciones.php?id=" + document.getElementById('codigo').value;
		}
	</script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='teso-retenciones.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='teso-buscaretenciones.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
		$_POST['tipo'] = 'S';
		$_POST['valoradicion'] = 0;
		$_POST['valorreduccion'] = 0;
		$_POST['valortraslados'] = 0;
		$_POST['valor'] = 0;
		$sqlr = "select  MAX(RIGHT(codigo,2)) from tesoretenciones  order by codigo Desc";
		$res = mysqli_query($linkbd, $sqlr);
		$row = ($res ? mysqli_fetch_row($res) : null);
		$_POST['codigo'] = $row[0] + 1;
		if (strlen($_POST['codigo']) == 1) {
			$_POST['codigo'] = '0' . $_POST['codigo'];
		}
	}
	?>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<form name="form2" method="post" action="">
		<?php //**** busca cuentas
		if ($_POST['bcp'] != '') {
			$nresul = buscacuentapres($_POST['cuentap'], 1);
			if ($nresul != '') {
				$_POST['ncuentap'] = $nresul;
			} else {
				$_POST['ncuentap'] = "";
			}
		}
		if ($_POST['bc'] != '') {
			$nresul = buscacuenta($_POST['cuenta'], 1);
			if ($nresul != '') {
				$_POST['ncuenta'] = $nresul;
			} else {
				$_POST['ncuenta'] = "";
			}
		}
		if ($_POST['bcc'] != '') {
			$nresul = buscacuenta($_POST['cuentac']);
			if ($nresul != '') {
				$_POST['ncuentac'] = $nresul;
			} else {
				$_POST['ncuentac'] = "";
			}
		}
		?>
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="14">Retenciones Pagos</td>
				<td width="110" class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td width="70" class="saludo1">Codigo:</td>
				<td width="63"><input name="codigo" id="codigo" type="text" value="<?php echo $_POST['codigo'] ?>" maxlength="2" size="2" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)"> </td>
				<td width="132" class="saludo1">Nombre : </td>
				<td colspan="7"><input name="nombre" type="text" value="<?php echo $_POST['nombre'] ?>" size="60" onKeyUp="return tabular(event,this)"> </td>
				<td width="114" class="saludo1">Valor Retencion </td>
				<td width="215"><input name="retencion" type="text" id="retencion" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['retencion'] ?>" size="4" maxlength="3">%</td>
			</tr>
			<tr>
				<td width="52" class="saludo1">Tipo:</td>
				<td><select name="tipo" id="tipo" onChange="validar()">
						<option value="S" <?php if ($_POST['tipo'] == 'S') echo "SELECTED" ?>>Simple</option>
						<option value="C" <?php if ($_POST['tipo'] == 'C') echo "SELECTED" ?>>Compuesto</option>
					</select>
					<input name="oculto" id="oculto" type="hidden" value="1">
				</td>
				<td width="73" class="saludo1">Terceros:</td>
				<td>
					<?php
					if ($_POST['terceros'] == '1') {
						$chk = 'checked';
					} else {
						$chk = '';
					}
					?>
					<input name="terceros" type="checkbox" value="1" <?php echo $chk ?>>
				</td>
				<td width="73" class="saludo1">IVA:</td>
				<td>
					<?php
					if ($_POST['iva'] == '1') {
						$chk2 = 'checked';
					} else {
						$chk = '';
					}
					?>
					<input name="iva" type="checkbox" value="1" <?php echo $chk2 ?>>
				</td>
				<td class="saludo1" style="width:2.5cm">Nomina:</td>
				<td>
					<?php
					if ($_POST['nomina'] == '1') {
						$chk3 = 'checked';
					} else {
						$chk3 = '';
					}
					?>
					<input type="checkbox" name="nomina" value="1" <?php echo $chk3 ?>>
				</td>
				<td class="saludo1">Retencion</td>
				<td>
					<select name="tiporet" id="tiporet" onChange="validar()">
						<option value="">Seleccione...</option>
						<option value="N" <?php if ($_POST['tiporet'] == 'N') echo "SELECTED" ?>>Nacional</option>
						<option value="D" <?php if ($_POST['tiporet'] == 'D') echo "SELECTED" ?>>Departamental</option>
						<option value="M" <?php if ($_POST['tiporet'] == 'M') echo "SELECTED" ?>>Municipal</option>
					</select>
				</td>
			</tr>
		</table>
		<?php
		if ($_POST['tipo'] == 'S') //***** SIMPLE
		{
		?>
			<table class="inicio">
				<tr>
					<td colspan="4" class="titulos">Detalle Retencion Pago</td>
				</tr>
				<tr>
					<td style="width:10%;" class="saludo1">Cuenta Contable Causacion:</td>
					<td colspan="2" style="width:8%;" valign="middle">
						<input type="text" id="cuentac" name="cuentac" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="buscactac(event)" value="<?php echo $_POST['cuentac'] ?>" onClick="document.getElementById('cuentac').focus();document.getElementById('cuentac').select();">
						<input type="hidden" value="" name="bcc"><a href="#" onClick="mypop=window.open('cuentasgral-ventana.php?vigencia=<?php echo $_SESSION['vigencia'] ?>&objeto=cuentac&nobjeto=ncuentac','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=700px,height=500px');mypop.focus();">
							<img src="imagenes/buscarep.png"></a>
					</td>
					<td style="width:50%;">
						<input id="ncuentac" style="width:50%;" name="ncuentac" type="text" value="<?php echo $_POST['ncuentac'] ?>" readonly>
					</td>
				</tr>
				<tr>
					<td style="width:10%;" class="saludo1">Cuenta Contable: </td>
					<td colspan="2" style="width:8%;" valign="middle">
						<input type="text" id="cuenta" name="cuenta" onKeyPress="javascript:return solonumeros(event)"
							onKeyUp="return tabular(event,this)" onBlur="buscacta(event)" value="<?php echo $_POST['cuenta'] ?>" onClick="document.getElementById('cuenta').focus();document.getElementById('cuenta').select();">
						<input type="hidden" value="" name="bc">
						<a href="#" onClick="mypop=window.open('cuentas-ventana.php','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=700px,height=500px');mypop.focus();">
							<img src="imagenes/buscarep.png" align="absmiddle" border="0"></a>
					</td>
					<td style="width:50%;">
						<input name="ncuenta" type="text" style="width:50%;" value="<?php echo $_POST['ncuenta'] ?>" readonly>
					</td>
				</tr>
				<tr>
					<td style="width:10%;" class="saludo1">Cuenta presupuestal: </td>
					<td colspan="2" style="width:8%;" valign="middle">
						<input type="text" id="cuentap" name="cuentap" onKeyPress="javascript:return solonumeros(event)"
							onKeyUp="return tabular(event,this)" onBlur="buscactap(event)" value="<?php echo $_POST['cuentap'] ?>" onClick="document.getElementById('cuentap').focus();document.getElementById('cuentap').select();">
						<input type="hidden" value="" name="bcp" id="bcp">
						<a href="#" onClick="mypop=window.open('scuentasppto-ventana.php?ti=1','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=700px,height=500px');mypop.focus();"><img src="imagenes/buscarep.png"></a>
					</td>
					<td colspan="2" style="width:50%;" valign="middle">
						<input name="ncuentap" style="width:50%;" type="text" value="<?php echo $_POST['ncuentap'] ?>" readonly>
					</td>
				</tr>
			</table>
		<?php
		}
		if ($_POST['tipo'] == 'C') //**** COMPUESTO
		{
		?>
			<table class="inicio">
				<tr>
					<td colspan="4" class="titulos">Agregar Detalle Retencion Pago</td>
				</tr>
				<tr>
					<td width="13%" class="saludo1">Cuenta Contable Causacion:</td>
					<td colspan="2" valign="middle"><input type="text" id="cuentac" name="cuentac" size="20" onKeyPress="javascript:return solonumeros(event)"
							onKeyUp="return tabular(event,this)" onBlur="buscactac(event)" value="<?php echo $_POST['cuentac'] ?>" onClick="document.getElementById('cuentac').focus();document.getElementById('cuentac').select();"><input type="hidden" value="" name="bcc"><a href="#" onClick="mypop=window.open('cuentasgral-ventana.php?vigencia=<?php echo $_SESSION['vigencia'] ?>&objeto=cuentac&nobjeto=ncuentac','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=700px,height=500px');mypop.focus();"><img src="imagenes/buscarep.png"></a> </td>
					<td width="69%"><input id="ncuentac" name="ncuentac" type="text" value="<?php echo $_POST['ncuentac'] ?>" size="80" readonly></td>
				</tr>
				<tr>
					<td width="13%" class="saludo1">Cuenta Contable: </td>
					<td colspan="2" valign="middle"><input type="text" id="cuenta" name="cuenta" size="20" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="buscacta(event)" value="<?php echo $_POST['cuenta'] ?>" onClick="document.getElementById('cuenta').focus();document.getElementById('cuenta').select();"><input type="hidden" value="" name="bc"><a href="#" onClick="mypop=window.open('cuentas-ventana.php','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=700px,height=500px');mypop.focus();"><img src="imagenes/buscarep.png"></a></td>
					<td width="69%"><input name="ncuenta" type="text" value="<?php echo $_POST['ncuenta'] ?>" size="80" readonly></td>
				</tr>
				<tr>
					<td class="saludo1">Cuenta presupuestal: </td>
					<td colspan="2" valign="middle"><input type="text" id="cuentap" name="cuentap" size="20" onKeyPress="javascript:return solonumeros(event)"
							onKeyUp="return tabular(event,this)" onBlur="buscactap(event)" value="<?php echo $_POST['cuentap'] ?>" onClick="document.getElementById('cuentap').focus();document.getElementById('cuentap').select();"><input type="hidden" value="" name="bcp" id="bcp"><a href="#" onClick="mypop=window.open('scuentasppto-ventana.php?ti=1','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=700px,height=500px');mypop.focus();"><img src="imagenes/buscarep.png"></a></td>
					<td colspan="2" valign="middle"><input name="ncuentap" type="text" value="<?php echo $_POST['ncuentap'] ?>" size="80" readonly></td>
				</tr>
				<tr>
					<td class="saludo1">Division Retencion:</td>
					<td><input id="valor" name="valor" type="text" value="<?php echo $_POST['valor'] ?>" onKeyUp="return tabular(event,this)" size="5" onKeyPress="javascript:return solonumeros(event)"> % <input type="button" name="agregar" id="agregar" value="   Agregar   " onClick="agregardetalle()"><input type="hidden" value="0" name="agregadet"></td>
				</tr>
			</table>
			<?php
			//**** busca cuenta
			if ($_POST['bc'] != '') {
				$nresul = buscacuenta($_POST['cuenta']);
				if ($nresul != '') {
					$_POST['ncuenta'] = $nresul;
					echo "
								<script>
									document.getElementById('cuentap').focus();
									document.getElementById('cuentap').select();
									document.getElementById('bc').value='';
								</script>";
				} else {
					$_POST['ncuenta'] = "";
					echo "
									<script>
										alert('Cuenta Incorrecta');
										document.form2.cuenta.focus();
									</script>";
				}
			}
			if ($_POST['bcc'] != '') {
				$nresul = buscacuenta($_POST['cuentac']);
				if ($nresul != '') {
					$_POST['ncuentac'] = $nresul;
					echo "
								<script>
									document.getElementById('cuenta').focus();
									document.getElementById('cuenta').select();
									document.getElementById('bcc').value='';
								</script>";
				} else {
					$_POST['ncuentac'] = "";
					echo "
								<script>
									alert('Cuenta Incorrecta');
									document.form2.cuentac.focus();
								</script>";
				}
			}
			//**** busca cuenta
			if ($_POST['bcp'] != '') {
				$nresul = buscacuentapres($_POST['cuentap'], 1);
				if ($nresul != '') {
					$_POST['ncuentap'] = $nresul;
					echo "
								<script>
									document.getElementById('codigo').focus();
									document.getElementById('codigo').select();
									document.getElementById('bcp').value='';
								</script>";
				} else {
					$_POST['ncuentap'] = "";
					echo "
								<script>
									alert('Cuenta Incorrecta');
									document.form2.cuentap.focus();
									document.form2.cuentap.select();
								</script>";
				}
			}
			?>
			<table class="inicio">
				<tr>
					<td class="titulos" colspan="8">Detalle Retencion Pago</td>
				</tr>
				<tr>
					<td class="titulos2">Cta Contable Causacion</td>
					<td class="titulos2">Nombre Cta</td>
					<td class="titulos2">Cta Contable Ingreso</td>
					<td class="titulos2">Nombre Cta</td>
					<td class="titulos2">Cta Pres</td>
					<td class="titulos2">Nombre Cta Pres</td>
					<td class="titulos2">%</td>
					<td class="titulos2"><img src="imagenes/del.png"><input type='hidden' name='elimina' id='elimina'></td>
				</tr>
				<?php
				if ($_POST['elimina'] != '') {
					$posi = $_POST['elimina'];
					unset($_POST['tcuentas'][$posi]);
					unset($_POST['dcuentas'][$posi]);
					unset($_POST['dncuentas'][$posi]);
					unset($_POST['dcuentasc'][$posi]);
					unset($_POST['dncuentasc'][$posi]);
					unset($_POST['dcuentasp'][$posi]);
					unset($_POST['dncuentasp'][$posi]);
					unset($_POST['dccs'][$posi]);
					unset($_POST['dcreditos'][$posi]);
					unset($_POST['ddebitos'][$posi]);
					$_POST['tcuentas'] = is_array($_POST['tcuentas']) ? array_values($_POST['tcuentas']) : null;
					$_POST['dcuentas'] = is_array($_POST['dcuentas']) ? array_values($_POST['dcuentas']) : null;
					$_POST['dncuentas'] = is_array($_POST['dncuentas']) ? array_values($_POST['dncuentas']) : null;
					$_POST['dcuentasc'] = is_array($_POST['dcuentasc']) ? array_values($_POST['dcuentasc']) : null;
					$_POST['dncuentasc'] = is_array($_POST['dncuentasc']) ? array_values($_POST['dncuentasc']) : null;
					$_POST['dcuentasp'] = is_array($_POST['dcuentasp']) ? array_values($_POST['dcuentasp']) : null;
					$_POST['dncuentasp'] = is_array($_POST['dncuentasp']) ? array_values($_POST['dncuentasp']) : null;
					$_POST['dccs'] = is_array($_POST['dccs']) ? array_values($_POST['dccs']) : null;
					$_POST['dcreditos'] = is_array($_POST['dcreditos']) ? array_values($_POST['dcreditos']) : null;
					$_POST['ddebitos'] = is_array($_POST['ddebitos']) ? array_values($_POST['ddebitos']) : null;
				}
				if ($_POST['agregadet'] == '1') {
					$cuentacred = 0;
					$cuentadeb = 0;
					$diferencia = 0;
					$_POST['tcuentas'][] = 'N';
					$_POST['dcuentas'][] = $_POST['cuenta'];
					$_POST['dncuentas'][] = $_POST['ncuenta'];
					$_POST['dcuentasc'][] = $_POST['cuentac'];
					$_POST['dncuentasc'][] = $_POST['ncuentac'];
					$_POST['dcuentasp'][] = $_POST['cuentap'];
					$_POST['dncuentasp'][] = $_POST['ncuentap'];
					$_POST['dvalores'][] = $_POST['valor'];
					$_POST['agregadet'] = 0;
					echo "
								<script>
									document.form2.cuentac.select();
									document.form2.cuentac.value='';
									document.form2.cuenta.value='';
									document.form2.cuentap.value='';
									document.form2.ncuenta.value='';
									document.form2.ncuentac.value='';
									document.form2.ncuentac.value='';
									document.form2.ncuentap.value='';
									document.form2.valor.value='';
								</script>";
				}
				for ($x = 0; $x < count((array) $_POST['dcuentas']); $x++) {
					echo "
								<tr>
									<td class='saludo2'><input name='dcuentasc[]' value='" . $_POST['dcuentasc'][$x] . "' type='text' size='8' readonly></td>
									<td class='saludo2'><input name='dncuentasc[]' value='" . $_POST['dncuentasc'][$x] . "' type='text' size='40' readonly></td>
									<td class='saludo2'><input name='tcuentas[]' value='" . $_POST['tcuentas'][$x] . "' type='hidden'><input name='dcuentas[]' value='" . $_POST['dcuentas'][$x] . "' type='text' size='8' readonly></td>
									<td class='saludo2'><input name='dncuentas[]' value='" . $_POST['dncuentas'][$x] . "' type='text' size='40' readonly></td>
									<td class='saludo2'><input name='dcuentasp[]' value='" . $_POST['dcuentasp'][$x] . "' type='text' size='30' onDblClick='llamarventanadeb(this,$x)' readonly></td>
									<td class='saludo2'><input name='dncuentasp[]' value='" . $_POST['dncuentasp'][$x] . "' type='text' size='50' onDblClick='llamarventanacred(this,$x)' readonly></td>
									<td class='saludo2'><input name='dvalores[]' value='" . $_POST['dvalores'][$x] . "' type='text' size='4' onDblClick='llamarventanadeb(this,$x)' readonly></td>
									<td class='saludo2'><a href='#' onclick='eliminar($x)'><img src='imagenes/del.png'></a></td>
								</tr>";
				}
				?>
				<tr></tr>
			</table>
		<?php
		}
		?>
	</form>
	<?php
	$oculto = $_POST['oculto'];
	if ($_POST['oculto'] == '2') {
		$suma = 0;
		for ($x = 0; $x < count((array) $_POST['dcuentas']); $x++) {
			$suma = $suma + $_POST['dvalores'][$x];
		}
		if ($suma == '0' or $suma == '100') {
			if ($_POST['nombre'] != "") {
				$nr = "1";
				$sqlr = "INSERT INTO tesoretenciones(codigo,nombre,tipo,estado,retencion,terceros,iva,destino,nomina)VALUES ('$_POST[codigo]','" . mb_convert_encoding($_POST['nombre'], 'ISO-8859-1') . "','$_POST[tipo]' ,'S', '$_POST[retencion]','$_POST[terceros]','$_POST[iva]','$_POST[tiporet]','$_POST[nomina]')";
				//echo "sqlr:".$sqlr;
				if (!mysqli_query($linkbd, $sqlr)) {
					echo "
							<script>
								despliegamodalm('visible','2','Manejador de Errores de la Clase BD No se pudo ejecutar la petición');
								document.getElementById('valfocus').value='2';
							</script>";
				} else {
					echo "<table><tr><td class='saludo1'><center>Se ha almacenado el Ingreso con Exito  <img src='imagenes/confirm.png'></center></td></tr></table>";
					$idin = mysqli_insert_id($linkbd);
					//**** simple
					if ($_POST['tipo'] == 'S') {
						$sqlr = "INSERT INTO tesoretenciones_det (codigo,cuenta,cuentapres,porcentaje,estado,cuentac,vigencia)VALUES ('$idin', '$_POST[cuenta]','$_POST[cuentap]','100','S','$_POST[cuentac]', $vigusu)";
						if (!mysqli_query($linkbd, $sqlr)) {
							echo "
									<script>
										despliegamodalm('visible','2','Manejador de Errores de la Clase BD No se pudo ejecutar la petici�n');
										document.getElementById('valfocus').value='2';
									</script>";
						} else {
							echo "<script>despliegamodalm('visible','1','Se ha almacenado el Detalle del Ingreso con Exito');</script>";
						}
					}
					//****COMPUESTO	
					if ($_POST['tipo'] == 'C') {
						for ($x = 0; $x < count((array) $_POST['dcuentas']); $x++) {
							$sqlr = "INSERT INTO tesoretenciones_det (codigo,cuenta,cuentapres,porcentaje,estado,cuentac, vigencia) VALUES ('$idin', '" . $_POST['dcuentas'][$x] . "','" . $_POST['dcuentasp'][$x] . "','" . $_POST['dvalores'][$x] . "','S','" . $_POST['dcuentasc'][$x] . "', $vigusu)";
							if (!mysqli_query($linkbd, $sqlr)) {
								echo "
										<script>
											despliegamodalm('visible','2','Manejador de Errores de la Clase BD No se pudo ejecutar la petición');
											document.getElementById('valfocus').value='2';
										</script>
										Ocurrió el siguiente problema:<br>
										<pre>
										</pre></center></td></tr></table>";
							} else {
								echo "<script>despliegamodalm('visible','1','Se ha almacenado el Detalle del Ingreso con Exito');</script>";
							}
						} //***** fin del for	
					}
				}
			} else {
				echo "<table class='inicio'><tr><td class='saludo1'><center>Falta informacion para Crear el Centro Costo</center></td></tr></table>";
			}
		} else {
			echo "
					<script>
						alert('No cumple con la división de la retención)';
					</script>";
		}
	}
	?>
	</div>
	</div>
</body>

</html>
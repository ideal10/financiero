<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";
require "conversor.php";
require "validaciones.inc";

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

if (session_status() === PHP_SESSION_NONE) { session_start(); }
date_default_timezone_set("America/Bogota");

$scroll = $_GET['scrtop'];
$totreg = $_GET['totreg'];
$idcta = $_GET['idcta'];
$altura = $_GET['altura'];
$filtro = "'" . $_GET['filtro'] . "'";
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
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script>
		function guardar() {
			if (document.form2.numero.value != '' && document.form2.nombre.value != '') {
				despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1')
			} else {
				despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
				document.form2.numero.focus();
				document.form2.numero.select();
			}
		}

		function clasifica(formulario) {
			//document.form2.action="presu-recursos.php";
			document.form2.submit();
		}

		function agregardetalle() {
			if (document.getElementById('fecha1').value != '') {
				if (document.form2.cuenta.value != "" && document.form2.cc.value != "") {
					document.form2.agregadet.value = 1;
					document.form2.oculto.value = 9;
					document.form2.submit();
				} else {
					despliegamodalm('visible', '2', 'Falta informacion para poder Agregar');
				}
			} else {
				despliegamodalm('visible', '2', 'Falta digitar la Fecha');
			}
		}

		function eliminar(variable) {
			document.form2.elimina.value = variable;
			document.getElementById('elimina').value = variable;
			despliegamodalm('visible', '4', 'Esta Seguro de Eliminar', '2');
		}

		function buscacta(e) {
			if (document.form2.cuenta.value != "") {
				document.form2.bc.value = '1';
				document.getElementById('oculto').value = '9';
				document.form2.submit();
			}
		}

		function buscacc(e) {
			if (document.form2.cc.value != "") {
				document.form2.bcc.value = '1';
				document.form2.submit();
			}
		}

		function adelante(scrtop, numpag, limreg, filtro, next) {
			var maximo = document.getElementById('maximo').value;
			var actual = document.getElementById('numero').value;
			if (parseFloat(maximo) > parseFloat(actual)) {
				document.getElementById('oculto').value = '1';
				document.getElementById('numero').value = next;
				var idcta = document.getElementById('numero').value;
				document.form2.action = "teso-editaconceretencionsgr.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
				document.form2.submit();
			}
		}

		function atrasc(scrtop, numpag, limreg, filtro, prev) {
			var minimo = document.getElementById('minimo').value;
			var actual = document.getElementById('numero').value;
			if (parseFloat(minimo) < parseFloat(actual)) {
				document.getElementById('oculto').value = '1';
				document.getElementById('numero').value = prev;
				var idcta = document.getElementById('numero').value;
				document.form2.action = "teso-editaconceretencionsgr.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
				document.form2.submit();
			}
		}

		function iratras(scrtop, numpag, limreg, filtro) {
			var idcta = document.getElementById('numero').value;
			location.href = "teso-buscaconceretencionsgr.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
		}

		function validar3(formulario) {
			document.form2.action = "teso-buscaconceretencionsgr.php";
			document.form2.submit();
		}

		function despliegamodal2(_valor, v) {
			if (document.form2.fecha1.value != '') {
				document.getElementById("bgventanamodal2").style.visibility = _valor;
				if (_valor == "hidden") {
					document.getElementById('ventana2').src = "";
					document.form2.submit();
				} else {
					if (v == 1) {
						document.getElementById('ventana2').src = "cuentasin-ventana1.php?fecha=" + document.form2.fecha1.value;
					} else if (v == 2) {
						document.getElementById('ventana2').src = "cuentas-ventana2.php?fecha=" + document.form2.fecha1.value;
					} else if (v == 3) {
						document.getElementById('ventana2').src = "cuentas-ventana3.php?fecha=" + document.form2.fecha1.value;
					} else if (v == 4) {
						document.getElementById('ventana2').src = "cuentas-ventana4.php?fecha=" + document.form2.fecha1.value;
					}
				}
			} else {
				alert("Falta digitar la fehca");
			}
		}

		function validar2() {
			//   alert("Balance Descuadrado");
			document.form2.oculto.value = 2;
			document.form2.action = "presu-editaconcecontablesanticipo.php";
			document.form2.submit();
		}

		function validar() {
			document.form2.oculto.value = 9;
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

		function funcionmensaje() {
			//document.location.href = "hum-liquidarnominamirar.php?idnomi="+document.form2.idcomp.value;
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.form2.oculto.value = 2;
					document.form2.submit();
					break;
				case "2":
					document.form2.oculto.value = 3;
					document.form2.submit();
					break;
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
	<?php
	$numpag = $_GET['numpag'];
	$limreg = $_GET['limreg'];
	$scrtop = 26 * (int) $totreg;
	?>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="location.href='teso-conceretencionsgr.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="location.href='teso-buscaconceretencionsgr.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="iratras(<?php echo "$scrtop,$numpag,$limreg,$filtro"; ?>)" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
	if ($_GET['is'] != "") {
		echo "<script>document.getElementById('codrec').value=$_GET[is];</script>";
	}
	$sqlr = "select MIN(CONVERT(codigo, SIGNED INTEGER)), MAX(CONVERT(codigo, SIGNED INTEGER)) from conceptoscontables where modulo='4' and tipo='SR' ORDER BY CONVERT(codigo, SIGNED INTEGER)";
	$res = mysqli_query($linkbd, $sqlr);
	$r = ($res ? mysqli_fetch_row($res) : null);
	$_POST['minimo'] = $r[0];
	$_POST['maximo'] = $r[1];
	if ($_POST['oculto'] == "") {
		if ($_POST['codrec'] != "" || $_GET['is'] != "") {
			if ($_POST['codrec'] != "") {
				$sqlr = "select *from conceptoscontables where codigo='$_POST[codrec]' and modulo='4' and tipo='RI'";
			} else {
				$sqlr = "select *from conceptoscontables where codigo ='$_GET[is]' and modulo='4' and tipo='SR'";
			}
		} else {
			$sqlr = "select * from  conceptoscontables where modulo='4' and tipo='SR' ORDER BY CONVERT(codigo, SIGNED INTEGER) DESC";
		}
		$res = mysqli_query($linkbd, $sqlr);
		$row = ($res ? mysqli_fetch_assoc($res) : null);
		$_POST['numero'] = $row["codigo"];
	}
	if (($_POST['oculto'] != "2") && ($_POST['oculto'] != "9")) {
		$sqlr = "select *from conceptoscontables where conceptoscontables.codigo=$_POST[numero] and conceptoscontables.tipo='SR'  and conceptoscontables.modulo='4'";
		$res = mysqli_query($linkbd, $sqlr);
		while ($row = ($res ? mysqli_fetch_assoc($res) : null)) {
			$_POST['nombre'] = $row["nombre"];
			$_POST['numero'] = $row["codigo"];
		}
	}
	if (($_POST['oculto'] != "2") && ($_POST['oculto'] != "9")) {
		unset($_POST['dcuentas']);
		unset($_POST['dncuentas']);
		unset($_POST['dccs']);
		unset($_POST['dcreditos']);
		unset($_POST['ddebitos']);
		unset($_POST['fecha']);
		unset($_POST['fecha1']);
		unset($_POST['cuenta']);
		unset($_POST['ncuenta']);
		$sqlr = "select *from conceptoscontables, conceptoscontables_det  where conceptoscontables.codigo=conceptoscontables_det.codigo and conceptoscontables.codigo=$_POST[numero] and conceptoscontables.tipo='SR' and conceptoscontables_det.tipo='SR' and conceptoscontables.modulo='4' and conceptoscontables_det.modulo='4' and conceptoscontables_det.cuenta!='' order by conceptoscontables_det.fechainicial desc";
		$res = mysqli_query($linkbd, $sqlr);
		//echo $sqlr;
		$cont = 0;
		while ($row = ($res ? mysqli_fetch_assoc($res) : null)) {
			$_POST['dcuentas'][$cont] = $row["cuenta"];
			$_POST['dccs'][$cont] = $row["cc"];
			$_POST['dncuentas'][$cont] = buscacuenta($row["cuenta"]);
			$_POST['ddebitos'][$cont] = $row["debito"];
			$_POST['dcreditos'][$cont] = $row["credito"];
			$_POST['fecha'][$cont] = date('d/m/Y', strtotime($row["fechainicial"]));
			$cont = $cont + 1;
		}
	}
	//NEXT
	$sqln = "select *from conceptoscontables WHERE codigo > '$_POST[numero]' and modulo='4' and tipo='SR' ORDER BY codigo ASC LIMIT 1";
	$resn = mysqli_query($linkbd, $sqln);
	$row = ($resn ? mysqli_fetch_row($resn) : null);
	$next = "'" . $row[0] . "'";
	//PREV
	$sqlp = "select *from conceptoscontables WHERE codigo < '$_POST[numero]' and modulo='4' and tipo='SR' ORDER BY codigo DESC LIMIT 1";
	$resp = mysqli_query($linkbd, $sqlp);
	$row = ($resp ? mysqli_fetch_row($resp) : null);
	$prev = "'" . $row[0] . "'";
	?>
	<form name="form2" method="post" action="">
		<?php
		if ($_POST['bc'] == '1') //**** busca cuenta
		{
			$nresul = buscacuenta($_POST['cuenta']);
			if ($nresul != '') {
				$_POST['ncuenta'] = $nresul;
			} else {
				$_POST['ncuenta'] = "";
			}
		}
		if ($_POST['bcc'] == '1') //**** busca centro costo
		{
			$nresul = buscacentro($_POST['cc']);
			if ($nresul != '') {
				$_POST['ncc'] = $nresul;
			} else {
				$_POST['ncc'] = "";
			}
		}
		?>
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="8">.: Editar Concepto Contable Retencion Ingresos</td>
				<td class="cerrar" style="width:7%;"><a onClick="location.href='teso-principal.php'">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td width="119" class="saludo1">Codigo:</td>
				<td style="width:15%"><img src="imagenes/back.png" title="Anterior" class="icobut" onClick="atrasc(<?php echo "$scrtop,$numpag,$limreg,$filtro,$prev"; ?>)" />&nbsp;<input type="text" id="numero" name="numero" style="width:50%;height:30px;" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['numero'] ?>" onClick="document.getElementById('numero').focus();document.getElementById('numero').select();" readonly />&nbsp;<img src="imagenes/next.png" title="siguiente" onClick="adelante(<?php echo "$scrtop,$numpag,$limreg,$filtro,$next"; ?>)" class="icobut"></td>
				<input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo" id="maximo">
				<input type="hidden" value="<?php echo $_POST['minimo'] ?>" name="minimo" id="minimo">
				<input type="hidden" value="<?php echo $_POST['codrec'] ?>" name="codrec" id="codrec">
				<input type="hidden" value="<?php echo $_POST['defecto'] ?>" name="defecto" id="defecto">
				<td width="119" class="saludo1">Nombre:</td>
				<td style="width:40%"><input type="text" id="nombre" name="nombre" style="width:100%;height:30px;"
						onKeyUp="return tabular(event,this)" value="<?php echo $_POST['nombre'] ?>" onClick="document.getElementById('acuerdo').focus();document.getElementById('acuerdo').select();"></td>
				<td class="saludo1">Tipo:</td>
				<td><input name="tipo" value="Anticipo" style="width:100%;height:30px;" type="text"></td>
				<input type="hidden" name="tipoc" value="SR" />
				<input type="hidden" name="ban" value="1">
			</tr>
		</table>
		<table class="inicio">
			<tr>
				<td colspan="7" class="titulos2">Crear Detalle Concepto</td>
			</tr>
			<tr>
				<td class="saludo1" style="width:10%;">Fecha Inicial:</td>
				<td style="width:10%;"><input name="fecha1" id="fecha1" type="text" title="DD/MM/YYYY" style="width:75%;height:30px;" value="<?php echo $_POST['fecha1']; ?>" onKeyUp="return tabular(event,this) " onchange="" onKeyDown="mascara(this,'/',patron,true)" maxlength="10" tabindex="2" />&nbsp;<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fecha1');" title="Calendario" class="icobut" /></td>
				<td class="saludo1" style="width:8%">Cuenta: </td>
				<td style="width:15%"><input name="cuenta" id="cuenta" type="text" value="<?php echo $_POST['cuenta'] ?>" onKeyUp="return tabular(event,this) " style="width:75%;height:30px;" onBlur="buscacta(event)"><input type="hidden" value="" name="bc" id="bc"><input name="cuenta_" type="hidden" value="<?php echo $_POST['cuenta_'] ?>">&nbsp;<img src="imagenes/find02.png" style="width:20px;" onClick="despliegamodal2('visible',1);" title="Buscar cuenta" class="icobut" /></td>
				<td colspan="2"><input type="text" name="ncuenta" value="<?php echo $_POST['ncuenta'] ?>" style="width:100%;height:30px;" readonly /></td>
				<td style="width:7%;"></td>
			</tr>
			<tr>
				<td class="saludo1">Tipo:</td>
				<td>
					<select name="debcred" style="width:90%;height:30px;">
						<option value="2" <?php if ($_POST['debcred'] == '2') echo "SELECTED"; ?>>Credito</option>
					</select>
				</td>
				<td class="saludo1">CC:</td>
				<td colspan="2" style="width:20%;">
					<select name="cc" style="width:99%;height:30px;" onChange="validar()" onKeyUp="return tabular(event,this)">
						<?php
						$sqlr = "select *from centrocosto where estado='S'";
						$res = mysqli_query($linkbd, $sqlr);
						while ($row = ($res ? mysqli_fetch_row($res) : null)) {
							if ($row[0] == $_POST['cc']) {
								echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>
				<td><em class="botonflecha" onClick="agregardetalle();">Agregar</em></td>
				<input type="hidden" value="0" name="agregadet">
				<?php
				if ($_POST['bc'] == '1') {
					$nresul = buscacuenta($_POST['cuenta']);
					if ($nresul != '') {
						$_POST['ncuenta'] = $nresul;
						echo "<script> document.getElementById('debcred').focus();</script>";
					} else {
						$_POST['ncuenta'] = "";
						echo " <script>despliegamodalm('visible','2','Cuenta Incorrecta');document.form2.cuenta.focus();</script>";
					}
				}
				if ($_POST['bcc'] == '1') //*** centro  costo
				{
					$nresul = buscacentro($_POST['cc']);
					if ($nresul != '') {
						$_POST['ncc'] = $nresul;
						echo "
									<script>
										document.getElementById('cuenta').focus();
										document.getElementById('cuenta').select();
									</script>";
					} else {
						$_POST['ncc'] = "";
						echo "
								<script>
									despliegamodalm('visible','2','Centro de Costos Incorrecto');
									document.form2.cc.focus();
								</script>";
					}
				}
				?>
				<input type="hidden" name="oculto" id="oculto" value="0">
				</td>
			</tr>
		</table>
		<div class="subpantallac" style="height:51.8%; width:99.6%; overflow-x:hidden;">
			<table class="inicio">
				<tr>
					<td class="titulos" colspan="7">Detalle Concepto</td>
				</tr>
				<tr>
					<td class="titulos2">Fecha</td>
					<td class="titulos2">CC</td>
					<td class="titulos2">Cuenta</td>
					<td class="titulos2">Nombre Cuenta</td>
					<td class="titulos2">Debito</td>
					<td class="titulos2">Credito</td>
					<td class="titulos2"><img src="imagenes/del.png"><input type='hidden' name='elimina' id='elimina'></td>
				</tr>
				<?php
				if ($_POST['oculto'] == '3') {
					$posi = $_POST['elimina'];
					unset($_POST['dcuentas'][$posi]);
					unset($_POST['dncuentas'][$posi]);
					unset($_POST['dccs'][$posi]);
					unset($_POST['dcreditos'][$posi]);
					unset($_POST['ddebitos'][$posi]);
					unset($_POST['fecha'][$posi]);
					$_POST['dcuentas'] = is_array($_POST['dcuentas']) ? array_values($_POST['dcuentas']) : null;
					$_POST['dncuentas'] = is_array($_POST['dncuentas']) ? array_values($_POST['dncuentas']) : null;
					$_POST['dccs'] = is_array($_POST['dccs']) ? array_values($_POST['dccs']) : null;
					$_POST['fecha'] = is_array($_POST['fecha']) ? array_values($_POST['fecha']) : null;
					$_POST['dcreditos'] = is_array($_POST['dcreditos']) ? array_values($_POST['dcreditos']) : null;
					$_POST['ddebitos'] = is_array($_POST['ddebitos']) ? array_values($_POST['ddebitos']) : null;
				}
				if ($_POST['agregadet'] == '1') {
					$cuentacred = 0;
					$cuentadeb = 0;
					$diferencia = 0;
					$_POST['dcuentas'][] = $_POST['cuenta'];
					$_POST['dncuentas'][] = $_POST['ncuenta'];
					$_POST['dccs'][] = $_POST['cc'];
					$_POST['fecha'][] = $_POST['fecha1'];
					if ($_POST['debcred'] == 1) {
						$_POST['dcreditos'][] = 'N';
						$_POST['ddebitos'][] = "S";
					} else {
						$_POST['dcreditos'][] = 'S';
						$_POST['ddebitos'][] = "N";
					}
					$_POST['agregadet'] = 0;
					echo "<script>document.form2.cc.select();document.form2.cc.value='';</script>";
				}
				$iter = 'saludo1a';
				$iter2 = 'saludo2';
				for ($x = 0; $x < count((array) $_POST['dcuentas']); $x++) {
					echo "
								<input type='hidden' name='fecha[]' value='" . $_POST['fecha'][$x] . "'/>
								<input type='hidden' name='dccs[]' value='" . $_POST['dccs'][$x] . "'/>
								<input type='hidden' name='dcuentas[]' value='" . $_POST['dcuentas'][$x] . "'/>
								<input type='hidden' name='dncuentas[]' value='" . $_POST['dncuentas'][$x] . "'/>
								<input type='hidden' name='ddebitos[]' value='" . $_POST['ddebitos'][$x] . "'/>
								<input type='hidden' name='dcreditos[]' value='" . $_POST['dcreditos'][$x] . "'/>
								<tr class='$iter'>
									<td style='width:10%'>" . $_POST['fecha'][$x] . "</td>
									<td style='width:10%'>" . $_POST['dccs'][$x] . "</td>
									<td style='width:15%'>" . $_POST['dcuentas'][$x] . "</td>
									<td >" . $_POST['dncuentas'][$x] . "</td>
									<td style='width:10%'>" . $_POST['ddebitos'][$x] . "</td>
									<td style='width:10%'>" . $_POST['dcreditos'][$x] . "</td>
									<td class='icoop' style='width:3%;text-align:center;'><img src='imagenes/del.png' onclick='eliminar($x)'></td>
								</tr>";
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
				}
				?>
			</table>
		</div>
	</form>
	<?php
	if ($_POST['oculto'] == '2') {
		$sqlr = "delete from conceptoscontables_det where codigo='$_POST[numero]' and tipo='$_POST[tipoc]' and modulo ='4'";
		mysqli_query($linkbd, $sqlr);
		$sqlr = "delete from conceptoscontables where codigo='$_POST[numero]' and tipo='$_POST[tipoc]' and modulo ='4'";
		mysqli_query($linkbd, $sqlr);
		$sqlr = "insert into conceptoscontables (codigo,nombre,modulo,tipo) values ('$_POST[numero]','$_POST[nombre]',4,'$_POST[tipoc]')";
		if (!mysqli_query($linkbd, $sqlr)) {
			echo "<table class='inicio'><tr><td class='saludo1'><center>No Se ha Almacenado con Exito El Concepto Contable, Error: $sqlr </center></td></tr></table>";
		} else {
			echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha Almacenado con Exito El Concepto Contable</center></td></tr></table>";
		}
		for ($x = 0; $x < count((array) $_POST['dcuentas']); $x++) {
			preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'][$x], $fecha);
			$fechaf = "$fecha[3]-$fecha[2]-$fecha[1]";
			$sqlr = "insert into conceptoscontables_det (codigo,tipo,tipocuenta,cuenta,cc,debito,credito,estado,modulo,fechainicial) values ('$_POST[numero]','$_POST[tipoc]','N','" . $_POST['dcuentas'][$x] . "','" . $_POST['dccs'][$x] . "','" . $_POST['ddebitos'][$x] . "','" . $_POST['dcreditos'][$x] . "','S','4','$fechaf')";
			$res = mysqli_query($linkbd, $sqlr);
		}
	}
	?>
	<div id="bgventanamodal2">
		<div id="ventanamodal2">
			<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME>
		</div>
	</div>
	</div>
	</div>
</body>

</html>
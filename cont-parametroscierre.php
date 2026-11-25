<?php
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
	<title>IDEAL 10 SAS - Parametrización</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>

	<script>
		function guardar() {
			despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
		}

		function buscacuentas(e, _cuenta) {
			switch (_cuenta) {
				case "1":
					if (document.form2.cuentamiles.value != "") {
						document.form2.bcc.value = '1';;
					}
					break;
				case "2":
					if (document.form2.cuentautilidad.value != "") {
						document.form2.bcc.value = '2';
					}
					break;
				case "3":
					if (document.form2.cuentacierredef.value != "") {
						document.form2.bcc.value = '3';
					}
					break;
				case "4":
					if (document.form2.cuentacierre.value != "") {
						document.form2.bcc.value = '4';
					}
					break;
				case "5":
					if (document.form2.cuentaemipre.value != "") {
						document.form2.bcc.value = '5';
					}
					break;
				case "6":
					if (document.form2.cuentarecpre.value != "") {
						document.form2.bcc.value = '6';
					}
					break;
				case "7":
					if (document.form2.cuentaemibom.value != "") {
						document.form2.bcc.value = '7';
					}
					break;
				case "8":
					if (document.form2.cuentarecbom.value != "") {
						document.form2.bcc.value = '8';
					}
					break;
				case "9":
					if (document.form2.cuentaemiprerural.value != "") {
						document.form2.bcc.value = '9';
					}
					break;
				case "10":
					if (document.form2.cuentarecprerural.value != "") {
						document.form2.bcc.value = '10';
					}
					break;
				case "11":
					if (document.form2.cuentaExcedenteReversion.value != "") {
						document.form2.bcc.value = '11';
					}
					break;
				case "12":
					if (document.form2.cuentaDeficitReversion.value != "") {
						document.form2.bcc.value = '12';
					}
					break;
			}
			document.form2.submit();
		}

		function buscactacd(e) {
			if (document.form2.cuentac.value != "") {
				document.form2.bccd.value = '1';
				document.form2.submit();
			}
		}

		function despliegamodal2(_valor, _nomve) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				var opsession = document.getElementById('sessionopen').value;
				switch (_nomve) {
					case "1":
						var direcventana = "cuentasgral-ventana01.php?vigencia=" + opsession + "&objeto=cuentamiles&nobjeto=ncuentamiles";
						break;
					case "2":
						var direcventana = "cuentasgral-ventana01.php?vigencia=" + opsession + "&objeto=cuentautilidad&nobjeto=ncuentautilidad";
						break;
					case "3":
						var direcventana = "cuentasgral-ventana01.php?vigencia=" + opsession + "&objeto=cuentacierredef&nobjeto=ncuentacierredef";
						break;
					case "4":
						var direcventana = "cuentasgral-ventana01.php?vigencia=" + opsession + "&objeto=cuentacierre&nobjeto=ncuentacierre";
						break;
					case "5":
						var direcventana = "cuentasgral-ventana01.php?vigencia=" + opsession + "&objeto=cuentaemipre&nobjeto=ncuentaemipre";
						break;
					case "6":
						var direcventana = "cuentasgral-ventana01.php?vigencia=" + opsession + "&objeto=cuentarecpre&nobjeto=ncuentarecpre";
						break;
					case "7":
						var direcventana = "cuentasgral-ventana01.php?vigencia=" + opsession + "&objeto=cuentaemibom&nobjeto=ncuentaemibom";
						break;
					case "8":
						var direcventana = "cuentasgral-ventana01.php?vigencia=" + opsession + "&objeto=cuentarecbom&nobjeto=ncuentarecbom";
						break;
					case "9":
						var direcventana = "cuentasgral-ventana01.php?vigencia=" + opsession + "&objeto=cuentaemiprerural&nobjeto=ncuentaemiprerural";
						break;
					case "10":
						var direcventana = "cuentasgral-ventana01.php?vigencia=" + opsession + "&objeto=cuentarecprerural&nobjeto=ncuentarecprerural";
						break;
					case "11":
						var direcventana = "cuentasgral-ventana01.php?vigencia=" + opsession + "&objeto=cuentaExcedenteReversion&nobjeto=ncuentaExcedenteReversion";
						break;
					case "12":
						var direcventana = "cuentasgral-ventana01.php?vigencia=" + opsession + "&objeto=cuentaDeficitReversion&nobjeto=ncuentaDeficitReversion";
						break;
				}
				document.getElementById('ventana2').src = direcventana;
			}
		}

		function despliegamodalm(_valor, _tip, mensa, pregunta) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
				switch (document.getElementById('valfocus').value) {
					case "1":
						document.form2.cuentamiles.focus();
						document.form2.cuentamiles.select();
						break;
					case "2":
						document.form2.cuentautilidad.focus();
						document.form2.cuentautilidad.select();
						break;
					case "3":
						document.form2.cuentacierredef.focus();
						document.form2.cuentacierredef.select();
						break;
					case "4":
						document.form2.cuentacierre.focus();
						document.form2.cuentacierre.select();
						break;
					case "5":
						document.form2.cuentaemipre.focus();
						document.form2.cuentaemipre.select();
						break;
					case "6":
						document.form2.cuentarecpre.focus();
						document.form2.cuentarecpre.select();
						break;
					case "7":
						document.form2.cuentaemibom.focus();
						document.form2.cuentaemibom.select();
						break;
					case "8":
						document.form2.cuentarecbom.focus();
						document.form2.cuentarecbom.select();
						break;
					case "9":
						document.form2.cuentaemiprerural.focus();
						document.form2.cuentaemiprerural.select();
						break;
					case "10":
						document.form2.cuentarecprerural.focus();
						document.form2.cuentarecprerural.select();
						break;
					case "11":
						document.form2.cuentaExcedenteReversion.focus();
						document.form2.cuentaExcedenteReversion.select();
						break;
					case "12":
						document.form2.cuentaDeficitReversion.focus();
						document.form2.cuentaDeficitReversion.select();
						break;
				}
				document.getElementById('valfocus').value = '0';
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
					case "5":
						document.getElementById('ventanam').src = "ventana-mensaje5.php?titulos=" + mensa;
						break;
				}
			}
		}

		function funcionmensaje() {}

		function respuestaconsulta(estado, pregunta) {
			if (estado == "S") {
				switch (pregunta) {
					case "1":
						document.form2.oculto.value = "2";
						document.form2.submit();
						break;
				}
			} else {
				switch (pregunta) {
					case "1":
						break;
				}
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
			<button type="button" onClick="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Agenda</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z"></path>
				</svg>
			</button>
			<button type="button" onClick="<?php echo paginasnuevas("cont"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<?php
	if ($_POST['oculto'] == "") {
		$_POST['sessionopen'] = $_SESSION['vigencia'];
		$sqlr = "select valor_inicial from dominios where nombre_dominio='CUENTA_MILES'";
		$res = mysqli_query($linkbd, $sqlr);
		while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
			$_POST['cuentamiles'] = $row[0];
			$_POST['ncuentamiles'] = buscacuenta($_POST['cuentamiles']);
		}
		//***excedente
		$sqlr = "select valor_inicial from dominios where nombre_dominio='CUENTA_EXCEDENTE'";
		$res = mysqli_query($linkbd, $sqlr);
		while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
			$_POST['cuentautilidad'] = $row[0];
			$_POST['ncuentautilidad'] = buscacuenta($_POST['cuentautilidad']);
		}
		//**** deficit
		$sqlr = "select valor_inicial from dominios where nombre_dominio='CUENTA_DEFICIT'";
		$res = mysqli_query($linkbd, $sqlr);
		while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
			$_POST['cuentacierredef'] = $row[0];
			$_POST['ncuentacierredef'] = buscacuenta($_POST['cuentacierredef']);
		}
		//**** resultado
		$sqlr = "select valor_inicial from dominios where nombre_dominio='CUENTA_CIERRE_EJERCICIO'";
		$res = mysqli_query($linkbd, $sqlr);
		while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
			$_POST['cuentacierre'] = $row[0];
			$_POST['ncuentacierre'] = buscacuenta($_POST['cuentacierre']);
		}
		//**** resultado
		$sqlr = "select valor_inicial from dominios where nombre_dominio='CUENTA_EMISORA_PREDIAL'";
		$res = mysqli_query($linkbd, $sqlr);
		while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
			$_POST['cuentaemipre'] = $row[0];
			$_POST['ncuentaemipre'] = buscacuenta($_POST['cuentaemipre']);
		} //**** resultado
		//**** resultado
		$sqlr = "select valor_inicial from dominios where nombre_dominio='CUENTA_EMISORA_PREDIAL_RURAL'";
		$res = mysqli_query($linkbd, $sqlr);
		while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
			$_POST['cuentaemiprerural'] = $row[0];
			$_POST['ncuentaemiprerural'] = buscacuenta($_POST['cuentaemiprerural']);
		} //**** resultado
		$sqlr = "select valor_inicial from dominios where nombre_dominio='CUENTA_RECEPTORA_PREDIAL'";
		$res = mysqli_query($linkbd, $sqlr);
		while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
			$_POST['cuentarecpre'] = $row[0];
			$_POST['ncuentarecpre'] = buscacuenta($_POST['cuentarecpre']);
		} //**** resultado
		$sqlr = "select valor_inicial from dominios where nombre_dominio='CUENTA_RECEPTORA_PREDIAL_RURAL'";
		$res = mysqli_query($linkbd, $sqlr);
		while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
			$_POST['cuentarecprerural'] = $row[0];
			$_POST['ncuentarecprerural'] = buscacuenta($_POST['cuentarecprerural']);
		} //**** resultado
		$sqlr = "select valor_inicial from dominios where nombre_dominio='CUENTA_EMISORA_BOMBERIL'";
		$res = mysqli_query($linkbd, $sqlr);
		while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
			$_POST['cuentaemibom'] = $row[0];
			$_POST['ncuentaemibom'] = buscacuenta($_POST['cuentaemibom']);
		} //**** resultado
		$sqlr = "select valor_inicial from dominios where nombre_dominio='CUENTA_RECEPTORA_BOMBERIL'";
		$res = mysqli_query($linkbd, $sqlr);
		while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
			$_POST['cuentarecbom'] = $row[0];
			$_POST['ncuentarecbom'] = buscacuenta($_POST['cuentarecbom']);
		} //**** resultado
		//***CUENTA_EXCEDENTE_REVERSION
		$sqlr = "select valor_inicial from dominios where nombre_dominio='CUENTA_EXCEDENTE_REVERSION'";
		$res = mysqli_query($linkbd, $sqlr);
		while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
			$_POST['cuentaExcedenteReversion'] = $row[0];
			$_POST['ncuentaExcedenteReversion'] = buscacuenta($_POST['cuentaExcedenteReversion']);
		}
		//**** CUENTA_DEFICIT_REVERSION
		$sqlr = "select valor_inicial from dominios where nombre_dominio='CUENTA_DEFICIT_REVERSION'";
		$res = mysqli_query($linkbd, $sqlr);
		while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
			$_POST['cuentaDeficitReversion'] = $row[0];
			$_POST['ncuentaDeficitReversion'] = buscacuenta($_POST['cuentaDeficitReversion']);
		}
		$_POST['oculto'] = "0";
	}
	?>
	<form name="form2" method="post" action="cont-parametroscierre.php">
		<input type="hidden" name="valfocus" id="valfocus" value="0" />
		<input type="hidden" name="sessionopen" id="sessionopen" value="<?php echo $_POST['sessionopen']; ?>" />
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="4">:: Par&aacute;metros de Cierre Ajuste Miles</td>
				<td class="cerrar" style="width:7%"><a href="para-principal.php">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:10%;">:: Ajuste a Miles:</td><!--1-->
				<td style="width:60%;">
					<input type="text" name="cuentamiles" id="cuentamiles" value="<?php echo $_POST['cuentamiles'] ?>" style="width:10%;" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="buscacuentas(event,'1');" onClick="document.getElementById('cuentamiles').select();"> <a href="#" onClick="despliegamodal2('visible','1')">&nbsp;<img src="imagenes/find02.png" style="width:20px;" align="absmiddle" border="0"></a> <input type="text" id="ncuentamiles" name="ncuentamiles" value="<?php echo $_POST['ncuentamiles'] ?>" style="width:42%;" readonly>
				</td>
			</tr>
		</table>
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="4">:: Par&aacute;metros de Cierre de Cuentas de Resultado</td>
			</tr>
			<tr>
				<td class="saludo1" style="width:13%;">:: Cuenta Excedente Ejercicio:</td><!--2-->
				<td><input id="cuentautilidad" name="cuentautilidad" type="text" value="<?php echo $_POST['cuentautilidad'] ?>" size="15" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="buscacuentas(event,'2');" onClick="document.getElementById('cuentautilidad').select();"> <a href="#" onClick="despliegamodal2('visible','2');">&nbsp;<img src="imagenes/find02.png" style="width:20px;" align="absmiddle" border="0"></a> <input id="ncuentautilidad" name="ncuentautilidad" type="text" value="<?php echo $_POST['ncuentautilidad'] ?>" size="80" readonly></td>
			</tr>
			<tr>
				<td class="saludo1">:: Cuenta Deficit Ejercicio:</td><!--3-->
				<td><input id="cuentacierredef" name="cuentacierredef" type="text" value="<?php echo $_POST['cuentacierredef'] ?>" size="15" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="buscacuentas(event,'3');" onClick="document.getElementById('cuentacierredef').select();"> <a href="#" onClick="despliegamodal2('visible','3');">&nbsp;<img src="imagenes/find02.png" style="width:20px;" align="absmiddle" border="0"></a> <input id="ncuentacierredef" name="ncuentacierredef" type="text" value="<?php echo $_POST['ncuentacierredef'] ?>" size="80" readonly></td>
			</tr>
			<tr>
				<td class="saludo1">:: Cuenta Cierre Ejercicio:</td><!--4-->
				<td><input id="cuentacierre" name="cuentacierre" type="text" value="<?php echo $_POST['cuentacierre'] ?>" size="15" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="buscacuentas(event,'4');" onClick="document.getElementById('cuentacierre').select();"> <a href="#" onClick="despliegamodal2('visible','4');">&nbsp;<img src="imagenes/find02.png" style="width:20px;" align="absmiddle" border="0"></a> <input id="ncuentacierre" name="ncuentacierre" type="text" value="<?php echo $_POST['ncuentacierre'] ?>" size="80" readonly> <input type="hidden" value="<?php echo $_POST['oculto'] ?>" name="oculto"></td>
			</tr>
		</table>
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="4">:: Par&aacute;metros de Cierre de Predial</td>
			</tr>
			<tr>
				<td class="saludo1" style="width:13%;">:: Cuenta Emisora Predial urbano:</td><!--5-->
				<td><input id="cuentaemipre" name="cuentaemipre" type="text" value="<?php echo $_POST['cuentaemipre'] ?>" size="15" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="buscacuentas(event,'5');" onClick="document.getElementById('cuentaemipre').select();"><a href="#" onClick="despliegamodal2('visible','5');">&nbsp;<img src="imagenes/find02.png" style="width:20px;" align="absmiddle" border="0"></a> <input id="ncuentaemipre" name="ncuentaemipre" type="text" value="<?php echo $_POST['ncuentaemipre'] ?>" size="80" readonly></td>
			</tr>
			<tr>
				<td class="saludo1">:: Cuenta Receptora Predial urbano:</td><!--6-->
				<td><input id="cuentarecpre" name="cuentarecpre" type="text" value="<?php echo $_POST['cuentarecpre'] ?>" size="15" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="buscacuentas(event,'6');" onClick="document.getElementById('cuentarecpre').select();"><a href="#" onClick="despliegamodal2('visible','6');">&nbsp;<img src="imagenes/find02.png" style="width:20px;" align="absmiddle" border="0"></a> <input id="ncuentarecpre" name="ncuentarecpre" type="text" value="<?php echo $_POST['ncuentarecpre'] ?>" size="80" readonly></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:13%;">:: Cuenta Emisora Predial rural:</td><!--9-->
				<td><input id="cuentaemiprerural" name="cuentaemiprerural" type="text" value="<?php echo $_POST['cuentaemiprerural'] ?>" size="15" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="buscacuentas(event,'9');" onClick="document.getElementById('cuentaemiprerural').select();"><a href="#" onClick="despliegamodal2('visible','9');">&nbsp;<img src="imagenes/find02.png" style="width:20px;" align="absmiddle" border="0"></a> <input id="ncuentaemiprerural" name="ncuentaemiprerural" type="text" value="<?php echo $_POST['ncuentaemiprerural'] ?>" size="80" readonly></td>
			</tr>
			<tr>
				<td class="saludo1">:: Cuenta Receptora Predial rural:</td><!--10-->
				<td><input id="cuentarecprerural" name="cuentarecprerural" type="text" value="<?php echo $_POST['cuentarecprerural'] ?>" size="15" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="buscacuentas(event,'10');" onClick="document.getElementById('cuentarecprerural').select();"><a href="#" onClick="despliegamodal2('visible','10');">&nbsp;<img src="imagenes/find02.png" style="width:20px;" align="absmiddle" border="0"></a> <input id="ncuentarecprerural" name="ncuentarecprerural" type="text" value="<?php echo $_POST['ncuentarecprerural'] ?>" size="80" readonly></td>
			</tr>
			<tr>
				<td class="saludo1">:: Cuenta Emisora Bomberil:</td><!--7-->
				<td><input id="cuentaemibom" name="cuentaemibom" type="text" value="<?php echo $_POST['cuentaemibom'] ?>" size="15" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="buscacuentas(event,'7');" onClick="document.getElementById('cuentaemibom').select();"><a href="#" onClick="despliegamodal2('visible','7');">&nbsp;<img src="imagenes/find02.png" style="width:20px;" align="absmiddle" border="0"></a> <input id="ncuentaemibom" name="ncuentaemibom" type="text" value="<?php echo $_POST['ncuentaemibom'] ?>" size="80" readonly></td>
			</tr>
			<tr>
				<td class="saludo1">:: Cuenta Receptora Bomberil:</td><!--8-->
				<td><input id="cuentarecbom" name="cuentarecbom" type="text" value="<?php echo $_POST['cuentarecbom'] ?>" size="15" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="buscacuentas(event,'8');" onClick="document.getElementById('cuentarecbom').select();"><a href="#" onClick="despliegamodal2('visible','8');">&nbsp;<img src="imagenes/find02.png" style="width:20px;" align="absmiddle" border="0"></a> <input id="ncuentarecbom" name="ncuentarecbom" type="text" value="<?php echo $_POST['ncuentarecbom'] ?>" size="80" readonly></td>
			</tr>
		</table>
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="4">:: Par&aacute;metros de Cierre de Cuentas de Reversión</td>
			</tr>
			<tr>
				<td class="saludo1" style="width:13%;">:: Cuenta Excedente Ejercicio:</td><!--2-->
				<td><input id="cuentaExcedenteReversion" name="cuentaExcedenteReversion" type="text" value="<?php echo $_POST['cuentaExcedenteReversion'] ?>" size="15" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="buscacuentas(event,'11');" onClick="document.getElementById('cuentaExcedenteReversion').select();"> <a href="#" onClick="despliegamodal2('visible','11');">&nbsp;<img src="imagenes/find02.png" style="width:20px;" align="absmiddle" border="0"></a> <input id="ncuentaExcedenteReversion" name="ncuentaExcedenteReversion" type="text" value="<?php echo $_POST['ncuentaExcedenteReversion'] ?>" size="80" readonly></td>
			</tr>
			<tr>
				<td class="saludo1">:: Cuenta Deficit Ejercicio:</td><!--3-->
				<td><input id="cuentaDeficitReversion" name="cuentaDeficitReversion" type="text" value="<?php echo $_POST['cuentaDeficitReversion'] ?>" size="15" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="buscacuentas(event,'12');" onClick="document.getElementById('cuentaDeficitReversion').select();"> <a href="#" onClick="despliegamodal2('visible','12');">&nbsp;<img src="imagenes/find02.png" style="width:20px;" align="absmiddle" border="0"></a> <input id="ncuentaDeficitReversion" name="ncuentaDeficitReversion" type="text" value="<?php echo $_POST['ncuentaDeficitReversion'] ?>" size="80" readonly></td>
			</tr>
			
		</table>
		<input type="hidden" name="bcc" id="bcc" value="">
		<?php
		switch ($_POST['bcc']) {
			case "":
				break;
			case "1":
				$nresul = buscacuenta($_POST['cuentamiles']);
				if ($nresul != '') {
					echo "
									<script>
										document.getElementById('bcc').value='';
										document.getElementById('ncuentamiles').value='$nresul'; 
									</script>";
				} else {
					echo "
									<script>
										document.getElementById('ncuentamiles').value='';
										document.getElementById('valfocus').value='1';
										despliegamodalm('visible','2','Cuenta Incorrecta');
									</script>";
				}
				break;
			case "2":
				$nresul = buscacuenta($_POST['cuentautilidad']);
				if ($nresul != '') {
					echo "
									<script>
										document.getElementById('bcc').value='';
										document.getElementById('ncuentautilidad').value='$nresul'; 
									</script>";
				} else {
					echo "
									<script>
										document.getElementById('ncuentautilidad').value='';
										document.getElementById('valfocus').value='2';
										despliegamodalm('visible','2','Cuenta Incorrecta');
									</script>";
				}
				break;
			case "3":
				$nresul = buscacuenta($_POST['cuentacierredef']);
				if ($nresul != '') {
					echo "
									<script>
										document.getElementById('bcc').value='';
										document.getElementById('ncuentacierredef').value='$nresul'; 
									</script>";
				} else {
					echo "
									<script>
										document.getElementById('ncuentacierredef').value='';
										document.getElementById('valfocus').value='3';
										despliegamodalm('visible','2','Cuenta Incorrecta');
									</script>";
				}
				break;
			case "4":
				$nresul = buscacuenta($_POST['cuentacierre']);
				if ($nresul != '') {
					echo "
									<script>
										document.getElementById('bcc').value='';
										document.getElementById('ncuentacierre').value='$nresul'; 
									</script>";
				} else {
					echo "
									<script>
										document.getElementById('ncuentacierre').value='';
										document.getElementById('valfocus').value='4';
										despliegamodalm('visible','2','Cuenta Incorrecta');
									</script>";
				}
				break;
			case "5":
				$nresul = buscacuenta($_POST['cuentaemipre']);
				if ($nresul != '') {
					echo "
									<script>
										document.getElementById('bcc').value='';
										document.getElementById('ncuentaemipre').value='$nresul'; 
									</script>";
				} else {
					echo "
									<script>
										document.getElementById('ncuentaemipre').value='';
										document.getElementById('valfocus').value='5';
										despliegamodalm('visible','2','Cuenta Incorrecta');
									</script>";
				}
				break;
			case "6":
				$nresul = buscacuenta($_POST['cuentarecpre']);
				if ($nresul != '') {
					echo "
									<script>
										document.getElementById('bcc').value='';
										document.getElementById('ncuentarecpre').value='$nresul'; 
									</script>";
				} else {
					echo "
									<script>
										document.getElementById('ncuentarecpre').value='';
										document.getElementById('valfocus').value='6';
										despliegamodalm('visible','2','Cuenta Incorrecta');
									</script>";
				}
				break;
			case "7":
				$nresul = buscacuenta($_POST['cuentaemibom']);
				if ($nresul != '') {
					echo "
									<script>
										document.getElementById('bcc').value='';
										document.getElementById('ncuentaemibom').value='$nresul'; 
									</script>";
				} else {
					echo "
									<script>
										document.getElementById('ncuentaemibom').value='';
										document.getElementById('valfocus').value='7';
										despliegamodalm('visible','2','Cuenta Incorrecta');
									</script>";
				}
				break;
			case "8":
				$nresul = buscacuenta($_POST['cuentarecbom']);
				if ($nresul != '') {
					echo "
									<script>
										document.getElementById('bcc').value='';
										document.getElementById('ncuentarecbom').value='$nresul'; 
									</script>";
				} else {
					echo "
									<script>
										document.getElementById('ncuentarecbom').value='';
										document.getElementById('valfocus').value='8';
										despliegamodalm('visible','2','Cuenta Incorrecta');
									</script>";
				}
				break;
			case "9":
				$nresul = buscacuenta($_POST['cuentaemiprerural']);
				if ($nresul != '') {
					echo "
									<script>
										document.getElementById('bcc').value='';
										document.getElementById('ncuentaemiprerural').value='$nresul'; 
									</script>";
				} else {
					echo "
									<script>
										document.getElementById('ncuentaemiprerural').value='';
										document.getElementById('valfocus').value='9';
										despliegamodalm('visible','2','Cuenta Incorrecta');
									</script>";
				}
				break;
			case "10":
				$nresul = buscacuenta($_POST['cuentarecprerural']);
				if ($nresul != '') {
					echo "
									<script>
										document.getElementById('bcc').value='';
										document.getElementById('ncuentarecprerural').value='$nresul'; 
									</script>";
				} else {
					echo "
									<script>
										document.getElementById('ncuentarecprerural').value='';
										document.getElementById('valfocus').value='10';
										despliegamodalm('visible','2','Cuenta Incorrecta');
									</script>";
				}
				break;
			case "11":
				$nresul = buscacuenta($_POST['cuentaExcedenteReversion']);
				if ($nresul != '') {
					echo "
									<script>
										document.getElementById('bcc').value='';
										document.getElementById('ncuentaExcedenteReversion').value='$nresul'; 
									</script>";
				} else {
					echo "
									<script>
										document.getElementById('ncuentaExcedenteReversion').value='';
										document.getElementById('valfocus').value='11';
										despliegamodalm('visible','2','Cuenta Incorrecta');
									</script>";
				}
				break;
			case "12":
				$nresul = buscacuenta($_POST['cuentaDeficitReversion']);
				if ($nresul != '') {
					echo "
									<script>
										document.getElementById('bcc').value='';
										document.getElementById('ncuentaDeficitReversion').value='$nresul'; 
									</script>";
				} else {
					echo "
									<script>
										document.getElementById('ncuentaDeficitReversion').value='';
										document.getElementById('valfocus').value='12';
										despliegamodalm('visible','2','Cuenta Incorrecta');
									</script>";
				}
				break;
		}
		if ($_POST['oculto'] == "2") {
			$mencarga = "";
			$menerrores = "";
			//CUENTA MILES
			$sqlr = "delete from dominios  where nombre_dominio='CUENTA_MILES' ";
			if (mysqli_query($linkbd, $sqlr)) {
				$sqlr = "insert into dominios (valor_inicial,valor_final,descripcion_valor,nombre_dominio,tipo,descripcion_dominio) values ('$_POST[cuentamiles]','','$_POST[ncuentamiles]','CUENTA_MILES','','Cuenta ajuste a los miles') ";
				if (!mysqli_query($linkbd, $sqlr)) {
					$menerrores = "-Cuenta Ajuste a Miles Error: " . mysqli_error($linkbd) . "--";
				} else {
					$mencarga = "-Cuenta Ajuste a Miles.--";
				}
			} else {
				$menerrores = "-Cuenta Ajuste a Miles Error: " . mysqli_error($linkbd) . "--";
			}
			//****excedente
			$sqlr = "delete from dominios  where nombre_dominio='CUENTA_EXCEDENTE' ";
			if (mysqli_query($linkbd, $sqlr)) {
				$sqlr = "insert into dominios (valor_inicial,valor_final,descripcion_valor,nombre_dominio,tipo,descripcion_dominio) values ('$_POST[cuentautilidad]','','$_POST[ncuentautilidad]','CUENTA_EXCEDENTE','','Cuenta EXCEDENTE DEL EJERCICIO') ";
				if (!mysqli_query($linkbd, $sqlr)) {
					$menerrores = $menerrores . "-Cuenta Excedente Ejercicio Error: " . mysqli_error($linkbd) . "--";
				} else {
					$mencarga = $mencarga . "-Cuenta Excedente Ejercicio.--";
				}
			} else {
				$menerrores = $menerrores . "-Cuenta Excedente Ejercicio Error: " . mysqli_error($linkbd) . "--";
			}
			//****DEFICIT
			$sqlr = "delete from dominios  where nombre_dominio='CUENTA_DEFICIT' ";
			if (mysqli_query($linkbd, $sqlr)) {
				$sqlr = "insert into dominios (valor_inicial,valor_final,descripcion_valor,nombre_dominio,tipo,descripcion_dominio) values ('$_POST[cuentacierredef]','','$_POST[ncuentacierredef]','CUENTA_DEFICIT','','Cuenta DEFICIT DEL EJERCICIO') ";
				if (!mysqli_query($linkbd, $sqlr)) {
					$menerrores = $menerrores . "-Cuenta Deficit Ejercicio Error: " . mysqli_error($linkbd) . "--";
				} else {
					$mencarga = $mencarga . "-Cuenta Deficit Ejercicio.--";
				}
			} else {
				$menerrores = $menerrores . "-Cuenta Deficit Ejercicio Error: " . mysqli_error($linkbd) . "--";
			}
			//****CIERRE DEL EJERCICIO
			$sqlr = "delete from dominios  where nombre_dominio='CUENTA_CIERRE_EJERCICIO' ";
			if (mysqli_query($linkbd, $sqlr)) {
				$sqlr = "insert into dominios (valor_inicial,valor_final,descripcion_valor,nombre_dominio,tipo,descripcion_dominio) values ('$_POST[cuentacierre]','','$_POST[ncuentacierre]','CUENTA_CIERRE_EJERCICIO','','Cuenta CIERRE DEL EJERCICIO') ";
				if (!mysqli_query($linkbd, $sqlr)) {
					$menerrores = $menerrores . "-Cuenta Cierre Ejercicio Error: " . mysqli_error($linkbd) . "--";
				} else {
					$mencarga = $mencarga . "-Cuenta Cierre Ejercicio.--";
				}
			} else {
				$menerrores = $menerrores . "-Cuenta Cierre Ejercicio Error: " . mysqli_error($linkbd) . "--";
			}
			//****EMISORA PREDIAL
			$sqlr = "delete from dominios  where nombre_dominio='CUENTA_EMISORA_PREDIAL' ";
			if (mysqli_query($linkbd, $sqlr)) {
				$sqlr = "insert into dominios (valor_inicial,valor_final,descripcion_valor,nombre_dominio,tipo,descripcion_dominio) values ('$_POST[cuentaemipre]','','$_POST[ncuentaemipre]','CUENTA_EMISORA_PREDIAL','','Cuenta EMISORA PREDIAL') ";
				if (!mysqli_query($linkbd, $sqlr)) {
					$menerrores = $menerrores . "-Cuenta Emisora Predial Error: " . mysqli_error($linkbd) . "--";
				} else {
					$mencarga = $mencarga . "-Cuenta Emisora Predial.--";
				}
			} else {
				$menerrores = $menerrores . "-Cuenta Emisora Predial Error: " . mysqli_error($linkbd) . "--";
			}
			//****EMISORA PREDIAL RURAL
			$sqlr = "delete from dominios  where nombre_dominio='CUENTA_EMISORA_PREDIAL_RURAL' ";
			if (mysqli_query($linkbd, $sqlr)) {
				$sqlr = "insert into dominios (valor_inicial,valor_final,descripcion_valor,nombre_dominio,tipo,descripcion_dominio) values ('$_POST[cuentaemiprerural]','','$_POST[ncuentaemiprerural]','CUENTA_EMISORA_PREDIAL_RURAL','','Cuenta EMISORA PREDIAL RURAL') ";
				if (!mysqli_query($linkbd, $sqlr)) {
					$menerrores = $menerrores . "-Cuenta Emisora Predial Error: " . mysqli_error($linkbd) . "--";
				} else {
					$mencarga = $mencarga . "-Cuenta Emisora Predial Rural.--";
				}
			} else {
				$menerrores = $menerrores . "-Cuenta Emisora Predial Error: " . mysqli_error($linkbd) . "--";
			}
			//****RECEPTORA PREDIAL
			$sqlr = "delete from dominios  where nombre_dominio='CUENTA_RECEPTORA_PREDIAL' ";
			if (mysqli_query($linkbd, $sqlr)) {
				$sqlr = "insert into dominios (valor_inicial,valor_final,descripcion_valor,nombre_dominio,tipo,descripcion_dominio) values ('$_POST[cuentarecpre]','','$_POST[ncuentarecpre]','CUENTA_RECEPTORA_PREDIAL','','Cuenta RECEPTORA PREDIAL') ";
				if (!mysqli_query($linkbd, $sqlr)) {
					$menerrores = $menerrores . "-Cuenta Receptora Predial Error: " . mysqli_error($linkbd) . "--";
				} else {
					$mencarga = $mencarga . "-Cuenta Receptora Predial.--";
				}
			} else {
				$menerrores = $menerrores . "-Cuenta Receptora Predial Error: " . mysqli_error($linkbd) . "--";
			}
			//****RECEPTORA PREDIAL RURAL
			$sqlr = "delete from dominios  where nombre_dominio='CUENTA_RECEPTORA_PREDIAL_RURAL' ";
			if (mysqli_query($linkbd, $sqlr)) {
				$sqlr = "insert into dominios (valor_inicial,valor_final,descripcion_valor,nombre_dominio,tipo,descripcion_dominio) values ('$_POST[cuentarecprerural]','','$_POST[ncuentarecprerural]','CUENTA_RECEPTORA_PREDIAL_RURAL','','Cuenta RECEPTORA PREDIAL RURAL') ";
				if (!mysqli_query($linkbd, $sqlr)) {
					$menerrores = $menerrores . "-Cuenta Receptora Predial Error: " . mysqli_error($linkbd) . "--";
				} else {
					$mencarga = $mencarga . "-Cuenta Receptora Predial Rural.--";
				}
			} else {
				$menerrores = $menerrores . "-Cuenta Receptora Predial Rural Error: " . mysqli_error($linkbd) . "--";
			}
			//**** EMISORA BOMBERIL
			$sqlr = "delete from dominios  where nombre_dominio='CUENTA_EMISORA_BOMBERIL' ";
			if (mysqli_query($linkbd, $sqlr)) {
				$sqlr = "insert into dominios (valor_inicial,valor_final,descripcion_valor,nombre_dominio,tipo,descripcion_dominio) values ('$_POST[cuentaemibom]','','$_POST[ncuentaemibom]','CUENTA_EMISORA_BOMBERIL','','Cuenta CUENTA_EMISORA_BOMBERIL') ";
				if (!mysqli_query($linkbd, $sqlr)) {
					$menerrores = $menerrores . "-Cuenta Emisora Bomberil Error: " . mysqli_error($linkbd) . ", ";
				} else {
					$mencarga = $mencarga . "-Cuenta Emisora Bomberil.--";
				}
			} else {
				$menerrores = $menerrores . "-Cuenta Emisora Bomberil Error: " . mysqli_error($linkbd) . "--";
			}
			//****CUENTA_RECEPTORA_BOMBERIL
			$sqlr = "delete from dominios  where nombre_dominio='CUENTA_RECEPTORA_BOMBERIL' ";
			if (mysqli_query($linkbd, $sqlr)) {
				$sqlr = "insert into dominios (valor_inicial,valor_final,descripcion_valor,nombre_dominio,tipo,descripcion_dominio) values ('$_POST[cuentarecbom]','','$_POST[ncuentarecbom]','CUENTA_RECEPTORA_BOMBERIL','','Cuenta CUENTA_RECEPTORA_BOMBERIL') ";
				if (!mysqli_query($linkbd, $sqlr)) {
					$menerrores = $menerrores . "-Cuenta Receptora Bomberil Error: " . mysqli_error($linkbd) . "--";
				} else {
					$mencarga = $mencarga . "-Cuenta Receptora Bomberil.--";
				}
			} else {
				$menerrores = $menerrores . "-Cuenta Receptora Bomberil Error: " . mysqli_error($linkbd) . "--";
			}
			//****CUENTA_EXCEDENTE_REVERSION
			$sqlr = "delete from dominios  where nombre_dominio='CUENTA_EXCEDENTE_REVERSION' ";
			if (mysqli_query($linkbd, $sqlr)) {
				$sqlr = "insert into dominios (valor_inicial,valor_final,descripcion_valor,nombre_dominio,tipo,descripcion_dominio) values ('$_POST[cuentaExcedenteReversion]','','$_POST[ncuentaExcedenteReversion]','CUENTA_EXCEDENTE_REVERSION','','Cuenta EXCEDENTE DEL EJERCICIO') ";
				if (!mysqli_query($linkbd, $sqlr)) {
					$menerrores = $menerrores . "-Cuenta Excedente Ejercicio de Reversion Error: " . mysqli_error($linkbd) . "--";
				} else {
					$mencarga = $mencarga . "-Cuenta Excedente Ejercicio de Reversion.--";
				}
			} else {
				$menerrores = $menerrores . "-Cuenta Excedente Ejercici de Reversion Error: " . mysqli_error($linkbd) . "--";
			}
			//****CUENTA_DEFICIT_REVERSION
			$sqlr = "delete from dominios  where nombre_dominio='CUENTA_DEFICIT_REVERSION' ";
			if (mysqli_query($linkbd, $sqlr)) {
				$sqlr = "insert into dominios (valor_inicial,valor_final,descripcion_valor,nombre_dominio,tipo,descripcion_dominio) values ('$_POST[cuentaDeficitReversion]','','$_POST[ncuentaDeficitReversion]','CUENTA_DEFICIT_REVERSION','','Cuenta DEFICIT DEL EJERCICIO DE REVERSION') ";
				if (!mysqli_query($linkbd, $sqlr)) {
					$menerrores = $menerrores . "-Cuenta Deficit Ejercicio de Reversion Error: " . mysqli_error($linkbd) . "--";
				} else {
					$mencarga = $mencarga . "-Cuenta Deficit Ejercicio de Reversion.--";
				}
			} else {
				$menerrores = $menerrores . "-Cuenta Deficit Ejercicio de Reversion Error: " . mysqli_error($linkbd) . "--";
			}


			$echomensaje = "Se almacenaron con exito las cuantas:--" . $mencarga . " No se almacenaron las Cuentas:--" . $menerrores;

			echo "<script>despliegamodalm('visible','5','$echomensaje');</script>";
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
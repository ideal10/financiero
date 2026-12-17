<?php
/**
 * RETIRED: Contabilidad > Auxiliar por cuenta y tercero now lives at
 * contabilidad/reportes/auxiliar-cuenta-tercero
 * (app/Http/Controllers/Contabilidad/Reportes/AuxiliarCuentaTerceroController.php,
 * Modules\Contabilidad\AuxiliarCuentaTercero), which gives the same numbers. The menu
 * and cont-auxiliarcuentas.php link here, some with ?cod=&fec=&fec1=; this
 * page forwards them with the same filters. The code below is kept only as a
 * record. See docs/es/auxiliar-cuenta-tercero.md.
 */
require __DIR__.'/vendor/autoload.php';
$filters = Modules\Contabilidad\AuxiliarCuentaTercero\AuxiliarCuentaTerceroRequest::fromLegacyLink($_GET);
header('Location: contabilidad/reportes/auxiliar-cuenta-tercero'.($filters === [] ? '' : '?'.http_build_query($filters)));
exit;
?>
<?php
ini_set('max_execution_time', 3600);
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";
require "conversor.php";
require "validaciones.inc";

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

session_start();
date_default_timezone_set("America/Bogota");
if (!checkPermisoLegacy("w", "cont-auxiliarescontabilidad")) {
	header("location: index2");
	die();
}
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
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function pdf() {
			document.form2.action = "pdfauxiliarcuentacon.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function buscacta(e) {
			if (document.form2.cuenta.value != "") {
				document.form2.bc.value = '1';
				document.form2.submit();
			}
		}

		function buscacta2(e) {
			if (document.form2.cuenta2.value != "") {
				document.form2.bc2.value = '1';
				document.form2.submit();
			}
		}

		function buscatercero(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bt.value = '1';
				document.form2.submit();
			}
		}

		function excell() {
			document.form2.action = "cont-auxiliarcuentaterceroexcel.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function despliegamodal2(_valor, _nomve) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				switch (_nomve) {
					case "1":
						document.getElementById('ventana2').src = "terceros-ventana1.php";
						break;
					case "2":
						document.getElementById('ventana2').src = "cuentasgral-ventana02.php?vigencia=<?php echo $_SESSION['vigencia'] ?>&objeto=cuenta&nobjeto=ncuenta";
						break;
					case "3":
						document.getElementById('ventana2').src = "cuentasgral-ventana02.php?vigencia=<?php echo $_SESSION['vigencia'] ?>&objeto=cuenta2&nobjeto=ncuenta2";
						break;
				}
			}
		}

		function despliegamodalm(_valor, _tip, mensa, pregunta) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
				switch (document.getElementById('valfocus').value) {
					case "1":
						document.getElementById('valfocus').value = '0';
						document.getElementById('ntercero').value = "";
						document.getElementById('tercero').focus();
						document.getElementById('tercero').select();
						break;
					case "2":
						document.getElementById('valfocus').value = '0';
						document.getElementById('ncuenta').value = "";
						document.getElementById('cuenta').focus();
						document.getElementById('cuenta').select();
						break;
					case "3":
						document.getElementById('valfocus').value = '0';
						document.getElementById('ncuenta2').value = "";
						document.getElementById('cuenta2').focus();
						document.getElementById('cuenta2').select();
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
				}
			}
		}

		function generarbal() {
			var validacion01 = document.getElementById('fc_1198971545').value;
			var validacion02 = document.getElementById('fc_1198971546').value;
			if ((validacion01.trim() != '') && (validacion02.trim() != '')) {
				document.getElementById('oculto').value = '3';
				document.form2.submit()
			} else {
				despliegamodalm('visible', '2', "Falta informaci�n para poder Generar Balance")
			}
		}

		function generarbal1() {
			var validacion01 = document.getElementById('fc_1198971545').value;
			var validacion02 = document.getElementById('fc_1198971546').value;
			if ((validacion01.trim() != '') && (validacion02.trim() != '')) {
				document.getElementById('oculto').value = '3';
				document.form2.submit()
			}
		}

		function direccionaAuxiliar(row) {
			var cell = row.getElementsByTagName("td")[0].firstChild;
			var cell1 = row.getElementsByTagName("td")[2].firstChild;
			var id = cell.value;
			var terc = cell1.value;
			var fini = "<?php echo $_POST['fecha']; ?>";
			var ffin = "<?php echo $_POST['fecha2']; ?>";
			window.open("cont-auxiliartercerocuenta.php?cuenta=" + id + "&tercero=" + terc + "&fini=" + fini + "&ffin=" + ffin);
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
			<button type="button" onclick="location.href='cont-auxiliarcuentatercero.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="generarbal();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="pdf()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
			<button type="button" onClick="excell()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
				</svg>
			</button>
			<button type="button" onclick="var a=document.createElement('a');a.href='<?php echo "archivos/" . $_SESSION['usuario'] . "cuentatercero$_POST[nivel].csv"; ?>';a.download='<?php echo "archivos/" . $_SESSION['usuario'] . "cuentatercero$_POST[nivel].csv"; ?>';document.body.appendChild(a);a.click();a.remove()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar CSV</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M230-360h120v-60H250v-120h100v-60H230q-17 0-28.5 11.5T190-560v160q0 17 11.5 28.5T230-360Zm156 0h120q17 0 28.5-11.5T546-400v-60q0-17-11.5-31.5T506-506h-60v-34h100v-60H426q-17 0-28.5 11.5T386-560v60q0 17 11.5 30.5T426-456h60v36H386v60Zm264 0h60l70-240h-60l-40 138-40-138h-60l70 240ZM160-160q-33 0-56.5-23.5T80-240v-480q0-33 23.5-56.5T160-800h640q33 0 56.5 23.5T880-720v480q0 33-23.5 56.5T800-160H160Zm0-80h640v-480H160v480Zm0 0v-480 480Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='cont-auxiliarescontabilidad.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
	<form name="form2" method="post" action="cont-auxiliarcuentatercero.php">
		<input type="hidden" name="valfocus" id="valfocus" value="0" />
		<?php
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
		if (isset($_GET['cod'])) {
			if (!empty($_GET['cod'])) {
				$_POST['cuenta'] = $_GET['cod'];
				$_POST['cuenta2'] = $_GET['cod'];
				$_POST['fecha'] = $_GET['fec'];
				$_POST['fecha2'] = $_GET['fec1'];
				$_POST['bc'] = '1';
				$_POST['bc2'] = '1';
				$_POST['oculto'] = '3';
			}
		}
		?>
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="9" style='width:95%'>.: Auxilar por Cuenta / Tercero</td>
				<td class="cerrar" style='width:7%'><a href="cont-principal.php">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:10%;">Cuenta inicial:</td>
				<td style="width:11%;"><input type="text" id="cuenta" name="cuenta" style="width:80%;" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="buscacta(event)" value="<?php echo $_POST['cuenta'] ?>">&nbsp;<a href="#" onClick="despliegamodal2('visible','2');"><img src="imagenes/find02.png" style='width:20px'></a></td>
				<td><input id="ncuenta" name="ncuenta" type="text" value="<?php echo $_POST['ncuenta'] ?>" style='width:98%;text-transform:uppercase' readonly> </td>
				<td class="saludo1" style="width:10%;">Cuenta final:</td>
				<td style="width:11%;"><input type="text" id="cuenta2" name="cuenta2" style="width:80%;" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="buscacta2(event)" value="<?php echo $_POST['cuenta2'] ?>">&nbsp;<a href="#" onClick="despliegamodal2('visible','3');"><img src="imagenes/find02.png" style='width:20px'></a></td>
				<td colspan="2"><input id="ncuenta2" name="ncuenta2" type="text" value="<?php echo $_POST['ncuenta2'] ?>" style='width:98%;text-transform:uppercase' readonly></td>
			</tr>
			<tr>
				<td class="saludo1">Tercero:</td>
				<td><input type="text" id="tercero" name="tercero" style="width:80%;" onKeyPress="javascript:return solonumeros(event)"
						onKeyUp="return tabular(event,this)" onBlur="buscatercero(event)" value="<?php echo $_POST['tercero'] ?>">&nbsp;<a href="#" onClick="despliegamodal2('visible','1');"><img src="imagenes/find02.png" style='width:20px'></a></td>
				<td><input name="ntercero" type="text" id="ntercero" value="<?php echo $_POST['ntercero'] ?>" readonly style='width:98%;text-transform:uppercase'></td>
				<td class="saludo1">Centro Costo:</td>
				<td colspan="4">
					<select name="cc" id="cc" onKeyUp="return tabular(event,this)">
						<option value="">Seleccione...</option>
						<?php
						$sqlr = "select *from centrocosto where estado='S'";
						$res = mysqli_query($linkbd, $sqlr);
						while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
							if ($row[0] == $_POST['cc']) {
								echo "<option value=$row[0] SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option value=$row[0]>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>
			</tr>
			<tr>
				<td class="saludo1">Fecha Inicial:</td>
				<td><input name="fecha" type="text" id="fc_1198971545" title="YYYY-MM-DD" style="width:80%;" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this) " onchange="" onKeyDown="mascara(this,'/',patron,true)" maxlength="10">&nbsp;<a href="#" onClick="displayCalendarFor('fc_1198971545');" title="Calendario"><img src="imagenes/calendario04.png" style="width:20px;"></a></td>
				<td></td>
				<td class="saludo1">Fecha Final: </td>
				<td><input name="fecha2" type="text" id="fc_1198971546" title="YYYY-MM-DD" style="width:80%;" value="<?php echo $_POST['fecha2']; ?>" onKeyUp="return tabular(event,this) " onchange="" onKeyDown="mascara(this,'/',patron,true)" maxlength="10"><a href="#" onClick="displayCalendarFor('fc_1198971546');" title="Calendario">&nbsp;<img src="imagenes/calendario04.png" style="width:20px;"></a></td>
				<td class="saludo1" style="width:11%;">
					<span style=" vertical-align:middle; width:10px"> Consolidado
						<input type="checkbox" name="consolidado" id="consolidado" class="defaultcheckbox" value="1" <?php echo $chkcomp ?>>
					</span>
				</td>
				<td><input type="button" name="generar" value="Generar" onClick="generarbal();"> </td>
			</tr>
		</table>
		<input type="hidden" name="bc" id="bc" value="0">
		<input type="hidden" name="bc2" id="bc2" value="0">
		<input type="hidden" name="bt" id="bt" value="0">
		<input type="hidden" name="oculto" id="oculto" value="1">
		<?php
		if ($_POST['bc'] == '1') {
			$nresul = buscacuenta($_POST['cuenta']);
			if ($nresul != '') {
				echo "<script>document.getElementById('ncuenta').value='$nresul';document.getElementById('cuenta2').focus(); document.getElementById('cuenta2').select();</script>";
			} else {
				echo "<script>document.getElementById('valfocus').value='2';despliegamodalm('visible','2','Cuenta Incorrecta');</script>";
			}
		}
		if ($_POST['bc2'] == '1') {
			$nresul = buscacuenta($_POST['cuenta2']);
			if ($nresul != '') {
				echo "<script>document.getElementById('ncuenta2').value='$nresul';document.getElementById('tercero').focus(); document.getElementById('tercero').select();generarbal1();</script>";
			} else {
				$_POST['ncuenta2'] = "";
				echo "<script>document.getElementById('valfocus').value='3';despliegamodalm('visible','2','Cuenta Incorrecta');</script>";
			}
		}
		if ($_POST['bt'] == '1') {
			$nresul = buscatercero($_POST['tercero']);
			if ($nresul != '') {
				echo "<script>document.getElementById('ntercero').value='$nresul';document.getElementById('cc').focus(); document.getElementById('cc').select();</script>";
			}
		}
		?>
		<div class="subpantallac5" style="height:58.2%; width:99.6%; overflow-x:hidden;">
			<?php
			//**** para sacar la consulta del balance se necesitan estos datos ********
			//**** nivel, mes inicial, mes final, cuenta inicial, cuenta final, cc inicial, cc final
			$oculto = $_POST['oculto'];
			if ($_POST['oculto'] == "3") {
				$sumad = 0;
				$sumac = 0;
				/* ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST[fecha],$fecha);
						$fechaf=$fecha[3]."-".$fecha[2]."-".$fecha[1];
						$fechafa2=mktime(0,0,0,$fecha[2],$fecha[1],$fecha[3]);
						ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST[fecha2],$fecha);
						$fechaf2=$fecha[3]."-".$fecha[2]."-".$fecha[1];
						$fechafa=$vigusu."-01-01";
						$fechafa2=date('Y-m-d',$fechafa2-((24*60*60)));
						$inicial=0;
						$saldant=0;
						$compinicial=0;

						//ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST[fecha],$fecha);
						//$fechaf=$fecha[3]."-".$fecha[2]."-".$fecha[1];
						$fecha=explode ("-" ,$_POST[fecha] );
						$fechaf=$fecha[0]."-".$fecha[1]."-".$fecha[2];
						$agetra=$fecha[3];

						$fechafa2=mktime(0,0,0,$fecha[2],$fecha[1],$fecha[3]);
						$f1=$fechafa2;
						ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST[fecha2],$fecha);
						$fechaf2=$fecha[3]."-".$fecha[2]."-".$fecha[1];	*/

				$fecha = explode("-", $_POST['fecha']);
				$fechaf = $fecha[0] . "-" . $fecha[1] . "-" . $fecha[2];
				$agetra = $fecha[0];
				$fechafa2 = mktime(0, 0, 0, $fecha[1], $fecha[2], $fecha[0]);
				$f1 = $fechafa2;
				$fecha = explode("-", $_POST['fecha2']);
				$fechaf2 = $fecha[0] . "-" . $fecha[1] . "-" . $fecha[2];
				$f2 = mktime(0, 0, 0, $fecha[2], $fecha[1], $fecha[3]);
				//********** calcular saldo inicial ***********
				$fechafa = $agetra . "-01-01";
				//$fechafa2=mktime(0,0,0,$fecha[2],$fecha[1],$fecha[3]);
				//$diasfa2=($fechafa2/(24*60*60))-1;
				//$diasfa2=floor($diasfa2);
				$fechafa2 = date('Y-m-d', $fechafa2 - ((24 * 60 * 60)));
				/*$sqlr="select distinct comprobante_det.cuenta,(sum(comprobante_det.valdebito)-sum(comprobante_det.valcredito)) as saldof from comprobante_cab,comprobante_det where comprobante_det.tercero like '%$_POST[tercero]%' and comprobante_det.cuenta between '$_POST[cuenta]' and '$_POST[cuenta2]' and  comprobante_cab.fecha between '$fechafa' and '$fechafa2' and comprobante_det.id_comp=CONCAT(comprobante_cab.tipo_comp,' ',comprobante_cab.numerotipo) and  comprobante_det.vigencia='".$vigusu."' and comprobante_cab.estado='1' and comprobante_cab.tipo_comp<>'7' group by comprobante_det.cuenta order by comprobante_cab.tipo_comp, comprobante_cab.numerotipo,comprobante_det.id_det";
 						//$res=mysql_query($sqlr,$linkbd);
						$row =mysql_fetch_row($res);
						$inicial=$row[1];
	 					$sqlr="select distinct comprobante_det.cuenta,(sum(comprobante_det.valdebito)-sum(comprobante_det.valcredito)) as saldof from comprobante_cab,comprobante_det where comprobante_det.tercero like '%$_POST[tercero]%' and comprobante_det.cuenta between '$_POST[cuenta]' and '$_POST[cuenta2]' and  comprobante_det.id_comp=CONCAT(comprobante_cab.tipo_comp,' ',comprobante_cab.numerotipo) and  comprobante_det.vigencia='".$vigusu."' and comprobante_cab.estado='1' and comprobante_cab.tipo_comp='7' group by comprobante_det.cuenta order by comprobante_cab.tipo_comp, comprobante_cab.numerotipo,comprobante_det.id_det ";
  						//$res=mysql_query($sqlr,$linkbd);
						$row =mysql_fetch_row($res);
						$compinicial=$row[1]+$inicial;
						$saldant=$compinicial;*/
				echo "<table class='inicio' ><tr><td colspan='4' class='titulos'>Auxiliar por Cuenta / Tercero</td></tr>";
				$nc = buscacuenta($_POST['cuenta']);
				$nc2 = buscacuenta($_POST['cuenta2']);
				echo "<tr><td class='titulos2'>Cuenta:</td><td class='titulos2' >Nombre Cuenta</td><td class='titulos2'>Cuenta2:</td><td class='titulos2' >Nombre Cuenta2</td></tr><tr><td class='saludo3'>$_POST[cuenta]</td><td class='saludo3' style='text-transform:uppercase'>$nc</td><td class='saludo3'>$_POST[cuenta2]</td><td class='saludo3' style='text-transform:uppercase'>$nc2</td></tr></table>";
				echo "<table class='inicio' ><tr><td colspan='8' class='titulos'>Auxiliar por Cuenta / Tercero<input type='hidden' name='saldoinicial' value='$compinicial'></td></tr>";
				echo "<tr><td class='titulos2'>Cuenta</td><td class='titulos2'>Nom Cuenta</td><td class='titulos2'>Nit/Cedula</td><td class='titulos2'>Tercero</td><td class='titulos2'>Saldo Ant.</td><td class='titulos2'>Debito</td><td class='titulos2'>Credito</td><td class='titulos2'>Nuevo Saldo</td></tr>";
				$namearch = "archivos/" . $_SESSION['usuario'] . "cuentatercero$_POST[nivel].csv";
				$Descriptor1 = fopen($namearch, "w+");
				$lista = ['CUENTA', 'CONCEPTO', 'TERCERO', 'CREDITO', 'SALDO INICIAL', 'DEBITOS', 'CREDITOS', 'SALDO'];
				fputcsv($Descriptor1, $lista, ";", escape: '\\');
				if ($_POST['consolidado'] == '1') {
					$critcons = " ";
				} else {
					$critcons = " and comprobante_det.tipo_comp <> 19 ";
				}
				$tsaldant = 0;

				//*******  MOVIMIENTO
				$sqlr = "select comprobante_det.cuenta, comprobante_det.tercero, sum(comprobante_det.valdebito), sum(comprobante_det.valcredito)  from comprobante_cab,comprobante_det where comprobante_det.tercero like '%$_POST[tercero]%' and comprobante_det.cuenta between '$_POST[cuenta]' and '$_POST[cuenta2]' and  comprobante_cab.fecha between 	'" . $_POST['fecha'] . "' and '" . $_POST['fecha2'] . "' and comprobante_det.tipo_comp=comprobante_cab.tipo_comp and  comprobante_det.numerotipo=comprobante_cab.numerotipo  and comprobante_cab.estado='1' and comprobante_cab.tipo_comp<>'7' and comprobante_cab.tipo_comp <> '102' and comprobante_cab.tipo_comp <> '100' and comprobante_cab.tipo_comp <> '101' and comprobante_cab.tipo_comp <> '103' and comprobante_cab.tipo_comp <> '104' " . $critcons . " AND comprobante_det.centrocosto like '%$_POST[cc]%' group by comprobante_det.cuenta, comprobante_det.tercero order by comprobante_det.cuenta, comprobante_cab.fecha, comprobante_cab.tipo_comp, comprobante_cab.numerotipo,comprobante_det.id_det";
				$res = mysqli_query($linkbd, $sqlr);
				$cuentainicial = '';
				while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
					//$sqlr="select *from tipo_comprobante where codigo=$row[2]";
					//$res2=mysql_query($sqlr);
					//$row2=mysql_fetch_row($res2);
					$nt = buscatercero($row[1]);
					$nc = buscacuenta($row[0]);
					if ($row[0] != $cuentainicial) {
						echo "<tr ><td class='titulop'>$row[0]</td><td colspan='7' class='titulop'>$nc</td></tr>";
						$cuentainicial = $row[0];
					}
					//*** saldo inicial
					$inicial = 0;
					$saldant = 0;
					$compinicial = 0;
					$compini = 0;
					$saldoperant = 0;
					$sqlr = "select  comprobante_det.cuenta,(sum(comprobante_det.valdebito)-sum(comprobante_det.valcredito)) as saldof from comprobante_cab,comprobante_det where comprobante_det.tercero='$row[1]' and comprobante_det.cuenta between '$row[0]' and '$row[0]' and  comprobante_cab.fecha between '' and '$fechafa2' and comprobante_det.tipo_comp=comprobante_cab.tipo_comp and  comprobante_det.numerotipo=comprobante_cab.numerotipo  and comprobante_cab.estado='1' and comprobante_cab.tipo_comp<>'7' " . $critcons . " AND comprobante_det.centrocosto like '%$_POST[cc]%' group by comprobante_det.cuenta order by comprobante_cab.tipo_comp, comprobante_cab.numerotipo,comprobante_det.id_det";
					//$sqlr="select  comprobante_det.cuenta,(sum(comprobante_det.valdebito)-sum(comprobante_det.valcredito)) as saldof from comprobante_cab,comprobante_det where comprobante_det.cuenta='$_POST[cuenta]' and  comprobante_cab.fecha between '' and '$fechafa2' and comprobante_det.tipo_comp=comprobante_cab.tipo_comp AND comprobante_det.numerotipo=comprobante_cab.numerotipo and comprobante_cab.tipo_comp <> '102' and comprobante_cab.tipo_comp <> '100' and comprobante_cab.tipo_comp <> '101' and comprobante_cab.tipo_comp <> '103' and comprobante_cab.tipo_comp <> '104' and  comprobante_cab.estado='1'  $critcons $critcons2 AND comprobante_det.centrocosto like '%$_POST[cc]%' and comprobante_det.cuenta!='' order by comprobante_cab.tipo_comp, comprobante_cab.numerotipo,comprobante_det.id_det";
					//echo $sqlr."<br>";
					$res2 = mysqli_query($linkbd, $sqlr);
					while ($rowi = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null) {
						$saldoperant = $rowi[1];
					}
					//***saldo comp inicial
					$condicioninic = "";
					$condicioninic2 = "";
					if ((substr($fechaf, 0, 4) == $agetra)) {
						$condicioninic = "  and YEAR(comprobante_cab.fecha)= '" . substr($fechaf, 0, 4) . "'";
						$condicioninic2 = "  and comprobante_cab.tipo_comp <> '7'";
					}
					if (($fechaf <= $fechafa and $fechaf2 > $fechafa) && (substr($fechaf, 0, 4) == $agetra)) {
						if (strlen($_POST['cuenta']) > 8) {
							$sqlr = "select distinct comprobante_det.cuenta,(sum(comprobante_det.valdebito)-sum(comprobante_det.valcredito)) as saldof from comprobante_cab,comprobante_det where comprobante_det.tercero='$row[1]' and comprobante_det.cuenta between '$row[0]' and '$row[0]'  and comprobante_det.tipo_comp=comprobante_cab.tipo_comp and  comprobante_det.numerotipo=comprobante_cab.numerotipo  and comprobante_cab.estado='1' and comprobante_cab.tipo_comp='102' " . $condicioninic . " " . $critcons . " AND comprobante_det.centrocosto like '%$_POST[cc]%' group by comprobante_det.cuenta order by comprobante_cab.tipo_comp, comprobante_cab.numerotipo,comprobante_det.id_det ";
							$res2 = mysqli_query($linkbd, $sqlr);
							$rowi2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null;
							$compini = $rowi2[1];
						} else {
							$sqlr = "select distinct comprobante_det.cuenta,(sum(comprobante_det.valdebito)-sum(comprobante_det.valcredito)) as saldof from comprobante_cab,comprobante_det where comprobante_det.tercero='$row[1]' and comprobante_det.cuenta between '$row[0]' and '$row[0]'  and comprobante_det.tipo_comp=comprobante_cab.tipo_comp and  comprobante_det.numerotipo=comprobante_cab.numerotipo  and comprobante_cab.estado='1' and comprobante_cab.tipo_comp='7' " . $condicioninic . " " . $critcons . " AND comprobante_det.centrocosto like '%$_POST[cc]%' group by comprobante_det.cuenta order by comprobante_cab.tipo_comp, comprobante_cab.numerotipo,comprobante_det.id_det ";
							$res2 = mysqli_query($linkbd, $sqlr);
							$rowi2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null;
							$compini = $rowi2[1];
						}
					}
					$saldant = round($compini + $saldoperant, 2);
					$compinicial = $saldant;
					$saldant = $compinicial;
					$ns = $saldant + $row[2] - $row[3];
					$nc = buscacuenta($row[0]);
					echo "
							<tr ondblclick='direccionaAuxiliar(this)'>
								<td class='saludo3'><input type='hidden' name='cuentas[]' value='$row[0]'>$row[0]</td>
								<td class='saludo3'><input type='hidden' name='ncuentas[]' value='$nc'>$nc</td>
								<td class='saludo3'><input type='hidden' name='terceros[]' value='$row[1]'>$row[1]</td>
								<td class='saludo3'><input type='hidden' name='nterceros[]' value='$nt'>$nt</td>
								<td class='saludo3'><input type='hidden' name='saldanteriores[]' value='" . round($saldant, 2) . "'>" . number_format((float) ($saldant ?? 0), 2) . "</td>
								<td class='saludo3'><input type='hidden' name='debitos[]' value='" . round($row[2], 2) . "'>" . number_format((float) ($row[2] ?? 0), 2) . "</td>
								<td class='saludo3'><input type='hidden' name='creditos[]' value='" . round($row[3], 2) . "'>" . number_format((float) ($row[3] ?? 0), 2) . "</td>
								<td class='saludo3'><input type='hidden' name='nuevosaldos[]' value='" . round($ns, 2) . "'>" . number_format((float) ($ns ?? 0), 2) . "</td>
							</tr>";
					unset($lista);
					$lista = [$row[0], $nc, $row[1], $nt, number_format((float) ($saldant ?? 0), 2, ",", ""), number_format((float) ($row[2] ?? 0), 2, ",", ""), number_format((float) ($row[3] ?? 0), 2, ",", ""), number_format((float) ($ns ?? 0), 2, ",", "")];
					fputcsv($Descriptor1, $lista, ";", escape: '\\');
					$sumad += $row[2];
					$sumac += $row[3];
					$saldant = $ns;
					$tsaldant += $compinicial;
				}
				fclose($Descriptor1);
				$ns = $tsaldant + $sumad - $sumac;
				echo "<tr><td colspan='3'></td><td>Totales:</td><td class='saludo1'><input type='hidden' name='totiniciales' value='$tsaldant'>$" . number_format((float) ($tsaldant ?? 0), 2) . "</td><td class='saludo1'><input type='hidden' name='sumadebitos' value='$sumad'>$" . number_format((float) ($sumad ?? 0), 2) . "</td><td class='saludo1'><input type='hidden' name='sumacreditos' value='$sumac'>$" . number_format((float) ($sumac ?? 0), 2) . "</td><td class='saludo1'><input type='hidden' name='totnuevosaldos' value='$ns'>$" . number_format((float) ($ns ?? 0), 2) . "</td></tr>";
				echo "</table>";
			}
			?>
		</div>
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
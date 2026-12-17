<?php
/**
 * RETIRED: Contabilidad > Auxiliar por tercero y cuenta now lives at
 * contabilidad/reportes/auxiliar-tercero-cuenta
 * (app/Http/Controllers/Contabilidad/Reportes/AuxiliarTerceroCuentaController.php,
 * Modules\Contabilidad\AuxiliarTerceroCuenta), which gives the same numbers. Links
 * with ?cuenta=&tercero=&fini=&ffin= are forwarded with the same filters.
 * The code below is kept only as a record. See
 * docs/es/auxiliar-tercero-cuenta.md.
 */
require __DIR__.'/vendor/autoload.php';
$filters = Modules\Contabilidad\AuxiliarTerceroCuenta\AuxiliarTerceroCuentaRequest::fromLegacyLink($_GET);
header('Location: contabilidad/reportes/auxiliar-tercero-cuenta'.($filters === [] ? '' : '?'.http_build_query($filters)));
exit;
?>
<?php

header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
ini_set('max_execution_time', 3600);

require "comun.inc";
require "funciones.inc";
require "conversor.php";
require "validaciones.inc";

$linkbd_v7 = conectar_v7();
$linkbd_v7->set_charset("utf8");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$rutaCSV = "";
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
	<link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />

	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/cssrefresh.js"></script>
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
	<script>
		function pdf() {
			document.form2.action = "pdfauxiliarcuentacon.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function buscatercero(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bt.value = '1';
				document.form2.submit();
			}
		}

		function excell() {
			document.form2.action = "cont-auxiliartercerocuentaexcel_new.php";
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
			var validacion03 = document.getElementById('cuenta').value;
			var validacion04 = document.getElementById('cuenta2').value;
			if ((validacion01.trim() != '') && (validacion02.trim() != '') && validacion03 != '' && validacion04 != '') {
				document.getElementById('oculto').value = '3';
				document.form2.submit()
			} else {
				despliegamodalm('visible', '2', "Falta informacion para poder Generar Balance")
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

        function cargarcsv(ruta) {
			const link = document.createElement('a');
			link.href = ruta;
			link.download = ruta.split('/').pop();
			document.body.appendChild(link);
			link.click();
			document.body.removeChild(link);
		}
        
	</script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'cont']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'cont']); ?>
	<?php
	if (isset($_GET['cuenta']) && isset($_GET['tercero'])) {
		if ($_GET['cuenta'] != '' && $_GET['tercero'] != '') {
			$_POST['tercero'] = $_GET['tercero'];
			$_POST['cuenta'] = $_GET['cuenta'];
			$_POST['cuenta2'] = $_GET['cuenta'];
			$_POST['fecha'] = $_GET['fini'];
			$_POST['fecha2'] = $_GET['ffin'];
			$_POST['bc'] = '1';
			$_POST['bt'] = '1';
			$_POST['bc2'] = '1';
			$_POST['oculto'] = '3';
		}
	}
    $nombreCSV = $_SESSION['usuario'] . "_tercerocuenta_" . time() . ".csv";
    $namearch = "archivos/" . $nombreCSV; // @storage-path
    $rutaCSV = App\Storage::uploads()->url($namearch, download: true);
	?>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<!-- <td colspan="3" class="cinta">
				<a href="cont-auxiliartercerocuenta.php" class="mgbt"><img src="imagenes/add.png" title="Nuevo" /></a>
				<a class="mgbt"><img src="imagenes/guardad.png" /></a>
				<a onClick="generarbal();" class="mgbt"><img src="imagenes/busca.png" title="Buscar" /></a>
				<a onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda" /></a>
				<a onClick="mypop=window.open('cont-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/nv.png" title="Nueva ventana"></a>
				<a onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="tooltip bottom mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a"></a>
				<a onClick="excell()" class="mgbt"><img src="imagenes/excel.png" title="Excel" /></a>
				<a href="<?php echo htmlspecialchars(App\Storage::uploads()->url("archivos/" . $_SESSION['usuario'] . "tercerocuenta$_POST[nivel].csv", download: true)); ?>" download = "<?php echo htmlspecialchars($_SESSION['usuario'] . "tercerocuenta$_POST[nivel].csv"); ?>" target="_blank" class="mgbt"><img src="imagenes/csv.png" title="Csv"></a>
				<a href="cont-auxiliarescontabilidad.php" class="mgbt"><img src="imagenes/iratras.png" title="Atr&aacute;s"></a>
			</td> -->
		</tr>
	</table>

    <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
    	<div class="d-flex">
		<button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" onClick="window.location.href='cont-auxiliartercerocuenta.php'">
			<span>Nuevo</span>
			<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
				<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z" />
			</svg>
		</button>
		<button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" onClick="mypop=window.open('info-principal.php','',''); mypop.focus();">
			<span>Nueva ventana</span>
			<svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
				<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z" />
			</svg>
		</button>
        <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" onClick="excell()">
			<span>Exportar Excel</span>
            <svg class="fill-black group-hover:fill-white w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512"><!--!Font Awesome Free 6.5.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc. -->
                <path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z" />
            </svg>
		</button>
		<button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" onClick="cargarcsv('<?php echo htmlspecialchars($rutaCSV); ?>')">
			<span>Exportar csv</span>
			<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
				<path d="M230-360h120v-60H250v-120h100v-60H230q-17 0-28.5 11.5T190-560v160q0 17 11.5 28.5T230-360Zm156 0h120q17 0 28.5-11.5T546-400v-60q0-17-11.5-31.5T506-506h-60v-34h100v-60H426q-17 0-28.5 11.5T386-560v60q0 17 11.5 30.5T426-456h60v36H386v60Zm264 0h60l70-240h-60l-40 138-40-138h-60l70 240ZM160-160q-33 0-56.5-23.5T80-240v-480q0-33 23.5-56.5T160-800h640q33 0 56.5 23.5T880-720v480q0 33-23.5 56.5T800-160H160Zm0-80h640v-480H160v480Zm0 0v-480 480Z" />
			</svg>
		</button>
		
		<button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" onClick="location.href='cont-auxiliarescontabilidad.php'">
			<span>Atrás</span>
			<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
				<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z" />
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
	<form name="form2" method="post" action="cont-auxiliartercerocuenta.php">
		<input type="hidden" name="valfocus" id="valfocus" value="0" />
		<?php
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
		?>
		<table align="center" class="inicio">
			<tr>
				<td class="titulos" colspan="10" style='width:93%'>.: Auxilar por Tercero x Cuenta</td>
				<td class="cerrar" style='width:7%'><a href="cont-principal.php">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td style='width:10%' class="saludo1">Tercero:</td>
				<td style='width:11%'><input type="text" id="tercero" name="tercero" style='width:70%' onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="buscatercero(event)" value="<?php echo $_POST['tercero'] ?>" onClick="document.getElementById('tercero').focus();document.getElementById('tercero').select();">&nbsp;<a href="#" onClick="despliegamodal2('visible','1');"><img src="imagenes/find02.png" style="width:20px"></a></td>
				<td style='width:25%' colspan="2"><input style='text-transform:uppercase;width:98%' name="ntercero" type="text" id="ntercero" value="<?php echo $_POST['ntercero'] ?>" readonly></td>
				<td class="saludo1" style='width:10%'>Centro Costo:</td>
				<td colspan="3">
					<select name="cc" id="cc" onKeyUp="return tabular(event,this)">
						<option value="">Seleccione...</option>
						<?php
						$sqlr = "select *from centrocosto where estado='S'";
						$res = mysqli_query($linkbd_v7, $sqlr);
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
				<td class="saludo1">Cuenta inicial:</td>
				<td><input type="text" id="cuenta" name="cuenta" style='width:70%' onKeyPress="javascript:return solonumeros(event)"
						onKeyUp="return tabular(event,this)" onBlur="buscacta(event)" value="<?php echo $_POST['cuenta'] ?>" onClick="document.getElementById('cuenta').focus();document.getElementById('cuenta').select();">&nbsp;<a href="#" onClick="despliegamodal2('visible','2');"><img src="imagenes/find02.png" style="width:20px"></a></td>
				<td colspan="2"><input id="ncuenta" name="ncuenta" type="text" value="<?php echo $_POST['ncuenta'] ?>" style='width:98%;text-transform:uppercase' readonly></td>
				<td class="saludo1">Cuenta final:</td>
				<td><input type="text" id="cuenta2" name="cuenta2" style='width:80%' onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="buscacta2(event)" value="<?php echo $_POST['cuenta2'] ?>" onClick="document.getElementById('cuenta2').focus();document.getElementById('cuenta2').select();">&nbsp;<a href="#" onClick="despliegamodal2('visible','3');"><img src="imagenes/find02.png" style="width:20px"></a></td>
				<td style="width:25%;"><input id="ncuenta2" name="ncuenta2" type="text" value="<?php echo $_POST['ncuenta2'] ?>" style='width:98%;text-transform:uppercase' readonly></td>
			</tr>
			<tr>
				<td class="saludo1">Fecha Inicial:</td>
				<td style="width:10%">
					<input name="fecha" type="text" id="fc_1198971545" title="YYYY-MM-DD" value="<?php echo $_POST['fecha']; ?>" onchange="" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)" style="width:70%" maxlength="10">&nbsp;<a href="#" onClick="displayCalendarFor('fc_1198971545');" title="Calendario">
						<img src="imagenes/calendario04.png" align="absmiddle" style="width:20px;">
					</a>
				</td>
				<td style="width:10%" class="saludo1">Fecha Final: </td>
				<td style="width:10%"><input name="fecha2" type="text" id="fc_1198971546" title="YYYY-MM-DD" value="<?php echo $_POST['fecha2']; ?>" onchange="" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" style="width:70%" maxlength="10">&nbsp;<a href="#" onClick="displayCalendarFor('fc_1198971546');" title="Calendario"><img src="imagenes/calendario04.png" align="absmiddle" style="width:20px;"></a></td>
				<td><input type="button" name="generar" value="Generar" onClick="generarbal();"></td>
			</tr>
		</table>
		<input type="hidden" name="bt" id="bt" value="0">
		<input type="hidden" name="bc" id="bc" value="0">
		<input type="hidden" name="bc2" id="bc2" value="0">
		<input type="hidden" name="oculto" id="oculto" value="3">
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
				echo "<script>document.getElementById('ncuenta2').value='$nresul';</script>";
			} else {
				$_POST['ncuenta2'] = "";
				echo "<script>document.getElementById('valfocus').value='3';despliegamodalm('visible','2','Cuenta Incorrecta');</script>";
			}
		}
		if ($_POST['bt'] == '1') {
			$nresul = buscatercero($_POST['tercero']);
			if ($nresul != '') {
				echo "<script>document.getElementById('ntercero').value='$nresul'; generarbal1();</script>";
			} else {
				echo "<script>document.getElementById('valfocus').value='1';despliegamodalm('visible','2','Tercero Incorrecto');</script>";
			}
		}
		?>
		<div class="subpantallac5" style="height:56%; width:99.6%; overflow-x:hidden;">
			<?php
			//**** para sacar la consulta del balance se necesitan estos datos ********
			//**** nivel, mes inicial, mes final, cuenta inicial, cuenta final, cc inicial, cc final
			$oculto = $_POST['oculto'];
			if ($_POST['oculto'] == "3") {
				$sumad = 0;
				$sumac = 0;
				/* ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST['fecha'],$fecha);
                        $fechaf=$fecha[3]."-".$fecha[2]."-".$fecha[1];
						$agetra=$fecha[0]; */
				$fecha = explode("-", $_POST['fecha']);
				$fechaf = $fecha[0] . "-" . $fecha[1] . "-" . $fecha[2];
				$agetra = $fecha[0];

				$fechafa2 = mktime(0, 0, 0, $fecha[1], $fecha[2], $fecha[0]);
				$f1 = $fechafa2;
				$fecha = explode("-", $_POST['fecha2']);
				$fechaf2 = $fecha[0] . "-" . $fecha[1] . "-" . $fecha[2];
				$f2 = mktime(0, 0, 0, $fecha[2], $fecha[1], $fecha[3]);

				$fechafa = $agetra . "-01-01";

				$fechafa2 = date('Y-m-d', $fechafa2 - ((24 * 60 * 60)));

				/* $fechafa2=mktime(0,0,0,$fecha[2],$fecha[1],$fecha[3]);
                        ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST['fecha2'],$fecha);
                        $fechaf2=$fecha[3]."-".$fecha[2]."-".$fecha[1];
                        $fechafa=$vigusu."-01-01";
                        $fechafa2=date('Y-m-d',$fechafa2-((24*60*60))); */

				$critcons = " and comprobante_det.tipo_comp <> 19 ";

				$inicial = 0;
				$saldant = 0;
				$compinicial = 0;
				$sqlr = "select distinct comprobante_det.cuenta,(sum(comprobante_det.valdebito)-sum(comprobante_det.valcredito)) as saldof from comprobante_cab,comprobante_det where comprobante_det.tercero='$_POST[tercero]' and comprobante_det.cuenta between '$_POST[cuenta]' and '$_POST[cuenta2]' and  comprobante_cab.fecha between '' and '$fechafa2' and comprobante_det.tipo_comp=comprobante_cab.tipo_comp and  comprobante_det.numerotipo=comprobante_cab.numerotipo  and comprobante_cab.estado='1' and comprobante_cab.tipo_comp<>'7' " . $critcons . " AND comprobante_det.centrocosto like '%$_POST[cc]%' group by comprobante_det.cuenta order by comprobante_cab.tipo_comp, comprobante_cab.numerotipo,comprobante_det.id_det";
				$res = mysqli_query($linkbd_v7, $sqlr);
				$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
				$inicial = $row[1];
				$condicioninic = "";
				$condicioninic2 = "";
				$compini = 0;
				if ((substr($fechaf, 0, 4) == $agetra)) {
					$condicioninic = "  and YEAR(comprobante_cab.fecha)= '" . substr($fechaf, 0, 4) . "'";
					$condicioninic2 = "  and comprobante_cab.tipo_comp <> '7'";
				}

				if (($fechaf <= $fechafa and $fechaf2 > $fechafa) && (substr($fechaf, 0, 4) == $agetra)) {
					if (strlen($_POST['cuenta']) > 8) {
						$sqlr = "select distinct comprobante_det.cuenta,(sum(comprobante_det.valdebito)-sum(comprobante_det.valcredito)) as saldof from comprobante_cab,comprobante_det where comprobante_det.tercero='$_POST[tercero]' and comprobante_det.cuenta between '$_POST[cuenta]' and '$_POST[cuenta2]' and comprobante_det.tipo_comp=comprobante_cab.tipo_comp and  comprobante_det.numerotipo=comprobante_cab.numerotipo  and comprobante_cab.estado='1' and comprobante_cab.tipo_comp='7' " . $condicioninic . " " . $critcons . " AND comprobante_det.centrocosto like '%$_POST[cc]%'  group by comprobante_det.cuenta order by comprobante_cab.tipo_comp, comprobante_cab.numerotipo,comprobante_det.id_det ";
						$res = mysqli_query($linkbd_v7, $sqlr);
						$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
						$compini = $row[1];
					}
				}
				$compinicial = $compini + $inicial;
				$saldant = $compinicial;
				echo "<table class='inicio' ><tr><td colspan='9' class='titulos'>Auxiliar por Cuenta</td></tr>";
				$nc = buscatercero($_POST['tercero']);
				echo "<tr><td class='titulos2'>Tercero:</td><td class='titulos2' >Nombre Tercero</td></tr><tr><td class='saludo3'>$_POST[tercero]</td><td class='saludo3' style='text-transform:uppercase'>$nc</td></tr></table>";
				echo "<table class='inicio' ><tr><td colspan='12' class='titulos'>Auxiliar por Tercero<input type='hidden' name='saldoinicial' value='$compinicial'></td></tr>";
				echo "
						<tr>
							<td class='titulos2'>Fecha</td>
							<td class='titulos2'>Tipo Comp</td>
							<td class='titulos2'>No Comp</td>
							<td class='titulos2'>CC</td>
							<td class='titulos2'>Cuenta</td>
							<td class='titulos2'>Nom Cuenta</td>
							<td class='titulos2'>Tercero</td>
							<td class='titulos2'>Detalle</td>
							<td class='titulos2'>Saldo Ant.</td>
							<td class='titulos2'>Debito</td>
							<td class='titulos2'>Credito</td>
							<td class='titulos2'>Nuevo Saldo</td>
						</tr>";
                
                //$_SESSION['csv_actual'] = $nombreCSV;
				$Descriptor1 = fopen('php://temp', 'w+');
				$lista = ['FECHA', 'TIPO COMP', 'No COMP', 'CC', 'CUENTA', 'NOM CUENTA', 'TERCERO', 'DETALLE', 'SALDO ANT', 'DEBITO', 'CREDITO', 'SALDO'];
				fputcsv($Descriptor1, $lista, ";", escape: '\\');
				$sqlr = "SELECT distinct * FROM comprobante_cab, comprobante_det WHERE comprobante_det.tercero LIKE '%$_POST[tercero]%' and  comprobante_cab.fecha between 	'" . $_POST['fecha'] . "' and '" . $_POST['fecha2'] . "' and comprobante_det.tipo_comp=comprobante_cab.tipo_comp and  comprobante_det.numerotipo=comprobante_cab.numerotipo and comprobante_det.cuenta between '$_POST[cuenta]' and '$_POST[cuenta2]'  and comprobante_cab.estado='1' and comprobante_cab.tipo_comp<>'7' AND comprobante_det.centrocosto like '%$_POST[cc]%' GROUP BY comprobante_det.id_det order by comprobante_cab.fecha, comprobante_cab.tipo_comp, comprobante_cab.numerotipo,comprobante_det.id_det";
				$res = mysqli_query($linkbd_v7, $sqlr);
				while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
					$sqlrup = "update comprobante_det set centrocosto='04' where tercero='$_POST[tercero]' and tipo_comp<>1";
					$sqlr = "select *from tipo_comprobante where codigo=$row[2]";
					$res2 = mysqli_query($linkbd_v7, $sqlr);
					$row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null;
					$nt = buscatercero($row[13]);
					$nc = buscacuenta($row[12]);
					$ns = $saldant + $row[17] - $row[18];
					echo "
							<tr>
								<td class='saludo3'>
									<input type='hidden' name='fechas[]' value='$row[3]'>
									$row[3]
								</td>
								<td class='saludo3'>
									<input type='hidden' name='tipocomps[]' value='$row2[1]'>
									$row2[1]
								</td>
								<td class='saludo3'>
									<input type='hidden' name='ncomps[]' value='$row[1]'>
									$row[1]
								</td>
								<td class='saludo3'>
									<input type='hidden' name='ccs[]' value='$row[14]'>
									$row[14]
								</td>
								<td class='saludo3'>
									<input type='hidden' name='cuentas[]' value='$row[12]'>
									$row[12]
								</td>
								<td class='saludo3'>
									<input type='hidden' name='ncuentas[]' value='$nc'>
									$nc
								</td>
								<td class='saludo3'>
									<input type='hidden' name='terceros[]' value='$row[13]'>
									<input type='hidden' name='nterceros[]' value='$nt'>
									$nt
								</td>
								<td class='saludo3'>
									<input type='hidden' name='detalles[]' value='$row[15]'>
									$row[15]
								</td>
								<td class='saludo3'>
									<input type='hidden' name='saldanteriores[]' value='$saldant'>
									" . number_format((float) ($saldant ?? 0), 2) . "
								</td>
								<td class='saludo3'>
									<input type='hidden' name='debitos[]' value='$row[17]'>
									" . number_format((float) ($row[17] ?? 0), 2) . "
								</td>
								<td class='saludo3'>
									<input type='hidden' name='creditos[]' value='$row[18]'>
									" . number_format((float) ($row[18] ?? 0), 2) . "
								</td>
								<td class='saludo3'>
									<input type='hidden' name='nuevosaldos[]' value='$ns'>
									" . number_format((float) ($ns ?? 0), 2) . "
								</td>
							</tr>";
					$sumad += $row[17];
					$sumac += $row[18];
					$saldant = $ns;
					unset($lista);
					$lista = [$row[3], $row2[1], $row[1], $row[14], $row[12], $nc, $nt, $row[15], number_format((float) ($saldant ?? 0), 2, ",", ""), number_format((float) ($row[17] ?? 0), 2, ",", ""), number_format((float) ($row[18] ?? 0), 2, ",", ""), number_format((float) ($ns ?? 0), 2, ",", "")];
					fputcsv($Descriptor1, $lista, ";", escape: '\\');
				}
				App\Storage::uploads()->writeStream($namearch, $Descriptor1);
				fclose($Descriptor1);
				$ns = $compinicial + $sumad - $sumac;
				echo "<tr><td colspan='7'></td><td>Totales:</td><td class='saludo1'><input type='hidden' name='totiniciales' value='$compinicial'>$" . number_format((float) ($compinicial ?? 0), 2) . "</td><td class='saludo1'><input type='hidden' name='sumadebitos' value='$sumad'>$" . number_format((float) ($sumad ?? 0), 2) . "</td><td class='saludo1'><input type='hidden' name='sumacreditos' value='$sumac'>$" . number_format((float) ($sumac ?? 0), 2) . "</td><td class='saludo1'><input type='hidden' name='totnuevosaldos' value='$ns'>$" . number_format((float) ($ns ?? 0), 2) . "</td></tr>";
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
	<script>
		jQuery(function($) {
			var cuenta = "<?php echo $_GET['cuenta']; ?>";
			if (cuenta != '' && cuenta != null) {
				$('input[name=generar]').click();
			}


		});
	</script>
	</div>
	</div>
</body>

</html>
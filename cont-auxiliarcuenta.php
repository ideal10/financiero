<?php
/**
 * RETIRED: Contabilidad > Auxiliar por cuenta now lives at
 * contabilidad/reportes/auxiliar-cuenta (app/Http/Controllers/Contabilidad/Reportes/AuxiliarCuentaController.php,
 * Modules\Contabilidad\AuxiliarCuenta), which gives the same numbers. About twenty
 * screens link here with ?cod=&fec=dd/mm/yyyy&fec1=dd/mm/yyyy; this page
 * forwards them with the same filters (the new screen opens with Resumido and
 * Sin reversión checked, as this one did). The code below is kept only as a
 * record. See docs/es/balance-prueba.md.
 */
require __DIR__.'/vendor/autoload.php';
$filters = Modules\Contabilidad\AuxiliarCuenta\AuxiliarCuentaRequest::fromLegacyLink($_GET);
header('Location: contabilidad/reportes/auxiliar-cuenta'.($filters === [] ? '' : '?'.http_build_query($filters)));
exit;
?>
<?php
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
		//************* ver reporte ************
		//***************************************
		function verep(idfac) {
			document.form1.oculto.value = idfac;
			document.form1.submit();
		}
		//************* genera reporte ************
		//***************************************
		function genrep(idfac) {
			document.form2.oculto.value = idfac;
			document.form2.submit();
		}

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

		function excell() {
			document.form2.action = "cont-auxiliarcuentaexcel_new.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function excell2() {
			document.form2.action = "cont-auxiliarcuentaexcel.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function auxiliarcuentatercero() {
			var cell = document.form2.cuenta.value;
			var fech = document.form2.fecha.value;
			var fech1 = document.form2.fecha2.value;
			window.open("cont-auxiliarcuentatercero.php?cod=" + cell + "&fec=" + fech + "&fec1=" + fech1);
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
			<button type="button" onclick="location.href='cont-auxiliarcuenta.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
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
			<button type="button" onClick="excell2()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel Ant</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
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
	<form name="form2" method="post" action="cont-auxiliarcuenta.php">
		<!-- Valores por defecto para checkboxes: 0 será sobreescrito por 1 si el checkbox está chequeado -->
		<input type="hidden" name="resumido" value="0">
		<input type="hidden" name="sinReversion" value="0">
		<?php
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
		if (isset($_GET['cod'])) {
			if (!empty($_GET['cod'])) {
				$_POST['cuenta'] = $_GET['cod'];
				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_GET['fec'], $fecha);
				$_POST['fecha'] = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_GET['fec1'], $fecha1);
				$_POST['fecha2'] = $fecha1[3] . "-" . $fecha1[2] . "-" . $fecha1[1];
				$_POST['bc'] = '1';
			}
		}
		if ($_POST['consolidado'] == '') {
			$chkcomp = ' ';
		} else {
			$chkcomp = ' checked ';
		}
		if ($_POST['cierre'] == '') {
			$chkcierre = ' ';
		} else {
			$chkcierre = ' checked ';
		}
		if ($_POST['bc'] == '1') {
			$nresul = buscacuenta($_POST['cuenta']);
			if ($nresul != '') {
				$_POST['ncuenta'] = $nresul;
			} else {
				$_POST['ncuenta'] = "";
			}
		}

		// Normalizar valores de checkboxes: por defecto 1 (marcado) si no viene POST
		$resumido_val = $_POST['resumido'] ?? 1;
		if ($resumido_val == 1) {
			$chk = " checked";
		} else {
			$chk = " ";
		}

		$sinReversion_val = $_POST['sinReversion'] ?? 1;
		$checkRev = $sinReversion_val == '1' ? 'checked' : '';
		?>
		<table align="center" class="inicio">
			<tr>
				<td class="titulos" colspan="10">.: Auxilar por Cuenta</td>
				<td class="cerrar" style="width:7%;"><a href="cont-principal.php">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:2.3cm;">Cuenta:</td>
				<td valign="middle" style="width:17%;"><input type="text" name="cuenta" id="cuenta" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="buscacta(event)" value="<?php echo $_POST['cuenta'] ?>" onClick="document.getElementById('cuenta').focus();document.getElementById('cuenta').select();" style="width:80%;" />&nbsp;<a href="#" onClick="mypop=window.open('cuentas-ventana.php','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=700px,height=500px');mypop.focus();"><img src="imagenes/buscarep.png"></a></td>
				<td colspan="2"><input type="text" name="ncuenta" id="ncuenta" value="<?php echo $_POST['ncuenta'] ?>" style="width:98%;" readonly></td>
				<td class="saludo1" style="width:10%;">Fecha Inicial:</td>
				<td style="width:10%;" colspan="2"><input name="fecha" type="text" id="fc_1198971545" title="YYYY-MM-DD" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return 	tabular(event,this) " onchange="" onKeyDown="mascara(this,'/',patron,true)" style="width:80%;"> <a href="#" onClick="displayCalendarFor('fc_1198971545');"><img src="imagenes/calendario04.png" style="width:20px" align="absmiddle" border="0"></a>
				</td>
				<td class="saludo1" style="width:2cm;">Fecha Final: </td>
				<td style="width:10%;"><input name="fecha2" type="text" id="fc_1198971546" title="YYYY-MM-DD" onchange="" value="<?php echo $_POST['fecha2']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" style="width:80%;"> <a href="#" onClick="displayCalendarFor('fc_1198971546');"><img src="imagenes/calendario04.png" align="absmiddle" border="0" style="width:20px"></a>
				</td>
				<td style="width:5%"><input type="hidden" style="width:20%;"></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:2.3cm;">Centro Costo:</td>
				<td>
					<select name="cc" onKeyUp="return tabular(event,this)" style="width:96%;">
						<option value="">Seleccione...</option>
						<?php
						$sqlr = "SELECT * FROM centrocosto WHERE estado='S'";
						$res = mysqli_query($linkbd, $sqlr);
						while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
							if ($row[0] == $_POST['cc']) {
								echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>
				<td class="saludo1" style="width:2.5cm;"> Consolidado&nbsp;
					<input type="checkbox" class="defaultcheckbox" name="consolidado" id="consolidado" value="1" <?php echo $chkcomp ?>>
				</td>
				<td class="saludo1" style="width:2.5cm;">Cierre
					<input type="checkbox" class="defaultcheckbox" name="cierre" id="cierre" value="1" <?php echo $chkcierre ?>>
				</td>

				<td><input type="button" name="generar" value="Generar" onClick="document.form2.submit()"> <a href="#" onClick="auxiliarcuentatercero();" class="mgbt"><img src="imagenes/cuenta_tercero.png" title="Auxiliar por Cuenta y Tercero" /></a></td>

				<td class="saludo1">Resumido</td>
				<td>
					<input id="resumido" type="checkbox" name="resumido" value="1" onClick="" <?php echo $chk; ?>>
				</td>
				<td class="saludo1">Sin Reversion</td>
				<td>
					<input id="sinReversion" type="checkbox" name="sinReversion" value="1" onClick="" <?php echo $checkRev;  ?>>
				</td>
			</tr>
		</table>
		<input type="hidden" value="0" name="bc">
		<input name="oculto" type="hidden" value="1">
		<?php
		$cuentav = [];
		$sqlr1 = "SELECT cuentacentral FROM contcuentashomologacion WHERE cuentaexterna='$_POST[cuenta]'";
		$rs = mysqli_query($linkbd, $sqlr1);
		while ($row = $rs instanceof \mysqli_result ? mysqli_fetch_row($rs) : null) {
			$cuentav[] = $row[0];
		}
		if ($_POST['bc'] == '1') {
			$nresul = buscacuenta($_POST['cuenta']);
			if ($nresul != '') {
				$_POST['ncuenta'] = $nresul;
				echo "<script>document.form2.fecha.focus();document.form2.fecha.select();</script>";
			} else {
				$_POST['ncuenta'] = "";
				echo "<script>alert('Cuenta Incorrecta');document.form2.cuenta.focus();document.form2.cuenta.value='';</script>";
			}
		}
		?>
		<div class="subpantallac5">
			<?php
			//**** para sacar la consulta del balance se necesitan estos datos ********
			//**** nivel, mes inicial, mes final, cuenta inicial, cuenta final, cc inicial, cc final
			$oculto = $_POST['oculto'];
			if ($_POST['oculto']) {
				if ($_POST['consolidado'] == '1') {
					$critcons = " ";
				} else {
					$critcons = " and comprobante_det.tipo_comp <> 19 ";
				}
				if ($_POST['consolidado'] != '1') {
					$critcons2 = "";
					if ($_POST['tipocc'] == 'N') {
						$critcons2 = "";
					} else {
						$sqlrcc = "select id_cc from centrocosto where entidad='N'";
						$rescc = mysqli_query($linkbd, $sqlrcc);
						while ($rowcc = $rescc instanceof \mysqli_result ? mysqli_fetch_row($rescc) : null) {
							$critcons2 .= " and comprobante_det.centrocosto <> '$rowcc[0]' ";
						}
					}
				}
				$sumad = 0;
				$sumac = 0;
				/*	ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST[fecha],$fecha);
					$fechaf=$fecha[3]."-".$fecha[2]."-".$fecha[1];
						$agetra=$fecha[3];
					$fechafa2=mktime(0,0,0,$fecha[2],$fecha[1],$fecha[3]);
					ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST[fecha2],$fecha);
					$fechaf2=$fecha[3]."-".$fecha[2]."-".$fecha[1];
					$fechafa=$agetra."-01-01";
					$fechafa2=date('Y-m-d',$fechafa2-((24*60*60)));
					*/
				if ($_POST['cierre'] == '1') {
					$critconscierre = " ";
				} else {
					$critconscierre = " and det.tipo_comp <> 13 ";
				}
				$fecha = explode("-", $_POST['fecha']);
				$fechaf = $fecha[0] . "-" . $fecha[1] . "-" . $fecha[2];
				$agetra = $fecha[0];
				$fechafa2 = mktime(0, 0, 0, $fecha[1], $fecha[2], $fecha[0]);
				$f1 = $fechafa2;
				$fecha = explode("-", $_POST['fecha2']);
				$fechaf2 = $fecha[0] . "-" . $fecha[1] . "-" . $fecha[2];
				$f2 = mktime(0, 0, 0, $fecha[1], $fecha[2], $fecha[0]);
				//********** calcular saldo inicial ***********
				$fechafa = $agetra . "-01-01";
				//$fechafa2=mktime(0,0,0,$fecha[2],$fecha[1],$fecha[3]);
				//$diasfa2=($fechafa2/(24*60*60))-1;
				//$diasfa2=floor($diasfa2);
				$fechafa2 = date('Y-m-d', $fechafa2 - ((24 * 60 * 60)));
				$inicial = 0;
				$saldant = 0;
				$compinicial = 0;
				$compini = 0;
				/*	$sqlr="select distinct comprobante_det.cuenta,(sum(comprobante_det.valdebito)-sum(comprobante_det.valcredito)) as saldof from comprobante_cab,comprobante_det where comprobante_det.cuenta='$_POST[cuenta]' and  comprobante_cab.fecha between '$fechafa' and '$fechafa2' and comprobante_det.tipo_comp=comprobante_cab.tipo_comp and  comprobante_det.numerotipo=comprobante_cab.numerotipo  and comprobante_cab.estado='1' and comprobante_cab.tipo_comp<>'7'  ".$critcons." and comprobante_det.cuenta!='' group by comprobante_det.cuenta order by comprobante_cab.tipo_comp, comprobante_cab.numerotipo,comprobante_det.id_det";
						$sqlr="select  comprobante_det.cuenta,(sum(comprobante_det.valdebito)-sum(comprobante_det.valcredito)) as saldof from comprobante_cab,comprobante_det where comprobante_det.cuenta='$_POST[cuenta]' and  comprobante_cab.fecha between '' and '$fechaf' and comprobante_det.tipo_comp=comprobante_cab.tipo_comp and  comprobante_det.numerotipo=comprobante_cab.numerotipo  and comprobante_cab.estado='1' and comprobante_det.cuenta!=''  ".$critcons." group by comprobante_det.cuenta order by comprobante_cab.tipo_comp, comprobante_cab.numerotipo,comprobante_det.id_det";
  					 $res=mysql_query($sqlr,$linkbd);
					$row =mysql_fetch_row($res);
    				$inicial=$row[1];
					echo "ft: ".substr($fechaf,0,4)." aget".$agetra;*/
				$condicioninic = "";
				$condicioninic2 = "";
				if ((substr($fechaf, 0, 4) == $agetra)) {
					//$condicioninic= "AND YEAR(comprobante_cab.fecha)= '".substr($fechaf,0,4)."'";
					$condicioninic2 = "AND comprobante_cab.tipo_comp <> '7'";
				}
				//echo $condicioninic;
				$cuentanterior = '';
				for ($j = 0; $j < count($cuentav); $j++) {
					$cuentanterior = $cuentanterior . " OR comprobante_det.cuenta='$cuentav[$j]'";
				}

				//if(($fechaf <= $fechafa and $fechaf2 > $fechafa) && (substr($fechaf,0,4)==$agetra))
				//{

				if (strlen($_POST['cuenta']) > 8) {
					$sqlr = "SELECT comprobante_det.cuenta,(sum(comprobante_det.valdebito)-sum(comprobante_det.valcredito)) as saldof FROM comprobante_cab,comprobante_det where comprobante_det.cuenta='$_POST[cuenta]' and  comprobante_det.tipo_comp=comprobante_cab.tipo_comp AND comprobante_det.numerotipo=comprobante_cab.numerotipo  and comprobante_cab.estado='1' AND comprobante_cab.tipo_comp='102' $condicioninic $critcons $critcons2 AND comprobante_det.centrocosto like '%$_POST[cc]%' AND comprobante_det.cuenta!='' GROUP BY comprobante_det.cuenta  ORDER BY comprobante_cab.tipo_comp, comprobante_cab.numerotipo,comprobante_det.id_det ";
					//echo $sqlr;
					$res = mysqli_query($linkbd, $sqlr);
					$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
					$compini = $row[1];
				}

				//}
				//echo $sqlr;
				/*	 $sqlr="select distinct comprobante_det.cuenta,(sum(comprobante_det.valdebito)-sum(comprobante_det.valcredito)) as saldof from comprobante_cab,comprobante_det where comprobante_det.cuenta='$_POST[cuenta]' and comprobante_det.tipo_comp=comprobante_cab.tipo_comp and  comprobante_det.numerotipo=comprobante_cab.numerotipo  and comprobante_cab.estado='1' and comprobante_cab.tipo_comp='7' ".$critcons." group by comprobante_det.cuenta order by comprobante_cab.tipo_comp, comprobante_cab.numerotipo,comprobante_det.id_det ";
					$res=mysql_query($sqlr,$linkbd);
					$row =mysql_fetch_row($res);
					$compinicial=$row[1]+$inicial;
   				 	$compinicial=$inicial;
					$saldant=$compinicial;*/
				$sqlr = "select  comprobante_det.cuenta,(sum(comprobante_det.valdebito)-sum(comprobante_det.valcredito)) as saldof from comprobante_cab,comprobante_det where comprobante_det.cuenta='$_POST[cuenta]' and  comprobante_cab.fecha between '' and '$fechafa2' and comprobante_det.tipo_comp=comprobante_cab.tipo_comp and (comprobante_det.valdebito > 0 OR comprobante_det.valcredito > 0) AND comprobante_det.numerotipo=comprobante_cab.numerotipo and comprobante_cab.tipo_comp <> '102' and comprobante_cab.tipo_comp <> '100' and comprobante_cab.tipo_comp <> '101' and comprobante_cab.tipo_comp <> '103' and comprobante_cab.tipo_comp <> '104' and  comprobante_cab.estado='1'  $critcons $critcons2 AND comprobante_det.centrocosto like '%$_POST[cc]%' and comprobante_det.cuenta!='' order by comprobante_cab.tipo_comp, comprobante_cab.numerotipo,comprobante_det.id_det";
				$res = mysqli_query($linkbd, $sqlr);
				$saldoperant = 0;
				while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
					$saldoperant = $row[1];
				}
				//echo $saldoperant;
				/*if($compini < 0)
					{
						$saldant=round($saldoperant+$compini,2);
					}
					else
					{
						$saldant=round($saldoperant-$compini,2);
					}*/
				$saldant = round($compini + $saldoperant, 2);
				$compinicial = $saldant;
				//$_POST[saldofin]=$_POST[saldoini];
				$nc = buscacuenta($_POST['cuenta']);
				echo "
					<table class='inicio' >
						<tr><td colspan='9' class='titulos'>Auxiliar por Cuenta</td></tr>
  						<tr>
							<td class='titulos2'>Cuenta:</td>
							<td class='titulos2' >Nombre Cuenta</td>
						</tr>
						<tr>
							<td class='saludo3'>$_POST[cuenta]</td>
							<td class='saludo3' ><input type='hidden' name='ncuenta' value='$nc'>$nc</td>
						</tr>
					</table>
					<table class='inicio' >
						<tr><td colspan='10' class='titulos'>Auxiliar por Cuenta<input type='hidden' name='saldoinicial' value='$compinicial'></td></tr>
						<tr>
							<td class='titulos2'>Fecha</td>
							<td class='titulos2'>Tipo Comp</td>
							<td class='titulos2'>No Comp</td>
							<td class='titulos2'>CC</td>
							<td class='titulos2'>Tercero</td>
							<td class='titulos2'>Detalle</td>
							<td class='titulos2'>Saldo Ant.</td>
							<td class='titulos2'>Debito</td>
							<td class='titulos2'>Credito</td>
							<td class='titulos2'>Nuevo Saldo</td>
						</tr>";

				if ($_POST['consolidado'] == '1') {
					$critcons = " ";
				} else {
					$critcons = " and det.tipo_comp <> 19 ";
				}
				if ($_POST['consolidado'] != '1') {
					$critcons2 = "";
					if ($_POST['tipocc'] == 'N') {
						$critcons2 = "";
					} else {
						$sqlrcc = "select id_cc from centrocosto where entidad='N'";
						$rescc = mysqli_query($linkbd, $sqlrcc);
						while ($rowcc = $rescc instanceof \mysqli_result ? mysqli_fetch_row($rescc) : null) {
							$critcons2 .= " and det.centrocosto <> '$rowcc[0]' ";
						}
					}
				}
				$vigFec = explode('-', $fechaf);

				$docReversados = [];
				//Validar comprobantes de reversion
				if (\App\LegacyNumber::of($_POST['sinReversion']) == 1) {
					//buscar los comprobantes revesados con sus pares

					$sqrlRev = "SELECT tipo_comp, numerotipo FROM comprobante_cab WHERE tipo_comp > 2000 AND fecha between '$fechaf' AND '$fechaf2' AND estado = '1' ORDER BY tipo_comp, numerotipo";
					$resRev = mysqli_query($linkbd, $sqrlRev);
					while ($rowRev = $resRev instanceof \mysqli_result ? mysqli_fetch_row($resRev) : null) {
						array_push($docReversados, "{$rowRev[0]} {$rowRev[1]}");
						array_push($docReversados, ($rowRev[0] - 2000) . " " . $rowRev[1]);
					}
				}

				$condicionRev = " AND det.id_comp NOT IN ('" . implode("','", $docReversados) . "') ";
				//echo $vigFec[0];
				$condicionIni = "";
				if ($vigFec[0] > 2017) {
					$condicionIni = "AND cab.tipo_comp<>'7'";
				}
				if (\App\LegacyNumber::of($_POST['resumido']) == 1) {
					$sqlr = "SELECT cab.numerotipo, cab.tipo_comp, cab.fecha, cab.concepto, det.cuenta, det.tercero, det.centrocosto, det.detalle, sum(det.valdebito), sum(det.valcredito) FROM comprobante_cab cab,comprobante_det det WHERE det.cuenta='$_POST[cuenta]' AND  cab.fecha BETWEEN '$fechaf' AND '$fechaf2' AND det.tipo_comp=cab.tipo_comp AND det.numerotipo=cab.numerotipo  AND cab.estado='1' $condicionRev $condicionIni AND cab.tipo_comp<>'102' AND cab.tipo_comp<>'103' AND cab.tipo_comp<>'101' $critcons $critcons2 $critconscierre AND det.centrocosto LIKE '%$_POST[cc]%' AND det.cuenta!='' GROUP BY cab.numerotipo, cab.tipo_comp ORDER BY cab.fecha asc ";
				} else {
					$sqlr = "SELECT cab.numerotipo, cab.tipo_comp, cab.fecha, cab.concepto, det.cuenta, det.tercero, det.centrocosto, det.detalle, det.valdebito, det.valcredito FROM comprobante_cab cab,comprobante_det det WHERE det.cuenta='$_POST[cuenta]' AND  cab.fecha BETWEEN '$fechaf' AND '$fechaf2' AND det.tipo_comp=cab.tipo_comp AND det.numerotipo=cab.numerotipo  AND cab.estado='1' $condicionRev $condicionIni AND cab.tipo_comp<>'102' AND cab.tipo_comp<>'103' AND cab.tipo_comp<>'101' $critcons $critcons2 $critconscierre AND det.centrocosto LIKE '%$_POST[cc]%' AND det.cuenta!='' ORDER BY cab.fecha asc ";
				}
				$res = mysqli_query($linkbd, $sqlr);
				while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
					$sqlr = "select *from tipo_comprobante where codigo=$row[1]";
					$res2 = mysqli_query($linkbd, $sqlr);
					$row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null;
					$nt = buscatercero($row[5]);
					$ns = $saldant + $row[8] - $row[9];
					$nc = buscacuenta($row[4]);
					/*if($row[12]=='11100507') //****** para ajustar los centros de costos
	  						{
								$sqlru="update comprobante_det set centrocosto='01' where tipo_comp=$row[2] and numerotipo=$row[1] and (valdebito=$row[17] or  valcredito=$row[17] ) " ;
								mysql_query($sqlru);
								echo "<br>".$sqlru;
	  						}	*/
					echo "
							<tr>
								<td class='saludo3'><input type='hidden' name='cuentas[]' value='$row[4]'><input type='hidden' name='ncuentas[]' value='$nc'>
                                <input type='hidden' name='fechas[]' value='$row[2]'>$row[2]</td>
								<td class='saludo3'><input type='hidden' name='tipocomps[]' value='$row2[1]'>$row2[1]</td>
								<td class='saludo3'><input type='hidden' name='ncomps[]' value='$row[0]'>$row[0]</td>
								<td class='saludo3'><input type='hidden' name='ccs[]' value='$row[6]'>$row[6]</td>
								<td class='saludo3'><input type='hidden' name='terceros[]' value='$row[5]'><input type='hidden' name='nterceros[]' value='$nt'>$nt</td>
								<td class='saludo3'><input type='hidden' name='detalles[]' value='$row[7]'>$row[7]</td><td class='saludo3'><input type='hidden' name='saldanteriores[]' value='$saldant'>" . number_format((float) ($saldant ?? 0), 2) . "</td>
								<td class='saludo3'><input type='hidden' name='debitos[]' value='$row[8]'>" . number_format((float) ($row[8] ?? 0), 2) . "</td>
								<td class='saludo3'><input type='hidden' name='creditos[]' value='$row[9]'>" . number_format((float) ($row[9] ?? 0), 2) . "</td>
								<td class='saludo3'><input type='hidden' name='nuevosaldos[]' value='$ns'>" . number_format((float) ($ns ?? 0), 2) . "</td>
							</tr>";
					$sumad += $row[8];
					$sumac += $row[9];
					$saldant = $ns;
				}
				$ns = $compinicial + $sumad - $sumac;
				echo "
							<tr>
								<td colspan='5'></td>
								<td>Totales:</td>
								<td class='saludo1'><input type='hidden' name='totiniciales' value='$compinicial'>$" . number_format((float) ($compinicial ?? 0), 2) . "</td>
								<td class='saludo1'><input type='hidden' name='sumadebitos' value='$sumad'>$" . number_format((float) ($sumad ?? 0), 2) . "</td>
								<td class='saludo1'><input type='hidden' name='sumacreditos' value='$sumac'>$" . number_format((float) ($sumac ?? 0), 2) . "</td>
								<td class='saludo1'><input type='hidden' name='totnuevosaldos' value='$ns'>$" . number_format((float) ($ns ?? 0), 2) . "</td>
							</tr>
						</table>";
			}
			if (isset($_GET['cod'])) {
				if (!empty($_GET['cod'])) {
					echo "<script>document.form2.submit();</script>";
				}
			}
			?>
		</div>
	</form>
	</div>
	</div>
</body>

</html>
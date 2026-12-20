<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
ini_set('max_execution_time', 3600);

require "comun.inc";
require "funciones.inc";
require "conversor.php";
require "validaciones.inc";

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
	<title>IDEAL 10 - Informes</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function pdf() {
			document.form2.action = "pdfbalance.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function excell() {
			document.form2.action = "cont-formatof01_balanceprueba_excel.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function despliegamodal2(_valor, _nomcu) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				document.getElementById('ventana2').src = "cuentasgral-ventana01.php?vigencia=<?php echo $_SESSION['vigencia'] ?>&objeto=" + _nomcu + "&nobjeto=000";
			}
		}

		function validar() {
			document.form2.submit();
		}

		function generabalance() {
			document.form2.genera.value = 2;
			document.form2.submit();
		}

		function direccionaCuentaGastos(row) {
			var cell = row.getElementsByTagName("td")[0];
			var id = cell.innerHTML;
			var fech = document.getElementById("fecha").value;
			var fech1 = document.getElementById("fecha2").value;
			window.open("contabilidad/reportes/auxiliar-cuenta?cod=" + id + "&fec=" + fech + "&fec1=" + fech1);
		}
	</script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'info']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'info']); ?>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='cont-formatof01_balanceprueba.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('info-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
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
			<button type="button" onclick="location.href='cont-contraloriadpto.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<form name="form2" method="post" action="cont-formatof01_balanceprueba.php">
		<?php
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
		$vact = $vigusu;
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
		$_POST['tipocc'] = "";
		?>
		<table align="center" class="inicio">
			<tr>
				<td class="titulos" colspan="8">.: FORMATO_ANIOMES_F01_AGR_ANEXO6_BALANCE_DE_PRUEBA</td>
				<td class="cerrar" style="width:7%;"><a href="info-principal.php">&nbsp;Cerrar</a></td>
				<input type="hidden" name="pasos" id="pasos" value="<?php echo $_POST['pasos'] ?>">
			</tr>
			<tr>

				<td class="saludo1" style="width:6%;">Vigencia:</td>
				<td style="width:11%;">
					<select name="vigencias" id="vigencias" style="width:60%;">
						<option value="">Sel..</option>
						<?php
						for ($x = $vact; $x >= $vact - 2; $x--) {
							if ($x == $_POST['vigencias']) {
								echo "<option  value=$x SELECTED>$x</option>";
							} else {
								echo "<option value=$x>$x</option>";
							}
						}
						?>
					</select>
				</td>
				<td class="saludo1" style="width:6%;">Periodo:</td>
				<td style="width:15%;">
					<select name="periodos" id="periodos" onChange="validar()" style="width:45%;">
						<option value="">Sel..</option>
						<?php
						$sqlr = "Select * from chip_periodos  where estado='A' order by id";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[0] == $_POST['periodos']) {
								echo "<option value=$row[0] SELECTED>$row[2]</option>";
								$_POST['periodo'] = $row[1];
								$_POST['cperiodo'] = $row[2];
							} else {
								echo "<option value=$row[0]>$row[2]</option>";
							}
						}
						?>
					</select>
					<input type="hidden" name="periodo" value="<?php echo $_POST['periodo'] ?>">
					<input type="text" name="cperiodo" value="<?php echo $_POST['cperiodo'] ?>" style="width:30%;" readonly>
				</td>
			</tr>
			<tr>
				<td class="saludo1">Cuenta Inicial:</td>
				<td><input name="cuenta1" type="text" id="cuenta1" style="width:60%;" value="<?php echo $_POST['cuenta1']; ?>" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this) " tabindex="6" />&nbsp;<a href="#" tabindex="7" onClick="despliegamodal2('visible','cuenta1')"><img src="imagenes/find02.png" style="width:20px;" align="absmiddle" border="0"></a></td>
				<td class="saludo1">Cuenta Final:</td>
				<td style="width:5%;"><input name="cuenta2" type="text" id="cuenta2" style="width:45%;" value="<?php echo $_POST['cuenta2']; ?>" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this) " tabindex="8">&nbsp;<a href="#" tabindex="9" onClick="despliegamodal2('visible','cuenta2')"><img src="imagenes/find02.png" style="width:20px;" align="absmiddle" border="0"></a></td>
				<td style="width:15%;">
					<input type="button" style="width:30%;" name="generar" value="Generar" onClick="generabalance()">
					<input type="hidden" name="nivel" value="5">
					<input type="hidden" name="consolidado" value="4">
				</td>
			</tr>
		</table>
		<input type="hidden" name="tipocc" value='<?php echo $_POST['tipocc'] ?>'>
		<input type="hidden" name="oculto" value="1"></td>
		<input type="hidden" name="genera" value="1"></td>
		<div class="subpantallap" style="height:62%; width:99.6%; overflow-x:hidden;">
			<?php
			//echo "tipo :  ".$_POST[tipocc];
			//**** para sacar la consulta del balance se necesitan estos datos ********
			//**** nivel, mes inicial, mes final, cuenta inicial, cuenta final, cc inicial, cc final
			$oculto = $_POST['oculto'];
			$_POST['consolidado'] = '1';
			if ($_POST['genera'] == '2') {
				if ($_POST['cuenta1'] == '') {
					$_POST['cuenta1'] = '1';
				}
				if ($_POST['cuenta2'] == '') {
					$_POST['cuenta2'] = '9999999999999';
				}

				if ($_POST['consolidado'] == '1') {
					$critcons = " ";
					$_POST['cc'] = "";
				}
				if ($_POST['consolidado'] != '1') {
					$critcons = "";
					if ($_POST['tipocc'] == 'N') {
						$critcons = "";
					} else {
						$sqlrcc = "select id_cc from centrocosto where entidad='N'";
						$rescc = mysqli_query($linkbd, $sqlrcc);
						while ($rowcc = $rescc instanceof \mysqli_result ? mysqli_fetch_row($rescc) : null) {
							$critcons .= " and comprobante_det.centrocosto <> '" . $rowcc[0] . "' ";
						}
					}
				}
				$niveles = [];
				$sqlr = "Select * from nivelesctas  where estado='S' order by id_nivel";
				$resp = mysqli_query($linkbd, $sqlr);
				while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
					$niveles[] = $row[4];
				}
				if ($_POST['cierre'] == '1') {
					$critconscierre = " ";
				} else {
					$critconscierre = " and comprobante_det.tipo_comp <> 13 ";
				}
				//echo $critcons;
				$horaini = date('h:i:s');
				$mes1 = substr($_POST['periodo'], 1, 2);
				$mes2 = substr($_POST['periodo'], 3, 2);
				$_POST['fecha'] = '01' . '/' . $mes1 . '/' . $_POST['vigencias'];
				$_POST['fecha2'] = intval(date("t", $mes2)) . '/' . $mes2 . '/' . $_POST['vigencias'];
				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
				$fechaf1 = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha2'], $fecha);
				$fechaf2 = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
				$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
				$fechafa2 = mktime(0, 0, 0, $fecha[2], $fecha[1], $fecha[3]);
				$f1 = $fechafa2;
				$f2 = mktime(0, 0, 0, $fecha[2], $fecha[1], $fecha[3]);
				$fechafa = $_POST['vigencias'] . "-01-01";
				$fechafa2 = date('Y-m-d', $fechafa2 - ((24 * 60 * 60)));
				//Borrar el balance de prueba anterior
				$sqlr2 = "select distinct digitos, posiciones from nivelesctas where estado='S' ORDER BY id_nivel DESC ";
				$resn = mysqli_query($linkbd, $sqlr2);
				$rown = $resn instanceof \mysqli_result ? mysqli_fetch_row($resn) : null;
				$nivmax = $rown[0];
				$dignivmax = $rown[1];
				//continuar**** creacion balance de prueba
				//fputs($Descriptor1,"CODIGO;CUENTA;SALDO ANTERIOR;DEBITO;CREDITO;SALDO FINAL\r\n");
				echo "<table class='inicio' ><tr><td colspan='6' class='titulos'>Balance de Prueba</td></tr>";
				echo "<tr><td class='titulos2'>Codigo</td><td class='titulos2'>Cuenta</td><td class='titulos2'>Saldo Anterior</td><td class='titulos2'>Debito</td><td class='titulos2'>Credito</td><td class='titulos2'>Saldo Final</td></tr>";
				$tam = $niveles[\App\LegacyNumber::of($_POST['nivel']) - 1];
				$crit1 = " and left(cuenta,$tam)>='$_POST[cuenta1]' and left(cuenta,$tam)<='$_POST[cuenta2]' ";
				$sqlr2 = "select distinct cuenta,tipo from cuentas where estado ='S'  and length(cuenta)=$tam " . $crit1 . " group by cuenta,tipo order by cuenta ";
				$rescta = mysqli_query($linkbd, $sqlr2);
				$i = 0;
				//echo $sqlr2;
				$pctas = [];
				$pctasb[] = [];
				while ($row = $rescta instanceof \mysqli_result ? mysqli_fetch_row($rescta) : null) {
					$pctas[] = $row[0];
					$pctasb["$row[0]"][0] = $row[0];
					$pctasb["$row[0]"][1] = 0;
					$pctasb["$row[0]"][2] = 0;
					$pctasb["$row[0]"][3] = 0;
				}
				$rescta instanceof \mysqli_result ? mysqli_free_result($rescta) : null;
				$tam = $niveles[\App\LegacyNumber::of($_POST['nivel']) - 1];
				//echo "tc:".count($pctas);
				//******MOVIMIENTOS PERIODO
				$sqlr3 = "SELECT DISTINCT
        		SUBSTR(comprobante_det.cuenta,1,$tam),
        		sum(comprobante_det.valdebito),
        		sum(comprobante_det.valcredito)
     			FROM comprobante_det, comprobante_cab
				WHERE comprobante_cab.tipo_comp = comprobante_det.tipo_comp
				AND comprobante_det.numerotipo = comprobante_cab.numerotipo
				AND comprobante_cab.estado = 1
				AND (comprobante_det.valdebito > 0
				OR comprobante_det.valcredito > 0)
				AND comprobante_cab.fecha BETWEEN '$fechaf1' AND '$fechaf2'
				AND comprobante_det.tipo_comp <> 7 AND comprobante_det.tipo_comp <> 100 AND comprobante_det.tipo_comp <> 102 AND comprobante_det.tipo_comp <> 101 AND comprobante_det.tipo_comp <> 103 " . $critcons . " " . $critconscierre . "
				AND SUBSTR(comprobante_det.cuenta,1,$tam) >= '$_POST[cuenta1]' AND SUBSTR(comprobante_det.cuenta,1,$tam) <='$_POST[cuenta2]'
				AND comprobante_det.centrocosto like '%$_POST[cc]%'
				GROUP BY SUBSTR(comprobante_det.cuenta,1,$tam)
				ORDER BY comprobante_det.cuenta";
				$res = mysqli_query($linkbd, $sqlr3);
				// echo $sqlr3;
				while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
					$pctasb["$row[0]"][0] = $row[0];
					$pctasb["$row[0]"][2] = $row[1];
					$pctasb["$row[0]"][3] = $row[2];
				}
				//**** SALDO INICIAL ***
				$sqlr3 = "SELECT DISTINCT
				SUBSTR(comprobante_det.cuenta,1,$tam),
				sum(comprobante_det.valdebito)-
				sum(comprobante_det.valcredito)
				FROM comprobante_det, comprobante_cab
				WHERE comprobante_cab.tipo_comp = comprobante_det.tipo_comp
				AND comprobante_det.numerotipo = comprobante_cab.numerotipo
				AND comprobante_cab.estado = 1
				AND (comprobante_det.valdebito > 0
				OR comprobante_det.valcredito > 0)
				AND comprobante_det.tipo_comp = 102
				AND SUBSTR(comprobante_det.cuenta,1,$tam) >= '$_POST[cuenta1]' AND SUBSTR(comprobante_det.cuenta,1,$tam) <='$_POST[cuenta2]'
				AND comprobante_det.centrocosto like '%$_POST[cc]%' " . $critcons . "
				GROUP BY SUBSTR(comprobante_det.cuenta,1,$tam)
				ORDER BY comprobante_det.cuenta";
				$res = mysqli_query($linkbd, $sqlr3);
				// echo $sqlr3;
				while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
					$pctasb["$row[0]"][0] = $row[0];
					$pctasb["$row[0]"][1] = $row[1];
				}
				//*******MOVIMIENTOS PREVIOS PERIODO
				if ($fechafa2 >= '2018-01-01') {
					$fecini = '2018-01-01';
					$sqlr3 = "SELECT DISTINCT
					SUBSTR(comprobante_det.cuenta,1,$tam),
					sum(comprobante_det.valdebito)-
					sum(comprobante_det.valcredito)
					FROM comprobante_det, comprobante_cab
					WHERE comprobante_cab.tipo_comp = comprobante_det.tipo_comp
					AND comprobante_det.numerotipo = comprobante_cab.numerotipo
					AND comprobante_cab.estado = 1
					AND (comprobante_det.valdebito > 0
					OR comprobante_det.valcredito > 0)
					AND comprobante_det.tipo_comp <> 100
					AND comprobante_det.tipo_comp <> 101
					AND comprobante_det.tipo_comp <> 103
					AND comprobante_det.tipo_comp <> 104
					AND comprobante_det.tipo_comp <> 102
					AND comprobante_det.tipo_comp <> 7  " . $critcons . "
					AND comprobante_cab.fecha BETWEEN '$fecini' AND '$fechafa2'
					AND SUBSTR(comprobante_det.cuenta,1,$tam) >= '$_POST[cuenta1]' AND SUBSTR(comprobante_det.cuenta,1,$tam) <='$_POST[cuenta2]'
					AND comprobante_det.centrocosto like '%$_POST[cc]%'
					GROUP BY SUBSTR(comprobante_det.cuenta,1,$tam)
					ORDER BY comprobante_det.cuenta";
					//echo $sqlr3;
					$res = mysqli_query($linkbd, $sqlr3);
					//  sort($pctasb[]);
					while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
						$pctasb["$row[0]"][0] = $row[0];
						$pctasb["$row[0]"][1] += $row[1];
					}
				}
				$res = mysqli_query($linkbd, $sqlr3);
				//echo $sqlr3;
				//  sort($pctasb[]);
				while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
					$pctasb["$row[0]"][0] = $row[0];
					$pctasb["$row[0]"][1] += $row[1];
				}
				for ($y = 0; $y < $_POST['nivel']; $y++) {
					if (!isset($niveles[$y - 1])) {
						continue;
					}
					$lonc = count(is_countable($pctasb) ? $pctasb : (array) $pctasb);
					//foreach($pctasb as $k => $valores )
					$k = 0;
					// echo "lonc:".$lonc;
					//   while($k<$lonc)
					foreach ($pctasb as $k => $valores) {
						if (strlen($pctasb[$k][0]) >= $niveles[$y - 1]) {
							$ncuenta = substr($pctasb[$k][0], 0, $niveles[$y - 1]);
							if ($ncuenta != '') {
								$pctasb["$ncuenta"][0] = $ncuenta;
								$pctasb["$ncuenta"][1] += $pctasb[$k][1];
								$pctasb["$ncuenta"][2] += $pctasb[$k][2];
								$pctasb["$ncuenta"][3] += $pctasb[$k][3];
								//echo "<br>N:".$niveles[$y-1]." : cuenta:".$k." NC:".$ncuenta."  ".$pctasb["$ncuenta"][1]."  ".$pctasb["$ncuenta"][2]."  ".$pctasb["$ncuenta"][3];
							}
						}
						$k++;
					}
				}
				$sqlr = "create  temporary table usr_session (id int(11),cuenta varchar(20),nombrecuenta varchar(100),saldoinicial double,debito double,credito double,saldofinal double)";
				mysqli_query($linkbd, $sqlr);
				$i = 1;
				foreach ($pctasb as $k => $valores) {
					if (($pctasb[$k][1] < 0 || $pctasb[$k][1] > 0) || ($pctasb[$k][2] < 0 || $pctasb[$k][2] > 0) || ($pctasb[$k][3] < 0 || $pctasb[$k][3] > 0)) {
						$saldofinal = $pctasb[$k][1] + $pctasb[$k][2] - $pctasb[$k][3];
						$nomc = existecuentanicsp($pctasb[$k][0]);
						$sqlr = "insert into usr_session (id,cuenta,nombrecuenta,saldoinicial,debito,credito,saldofinal) values($i,'" . $pctasb[$k][0] . "','" . $nomc . "','" . $pctasb[$k][1] . "','" . $pctasb[$k][2] . "','" . $pctasb[$k][3] . "','" . $saldofinal . "')";
						mysqli_query($linkbd, $sqlr);
						//echo "<br>".$sqlr;
						$i += 1;
					}
					//echo "<br>cuenta:".$k."  ".$pctasb[$k][1]."  ".$pctasb[$k][2]."  ".$pctasb[$k][3];
				}
				$sqlr = "select *from usr_session order by cuenta";
				$res = mysqli_query($linkbd, $sqlr);
				$_POST['tsaldoant'] = 0;
				$_POST['tdebito'] = 0;
				$_POST['tcredito'] = 0;
				$_POST['tsaldofinal'] = 0;
				$namearch = "archivos/" . $_SESSION['usuario'] . "balanceprueba-nivel$_POST[nivel].csv"; // @storage-path
				$Descriptor1 = fopen('php://temp', 'w+');
				fputs($Descriptor1, "CODIGO;CUENTA;SALDO ANTERIOR;DEBITO;CREDITO;SALDO FINAL\r\n");
				$co = 'zebra1';
				$co2 = 'zebra2';
				while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
					$negrilla = "style='font-weight:bold'";
					if (strlen($row[1]) == ($dignivmax)) {
						//$negrilla=" ";
						//$_POST[tsaldoant]+=$row[3];
						//$_POST[tdebito]+=$row[4];
						//$_POST[tcredito]+=$row[5];
					}
					if ($niveles[\App\LegacyNumber::of($_POST['nivel']) - 1] == strlen($row[1])) {
						$negrilla = " ";
						$_POST['tsaldoant'] = \App\LegacyNumber::of($_POST['tsaldoant']) + ($row[3]);
						$_POST['tdebito'] = \App\LegacyNumber::of($_POST['tdebito']) + ($row[4]);
						$_POST['tcredito'] = \App\LegacyNumber::of($_POST['tcredito']) + ($row[5]);
						$_POST['tsaldofinal'] = \App\LegacyNumber::of($_POST['tsaldofinal']) + ($row[6]);
					}
					echo "
						<tr class='$co' text-rendering: optimizeLegibility; ondblclick='direccionaCuentaGastos(this)'>
							<td $negrilla>$row[1]</td>
							<td $negrilla>$row[2]</td>
							<td $negrilla align='right'>" . number_format((float) ($row[3] ?? 0), 2, ".", ",") . "</td>
							<td $negrilla align='right'>" . number_format((float) ($row[4] ?? 0), 2, ".", ",") . "</td>
							<td $negrilla align='right'>" . number_format((float) ($row[5] ?? 0), 2, ".", ",") . "</td>
							<td $negrilla align='right'>" . number_format((float) ($row[6] ?? 0), 2, ".", ",") . "";
					echo "
							<input type='hidden' name='dcuentas[]' value= '" . $row[1] . "'>
							<input type='hidden' name='dncuentas[]' value= '" . $row[2] . "'>
							<input type='hidden' name='dsaldoant[]' value= '" . round($row[3], 2) . "'>
							<input type='hidden' name='ddebitos[]' value= '" . round($row[4], 2) . "'>
							<input type='hidden' name='dcreditos[]' value= '" . round($row[5], 2) . "'>
							<input type='hidden' name='dsaldo[]' value= '" . round($row[6], 2) . "'></td>
						</tr>";
					fputs($Descriptor1, $row[1] . ";" . $row[2] . ";" . number_format((float) ($row[3] ?? 0), 3, ",", "") . ";" . number_format((float) ($row[4] ?? 0), 3, ",", "") . ";" . number_format((float) ($row[5] ?? 0), 3, ",", "") . ";" . number_format((float) ($row[6] ?? 0), 3, ",", "") . "\r\n");
					$aux = $co;
					$co = $co2;
					$co2 = $aux;
					$i = 1 + $i;
				}
				App\Storage::uploads()->writeStream($namearch, $Descriptor1);
				fclose($Descriptor1);
				echo "
					<tr class='$co'>
						<td colspan='2'></td>
						<td class='$co' align='right'>" . number_format((float) ($_POST['tsaldoant'] ?? 0), 2, ".", ",") . "<input type='hidden' name='tsaldoant' value= '$_POST[tsaldoant]'></td>
						<td class='$co' align='right'>" . number_format((float) ($_POST['tdebito'] ?? 0), 2, ".", ",") . "<input type='hidden' name='tdebito' value= '$_POST[tdebito]'></td>
						<td class='$co' align='right'>" . number_format((float) ($_POST['tcredito'] ?? 0), 2, ".", ",") . "<input type='hidden' name='tcredito' value= '$_POST[tcredito]'></td>
						<td class='$co' align='right'>" . number_format((float) ($_POST['tsaldofinal'] ?? 0), 2, ".", ",") . "<input type='hidden' name='tsaldofinal' value= '$_POST[tsaldofinal]'></td>
					</tr>";
				$horafin = date('h:i:s');
				echo "<DIV class='ejemplo'>INICIO:$horaini FINALIZO: $horafin</DIV>";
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
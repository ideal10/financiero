<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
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
	<title>IDEAL 10 - Tesoreria</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function procesos($tip) {
			document.form2.oculto.value = 3;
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

		function funcionmensaje() {}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.form2.oculto.value = 3;
					document.form2.submit();
					break;
			}
		}

		function callprogress(vValor) {
			document.getElementById("getprogress").innerHTML = vValor;
			document.getElementById("getProgressBarFill").innerHTML = '<div class="ProgressBarFill" style="width: ' + vValor + '%;"></div>';
			document.getElementById("titulog1").style.display = 'block';
			document.getElementById("progreso").style.display = 'block';
			document.getElementById("getProgressBarFill").style.display = 'block';
			if (vValor == 100) {
				document.getElementById("titulog2").style.display = 'block';
			}
		}
	</script>
	<?php
	titlepag();
	function buscar_nomtercerospvi($codigo)
	{
		$linkbd = conectar_v7();
		$linkbd->set_charset("utf8");
		$sqlr = "SELECT nombretercero FROM servclientes WHERE codigo = '$codigo'";
		$res = mysqli_query($linkbd, $sqlr);
		while ($r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
			$valor = $r[0];
		}
		return $valor;
	}
	function buscaservicio_ccvi($servicio)
	{
		$linkbd = conectar_v7();
		$linkbd->set_charset("utf8");
		$sqlr = "SELECT cc FROM servservicios WHERE codigo = '$servicio' ";
		$res = mysqli_query($linkbd, $sqlr);
		while ($r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
			$valor = $r[0];
		}
		return $valor;
	}
	function buscaconcepto_spvi($servicio, $tipo)
	{
		$linkbd = conectar_v7();
		$linkbd->set_charset("utf8");
		switch ($tipo) {
			case 'TR':  //tarifas
				$sqlr = "SELECT concecont FROM servtarifas WHERE codservicio = '$servicio' AND estado='S' ";
				break;
			case 'SB':  //subsidios
				$sqlr = "SELECT concecont FROM servsubsidios WHERE codservicio = '$servicio' AND estado='S' ";
				break;
			case 'CT':  //contribucion
				$sqlr = "SELECT concecont FROM servcontribuciones WHERE codservicio = '$servicio' AND estado='S' ";
				break;
			case 'DS': //descuentos
				$sqlr = "SELECT concecont FROM servdescuentos WHERE codservicio = '$servicio' AND estado='S' ";
				break;
		}
		$res = mysqli_query($linkbd, $sqlr);
		while ($r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
			$valor = $r[0];
		}
		return $valor;
	}
	?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="location.href='teso-gestionpredial.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
	<form name="form2" method="post" action="">
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="6">correr cacharros</td>
				<td class="cerrar" style='width:7%'><a onClick="location.href='teso-principal.php'">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:4cm;">No. Recaudo Inicial:</td>
				<td style="width:4cm;"><input type="text" name="recaudo" value="<?php echo $_POST['recaudo'] ?>" /></td>
				<td class="saludo1" style="width:4cm;">correr codigo:</td>
				<td><input type="button" name="buscapredios" value=" Generar " onClick="procesos(1)" /></td>
				<td>
					<div id='titulog1' style='display:none; float:left'></div>
					<div id='progreso' class='ProgressBar' style='display:none; float:left'>
						<div class='ProgressBarText'><span id='getprogress'></span>&nbsp;% </div>
						<div id='getProgressBarFill'></div>
					</div>
				</td>
			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="<?php echo $_POST['oculto']; ?>" />
		<div class="subpantalla" style="height:68.5%; width:99.6%; overflow-x:hidden;">
			<?php
			if ($_POST['oculto'] == 3) {
				$facini = $_POST['recaudo'];
				$fecha_limite = strtotime("01-04-2022 21:00:00");
				$sql = "SELECT MAX(id_liquidacion) FROM servliquidaciones";
				$res = mysqli_query($linkbd, $sql);
				$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
				$facfin = $row[0];
				$voucherKeys = [];
				for ($xx = $facini; $xx <= $facfin; $xx++) {
					$sql1 = "SELECT fecha, codusuario, vigencia FROM servliquidaciones WHERE id_liquidacion = '$xx' AND (estado <> 'N' AND estado <> 'R' ) ORDER BY id_liquidacion";
					$res1 = mysqli_query($linkbd, $sql1);
					$row1 = $res1 instanceof \mysqli_result ? mysqli_fetch_row($res1) : null;
					$nomter = buscar_nomtercerospvi($row1[1]);
					$fecha_recibo = strtotime($row1[0]);
					if ($fecha_limite > $fecha_recibo) {
						$fechag = "2022-04-01";
					} else {
						$fechag = $row1[0];
					}
					if ($row1 === null) {
						continue; // no active liquidation: no voucher
					}
					// Voucher 40 of the liquidation, rewritten through Modules\Contabilidad\Comprobante\ComprobanteStore below.
					$voucherKey = new \Modules\Contabilidad\Comprobante\ComprobanteKey(40, (int) $xx);
					$voucherDraft = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::open($voucherKey, (string) $fechag, "LIQUIDACION SERVICIOS PUBLICOS USUARIO $row1[1] $nomter", replaces: true);
					$voucherKeys[] = $voucherKey;
					$sql3 = "SELECT servicio, cargofijo, tercero, tarifa, subsidio FROM servliquidaciones_det WHERE id_liquidacion = '$xx' ORDER BY servicio";
					$res3 = mysqli_query($linkbd, $sql3);
					while ($row3 = $res3 instanceof \mysqli_result ? mysqli_fetch_row($res3) : null) {
						//tarifas
						$valortarcf = $row3[1] + $row3[3];
						$centrocosto = buscaservicio_ccvi($row3[0]);
						if ($valortarcf > 0) {
							$concepto = buscaconcepto_spvi($row3[0], 'TR');
							$cuentascon = concepto_cuentasn2($concepto, 'SP', '10', $centrocosto, $fechag);
							$tm = count(is_countable($cuentascon) ? $cuentascon : (array) $cuentascon);
							for ($x = 0; $x < $tm; $x++) {
								$debito = $credito = 0;
								if ($cuentascon[$x][1] == 'N' && $cuentascon[$x][2] == 'S') {
									$debito = $valortarcf;
									$credito = 0;
								}
								if ($cuentascon[$x][1] == 'N' && $cuentascon[$x][2] == 'N') {
									$debito = 0;
									$credito = $valortarcf;
								}
								$voucherDraft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $cuentascon[$x][0], (string) $row3[2], (string) $centrocosto, "TARIFA SERVICIO: $row3[0]", (float) $debito, (float) $credito));
							}
						}
						//subsidios
						if ($row3[4] > 0) {
							$concepto = buscaconcepto_spvi($row3[0], 'SB');
							$cuentascon = concepto_cuentasn2($concepto, 'SP', '10', $centrocosto, $fechag);
							$tm = count(is_countable($cuentascon) ? $cuentascon : (array) $cuentascon);
							for ($x = 0; $x < $tm; $x++) {
								$debito = $credito = 0;
								if ($cuentascon[$x][1] == 'N' && $cuentascon[$x][2] == 'S') {
									$debito = $row3[4];
									$credito = 0;
								}
								if ($cuentascon[$x][1] == 'N' && $cuentascon[$x][2] == 'N') {
									$debito = 0;
									$credito = $row3[4];
								}
								$voucherDraft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $cuentascon[$x][0], (string) $row3[2], (string) $centrocosto, "SUBSIDIO SERVICIO: $row3[0]", (float) $debito, (float) $credito));
							}
						}
					}
				}
				// A liquidation without lines gets no voucher; the others are written together or not at all.
				foreach ($voucherKeys as $voucherKey) {
					if (\Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::get($voucherKey)->lines() === []) {
						\Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::forget($voucherKey);
					}
				}
				$linkbd->begin_transaction();
				try {
					\Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::saveAll($linkbd, \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($linkbd), (string) ($_SESSION['cedulausu'] ?? '')));
					$linkbd->commit();
				} catch (\Modules\Contabilidad\Comprobante\InvalidComprobanteWrite $e) {
					$linkbd->rollback();
					echo "<script>despliegamodalm('visible','2'," . json_encode('No se reflejaron las liquidaciones: ' . $e->getMessage(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . ");</script>";
				} catch (\Throwable $e) {
					$linkbd->rollback();
					throw $e;
				}
			}
			?>
		</div>
	</form>
	</div>
	</div>
</body>

</html>
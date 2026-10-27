<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
session_start();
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
	<title>:: SPID - Servicios P&uacute;blicos</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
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
		while ($r = mysqli_fetch_row($res)) {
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
		while ($r = mysqli_fetch_row($res)) {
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
		while ($r = mysqli_fetch_row($res)) {
			$valor = $r[0];
		}
		return $valor;
	}
	?>
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("teso");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("teso"); ?></tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="location.href='teso-gestionpredial.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atr&aacute;s</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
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
				$row = mysqli_fetch_row($res);
				$facfin = $row[0];
				for ($xx = $facini; $xx <= $facfin; $xx++) {
					$sql1 = "SELECT fecha, codusuario, vigencia FROM servliquidaciones WHERE id_liquidacion = '$xx' AND (estado <> 'N' AND estado <> 'R' ) ORDER BY id_liquidacion";
					$res1 = mysqli_query($linkbd, $sql1);
					$row1 = mysqli_fetch_row($res1);
					$nomter = buscar_nomtercerospvi($row1[1]);
					$fecha_recibo = strtotime($row1[0]);
					if ($fecha_limite > $fecha_recibo) {
						$fechag = "2022-04-01";
					} else {
						$fechag = $row1[0];
					}
					$sql2 = "INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES ('$xx', '40', '$fechag', 'LIQUIDACION SERVICIOS PUBLICOS USUARIO $row1[1] $nomter', 0, 0, 0, 0, '1')";
					mysqli_query($linkbd, $sql2);
					$sql3 = "SELECT servicio, cargofijo, tercero, tarifa, subsidio FROM servliquidaciones_det WHERE id_liquidacion = '$xx' ORDER BY servicio";
					$res3 = mysqli_query($linkbd, $sql3);
					while ($row3 = mysqli_fetch_row($res3)) {
						//tarifas
						$valortarcf = $row3[1] + $row3[3];
						$centrocosto = buscaservicio_ccvi($row3[0]);
						if ($valortarcf > 0) {
							$concepto = buscaconcepto_spvi($row3[0], 'TR');
							$cuentascon = concepto_cuentasn2($concepto, 'SP', '10', $centrocosto, $fechag);
							$tm = count($cuentascon);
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
								$sql4 = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo) VALUES ('40 $xx', '" . $cuentascon[$x][0] . "', '$row3[2]', '$centrocosto', 'TARIFA SERVICIO: $row3[0]', '', '$debito', '$credito', '1' ,'$row1[2]', '40', '$xx')";
								mysqli_query($linkbd, $sql4);
							}
						}
						//subsidios
						if ($row3[4] > 0) {
							$concepto = buscaconcepto_spvi($row3[0], 'SB');
							$cuentascon = concepto_cuentasn2($concepto, 'SP', '10', $centrocosto, $fechag);
							$tm = count($cuentascon);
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
								$sql5 = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo) VALUES ('40 $xx', '" . $cuentascon[$x][0] . "', '$row3[2]', '$centrocosto', 'SUBSIDIO SERVICIO: $row3[0]', '','$debito', '$credito', '1' ,'$row1[2]','40','$xx')";
								mysqli_query($linkbd, $sql5);
							}
						}
					}
				}
			}
			?>
		</div>
	</form>
</body>

</html>
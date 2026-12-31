<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
ini_set('max_execution_time', 3600);
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require 'comun.inc';
require 'funciones.inc';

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
	<meta charset="UTF-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>IDEAL 10 - Administración</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script>
		$(window).load(function() {
			$('#cargando').hide();
		});

		function buscar() {
			var fechaini = document.getElementById("fechaini").value;
			var fechafin = document.getElementById("fechafin").value;

			if (fechaini != '' && fechafin != '') {
				document.form2.oculto.value = '3';
				document.form2.submit();
			} else {
				despliegamodalm('visible', '2', 'Debe existir una fecha inicial y una fecha final');
			}

		}

		function reflejar() {
			var numrecaudos = document.getElementsByName("recaudocc[]");
			if (numrecaudos.length > 0) {
				document.form2.oculto.value = '2';
				document.form2.submit();
			} else {
				despliegamodalm('visible', '2', 'No existen recibos para reflejar');
			}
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

		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.form2.oculto.value = 2;
					document.form2.submit();
					break;
			}
		}
	</script>

</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'adm']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'adm']); ?>


	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='presu-reflejarretencionesmasivo.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="document.form2.submit();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('adm-principal.php','',''); mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="crearexcel()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='adm-comparacomprobantes-presu.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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

	<form name="form2" method="post" action="<?php echo $_SERVER['PHP_SELF']; ?>">
		<div class="loading" id="divcarga"><span>Cargando...</span></div>

		<?php
		$iter = 'saludo1b';
		$iter2 = 'saludo2b';
		?>
		<table width="100%" align="center" class="inicio">
			<tr>
				<td class="titulos" colspan="9">:: Buscar .: Retenciones </td>
				<td class="cerrar" style='width:7%' onClick="location.href='cont-principal.php'">Cerrar</td>
				<input type="hidden" name="oculto" id="oculto" value="<?php echo $_POST['oculto']; ?>">
				<input type="hidden" name="iddeshff" id="iddeshff" value="<?php echo $_POST['iddeshff']; ?>">
			</tr>
			<tr>
				<td class="saludo1">Fecha Inicial: </td>
				<td><input type="search" name="fechaini" id="fechaini" title="YYYY/MM/DD" onchange="" value="<?php echo $_POST['fechaini']; ?>" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)" maxlength="10">&nbsp;<img src="imagenes/calendario04.png" style="width:20px" onClick="displayCalendarFor('fechaini');" class="icobut" title="Calendario"></td>
				<td class="saludo1">Fecha Final: </td>
				<td><input type="search" name="fechafin" id="fechafin" title="YYYY/MM/DD" onchange="" value="<?php echo $_POST['fechafin']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10">&nbsp;<img src="imagenes/calendario04.png" style="width:20px" onClick="displayCalendarFor('fechafin');" class="icobut" title="Calendario"></td>
				<td style=" padding-bottom: 0em"><em class="botonflecha" onClick="buscar()">Buscar</em></td>
				<td style=" padding-bottom: 0em"><em class="botonflecha" onClick="reflejar()">Reflejar</em></td>
			</tr>
		</table>

		<?php

		if (\App\LegacyNumber::of($_POST['oculto']) == 3) {
			//Variables ocultas para información de tablas
			unset($_POST['recaudocc']);
			unset($_POST['recaudocc1']);
			unset($_POST['conceptocc']);
			unset($_POST['valtotaltescc']);
			unset($_POST['valtotalcontcc']);
			unset($_POST['diferenciacc']);
			unset($_POST['vigenciaComp']);

			$_POST['recaudocc'] = is_array($_POST['recaudocc']) ? array_values($_POST['recaudocc']) : null;
			$_POST['recaudocc1'] = is_array($_POST['recaudocc1']) ? array_values($_POST['recaudocc1']) : null;
			$_POST['conceptocc'] = is_array($_POST['conceptocc']) ? array_values($_POST['conceptocc']) : null;
			$_POST['valtotaltescc'] = is_array($_POST['valtotaltescc']) ? array_values($_POST['valtotaltescc']) : null;
			$_POST['valtotalcontcc'] = is_array($_POST['valtotalcontcc']) ? array_values($_POST['valtotalcontcc']) : null;
			$_POST['diferenciacc'] = is_array($_POST['diferenciacc']) ? array_values($_POST['diferenciacc']) : null;
			$_POST['vigenciaComp'] = is_array($_POST['vigenciaComp']) ? array_values($_POST['vigenciaComp']) : null;

			function calcularRetenciones($numCxp)
			{
				$linkbd = conectar_v7();
				$linkbd->set_charset("utf8");

				$totalRetenciones = 0;
				$sqlrRetenciones = "SELECT TB2.codigo, TB1.valor FROM tesoordenpago_retenciones AS TB1, tesoretenciones AS TB2 WHERE TB1.id_orden='$numCxp' AND TB1.id_retencion = TB2.id AND (TB2.terceros = '' OR TB2.terceros = 0) AND TB1.valor > 0";
				$resRetenciones = mysqli_query($linkbd, $sqlrRetenciones);

				while ($rowRetenciones = $resRetenciones instanceof \mysqli_result ? mysqli_fetch_row($resRetenciones) : null) {
					$sqlrPorcentaje = "SELECT porcentaje FROM tesoretenciones_det WHERE codigo='$rowRetenciones[0]' AND conceptocausa!='-1'";
					$resPorcentaje = mysqli_query($linkbd, $sqlrPorcentaje);
					$rowPorcentaje = $resPorcentaje instanceof \mysqli_result ? mysqli_fetch_row($resPorcentaje) : null;
					$totalRetenciones += (($rowPorcentaje[0] / 100) * $rowRetenciones[1]);
				}
				return $totalRetenciones;
			}

			$queryDate = "";
			if (isset($_POST['fechafin']) and isset($_POST['fechaini'])) {

				if (!empty($_POST['fechaini']) and !empty($_POST['fechafin'])) {
					$fechaInicial = date('Y-m-d', strtotime($_POST['fechaini']));
					$fechaFinal = date('Y-m-d', strtotime($_POST['fechafin']));
					$queryDate = "AND TE.fecha>='" . $fechaInicial . "' and TE.fecha<='" . $fechaFinal . "'";
				}
			}
			$sqlr = "SELECT TE.id_egreso, TE.id_orden, TE.concepto, TE.vigencia FROM tesoegresos TE, tesoordenpago TEO WHERE TE.estado = 'S' AND TE.id_orden=TEO.id_orden AND TEO.medio_pago!='2' $queryDate ORDER BY TE.id_egreso DESC";
			$resp = mysqli_query($linkbd, $sqlr);
			while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
				$estilo = "";
				$stado = "";
				$dif_retencion = 0;
				$dif_retencion = calcularRetenciones($row[1]);
				$sql = "select C.idrecibo,sum(C.valor) FROM pptoretencionpago C  where C.idrecibo=$row[0]";
				$rs = mysqli_query($linkbd, $sql);
				$rw = $rs instanceof \mysqli_result ? mysqli_fetch_row($rs) : null;
				if ($dif_retencion > 0) {
					if ($rw[0] != null) {
						$difround = round($dif_retencion - $rw[1]);
						if ($difround != 0) {
							$_POST['recaudocc'][] = $row[0];
							$_POST['recaudocc1'][] = $row[1];
							$_POST['conceptocc'][] = $row[2];
							$_POST['valtotaltescc'][] = $dif_retencion;
							$_POST['valtotalcontcc'][] = $rw[1];
							$_POST['diferenciacc'][] = $difround;
							$_POST['vigenciaComp'][] = $row[3];
						}
					} else {
						$_POST['recaudocc'][] = $row[0];
						$_POST['recaudocc1'][] = $row[1];
						$_POST['conceptocc'][] = $row[2];
						$_POST['valtotaltescc'][] = $dif_retencion;
						$_POST['valtotalcontcc'][] = 0;
						$_POST['diferenciacc'][] = $dif_retencion;
						$_POST['vigenciaComp'][] = $row[3];
					}
				}
			}
		}

		echo "<div class='subpantallac5' style='height:55%; width:99.6%; margin-top:0px; overflow-x:hidden' id='divdet'>
				<table class='inicio' align='center' id='valores' >
				<tbody>";
		echo "<tr class='titulos ' style='text-align:center;'>
							<td ></td>
							<td ></td>
							<td >Tesoreria</td>
							<td >Presupuesto</td>
							<td ></td>
						</tr>
						<tr class='titulos' style='text-align:center;'>
							<td id='col1'>Egreso</td>
							<td id='col2'>Concepto</td>
							<td id='col3'>Valor Total</td>
							<td id='col6'>Valor Total</td>
							<td id='col7'>Diferencia</td>
						</tr>";

		for ($k = 0; $k < count((array) $_POST['recaudocc']); $k++) {

			echo "<input type='hidden' name='recaudocc[]' value='" . $_POST['recaudocc'][$k] . "'/>";
			echo "<input type='hidden' name='recaudocc1[]' value='" . $_POST['recaudocc1'][$k] . "'/>";
			echo "<input type='hidden' name='conceptocc[]' value='" . $_POST['conceptocc'][$k] . "'/>";
			echo "<input type='hidden' name='valtotaltescc[]' value='" . $_POST['valtotaltescc'][$k] . "'/>";
			echo "<input type='hidden' name='valtotalcontcc[]' value='" . $_POST['valtotalcontcc'][$k] . "'/>";
			echo "<input type='hidden' name='diferenciacc[]' value='" . $_POST['diferenciacc'][$k] . "'/>";
			echo "<input type='hidden' name='estilocc[]' value='" . $_POST['estilocc'][$k] . "'/>";
			echo "<input type='hidden' name='vigenciaComp[]' value='" . $_POST['vigenciaComp'][$k] . "'/>";

			echo "<tr class='$iter' style='text-transform:uppercase;background-color:yellow; ' >
					<td style='width:7%;' id='1'>" . $_POST['recaudocc'][$k] . "</td>
					<td style='width:32%;' id='2'>" . $_POST['conceptocc'][$k] . "</td>
					<td style='text-align:right;width:3%;' id='3'>$" . number_format((float) ($_POST['valtotaltescc'][$k] ?? 0), 2, ',', '.') . "</td>
					<td  style='text-align:right;width:4.5%;' id='6'>$" . number_format((float) ($_POST['valtotalcontcc'][$k] ?? 0), 2, ',', '.') . "</td>
					<td  style='text-align:right;width:4.5%;' id='7'>$" . number_format((float) ($_POST['diferenciacc'][$k] ?? 0), 2, ',', '.') . "</td></tr>";
			$aux = $iter;
			$iter = $iter2;
			$iter2 = $aux;
			$resultadoSuma = 0.0;
		}

		echo "</table></tbody></div><script>document.getElementById('divcarga').style.display='none';</script>";

		if (\App\LegacyNumber::of($_POST['oculto']) == 2) {
			$recibos = "";
			$recibosfallidos = "";

			$tam = count((array) $_POST['recaudocc1']);
			for ($n = 0; $n < $tam; $n++) {
				$elimina = "DELETE FROM pptoretencionpago WHERE idrecibo='" . $_POST['recaudocc'][$n] . "'";
				mysqli_query($linkbd, $elimina);
				$sqlrRetencion = "SELECT TB1.*, TB2.codigo FROM tesoordenpago_retenciones AS TB1, tesoretenciones AS TB2 WHERE TB1.id_orden='" . $_POST['recaudocc1'][$n] . "' AND TB1.id_retencion = TB2.id AND (TB2.terceros = '' OR TB2.terceros = 0)";
				$resRetencion = mysqli_query($linkbd, $sqlrRetencion);
				while ($rowRetencion = $resRetencion instanceof \mysqli_result ? mysqli_fetch_row($resRetencion) : null) {
					$sqlr = "SELECT DISTINCT tr.*, 
                tp.cod_presu,
                tp.cuentapres,
                tp.cuenta_clasificadora,
                tp.fuente,
                tp.seccion
                FROM tesoretenciones_det  tr
                INNER JOIN tesoretenciones_det_presu tp ON tr.codigo = tp.codigo AND tp.cod_presu = tr.cod_presu
                WHERE tr.codigo ='" . $rowRetencion[8] . "'";
					$resdes = mysqli_query($linkbd, $sqlr);
					$valordes = 0;
					while ($rowdes = $resdes instanceof \mysqli_result ? mysqli_fetch_assoc($resdes) : null) {
						if (\App\LegacyNumber::of($_POST['iva']) > 0 && $rowdes['tercero'] == 1) {
							$valordes = round($rowRetencion[3] * ($rowdes['porcentaje'] / 100), 0);
						} else {
							$valordes = round(($rowRetencion[3]) * ($rowdes['porcentaje'] / 100), 0);
						}
						if ($rowdes['cuentapres'] != "") {
							/* $sqlrFuente = "SELECT fuente FROM ccpetinicialing WHERE cuenta = '".$rowdes['cuentapres']."' ORDER BY vigencia DESC LIMIT 1";
								$respFuente = mysqli_query($linkbd, $sqlrFuente);
								$rowFuente = mysqli_fetch_row($respFuente); */
							$sql = "insert into pptoretencionpago(cuenta, idrecibo, valor, vigencia, tipo, fuente, seccion_presupuestal, medio_pago, vigencia_gasto, productoservicio) values ('" . $rowdes['cuentapres'] . "', '" . $_POST['recaudocc'][$n] . "', $valordes,'" . $_POST['vigenciaComp'][$n] . "', 'egreso', '" . $rowdes['fuente'] . "', '" . $rowdes['seccion'] . "', 'CSF', '1', '" . $rowdes['cuenta_clasificadora'] . "')";
							mysqli_query($linkbd, $sql);
						}
					}
				}
				$recibos .= ($_POST['recaudocc1'][$n]) . " ";
			}

			echo "<table class='inicio'><tr><td class='saludo1'><center>Se han reflejado los Recibos de Caja $recibos con Exito <img src='imagenes/confirm.png'><script></script></center></td></tr></table>";
			echo "<table class='inicio'><tr><td class='saludo1'><center>No se pudieron reflejar los Recibos de Caja $recibosfallidos <img src='imagenes/del.png'><script></script></center></td></tr></table>";
		}
		?>
	</form>
	</div>
	</div>
</body>

</html>
<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
sesion();
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
ini_set('max_execution_time', 720);
?>
<!doctype>
<html lang="es">

<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=9">
	<title>IDEAL 10 - Presupuesto</title>
	<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css">
	<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css">
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css">
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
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

		function excell2(cuenta, seccpresupuestal, programatico, cpc, fuente, bpin, vigengasto) {
			//document.form2.action = "ccp-ejecucionpresupuestalcuipoexcel2.php?cuenta=" + cuenta + "&seccpresupuestal=" + seccpresupuestal + "&programatico=" + programatico + "&cpc=" + cpc + "&fuente=" + fuente + "&bpin=" + bpin + "&vigengasto=" + vigengasto;
			document.form2.action = "ccp-ejecucionpresupuestalcuipoexcel3.php?cuenta=" + cuenta;
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function ir_egreso_nomina(numegreso) {
			document.form2.action = "teso-pagonominaver.php?idegre=" + numegreso;
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function ir_egresos(numegreso) {
			document.form2.action = "tesoreria/pagos/egresos/ver/" + numegreso;
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function ir_obligacion_nomina(numobligacion) {
			document.form2.action = "hum-liquidarnominamirar.php?idnomi=" + numobligacion;
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function ir_obligaciones(numobligacion) {
			document.form2.action = "teso-egresoverccpet.php?idop=" + numobligacion;
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function ir_compromisos(numcompromiso, vigencia) {
			document.form2.action = "ccp-rpver.php?is=" + numcompromiso + "&vig=" + vigencia;
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function ir_disponibilidad(numcompromiso, vigencia) {
			document.form2.action = "ccp-cdpver.php?is=" + numcompromiso + "&vig=" + vigencia;
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
	</script>
	<?php
	function buscarfuentecuipo($codigo)
	{
		$linkbd = conectar_v7();
		$linkbd->set_charset("utf8");
		$sqlmax = "SELECT MAX(version) FROM ccpet_fuentes_cuipo";
		$resmax = mysqli_query($linkbd, $sqlmax);
		$rowmax = $resmax instanceof \mysqli_result ? mysqli_fetch_row($resmax) : null;
		$sql = "SELECT concuipocpc FROM ccpet_fuentes_cuipo WHERE codigo_fuente = '$codigo' AND version = '$rowmax[0]'";
		$res = mysqli_query($linkbd, $sql);
		$totalcli = $res instanceof \mysqli_result ? mysqli_num_rows($res) : null;
		$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
		return ($row[0]);
	}
	function buscarcpccuipo($codigo) //0-4
	{
		$linkbd = conectar_v7();
		$linkbd->set_charset("utf8");
		if (substr($codigo, 0, 1) <= 4) {
			$sqlmax = "SELECT MAX(version) FROM ccpetbienestransportables";
			$resmax = mysqli_query($linkbd, $sqlmax);
			$rowmax = $resmax instanceof \mysqli_result ? mysqli_fetch_row($resmax) : null;
			$sql = "SELECT concuipocpc FROM ccpetbienestransportables WHERE cpc = '$codigo' AND version = '$rowmax[0]'";
		} else {
			$sqlmax = "SELECT MAX(version) FROM ccpetservicios";
			$resmax = mysqli_query($linkbd, $sqlmax);
			$rowmax = $resmax instanceof \mysqli_result ? mysqli_fetch_row($resmax) : null;
			$sql = "SELECT concuipocpc FROM ccpetservicios WHERE cpc = '$codigo' AND version = '$rowmax[0]'";
		}
		$res = mysqli_query($linkbd, $sql);
		$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
		return ($row[0]);
	}
	function buscarprogramatico($codigo, $tipo)
	{
		$linkbd = conectar_v7();
		$linkbd->set_charset("utf8");
		$codm1 = substr($codigo, 0, 4);
		if ($tipo == '1') {
			$sqlproducto = "SELECT concuipom1 FROM ccpetproductos WHERE cod_producto LIKE '$codm1%'";
		} else {
			$sqlproducto = "SELECT concuipom2 FROM ccpetproductos WHERE cod_producto LIKE '$codm1%'";
		}
		$resproducto = mysqli_query($linkbd, $sqlproducto);
		$rowproducto = $resproducto instanceof \mysqli_result ? mysqli_fetch_row($resproducto) : null;
		return ($rowproducto[0]);
	}
	titlepag();
	?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'ccpet']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'ccpet']); ?>

	<span id="todastablas2"></span>
	<?php
	if ($_GET['cuenta'] != '') {
		$_POST['vcuenta'] = $_GET['cuenta'];
		$_POST['vseccpresupuestal'] = $_GET['seccpresupuestal'];
		$_POST['vprogramatico'] = $_GET['programatico'];
		$_POST['vcpc'] = $_GET['cpc'];
		$_POST['vfuente'] = $_GET['fuente'];
		$_POST['vbpin'] = $_GET['bpin'];
		$_POST['vvigengasto'] = $_GET['vigengasto'];
	}
	if (!$_POST['oculto1']) {
		$_POST['selcdp'] = '-1';
	}
	?>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="mypop=window.open('ccp-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="excell2(<?php echo "'" . $_POST['vcuenta'] . "', '" . $_POST['vseccpresupuestal'] . "', '" . $_POST['vprogramatico'] . "', '" . $_POST['vcpc'] . "', '" . $_POST['vfuente'] . "', '" . $_POST['vbpin'] . "', '" . $_POST['vvigengasto'] . "'"; ?>)" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;"></IFRAME>
		</div>
	</div>
	<form name="form2" method="post" action="">
		<input type="hidden" name="vcuenta" id="vcuenta" value="<?php echo $_POST['vcuenta']; ?>">
		<input type="hidden" name="vseccpresupuestal" id="vseccpresupuestal" value="<?php echo $_POST['vseccpresupuestal']; ?>">
		<input type="hidden" name="vprogramatico" id="vprogramatico" value="<?php echo $_POST['vprogramatico']; ?>">
		<input type="hidden" name="vcpc" id="vcpc" value="<?php echo $_POST['vcpc']; ?>">
		<input type="hidden" name="vfuente" id="vfuente" value="<?php echo $_POST['vfuente']; ?>">
		<input type="hidden" name="vbpin" id="vbpin" value="<?php echo $_POST['vbpin']; ?>">
		<input type="hidden" name="vvigengasto" id="vvigengasto" value="<?php echo $_POST['vvigengasto']; ?>">
		<table align="center" class="inicio">
			<tr>
				<td class="titulos" colspan="10">
					<p class="neon_titulos">.: Ejecución Presupuestal Cuenta Auxiliar</p>
				</td>
				<td class="cerrar" style="width:7%" onClick="location.href='ccp-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td class="tamano01" style="width:2.5cm;">Disponibilidad:</td>
				<td style="width:10%;"><input type="text" name="totaldisponibilidad" id="totaldisponibilidad" value="<?php echo $_POST['totaldisponibilidad']; ?>" style="width:98%;height:30px;" readonly></td>
				<td class="tamano01" style="width:2.5cm;">Compromisos:</td>
				<td style="width:10%;"><input type="text" name="totalcompromisos" id="totalcompromisos" value="<?php echo $_POST['totalcompromisos']; ?>" style="width:98%;height:30px;" readonly></td>
				<td class="tamano01" style="width:2.5cm;">Obligaciones:</td>
				<td style="width:10%;"><input type="text" name="totalobligaciones" id="totalobligaciones" value="<?php echo $_POST['totalobligaciones']; ?>" style="width:98%;height:30px;" readonly></td>
				<td class="tamano01" style="width:2.5cm;">Pagos:</td>
				<td style="width:10%;"><input type="text" name="totalpagos" id="totalpagos" value="<?php echo $_POST['totalpagos']; ?>" style="width:98%;height:30px;" readonly></td>
				<td class="tamano01" style="width:2.5cm;">CDP:</td>
				<td>
					<select name="selcdp" id="selcdp" onChange="document.form2.submit();" style="width:98%;height:30px;">
						<option value='-1'>SIN FILTRO</option>
					</select>
				</td>
				<td></td>
			</tr>
		</table>
		<input type="hidden" name="oculto1" id="oculto1" value='1'>
		<?php
		echo "
				<div class='subpantallap' style='height:66.5%; width:99.6%;'>
					<table class='inicio'>
						<tr style='text-align:center;'>
							<td class='titulos2'>Cuenta</td>
							<td class='titulos2'>Descripción</td>
							<td class='titulos2'>Vigencia Del Gasto</td>
							<td class='titulos2'>Sección Presupuestal</td>
							<td class='titulos2'>Programatico MGA</td>
							<td class='titulos2'>CPC</td>
							<td class='titulos2'>Fuentes</td>
							<td class='titulos2'>BPIN</td>
							<td class='titulos2'>Situación de Fondos</td>
							<td class='titulos2'>Politica Publica</td>
							<td class='titulos2'>Tercero CHIP</td>
							<td class='titulos2'>Inicial</td>
							<td class='titulos2'>Adiciones</td>
							<td class='titulos2'>Reducciones</td>
							<td class='titulos2'>Credito</td>
							<td class='titulos2'>Contracredito</td>
							<td class='titulos2'>Definitivo</td>
							<td class='titulos2'>Disponibilidad</td>
							<td class='titulos2'>Compromisos</td>
							<td class='titulos2'>Obligaciones</td>
							<td class='titulos2'>Pagos</td>
							<td class='titulos2'>Tipo Tabla</td>
						</tr>";
		$iter = "zebra1";
		$iter2 = "zebra2";
		unset($auxttcdp);
		$auxdisponibilidad = $auxcompromisos = $auxobligaciones = $auxpagos = 0;
		$nombretablatemporal = $_SESSION['tablatemporal'] . "EP";
		$sqlver = "
				SELECT id, codigocuenta, nombrecuenta, seccpresupuestal, vigenciagastos, programatico, bpin, cpc, fuente, situacionfondo, politicapublica, tercerochip, compromisos, obligaciones, pagos, tipotabla, fuente2, cpc2, programatico2, disponibilidad, apropiacionini, apropiaciondef, adiciones, reducciones, trascredito, trascontracredito, tten, tteg, tton, ttob, ttrp, ttcdp, tvigencia
				FROM $nombretablatemporal
				WHERE codigocuenta = '" . $_POST['vcuenta'] . "' AND seccpresupuestal = '" . $_POST['vseccpresupuestal'] . "' AND programatico2 = '" . $_POST['vprogramatico'] . "' AND cpc2 = '" . $_POST['vcpc'] . "' AND fuente2 = '" . $_POST['vfuente'] . "' AND bpin = '" . $_POST['vbpin'] . "' AND vigenciagastos = '" . $_POST['vvigengasto'] . "'
				ORDER BY id ASC";
		$resver = mysqli_query($linkbd, $sqlver);
		while ($rowver = $resver instanceof \mysqli_result ? mysqli_fetch_row($resver) : null) {
			if (($rowver[31] == $_POST['selcdp']) || ($_POST['selcdp'] == '-1')) {
				$rowredglobal = array_map(fn ($redglobalMember) => [$redglobalMember['tipo']], \App\TenantNetwork::members(['code' => (string) $rowver[3]]))[0] ?? null;
				$vardobleclick = '';
				if ($rowredglobal[0] == 'IN') {
					if ($rowver[26] != '0') {
						$vardobleclick = "onDblClick=\"ir_egreso_nomina('$rowver[26]');\"";
					} elseif ($rowver[27] != '0') {
						$vardobleclick = "onDblClick=\"ir_egresos('$rowver[27]');\"";
					} elseif ($rowver[28] != '0') {
						$vardobleclick = "onDblClick=\"ir_obligacion_nomina('$rowver[28]');\"";
					} elseif ($rowver[29] != '0') {
						$vardobleclick = "onDblClick=\"ir_obligaciones('$rowver[29]');\"";
					} elseif ($rowver[30] != '0') {
						$vardobleclick = "onDblClick=\"ir_compromisos('$rowver[30]','$rowver[32]');\"";
					} elseif ($rowver[31] != '0') {
						$vardobleclick = "onDblClick=\"ir_disponibilidad('$rowver[31]','$rowver[32]');\"";
					}
				}
				echo "
							<input type='hidden' name='infpcelda01[]' value='$rowver[1]'/>
							<input type='hidden' name='infpcelda02[]' value='$rowver[2]'/>
							<input type='hidden' name='infpcelda03[]' value='$rowver[4]'/>
							<input type='hidden' name='infpcelda04[]' value='$rowver[3]'/>
							<input type='hidden' name='infpcelda05[]' value='$rowver[18] ($rowver[5])'/>
							<input type='hidden' name='infpcelda06[]' value='$rowver[17] ($rowver[7])'/>
							<input type='hidden' name='infpcelda07[]' value='$rowver[16] ($rowver[8])'/>
							<input type='hidden' name='infpcelda08[]' value='$rowver[6]'/>
							<input type='hidden' name='infpcelda09[]' value='$rowver[9]'/>
							<input type='hidden' name='infpcelda10[]' value='$rowver[10]'/>
							<input type='hidden' name='infpcelda11[]' value='$rowver[11]'/>
							<input type='hidden' name='infpcelda12[]' value='$rowver[20]'/>
							<input type='hidden' name='infpcelda13[]' value='$rowver[22]'/>
							<input type='hidden' name='infpcelda14[]' value='$rowver[23]'/>
							<input type='hidden' name='infpcelda15[]' value='$rowver[24]'/>
							<input type='hidden' name='infpcelda16[]' value='$rowver[25]'/>
							<input type='hidden' name='infpcelda17[]' value='$rowver[21]'/>
							<input type='hidden' name='infpcelda18[]' value='$rowver[19]'/>
							<input type='hidden' name='infpcelda19[]' value='$rowver[12]'/>
							<input type='hidden' name='infpcelda20[]' value='$rowver[13]'/>
							<input type='hidden' name='infpcelda21[]' value='$rowver[14]'/>
							<input type='hidden' name='infpcelda22[]' value='$rowver[15]'/>
							<tr class='$iter' $vardobleclick>
								<td>$rowver[1]</td>
								<td>$rowver[2]</td>
								<td>$rowver[4]</td>
								<td>$rowver[3]</td>
								<td>$rowver[18] ($rowver[5])</td>
								<td>$rowver[17] ($rowver[7])</td>
								<td>$rowver[16] ($rowver[8])</td>
								<td>$rowver[6]</td>
								<td>$rowver[9]</td>
								<td>$rowver[10]</td>
								<td>$rowver[11]</td>
								<td style='text-align:right;'>$" . number_format((float) ($rowver[20] ?? 0), 2, ',', '.') . "</td>
								<td style='text-align:right;'>$" . number_format((float) ($rowver[22] ?? 0), 2, ',', '.') . "</td>
								<td style='text-align:right;'>$" . number_format((float) ($rowver[23] ?? 0), 2, ',', '.') . "</td>
								<td style='text-align:right;'>$" . number_format((float) ($rowver[24] ?? 0), 2, ',', '.') . "</td>
								<td style='text-align:right;'>$" . number_format((float) ($rowver[25] ?? 0), 2, ',', '.') . "</td>
								<td style='text-align:right;'>$" . number_format((float) ($rowver[21] ?? 0), 2, ',', '.') . "</td>
								<td style='text-align:right;'>$" . number_format((float) ($rowver[19] ?? 0), 2, ',', '.') . "</td>
								<td style='text-align:right;'>$" . number_format((float) ($rowver[12] ?? 0), 2, ',', '.') . "</td>
								<td style='text-align:right;'>$" . number_format((float) ($rowver[13] ?? 0), 2, ',', '.') . "</td>
								<td style='text-align:right;'>$" . number_format((float) ($rowver[14] ?? 0), 2, ',', '.') . "</td>
								<td>$rowver[15]</td>
							</tr>";
				$aux = $iter;
				$iter = $iter2;
				$iter2 = $aux;
				$auxdisponibilidad += $rowver[19];
				$auxcompromisos += $rowver[12];
				$auxobligaciones += $rowver[13];
				$auxpagos += $rowver[14];
			}
			$ch = esta_en_array($auxttcdp, $rowver[31]);
			if ($ch < 1) {
				$auxttcdp[] = $rowver[31];
			}
		}
		echo "
					</table>
				</div>
				<script>
				document.form2.totaldisponibilidad.value = '$" . number_format((float) ($auxdisponibilidad ?? 0), 0, ',', '.') . "';
				document.form2.totalcompromisos.value = '$" . number_format((float) ($auxcompromisos ?? 0), 0, ',', '.') . "';
				document.form2.totalobligaciones.value = '$" . number_format((float) ($auxobligaciones ?? 0), 0, ',', '.') . "';
				document.form2.totalpagos.value = '$" . number_format((float) ($auxpagos ?? 0), 0, ',', '.') . "';
				</script>";
		for ($zz = 0; $zz < count(is_countable($auxttcdp) ? $auxttcdp : (array) $auxttcdp); $zz++) {
			if ($_POST['selcdp'] == $auxttcdp[$zz]) {
				$selactiva = "option.selected = true;";
			} else {
				$selactiva = "";
			}
			echo "
					<script>
						var select = document.getElementById('selcdp');
						var option = document.createElement('option');
						option.value = '$auxttcdp[$zz]';
						option.text = '$auxttcdp[$zz]';
						$selactiva
						select.appendChild(option).appendChild(option);
					</script>";
		}
		?>
	</form>
	</div>
	</div>
</body>

</html>
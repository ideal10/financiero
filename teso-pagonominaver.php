<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
require "conversor.php";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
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
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
	<meta name="viewport" content="user-scalable=no">
	<title>:: IDEAL 10 - Tesorer&iacute;a</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<style>
		input[type='text'] {
			height: 30px;
		}

		input[type='search'] {
			height: 30px;
		}

		select {
			height: 30px;
		}
	</style>
	<script>
		function buscacta(e) {
			if (document.form2.cuenta.value != "") {
				document.form2.bc.value = '1';
				document.form2.submit();
			}
		}

		function validar() {
			document.form2.submit();
		}

		function validar(id) {
			document.form2.ncomp.value = id;
			document.form2.submit();
		}

		function buscaop(e) {
			if (document.form2.orden.value != "") {
				document.form2.bop.value = '1';
				document.form2.submit();
			}
		}

		function calcularpago() {
			valorp = document.form2.valor.value;
			descuentos = document.form2.totaldes.value;
			valorc = valorp - descuentos;
			document.form2.valorcheque.value = valorc;
			document.form2.valoregreso.value = valorp;
			document.form2.valorretencion.value = descuentos;
		}

		function pdf() {
			document.form2.action = "teso-pagonominapdf";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function adelante() {
			if (parseFloat(document.form2.ncomp.value) < parseFloat(document.form2.maximo.value)) {
				document.form2.oculto.value = 1;
				document.form2.ncomp.value = parseFloat(document.form2.ncomp.value) + 1;
				document.form2.egreso.value = parseFloat(document.form2.egreso.value) + 1;
				document.form2.action = "teso-pagonominaver";
				document.form2.submit();
			}
		}

		function atrasc() {
			if (document.form2.ncomp.value > 1) {
				document.form2.oculto.value = 1;
				document.form2.ncomp.value = document.form2.ncomp.value - 1;
				document.form2.egreso.value = document.form2.egreso.value - 1;
				document.form2.action = "teso-pagonominaver";
				document.form2.submit();
			}
		}

		function iratras(scrtop, numpag, limreg, filtro) {
			var idcta = document.getElementById('ncomp').value;
			location.href = "teso-buscapagonomina?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>

	<span id="todastablas2"></span>
	<?php $numpag = $_GET['numpag'];
	$limreg = $_GET['limreg'];
	$scrtop = 22 * $totreg; ?>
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
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onClick="location.href='teso-buscapagonomina'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="<?php echo paginasnuevas("teso"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="pdf()" style="width:29px;height:25px;" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
			<button type="button" onClick="iratras(<?php echo "$scrtop,$numpag,$limreg,$filtro"; ?>)" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atras</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
	<form name="form2" method="post" action="">
		<?php
		$_POST['vigencia'] = $vigencia = date('Y');
		$sqlr = "SELECT * FROM cuentapagar WHERE estado='S'";
		$res = mysqli_query($linkbd, $sqlr);
		while ($row = ($res ? mysqli_fetch_row($res) : null)) {
			$_POST['cuentapagar'] = $row[1];
		}
		//*********** cuenta origen va al credito y la destino al debito
		if (! $_POST['oculto']) {
			$sqlr = "SELECT * FROM cuentapagar WHERE estado='S' ";
			$res = mysqli_query($linkbd, $sqlr);
			while ($row = ($res ? mysqli_fetch_row($res) : null)) {
				$_POST['cuentapagar'] = $row[1];
			}
			$sqlr = "SELECT * FROM tesoegresosnomina ORDER BY id_EGRESO DESC";
			$res = mysqli_query($linkbd, $sqlr);
			$r = ($res ? mysqli_fetch_row($res) : null);
			$_POST['maximo'] = $r[0];
			$_POST['ncomp'] = $_GET['idegre'];
			$check1 = "checked";
		}
		if (($_POST['oculto'] == '1') || (! $_POST['oculto'])) {
			$sqlr = "SELECT * FROM tesoegresosnomina WHERE id_egreso='" . $_POST['ncomp'] . "'";
			$res = mysqli_query($linkbd, $sqlr);
			$consec = 0;
			while ($r = ($res ? mysqli_fetch_row($res) : null)) {
				$consec = $r[0];
				$_POST['orden'] = $r[2];
				$_POST['estado'] = $r[13];
				$_POST['tipop'] = $r[14];
				$_POST['banco'] = $r[9];
				$_POST['vigenciaegr'] = $r[9];
				if ($_POST['tipop'] == 'transferencia') {
					$_POST['ntransfe'] = $r[10];
				} else {
					$_POST['ncheque'] = $r[10];
				}
				$_POST['cb'] = $r[12];
				$_POST['transferencia'] = $r[12];
				$_POST['fecha'] = $r[3];
			}
			preg_match("/([0-9]{4})\-([0-9]{2})\-([0-9]{2})/", $_POST['fecha'], $fecha);
			$fechaf = "$fecha[3]/$fecha[2]/$fecha[1]";
			$_POST['fecha'] = $fechaf;
			$_POST['egreso'] = $consec;
		}
		switch ($_POST['tabgroup1']) {
			case 1:
				$check1 = 'checked';
				break;
			case 2:
				$check2 = 'checked';
				break;
			case 3:
				$check3 = 'checked';
		}
		//*** busca detalle cdp	
		if ($_POST['orden'] != '') {
			$sqlr = "SELECT * FROM tesoegresosnomina WHERE id_egreso='" . $_POST['ncomp'] . "'";
			$resp = mysqli_query($linkbd, $sqlr);
			$row = ($resp ? mysqli_fetch_row($resp) : null);
			$_POST['concepto'] = $row[8];
			$_POST['tercero'] = $row[11];
			$_POST['ntercero'] = buscatercero($_POST['tercero']);
			$_POST['valororden'] = $row[7];
			$_POST['retenciones'] = 0;
			$_POST['totaldes'] = number_format($_POST['retenciones'], 2);
			$_POST['valorpagar'] = $_POST['valororden'] - $_POST['retenciones'];
			$_POST['bop'] = "";
		} else {
			$_POST['cdp'] = "";
			$_POST['detallecdp'] = "";
			$_POST['tercero'] = "";
			$_POST['ntercero'] = "";
			$_POST['bop'] = "";
		}
		?>
		<table class="inicio" style="border:none!">
			<tr>
				<td class="titulos">Comprobante de Egreso Nomina</td>
				<td width="74" class="cerrar">
					<a href="teso-principal.php">Cerrar</a>
				</td>
			</tr>
		</table>
		<table class="inicio">
			<tr>
				<td class="saludo1" style="width: 7%">No Egreso:</td>
				<td style="width:10%;">
					<img src="imagenes/back.png" onClick="atrasc()" class="icobut" title="Anterior" />&nbsp;<input name="cuentapagar" type="hidden" value="<?php echo $_POST['cuentapagar'] ?>" /><input name="egreso" type="text" value="<?php echo $_POST['egreso'] ?>" size="10" onKeyUp="return tabular(event,this)" onBlur="buscarp(event)" onChange="validar(document.form2.egreso.value)" /><input name="ncomp" id="ncomp" type="hidden" value="<?php echo $_POST['ncomp'] ?>" />&nbsp;<img src="imagenes/next.png" onClick="adelante()" class="icobut" title="Sigiente" />
					<input type="hidden" value="a" name="atras" />
					<input type="hidden" value="s" name="siguiente" />
					<input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo">
				</td>
				<td style="width:7%;" class="saludo1">Fecha: </td>
				<td style="width:10%;">
					<input id="fc_1198971545" name="fecha" type="text" value="<?php echo $_POST['fecha'] ?>" maxlength="10" style="width:80%;" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" />&nbsp;<img src="imagenes/calendario04.png" class="icobut" onClick="displayCalendarFor('fc_1198971545');" title="Calendario" />
				</td>
				<td class="saludo1" style="width: 7% !important">Forma de Pago:</td>
				<td>
					<select name="tipop" style="width: 100% ">
						<?php
						switch ($_POST['tipop']) {
							case '':
								echo "<option value='' SELECTED>Sin Forma de pago</option>";
								break;
							case 'cheque':
								echo "<option value='cheque' SELECTED>Cheque</option>";
								break;
							case 'transferencia':
								echo "<option value='transferencia' SELECTED>Transferencia</option>";
								break;
						}
						?>
					</select>
				</td>
				<td width="20%" rowspan="5" style="background-image:url('imagenes/cheque04.png');background-repeat: no-repeat;background-position:center; background-size:200px "></td>
			</tr>
			<tr>
				<td class="saludo1">No Orden Pago:</td>
				<td style="width:10%;">
					<input name="orden" type="text" value="<?php echo $_POST['orden'] ?>" style="width:100%;" onKeyUp="return tabular(event,this)" onBlur="buscaop(event)" readonly />
					<input type="hidden" value="0" name="bop" />
				</td>
				<td style="width:8%;" class="saludo1">Tercero:</td>
				<td style="width:10%;">
					<input id="tercero" type="text" name="tercero" style="width:100%;" onKeyUp="return tabular(event,this)" onBlur="buscater(event)" value="<?php echo $_POST['tercero'] ?>" readonly />
				</td>
				<td colspan="2">
					<input name="ntercero" type="text" value="<?php echo $_POST['ntercero'] ?>" style="width:100%;" readonly>
				</td>
			</tr>
			<tr>
				<td class="saludo1">Concepto:</td>
				<td colspan="5" style="width:38%;">
					<input name="concepto" type="text" style="width:100%;" value="<?php echo $_POST['concepto'] ?>" readonly>
				</td>
			</tr>
			<?php
			//**** if del cheques
			if ($_POST['tipop'] == 'cheque') {
				echo "
						<tr>
							<td class='saludo1'>Cuenta Bancaria:</td>
							<td style='width:10%;'>
								<select 'id=banco' name='banco' onChange='validar()' onKeyUp='return tabular(event,this)'/>";
				$sqlr = "SELECT T1.estado,T1.cuenta,T1.ncuentaban,T1.tipo,T2.razonsocial,T1.tercero FROM tesobancosctas AS T1,terceros AS T2 WHERE T1.tercero=T2.cedulanit AND T1.estado='S' AND T1.tipo='Corriente'";
				$res = mysqli_query($linkbd, $sqlr);
				while ($row = ($res ? mysqli_fetch_row($res) : null)) {
					if ($_POST['banco'] == $row[1]) {
						echo "<option value='$row[1]' SELECTED>$row[2] - Cuenta $row[3]</option>";
						$_POST['nbanco'] = $row[4];
						$_POST['ter'] = $row[5];
						$_POST['cb'] = $row[2];
						$_POST['tcta'] = $row[3];
					}
				}
				echo "
								</select>
								<input type='hidden' name='tcta' value='" . $_POST['tcta'] . "'/>
								<input type='hidden' name='cb' value='" . $_POST['cb'] . "'/>
								<input type='hidden' id='ter' name='ter' value='" . $_POST['ter'] . "'/>
								<input type='hidden' id='vigenciaegr' name='vigenciaegr' value='" . $_POST['vigenciaegr'] . "'/>
							</td>
							<td colspan='2'>
								<input type='text' id='nbanco' name='nbanco' value='" . $_POST['nbanco'] . "' size='50' readonly/>
							</td>
							<td style='width:10%;' class='saludo1'>Cheque:</td>
							<td style='width:10%;'>
								<input type='text 'id='ncheque' name='ncheque' value='" . $_POST['ncheque'] . " 'size='20' readonly/>
							</td>
						</tr>";
			} //cierre del if de cheques
			//**** if del transferencias
			if ($_POST['tipop'] == 'transferencia') {
				echo "
						<tr>
							<td class='saludo1'>Cuenta Bancaria:</td>
							<td>
								<select id='banco' name='banco' style='width: 100%'>";
				$sqlr = "SELECT T1.estado,T1.cuenta,T1.ncuentaban,T1.tipo,T2.razonsocial,T1.tercero FROM tesobancosctas AS T1,terceros AS T2 WHERE T1.tercero=T2.cedulanit AND T1.estado='S'";
				$res = mysqli_query($linkbd, $sqlr);
				while ($row = ($res ? mysqli_fetch_row($res) : null)) {
					if ($_POST['banco'] == $row[1]) {
						echo "<option value='$row[1]' SELECTED>$row[2] - Cuenta $row[3]</option>";
						$_POST['nbanco'] = $row[4];
						$_POST['ter'] = $row[5];
						$_POST['cb'] = $row[2];
						$_POST['tcta'] = $row[3];
					}
				}
				echo "
								</select>
								<input type='hidden' name='tcta' value='" . $_POST['tcta'] . "'/>
								<input type='hidden' name='cb' value='" . $_POST['cb'] . "'/>
								<input type='hidden' name='ter' id='ter' value='" . $_POST['ter'] . "'/>
							</td>
							<td colspan='2'>
								<input type='text' name='nbanco' id='nbanco' style='width:100%;' value='" . $_POST['nbanco'] . "' size='50' readonly/>
							</td>
							<td class='saludo1'>No Transferencia:</td>
							<td >
								<input type='text' name='ntransfe' id='ntransfe' value='" . $_POST['ntransfe'] . "' size='20'/>
							</td>
						</tr>";
			} //cierre del if de cheques
			?>
			<tr>
				<td class="saludo1">Valor Orden:</td>
				<td style="width:10%;">
					<input name="valororden" type="text" id="valororden" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['valororden'] ?>" readonly />
				</td>
				<td style="width:8%;" class="saludo1">Retenciones:</td>
				<td style="width:10%;">
					<input name="retenciones" type="text" id="retenciones" style="width:100%;" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['retenciones'] ?>" readonly />
				</td>
				<td style="width:10%;" class="saludo1">Valor a Pagar:</td>
				<td style="width:10%;">
					<input name="valorpagar" type="text" id="valorpagar" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['valorpagar'] ?>" readonly />
					<input type="hidden" name="oculto" value="1" />
					<input type="hidden" name="estado" value="<?php echo $_POST['estado'] ?>" />
				</td>
			</tr>
		</table>
		<div class="subpantallac4">
			<table class="inicio">
				<tr>
					<td colspan="8" class="titulos">Detalle Egreso Nomina</td>
				</tr>
				<tr>
					<td class="titulos2">No</td>
					<td class="titulos2">Nit</td>
					<td class="titulos2">Tercero</td>
					<td class="titulos2">CC</td>
					<td class="titulos2">Cta Presupuestal</td>
					<td class="titulos2">Valor</td>
				</tr>
				<?php
				if ($_POST['elimina'] != '') {
					$posi = $_POST['elimina'];
					unset($_POST['dccs'][$posi]);
					unset($_POST['dvalores'][$posi]);
					$_POST['dccs'] = array_values($_POST['dccs']);
				}
				if ($_POST['agregadet'] == '1') {
					$_POST['dccs'][] = $_POST['cc'];
					$_POST['agregadet'] = '0';
					echo "
							<script>
								document.form2.banco.value='';
								document.form2.nbanco.value='';
								document.form2.banco2.value='';
								document.form2.nbanco2.value='';
								document.form2.cb.value='';
								document.form2.cb2.value='';
								document.form2.valor.value='';
								document.form2.numero.value='';
								document.form2.agregadet.value='0';
								document.form2.numero.select();
								document.form2.numero.focus();
							</script>";
				}
				$_POST['totalc'] = 0;
				$sqlr = "SELECT * FROM tesoegresosnomina_det where id_egreso='" . $_POST['egreso'] . "' AND estado='S'";
				$iter = 'saludo1a';
				$iter2 = 'saludo2';
				$dcuentas[] = [];
				$dncuentas[] = [];
				$resp2 = mysqli_query($linkbd, $sqlr);
				while ($row2 = ($resp2 ? mysqli_fetch_row($resp2) : null)) {
					$nid = $row2[3];
					$nombre = buscacuentapres($row2[6], 2);
					$tercero = buscatercero($row2[4]);
					echo "
							<input type='hidden' size='1' name='tedet[]' value='" . $row2[3] . "'/>
							<input type='hidden' name='decuentas[]' value='" . $row2[4] . "'/>
							<input type='hidden' name='dencuentas[]' value='" . $tercero . "'/>
							<input type='hidden' name='deccs[]' value='" . $row2[7] . "'/>
							<input type='hidden' name='derecursos[]' value='" . $row2[6] . "'/>
							<input type='hidden' name='devalores[]' value='" . $row2[8] . "'/>
							<tr class='$iter'>
								<td>$row2[3]</td>
								<td>$row2[4]</td>
								<td>$tercero</td>
								<td>$row2[7]</td>
								<td>$row2[6]</td>
								<td>$row2[8]</td>
							</tr>";
					$_POST['totalc'] = $_POST['totalc'] + $row2[8];
					$_POST['totalcf'] = number_format($_POST['totalc'], 2, ".", ",");
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
				}
				$resultado = convertir($_POST['valorpagar']);
				$_POST['letras'] = $resultado . " PESOS M/CTE";
				echo "
						<input type='hidden' name='totalcf' value='" . $_POST['totalcf'] . "'/>
						<input type='hidden' name='totalc' value='" . $_POST['totalc'] . "'/>
						<input type='hidden' name='letras' value='" . $_POST['letras'] . "'/>
						<tr class='$iter'>
							<td colspan='4'></td>
							<td>Total</td>
							<td>" . $_POST['totalcf'] . "</td>
						</tr>
						<tr>
							<td class='saludo1'>Son:</td> 
							<td colspan='5' class='saludo1'>" . $_POST['letras'] . "</td>
						</tr>
						<script>document.form2.valor.value=" . $_POST['totalc'] . ";</script>";
				?>
			</table>
		</div>
		<?php
		if ($_POST['oculto'] == '2') {
			preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
			$fechaf = "$fecha[3]-$fecha[2]-$fecha[1]";
			//************CREACION DEL COMPROBANTE CONTABLE ************************
			$sqlr = "UPDATE tesoegresos SET fecha='$fechaf' WHERE id_egreso='" . $_POST['egreso'] . "'";
			$res = mysqli_query($linkbd, $sqlr);
			$sqlr = "UPDATE comprobante_cab SET fecha='$fechaf' WHERE numerotipo='" . $_POST['egreso'] . "' AND tipo_comp=6";
			$res = mysqli_query($linkbd, $sqlr);
		} //************ FIN DE IF OCULTO************
		?>
	</form>
</body>

</html>
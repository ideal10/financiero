<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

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
	<title>IDEAL 10 - Contabilidad</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<script src="css/programas.js?<?php filemtime('css/programas.js'); ?>"></script>
	<script src="css/calendario.js?<?php filemtime('css/calendario.js'); ?>"></script>
	<script>
		function validar() {
			document.form2.submit();
		}

		function guardar() {
			if (document.form2.fecha.value != '') {
				if (confirm("Esta Seguro de Guardar")) {
					document.form2.oculto.value = 2;
					document.form2.vari.value = '3';
					document.form2.submit();
				}
			} else {
				alert('Faltan datos para completar el registro');
				document.form2.fecha.focus();
				document.form2.fecha.select();
			}
		}

		function calcularpago() {
			valorp = document.form2.valor.value;
			descuentos = document.form2.totaldes.value;
			valorc = valorp - descuentos;
			document.form2.valorcheque.value = valorc;
			document.form2.valoregreso.value = valorp;
			document.form2.valorretencion.value = descuentos;
			document.form2.vari.value = '3';
			document.form2.submit();
		}

		function pdf() {
			document.form2.action = "pdfcxp.php";
			document.form2.target = "_BLANK";
			document.form2.vari.value = '3';
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function adelante() {
			if (parseFloat(document.form2.ncomp.value) < parseFloat(document.form2.maximo.value)) {
				document.form2.oculto.value = 1;
				document.form2.ncomp.value = parseFloat(document.form2.ncomp.value) + 1;
				document.form2.idcomp.value = parseFloat(document.form2.idcomp.value) + 1;
				document.form2.action = "cont-egreso-reflejar.php";
				//document.form2.vari.value='3';
				document.form2.submit();
			}
		}

		function atrasc() {
			if (document.form2.ncomp.value > 1) {
				document.form2.oculto.value = 1;
				document.form2.ncomp.value = document.form2.ncomp.value - 1;
				document.form2.idcomp.value = document.form2.idcomp.value - 1;
				document.form2.action = "cont-egreso-reflejar.php";
				//document.form2.vari.value='3';
				document.form2.submit();
			}
		}

		function checkinicios() {
			cali = document.getElementsByName('inicios[]');
			for (var i = 0; i < cali.length; i++) {
				if (document.getElementById("inicia").checked == true) {
					cali.item(i).checked = true;
					document.getElementById("inicia").value = 1;
				} else {
					cali.item(i).checked = false;
					document.getElementById("inicia").value = 0;
					document.getElementById("inicia").value = 0;
				}
			}
			//document.form2.vari.value='3';
			document.form2.submit();
		}

		function checker() {
			document.form2.vari.value = '3';
			document.form2.submit();
		}

		function validar2() {
			document.form2.oculto.value = 1;
			document.form2.ncomp.value = document.form2.idcomp.value;
			document.form2.action = "cont-egreso-reflejar.php";
			//document.form2.vari.value='3';
			document.form2.submit();
		}

		function direccionaCuentaGastos(row) {
			window.open("cont-editarcuentagastos.php?idcta=" + row);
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
			<button type="button" onclick="location.href='cont-buscaegreso-reflejar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Reflejar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M400-280h160v-80H400v80Zm0-160h280v-80H400v80ZM280-600h400v-80H280v80Zm200 120ZM265-80q-79 0-134.5-55.5T75-270q0-57 29.5-102t77.5-68H80v-80h240v240h-80v-97q-37 8-61 38t-24 69q0 46 32.5 78t77.5 32v80Zm135-40v-80h360v-560H200v160h-80v-160q0-33 23.5-56.5T200-840h560q33 0 56.5 23.5T840-760v560q0 33-23.5 56.5T760-120H400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='cont-reflejardocs.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<form name="form2" method="post" action="">
		<?php
		function generaRetenciones($orden, $valor)
		{
			$linkbd = conectar_v7();
			$linkbd->set_charset("utf8");
			$total = 0;
			$sql = "SELECT porcentaje FROM tesoordenpago_retenciones WHERE id_orden=$orden AND estado='S' ";
			$result = mysqli_query($linkbd, $sql);
			$num = $result instanceof \mysqli_result ? mysqli_num_rows($result) : null;
			if ($num == 0) {
				$total = $valor;
			} else {
				while ($row = $result instanceof \mysqli_result ? mysqli_fetch_row($result) : null) {
					$total += ($valor * $row[0]) / 100;
				}
			}
			return $total;
		}
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
		if ($_POST['oculto'] == '1') {
			$_POST['causacion'] = 1;
		}
		//*********** cuenta origen va al credito y la destino al debito
		if ($_GET['consecutivo'] != "") {
			echo "<script>document.getElementById('codrec').value=$_GET[consecutivo];</script>";
		}
		if (!$_POST['oculto']) {
			$sqlr = "select *from cuentapagar where estado='S' ";
			$res = mysqli_query($linkbd, $sqlr);
			while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
				$_POST['cuentapagar'] = $row[1];
			}
			$sqlr = "select * from tesoordenpago WHERE tipo_mov='201' ORDER BY id_orden DESC";
			$res = mysqli_query($linkbd, $sqlr);
			$r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
			$_POST['maximo'] = $r[0];
			if ($_POST['codrec'] != "" || $_GET['consecutivo'] != "") {
				if ($_POST['codrec'] != "") {
					$sqlr = "select * from tesoordenpago WHERE id_orden='$_POST[codrec]' AND tipo_mov='201' ";
				} else {
					$sqlr = "select * from tesoordenpago WHERE id_orden='$_GET[consecutivo]' AND tipo_mov='201'";
				}
			} else {
				$sqlr = "select * from tesoordenpago WHERE tipo_mov='201' ORDER BY id_orden DESC";
			}
			$res = mysqli_query($linkbd, $sqlr);
			$r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
			$_POST['ncomp'] = $r[0];
			$check1 = "checked";
			$fec = date("d/m/Y");
			if ($_GET['idop'] != "") {
				$_POST['ncomp'] = $_GET['idop'];
			}
			$vigusu = $vigusu;
			$sqlr = "select * from tesoordenpago where tipo_mov='201' AND id_orden='$_POST[ncomp]'";
			$res = mysqli_query($linkbd, $sqlr);
			$consec = 0;
			while ($r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
				$consec = $r[0];
				preg_match("/([0-9]{4})\-([0-9]{2})\-([0-9]{2})/", $r[2], $fecha);
				$_POST['fecha'] = "$fecha[3]/$fecha[2]/$fecha[1]";
				$_POST['compcont'] = $r[1];
				$_POST['rp'] = $r[4];
				$_POST['estado'] = $r[13];
				$_POST['estadoc'] = $r[13];
				$_POST['medioDePago']	= $r[19];
				if ($_POST['medioDePago'] == '')
					$_POST['medioDePago'] = '-1';
			}
			$_POST['idcomp'] = $consec;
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
		$sqlr = "select * from tesoordenpago where id_orden=$_POST[idcomp] AND tipo_mov='201' ";
		$res = mysqli_query($linkbd, $sqlr);
		while ($r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
			preg_match("/([0-9]{4})\-([0-9]{2})\-([0-9]{2})/", $r[2], $fecha);
			$_POST['fecha'] = "$fecha[3]/$fecha[2]/$fecha[1]";
			$_POST['vigencia'] = $fecha[1];
			$_POST['rp'] = $r[4];
			$sql = "SELECT destino FROM tesoordenpago_almacen WHERE id_orden='$_POST[idcomp]' ";
			$res = mysqli_query($linkbd, $sql);
			$fila = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
			$_POST['destino'] = $fila[0];
			$sqlr1 = "select * from tesoordenpago where id_orden=$_POST[idcomp] AND tipo_mov='401' ";
			$res1 = mysqli_query($linkbd, $sqlr1);
			$cont = $res1 instanceof \mysqli_result ? mysqli_num_rows($res1) : null;
			if ($cont > 0) {
				$_POST['estado'] = "R";
			} else {
				$_POST['estado'] = $r[13];
			}
			$_POST['estadoc'] = $r[13];
			$_POST['medioDePago']	= $r[19];
			if ($_POST['medioDePago'] == '')
				$_POST['medioDePago'] = '-1';
		}
		$nresul = buscaregistro($_POST['rp'], $vigusu);
		$_POST['cdp'] = $nresul;
		//*** busca detalle cdp
		$sqlr = "select pptorp.vigencia,pptorp.consvigencia,pptocdp.objeto,pptorp.estado,pptocdp.consvigencia,pptorp.valor,pptorp.saldo, pptorp.tercero,pptocdp.objeto from pptorp,pptocdp where pptorp.estado='S' and pptocdp.consvigencia='$_POST[cdp]' and pptorp.idcdp=pptocdp.consvigencia and pptorp.consvigencia='$_POST[rp]' and pptorp.vigencia=$vigusu and pptorp.idcdp=pptocdp.consvigencia and pptocdp.vigencia=$_POST[vigencia] and pptorp.tipo_mov='201' AND pptocdp.tipo_mov='201' order by pptorp.vigencia,pptorp.consvigencia,pptocdp.objeto,pptorp.estado";
		$resp = mysqli_query($linkbd, $sqlr);
		$row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null;
		$_POST['detallecdp'] = $row[2];
		$sqlr = "Select *from tesoordenpago where tipo_mov='201' and id_orden=" . $_POST['idcomp'];
		$resp = mysqli_query($linkbd, $sqlr);
		$row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null;
		$_POST['tercero'] = $row[6];
		$_POST['ntercero'] = buscatercero($_POST['tercero']);
		$_POST['valorrp'] = $row[8];
		$_POST['saldorp'] = $row[9];
		$_POST['cdp'] = $row[4];
		$_POST['valor'] = $row[10];
		$_POST['cc'] = $row[5];
		$_POST['detallegreso'] = $row[7];
		$_POST['valoregreso'] = $_POST['valor'];
		$_POST['valorretencion'] = $row[12];
		$_POST['base'] = $row[14];
		$_POST['iva'] = $row[15];
		$_POST['valorcheque'] = \App\LegacyNumber::of($_POST['valoregreso']) - \App\LegacyNumber::of($_POST['valorretencion']);
		?>
		<div class="tabsic">
			<div class="tab">
				<input type="radio" id="tab-1" name="tabgroup1" value="1" <?php echo $check1; ?>>
				<label for="tab-1">Liquidacion CxP</label>
				<div class="content">
					<table class="inicio" align="center">
						<tr>
							<td class="titulos" colspan="10">Liquidacion CxP</td>
							<td class="cerrar" style="width:7%" onClick="location.href='cont-principal.php'">Cerrar</td>
						</tr>
						<tr>
							<td style="width:4.5cm" class="saludo1">Numero CxP:</td>
							<td style="width:6%">
								<img src="imagenes/back.png" title="anterior" onClick="atrasc()" class="icobut" />&nbsp;<input name="idcomp" type="text" style="width:50%" value="<?php echo $_POST['idcomp'] ?>" onBlur="validar2()" onKeyUp="return tabular(event,this)" />&nbsp;<img src="imagenes/next.png" title="siguiente" onClick="adelante()" class="icobut" />
							</td>
							<input name="ncomp" type="hidden" value="<?php echo $_POST['ncomp'] ?>">
							<input name="compcont" type="hidden" value="<?php echo $_POST['compcont'] ?>">
							<input type="hidden" value="a" name="atras">
							<input type="hidden" value="s" name="siguiente">
							<input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo">
							<input type="hidden" value="<?php echo $_POST['codrec'] ?>" name="codrec" id="codrec">
							<td style="width:2.5cm" class="saludo1">Fecha: </td>
							<td style="width:6%"><input name="fecha" type="text" value="<?php echo $_POST['fecha'] ?>" style="width:100%" onKeyUp="return tabular(event,this)" readonly /></td>
							<td style="width:2.5cm" class="saludo1">Vigencia: </td>
							<td style="width:10%"><input name="vigencia" type="text" value="<?php echo $_POST['vigencia'] ?>" style="width:40%" onKeyUp="return tabular(event,this)" readonly />&nbsp;<input name="estadoc" type="text" value="<?php echo $_POST['estadoc'] ?>" style="width:40%" readonly /></td>
							<input name="estado" type="hidden" value="<?php echo $_POST['estado'] ?>">
							<td style="width:3.5cm" class="saludo1">Causacion Contable:</td>
							<td style="width:5%">
								<select name="causacion" id="causacion" onKeyUp="return tabular(event,this)">
									<option value="1" <?php if ($_POST['causacion'] == '1') echo "selected" ?>>Si</option>
									<option value="2" <?php if ($_POST['causacion'] == '2') echo "selected" ?>>No</option>
								</select>
							</td>
							<td class="saludo1" style="width:10%">Destino de compra:</td>
							<td width="21%">
								<select name="destcompra" id="destcompra" style="width: 95%">
									<?php
									if ($_POST['oculto'] != '2') {
										$sq = "SELECT * FROM pptorp_almacen WHERE id_rp='$_POST[rp]' AND vigencia='$_POST[vigencia]'";
										$resalma = mysqli_query($linkbd, $sq);
										$rowalma = $resalma instanceof \mysqli_result ? mysqli_fetch_row($resalma) : null;
										$_POST['destcompra'] = '';
										if ($rowalma[0] != '') {
											$_POST['destcompra'] = $rowalma[1];
										}
									}

									$sql = "SELECT * FROM almdestinocompra WHERE estado='S' ORDER BY codigo";
									$result = mysqli_query($linkbd, $sql);
									while ($row = $result instanceof \mysqli_result ? mysqli_fetch_row($result) : null) {
										if ($_POST['destcompra'] == $row[0]) {
											echo "<option value='$row[0]' SELECTED>$row[1]</option>";
										} else {
											echo "<option value='$row[0]'>$row[1]</option>";
										}
									}
									?>
								</select>

							</td>
						<tr>
							<td class="saludo1">Registro:</td>
							<td><input name="rp" type="text" value="<?php echo $_POST['rp'] ?>" style="width:100%" onKeyUp="return tabular(event,this)" readonly /></td>
							<input type="hidden" value="0" name="brp">
							<td class="saludo1">CDP:</td>
							<td><input type="text" id="cdp" name="cdp" value="<?php echo $_POST['cdp'] ?>" style="width:100%" readonly /></td>
							<td class="saludo1">Detalle RP:</td>
							<td colspan="5"><input type="text" id="detallecdp" name="detallecdp" value="<?php echo $_POST['detallecdp'] ?>" style="width:100%" readonly /></td>
						</tr>
						<tr>
							<td class="saludo1">Centro Costo:</td>
							<td>
								<select name="cc" onChange="validar()" onKeyUp="return tabular(event,this)">
									<?php
									$sqlr = "select *from centrocosto where estado='S'";
									$res = mysqli_query($linkbd, $sqlr);
									while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
										if ($row[0] == $_POST['cc']) {
											echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
										}
									}
									?>
								</select>
							</td>
							<td class="saludo1">Tercero:</td>
							<td><input id="tercero" type="text" name="tercero" style="width:100%" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['tercero'] ?>" readonly /></td>
							<td colspan="4"><input type="text" id="ntercero" name="ntercero" value="<?php echo $_POST['ntercero'] ?>" style="width:100%" readonly /></td>
							<td class="saludo1" style="width:3cm;">Medio de pago: </td>
							<td style="width:17%;">
								<select name="medioDePago" id="medioDePago" onKeyUp="return tabular(event,this)" disabled style="width:80%">
									<option value="-1" <?php if (($_POST['medioDePago'] == '-1')) echo "SELECTED"; ?>>Seleccione...</option>
									<option value="1" <?php if (($_POST['medioDePago'] == '1')) echo "SELECTED"; ?>>Con SF</option>
									<option value="2" <?php if ($_POST['medioDePago'] == '2') echo "SELECTED"; ?>>Sin SF</option>
								</select>
							</td>
						</tr>
						<tr>
							<td class="saludo1">Detalle Orden de Pago:</td>
							<td colspan="9"><input type="text" id="detallegreso" name="detallegreso" value="<?php echo $_POST['detallegreso'] ?>" style="width:100%" readonly></td>
						</tr>
						<tr>
							<td class="saludo1">Valor RP:</td>
							<td><input type="text" id="valorrp" name="valorrp" value="<?php echo number_format((float) ($_POST['valorrp'] ?? 0), 2, ',', '.') ?>" style="width:100%; text-align:right;" onKeyUp="return tabular(event,this)" readonly /></td>
							<td class="saludo1">Saldo RP:</td>
							<td><input type="text" id="saldorp" name="saldorp" value="<?php echo number_format((float) ($_POST['saldorp'] ?? 0), 2, ',', '.') ?>" style="width:100%; text-align:right;" onKeyUp="return tabular(event,this)" readonly /></td>
							<td class="saludo1">Valor a Pagar:</td>
							<td><input type="text" id="valor" name="valor" value="<?php echo number_format((float) ($_POST['valor'] ?? 0), 2, ',', '.') ?>" style="width:100%; text-align:right;" onKeyUp="return tabular(event,this)" readonly /></td>
							<input type="hidden" value="1" name="oculto" />
							<input type="hidden" value="1" name="vari" />
							<td class="saludo1">Base:</td>
							<td><input type="text" id="base" name="base" value="<?php echo number_format((float) ($_POST['base'] ?? 0), 2, ',', '.') ?>" style="width:100%; text-align:right;" onKeyUp="return tabular(event,this)" readonly /></td>
							<td class="saludo1">Iva:</td>
							<td><input type="text" id="iva" name="iva" value="<?php echo number_format((float) ($_POST['iva'] ?? 0), 2, ',', '.') ?>" style="width:100%; text-align:right;" onKeyUp="return tabular(event,this)" readonly /></td>
						</tr>
					</table>
				</div>
			</div>
			<div class="tab">
				<input type="radio" id="tab-2" name="tabgroup1" value="2" <?php echo $check2; ?>>
				<label for="tab-2">Retenciones</label>
				<div class="content">
					<table class="inicio" style="overflow:scroll">
						<tr>
							<td class="titulos">Descuento</td>
							<td class="titulos">%</td>
							<td class="titulos">Valor</td>
						</tr>
						<?php
						$totaldes = 0;
						$sqlr = "select *from tesoordenpago_retenciones where id_orden='$_POST[idcomp]'";
						$res = mysqli_query($linkbd, $sqlr);
						while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
							$sqlr = "select *from tesoretenciones where id='$row[0]'";
							$res2 = mysqli_query($linkbd, $sqlr);
							$row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null;
							echo "
								<tr>
									<td class='saludo2'>
										<input name='dndescuentos[]' value='" . $row2[2] . "' type='hidden'>
										<input name='ddescuentos[]' value='" . $row[0] . "' type='hidden'>" . $row2[2] . "
									</td>
									<td class='saludo2'>
										<input name='dporcentajes[]' value='" . $row[2] . "' type='hidden'>" . $row[2] . "
									</td>
									<td class='saludo2'>
										<input name='ddesvalores[]' value='" . $row[3] . "' type='hidden'>" . $row[3] . "
									</td>
								</tr>";
							$totaldes = $totaldes + $row[3];
						}
						?>
						<script>
							document.form2.totaldes.value = <?php echo $totaldes; ?>;
						</script>
					</table>
				</div>
			</div>
			<div class="tab">
				<input type="radio" id="tab-3" name="tabgroup1" value="3" <?php echo $check3; ?>>
				<label for="tab-3">Cuenta por Pagar</label>
				<div class="content">
					<table class="inicio" align="center">
						<tr>
							<td colspan="6" class="titulos">Cheque</td>
							<td class="cerrar" style="width:7%" onClick="location.href='cont-principal.php'">Cerrar</td>
						</tr>
						<tr>
							<td style="width:2.5cm" class="saludo1">Cuenta Contable:</td>
							<td style="width:20%"><input name="cuentapagar" type="text" value="<?php echo $_POST['cuentapagar'] ?>" style="width:100%; text-align:center" readonly /></td>
							<input name="cb" type="hidden" value="<?php echo $_POST['cb'] ?>" />
							<input type="hidden" id="ter" name="ter" value="<?php echo $_POST['ter'] ?>" />
							<td style="width:50%" colspan="4"></td>
						</tr>
						<tr>
							<td class="saludo1">Valor Orden de Pago:</td>
							<td><input type="text" id="valoregreso" name="valoregreso" value="<?php echo number_format((float) ($_POST['valoregreso'] ?? 0), 2, ',', '.') ?>" style="width:100%; text-align:right" readonly /></td>
							<td class="saludo1">Valor Retenciones:</td>
							<td align="right"><input type="text" id="valorretencion" name="valorretencion" value="<?php echo number_format((float) ($_POST['valorretencion'] ?? 0), 2, ',', '.') ?>" style="width:100%; text-align:right" readonly /></td>
							<td class="saludo1">Valor Cta Pagar:</td>
							<td align="right"><input type="text" id="valorcheque" name="valorcheque" value="<?php echo number_format((float) ($_POST['valorcheque'] ?? 0), 2, ',', '.') ?>" style="width:100%; text-align:right" readonly /></td>
						</tr>
					</table>
				</div>
			</div>
		</div>
		<div class="subpantallac4">
			<?php
			//*** busca contenido del rp
			$_POST['dcuentas'] = [];
			$_POST['dncuentas'] = [];
			$_POST['dvalores'] = [];
			$_POST['rubros'] = [];
			if ($_POST['vari'] != '3') {
				$_POST['inicios'] = [];
			}
			$sqlr = "select *from tesoordenpago_det where id_orden=$_POST[idcomp] and tipo_mov='201' ";
			$res = mysqli_query($linkbd, $sqlr);
			while ($r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
				//echo "hola".$_POST[vari];
				$consec = $r[0];
				$_POST['dcuentas'][] = $r[2];
				$_POST['rubros'][] = $r[2];
				if ($_POST['vari'] != '3') {
					$_POST['inicios'][] = $r[2];
				}
				$_POST['dvalores'][] = $r[4];
				$_POST['dncuentas'][] = buscacuentapres($r[2], 2);
			}
			?>
			<table class="inicio">
				<tr>
					<td colspan="8" class="titulos">Detalle Orden de Pago</td>
				</tr>
				<?php
				if (\App\LegacyNumber::of($_POST['inicia']) == 1) {
					$checkint = 'checked';
				} else {
					$checkint = '';
				}
				?>
				<tr>
					<td class="titulos2"><input type="checkbox" id="inicia" name="inicia" onClick="checkinicios()" value="<?php echo $_POST['inicia'] ?>" <?php echo $checkint ?> /></td>
					<td class="titulos2">Cuenta</td>
					<td class="titulos2">Nombre Cuenta</td>
					<td class="titulos2">Recurso</td>
					<td class="titulos2">Valor</td>
				</tr>
				<?php
				$_POST['totalc'] = 0;
				$iter = 'saludo1a';
				$iter2 = 'saludo2';
				for ($x = 0; $x < count((array) $_POST['dcuentas']); $x++) {
					$chs = '';
					$ck = esta_en_array($_POST['inicios'], $_POST['dcuentas'][$x]);
					if ($ck == '1') {
						$chs = "checked";
						$_POST['token'] = \App\LegacyNumber::of($_POST['token']) + \App\LegacyNumber::of($_POST['dvalores'][$x]);
					}
					$sql1 = "SELECT regalias FROM pptocuentas WHERE cuenta='" . $_POST['dcuentas'][$x] . "' AND (vigencia='$vigusu' or vigenciaf='$vigusu')";
					$rst1 = mysqli_query($linkbd, $sql1);
					$ar = $rst1 instanceof \mysqli_result ? mysqli_fetch_row($rst1) : null;
					echo "
							<tr class='$iter' style=\"cursor: hand \" ondblclick=\"direccionaCuentaGastos('" . $_POST['dcuentas'][$x] . "')\" onMouseOver=\"anterior=this.style.backgroundColor; this.style.backgroundColor='#a4f4cf';\" onMouseOut=\"this.style.backgroundColor=anterior\">
								<td style='width:3%;'><input type='checkbox' name='inicios[]' value='" . $_POST['dcuentas'][$x] . "' onClick='checker()' $chs></td>
								<td style='width:20%'><input name='dcuentas[]' value='" . $_POST['dcuentas'][$x] . "' type='hidden'><input name='dregalias[]' value='" . $ar[0] . "' type='hidden'><input name='rubros[]' value='" . $_POST['rubros'][$x] . "' type='hidden'>" . $_POST['dcuentas'][$x] . "</td>
								<td style='width:60%'><input name='dncuentas[]' value='" . $_POST['dncuentas'][$x] . "' type='hidden'>" . $_POST['dncuentas'][$x] . "</td>
								<td style='width:10%'><input name='drecursos[]' value='" . $_POST['drecursos'][$x] . "' type='hidden'>" . $_POST['drecursos'][$x] . "</td>
								<td align='right'><input name='dvalores[]' value='" . $_POST['dvalores'][$x] . "' type='hidden'>" . number_format((float) ($_POST['dvalores'][$x] ?? 0), 2, ',', '.') . "</td>
							</tr>";
					$_POST['totalc'] = \App\LegacyNumber::of($_POST['totalc']) + \App\LegacyNumber::of($_POST['dvalores'][$x]);
					$_POST['totalcf'] = number_format((float) ($_POST['totalc'] ?? 0), 2, ".", ",");
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
				}
				$resultado = convertir($_POST['totalc']);
				$_POST['letras'] = $resultado . " PESOS M/CTE";
				echo "
						<input name='totalcf' type='hidden' value='$_POST[totalcf]' readonly>
						<input name='totalc' type='hidden' value='$_POST[totalc]'>
						<tr class='titulos2'>
							<td colspan='3'></td>
							<td>Total</td>
							<td align='right'>" . number_format((float) ($_POST['totalc'] ?? 0), 2, ',', '.') . "</td>
						</tr>
						<tr class='titulos2'>
							<td>Son:</td> 
							<td colspan='5'><input name='letras' type='hidden' value='$_POST[letras]'>$_POST[letras]</td>
						</tr>";
				?>
			</table>
		</div>
		<?php
		if ($_POST['oculto'] == '2') {
			$query = "SELECT conta_pago FROM tesoparametros";
			$resultado = mysqli_query($linkbd, $query);
			$arreglo = $resultado instanceof \mysqli_result ? mysqli_fetch_row($resultado) : null;
			$opcion = $arreglo[0];
			$vigencia = $_POST['vigencia'];
			if ($_POST['causacion'] == '2') {
				$_POST['detallegreso'] = "ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE - " . $_POST['detallegreso'];
			}
			$consec = $_POST['idcomp'];
			preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
			$fechaf = "$fecha[3]-$fecha[2]-$fecha[1]";
			/* The voucher (type 11) is written through VoucherStore (closed period, balance, closed bank reconciliation), in one transaction with the order's own writes. */
			$voucherKey = new \Modules\Contabilidad\Comprobante\ComprobanteKey(11, (int) $consec);
			if ($_POST['estado'] == 'N' || $_POST['estado'] == 'R') {
				$resultado = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::annulForUser($voucherKey, $linkbd, (string) $_SESSION['cedulausu']);
				if (!$resultado['status']) {
					echo "<script>alert(" . json_encode('No se reflejó la orden de pago N° ' . $consec . ': ' . $resultado['msg'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . ");</script>";
				}
			} else {
				$linkbd->begin_transaction();
				//***cabecera comprobante CXP LIQUIDADA
				\Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::open($voucherKey, $fechaf, (string) $_POST['detallegreso'], replaces: true);
				$draft = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::get($voucherKey);
				$idcomp = $_POST['idcomp'];
				$sqexis = "SELECT * FROM pptorp_almacen WHERE id_rp='$_POST[rp]' AND vigencia='$_POST[vigencia]'";
				$resexis = mysqli_query($linkbd, $sqexis);
				$rowexis = $resexis instanceof \mysqli_result ? mysqli_fetch_row($resexis) : null;
				if ($rowexis[0] != '') {
					//	echo "hola".$_POST[destcompra];
					$sqlupdate = "UPDATE pptorp_almacen SET destino='$_POST[destcompra]' WHERE id_rp='$_POST[rp]' AND vigencia='$_POST[vigencia]'";
					if (!mysqli_query($linkbd, $sqlupdate)) {
						echo "<table><tr><td class='saludo1'><center><font color=blue>Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petici�n: <br><font color=red><b>$sqlupdate</b></font></p>";
						echo "Ocurri� el siguiente problema:<br>";
						echo "<pre>";
						echo "</pre></center></td></tr></table>";
					}
				} else {
					$sqlrinsert = "insert into pptorp_almacen (id_rp,destino,vigencia) values ('$_POST[rp]','" . $_POST['destcompra'] . "','$_POST[vigencia]')";
					if (!mysqli_query($linkbd, $sqlrinsert)) {
						echo "<table><tr><td class='saludo1'><center><font color=blue>Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petici�n: <br><font color=red><b>$sqlrinsert</b></font></p>";
						echo "Ocurri� el siguiente problema:<br>";
						echo "<pre>";
						echo "</pre></center></td></tr></table>";
					}
				}
				//********* creacion del cdp ****************
				//*** if de control de guardado
				//******************* DETALLE DEL COMPROBANTE CONTABLE  *********************
				$cc = $_POST['cc'];
				$arreglocuenta = [];
				for ($j = 0; $j < count((array) $_POST['dvalores']); $j++) {
					if ($opcion == "1") {
						$valneto = 0;
						if (\App\LegacyNumber::of($_POST['valor']) > 0) {
							for ($x = 0; $x < count((array) $_POST['dndescuentos']); $x++) {
								$dd = $_POST['ddescuentos'][$x];
								$sqlr = "select * from tesoretenciones_det,tesoretenciones where tesoretenciones_det.codigo=tesoretenciones.id and tesoretenciones.id='$dd'";
								$resdes = mysqli_query($linkbd, $sqlr);
								$valordes = 0;
								while ($rowdes = $resdes instanceof \mysqli_result ? mysqli_fetch_assoc($resdes) : null) {
									$codigoRetencion = 0;
									$rest = 0;
									$val2 = 0;
									$codigoCausa = 0;
									if ($_POST['medioDePago'] != '1' && ($rowdes['terceros'] != '1' || $rowdes['tipo'] == 'C')) {
										$codigoRetencion = $rowdes['conceptosgr'];
										$codigoCausa = $rowdes['conceptocausa'];
										if ($codigoCausa == '-1') {
											if ($codigoRetencion == "-1") {
												$rest = substr($rowdes['tipoconce'], -2);
												$codigoRetencion = $rowdes['conceptoingreso'];
												$val2 = $rowdes['porcentaje'];
												//echo "$rest - $val2 <br>";
											} else {
												$rest = 'SR';
												$codigoRetencion = $rowdes['conceptosgr'];
												$val2 = $rowdes['porcentaje'];
											}
										} elseif ($rowdes['tipo'] == 'S') {
											$codigoRetencion = $rowdes['conceptoingreso'];
											$rest = substr($rowdes['tipoconce'], -2);
											$val2 = $rowdes['porcentaje'];
										} else {
											continue;
										}
									} else {
										$codigoIngreso = $rowdes['conceptoingreso'];
										if ($codigoIngreso != "-1") {
											$codigoRetencion = $rowdes['conceptoingreso'];
											$rest = substr($rowdes['tipoconce'], -2);
											$val2 = $rowdes['porcentaje'];
										}
									}
									$valordes = 0;

									if (\App\LegacyNumber::of($_POST['iva']) > 0 && $rowdes['terceros'] == 1) {
										$val1 = $_POST['dvalores'][$j];
										$val3 = $_POST['ddesvalores'][$x];
										$valordes = round((\App\LegacyNumber::divide($val1, $_POST['valor'])) * ($val2 / 100) * \App\LegacyNumber::of($val3), 0);
									} else {
										$val1 = $_POST['dvalores'][$j];
										$val3 = $_POST['ddesvalores'][$x];
										$valordes = round((\App\LegacyNumber::divide($val1, $_POST['valor'])) * ($val2 / 100) * \App\LegacyNumber::of($val3), 0);
									}
									//echo $arreglocuenta[$_POST[dcuentas][$j]]."--".$valordes."<br>";
									$arreglocuenta[$_POST['dcuentas'][$j]] += $valordes;
									$nomDescuento = $_POST['dndescuentos'][$x];
									$cc = $_POST['cc'];
									$tercero = $_POST['tercero'];
									$sq = "select fechainicial from conceptoscontables_det where codigo='$codigoRetencion' and modulo='" . $rowdes['modulo'] . "' and tipo='$rest' and fechainicial<'$fechaf' and cuenta!='' order by fechainicial asc";
									$re = mysqli_query($linkbd, $sq);
									while ($ro = $re instanceof \mysqli_result ? mysqli_fetch_assoc($re) : null) {
										$_POST['fechacausa'] = $ro["fechainicial"];
									}
									$sqlr = "select * from conceptoscontables_det where codigo='$codigoRetencion' and modulo='" . $rowdes['modulo'] . "' and cc='$cc' and tipo='$rest' and fechainicial='" . $_POST['fechacausa'] . "'";
									$rst = mysqli_query($linkbd, $sqlr);
									$row1 = $rst instanceof \mysqli_result ? mysqli_fetch_assoc($rst) : null;
									//TERMINA BUSQUEDA CUENTA CONTABLE////////////////////////
									if ($row1['cuenta'] != '' && $valordes > 0) {
										$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $row1['cuenta'], (string) $tercero, (string) $cc, "Descuento " . $nomDescuento, 0.0, (float) $valordes));
										$valneto += $valordes;
									}
									//cuenta puente
									if ($rowdes['conceptocausa'] != '-1' && $_POST['medioDePago'] == '1') {
										//concepto contable //********************************************* */
										$rest = substr($rowdes['tipoconce'], 0, 2);
										$sq = "select fechainicial from conceptoscontables_det where codigo='" . $rowdes['conceptocausa'] . "' and modulo='" . $rowdes['modulo'] . "' and tipo='$rest' and fechainicial<'$fechaf' and cuenta!='' order by fechainicial asc";

										$re = mysqli_query($linkbd, $sq);
										while ($ro = $re instanceof \mysqli_result ? mysqli_fetch_assoc($re) : null) {
											$_POST['fechacausa'] = $ro["fechainicial"];
										}
										$sqlr = "select * from conceptoscontables_det where codigo='" . $rowdes['conceptocausa'] . "' and modulo='" . $rowdes['modulo'] . "' and cc='$cc' and tipo='$rest' and fechainicial='" . $_POST['fechacausa'] . "'";
										$rst = mysqli_query($linkbd, $sqlr);
										$row1 = $rst instanceof \mysqli_result ? mysqli_fetch_assoc($rst) : null;
										if ($row1['cuenta'] != '' && $valordes > 0) {
											$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $row1['cuenta'], (string) $tercero, (string) $cc, "Descuento " . $nomDescuento, (float) $valordes, 0.0));
											$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $row1['cuenta'], (string) $tercero, (string) $cc, "Descuento " . $nomDescuento, 0.0, (float) $valordes));
											$sq = "SELECT cuentapres FROM tesoretenciones_det_presu WHERE id_retencion='" . $rowdes['id'] . "'";
											$rs = mysqli_query($linkbd, $sq);
											while ($rw1 = $rs instanceof \mysqli_result ? mysqli_fetch_row($rs) : null) {
												$ideg = $_POST['idcomp'];
												//*** afectacion pptal DESCUENTOS
												if ($rw1[0] != '') {
													$sqlSeccionPresupuestal = "SELECT id_seccion_presupuestal FROM pptoseccion_presupuestal LIMIT 1";
													$rowSeccionPresupuestal = ($legacyQueryResult = mysqli_query($linkbd, $sqlSeccionPresupuestal)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

													$sql = "insert into pptoretencionpago(cuenta,idrecibo,valor,vigencia,tipo,seccion_presupuestal,medio_pago,vigencia_gasto) values ('" . $rw1[0] . "',$consec,$valordes,'$vigusu','orden','$rowSeccionPresupuestal[0]','CSF','1')";
													mysqli_query($linkbd, $sql);
												}
											}
										}
									}
								}
							}
						}
					}
				}
				if ($_POST['causacion'] != '2') {
					$cuentaResta = 0;
					$vigusu = $_POST['vigencia'];
					//******************* DETALLE DEL COMPROBANTE CONTABLE  *********************
					for ($y = 0; $y < count((array) $_POST['inicios']); $y++) {
						for ($x = 0; $x < count((array) $_POST['dcuentas']); $x++) {
							if (0 == strcmp($_POST['dcuentas'][$x], $_POST['inicios'][$y])) {
								//***BUSCAR CUENTA PPTAL ***************
								if ($_POST['dregalias'][$x] == 'S') {
									$numvigencia = "(vigencia='$_POST[vigencia]' OR vigencia='" . (\App\LegacyNumber::of($_POST['vigencia']) - 1) . "')";
								} else {
									$numvigencia = "vigencia='$_POST[vigencia]'";
								}
								$sqlr = "select codconcepago,codconcecausa,nomina from pptocuentas where cuenta='" . $_POST['dcuentas'][$x] . "' and $numvigencia";
								$resp = mysqli_query($linkbd, $sqlr);

								//******ACTUALIZACION DE CUENTA PPTAL CUENTAS X PAGAR ************			
								while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
									$concepto = $row[0];
									$concepto2 = $row[1];
									//echo " $concepto - $_POST[cc] - $fechaf <br>";
									$cuentas = concepto_cuentas($concepto, 'P', 3, $_POST['cc'], $fechaf);
									$tam = count(is_countable($cuentas) ? $cuentas : (array) $cuentas);
									for ($cta = 0; $cta < $tam; $cta++) {
										$ctacon = $cuentas[$cta][0];
										if ($cuentas[$cta][1] == 'N' && $cuentas[$cta][2] == 'S') {
											$ncuent = buscacuenta($ctacon);
											if (\App\LegacyNumber::of($_POST['dvalores'][$x]) > 0 && $ncuent != '') {
												if ($arreglocuenta[$_POST['dcuentas'][$x]] > 0) {
													$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of("$ctacon", "$_POST[tercero]", "$_POST[cc]", "Causacion " . $_POST['dncuentas'][$x], (float) $arreglocuenta[$_POST['dcuentas'][$x]], 0.0));
													//echo "<br>".$sqlr;
												}
												$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of("$ctacon", "$_POST[tercero]", "$_POST[cc]", "Causacion " . $_POST['dncuentas'][$x], 0.0, (float) $_POST['dvalores'][$x]));
											}
										}
										if ($cuentas[$cta][1] == 'N' && $cuentas[$cta][3] == 'S') {
											$ncuent = buscacuenta($ctacon);
											if (\App\LegacyNumber::of($_POST['dvalores'][$x]) > 0 && $ncuent != '') {
												$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of("$ctacon", "$_POST[tercero]", "$_POST[cc]", "Causacion " . $_POST['dncuentas'][$x], (float) $_POST['dvalores'][$x], 0.0));
											}
										}
									}
									//CONCEPTO DE PAGO******
									$cuentas = [];

									if ($_POST['destcompra'] == '01') {
										$sqlrVal = "SELECT SUM(almg_det.valortotal) FROM almginventario almg, almginventario_det almg_det WHERE almg.codmov='$_POST[rp]' AND almg.consec=almg_det.codigo AND almg.tipomov='1'";
										$respaVal = mysqli_query($linkbd, $sqlrVal);
										$rowaVal = $respaVal instanceof \mysqli_result ? mysqli_fetch_row($respaVal) : null;
										// Las compras del inventario permanente, después del corte.
										$entradasAlmacen = (float) ($rowaVal[0] ?? 0) + (new \Modules\Almacen\Inventario\EntradasPorRp(\App\Database::connection()))->total((int) $_POST['rp']);
										$rr = round((\App\LegacyNumber::divide($_POST['dvalores'][$x], $_POST['valor'])) * $entradasAlmacen);
										$residuoCuentaGasto = \App\LegacyNumber::of($_POST['dvalores'][$x]) - \App\LegacyNumber::of($rr);
										if ($residuoCuentaGasto < 0) {
											$rr = $_POST['dvalores'][$x];
										}

										$sqlr = "select ccontable from almdestinocompra_det where codigo='" . $_POST['destcompra'] . "'";
										$respa = mysqli_query($linkbd, $sqlr);
										$rowa = $respa instanceof \mysqli_result ? mysqli_fetch_row($respa) : null;
										//echo $rowa[0];
										$cuentas = concepto_cuentas($rowa[0], 'AT', 5, $_POST['cc'], $fechaf);
										$tam = count(is_countable($cuentas) ? $cuentas : (array) $cuentas);
										for ($cta = 0; $cta < $tam; $cta++) {
											$ctacon = $cuentas[$cta][0];
											if ($cuentas[$cta][1] == 'N' && $cuentas[$cta][3] == 'S') {
												$ncuent = buscacuenta($ctacon);
												if (\App\LegacyNumber::of($rr) > 0 && $ncuent != '') {
													$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $ctacon, (string) $_POST['tercero'], (string) $_POST['cc'], "Causacion " . $_POST['dncuentas'][$x], (float) $rr, 0.0));
												}
											}
											if ($cuentas[$cta][1] == 'N' && $cuentas[$cta][2] == 'S') {
												$ncuent = buscacuenta($ctacon);
												if (\App\LegacyNumber::of($rr) > 0 && $ncuent != '') {
													$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $ctacon, (string) $_POST['tercero'], (string) $_POST['cc'], "Causacion " . $_POST['dncuentas'][$x], 0.0, (float) $rr));
												}
											}
										}
										$cuentas = concepto_cuentas($concepto2, 'C', 3, $_POST['cc'], $fechaf);
										$tam = count(is_countable($cuentas) ? $cuentas : (array) $cuentas);
										for ($cta = 0; $cta < $tam; $cta++) {
											$ctacon = $cuentas[$cta][0];
											if ($cuentas[$cta][1] == 'N' && $cuentas[$cta][3] == 'S') {
												$ncuent = buscacuenta($ctacon);
												if ($residuoCuentaGasto > 0 && $ncuent != '') {
													$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $ctacon, (string) $_POST['tercero'], (string) $_POST['cc'], "Causacion " . $_POST['dncuentas'][$x], 0.0, (float) $residuoCuentaGasto));
												}
											}
											if ($cuentas[$cta][1] == 'N' && $cuentas[$cta][2] == 'S') {
												$ncuent = buscacuenta($ctacon);
												if ($residuoCuentaGasto > 0 && $ncuent != '') {
													$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $ctacon, (string) $_POST['tercero'], (string) $_POST['cc'], "Causacion " . $_POST['dncuentas'][$x], (float) $residuoCuentaGasto, 0.0));
												}
											}
										}
									} elseif ($_POST['destcompra'] == '02') {
										$valorContACtivo = 0;
										$sqlrVal = "SELECT SUM(act_det.valor) FROM acticrearact act, acticrearact_det act_det WHERE documento='$_POST[rp]' AND act.codigo=act_det.codigo";
										$respaVal = mysqli_query($linkbd, $sqlrVal);
										$rowaVal = $respaVal instanceof \mysqli_result ? mysqli_fetch_row($respaVal) : null;
										$rr = round((\App\LegacyNumber::divide($_POST['dvalores'][$x], $_POST['valor'])) * $rowaVal[0]);
										$residuoCuentaGasto = \App\LegacyNumber::of($_POST['dvalores'][$x]) - \App\LegacyNumber::of($rr);
										if ($residuoCuentaGasto < 0) {
											$rr = $_POST['dvalores'][$x];
										}
										//$residuoCuentaGasto = $_POST[valor]-$rowaVal[0];


										$sqlr = "select ccontable from almdestinocompra_det where codigo='" . $_POST['destcompra'] . "'";
										$respa = mysqli_query($linkbd, $sqlr);
										$rowa = $respa instanceof \mysqli_result ? mysqli_fetch_row($respa) : null;
										$cuentas = concepto_cuentas($rowa[0], 'CT', 5, $_POST['cc'], $fechaf);
										$tam = count(is_countable($cuentas) ? $cuentas : (array) $cuentas);
										for ($cta = 0; $cta < $tam; $cta++) {
											$ctacon = $cuentas[$cta][0];
											if ($cuentas[$cta][1] == 'N' && $cuentas[$cta][3] == 'S') {
												$ncuent = buscacuenta($ctacon);
												if (\App\LegacyNumber::of($rr) > 0 && $ncuent != '') {
													$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $ctacon, (string) $_POST['tercero'], (string) $_POST['cc'], "Causacion " . $_POST['dncuentas'][$x], (float) $rr, 0.0));
													//echo $sqlr."<br>";
												}
											}
											if ($cuentas[$cta][1] == 'N' && $cuentas[$cta][2] == 'S') {
												$ncuent = buscacuenta($ctacon);
												if (\App\LegacyNumber::of($rr) > 0 && $ncuent != '') {
													$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $ctacon, (string) $_POST['tercero'], (string) $_POST['cc'], "Causacion " . $_POST['dncuentas'][$x], 0.0, (float) $rr));
												}
											}
										}
										$cuentas = concepto_cuentas($concepto2, 'C', 3, $_POST['cc'], $fechaf);
										$tam = count(is_countable($cuentas) ? $cuentas : (array) $cuentas);
										for ($cta = 0; $cta < $tam; $cta++) {
											$ctacon = $cuentas[$cta][0];
											if ($cuentas[$cta][1] == 'N' && $cuentas[$cta][3] == 'S') {
												$ncuent = buscacuenta($ctacon);
												if ($residuoCuentaGasto > 0 && $ncuent != '') {
													$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $ctacon, (string) $_POST['tercero'], (string) $_POST['cc'], "Causacion " . $_POST['dncuentas'][$x], 0.0, (float) $residuoCuentaGasto));
												}
											}
											if ($cuentas[$cta][1] == 'N' && $cuentas[$cta][2] == 'S') {
												$ncuent = buscacuenta($ctacon);
												if ($residuoCuentaGasto > 0 && $ncuent != '') {
													$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $ctacon, (string) $_POST['tercero'], (string) $_POST['cc'], "Causacion " . $_POST['dncuentas'][$x], (float) $residuoCuentaGasto, 0.0));
												}
											}
										}
									} else {
										$cuentas = concepto_cuentas($concepto2, 'C', 3, $_POST['cc'], $fechaf);
										$tam = count(is_countable($cuentas) ? $cuentas : (array) $cuentas);
										for ($cta = 0; $cta < $tam; $cta++) {
											$ctacon = $cuentas[$cta][0];
											if ($cuentas[$cta][1] == 'N' && $cuentas[$cta][3] == 'S') {
												$ncuent = buscacuenta($ctacon);
												if (\App\LegacyNumber::of($_POST['dvalores'][$x]) > 0 && $ncuent != '') {
													$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $ctacon, (string) $_POST['tercero'], (string) $_POST['cc'], "Causacion " . $_POST['dncuentas'][$x], 0.0, (float) $_POST['dvalores'][$x]));
												}
											}
											if ($cuentas[$cta][1] == 'N' && $cuentas[$cta][2] == 'S') {
												$ncuent = buscacuenta($ctacon);
												if (\App\LegacyNumber::of($_POST['dvalores'][$x]) > 0 && $ncuent != '') {
													$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $ctacon, (string) $_POST['tercero'], (string) $_POST['cc'], "Causacion " . $_POST['dncuentas'][$x], (float) $_POST['dvalores'][$x], 0.0));
												}
											}
										}
									}
								}
							}
						}
					} //**************FIN DE CONTABILIDAD
				}
				if ($draft->lines() !== []) {
					$resultado = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::reflectForUser($voucherKey, $linkbd, (string) $_SESSION['cedulausu'], true);
				} else {
					/* Without lines (e.g. an order that does not require accounting causation) there is no voucher (the store writes no empty voucher): the stored one is removed. */
					\Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::forget($voucherKey);
					$resultado = ['status' => true, 'msg' => ''];
					try {
						if ((new \Modules\Contabilidad\Comprobante\ComprobanteReader($linkbd))->headerDates($voucherKey) !== []) {
							(new \Modules\Contabilidad\Comprobante\ComprobanteStore($linkbd))->delete($voucherKey, \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($linkbd), (string) $_SESSION['cedulausu']));
						}
					} catch (\Modules\Contabilidad\Comprobante\InvalidComprobanteWrite $e) {
						$resultado = ['status' => false, 'msg' => $e->getMessage()];
					}
				}
				if ($resultado['status']) {
					$linkbd->commit();
					echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha Actualizado la Orden de Pago con Exito <img src='imagenes\confirm.png'></center></td></tr></table>";
				} else {
					$linkbd->rollback();
					echo "<script>alert(" . json_encode('No se reflejó la orden de pago N° ' . $consec . ': ' . $resultado['msg'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . ");</script>";
				}
			}
			//**************FIN DE CONTABILIDAD	
			//************CREACION DEL COMPROBANTE CONTABLE ************************
			//***busca el consecutivo del comprobante contable
		} //************ FIN DE IF OCULTO************
		?>
	</form>
	</div>
	</div>
</body>

</html>
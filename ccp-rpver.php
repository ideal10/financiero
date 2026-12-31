<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
require "conversor.php";
require "validaciones.inc";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
?>
<html lang="es">

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 - Presupuesto</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo filemtime('JQuery/jquery-2.1.4.min.js'); ?>"></script>
	<script>
		function guardar() {
			if (document.form2.vigencia.value != '' && document.form2.fecha.value != '' && document.form2.solicita.value != '') {
				if (confirm("Esta Seguro de Cambiar el destino de compra?")) {
					document.form2.oculto.value = 2;
					document.form2.submit();
					document.form2.action = "pdfcdp.php";
				}
			} else {
				alert('Faltan datos para completar el registro');
				document.form2.fecha.focus();
				document.form2.fecha.select();
			}
		}

		function validar(formulario) {
			var x = document.getElementById("tipomov").value;
			document.form2.movimiento.value = x;
			document.form2.action = "ccp-rpver.php";
			document.form2.submit();
		}

		function validar2(formulario) {
			document.form2.chacuerdo.value = 2;
			document.form2.action = "ccp-cdp.php";
			document.form2.submit();
		}

		function pdf() {
			document.form2.action = "pdfrprecom.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function finaliza() {
			if (confirm("Confirme Guardando el Documento, al completar el Proceso")) {
				document.form2.fin.value = 1;
				document.form2.fin.checked = true;
			} else {
				document.form2.fin.value = 0;
			}
			document.form2.fin.checked = false;
		}

		function capturaTecla(e) {
			var tcl = (document.all) ? e.keyCode : e.which;
			if (tcl == 115) {
				alert(tcl);
				return tabular(e, elemento);
			}
		}

		function adelante() {
			if (parseFloat(document.form2.ncomp.value) < parseFloat(document.form2.maximo.value)) {
				document.form2.oculto.value = 1;
				document.form2.ncomp.value = parseFloat(document.form2.ncomp.value) + 1;
				document.form2.idcomp.value = parseFloat(document.form2.idcomp.value) + 1;
				document.form2.action = "ccp-rpver.php";
				document.form2.submit();
			}
		}

		function atrasc() {
			if (document.form2.ncomp.value > 1) {
				document.form2.oculto.value = 1;
				document.form2.ncomp.value = document.form2.ncomp.value - 1;
				document.form2.idcomp.value = document.form2.idcomp.value - 1;
				document.form2.action = "ccp-rpver.php";
				document.form2.submit();
			}
		}

		function validar2() {
			document.form2.oculto.value = 1;
			document.form2.ncomp.value = document.form2.idcomp.value;
			document.form2.action = "ccp-rpver.php";
			document.form2.submit();
		}
	</script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'ccpet']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'ccpet']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="location.href='ccp-rp.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="location.href='ccp-buscarp.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="<?php echo paginasnuevas("ccpet"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="location.href='ccp-buscarp.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>

	<?php
	$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
	if (isset($_GET['vig'])) {
		$vigusu = $_GET['vig'];
	}
	$oculto = $_POST['oculto'];
	if (!$_POST['oculto']) {
		$_POST['vigencia'] = $vigusu;
		$_POST['ncomp'] = $_GET['is'];
		$_POST['idcomp'] = $_GET['is'];
		$_POST['tipomov'] = '201';
		$sqlr = "select consvigencia from  ccpetrp where vigencia='$vigusu' and tipo_mov='201' ORDER BY consvigencia DESC";
		$res = mysqli_query($linkbd, $sqlr);
		$r = $res ? mysqli_fetch_row($res) : null;
		$_POST['maximo'] = $r[0];
	}

	$_POST['dcuentas'] = [];
	$_POST['dncuentas'] = [];
	$_POST['dingresos'] = [];
	$_POST['dgastos'] = [];
	$_POST['drecursos'] = [];
	$_POST['dnrecursos'] = [];
	$_POST['fechacdp'] = "";
	$_POST['fecha'] = "";
	$_POST['solicita'] = "";
	$_POST['objeto'] = "";
	$_POST['valorrp'] = "";
	$_POST['saldo'] = "";
	$_POST['vigencia'] = "";
	$_POST['tercero'] = "";
	$_POST['ntercero'] = "";
	$_POST['estado'] = "";
	$_POST['numerocdp'] = "";
	$_POST['estadoc'] = "";
	$_POST['ncontrato'] = "";

	$sqlr = "select * from ccpetrp, ccpetcdp where ccpetrp.idcdp=ccpetcdp.consvigencia  and ccpetrp.consvigencia=$_POST[ncomp] and  ccpetrp.vigencia=$vigusu and ccpetcdp.tipo_mov='201' and ccpetrp.tipo_mov=$_POST[tipomov] ";
	$res = mysqli_query($linkbd, $sqlr);
	$cont = 0;
	while ($res && ($row = mysqli_fetch_row($res))) {
		switch ($row[3]) {
			case 'S':
				$_POST['estadoc'] = 'ACTIVO';
				$color = " style='background-color:#0CD02A ;color:#fff'";
				break;
			case 'C':
				$_POST['estadoc'] = 'COMPLETO';
				$color = " style='background-color:#4DD699 ; color:#fff'";
				break;
			case 'N':
				$_POST['estadoc'] = 'ANULADO';
				$color = " style='background-color:#aa0000 ; color:#fff'";
				break;
			case 'R':
				$_POST['estadoc'] = 'REVERSADO';
				$color = " style='background-color:#aa0000 ; color:#fff'";
				break;
		}
		$sqlr1 = "select concepto from pptocomprobante_cab where tipo_comp='7' and vigencia='$vigusu' and numerotipo='$_POST[ncomp]'";
		$res1 = mysqli_query($linkbd, $sqlr1);
		$row1 = $res1 ? mysqli_fetch_row($res1) : null;
		$separar = explode(' - ', $row[16]);
		$_POST['numerocdp'] = $row[2];
		$_POST['numero'] = $_POST['ncomp'];
		$p1 = substr($row[16], 0, 4);
		$p2 = substr($row[16], 5, 2);
		$p3 = substr($row[16], 8, 2);
		$_POST['fechacdp'] = "$p3-$p2-$p1";
		$p1 = substr($row[4], 0, 4);
		$p2 = substr($row[4], 5, 2);
		$p3 = substr($row[4], 8, 2);
		$_POST['fecha'] = $p3 . "/" . $p2 . "/" . $p1;
		$_POST['solicita'] = $row[19];
		$_POST['objeto'] = $row[11];
		$_POST['valorrp'] = $row[6];
		$_POST['saldo'] = generaSaldoRP($_POST['idcomp'], $vigusu);
		$_POST['vigencia'] = $row[0];
		$_POST['tercero'] = $row[5];
		$_POST['ntercero'] = buscatercero($_POST['tercero']);
		$_POST['estado'] = $row[3];
		$_POST['ncontrato'] = $row[8];
		$cont = $cont + 1;
	}
	//**** busca cuenta
	if ($_POST['chacuerdo'] == '2') {
		$_POST['dcuentas'] = [];
		$_POST['dncuetas'] = [];
		$_POST['dingresos'] = [];
		$_POST['dgastos'] = [];
		$_POST['drecursos'] = [];
		$_POST['dnrecursos'] = [];
		$_POST['diferencia'] = 0;
		$_POST['cuentagas'] = 0;
		$_POST['cuentaing'] = 0;
	}
	?>

	<form name="form2" method="post" action="">
		<table class="inicio" width="99.6%">
			<tr>
				<td class="titulos" colspan="10">.: Registro Presupuestal </td>
				<td class="cerrar" style='width:7%' onClick="location.href='ccp-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td class="saludo1" style="width:19%">N&uacute;mero:</td>
				<input type="hidden" name="cuentacaja" value="<?php echo $_POST['cuentacaja'] ?>" />
				<input type="hidden" name="ncomp" value="<?php echo $_POST['ncomp'] ?>" />
				<input type="hidden" value="a" name="atras"><input type="hidden" value="s" name="siguiente" />
				<input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo" />
				<input type="hidden" name="numero" id="numero" value="<?php echo $_POST['numero'] ?>" />
				<td style="width:9%"><img src="imagenes/back.png" title="Anterior" onClick="atrasc()" class="icobut" />&nbsp;<input type="text" name="idcomp" size="5" value="<?php echo $_POST['idcomp'] ?>" onKeyUp="return tabular(event,this)" onBlur="validar2()" />&nbsp;<img src="imagenes/next.png" title="Siguiente" onClick="adelante()" class="icobut" /></td>
				<td class="saludo1">Fecha:</td>
				<td><input name="fecha" type="text" id="fc_1198971545" title="DD/MM/YYYY" size="30" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" readonly />&nbsp;</td>
				<td width="130" class="saludo1">Vigencia:</td>
				<td width="50"><input size="4" type="text" name="vigencia" value="<?php echo $_POST['vigencia'] ?>" readonly></td>
				<td width="30" class="saludo1">Contrato:</td>
				<td width="60"><input id="ncontrato" type="text" name="ncontrato" size="6" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" value="<?php echo $_POST['ncontrato'] ?>"></td>
				<td width="25" class="saludo1">Estado</td>
				<td style='width:10%'>
					<input name="estadoc" type="text" id="estadoc" value="<?php echo $_POST['estadoc'] ?>" readonly <?php echo $color; ?> />&nbsp;
					<select name="tipomov" id="tipomov" onKeyUp="return tabular(event,this)" onChange="validar()" style="float:right">

						<?php
						$codMovimiento = '201';
						if (isset($_POST['movimiento'])) {
							if (!empty($_POST['movimiento'])) {
								$codMovimiento = $_POST['movimiento'];
							}
						}

						$sql = "SELECT tipo_mov FROM ccpetrp where consvigencia=$_POST[ncomp] AND vigencia='$vigusu' ORDER BY tipo_mov";
						$resultMov = mysqli_query($linkbd, $sql);
						$movimientos = [];
						$movimientos["201"]["nombre"] = "201-Documento de Creacion";
						$movimientos["201"]["estado"] = "";
						$movimientos["401"]["nombre"] = "401-Reversion Total";
						$movimientos["401"]["estado"] = "";
						$movimientos["402"]["nombre"] = "402-Reversion Parcial";
						$movimientos["402"]["estado"] = "";

						while ($resultMov && ($row = mysqli_fetch_row($resultMov))) {
							$mov = $movimientos[$row[0]]["nombre"];
							$movimientos[$codMovimiento]["estado"] = "selected";
							$state = $movimientos[$row[0]]["estado"];
							echo "<option value='$row[0]' $state>$mov</option>";
						}
						$movimientos[$codMovimiento]["estado"] = "";
						echo "<input type='hidden' id='movimiento' name='movimiento' value='$_POST[movimiento]' />";
						?>
					</select>
				</td>
			</tr>
			<tr>
				<td class="saludo1">Numero CDP:</td>
				<td width="298"><input name="numerocdp" type="text" id="numerocdp" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['numerocdp'] ?>" size="20" readonly></td>
				<td width="79" class="saludo1">Fecha CDP:</td>
				<td><input name="fechacdp" type="text" id="fc_1198971546" title="DD/MM/YYYY" size="30" value="<?php echo $_POST['fechacdp']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" readonly></td>
				<td class="saludo1">Tercero:</td>
				<td colspan="5"><input id="tercero" type="text" name="tercero" size="12" onKeyUp="return tabular(event,this)" onBlur="buscater(event)" value="<?php echo $_POST['tercero'] ?>" onClick="document.getElementById('tercero').focus();document.getElementById('tercero').select();" readonly>&nbsp;&nbsp;<input name="ntercero" type="text" value="<?php echo $_POST['ntercero'] ?>" size="68" readonly></td>
				<input type="hidden" value="0" name="bt">
			</tr>
			<tr>
				<input type="hidden" value="1" name="oculto">
				<td class="saludo1">Solicita:</td>
				<td colspan="3"><input name="solicita" type="text" id="solicita" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['solicita'] ?>" size="75" readonly></td>
				<td class="saludo1">Objeto:</td>
				<td colspan='5'><input name="objeto" type="text" id="objeto" onKeyUp="return tabular(event,this)" value="<?php echo htmlspecialchars(strtoupper($_POST['objeto'])) ?>" size="90" readonly> </td>
			</tr>
			<tr>
				<td class="saludo1">Valor RP:</td>
				<td><input name="valorrp" type="text" value="<?php echo $_POST['valorrp'] ?>" readonly></td>
				<td class="saludo1">Saldo:</td>
				<td><input name="saldo" type="text" value="<?php echo $_POST['saldo'] ?>" size="30" readonly></td>
				<td class="saludo1" style="width:10%">Destino de compra:</td>
				<td width="21%">
					<select name="destcompra" id="destcompra" style="width: 95%">
						<?php
						if ($_POST['oculto'] != '2') {
							$sq = "SELECT * FROM pptorp_almacen WHERE id_rp='$_POST[idcomp]' AND vigencia='$_POST[vigencia]'";
							$resalma = mysqli_query($linkbd, $sq);
							$rowalma = $resalma ? mysqli_fetch_row($resalma) : null;
							$_POST['destcompra'] = '';
							if ($rowalma[0] != '') {
								$_POST['destcompra'] = $rowalma[1];
							}
						}

						$sql = "SELECT * FROM almdestinocompra WHERE estado='S' ORDER BY codigo";
						$result = mysqli_query($linkbd, $sql);
						while ($result && ($row = mysqli_fetch_row($result))) {
							if ($_POST['destcompra'] == $row[0]) {
								echo "<option value='$row[0]' SELECTED>$row[1]</option>";
							} else {
								echo "<option value='$row[0]'>$row[1]</option>";
							}
						}
						?>
					</select>
				</td>
				<td colspan="3"><em class="botonflecha" onClick="guardar()">Cambiar Destino</em></td>
				<?php
				if ($_POST['movimiento'] == '401' || $_POST['movimiento'] == '402') {
					$sqlr = "select detalle from ccpetrp where consvigencia=$_POST[idcomp] and vigencia=$_POST[vigencia] and tipo_mov like '4%' ";
					$resp = mysqli_query($linkbd, $sqlr);
					$row = $resp ? mysqli_fetch_row($resp) : null;
					$_POST['detaller'] = $row[0];
					echo "
							<td class='saludo1'>Detalle Reversion:</td>
							<td colspan='5'><input type='text' name='detaller' id='detaller' style='width:100%;' value='$_POST[detaller]' readonly/></td>";
				}
				?>
			</tr>
		</table>

		<div class="subpantalla" style="height:55.5%; width:99.6%; overflow-x:hidden;">
			<table class="inicio" width="99%">
				<tr>
					<td class="titulos" colspan="10">.: Detalle RP</td>
				</tr>
				<tr>
					<td class="titulos2">
						<center>Vigencia del Gasto</center>
					</td>
					<td class="titulos2" style='width:10%'>
						<center>Cuenta</center>
					</td>
					<td class="titulos2">
						<center>Nombre Cuenta</center>
					</td>
					<td class="titulos2">
						<center>Fuente</center>
					</td>
					<td class="titulos2">
						<center>Producto/Servicio</center>
					</td>
					<td class="titulos2">
						<center>Indicador Producto</center>
					</td>
					<td class="titulos2">
						<center>Pol&iacute;tica P&uacute;plica</center>
					</td>
					<td class="titulos2">
						<center>Medio de Pago</center>
					</td>
					<td class="titulos2" style='width:10%'>
						<center>Valor</center>
					</td>
				</tr>

				<?php
				$_POST['dcuentas']      = [];
				$_POST['dncuentas']     = [];
				$_POST['dgastos']       = [];
				$_POST['dfuentes']      = [];
				$_POST['dcfuentes']     = [];
				$_POST['dindicador']    = [];
				$_POST['dcindicador']   = [];
				$_POST['medioPago']     = [];
				$_POST['codVigenciag']  = [];
				$_POST['nomVigenciag']  = [];
				$_POST['codPoliticap']  = [];
				$_POST['nomPoliticap']  = [];

				if ($_POST['movimiento'] != '')
					$sqlr = "Select * from ccpetrp_detalle  where vigencia='$vigusu' and consvigencia=$_POST[ncomp] and tipo_mov='$_POST[movimiento]'  order by CUENTA";
				else
					$sqlr = "Select * from ccpetrp_detalle  where vigencia='$vigusu' and consvigencia=$_POST[ncomp] and tipo_mov='201' order by CUENTA";

				$resp = mysqli_query($linkbd, $sqlr);

				while ($resp && ($row = mysqli_fetch_row($resp))) {
					$_POST['dcuentas'][] = $row[3];
					$maxVersion = ultimaVersionGastosCCPET();
					$nresul = buscacuentaccpetgastos($row[3], $maxVersion);
					$_POST['dncuentas'][] = $nresul;
					$_POST['dgastos'][] = $row[6];

					$nfuente = buscafuenteccpet($row[5]);
					$nindicador = buscaindicadorccpet($row[11]);
					//$cdfuente=substr($nfuente,0,strpos($nfuente,"_"));
					$_POST['dfuentes'][] = $row[5];
					$_POST['dnfuentes'][] = $nfuente;
					$_POST['dindicador'][] = $row[11];
					$_POST['dnindicador'][] = $nindicador;
					$_POST['medioPago'][] = $row[12];

					$sqlcodVigenciag = " SELECT nombre FROM ccpet_vigenciadelgasto WHERE codigo = '$row[14]'";
					$rescodVigenciag = mysqli_query($linkbd, $sqlcodVigenciag);
					$rowcodVigenciag = $rescodVigenciag ? mysqli_fetch_row($rescodVigenciag) : null;
					$_POST['nomVigenciag'][] = $rowcodVigenciag[0];
					$_POST['codVigenciag'][] = $row[14];

					$sqlcodPoliticap = " SELECT nombre FROM ccpet_politicapublica WHERE codigo = '$row[15]'";
					$rescodPoliticap = mysqli_query($linkbd, $sqlcodPoliticap);
					$rowcodPoliticap = $rescodPoliticap ? mysqli_fetch_row($rescodPoliticap) : null;
					$_POST['nomPoliticap'][] = $rowcodPoliticap[0];
					$_POST['codPoliticap'][] = $row[15];

					$nproductoservicio = buscaservicioccpetgastos($row[4]);

					if ($nproductoservicio == '') {
						$nproductoservicio = buscaproductoccpetgastos($row[4]);
					}
					$_POST['dServProduct'][] = $row[4];
					$_POST['dnServProduct'][] = $nproductoservicio;
				}
				$co = "zebra1";
				$co2 = "zebra2";
				$_POST['cuentagas'] = 0;
				for ($x = 0; $x < count((array) $_POST['dcuentas']); $x++) {
					echo "
							<tr class='$co'>

                                <input type='hidden' name='codVigenciag[]' value='" . $_POST['codVigenciag'][$x] . "'/>
                                <input type='hidden' name='nomVigenciag[]' value='" . $_POST['nomVigenciag'][$x] . "'/>
								<input type='hidden' name='dcuentas[]' value='" . $_POST['dcuentas'][$x] . "' />
								<input type='hidden' name='dncuentas[]' value='" . $_POST['dncuentas'][$x] . "'/>
								<input type='hidden' name='dnfuentes[]' value='" . $_POST['dnfuentes'][$x] . "'/>
								<input type='hidden' name='dfuentes[]' value='" . $_POST['dfuentes'][$x] . "'/>
								<input type='hidden' name='dindicador[]' value='" . $_POST['dindicador'][$x] . "'/>
								<input type='hidden' name='dnindicador[]' value='" . $_POST['dnindicador'][$x] . "'/>
                                <input type='hidden' name='codPoliticap[]' value='" . $_POST['codPoliticap'][$x] . "'/>
                                <input type='hidden' name='nomPoliticap[]' value='" . $_POST['nomPoliticap'][$x] . "'/>
								<input type='hidden' name='medioPago[]' value='" . $_POST['medioPago'][$x] . "'/>
								<input type='hidden' name='dServProduct[]' value='" . $_POST['dServProduct'][$x] . "'/>
								<input type='hidden' name='dnServProduct[]' value='" . $_POST['dnServProduct'][$x] . "'/>
								<input type='hidden' name='dgastos[]' value='" . $_POST['dgastos'][$x] . "'>
								
                                <td>" . $_POST['codVigenciag'][$x] . " - " . $_POST['nomVigenciag'][$x] . "</td>
                                <td>" . $_POST['dcuentas'][$x] . "</td>
								<td>" . $_POST['dncuentas'][$x] . "</td>
								<td>" . $_POST['dfuentes'][$x] . " - " . $_POST['dnfuentes'][$x] . "</td>
								<td>" . $_POST['dServProduct'][$x] . " - " . $_POST['dnServProduct'][$x] . "</td>
								<td>" . $_POST['dindicador'][$x] . " - " . $_POST['dnindicador'][$x] . "</td>
                                <td>" . $_POST['codPoliticap'][$x] . " - " . $_POST['nomPoliticap'][$x] . "</td>
								<td>" . $_POST['medioPago'][$x] . "</td>
								
                                <td style='text-align:right;'>$ " . number_format((float) ($_POST['dgastos'][$x] ?? 0), 2, $_SESSION["spdecimal"], $_SESSION["spmillares"]) . "</td>
							</tr>";

					$gas = $_POST['dgastos'][$x];
					$_POST['cuentagas'] = \App\LegacyNumber::of($_POST['cuentagas']) + \App\LegacyNumber::of($gas);
					$resultado = convertir($_POST['cuentagas']);
					$_POST['letras'] = $resultado . " PESOS";
					$aux = $co;
					$co = $co2;
					$co2 = $aux;
				}
				echo "
						<input type='hidden' name='cuentagas' id='cuentagas'  value='$_POST[cuentagas]'/>
						<input type='hidden' name='cuentagas2' id='cuentagas2' value='$_POST[cuentagas2]'/>
						<input type='hidden'  name='letras' id='letras' value='$_POST[letras]'/>
						<tr class='$co' style='text-align:right;'>
							<td colspan='8'>Total:</td>
							<td>$ " . number_format((float) ($_POST['cuentagas'] ?? 0), 2, $_SESSION["spdecimal"], $_SESSION["spmillares"]) . "</td>
						</tr>
						<tr>
							<td class='saludo1'>Son:</td>
							<td class='saludo1' colspan= '8'>$_POST[letras]</td>
						</tr>";
				?>
			</table>
		</div>
		<?php
		if ($_POST['oculto'] == '2') {
			// ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST['fecha'],$fecha);
			preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
			$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
			//************** modificacion del ccppuesto **************
			$sqlr = "UPDATE ccpetrp set fecha='$fechaf', contrato='$_POST[ncontrato]' where  vigencia='$vigusu' and consvigencia='$_POST[idcomp]' and tipo_mov='201' ";
			if (!mysqli_query($linkbd, $sqlr)) {
				echo "<table><tr><td class='saludo1'><center><font color=blue>Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petici�n: <br><font color=red><b>$sqlr</b></font></p>";
				echo "Ocurri� el siguiente problema:<br>";
				echo "<pre>";
				echo "</pre></center></td></tr></table>";
			} else {
				echo "<table class='inicio'><tr><td class='saludo1'>Se ha Modificado con Exito <img src='imagenes\confirm.png'></center></tr></table>";
			}
			$sqexis = "SELECT * FROM pptorp_almacen WHERE id_rp='$_POST[idcomp]' AND vigencia='$_POST[vigencia]'";
			$resexis = mysqli_query($linkbd, $sqexis);
			$rowexis = $resexis ? mysqli_fetch_row($resexis) : null;
			if ($rowexis[0] != '') {
				//	echo "hola".$_POST[destcompra];
				$sqlupdate = "UPDATE pptorp_almacen SET destino='$_POST[destcompra]' WHERE id_rp='$_POST[idcomp]' AND vigencia='$_POST[vigencia]'";
				if (!mysqli_query($linkbd, $sqlupdate)) {
					echo "<table><tr><td class='saludo1'><center><font color=blue>Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petici�n: <br><font color=red><b>$sqlupdate</b></font></p>";
					echo "Ocurri� el siguiente problema:<br>";
					echo "<pre>";
					echo "</pre></center></td></tr></table>";
				}
			} else {
				$sqlrinsert = "insert into pptorp_almacen (id_rp,destino,vigencia) values ('$_POST[idcomp]','" . $_POST['destcompra'] . "','$_POST[vigencia]')";
				if (!mysqli_query($linkbd, $sqlrinsert)) {
					echo "<table><tr><td class='saludo1'><center><font color=blue>Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petici�n: <br><font color=red><b>$sqlrinsert</b></font></p>";
					echo "Ocurri� el siguiente problema:<br>";
					echo "<pre>";
					echo "</pre></center></td></tr></table>";
				}
			}
			//********* creacion del cdp ****************
		} //*** if de control de guardado
		?>
	</form>
	<script>
		jQuery(function($) {
			var user = "<?php echo $_SESSION['cedulausu']; ?>";
			var bloque = '';
			$.post('peticionesjquery/seleccionavigencia.php', {
				usuario: user
			}, selectresponse);


			$('#cambioVigencia').change(function(event) {
				var valor = $('#cambioVigencia').val();
				var user = "<?php echo $_SESSION['cedulausu']; ?>";
				var confirma = confirm('�Realmente desea cambiar la vigencia?');
				if (confirma) {
					var anobloqueo = bloqueo.split("-");
					var ano = anobloqueo[0];
					if (valor < ano) {
						if (confirm("Tenga en cuenta va a entrar a un periodo bloqueado. Desea continuar")) {
							$.post('peticionesjquery/cambiovigencia.php', {
								valor: valor,
								usuario: user
							}, updateresponse);
						} else {
							location.reload();
						}

					} else {
						$.post('peticionesjquery/cambiovigencia.php', {
							valor: valor,
							usuario: user
						}, updateresponse);
					}

				} else {
					location.reload();
				}

			});

			function updateresponse(data) {
				json = eval(data);
				if (json[0].respuesta == '2') {
					alert("Vigencia modificada con exito");
				} else if (json[0].respuesta == '3') {
					alert("Error al modificar la vigencia");
				}
				location.reload();
			}

			function selectresponse(data) {
				json = eval(data);
				$('#cambioVigencia').val(json[0].vigencia);
				bloqueo = json[0].bloqueo;
			}

		});
	</script>
	</div>
	</div>
</body>

</html>
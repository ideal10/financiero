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
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function validar() {
			document.form2.submit();
		}

		function guardar() {
			if (document.form2.fecha.value != '' && ((document.form2.modorec.value == 'banco' && document.form2.banco.value != '') || (document.form2.modorec.value == 'caja'))) {
				despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
				// if (confirm("Esta Seguro de Guardar"))
				// {
				// document.form2.oculto.value=2;
				// document.form2.submit();
				// }
			} else {
				// alert('Faltan datos para completar el registro');
				// document.form2.fecha.focus();
				// document.form2.fecha.select();
				despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
			}
		}

		function pdf() {
			document.form2.action = "teso-pdfrecaja.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function adelante() {
			if (parseFloat(document.form2.ncomp.value) < parseFloat(document.form2.maximo.value)) {
				document.form2.oculto.value = 1;
				if (document.getElementById('codrec').value != "") {
					document.getElementById('codrec').value = parseFloat(document.getElementById('codrec').value) + 1;
				}
				document.form2.ncomp.value = parseFloat(document.form2.ncomp.value) + 1;
				document.form2.idcomp.value = parseFloat(document.form2.idcomp.value) + 1;
				document.form2.action = "cont-sinrecibocaja-refleja.php";
				document.form2.submit();
			}
		}

		function atrasc() {
			if (document.form2.ncomp.value > 1) {
				document.form2.oculto.value = 1;
				if (document.getElementById('codrec').value != "") {
					document.getElementById('codrec').value = parseFloat(document.getElementById('codrec').value) - 1;
				}
				document.form2.ncomp.value = document.form2.ncomp.value - 1;
				document.form2.idcomp.value = document.form2.idcomp.value - 1;
				document.form2.action = "cont-sinrecibocaja-refleja.php";
				document.form2.submit();
			}
		}

		function validar2() {
			document.form2.oculto.value = 1;
			document.form2.ncomp.value = document.form2.idcomp.value;
			document.form2.action = "cont-sinrecibocaja-refleja.php";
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

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.form2.oculto.value = 2;
					document.form2.submit();
					break;
			}
		}

		function funcionmensaje() {}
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
			<button type="button" onclick="location.href='cont-buscasinrecibocaja-rgreflejar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="guardar();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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


	<?php
	$sqlr = "select * from admbloqueoanio";
	$res = mysqli_query($linkbd, $sqlr);
	$_POST['anio'] = [];
	$_POST['bloqueo'] = [];
	while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
		$_POST['anio'][] = $row[0];
		$_POST['bloqueo'][] = $row[1];
	}
	?>

	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<form name="form2" method="post" action="">
		<input type="hidden" name="anio[]" id="anio[]" value="<?php echo $_POST['anio'] ?>">
		<input type="hidden" name="anioact" id="anioact" value="<?php echo $_POST['anioact'] ?>">
		<input type="hidden" name="bloqueo[]" id="bloqueo[]" value="<?php echo $_POST['bloqueo'] ?>">
		<input type="hidden" name="codrec" id="codrec" value="<?php echo $_POST['codrec']; ?>" />
		<?php
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
		$vigencia = $vigusu;
		$sqlr = "SELECT cuentacaja FROM tesoparametros";
		$res = mysqli_query($linkbd, $sqlr);
		while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
			$_POST['cuentacaja'] = $row[0];
		}
		if (!$_POST['oculto']) {
			$sqlr = "select valor_inicial,valor_final, tipo from dominios where nombre_dominio='COBRO_RECIBOS' AND descripcion_valor='$vigusu' and  tipo='S'";
			$res = mysqli_query($linkbd, $sqlr);
			while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
				$_POST['cobrorecibo'] = $row[0];
				$_POST['vcobrorecibo'] = $row[1];
				$_POST['tcobrorecibo'] = $row[2];
			}
		}
		//*********** 11050501	CAJA PRINCIPAL esta es la cuenta que va a credito en todas las consignacones
		if ($_GET['idrecibo'] != "") {
			echo "<script>document.getElementById('codrec').value=$_GET[idrecibo];</script>";
		}
		$sqlr = "select id_recibos,id_recaudo from  tesosinreciboscaja ORDER BY id_recibos DESC";
		$res = mysqli_query($linkbd, $sqlr);
		$r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
		$_POST['maximo'] = $r[0];
		if (!$_POST['oculto']) {
			$fec = date("d/m/Y");
			if ($_POST['codrec'] != "" || $_GET['idrecibo'] != "")
				if ($_POST['codrec'] != "") {
					$sqlr = "select id_recibos,id_recaudo from tesosinreciboscaja where id_recibos='$_POST[codrec]'";
				} else {
					$sqlr = "select id_recibos,id_recaudo from tesosinreciboscaja where id_recibos='$_GET[idrecibo]'";
				}
			else {
				$sqlr = "select id_recibos,id_recaudo from  tesosinreciboscaja ORDER BY id_recibos DESC";
			}
			$res = mysqli_query($linkbd, $sqlr);
			$r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
			//$_POST[maximo]=$r[0];
			$_POST['ncomp'] = $r[0];
			$_POST['idcomp'] = $r[0];
			$_POST['idrecaudo'] = $r[1];
			if ($_GET['idrecibo'] != "") {
				$_POST['idcomp'] = $_GET['idrecibo'];
				$_POST['ncomp'] = $_GET['idrecibo'];
			}
		}
		$sqlr = "select * from tesosinreciboscaja where id_recibos=$_POST[idcomp]";
		$res = mysqli_query($linkbd, $sqlr);
		while ($r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
			$_POST['tiporec'] = $r[10];
			$_POST['idrecaudo'] = $r[4];
			$_POST['ncomp'] = $r[0];
			$_POST['modorec'] = $r[5];
		}
		?>
		<input type="hidden" name="cobrorecibo" value="<?php echo $_POST['cobrorecibo'] ?>">
		<input type="hidden" name="vcobrorecibo" value="<?php echo $_POST['vcobrorecibo'] ?>">
		<input type="hidden" name="tcobrorecibo" value="<?php echo $_POST['tcobrorecibo'] ?>">
		<input type="hidden" name="encontro" value="<?php echo $_POST['encontro'] ?>">
		<input type="hidden" name="codcatastral" value="<?php echo $_POST['codcatastral'] ?>">
		<?php
		switch ($_POST['tiporec']) {
			case 3:
				$sqlr = "select * from tesosinrecaudos where id_recaudo=$_POST[idrecaudo] and 3=$_POST[tiporec]";
				$_POST['encontro'] = "";
				$res = mysqli_query($linkbd, $sqlr);
				while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
					$_POST['concepto'] = $row[6];
					$_POST['valorecaudo'] = $row[5];
					$_POST['totalc'] = $row[5];
					$_POST['tercero'] = $row[4];
					$_POST['ntercero'] = buscatercero($row[4]);
					$_POST['encontro'] = 1;
					$_POST['cc'] = $row[8];
					$_POST['medio_pago'] = $row[10] == 2 ? 'SSF' : 'CSF';
				}
				$sqlr = "select *from tesosinreciboscaja where id_recibos=$_POST[idcomp] ";
				$res = mysqli_query($linkbd, $sqlr);
				$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
				$_POST['fecha'] = $row[2];
				$_POST['estadoc'] = $row[9];
				if ($row[9] == 'N') {
					$_POST['estado'] = "ANULADO";
					$_POST['estadoc'] = '0';
				} else {
					$_POST['estadoc'] = '1';
					$_POST['estado'] = "ACTIVO";
				}
				$_POST['modorec'] = $row[5];
				$_POST['banco'] = $row[7];
				//echo $_POST[banco];
				preg_match("/([0-9]{4})\-([0-9]{2})\-([0-9]{2})/", $_POST['fecha'], $fecha);
				$_POST['fecha'] = $fecha[3] . "/" . $fecha[2] . "/" . $fecha[1];
				$_POST['vigencia'] = $fecha[1];
				break;
		}
		?>
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="9">Interfaz Cont. Ingresos Propios</td>
				<td class="cerrar" style="width:7%;"><a href="cont-principal.php">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:2.5cm;">No Recibo:</td>
				<td style="width:10%;">
					<a href="#" onClick="atrasc()"><img src="imagenes/back.png" alt="anterior" align="absmiddle"></a>
					<input name="cuentacaja" type="hidden" value="<?php echo $_POST['cuentacaja'] ?>">
					<input name="idcomp" type="text" value="<?php echo $_POST['idcomp'] ?>" onKeyUp="return tabular(event,this) " onBlur="validar2()" style="width:50%;">
					<input name="ncomp" type="hidden" value="<?php echo $_POST['ncomp'] ?>">
					<a href="#" onClick="adelante()"><img src="imagenes/next.png" alt="siguiente" align="absmiddle"></a>
					<input type="hidden" value="a" name="atras"><input type="hidden" value="s" name="siguiente">
					<input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo">
					<input type="hidden" value="<?php echo $_POST['medio_pago'] ?>" name="medio_pago">
				</td>
				<td class="saludo1" style="width:2.5cm;">Fecha:</td>
				<td style="width:10%;"><input name="fecha" type="text" value="<?php echo $_POST['fecha'] ?>" onKeyUp="return tabular(event,this)" style="width:100%;" readonly></td>
				<td class="saludo1" style="width:2.5cm;">Vigencia:</td>
				<td style="width:38%;">
					<input type="text" id="vigencia" name="vigencia" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['vigencia'] ?>" readonly>
					<input type="hidden" name="estadoc" value="<?php echo $_POST['estadoc'] ?>">
					<?php
					if ($_POST['estadoc'] == "1") {
						$valuees = "ACTIVO";
						$stylest = "width:30%; background-color:#0CD02A; color:white; text-align:center;";
					} else if ($_POST['estadoc'] == "0") {
						$valuees = "ANULADO";
						$stylest = "width:30%; background-color:#FF0000; color:white; text-align:center;";
					} else if ($_POST['estadoc'] == "P") {
						$valuees = "PAGO";
						$stylest = "width:30%; background-color:#00472D; color:white; text-align:center;";
					}

					echo "<input type='text' name='estado' id='estado' value='$valuees' style='$stylest' readonly />";
					?>
				</td>
				<td></td>
			</tr>
			<tr>
				<td class="saludo1"> Recaudo:</td>
				<td>
					<select name="tiporec" id="tiporec" onKeyUp="return tabular(event,this)" style="width:100%;">
						<?php
						switch ($_POST['tiporec']) {
							case "1":
								echo "<option value='1' SELECTED>Predial</option>";
								break;
							case "2":
								echo "<option value='2' SELECTED>Industria y Comercio</option>";
								break;
							case "3":
								echo "<option value='3' SELECTED>Otros Recaudos</option>";
								break;
						}
						?>
					</select>
				</td>
				<td class="saludo1">No Liquid:</td>
				<td><input type="text" id="idrecaudo" name="idrecaudo" value="<?php echo $_POST['idrecaudo'] ?>" onKeyUp="return tabular(event,this)" readonly></td>
				<td class="saludo1">Recaudado en:</td>
				<td>
					<select name="modorec" id="modorec" onKeyUp="return tabular(event,this)" style="width:16%;">
						<?php
						if ($_POST['modorec'] == 'banco') {
							echo "<option value='banco' SELECTED>Banco</option>";
						} else {
							echo "<option value='caja' SELECTED>Caja</option>";
						}
						?>
					</select>
					<?php
					if ($_POST['modorec'] == 'banco') {
						echo "<select id='banco' name='banco' onKeyUp='return tabular(event,this)' style='width:83%;'>";
						$sqlr = "select tesobancosctas.estado,tesobancosctas.cuenta,tesobancosctas.ncuentaban,tesobancosctas.tipo,terceros.razonsocial,tesobancosctas.tercero from tesobancosctas,terceros where tesobancosctas.tercero=terceros.cedulanit and tesobancosctas.estado='S' ";
						$res = mysqli_query($linkbd, $sqlr);
						while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
							if ($row[1] == $_POST['banco']) {
								echo "<option value='$row[1]' SELECTED>$row[2] - Cuenta $row[3] - $row[4]</option>";
								$_POST['nbanco'] = $row[4];
								$_POST['ter'] = $row[5];
								$_POST['cb'] = $row[2];
							}
						}
						echo " </select>
								<input type='hidden' name='cb'  value='$_POST[cb]'>
								<input type='hidden' name='ter' id='ter' value='$_POST[ter]'>
								<input type='hidden' id='nbanco' name='nbanco' value='$_POST[nbanco]' readonly>";
					}
					?>
				</td>
			</tr>
			<tr>
				<td class="saludo1" width="71">Concepto:</td>
				<td colspan="5"><input type="text" name="concepto" value="<?php echo $_POST['concepto'] ?>" onKeyUp="return tabular(event,this)" style="width:100%;" readonly></td>
			</tr>
			<tr>
				<td class="saludo1" width="71">Valor:</td>
				<td><input type="text" id="valorecaudo" name="valorecaudo" value="<?php echo $_POST['valorecaudo'] ?>" onKeyUp="return tabular(event,this)" readonly></td>
				<td class="saludo1">Documento: </td>
				<td><input name="tercero" type="text" value="<?php echo $_POST['tercero'] ?>" onKeyUp="return tabular(event,this)" readonly> </td>
				<td class="saludo1">Contribuyente:</td>
				<td>
					<input type="text" id="ntercero" name="ntercero" value="<?php echo $_POST['ntercero'] ?>" onKeyUp="return tabular(event,this)" style="width:100%;" readonly>
					<input type="hidden" id="cb" name="cb" value="<?php echo $_POST['cb'] ?>">
					<input type="hidden" id="ct" name="ct" value="<?php echo $_POST['ct'] ?>">
				</td>
				<td>

			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="1" />
		<input type="hidden" value="<?php echo $_POST['trec'] ?>" name="trec">
		<input type="hidden" value="0" name="agregadet"></td>
		<div class="subpantalla" style="height:59.2%; width:99.6%; overflow-x:hidden;">
			<?php
			if ($_POST['oculto'] && $_POST['encontro'] == '1') {
				switch ($_POST['tiporec']) {
					case 3:	///*****************otros recaudos *******************
						$_POST['trec'] = 'OTROS RECAUDOS';
						$sqlr = "select * from tesosinrecaudos_det where id_recaudo=$_POST[idrecaudo] and 3=$_POST[tiporec]";
						$_POST['dcoding'] = [];
						$_POST['dncoding'] = [];
						$_POST['dncc'] = [];
						$_POST['dvalores'] = [];
						$_POST['dnSeccion'] = [];
						$_POST['dSeccion'] = [];
						$_POST['dCuentaPres'] = [];
						$_POST['dFuente'] = [];
						$res = mysqli_query($linkbd, $sqlr);
						while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
							$_POST['dcoding'][] = $row[2];
							$_POST['dncc'][] = $row[5];
							$sqlr2 = "select nombre from tesoingresos where codigo='" . $row[2] . "'";
							$res2 = mysqli_query($linkbd, $sqlr2);
							$row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null;
							$_POST['dncoding'][] = $row2[0];
							$_POST['dvalores'][] = $row[3];
							$_POST['dCuentaPres'][] = $row[8];
							$_POST['dSeccion'][] = $row[7];
							$_POST['dnSeccion'][] = buscarNombreSeccion($row[7]);
							$_POST['dFuente'][] = $row[6];
						}
						break;
				}
			}
			?>
			<table class="inicio">
				<tr>
					<td colspan="4" class="titulos">Detalle Recibo de Caja</td>
				</tr>
				<tr>
					<td class="titulos2">Codigo</td>
					<td class="titulos2">Ingreso</td>
					<td class="titulos2">Sección Presupuestal</td>
					<td class="titulos2">Valor</td>
				</tr>
				<?php
				$_POST['totalc'] = 0;
				$iter = 'saludo1a';
				$iter2 = 'saludo2';
				for ($x = 0; $x < count((array) $_POST['dcoding']); $x++) {
					echo "
						<tr class='$iter' onMouseOver='anterior=this.style.backgroundColor; this.style.backgroundColor='#a4f4cf';' onMouseOut='this.style.backgroundColor=anterior'>
							<td style='width:10%;>
								<input type='hidden' name='dcoding[]' value='" . $_POST['dcoding'][$x] . "'><input type='hidden' name='dncc[]' value='" . $_POST['dncc'][$x] . "'>" . $_POST['dcoding'][$x] . "
                            </td>
							<td>
                                <input type='hidden' name='dncoding[]' value='" . $_POST['dncoding'][$x] . "'>" . $_POST['dncoding'][$x] . "
                            </td>
                            <td style = 'width:30%'>
                                " . $_POST['dSeccion'][$x] . " - " . $_POST['dnSeccion'][$x] . "
                                <input name='dSeccion[]' value='" . $_POST['dSeccion'][$x] . "' type='hidden'>
                                <input name='dnSeccion[]' value='" . $_POST['dnSeccion'][$x] . "' type='hidden'>
                                <input name='dCuentaPres[]' value='" . $_POST['dCuentaPres'][$x] . "' type='hidden'>
                                <input name='dFuente[]' value='" . $_POST['dFuente'][$x] . "' type='hidden'>
                            </td>
							<td style='width:20%;text-align:right;'>
                                <input type='hidden' name='dvalores[]' value='" . $_POST['dvalores'][$x] . "'>$ " . number_format((float) ($_POST['dvalores'][$x] ?? 0), 2, ',', '.') . "
                            </td>
						</tr>";
					$_POST['totalc'] = $_POST['totalc'] + $_POST['dvalores'][$x];
					$_POST['totalcf'] = number_format((float) ($_POST['totalc'] ?? 0), 2);
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
				}
				$resultado = convertir($_POST['totalc']);
				$_POST['letras'] = $resultado . " PESOS M/CTE";
				echo "
						<tr class='titulos2'>
							<td  style='text-align:right;' colspan='3'>Total:</td>
							<td  style='text-align:right;'>
								<input name='totalcf' type='hidden' value='$_POST[totalcf]'>
								<input name='totalc' type='hidden' value='$_POST[totalc]'>$ " . number_format((float) ($_POST['totalc'] ?? 0), 2, ',', '.') . "
							</td>
						</tr>
						<tr class='titulos2'>
							<td>Son:</td>
							<td colspan='5'><input type='hidden' name='letras' value='$_POST[letras]'>$_POST[letras]</td>
						</tr>";
				?>
			</table>
			<?php
			if ($_POST['oculto'] == '2') {

				$anioact = explode("/", $_POST['fecha']);
				$_POST['anioact'] = $anioact[2];
				for ($x = 0; $x < count((array) $_POST['anio']); $x++) {
					if ($_POST['anioact'] == $_POST['anio'][$x]) {
						if ($_POST['bloqueo'][$x] == 'S') {
							$bloquear = "S";
						} else {
							$bloquear = "N";
						}
					}
				}
				if ($bloquear == "N") {
					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
					$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
					$bloq = bloqueos($_SESSION['cedulausu'], $fechaf);
					if ($bloq >= 1) {
						//************VALIDAR SI YA FUE GUARDADO ************************
						switch ($_POST['tiporec']) {
							case 3: //**************OTROS RECAUDOS
								$sqlr = "delete from comprobante_cab where numerotipo='" . $_POST['idcomp'] . "' and tipo_comp='25'";
								mysqli_query($linkbd, $sqlr);
								$sqlr = "delete from comprobante_det where  numerotipo='" . $_POST['idcomp'] . "' and tipo_comp='25'";
								//echo $sqlr;
								mysqli_query($linkbd, $sqlr);
								$sqlr = "delete from pptosinrecibocajappto where idrecibo='" . $_POST['idcomp'] . "'";
								//	echo $sqlr;
								mysqli_query($linkbd, $sqlr);
								//ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST[fecha],$fecha);
								preg_match('/^([0-9]{1,2})[\/.-]([0-9]{1,2})[\/.-]([0-9]{4})$/',  $_POST['fecha'], $fecha);
								$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
								$fechavige = $fecha[3];
								//$fechavige=$fecha[1];
								//*********************CREACION DEL COMPROBANTE CONTABLE ***************************
								//***busca el consecutivo del comprobante contable
								$consec = $_POST['idcomp'];
								//***cabecera comprobante
								$sqlr = "insert into comprobante_cab (numerotipo,tipo_comp,fecha,concepto,total,total_debito,total_credito,diferencia,estado) values ($consec,25,'$fechaf','$_POST[concepto]',0,$_POST[totalc],$_POST[totalc],0,'$_POST[estadoc]')";
								mysqli_query($linkbd, $sqlr);
								//echo $sqlr;
								$idcomp = mysqli_insert_id($linkbd);
								//	echo "<input type='hidden' name='ncomp' value='$idcomp'>";

								$sqlr = "delete from pptosinrecibocajappto where idrecibo=$consec ";
								//  mysql_query($sqlr,$linkbd);
								//******************* DETALLE DEL COMPROBANTE CONTABLE *********************
								for ($x = 0; $x < count((array) $_POST['dcoding']); $x++) {
									//***** BUSQUEDA INGRESO ********
									$sqlri = "Select * from tesoingresos_det where codigo='" . $_POST['dcoding'][$x] . "' AND estado='S' AND seccion = '" . $_POST['dSeccion'][$x] . "' AND cuentapres LIKE '%" . $_POST['dCuentaPres'][$x] . "%' and vigencia=(SELECT MAX(vigencia) FROM tesoingresos_det WHERE codigo = '" . $_POST['dcoding'][$x] . "' AND seccion = '" . $_POST['dSeccion'][$x] . "' AND estado='S')";
									$resi = mysqli_query($linkbd, $sqlri);
									$rowi = $resi instanceof \mysqli_result ? mysqli_fetch_row($resi) : null;
									//	echo "$sqlri <br>";
									/* while($rowi=mysqli_fetch_row($resi))
									{ */
									//**** busqueda cuenta presupuestal*****
									//busqueda concepto contable
									$sq = "select fechainicial from conceptoscontables_det where codigo='" . $rowi[2] . "' and modulo='4' and tipo='C' and cc=" . $_POST['dncc'][$x] . " and fechainicial<'$fechaf' and cuenta!='' order by fechainicial asc";
									$re = mysqli_query($linkbd, $sq);
									while ($ro = $re instanceof \mysqli_result ? mysqli_fetch_assoc($re) : null) {
										$_POST['fechacausa'] = $ro["fechainicial"];
									}
									$sqlrc = "Select * from conceptoscontables_det where estado='S' and modulo='4' AND codigo='" . $rowi[2] . "' and tipo='C' and cc=" . $_POST['dncc'][$x] . " and fechainicial='" . $_POST['fechacausa'] . "'";
									$resc = mysqli_query($linkbd, $sqlrc);
									//echo "concc: $sqlrc <br>";
									while ($rowc = $resc instanceof \mysqli_result ? mysqli_fetch_row($resc) : null) {
										$porce = $rowi[5];
										if ($rowc[6] == 'S') {
											//$valorcred=$_POST['dvalores'][$x]*($porce/100);
											$valorcred = $_POST['dvalores'][$x];
											$valordeb = 0;

											if ($rowc[3] == 'N') {
												//*****inserta del concepto contable
												//***********MODIFICAR CUENTA PPTAL DE INGRESO AGREGARLE EL RECAUDO *********
												$sqlrpto = "Select * from pptocuentas where estado='S' and cuenta='" . $rowi[6] . "' and vigencia=$fechavige";
												$respto = mysqli_query($linkbd, $sqlrpto);
												//echo "con: $sqlrpto <br>";
												$rowpto = $respto instanceof \mysqli_result ? mysqli_fetch_row($respto) : null;

												//$vi=$_POST['dvalores'][$x]*($porce/100);
												$vi = $_POST['dvalores'][$x];
												$sqlr = "update pptocuentaspptoinicial  set ingresos=ingresos+" . $vi . " where cuenta ='" . $rowi[6] . "' and vigencia=$fechavige";
												//mysql_query($sqlr,$linkbd);

												//****creacion documento presupuesto ingresos
												$sqlSeccionPresupuestal = "SELECT id_seccion_presupuestal FROM pptoseccion_presupuestal LIMIT 1";
												$rowSeccionPresupuestal = ($legacyQueryResult = mysqli_query($linkbd, $sqlSeccionPresupuestal)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

												$sqlr = "insert into pptosinrecibocajappto (cuenta,idrecibo,valor,vigencia,medio_pago, seccion_presupuestal,vigencia_gasto, fuente) values('$rowi[6]',$consec,$vi,'" . $fechavige . "','" . $_POST['medio_pago'] . "','" . $_POST['dSeccion'][$x] . "','1', '" . $_POST['dFuente'][$x] . "')";
												mysqli_query($linkbd, $sqlr);
												//echo "ppt:$sqlr";
												//************ FIN MODIFICACION PPTAL

												$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('25 $consec','" . $rowc[4] . "','" . $_POST['tercero'] . "','" . $rowc[5] . "','Ingreso " . strtoupper($_POST['dncoding'][$x]) . "',''," . $valordeb . "," . $valorcred . ",'1','" . $_POST['vigencia'] . "')";
												mysqli_query($linkbd, $sqlr);
												//echo $sqlr."<br>";
												//***cuenta caja o banco
												if ($_POST['modorec'] == 'caja') {
													$cuentacb = $_POST['cuentacaja'];
													$cajas = $_POST['cuentacaja'];
													$cbancos = "";
												}
												if ($_POST['modorec'] == 'banco') {
													$cuentacb = $_POST['banco'];
													$cajas = "";
													$cbancos = $_POST['banco'];
												}
												//$valordeb=$_POST[dvalores][$x]*($porce/100);
												//$valorcred=0;
												//echo "bc:$_POST[modorec] - $cuentacb";
												$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('25 $consec','" . $cuentacb . "','" . $_POST['tercero'] . "','" . $rowc[5] . "','Ingreso " . strtoupper($_POST['dncoding'][$x]) . "',''," . $valorcred . ",0,'1','" . $_POST['vigencia'] . "')";
												mysqli_query($linkbd, $sqlr);
												//echo "Conc: $sqlr <br>";
											}
										}
									}
									/* } */
								}
								break;
								//********************* INDUSTRIA Y COMERCIO
						} //*****fin del switch
					} //***bloqueo
					else {
						//echo "<div class='inicio'><img src='imagenes\alert.png'> No Tiene los Permisos para Modificar este Documento</div>";
			?>
						<script>
							//alert("¡No se puede reflejar por Bloqueo de Fecha!");
							despliegamodalm('visible', '2', "No Tiene los Permisos para Modificar este Documento");
						</script>
					<?php
					}
				} else {
					?>
					<script>
						//alert("¡No se puede reflejar por Bloqueo de Fecha!");
						despliegamodalm('visible', '2', "No se puede reflejar por Cierre de Año");
					</script>
			<?php

				}
			} //**fin del oculto

			?>
		</div>
	</form><?php if ($_POST['oculto'] == "") {
				echo "<script>validar2();</script>";
			} ?>
	</div>
	</div>
</body>

</html>
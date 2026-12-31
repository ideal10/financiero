<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";
require "conversor.php";
require "validaciones.inc";
require 'Helpers/HelperVarios.php';
require 'Librerias/core/Helpers.php';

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

		function buscacta(e) {
			if (document.form2.cuenta.value != "") {
				document.form2.bc.value = '1';
				document.form2.submit();
			}
		}

		function validar() {
			document.form2.submit();
		}

		function buscater(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bt.value = '1';
				document.form2.submit();
			}
		}

		function agregardetalle() {
			if (document.form2.codingreso.value != "" && document.form2.valor.value > 0) {
				document.form2.agregadet.value = 1;
				//document.form2.chacuerdo.value=2;
				document.form2.submit();
			} else {
				alert("Falta informacion para poder Agregar");
			}
		}

		function eliminar(variable) {
			if (confirm("Esta Seguro de Eliminar")) {
				document.form2.elimina.value = variable;
				//eli=document.getElementById(elimina);
				vvend = document.getElementById('elimina');
				//eli.value=elimina;
				vvend.value = variable;
				document.form2.submit();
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

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.form2.oculto.value = 2;
					document.form2.submit();
					break;
			}
		}

		function funcionmensaje() {}
		//************* genera reporte ************
		//***************************************
		function guardar() {

			if (document.form2.fecha.value != '') {
				// if (confirm("Esta Seguro de Guardar"))
				// {
				// document.form2.oculto.value=2;
				// document.form2.submit();
				// }
				despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
			} else {
				// alert('Faltan datos para completar el registro');
				// document.form2.fecha.focus();
				// document.form2.fecha.select();
				// }
				despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
			}
		}

		function pdf() {
			document.form2.action = "teso-pdfrecaudos.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function adelante() {
			//   alert("Balance Descuadrado");
			//document.form2.oculto.value=2;
			if (parseFloat(document.form2.ncomp.value) < parseFloat(document.form2.maximo.value)) {
				document.form2.oculto.value = 1;
				//document.form2.agregadet.value='';
				//document.form2.elimina.value='';
				document.form2.ncomp.value = parseFloat(document.form2.ncomp.value) + 1;
				document.form2.idcomp.value = parseFloat(document.form2.idcomp.value) + 1;
				document.form2.action = "cont-entradacompra-reflejar.php";
				document.form2.submit();
			}
		}

		function atrasc() {
			//document.form2.oculto.value=2;
			if (document.form2.ncomp.value > 1) {
				document.form2.oculto.value = 1;
				//document.form2.agregadet.value='';
				//document.form2.elimina.value='';
				document.form2.ncomp.value = document.form2.ncomp.value - 1;
				document.form2.idcomp.value = document.form2.idcomp.value - 1;
				document.form2.action = "cont-entradacompra-reflejar.php";
				document.form2.submit();
			}
		}

		function validar2() {
			//alert("Balance Descuadrado");
			document.form2.oculto.value = 1;
			document.form2.ncomp.value = document.form2.idcomp.value;
			//document.form2.agregadet.value='';
			//document.form2.elimina.value='';
			document.form2.action = "cont-entradacompra-reflejar.php";
			document.form2.submit();
		}
	</script>
	<script src="css/programas.js"></script>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />

</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'cont']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'cont']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='cont-buscasinrecaudos-reflejar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='<?=URL?>/contabilidad/herramientas/reflejar/menu'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<tr>
		<td colspan="3" class="tablaprin" align="center">
			<?php
			$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
			//$vigencia=$vigusu;
			$sqlr = "select * from admbloqueoanio";
			$res = mysqli_query($linkbd, $sqlr);
			$_POST['anio'] = [];
			$_POST['bloqueo'] = [];
			while ($res && ($row = mysqli_fetch_row($res))) {
				$_POST['anio'][] = $row[0];
				$_POST['bloqueo'][] = $row[1];
			}
			//*********** 11050501	CAJA PRINCIPAL esta es la cuenta que va a credito en todas las consignacones
			if ($_GET['consecutivo'] != "") {
				echo "<script>document.getElementById('codrec').value=$_GET[consecutivo];</script>";
			}
			if (!$_POST['oculto']) {
				$check1 = "checked";
				$fec = date("d/m/Y");
				$sqlr = "select * from almginventario where tipomov='1' and tiporeg='01' ORDER BY consec DESC";
				$res = mysqli_query($linkbd, $sqlr);
				$r = $res ? mysqli_fetch_row($res) : null;
				$_POST['maximo'] = $r[0];

				if ($_POST['codrec'] != "" || $_GET['consecutivo'] != "") {
					if ($_POST['codrec'] != "") {
						$sqlr = "select * from almginventario WHERE  tipomov='1' and tiporeg='01' and consec='$_POST[codrec]'";
					} else {
						$sqlr = "select * from almginventario WHERE  tipomov='1' and tiporeg='01' and consec='$_GET[consecutivo]'";
					}
				} else {
					$sqlr = "select * from almginventario where tipomov='1' and tiporeg='01' ORDER BY consec DESC";
				}
				$res = mysqli_query($linkbd, $sqlr);
				$r = $res ? mysqli_fetch_row($res) : null;
				$_POST['ncomp'] = $r[9];
				$_POST['idcomp'] = $r[9];
				$check1 = "checked";
				$fec = date("d/m/Y");
			}

			$sqlr = "select * from almginventario where  tipomov='1' and tiporeg='01' and consec='" . $_POST['idcomp'] . "'";
			$res = mysqli_query($linkbd, $sqlr);
			$consec = 0;
			while ($res && ($r = mysqli_fetch_row($res))) {
				$_POST['fecha'] = $r[1];
				$_POST['compcont'] = $r[9];
				$consec = $r[9];
				$_POST['ncomp'] = $r[9];
				$_POST['rp'] = $r[6];
				$_POST['cc'] = $r[13];
			}
			//	$_POST[idcomp]=$consec;	
			preg_match("/([0-9]{4})\-([0-9]{2})\-([0-9]{2})/", $_POST['fecha'], $fecha);
			$fechaf = $fecha[3] . "/" . $fecha[2] . "/" . $fecha[1];
			$_POST['fecha'] = $fechaf;
			$_POST['vigencia'] = $fecha[1];
			$sqlr = "select *from almginventario where tipomov='1' and tiporeg='01' and almginventario.consec='$_POST[idcomp]' ";
			$_POST['encontro'] = "";
			$res = mysqli_query($linkbd, $sqlr);
			while ($res && ($row = mysqli_fetch_row($res))) {
				$_POST['concepto'] = $row[8];
				$_POST['valorecaudo'] = $row[5];
				$_POST['valortotal'] = $row[5];
				$_POST['tercero'] = $row[6];
				$_POST['ntercero'] = buscatercero($row[6]);
				$_POST['fecha'] = $row[1];
				preg_match("/([0-9]{4})\-([0-9]{2})\-([0-9]{2})/", $_POST['fecha'], $fecha);
				$fechaf = $fecha[3] . "/" . $fecha[2] . "/" . $fecha[1];
				$_POST['fecha'] = $fechaf;
				$_POST['vigencia'] = $fecha[1];
				$_POST['valor'] = $row[5];
				$_POST['encontro'] = 1;
				$_POST['numerocomp'] = $row[8];
				if ($row[7] == 'S')
					$_POST['estadoc'] = 'ACTIVO';
				if ($row[7] == 'P')
					$_POST['estadoc'] = 'PAGO';
				if ($row[7] == 'N')
					$_POST['estadoc'] = 'ANULADO';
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
				<input type="hidden" name="cc" id="cc" value="<?php echo $_POST['cc'] ?>">
				<table class="inicio" align="center">
					<tr>
						<td class="titulos" colspan="10">Reflejar entrada por compra</td>
						<td style="width:7%" class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
					</tr>
					<tr>
						<td style="width:2.5cm" class="saludo1">Consecutivo: </td>
						<td style="width:10%">
							<a href="#" onClick="atrasc()"><img src="imagenes/back.png" alt="anterior" align="absmiddle"></a>
							<input name="idcomp" type="text" style="width:50%" value="<?php echo $_POST['idcomp'] ?>" onKeyUp="return tabular(event,this) " onBlur="validar2()">
							<input name="ncomp" type="hidden" value="<?php echo $_POST['ncomp'] ?>">
							<a href="#" onClick="adelante()"><img src="imagenes/next.png" alt="siguiente" align="absmiddle"></a>
							<input type="hidden" value="a" name="atras"><input type="hidden" value="s" name="siguiente">
							<input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo">
							<input type="hidden" value="<?php echo $_POST['codrec'] ?>" name="codrec" id="codrec">
						</td>
						<td style="width:2.5cm" class="saludo1">Fecha: </td>
						<td style="width:10%">
							<input name="fecha" type="text" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['fecha'] ?>" style="width:100%" readonly>
						</td>
						<td style="width:2.5cm" class="saludo1">Vigencia:</td>
						<td style="width:10%">
							<input type="text" id="vigencia" name="vigencia" style="width:100%" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['vigencia'] ?>" onClick="document.getElementById('tipocta').focus();document.getElementById('tipocta').select();" readonly>
						</td>
						<td style="width:2.5cm" class="saludo1">Estado</td>
						<td style="width:10%">
							<?php
							if ($_POST['estadoc'] == "ACTIVO") {
								$valuees = "ACTIVO";
								$stylest = "width:100%; background-color:#0CD02A; color:white; text-align:center;";
							} else if ($_POST['estadoc'] == "ANULADO") {
								$valuees = "ANULADO";
								$stylest = "width:100%; background-color:#FF0000; color:white; text-align:center;";
							} else if ($_POST['estadoc'] == "PAGO") {
								$valuees = "PAGO";
								$stylest = "width:100%; background-color:#00472D; color:white; text-align:center;";
							}
							echo "<input type='text' name='estado' id='estado' value='$valuees' style='$stylest' readonly />";
							?>
							<input name="estadoc" type="hidden" id="estadoc" value="<?php echo $_POST['estadoc'] ?>" style="width:100%" readonly>
						</td>
					</tr>
					<tr>
						<td class="saludo1">Descripcion:</td>
						<td colspan="7">
							<input name="concepto" type="text" value="<?php echo $_POST['concepto'] ?>" style="width:100%" readonly>
						</td>
					</tr>
					<tr>
						<td class="saludo1">Documento: </td>
						<td>
							<input name="tercero" type="text" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['tercero'] ?>" style="width:100%" readonly>
						</td>
						<td class="saludo1">Contribuyente:</td>
						<td colspan="5">
							<input type="text" id="ntercero" name="ntercero" value="<?php echo $_POST['ntercero'] ?>" style="width:100%" onKeyUp="return tabular(event,this)" readonly>
							<input type="hidden" id="cb" name="cb" value="<?php echo $_POST['cb'] ?>">
							<input type="hidden" id="ct" name="ct" value="<?php echo $_POST['ct'] ?>">
							<input type="hidden" value="1" name="oculto">
						</td>
					</tr>
					<tr>
						<td class="saludo1" width="101">Valor:</td>
						<td>
							<input name="valor" type="text" id="valor" onKeyUp="return tabular(event,this)" value="<?php echo number_format((float) ($_POST['valor'] ?? 0), 2, ',', '.') ?>" style="width:100%; text-align:right;" readonly>
						</td>
					</tr>
				</table>
				<div class="subpantalla">
					<?php

					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
					$fechaf = "$fecha[3]-$fecha[2]-$fecha[1]";


					$sqlr = "select * from almginventario_det where tipomov='1' and tiporeg='01' and almginventario_det.codigo=$_POST[idcomp] ";
					$_POST['codunspc'] = [];
					$_POST['codart'] = [];
					$_POST['codartnom'] = [];
					$_POST['credito'] = [];
					$_POST['cantidad'] = [];
					$_POST['bodega'] = [];
					$_POST['cc'] = [];
					$_POST['um'] = [];
					$_POST['valunitario'] = [];
					$_POST['valtotal'] = [];
					$_POST['debito'] = [];
					$res = mysqli_query($linkbd, $sqlr);
					while ($res && ($row = mysqli_fetch_row($res))) {
						$_POST['codunspc'][] = $row[2];
						$_POST['codart'][] = $row[3];
						$_POST['codartnom'][] = buscararticulos($row[3]);
						$_POST['credito'][] = $row[13];
						$_POST['cantidad'][] = $row[5];
						$_POST['bodega'][] = $row[12];
						$_POST['cc'][] = $row[14];
						$_POST['um'][] = $row[9];
						$_POST['valunitario'][] = $row[7];
						$_POST['valtotal'][] = $row[8];
						$_POST['ccd'][] = $row[14];
						$_POST['agcuen'][] = $row[15];

						$grupo = substr($row[3], 0, 4);

						$sqlConcepto = "SELECT T2.cuenta FROM almgrupoinv T1, conceptoscontables_det T2 WHERE  T1.codigo='$grupo' AND T1.concepent=T2.codigo AND T2.cc = '$row[14]' AND T2.modulo='5' AND T2.debito='S' AND T2.estado='S' AND T2.fechainicial=(SELECT MAX(T3.fechainicial) FROM conceptoscontables_det T3 WHERE  T3.codigo=T2.codigo AND T3.cc = '$row[14]' AND T3.modulo='5' AND T3.debito='S' AND T3.estado='S' AND T3.fechainicial<='$fechaf')";
						$rowConcepto = ($legacyQueryResult = mysqli_query($linkbd, $sqlConcepto)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

						$_POST['debito'][] = $rowConcepto[0];
					}
					?>
					<table class="inicio">
						<tr>
							<td colspan="20" class="titulos">Detalle Gestion Inventario Entrada</td>
						</tr>
						<tr>
							<td class="titulos2">Codigo UNSPSC</td>
							<td class="titulos2">Codigo Articulo</td>
							<td class="titulos2">Nombre Articulo</td>
							<td class="titulos2">Cuenta Debito</td>
							<td class="titulos2">Cuenta Credito</td>
							<td class="titulos2">Cantidad</td>
							<td class="titulos2">Bodega</td>
							<td class="titulos2">CC</td>
							<td class="titulos2">U.M</td>
							<td class="titulos2">Valor Unitario</td>
							<td class="titulos2">Valor Total</td>
						</tr>
						<?php
						$_POST['totalc'] = 0;
						$iter = 'saludo1a';
						$iter2 = 'saludo2';
						$infoDetalle = [];
						for ($x = 0; $x < count((array) $_POST['codart']); $x++) {
							echo "<tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor; this.style.backgroundColor='#a4f4cf';\" onMouseOut=\"this.style.backgroundColor=anterior\">
									<td style='width:10%'>
										<input name='codunspc[]' value='{$_POST['codunspc'][$x]}' type='hidden'>{$_POST['codunspc'][$x]}
									</td>
									<td style='width:10%'>
										<input name='codart[]' value='{$_POST['codart'][$x]}' type='hidden'>{$_POST['codart'][$x]}
									</td>
									<td style='width:40%'>
										<input name='codartnom[]' value='{$_POST['codartnom'][$x]}' type='hidden'>{$_POST['codartnom'][$x]}
									</td>
									<td style='width:10%'>
										<input name='debito[]' value='{$_POST['debito'][$x]}' type='hidden'>{$_POST['debito'][$x]}
									</td>
									<td style='width:10%'>
										<input name='credito[]' value='{$_POST['credito'][$x]}' type='hidden'>{$_POST['credito'][$x]}
									</td>
									<td style='width:10%'>
										<input name='cantidad[]' value='{$_POST['cantidad'][$x]}' type='hidden'>{$_POST['cantidad'][$x]}
									</td>
									<td style='width:5%'>
										<input name='bodega[]' value='{$_POST['bodega'][$x]}' type='hidden'>{$_POST['bodega'][$x]}
									</td>
									<td style='width:5%'>
										<input name='cc[]' value='{$_POST['cc'][$x]}' type='hidden'>{$_POST['cc'][$x]}
									</td>
									<td style='width:10%'>
										<input name='um[]' value='{$_POST['um'][$x]}' type='hidden'>{$_POST['um'][$x]}
									</td>
									<td align='right'>
										<input name='valunitario[]' value='{$_POST['valunitario'][$x]}' type='hidden'>" . number_format((float) ($_POST['valunitario'][$x] ?? 0), 2, ',', '.') . "
									</td>
									<td align='right'>
										<input name='valtotal[]' value='{$_POST['valtotal'][$x]}' type='hidden'>" . number_format((float) ($_POST['valtotal'][$x] ?? 0), 2, ',', '.') . "
										<input name='ccd[]' value='{$_POST['ccd'][$x]}' type='hidden'>
										<input name='agcuen[]' value='{$_POST['agcuen'][$x]}' type='hidden'>
									</td>
								</tr>";
							$_POST['totalc'] = $_POST['totalc'] + $_POST['valtotal'][$x];
							$_POST['totalcf'] = number_format((float) ($_POST['totalc'] ?? 0), 2);
							$aux = $iter;
							$iter = $iter2;
							$iter2 = $aux;

						$infoDetalle[] = "{$_POST['codunspc'][$x]}
							|{$_POST['codart'][$x]}
							|{$_POST['codartnom'][$x]}
							|{$_POST['debito'][$x]}
							|{$_POST['credito'][$x]}
							|{$_POST['cantidad'][$x]}
							|{$_POST['bodega'][$x]}
							|{$_POST['cc'][$x]}
							|{$_POST['um'][$x]}
							|{$_POST['valunitario'][$x]}
							|{$_POST['valtotal'][$x]}";
						}
						$resultado = convertir($_POST['totalc']);
						$_POST['letras'] = $resultado . " Pesos";
						echo "<tr class='titulos2'>
									<td></td>
									<td></td>
									<td></td>
									<td></td>
									<td></td>
									<td></td>
									<td></td>
									<td></td>
									<td></td>
									<td>Total</td>
									<td align='right'>
										<input name='totalcf' type='hidden' value='$_POST[totalcf]' readonly>
										<input name='totalalm' type='hidden' value='$_POST[totalc]'>
										<input name='totalc' type='hidden' value='$_POST[totalc]'>" . number_format((float) ($_POST['totalc'] ?? 0), 2, ',', '.') . "
									</td>
								</tr>
								<tr class='titulos2'>
									<td>Son:</td>
									<td colspan='10'>
										<input name='letras' type='hidden' value='$_POST[letras]'>" . strtoupper($_POST['letras']) . "
									</td>
								</tr>";
						?>
					</table>
				</div>
				<?php
				if ($_POST['oculto'] == '2') {
					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
					$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
					$anioact = explode("/", $_POST['fecha']);
					$_POST['anioact'] = $anioact[2];
					//echo $anioact[2]." anio: ".count($_POST[anio]);
					for ($x = 0; $x < count((array) $_POST['anio']); $x++) {
						if ($_POST['anioact'] == $_POST['anio'][$x]) {
							//echo "anio: ".$_POST[anio][$x]."<br>";
							if ($_POST['bloqueo'][$x] == 'S') {
								$bloquear = "S";
							} else {
								$bloquear = "N";
							}
						}
					}
					//echo $bloquear;
					if ($bloquear == "N") {
						/*	$p1=substr($_POST[fecha],0,2);
							$p2=substr($_POST[fecha],3,2);
							$p3=substr($_POST[fecha],6,4);
							$fechaf=$p3."-".$p2."-".$p1;	*/
						$bloq = bloqueos($_SESSION['cedulausu'], $fechaf);

						//*********************CREACION DEL COMPROBANTE CONTABLE ***************************
						//***busca el consecutivo del comprobante contable
						if ($_POST['estadoc'] == 'ANULADO') {
							/* The voucher (type 50) is annulled through VoucherStore, header and lines. */
							$resultado = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::annulForUser(new \Modules\Contabilidad\Comprobante\ComprobanteKey(50, (int) $_POST['idcomp']), $linkbd, (string) $_SESSION['cedulausu']);
							if (! $resultado['status']) {
								echo "<script>despliegamodalm('visible', '2', " . json_encode($resultado['msg'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . ");</script>";
							}
						} else {
							$sqlTercero = "SELECT nit FROM configbasica LIMIT 1";
							$rowTercero = ($legacyQueryResult = mysqli_query($linkbd, $sqlTercero)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
							$tercero = $rowTercero[0];

							$tipoComprobante = '50';
							preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
							$fechaf = "$fecha[3]-$fecha[2]-$fecha[1]";
							$vigencia = $fecha[3];

							/* The voucher is written through VoucherStore: closed period, balance, closed bank reconciliation. */
							$voucherKey = new \Modules\Contabilidad\Comprobante\ComprobanteKey((int) $tipoComprobante, (int) $_POST['idcomp']);
							$draft = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::open($voucherKey, $fechaf, (string) $_POST['concepto'], replaces: true);

							/* Creación del detalle de comprobante */
							for ($x = 0; $x < count((array) $_POST['codart']); $x++) {
								$cuentaDebito = $_POST['debito'][$x];
								$cuentaCredito = $_POST['credito'][$x];
								$cc = $_POST['cc'][$x];
								$valor = $_POST['valtotal'][$x];
								$codigoArticulo = $_POST['codart'][$x];
								$cantidad = $_POST['cantidad'][$x];
								$bodega = $_POST['bodega'][$x];
								$extra = ['asset_number' => (float) $codigoArticulo, 'quantity' => (float) $cantidad, 'warehouse_location' => (string) $bodega];

								//Debito
								$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $cuentaDebito, (string) $tercero, (string) $cc, (string) $_POST['concepto'], (float) $valor, 0.0, $extra));

								//Credito
								$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $cuentaCredito, (string) $tercero, (string) $cc, (string) $_POST['concepto'], 0.0, (float) $valor, $extra));
							}

							if ($draft->lines() === []) {
								/* No lines: no voucher is written, the stored one is deleted. */
								\Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::forget($voucherKey);
								$resultado = ['status' => true, 'msg' => ''];
								if ((new \Modules\Contabilidad\Comprobante\ComprobanteReader($linkbd))->headerDates($voucherKey) !== []) {
									try {
										(new \Modules\Contabilidad\Comprobante\ComprobanteStore($linkbd))->delete($voucherKey, \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($linkbd), (string) $_SESSION['cedulausu']));
									} catch (\Modules\Contabilidad\Comprobante\InvalidComprobanteWrite $e) {
										$resultado = ['status' => false, 'msg' => $e->getMessage()];
									}
								}
							} else {
								$resultado = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::reflectForUser($voucherKey, $linkbd, (string) $_SESSION['cedulausu'], true);
							}
							if (! $resultado['status']) {
								echo "<script>despliegamodalm('visible', '2', " . json_encode($resultado['msg'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . ");</script>";
							} else {
							echo <<<HTML
							<table class='inicio'><tr><td class='saludo1'><center>Se ha almacenado el Recaudo con Exito <img src='imagenes/confirm.png'></center></td></tr></table>
							<script>
								despliegamodalm('visible', '1', "Se ha almacenado la Entrada de almacen con Exito");
								document.form2.numero.value = "";
								document.form2.valor.value = 0;
							</script>
							HTML;

							$consecutivoEntrada = $_POST['idcomp'];
							$vigenciaEntrada = $_POST['vigencia'];
							$estdoEntrada = $_POST['estadoc'];
							$descripcionEntrada = $_POST['concepto'];
							$documentoTercero = $_POST['tercero'];
							$nombreTercero = $_POST['ntercero'];
							$valorEntrada = $_POST['valor'];

							$cabecera = [
								"Consecutivo|$consecutivoEntrada",
								"Fecha|$fechaf",
								"Vigencia|$vigenciaEntrada",
								"Estado|$estdoEntrada",
								"Descripción|$descripcionEntrada",
								"Documento|$documentoTercero",
								"Contribuyente|$nombreTercero",
								"Valor|$valorEntrada",
							];

							$info = [
								"cabecera" => $cabecera,
								"detalle" => [
									"columnas" => ["Codigo UNSPSC","Codigo Articulo","Nombre Articulo","Cuenta Debito","Cuenta Credito","Cantidad","Bodega","CC","U.M","Valor Unitario","Valor Total"],
									"contenido" => $infoDetalle,
								]
							];

							HelperVarios::auditoria($consecutivoEntrada, 'reflejar',"Reflejar entradas por compra",$info);
							}
						}
					} else {
						?>
						<script>
							despliegamodalm('visible', '2', "No se puede reflejar por Cierre de Año");
						</script>
				<?php
					}
				}
				?>
			</form>
		</td>
	</tr>
	</table>
	</div>
	</div>
</body>

</html>
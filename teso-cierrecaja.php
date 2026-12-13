<?php
require "comun.inc";
require "funciones.inc";
require "conversor.php";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
if (!checkPermisoLegacy("w", "teso-cierrecaja")) {
	header("location: index2");
	die();
}
?>
<html lang="es">

<head>
	<meta charset="UTF-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>IDEAL 10 SAS - Tesoreria</title>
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
			if (document.form2.numero.value != "" && document.form2.valor.value > 0 && document.form2.banco.value != "") {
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

		//************* genera reporte ************
		//***************************************
		function guardar() {

			if (document.form2.fechac.value != '') {
				despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
			} else {
				despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
				document.form2.fecha.focus();
				document.form2.fecha.select();
			}
		}

		function despliegamodal2(_valor) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				document.getElementById('ventana2').src = "contra-productos-ventana.php";
			}
		}

		function despliegamodalm(_valor, _tip, mensa, pregunta, variable) {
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
					case "5":
						document.getElementById('ventanam').src = "ventana-elimina1.php?titulos=" + mensa + "&idresp=" + pregunta + "&variable=" + variable;
						break;
				}
			}
		}

		function respuestaconsulta(pregunta, variable) {
			switch (pregunta) {
				case "1":
					document.getElementById('oculto').value = "2";
					document.form2.submit();
					break;
				case "2":
					document.form2.elimina.value = variable;
					//eli=document.getElementById(elimina);
					vvend = document.getElementById('elimina');
					//eli.value=elimina;
					vvend.value = variable;
					document.form2.submit();
					break;
			}
		}

		function funcionmensaje() {
			document.location.href = "teso-cierrecaja.php";
		}

		function pdf() {
			document.form2.action = "pdfcierrecaja.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function recalculando() {
			// alert('ssas');
			monedas = 0;
			billetes = 0;
			cheques = 0;
			consignaciones = 0;
			totalconteo = 0;
			if (document.form2.monedas.value == '') {
				monedas = 0;
			} else {
				monedas = document.form2.monedas.value;
			}
			if (document.form2.billetes.value == '') {
				billetes = 0;
			} else {
				billetes = document.form2.billetes.value;
			}
			if (document.form2.consignaciones.value == '') {
				consignaciones = 0;
			} else {
				consignaciones = document.form2.consignaciones.value;
			}
			if (document.form2.cheques.value == '') {
				cheques = 0;
			} else {
				cheques = document.form2.cheques.value;
			}
			totalconteo = parseFloat(monedas) + parseFloat(billetes) + parseFloat(cheques) + parseFloat(consignaciones);
			document.form2.totconteo.value = totalconteo;
		}
	</script>
	<script src="css/programas.js"></script>
	<script src="css/calendario.js"></script>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css" rel="stylesheet" type="text/css" />

</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

	<span id="todastablas2"></span>

		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='teso-cierrecaja.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='teso-cierrecajaver.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="pdf()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<tr>
		<?php
		$vigencia = date('Y');

		//*********** 11050501	CAJA PRINCIPAL esta es la cuenta que va a credito en todas las consignacones
		if (!$_POST['oculto']) {

			$fec = date("d/m/Y");
			$_POST['vigencia'] = $vigencia;
			$sqlr = "select *from cuentacaja where estado='S' and vigencia=" . $_SESSION["vigencia"];
			$res = mysqli_query($linkbd, $sqlr);
			while ($row = ($res ? mysqli_fetch_row($res) : null)) {
				$_POST['cuentacaja'] = $row[1];
			}
			$sqlr = "select count(fechacierre) from tesocierrecaja";

			$res = mysqli_query($linkbd, $sqlr);
			$consec = 0;
			while ($r = ($res ? mysqli_fetch_row($res) : null)) {
				$consec = $r[0];
			}
			$consec += 1;
			$_POST['idcomp'] = $consec;
			$fec = date("d/m/Y");
			$_POST['fecha'] = $fec;
			$_POST['valor'] = 0;

			$_POST['billetes'] = 0;
			$_POST['monedas'] = 0;
			$_POST['cheques'] = 0;
			$_POST['consignaciones'] = 0;
			$_POST['totconteo'] = 0;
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
		?>

		<div id="bgventanamodalm" class="bgventanamodalm">
			<div id="ventanamodalm" class="ventanamodalm">
				<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
				</IFRAME>
			</div>
		</div>
		<form name="form2" method="post" action="">
			<table class="inicio" align="center">
				<tr>
					<td style="width:95%;" class="titulos" colspan="2">Cierre de Caja</td>
					<td style="width:5%;" class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
				</tr>
				<tr>
					<td>
						<table>
							<tr>
								<td width="158" class="saludo1">No Cierre:</td>
								<td>
									<input name="idcomp" type="text" size="5" value="<?php echo $_POST['idcomp'] ?>" onKeyUp="return tabular(event,this) " readonly>
								</td>
								<td width="105" class="saludo1">Fecha: </td>
								<td width="197">
									<input name="fecha" type="text" id="fc_1198971546" onchange="" title="DD/MM/YYYY" size="10" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10">
								</td>
								<td width="121" class="saludo1">Vigencia:</td>
								<td width="87">
									<input type="text" id="vigencia" name="vigencia" size="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['vigencia'] ?>" onClick="document.getElementById('tipocta').focus(); document.getElementById('tipocta').select();" readonly>
								</td>
							</tr>
							<tr>
								<td class="saludo1">Dia de Cierre:</td>
								<td width="142">
									<input name="fechac" type="text" id="fc_1198971545" onchange="" title="DD/MM/YYYY" size="10" value="<?php echo $_POST['fechac']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10">
									<a href="#" onClick="displayCalendarFor('fc_1198971545');">
										<img src="imagenes/buscarep.png" align="absmiddle" border="0">
									</a>
								</td>
								<td class="saludo1">Conteo Billetes:</td>
								<td>
									<input name="billetes" id="billetes" type="text" size="10" value="<?php echo $_POST['billetes'] ?>" onKeyUp="return tabular(event,this) " onBlur="recalculando()">
								</td>
								<td class="saludo1">Conteo Monedas:</td>
								<td>
									<input name="monedas" id="monedas" type="text" size="10" value="<?php echo $_POST['monedas'] ?>" onKeyUp="return tabular(event,this) " onBlur="recalculando()">
								</td>
							</tr>
							<tr>
								<td width="158" class="saludo1">Conteo Consignaciones:</td>
								<td width="142">
									<input name="consignaciones" id="consignaciones" type="text" size="10" value="<?php echo $_POST['consignaciones'] ?>" onKeyUp="return tabular(event,this) " onBlur="recalculando()">
								</td>
								<td width="119" class="saludo1">Conteo Cheques:</td>
								<td width="113">
									<input name="cheques" id="cheques" type="text" size="10" value="<?php echo $_POST['cheques'] ?>" onKeyUp="return tabular(event,this) " onBlur="recalculando()">
								</td>
								<td width="105" class="saludo1">Total Conteo:</td>
								<td width="110">
									<input name="totconteo" id="totconteo" type="text" size="10" value="<?php echo $_POST['totconteo'] ?>" onKeyUp="return tabular(event,this) " readonly>
								</td>
								<td colspan="2">
									<input type="button" name="agregact" value="Generar Resumen" onClick="document.form2.submit()">
									<input type="hidden" value="0" name="oculto" id="oculto">
								</td>
							</tr>
						</table>
					</td>
					<td colspan="2" style="width:25%; background:url(imagenes/siglasideal.png); background-repeat:no-repeat; background-position:left; background-size: 30% 100%;"></td>
				</tr>
			</table>
			<div class="subpantallac4">
				<table class="inicio">
					<tr>
						<td colspan="7" class="titulos">Detalle Cierre de Caja</td>
					</tr>
					<tr>
						<td class="titulos2">No. Recibo</td>
						<td class='titulos2'>Fecha</td>
						<td class='titulos2'>No. Liqui.</td>
						<td class='titulos2'>Detalle</td>
						<td class='titulos2'>Valor</td>
						<td class='titulos2'>Tipo</td>
						<td class='titulos2'>Forma de Pago</td>
					</tr>
					<?php
					$oculto = $_POST['oculto'];
					$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
					if (\App\LegacyNumber::of($_POST['oculto']) == 0 && $_POST['fechac'] != '') {
						$crit1 = " ";
						$crit2 = " ";
						if ($_POST['fechac'] != "") {
							//ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST['fechac'],$fecha);
							preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechac'], $fecha);
							$fechab = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
							$crit1 = " and tesoreciboscaja.fecha = '" . $fechab . "' ";
						}
						if ($_POST['nombre'] != "") {
							//$crit2=" and tesorecaudos.concepto like '%".$_POST[nombre]."%'  ";}
						}
						$cd = 0;
						$cuentaefe = 0;
						$cuentaban = 0;
						$cuentaefep = 0;
						$cuentabanp = 0;
						$cuentaefeic = 0;
						$cuentabanic = 0;
						$cuentaefeor = 0;
						$cuentabanor = 0;
						$totalp = 0;
						$totalic = 0;
						$totalor = 0;
						$totalr = 0;
						$vrec = 0;
						//$cobrorc=array();
						$cobrorc = buscaing_cobrorecibo($vigusu);
						//echo "RC:".$cobrorc[0];
						$detalles = [];
						$iter = 'saludo1';
						$iter2 = 'saludo2';
						$sqlr = "SELECT tesosinreciboscaja.id_recibos, tesosinreciboscaja.fecha, tesosinreciboscaja.id_recaudo,tesosinreciboscaja_det.ingreso,tesosinreciboscaja_det.valor, tesosinreciboscaja.id_recaudo, tesosinrecaudos.concepto FROM tesosinreciboscaja, tesosinreciboscaja_det, tesosinrecaudos WHERE tesosinrecaudos.id_recaudo=tesosinreciboscaja.id_recaudo AND  tesosinreciboscaja.id_recibos=tesosinreciboscaja_det.id_recibos AND tesosinreciboscaja.estado='S' AND tesosinreciboscaja.fecha = '" . $fechab . "' ORDER BY tesosinreciboscaja.id_recibos";
						//echo "<div><div>sqlr:".$sqlr."</div></div>";
						$resp = mysqli_query($linkbd, $sqlr);
						$ntr = ($resp ? mysqli_num_rows($resp) : 0);
						$ti = "INGRESOS PROPIOS";
						while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
							echo "<tr ><td class='$iter'>$row[0]</td><td class='$iter'>$row[1]</td><td class='$iter'>$row[2]</td><td class='$iter'>$row[6]</td><td class='$iter'>" . number_format((float) ($row[4] ?? 0), 2) . "</td><td class='$iter'>" . $ti . "</td><td class='$iter'>" . $row[5] . "</td></tr>";
							$detalles[$cd][0] = strtoupper($row[3]);
							$detalles[$cd][2] = $row[4];
							$detalles[$cd][1] = buscaingreso($row[3]);
							$vrec += $row[4];

							if ('banco' == $row[5]) {
								$totalor += $row[4];
								$cuentabanor += $row[4];
								$cuentaban += $row[4];
							}
							if ('caja' == $row[5]) {
								$totalor += $row[4];
								$cuentaefeor += $row[4];
								$cuentaefe += $row[4];
							}
							$cd += 1;
						}
						$totalr += $vrec;
						$vrec = 0;
						//echo $totalr;
						$sqlr = "select tesoabono.id_abono, tesoabono.fecha, tesoabono.idacuerdo,tesoabono.valortotal,tesoabono.valortotal, tesoabono.concepto from tesoabono where tesoabono.fecha = '" . $fechab . "' order by tesoabono.id_abono";
						$resp = mysqli_query($linkbd, $sqlr);
						$ntr = ($resp ? mysqli_num_rows($resp) : 0);
						$ti = "ABONOS";
						while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
							$caja = "caja";
							echo "<tr ><td class='$iter'>$row[0]</td><td class='$iter'>$row[1]</td><td class='$iter'>$row[2]</td><td class='$iter'>$row[5]</td><td class='$iter'>" . number_format((float) ($row[4] ?? 0), 2) . "</td><td class='$iter'>" . $ti . "</td><td class='$iter'>Banco</td></tr>";
							$detalles[$cd][0] = strtoupper($row[3]);
							$detalles[$cd][2] = $row[4];
							$detalles[$cd][1] = buscaingreso($row[3]);
							$vrec += $row[4];

							/*if('banco'==$banco)
								{
									$totalor+=$row[4];
									$cuentabanor+=$row[4];
									$cuentaban+=$row[4];
								}*/
							if ('caja' == $caja) {
								$totalor += $row[4];
								$cuentaefeor += $row[4];
								$cuentaefe += $row[4];
							}
							$cd += 1;
						}
						$totalr += $vrec;
						$ti = "";
						$sqlr = "select MAX(id_recibos), MIN(id_recibos)from tesoreciboscaja where tesoreciboscaja.estado<>'' " . $crit1 . $crit2 . " order by tesoreciboscaja.id_recibos";
						//echo $sqlr;
						$resp = mysqli_query($linkbd, $sqlr);
						$row2 = ($resp ? mysqli_fetch_row($resp) : null);
						$_POST['inicial'] = $row2[0];
						$_POST['inicial2'] = $row2[1];
						$sqlr = "select *from tesoreciboscaja where tesoreciboscaja.estado='S' " . $crit1 . $crit2 . " order by tesoreciboscaja.id_recibos";
						// echo "<div><div>sqlr:".$sqlr."</div></div>";
						$resp = mysqli_query($linkbd, $sqlr);
						$ntr = ($resp ? mysqli_num_rows($resp) : 0);
						$con = 1;


						$tipos = ['Predial', 'Industria y Comercio', 'Otros Recaudos'];

						//echo "<br>".$sqlr;
						//$cd=0;
						while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
							$ti = "";
							//**********discriminando los recibos
							if ('3' == $row[10]) {
								$sqlr2 = "Select *from tesoreciboscaja_det where tesoreciboscaja_det.id_recibos=$row[0]  ";
								$ti = 'Otros Recaudos';
								// echo "<br>".$sqlr2;
								//echo "   ".$row[0];
								$res = mysqli_query($linkbd, $sqlr2);
								while ($row2 = ($res ? mysqli_fetch_row($res) : null)) {
									echo "<tr ><td class='$iter'>$row[0]</td><td class='$iter'>$row[2]</td><td class='$iter'>$row[4]</td><td class='$iter'>" . buscaingreso($row2[2]) . "</td><td class='$iter'>" . number_format((float) ($row2[3] ?? 0), 2) . "</td><td class='$iter'>" . $ti . "</td><td class='$iter'>" . $row[5] . "</td></tr>";
									$detalles[$cd][0] = strtoupper($row2[2]);
									$detalles[$cd][2] = $row2[3];
									$detalles[$cd][1] = buscaingreso($row2[2]);
									$cd += 1;
								}
							}
							if ('2' == $row[10]) {
								$ti = 'Industria y Comercio';
								$ingrc = buscaingreso_recaudo($row[0], $cobrorc[0]);
								if ($ingrc[0] == $cobrorc[0] &&  $ingrc[1] > 0) {
									$detalles[$cd][0] = strtoupper($ingrc[0]);
									$detalles[$cd][2] = $ingrc[1];
									$detalles[$cd][1] = buscaingreso($ingrc[0]);
									echo "<tr ><td class='$iter'>$row[0]</td><td class='$iter'>$row[2]</td><td class='$iter'>$row[4]</td><td class='$iter'>" . buscaingreso($ingrc[0]) . "</td><td class='$iter'>" . number_format((float) ($ingrc[1] ?? 0), 2) . "</td><td class='$iter'>" . $ti . "</td><td class='$iter'>" . $row[5] . "</td></tr>";
									$cd += 1;
								}
								$sqlr2 = "Select *from tesoingresos_det,tesoindustria_det  where '02'=tesoingresos_det.codigo and tesoindustria_det.id_industria=$row[4] and tesoingresos_det.vigencia=$vigusu";
								$res = mysqli_query($linkbd, $sqlr2);
								while ($row2 = ($res ? mysqli_fetch_row($res) : null)) {
									if ($row2[2] == '04') {
										$nvdesc = $row2[10] - $row2[13] + $row2[14] + $row2[15];
										$detalles[$cd][0] = '02-04';
										$detalles[$cd][2] = $nvdesc;
										$detalles[$cd][1] = "INDUSTRIA Y COMERCIO";
										$cd += 1;
										echo "<tr ><td class='$iter'>$row[0]</td><td class='$iter'>$row[2]</td><td class='$iter'>$row[4]</td><td class='$iter'>INDUSTRIA Y COMERCIO $row2[8]</td><td class='$iter'>" . number_format((float) ($nvdesc ?? 0), 2) . "</td><td class='$iter'>" . $ti . "</td><td class='$iter'>" . $row[5] . "</td></tr>";
									}
									if ($row2[2] == '05') {
										$nvdesc = $row2[11];
										$detalles[$cd][0] = '02-05';
										$detalles[$cd][2] = $nvdesc;
										$detalles[$cd][1] = "AVISOS Y TABLEROS";
										$cd += 1;
										echo "<tr ><td class='$iter'>$row[0]</td><td class='$iter'>$row[2]</td><td class='$iter'>$row[4]</td><td class='$iter'>AVISOS Y TABLEROS $row2[8]</td><td class='$iter'>" . number_format((float) ($nvdesc ?? 0), 2) . "</td><td class='$iter'>" . $ti . "</td><td class='$iter'>" . $row[5] . "</td></tr>";
									}
									if ($row2[2] == '06') {
										$nvdesc = $row2[12];
										$detalles[$cd][0] = '02-06';
										$detalles[$cd][2] = $nvdesc;
										$detalles[$cd][1] = "SOBRETASA BOMBERIL - ICA";
										$cd += 1;
										echo "<tr ><td class='$iter'>$row[0]</td><td class='$iter'>$row[2]</td><td class='$iter'>$row[4]</td><td class='$iter'>SOBRETASA BOMBERIL - ICA $row2[8]</td><td class='$iter'>" . number_format((float) ($nvdesc ?? 0), 2) . "</td><td class='$iter'>" . $ti . "</td><td class='$iter'>" . $row[5] . "</td></tr>";
									}
								}
							}
							if ('1' == $row[10]) {
								$ti = 'Predial';
								$ingrc = buscaingreso_recaudo($row[0], $cobrorc[0]);
								if ($ingrc[0] == $cobrorc[0] &&  $ingrc[1] > 0) {
									$detalles[$cd][0] = strtoupper($ingrc[0]);
									$detalles[$cd][2] = $ingrc[1];
									$detalles[$cd][1] = buscaingreso($ingrc[0]);
									//echo "ing pr:".$ingrc[0];
									echo "<tr ><td class='$iter'>$row[0]</td><td class='$iter'>$row[2]</td><td class='$iter'>$row[4]</td><td class='$iter'>" . buscaingreso($ingrc[0]) . "</td><td class='$iter'>" . number_format((float) ($ingrc[1] ?? 0), 2) . "</td><td class='$iter'>" . $ti . "</td><td class='$iter'>" . $row[5] . "</td></tr>";
									$cd += 1;
								}

								$sqlr2 = "Select *from tesoingresos_det,tesoliquidapredial_det  where 'P01'=tesoingresos_det.concepto and tesoliquidapredial_det.idpredial=$row[4] and tesoingresos_det.vigencia=$vigusu";
								// echo "<br>".$sqlr2;
								$res = mysqli_query($linkbd, $sqlr2);
								while ($row2 = ($res ? mysqli_fetch_row($res) : null)) {
									$sq = "SELECT *FROM tesoabono WHERE cierre='$row[4]'";
									$rst = mysqli_query($linkbd, $sq);
									$num = ($rst ? mysqli_num_rows($rst) : 0);
									if ($num == '0') {
										$vdesc = $row2[19];
										$pdesc = $vdesc / ($row2[13] + $row2[15]);
										$nvdesc = $row2[13] - ($row2[13] * $pdesc);
										echo "<tr ><td class='$iter'>$row[0]</td><td class='$iter'>$row[2]</td><td class='$iter'>$row[4]</td><td class='$iter'>IMPUESTO PREDIAL $row2[9]</td><td class='$iter'>" . number_format((float) ($nvdesc ?? 0), 2) . "</td><td class='$iter'>" . $ti . "</td><td class='$iter'>" . $row[5] . "</td></tr>";
										$detalles[$cd][0] = '01-01';
										$detalles[$cd][2] = $nvdesc;
										$detalles[$cd][1] = "IMPUESTO PREDIAL";
										$cd += 1;
										$nvdesc = $row2[15] - ($row2[15] * $pdesc);
										//$detalles[$row2[2]]=number_format($row2[7],2);
										echo "<tr ><td class='$iter'>$row[0]</td><td class='$iter'>$row[2]</td><td class='$iter'>$row[4]</td><td class='$iter'>SOBRETASA BOMBERIL $row2[9]</td><td class='$iter'>" . number_format((float) ($nvdesc ?? 0), 2) . "</td><td class='$iter'>" . $ti . "</td><td class='$iter'>" . $row[5] . "</td></tr>";
										$detalles[$cd][0] = '01-02';
										$detalles[$cd][2] = $nvdesc;
										$detalles[$cd][1] = "SOBRETASA BOMBERIL ";
										$cd += 1;

										echo "<tr ><td class='$iter'>$row[0]</td><td class='$iter'>$row[2]</td><td class='$iter'>$row[4]</td><td class='$iter'>SOBRETASA AMBIENTAL $row2[9]</td><td class='$iter'>" . number_format((float) ($row2[17] ?? 0), 2) . "</td><td class='$iter'>" . $ti . "</td><td class='$iter'>" . $row[5] . "</td></tr>";
										$detalles[$cd][0] = '01-03';
										$detalles[$cd][2] = $row2[17];
										$detalles[$cd][1] = "SOBRETASA AMBIENTAL";
										//	echo "<br>Conc ".$detalles[$cd][1]." - vlr".$row2[17]." cod:".$detalles[$cd][0];
										$cd += 1;

										echo "<tr ><td class='$iter'>$row[0]</td><td class='$iter'>$row[2]</td><td class='$iter'>$row[4]</td><td class='$iter'>INTERESES PREDIAL $row2[9]</td><td class='$iter'>" . number_format(ceil($row2[14]), 2) . "</td><td class='$iter'>" . $ti . "</td><td class='$iter'>" . $row[5] . "</td></tr>";
										$detalles[$cd][0] = '01-PO2';
										$detalles[$cd][2] = ceil($row2[14]);
										$detalles[$cd][1] = "INTERESES PREDIAL";
										$cd += 1;

										echo "<tr ><td class='$iter'>$row[0]</td><td class='$iter'>$row[2]</td><td class='$iter'>$row[4]</td><td class='$iter'>INTERESES SOBRETASA BOMBERIL $row2[9]</td><td class='$iter'>" . number_format(ceil($row2[16]), 2) . "</td><td class='$iter'>" . $ti . "</td><td class='$iter'>" . $row[5] . "</td></tr>";
										$detalles[$cd][0] = '01-PO4';
										$detalles[$cd][2] = ceil($row2[16]);
										$detalles[$cd][1] = "INTERESES SOBRETASA BOMBERIL ";
										$cd += 1;

										echo "<tr ><td class='$iter'>$row[0]</td><td class='$iter'>$row[2]</td><td class='$iter'>$row[4]</td><td class='$iter'>INTERESES SOBRETASA AMBIENTAL $row2[10]</td><td class='$iter'>" . number_format(ceil($row2[18]), 2) . "</td><td class='$iter'>" . $ti . "</td><td class='$iter'>" . $row[5] . "</td></tr>";
										$detalles[$cd][0] = '01-PO7';
										$detalles[$cd][2] = ceil($row2[18]);
										$detalles[$cd][1] = "INTERESES SOBRETASA AMBIENTAL";
										$cd += 1;
									}
								}
							}
							if ('banco' == $row[5]) {
								$cuentaban += $row[8];
								if ('1' == $row[10]) {
									$totalp += $row[8];
									$cuentabanp += $row[8];
								}
								if ('2' == $row[10]) {
									$totalic += $row[8];
									$cuentabanic += $row[8];
								}
								if ('3' == $row[10]) {
									$totalor += $row[8];
									$cuentabanor += $row[8];
								}
							}
							if ('caja' == $row[5]) {
								$cuentaefe += $row[8];
								if ('1' == $row[10]) {
									$totalp += $row[8];
									$cuentaefep += $row[8];
								}
								if ('2' == $row[10]) {
									$totalic += $row[8];
									$cuentaefeic += $row[8];
								}
								if ('3' == $row[10]) {
									$totalor += $row[8];
									$cuentaefeor += $row[8];
								}
							}

							$totalr += $row[8];
							//echo "<br>Tr: ".$totalr."  ".$row[8];
							$con += 1;
							$aux = $iter;
							$iter = $iter2;
							$iter2 = $aux;
						}
						$_POST['totalresumen'] = number_format((float) ($totalr ?? 0), 2);
						$_POST['totalresumen2'] = $totalr;
						$_POST['totalban2'] = $cuentaban;
						$_POST['totalban'] = number_format((float) ($cuentaban ?? 0), 2);
						$_POST['totalefec2'] = $cuentaefe;
						$_POST['totalefec'] = number_format((float) ($cuentaefe ?? 0), 2);
						$_POST['totalpredial2'] = $totalp;
						$_POST['totalpredial'] = number_format((float) ($totalp ?? 0), 2);
						$_POST['totalpredialefe2'] = $cuentaefep;
						$_POST['totalpredialefe'] = number_format((float) ($cuentaefep ?? 0), 2);
						$_POST['totalpredialban2'] = $cuentabanp;
						$_POST['totalpredialban'] = number_format((float) ($cuentabanp ?? 0), 2);
						$_POST['totalindustria2'] = $totalic;
						$_POST['totalindustria'] = number_format((float) ($totalic ?? 0), 2);
						$_POST['totalindustriaefe2'] = $cuentaefeic;
						$_POST['totalindustriaefe'] = number_format((float) ($cuentaefeic ?? 0), 2);
						$_POST['totalindustriaban2'] = $cuentaefeic;
						$_POST['totalindustriaban'] = number_format((float) ($cuentaefeic ?? 0), 2);

						$_POST['totalotros2'] = $totalor;
						$_POST['totalotros'] = number_format((float) ($totalor ?? 0), 2);
						$_POST['totalotrosefe2'] = $cuentaefeor;
						$_POST['totalotrosefe'] = number_format((float) ($cuentaefeor ?? 0), 2);
						$_POST['totalotrosban2'] = $cuentabanor;
						$_POST['totalotrosban'] = number_format((float) ($cuentabanor ?? 0), 2);
					}
					?>
				</table>
			</div>
			<?php
			echo "<table class='inicio'><tr><td colspan='6' class='titulos'>Resumen:</td></tr>";
			echo "<tr><td class='saludo1'>Total Recaudado:</td><td><input type='hidden' name='totalresumen2' value='$_POST[totalresumen2]' ><input type='text' name='totalresumen' value='$_POST[totalresumen]' ></td><td class='saludo1'>Total Efectivo:</td><td><input type='hidden' name='totalefec2' value='$_POST[totalefec2]' ><input type='text' name='totalefec' value='$_POST[totalefec]' ></td> <td class='saludo1'>Total Consignaciones:</td><td><input type='hidden' name='totalban2' value='$_POST[totalban2]' ><input type='text' name='totalban' value='$_POST[totalban]' ></td></tr>";
			echo "<tr><td class='saludo1'>Total Predial:</td><td><input type='hidden' name='totalpredial2' value='$_POST[totalpredial2]' ><input type='text' name='totalpredial' value='$_POST[totalpredial]' ></td><td class='saludo1'>Total Industria y Comercio:</td><td><input type='hidden' name='totalindustria2' value='$_POST[totalindustria2]' ><input type='text' name='totalindustria' value='$_POST[totalindustria]' ></td><td class='saludo1'>Total Otros:</td><td><input type='hidden' name='totalotros2' value='$_POST[totalotros2]' ><input type='text' name='totalotros' value='$_POST[totalotros]' ></td></tr>";

			echo "</table>";

			$cv = count(is_array($detalles ?? null) ? $detalles : []);
			$acumula = [];
			$nombresi = [];
			$calculando = [];
			for ($y = 0; $y < $cv; $y++) {
				$compara = $detalles[$y][0];
				if (!esta_en_array($acumula, $compara)) {
					$acumula[] = $detalles[$y][0];
					$nombresi[] = $detalles[$y][1];
					$calculando[] = $detalles[$y][2];
					//$acumula[current($acumula)];
				} else {
					$posicion = pos_en_array($acumula, $compara);
					//$acumula[$posicion]=$detalles[$y][0];
					$calculando[$posicion] += $detalles[$y][2];
				}
			}
			?>
			<table class="inicio">
				<tr>
					<td class="titulos">Cod</td>
					<td class="titulos">Ingreso</td>
					<td class="titulos">valor</td>
				</tr>
				<?php
				$cv = count(is_array($acumula ?? null) ? $acumula : []);
				$suming = 0;
				for ($y = 0; $y < $cv; $y++) {
					echo "<tr><td class='saludo1'><input name='codigos[]' type='hidden' value='$acumula[$y]'>$acumula[$y]</td><td class='saludo1'><input name='inombres[]' type='hidden' value='$nombresi[$y]'>$nombresi[$y]</td><td class='saludo1' align='right' ><input type='hidden' name='valoresi[]' value='" . round($calculando[$y], 2) . "'>" . number_format((float) ($calculando[$y] ?? 0), 2, ",", ".") . "</td></tr>";
					$suming += $calculando[$y];
				}
				echo "<tr><td></td><td class='saludo1' >TOTAL:</td><td class='saludo1' align='right' >" . number_format((float) ($suming ?? 0), 2, ".", ",") . "<input name='itotales' type='hidden' value='$suming'></td></tr>";
				?>
			</table>
			<?php
			if ($_POST['oculto'] == '2') {
				//ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST[fecha],$fecha);
				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
				$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
				//ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST[fechac],$fecha);
				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechac'], $fecha);
				$fechac = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
				$sqlr = "insert into tesocierrecaja (fecha, fechacierre, vigencia, billetes, monedas, cheques,	consignaciones,	totalconteo, totrecaudo, totefectivo, totbancos,	totpredial, totpredialefe, totpredialban, totindustria,	totindustriaefe, totindustriaban, tototros, tototrosefe, tototrosban, estado) values ('$fechaf', '$fechac','$_POST[vigencia]', $_POST[billetes],  $_POST[monedas], $_POST[cheques], $_POST[consignaciones],$_POST[totconteo], $_POST[totalresumen2], $_POST[totalefec2], $_POST[totalban2], $_POST[totalpredial2], 0, 0, $_POST[totalindustria2],0,0, $_POST[totalotros2], 0,0,'S')";
				if (!mysqli_query($linkbd, $sqlr)) {

					echo "
							<script>
								despliegamodalm('visible','2','No Se ha podido Realizar el Cierre de Caja');
								document.getElementById('valfocus').value='2';
							</script>";
				} else {
					echo "<script>despliegamodalm('visible','1','Se ha Realizado el Cierre de Caja del Dia');</script>";
					for ($x = 0; $x < count((array) $_POST['codigos']); $x++) {
						$sqlr2 = "insert	into tesocierrecajadetalle (fecha,ingreso,nombreingreso,valor) values ('$fechac','" . $_POST['codigos'][$x] . "','" . $_POST['inombres'][$x] . "','" . $_POST['valoresi'][$x] . "')";
						mysqli_query($linkbd, $sqlr2);
					}
				}
			}
			?>
			<input type="hidden" value="<?php echo $_POST['inicial2'] ?>" name="inicial2"><input type="hidden" value="<?php echo $_POST['inicial'] ?>" name="inicial">
			<script type="text/javascript">
				$('#billetes, #monedas,#consignaciones,#cheques').alphanum({
					allowSpace: false,
					allowLatin: false
				});
			</script>
		</form>
		</td>
	</tr>
	</table>
	</div>
	</div>
</body>

</html>
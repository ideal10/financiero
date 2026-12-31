<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
//V 1001 20/12/16 Modificado implementacion de Reversion
?>
<?php //V 1000 12/12/16 
?>
<?php

require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 - Presupuesto</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
	<script>
		function direccionaDocumento(row) {
			var cell = row.getElementsByTagName("td")[1];
			var id = cell.innerHTML;
			var vigencia = "<?php echo vigencia_usuarios($_SESSION['cedulausu']); ?>";
			window.open("presu-cdpver.php?is=" + id + "&vig=" + vigencia);
		}

		function direccionaDocumentoRP(row) {
			var cell = row.getElementsByTagName("td")[1];
			var id = cell.innerHTML;
			var vigencia = "<?php echo vigencia_usuarios($_SESSION['cedulausu']); ?>";
			window.open("presu-rpver.php?is=" + id + "&vig=" + vigencia);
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

		function funcionmensaje() {}

		function pdf() {
			document.form2.action = "pdfauxiliargaspresgastos.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function buscacta(e) {
			if (document.form2.cuenta.value != "") {
				document.form2.bc.value = 2;
				document.form2.submit();
			}
		}

		function excell() {
			document.form2.action = "presu-auxiliarcuenta2excelgastos.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function validar() {
			document.getElementById('oculto').value = '2';
			document.form2.submit();
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'presu']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'presu']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="document.form2.submit();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onClick="document.form2.submit()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('presu-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="excell()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='presu-ejecucionpresupuestal.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
	<form name="form2" method="post" action="presu-auxiliarcuentagastos.php">
		<?php
		$linkbd = conectar_v7();
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
		$_POST['vigencia'] = $vigusu;
		if (isset($_GET['cod'])) {
			if (!empty($_GET['cod'])) {
				$_POST['cuenta'] = $_GET['cod'];
				$_POST['ncuenta'] = buscacuentapres($_POST['cuenta'], 2);
				$_POST['fecha'] = $_GET['fechai'];
				$_POST['fecha2'] = $_GET['fechaf'];
			}
		}
		if ($_POST['bc'] != '') {
			$nresul = buscacuentapres($_POST['cuenta'], 2);
			if ($nresul != '') {
				$_POST['ncuenta'] = $nresul;
				$sqlr = "select vigencia, vigenciaf from pptocuentaspptoinicial where cuenta='$_POST[cuenta]' and (vigencia=" . $vigusu . " or vigenciaf='$vigusu')";
				$res = mysqli_query($linkbd, $sqlr);
				$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
				$_POST['valor'] = $row[0];
				$_POST['valor2'] = $row[1];
			} else {
				$_POST['ncuenta'] = "";
			}
		}
		?>
		<table align="center" class="inicio">
			<tr>
				<td class="titulos" colspan="8">.: Auxilar por Cuenta de Gastos</td>
				<td width="" class="cerrar"><a href="presu-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1">Cuenta: </td>
				<td valign="middle"><input type="text" id="cuenta" name="cuenta" size="12" onKeyPress="javascript:return solonumeros(event)"
						onKeyUp="return tabular(event,this)" onBlur="buscacta(event)" value="<?php echo $_POST['cuenta'] ?>" onClick="document.getElementById('cuenta').focus();document.getElementById('cuenta').select();"><input type="hidden" value="0" name="bc"><a href="#" onClick="mypop=window.open('cuentasppto-ventana.php?ti=2','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=700px,height=500px');mypop.focus();"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a> </td>
				<td width="367"><input name="ncuenta" type="text" value="<?php echo $_POST['ncuenta'] ?>" size="60" readonly> <input name="oculto" type="hidden" value="1"> <input name="valor" type="hidden" value="<?php echo $_POST['valor'] ?>" readonly><input name="valor2" type="hidden" value="<?php echo $_POST['valor2'] ?>" readonly>
				</td>
				<td class="saludo1">Fecha Inicial:</td>
				<td><input name="fecha" type="text" id="fc_1198971545" title="DD/MM/YYYY" size="10" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return 	tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10"> <a href="#" onClick="displayCalendarFor('fc_1198971545');"><img src="imagenes/calendario04.png" style="width:20px" align="absmiddle" border="0"></a>
				</td>
				<td class="saludo1">Fecha Final: </td>
				<td><input name="fecha2" type="text" id="fc_1198971546" title="DD/MM/YYYY" size="10" value="<?php echo $_POST['fecha2']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10"> <a href="#" onClick="displayCalendarFor('fc_1198971546');"><img src="imagenes/calendario04.png" align="absmiddle" border="0" style="width:20px"></a> <input type="button" name="generar" value="Generar" onClick="validar()"> <input type="hidden" value="1" name="oculto" id="oculto">
				</td>
			</tr>
		</table>
		<?php
		if ($_POST['oculto'] == 2) {
			preg_match("([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST['fecha'], $fecha1);
			$fechaf = $fecha1[3] . "-" . $fecha1[2] . "-" . $fecha1[1];
			preg_match("([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST['fecha2'], $fecha2);
			$fechaf2 = $fecha2[3] . "-" . $fecha2[2] . "-" . $fecha2[1];
			$sql = "SELECT cuenta, regalias FROM pptocuentas WHERE cuenta='$_POST[cuenta]'";
			$result = mysqli_query($linkbd, $sql);
			if (($result instanceof \mysqli_result ? mysqli_num_rows($result) : null) != 0) {
				$rwp = $result instanceof \mysqli_result ? mysqli_fetch_array($result) : null;
				if ($rwp[1] != 'S') {
					if ($fecha1[3] == $fecha2[3]) {
						$correcto = 1;
						$sqlv = "SELECT vigencia, vigenciaf FROM pptocuentas WHERE vigencia='$fecha1[3]' AND regalias='S'";
						$resv = mysqli_query($linkbd, $sqlv);
						if (($resv instanceof \mysqli_result ? mysqli_num_rows($resv) : null) != 0) {
							$todos = 1;
						} else {
							$todos = 0;
						}
					} else {
						$correcto = 0;
						echo "<script>despliegamodalm('visible','1','Esta Cuenta SOLO Aplica para Una Vigencia');</script>";
					}
				} elseif ($rwp[1] == 'S') {
					if ($fecha1[3] == $fecha2[3]) {
						$correcto = 1;
						$sqlv = "SELECT vigencia, vigenciaf FROM pptocuentas WHERE vigencia='$fecha1[3]' AND regalias='S'";
						$resv = mysqli_query($linkbd, $sqlv);
						if (($resv instanceof \mysqli_result ? mysqli_num_rows($resv) : null) != 0) {
							$todos = 1;
						} else {
							$todos = 0;
						}
					} else {
						$numvig = $fecha2[3] - $fecha1[3];
						if (($numvig > 0) && ($numvig < 3)) {
							$vigenciarg = $fecha1[3] . ' - ' . $fecha2[3];
							$sqlv2 = "SELECT * FROM pptocuentas WHERE vigenciarg='$vigenciarg'";
							$resv2 = mysqli_query($linkbd, $sqlv2);
							if (($resv2 instanceof \mysqli_result ? mysqli_num_rows($resv2) : null) != 0) {
								$correcto = 1;
								if ($numvig > 0) {
									$todos = 1;
								} else {
									$sqlv = "SELECT vigencia, vigenciaf FROM pptocuentas WHERE vigencia='$fecha1[3]' AND regalias='S'";
									$resv = mysqli_query($linkbd, $sqlv);
									if (($resv instanceof \mysqli_result ? mysqli_num_rows($resv) : null) != 0) {
										$todos = 1;
									} else {
										$todos = 0;
									}
								}
							} else {
								$correcto = 0;
								echo "<script>despliegamodalm('visible','1','Su Busqueda NO corresponde a una Vigencia del SGR');</script>";
							}
						} else {
							$correcto = 0;
							echo "<script>despliegamodalm('visible','1','La Vigencia para SGR se puede Consultar Maximo por 2 Años');</script>";
						}
					}
				}
			} else {
				echo "<script>despliegamodalm('visible','1','Cuenta Incorrecta');</script>";
			}
		}
		//fin validacion
		//**** busca cuenta
		if ($_POST['bc'] != '') {
			$nresul = buscacuentapres($_POST['cuenta'], 2);
			if ($nresul != '') {
				$_POST['ncuenta'] = $nresul;
				$sqlr = "select vigencia, vigenciaf from pptocuentas where cuenta='$_POST[cuenta]' and (vigencia=" . $vigusu . " or vigenciaf='$vigusu')";
				$res = mysqli_query($linkbd, $sqlr);
				$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
				//echo $sqlr;
				$_POST['valor'] = $row[0];
				$_POST['valor2'] = $row[1];
		?>
				<script>
					document.form2.fecha.focus();
					document.form2.fecha.select();
				</script>
			<?php
			} else {
				$_POST['ncuenta'] = "";
			?>
				<script>
					despliegamodalm('visible', '1', 'Cuenta Incorrecta');
				</script>
		<?php
			}
		}
		?>
		<?php
		//**** para sacar la consulta del balance se necesitan estos datos ********
		//**** nivel, mes inicial, mes final, cuenta inicial, cuenta final, cc inicial, cc final  
		$oculto = $_POST['oculto'];
		if ($correcto == 1) {

			$numCuenta = "";
			$vigencia = "";
			$presuDefinitivo = 0.0;
			if (isset($_POST['cuenta']))
				$numCuenta = $_POST['cuenta'];
			if (isset($_POST['valor']))
				$vigencia = $_POST['valor'];
			$iter = 'zebra1';
			$iter1 = 'zebra2';
			echo "<div class='subpanta' style='width:100%; margin-top:0px; overflow-x:hidden;overflow-y:scroll' id='divdet'>
			<table class='inicio' align='center'>
						<tr><td colspan='8' class='titulos'>Auxiliar por Cuenta</td></tr>
				<tr class='titulos' style='text-align:center;'>
								<td class='titulos2' id='col1'>TIPO COMPROBANTE</td>
								<td class='titulos2' id='col2'>No Comp</td>
								<td style=' width:6%; ' class='titulos2' id='col3'>FECHA</td>
								<td class='titulos2' id='col4'>DETALLE</td>
								<td class='titulos2' id='col5'>TIPO MOV</td>
								<td class='titulos2' id='col6'>ENTRADAS</td>
								<td class='titulos2' id='col7'>SALIDAS</td>
								<td class='titulos2' id='col8'>SALDO</td>
							</tr></table>
						</div>";
			echo "<div class='subpantallac5' style='height:55%; width:99.6%; margin-top:0px; overflow-x:hidden' id='divdet'>
				<table class='inicio' align='center' id='valores' ><tbody>";
			$queryPresupuesto = "SELECT valor,vigencia FROM pptocuentaspptoinicial WHERE cuenta='$numCuenta' AND vigencia=$vigencia";
			$result = mysqli_query($linkbd, $queryPresupuesto);
			echo "<tr class='$iter'>";
			echo "<td id='1'>Apropiacion Inicial</td>";
			while ($row = $result instanceof \mysqli_result ? mysqli_fetch_array($result) : null) {
				echo "<td id='2'>$row[1]</td>";
				echo "<td id='3'>$row[1]-01-01</td>";
				echo "<td id='4'>PPTO INICIAL</td>";
				echo "<td id='5'>201</td>";
				echo "<td id='6' style='text-align:right'>$" . number_format((float) ($row[0] ?? 0), 2, ',', '.') . "</td>";
				$presuDefinitivo += $row[0];
				$arregloFinal[] = @[
					"tipocompro" => "Apropiacion Inicial",
					"numcompro" => "$row[1]",
					"fecha" =>  "$row[1]-01-01",
					"detalle" => "PTO INICIAL",
					"tipomov" => "201",
					"entrada" => "$row[0]",
					"salida" => "",
					"saldo" =>  ""
				];
			}
			$querySalidaPresuDefi = "SELECT C.consvigencia,C.fecha,C.objeto,C.tipo_mov,SUM(D.valor),(SELECT SUM(RD.valor) FROM pptorp R,pptorp_detalle RD where R.idcdp=C.consvigencia AND R.vigencia=$vigencia AND R.tipo_mov='201' AND RD.cuenta='$numCuenta' AND RD.consvigencia=R.consvigencia AND RD.tipo_mov='201' AND RD.vigencia=$vigencia AND  NOT(R.estado='N') AND R.fecha BETWEEN '$fechaf' AND '$fechaf2'),(SELECT SUM(DN.valor) FROM pptocdp CN,pptocdp_detalle DN WHERE  DN.cuenta=D.cuenta AND DN.vigencia=D.vigencia AND (DN.tipo_mov='401' OR DN.tipo_mov='402') AND DN.consvigencia=D.consvigencia AND DN.consvigencia=CN.consvigencia AND (CN.tipo_mov='401' OR CN.tipo_mov='402') AND CN.vigencia=$vigencia AND NOT(DN.estado='N') AND DN.valor>0 ),(SELECT SUM(RDN.valor) FROM pptorp RN,pptorp_detalle RDN where RN.idcdp=C.consvigencia AND RN.vigencia=$vigencia AND (RN.tipo_mov='401' OR RN.tipo_mov='402') AND RDN.cuenta='$numCuenta' AND RDN.consvigencia=RN.consvigencia AND (RDN.tipo_mov='401' OR RDN.tipo_mov='402') AND RDN.vigencia=$vigencia AND  NOT(RN.estado='N') ) FROM pptocdp C, pptocdp_detalle D WHERE D.cuenta='$numCuenta' AND D.vigencia=$vigencia AND D.tipo_mov='201' AND D.consvigencia=C.consvigencia AND C.tipo_mov='201' AND C.vigencia=$vigencia AND NOT(D.estado='N') AND D.valor>0 AND C.fecha BETWEEN '$fechaf' AND '$fechaf2' GROUP BY C.consvigencia ORDER BY C.consvigencia";
			//echo $querySalidaPresuDefi;
			$valCDP = 0.0;
			$result = mysqli_query($linkbd, $querySalidaPresuDefi);
			if (($result instanceof \mysqli_result ? mysqli_num_rows($result) : null) == 0) {
				$arregloFinal[0]["salida"] = "0";
				$arregloFinal[0]["saldo"] = $presuDefinitivo;
				echo "<td id='7' style='text-align:right'>$" . number_format((float) '0', 2, ',', '.') . "</td>";
				echo "<td id='8' style='text-align:right'></td>";
			} else {
				$salida = 0;
				$reversiones = 0;
				while ($row = $result instanceof \mysqli_result ? mysqli_fetch_array($result) : null) {
					$salida += $row[4];
					$reversiones += $row[6];
				}
				$arregloFinal[0]["salida"] = "$salida";
				$arregloFinal[0]["saldo"] = $presuDefinitivo - ($salida - $reversiones);
				echo "<td id='7' style='text-align:right'>$" . number_format($salida - $reversiones, 2, ',', '.') . "</td>";
				echo "<td id='8' style='text-align:right'></td>";
				$valCDP = $salida - $reversiones;
			}
			echo "</tr>";




			$queryAdiciones = "SELECT SUM(pad.valor),pad.id_adicion,pa.fecha FROM pptoadiciones pad,pptoacuerdos pa WHERE pad.cuenta='$numCuenta' AND pad.vigencia=$vigencia AND pa.id_acuerdo=pad.id_acuerdo AND pad.id_acuerdo>0  GROUP BY pad.cuenta";
			$result = mysqli_query($linkbd, $queryAdiciones);
			$totentAdicion = 0.0;
			$totsalAdicion = 0.0;
			if (($result instanceof \mysqli_result ? mysqli_num_rows($result) : null) == 0) {

				//echo "<b>Dicho rubro no tiene adiciones</b>";
			} else {
				while ($row = $result instanceof \mysqli_result ? mysqli_fetch_array($result) : null) {
					echo "<tr class='zebra2'>";
					echo "<td>Adicion</td>";
					echo "<td>$row[1]</td>";
					echo "<td>$row[2]</td>";
					echo "<td>ADICION PPTAL</td>";
					echo "<td>201</td>";
					echo "<td style='text-align:right'>$" . number_format((float) ($row[0] ?? 0), 2, ',', '.') . "</td>";
					echo "<td style='text-align:right'>$" . number_format((float) '0', 2, ',', '.') . "</td>";
					echo "<td style='text-align:right'></td>";
					echo "</tr>";
					$presuDefinitivo += $row[0];
					$totentAdicion += $row[0];
					$totsalAdicion += 0.0;
					$arregloFinal[] = @[
						"tipocompro" => "Adicion",
						"numcompro" => "$row[1]",
						"fecha" =>  "$row[2]",
						"detalle" => "ADICION PPTAL",
						"tipomov" => "201",
						"entrada" => "$row[0]",
						"salida" => "0",
						"saldo" =>  ""
					];
				}
			}



			echo "<tr class='saludo1'>";
			echo "<td colspan='3'></td><td><b>Subtotal Adiciones</b></td><td></td><td style='text-align:right'>$" . number_format((float) ($totentAdicion ?? 0), 2, ',', '.') . "</td><td style='text-align:right'>$" . number_format((float) ($totsalAdicion ?? 0), 2, ',', '.') . "</td><td style='text-align:right'></td>";
			echo "</tr>";



			$queryReducciones = "SELECT SUM(pr.valor),pr.id_reduccion,pa.fecha FROM pptoreducciones pr,pptoacuerdos pa WHERE pr.cuenta='$numCuenta' AND pr.vigencia=$vigencia AND pr.id_acuerdo=pa.id_acuerdo AND pr.id_acuerdo>0 AND pa.fecha BETWEEN '$fechaf' AND '$fechaf2' GROUP BY pr.cuenta";

			$result = mysqli_query($linkbd, $queryReducciones);
			$totentReduccion = 0.0;
			$totsalReduccion = 0.0;
			if (($result instanceof \mysqli_result ? mysqli_num_rows($result) : null) == 0) {

				//echo "<b>Dicho rubro no tiene adiciones</b>";
			} else {
				while ($row = $result instanceof \mysqli_result ? mysqli_fetch_array($result) : null) {
					echo "<tr class='zebra2'>";
					echo "<td>Reduccion</td>";
					echo "<td>$row[1]</td>";
					echo "<td>$row[2]</td>";
					echo "<td>REDUCCION PPTAL</td>";
					echo "<td>201</td>";
					echo "<td style='text-align:right'>$" . number_format((float) '0', 2, ',', '.') . "</td>";
					echo "<td style='text-align:right'>$" . number_format((float) ($row[0] ?? 0), 2, ',', '.') . "</td>";
					echo "<td style='text-align:right'></td>";
					echo "</tr>";
					$presuDefinitivo -= $row[0];
					$totentReduccion += 0.0;
					$totsalReduccion += $row[0];
					$arregloFinal[] = @[
						"tipocompro" => "Reduccion",
						"numcompro" => "$row[1]",
						"fecha" =>  "$row[2]",
						"detalle" => "REDUCCION PPTAL",
						"tipomov" => "201",
						"entrada" => "0",
						"salida" => "$row[0]",
						"saldo" =>  ""
					];
				}
			}


			echo "<tr class='saludo1'>";
			echo "<td colspan='3'></td><td><b>Subtotal Reducciones</b></td><td></td><td style='text-align:right'>$" . number_format((float) ($totentReduccion ?? 0), 2, ',', '.') . "</td><td style='text-align:right'>$" . number_format((float) ($totsalReduccion ?? 0), 2, ',', '.') . "</td><td style='text-align:right'></td>";
			echo "</tr>";

			$queryTraslados = "SELECT pt.id_acuerdo,pt.tipo,SUM(pt.valor),pa.fecha FROM pptotraslados pt,pptoacuerdos pa WHERE pt.cuenta='$numCuenta' AND pt.vigencia=$vigencia AND pt.id_acuerdo>0 AND  pt.id_acuerdo=pa.id_acuerdo AND pa.fecha BETWEEN '$fechaf' AND '$fechaf2' GROUP BY pt.id_acuerdo,pt.tipo";
			$presuSalida = 0.0;
			$totentTraslado = 0.0;
			$totsalTraslado = 0.0;
			$result = mysqli_query($linkbd, $queryTraslados);
			if (($result instanceof \mysqli_result ? mysqli_num_rows($result) : null) == 0) {
				//echo "<b>Dicho rubro no tiene traslados</b>";
			} else {
				while ($row = $result instanceof \mysqli_result ? mysqli_fetch_array($result) : null) {
					echo "<tr class='zebra2'>";
					echo "<td>Traslado</td>";
					echo "<td>" . $row[0] . "</td>";
					echo "<td>$row[3]</td>";
					echo "<td>TRASLADO PPTAL</td>";
					echo "<td>201</td>";
					if ($row[1] == 'R') {
						$presuSalida += $row[2];
						$presuDefinitivo -= $row[2];
						$entrada = 0.0;
						$salida = $row[2];
						$saldo = 0 - $row[2];
						echo "<td style='text-align:right'>$" . number_format((float) '0', 2, ',', '.') . "</td>";
						echo "<td style='text-align:right'>$" . number_format((float) ($row[2] ?? 0), 2, ',', '.') . "</td>";
						echo "<td style='text-align:right'></td>";
						$totsalTraslado += $row[2];
					} else {
						$presuDefinitivo += $row[2];
						$entrada = $row[2];
						$salida = 0.0;
						$saldo = $row[2];
						echo "<td style='text-align:right'>$" . number_format((float) ($row[2] ?? 0), 2, ',', '.') . "</td>";
						echo "<td style='text-align:right'>$" . number_format((float) '0', 2, ',', '.') . "</td>";
						echo "<td style='text-align:right'></td>";
						$totentTraslado += $row[2];
					}
					$arregloFinal[] = @[
						"tipocompro" => "Traslado",
						"numcompro" => "$row[0]",
						"fecha" =>  "$row[3]",
						"detalle" => "TRASLADO PPTAL",
						"tipomov" => "201",
						"entrada" => "$entrada",
						"salida" => "$salida",
						"saldo" =>  ""
					];

					echo "</tr>";
				}
			}
			echo "<tr class='saludo1'>";
			echo "<td colspan='3'></td><td><b>Subtotal Traslados</b></td><td></td><td style='text-align:right'>$" . number_format((float) ($totentTraslado ?? 0), 2, ',', '.') . "</td><td style='text-align:right'>$" . number_format((float) ($totsalTraslado ?? 0), 2, ',', '.') . "</td><td style='text-align:right'></td>";
			echo "</tr>";


			$presuDefinitivoSalida = $valCDP;

			echo "<tr class='saludo1'>";
			echo "<td colspan='3'></td><td><b>PRESUPUESTO DEFINITIVO</b></td><td></td><td style='text-align:right'>$" . number_format((float) ($presuDefinitivo ?? 0), 2, ',', '.') . "</td><td style='text-align:right'>$" . number_format((float) ($presuDefinitivoSalida ?? 0), 2, ',', '.') . "</td><td style='text-align:right'>$" . number_format($presuDefinitivo - $presuDefinitivoSalida, 2, ',', '.') . "</td>";
			echo "</tr>";


			$totalCDPEnt = 0;
			$totalCDPSal = 0;
			$queryTraslados = "SELECT C.consvigencia,C.fecha,C.objeto,C.tipo_mov,SUM(D.valor),(SELECT SUM(RD.valor) FROM pptorp R,pptorp_detalle RD where R.idcdp=C.consvigencia AND (R.vigencia=$vigencia OR R.vigencia=$_POST[valor2]) AND R.tipo_mov='201' AND RD.cuenta='$numCuenta' AND RD.consvigencia=R.consvigencia AND RD.tipo_mov='201' AND (RD.vigencia=$vigencia OR RD.vigencia=$_POST[valor2]) AND  NOT(R.estado='N') AND R.fecha BETWEEN '$fechaf' AND '$fechaf2'),(SELECT SUM(DN.valor) FROM pptocdp CN,pptocdp_detalle DN WHERE  DN.cuenta=D.cuenta AND DN.vigencia=D.vigencia AND (DN.tipo_mov='401' OR DN.tipo_mov='402') AND DN.consvigencia=D.consvigencia AND DN.consvigencia=CN.consvigencia AND (CN.tipo_mov='401' OR CN.tipo_mov='402') AND (CN.vigencia=$vigencia OR CN.vigencia=$_POST[valor2]) AND NOT(DN.estado='N') AND DN.valor>0 ),(SELECT SUM(RDN.valor) FROM pptorp RN,pptorp_detalle RDN where RN.idcdp=C.consvigencia AND (RN.vigencia=$vigencia OR RN.vigencia=$_POST[valor2]) AND (RN.tipo_mov='401' OR RN.tipo_mov='402') AND RDN.cuenta='$numCuenta' AND RDN.consvigencia=RN.consvigencia AND (RDN.tipo_mov='401' OR RDN.tipo_mov='402') AND (RDN.vigencia=$vigencia OR RDN.vigencia=$_POST[valor2]) AND  NOT(RN.estado='N') ) FROM pptocdp C, pptocdp_detalle D WHERE C.vigencia=D.vigencia AND D.cuenta='$numCuenta' AND (D.vigencia=$vigencia OR D.vigencia=$_POST[valor2]) AND D.tipo_mov='201' AND D.consvigencia=C.consvigencia AND C.tipo_mov='201' AND (C.vigencia=$vigencia OR C.vigencia=$_POST[valor2]) AND NOT(D.estado='N') AND D.valor>0 AND C.fecha BETWEEN '$fechaf' AND '$fechaf2' GROUP BY C.consvigencia ORDER BY C.consvigencia";
			//echo $queryTraslados."<br>";
			$result = mysqli_query($linkbd, $queryTraslados);
			if (($result instanceof \mysqli_result ? mysqli_num_rows($result) : null) == 0) {

				//	echo "<b>Dicho rubro no CDPs</b>";
			} else {
				while ($row = $result instanceof \mysqli_result ? mysqli_fetch_array($result) : null) {
					$mov = $row[3];
					if ($row[6] > 0) {
						$mov .= "-401";
					}
					echo "<tr class='zebra1' ondblclick='direccionaDocumento(this)'>";
					echo "<td>CDP</td>";
					echo "<td>$row[0]</td>";
					echo "<td>$row[1]</td>";
					echo "<td>$row[2]</td>";
					echo "<td>$mov</td>";
					echo "<td style='text-align:right'>$" . number_format($row[4] - $row[6], 2, ',', '.') . "</td>";
					echo "<td style='text-align:right'>$" . number_format($row[5] - $row[7], 2, ',', '.') . "</td>";
					echo "<td style='text-align:right'>$" . number_format(($row[4] - $row[6]) - ($row[5] - $row[7]), 2, ',', '.') . "</td>";
					echo "</tr>";
					$arregloFinal[] = @[
						"tipocompro" => "CDP",
						"numcompro" => "$row[0]",
						"fecha" =>  "$row[1]",
						"detalle" => "$row[2]",
						"tipomov" => "$mov",
						"entrada" => $row[4] - $row[6],
						"salida" => $row[5] - $row[7],
						"saldo" => ($row[4] - $row[6]) - ($row[5] - $row[7])
					];

					$totalCDPEnt += ($row[4] - $row[6]);
					$totalCDPSal += ($row[5] - $row[7]);
				}
			}

			echo "<tr class='saludo1'>";
			echo "<td colspan='3'></td><td><b>Subtotal DISPONIBILIDADES</b></td><td></td><td style='text-align:right'>$" . number_format((float) ($totalCDPEnt ?? 0), 2, ',', '.') . "</td><td style='text-align:right'>$" . number_format((float) ($totalCDPSal ?? 0), 2, ',', '.') . "</td><td style='text-align:right'>$" . number_format($totalCDPEnt - $totalCDPSal, 2, ',', '.') . "</td>";
			echo "</tr>";



			$totalRPEnt = 0;
			$totalRPSal = 0;
			$arregloRP = [];
			$i = 0;
			$queryTraslados = "SELECT R.consvigencia,R.fecha,R.tipo_mov,SUM(RD.valor),(SELECT SUM(TD.valor) FROM tesoordenpago T,tesoordenpago_det TD WHERE T.id_rp=R.consvigencia AND (T.vigencia=$vigencia OR T.vigencia=$_POST[valor2]) AND T.tipo_mov='201' AND T.id_orden=TD.id_orden AND TD.tipo_mov='201' AND NOT(T.estado='N') AND TD.cuentap='$numCuenta' AND T.fecha BETWEEN '$fechaf' AND '$fechaf2'),(SELECT SUM(HNP.valor) FROM hum_nom_cdp_rp HNR,humnom_presupuestal HNP WHERE HNR.rp=R.consvigencia AND HNR.nomina=HNP.id_nom AND HNP.cuenta='$numCuenta' AND (HNR.vigencia=$vigencia OR HNR.vigencia=$_POST[valor2]) AND  NOT(HNR.estado='N' OR HNR.estado='R')),(SELECT SUM(RDN.valor) FROM pptorp RN,pptorp_detalle RDN where  (RN.vigencia=$vigencia OR RN.vigencia=$_POST[valor2]) AND (RN.tipo_mov='401' OR RN.tipo_mov='402') AND RDN.cuenta='$numCuenta' AND RDN.consvigencia=RN.consvigencia AND RN.consvigencia=R.consvigencia AND (RDN.tipo_mov='401' OR RDN.tipo_mov='402') AND (RDN.vigencia=$vigencia OR RDN.vigencia=$_POST[valor2])  AND NOT(RN.estado='N') AND RDN.valor>0 AND EXISTS(SELECT 1 FROM pptorp RAUX  WHERE RAUX.consvigencia=RN.consvigencia AND RAUX.tipo_mov='201' AND RAUX.fecha BETWEEN '$fechaf' AND '$fechaf2' )  ),(SELECT SUM(TDN.valor) FROM tesoordenpago TN,tesoordenpago_det TDN WHERE TN.id_rp=R.consvigencia AND (TN.vigencia=$vigencia OR TN.vigencia=$_POST[valor2]) AND TN.tipo_mov='401' AND TN.id_orden=TDN.id_orden AND TDN.tipo_mov='401' AND NOT(TN.estado='N') AND TDN.cuentap='$numCuenta' AND EXISTS(SELECT 1 FROM tesoordenpago TAUX  WHERE TAUX.id_orden=TN.id_orden AND TAUX.tipo_mov='201' AND TAUX.fecha BETWEEN '$fechaf' AND '$fechaf2' ) ),R.detalle FROM pptorp R,pptorp_detalle RD where R.vigencia=RD.vigencia AND  (R.vigencia=$vigencia OR R.vigencia=$_POST[valor2]) AND R.tipo_mov='201' AND RD.cuenta='$numCuenta' AND RD.consvigencia=R.consvigencia AND RD.tipo_mov='201' AND (RD.vigencia=$vigencia OR RD.vigencia=$_POST[valor2])  AND NOT(R.estado='N') AND RD.valor>0 AND R.fecha BETWEEN '$fechaf' AND '$fechaf2' GROUP BY R.consvigencia";
			//echo $queryTraslados;
			$result = mysqli_query($linkbd, $queryTraslados);
			if (($result instanceof \mysqli_result ? mysqli_num_rows($result) : null) == 0) {

				//echo "<b>Dicho rubro no tiene RPs</b>";
			} else {

				while ($row = $result instanceof \mysqli_result ? mysqli_fetch_array($result) : null) {
					$mov = $row[2];
					if ($row[6] > 0) {
						$mov .= "-401";
					}
					echo "<tr class='$iter' ondblclick='direccionaDocumentoRP(this)'>";
					echo "<td>Registro Presupuestal</td>";
					echo "<td>$row[0]</td>";
					echo "<td>$row[1]</td>";
					echo "<td>$row[8]</td>";
					echo "<td>$mov</td>";
					echo "<td style='text-align:right'>$" . number_format(($row[3] - $row[6]), 2, ',', '.') . "</td>";
					echo "<td style='text-align:right'>$" . number_format(($row[4] + $row[5] - $row[7]), 2, ',', '.') . "</td>";
					echo "<td style='text-align:right'>$" . number_format(($row[3] - $row[6]) - ($row[4] + $row[5] - $row[7]), 2, ',', '.') . "</td>";
					echo "</tr>";
					$arregloFinal[] = @[
						"tipocompro" => "Registro Presupuestal",
						"numcompro" => "$row[0]",
						"fecha" =>  "$row[1]",
						"detalle" => "$row[8]",
						"tipomov" => "$mov",
						"entrada" => $row[3] - $row[6],
						"salida" => $row[4] + $row[5] - $row[7],
						"saldo" => ($row[3] - $row[6]) - ($row[4] + $row[5] - $row[7])
					];

					$totalRPEnt += ($row[3] - $row[6]);
					$totalRPSal += ($row[4] + $row[5] - $row[7]);
					$i++;
					$arregloRP[] = $row[0];
				}
			}

			echo "<tr class='saludo1'>";
			echo "<td colspan='3'></td><td><b>Subtotal Registros Presupuestales</b></td><td></td><td style='text-align:right'>$" . number_format((float) ($totalRPEnt ?? 0), 2, ',', '.') . "</td><td style='text-align:right'>$" . number_format((float) ($totalRPSal ?? 0), 2, ',', '.') . "</td><td style='text-align:right'>$" . number_format($totalRPEnt - $totalRPSal, 2, ',', '.') . "</td>";
			echo "</tr>";



			$totalCxPEnt = 0.0;
			$totalCxPSal = 0.0;
			$queryTraslados = "SELECT T.id_orden,T.fecha,T.tipo_mov,TD.valor,T.estado,(SELECT SUM(TDN.valor) FROM tesoordenpago TN,tesoordenpago_det TDN WHERE (TN.vigencia=$vigencia OR TN.vigencia=$_POST[valor2]) AND TN.tipo_mov='401' AND TN.id_orden=TDN.id_orden AND TN.id_orden=T.id_orden AND TDN.tipo_mov='401' AND NOT(TN.estado='N') AND TDN.valor>0 AND TDN.cuentap='$numCuenta' AND EXISTS(SELECT 1 FROM tesoordenpago TAUX  WHERE TAUX.id_orden=TN.id_orden AND TAUX.tipo_mov='201' AND TAUX.fecha BETWEEN '$fechaf' AND '$fechaf2' ) ) FROM tesoordenpago T,tesoordenpago_det TD WHERE (T.vigencia=$vigencia OR T.vigencia=$_POST[valor2]) AND T.tipo_mov='201' AND T.id_orden=TD.id_orden AND TD.tipo_mov='201' AND NOT(T.estado='N') AND TD.valor>0 AND TD.cuentap='$numCuenta' AND T.fecha BETWEEN '$fechaf' AND '$fechaf2'";
			$result = mysqli_query($linkbd, $queryTraslados);
			if (($result instanceof \mysqli_result ? mysqli_num_rows($result) : null) == 0) {

				//echo "<b>Dicho rubro no CxP</b>";
			} else {
				$salida = 0.0;

				while ($row = $result instanceof \mysqli_result ? mysqli_fetch_array($result) : null) {
					$mov = $row[2];
					if ($row[5] > 0) {
						$mov .= "-401";
					}
					echo "<tr class='$iter'>";
					echo "<td>Cuenta por Pagar</td>";
					echo "<td>$row[0]</td>";
					echo "<td>$row[1]</td>";
					echo "<td>Cuenta por pagar</td>";
					echo "<td>$mov</td>";
					echo "<td style='text-align:right'>$" . number_format($row[3] - $row[5], 2, ',', '.') . "</td>";

					if (buscarCXPEnEgreso($row[0], $fechaf, $fechaf2) == '1') {
						echo "<td style='text-align:right'>$" . number_format($row[3] - $row[5], 2, ',', '.') . "</td>";
						$salida = $row[3];
						$totalCxPSal += $row[3];
						echo "<td style='text-align:right'>$" . number_format(0, 2, ',', '.') . "</td>";
						$salidam = $row[3] - $row[5];
						$saldom = 0;
					} else {
						echo "<td style='text-align:right'>$" . number_format((float) '0', 2, ',', '.') . "</td>";
						echo "<td style='text-align:right'>$" . number_format($row[3] - $row[5], 2, ',', '.') . "</td>";
						$salida = 0.0;
						$salidam = 0;
						$saldom = $row[3] - $row[5];
					}
					$arregloFinal[] = @[
						"tipocompro" => "Cuenta por Pagar",
						"numcompro" => "$row[0]",
						"fecha" =>  "$row[1]",
						"detalle" => "Cuenta por pagar",
						"tipomov" => "$mov",
						"entrada" => $row[3] - $row[5],
						"salida" => "$salidam",
						"saldo" =>  "$saldom"
					];
					$totalCxPEnt += ($row[3] - $row[5]);
					echo "</tr>";
				}
			}

			$queryssf = "SELECT E.id_orden,SUM(ED.valor),E.fecha FROM  tesossfegreso_cab E, tesossfegreso_det ED WHERE E.id_orden=ED.id_egreso AND (E.vigencia=$vigencia OR E.vigencia=$_POST[valor2]) AND E.fecha BETWEEN '$fechaf' AND '$fechaf2' AND ED.cuentap='$numCuenta' AND E.estado='S' GROUP BY E.id_orden";
			$result = mysqli_query($linkbd, $queryssf);
			if (($result instanceof \mysqli_result ? mysqli_num_rows($result) : null) != 0) {
				$salida = 0.0;
				while ($row = $result instanceof \mysqli_result ? mysqli_fetch_array($result) : null) {
					echo "<tr class='$iter'>";
					echo "<td>Egreso SSF</td>";
					echo "<td>$row[0]</td>";
					echo "<td>$row[2]</td>";
					echo "<td>Egreso SSF</td>";
					echo "<td>201</td>";
					echo "<td style='text-align:right'>$" . number_format((float) ($row[1] ?? 0), 2, ',', '.') . "</td>";
					echo "<td style='text-align:right'>$" . number_format(0, 2, ',', '.') . "</td>";
					echo "<td style='text-align:right'>$" . number_format((float) ($row[1] ?? 0), 2, ',', '.') . "</td>";
					$totalCxPEnt += $row[1];
					$arregloFinal[] = @[
						"tipocompro" => "Egreso SSF",
						"numcompro" => "$row[0]",
						"fecha" =>  "$row[2]",
						"detalle" => "Egreso SSF",
						"tipomov" => "201",
						"entrada" => $row[1],
						"salida" => "0",
						"saldo" =>  $row[1]
					];
				}
			}
			$queryEgresoCajaMenor = "SELECT EC.id, SUM(ECD.valor),EC.fecha FROM tesoegresocajamenor EC, tesoegresocajamenor_det ECD WHERE EC.id=ECD.id_egreso AND (EC.vigencia=$vigencia OR EC.vigencia=$_POST[valor2])AND EC.fecha BETWEEN '$fechaf' AND '$fechaf2' AND ECD.cuentap='$numCuenta' AND EC.estado='S' GROUP BY EC.id";
			$result = mysqli_query($linkbd, $queryEgresoCajaMenor);
			if (($result instanceof \mysqli_result ? mysqli_num_rows($result) : null) != 0) {
				$salida = 0.0;
				while ($row = $result instanceof \mysqli_result ? mysqli_fetch_array($result) : null) {
					echo "<tr class='$iter'>";
					echo "<td>Egreso Caja Menor</td>";
					echo "<td>$row[0]</td>";
					echo "<td>$row[2]</td>";
					echo "<td>Egreso Caja Menor</td>";
					echo "<td>201</td>";
					echo "<td style='text-align:right'>$" . number_format((float) ($row[1] ?? 0), 2, ',', '.') . "</td>";
					echo "<td style='text-align:right'>$" . number_format(0, 2, ',', '.') . "</td>";
					echo "<td style='text-align:right'>$" . number_format((float) ($row[1] ?? 0), 2, ',', '.') . "</td>";
					$totalCxPEnt += $row[1];
					$arregloFinal[] = @[
						"tipocompro" => "Egreso Caja Menor",
						"numcompro" => "$row[0]",
						"fecha" =>  "$row[2]",
						"detalle" => "Egreso Caja Menor",
						"tipomov" => "201",
						"entrada" => $row[1],
						"salida" => "0",
						"saldo" =>  $row[1]
					];
				}
			}

			for ($i = 0; $i < sizeof($arregloRP); $i++) {
				$queryTraslados = "SELECT HN.id_nom,HN.periodo,SUM(HNP.valor),HN.fecha FROM hum_nom_cdp_rp HNR,humnom_presupuestal HNP,humnomina HN WHERE HNR.rp=$arregloRP[$i] AND HNR.nomina=HNP.id_nom AND HNP.cuenta='$numCuenta' AND (HNR.vigencia=$vigencia OR HNR.vigencia=$_POST[valor2]) AND NOT(HNR.estado='N' OR HNR.estado='R') AND HNP.valor>0 AND HN.id_nom=HNR.nomina AND HN.fecha BETWEEN '$fechaf' AND '$fechaf2' GROUP BY HNP.id_nom";
				//echo $queryTraslados;
				$result = mysqli_query($linkbd, $queryTraslados);
				if (($result instanceof \mysqli_result ? mysqli_num_rows($result) : null) == 0)
					echo "";
				else {
					while ($row = $result instanceof \mysqli_result ? mysqli_fetch_array($result) : null) {
						$queryegreso = "SELECT SUM(TEND.valordevengado) FROM tesoegresosnomina TEN,tesoegresosnomina_det TEND WHERE  TEN.id_orden=" . $row[0] . " AND TEN.vigencia=$vigencia AND NOT(TEN.estado='N' OR TEN.estado='R')  AND TEN.fecha BETWEEN '$fechaf' AND '$fechaf2' AND TEN.id_egreso=TEND.id_egreso AND TEND.cuentap='$numCuenta' AND NOT(TEND.tipo='SE' OR TEND.tipo='PE' OR TEND.tipo='DS' OR TEND.tipo='RE')";

						$resultegre = mysqli_query($linkbd, $queryegreso);

						$rowegre = $resultegre instanceof \mysqli_result ? mysqli_fetch_array($resultegre) : null;

						echo "<tr class='$iter'>";
						echo "<td>Cuenta por Pagar</td>";
						echo "<td>$row[0]</td>";
						echo "<td>$row[3]</td>";
						echo "<td>Cuenta por Pagar de nomina</td>";
						echo "<td>201</td>";
						echo "<td style='text-align:right'>$" . number_format((float) ($row[2] ?? 0), 2, ',', '.') . "</td>";
						echo "<td style='text-align:right'>$" . number_format((float) ($rowegre[0] ?? 0), 2, ',', '.') . "</td>";
						echo "<td style='text-align:right'>$" . number_format($row[2] - $rowegre[0], 2, ',', '.') . "</td>";
						echo "</tr>";
						$totalCxPEnt += $row[2];
						$totalCxPSal += $rowegre[0];
						$arregloFinal[] = @[
							"tipocompro" => "Cuenta por Pagar",
							"numcompro" => "$row[0]",
							"fecha" =>  "$row[4]",
							"detalle" => "Cuenta por Pagar de nomina",
							"tipomov" => "201",
							"entrada" => "$row[2]",
							"salida" => "$row[5]",
							"saldo" =>  $row[2] - $rowegre[0]
						];
					}
				}
			}

			for ($i = 0; $i < sizeof($arregloRP); $i++) {
				$queryTraslados = "SELECT TEN.id_orden,TEN.concepto,TEN.id_egreso,TEN.fecha,SUM(TEND.valordevengado) FROM hum_nom_cdp_rp HNR,tesoegresosnomina TEN,tesoegresosnomina_det TEND WHERE HNR.rp=$arregloRP[$i]  AND HNR.vigencia=$vigencia  AND NOT(HNR.estado='N' OR HNR.estado='R') AND TEN.id_orden=HNR.nomina AND  TEN.vigencia=$vigencia AND NOT(TEN.estado='N' OR TEN.estado='R') AND TEN.fecha BETWEEN '$fechaf' AND '$fechaf2' AND TEN.id_egreso=TEND.id_egreso AND TEND.cuentap='$numCuenta' AND NOT(TEND.tipo='SE' OR TEND.tipo='PE' OR TEND.tipo='DS' OR TEND.tipo='RE') GROUP BY TEN.id_egreso";
				//echo $queryTraslados."<br>";
				$result = mysqli_query($linkbd, $queryTraslados);
				if (($result instanceof \mysqli_result ? mysqli_num_rows($result) : null) == 0)
					echo "";
				else {
					while ($row = $result instanceof \mysqli_result ? mysqli_fetch_array($result) : null) {
						$arregloEgresosNom[] = @[
							"id" => "$row[2]",
							"concepto" => "Egreso de nomina",
							"valor" => "$row[4]",
							"fecha" => "$row[3]"
						];
					}
				}
			}
			echo "<tr class='saludo1'>";
			echo "<td colspan='3'></td><td><b>Subtotal Cuentas por Pagar</b></td><td></td><td style='text-align:right'>$" . number_format((float) ($totalCxPEnt ?? 0), 2, ',', '.') . "</td><td style='text-align:right'>$" . number_format((float) ($totalCxPSal ?? 0), 2, ',', '.') . "</td><td style='text-align:right'>$" . number_format($totalCxPEnt - $totalCxPSal, 2, ',', '.') . "</td>";
			echo "</tr>";



			$totalEgresoEnt = 0.0;
			$totalEgresoSal = 0.0;
			$queryTraslados = "SELECT TE.id_egreso,TE.fecha,TE.tipo_mov,SUM(".\Modules\Tesoreria\Egreso\PagosSql::rubro('TE', 'TD')."),(SELECT SUM(".\Modules\Tesoreria\Egreso\PagosSql::rubro('TEN', 'TDN').") FROM tesoegresos TEN,tesoordenpago_det TDN where (TDN.vigencia=$vigencia OR TDN.vigencia=$_POST[valor2]) AND TEN.tipo_mov='401' AND TDN.cuentap='$numCuenta' AND TEN.id_egreso=TE.id_egreso AND TEN.id_orden=TDN.id_orden AND NOT(TEN.estado='N') AND TDN.valor >0 ) FROM tesoegresos TE,tesoordenpago_det TD,tesoordenpago TIO where (TIO.vigencia=$vigencia OR TIO.vigencia=$_POST[valor2]) AND TIO.id_orden=TD.id_orden AND TE.tipo_mov='201' AND TD.tipo_mov='201' AND TD.cuentap='$numCuenta' AND TE.id_orden=TD.id_orden AND NOT(TE.estado='N') AND TD.valor >0 AND TE.fecha BETWEEN '$fechaf' AND '$fechaf2' GROUP BY TE.id_egreso";
			//echo $queryTraslados;
			$result = mysqli_query($linkbd, $queryTraslados);
			if (($result instanceof \mysqli_result ? mysqli_num_rows($result) : null) == 0) {

				//echo "<b>Dicho rubro no CxP</b>";
			} else {
				while ($row = $result instanceof \mysqli_result ? mysqli_fetch_array($result) : null) {
					$mov = $row[2];
					if ($row[4] > 0) {
						$mov .= "-401";
					}
					echo "<tr class='$iter'>";
					echo "<td>Pagos</td>";
					echo "<td>$row[0]</td>";
					echo "<td>$row[1]</td>";
					echo "<td>EGRESO</td>";
					echo "<td>$mov</td>";
					echo "<td style='text-align:right'>$" . number_format($row[3] - $row[4], 2, ',', '.') . "</td>";
					echo "<td style='text-align:right'>$" . number_format((float) '0', 2, ',', '.') . "</td>";
					echo "<td style='text-align:right'>$" . number_format($row[3] - $row[4], 2, ',', '.') . "</td>";
					echo "</tr>";
					$totalEgresoEnt += ($row[3] - $row[4]);
					$arregloFinal[] = @[
						"tipocompro" => "Pagos",
						"numcompro" => "$row[0]",
						"fecha" =>  "$row[1]",
						"detalle" => "EGRESO",
						"tipomov" => "$mov",
						"entrada" => $row[3] - $row[4],
						"salida" => "0",
						"saldo" =>  $row[3] - $row[4]
					];
				}
			}

			for ($i = 0; $i < sizeof($arregloEgresosNom); $i++) {
				$numEgreso = $arregloEgresosNom[$i]['id'];
				$fecha = $arregloEgresosNom[$i]['fecha'];
				$concepto = $arregloEgresosNom[$i]['concepto'];
				$valor = $arregloEgresosNom[$i]['valor'];

				echo "<tr class='$iter'>";
				echo "<td>Pagos</td>";
				echo "<td>$numEgreso</td>";
				echo "<td>$fecha</td>";
				echo "<td>$concepto</td>";
				echo "<td>201</td>";
				echo "<td style='text-align:right'>$" . number_format((float) ($valor ?? 0), 2, ',', '.') . "</td>";
				echo "<td style='text-align:right'>$" . number_format((float) '0', 2, ',', '.') . "</td>";
				echo "<td style='text-align:right'>$" . number_format((float) ($valor ?? 0), 2, ',', '.') . "</td>";
				echo "</tr>";
				$arregloFinal[] = @[
					"tipocompro" => "Pagos",
					"numcompro" => "$numEgreso",
					"fecha" =>  "$fecha",
					"detalle" => "$concepto",
					"tipomov" => "201",
					"entrada" => $valor,
					"salida" => "0",
					"saldo" =>  $valor
				];
				$totalEgresoEnt += $valor;
			}
			$queryssf = "SELECT E.id_orden,SUM(ED.valor),E.fecha FROM  tesossfegreso_cab E, tesossfegreso_det ED WHERE E.id_orden=ED.id_egreso AND (E.vigencia=$vigencia OR E.vigencia=$_POST[valor2]) AND E.fecha BETWEEN '$fechaf' AND '$fechaf2' AND ED.cuentap='$numCuenta' AND E.estado='S' GROUP BY E.id_orden";
			$result = mysqli_query($linkbd, $queryssf);
			if (($result instanceof \mysqli_result ? mysqli_num_rows($result) : null) != 0) {
				$salida = 0.0;
				while ($row = $result instanceof \mysqli_result ? mysqli_fetch_array($result) : null) {
					echo "<tr class='$iter'>";
					echo "<td>Egreso SSF</td>";
					echo "<td>$row[0]</td>";
					echo "<td>$row[2]</td>";
					echo "<td>Egreso SSF</td>";
					echo "<td>201</td>";
					echo "<td style='text-align:right'>$" . number_format((float) ($row[1] ?? 0), 2, ',', '.') . "</td>";
					echo "<td style='text-align:right'>$" . number_format(0, 2, ',', '.') . "</td>";
					echo "<td style='text-align:right'>$" . number_format((float) ($row[1] ?? 0), 2, ',', '.') . "</td>";
					$totalEgresoEnt += $row[1];
				}
			}

			$queryEgresoCajaMenor = "SELECT EC.id, SUM(ECD.valor),EC.fecha FROM tesoegresocajamenor EC, tesoegresocajamenor_det ECD WHERE EC.id=ECD.id_egreso AND (EC.vigencia=$vigencia OR EC.vigencia=$_POST[valor2])AND EC.fecha BETWEEN '$fechaf' AND '$fechaf2' AND ECD.cuentap='$numCuenta' AND EC.estado='S' GROUP BY EC.id";
			$result = mysqli_query($linkbd, $queryEgresoCajaMenor);
			if (($result instanceof \mysqli_result ? mysqli_num_rows($result) : null) != 0) {
				$salida = 0.0;
				while ($row = $result instanceof \mysqli_result ? mysqli_fetch_array($result) : null) {
					echo "<tr class='$iter'>";
					echo "<td>Egreso Caja Menor</td>";
					echo "<td>$row[0]</td>";
					echo "<td>$row[2]</td>";
					echo "<td>Egreso Caja Menor</td>";
					echo "<td>201</td>";
					echo "<td style='text-align:right'>$" . number_format((float) ($row[1] ?? 0), 2, ',', '.') . "</td>";
					echo "<td style='text-align:right'>$" . number_format(0, 2, ',', '.') . "</td>";
					echo "<td style='text-align:right'>$" . number_format((float) ($row[1] ?? 0), 2, ',', '.') . "</td>";
					$totalCxPEnt += $row[1];
					$arregloFinal[] = @[
						"tipocompro" => "Egreso Caja Menor",
						"numcompro" => "$row[0]",
						"fecha" =>  "$row[2]",
						"detalle" => "Egreso Caja Menor",
						"tipomov" => "201",
						"entrada" => $row[1],
						"salida" => "0",
						"saldo" =>  $row[1]
					];
				}
			}
			echo "<tr class='saludo1'>";
			echo "<td colspan='3'></td><td><b>Subtotal Cuentas Pagos</b></td><td></td><td style='text-align:right'>$" . number_format((float) ($totalEgresoEnt ?? 0), 2, ',', '.') . "</td><td style='text-align:right'>$" . number_format((float) ($totalEgresoSal ?? 0), 2, ',', '.') . "</td><td style='text-align:right'>$" . number_format($totalEgresoEnt - $totalEgresoSal, 2, ',', '.') . "</td>";
			echo "</tr>";
			echo "<tr class='saludo1'>";
			echo "<td colspan='3'></td><td><b>Saldo Disponible</b></td><td></td><td style='text-align:right'>$" . number_format($presuDefinitivo - $totalCDPEnt, 2, ',', '.') . "</td><td style='text-align:right'>$" . number_format($presuDefinitivo - $totalCDPEnt, 2, ',', '.') . "</td><td style='text-align:right'></td>";
			echo "</tr>";
			echo "</tbody></table></div>";
			for ($i = 0; $i < sizeof($arregloFinal); $i++) {
				echo "<input type='hidden' name='tipocomp[]' id='tipocomp[]' value='" . $arregloFinal[$i]["tipocompro"] . "' />";
				echo "<input type='hidden' name='numcomp[]' id='numcomp[]' value='" . $arregloFinal[$i]["numcompro"] . "' />";
				echo "<input type='hidden' name='fecha1[]' id='fecha1[]' value='" . $arregloFinal[$i]["fecha"] . "' />";
				echo "<input type='hidden' name='detalle[]' id='detalle[]' value='" . $arregloFinal[$i]["detalle"] . "' />";
				echo "<input type='hidden' name='tipomov[]' id='tipomov[]' value='" . $arregloFinal[$i]["tipomov"] . "' />";
				echo "<input type='hidden' name='entrada[]' id='entrada[]' value='" . $arregloFinal[$i]["entrada"] . "' />";
				echo "<input type='hidden' name='salida[]' id='salida[]' value='" . $arregloFinal[$i]["salida"] . "' />";
				echo "<input type='hidden' name='saldo[]' id='saldo[]' value='" . $arregloFinal[$i]["saldo"] . "' />";
			}
		}
		function generaSaldo($id_compro, $opc, $entact, $entsig, $vigencia, $numCuenta, $fechaf, $fechaf2)
		{
			global $linkbd;
			switch ($opc) {
				case '1':
					$querySaldo = "SELECT SUM(RD.valor) FROM pptorp R,pptorp_detalle RD where R.idcdp=$id_compro AND (R.vigencia=$vigencia OR R.vigencia=$_POST[valor2]) AND (R.tipo_mov='401' OR R.tipo_mov='402') AND RD.cuenta='$numCuenta' AND RD.consvigencia=R.consvigencia AND (RD.tipo_mov='401' OR RD.tipo_mov='402') AND (RD.vigencia=$vigencia OR RD.vigencia=$_POST[valor2]) AND R.fecha BETWEEN '$fechaf' AND '$fechaf2'";
					$result = mysqli_query($linkbd, $querySaldo);
					$valorReversado = $result instanceof \mysqli_result ? mysqli_fetch_array($result) : null;

					$querySaldo = "SELECT SUM(D.valor) FROM pptocdp C, pptocdp_detalle D WHERE C.consvigencia=$id_compro AND D.cuenta='$numCuenta' AND (D.vigencia=$vigencia OR D.vigencia=$_POST[valor2]) AND ( D.tipo_mov='401' OR D.tipo_mov='402') AND D.consvigencia=C.consvigencia AND (C.tipo_mov='401' OR C.tipo_mov='402') AND (C.vigencia=$vigencia OR C.vigencia=$_POST[valor2]) AND NOT(D.estado='N') AND D.valor>0 AND C.fecha BETWEEN '$fechaf' AND '$fechaf2'";
					$result = mysqli_query($linkbd, $querySaldo);
					$valorReversadoAct = $result instanceof \mysqli_result ? mysqli_fetch_array($result) : null;

					$saldo = $entact - $entsig + $valorReversado[0] - $valorReversadoAct[0];
					return $saldo;
					break;
				case '2':
					$querySaldo = "SELECT SUM(TD.valor) FROM tesoordenpago T,tesoordenpago_det TD WHERE T.id_rp=$id_compro AND (T.vigencia=$vigencia OR T.vigencia=$_POST[valor2]) AND (T.tipo_mov='401' OR T.tipo_mov='402') AND T.id_orden=TD.id_orden AND (TD.tipo_mov='401' OR TD.tipo_mov='402') AND TD.cuentap='$numCuenta' AND T.fecha BETWEEN '$fechaf' AND '$fechaf2' ";
					$result = mysqli_query($linkbd, $querySaldo);
					$valorReversado1 = $result instanceof \mysqli_result ? mysqli_fetch_array($result) : null;

					$querySaldo = "SELECT SUM(HNP.valor) FROM hum_nom_cdp_rp HNR,humnom_presupuestal HNP WHERE HNR.rp=$id_compro AND HNR.nomina=HNP.id_nom AND HNP.cuenta='$numCuenta' AND (HNR.vigencia=$vigencia OR HNR.vigencia=$_POST[valor2]) AND HNP.estado='P' AND HNR.estado='R'";
					$result = mysqli_query($linkbd, $querySaldo);
					$valorReversado2 = $result instanceof \mysqli_result ? mysqli_fetch_array($result) : null;

					$querySaldo = "SELECT SUM(RD.valor) FROM pptorp R,pptorp_detalle RD where  R.consvigencia=$id_compro AND (R.vigencia=$vigencia OR R.vigencia=$_POST[valor2]) AND (R.tipo_mov='401' OR R.tipo_mov='402') AND RD.cuenta='$numCuenta' AND RD.consvigencia=R.consvigencia AND (RD.tipo_mov='401' OR RD.tipo_mov='402') AND (RD.vigencia=$vigencia OR RD.vigencia=$_POST[valor2])  AND NOT(R.estado='N') AND RD.valor>0 AND R.fecha BETWEEN '$fechaf' AND '$fechaf2'";
					$result = mysqli_query($linkbd, $querySaldo);
					$valorReversado3 = $result instanceof \mysqli_result ? mysqli_fetch_array($result) : null;

					$saldo = $entact - $entsig + ($valorReversado1[0] + $valorReversado2[0]) - $valorReversado3[0];
					return $saldo;
					break;
				case '31':
					$querySaldo = "SELECT 1 FROM tesoegresos TE,tesoordenpago_det TD where (TE.vigencia=$vigencia OR TE.vigencia=$_POST[valor2]) AND (TE.tipo_mov='401' OR TE.tipo_mov='402') AND TD.cuentap='$numCuenta' AND TE.id_orden=$id_compro AND TE.id_orden=TD.id_orden AND TE.fecha BETWEEN '$fechaf' AND '$fechaf2'";
					$result = mysql_result($querySaldo, $linkbd);
					$numRegistros = $result instanceof \mysqli_result ? mysqli_num_rows($result) : null;

					$querySaldo = "SELECT SUM(TD.valor) FROM tesoordenpago T,tesoordenpago_det TD WHERE T.id_orden=$id_compro AND (T.vigencia=$vigencia OR T.vigencia=$_POST[valor2]) AND T.tipo_mov='401' AND TD.id_orden=T.id_orden AND TD.tipo_mov='401' AND NOT(T.estado='N') AND TD.valor>0 AND TD.cuentap='$numCuenta' AND T.fecha BETWEEN '$fechaf' AND '$fechaf2'";
					$result = mysql_result($querySaldo, $linkbd);
					$valorReversado = $result instanceof \mysqli_result ? mysqli_fetch_array($result) : null;

					if ($numRegistros > 0) {
						$saldo = $entact - $entsig + $entsig - $valorReversado[0];
					} else {
						$saldo = $entact - $entsig - $valorReversado[0];
					}
					return $saldo;
					break;
				case '32':
					$querySaldo = "SELECT 1 FROM tesoegresosnomina TE WHERE TE.id_orden=$id_compro AND TE.estado='R' AND (TE.vigencia=$vigencia OR TE.vigencia=$_POST[valor2])";
					$result = mysql_result($querySaldo, $linkbd);
					$numRegistros = $result instanceof \mysqli_result ? mysqli_num_rows($result) : null;
					if ($numRegistros > 0) {
						$saldo = $entact - $entsig + $entsig;
					} else {
						$saldo = $entact - $entsig;
					}
					return $saldo;
					break;
				default:
					echo '0.0';
					break;
			}
		}
		?>

	</form>
	<script type="text/javascript">
		jQuery(function($) {
			if (jQuery) {
				$('#valores tbody tr:first-child td').each(function(index, el) {
					if ($(this).attr('id') == '1') {

						$('#col1').css('width', $(this).css('width'));

					}
					if ($(this).attr('id') == '2') {

						$('#col2').css('width', $(this).css('width'));
					}
					if ($(this).attr('id') == '3') {

						$('#col3').css('width', $(this).css('width'));
					}
					if ($(this).attr('id') == '4') {

						$('#col4').css('width', $(this).css('width'));
					}
					if ($(this).attr('id') == '5') {

						$('#col5').css('width', $(this).css('width'));
					}
					if ($(this).attr('id') == '6') {

						$('#col6').css('width', $(this).css('width'));
					}
					if ($(this).attr('id') == '7') {

						$('#col7').css('width', $(this).css('width'));
					}
					if ($(this).attr('id') == '8') {

						$('#col8').css('width', $(this).css('width'));
					}

				});

			}

		});
	</script>
	<script>
		jQuery(function($) {
			var codigo = "<?php echo $_GET['cod']; ?>";
			if (codigo != null && codigo != '') {
				$('input[name=generar]').click();
			}

			var user = "<?php echo $_SESSION['cedulausu']; ?>";
			var bloque = '';
			$.post('peticionesjquery/seleccionavigencia.php', {
				usuario: user
			}, selectresponse);


			$('#cambioVigencia').change(function(event) {
				var valor = $('#cambioVigencia').val();
				var user = "<?php echo $_SESSION['cedulausu']; ?>";
				var confirma = confirm('¿Realmente desea cambiar la vigencia?');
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
	</div>
	</div>
</body>

</html>
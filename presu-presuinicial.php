<?php //V 1001 20/12/16 Modificado implementacion de Reversion
?>
<?php //V 1000 12/12/16 
?>
<!--V 1001 12/12/16 Se modifico el tipodemovimiento linea:604,654-->
<?php
require "comun.inc";
require "funciones.inc";
require "conversor.php";
session_start();
$linkbd = conectar_bd();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 SAS - Presupuesto</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script>
		//************* ver reporte ************
		//***************************************
		function verep(idfac) {
			document.form1.oculto.value = idfac;
			document.form1.submit();
		}

		function protocoloimport() {
			document.form2.action = "presu-inicial-import.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
		//************* genera reporte ************
		//***************************************
		function genrep(idfac) {
			document.form2.oculto.value = idfac;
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
		//************* genera reporte ************
		//***************************************
		function guardar() {
			if (document.form2.vigencia.value != '' && document.form2.fecha.value != '' && document.form2.acuerdo.value != '-1' && document.form2.acuerdo.value != '') {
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
				despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
			}
		}

		function validar(formulario) {
			document.form2.action = "presu-presuinicial.php";
			document.form2.submit();
		}

		function validarimport(formulario) {
			document.form2.import.value = 1;
			document.form2.action = "presu-presuinicial.php";
			document.form2.submit();
		}

		function buscacta(e) {
			if (document.form2.cuenta.value != "") {
				document.form2.bc.value = document.form2.tipocta.value;
				document.form2.submit();
			}
		}

		function agregardetalle() {
			vc = document.form2.valorac2.value;
			if (document.form2.cuenta.value != "" && document.form2.tipomov.value != "" && document.form2.tipocta.value != "" && document.form2.valor.value >= 0) {
				tipoc = document.form2.tipocta.value;
				switch (tipoc) {
					case '1':
						suma = parseFloat(document.form2.valor.value) + parseFloat(document.form2.cuentaing2.value);
						if (suma <= vc) {
							document.form2.agregadet.value = 1;
							document.form2.submit();
						} else {
							alert("El Valor supera el Acto Administrativo: " + suma);
						}
						break;
					case '2':
						suma = parseFloat(document.form2.valor.value) + parseFloat(document.form2.cuentagas2.value);
						if (suma <= vc) {
							document.form2.agregadet.value = 1;
							document.form2.submit();
						} else {
							alert("El Valor supera el Acto Administrativo: " + suma);
						}
						break;
				}
			} else {
				alert("Falta informacion para poder Agregar");
			}
		}

		function eliminar(variable) {
			if (confirm("Esta Seguro de Eliminar")) {
				document.form2.chacuerdo.value = 2;
				document.form2.elimina.value = variable;
				//eli=document.getElementById(elimina);
				vvend = document.getElementById('elimina');
				//eli.value=elimina;
				vvend.value = variable;
				document.form2.submit();
			}
		}

		function finaliza() {
			if (document.form2.valorac2.value == document.form2.cuentagas2.value && document.form2.valorac2.value == document.form2.cuentaing2.value) {
				if (confirm("Confirme Guardando el Documento, al completar el Proceso")) {
					document.form2.fin.checked = true;
				} else
					document.form2.fin.checked = false;
			} else {
				alert("El Total del Acto Administrativo no es igual al de Ingresos y/o Gastos");
				document.form2.fin.checked = false;
			}
		}

		function validar2(formulario) {
			document.form2.chacuerdo.value = 2;
			document.form2.action = "presu-presuinicial.php";
			document.form2.submit();
		}

		function pdf() {
			document.form2.action = "pdfpptoini.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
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
			<button type="button" onclick="location.href='presu-presuinicial.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='presu-buscarpresuinicial.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<?php
	$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
	$vigencia = $vigusu;
	$linkbd = conectar_bd();
	if (!$_POST['oculto']) {
		$fec = date("d/m/Y");
		$_POST['fecha'] = $fec;
		$_POST['valor'] = 0;
		$_POST['cuentaing'] = 0;
		$_POST['cuentagas'] = 0;
		$_POST['cuentaing2'] = 0;
		$_POST['cuentagas2'] = 0;
	}
	//**** busca cuenta
	if ($_POST['bc'] != '') {
		$nresul = buscacuentapres($_POST['cuenta'], $_POST['tipocta']);
		if ($nresul != '') {
			$_POST['ncuenta'] = $nresul;
		} else {
			$_POST['ncuenta'] = "";
		}
	}

	if ($_POST['chacuerdo'] == '2') {
		$_POST['dcuentas'] = [];
		$_POST['dncuentas'] = [];
		$_POST['dingresos'] = [];
		$_POST['dgastos'] = [];
		$_POST['diferencia'] = 0;
		$_POST['cuentagas'] = 0;
		$_POST['cuentaing'] = 0;
	}
	?>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<form name="form2" method="post" action="presu-presuinicial.php" enctype="multipart/form-data">
		<table class="inicio" align="center" width="80%">
			<tr>
				<td class="titulos" style="width:95%;" colspan="2">.: Presupuesto Inicial</td>
				<td class="cerrar" style="width:5%;"><a href="presu-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td style="width:75%;">
					<table>
						<tr>
							<td style="width:12%;" class="saludo1">Presupuesto</td>
							<td style="width:12%;">
								<select name="tipomov" id="tipomov" onKeyUp="return tabular(event,this)" onChange="validar()">
									<option value="1" <?php if ($_POST['tipomov'] == '1') echo "SELECTED"; ?>>Presupuesto Inicial</option>
								</select>
							</td>
							<td class="saludo1">Fecha: </td>
							<td style="width:15%;">
								<input name="fecha" type="text" id="fc_1198971545" title="DD/MM/YYYY" style="width:75%;" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10">
								<a href="#" onClick="displayCalendarFor('fc_1198971545');">
									<img src="imagenes/calendario04.png" style="width:20px" align="absmiddle" border="0">
								</a>
							</td>
							<td style="width:10%;" class="saludo1">Acto Administrativo:</td>
							<td style="width:25%;" valign="middle">
								<select name="acuerdo" onChange="validar2()" onKeyUp="return tabular(event,this)">
									<option value="-1">...</option>
									<?php
									$link = conectar_bd();
									$sqlr = "Select * from pptoacuerdos where estado='S' and vigencia='" . $vigusu . "' and tipo='I'";
									$tv = 4 + $_POST['tipomov'];
									$resp = mysql_query($sqlr, $link);
									while ($row = mysql_fetch_row($resp)) {
										echo "<option value=$row[0] ";
										$i = $row[0];
										if ($i == $_POST['acuerdo']) {
											echo "SELECTED";
											$_POST['nomacuerdo'] = $row[1] . " " . $row[2];
											//$_POST[vigencia]=$row[4];
											$_POST['valorac'] = $row[8];
											$_POST['valorac2'] = $row[8];
											$_POST['valorac'] = number_format((float) ($_POST['valorac'] ?? 0), 2, '.', ',');

											//******subrutina para cargar el detalle del acuerdo INICIAL
											if ($_POST['chacuerdo'] == '2') {
												$sqlr2 = "select *from pptocuentaspptoinicial where id_acuerdo='$i' order by cuenta	";
												$resp2 = mysql_query($sqlr2, $link);
												while ($row2 = mysql_fetch_row($resp2)) {
													$_POST['dcuentas'][] = $row2[0];
													if (str_starts_with($row2[0], '1')) {
														$_POST['dingresos'][] = $row2[5];
														$_POST['dgastos'][] = 0;
														$nresul = buscacuentapres($row2[0], 1);
														$_POST['dncuentas'][] = $nresul;
													} else {
														$nresul = buscacuentapres($row2[0], 2);
														$_POST['dncuentas'][] = $nresul;
														$_POST['dgastos'][] = $row2[5];
														$_POST['dingresos'][] = 0;
													}
												}
											}
										}
										echo ">" . $row[1] . "-" . $row[2] . "</option>";
									}

									?>
								</select>
								<input type="hidden" name="nomacuerdo" value="<?php echo $_POST['nomacuerdo'] ?>">
								<input type="hidden" name="chacuerdo" value="1">
							</td>
							<td class="saludo1">Vigencia:</td>
							<td>
								<input type="text" name="vigencia" id="vigencia" value="<?php echo $_POST['vigencia'] ?>">

							</td>
						</tr>
						<tr>
							<td style="width:12%;" class="saludo1">
								<input type="hidden" value="1" name="oculto">Valor Acuerdo:
							</td>
							<td style="width:12%;">
								<input name="valorac" type="text" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['valorac'] ?>" readonly>
								<input type="hidden" id="valorac2" name="valorac2" value="<?php echo $_POST['valorac2'] ?>">
							</td>
							<td class="saludo1">Finalizar</td>
							<td style="width:15%;">
								<input type="checkbox" name="fin" value="1" id="fin" onClick="finaliza()">
							</td>

						</tr>
					</table>
				</td>
				<td colspan="3" style="width:25%; background:url(imagenes/siglas.png); background-repeat:no-repeat; background-position:right; background-size: 100% 100%;">

				</td>
			</tr>
		</table>
		<table align="center" class="inicio">
			<tr>
				<td class="titulos" colspan="7">.: Importar Cuentas Presupuesto Inicial</td>
			</tr>
			<tr>
				<td width="15%" class="saludo1">Seleccione Archivo: </td>
				<td width="15%">
					<input type="file" name="archivotexto" id="archivotexto">
				</td>
				<td colspan="7">
					<input type="button" name="generar" value="Cargar Archivo" onClick="validarimport()">
					<input type="hidden" name="import" id="import" value="<?php echo $_POST['import'] ?>">
					<input type="button" name="protocolo" value="Descargar Formato de Importacion" onClick="protocoloimport()">
				</td>
			</tr>
		</table>
		<table class="inicio">
			<tr>
				<td colspan="8" class="titulos">Cuentas</td>
			</tr>
			<tr>
				<td style="width:5%;" class="saludo1">Tipo</td>
				<td style="width:12%;">
					<select name="tipocta" id="tipocta" onKeyUp="return tabular(event,this)" onChange="validar()">
						<option value="0" <?php if ($_POST['tipocta'] == '0') echo "SELECTED"; ?>>Seleccione</option>
						<option value="1" <?php if ($_POST['tipocta'] == '1') echo "SELECTED"; ?>>Ingreso</option>
						<option value="2" <?php if ($_POST['tipocta'] == '2') echo "SELECTED"; ?>>Gastos</option>
					</select>
				</td>
				<td style="width:10%;" class="saludo1">Cuenta:</td>
				<td style="width:12%;" valign="middle">
					<input type="text" id="cuenta" name="cuenta" style="width:80%;" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="buscacta(event)" value="<?php echo $_POST['cuenta'] ?>" onClick="document.getElementById('cuenta').focus(); document.getElementById('cuenta').select();">
					<input type="hidden" value="" name="bc" id="bc">
					<a href="#" onClick="mypop=window.open('cuentasppto-ventana.php?ti=<?php echo $_POST['tipocta'] ?>','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=700px,height=500px');mypop.focus();">
						<img src="imagenes/buscarep.png" align="absmiddle" border="0">
					</a>
				</td>
				<td>
					<input name="ncuenta" type="text" value="<?php echo $_POST['ncuenta'] ?>" style="width:50%;" readonly>
				</td>
			</tr>
			<tr>
				<td style="width:5%;" class="saludo1">Valor:</td>
				<td style="width:12%;">
					<input name="valor" type="text" value="<?php echo $_POST['valor'] ?>" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)">
				</td>
				<td>
					<input type="button" name="agregar" id="agregar" value="   Agregar   " onClick="agregardetalle()">
					<input type="hidden" value="0" name="agregadet">
				</td>
			</tr>
		</table>

		<?php
		if (!$_POST['oculto']) {
		?>
			<script>
				document.form2.fecha.focus();
			</script>
		<?php
		}
		?>
		<?php
		//**** busca cuenta
		if ($_POST['bc'] != '') {
			$nresul = buscacuentapres($_POST['cuenta'], $_POST['tipocta']);
			if ($nresul != '') {
				$_POST['ncuenta'] = $nresul;
		?>
				<script>
					document.getElementById('valor').focus();
					document.getElementById('valor').select();
				</script>
			<?php
			} else {
				$_POST['ncuenta'] = "";
			?>
				<script>
					alert("Cuenta Incorrecta");
					document.form2.cuenta.focus();
				</script>
		<?php
			}
		}
		?>
		<div class="subpantallac2" style="height:44.8%; width:99.6%; overflow-x:hidden;">
			<table class="inicio" width="99%">
				<tr>
					<td class="titulos" colspan="5">Detalle Comprobantes </td>
				</tr>
				<tr>
					<td class="titulos2">Cuenta</td>
					<td class="titulos2">Nombre Cuenta</td>
					<td class="titulos2">Ingresos</td>
					<td class="titulos2">Gastos</td>
					<td class="titulos2"><img src="imagenes/del.png"><input type='hidden' name='elimina' id='elimina'></td>
				</tr>
				<?php
				if ($_POST['import'] == 1) {
					unset($_POST['dcuentas'][$posi]);
					unset($_POST['dncuentas'][$posi]);
					unset($_POST['dgastos'][$posi]);
					unset($_POST['dingresos'][$posi]);
					$_POST['dcuentas'] = is_array($_POST['dcuentas']) ? array_values($_POST['dcuentas']) : null;
					$_POST['dncuentas'] = is_array($_POST['dncuentas']) ? array_values($_POST['dncuentas']) : null;
					$_POST['dgastos'] = is_array($_POST['dgastos']) ? array_values($_POST['dgastos']) : null;
					$_POST['dingresos'] = is_array($_POST['dingresos']) ? array_values($_POST['dingresos']) : null;
					if (is_uploaded_file($_FILES['archivotexto']['tmp_name'])) {
						$archivo = App\Storage::temporaryCopy(fopen($_FILES['archivotexto']['tmp_name'], 'rb'), $_FILES['archivotexto']['name']);
						$archivoF = $archivo;
						if (is_file($archivoF)) {
							//echo "El archivo se subio correctamente ";
							$subio = 1;
						}
					}

					$objPHPExcel = PHPExcel_IOFactory::load("$archivo");
					foreach ($objPHPExcel->getWorksheetIterator() as $worksheet) {
						$worksheetTitle     = $worksheet->getTitle();
						$highestRow         = $worksheet->getHighestRow(); // e.g. 10
						$highestColumn      = $worksheet->getHighestColumn(); // e.g 'F'
						$highestColumnIndex = PHPExcel_Cell::columnIndexFromString($highestColumn);
						$nrColumns = ord($highestColumn) - 64;


						for ($row = 3; $row <= $highestRow; ++$row) {
							echo "<tr class='$co'>";
							$cell = $worksheet->getCellByColumnAndRow(0, $row);
							$val1 = trim($cell->getValue());
							//$val1 = str_replace(".", "",$val1);
							$cell = $worksheet->getCellByColumnAndRow(1, $row);
							$val2 = mb_convert_encoding($cell->getValue(), 'ISO-8859-1');

							$cell = $worksheet->getCellByColumnAndRow(2, $row);
							$val3 = $cell->getValue();
							$cell = $worksheet->getCellByColumnAndRow(3, $row);
							$val4 = $cell->getValue();

							$_POST['dcuentas'][] = $val1;
							$_POST['dncuentas'][] = $val2;
							if ($val3 == '' || $val3 == '0') {
								$_POST['dingresos'][] = 0;
							} else {
								$_POST['dingresos'][] = $val3;
							}
							if ($val4 == '' || $val4 == '0') {
								$_POST['dgastos'][] = 0;
							} else {
								$_POST['dgastos'][] = $val4;
							}
						}
					}
				?>
					<script>
						document.form2.import.value = 2;
					</script>
				<?php
				}

				if ($_POST['elimina'] != '') {
					//echo "<TR><TD>ENTROS :".$_POST[elimina]."</TD></TR>";
					$posi = $_POST['elimina'];
					$cuentagas = 0;
					$cuentaing = 0;
					$diferencia = 0;
					unset($_POST['dcuentas'][$posi]);
					unset($_POST['dncuentas'][$posi]);
					unset($_POST['dgastos'][$posi]);
					unset($_POST['dingresos'][$posi]);
					$_POST['dcuentas'] = is_array($_POST['dcuentas']) ? array_values($_POST['dcuentas']) : null;
					$_POST['dncuentas'] = is_array($_POST['dncuentas']) ? array_values($_POST['dncuentas']) : null;
					$_POST['dgastos'] = is_array($_POST['dgastos']) ? array_values($_POST['dgastos']) : null;
					$_POST['dingresos'] = is_array($_POST['dingresos']) ? array_values($_POST['dingresos']) : null;
				}
				if ($_POST['agregadet'] == '1') {
					$cuentagas = 0;
					$cuentaing = 0;
					$diferencia = 0;
					$_POST['dcuentas'][] = $_POST['cuenta'];
					$_POST['dncuentas'][] = $_POST['ncuenta'];
					if ($_POST['tipocta'] == '1') {
						$_POST['dgastos'][] = 0;
						$_POST['dingresos'][] = $_POST['valor'];
						echo "hola1";
					}
					if ($_POST['tipocta'] == '2') {
						echo "hola2";
						$_POST['dingresos'][] = 0;
						$_POST['dgastos'][] = $_POST['valor'];
					}
					$_POST['agregadet'] = 0;
				?>
					<script>
						//document.form2.cuenta.focus();	
						document.form2.cuenta.value = "";
						document.form2.ncuenta.value = "";
						document.form2.tipo.select();
					</script>
				<?php
				}
				for ($x = 0; $x < count((array) $_POST['dcuentas']); $x++) {
					$sqlr = "select tipo from pptocuentas where cuenta='" . $_POST['dcuentas'][$x] . "' and vigencia=$_POST[vigencia]";
					// echo $sqlr;
					$res = mysql_query($sqlr, $linkbd);
					$row = mysql_fetch_row($res);
					if ($row[0] == 'Auxiliar') {
						echo "<tr>
					<td class='saludo2'>
						<input name='dcuentas[]' value='" . $_POST['dcuentas'][$x] . "' type='text' size='20' readonly>
					</td>
					<td class='saludo2'>
						<input name='dncuentas[]' value='" . $_POST['dncuentas'][$x] . "' type='text' size='100' readonly>
					</td>
					<td class='saludo2'>
						<input name='dingresos[]' value='" . $_POST['dingresos'][$x] . "' type='text' size='15' readonly>
					</td>
					<td class='saludo2'>
						<input name='dgastos[]' value='" . $_POST['dgastos'][$x] . "' type='text' size='15' onDblClick='llamarventana(this,$x)' readonly>
					</td>
					<td class='saludo2'>
						<a href='#' onclick='eliminar($x)'><img src='imagenes/del.png'></a>
					</td>
				</tr>";

						$cred = $vc[$x] * 1;
						$gas = $_POST['dgastos'][$x];
						$ing = $_POST['dingresos'][$x];
						//		 $cred=number_format($cred,2,".","");
						//	 $deb=number_format($deb,2,".","");
						$gas = $gas;
						$ing = $ing;
						$cuentagas = $cuentagas + $gas;
						$cuentaing = $cuentaing + $ing;
						$_POST['cuentagas2'] = $cuentagas;
						$_POST['cuentaing2'] = $cuentaing;
						$diferencia = $cuentaing - $cuentagas;
						$total = number_format((float) ($total ?? 0), 2);
						$_POST['diferencia'] = number_format((float) ($diferencia ?? 0), 2);
						$_POST['cuentagas'] = number_format((float) ($cuentagas ?? 0), 2);
						$_POST['cuentaing'] = number_format((float) ($cuentaing ?? 0), 2);
					}
					//		 
					//echo $cuentagas."<br>";
					//echo $cuentaing."<br>";
				}
				$resultado = convertir($_POST['cuentaing2']);
				$_POST['letras'] = $resultado . " Pesos";
				echo "<tr><td >Diferencia:</td><td colspan='1'><input id='diferencia' name='diferencia' value='$_POST[diferencia]' readonly></td><td class='saludo1'><input name='cuentaing' id='cuentaing' value='$_POST[cuentaing]' readonly><input name='cuentaing2' id='cuentaing2' value='$_POST[cuentaing2]' type='hidden'></td><td class='saludo1'><input id='cuentagas' name='cuentagas' value='$_POST[cuentagas]' readonly><input id='cuentagas2' name='cuentagas2' value='$_POST[cuentagas2]' type='hidden'><input id='letras' name='letras' value='$_POST[letras]' type='hidden'></td></tr>";
				?>
			</table>
		</div>
	</form>
	<?php
	//***************PARTE PARA INSERTAR Y ACTUALIZAR LA INFORMACION
	$oculto = $_POST['oculto'];
	if ($_POST['oculto'] == '2') {
		$linkbd = conectar_bd();
		if ($_POST['acuerdo'] != "") {
			$nr = "1";
			preg_match("#([0-9]{1,2})\\/([0-9]{1,2})\\/([0-9]{2,4})#m", $_POST['fecha'], $fecha);
			$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];

			//echo "Click:$_POST[fin]";
			//***modificacion del acuerdo 
			if ($_POST['fin'] == '1' && ($_POST['valorac2'] == $_POST['cuentaing2'] && $_POST['valorac2'] == $_POST['cuentagas2'])) //**** si esta completa y finalizado
			{
				$sqlr = "update pptoacuerdos set estado='F' where id_acuerdo='" . $_POST['acuerdo'] . "'";
				//echo "sqlr:".$sqlr;
				mysql_query($sqlr, $linkbd);

				//echo $sqlr;
				echo "<table  class='inicio'><tr><td class='saludo1'><center>Se ha Actualizado el Presupuesto a la cuenta " . $_POST['dcuentas'][$x] . " con Exito</center></td></tr></table>";
				echo "<script>document.form2.acuerdo.value='';</script>";
				echo "<script>document.form2.fecha.focus();</script>";
			}
			if ($_POST['fin'] != '1')  //***** si no esta finalizado guardado provisionalmente 	
			{
				$sqlr = "update pptoacuerdos set estado='S' where id_acuerdo='" . $_POST['acuerdo'] . "'";
				//echo "sqlr:".$sqlr;
				mysql_query($sqlr, $linkbd);
				echo "<table  class='inicio'><tr><td class='saludo1'><center>Se ha Actualizado el Presupuesto a la cuenta " . $_POST['dcuentas'][$x] . " con Exito</center></td></tr></table>";
				echo "<script>document.form2.acuerdo.value='';</script>";
				echo "<script>document.form2.fecha.focus();</script>";
			}

			///***********insercion de las cuentas al ppto inicial
			switch ($_POST['tipomov']) {
				case 1:

					for ($x = 0; $x < count((array) $_POST['dcuentas']); $x++) {
						if ($_POST['tipocta'] == '1') {
							$valores = $_POST['dingresos'][$x];
						} else if ($_POST['tipocta'] == '2') {
							$valores = $_POST['dgastos'][$x];
						} else {
							if ($_POST['dingresos'][$x] != '0') {
								$valores = $_POST['dingresos'][$x];
							} else {
								$valores = $_POST['dgastos'][$x];
							}
						}
						$sqlr = "delete from pptocuentaspptoinicial where cuenta='" . $_POST['dcuentas'][$x] . "' and (pptocuentaspptoinicial.vigencia=" . $vigusu . " or pptocuentaspptoinicial.vigenciaf=" . $vigusu . ")";
						//echo $sqlr;
						mysql_query($sqlr, $linkbd);
						//*** eliminar anteriores registros para crear el nuevo ppto inicial de la vigencia		
						$sqlr = "INSERT INTO pptocuentaspptoinicial (cuenta,fecha,vigencia,valor,estado,pptodef,saldos,saldoscdprp,id_acuerdo,vigenciaf)VALUES ('" . $_POST['dcuentas'][$x] . "','" . $fechaf . "','$_POST[vigencia]', '$valores','S','$valores','$valores','$valores','$_POST[acuerdo]','$vigusu')";
						//echo $sqlr;
						if (!mysql_query($sqlr, $linkbd)) {
							echo "<script>alert('ERROR EN LA CREACION DEL PRESUPUESTO INICIAL');document.form2.fecha.focus();</script>";
						} else {
							echo "<table  class='inicio'><tr><td class='saludo1'><center>Se ha almacenado el presupuesto inicial de la cuenta " . $_POST['dcuentas'][$x] . " con Exito</center></td></tr></table>";
							echo "<script>document.form2.acuerdo.value='';</script>";
							echo "<script>document.form2.fecha.focus();</script>";
						}
						$sqlr = "update pptocuentas set pptoinicial=$valores where cuenta='" . $_POST['dcuentas'][$x] . "' and vigencia='$_POST[vigencia]'";
						mysql_query($sqlr, $linkbd);
					}   //****for
					break;
			} //****switch
		} //***if de acuerdo   
		else {
			echo "<table  class='inicio'><tr><td class='saludo1'><center>Falta informacion para Crear el Proceso</center></td></tr></table>";
			echo "<script>document.form2.fecha.focus();</script>";
		}
	} //*** if de control de guardado
	?>
	</div>
	</div>
</body>

</html>
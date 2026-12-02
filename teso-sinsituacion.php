<?php //V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
require "conversor.php";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
?>
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 SAS - Tesoreria</title>

	<script>
		function buscacta(e) {
			if (document.form2.cuenta.value != "") {
				document.form2.bc.value = '1';
				document.form2.submit();
			}
		}
	</script>
	<script language="JavaScript1.2">
		function validar() {
			document.form2.submit();
		}
	</script>
	<script>
		function buscater(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bt.value = '1';
				document.form2.submit();
			}
		}
	</script>
	<script>
		function agregardetalle() {
			if (document.form2.codingreso.value != "" && document.form2.valor.value > 0) {
				document.form2.agregadet.value = 1;
				//			document.form2.chacuerdo.value=2;
				document.form2.submit();
			} else {
				alert("Falta informacion para poder Agregar");
			}
		}
	</script>
	<script>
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
	</script>
	<script>
		//************* genera reporte ************
		//***************************************
		function guardar() {
			ingresos2 = document.getElementsByName('dcoding[]');
			if (document.form2.fecha.value != '' && ingresos2.length > 0 && document.form2.cc.value != '') {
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
			document.location.href = "teso-editasinsituacion.php?idrecaudo=" + document.getElementById('idcomp').value;
		}
	</script>
	<script>
		function pdf() {
			document.form2.action = "teso-pdfssf.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
	</script>
	<script>
		function buscater(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bt.value = '1';
				document.form2.submit();
			}
		}
	</script>
	<script>
		function buscaing(e) {
			if (document.form2.codingreso.value != "") {
				document.form2.bin.value = '1';
				document.form2.submit();
			}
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
			<button type="button" onclick="location.href='teso-sinsituacion.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='teso-buscasinsituacion.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" <?php if ($_POST['oculto'] == 2) { ?> onClick="pdf()" <?php } ?> disabled class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<tr>
		<td colspan="3" class="tablaprin" align="center">
			<?php
			//$vigencia=date(Y);
			$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
			?>
			<?php
			//*********** 11050501	CAJA PRINCIPAL esta es la cuenta que va a credito en todas las consignacones
			if (!$_POST['oculto']) {
				$check1 = "checked";
				$fec = date("d/m/Y");
				$_POST['vigencia'] = $vigusu;
				$linkbd = conectar_bd();
				$sqlr = "select VALOR_INICIAL from dominios where dominio='CUENTA_CAJA' where VALOR_FINAL='S'";
				$res = mysql_query($sqlr, $linkbd);
				while ($row = mysql_fetch_row($res)) {
					$_POST['cuentacaja'] = $row[0];
				}
				/*$sqlr="select max(numerotipo) from comprobante_cab where tipo_comp='2' and EXTRACT(YEAR FROM fecha)=".$_SESSION["vigencia"];
	$res=mysql_query($sqlr,$linkbd);
	$consec=0;
	while($r=mysql_fetch_row($res))
	 {
	  $consec=$r[0];	  
	 }
	 $consec+=1;*/
				$sqlr = "select max(id_recaudo) from tesossfingreso_cab ";
				$res = mysql_query($sqlr, $linkbd);
				$consec = 0;
				while ($r = mysql_fetch_row($res)) {
					$consec = $r[0];
				}
				$consec += 1;
				$_POST['idcomp'] = $consec;
				$fec = date("d/m/Y");
				$_POST['fecha'] = $fec;
				$_POST['valor'] = 0;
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
				<?php
				//***** busca tercero
				if ($_POST['bt'] == '1') {
					$nresul = buscatercero($_POST['tercero']);
					if ($nresul != '') {
						$_POST['ntercero'] = $nresul;
					} else {
						$_POST['ntercero'] = "";
					}
				}
				//******** busca ingreso *****
				//***** busca tercero
				if ($_POST['bin'] == '1') {
					$nresul = buscaingresossf($_POST['codingreso']);
					if ($nresul != '') {
						$_POST['ningreso'] = $nresul;
					} else {
						$_POST['ningreso'] = "";
					}
				}

				?>


				<table class="inicio" align="center">
					<tr>
						<td style="width:95% " class="titulos" colspan="2"> Ingresos Sin Situacion de Fondos - SSF</td>
						<td style="width:5%" class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
					</tr>
					<tr>
						<td style="width:75%;">
							<table>
								<tr>
									<td style="width:7%;" class="saludo1">Numero Ingreso:</td>
									<td style="width:3%;">
										<input name="idcomp" id="idcomp" type="text" style="width:40%" value="<?php echo $_POST['idcomp'] ?>" onKeyUp="return tabular(event,this) " readonly>
									</td>
									<td style="width:5%;" class="saludo1">Fecha:</td>
									<td style="width:10%">
										<input name="fecha" type="text" id="fc_1198971545" title="DD/MM/YYYY" style="width:60%" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10">
										<a href="#" onClick="displayCalendarFor('fc_1198971545');"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a>
									</td>
									<td style="width:5%;" class="saludo1">Vigencia:</td>
									<td style="width:5%">
										<input type="text" id="vigencia" name="vigencia" style="width:30%" onKeyPress="javascript:return solonumeros(event)"
											onKeyUp="return tabular(event,this)" value="<?php echo $_POST['vigencia'] ?>" onClick="document.getElementById('tipocta').focus();document.getElementById('tipocta').select();" readonly>
									</td>
								</tr>
								<tr>
									<td style="width:7%;" class="saludo1">Concepto Ingreso:</td>
									<td colspan="5">
										<input name="concepto" type="text" value="<?php echo $_POST['concepto'] ?>" style="width:100%" onKeyUp="return tabular(event,this)">
									</td>
								</tr>
								<tr>
									<td style="width:7%;" class="saludo1">NIT: </td>
									<td style="width:3%;">
										<input name="tercero" type="text" value="<?php echo $_POST['tercero'] ?>" style="width:85%" onKeyUp="return tabular(event,this)" onBlur="buscater(event)">
										<a href="#" onClick="mypop=window.open('terceros-ventana.php?ti=1','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=700px,height=500px');mypop.focus();"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a>
									</td>



									<td class="saludo1">Contribuyente:</td>
									<td colspan="3">
										<input type="text" id="ntercero" name="ntercero" value="<?php echo $_POST['ntercero'] ?>" style="width:100%" onKeyUp="return tabular(event,this) " readonly>
										<input type="hidden" value="0" name="bt">
										<input type="hidden" id="cb" name="cb" value="<?php echo $_POST['cb'] ?>">
										<input type="hidden" id="ct" name="ct" value="<?php echo $_POST['ct'] ?>">
										<input type="hidden" value="1" name="oculto" id="oculto">
									</td>
								</tr>



								<tr>
									<td style="width:7%;" class="saludo1">Cod Ingreso SSF:</td>
									<td style="width:3%;">
										<input type="text" id="codingreso" name="codingreso" value="<?php echo $_POST['codingreso'] ?>" style="width:85%" onKeyUp="return tabular(event,this)" onBlur="buscaing(event)">
										<a href="#" onClick="mypop=window.open('ingresossf-ventana.php?ti=I&modulo=4','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=700px,height=500px');mypop.focus();"><img src="imagenes/buscarep.png" align="absmiddle" border="0"> </a>
										<input type="hidden" value="0" name="bin">
									</td>
									<td colspan="4">
										<input name="ningreso" type="text" id="ningreso" value="<?php echo $_POST['ningreso'] ?>" style="width:100%" readonly>
									</td>
								</tr>
								<tr>
									<td style="width:7%;" class="saludo1">Centro Costo:</td>
									<td style="width:3%;">
										<select name="cc" onChange="validar()" onKeyUp="return tabular(event,this)">
											<option value="">Seleccione ...</option>
											<?php
											$linkbd = conectar_bd();
											$sqlr = "select *from centrocosto where estado='S'";
											$res = mysql_query($sqlr, $linkbd);
											while ($row = mysql_fetch_row($res)) {
												echo "<option value=$row[0] ";
												$i = $row[0];

												if ($i == $_POST['cc']) {
													echo "SELECTED";
												}
												echo ">" . $row[0] . " - " . $row[1] . "</option>";
											}
											?>
										</select>
									</td>
									<td class="saludo1">Valor:</td>
									<td>
										<input type="text" id="valor" name="valor" value="<?php echo $_POST['valor'] ?>" style="width:50%" onKeyUp="return tabular(event,this)">
										<input type="button" name="agregact" value="Agregar" onClick="agregardetalle()">
										<input type="hidden" value="0" name="agregadet">
									</td>
								</tr>
							</table>
						</td>
						<td colspan="2" style="width:25%; background:url(imagenes/siglas.png); background-repeat:no-repeat; background-position:right; background-size: 100% 100%;"></td>
					</tr>
				</table>
				<?php
				//***** busca tercero
				if ($_POST['bt'] == '1') {
					$nresul = buscatercero($_POST['tercero']);
					if ($nresul != '') {
						$_POST['ntercero'] = $nresul;
				?>
						<script>
							document.getElementById('codingreso').focus();
							document.getElementById('codingreso').select();
						</script>
					<?php
					} else {
						$_POST['ntercero'] = "";
					?>
						<script>
							alert("Tercero Incorrecto o no Existe")
							document.form2.tercero.focus();
						</script>
					<?php
					}
				}
				//*** ingreso
				if ($_POST['bin'] == '1') {
					$nresul = buscaingresossf($_POST['codingreso']);
					if ($nresul != '') {
						$_POST['ningreso'] = $nresul;
					?>
						<script>
							document.getElementById('valor').focus();
							document.getElementById('valor').select();
						</script>
					<?php
					} else {
						$_POST['codingreso'] = "";
					?>
						<script>
							alert("Codigo Ingresos Incorrecto");
							document.form2.codingreso.focus();
						</script>
				<?php
					}
				}
				?>

				<div class="subpantalla">
					<table class="inicio">
						<tr>
							<td colspan="4" class="titulos">Detalle Ingresos Sin Situacion de Fondos</td>
						</tr>
						<tr>
							<td class="titulos2">Codigo</td>
							<td class="titulos2">Ingreso</td>
							<td class="titulos2">Valor</td>
							<td class="titulos2">
								<img src="imagenes/del.png">
								<input type='hidden' name='elimina' id='elimina'>
							</td>
						</tr>
						<?php
						if ($_POST['elimina'] != '') {
							//echo "<TR><TD>ENTROS :".$_POST[elimina]."</TD></TR>";
							$posi = $_POST['elimina'];

							unset($_POST['dcoding'][$posi]);
							unset($_POST['dncoding'][$posi]);
							unset($_POST['dvalores'][$posi]);
							$_POST['dcoding'] = is_array($_POST['dcoding']) ? array_values($_POST['dcoding']) : null;
							$_POST['dncoding'] = is_array($_POST['dncoding']) ? array_values($_POST['dncoding']) : null;
							$_POST['dvalores'] = is_array($_POST['dvalores']) ? array_values($_POST['dvalores']) : null;
						}
						if ($_POST['agregadet'] == '1') {
							$_POST['dcoding'][] = $_POST['codingreso'];
							$_POST['dncoding'][] = $_POST['ningreso'];
							$_POST['dvalores'][] = $_POST['valor'];
							$_POST['agregadet'] = 0;
						?>
							<script>
								//document.form2.cuenta.focus();	
								document.form2.codingreso.value = "";
								document.form2.valor.value = "";
								document.form2.ningreso.value = "";
								document.form2.codingreso.select();
								document.form2.codingreso.focus();
							</script>


						<?php
						}
						$_POST['totalc'] = 0;
						for ($x = 0; $x < count((array) $_POST['dcoding']); $x++) {
							echo "<tr>
		 		<td style='width:5%;' class='saludo1'>
		 			<input name='dcoding[]' value='" . $_POST['dcoding'][$x] . "' style='width:100%;' type='text' >
		 		</td>
		 		<td style='width:80%;' class='saludo1'>
		 			<input name='dncoding[]' value='" . $_POST['dncoding'][$x] . "' style='width:100%;' type='text' >
		 		</td>
		 		<td class='saludo1'>
		 			<input name='dvalores[]' value='" . $_POST['dvalores'][$x] . "' type='text' >
		 		</td>
		 		<td class='saludo1'>
		 			<a href='#' onclick='eliminar($x)'>
		 			<img src='imagenes/del.png'></a>
		 		</td>
		 	</tr>";
							$_POST['totalc'] = $_POST['totalc'] + $_POST['dvalores'][$x];
							$_POST['totalcf'] = number_format((float) ($_POST['totalc'] ?? 0), 2);
						}
						$resultado = convertir($_POST['totalc']);
						$_POST['letras'] = $resultado . " Pesos";
						echo "<tr>
		 		<td style='width:5%;'>
		 		</td>
		 		<td style='width:80%;' class='saludo2'>Total</td>
		 		<td class='saludo1'>
		 			<input name='totalcf' type='text' value='$_POST[totalcf]'>
		 			<input name='totalc' type='hidden' value='$_POST[totalc]'>
		 		</td>
		 	</tr>
		 	<tr>
		 		<td style='width:5%;' class='saludo1'>Son:</td>
		 		<td >
		 			<input name='letras' type='text' value='$_POST[letras]' style='width:100%;'>
		 		</td>
		 	</tr>";
						?>
					</table>
				</div>
				<?php
				if ($_POST['oculto'] == '2') {
					$linkbd = conectar_bd();
					preg_match("#([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})#", $_POST['fecha'], $fecha);
					$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
					//*********************CREACION DEL COMPROBANTE CONTABLE ***************************
					//***busca el consecutivo del comprobante contable
					$consec = 0;
					$sqlr = "select max(numerotipo) from comprobante_cab where tipo_comp='20' ";
					//echo $sqlr;
					$res = mysql_query($sqlr, $linkbd);
					while ($r = mysql_fetch_row($res)) {
						$consec = $r[0];
					}
					$consec += 1;
					//***cabecera comprobante
					$sqlr = "insert into comprobante_cab (numerotipo,tipo_comp,fecha,concepto,total,total_debito,total_credito,diferencia,estado) values ($consec,20,'$fechaf','" . strtoupper($_POST['concepto']) . "',0,$_POST[totalc],$_POST[totalc],0,'1')";
					mysql_query($sqlr, $linkbd);
					$idcomp = mysql_insert_id();
					echo "<input type='hidden' name='ncomp' value='$idcomp'>";
					$sqlr = "insert into  pptocomprobante_cab (numerotipo,tipo_comp,fecha,concepto,vigencia,total_debito,total_credito,diferencia,estado) values($consec,21,'$fechaf','INGRESOS SSF $_POST[concepto]',$_POST[vigencia],0,0,0,'$_POST[estadoc]')";
					mysql_query($sqlr, $linkbd);
					//******************* DETALLE DEL COMPROBANTE CONTABLE *********************
					for ($x = 0; $x < count((array) $_POST['dcoding']); $x++) {
						//***** BUSQUEDA INGRESO ********
						$sqlri = "Select * from tesoingresossf_det where codigo='" . $_POST['dcoding'][$x] . "' and vigencia=$vigusu";
						$res2 = mysql_query($sqlri, $linkbd);
						//	echo "$sqlri <br>";	    
						while ($row2 = mysql_fetch_row($res2)) {
							//**** busqueda concepto contable*****		
							$sq = "select fechainicial from conceptoscontables_det where codigo='" . $row2[2] . "' and modulo='4' and tipo='IS' and fechainicial<'$fechaf' and cuenta!='' order by fechainicial asc";
							$re = mysql_query($sq, $linkbd);
							while ($ro = mysql_fetch_assoc($re)) {
								$_POST['fechacausa'] = $ro["fechainicial"];
							}
							$sqlri = "Select * from conceptoscontables_det where codigo='" . $row2[2] . "' and modulo=4 and tipo='IS' and fechainicial='" . $_POST['fechacausa'] . "'";
							$resi = mysql_query($sqlri, $linkbd);
							//	echo "$sqlri <br>";	    
							while ($rowi = mysql_fetch_row($resi)) {
								if ($rowi[7] == 'S') {
									$valorcred = $_POST['dvalores'][$x];
									$valordeb = 0;
									$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('20 $consec','" . $rowi[4] . "','" . $_POST['tercero'] . "','" . $_POST['cc'] . "','Ingreso sin Situacion de Fondos " . strtoupper($_POST['dncoding'][$x]) . "',''," . $valordeb . "," . $valorcred . ",'1','" . $_POST['vigencia'] . "')";
									mysql_query($sqlr, $linkbd);
									//					echo "<br>".$sqlr;
								}
								if ($rowi[6] == 'S') {
									$valordeb = $_POST['dvalores'][$x];
									$valorcred = 0;
									$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('20 $consec','" . $rowi[4] . "','" . $_POST['tercero'] . "','" . $_POST['cc'] . "','Ingreso sin Situacion de Fondos " . strtoupper($_POST['dncoding'][$x]) . "',''," . $valordeb . "," . $valorcred . ",'1','" . $_POST['vigencia'] . "')";
									mysql_query($sqlr, $linkbd);
									//			echo "<br>".$sqlr;
									$vi = $_POST['dvalores'][$x];
								}
							}
							//			$sqlr="update pptocuentaspptoinicial  set ingresos=ingresos+".$vi." where cuenta =".$rowi[5]."";
							//mysql_query($sqlr,$linkbd);	
							//****creacion documento presupuesto ingresos
							//		  $sqlr="insert into pptoingtranppto (cuenta,idrecibo,valor,vigencia) values('$rowi[5]',$consec,$vi,'".$_SESSION[vigencia]."')";
							// mysql_query($sqlr,$linkbd);				  
						}
					}
					//************ insercion de cabecera recaudos ************
					$sqlr = "insert into tesossfingreso_cab (idcomp,fecha,vigencia,concepto,tercero,cc,valortotal,estado) values($idcomp,'$fechaf','" . $vigusu . "','" . strtoupper($_POST['concepto']) . "','$_POST[tercero]','$_POST[cc]','$_POST[totalc]','S')";
					mysql_query($sqlr, $linkbd);
					$idrec = mysql_insert_id();
					//echo "Conc: $sqlr <br>";
					//************** insercion de consignaciones **************
					for ($x = 0; $x < count((array) $_POST['dcoding']); $x++) {
						$sqlr = "insert into tesossfingreso_det (id_recaudo,ingreso,valor,estado) values($idrec,'" . $_POST['dcoding'][$x] . "'," . $_POST['dvalores'][$x] . ",'S')";
						if (!mysql_query($sqlr, $linkbd)) {
							echo "
									<script>
										despliegamodalm('visible','2','Manejador de Errores de la Clase BD No se pudo ejecutar la petición');
										document.getElementById('valfocus').value='2';
									</script>";
						} else {
							$sqlri = "Select * from tesoingresossf_det where codigo='" . $_POST['dcoding'][$x] . "' and vigencia='$vigusu'";
							$resi = mysql_query($sqlri, $linkbd);
							//	echo "$sqlri <br>";	    
							while ($rowi = mysql_fetch_row($resi)) {
								$vi = $_POST['dvalores'][$x];
								$sqlr = "update pptocuentaspptoinicial  set ingresos=ingresos+" . $vi . " where cuenta ='" . $rowi[5] . "' AND VIGENCIA='" . $vigusu . "'";
								mysql_query($sqlr, $linkbd);
								//****creacion documento presupuesto ingresos
								$sqlr = "insert into pptoingssf (cuenta,idrecibo,valor,vigencia) values('$rowi[5]',$idrec,$vi,'" . $vigusu . "')";
								mysql_query($sqlr, $linkbd);
								if ($row2[5] != "" && $vi > 0) {
									$sqlr = "insert into  pptocomprobante_det (cuenta,tercero,detalle,valdebito,valcredito,estado,vigencia,tipo_comp,numerotipo,tipomovimiento,uniejecutora,doc_receptor,fecha) values('" . $rowi[5] . "','" . $_POST['tercero'] . "','INGRESOS SSF'," . $vi . ",0,'$_POST[estadoc]','$_POST[vigencia]',21,$_POST[idcomp],'1','1','','$fechaf')";
									mysql_query($sqlr, $linkbd);
								}
							}
							echo "<script>despliegamodalm('visible','1','Se ha almacenado la Liquidacion con Exito');</script>";
				?>
							<script>
								document.form2.numero.value = "";
								document.form2.valor.value = 0;
							</script>
				<?php
						}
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
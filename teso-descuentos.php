<?php //V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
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
	<title>IDEAL 10 SAS - Tesoreria</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		//Pop-it menu- By Dynamic Drive
		//For full source code and more DHTML scripts, visit http://www.dynamicdrive.com
		//This credit MUST stay intact for use
		var linksets = new Array()
		var linkset2 = new Array()
		linksets = '<?php echo $_SESSION['linkset'][0]; ?>';
		linkset2[0] = linksets;
		//alert("mensaje"+linkset2[0]);
		linksets = '<?php echo $_SESSION['linkset'][1]; ?>';
		linkset2[1] = linksets
		linksets = '<?php echo $_SESSION['linkset'][2]; ?>'
		linkset2[2] = linksets
		linksets = '<?php echo $_SESSION['linkset'][3]; ?>'
		linkset2[3] = linksets
		linksets = '<?php echo $_SESSION['linkset'][4]; ?>'
		linkset2[4] = linksets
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
	</script>
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='teso-ingresos.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="document.form2.submit();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='teso-buscaingresos.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<tr>
		<td colspan="3" class="tablaprin" align="center">
			<?php
			$vigencia = date('Y');
			?>
			<?php
			if (!$_POST['oculto']) {
				$fec = date("d/m/Y");
				$_POST['fecha'] = $fec;
				$_POST['tipo'] = 'S';
				$_POST['valoradicion'] = 0;
				$_POST['valorreduccion'] = 0;
				$_POST['valortraslados'] = 0;
				$_POST['valor'] = 0;
			}
			?>

			<form name="form2" method="post" action="">
				<?php //**** busca cuenta
				if ($_POST['bc'] != '') {
					$nresul = buscacuentapres($_POST['cuenta'], 1);
					if ($nresul != '') {
						$_POST['ncuenta'] = $nresul;
					} else {
						$_POST['ncuenta'] = "";
					}
				}

				?>

				<table class="inicio" align="center">
					<tr>
						<td class="titulos" colspan="6">Retenciones Pagos</td>
						<td width="112" class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
					</tr>
					<tr>
						<td width="90" class="saludo1">Codigo: </td>
						<td width="180"><input name="codigo" type="text" value="<?php echo $_POST['codigo'] ?>" maxlength="2" size="2" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)"> </td>
						<td width="147" class="saludo1">Nombre Impuesto: </td>
						<td width="644"><input name="nombre" type="text" value="<?php echo $_POST['nombre'] ?>" size="80" onKeyUp="return tabular(event,this)"> </td>
						<td width="73" class="saludo1">Tipo: </td>
						<td><select name="tipo" id="tipo" onChange="validar()">
								<option value="S" <?php if ($_POST['tipo'] == 'S') echo "SELECTED" ?>>Simple</option>
								<option value="C" <?php if ($_POST['tipo'] == 'C') echo "SELECTED" ?>>Compuesto</option>
							</select>
							<input name="oculto" type="hidden" value="1">
						</td>
					</tr>
				</table>
				<?php
				if ($_POST['tipo'] == 'S') //***** SIMPLE
				{
				?>
					<table class="inicio">
						<tr>
							<td colspan="4" class="titulos">Detalle Retencion Pago</td>
						</tr>
						<tr>
							<td class="saludo1">Concepto Contable:</td>
							<td><select name="concecont" id="concecont">
									<option value="-1">Seleccione ....</option>
									<?php
									$sqlr = "Select * from conceptoscontables  where modulo='4'  order by codigo";
									$resp = mysql_query($sqlr, $link);
									while ($row = mysql_fetch_row($resp)) {
										$i = $row[0];
										echo "<option value=$row[0] ";
										if ($i == $_POST['concecont']) {
											echo "SELECTED";
											$_POST['concecontnom'] = $row[1];
										}
										echo " >" . $row[0] . " - " . $row[3] . " - " . $row[1] . "</option>";
									}
									?>
								</select></td>
						</tr>
						<tr>
							<td class="saludo1">Cuenta presupuestal: </td>
							<td colspan="3" valign="middle"><input type="text" id="cuenta" name="cuenta" size="20" onKeyPress="javascript:return solonumeros(event)"
									onKeyUp="return tabular(event,this)" onBlur="buscacta(event)" value="<?php echo $_POST['cuenta'] ?>" onClick="document.getElementById('cuenta').focus();document.getElementById('cuenta').select();"><input type="hidden" value="" name="bc" id="bc"><a href="#" onClick="mypop=window.open('cuentasppto-ventana.php?ti=<?php echo $_POST['tipocta'] ?>','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=700px,height=500px');mypop.focus();"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a> <input name="ncuenta" type="text" value="<?php echo $_POST['ncuenta'] ?>" size="80" readonly></td>
						</tr>
					</table>
				<?php
				}
				if ($_POST['tipo'] == 'C') //**** COMPUESTO
				{
				?>
					<table class="inicio">
						<tr>
							<td colspan="4" class="titulos">Agregar Detalle Retencion Pago</td>
						</tr>
						<tr>
							<td class="saludo1">Concepto Contable:</td>
							<td><select name="concecont" id="concecont">
									<option value="-1">Seleccione ....</option>
									<?php
									$sqlr = "Select * from conceptoscontables  where modulo='4'  order by codigo";
									$resp = mysql_query($sqlr, $link);
									while ($row = mysql_fetch_row($resp)) {
										$i = $row[0];
										echo "<option value=$row[0] ";
										if ($i == $_POST['concecont']) {
											echo "SELECTED";
											$_POST['concecontnom'] = $row[1];
										}
										echo " >" . $row[0] . " - " . $row[3] . " - " . $row[1] . "</option>";
									}
									?>
								</select></td>
							<td class="saludo1">Cuenta presupuestal: </td>
							<td colspan="3" valign="middle"><input type="text" id="cuenta" name="cuenta" size="20" onKeyPress="javascript:return solonumeros(event)"
									onKeyUp="return tabular(event,this)" onBlur="buscacta(event)" value="<?php echo $_POST['cuenta'] ?>" onClick="document.getElementById('cuenta').focus();document.getElementById('cuenta').select();"><input type="hidden" value="" name="bc" id="bc"><a href="#" onClick="mypop=window.open('cuentasppto-ventana.php?ti=1','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=700px,height=500px');mypop.focus();"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a> <input name="ncuenta" type="text" value="<?php echo $_POST['ncuenta'] ?>" size="80" readonly></td>
						</tr>
						<tr>
							<td class="saludo1">Porcentaje:</td>
							<td><input id="valor" name="valor" type="text" value="<?php echo $_POST['valor'] ?>" onKeyUp="return tabular(event,this)" size="5" onKeyPress="javascript:return solonumeros(event)"> % <input type="button" name="agregar" id="agregar" value="   Agregar   " onClick="agregardetalle()"><input type="hidden" value="0" name="agregadet"></td>
						</tr>
					</table>
					<?php
					//**** busca cuenta
					if ($_POST['bc'] != '') {
						$nresul = buscacuentapres($_POST['cuenta'], 1);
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
					<table class="inicio">
						<tr>
							<td class="titulos" colspan="6">Detalle Retencion Pago</td>
						</tr>
						<tr>
							<td class="titulos2">Cuenta</td>
							<td class="titulos2">Nombre Cuenta</td>
							<td class="titulos2">Concepto</td>
							<td class="titulos2"><img src="imagenes/del.png"><input type='hidden' name='elimina' id='elimina'></td>
						</tr>
						<?php

						if ($_POST['elimina'] != '') {
							$posi = $_POST['elimina'];
							unset($_POST['tcuentas'][$posi]);
							unset($_POST['dcuentas'][$posi]);
							unset($_POST['dncuentas'][$posi]);
							unset($_POST['dccs'][$posi]);
							unset($_POST['dcreditos'][$posi]);
							unset($_POST['ddebitos'][$posi]);
							$_POST['tcuentas'] = is_array($_POST['tcuentas']) ? array_values($_POST['tcuentas']) : null;
							$_POST['dcuentas'] = is_array($_POST['dcuentas']) ? array_values($_POST['dcuentas']) : null;
							$_POST['dncuentas'] = is_array($_POST['dncuentas']) ? array_values($_POST['dncuentas']) : null;
							$_POST['dccs'] = is_array($_POST['dccs']) ? array_values($_POST['dccs']) : null;
							$_POST['dcreditos'] = is_array($_POST['dcreditos']) ? array_values($_POST['dcreditos']) : null;
							$_POST['ddebitos'] = is_array($_POST['ddebitos']) ? array_values($_POST['ddebitos']) : null;
						}

						if ($_POST['agregadet'] == '1') {
							$cuentacred = 0;
							$cuentadeb = 0;
							$diferencia = 0;
							$_POST['tcuentas'][] = 'N';
							$_POST['dcuentas'][] = $_POST['cuenta'];
							$_POST['dncuentas'][] = $_POST['ncuenta'];
							$_POST['dccs'][] = $_POST['cc'];
							if ($_POST['debcred'] == 1) {
								$_POST['dcreditos'][] = 'N';
								$_POST['ddebitos'][] = "S";
							} else {
								$_POST['dcreditos'][] = 'S';
								$_POST['ddebitos'][] = "N";
							}
							$_POST['agregadet'] = 0;
						?>
							<script>
								//document.form2.cuenta.focus();	
								document.form2.cc.select();
								document.form2.cc.value = "";
							</script>
						<?php
						}
						for ($x = 0; $x < count((array) $_POST['dcuentas']); $x++) {
							echo "<tr><td class='saludo2'><input name='tcuentas[]' value='" . $_POST['tcuentas'][$x] . "' type='hidden' ><input name='dcuentas[]' value='" . $_POST['dcuentas'][$x] . "' type='text' size='8' readonly></td><td class='saludo2'><input name='dncuentas[]' value='" . $_POST['dncuentas'][$x] . "' type='text' size='70' readonly></td><td class='saludo2'><input name='ddebitos[]' value='" . $_POST['ddebitos'][$x] . "' type='text' size='3' onDblClick='llamarventanadeb(this,$x)' readonly></td><td class='saludo2'><input name='dcreditos[]' value='" . $_POST['dcreditos'][$x] . "' type='text' size='3' onDblClick='llamarventanacred(this,$x)' readonly></td><td class='saludo2'><a href='#' onclick='eliminar($x)'><img src='imagenes/del.png'></a></td></tr>";
						}
						?>
						<tr></tr>
					</table>
				<?php
				}
				?>
			</form>
			<?php
			$oculto = $_POST['oculto'];
			if ($_POST['oculto'] == '2') {
				$linkbd = conectar_bd();
				if ($_POST['nombre'] != "") {
					$nr = "1";
					$sqlr = "INSERT INTO centrocosto (id_cc,nombre,estado)VALUES ('$_POST[codigo]','" . mb_convert_encoding($_POST['nombre'], 'ISO-8859-1') . "', '$_POST[estado]')";
					//echo "sqlr:".$sqlr;
					if (!mysql_query($sqlr, $linkbd)) {
						echo "<table><tr><td class='saludo1'><center><font color=blue>Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petici�n: <br><font color=red><b>$sqlr</b></font></p>";
						//	 $e =mysql_error($respquery);
						echo "Ocurri� el siguiente problema:<br>";
						//echo htmlentities($e['message']);
						echo "<pre>";
						///echo htmlentities($e['sqltext']);
						// printf("\n%".($e['offset']+1)."s", "^");
						echo "</pre></center></td></tr></table>";
					} else {
						echo "<table><tr><td class='saludo1'><center><h2>Se ha almacenado con Exito</h2></center></td></tr></table>";
					}
				} else {
					echo "<table><tr><td class='saludo1'><center><H2>Falta informacion para Crear el Centro Costo</H2></center></td></tr></table>";
				}
			}
			?>
		</td>
	</tr>

	</table>
	</div>
	</div>
</body>

</html>
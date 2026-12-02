<?php
require "comun.inc";
require "funciones.inc";
session_start();
//**niveles menu: Administracion (0) - Consultas (1) - Herramientas (2) - Reportes (3)
?>
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 SAS - Servicios publicos</title>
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

		function agregardetalle() {
			if (document.form2.banco.value != "" && document.form2.cb.value != "") {
				document.form2.agregadet.value = 1;
				//			document.form2.chacuerdo.value=2;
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

			if (document.form2.tipop.value != '') {
				if (confirm("Esta Seguro de Guardar")) {
					document.form2.oculto.value = 2;
					document.form2.submit();
					//document.form2.action="pdfcdp.php";
				}
			} else {
				alert('Faltan datos para completar el registro');
				document.form2.tercero.focus();
				document.form2.tercero.select();
			}
		}

		function buscater(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bt.value = '1';
				document.form2.submit();
			}
		}

		function buscar() {
			// alert("dsdd");
			document.form2.buscav.value = '1';
			document.form2.submit();
		}
	</script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'serv']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'serv']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='serv-estratificacion.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="guardar();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onClick="buscar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('serv-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
				$_POST['valoradicion'] = 0;
				$_POST['valorreduccion'] = 0;
				$_POST['valortraslados'] = 0;
				$_POST['valor'] = 0;
			}
			if ($_POST['chacuerdo'] == '2') {
				$_POST['dcuentas'] = [];
				$_POST['dncuetas'] = [];
				$_POST['dingresos'] = [];
				$_POST['dgastos'] = [];
				$_POST['diferencia'] = 0;
				$_POST['cuentagas'] = 0;
				$_POST['cuentaing'] = 0;
			}
			?>

			<form name="form2" method="post" action="">
				<?php if ($_POST['bt'] == '1') {
					$nresul = buscatercero($_POST['tercero']);
					if ($nresul != '') {
						$_POST['ntercero'] = $nresul;
					} else {
						$_POST['ntercero'] = "";
					}
				}

				?>
				<?php
				if ($_POST['buscav'] == '1') {
					$_POST['dcuentas'] = [];
					$_POST['dncuentas'] = [];
					$_POST['dtcuentas'] = [];
					$_POST['dvalores'] = [];

					$linkbd = conectar_bd();
					$sqlr = "select *from tesopredios where cedulacatastral=" . $_POST['codcat'] . " ";
					//echo "s:$sqlr";
					$res = mysql_query($sqlr, $linkbd);
					while ($row = mysql_fetch_row($res)) {
						//$_POST[vigencia]=$row[0];
						$_POST['catastral'] = $row[0];
						$_POST['propietario'] = $row[6];
						$_POST['documento'] = $row[5];
						$_POST['direccion'] = $row[7];
						$_POST['ha'] = $row[8];
						$_POST['mt2'] = $row[9];
						$_POST['areac'] = $row[10];
						$_POST['avaluo'] = number_format((float) ($row[11] ?? 0), 2);
						$_POST['tipop'] = $row[14];
						if ($_POST['tipop'] == 'urbano')
							$_POST['estrato'] = $row[15];
						else
							$_POST['rangos'] = $row[15];
						// $_POST[dcuentas][]=$_POST[estrato];		
						$_POST['dtcuentas'][] = $row[1];
						$_POST['dvalores'][] = $row[5];
						$_POST['buscav'] = "";
					}
					// echo "dc:".$_POST[dcuentas];
				}
				?>
				<table class="inicio" align="center">
					<tr>
						<td class="titulos" colspan="3">.: Estratificar Predios</td>
						<td width="72" class="cerrar"><a href="serv-principal.php">Cerrar</a></td>
					</tr>

					<tr>
						<td width="128" class="saludo1">Codigo Catastral:</td>
						<td width="833"><input id="codcat" type="text" name="codcat" size="20" onKeyUp="return tabular(event,this)" onBlur="buscar(event)" value="<?php echo $_POST['codcat'] ?>" onClick="document.getElementById('tercero').focus();document.getElementById('tercero').select();"><input type="hidden" value="0" name="bt"> <input type="hidden" name="chacuerdo" value="1"><input type="hidden" value="1" name="oculto"> <input type="hidden" value="<?php echo $_POST['buscav'] ?>" name="buscav"><input type="button" name="buscarb" id="buscarb" value="   Buscar   " onClick="buscar()"></td>
					</tr>
				</table>
				<table class="inicio">
					<tr>
						<td class="titulos" colspan="8">Informacion Predio</td>
					</tr>
					<tr>
						<td width="119" class="saludo1">Codigo Catastral:</td>
						<td width="202"><input type="hidden" value="<?php echo $_POST['nbanco'] ?>" name="nbanco"> <input name="catastral" type="text" id="catastral" onBlur="buscater(event)" onClick="document.getElementById('tercero').focus();document.getElementById('tercero').select();" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['catastral'] ?>" size="20" readonly></td>

						<td width="82" class="saludo1">Avaluo:</td>
						<td colspan="5"><input name="avaluo" type="text" id="avaluo" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['avaluo'] ?>" size="20" readonly>
						</td>
					</tr>
					<tr>
						<td width="82" class="saludo1">Documento:</td>
						<td><input name="documento" type="text" id="documento" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['documento'] ?>" size="20" readonly>
						</td>
						<td width="119" class="saludo1">Propietario:</td>
						<td width="202"><input type="hidden" value="<?php echo $_POST['nbanco'] ?>" name="nbanco"> <input name="propietario" type="text" id="propietario" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['propietario'] ?>" size="40" readonly></td>
					</tr>
					<tr>
						<td width="119" class="saludo1">Direccion:</td>
						<td width="202"><input type="hidden" value="<?php echo $_POST['nbanco'] ?>" name="nbanco"> <input name="direccion" type="text" id="direccion" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['direccion'] ?>" size="40" readonly></td>

						<td width="82" class="saludo1">Ha:</td>
						<td width="124"><input name="ha" type="text" id="ha" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['ha'] ?>" size="6" readonly>
						</td>
						<td width="72" class="saludo1">Mt2:</td>
						<td width="144"><input name="mt2" type="text" id="mt2" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['mt2'] ?>" size="6" readonly></td>
						<td width="76" class="saludo1">Area Cons:</td>
						<td width="206"><input name="areac" type="text" id="areac" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['areac'] ?>" size="6" readonly></td>
					</tr>
					<tr>
						<td width="119" class="saludo1">Tipo:</td>
						<td width="202"><select name="tipop" onChange="validar();">
								<option value="">Seleccione ...</option>
								<option value="urbano" <?php if ($_POST['tipop'] == 'urbano') echo "SELECTED" ?>>Urbano</option>
								<option value="rural" <?php if ($_POST['tipop'] == 'rural') echo "SELECTED" ?>>Rural</option>
							</select>
						</td>
						<?php
						if ($_POST['tipop'] == 'urbano') {
						?>
							<td class="saludo1">Estratos:</td>
							<td><select name="estrato">
									<option value="">Seleccione ...</option>
									<?php
									$linkbd = conectar_bd();
									$sqlr = "select *from estratos where estado='S'";
									$res = mysql_query($sqlr, $linkbd);
									while ($row = mysql_fetch_row($res)) {
										echo "<option value=$row[0] ";
										$i = $row[0];

										if ($i == $_POST['estrato']) {
											echo "SELECTED";
											$_POST['nestrato'] = $row[1];
										}
										echo ">" . $row[1] . "</option>";
									}
									?>
								</select> <input type="hidden" value="<?php echo $_POST['nestrato'] ?>" name="nestrato">
							</td>
						<?php
						} else {
						?>
							<td class="saludo1">Rango Avaluo:</td>
							<td>
								<select name="rangos">
									<option value="">Seleccione ...</option>
									<?php
									$linkbd = conectar_bd();
									$sqlr = "select *from rangoavaluos where estado='S'";
									$res = mysql_query($sqlr, $linkbd);
									while ($row = mysql_fetch_row($res)) {
										echo "<option value=$row[0] ";
										$i = $row[0];

										if ($i == $_POST['rangos']) {
											echo "SELECTED";
											$_POST['nrango'] = $row[1] . " - " . $row[2] . " SMMLV";
										}
										echo ">Entre " . $row[1] . " - " . $row[2] . " SMMLV</option>";
									}
									?>
								</select>
								<input type="hidden" value="<?php echo $_POST['nrango'] ?>" name="nrango"> <input type="hidden" value="0" name="agregadet">
							</td>
						<?php
						}
						?>
					</tr>
				</table>

				<?php
				if ($_POST['oculto'] == '2') {
					$linkbd = conectar_bd();
					preg_match("#([0-9]{1,2})\\/([0-9]{1,2})\\/([0-9]{2,4})#m", $_POST['fecha'], $fecha);
					$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
					if ($_POST['tipop'] == 'urbano')
						$esra = $_POST['estrato'];
					else
						$esra = $_POST['rangos'];
					//************** modificacion del presupuesto **************
					$sqlr = "update tesopredios set tipopredio='$_POST[tipop]' ,estratos='$esra', documento='$_POST[documento]' where cedulacatastral=" . $_POST['catastral'];
					if (!mysql_query($sqlr, $linkbd)) {
						echo "<table class='inicio'><tr><td class='saludo1'><center><font color=blue><img src='imagenes\alert.png'> Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petici�n: <br><font color=red><b>$sqlr</b></font></p>";
						//	 $e =mysql_error($respquery);
						echo "Ocurri� el siguiente problema:<br>";
						//echo htmlentities($e['message']);
						echo "<pre>";
						///echo htmlentities($e['sqltext']);
						// printf("\n%".($e['offset']+1)."s", "^");
						echo "</pre></center></td></tr></table>";
					} else {
						echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha Actualizado el Estrato del Predio con Exito <img src='imagenes\confirm.png'></center></td></tr></table>";
				?>
						<script>
							document.form2.tercero.value = "";
							document.form2.ntercero.value = "";
						</script>
				<?php
					}
				}
				?>
			</form>
			</table>
	</div>
	</div>
</body>

</html>
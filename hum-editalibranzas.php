<?php //V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
session_start();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
//**niveles menu: Administracion (0) - Consultas (1) - Herramientas (2) - Reportes (3)
?>

<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 SAS - Gestion humana</title>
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

		function buscactap(e) {
			if (document.form2.cuentap.value != "") {
				document.form2.bcp.value = '1';
				document.form2.submit();
			}
		}

		function validar() {
			document.form2.submit();
		}

		function agregardetalle() {
			if (document.form2.concecont.value != "") {
				document.form2.agregadet.value = 1;
				//			document.form2.chacuerdo.vavlue=2;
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
			if (document.form2.codigo.value != '' && document.form2.nombre.value != '') {
				if (confirm("Esta Seguro de Guardar")) {
					document.form2.oculto.value = 2;
					document.form2.submit();
				}
			} else {
				alert('Faltan datos para completar el registro');
				document.form2.codigo.focus();
				document.form2.codigo.select();
			}
		}

		function buscater(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bt.value = '1';
				document.form2.submit();
			}
		}
	</script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'hum']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'hum']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="guardar();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='hum-buscalibranzas.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('hum-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
			$linkbd = conectar_bd();
			?>
			<?php
			if (!$_POST['oculto']) {
				$sqlr = "select *from humretenempleados where id=$_GET[idr]";
				//echo $sqlr;
				$res = mysql_query($sqlr, $linkbd);
				while ($row = mysql_fetch_row($res)) {
					$_POST['codigo'] = $row[0];
					$_POST['nombre'] = $row[1];
					$_POST['fecha'] = $row[3];
					preg_match("#([0-9]{2,4})\\-([0-9]{1,2})\\-([0-9]{1,2})#m", $_POST['fecha'], $fecha);
					$fechaf = $fecha[3] . "/" . $fecha[2] . "/" . $fecha[1];
					$_POST['fecha'] = $fechaf;
					$_POST['tercero'] = $row[4];
					$_POST['retencion'] = $row[2];
					$_POST['ntercero'] = buscatercero($_POST['tercero']);
					$_POST['deuda'] = $row[5];
					$_POST['cuotas'] = $row[6];
					$_POST['scuotas'] = $row[7];
					$_POST['sdeuda'] = $row[7] * $row[8];
					$_POST['vcuotas'] = $row[8];
					$_POST['habilita'] = $row[10];
					// $_POST[retencion]=$row[2];
				}
			}
			?>

			<form name="form2" method="post" action="" enctype="multipart/form-data">
				<?php  //***** busca tercero
				if ($_POST['bt'] == '1') {
					$nresul = buscatercero($_POST['tercero']);
					if ($nresul != '') {
						$_POST['ntercero'] = $nresul;
					} else {
						$_POST['ntercero'] = "";
					}
				}
				?>

				<table class="inicio" align="center">
					<tr>
						<td class="titulos" colspan="8">.: Agregar Descuentos de Nomina</td>
						<td class="cerrar"><a href="hum-principal.php">Cerrar</a></td>
					</tr>
					<tr>
						<td class="saludo1">Codigo: </td>
						<td><input name="codigo" type="text" value="<?php echo $_POST['codigo'] ?>" maxlength="2" size="2" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" readonly> </td>
						<td class="saludo1">Fecha:</td>
						<td><input name="fecha" type="text" id="fc_1198971545" title="DD/MM/YYYY" size="10" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10"> <a href="#" onClick="displayCalendarFor('fc_1198971545');"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a> </td>
						<td class="saludo1">Descripcion: </td>
						<td><input name="nombre" type="text" value="<?php echo $_POST['nombre'] ?>" size="80" onKeyUp="return tabular(event,this)"> <input name="oculto" type="hidden" value="1"> </td>
						<td class="saludo1">Habilitar</td>
						<td><select name="habilita">
								<option value="H" <?php if ($_POST['habilita'] == 'H') echo "SELECTED"; ?>>Habilitado</option>
								<option value="D" <?php if ($_POST['habilita'] == 'D') echo "SELECTED"; ?>>Deshabilitado</option>
							</select></td>
					</tr>
				</table>
				<?php
				$linkbd = conectar_bd();
				?>
				<table class="inicio">
					<tr>
						<td colspan="8" class="titulos">Detalle Descuento de Nomina</td>
					</tr>
					<tr>
						<td width="73" class="saludo1">Tercero: </td>
						<td width="62"><input id="tercero" type="text" name="tercero" size="12" onKeyUp="return tabular(event,this)" onBlur="buscater(event)" value="<?php echo $_POST['tercero'] ?>" onClick="document.getElementById('tercero').focus();document.getElementById('tercero').select();"><input type="hidden" value="0" name="bt">
							<a href="#" onClick="mypop=window.open('tercerosnom-ventana.php','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=900,height=500px');mypop.focus();"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a>
						</td>
						<td colspan="4"><input name="ntercero" type="text" value="<?php echo $_POST['ntercero'] ?>" size="100" readonly></td>
					</tr>
					<tr>
						<td width="73" class="saludo1">Retencion:</td>
						<td colspan="5"><select name="retencion" id="retencion">
								<option value="-1">Seleccione ....</option>
								<?php
								$sqlr = "Select * from humvariablesretenciones  where estado='S' order by codigo";
								$resp = mysql_query($sqlr, $linkbd);
								while ($row = mysql_fetch_row($resp)) {
									$i = $row[0];
									echo "<option value=$row[0] ";
									if ($i == $_POST['retencion']) {
										echo "SELECTED";
										$_POST['retencionom'] = $row[0] . " - " . $row[3] . " - " . $row[1];
									}
									echo " >" . $row[0] . " - " . $row[3] . " - " . $row[1] . "</option>";
								}
								?>
							</select><input id="retencionom" name="retencionom" type="hidden" value="<?php echo $_POST['retencionom'] ?>"></td>
					</tr>
					<tr>
						<td class="saludo1">Deuda:</td>
						<td><input type="text" name="deuda" value="<?php echo $_POST['deuda'] ?>" size="12" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" readonly></td>
						<td class="saludo1">Cuotas:</td>
						<td><input type="text" name="cuotas" value="<?php echo $_POST['cuotas'] ?>" size="3" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" readonly></td>
						<td class="saludo1">Valor Cuota:</td>
						<td><input type="text" name="vcuotas" value="<?php echo $_POST['vcuotas'] ?>" size="12" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" readonly></td>
					</tr>
					<tr>
						<td class="saludo1">Saldo Cuotas:</td>
						<td><input type="text" name="scuotas" value="<?php echo $_POST['scuotas'] ?>" size="3" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" readonly></td>
						<td class="saludo1">Saldo Deuda:</td>
						<td><input type="text" name="sdeuda" value="<?php echo $_POST['sdeuda'] ?>" size="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" readonly></td>
					</tr>
					<tr>
						<td class="saludo1">Descripcion Cancelacion:</td>
						<td colspan="1"><input type="text" name="cancelacion" value="<?php echo $_POST['cancelacion'] ?>" size="80"></td>
					</tr>
					<tr>
						<td class="saludo1">Archivo Adjunto:</td>
						<td colspan="1"><input name="graimagen" type="file" id="graimagen" style="width:100%" required></td>
					</tr>
				</table>
				<?php
				//**** busca cuenta
				if ($_POST['bc'] != '') {
					$nresul = buscacuenta($_POST['cuenta']);
					if ($nresul != '') {
						$_POST['ncuenta'] = $nresul;
				?>
						<script>
							document.getElementById('cuentap').focus();
							document.getElementById('cuentap').select();
							document.getElementById('bc').value = '';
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

				<?php
				//***** busca tercero
				if ($_POST['bt'] == '1') {
					$nresul = buscatercero($_POST['tercero']);
					if ($nresul != '') {
						$_POST['ntercero'] = $nresul;
				?>
						<script>
							document.getElementById('retencion').focus();
							document.getElementById('retencion').select();
						</script>
					<?php
					} else {
						$_POST['ntercero'] = "";
					?>
						<script>
							alert("Tercero Incorrecto o no Existe");
							document.form2.tercero.focus();
						</script>
				<?php
					}
				}
				?>

			</form>
			<?php
			$oculto = $_POST['oculto'];
			if ($_POST['oculto'] == '2') {
				$linkbd = conectar_bd();
				//almacenar en el servidor la imagen
				if (is_uploaded_file($_FILES['graimagen']['tmp_name'])) {
					copy($_FILES['graimagen']['tmp_name'], '' . $_FILES['graimagen']['name'] . '');
					$imgarchivo = $_FILES['graimagen']['tmp_name'];
					$imgtipo = $_FILES['graimagen']['type'];
					$imgnombre = $_FILES['graimagen']['name'];
					echo "$imgnombre<br>";
					$namef = explode(".", $imgnombre);
					$namefolder = $namef[0];
					echo "$namefolder<br>";
					//comprimir archivos 
					$zip = new ZipArchive();
					$filename = 'documentos/' . $namefolder . '.zip';
					echo "$filename<br>";
					if ($zip->open($filename, ZIPARCHIVE::CREATE) === true) {
						$zip->addFile('' . $imgnombre);
						//echo "$imgnombre<br>";
						$zip->close();
					} else {
						echo 'Error creando ' . $filename;
					}
					unlink('' . $imgnombre);
					$sqlr = "insert into humcancelarlibranza (id,descripcion,valorpago,cuotas,adjunto,estado) values ($_POST[codigo], '$_POST[cancelacion]',$_POST[sdeuda],'$filename','S')";
					if (!mysql_query($sqlr, $linkbd)) {
						echo "<table class='inicio'><tr><td class='saludo1'><center><font color=blue><img src='imagenes/alert.png' > Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petici�n: <br><font color=red><b>$sqlr</b></font></p>";
						//	 $e =mysql_error($respquery);
						echo "Ocurri� el siguiente problema:<br>";
						//echo htmlentities($e['message']);
						echo "<pre>";
						///echo htmlentities($e['sqltext']);
						// printf("\n%".($e['offset']+1)."s", "^");
						echo "</pre></center></td></tr></table>";
					} else {
						echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha Adjuntado el Documento con Exito <img src='imagenes/confirm.png' ></center></td></tr></table>";
					}
				} else {
					$imgtipo = "NULL";
					$imgnombre = "";
					echo "NO CARGO";
				}



				if ($_POST['nombre'] != "") {
					preg_match("#([0-9]{1,2})\\/([0-9]{1,2})\\/([0-9]{2,4})#m", $_POST['fecha'], $fecha);
					$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
					$nr = "1";
					$sqlr = "update humretenempleados set descripcion='" . $_POST['nombre'] . "', id_retencion='$_POST[retencion]',fecha='$fechaf',empleado='$_POST[tercero]',deuda=$_POST[deuda],ncuotas=$_POST[cuotas],sncuotas=0,valorcuota=$_POST[vcuotas], habilitado='$_POST[habilita]',ESTADO='P'  where id='$_POST[codigo]'";
					//echo "sqlr:".$sqlr;
					if (!mysql_query($sqlr, $linkbd)) {
						echo "<table class='inicio'><tr><td class='saludo1'><center><font color=blue><img src='imagenes/alert.png' > Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petici�n: <br><font color=red><b>$sqlr</b></font></p>";
						//	 $e =mysql_error($respquery);
						echo "Ocurri� el siguiente problema:<br>";
						//echo htmlentities($e['message']);
						echo "<pre>";
						///echo htmlentities($e['sqltext']);
						// printf("\n%".($e['offset']+1)."s", "^");
						echo "</pre></center></td></tr></table>";
					} else {
						echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha Actualizado el Descuento con Exito <img src='imagenes/confirm.png' ></center></td></tr></table>";
						//$sqlr="insert into humcancelarlibranza () value ()";
					}
				} else {
					echo "<table class='inicio'><tr><td class='saludo1'><center>Falta informacion para Modificar el Descuento <img src='imagenes/confirm.png' ></center></td></tr></table>";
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
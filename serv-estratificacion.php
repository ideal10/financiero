<?php
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
//**niveles menu: Administracion (0) - Consultas (1) - Herramientas (2) - Reportes (3)
?>
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>:: SPID - Servicios Publicos</title>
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
	<link href="css/css2.css" rel="stylesheet" type="text/css" />
	<link href="css/css3.css" rel="stylesheet" type="text/css" />
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("serv");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("serv"); ?></tr>
		<tr>
			<td colspan="3" class="cinta"><a href="serv-estratificacion.php"><img src="imagenes/add.png" alt="Nuevo" border="0" /></a> <a href="#" onClick="guardar();"><img src="imagenes/guarda.png" alt="Guardar" /></a><a href="#" onClick="buscar()"> <img src="imagenes/busca.png" alt="Buscar" /></a> <a href="#" onClick="mypop=window.open('serv-principal.php','','');mypop.focus();"><img src="imagenes/nv.png" alt="nueva ventana"></a></td>
		</tr>
	</table>
	<tr>
		<td colspan="3" class="tablaprin" align="center">
			<?php
			$vigencia = date(Y);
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
				$_POST['dcuentas'] = array();
				$_POST['dncuetas'] = array();
				$_POST['dingresos'] = array();
				$_POST['dgastos'] = array();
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
					$_POST['dcuentas'] = array();
					$_POST['dncuentas'] = array();
					$_POST['dtcuentas'] = array();
					$_POST['dvalores'] = array();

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
						$_POST['avaluo'] = number_format($row[11], 2);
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
					preg_match("/([0-9]{1,2})\/([0-9]{1,2})\/([0-9]{2,4})/", (string)($_POST['fecha'] ?? ''), $fecha);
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
</body>

</html>
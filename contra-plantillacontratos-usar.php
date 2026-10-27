<?php //V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
session_start();
$linkbd = conectar_bd();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
//**niveles menu: Administracion (0) - Consultas (1) - Herramientas (2) - Reportes (3)
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>:: Spid - Contratacion</title>
	<script>
		//************* ver reporte ************
		//***************************************
		function verep(idfac) {
			document.form1.oculto.value = idfac;
			document.form1.submit();
		}
		//************* genera reporte ************
		//***************************************
		function guardar() {
			if (document.form1.tituloplantilla.value != '') {
				if (confirm("Esta Seguro de Guardar")) {
					document.form1.oculto.value = 2;
					document.form1.submit();
				}
			} else {
				alert('Faltan datos para completar el registro');
			}
		}

		function validar() {
			//document.form2.action="contra-terceros.php";
			document.form1.vreemplaza.value = 0;
			document.form1.submit();
		}

		function reemplaza() {
			//document.form2.action="contra-terceros.php";
			document.form1.vreemplaza.value = 1;
			document.form1.submit();
		}

		function cleanForm() {
			document.form2.nombre1.value = "";
			document.form2.nombre2.value = "";
			document.form2.apellido1.value = "";
			document.form2.apellido2.value = "";
			document.form2.documento.value = "";
			document.form2.codver.value = "";
			document.form2.telefono.value = "";
			document.form2.direccion.value = "";
			document.form2.email.value = "";
			document.form2.web.value = "";
			document.form2.celular.value = "";
			document.form2.razonsocial.value = "";
		}

		function eliminard(variable) {
			if (confirm("Esta Seguro de Eliminar " + variable)) {
				document.form1.eliminar.value = variable;
				//eli=document.getElementById(elimina);
				vvend = document.getElementById('eliminar');
				//eli.value=elimina;
				vvend.value = variable;
				// alert("Falta informacion para poder Agregar");
				document.form1.submit();
			}
		}

		function buscacta(e) {
			if (document.form1.cuenta.value != "") {
				document.form1.bc.value = '1';
				document.form1.submit();
			}
		}

		function agregardetalle() {
			//	 alert("Falta informacion para poder Agregar"+document.form1.nvariable.value);
			if (document.form1.nvariable.value != "") {
				document.form1.agregadet.value = 1;
				//			document.form2.chacuerdo.value=2;
				document.form1.submit();
			} else {
				alert("Falta informacion para poder Agregar");
			}
		}

		function eliminar(variable) {
			if (confirm("Esta Seguro de Eliminar")) {
				document.form1.elimina.value = variable;
				//eli=document.getElementById(elimina);
				document.getElementById('elimina').value = variable;
				//eli.value=elimina;
				//vvend.value=variable;
				document.form1.submit();
			}
		}

		function agregardetallev() {
			//alert("Falta informacion para poder Agregar");
			consta = document.getElementById("listavar").value
			//document.getElementById("").value=	caracter;	
			document.getElementById("plantilla").value = document.getElementById("plantilla").value + "[" + consta + "]";
		}

		function cargarotro() {
			document.form1.vreemplaza.value = 0;
			document.form1.cargafile.value = 1;
			document.form1.oculto.value = 1;
			document.form1.submit();
		}
	</script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("contra");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("contra"); ?></tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" onclick="location.href='contra-plantillacontratos-usar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('contra-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
		</div>
	<tr>
		<td colspan="3" class="tablaprin">
			<form name="form1" method="post" enctype="multipart/form-data">
				<?php
				$linkbd = conectar_bd();
				?>
				<table class="inicio">
					<tr>
						<td colspan="2" class="titulos">Usar Plantilla</td>
						<td class="cerrar"><a href="contra-principal.php"> Cerrar</a></td>
					</tr>
					<tr>
						<td class="saludo1">Nombre Plantilla:</td>
						<td><select id="listaplantillas" name="listaplantillas" onChange="validar()">
								<option value="">Seleccione...</option>
								<?php
								$sqlr = "select *from contraplantillas where estado ='S'";
								$res = mysql_query($sqlr, $linkbd);
								while ($row = mysql_fetch_row($res)) {
									echo "<option value=$row[0] ";
									$i = $row[0];
									if ($i == $_POST['listaplantillas']) {
										echo "SELECTED";
										$_POST['nomarchivo'] = $row[3];
										$_POST['tituarchivo'] = $row[2];
									}
									echo ">" . $row[1] . "</option>";
								}
								?>
							</select><input type="text" name="tituarchivo" value="<?php echo $_POST['tituarchivo'] ?>"><input type="text" name="nomarchivo" value="<?php echo $_POST['nomarchivo'] ?>"><input type="hidden" value="1" name="oculto"></td>
					</tr>
				</table>
				<?php
				if ($_POST['elimina'] != '') {
					$posi = $_POST['elimina'];
					unset($_POST['listavariables'][$posi]);
					$_POST['listavariables'] = array_values($_POST['listavariables']);
					$_POST['elimina'] = '';
				}
				if ($_POST['agregadet'] == '1') {
					$ch = esta_en_array($_POST['listavariables'], $_POST['nvariable']);
					if ($ch != '1') {
						$_POST['listavariables'][] = $_POST['nvariable'];
						$_POST['agregadet'] = 0;
				?>
						<script>
							//document.form2.cuenta.focus();	
							document.form2.nvariable.value = "";
							document.form2.nvariable.select();
							document.form2.nvariable.focus();
						</script>
					<?php
					} else {
					?>
						<script>
							alert('Ya existe la Variable');
						</script>
				<?php
					}
				}
				//**************AGREGA LA VARIABLE AL TEXTO **********	  
				?>
				<div class="subpantallac3">
					<table class="inicio">
						<tr>
							<td class="titulos" colspan="6">Lista Variables</td>
						</tr>
						<?php
						$co = 0;
						if ($_POST['vreemplaza'] == 0) {
							$_POST['tituloplantilla'] = $_POST['nomarchivo'];
							$sqlr = "select *from contraplantillas_vars where id_plantilla=$_POST[listaplantillas]";
							$res = mysql_query($sqlr, $linkbd);
							while ($row = mysql_fetch_row($res)) {
								if ($co == 0) {
									echo "<tr>";
								}
								echo "<td class='saludo1'>" . $row[1] . "</td><td><input type='text' name='listavariablesv[]' value='" . $row[1] . "' ><input type='hidden' name='listavariables[]' value='" . $row[1] . "' ></td>";
								$co += 1;
								if ($co == 3) {
									echo "</tr>";
									$co = 0;
								}
							}
						} else {
							for ($x = 0; $x < count($_POST['listavariables']); $x++) {
								if ($co == 0) {
									echo "<tr>";
								}
								echo "<td class='saludo1'>" . $_POST['listavariables'][$x] . "</td><td><input type='text' name='listavariablesv[]' value='" . $_POST['listavariablesv'][$x] . "' ><input type='hidden' name='listavariables[]' value='" . $_POST['listavariables'][$x] . "' ></td>";
								$co += 1;
								if ($co == 3) {
									echo "</tr>";
									$co = 0;
								}
								//echo "<input type='hidden' name='listavariables[]' value=".$_POST[listavariables][$x]." >";
							}
						}
						?>
						<tr>
							<td><input type="button" name="reemplazar" value="Reemplazar Variables" onClick="reemplaza()"><input type="hidden" value="<?php echo $_POST['vreemplaza'] ?>" name="vreemplaza" id="vreemplaza"></td>
						</tr>
					</table>
				</div>
				<table class="inicio">
					<?php
					if ($_POST['nomarchivo'] != '') {
						$fich = $_POST['nomarchivo'];
						$contenido = fopen($fich, "r+");
						while (!feof($contenido)) {
							$buffer .= fgets($contenido, 4096);
							//$datos = explode(";",$buffer);
						}
						$_POST['plantilla'] = $buffer;
						if ($_POST['vreemplaza'] == 1) {
							// echo "P:".$_POST[plantilla];
							for ($x = 0; $x < count($_POST['listavariables']); $x++) {
								$busca = "@" . $_POST['listavariables'][$x] . "@";
								$_POST['plantilla'] = preg_replace("/" . $busca . "/", $_POST['listavariablesv'][$x], $_POST['plantilla']);
							}
						}
					}
					?>
					<tr>
						<td colspan="6" class="titulos">PLANTILLA</td>
					</tr>
					<tr>
						<td class="saludo1">Titulo Plantilla</td>
						<td><input id="tituloplantilla" name="tituloplantilla" type="text" size="100" value="<?php echo $_POST['tituloplantilla']; ?>"></td>
					</tr>
					<tr>
						<td class="saludo1">Contenido Plantilla</td>
						<td><textarea id="plantilla" name="plantilla" cols="100" rows="20"><?php echo $_POST['plantilla']; ?></textarea></td>
					</tr>
					<tr>
						<td class="saludo1">Cargar Archivo</td>
						<td><input name="archivotexto" type="file" id="archivotexto" value="<?php echo $_POST['archivotexto'] ?>" size="5"><input type="button" name="cargar" value=" Cargar " onClick="cargarotro()"><input name="cargafile" type="hidden" value=" <?php echo $_POST['cargafile'] ?>"></td>
					</tr>
					<tr>
						<td colspan="4">
							<?php
							if ($_POST['cargafile'] == 1) {
								//echo "<div>mof:   ".$_POST[archivotexto]."</div>";	
								//echo "<div>archivo:   ".$_FILES['archivotexto']['tmp_name']."</div>";	
								if ($_FILES['archivotexto']['tmp_name']) {
									if (is_uploaded_file($_FILES['archivotexto']['tmp_name'])) {
										$archivo = $_FILES['archivotexto']['name'];
										echo "<div>ARCHIVO:   " . $archivo . "</div>";
										$archivoF = "./archivos/$archivo";
										if (move_uploaded_file($_FILES['archivotexto']['tmp_name'], $archivoF)) {
											$plantilla = file_get_contents($archivoF);
											// Agregamos los escapes necesarios  
											$plantilla = addslashes($plantilla);
											$plantilla = str_replace('\r', '\\r', $plantilla);
											$plantilla = str_replace('\t', '\\t', $plantilla);
											echo "P:" . count($_POST['listavariables']);
											for ($x = 0; $x < count($_POST['listavariables']); $x++) {
												$busca = "@" . $_POST['listavariables'][$x] . "@";
												echo "<br>B:" . $busca;
												$plantilla = preg_replace("/" . $busca . "/", $_POST['listavariablesv'][$x], $plantilla);
											}
											$nombre_def = "nuevo.DOC";
											$nomnuevo = "nuevoplantilla";
											//eval('$rtf = <<<EOF_RTF'.$plantilla.'EOF_RTF;');
											eval('$rtf = <<<EOF_RTF
' . $plantilla . '
EOF_RTF;
');
											echo "<div>Se copiO ARCHIVO:   " . $nombre_def . "</div>";
											file_put_contents("$nomnuevo.rtf", $plantilla);
										} else {
											echo "<div>NO se copio ARCHIVO:   " . $_FILES['archivotexto']['name'] . "</div>";
										}
									} else {
										echo "<div>NO CARGO ARCHIVO:   " . $_FILES['archivotexto']['tmp_name'] . "</div>";
									}
								}
							}
							?>
							<textarea cols="100" rows="20"><?php echo $plantilla; ?>
</textarea><?php
			echo "<a href='$nomnuevo.rtf'>descargar</a>";
			?>
						</td>
					</tr>
				</table>
				<?php
				if ($_POST['oculto'] == '2') {
					$namearch = "plantillas_contratacion/$_POST[tituloplantilla].txt";
					$linkbd = conectar_bd();
					$sqlr = "insert into contraplantillas (nombre_plantilla,titulo_plantilla,archivo_plantilla,estado) values ('$_POST[tituloplantilla]','$_POST[tituloplantilla]','$namearch','S')";
					if (!mysql_query($sqlr, $linkbd)) {
						echo "<div class='saludo1'>NO SE GUARDO LA PLANTILLA <img src='imagenes\alert.png'> $namearch " . mysql_error($linkbd) . "</div>";
					} else {
						$Descriptor1 = fopen($namearch, "w+");
						fputs($Descriptor1, "" . strtoupper($_POST['tituloplantilla']) . "\r\n");
						fputs($Descriptor1, $_POST['plantilla'] . "\r\n");
						fclose($Descriptor1);
						echo "<div class='saludo1'>PLANTILLA CREADA <img src='imagenes\confirm.png'> <a href='$namearch' target='_BLANK'>$namearch</a></div>";
						$id = mysql_insert_id();
						for ($x = 0; $x < count($_POST['listavariables']); $x++) {
							$sqlr = "insert into contraplantillas_vars (id_plantilla,variable) values ($id,'" . $_POST['listavariables'][$x] . "')";
							mysql_query($sqlr, $linkbd);
						}
					}
				}
				?>
			</form>
		</td>
	</tr>
	</table>
</body>

</html>
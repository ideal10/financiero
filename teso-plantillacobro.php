<?php //V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
//**niveles menu: Administracion (0) - Consultas (1) - Herramientas (2) - Reportes (3)
?>
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 SAS - Tesoreria</title>

	<script>
		//************* ver reporte ************
		//***************************************
		function verep(idfac) {
			document.form1.oculto.value = idfac;
			document.form1.submit();
		}
	</script>
	<script>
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
	</script>
	<script>
		function validar() {
			//document.form2.action="contra-terceros.php";
			document.form1.submit();
		}
	</script>
	<script language="JavaScript1.2">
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
	</script>
	<script>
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
	</script>
	<script>
		function buscacta(e) {
			if (document.form1.cuenta.value != "") {
				document.form1.bc.value = '1';
				document.form1.submit();
			}
		}
	</script>
	<script>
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
	</script>
	<script>
		function cargarotro() {
			document.form1.cargafile.value = 1;
			document.form1.oculto.value = 1;
			document.form1.submit();
		}
	</script>
	<script>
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
	</script>
	<script>
		function agregardetallev() {
			//alert("Falta informacion para poder Agregar");
			consta = document.getElementById("listavar").value
			//document.getElementById("").value=	caracter;	
			document.getElementById("plantilla").value = document.getElementById("plantilla").value + "@" + consta + "@";
		}
	</script>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script src="css/calendario.js"></script>
	<script src="css/programas.js"></script>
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
			<button type="button" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
	<tr>
		<td colspan="3" class="tablaprin">
			<form name="form1" method="post" enctype="multipart/form-data">
				<?php
				if ($_POST['oculto'] != '') {
					$_POST['dproductos'] = [];
					$_POST['dproductos'] = [];
					$_POST['dtipos'] = [];
				}
				?>
				<table class="inicio">
					<tr>
						<td colspan="2" class="titulos">Crear Variables</td>
						<td class="cerrar"><a href="contra-principal.php"> Cerrar</a></td>
					</tr>
					<tr>
						<td class="saludo1">Nombre Variable:</td>
						<td><input id="nvariable" name="nvariable" type="text" size="20" value="<?php echo $_POST['nvariable']; ?>" onKeyUp="return tabular(event,this)"> <input type="button" name="agregar" id="agregar" value="   Agregar   " onClick="agregardetalle()"><input type="hidden" value="0" name="agregadet"> <input type='hidden' name='elimina' id='elimina'><input type="hidden" value="1" name="oculto"></td>
					</tr>
				</table>
				<?php
				if ($_POST['elimina'] != '') {
					$posi = $_POST['elimina'];
					unset($_POST['listavariables'][$posi]);
					$_POST['listavariables'] = is_array($_POST['listavariables']) ? array_values($_POST['listavariables']) : null;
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
				<table class="inicio">
					<tr>
						<td class="titulos" colspan="2">Lista Variables</td>
					</tr>
					<tr>
						<td class="saludo1">Variables:</td>
						<td><select id="listavar" name="listavar">
								<option value="">Seleccione...</option>
								<?php
								for ($x = 0; $x < count((array) $_POST['listavariables']); $x++) {
									echo "<option value=" . $_POST['listavariables'][$x] . " >" . $_POST['listavariables'][$x] . "</option>";
								}
								?>
							</select> <input type="button" name="agregarv" id="agregarv" value="   Insertar Variable   " onClick="agregardetallev()"><input type="hidden" value="0" name="agregadetv">
							<?php
							for ($x = 0; $x < count((array) $_POST['listavariables']); $x++) {
								echo "<input type='hidden' name='listavariables[]' value=" . $_POST['listavariables'][$x] . " >";
							}
							?> </td>
					</tr>
				</table>
				<table class="inicio">
					<tr>
						<td colspan="6" class="titulos">PLANTILLA</td>
					</tr>
					<tr>
						<td class="saludo1">Nombre Plantilla</td>
						<td><input id="tituloplantilla" name="tituloplantilla" type="text" size="100" value="<?php echo $_POST['tituloplantilla']; ?>"></td>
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
											$plantilla = str_replace(' ', '\r', $plantilla);
											$plantilla = str_replace(' ', '\t', $plantilla);
											echo "<div>Se copiO ARCHIVO:   " . $archivoF . "</div>";
										} else {
											echo "<div>NO se copio ARCHIVO:   " . $_FILES['archivotexto']['name'] . "</div>";
										}
									} else {
										echo "<div>NO CARGO ARCHIVO:   " . $_FILES['archivotexto']['tmp_name'] . "</div>";
									}
								}
							}
							?>
						</td>
					</tr>
					<tr>
						<td class="saludo1">Contenido Plantilla</td>
						<td><textarea id="plantilla" name="plantilla" cols="100" rows="20"><?php echo $_POST['plantilla']; ?></textarea></td>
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
						for ($x = 0; $x < count((array) $_POST['listavariables']); $x++) {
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
	</div>
	</div>
</body>

</html>
<?php
require "comun.inc";
require "funciones.inc";
session_start();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
//**niveles menu: Administracion (0) - Consultas (1) - Herramientas (2) - Reportes (3)
?>
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 SAS - Servicios publicos</title>
	<script>
		//************* ver reporte ************
		//**************************************
		function verep(idfac) {
			document.form1.oculto.value = idfac;
			document.form1.submit();
		}
		//************* genera reporte **********
		//***************************************
		function genrep(idfac) {
			document.form2.oculto.value = idfac;
			document.form2.submit();
		}
		//************* genera reporte **********
		//***************************************
		function guardar() {
			if (document.form2.documento.value != '') {
				if (confirm("Esta Seguro de Guardar")) {
					document.form2.oculto.value = 2;
					document.form2.submit();
				}
			} else {
				alert('Faltan datos para completar el registro');
			}
		}

		function validar(formulario) {
			document.form2.action = "serv-terceros.php";
			document.form2.submit();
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
			<button type="button" onclick="location.href='serv-terceros.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='serv-buscaterceros.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
		<td colspan="3" class="tablaprin">
			<form name="form2" method="post" action="">
				<table class="inicio" align="center" width="80%">
					<tr>
						<td class="titulos" colspan="4">.: Agregar Terceros</td>
						<td class="cerrar"><a href="serv-principal.php"> Cerrar</a></td>
					</tr>
					<tr>
						<td class="saludo1">.: Tipo Persona:
						</td>
						<td><select name="persona" onChange="validar()">
								<option value="-1">...</option>
								<?php
								$link = conectar_bd();
								$sqlr = "Select * from personas where estado='1'";
								// echo $sqlr;
								$resp = mysql_query($sqlr, $link);
								while ($row = mysql_fetch_row($resp)) {
									echo "<option value=$row[0] ";
									$i = $row[0];
									if ($i == $_POST['persona']) {
										echo "SELECTED";
									}
									echo ">" . $row[1] . "</option>";
								}

								?>
							</select>
						</td>
						<td class="saludo1">.: Regimen:
						</td>
						<td><select name="regimen">
								<?php
								$link = conectar_bd();
								$sqlr = "Select * from regimen where estado='1' order by id_regimen";
								// echo $sqlr;
								$resp = mysql_query($sqlr, $link);
								while ($row = mysql_fetch_row($resp)) {
									echo "<option value=$row[0] ";
									$i = $row[0];
									if ($i == $_POST['regimen']) {
										echo "SELECTED";
									}
									echo ">" . $row[1] . "</option>";
								}
								?>
							</select>
						</td>
					</tr>
					<tr>
						<td class="saludo1">.: Tipo Doc:
						</td>
						<td><select name="tipodoc">
								<?php
								$link = conectar_bd();
								$sqlr = "Select docindentidad.id_tipodocid,docindentidad.nombre from  docindentidad, documentopersona where docindentidad.estado='1' and documentopersona.persona=$_POST[persona] and documentopersona.tipodoc=docindentidad.id_tipodocid";
								// echo $sqlr;
								$resp = mysql_query($sqlr, $link);
								while ($row = mysql_fetch_row($resp)) {
									echo "<option value=$row[0] ";
									$i = $row[0];
									if ($i == $_POST['tipodoc']) {
										echo "SELECTED";
									}
									echo ">" . $row[1] . "</option>";
								}

								?>
							</select>
						</td>
						<td class="saludo1">.: Documento:
						</td>
						<td><input name="documento" type="text" value="<?php echo $_POST['documento'] ?>" size="20" onBlur="codigover()" onKeyUp="return tabular(event,this)">-
							<input name="codver" type="text" id="codver" size="1" maxlength="1" value="<?php echo $_POST['codver'] ?>" readonly>
						</td>
					</tr>
					<tr>
						<td class="saludo1">.: Primer Apellido:
						</td>
						<td><input id="apellido1" name="apellido1" type="text" value="<?php echo $_POST['apellido1'] ?>" size="40" onKeyUp="return tabular(event,this)">
						</td>
						<td class="saludo1">.: Segundo Apellido:
						</td>
						<td><input id="apellido2" name="apellido2" type="text" value="<?php echo $_POST['apellido2'] ?>" size="40" onKeyUp="return tabular(event,this)">
						</td>
					</tr>
					<tr>
						<td class="saludo1">.: Primer Nombre:
						</td>
						<td><input id="nombre1" name="nombre1" type="text" value="<?php echo $_POST['nombre1'] ?>" size="40" onKeyUp="return tabular(event,this)">
						</td>
						<td class="saludo1">.: Segundo Nombre:
						</td>
						<td><input id="nombre2" name="nombre2" type="text" value="<?php echo $_POST['nombre2'] ?>" size="40" onKeyUp="return tabular(event,this)">
						</td>
					</tr>
					<tr>
						<td class="saludo1">.: Razon Social:
						</td>
						<td colspan="3"><input name="razonsocial" type="text" value="<?php echo $_POST['razonsocial'] ?>" size="80" onKeyUp="return tabular(event,this)">
						</td>
					</tr>
					<tr>
						<td class="saludo1">.: Direccion:
						</td>
						<td colspan="3"><input name="direccion" type="text" value="<?php echo $_POST['direccion'] ?>" size="70" onKeyUp="return tabular(event,this)">
						</td>
					</tr>
					<tr>
						<td class="saludo1">.: Telefono:
						</td>
						<td><input name="telefono" type="text" value="<?php echo $_POST['telefono'] ?>" size="40" onKeyUp="return tabular(event,this)">
						</td>
						<td class="saludo1">.: Celular:
						</td>
						<td><input name="celular" type="text" value="<?php echo $_POST['celular'] ?>" size="40" onKeyUp="return tabular(event,this)">
						</td>
					</tr>
					<tr>
						<td class="saludo1">.: E-mail:
						</td>
						<td><input name="email" type="text" value="<?php echo $_POST['email'] ?>" size="40" onKeyUp="return tabular(event,this)">
						</td>
						<td class="saludo1">.: Pagina Web:
						</td>
						<td><input name="web" type="text" value="<?php echo $_POST['web'] ?>" size="40" onKeyUp="return tabular(event,this)">
						</td>
					</tr>
					<tr>
						<td class="saludo1">:: Dpto :
						</td>
						<td><select name="dpto" id="dpto" onChange="validar()">
								<option value="-1">:::: Seleccione Departamento :::</option>
								<?php
								$link = conectar_bd();
								$sqlr = "Select * from danedpto order by nombredpto";
								// echo $sqlr;
								$resp = mysql_query($sqlr, $link);
								while ($row = mysql_fetch_row($resp)) {
									echo "<option value=$row[1] ";
									$i = $row[1];
									if ($i == $_POST['dpto']) {
										echo "SELECTED";
									}
									echo ">" . $row[2] . "</option>";
								}

								?>
							</select>
						</td>
						<td class="saludo1">:: Municipio :
						</td>
						<td><select name="mnpio" id="mnpio">
								<option value="-1">:::: Seleccione Municipio ::::</option>
								<?php
								$sqlr = "Select * from danemnpio where  danemnpio.danedpto=" . $_POST['dpto'] . " order by nom_mnpio";
								$resp = mysql_query($sqlr, $link);
								while ($row = mysql_fetch_row($resp)) {
									echo "<option value=$row[2] ";
									$i = $row[2];
									if ($i == $_POST['mnpio']) {
										echo "SELECTED";
									}
									echo ">" . $row[3] . "</option>";
								}
								?>
							</select><input name="oculto" type="hidden" value="1"> </td>
					</tr>
					<tr>
						<td class="saludo1">.: Tipo Tercero:
						</td>
						<td colspan="3"> :: Contribuyente:<input name="contribuyente" type="checkbox" value="1">
							:: Proveedor:<input name="proveedor" type="checkbox" value="1">
							:: Empleado:<input name="empleado" type="checkbox" value="1">
							:: Servicios Publicos:<input name="servicios" type="checkbox" value="1">
						</td>
					</tr>
				</table>
				<?php
				$valor = $_POST['persona'];
				switch ($valor) {
					case '-1':
						//			alert("cambia");
						break;
					case '1':
						//			alert("cambia"+valor);
				?><script>
							document.form2.nombre1.disabled = true;
							document.form2.nombre1.value = "";
							document.form2.nombre2.disabled = true;
							document.form2.nombre2.value = "";
							document.form2.apellido1.disabled = true;
							document.form2.apellido1.value = "";
							document.form2.apellido2.disabled = true;
							document.form2.apellido2.value = "";
							document.form2.razonsocial.disabled = false;
						</script>
					<?php
						//ap1.disabled=true;
						//ap1.value="true";
						break;
					case '2':
						//alert("cambia"+valor);
					?><script>
							document.form2.nombre1.disabled = false;
							document.form2.nombre2.disabled = false;
							document.form2.apellido1.disabled = false;
							document.form2.apellido2.disabled = false;
							document.form2.razonsocial.disabled = true;
							document.form2.razonsocial.value = "";
						</script>
				<?php
						//					document.form2.nombre1.disabled = true;
						//ap2.disabled=true;
						//ap2.value="true";
						break;
					default:
						//Sentencias a ejecutar si el valor no es ninguno de los anteriores 
				}
				?>
			</form>
			<?php
			//$oculto=$_POST['oculto'];
			if ($_POST['oculto'] == '2') {
				$linkbd = conectar_bd();
				if ($_POST['documento'] != "") {
					$nr = "1";
					$mxa = selconsecutivo('terceros', 'id_tercero');
					$sqlr = "INSERT INTO terceros (id_tercero,nombre1,nombre2,apellido1,apellido2,razonsocial,direccion,telefono,celular,email,web,tipodoc,cedulanit,codver,depto,mnpio,persona,regimen, contribuyente,proveedor,empleado,estado)VALUES ('$mxa','" . mb_convert_encoding($_POST['nombre1'], 'ISO-8859-1') . "','" . mb_convert_encoding($_POST['nombre2'], 'ISO-8859-1') . "','" . mb_convert_encoding($_POST['apellido1'], 'ISO-8859-1') . "','" . mb_convert_encoding($_POST['apellido2'], 'ISO-8859-1') . "','" . mb_convert_encoding($_POST['razonsocial'], 'ISO-8859-1') . "','" . mb_convert_encoding($_POST['direccion'], 'ISO-8859-1') . "','$_POST[telefono]','$_POST[celular]','$_POST[email]','$_POST[web]',$_POST[tipodoc],'$_POST[documento]','$_POST[codver]','$_POST[dpto]','$_POST[mnpio]',$_POST[persona],$_POST[regimen],'$_POST[contribuyente]','$_POST[proveedor]','$_POST[empleado]','S')";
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
						echo "<table><tr><td class='saludo1'><center>Se ha almacenado con Exito <img src='imagenes/confirm.png'></center></td></tr></table>";
						$_POST['nombre1'] = "";
						$_POST['nombre2'] = "";
						$_POST['apellido1'] = "";
						$_POST['apellido2'] = "";
						$_POST['documento'] = "";
						$_POST['codver'] = "";
						$_POST['razonsocial'] = "";
						$_POST['direccion'] = "";
						$_POST['telefono'] = "";
						$_POST['celular'] = "";
						$_POST['email'] = "";
						$_POST['web'] = "";
						$_POST['oculto'] = "1";
			?><script>
							cleanForm();
						</script><?php
								}
							} else {
								echo "<table><tr><td class='saludo1'><center>Falta informacion para Crear el Tercero<img src='imagenes/alert.png'></center></td></tr></table>";
							}
						}
									?>
			<br><br>
		</td>
	</tr>
	</table>
	</div>
	</div>
</body>

</html>
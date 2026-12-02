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
$scroll = $_GET['scrtop'];
$totreg = $_GET['totreg'];
$idcta = $_GET['idcta'];
$altura = $_GET['altura'];
$filtro = "'" . $_GET['filtro'] . "'";
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 SAS - Contratación</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type='text/javascript' src='JQuery/jquery-2.1.4.min.js'></script>
	<script type="text/javascript" src="node_modules/jquery.alphanum/jquery.alphanum.js"></script>
	<script>
		function guardar() {
			var validacion01 = document.getElementById('apellido1').value;
			var validacion02 = document.getElementById('nombre1').value;
			var validacion03 = document.getElementById('razonsocial').value;
			var validacion04 = document.getElementById('direccion').value;
			var validacion05 = document.getElementById('telefono').value;
			var validacion06 = document.getElementById('celular').value;
			var validacion07 = document.getElementById('email').value;
			if (document.getElementById('persona').value != '' && document.getElementById('regimen').value != '' && document.getElementById('tipodoc').value != '' && document.getElementById('documento').value != '' && ((validacion01.trim() != '' && validacion02.trim() != '') || validacion03.trim() != '') && validacion04.trim() != '' && (validacion05.trim() != '' || validacion06.trim() != '') && validacion06.trim() != '' && document.getElementById('dpto').value != '' && document.getElementById('mnpio').value && (document.getElementById('contribuyente').checked || document.getElementById('proveedor').checked || document.getElementById('empleado').checked)) {
				despliegamodalm('visible', '4', 'Esta Seguro de Modificar los datos del Tercero', '1');
			} else {
				despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
			}
		}

		function validar() {
			document.getElementById('oculto').value = '7';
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

		function funcionmensaje() {
			document.location.href = "contra-terceros.php";
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.getElementById('oculto').value = '2';
					document.form2.submit();
					break;
			}
		}

		function cambiocheckbox(nomobj) {
			if (document.getElementById('' + nomobj).checked) {
				document.getElementById('' + nomobj).value = "1"
			}
		}
	</script>
	<script>
		function adelante(scrtop, numpag, limreg, filtro, totreg, next) {
			document.getElementById('oculto').value = '1';
			document.getElementById('idtercero').value = next;
			var idcta = document.getElementById('idtercero').value;
			totreg++;
			document.form2.action = "cont-editaterceros.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&totreg=" + totreg + "&filtro=" + filtro;
			document.form2.submit();
		}

		function atrasc(scrtop, numpag, limreg, filtro, totreg, prev) {
			document.getElementById('oculto').value = '1';
			document.getElementById('idtercero').value = prev;
			var idcta = document.getElementById('idtercero').value;
			totreg--;
			document.form2.action = "cont-editaterceros.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&totreg=" + totreg + "&filtro=" + filtro;
			document.form2.submit();
		}

		function iratras(scrtop, numpag, limreg, filtro) {
			var idcta = document.getElementById('idtercero').value;
			location.href = "contra-buscaterceros.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'contra']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'contra']); ?>

	<span id="todastablas2"></span>
	<?php
	$numpag = $_GET['numpag'];
	$limreg = $_GET['limreg'];
	$scrtop = 26 * (int) $totreg;
	?>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='contra-terceros.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='contra-buscaterceros.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="<?php echo paginasnuevas("contra"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="iratras(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro; ?>)" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
	<form name="form2" method="post" action="">
		<?php
		if ($_GET['idter'] != "") {
			echo "<script>document.getElementById('codrec').value=$_GET[idter];</script>";
		}
		$sqlr = "select * from  terceros ORDER BY id_tercero DESC";
		$res = mysql_query($sqlr, $linkbd);
		$r = mysql_fetch_row($res);
		$_POST['maximo'] = $r[0];
		if ($_POST['oculto'] == "") {
			if ($_POST['codrec'] != "" || $_GET['idter'] != "") {
				if ($_POST['codrec'] != "") {
					$sqlr = "select *from terceros where id_tercero='$_POST[codrec]'";
				} else {
					$sqlr = "select *from terceros where id_tercero ='$_GET[idter]'";
				}
			} else {
				$sqlr = "select * from terceros ORDER BY id_tercero DESC";
			}
			$res = mysql_query($sqlr, $linkbd);
			$row = mysql_fetch_row($res);
			$_POST['idtercero'] = $row[0];
		}

		if (($_POST['oculto'] != "2") && ($_POST['oculto'] != "7")) {
			$sqlr = "select *from terceros where id_tercero=$_POST[idtercero]";
			$resp = mysql_query($sqlr, $linkbd);
			while ($row = mysql_fetch_row($resp)) {
				$_POST['idtercero'] = $row[0];
				$_POST['nombre1'] = $row[1];
				$_POST['nombre2'] = $row[2];
				$_POST['apellido1'] = $row[3];
				$_POST['apellido2'] = $row[4];
				$_POST['razonsocial'] = $row[5];
				$_POST['direccion'] = $row[6];
				$_POST['telefono'] = $row[7];
				$_POST['celular'] = $row[8];
				$_POST['email'] = $row[9];
				$_POST['web'] = $row[10];
				$_POST['tipodoc'] = $row[11];
				$_POST['documento'] = $row[12];
				$_POST['codver'] = $row[13];
				$_POST['dpto'] = $row[14];
				$_POST['mnpio'] = $row[15];
				$_POST['persona'] = $row[16];
				$_POST['regimen'] = $row[17];
				$_POST['contribuyente'] = $row[18];
				$_POST['proveedor'] = $row[19];
				$_POST['empleado'] = $row[20];
				$_POST['estado'] = $row[21];
			}
		}
		//NEXT
		if ($_POST['apellido1'] != "") {
			$sqln = "select *from terceros where apellido1 > '$_POST[apellido1]' ORDER BY apellido1 ASC LIMIT 1";
			$resn = mysql_query($sqln, $linkbd);
			$row = mysql_fetch_row($resn);
			$next = $row[0];
		} else {
			$sqln = "select *from terceros where razonsocial > '$_POST[razonsocial]' ORDER BY razonsocial ASC LIMIT 1";
			$resn = mysql_query($sqln, $linkbd);
			$row = mysql_fetch_row($resn);
			$next = $row[0];
		}
		//PREV
		if ($_POST['apellido1'] != "") {
			$sqlp = "select *from terceros where apellido1 < '$_POST[apellido1]' ORDER BY  apellido1 DESC LIMIT 1";
			$resp = mysql_query($sqlp, $linkbd);
			$row = mysql_fetch_row($resp);
			$prev = $row[0];
		} else {
			$sqlp = "select *from terceros where razonsocial < '$_POST[razonsocial]' ORDER BY  razonsocial DESC LIMIT 1";
			$resp = mysql_query($sqlp, $linkbd);
			$row = mysql_fetch_row($resp);
			$prev = $row[0];
		}
		?>
		<table class="inicio" align="center" width="80%">
			<tr>
				<td class="titulos" colspan="5">.: Editar Terceros</td>
				<td class="cerrar" style='width:7%'><a href="contra-principal.php">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style='width:3.5cm'>.: Tipo Persona:</td>
				<td style="width:30%">
					<select name="persona" id="persona" onChange="validar()" style='width:30%'>
						<option value="-1">...</option>
						<?php
						$sqlr = "Select * from personas where estado='1'";
						$resp = mysql_query($sqlr, $linkbd);
						while ($row = mysql_fetch_row($resp)) {
							if ("$row[0]" == $_POST['persona']) {
								echo "<option value=$row[0] SELECTED>$row[1]</option>";
							} else {
								echo "<option value=$row[0]>$row[1]</option>";
							}
						}
						?>
					</select>
				</td>
				<td class="saludo1" style='width:3.5cm'>.: Regimen:</td>
				<td style="width:30%">
					<select name="regimen" id="regimen" style='width:44%'>
						<?php
						$sqlr = "Select * from regimen where estado='1' order by id_regimen";
						$resp = mysql_query($sqlr, $linkbd);
						while ($row = mysql_fetch_row($resp)) {
							if ("$row[0]" == $_POST['regimen']) {
								echo "<option value=$row[0] SELECTED>$row[1]</option>";
							} else {
								echo "<option value=$row[0]>$row[1]</option>";
							}
						}
						?>
					</select>
				</td>
				<td rowspan="10" colspan="2" style="background:url(imagenes/useradd02.png); background-repeat:no-repeat; background-position:right; background-size: 80% 80%"> </td>
			</tr>
			<tr>
				<td class="saludo1">.: Tipo Doc:</td>
				<td>
					<select name="tipodoc" id="tipodoc" style='width:40%'>
						<?php
						$sqlr = "Select docindentidad.id_tipodocid,docindentidad.nombre from  docindentidad, documentopersona where docindentidad.estado='1' and documentopersona.persona=$_POST[persona] and documentopersona.tipodoc=docindentidad.id_tipodocid";
						$resp = mysql_query($sqlr, $linkbd);
						while ($row = mysql_fetch_row($resp)) {
							if ("$row[0]" == $_POST['tipodoc']) {
								echo "<option value=$row[0] SELECTED>$row[1]</option>";
							} else {
								echo "<option value=$row[0]>$row[1]</option>";
							}
						}
						?>
					</select>
				</td>
				<td class="saludo1">.: Documento:</td>
				<td>
					<a href="#" onClick="atrasc(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro; ?>, <?php echo $totreg; ?>, <?php echo $prev; ?>)"><img src="imagenes/back.png" alt="anterior" align="absmiddle"></a>
					<input type="text" name="documento" id="documento" onBlur="codigover()" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['documento'] ?>" style="width:50%" readonly />&nbsp;-&nbsp;<input type="text" name="codver" id="codver" size="1" maxlength="1" value="<?php echo $_POST['codver'] ?>" readonly />
					<a href="#" onClick="adelante(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro; ?>, <?php echo $totreg; ?>, <?php echo $next; ?>)"><img src="imagenes/next.png" alt="siguiente" align="absmiddle"></a>
					<input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo">
					<input type="hidden" value="<?php echo $_POST['codrec'] ?>" name="codrec" id="codrec">
				</td>
			</tr>
			<tr>
				<td class="saludo1">.: Primer Apellido:</td>
				<td><input id="apellido1" name="apellido1" type="text" value="<?php echo $_POST['apellido1'] ?>" style='width:98%'></td>
				<td class="saludo1">.: Segundo Apellido</td>
				<td><input id="apellido2" name="apellido2" type="text" value="<?php echo $_POST['apellido2'] ?>" style='width:100%'></td>
			</tr>
			<tr>
				<td class="saludo1">.: Primer Nombre:</td>
				<td><input id="nombre1" name="nombre1" type="text" value="<?php echo $_POST['nombre1'] ?>" style='width:98%'></td>
				<td class="saludo1">.: Segundo Nombre:</td>
				<td><input id="nombre2" name="nombre2" type="text" value="<?php echo $_POST['nombre2'] ?>" style='width:100%'></td>
			</tr>
			<tr>
				<td class="saludo1">.: Razon Social:</td>
				<td colspan="3"><input name="razonsocial" id="razonsocial" type="text" value="<?php echo $_POST['razonsocial'] ?>" style='width:100%'></td>
			</tr>
			<tr>
				<td class="saludo1">.: Direccion:</td>
				<td colspan="3"><input name="direccion" id="direccion" type="text" value="<?php echo $_POST['direccion'] ?>" style='width:100%'></td>
			</tr>
			<tr>
				<td class="saludo1">.: Telefono:</td>
				<td><input name="telefono" id="telefono" type="text" value="<?php echo $_POST['telefono'] ?>" style='width:98%'></td>
				<td class="saludo1">.: Celular:</td>
				<td><input name="celular" id="celular" type="text" value="<?php echo $_POST['celular'] ?>" style='width:100%'></td>
			</tr>
			<tr>
				<td class="saludo1">.: E-mail:</td>
				<td><input name="email" id="email" type="text" value="<?php echo $_POST['email'] ?>" style='width:98%'></td>
				<td class="saludo1">.: Pagina Web:</td>
				<td><input name="web" id="web" type="text" value="<?php echo $_POST['web'] ?>" style='width:100%'></td>
			</tr>
			<tr>
				<td class="saludo1">.: Dpto:</td>
				<td>
					<select name="dpto" id="dpto" onChange="validar()" style='width:50%'>
						<option value="-1">:::: Seleccione Departamento :::</option>
						<?php
						$sqlr = "Select * from danedpto order by nombredpto";
						$resp = mysql_query($sqlr, $linkbd);
						while ($row = mysql_fetch_row($resp)) {
							if ($row[1] == $_POST['dpto']) {
								echo "<option value=$row[1] SELECTED>$row[2]</option>";
							} else {
								echo "<option value=$row[1]>$row[2]</option>";
							}
						}
						?>
					</select>
				</td>
				<td class="saludo1">.: Municipio:</td>
				<td>
					<select name="mnpio" id="mnpio" style='width:50%'>
						<option value="-1">:::: Seleccione Municipio ::::</option>
						<?php
						$sqlr = "Select * from danemnpio where  danemnpio.danedpto='$_POST[dpto]' order by nom_mnpio";
						$resp = mysql_query($sqlr, $linkbd);
						while ($row = mysql_fetch_row($resp)) {
							if ($row[2] == $_POST['mnpio']) {
								echo "<option value=$row[2] SELECTED>$row[3]</option>";
							} else {
								echo "<option value=$row[2]>$row[3]</option>";
							}
						}
						?>
					</select>
				</td>
			</tr>
			<tr>
				<td class="saludo1">.: Tipo Tercero:</td>
				<td colspan="2">
					:: Contribuyente:<input type="checkbox" name="contribuyente" id="contribuyente" class="defaultcheckbox" value="<?php echo $_POST['contribuyente']; ?>" onClick="cambiocheckbox('contribuyente');" />
					:: Proveedor:<input type="checkbox" name="proveedor" id="proveedor" class="defaultcheckbox" value="<?php echo $_POST['proveedor']; ?>" onClick="cambiocheckbox('proveedor');" />
					:: Empleado:<input type="checkbox" name="empleado" id="empleado" class="defaultcheckbox" value="<?php echo $_POST['empleado']; ?>" onClick="cambiocheckbox('empleado');" />
				</td>
				<td>:: Estado:
					<select name="estado">
						<option value="S" <?php if ($_POST['estado'] == 'S') {
												echo "SELECTED";
											} ?>>SI</option>
						<option value="N" <?php if ($_POST['estado'] == 'N') {
												echo "SELECTED";
											} ?>>NO</option>
					</select>
				</td>
			</tr>
		</table>
		<input name="oculto" id="oculto" type="hidden" value="1">
		<input name="idtercero" id="idtercero" type="hidden" value="<?php echo $_POST['idtercero']; ?>">
		<?php
		if ($_POST['contribuyente'] == "1") {
			echo "<script>document.getElementById('contribuyente').checked=true;</script>";
		}
		if ($_POST['proveedor'] == "1") {
			echo "<script>document.getElementById('proveedor').checked=true;</script>";
		}
		if ($_POST['empleado'] == "1") {
			echo "<script>document.getElementById('empleado').checked=true;</script>";
		}
		$valor = $_POST['persona'];
		switch ($valor) {
			case '-1':
				break;
			case '1':
				echo "<script>
							document.form2.nombre1.disabled = true;
							document.form2.nombre1.value = '';
							document.form2.nombre2.disabled = true;
							document.form2.nombre2.value = '';
							document.form2.apellido1.disabled = true;
							document.form2.apellido1.value = '';		
							document.form2.apellido2.disabled = true;
							document.form2.apellido2.value = '';		
							document.form2.razonsocial.disabled = false;
							document.getElementById('nombre1').style.backgroundColor=668;
							document.getElementById('nombre2').style.backgroundColor=668;	
							document.getElementById('apellido1').style.backgroundColor=668;
							document.getElementById('apellido2').style.backgroundColor=668
							</script>";
				break;
			case '2':
				echo "<script>
							document.form2.nombre1.disabled = false;
							document.form2.nombre2.disabled = false;
							document.form2.apellido1.disabled = false;
							document.form2.apellido2.disabled = false;
							document.form2.razonsocial.disabled = true;
							document.form2.razonsocial.value = '';	
							document.getElementById('razonsocial').style.backgroundColor=668;
							</script>";
				break;
		}
		if ($_POST['oculto'] == '2') {
			$nr = "1";
			$sqlr = "update terceros set nombre1='$_POST[nombre1]',nombre2='$_POST[nombre2]',apellido1='$_POST[apellido1]', apellido2='$_POST[apellido2]',razonsocial='$_POST[razonsocial]',direccion='$_POST[direccion]',telefono='$_POST[telefono]',celular='$_POST[celular]',email='$_POST[email]',web='$_POST[web]',tipodoc=$_POST[tipodoc],cedulanit='$_POST[documento]',codver='$_POST[codver]',depto='$_POST[dpto]', mnpio='$_POST[mnpio]',persona=$_POST[persona],regimen=$_POST[regimen],contribuyente='$_POST[contribuyente]',proveedor='$_POST[proveedor]', empleado='$_POST[empleado]',estado='$_POST[estado]' where id_tercero=$_POST[idtercero]";
			if (!mysql_query($sqlr, $linkbd)) {
				echo "<script>despliegamodalm('visible','2','Error no se almaceno');</script>";
			} else {
				echo "<script>despliegamodalm('visible','3','Se ha Modifico el Tercero con Exito');</script>";
			}
		}
		?>
		<script type="text/javascript">
			$('#apellido1,#apellido2,#nombre1,#nombre2').alphanum({
				allow: ''
			});
		</script>
		<script type="text/javascript">
			$('#razonsocial').alphanum({
				allow: '&'
			});
		</script>
		<script type="text/javascript">
			$('#direccion').alphanum({
				allow: '-'
			});
		</script>
		<script type="text/javascript">
			$('#email').alphanum({
				allow: '@_-.'
			});
		</script>
		<script type="text/javascript">
			$('#web').alphanum({
				allow: ':._-/&@'
			});
		</script>
		<script type="text/javascript">
			$('#telefono,#celular').alphanum({
				allow: '-',
				allowSpace: true,
				allowLatin: false
			});
		</script>
		<script type="text/javascript">
			$('#documento').numeric({
				allowThouSep: false,
				allowDecSep: false
			});
		</script>
	</form>
	</div>
	</div>
</body>

</html>
<?php
require "comun.inc";
require "funciones.inc";
require "conversor.php";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
if (!checkPermisoLegacy("u", "contra-clasecontratosbusca.php")) {
	header("location: index2");
	die();
}
$scroll = $_GET['scrtop'];
$totreg = $_GET['totreg'];
$idcta = $_GET['idcta'];
$altura = $_GET['altura'];
?>
<html lang="es">

<head>
	<meta charset="UTF-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>IDEAL 10 SAS - Parametrización</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function guardar() {
			var validacion01 = document.getElementById('codigo').value
			var validacion02 = document.getElementById('nombre').value
			if (validacion01.trim() != '' && validacion02.trim() != '') {
				despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
			} else {
				despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
				document.form2.estado.focus();
				document.form2.estado.select();
			}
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

		function funcionmensaje() {}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.getElementById('oculto').value = '2';
					document.form2.submit();
					break;
			}
		}
	</script>
	<script>
		function adelante(scrtop, numpag, limreg, filtro, next) {
			document.getElementById('oculto').value = '1';
			document.getElementById('codigo').value = next;
			var idcta = document.getElementById('codigo').value;
			document.form2.action = "cont-clasecontratosedita.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
			document.form2.submit();
		}

		function atrasc(scrtop, numpag, limreg, filtro, prev) {
			document.getElementById('oculto').value = '1';
			document.getElementById('codigo').value = prev;
			var idcta = document.getElementById('codigo').value;
			document.form2.action = "contra-clasecontratosedita.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
			document.form2.submit();
		}

		function iratras(scrtop, numpag, limreg) {
			var idcta = document.getElementById('codigo').value;
			location.href = "contra-clasecontratosbusca.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg;
		}
	</script>
	<?php
	titlepag();
	?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'para']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'para']); ?>

	<span id="todastablas2"></span>
	<?php
	$numpag = $_GET['numpag'];
	$limreg = $_GET['limreg'];
	$scrtop = 26 * (int) $totreg;
	?>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='contra-clasecontratos.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='contra-clasecontratosbusca.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('para-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="iratras(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>)" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
	<form name="form2" method="post" enctype="multipart/form-data">
		<?php
		if ($_GET['idproceso'] != "") {
			echo "<script>document.getElementById('codrec').value=$_GET[idproceso];</script>";
		}
		$sqlr = "SELECT * FROM contraclasecontratos ORDER BY id DESC";
		$res = mysqli_query($linkbd, $sqlr);
		$r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
		$_POST['maximo'] = $r[0];
		if ($_POST['oculto'] == "") {
			if ($_POST['codrec'] != "" || $_GET['idproceso'] != "") {
				if ($_POST['codrec'] != "") {
					$sqlr = "SELECT * FROM contraclasecontratos where id='$_POST[codrec]'";
				} else {
					$sqlr = "SELECT * FROM contraclasecontratos where id ='$_GET[idproceso]'";
				}
			} else {
				$sqlr = "SELECT * FROM contraclasecontratos ORDER BY id DESC";
			}
			$res = mysqli_query($linkbd, $sqlr);
			$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
			$_POST['codigo'] = $row[0];
		}
		if ($_POST['oculto'] != "2") {
			$sqlr = "SELECT * FROM contraclasecontratos WHERE id=$_POST[codigo]";
			$resp = mysqli_query($linkbd, $sqlr);
			while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
				$_POST['codigo'] = $row[0];
				$_POST['nombre'] = $row[1];
				$_POST['estado'] = $row[2];
				$_POST['nomarch'] = $row[4];
			}
		}
		//NEXT
		$sqln = "SELECT * FROM contraclasecontratos WHERE id > '$_POST[codigo]' ORDER BY id ASC LIMIT 1";
		$resn = mysqli_query($linkbd, $sqln);
		$row = $resn instanceof \mysqli_result ? mysqli_fetch_row($resn) : null;
		$next = $row[0];
		//PREV
		$sqlp = "SELECT * FROM contraclasecontratos WHERE id < '$_POST[codigo]' ORDER BY id DESC LIMIT 1";
		$resp = mysqli_query($linkbd, $sqlp);
		$row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null;
		$prev = $row[0];
		?>
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="6">Editar Clase de Contrato</td>
				<td class="cerrar" style='width:7%'><a href="para-principal.php">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style='width:10%'>C&oacute;digo:</td>
				<td colspan="2" style='width:30%'>
					<a href="#" onClick="atrasc(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro; ?>, <?php echo $prev; ?>)"><img src="imagenes/back.png" alt="anterior" align="absmiddle"></a>
					<input type="text" name="codigo" id="codigo" value="<?php echo $_POST['codigo'] ?>" style='width:15%' readonly>
					<a href="#" onClick="adelante(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro; ?>, <?php echo $next; ?>)"><img src="imagenes/next.png" alt="siguiente" align="absmiddle"></a>
					<input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo">
					<input type="hidden" value="<?php echo $_POST['codrec'] ?>" name="codrec" id="codrec">
				</td>
				<td class="saludo1">Nombre</td>
				<td><input type="text" name="nombre" id="nombre" value="<?php echo $_POST['nombre'] ?>" style='width:70%'></td>
			</tr>
			<tr>
				<td class="saludo1">Plantilla</td>
				<td><input type="text" name="nomarch" id="nomarch" style="width:100%" value="<?php echo $_POST['nomarch'] ?>" readonly></td>
				<td>
					<div class='upload'>
						<a href="#" title="Cargar Documento"><input type="file" name="plantillaad" onChange="document.form2.submit();" title="(Cargar)" /><img src='imagenes/upload01.png' style="width:18px" title='(Cargar)' /></a>
					</div>
				</td>
				<td class="saludo1">Estado</td>
				<td>
					<select name="estado" id="estado" onKeyUp="return tabular(event,this)">
						<option value="S" <?php if ($_POST['estado'] == 'S') echo "SELECTED"; ?>>Activo</option>
						<option value="N" <?php if ($_POST['estado'] == 'N') echo "SELECTED"; ?>>Inactivo</option>
					</select>
				</td>
			</tr>
			<input id="estadooculto" name="estadooculto" type="hidden" value="<?php echo $_POST['estadooculto'] ?>">
			<input type="hidden" name="oculto" id="oculto" value="1">
		</table>
		<?php
		if ($_POST['oculto'] == "2") //********guardar
		{
			$sqlr = "UPDATE contraclasecontratos SET nombre='$_POST[nombre]',estado='$_POST[estado]',adjunto='$_POST[nomarch]' WHERE id=$_POST[codigo] ";
			if (!mysqli_query($linkbd, $sqlr)) {
				echo "<script>despliegamodalm('visible','2','ERROR EN LA CREACION DEL ANEXO');</script>";
				echo $sqlr;
				echo "error " . mysqli_error($linkbd);
			} else {
				$nomarch = basename($_POST['nomarch']);
				App\Storage::attempt(fn () => App\Storage::uploads()->copy("informacion/plantillas_contratacion/temp/$nomarch", "informacion/plantillas_contratacion/$nomarch"));
				echo "<script>document.form2.nombre.focus();</script>";
				echo "<script>despliegamodalm('visible','3','Se Modifico la Clase de Contrato con Exito');</script>";
			}
		}
		if (is_uploaded_file($_FILES['plantillaad']['tmp_name'])) 	//archivos
		{
			$sqlr = "SELECT adjunto FROM contraclasecontratos";
			$res = mysqli_query($linkbd, $sqlr);
			while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
				$archad[] = $row[0];
			}
			if (in_array($_FILES['plantillaad']['name'], $archad)) {
				echo "<script>despliegamodalm('visible','2','Ya existe una Plantilla con este nombre');</script>";
			} else {
				$rutaad = "informacion/plantillas_contratacion/temp/"; // @storage-path
				App\Storage::attempt(fn () => App\Storage::uploads()->deleteDirectory($rutaad));
				try {
					$archivoSubido = basename(App\Storage::uploads()->storeUpload($_FILES['plantillaad'], $rutaad, overwrite: true));
				} catch (App\Storage\StorageException) {
					$archivoSubido = '';
				}
				echo "<script>document.getElementById('nomarch').value='$archivoSubido';</script>";
			}
		}
		?>
	</form>
	</div>
	</div>
</body>

</html>
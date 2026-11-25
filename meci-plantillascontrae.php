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
	<title>IDEAL 10 SAS - Herramientas MIPG</title>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<?php titlepag(); ?>
	<script>
		function guardar() {
			if ((document.form2.fechapro.value != '') && (document.form2.nomplantilla.value != '') && (document.form2.nomarch.value != '') && (document.form2.versiona.value != '')) {
				if (confirm("Esta Seguro de Guardar")) {
					document.form2.oculto.value = 1;
					document.form2.submit();
				}
			} else {
				alert('Faltan datos para completar el registro');
				document.form2.fechapro.focus();
				document.form2.fechapro.select();
			}
		}
	</script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'meci']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'meci']); ?>

	<span id="todastablas2"></span>
	<?php
	if ($_POST['oculto'] == "") {
		$_POST['idoculto'] = $_GET['codigo'];
		$hoy = date('Y-m-d');
		$_POST['fechapro'] = $hoy;
		$linkbd = conectar_bd();
		$sqlr = "SELECT nombre,adjunto,version FROM contraclasecontratos WHERE id=$_POST[idoculto]";
		$row = mysql_fetch_row(mysql_query($sqlr, $linkbd));
		$_POST['nomplantilla'] = $row[0];
		$nomarchivo = explode(".", $row[1]);
		$_POST['nomarch'] = $nomarchivo[0];
		$_POST['exticono'] = $nomarchivo[1];
		$versiondes = explode(".", $row[2]);
		$_POST['versiona'] = $versiondes[0];
		$_POST['versionb'] = $versiondes[1];
		$_POST['oculto'] = 0;
	}
	?>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='meci-plantillascontra.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('meci-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<form name="form2" method="post" enctype="multipart/form-data">
		<script>
			activapoli("<?php echo $_POST['estadopo']; ?>")
		</script>
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="9">Aprobar Plantilla Contrataci&oacute;n</td>
				<td width="11%" class="cerrar"><a href="meci-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:12%">Fecha Aprobaci&oacute;n:</td>
				<td style="width:10%"><input name="fechapro" type="date" style="width:95%" value="<?php echo $_POST['fechapro'] ?>"></td>
				<td class="saludo1" style="width:12%"> Nombre Plantilla:</td>
				<td style="width:25%" colspan="2"><input type="text" name="nomplantilla" id="nomplantilla" value="<?php echo $_POST['nomplantilla'] ?>" readonly style="width:98%"></td>
				<td class="saludo1" style="width:12%">Nombre Archivo:</td>
				<td><input type="text" name="nomarch" id="nomarch" style="width:90%" value="<?php echo $_POST['nomarch'] ?>" readonly><?php echo traeico($_POST['exticono']) ?></td>
			</tr>
			<tr>
				<td class="saludo1">Versi&oacute;n:</td>
				<td>
					<input name="versiona" type="text" style="width:25; text-align:right;" value="<?php echo $_POST['versiona'] ?>" onKeyPress="return solonumeros(event);">.<input name="versionb" type="text" style="width:25%;" value="<?php echo $_POST['versionb'] ?>" onKeyPress="return solonumeros(event);">
				</td>
			</tr>
		</table>
		<div class="subpantallac5" style="height:64%; overflow-x: hidden;">
			<table class="inicio">
				<?php
				$linkbd = conectar_bd();
				$sqlr = "SELECT * FROM calplantillascontratacion WHERE nombreplantilla='$_POST[nomplantilla]' ORDER BY codigo DESC";
				$resp = mysql_query($sqlr, $linkbd);
				$ntr = mysql_num_rows($resp);
				echo "
					<tr>
						<td colspan='12' class='titulos'>.: Historial:</td>
					</tr>
					<tr>
						<td colspan='7'>Encontrados: $ntr</td>
					</tr>
					<tr>
						<td class='titulos2' style=\"width:5%\">Item</td>
						<td class='titulos2' style=\"width:5%\">Fecha</td>
						<td class='titulos2' style=\"width:25%\">Nombre Plantilla</td>
						<td class='titulos2' style=\"width:25%\">Nombre Archivo</td>
						<td class='titulos2' style=\"width:5%\">Formato</td>
						<td class='titulos2' style=\"width:5%\">Descargar</td>
						<td class='titulos2' style=\"width:5%\">Versi&oacute;n</td>
						<td class='titulos2' style=\"width:5%\">Estado</td>
						
					</tr>";
				$iter = 'saludo1';
				$iter2 = 'saludo2';
				$con = 1;
				while ($row = mysql_fetch_row($resp)) {
					$archalm = explode(".", $row[3]);
					echo "
					<tr class='$iter'>
						<td>$con</td>
						<td>$row[1]</td>
						<td>" . strtoupper($row[2]) . "</td>
						<td>" . strtoupper($archalm[0]) . "</td>
						<td align=\"middle\">" . traeico($row[3]) . "</td>
						<td align=\"middle\"><a href=\"informacion/calidad_documental/calidaplantillascontra/" . $row[3] . "\" target=\"_blank\" ><img src=\"imagenes/descargar.png\" title=\"(Descargar)\"></a></td>
						<td align=\"middle\">$row[4]</td>
						<td align=\"middle\">$row[5]</td>
					</tr>";
					$con += 1;
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
				}
				?>
			</table>
		</div>
		<input type="hidden" name="oculto" value="<?php echo $_POST['oculto'] ?>">
		<input type="hidden" name="idoculto" value="<?php echo $_POST['idoculto'] ?>">
		<input type="hidden" name="exticono" value="<?php echo $_POST['exticono'] ?>">
		<?php
		//********guardar
		if ($_POST['oculto'] == 1) {
			$linkbd = conectar_bd();
			$sqlr = "SELECT MAX(codigo) FROM calplantillascontratacion";
			$row = mysql_fetch_row(mysql_query($sqlr, $linkbd));
			$codigo = $row[0];
			$codigo++;
			$versiont = $_POST['versiona'] . "." . $_POST['versionb'];
			$nomar = $_POST['nomarch'] . $_POST['versiona'] . $_POST['versionb'] . "." . $_POST['exticono'];
			$sqlr = "INSERT INTO calplantillascontratacion (codigo,fechaversion,nombreplantilla,nombrearchivo,version,estado) VALUES ('$codigo', '$_POST[fechapro]','$_POST[nomplantilla]','$nomar','$versiont','S') ";
			mysql_query($sqlr, $linkbd);
			$sqlr = "UPDATE contraclasecontratos SET version='$versiont' WHERE id='$_POST[idoculto]'";
			mysql_query($sqlr, $linkbd);
			$archivoo = "informacion/plantillas_contratacion/" . $_POST['nomarch'] . "." . $_POST['exticono'];
			echo $archivoo;
			$archivod = "informacion/calidad_documental/calidaplantillascontra/" . $nomar;
			echo $archivod;
			copy($archivoo, $archivod);
			echo "<table id='ventanamensaje1' style='visibility:visible' class='inicio'><tr><td class='saludo1'><center>Se ha almacenado el la plantilla con Exito <img src='imagenes\confirm.png'></center></td></tr></table>";
		?><script>
				document.form2.oculto.value = 0;
				alert("Se ha almacenado el la plantilla con Exito");
				window.location.href = "meci-plantillascontra.php";
			</script><?php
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
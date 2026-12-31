<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=iso-8859-1");
require 'comun.inc';
require 'funciones.inc';
sesion();
$linkbd = conectar_v7();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
//error_reporting(E_ALL);
//ini_set('display_errors', '1');

?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 - Herramientas MIPG</title>
	<link rel="shortcut icon" href="favicon.ico" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="jquery-1.11.0.min.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
	<script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo filemtime('JQuery/jquery-2.1.4.min.js'); ?>"></script>
	<style>
		input[type='text'] {
			height: 30px;
		}

		input[type='search'] {
			height: 30px;
		}

		select {
			height: 30px;
		}
	</style>
	<script>
		function mostrarg(_valor) {
			document.getElementById("ventanamensaje1").style.visibility = _valor;
		}

		function guardar() {

			if (document.form2.idmodulo.value != '') {
				if (document.form2.descripcion.value != '') {
					despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
				} else {
					despliegamodalm('visible', '2', 'Agregar una descripcion');
				}
			} else {
				despliegamodalm('visible', '2', 'Seleccionar modulo');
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
					document.getElementById('oculto').value = "2";
					document.form2.submit();
					break;
			}
		}
	</script>
	<?php
	titlepag();
	?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'meci']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'meci']); ?>

	<span id="todastablas2"></span>
	<tr>
		<?php
		$data['botones'] = [
			"nuevo" => ["mostrar" => checkPermisoLegacy("w"), "evento" => "onclick", "funcion" => "document.form2.submit();"],
			"guardar" => ["mostrar" => checkPermisoLegacy("w", "contabilidad/herramientas/nivel-cuentas"), "evento" => "onclick", "funcion" => "guardar()"],
			"ventana" => ["mostrar" => true],
			"duplicar_ventana" => ["mostrar" => true, "url" => URL . "/contabilidad/herramientas/nivel-cuentas"],
		];
		getTemplateLegacy('navButtons', $data);
		?>
	</tr>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<form name="form2" method="post" enctype="multipart/form-data">
		<?php
		if (@$_POST['oculto'] == "") {
			$_POST['idayuda'] = $_GET['doc'];
			App\Storage::attempt(fn () => App\Storage::uploads()->deleteDirectory("informacion/ayudas/temp"));
			$sqlr = "SELECT idmodulo,descripcion FROM adm_ayuda WHERE idayuda= '" . $_POST['idayuda'] . "'";
			$res = mysqli_query($linkbd, $sqlr);
			$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
			$_POST['idmodulo'] = $row[0];
			$_POST['descripcion'] = $row[1];
			$sqlarc = "SELECT nomarchivo,iddet FROM adm_ayuda_det WHERE estado='S' AND tipo='D' AND idayuda='" . $_POST['idayuda'] . "'";
			$resarc = mysqli_query($linkbd, $sqlarc);
			$rowarc = $resarc instanceof \mysqli_result ? mysqli_fetch_row($resarc) : null;
			$_POST['nomarchdoc'] = $_POST['nomarchdoc1'] = $rowarc[0];
			$_POST['iddoc1'] = $rowarc[1];
			$sqlarc = "SELECT nomarchivo,iddet FROM adm_ayuda_det WHERE estado='S' AND tipo='V' AND idayuda='" . $_POST['idayuda'] . "'";
			$resarc = mysqli_query($linkbd, $sqlarc);
			$rowarc = $resarc instanceof \mysqli_result ? mysqli_fetch_row($resarc) : null;
			$_POST['nomarchvid'] = $_POST['nomarchvid1'] = $rowarc[0];
			$_POST['idvid1'] = $rowarc[1];
		}
		?>
		<table class="inicio ancho">
			<tr>
				<td class="titulos" colspan="4">Crear Ayudas</td>
				<td class="cerrar" style="width:7%" onClick="location.href='adm-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<input type='hidden' name='idayuda' id='idayuda' value='<?php echo @$_POST['idayuda']; ?>' />
				<td class="saludo1" style="width:2cm;">Modulo:</td>
				<td style="width:30%">
					<select id="idmodulo" name="idmodulo" style="width:95%;text-transform:uppercase;">
						<option value=''>Seleccione....</option>
						<?php
						$sqlr = "SELECT id_modulo,nombre FROM modulos ORDER BY id_modulo ASC";
						$res = mysqli_query($linkbd, $sqlr);
						while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
							if (@$_POST['idmodulo'] == $row[0]) {
								echo "<option style='text-transform:uppercase;' value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
								$_POST['nomodulo'] = $row[1];
							} else {
								echo "<option style='text-transform:uppercase;' value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
					<input type='hidden' name='nomodulo' id='nomodulo' value='<?php echo @$_POST['nomodulo']; ?>' />
				</td>
				<td class="tamano01" style="width:2.5cm;">Descripci&oacute;n:</td>
				<td>
					<input type="text" id="descripcion" name="descripcion" value="<?php echo @$_POST['descripcion']; ?>" style="width:100%" />

				</td>
			</tr>
		</table>
		<table class="inicio ancho">
			<tr>
				<td class="titulos" colspan="9">Informaci&oacute;n Documento</td>
			</tr>
			<tr>
				<td class="saludo1">Documentos</td>
				<td><input type="text" name="nomarchdoc" id="nomarchdoc" style="width:100%" value="<?php echo @$_POST['nomarchdoc']; ?>" readonly></td>
				<td>
					<div class='upload'>
						<a href="#" title="Cargar Documento"><input type="file" name="archivodoc" onChange="document.form2.submit();" />
							<img src='imagenes/upload01.png' style="width:18px" /></a>
					</div>
				</td>
				<input type="hidden" name="nomarchdoc1" id="nomarchdoc1" value="<?php echo @$_POST['nomarchdoc1']; ?>" />
				<input type="hidden" name="iddoc1" id="iddoc1" value="<?php echo @$_POST['iddoc1']; ?>" />
				<td class="saludo1">Videos</td>
				<td><input type="text" name="nomarchvid" id="nomarchvid" style="width:100%" value="<?php echo @$_POST['nomarchvid']; ?>" readonly></td>
				<td>
					<div class='upload'>
						<a href="#" title="Cargar Video"><input type="file" name="archivovid" onChange="document.form2.submit();" />
							<img src='imagenes/upload01.png' style="width:18px" /></a>
					</div>
				</td>
				<input type="hidden" name="nomarchvid1" id="nomarchvid1" value="<?php echo @$_POST['nomarchvid1']; ?>" />
				<input type="hidden" name="idvid1" id="idvid1" value="<?php echo @$_POST['idvid1']; ?>" />
			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="1">
		<?php
		if (@$_POST['oculto'] == "2") //********guardar
		{
			$sqlr = "UPDATE adm_ayuda SET idmodulo='" . $_POST['idmodulo'] . "',nomodulo='" . $_POST['nomodulo'] . "', descripcion='" . $_POST['descripcion'] . "' WHERE idayuda = '" . $_POST['idestado'] . "'";
			if (!mysqli_query($linkbd, $sqlr)) {
				echo "<script>alert('ERROR EN LA CREACION DEL ANEXO');document.form2.nombre.focus();</script>";
			} else {
				if ($_POST['nomarchdoc'] != $_POST['nomarchdoc1']) {
					$idayudadet = selconsecutivo('adm_ayuda_det', 'iddet');
					$trozos = explode(".", $_POST['nomarchdoc']);
					$extension = end($trozos);
					$nomar = "archivodoc$idayudadet.$extension";
					$dirdoc1 = "informacion/ayudas/temp/" . basename($_POST['nomarchdoc']); // @storage-path
					$dirdoc2 = "informacion/ayudas/fijo/$nomar"; // @storage-path
					App\Storage::attempt(fn () => App\Storage::uploads()->copy($dirdoc1, $dirdoc2));
					$sqlr2 = "INSERT INTO adm_ayuda_det (iddet,idayuda,tipo,nomarchivo,estado) VALUES ('$idayudadet', '" . $_POST['idayuda'] . "','D','$nomar','S')";
					mysqli_query($linkbd, $sqlr2);
					$sqlr = "UPDATE adm_ayuda_det SET estado='N' WHERE iddet = '" . $_POST['iddoc1'] . "'";
					mysqli_query($linkbd, $sqlr);
					echo "
							<script>
								document.getElementById('nomarchdoc').value='$nomar';
								document.getElementById('nomarchdoc1').value='$nomar';
								document.getElementById('iddoc1').value='$idayudadet';
							</script>";
				}
				if ($_POST['nomarchvid'] != $_POST['nomarchvid1']) {
					$idayudadet = selconsecutivo('adm_ayuda_det', 'iddet');
					$trozos = explode(".", $_POST['nomarchvid']);
					$extension = end($trozos);
					$nomar = "archivovid$idayudadet.$extension";
					$dirdoc1 = "informacion/ayudas/temp/" . basename($_POST['nomarchvid']); // @storage-path
					$dirdoc2 = "informacion/ayudas/fijo/$nomar"; // @storage-path
					App\Storage::attempt(fn () => App\Storage::uploads()->copy($dirdoc1, $dirdoc2));
					$sqlr2 = "INSERT INTO adm_ayuda_det (iddet,idayuda,tipo,nomarchivo,estado) VALUES ('$idayudadet', '" . $_POST['idayuda'] . "','V','$nomar','S')";
					mysqli_query($linkbd, $sqlr2);
					$sqlr = "UPDATE adm_ayuda_det SET estado='N' WHERE iddet = '" . $_POST['idvid1'] . "'";
					mysqli_query($linkbd, $sqlr);
					echo "
							<script>
								document.getElementById('nomarchvid').value='$nomar';
								document.getElementById('nomarchvid1').value='$nomar';
								document.getElementById('idvid1').value='$idayudadet';
							</script>";
				}
				echo "<script>despliegamodalm('visible','1','Se ha almacenado la Gesti�n de Documentos con Exito');</script>";
			}
		}
		if (is_uploaded_file($_FILES['archivodoc']['tmp_name'])) //archivos
		{
			$rutaad = "informacion/ayudas/temp/"; // @storage-path
			try {
				$archivoSubido = basename(App\Storage::uploads()->storeUpload($_FILES['archivodoc'], $rutaad, overwrite: true));
			} catch (App\Storage\StorageException) {
				$archivoSubido = '';
			}
			echo "<script>document.getElementById('nomarchdoc').value='$archivoSubido';</script>";
		}
		if (is_uploaded_file($_FILES['archivovid']['tmp_name'])) //archivos
		{
			$rutaad = "informacion/ayudas/temp/"; // @storage-path
			try {
				$archivoSubido = basename(App\Storage::uploads()->storeUpload($_FILES['archivovid'], $rutaad, overwrite: true));
			} catch (App\Storage\StorageException) {
				$archivoSubido = '';
			}
			echo "<script>document.getElementById('nomarchvid').value='$archivoSubido';</script>";
		}
		?>
		<div id="bgventanamodal2">
			<div id="ventanamodal2">
				<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME>
			</div>
		</div>
	</form>
	</div>
	</div>
</body>

</html>
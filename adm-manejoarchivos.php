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
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>::Spid - administraci&oacute;n</title>
	<link rel="shortcut icon" href="favicon.ico" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function cargarfuncion() {
			document.form2.oculto.value = "2";
			document.form2.submit();
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("adm");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("adm"); ?></tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" onClick="mypop=window.open('adm-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
		</div>
	<form name="form2" method="post" enctype="multipart/form-data" action="">
		<?php if ($_POST['oculto'] == "") {
			$_POST['oculto'] = "1";
		} ?>
		<table class="inicio">
			<tr>
				<td colspan="4" class="titulos" style='width:93%'>.:Consola SQL:.</td>
				<td class="cerrar" style='width:7%'><a href="adm-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td style="width:50%;">Archivos</td>
				<td>Resultado</td>
			</tr>
			<tr>
				<td class="tamano01">:&middot; Escudo:</td>
				<input type="hidden" name="oculto" id="oculto" value="1" />
				<td><input type="file" name="adnimagen1" id="adnimagen1" value="<?php echo $_POST['adnimagen1']; ?>" title="Cargar Imagen" /> </td>
				<td><input type="button" name="pri" value="cargar" onClick="cargarfuncion()" /></td>

			</tr>
		</table>
		<?php
		if ($_POST['oculto'] == "2") {
			// The coat of arms goes to the tenant's assets (imagenes/), images only.
			$esImagen = preg_match('/\.(jpe?g|png|gif)$/i', $_FILES['adnimagen1']['name'] ?? '') === 1;
			if ($esImagen && is_uploaded_file($_FILES['adnimagen1']['tmp_name'])) {
				if (App\Storage::attempt(fn () => App\Storage::assets()->storeUpload($_FILES['adnimagen1'], 'imagenes', overwrite: true))) {
					echo "<script>alert('listo');</script>";
				} else {
					echo "<script>alert('error');</script>";
				}
			}
		}
		?>
	</form>
</body>

</html>
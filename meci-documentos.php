<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
if (!checkPermisoLegacy("w", "meci-documentosbusca.php")) {
	header("location: index2");
	die();
}
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
	<meta name="viewport" content="user-scalable=no">
	<title>:: IDEAL 10 - Parametrización</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
	<script src="sweetalert2/dist/sweetalert2.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function guardar() {
			var validacion01 = document.getElementById('nombre').value;
			var validacion02 = document.getElementById('prefijo').value;
			if (document.getElementById('codigo').value != '' && validacion01.trim() != '' && validacion02.trim() != '') {
				despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
			} else {
				despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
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

		function funcionmensaje() {
			document.location.href = "meci-documentos.php";
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.getElementById('oculto').value = "2";
					document.form2.submit();
					break;
			}
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("para");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("para"); ?></tr>
		<tr>
			<td colspan="3" class="cinta">
				<a onclick="location.href='meci-documentos.php'" class="tooltip bottom mgbt"><img src="imagenes/add.png" /><span class="tiptext">Nuevo</span></a>
				<a onClick="guardar()" class="tooltip bottom mgbt"><img src="imagenes/guarda.png" /><span class="tiptext">Guardar</span></a>
				<a onclick="location.href='meci-documentosbusca.php'" class="tooltip bottom mgbt"><img src="imagenes/busca.png" /><span class="tiptext">Buscar</span></a>
				<a onClick="mypop=window.open('para-principal.php','','');mypop.focus();" class="tooltip bottom mgbt"><img src="imagenes/nv.png"><span class="tiptext">Nueva Ventana</span></a>
				<a onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="tooltip bottom mgbt"><img src="imagenes/duplicar_pantalla.png"><span class="tiptext">Duplicar pestaña</span></a>
			</td>
		</tr>
	</table>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<form name="form2" method="post">
		<?php if ($_POST['oculto'] == "") {
			$_POST['codigo'] = selconsecutivo('caldocumentos', 'id');
		} ?>
		<table class="inicio ancho">
			<tr>
				<td class="titulos" colspan="4" width='100%'>Crear Tipo de Documento</td>
				<td class="boton02" onclick="location.href='meci-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td class="saludo1" style="width:2cm;">Codigo:</td>
				<td style="width:8%;"><input type="text" class="centrartext" name="codigo" id="codigo" value="<?php echo $_POST['codigo'] ?>" style="width:100%;" readonly /></td>
				<td class="saludo1" style="width:2cm;">Nombre:</td>
				<td><input type="text" name="nombre" id="nombre" value="<?php echo $_POST['nombre'] ?>" style="width:60%;" /></td>
			</tr>
			<td class="saludo1" style="width:2cm;">Prefijo:</td>
			<td><input type="text" name="prefijo" id="prefijo" value="<?php echo $_POST['prefijo'] ?>" maxlength="2" style="width:100%;" /></td>
			<td class="saludo1" style="width:2cm;">Estado:</td>
			<td>
				<select name="estado" id="estado" onKeyUp="return tabular(event,this)">
					<option value="S" <?php if ($_POST['estado'] == 'S') echo "SELECTED"; ?>>Activo</option>
					<option value="N" <?php if ($_POST['estado'] == 'N') echo "SELECTED"; ?>>Inactivo</option>
				</select>
			</td>
			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="1">
		<?php
		if ($_POST['oculto'] == "2") {
			$mxa = selconsecutivo('caldocumentos', 'id');
			$sqlr = "INSERT INTO caldocumentos (id,nombre,prefijo,estado) VALUES ('$mxa','$_POST[nombre]','$_POST[prefijo]','$_POST[estado]') ";
			if (!mysqli_query($linkbd, $sqlr)) {
				echo "<script>despliegamodalm('visible','2',''Error no se almaceno');</script>";
			} else {
				echo "<script>despliegamodalm('visible','1','El Tipo de Documento se guardo con exito');</script>";
			}
		}
		?>
	</form>
</body>

</html>
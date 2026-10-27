<?php //V 1000 12/12/16 
?>
<!-- V 1.0 02/08/2016 -->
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
	<title>:: Spid - Presupuesto</title>
	<link href="css/css2.css" rel="stylesheet" type="text/css" />
	<link href="css/css3.css" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type='text/javascript' src='JQuery/jquery-2.1.4.min.js'></script>
	<script type="text/javascript" src="node_modules/jquery.alphanum/jquery.alphanum.js"></script>

	<script>
		function guardar() {
			var validacion01 = document.getElementById('codigo').value;
			var validacion02 = document.getElementById('nombre').value;
			if ((validacion01.trim() != '') && (validacion02.trim() != '') && (document.getElementById('tipo').value != "")) {
				despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
			} else {
				despliegamodalm('visible', '2', 'Falta informacion para Crear el Centro Costo');
			}
		}

		function despliegamodalm(_valor, _tip, mensa, pregunta) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
				if (document.getElementById('valfocus').value == "2") {
					document.getElementById('valfocus').value = '1';
					document.getElementById('codigo').focus();
					document.getElementById('codigo').select();
				}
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
			document.location.href = "presu-uniejecutora.php";
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.form2.oculto.value = "2";
					document.form2.submit();
					break;
			}
		}

		function valcodigo() {
			document.form2.oculto.value = "8";
			document.form2.submit();
		}
	</script>
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("presu");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("presu"); ?></tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" onClick="location.href='presu-uniejecutora.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="guardar();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onClick="location.href='presu-buscauniejecutora.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="<?php echo paginasnuevas("presu"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
		</div>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<form name="form2" method="post" action="presu-uniejecutora.php">
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="6">.: Agregar Unidad Ejecutora</td>
				<td class="cerrar" style="width:7%;"><a onClick="location.href='presu-principal.php'">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:8%;">.: Codigo:</td>
				<td style="width:13%;"><input type="text" name="codigo" id="codigo" value="<?php echo $_POST['codigo'] ?>" style="width:98%;" onKeyUp="return tabular(event,this)" onBlur="valcodigo();" /></td>
				<td class="saludo1" style="width:15%;">.: Nombre Unidad Ejecutora:</td>
				<td><input type="text" name="nombre" id="nombre" value="<?php echo $_POST['nombre'] ?>" style="width:80%;" onKeyUp="return tabular(event,this)" /></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:8%;">.: Tipo:</td>
				<td>
					<select name="tipo" id="tipo" style="width:98%;">
						<option value="">Seleccione...</option>
						<option value="S" <?php if ($_POST['tipo'] == "S") {
												echo "selected";
											} ?>>Entidad</option>
						<option value="N" <?php if ($_POST['tipo'] == "N") {
												echo "selected";
											} ?>>Externo</option>
					</select>
				</td>
				<td class="saludo1">.: Activo:</td>
				<td>
					<select name="estado" id="estado" style="width:8%;">
						<option value="S" <?php if ($_POST['estado'] == "S") {
												echo "selected";
											} ?>>SI</option>
						<option value="N" <?php if ($_POST['estado'] == "N") {
												echo "selected";
											} ?>>NO</option>
					</select>
				</td>
			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="1" />
		<input type="hidden" name="valfocus" id="valfocus" value="1" />
		<?php
		if ($_POST['oculto'] == "8") {
			$sqlr = "SELECT * FROM pptouniejecu WHERE id_cc='$_POST[codigo]'";
			$res = mysql_query($sqlr, $linkbd);
			$ntr = mysql_num_rows($res);
			if ($ntr > 0)
				echo "
							<script>
								despliegamodalm('visible','2','Este codigo ya existe');
								document.getElementById('valfocus').value='2';
							</script>";
		}
		if ($_POST['oculto'] == "2") {
			$sqlr = "INSERT INTO pptouniejecu (id_cc,nombre,estado,entidad)VALUES ('$_POST[codigo]','$_POST[nombre]','$_POST[estado]', '$_POST[tipo]')";
			if (!mysql_query($sqlr, $linkbd)) {
				echo "<script>despliegamodalm('visible','2','No se pudo ejecutar la petici�n');</script>";
			} else {
				echo "<script>despliegamodalm('visible','1','Se ha almacenado con Exito');</script>";
			}
		}
		?>
		<script type="text/javascript">
			$('#nombre').alphanum({
				allow: ''
			});
		</script>
		<script type="text/javascript">
			$('#codigo').numeric({
				allowThouSep: false,
				allowDecSep: false,
				allowMinus: false,
				maxDigits: 2
			});
		</script>
</body>

</html>
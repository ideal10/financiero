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
$_POST['oculto2'] = $_GET['oculto2'];
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>:: Spid - Administracion</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function crearexcel() {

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
			<button type="button" onclick="location.href='teso-ingresos.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onClick="document.form2.submit();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('principal.php','',''); mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='adm-comparacomprobantes-cont.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atr&aacute;s</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
	<form name="form2" method="post" action="">
		<input type="hidden" name="vig" id="vig" value="<?php echo $_POST['vig'] ?>">
		<input type="hidden" name="url" id="url" value="<?php echo $_POST['url'] ?>">
		<table class="inicio">
			<tr class="titulos">
				<td colspan="10">.: Metodo de Busqueda</td>
			</tr>
			<tr>
				<td style="width:10%;" class="saludo1">Tipo de Busqueda</td>
				<td style="width:10%;">
					<select name="metodo" onchange="document.form2.submit()" style="width:100%;">
						<option value="">Seleccione...</option>
						<option value="1" <?php if ($_POST['metodo'] == 1) echo 'selected="selected"'; ?>><?php echo mb_convert_encoding("Por Año", 'ISO-8859-1'); ?></option>
						<option value="2" <?php if ($_POST['metodo'] == 2) echo 'selected="selected"'; ?>>Por Mes</option>
						<option value="3" <?php if ($_POST['metodo'] == 3) echo 'selected="selected"'; ?>>Por Periodo</option>
					</select>
				</td>
				<?php
				if ($_POST['metodo'] == 1) {
				?>
					<td style="width:10%;" class="saludo1"><?php echo mb_convert_encoding("Año", 'ISO-8859-1'); ?></td>
					<td>
						<input type="text" name="anio" id="anio" value="<?php echo $_POST['anio'] ?>" onchange="document.form2.submit()">
					</td>
				<?php
					$_POST['vig'] = $_POST['anio'];
					$_POST['url'] = "plotegresos.php?vig=" . $_POST['vig'];
				}
				if ($_POST['metodo'] == 2) {
					$_POST['vig'] = 0;
				?>
					<td style="width:10%;" class="saludo1"><?php echo mb_convert_encoding("Año", 'ISO-8859-1'); ?></td>
					<td>
						<input type="text" name="anio" id="anio" value="<?php echo $_POST['anio'] ?>" onchange="document.form2.submit()">
					</td>
					<td style="width:10%;" class="saludo1">Mes</td>
					<td style="width:10%;">
						<select name="mes" onchange="document.form2.submit()" style="width:100%;">
							<option value="">Seleccione...</option>
							<option value="1" <?php if ($_POST['mes'] == 1) echo 'selected="selected"'; ?>>Enero</option>
							<option value="2" <?php if ($_POST['mes'] == 2) echo 'selected="selected"'; ?>>Febrero</option>
							<option value="3" <?php if ($_POST['mes'] == 3) echo 'selected="selected"'; ?>>Marzo</option>
							<option value="4" <?php if ($_POST['mes'] == 4) echo 'selected="selected"'; ?>>Abril</option>
							<option value="5" <?php if ($_POST['mes'] == 5) echo 'selected="selected"'; ?>>Mayo</option>
							<option value="6" <?php if ($_POST['mes'] == 6) echo 'selected="selected"'; ?>>Junio</option>
							<option value="7" <?php if ($_POST['mes'] == 7) echo 'selected="selected"'; ?>>Julio</option>
							<option value="8" <?php if ($_POST['mes'] == 8) echo 'selected="selected"'; ?>>Agosto</option>
							<option value="9" <?php if ($_POST['mes'] == 9) echo 'selected="selected"'; ?>>Septiembre</option>
							<option value="10" <?php if ($_POST['mes'] == 10) echo 'selected="selected"'; ?>>Octubre</option>
							<option value="11" <?php if ($_POST['mes'] == 11) echo 'selected="selected"'; ?>>Noviembre</option>
							<option value="12" <?php if ($_POST['mes'] == 12) echo 'selected="selected"'; ?>>Diciembre</option>
						</select>
					</td>
				<?php
					$_POST['vig'] = $_POST['anio'];
					$_POST['url'] = "plotegresos.php?anio=" . $_POST['anio'] . "&mes=" . $_POST['mes'];
					//echo $_POST[url];

				}
				if ($_POST['metodo'] == 3) {
				?>
					<td style="width:10%;" class="saludo1"><?php echo mb_convert_encoding("Año", 'ISO-8859-1'); ?></td>
					<td>
						<input type="text" name="anio" id="anio" value="<?php echo $_POST['anio'] ?>" onchange="document.form2.submit()">
					</td>
					<td style="width:10%;" class="saludo1">Mes Inicial</td>
					<td style="width:10%;">
						<select name="mes0" onchange="document.form2.submit()" style="width:100%;">
							<option value="">Seleccione...</option>
							<option value="1" <?php if ($_POST['mes0'] == 1) echo 'selected="selected"'; ?>>Enero</option>
							<option value="2" <?php if ($_POST['mes0'] == 2) echo 'selected="selected"'; ?>>Febrero</option>
							<option value="3" <?php if ($_POST['mes0'] == 3) echo 'selected="selected"'; ?>>Marzo</option>
							<option value="4" <?php if ($_POST['mes0'] == 4) echo 'selected="selected"'; ?>>Abril</option>
							<option value="5" <?php if ($_POST['mes0'] == 5) echo 'selected="selected"'; ?>>Mayo</option>
							<option value="6" <?php if ($_POST['mes0'] == 6) echo 'selected="selected"'; ?>>Junio</option>
							<option value="7" <?php if ($_POST['mes0'] == 7) echo 'selected="selected"'; ?>>Julio</option>
							<option value="8" <?php if ($_POST['mes0'] == 8) echo 'selected="selected"'; ?>>Agosto</option>
							<option value="9" <?php if ($_POST['mes0'] == 9) echo 'selected="selected"'; ?>>Septiembre</option>
							<option value="10" <?php if ($_POST['mes0'] == 10) echo 'selected="selected"'; ?>>Octubre</option>
							<option value="11" <?php if ($_POST['mes0'] == 11) echo 'selected="selected"'; ?>>Noviembre</option>
							<option value="12" <?php if ($_POST['mes0'] == 12) echo 'selected="selected"'; ?>>Diciembre</option>
						</select>
					</td>
					<td style="width:10%;" class="saludo1">Mes Final</td>
					<td style="width:10%;">
						<select name="mes1" onchange="document.form2.submit()" style="width:100%;">
							<option value="">Seleccione...</option>
							<option value="1" <?php if ($_POST['mes1'] == 1) echo 'selected="selected"'; ?>>Enero</option>
							<option value="2" <?php if ($_POST['mes1'] == 2) echo 'selected="selected"'; ?>>Febrero</option>
							<option value="3" <?php if ($_POST['mes1'] == 3) echo 'selected="selected"'; ?>>Marzo</option>
							<option value="4" <?php if ($_POST['mes1'] == 4) echo 'selected="selected"'; ?>>Abril</option>
							<option value="5" <?php if ($_POST['mes1'] == 5) echo 'selected="selected"'; ?>>Mayo</option>
							<option value="6" <?php if ($_POST['mes1'] == 6) echo 'selected="selected"'; ?>>Junio</option>
							<option value="7" <?php if ($_POST['mes1'] == 7) echo 'selected="selected"'; ?>>Julio</option>
							<option value="8" <?php if ($_POST['mes1'] == 8) echo 'selected="selected"'; ?>>Agosto</option>
							<option value="9" <?php if ($_POST['mes1'] == 9) echo 'selected="selected"'; ?>>Septiembre</option>
							<option value="10" <?php if ($_POST['mes1'] == 10) echo 'selected="selected"'; ?>>Octubre</option>
							<option value="11" <?php if ($_POST['mes1'] == 11) echo 'selected="selected"'; ?>>Noviembre</option>
							<option value="12" <?php if ($_POST['mes1'] == 12) echo 'selected="selected"'; ?>>Diciembre</option>
						</select>
					</td>
				<?php
					$_POST['vig'] = $_POST['anio'];
					$_POST['url'] = "plotegresos.php?anio=" . $_POST['anio'] . "&mes0=" . $_POST['mes0'] . "&mes1=" . $_POST['mes1'];
				}
				?>
				<td style="width:60%;"></td>
			</tr>
		</table>
		<table class="inicio" style="height:70%;">
			<tr class="titulos">
				<td>.: Grafica</td>
			</tr>
			<tr>
				<td style="text-align:center">
					<IFRAME src="<?php echo $_POST['url'] ?>" name="grafica" id="grafica" marginWidth=0 marginHeight=0 frameBorder=0 style=" width:70%; height:100%; ">
					</IFRAME>
				</td>
			</tr>
		</table>
	</form>
</body>

</html>
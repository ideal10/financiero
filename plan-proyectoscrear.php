<?php //V 1000 12/12/16 
?>
<!--V 1.0 24/02/2015-->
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
	<title>::SPID-Planeaci&oacute;n Estrategica</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<?php titlepag(); ?>
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("plan");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("plan"); ?></tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" onClick="location.href='plan-proyectoscrear.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="location.href='plan-proyectosbuscar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('plan-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
		</div>
	<form name="form2" method="post" action="">
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="9">:: Crear Proyectos</td>
				<td class="cerrar" style="width:7%" onClick="location.href='plan-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td class="saludo1" style="width:4.5cm;">:. ID:</td>
				<td><input type="text" id="idproy" name="idproy" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['idproy']; ?>" /></td>
				<td class="saludo1" style="width:3cm;">:. Cod. Proyecto:</td>
				<td><input type="text" id="codigoproy" name="codigoproy" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['codigoproy']; ?>" /></td>
				<td class="saludo1" style="width:3cm;">Nombre:</td>
				<td colspan="3"><input type="text" name="nproyecto" value="<?php echo $_POST['nproyecto']; ?>" style="width:100%;" /></td>
			</tr>
			<?php
			$sqln = "SELECT nombre, orden FROM plannivelespd WHERE estado='S' ORDER BY orden";
			$resn = mysql_query($sqln, $linkbd);
			$n = 0;
			$j = 0;
			while ($wres = mysql_fetch_array($resn)) {
				if (strcmp($wres[0], 'INDICADORES') != 0) {
					if ($wres[1] == 1) {
						$buspad = '';
					} elseif ($_POST['arrpad'][($j - 1)] != "") {
						$buspad = $_POST['arrpad'][($j - 1)];
					} else {
						$buspad = '';
					}
					if ($n == 0) {
						echo "<tr>";
					}
					echo "
								<td class='saludo1'>" . strtoupper($wres[0]) . "</td>
								<td colspan='3' style='width:35%;'>
									<select name='niveles[$j]'  onChange='document.form2.submit();' onKeyUp='return tabular(event,this)' style='width:100%;'>
										<option value=''>Seleccione....</option>";
					$sqlr = "SELECT * FROM presuplandesarrollo WHERE padre='$buspad'  ORDER BY codigo";
					$res = mysql_query($sqlr, $linkbd);
					while ($row = mysql_fetch_row($res)) {
						if ($row[0] == $_POST['niveles'][$j]) {
							$_POST['arrpad'][$j] = $row[0];
							$_POST['nmeta'] = $row[0];
							$_POST['meta'] = $row[1];
							echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
						} else {
							echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
						}
					}
					echo "</select>
													<input type='hidden' name='arrpad[$j]' value='" . $_POST['arrpad'][$j] . "' >
													<input type='hidden' name='meta' value='" . $_POST['meta'] . "' >
													<input type='hidden' name='nmeta' value='" . $_POST['nmeta'] . "' >
												</td>";
					$n++;
					if ($n > 1) {
						$n = 0;
						echo "</tr>";
					}
					$j++;
				}
			}
			?>
		</table>
		<input name="oculto" id="oculto" type="hidden" value="1">
	</form>
</body>

</html>
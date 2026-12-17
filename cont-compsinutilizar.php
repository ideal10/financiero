<?php
/**
 * RETIRED: Contabilidad > Herramientas > Estado comprobantes > Estructura >
 * Comprobantes sin utilizar now lives at
 * contabilidad/herramientas/estado-comprobantes/comprobantes-sin-utilizar
 * (app/Http/Controllers/Contabilidad/Herramientas/EstadoComprobantes/ComprobantesSinUtilizarController.php,
 * Modules\Contabilidad\ComprobantesSinUtilizar), which lists the same numbers. No
 * screen links here with parameters, so this page only forwards. The code
 * below is kept only as a record. See docs/es/comprobantes-sin-utilizar.md.
 */
header('Location: contabilidad/herramientas/estado-comprobantes/comprobantes-sin-utilizar');
exit;
?>
<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 - Contabilidad</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script>
		function generar1() {
			document.form2.oculto.value = 2;
			document.form2.action = "cont-compsinutilizar.php";
			document.form2.submit();
		}
	</script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'cont']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'cont']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="document.form2.submit()" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="<?php echo paginasnuevas("cont"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Duplicar pantalla</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='cont-estadoComprobantesEstructura.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>

	<form name="form2" method="post" action="cont-compsinutilizar.php">
		<table align="center" class="inicio">
			<tr>
				<td class="titulos" colspan="8">.: Comprobante Sin Utilizar</td>
				<td class="cerrar" style="width:7%;"><a href="cont-principal.php">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:3cm;">Tipo Comprobante:</td>
				<td style="width:25%;">
					<select name="tipocomprobante" onKeyUp='return tabular(event,this)' onChange="validar()" style="width:100%;">
						<option value="">Seleccion Tipo Comprobante</option>
						<?php
						$sqlr = "SELECT * FROM tipo_comprobante WHERE estado='S' ORDER BY nombre";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[3] == $_POST['tipocomprobante']) {
								$_POST['ntipocomp'] = $row[1];
								echo "<option value='$row[3]' SELECTED>$row[1]</option>";
							} else {
								echo "<option value='$row[3]'>$row[1]</option>";
							}
						}
						?>
					</select>
				</td>
				<input type="hidden" value="0" name="oculto">
				<td>&nbsp;<input type="button" name="generar" value="Generar" onClick="generar1()"></td>
			</tr>
		</table>
		<?php
		if ($_POST['oculto'] == '2') {
		?>
			<div class="subpantalla" style="height:68%; width:99.6%; overflow-x:hidden;">
				<table class='inicio'>
					<tr>
						<td colspan='9' class='titulos'>.: Comprobante Sin Utilizar</td>
					</tr>
					<tr>
						<td class='titulos2'>TIPO COMPROBANTE</td>
						<td class='titulos2'>COMPROBANTE</td>
					</tr>
					<?php

					$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
					if ($_POST['tipocomprobante'] == '') {
						$sqlr4 = "SELECT * FROM tipo_comprobante WHERE estado='S' ORDER BY nombre";
						$resp4 = mysqli_query($linkbd, $sqlr4);
						while ($row4 = $resp4 instanceof \mysqli_result ? mysqli_fetch_row($resp4) : null) {
							$sqlr = "SELECT MAX(numerotipo) FROM comprobante_cab 
									WHERE tipo_comp='$row4[3]'";
							//echo $sqlr.'<br>';
							$res = mysqli_query($linkbd, $sqlr);
							$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
							//echo $row[0].'<br>';
							$co = "zebra1";
							$co2 = "zebra2";
							for ($i = 1; $i <= $row[0]; $i++) {
								$sqlr2 = "SELECT tipo_comp, numerotipo FROM comprobante_cab 
									WHERE tipo_comp='$row4[3]'
									AND numerotipo='$i' ";
								//echo $sqlr.'<br>';
								$res2 = mysqli_query($linkbd, $sqlr2);

								if (($res2 instanceof \mysqli_result ? mysqli_num_rows($res2) : null) == '0') {
									$sqlr3 = "SELECT nombre FROM tipo_comprobante WHERE estado='S' AND codigo='$row4[3]'";
									$sqlr3;
									$resp3 = mysqli_query($linkbd, $sqlr3);
									$row3 = $resp3 instanceof \mysqli_result ? mysqli_fetch_row($resp3) : null;

									echo "<tr class='$co' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\"
											onMouseOut=\"this.style.backgroundColor=anterior\" style='text-transform:uppercase'>
											<td>$row3[0]</td>
											<td>$i</td>
										</tr>";
									$aux = $co;
									$co = $co2;
									$co2 = $aux;
								}
							}
						}
					} else {
						$sqlr = "SELECT MAX(numerotipo) FROM comprobante_cab 
								WHERE comprobante_cab.tipo_comp='$_POST[tipocomprobante]'";
						//echo $sqlr.'<br>';
						$res = mysqli_query($linkbd, $sqlr);
						$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
						//echo $row[0].'<br>';
						$co = "zebra1";
						$co2 = "zebra2";
						for ($i = 1; $i <= $row[0]; $i++) {
							$sqlr2 = "SELECT tipo_comp, numerotipo FROM comprobante_cab 
								WHERE comprobante_cab.tipo_comp='$_POST[tipocomprobante]'
								AND numerotipo='$i' ";
							//	echo $sqlr2.'<br>';
							$res2 = mysqli_query($linkbd, $sqlr2);

							if (($res2 instanceof \mysqli_result ? mysqli_num_rows($res2) : null) == '0') {
								$sqlr3 = "SELECT nombre FROM tipo_comprobante WHERE estado='S' AND codigo='$_POST[tipocomprobante]'";
								$resp3 = mysqli_query($linkbd, $sqlr3);
								$row3 = $resp3 instanceof \mysqli_result ? mysqli_fetch_row($resp3) : null;

								echo "<tr class='$co' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\"
										onMouseOut=\"this.style.backgroundColor=anterior\" style='text-transform:uppercase'>
										<td>$row3[0]</td>
										<td>$i</td>
									</tr>";
								$aux = $co;
								$co = $co2;
								$co2 = $aux;
							}
						}
					}
					?>

				</table>
			</div>

		<?php
		}
		?>
	</form>
	</div>
	</div>
</body>

</html>
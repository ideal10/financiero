<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
$linkbd = conectar_v7();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private");
date_default_timezone_set("America/Bogota");
session_start();
if (!checkPermisoLegacy("r", "acti-reportecontraloria.php")) {
	header("location: index2");
	die();
}
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<?php require 'head.php'; ?>
	<title>:: IDEAL 10 - Control de activos</title>
	<script>
		function csv() {
			document.form2.action = "acti-reportecontraloriacsv.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function despliegamodalm(_valor, _tip, mensa, pregunta) {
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

		function funcionmensaje() {
			document.location.href = "cont-homologacioncuentas.php";
		}
	</script>
	<?php titlepag(); ?>
<link href="css/css3.css" rel="stylesheet" type="text/css" />
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("acti");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("acti"); ?></tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='acti-reportecontraloria.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('acti-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="csv();" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar CSV</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M230-360h120v-60H250v-120h100v-60H230q-17 0-28.5 11.5T190-560v160q0 17 11.5 28.5T230-360Zm156 0h120q17 0 28.5-11.5T546-400v-60q0-17-11.5-31.5T506-506h-60v-34h100v-60H426q-17 0-28.5 11.5T386-560v60q0 17 11.5 30.5T426-456h60v36H386v60Zm264 0h60l70-240h-60l-40 138-40-138h-60l70 240ZM160-160q-33 0-56.5-23.5T80-240v-480q0-33 23.5-56.5T160-800h640q33 0 56.5 23.5T880-720v480q0 33-23.5 56.5T800-160H160Zm0-80h640v-480H160v480Zm0 0v-480 480Z"></path>
				</svg>
			</button>
		</div>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<form name="form2" action="acti-reportecontraloria.php" method="post" enctype="multipart/form-data">
		<?php
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
		if (!$_POST['oculto']) {
			$_POST['oculto'] = 1;
		}
		$vact = $vigusu;
		$sqlr = "select *from configbasica where estado='S'";
		$res = mysqli_query($linkbd, $sqlr);
		while ($row = mysqli_fetch_row($res)) {
			$_POST['nitentidad'] = $row[0];
			$_POST['entidad'] = $row[1];
			$_POST['codent'] = $row[8];
		}
		?>
		<input type="hidden" name="oculto" id="oculto" value="<?php echo $_POST['oculto'] ?>">
		<table class="inicio ancho" align="center">
			<tr>
				<td class="titulos" width="100%">Reporte para Contraloria</td>
				<td class="boton02" onclick="location.href='acti-principal.php'">Cerrar</td>
			</tr>
		</table>
		<div class="subpantallap" style="height:62.2%;width:99.6%; overflow-x:hidden;">
			<table class='inicio'>
				<tr>
					<td colspan='6' class='titulos'>Reporte</td>

				</tr>
				<tr class="centrartext">
					<td class='titulos2' style='width:5%;'>No</td>
					<td class='titulos2' style='width:10%;'>Fecha Adquisición O Baja</td>
					<td class='titulos2' style='width:15%;'>Concepto</td>
					<td class='titulos2' style='width:15%;'>Codigo Contable</td>
					<td class='titulos2' style='width:37%;'>Detalle</td>
					<td class='titulos2' style='width:8%;'>Valor</td>
				</tr>
				<?php
				$sql = "SELECT * FROM acticrearact_det";
				$res = mysqli_query($linkbd, $sql);
				$con = 1;
				$co = "zebra1";
				$co2 = 'zebra2';
				while ($row = mysqli_fetch_row($res)) {
					$rest = substr($row[1], 0, -4);

					$sqlDebito = "SELECT cuenta_activo FROM acti_activos_det WHERE tipo LIKE '$rest' AND disposicion_activos = '$row[30]' AND centro_costos LIKE '$row[14]'";
					$rowDebito = mysqli_fetch_row(mysqli_query($linkbd, $sqlDebito));
					echo "<tr class='$co' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#40b3ff';\" onMouseOut=\"this.style.backgroundColor=anterior\" >
							<td class='centrartext'>$con</td>
							<td class='centrartext'>" . $row[8] . "</td>
							<td class='centrartext'>ADQUISICION</td>
							<td class='centrartext'>" . $rowDebito[0] . "</td>
							<td>" . $row[2] . "</td>
							<td style='text-align:right;'>" . number_format($row[15], 2, ',', '.') . "</td>
							</tr>";

					$con += 1;
					$aux = $co;
					$co = $co2;
					$co2 = $aux;
					$sumavalor += $row[15];
				}
				echo "<tr class='$co' style='text-align:right;'><td colspan='5'><b>TOTALES: </b></td><td>" . number_format($sumavalor, 2, ',', '.') . "</td></tr>";

				?>
			</table>
		</div>
	</form>
</body>

</html>
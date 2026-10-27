<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
session_start();
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
	<meta name="viewport" content="user-scalable=no">
	<title>:: IDEAL 10 - Meci Calidad</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("meci");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("meci"); ?></tr>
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
			<button type="button" onClick="document.form2.submit()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
	<form name="form2" method="post" action="meci-plantillascontra.php" enctype="multipart/form-data">
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="4">:: Plnatillas Contrataci&oacute;n </td>
				<td width="11%" class="cerrar"><a href="meci-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td style="width:5%" class="saludo1">Nombre:</td>
				<td style="width:30%"><input name="nombre" type="text" value="" size="40">
				</td>
				<td style="width:13%" class="saludo1">Plantilla:</td>
				<td style="width:43%"><input name="documento" type="text" id="documento" value="" size="40"></td>
			</tr>
		</table>
		<input name="oculto" type="hidden" value="1">
		<div class="subpantallac5" style="height:68%">
			<?php
			$oculto = $_POST['oculto'];
			if ($_POST['oculto']) {
				$crit1 = " ";
				$crit2 = " ";
				if ($_POST['nombre'] != "") {
					$crit1 = " AND  nombre LIKE '%" . $_POST['nombre'] . "%' ";
				}
				if ($_POST['documento'] != "") {
					$crit2 = " AND adjunto LIKE '%$_POST[documento]%' ";
				}
				$sqlr = "SELECT * FROM contraclasecontratos WHERE estado='S' " . $crit1 . $crit2 . " ORDER BY id";
				$resp = mysqli_query($linkbd, $sqlr);
				$ntr = mysqli_num_rows($resp);
				$con = 1;
				echo "
					<table class='inicio' align='center' width='80%'>
						<tr>
							<td colspan='12' class='titulos'>.: Resultados Busqueda:</td>
						</tr>
						<tr>
							<td colspan='7'>Encontrados: $ntr</td>
						</tr>
						<tr>
							<td class='titulos2' style=\"width:5%\">Codigo</td>
							<td class='titulos2' style=\"width:25%\">Nombre Plantilla</td>
							<td class='titulos2' style=\"width:25%\">Nombre Archivo</td>
							<td class='titulos2' style=\"width:5%\">Formato</td>
							<td class='titulos2' style=\"width:5%\">Versi&oacute;n</td>
							<td class='titulos2' style=\"width:5%\">Estado</td>
							<td class='titulos2' style=\"width:5%\" >Descargar</td>
							<td class='titulos2' style=\"width:5%\" >Aprobado</td>
							<td class='titulos2' style=\"width:5%\" >Editar</td>
						</tr>";
				$iter = 'saludo1';
				$iter2 = 'saludo2';
				while ($row = mysqli_fetch_row($resp)) {
					if ($row[4] != "") {
						$descargas = '<a href="informacion/plantillas_contratacion/' . $row[4] . '" target="_blank" ><img src="imagenes/descargar.png" title="(Descargar)" ></a>';
					} else {
						$descargas = '<img src="imagenes/descargard.png" title="(Sin Plantilla)" >';
					}
					if ($row[5] == "") {
						$darversion = '<a href="meci-plantillascontrav.php?codigo=' . $row[0] . '"><img style="width:22px" src="imagenes/red_check.png" title="(Aprobar Version)" ></a>';
						$editar = '<img src="imagenes/b_editd.png"  >';
					} else {
						$darversion = '<img src="imagenes/confirm22.png" title="(Aprobado)" >';
						$editar = '<a href="meci-plantillascontrae.php?codigo=' . $row[0] . '"><img src="imagenes/b_edit.png" title="(Editar)" ></a>';
					}
					$nomarchivo = explode(".", $row[4]);
					$icoext = traeico($row[4]);
					echo "
						<tr class='$iter'>
							
							<td>$row[0]</td>
							<td>" . strtoupper($row[1]) . "</td>
							<td>" . strtoupper($nomarchivo[0]) . "</td>
							<td align=\"middle\">$icoext</td>
							<td align=\"middle\">$row[5]</td>
							<td align=\"middle\">$row[2]</td>
							<td align=\"middle\">$descargas</td>
							<td align=\"middle\">$darversion</td>
							<td align=\"middle\">$editar</td>
						</tr>";
					$con += 1;
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
				}
				echo "</table>";
			}
			?></div>
	</form>

</body>

</html>
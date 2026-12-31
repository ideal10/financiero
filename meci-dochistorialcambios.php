<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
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
	<title>IDEAL 10 - Herramientas MIPG</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'meci']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'meci']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="document.form2.menubotones.value='1';document.form2.submit();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="mypop=window.open('meci-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<?php if ($_POST['menubotones'] != "") { ?>
			<button type="button" onclick="window.open(<?php echo htmlspecialchars(json_encode(App\Storage::uploads()->url("informacion/calidad_documental/temp/historial_cambios.csv", download: true))); ?>,'_blank')" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar CSV</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M230-360h120v-60H250v-120h100v-60H230q-17 0-28.5 11.5T190-560v160q0 17 11.5 28.5T230-360Zm156 0h120q17 0 28.5-11.5T546-400v-60q0-17-11.5-31.5T506-506h-60v-34h100v-60H426q-17 0-28.5 11.5T386-560v60q0 17 11.5 30.5T426-456h60v36H386v60Zm264 0h60l70-240h-60l-40 138-40-138h-60l70 240ZM160-160q-33 0-56.5-23.5T80-240v-480q0-33 23.5-56.5T160-800h640q33 0 56.5 23.5T880-720v480q0 33-23.5 56.5T800-160H160Zm0-80h640v-480H160v480Zm0 0v-480 480Z"></path>
				</svg>
			</button>
			<?php } ?>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<form name="form2" method="post" action="meci-dochistorialcambios.php" enctype="multipart/form-data">
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="8">:: Historial de Cambios</td>
				<td width="11%" class="cerrar"><a href="meci-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td style="width:5%" class="saludo1">Proceso:</td>
				<td style="width:25%"><input name="nombre" type="text" value="" style="width:90%"></td>
				<td style="width:10%" class="saludo1">C&oacute;digo SPID:</td>
				<td style="width:15%"><input name="documento" type="text" id="documento" style="width:90%" value="" maxlength="16"></td>
				<td style="width:5%" class="saludo1">Mes:</td>
				<td style="width:10%">
					<select name="mes">
						<?php
						$meses = ["Enero", "Febrero", "Marzo", "Abril", "Mayo", "Junio", "Julio", "Agosto", "Septiembre", "Octubre", "Noviembre", "Diciembre"];
						for ($i = -1; $i <= 11; $i++) {
							if ($_POST['mes'] == $i) {
								$seleccion = " SELECTED";
							} else {
								$seleccion = "";
							}
							if ($i >= 0) {
								echo '<option value="' . $i . '" ' . $seleccion . '>' . $meses[$i] . '</option>';
							} else {
								echo '<option value="' . $i . '" ' . $seleccion . '>Seleccione...</option>';
							}
						}
						?>
					</select>
				</td>
				<td style="width:5%" class="saludo1">A&ntilde;o:</td>
				<td>
					<select name="ano">
						<?php
						for ($i = date('o'); $i >= 1910; $i--) {
							if ($_POST['ano'] == $i) {
								$seleccion = " SELECTED";
							} else {
								$seleccion = "";
							}
							echo '<option value="' . $i . '" ' . $seleccion . '>' . $i . '</option>';
						}
						?>
					</select>
				</td>
			</tr>
		</table>
		<input name="oculto" type="hidden" value="1">
		<input name="oculmes" type="hidden" value="<?php echo $_POST['oculmes'] ?>">
		<input name="conarch" type="hidden" value="<?php echo $_POST['conarch'] ?>">
		<input name="menubotones" id="menubotones" type="hidden" value="<?php echo $_POST['menubotones'] ?>">
		<div class="subpantallac5" style="height:68%">
			<?php
			if ($_POST['oculmes'] == "") {
			?><script>
					document.form2.mes.value = -1;
					document.form2.oculmes.value = 1
				</script><?php
						}
						$oculto = $_POST['oculto'];
						if ($_POST['oculto']) {
							$contad = 0;
							$crit1 = " ";
							$crit2 = " ";
							$crit3 = " ";
							$namearch = "informacion/calidad_documental/temp/historial_cambios.csv"; // @storage-path
							$Descriptor1 = fopen('php://temp', 'w+');
							if ($_POST['nombre'] != "") {
								$crit1 = " AND cgd.proceso= ANY (SELECT id FROM calprocesos WHERE nombre LIKE '%" . $_POST['nombre'] . "%') ";
							}
							if ($_POST['documento'] != "") {
								$crit2 = " AND cgd.codigospid LIKE '%$_POST[documento]%' ";
							}
							if ($_POST['mes'] != -1) {
								$ames = $_POST['mes'] + 1;
								$crit3 = " AND (cld.fechaprov >= '" . $_POST['ano'] . "-" . $ames . "-01' AND cld.fechaprov <= '" . $_POST['ano'] . "-" . $ames . "-31') ";
							}
							//sacar el consecutivo 
							$sqlr = "SELECT cgd.*, cld.* FROM calgestiondoc cgd, callistadoc cld WHERE cgd.idarchivo=cld.id AND cld.mejocam = '1' " . $crit1 . $crit2 . $crit3 . " ORDER BY cgd.proceso, cgd.id";
							$resp = mysqli_query($linkbd, $sqlr);
							$ntr = $resp instanceof \mysqli_result ? mysqli_num_rows($resp) : null;
							$con = 1;
							echo "
					<table class='inicio' align='center' width='80%'>
						<tr>
							<td colspan='11' class='titulos'>.: Resultados Busqueda:</td>
						</tr>
						<tr>
							<td colspan='7'>Encontrados: $ntr</td>
						</tr>
						<tr>
							<td class='titulos2' style=\"width:3%\">Item</td>
							<td class='titulos2' style=\"width:7%\">C&oacute;digo SPID</td>
							<td class='titulos2' style=\"width:18%\">Procesos - Documento - Pol&iacute;tica</td>
							<td class='titulos2' style=\"width:3%\" >Plantilla</td>
							<td class='titulos2' style=\"width:3%\" >Descripci&oacute;n</td>
							<td class='titulos2' style=\"width:3%\">Versi&oacute;n</td>
							<td class='titulos2' style=\"width:4%\">Fecha de cambio</td>
						</tr>";
							fputs($Descriptor1, "ITEM;CODIGO SPID;PROCESOS-DOCUMENTOS-POLITICAS;ARCHIVO;CAMBIOS;VERSION;FECHA CAMBIOS\r\n");
							$iter = 'saludo1';
							$iter2 = 'saludo2';
							while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
								$sqlr2 = "SELECT nombre FROM calprocesos WHERE id='" . $row[1] . "'";
								$res2 = mysqli_query($linkbd, $sqlr2);
								$row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null;
								$procesos = $row2[0];
								$sqlr2 = "SELECT nombre FROM caldocumentos WHERE id='" . $row[2] . "'";
								$res2 = mysqli_query($linkbd, $sqlr2);
								$row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null;
								$documentos = $row2[0];
								$sqlr2 = "SELECT descripcion_valor FROM dominios WHERE nombre_dominio='TIPOS_DE_POLITICAS' AND valor_inicial='" . $row[3] . "'";
								$res2 = mysqli_query($linkbd, $sqlr2);
								$row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null;
								$politicas = $row2[0];
								$bdescargar = '<a href="' . htmlspecialchars(App\Storage::uploads()->url("informacion/calidad_documental/documentos/" . basename($row[15]))) . '" target="_blank" ><img src="imagenes/descargar.png" title=\'(Descargar)\' title="(Descargar)" ></a>';
								$bdescrip = '<a href="' . htmlspecialchars(App\Storage::uploads()->url("informacion/calidad_documental/cambios/" . basename($row[18]))) . '" target="_blank" ><img src="imagenes/stock_task.png" style="width:20px; height:20px" title="(Mejoras o cambios)"></a>';
								$contad++;
								if ($politicas == "") {
									$nprocesos = $procesos . " - " . $documentos;
								} else {
									$nprocesos = $procesos . " - " . $documentos . " - " . $politicas;
								}

								echo "
						<tr class='$iter'>
							<td>" . $con . "</td>
							<td>" . $row[4] . "</td>
							<td>" . strtoupper($nprocesos) . "</td>
							<td align=\"middle\">" . $bdescargar . "</td>
							<td align=\"middle\">" . $bdescrip . "</td>
							<td align=\"middle\">" . $row[11] . "</td>
							<td align=\"middle\">" . $row[13] . "</td>
						</tr>";
								$_POST['conarch'] = "";
								fputs($Descriptor1, $con . ";" . $row[4] . ";" . strtoupper($procesos) . "-" . strtoupper($documentos) . "-" . strtoupper($politicas) . ";" . $row[15] . ";" . $_POST['conarch'] . ";" . $row[11] . ";" . $row[13] . "\r\n");
								$con += 1;
								$aux = $iter;
								$iter = $iter2;
								$iter2 = $aux;
							}
							echo "</table>";
							App\Storage::uploads()->writeStream($namearch, $Descriptor1);
							fclose($Descriptor1);
						}
							?>
		</div>
	</form>
	</td>
	</tr>
	</table>
	</div>
	</div>
</body>

</html>
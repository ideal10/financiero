<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
require "conversor.php";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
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
	<title>IDEAL 10 - Tesoreria</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/funciones.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
	<script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo filemtime('JQuery/jquery-2.1.4.min.js'); ?>"></script>
	<script language="JavaScript1.2">
		function validar() {
			document.form2.oculto.value = '1';
			document.form2.submit();
		}

		function pdf() {
			document.form2.action = "pdfpredial.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
	</script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='teso-reportepredios.php'" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='teso-reportepredios.php'" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" <?php if (\App\LegacyNumber::of($_POST['oculto']) == 2) { ?> onClick="pdf()" <?php } ?> class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
			<button type="button" onclick="window.open('<?php echo htmlspecialchars(App\Storage::uploads()->url("archivos/" . $_SESSION['usuario'] . "reportepredios.csv", download: true)); ?>','_blank')" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar CSV</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M230-360h120v-60H250v-120h100v-60H230q-17 0-28.5 11.5T190-560v160q0 17 11.5 28.5T230-360Zm156 0h120q17 0 28.5-11.5T546-400v-60q0-17-11.5-31.5T506-506h-60v-34h100v-60H426q-17 0-28.5 11.5T386-560v60q0 17 11.5 30.5T426-456h60v36H386v60Zm264 0h60l70-240h-60l-40 138-40-138h-60l70 240ZM160-160q-33 0-56.5-23.5T80-240v-480q0-33 23.5-56.5T160-800h640q33 0 56.5 23.5T880-720v480q0 33-23.5 56.5T800-160H160Zm0-80h640v-480H160v480Zm0 0v-480 480Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='teso-informespredios.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<?php
	$vigencia = date('Y');
	$vact = $_SESSION['vigencia'];
	?>
	<form name="form2" method="post" action="">
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="5">Causacion Predial</td>
				<td class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo3">Codigo Catastral:</td>
				<td>
					<input id="codcat" type="text" name="codcat" size="20" onKeyUp="return tabular(event,this)" onBlur="buscar(event)" value="<?php echo $_POST['codcat'] ?>">
					<input id="ord" type="text" name="ord" size="3" value="<?php echo $_POST['ord'] ?>" readonly><input id="tot" type="text" name="tot" size="3" value="<?php echo $_POST['tot'] ?>" readonly>
					<a href="#" onClick="mypop=window.open('catastral-ventana.php','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=900,height=500px');mypop.focus();"><img src="imagenes/buscarep.png"></a>
					<input name="oculto" type="hidden" value="<?php echo $_POST['oculto'] ?>">
				</td>
				<td>
					<input type="button" name="buscar" value="Buscar Predio" onClick="validar()">
				</td>
			</tr>
		</table>
		<div class="subpantallac" style="height:65%; overflow-x:hidden;">
			<table class="inicio">
				<tr>
					<td class="titulos" colspan="9">Predios a Causar</td>
				</tr>
				<tr>
					<td class='titulos2'><img src='imagenes/plus.gif'></td>
					<td class="titulos2">No</td>
					<td class="titulos2">Cod Catastral</td>
					<td class="titulos2">Direccion</td>
					<td class="titulos2">Cedula/Nit</td>
					<td class="titulos2">Propietario</td>
					<td class="titulos2">Tipo Predio</td>
					<td class="titulos2">Clasificacion</td>
					<td class="titulos2">Avaluo</td>
				</tr>
				<?php
				if (\App\LegacyNumber::of($_POST['oculto']) >= 1) {
					$sqlr = "select tesopredios.cedulacatastral, tesopredios.avaluo, tesopredios.direccion, tesopredios.documento, tesopredios.tipopredio, tesopredios.estratos, tesopredios.ord, tesopredios.tot from tesopredios ";
					$res = mysqli_query($linkbd, $sqlr);
					$np = 1;
					$codcat = "'" . $row[0] . "'";
					$ord = "'" . $row[6] . "'";
					$tot = "'" . $row[7] . "'";
					$tpredial = 0;
					$tbomberil = 0;
					$tambiental = 0;
					$namearch = "archivos/" . $_SESSION['usuario'] . "reportepredios.csv"; // @storage-path
					$Descriptor1 = fopen('php://temp', 'w+');
					fputs($Descriptor1, "No;cedula_catastral; direccion; documento_propietario; nombre_propietario; tipo_predio; clasificacion; avaluo\r\n");
					while ($row = ($res ? mysqli_fetch_row($res) : null)) {
						$nter = buscatercero($row[3]);
						echo "
								<tr class='saludo3'>
									<td class='titulos2'>
										<a onClick=\"verDetallePredial($np, $codcat, $ord, $tot)\" style='cursor:pointer;'>
											<img id='img" . $np . "' src='imagenes/plus.gif'>
										</a>
									</td>
									<td>$np</td>
									<td>$row[0]</td>
									<td>$row[2]</td>
									<td>$row[3]</td>
									<td>$nter</td>
									<td>$row[4]</td>
									<td>$row[5]</td>
									<td align='right'>" . number_format((float) ($row[1] ?? 0), 2, ',', '.') . "</td>
								</tr>
								<tr>
									<td align='center'></td>
									<td colspan='8' align='right'>
										<div id='detalle" . $np . "' style='display:none'></div>
									</td>
								</tr>";
						fputs($Descriptor1, $np . ";'" . $row[0] . "';" . $row[2] . ";" . $row[3] . ";" . $nter . ";" . $row[4] . ";" . $row[5] . ";" . $row[1] . "\r\n");
						$tpredial += $predial;
						$tbomberil += $bomberil;
						$tambiental += $ambiental;
						$np += 1;
					}
					App\Storage::uploads()->writeStream($namearch, $Descriptor1);
					fclose($Descriptor1);
				}
				?>
			</table>
		</div>
	</form>
	</div>
	</div>
</body>

</html>
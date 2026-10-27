<?php //V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
require "validaciones.inc";
require "conversor.php";
session_start();
$linkbd = conectar_bd();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
?>
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>:: SPID - Presupuesto</title>

	<script>
		//************* ver reporte ************
		//***************************************
		function verep(idfac) {
			document.form1.oculto.value = idfac;
			document.form1.submit();
		}
	</script>
	<script>
		//************* genera reporte ************
		//***************************************
		function genrep(idfac) {
			document.form2.oculto.value = idfac;
			document.form2.submit();
		}
	</script>

	<link href="css/css2.css" rel="stylesheet" type="text/css" />
	<link href="css/css3.css" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/funciones.js"></script>
	<?php titlepag(); ?>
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
			<button type="button" onclick="location.href='presu-saldoscuentas.php'" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="document.form2.submit();" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('presu-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='<?php echo "archivos/" . $_SESSION['usuario'] . "SALDOS_RUBROS.csv"; ?>'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar CSV</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M230-360h120v-60H250v-120h100v-60H230q-17 0-28.5 11.5T190-560v160q0 17 11.5 28.5T230-360Zm156 0h120q17 0 28.5-11.5T546-400v-60q0-17-11.5-31.5T506-506h-60v-34h100v-60H426q-17 0-28.5 11.5T386-560v60q0 17 11.5 30.5T426-456h60v36H386v60Zm264 0h60l70-240h-60l-40 138-40-138h-60l70 240ZM160-160q-33 0-56.5-23.5T80-240v-480q0-33 23.5-56.5T160-800h640q33 0 56.5 23.5T880-720v480q0 33-23.5 56.5T800-160H160Zm0-80h640v-480H160v480Zm0 0v-480 480Z"></path>
				</svg>
			</button>
		</div>
	<tr>
		<td colspan="3" class="tablaprin">
			<form action="" method="post" enctype="multipart/form-data" name="form2">
				<div class="subpantallap">
					<table class="inicio" width="99%">
						<tr>
							<td height="25" colspan="4" class="titulos">
								Saldos Cuentas <input name="oculto" type="hidden" value="1">
							</td>
							<td class="cerrar">
								<a href="presu-principal.php">Cerrar</a>
							</td>
						</tr>
						<tr>
							<td class="titulos2">Item</td>
							<td class="titulos2">Sector </td>
							<td class="titulos2">Rubro</td>
							<td class="titulos2">Nombre Rubro</td>
							<td class="titulos2">Saldo</td>
						</tr>
						<?php
						$oculto = $_POST['oculto'];
						$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
						if ($oculto != "") {
							$sqlr = "Select distinct * from pptocuentas_sectores where  (vigenciai=" . $vigusu . " or vigenciaf=" . $vigusu . ")  order by cuenta";
							$resp = mysql_query($sqlr, $linkbd);
							$co = 'zebra1';
							$co2 = 'zebra2';
							$i = 1;
							$namearch = "archivos/" . $_SESSION['usuario'] . "SALDOS_RUBROS.csv";
							$Descriptor1 = fopen($namearch, "w+");
							fputs($Descriptor1, "ITEM;SECTOR;RUBRO;NOMBRE RUBRO;SALDO\r\n");
							while ($r = mysql_fetch_row($resp)) {
								$nomcta = existecuentain($r[0]);
								$saldo = consultasaldo($r[0], $vigusu, $vigusu);
								echo "<tr class='$co'>
						<td>$i</td>
						<td>$r[1]</td>
						<td>$r[0]</td>
						<td>$nomcta</td>
						<td>" . number_format($saldo, 2, ",", ".") . "</td>
					</tr>";
								fputs($Descriptor1, $i . ";" . $r[1] . ";" . $r[0] . ";" . $nomcta . ";" . $saldo . "\r\n");
								$aux = $co;
								$co = $co2;
								$co2 = $aux;
								$i = 1 + $i;
								$saldo = 0;
							}
							fclose($Descriptor1);
							$_POST['oculto'] = "";
						}
						?>
					</table>
				</div>
			</form>
		</td>
	</tr>
	</table>
</body>

</html>
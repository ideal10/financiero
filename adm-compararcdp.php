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
			<button type="button" onClick="document.form2.submit();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('adm-principal.php','',''); mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='adm-comparavalorcomprobantes.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atr&aacute;s</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
	<form name="form2" method="post" action="">
		<input type="hidden" name="nn[]" id="nn[]" value="<?php echo $_POST['nn'] ?>">


		<?php
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);

		echo "<table class='inicio' align='center'>
							<tr class='titulos' style='text-align:center;'>
								<td style='width:7%;'>No cdp - tabla original</td>
								<td style='width:7%;'>No cdp - tabla general</td>
								<td style='width:7%;'>Valor cdp - tabla original</td>
								<td style='width:7%;'>Valor cdp - tabla general</td>
								<td style='width:7%;'>Tipo de comprobante</td>
								<td style='width:0.5%;'></td>
							</tr>
						</table>";
		$iter = 'saludo1b';
		$iter2 = 'saludo2b';
		$filas = 1;
		?>
		<div class="subpantallac5" style="height:70%; width:99.6%; margin-top:0px; overflow-x:hidden" id="divdet">
			<table class='inicio' align='center'>
				<?php
				$sqlr = "select consvigencia,saldo from pptocdp where estado!='N' and vigencia='$vigusu'";
				$r = mysql_query($sqlr, $linkbd);
				while ($row = mysql_fetch_row($r)) {
					$sqlr1 = "select sum(valdebito), sum(valcredito), numerotipo,tipo_comp from pptocomprobante_det where vigencia='$vigusu' and estado!='0' and numerotipo='$row[0]' and tipo_comp='6'";
					$r1 = mysql_query($sqlr1, $linkbd);
					$row1 = mysql_fetch_row($r1);

					if ($row[1] != ($row1[0] - $row1[1])) {
						$stilo = "background-color:#FF9";
					} else $stilo = "background-color:#AADFFB";
					echo "<tr class='$iter' style='$stilo' >
	                                <td style='width:7%;'>$row[0]</td>
	                                <td style='width:7%;'>$row1[2]</td>
									<td style='width:7%;' style='text-align:right;'>" . number_format($row[1]) . "</td>
									<td style='width:7%;' style='text-align:right;'>" . number_format($row1[0] - $row1[1]) . "</td>
									<td style='width:7%;' style='text-align:right;'>$row1[3]</td>
								
								</tr>";
				}

				echo "</table>";

				?>

		</div>

	</form>
</body>

</html>
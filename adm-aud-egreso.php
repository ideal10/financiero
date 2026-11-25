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
	<title>IDEAL 10 SAS - Administración</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function crearexcel() {

		}
	</script>
	<?php titlepag(); ?>

</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'adm']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'adm']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="mypop=window.open('principal.php','',''); mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='adm-comparacomprobantes-cont.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<form name="form2" method="post" action="">
		<input type="hidden" name="nn[]" id="nn[]" value="<?php echo $_POST['nn'] ?>">
		<table class='inicio' align='center'>
			<tr>
				<td colspan='6' class='titulos'>.: Buscar Egresos</td>
			</tr>
			<tr>
				<td style="width:10%;" class="saludo1"><?php echo mb_convert_encoding("Año", 'ISO-8859-1'); ?></td>
				<td style="width:10%;">
					<select name="anio" onchange="document.form2.submit()" style="width:100%;">
						<option value="0">Seleccione...</option>
						<option value="1" <?php if ($_POST['anio'] == 1) echo 'selected="selected"'; ?>>2016</option>
						<option value="2" <?php if ($_POST['anio'] == 2) echo 'selected="selected"'; ?>>2015</option>
						<option value="3" <?php if ($_POST['anio'] == 3) echo 'selected="selected"'; ?>>2014</option>
					</select>
				</td>
				<td style="width:10%;" class="saludo1"><?php echo mb_convert_encoding("Mes", 'ISO-8859-1'); ?></td>
				<td style="width:10%;">
					<select name="mes" onchange="document.form2.submit()" style="width:100%;">
						<option value="0">Todo</option>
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
				<td style="width:60%;"></td>
			</tr>
		</table>

		<?php
		//$vigusu=vigencia_usuarios($_SESSION[cedulausu]);
		// $sqlr="select count(*) from tesoegresos T, comprobante_cab C where T.id_egreso=C.numerotipo and C.tipo_comp=6 order by T.id_egreso ";
		// $r=mysql_query($sqlr,$linkbd);
		// $row =mysql_fetch_row($r);
		// $ntr=$row[0];

		if ($_POST['anio'] != 0) {
			if ($_POST['anio'] == 1) {
				$fanio = 2016;
			}
			if ($_POST['anio'] == 2) {
				$fanio = 2015;
			}
			if ($_POST['anio'] == 3) {
				$fanio = 2014;
			}
		} else {
			$fanio = 2016;
		}
		if ($_POST['mes'] != 0) {
			if ($_POST['mes'] < 10) {
				$fmes = "0" . $_POST['mes'];
				$fimes = $fmes;
			} else {
				$fmes = $_POST['mes'];
				$fimes = $fmes;
			}
		} else {
			$fimes = "01";
			$fmes = "12";
		}
		$fecha = $fanio . "-" . $fimes . "-01";
		$ffecha = $fanio . "-" . $fmes . "-31";

		$sqlr = "select count(*) from tesoegresos where fecha>='$fecha' and fecha<='$ffecha'";
		//echo $sqlr;
		$r = mysql_query($sqlr, $linkbd);
		$row = mysql_fetch_row($r);
		$eet = $row[0];

		$sqlr = "select count(*) from comprobante_cab C where C.tipo_comp=6 and fecha>='$fecha' and fecha<='$ffecha'";
		$r = mysql_query($sqlr, $linkbd);
		$row = mysql_fetch_row($r);
		$eec = $row[0];

		echo mb_convert_encoding("
                            <table class='inicio' align='center'>
                                <tr>
                                    <td colspan='6' class='titulos'>.: Resultados Busqueda:</td>
                                </tr>
                                <tr>
                                    <td colspan='6'>Egresos Encontrados: Tesoreria: $eet - Contabilidad: $eec</td>
                                </tr>", 'ISO-8859-1');


		echo "<tr class='titulos ' style='text-align:center;'>
								<td></td>
								<td></td>
								<td >Tesoreria</td>
								<td colspan='2' >Contabilidad</td>
							</tr>
							<tr class='titulos' style='text-align:center;'>
								<td style='width:7%;'>Id Egreso</td>
								<td style='width:68%;'>Concepto</td>
								<td style='width:6.8%;'>Valor Total</td>
								<td style='width:7%;'>Total Debito</td>
								<td style='width:7%;'>Total Credito</td>
							</tr>
						</table>";
		$iter = 'saludo1b';
		$iter2 = 'saludo2b';
		$filas = 1;
		?>
		<div class="subpantallac5" style="height:30%; width:99.6%; margin-top:0px; overflow-x:hidden" id="divdet">
			<table class='inicio' align='center'>
				<?php
				if ($_POST['anio'] != 0) {
					if ($_POST['anio'] == 1) {
						$fanio = 2016;
					}
					if ($_POST['anio'] == 2) {
						$fanio = 2015;
					}
					if ($_POST['anio'] == 3) {
						$fanio = 2014;
					}
				} else {
					$fanio = 2016;
				}
				if ($_POST['mes'] != 0) {
					if ($_POST['mes'] < 10) {
						$fmes = "0" . $_POST['mes'];
						$fimes = $fmes;
					} else {
						$fmes = $_POST['mes'];
						$fimes = $fmes;
					}
				} else {
					$fimes = "01";
					$fmes = "12";
				}
				$fecha = $fanio . "-" . $fimes . "-01";
				$ffecha = $fanio . "-" . $fmes . "-31";
				$sqlr = "select T.id_egreso, T.concepto, T.valortotal, T.estado from tesoegresos T where fecha>='$fecha' and fecha<='$ffecha' order by T.id_egreso desc";
				//echo $sqlr;
				$resp = mysql_query($sqlr, $linkbd);
				while ($row = mysql_fetch_row($resp)) {
					$sqlr1 = "SELECT sum(valdebito), sum(valcredito) FROM comprobante_det WHERE tipo_comp=6 AND numerotipo=$row[0]";
					$resp1 = mysql_query($sqlr1, $linkbd);
					$row1 = mysql_fetch_row($resp1);
					$stilo = "";
					if (($row[2] != $row1[0])) {
						$stilo = "background-color:#FF9";
					}
					if (($row1[1] != $row1[0])) {
						$stilo = "background-color:#FF9";
					}
					$stado = "";
					if ($row[3] == 'N') {
						$stado = "color:red";
					}
					echo "<tr class='$iter' style='$stilo; $stado;' >
	                                <td style='width:7%;'>$row[0]</td>
	                                <td>$row[1]</td>
									<td style='width:7%;' style='text-align:right;'>" . number_format((float) ($row[2] ?? 0)) . "</td>
									<td style='width:7%;' style='text-align:right;'>" . number_format((float) ($row1[0] ?? 0)) . "</td>
									<td style='width:7%;' style='text-align:right;'>" . number_format((float) ($row1[1] ?? 0)) . "</td>
								
								</tr>";

					$con += 1;
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
					$filas++;
				}
				echo "</table>";



				?>

		</div>
		<?php
		$dif = $eet - $eec;
		echo "<table class='inicio' align='center'>
                        <tr>
                            <td colspan='6' class='titulos'>.: Egresos No Encontrados en Contabilidad: $dif</td>
						</tr>
						<tr class='titulos' style='text-align:center;'>
							<td style='width:7%;'>Id Egreso</td>
							<td>Concepto</td>
							<td style='width:7%;'>Valor Debito</td>
						</tr>
					</table>";
		?>
		<div class="subpantallac5" style="height:18%; width:99.6%; margin-top:0px; overflow-x:hidden" id="divdet">
			<table class='inicio' align='center'>
				<?php
				$sqlr = "select * from tesoegresos";
				$resp = mysql_query($sqlr, $linkbd);
				$iter = 'saludo1b';
				$iter2 = 'saludo2b';
				$filas = 1;
				while ($row = mysql_fetch_row($resp)) {
					$sqlr1 = "select * from comprobante_cab where tipo_comp=6 and numerotipo=$row[0]";
					$resp1 = mysql_query($sqlr1, $linkbd);
					$row1 = mysql_fetch_row($resp1);
					//echo $row1[1]."<br>";
					if ($row[13] == 'N') {
						$stado = "color:red";
					}
					if ($row1[0] == '') {
						echo "<tr class='$iter' $stado;' >
								<td style='width:7%;'>$row[0]</td>
								<td>$row[8]</td>
								<td style='width:7%;'>$row[5]</td>
								";

						$con += 1;
						$aux = $iter;
						$iter = $iter2;
						$iter2 = $aux;
						$filas++;
					}
				}
				echo "</table>";
				?>
	</form>
	</div>
	</div>
</body>

</html>
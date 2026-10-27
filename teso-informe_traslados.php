<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
sesion();
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang=es>

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>:: IDEAL 10 - Tesorer&iacute;a</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css">
	<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css">
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css">
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">
	<script>
		function crearexcel() {
			document.form2.action = "teso-trasladosbancosexcel.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function validar() {
			document.form2.submit();
		}

		function pdf() {
			document.form2.action = "teso-pdftraslados.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
	</script>
	<?php
	titlepag();

	?>
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("teso");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("teso"); ?></tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" onClick="location.href='teso-traslados.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="crearexcel()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
				</svg>
			</button>
		</div>
	<form name="form2" method="post" action="">
		<div class="loading-container" id="divcarga">
			<p class="text-loading" data-loading="IDEAL 10">IDEAL 10</p>
		</div>

		<table class="inicio ancho">
			<tr>
				<td class="titulos" colspan="7">:. Buscar Traslados de Bancos </td>
				<td class="cerrar" style="width:7%" onClick="location.href='teso-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td class="tamano01" style="width:2.5cm;">Fecha Inicial: </td>
				<td style="width:12%"><input name="fechaini" type="text" id="fc_1198971545" title="DD/MM/YYYY" value="<?php echo $_POST['fechaini']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" style="width:100%;;" class="colordobleclik" onDblClick="displayCalendarFor('fc_1198971545');" autocomplete="off" onChange=""></td>
				<td class="tamano01" style="width:2.5cm;">Fecha Final: </td>
				<td style="width:12%"><input name="fechafin" type="text" id="fc_1198971546" title="DD/MM/YYYY" value="<?php echo $_POST['fechafin']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" style="width:100%;" class="colordobleclik" onDblClick="displayCalendarFor('fc_1198971546');" autocomplete="off" onChange=""></td>
				<td><em class="botonflechaverde" onClick="document.form2.submit();">Buscar</em></td>
				<td></td>
				<input name="oculto" type="hidden" value="1"><input name="var1" type="hidden" value=<?php echo $_POST['var1']; ?>>
			</tr>
		</table>
		<?php
		if ($_POST['oculto'] != '') {
			if (($_POST['fechaini'] != "" && $_POST['fechafin'] != "") || ($_POST['numero'] != "")) {
				$crit2 = " ";
				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechaini'], $fecha);
				$fechai = "$fecha[3]-$fecha[2]-$fecha[1]";
				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechafin'], $fecha);
				$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
				$crit2 = " AND fecha BETWEEN '$fechai' AND '$fechaf'";

				$sqlr = "SELECT * FROM tesotraslados WHERE estado <> '' $crit2 ORDER BY id_trasladocab DESC";
				$resp = mysqli_query($linkbd, $sqlr);
				$ntr = ($resp ? mysqli_num_rows($resp) : 0);
				$con = 1;
				echo "
						<table class='tablamv'>
							<thead>
								<tr style='text-align:left;'><th colspan='5' class='titulos'>.: Resultados Busqueda: $ntr</th></tr>
								<tr>
									<th class='titulosnew00' style='width:5%'><center>No Traslado</th>
									<th class='titulosnew00' style='width:8%'><center>Fecha</th>
									<th class='titulosnew00' style='width:20%'>Concepto</th>
									<th class='titulosnew00' style='width:8%'><center>CC Origen</th>
									<th class='titulosnew00' style='width:8%'><center>Cuenta Origen</th>
									<th class='titulosnew00' style='width:8%'><center>Tercero Origen</th>
									<th class='titulosnew00' style='width:8%'><center>CC Destino</th>
									<th class='titulosnew00' style='width:8%'><center>Cuenta Destino</th>
									<th class='titulosnew00' style='width:8%'><center>Tercero Destino</th>
									<th class='titulosnew00' style='width:8%'><center>Destino</th>
									<th class='titulosnew00' style='width:16%'>Valor</th>
								</tr>
							</thead>
							<tbody style='max-height: 52vh;' id='divdet'>";
				$iter = 'saludo3';
				$iter2 = 'saludo3';
				while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
					$sqlr2 = "SELECT concepto, origen FROM tesotraslados_cab WHERE id_consignacion = '$row[1]'";
					$resp2 = mysqli_query($linkbd, $sqlr2);
					$row2 = ($resp2 ? mysqli_fetch_row($resp2) : null);
					$valor = $row2[0];

					$sqlr4 = "SELECT TB2.nombre FROM tesobancosctas AS TB1 INNER JOIN cuentasnicsp AS TB2 ON TB1.cuenta = TB2.cuenta WHERE TB1.ncuentaban = '$row[5]'";
					$resp4 = mysqli_query($linkbd, $sqlr4);
					$row4 = ($resp4 ? mysqli_fetch_row($resp4) : null);
					$CuentaOrigen = $row4[0];

					if ($row[12] == 'INT') {
						$sqlr3 = "SELECT nombre FROM redglobal WHERE codigo = '$row2[1]'";
						$resp3 = mysqli_query($linkbd, $sqlr3);
						$row3 = ($resp3 ? mysqli_fetch_row($resp3) : null);
						$destino = "$row2[1] - $row3[0]";

						$sqlr5 = "SELECT TB2.nombre FROM tesobancosctas AS TB1 INNER JOIN cuentasnicsp AS TB2 ON TB1.cuenta = TB2.cuenta WHERE TB1.ncuentaban = '$row[8]'";
						$resp5 = mysqli_query($linkbd, $sqlr5);
						$row5 = ($resp5 ? mysqli_fetch_row($resp5) : null);
						$CuentaDestino = $row5[0];
					} else {
						$sqlr3 = "SELECT nombre, base, usuario FROM redglobal WHERE codigo = '$row[13]'";
						$resp3 = mysqli_query($linkbd, $sqlr3);
						$row3 = ($resp3 ? mysqli_fetch_row($resp3) : null);
						$destino = "$row[13] - $row3[0]";

						$linkmulti = conectar_Multi($row3[1], $row3[2]);
						$linkmulti->set_charset("utf8");

						$sqlr5 = "SELECT TB2.nombre FROM tesobancosctas AS TB1 INNER JOIN cuentasnicsp AS TB2 ON TB1.cuenta = TB2.cuenta WHERE TB1.ncuentaban = '$row[8]'";
						$resp5 = mysqli_query($linkmulti, $sqlr5);
						$row5 = ($resp5 ? mysqli_fetch_row($resp5) : null);
						$CuentaDestino = $row5[0];
					}

					if ($row[2] == 'N') {
						$estilo = 'background-color:#eba8a0';
						$estado = 'teso-traslados.php';
					} else {
						$estilo = '';
						$estado = '';
					}

					echo "
							<input type='hidden' name='nTrasladE[]' value='" . $row[0] . "'>
							<input type='hidden' name='fechaE[]' value='" . $row[2] . "'>
							<input type='hidden' name='conceptoTrasladoE[]' value='" . $row2[0] . "'>
							<input type='hidden' name='destino[]' value='$destino'>
							<input type='hidden' name='valorE[]' value='" . number_format($row2[0], 2, ',', '.') . "'>
							";

					echo "
							<tr class='$iter' style='text-transform:uppercase; $estilo' title='$estado'>
								<td style='text-align:center; width:5%'>$row[1]</td>
								<td style='text-align:center; width:8%'>$row[2]</td>
								<td style='width:20%'>$row2[0]</td>
								<td style='text-align:center; width:8%'>$row[4]</td>
								<td style='text-align:center; width:8%'>$CuentaOrigen</td>
								<td style='text-align:center; width:8%'>$row[6]</td>
								<td style='text-align:center; width:8%'>$row[7]</td>
								<td style='text-align:center; width:8%'>$CuentaDestino</td>
								<td style='text-align:center; width:8%'>$row[9]</td>
								<td style='text-align:center; width:8%'>$destino</td>
								<td style='text-align:right;width:16%'>" . number_format($row[10], 2, ",", ".") . "</td>
							</tr>";
					$con += 1;
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
				}
				echo "
							</tbody>
						</table>";
			} else {
				echo "
						<script>
							Swal.fire(
								'Error!',
								'Se debe ingresar fecha inicial y fecha final',
								'error'
							);
						</script>";
			}
		}
		echo "<script>document.getElementById('divcarga').style.display='none';</script>";
		?>
	</form>
</body>

</html>
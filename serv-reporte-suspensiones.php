<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=uft8");
require "comun.inc";
require "funciones.inc";
require "funcionesSP.inc.php";
session_start();
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
if (!checkPermisoLegacy("r", "serv-menuInformes.php")) {
    header("location: index2");
    die();
}
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="utf8" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>:: IDEAL 10 - Servicios Públicos</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/cssSP.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">

	<script>
		$(window).load(function() {
			$('#cargando').hide();
		});

		function generarfacturas() {
			var corte = parseInt(document.getElementById('corte').value);

			if ((corte != '-1')) {
				document.form2.oculto.value = '2';
				document.form2.submit();
			} else {
				Swal.fire("Error", "Debes seleccionar un corte liquidado", "error");
			}
		}

		function actualizar() {
			document.form2.submit();
		}

		function excell() {
			document.form2.action = "serv-excel-reporte-suspensiones.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("serv");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("serv"); ?></tr>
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
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Agenda</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z"></path>
				</svg>
			</button>
			<button type="button" onclick="mypop=window.open('serv-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Duplicar pantalla</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path>
				</svg>
			</button>
			<button type="button" onClick="excell()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='serv-menuInformes'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>

	<form name="form2" method="post">

		<?php
		$_POST['fecha'] = date('d-m-Y');
		?>

		<table class="inicio ancho" style="width:99.5%">
			<tr>
				<td class="titulos" colspan="5">Reporte predios con mora</td>
				<td class="cerrar" style="width:7%" onClick="location.href='serv-principal.php'">Cerrar</td>
			</tr>

			<tr>
				<td class="tamano01" style="width: 3cm;">Fecha:</td>
				<td style="width: 10%;">
					<input type="text" name="fecha" id="fecha" value="<?php echo $_POST['fecha'] ?>" style="text-align: center;" readonly>
				</td>

				<td class="tamano01" style="width: 3cm;">Corte Liquidado:</td>
				<td style="">
					<select name="corte" id="corte" class="centrarSelect" style="width: 100%;" onchange="actualizar();">
						<option value="-1" class="aumentarTamaño">SELECCIONE CORTE</option>
						<?php
						$sql = "SET lc_time_names = 'es_ES'";
						mysqli_query($linkbd, $sql);

						$sqlr = "SELECT numero_corte, UPPER(MONTHNAME(fecha_inicial)), UPPER(MONTHNAME(fecha_final)), YEAR(fecha_inicial), YEAR(fecha_final) FROM srvcortes WHERE numero_corte > 0 ORDER BY numero_corte DESC";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = mysqli_fetch_row($resp)) {
							if (@$_POST['corte'] == $row[0]) {
								echo "<option class='aumentarOption' value='$row[0]' SELECTED>$row[0]:  $row[1] $row[3] - $row[2] $row[4]</option>";
							} else {
								echo "<option class='aumentarOption' value='$row[0]'>$row[0]: $row[1]  $row[3] - $row[2] $row[4]</option>";
							}
						}
						?>
					</select>
				</td>

				<td style="padding-bottom:0px;height:35px;"><em class="botonflecha" onclick="generarfacturas()">Generar Reporte</em></td>

			</tr>
		</table>

		<div id="cargando" style=" position:absolute;left: 46%; bottom: 45%">
			<img src="imagenes/loading.gif" style=" width: 80px; height: 80px" />
		</div>

		<div class="subpantalla" style="height:60%; width:99.2%;">
			<table class='inicio' align='center' width='99%'>
				<?php
				if (@$_POST['oculto'] == "2") {
					$iter  = 'saludo1a';
					$iter2 = 'saludo2';
				?>

					<tr>
						<td colspan='90' class='titulos'>Resultados del reporte: </td>
					</tr>

					<tr class='titulos2' style='text-align:center;'>
						<td style="width: 8%;">Código de usuario </td>
						<td style="width: 8%;">Documento </td>
						<td style="width: 30%;">Nombre completo </td>
						<td style="width: 15%;">Barrio </td>
						<td style="width: 25%;">Dirección </td>
						<td style="width: 10%;">Cantidad de facturas con mora </td>
						<td style="width: 10%;">Ultima factura </td>
						<td style="width: 10%;">Total deuda </td>
					</tr>
					<?php
					$corte = $_POST['corte'];

					$sqlFiltro = "SELECT C.cod_usuario, C.id_tercero, DC.direccion, CD.id_cliente, CD.numero_facturacion, C.id_barrio FROM srvcortes_detalle AS CD INNER JOIN srvclientes AS C ON CD.id_cliente = C.id INNER JOIN srvdireccion_cliente AS DC ON CD.id_cliente = DC.id_cliente WHERE CD.id_corte = $corte AND (CD.estado_pago = 'S' OR CD.estado_pago = 'V')";
					$resFiltro = mysqli_query($linkbd, $sqlFiltro);
					while ($rowFiltro = mysqli_fetch_row($resFiltro)) {

						$sqlTercero = "SELECT nombre1, nombre2, apellido1, apellido2, razonsocial, cedulanit FROM terceros WHERE id_tercero = $rowFiltro[1]";
						$resTercero = mysqli_query($linkbd, $sqlTercero);
						$rowTercero = mysqli_fetch_assoc($resTercero);

						if ($rowTercero['razonsocial'] == '') {
							$nombre = $rowTercero['nombre1'] . ' ' . $rowTercero['nombre2'] . ' ' . $rowTercero['apellido1'] . ' ' . $rowTercero['apellido2'];
						} else {
							$nombre = $rowTercero['razonsocial'];
						}

						$nombre = Quitar_Espacios($nombre);
						$documento = $rowTercero['cedulanit'];

						$sqlUltPago = "SELECT id FROM srvcortes_detalle WHERE id_cliente = $rowFiltro[3] AND estado_pago = 'P' ORDER BY id DESC LIMIT 1";
						$resUltPago = mysqli_query($linkbd, $sqlUltPago);
						$rowUltPago = mysqli_fetch_row($resUltPago);

						if ($rowUltPago[0] <> "") {

							$sqlMora = "SELECT estado_pago FROM srvcortes_detalle WHERE id_cliente = $rowFiltro[3] AND (estado_pago = 'V' OR estado_pago = 'S') AND id > $rowUltPago[0]";
							$resMora = mysqli_query($linkbd, $sqlMora);
							$mesesVencidos = mysqli_num_rows($resMora);
						} else {
							$sqlMora = "SELECT estado_pago FROM srvcortes_detalle WHERE id_cliente = $rowFiltro[3] AND (estado_pago = 'V' OR estado_pago = 'S') ";
							$resMora = mysqli_query($linkbd, $sqlMora);
							$mesesVencidos = mysqli_num_rows($resMora);
						}

						$sqlDetallesFactura = "SELECT SUM(credito), SUM(debito) FROM srvdetalles_facturacion WHERE numero_facturacion = $rowFiltro[4] AND (tipo_movimiento = '101' OR tipo_movimiento = '301')";
						$rowDetallesFactura = mysqli_fetch_row(mysqli_query($linkbd, $sqlDetallesFactura));

						$totalDeuda = $rowDetallesFactura[0] - $rowDetallesFactura[1];
						$total = round($totalDeuda);

						$sqlBarrio = "SELECT nombre FROM srvbarrios WHERE id = $rowFiltro[5]";
						$rowBarrio = mysqli_fetch_row(mysqli_query($linkbd, $sqlBarrio));
						echo "
								<input type='hidden' name='codUsuario[]' value='$rowFiltro[0]'>
								<input type='hidden' name='documento[]' value='$documento'>
								<input type='hidden' name='nombre[]' value='$nombre'>
								<input type='hidden' name='barrio[]' value='$rowBarrio[0]'>
								<input type='hidden' name='direccion[]' value='$rowFiltro[2]'>
								<input type='hidden' name='numFacturas[]' value='$mesesVencidos'>
								<input type='hidden' name='ultimaFactura[]' value='$rowFiltro[4]'>
								<input type='hidden' name='valorDeuda[]' value='$total'> 
							";
					?>
						<tr class='<?php echo $iter ?>' style='text-align:center; text-transform:uppercase;'>
							<td> <?php echo $rowFiltro[0] ?> </td>
							<td> <?php echo $documento ?> </td>
							<td> <?php echo $nombre ?> </td>
							<td> <?php echo $rowBarrio[0] ?> </td>
							<td> <?php echo $rowFiltro[2] ?> </td>
							<td> <?php echo $mesesVencidos ?> </td>
							<td> <?php echo $rowFiltro[4] ?> </td>
							<td> <?php echo number_format(round($totalDeuda), 2, ',', '.') ?> </td>
						</tr>
				<?php
						$aux = $iter;
						$iter = $iter2;
						$iter2 = $aux;
					}
				}

				?>
			</table>
		</div>

		<input type="hidden" name="oculto" id="oculto" value="1" />
	</form>
</body>

</html>
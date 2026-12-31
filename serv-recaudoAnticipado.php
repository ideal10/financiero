<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=iso-8859-1");
require "comun.inc";
require "funciones.inc";
require "funcionesSP.inc.php";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-type" content="text/html; charset=iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 - Servicios publicos</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/cssSP.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<style>
	</style>

	<script>
		function despliegamodal2(_valor, _table, cliente) {
			document.getElementById('bgventanamodal2').style.visibility = _valor;
			var cliente = document.getElementById('cliente').value;

			if (_table == 'srvclientes') {
				document.getElementById('ventana2').src = 'serv-ventanaAnticiposDOCE.php';
			} else if (_table == 'srvfacturas') {
				if (cliente != '') {
					document.getElementById('ventana2').src = 'serv-facturasDisponiblesCliente-ventana.php?cliente=' + cliente;
				} else {
					despliegamodalm('visible', '2', 'Falta seleccionar el cliente');
					parent.despliegamodal2("hidden");
				}
			} else if (_table == 'srvcuentasbancarias') {
				document.getElementById('ventana2').src = 'tesoreria/cuentas-bancarias/ventana?todas=1&campos[banco]=number&campos[nbanco]=holder_name&campos[cuentaBancaria]=account';
			}
		}

		function despliegamodalm(_valor, _tip, mensa, pregunta) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;

			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
			} else {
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
		}

		function respuestaModalBusqueda2(id_cliente, nombre) {
			document.getElementById('cliente').value = id_cliente;
			document.getElementById('nCliente').value = nombre;
			document.form2.buscaValorFactura.value = '1';
			document.form2.submit();
		}

		function funcionmensaje() {
			var idban = document.getElementById('codban').value;

			document.location.href = "serv-recaudoAnticipadoVisualizar.php?idban=" + idban;
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.form2.oculto.value = '2';
					document.form2.submit();
					break;
			}
		}

		function guardar() {
			var codigo = document.getElementById('codban').value;
			var cliente = document.getElementById('cliente').value;
			var mesesAbonados = document.getElementById('meses_abonados').value;
			var recaudo = document.getElementById('modoRecaudo').value;
			var fecha = document.getElementById('fecha_pago').value;

			if (codigo == "" || cliente == "" || mesesAbonados == "" || recaudo == "-1" || fecha == "") {
				despliegamodalm('visible', '2', 'Falta información para crear el recaudo anticipado.');
				return false;
			}

			if (recaudo == "banco" && document.getElementById('banco').value == "") {
				despliegamodalm('visible', '2', 'Debes seleccionar el banco.');
				return false;
			}

			document.form2.calcularValorMeses.value = '1';
			document.form2.buscaValorFactura.value = '1';
			despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
		}

		function actualizar() {
			document.form2.calcularValorMeses.value = '1';
			document.form2.buscaValorFactura.value = '1';
			document.form2.submit();
		}

		function calcularValorTotal() {
			var cuotas = parseInt(document.getElementById('meses_abonados').value);
			var cliente = document.getElementById('cliente').value;

			if (cliente != '') {
				if (parseInt(cuotas) > 0) {
					document.form2.calcularValorMeses.value = '1';
					document.form2.buscaValorFactura.value = '1';
					document.form2.submit();
				} else {
					document.getElementById('meses_abonados').value = '';
					despliegamodalm('visible', '2', 'No puede colocar meses menores o iguales a cero');
				}
			} else {
				document.getElementById('meses_abonados').value = '';
				despliegamodalm('visible', '2', 'Seleccione primero el cliente');
			}
		}
	</script>

	<?php titlepag(); ?>

</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'serv']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'serv']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='serv-recaudoAnticipado.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onclick="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='serv-recaudoAnticipadoBuscar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='serv-menuRecaudo.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>

	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;"></IFRAME>
		</div>
	</div>

	<form name="form2" method="post" action="">
		<?php
		if (@$_POST['oculto'] == "") {
			$_POST['codban'] = selconsecutivo('srvrecaudo_anticipo', 'id');
		}

		if (@$_POST['buscaValorFactura'] == '1') {
			//inicio de variables
			$cargoFijo = 0;
			$consumoBasico = 0;
			$contribuciones = 0;
			$subsidios = 0;
			$porcentaje = 0;
			$total = 0;
			$año = '2022';

			//consulto estrato
			$sqlCliente = "SELECT id_estrato FROM srvclientes WHERE id = '$_POST[cliente]'";
			$resCliente = mysqli_query($linkbd, $sqlCliente);
			$rowCliente = $resCliente instanceof \mysqli_result ? mysqli_fetch_row($resCliente) : null;

			$vigencia = '2022';

			$sql = "SELECT MAX(version) FROM srvcargo_fijo";
			$row = ($legacyQueryResult = mysqli_query($linkbd, $sql)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

			$versionTarifas = $row[0];

			//consulta servicios asignados
			$sqlServicios = "SELECT id_servicio FROM srvasignacion_servicio WHERE id_clientes = '$_POST[cliente]'";
			$resServicios = mysqli_query($linkbd, $sqlServicios);
			while ($rowServicios = $resServicios instanceof \mysqli_result ? mysqli_fetch_row($resServicios) : null) {
				//consulto cargo fijo
				$sqlCargoFijo = "SELECT costo_unidad FROM srvcargo_fijo WHERE id_servicio = '$rowServicios[0]' AND id_estrato = '$rowCliente[0]' AND estado = 'S' AND version = '$versionTarifas'";
				$resCargoFijo = mysqli_query($linkbd, $sqlCargoFijo);
				$rowCargoFijo = $resCargoFijo instanceof \mysqli_result ? mysqli_fetch_row($resCargoFijo) : null;

				$cargoFijo = $rowCargoFijo[0];

				//consulta consumo basico
				$sqlConsumoBasico = "SELECT costo_unidad FROM srvcostos_estandar WHERE id_servicio = '$rowServicios[0]' AND id_estrato = '$rowCliente[0]' AND estado = 'S' AND version = '$versionTarifas'";
				$resConsumoBasico = mysqli_query($linkbd, $sqlConsumoBasico);
				$rowConsumoBasico = $resConsumoBasico instanceof \mysqli_result ? mysqli_fetch_row($resConsumoBasico) : null;

				$consumoBasico = $rowConsumoBasico[0];

				$cargoFijoAndConsumoBasico = $cargoFijo + $consumoBasico;

				//consulta contribuciones
				$sqlContribuciones = "SELECT porcentaje, valor FROM srvcontribuciones WHERE id_estrato = '$rowCliente[0]' AND id_servicio = '$rowServicios[0]'";
				$resContribuciones = mysqli_query($linkbd, $sqlContribuciones);
				$rowContribuciones = $resContribuciones instanceof \mysqli_result ? mysqli_fetch_row($resContribuciones) : null;

				if (isset($rowContribuciones[0])) {
					$porcentaje = $rowContribuciones[0] / 100;

					if ($rowContribuciones[0] != 0) {
						$contribuciones = $cargoFijoAndConsumoBasico * $porcentaje;
					} else {
						$contribuciones = $cargoFijoAndConsumoBasico - $rowContribuciones[1];
					}
				}

				//subsidios
				$sqlSubsidio = "SELECT porcentaje, valor FROM srvsubsidios WHERE id_estrato = '$rowCliente[0]' AND id_servicio = '$rowServicios[0]' AND vigencia = '$año'";
				$resSubsidio = mysqli_query($linkbd, $sqlSubsidio);
				$rowSubsidio = $resSubsidio instanceof \mysqli_result ? mysqli_fetch_row($resSubsidio) : null;

				if (isset($rowSubsidio[0])) {
					$porcentaje = $rowSubsidio[0] / 100;

					if ($rowSubsidio[0] != 0) {

						$subsidios = $cargoFijoAndConsumoBasico * $porcentaje;
					} else {
						$subsidios = $cargoFijoAndConsumoBasico - $rowSubsidio[1];
					}
				}

				//nombre servicios
				$sqlNombreServicios = "SELECT nombre FROM srvservicios WHERE id = '$rowServicios[0]'";
				$resNombreServicios = mysqli_query($linkbd, $sqlNombreServicios);
				$rowNombreServicios = $resNombreServicios instanceof \mysqli_result ? mysqli_fetch_row($resNombreServicios) : null;

				$total = $cargoFijo + $consumoBasico + $contribuciones - $subsidios;

				$_POST['codigoServicio'][] = $rowServicios[0];
				$_POST['nombreServicio'][] = $rowNombreServicios[0];
				$_POST['cargoFijo'][]      = $cargoFijo;
				$_POST['consumoBasico'][]  = $consumoBasico;
				$_POST['subsidios'][]      = $subsidios;
				$_POST['contribuciones'][] = $contribuciones;
				$_POST['valorReal'][]      = $total;

				$_POST['totalCargoFijo']       = $_POST['totalCargoFijo'] + $cargoFijo;
				$_POST['totalConsumoBasico']   = $_POST['totalConsumoBasico'] + $consumoBasico;
				$_POST['totalContribuciones']  = $_POST['totalContribuciones'] + $contribuciones;
				$_POST['totalSubsidios']       = $_POST['totalSubsidios'] + $subsidios;
				$_POST['totalValorReal']       = $_POST['totalValorReal'] + $total;
			}

			$_POST['valorUnitario'] = $total;
		}

		if (@$_POST['calcularValorMeses'] == '1') {
			$_POST['valorTotal'] = $_POST['valorUnitario'] * $_POST['meses_abonados'];
		}
		?>
		<div>
			<table class="inicio ancho">
				<tr>
					<td class="titulos" colspan="6">.: Recaudo por Anticipo</td>

					<td class="cerrar" style="width:7%" onClick="location.href='serv-principal.php'">Cerrar</td>
				</tr>

				<tr>
					<td class="tamano01" style="width:3cm;">C&oacute;digo:</td>

					<td style="width:15%;">
						<input type="text" name="codban" id="codban" onKeyUp="return tabular(event,this)" value="<?php echo @$_POST['codban']; ?>" style="width:100%;height:30px;text-align:center;" readonly />
					</td>

					<td class="saludo1">Cliente:</td>

					<td style="width: 250px;">
						<input type="text" name='cliente' id='cliente' value="<?php echo @$_POST['cliente'] ?>" style="text-align:center; width:100%;" onclick="despliegamodal2('visible', 'srvclientes');" class="colordobleclik" readonly>
					</td>

					<td colspan="2">
						<input type="text" name="nCliente" id="nCliente" value="<?php echo @$_POST['nCliente'] ?>" style="width:100%;height:30px;" readonly>
					</td>
				</tr>

				<tr>
					<td class="tamano01">Valor Mensual</td>

					<td>
						<input type="text" name="valorUnitario" id="valorUnitario" value="<?php echo $_POST['valorUnitario'] ?>" style="height: 30px; text-align:center; width:100%;" readonly>
					</td>

					<td class="tamano01" style="width: 150px;">Meses a abonar</td>

					<td>
						<input type="text" name="meses_abonados" id="meses_abonados" value="<?php echo $_POST['meses_abonados'] ?>" style="height: 30px; text-align:center; width:100%;" onblur="calcularValorTotal()">
					</td>

					<td class="tamano01" style="width: 150px;">Valor Total:</td>

					<td>
						<input type="text" name="valorTotal" id="valorTotal" value="<?php echo $_POST['valorTotal'] ?>" style="height: 30px; text-align:center; width:20%;" readonly>
					</td>
				</tr>

				<tr>
					<td class="tamano01">Recaudo en: </td>

					<td>
						<select name="modoRecaudo" id="modoRecaudo" style="width:100%;height:30px;" onChange="actualizar()" class="centrarSelect">
							<option class="aumentarTamaño" value="-1">:: SELECCIONE TIPO DE RECAUDO ::</option>
							<option class="aumentarTamaño" value="caja" <?php if (@$_POST['modoRecaudo'] == 'caja') echo "SELECTED"; ?>>Caja</option>
							<option class="aumentarTamaño" value="banco" <?php if (@$_POST['modoRecaudo'] == 'banco') echo "SELECTED"; ?>>Banco</option>
						</select>
					</td>

					<?php
					if (@$_POST['modoRecaudo'] == 'banco') {
					?>
						<td class="saludo1">Cuenta Banco: </td>

						<td>
							<input type="text" id="banco" name="banco" style="width:88%" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="" value="<?php echo $_POST['banco'] ?>" onClick="document.getElementById('banco').focus();document.getElementById('banco').select();" readonly>

							<input type="hidden" name="cuentaBancaria" id="cuentaBancaria" value="">

							<a title="Bancos" onClick="despliegamodal2('visible','srvcuentasbancarias');" style="cursor:pointer;"><img src="imagenes/find02.png" style="width:20px;" /></a>
						</td>

						<td colspan="2">
							<input type="text" name="nbanco" id="nbanco" style="width:100%;" value="<?php echo $_POST['nbanco'] ?>" readonly>
						</td>
					<?php
					}
					?>
				</tr>

				<tr>
					<td class="tamano01" style="width:10%;">Fecha de Pago</td>

					<td style="width:15%;">
						<input type="text" name="fecha_pago" id="fecha_pago" value="<?php echo @$_POST['fecha_pago'] ?>" maxlength="10" onKeyUp="return tabular(event,this)" id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="height:30px;text-align:center;width:85%;" onchange="" readonly />

						<a href="#" onClick="displayCalendarFor('fecha_pago');" title="Calendario">
							<img src="imagenes/calendario04.png" style="width:25px;">
						</a>
					</td>
				</tr>
			</table>
		</div>

		<div>
			<table class="inicio">
				<tr>
					<td class="titulos" colspan="12">.: Informaci&oacute;n Factura Mensual</td>
				</tr>

				<tr class="titulos2">
					<td style="text-align:center;">C&oacute;digo</td>
					<td style="text-align:center;">Servicio</td>
					<td style="text-align:center;">Cargo Fijo</td>
					<td style="text-align:center;">Consumo Basico</td>
					<td style="text-align:center;">Contribuciones</td>
					<td style="text-align:center;">Subsidios</td>
					<td style="text-align:center;">Valor real</td>
				</tr>

				<?php
				for ($x = 0; $x < count((array) $_POST['codigoServicio']); $x++) {
					echo "
							<tr class='saludo1a'>
								<td style='text-align:center;width:5%;'>" . $_POST['codigoServicio'][$x] . "</td>

								<td style='text-align:center;width:10%;'>" . $_POST['nombreServicio'][$x] . "</td>

								<td style='text-align:center;width:9%;'>" . number_format((float) ($_POST['cargoFijo'][$x] ?? 0), 2, ',', '.') . "</td>
							
								<td style='text-align:center;width:9%;'>" . number_format((float) ($_POST['consumoBasico'][$x] ?? 0), 2, ',', '.') . "</td>

								<td style='text-align:center;width:9%;'>" . number_format((float) ($_POST['contribuciones'][$x] ?? 0), 2, ',', '.') . "</td>
									
								<td style='text-align:center;width:9%;'>" . number_format((float) ($_POST['subsidios'][$x] ?? 0), 2, ',', '.') . "</td>
							
								<td style='text-align:center;width:9%;'>" . number_format((float) ($_POST['valorReal'][$x] ?? 0), 2, ',', '.') . "</td>
							</tr>";
				}

				echo "
					<tr class='titulos2'>
						<td style='text-align:center;' colspan='2'>Total:</td>

						<td style='text-align:center;'>" . number_format((float) ($_POST['totalCargoFijo'] ?? 0), 2, ',', '.') . "</td>
						
						<td style='text-align:center;'>" . number_format((float) ($_POST['totalConsumoBasico'] ?? 0), 2, ',', '.') . "</td>

						<td style='text-align:center;'>" . number_format((float) ($_POST['totalContribuciones'] ?? 0), 2, ',', '.') . "</td>
							
						<td style='text-align:center;'>" . number_format((float) ($_POST['totalSubsidios'] ?? 0), 2, ',', '.') . "</td>

						<td style='text-align:center;'>" . number_format((float) ($_POST['totalValorReal'] ?? 0), 2, ',', '.') . "</td>
					</tr>";
				?>
			</table>
		</div>

		<input type="hidden" name="oculto" id="oculto" value="1" />
		<input type="hidden" name="buscaValorFactura" id="buscaValorFactura" value="" />
		<input type="hidden" name="calcularValorMeses" id="calcularValorMeses" value="" />

		<?php
		if (@$_POST['oculto'] == "2") {
			preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha_pago'], $fecha);
			$fechaAnticipo = "$fecha[3]-$fecha[2]-$fecha[1]";

			$sqlCuentaCaja = "SELECT cuentacaja FROM tesoparametros";
			$resCuentaCaja = mysqli_query($linkbd, $sqlCuentaCaja);
			$rowCuentaCaja = $resCuentaCaja instanceof \mysqli_result ? mysqli_fetch_row($resCuentaCaja) : null;

			//contabilización de anticipo
			$codigoComprobante = '40';
			//cuenta de la parametrización de concepto contable
			$sqlConceptoContable = "SELECT cuenta, cc FROM conceptoscontables_det WHERE tipo = 'SA' AND modulo = '10'";
			$resConceptoContable = mysqli_query($linkbd, $sqlConceptoContable);
			$rowConceptoContable = $resConceptoContable instanceof \mysqli_result ? mysqli_fetch_assoc($resConceptoContable) : null;

			$documentoTercero = encuentraDocumentoTerceroConIdCliente($_POST['cliente']);

			$usuario = $_SESSION['usuario'];

			//guardado tabla de anticipo
			if ($_POST['modoRecaudo'] == 'caja') {
				$sqlRecaudoAnticipo = "INSERT INTO srvrecaudo_anticipo(id_cliente, tipo_movimiento, fecha, recaudo_en, cuenta_banco, meses_abonados, valor_mensual, valor_total, estado, user) VALUES('$_POST[cliente]', '204', '$fechaAnticipo', '$_POST[modoRecaudo]', '$rowCuentaCaja[0]', '$_POST[meses_abonados]', '$_POST[valorUnitario]', '$_POST[valorTotal]', 'S', '$usuario')";
			} elseif ($_POST['modoRecaudo'] == 'banco') {
				$sqlRecaudoAnticipo = "INSERT INTO srvrecaudo_anticipo(id_cliente, tipo_movimiento, fecha, recaudo_en, cuenta_banco, meses_abonados, valor_mensual, valor_total, estado, user) VALUES('$_POST[cliente]', '204', '$fechaAnticipo', '$_POST[modoRecaudo]', '$_POST[cuentaBancaria]', '$_POST[meses_abonados]', '$_POST[valorUnitario]', '$_POST[valorTotal]', 'S', '$usuario')";
			}

			/*
			 * The advance payment and its type 40 voucher are saved together: the voucher,
			 * numbered as the payment, goes through VoucherStore and a refusal rolls the
			 * payment back.
			 */
			mysqli_begin_transaction($linkbd);
			if (mysqli_query($linkbd, $sqlRecaudoAnticipo)) {
				$numeroAnticipo = (int) mysqli_insert_id($linkbd);
				$voucherKey = new \Modules\Contabilidad\Comprobante\ComprobanteKey((int) $codigoComprobante, $numeroAnticipo);
				$draft = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::open($voucherKey, $fechaAnticipo, 'Pago por Anticipo');
				$detalleAnticipo = "Pago por Anticipo del cliente $_POST[cliente]";
				if ($_POST['modoRecaudo'] == 'caja') {
					$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $rowCuentaCaja[0], (string) $documentoTercero, (string) $rowConceptoContable['cc'], $detalleAnticipo, (float) $_POST['valorTotal'], 0.0));
				} elseif ($_POST['modoRecaudo'] == 'banco') {
					$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $_POST['cuentaBancaria'], (string) $documentoTercero, (string) $rowConceptoContable['cc'], $detalleAnticipo, (float) $_POST['valorTotal'], 0.0));
				}
				//debito va con la cuenta que trae de la parametrización
				$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $rowConceptoContable['cuenta'], (string) $documentoTercero, (string) $rowConceptoContable['cc'], $detalleAnticipo, 0.0, (float) $_POST['valorTotal']));
				$resultado = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::saveForUser($voucherKey, $linkbd, (string) ($_SESSION['cedulausu'] ?? ''));
				if ($resultado['status']) {
					mysqli_commit($linkbd);
					echo "<script>despliegamodalm('visible','1','Se ha almacenado el pago con exito');</script>";
				} else {
					mysqli_rollback($linkbd);
					echo "<script>despliegamodalm('visible','2',encodeURIComponent(" . json_encode('No se guardó el pago: ' . $resultado['msg'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . "));</script>";
				}
			} else {
				mysqli_rollback($linkbd);
				echo "<script>despliegamodalm('visible','2','No se pudo ejecutar el recibo de pago, contacte con soporte');</script>";
			}
		}
		?>
	</form>
	<div id="bgventanamodal2">
		<div id="ventanamodal2">
			<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME>
		</div>
	</div>
	</div>
	</div>
</body>

</html>
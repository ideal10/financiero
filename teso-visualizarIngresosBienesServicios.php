<?php
/**
 * RETIRED: a goods and services receipt now opens at
 * tesoreria/recaudos/bienes-servicios/ver/{number}
 * (app/Http/Controllers/Tesoreria/Recaudos/IngresoBienesServiciosController.php,
 * Modules\Tesoreria\BienesServicios\Receipt*), which does the same. This page
 * only forwards old links (the search, the budget income ledger) and
 * bookmarks there, keeping ?pos=; the code below is kept only as a record.
 */
header('Location: tesoreria/recaudos/bienes-servicios/ver/'.(int) ($_GET['pos'] ?? 0));
exit;
?>
<?php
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
	<link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" />
	<link href="node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script>
		function formatonumero(valor) {
			//return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
			return new Intl.NumberFormat("es-CO", {
				style: "currency",
				currency: "COP"
			}).format(valor);
		}

		function pdf() {
			document.form2.action = "teso-pdfIngresoBienesServicios.php";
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
			<button type="button" onClick="location.href='teso-ingresoBienesServicios.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onClick="location.href='teso-buscarIngresosBienesServicios.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('teso-principal.php','',''); mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="pdf()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF inprimir</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<form name="form2" method="post" action="">
		<?php
		if ($_POST['oculto'] == "") {
			$check1 = "checked";

			$posicion = "";
			$posicion = $_GET['pos'];

			$sqlCab = "SELECT id_recibos, fecha, vigencia, cuentabanco, concepto, id_recaudo, valor, tercero, retencion, iva, neto_pagar FROM teso_ingreso_bienes_servicios WHERE id_recibos = $posicion";
			$resCab = mysqli_query($linkbd, $sqlCab);
			$rowCab = ($resCab ? mysqli_fetch_row($resCab) : null);

			$_POST['idcomp'] = $rowCab[0];
			$fechaComoEntero = strtotime($rowCab[1]);
			$_POST['fecha'] = date("d/m/Y", $fechaComoEntero);
			$_POST['vigencia'] = $rowCab[2];
			$_POST['idrecaudo'] = $rowCab[5];
			$_POST['concepto'] = $rowCab[4];
			$_POST['valorecaudo'] = $rowCab[6];
			$_POST['tercero'] = $rowCab[7];
			$_POST['ntercero'] = buscatercero($rowCab[7]);
			$_POST['total_retencion'] = number_format((float) ($rowCab[8] ?? 0), 2, ".", ",");
			$_POST['total_iva'] = number_format((float) ($rowCab[9] ?? 0), 2, ".", ",");
			$_POST['total_ingreso'] = number_format((float) ($rowCab[10] ?? 0), 2, ".", ",");
			$resultado = convertir($rowCab[10]);
			$_POST['letras'] = $resultado . " PESOS M/CTE";

			if ($rowCab[3] != "") {
				$_POST['modorec'] = "banco";
				$_POST['cb'] = $rowCab[3];
				$sqlBanco = "SELECT ncuentaban, tercero, tipo FROM tesobancosctas WHERE cuenta = '$rowCab[3]'";
				$rowBanco = (($__q = mysqli_query($linkbd, $sqlBanco)) ? mysqli_fetch_row($__q) : null);
				$_POST['nbanco'] = $rowBanco[0];

				$nombreCuenta = buscatercero($rowBanco[1]);
				$_POST['nombreCuenta'] = $nombreCuenta . " " . $rowBanco[2] . " " . $rowBanco[0];
			} else {
				$_POST['modorec'] = "caja";
			}

			$sqlDet = "SELECT codigo, nombre, tipo, porcentaje, valor, cc, fuente FROM teso_ingreso_bienes_servicios_det WHERE id_recibos = $posicion AND tipo = 'D'";
			$resDet = mysqli_query($linkbd, $sqlDet);
			while ($rowDet = ($resDet ? mysqli_fetch_row($resDet) : null)) {

				$_POST['codigos'][] = $rowDet[0];
				$_POST['nombres'][] = $rowDet[1];
				$_POST['valores'][] = $rowDet[4];
				$_POST['ccs'][] = $rowDet[5];
				$_POST['fuentes'][] = $rowDet[6];
			}

			$sqlDet = "SELECT codigo, nombre, tipo, porcentaje, valor, cc, fuente FROM teso_ingreso_bienes_servicios_det WHERE id_recibos = $posicion AND tipo LIKE 'R%'";
			$resDet = mysqli_query($linkbd, $sqlDet);
			while ($rowDet = ($resDet ? mysqli_fetch_row($resDet) : null)) {

				$_POST['codigos2'][] = $rowDet[0];
				$_POST['nombres2'][] = $rowDet[1];
				$_POST['valores2'][] = $rowDet[4];
				$_POST['ccs2'][] = $rowDet[5];
				$_POST['fuentes2'][] = $rowDet[6];
			}

			$sqlDet = "SELECT codigo, nombre, tipo, porcentaje, valor, cc, fuente FROM teso_ingreso_bienes_servicios_det WHERE id_recibos = $posicion AND tipo LIKE 'I'";
			$resDet = mysqli_query($linkbd, $sqlDet);
			while ($rowDet = ($resDet ? mysqli_fetch_row($resDet) : null)) {

				$_POST['codigos3'][] = $rowDet[0];
				$_POST['nombres3'][] = $rowDet[1];
				$_POST['valores3'][] = $rowDet[4];
				$_POST['ccs3'][] = $rowDet[5];
				$_POST['fuentes3'][] = $rowDet[6];
			}
		}
		switch ($_POST['tabgroup1']) {
			case 1:
				$check1 = 'checked';
				break;
			case 2:
				$check2 = 'checked';
				break;
			case 3:
				$check3 = 'checked';
		}
		?>
		<input type="hidden" name="vcambios" id="vcambios" value="<?php echo $_POST['vcambios'] ?>" />
		<input type="hidden" name="encontro" value="<?php echo $_POST['encontro'] ?>" />
		<input type="hidden" name="cobrorecibo" value="<?php echo $_POST['cobrorecibo'] ?>" />
		<input type="hidden" name="vcobrorecibo" value="<?php echo $_POST['vcobrorecibo'] ?>" />
		<input type="hidden" name="tcobrorecibo" value="<?php echo $_POST['tcobrorecibo'] ?>" />
		<input type="hidden" name="codcatastral" value="<?php echo $_POST['codcatastral'] ?>" />
		<input type="hidden" name="nombreCuenta" value="<?php echo $_POST['nombreCuenta'] ?>" />
		<input type="hidden" name="letras" value="<?php echo $_POST['letras'] ?>" />

		<table class="inicio ancho">
			<tr>
				<td class="titulos" colspan="2">Ingresos Bienes y Servicios</td>
				<td class="cerrar" style="width:7%" onClick="location.href='teso-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td style="width:80%;">
					<table>
						<tr>
							<td style="width:2.5cm" class="saludo1">No Recibo:</td>
							<td style="width:15%">
								<input type="hidden" name="cuentacaja" value="<?php echo $_POST['cuentacaja'] ?>" />
								<input name="idcomp" id="idcomp" style="width:100%;" value="<?php echo $_POST['idcomp'] ?>" style="text-align:center;" readonly />
							</td>
							<td style="width:2.5cm" class="saludo1">Fecha:</td>
							<td style="width:15%"><input name="fecha" type="text" value="<?php echo $_POST['fecha'] ?>" style="text-align:center;" readonly /></td>
							<td style="width:2.5cm" class="saludo1">Vigencia:</td>
							<td style="width:10%">
								<input type="text" id="vigencia" name="vigencia" style="width:30%; text-align:center;" value="<?php echo $_POST['vigencia'] ?>" readonly>
							</td>
						</tr>
						<tr>
							<td class="saludo1"> Recaudo:</td>
							<td>
								<input type="text" id="tiporec" name="tiporec" value="Bienes y Servicios" style="width:100%" onKeyUp="return tabular(event,this)" readonly>
							</td>

							<td class="saludo1">Recaudado en:</td>

							<td>
								<select name="modorec" id="modorec" onKeyUp="return tabular(event,this)" style="width:100%;" onChange="validar()">
									<option value="">Seleccione...</option>
									<option value="caja" <?php if ($_POST['modorec'] == 'caja') echo "SELECTED"; ?>>Caja</option>
									<option value="banco" <?php if ($_POST['modorec'] == 'banco') echo "SELECTED"; ?>>Banco</option>
								</select>
							</td>
							<td class="saludo1">No Liquid:</td>
							<td style="width:22%;">
								<select name="idrecaudo" id="idrecaudo" onKeyUp="return tabular(event,this)" style="width:100%;" onChange="cambioliquidacion()">
									<option value="">Seleccione...</option>
									<?php
									$sqlr = "SELECT id_recaudo, concepto FROM tesobienesservicios WHERE id_recaudo = '$_POST[idrecaudo]'";
									$resp = mysqli_query($linkbd, $sqlr);
									while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
										if ($row[0] == $_POST['idrecaudo']) {
											echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
										} else {
											echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
										}
									}
									?>
								</select>
							</td>
						</tr>
						<?php
						if ($_POST['modorec'] == 'banco') {
							echo "<tr>
										<td class='saludo1'>Cuenta :</td>
										<td>
											<input type='text' name='cb' id='cb' value='" . $_POST['cb'] . "' style='width:80%;' readonly/>&nbsp;
										</td>
										<td colspan='4'>
												<input type='text' id='nbanco' name='nbanco' style='width:100%;' value='" . $_POST['nbanco'] . "'  readonly>
										</td>
										<input type='hidden' name='banco' id='banco' value='" . $_POST['banco'] . "'/>
										<input type='hidden' id='ter' name='ter' value='" . $_POST['ter'] . "'/></td>
									</tr>";
						}
						?>
						<tr>
							<td class="saludo1">Concepto:</td>
							<td colspan="5"><input name="concepto" style="width:100%" type="text" value="<?php echo $_POST['concepto'] ?>" readonly></td>
						</tr>
						<tr>
							<td class="saludo1">Valor:</td>
							<td><input type="text" id="valorecaudo" name="valorecaudo" value="<?php echo $_POST['valorecaudo'] ?>" style="width:100%" onKeyUp="return tabular(event,this)" readonly></td>
							<td class="saludo1">Documento: </td>
							<td><input name="tercero" type="text" value="<?php echo $_POST['tercero'] ?>" style="width:100%" onKeyUp="return tabular(event,this)" readonly></td>
							<td class="saludo1">Contribuyente:</td>
							<td><input type="text" id="ntercero" name="ntercero" value="<?php echo $_POST['ntercero'] ?>" style="width:100%" onKeyUp="return tabular(event,this) " readonly></td>
						</tr>
						<tr>
							<td class="saludo1">Retenciones:</td>
							<td><input type="text" id="total_retencion" name="total_retencion" value="<?php echo $_POST['total_retencion'] ?>" style="width:100%" readonly></td>
							<td class="saludo1">IVA: </td>
							<td><input type="text" id="total_iva" name="total_iva" value="<?php echo $_POST['total_iva'] ?>" style="width:100%" onKeyUp="return tabular(event,this)" readonly></td>
							<td class="saludo1">Total:</td>
							<td><input type="text" id="total_ingreso" name="total_ingreso" value="<?php echo $_POST['total_ingreso'] ?>" style="width:100%" onKeyUp="return tabular(event,this) " readonly></td>
						</tr>
					</table>
					<input type="hidden" id="valorecaudo1" name="valorecaudo1" value="<?php echo $_POST['valorecaudo1'] ?>">
					<input type="hidden" id="total_retencion1" name="total_retencion1" value="<?php echo $_POST['total_retencion1'] ?>">
					<input type="hidden" id="total_iva1" name="total_iva1" value="<?php echo $_POST['total_iva1'] ?>">
					<input type="hidden" id="total_ingreso1" name="total_ingreso1" value="<?php echo $_POST['total_ingreso1'] ?>">
					<input type="hidden" id="ct" name="ct" value="<?php echo $_POST['ct'] ?>">
					<input type="hidden" name="oculto" id="oculto" value="1">
					<input type="hidden" value="<?php echo $_POST['trec'] ?>" name="trec">
					<input type="hidden" value="0" name="agregadet">
				</td>
				<td colspan="2" style="width:20%; background:url(imagenes/siglasideal.png); background-repeat:no-repeat; background-position:left; background-size: 70% 100%;">
				</td>
			</tr>
		</table>

		<div class="tabs" style="height:38%; width:99.7%;" id="myDiv">
			<div class="tab">
				<input type="radio" id="tab-1" name="tabgroup1" value="1" <?php echo $check1; ?>>
				<label id="clabel" for="tab-1">Orden de pago</label>
				<div class="content" style="overflow:hidden;height:93%;">
					<table class='tablamv3' style="height:99%;">
						<thead>
							<tr>
								<th class="titulos" style="text-align:left;">Detalle Recaudo</th>
							</tr>
							<tr>
								<th class="titulosnew02" style="width: 5%;">Código</th>
								<th class="titulosnew02">Nombre</th>
								<th class="titulosnew02" style="width: 15%;">Valor</th>
								<th class="titulosnew02" style="width: 10%;">CC</th>
								<th class="titulosnew02" style="width: 15%;">Fuente</th>
							</tr>
						</thead>
						<tbody>
							<?php
							$iter = 'saludo1a';
							$iter2 = 'saludo2';

							echo "
											<input type='hidden' name='codigos[]' value='$_POST[codigos][]'>
											<input type='hidden' name='nombres[]' value='$_POST[nombres][]'>
											<input type='hidden' name='valores[]' value='$_POST[valores][]'>
											<input type='hidden' name='ccs[]' value='$_POST[ccs][]'>
											<input type='hidden' name='fuentes[]' value='$_POST[fuentes][]'>
										";
							for ($x = 0; $x < count((array) $_POST['codigos']); $x++) {

								$total += \App\LegacyNumber::of($_POST['valores'][$x]);
								echo "											
											<tr class='$iter'>
												<td style='width: 5%;text-align:center;''>" . $_POST['codigos'][$x] . "</td>
												<td>" . $_POST['nombres'][$x] . "</td>
												<td style='width: 15%;text-align:center;'>" . number_format((float) ($_POST['valores'][$x] ?? 0), 2, ".", ",") . "</td>
												<td style='width: 10%;text-align:center;''>" . $_POST['ccs'][$x] . "</td>
												<td style='width: 15%;text-align:center;''>" . $_POST['fuentes'][$x] . "</td>
											</tr>
											<tr>
												<td style='width: 8%;text-align:right;'>Total</td>
												<td style='width: 15%;text-align:center;'>" . number_format((float) ($total ?? 0), 2, ".", ",") . "</td>
											</tr>
											";
							}
							?>
						</tbody>
					</table>
				</div>
			</div>

			<div class="tab">
				<input type="radio" id="tab-2" name="tabgroup1" value="2" <?php echo $check2; ?>>
				<label id="clabel" for="tab-2">Retenciones</label>
				<div class="content" style="overflow:hidden;height:93%;">
					<table class='tablamv3' style="height:99%;">
						<thead>
							<tr>
								<th class="titulos" style="text-align:left;">Detalle Recaudo</th>
							</tr>
							<tr>
								<th class="titulosnew02" style="width: 5%;">Código</th>
								<th class="titulosnew02">Nombre</th>
								<th class="titulosnew02" style="width: 15%;">Valor</th>
								<th class="titulosnew02" style="width: 10%;">CC</th>
								<th class="titulosnew02" style="width: 15%;">Fuente</th>
							</tr>
						</thead>
						<tbody>
							<?php
							$iter = 'saludo1a';
							$iter2 = 'saludo2';

							echo "
											<input type='hidden' name='codigos2[]' value='$_POST[codigos2][]'>
											<input type='hidden' name='nombres2[]' value='$_POST[nombres2][]'>
											<input type='hidden' name='valores2[]' value='$_POST[valores2][]'>
											<input type='hidden' name='ccs2[]' value='$_POST[ccs2][]'>
											<input type='hidden' name='fuentes2[]' value='$_POST[fuentes2][]'>
										";
							for ($x = 0; $x < count((array) $_POST['codigos2']); $x++) {

								$total2 += \App\LegacyNumber::of($_POST['valores2'][$x]);
								echo "											
											<tr class='$iter'>
												<td style='width: 5%;text-align:center;''>" . $_POST['codigos2'][$x] . "</td>
												<td>" . $_POST['nombres2'][$x] . "</td>
												<td style='width: 15%;text-align:center;'>" . number_format((float) ($_POST['valores2'][$x] ?? 0), 2, ".", ",") . "</td>
												<td style='width: 10%;text-align:center;''>" . $_POST['ccs2'][$x] . "</td>
												<td style='width: 15%;text-align:center;''>" . $_POST['fuentes2'][$x] . "</td>
											</tr>";
							}

							echo "
											<tr>
												<td style='width: 8%;text-align:right;'>Total</td>
												<td style='width: 15%;text-align:center;'>" . number_format((float) ($total2 ?? 0), 2, ".", ",") . "</td>
											</tr>";
							?>
						</tbody>
					</table>
				</div>
			</div>

			<div class="tab">
				<input type="radio" id="tab-3" name="tabgroup1" value="3" <?php echo $check3; ?>>
				<label id="clabel" for="tab-3">IVA</label>
				<div class="content" style="overflow:hidden;height:93%;">
					<table class='tablamv3' style="height:99%;">
						<thead>
							<tr>
								<th class="titulos" style="text-align:left;">Detalle Recaudo</th>
							</tr>
							<tr>
								<th class="titulosnew02" style="width: 5%;">Código</th>
								<th class="titulosnew02">Nombre</th>
								<th class="titulosnew02" style="width: 15%;">Valor</th>
								<th class="titulosnew02" style="width: 10%;">CC</th>
								<th class="titulosnew02" style="width: 15%;">Fuente</th>
							</tr>
						</thead>
						<tbody>
							<?php
							$iter = 'saludo1a';
							$iter2 = 'saludo2';

							echo "
											<input type='hidden' name='codigos3[]' value='$_POST[codigos3][]'>
											<input type='hidden' name='nombres3[]' value='$_POST[nombres3][]'>
											<input type='hidden' name='valores3[]' value='$_POST[valores3][]'>
											<input type='hidden' name='ccs3[]' value='$_POST[ccs3][]'>
											<input type='hidden' name='fuentes3[]' value='$_POST[fuentes3][]'>
										";
							for ($x = 0; $x < count((array) $_POST['codigos3']); $x++) {

								$total3 += \App\LegacyNumber::of($_POST['valores3'][$x]);
								echo "											
											<tr class='$iter'>
												<td style='width: 5%;text-align:center;''>" . $_POST['codigos3'][$x] . "</td>
												<td>" . $_POST['nombres3'][$x] . "</td>
												<td style='width: 15%;text-align:center;'>" . number_format((float) ($_POST['valores3'][$x] ?? 0), 2, ".", ",") . "</td>
												<td style='width: 10%;text-align:center;''>" . $_POST['ccs3'][$x] . "</td>
												<td style='width: 15%;text-align:center;''>" . $_POST['fuentes3'][$x] . "</td>
											</tr>";
							}

							echo "
											<tr>
												<td style='width: 8%;text-align:right;'>Total</td>
												<td style='width: 15%;text-align:center;'>" . number_format((float) ($total3 ?? 0), 2, ".", ",") . "</td>
											</tr>";
							?>
						</tbody>
					</table>
				</div>
			</div>

		</div>


		<div id="bgventanamodal2">
			<div id="ventanamodal2">
				<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;">
				</IFRAME>
			</div>
		</div>
		</div>
	</form>
	</div>
	</div>
</body>

</html>
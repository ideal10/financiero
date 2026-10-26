<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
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
	<title>:: IDEAL 10 - Tesorer&iacute;a</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="sweetalert2/dist/sweetalert2.min.css" rel="stylesheet" />
	<script src="sweetalert2/dist/sweetalert2.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>

	<script>
		function buscarbotonfiltro() {
			if ((document.form2.fecha.value != "" && document.form2.fecha2.value == "") || (document.form2.fecha.value == "" && document.form2.fecha2.value != "")) {
				alert("Falta digitar fecha");
			} else {

				document.form2.submit();
			}
		}

		function crearexcel() {
			document.form2.action = "hum-reporteCostosGlobalexcel.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function validar() {
			document.form2.submit();
		}

		function reflejar(id) {
			Swal.fire({
				icon: 'question',
				title: 'Seguro que quieres reflejar?',
				showDenyButton: true,
				confirmButtonText: 'Reflejar',
				denyButtonText: 'Cancelar',
			}).then(
				(result) => {
					if (result.isConfirmed) {
						document.getElementById('oculto').value = 2;
						document.form2.var1.value = id;
						document.form2.submit();
					} else if (result.isDenied) {
						Swal.fire('No se reflejo', '', 'info');
					}
				}
			)
		}
	</script>
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("hum");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("hum"); ?></tr>
	</table>
	<div class="bg-white group-btn p-1">
		<button type="button" onclick="mypop=window.open('cont-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
			<span><?= (!empty($data['botones']['ventana']['nombre']) ? $data['botones']['ventana']['nombre'] : "Nueva ventana") ?></span>
			<svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
				<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
			</svg>
		</button>
		<button type="button" onclick="crearexcel()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
			<span><?= (!empty($data['botones']['excel']['nombre']) ? $data['botones']['excel']['nombre'] : "Exportar Excel") ?></span>
			<svg class="fill-black group-hover:fill-white w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512"><!--!Font Awesome Free 6.5.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc. -->
				<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
			</svg>
		</button>
	</div>

	<form name="form2" method="post" action="hum-reporteCostosGlobal.php">
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="9">:. Reporte Personal y Costos</td>
				<td style="width:2cm;" class="cerrar"><a href="hum-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:2cm;">Fecha inicial:</td>
				<td style="width:10%;">
					<input name="fecha" type="text" value="<?php echo $_POST['fecha'] ?>" maxlength="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" style="width:75%;height:30px;" title="DD/MM/YYYY" placeholder="DD/MM/YYYY" onchange="" />&nbsp;<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971545');" title="Calendario" class="icobut" />
				</td>
				<td class="saludo1" style="width:2cm;">Fecha final:</td>
				<td style="width:10%;">
					<input name="fecha2" type="text" value="<?php echo $_POST['fecha2'] ?>" maxlength="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971546" onKeyDown="mascara(this,'/',patron,true)" style="width:75%;height:30px;" title="DD/MM/YYYY" placeholder="DD/MM/YYYY" onchange="" />&nbsp;<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971546');" title="Calendario" class="icobut" />
				</td>
				<td style="padding-bottom:0px"><em class="botonflecha" onClick="buscarbotonfiltro();">Buscar</em></td>
			</tr>
		</table>
		<input name="var1" id="var1" type="hidden" value=<?php echo $_POST['var1']; ?>>
		<input name="oculto" id="oculto" type="hidden" value="1">
		<div class="tablamv5-wrapper" style='height:60vh; resize: vertical; overflow: auto; min-height: 150px; border: 2px solid #aaa; padding: 5px;'>
		<table class='tablamv5'>
			<thead>
				<tr class="titulos2" style='text-align:center;'>
					<th style='width: 2cm;'>CODIGO</th>
					<th style='width: 4cm;'>NOMBRE</th>
					<th style='width: 3cm;'>CONSECUTIVO</th>
					<th style='width: 5cm;'>UNIDAD EJECUTORA Ó DEPENDENCIA</th>
					<th style='width: 3cm;'>DENOMINACIÓN DEL CARGO</th>
					<th style='width: 3cm;'>GRADO</th>
					<th style='width: 2cm;'>CARGOS APROBADOS</th>
					<th style='width: 2cm;'>CARGOS PROVISTO</th>
					<th style='width: 3cm;'>TIPO DE VINCULACIÓN</th>
					<th style='width: 3cm;'>ASIGNACIÓN BÁSICA ANUAL</th>
					<th>GASTOS DE REPRESENTACIÓN ANUAL</th>
					<th>PRIMA TÉCNICA ANUAL</th>
					<th>PRIMA DE GESTIÓN ANUAL</th>
					<th>PRIMA DE LOCALIZACIÓN ANUAL</th>
					<th>PRIMA DE COORDINACIÓN ANUAL</th>
					<th>PRIMA DE RIESGO ANUAL</th>
					<th>PRIMA EXTRAORDINARIA ANUAL</th>
					<th>PRIMA O SUBSID ALIMENTAC ANUAL</th>
					<th>AUXILIO DE TRANSPORTE ANUAL</th>
					<th>PRIMA DE ANTIGÜEDAD ANUAL</th>
					<th>BONIFICACIÓN DIRECCIÓN ANUAL</th>
					<th>PRIMA DE SERVICIOS ANUAL</th>
					<th>PRIMA DE NAVIDAD ANUAL</th>
					<th>BONIFIC POR SERVICIOS ANUAL</th>
					<th>BONIFIC DE RECREACIÓN ANUAL</th>
					<th>BONIFIC GESTIÓN TERRITORIA ANUAL</th>
					<th>PRIMA DE VACACIONES ANUAL</th>
					<th>OTRAS PRIMAS ANUAL</th>
					<th>CESANTÍAS ANUAL</th>
					<th>INTERESES SOBRE CESANTÍAS ANUAL</th>
				</tr>
			</thead>
			<tbody style='height:55vh;'>
				<?php
					if (isset($_POST['fecha']) && isset($_POST['fecha2'])) {
						if (!empty($_POST['fecha']) && !empty($_POST['fecha2'])) {

							preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
							$f1 = "$fecha[3]-$fecha[2]-$fecha[1]";
							preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha2'], $fecha);
							$f2 = "$fecha[3]-$fecha[2]-$fecha[1]";

							$datos = [];

							$iter = 'saludo1a';
							$iter2 = 'saludo2';

							//$sql = "SELECT tercero, cargo_id FROM hum_contratos";
							$sql = "SELECT 
										MAX(CASE WHEN valor = '6' THEN descripcion END) AS tercero,
										MAX(CASE WHEN valor = '1' THEN descripcion END) AS cargo_id
									FROM hum_funcionarios
									WHERE estado = 'S' AND valor IN ('6', '1')
									GROUP BY codfun
									UNION
									SELECT tercero, cargo_id
									FROM hum_contratos
									ORDER BY tercero";
							$res = mysqli_query($linkbd, $sql);
							while ($row = ($res ? mysqli_fetch_assoc($res) : null)) {

								$sql1 = "SELECT nombrecargo, tipo, grado FROM planaccargos WHERE codcargo = {$row['cargo_id']}";
								$res1 = mysqli_query($linkbd, $sql1);
								$row1 = ($res1 ? mysqli_fetch_assoc($res1) : null);
								$cargoId = $row['cargo_id'];
								$datos[$cargoId]['nomCargo'] = $row1['nombrecargo'];
								$datos[$cargoId]['tipoCargo'] = $row1['tipo'];
								$datos[$cargoId]['gradoCargo'] = $row1['grado'];
								if (!isset($datos[$cargoId]['total'])) {
									$datos[$cargoId]['total'] = 0;
								}
								$bandera = 0;
								$sql2 = "SELECT det.tipo, det.tercero, det.valordevengado, det.cc FROM tesoegresosnomina_det AS det 
										INNER JOIN tesoegresosnomina AS cab ON det.id_egreso = cab.id_egreso
										WHERE cab.tercero = '{$row['tercero']}' 
										AND cab.fecha BETWEEN '$f1' AND '$f2'
										AND det.tipo NOT IN ('DS', 'F', 'SR', 'SE', 'PR', 'PE', 'FS')";
								$res2 = mysqli_query($linkbd, $sql2);
								while ($row2 = ($res2 ? mysqli_fetch_assoc($res2) : null)) {
									$datos[$cargoId]['cc'] = $row2['cc'];
									switch ($row2['tipo']) {
										case '01':
										case '02':
										case '45':
											if (!isset($datos[$cargoId]['salario'])) {
												$datos[$cargoId]['salario'] = 0;
											}
											$datos[$cargoId]['salario'] += $row2['valordevengado'];
											$bandera = 1;
											break;
										case '03':
											if (!isset($datos[$cargoId]['gastosR'])) {
												$datos[$cargoId]['gastosR'] = 0;
											}
											$datos[$cargoId]['gastosR'] += $row2['valordevengado'];
											$bandera = 1;
											break;
										case '04':
											if (!isset($datos[$cargoId]['auxAlimentacion'])) {
												$datos[$cargoId]['auxAlimentacion'] = 0;
											}
											$datos[$cargoId]['auxAlimentacion'] += $row2['valordevengado'];
											$bandera = 1;
											break;
										case '05':
											if (!isset($datos[$cargoId]['auxTransporte'])) {
												$datos[$cargoId]['auxTransporte'] = 0;
											}
											$datos[$cargoId]['auxTransporte'] += $row2['valordevengado'];
											$bandera = 1;
											break;
										case '06':
											if (!isset($datos[$cargoId]['primaServicios'])) {
												$datos[$cargoId]['primaServicios'] = 0;
											}
											$datos[$cargoId]['primaServicios'] += $row2['valordevengado'];
											$bandera = 1;
											break;
										case '07':
											if (!isset($datos[$cargoId]['boniServicios'])) {
												$datos[$cargoId]['boniServicios'] = 0;
											}
											$datos[$cargoId]['boniServicios'] += $row2['valordevengado'];
											$bandera = 1;
											break;
										case '15':
											if (!isset($datos[$cargoId]['primaNavidad'])) {
												$datos[$cargoId]['primaNavidad'] = 0;
											}
											$datos[$cargoId]['primaNavidad'] += $row2['valordevengado'];
											$bandera = 1;
											break;
										case '16':
											if (!isset($datos[$cargoId]['primaVacaciones'])) {
												$datos[$cargoId]['primaVacaciones'] = 0;
											}
											$datos[$cargoId]['primaVacaciones'] += $row2['valordevengado'];
											$bandera = 1;
											break;
										case '17':
											if (!isset($datos[$cargoId]['viaticos'])) {
												$datos[$cargoId]['viaticos'] = 0;
											}
											$datos[$cargoId]['viaticos'] += $row2['valordevengado'];
											$bandera = 1;
											break;
										case '27':
											if (!isset($datos[$cargoId]['cesantias'])) {
												$datos[$cargoId]['cesantias'] = 0;
											}
											$datos[$cargoId]['cesantias'] += $row2['valordevengado'];
											$bandera = 1;
											break;
										case '40':
										case '41':
											if (!isset($datos[$cargoId]['vacaciones'])) {
												$datos[$cargoId]['vacaciones'] = 0;
											}
											$datos[$cargoId]['vacaciones'] += $row2['valordevengado'];
											$bandera = 1;
											break;
										/* case '41':
													if (!isset($datos[$cargoId]['indemVacaciones'])) {
														$datos[$cargoId]['indemVacaciones'] = 0;
													}
													$datos[$cargoId]['indemVacaciones'] += $row2['valordevengado'];
													$bandera = 1;break; */
										case '42':
											if (!isset($datos[$cargoId]['boniEspecialRecre'])) {
												$datos[$cargoId]['boniEspecialRecre'] = 0;
											}
											$datos[$cargoId]['boniEspecialRecre'] += $row2['valordevengado'];
											$bandera = 1;
											break;
										case '43':
											if (!isset($datos[$cargoId]['boniGestionTerri'])) {
												$datos[$cargoId]['boniGestionTerri'] = 0;
											}
											$datos[$cargoId]['boniGestionTerri'] += $row2['valordevengado'];
											$bandera = 1;
											break;
										case '47':
											if (!isset($datos[$cargoId]['boniDireccion'])) {
												$datos[$cargoId]['boniDireccion'] = 0;
											}
											$datos[$cargoId]['boniDireccion'] += $row2['valordevengado'];
											$bandera = 1;
											break;
									}
								}
								if ($bandera == 1) {
									$datos[$cargoId]['total']++;
								}
							}
							foreach ($datos as $cargo) {
								$cantidad += $cargo['total'];
							}
							echo
							"<tr class='$iter'>
								<td style='width: 2cm;'>90</td>
								<td style='width: 4cm;'>TOTAL CARGOS</td>
								<td style='width: 3cm;'></td>
								<td style='width: 5cm;'></td>
								<td style='width: 3cm;'></td>
								<td style='width: 3cm;'></td>
								<td style='width: 2cm;'>$cantidad</td>
								<td style='width: 2cm;'>$cantidad</td>
								<td style='width: 3cm;'></td>
								<td style='width: 3cm;'></td>
								<td></td>
								<td></td>
								<td></td>
								<td></td>
								<td></td>
								<td></td>
								<td></td>
								<td></td>
								<td></td>
								<td></td>
								<td></td>
								<td></td>
								<td></td>
								<td></td>
								<td></td>
								<td></td>
								<td></td>
								<td></td>
								<td></td>
								<td></td>
							</tr>
							<tr class='$iter'>
								<td style='width: 2cm;'>90</td>
								<td style='width: 4cm;'>TOTAL CARGOS</td>
								<td style='width: 3cm;'>000</td>
								<td style='width: 5cm;'>NA</td>
								<td style='width: 3cm;'>NA</td>
								<td style='width: 3cm;'>NA</td>
								<td style='width: 2cm;'>$cantidad</td>
								<td style='width: 2cm;'>$cantidad</td>
								<td style='width: 3cm;'>NA</td>
								<td style='text-align:right; width: 3cm;'>0</td>
								<td style='text-align:right;'>0</td>
								<td style='text-align:right;'>0</td>
								<td style='text-align:right;'>0</td>
								<td style='text-align:right;'>0</td>
								<td style='text-align:right;'>0</td>
								<td style='text-align:right;'>0</td>
								<td style='text-align:right;'>0</td>
								<td style='text-align:right;'>0</td>
								<td style='text-align:right;'>0</td>
								<td style='text-align:right;'>0</td>
								<td style='text-align:right;'>0</td>
								<td style='text-align:right;'>0</td>
								<td style='text-align:right;'>0</td>
								<td style='text-align:right;'>0</td>
								<td style='text-align:right;'>0</td>
								<td style='text-align:right;'>0</td>
								<td style='text-align:right;'>0</td>
								<td style='text-align:right;'>0</td>
								<td style='text-align:right;'>0</td>
								<td style='text-align:right;'>0</td>
							</tr>
							<tr class='$iter'>
								<td style='width: 2cm;'>1</td>
								<td style='width: 4cm;'>SUMATORIA PLANTA</td>
								<td style='width: 3cm;'></td>
								<td style='width: 5cm;'></td>
								<td style='width: 3cm;'>N/A</td>
								<td style='width: 3cm;'>N/A</td>
								<td style='width: 2cm;'>$cantidad</td>
								<td style='width: 2cm;'>$cantidad</td>
								<td style='width: 3cm;'></td>
								<td style='text-align:right;width: 3cm;'>0</td>
								<td style='text-align:right;'>0</td>
								<td style='text-align:right;'>0</td>
								<td style='text-align:right;'>0</td>
								<td style='text-align:right;'>0</td>
								<td style='text-align:right;'>0</td>
								<td style='text-align:right;'>0</td>
								<td style='text-align:right;'>0</td>
								<td style='text-align:right;'>0</td>
								<td style='text-align:right;'>0</td>
								<td style='text-align:right;'>0</td>
								<td style='text-align:right;'>0</td>
								<td style='text-align:right;'>0</td>
								<td style='text-align:right;'>0</td>
								<td style='text-align:right;'>0</td>
								<td style='text-align:right;'>0</td>
								<td style='text-align:right;'>0</td>
								<td style='text-align:right;'>0</td>
								<td style='text-align:right;'>0</td>
								<td style='text-align:right;'>0</td>
								<td style='text-align:right;'>0</td>
							</tr>";
							uasort($datos, function ($a, $b) {
								return strcmp($a['tipoCargo'], $b['tipoCargo']);
							});
							$cargoIni = '';
							foreach ($datos as $cargoId => $info) {
								$tipoCargo = ($info['tipoCargo'] ?? 'N/A');
								switch ($tipoCargo) {
									case '1.02':
										$tipoCargoN = 'DIRECTIVO';
										break;
									case '1.08':
										$tipoCargoN = 'PROFESIONAL';
										break;
									case '1.10':
										$tipoCargoN = 'TÉCNICO';
										break;
									case '1.12':
										$tipoCargoN = 'ASISTENCIAL';
										break;
								}
								if ($cargoIni != $tipoCargo) {
									$i = 0;
									$cantIndi = 0;
									foreach ($datos as $cargoId => $cargo) {
										if (isset($cargo['tipoCargo']) && $cargo['tipoCargo'] == $tipoCargo) {
											$cantIndi += $cargo['total'];
										}
									}

									echo "
									<tr class='$iter'>
										<td style='width: 2cm;'>$tipoCargo</td>
										<td style='width: 4cm;'>$tipoCargoN</td>
										<td style='width: 3cm;'></td>
										<td style='width: 5cm;'></td>
										<td style='width: 3cm;'></td>
										<td style='width: 3cm;'></td>
										<td style='width: 2cm;'>$cantIndi</td>
										<td style='width: 2cm;'>$cantIndi</td>
										<td style='width: 3cm;'></td>
										<td style='width: 3cm;'></td>
										<td></td>
										<td></td>
										<td></td>
										<td></td>
										<td></td>
										<td></td>
										<td></td>
										<td></td>
										<td></td>
										<td></td>
										<td></td>
										<td></td>
										<td></td>
										<td></td>
										<td></td>
										<td></td>
										<td></td>
										<td></td>
										<td></td>
										<td></td>
									</tr>";
									$cargoIni = $tipoCargo;
								}
								$i++;
								$contador = str_pad($i, 3, '0', STR_PAD_LEFT);
								$nombrecc = nombrecentrocosto($info['cc']);
								$nomCargo = $info['nomCargo'];
								$grado = $info['gradoCargo'];
								$totalCargo = $info['total'];
								$salario = $info['salario'];
								$subAlimentacion = $info['auxAlimentacion'] ?? 0;
								$subTransporte = $info['auxTransporte'] ?? 0;
								$primaServicios = $info['primaServicios'] ?? 0;
								$primaNavidad = $info['primaNavidad'] ?? 0;
								$boniServicios = $info['boniServicios'] ?? 0;
								$boniDireccion = $info['boniDireccion'] ?? 0;
								$boniEspecialRecre = $info['boniEspecialRecre'] ?? 0;
								$boniGestionTerri = $info['boniGestionTerri'] ?? 0;
								$vacaciones = $info['vacaciones'] ?? 0;
								echo "<tr class='$iter'>
											<td style='width: 2cm;'>$tipoCargo</td>
											<td style='width: 4cm;'>$tipoCargoN</td>
											<td style='width: 3cm;'>$contador</td>
											<td style='width: 5cm;'>$nombrecc</td>
											<td style='width: 3cm;'>$nomCargo</td>
											<td style='width: 3cm;'>$grado</td>
											<td style='width: 2cm;'>$totalCargo</td>
											<td style='width: 2cm;'>$totalCargo</td>
											<td style='width: 3cm;'></td>
											<td style='text-align:right;width: 3cm;'>$" . number_format($salario, 0, ',', '.') . "</td>
											<td style='text-align:right;'>0</td>
											<td style='text-align:right;'>0</td>
											<td style='text-align:right;'>0</td>
											<td style='text-align:right;'>0</td>
											<td style='text-align:right;'>0</td>
											<td style='text-align:right;'>0</td>
											<td style='text-align:right;'>0</td>
											<td style='text-align:right;'>$" . number_format($subAlimentacion, 0, ',', '.') . "</td>
											<td style='text-align:right;'>$" . number_format($subTransporte, 0, ',', '.') . "</td>
											<td style='text-align:right;'>0</td>
											<td style='text-align:right;'>$" . number_format($boniDireccion, 0, ',', '.') . "</td>
											<td style='text-align:right;'>$" . number_format($primaServicios, 0, ',', '.') . "</td>
											<td style='text-align:right;'>$" . number_format($primaNavidad, 0, ',', '.') . "</td>
											<td style='text-align:right;'>$" . number_format($boniServicios, 0, ',', '.') . "</td>
											<td style='text-align:right;'>$" . number_format($boniEspecialRecre, 0, ',', '.') . "</td>
											<td style='text-align:right;'>$" . number_format($boniGestionTerri, 0, ',', '.') . "</td>
											<td style='text-align:right;'>$" . number_format($vacaciones, 0, ',', '.') . "</td>
											<td style='text-align:right;'>0</td>
											<td style='text-align:right;'>0</td>
											<td style='text-align:right;'>0</td>
										</tr>";
							}
						}
					}
				?>
			</tbody>	
		</table>
		</div>								

				
	</form>
</body>

</html>